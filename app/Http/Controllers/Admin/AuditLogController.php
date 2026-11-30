<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    private const ACTION_LABELS = [
        'login'               => 'User Login',
        'logout'              => 'User Logout',
        'password_reset'      => 'Password Setup / Reset',
        'iep_creation'        => 'IEP Creation',
        'ai_formatting'       => 'Daily Log AI Formatting',
        'document_approval'   => 'Document Approval/Stamping',
        'document_rejection'  => 'Document Revision Requested',
        'student_archiving'   => 'Student Archiving / Rollover',
        'file_download'       => 'File / PDF Download',
        'student_create'      => 'Student Profile Creation',
        'student_reenroll'    => 'Student Re-enrolled',
        'student_update'      => 'Student Profile Updated',
        'account_credentials' => 'Account Credentials Changed',
        'account_creation_date_backfill' => 'Account Creation',
        'account_mfa'         => 'MFA Setting Changed',
    ];

    /**
     * Display a listing of user activity audit logs with multi-parameter filtering.
     */
    public function index(Request $request)
    {
        $filters = [
            'search'       => $request->input('search'),
            'student_name' => $request->input('student_name'),
            'role'         => $request->input('role'),
            'action_type'  => UserActivityLog::standardActionType($request->string('action_type')->toString()),
            'start_date'   => $request->input('start_date'),
            'end_date'     => $request->input('end_date'),
        ];

        if ($filters['action_type'] === 'student_creation_date_backfill') {
            $filters['action_type'] = 'student_create';
        }

        $query = $this->activityListQuery($filters)
            ->orderByRaw('COALESCE(student_dates.effective_creation_at, user_activity_logs.created_at) DESC')
            ->orderByDesc('user_activity_logs.id');

        // Fast KPI summary metrics (unfiltered/lifetime vs today)
        $totalLogsCount = UserActivityLog::count();
        $todayLogsCount = UserActivityLog::whereDate('created_at', today())->count();
        $authEventsCount = UserActivityLog::whereIn('action_type', ['login', 'logout', 'password_reset'])->count();
        $complianceEventsCount = UserActivityLog::whereIn('action_type', [
            'iep_creation', 
            'document_approval', 
            'document_rejection', 
            'student_archiving', 
            'ai_formatting'
        ])->count();

        // Paginate results with persistent query strings
        $logs = $query->paginate(20)->withQueryString();
        $systemAdminEmail = User::query()
            ->where('role', 'admin')
            ->where('username', config('app.system_administrator.username'))
            ->value('email') ?? config('app.system_administrator.email');

        // Distinct action types and roles for filter dropdowns
        $availableActionTypes = self::ACTION_LABELS;

        $availableRoles = [
            'Admin'        => 'Admin',
            'SPED Teacher' => 'SPED Teacher',
            'Guardian'     => 'Guardian',
        ];

        return view('admin.audit-logs.index', compact(
            'logs',
            'systemAdminEmail',
            'filters',
            'totalLogsCount',
            'todayLogsCount',
            'authEventsCount',
            'complianceEventsCount',
            'availableActionTypes',
            'availableRoles'
        ));
    }

    private function activityListQuery(array $filters): Builder
    {
        // Attach the latest effective date to the original profile creation in the activity list.
        $latestStudentDateIds = UserActivityLog::query()
            ->selectRaw('MAX(id)')
            ->where('action_type', 'student_creation_date_backfill')
            ->where('target_type', 'Student')
            ->groupBy('target_id');

        $studentDates = UserActivityLog::query()
            ->select('target_id as effective_student_id', 'created_at as effective_creation_at', 'details as effective_creation_details')
            ->whereIn('id', $latestStudentDateIds);

        $studentCreation = UserActivityLog::query()
            ->from('user_activity_logs as creation')
            ->selectRaw('1')
            ->where('creation.action_type', 'student_create')
            ->where('creation.target_type', 'Student')
            ->where('user_activity_logs.target_type', 'Student')
            ->whereColumn('creation.target_id', 'user_activity_logs.target_id');

        $query = UserActivityLog::query()
            ->leftJoinSub($studentDates, 'student_dates', fn ($join) => $join
                ->on('student_dates.effective_student_id', '=', 'user_activity_logs.target_id')
                ->where('user_activity_logs.action_type', 'student_create')
                ->where('user_activity_logs.target_type', 'Student'))
            ->select('user_activity_logs.*', 'student_dates.effective_creation_at', 'student_dates.effective_creation_details')
            ->withCasts(['effective_creation_at' => 'datetime'])
            ->where(fn ($events) => $events
                ->where('action_type', '<>', 'student_creation_date_backfill')
                ->orWhereNotExists($studentCreation));

        $listFilters = array_replace($filters, ['start_date' => null, 'end_date' => null]);
        if ($filters['action_type'] === 'student_create') {
            $listFilters['action_type'] = null;
            $query->whereIn('action_type', ['student_create', 'student_creation_date_backfill']);
        }

        if (!empty($filters['start_date']) || !empty($filters['end_date'])) {
            $query->where(fn ($events) => $events
                ->where(fn ($recorded) => $recorded->filterDateRange($filters))
                ->orWhere(fn ($effective) => $effective->filterDateRange($filters, 'student_dates.effective_creation_at')));
        }

        return $query->filter($listFilters, 'student_dates.effective_creation_details');
    }

    /**
     * Fetch single log details via JSON (for modal inspection).
     */
    public function show($id)
    {
        $log = UserActivityLog::with('user')->findOrFail($id);
        [$action, $actionType] = $this->auditAction($log);

        return response()->json([
            'success' => true,
            'log' => [
                'id'            => $log->id,
                'user_name'     => $log->user_name,
                'user_username' => $log->user_username,
                'user_role'     => $log->user_role,
                'action'        => $action,
                'action_type'   => $actionType,
                'details'       => $log->details,
                'target_type'   => $log->target_type,
                'target_id'     => $log->target_id,
                'student_name'  => $log->student_name,
                'ip_address'    => $log->ip_address,
                'user_agent'    => $log->user_agent,
                'timestamp'     => $log->created_at->format('M d, Y h:i:s A'),
                'time_ago'      => $log->created_at->diffForHumans(),
            ]
        ]);
    }

    /**
     * Export filtered audit logs as CSV for compliance reviews.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'search'       => $request->input('search'),
            'student_name' => $request->input('student_name'),
            'role'         => $request->input('role'),
            'action_type'  => $request->string('action_type')->toString(),
            'start_date'   => $request->input('start_date'),
            'end_date'     => $request->input('end_date'),
        ];

        $fileName = 'audit_logs_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($filters) {
            $handle = fopen('php://output', 'w');
            
            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Log ID',
                'Timestamp',
                'User Full Name',
                'System Username',
                'User Role',
                'Action Executed',
                'Action Type',
                'Target Type',
                'Target Record ID',
                'Associated Student',
                'Details / Context',
                'IP Address',
                'Device / User Agent',
            ]);

            UserActivityLog::query()
                ->filter($filters)
                ->latest('created_at')
                ->chunk(250, function ($logs) use ($handle) {
                    foreach ($logs as $log) {
                        [$action, $actionType] = $this->auditAction($log);
                        fputcsv($handle, [
                            $log->id,
                            $log->created_at->format('Y-m-d H:i:s'),
                            $log->user_name,
                            $log->user_username ?? 'N/A',
                            $log->user_role,
                            $action,
                            $actionType,
                            $log->target_type ?? 'N/A',
                            $log->target_id ?? 'N/A',
                            $log->student_name ?? 'N/A',
                            $log->details ?? '',
                            $log->ip_address ?? 'N/A',
                            $log->user_agent ?? 'N/A',
                        ]);
                    }
                });

            fclose($handle);
        }, $fileName, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function auditAction(UserActivityLog $log): array
    {
        $actionType = UserActivityLog::standardActionType($log->action_type);
        $action = $actionType === $log->action_type ? $log->action : self::ACTION_LABELS[$actionType];

        return [$action, $actionType];
    }
}

