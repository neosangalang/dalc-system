<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\IepGoal;
use App\Models\Report;
use App\Models\ArchivedStudent;
use App\Models\SchoolYear;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Spatie roles
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'teacher']);
        Role::firstOrCreate(['name' => 'guardian']);
    }

    protected function createAdmin(): User
    {
        $admin = User::factory()->create([
            'role'                => 'admin',
            'username'            => 'admin_audit',
            'is_active'           => true,
            'password_changed_at' => now(),
            'two_factor_secret'   => encrypt('JBSWY3DPEHPK3PXP'),
            'mfa_enabled'         => true,
        ]);
        $admin->assignRole('admin');
        return $admin;
    }

    protected function createTeacher(): User
    {
        $teacher = User::factory()->create([
            'role'                => 'teacher',
            'username'            => 'sped_teacher',
            'is_active'           => true,
            'password_changed_at' => now(),
            'two_factor_secret'   => encrypt('JBSWY3DPEHPK3PXP'),
            'mfa_enabled'         => true,
        ]);
        $teacher->assignRole('teacher');
        return $teacher;
    }

    protected function createGuardian(): User
    {
        $guardian = User::factory()->create([
            'role'                => 'guardian',
            'username'            => 'parent_user',
            'is_active'           => true,
            'password_changed_at' => now(),
            'two_factor_secret'   => null,
            'mfa_enabled'         => false,
        ]);
        $guardian->assignRole('guardian');
        return $guardian;
    }

    public function test_user_activity_log_record_helper_creates_log()
    {
        $admin = $this->createAdmin();

        $log = UserActivityLog::record(
            action: 'Document Approval/Stamping',
            actionType: 'document_approval',
            details: 'Approved Q1 report for John Doe',
            targetType: 'Report',
            targetId: 42,
            studentName: 'John Doe',
            user: $admin
        );

        $this->assertNotNull($log);
        $this->assertDatabaseHas('user_activity_logs', [
            'id'           => $log->id,
            'user_name'    => $admin->name,
            'user_role'    => 'Admin',
            'action'       => 'Document Approval/Stamping',
            'action_type'  => 'document_approval',
            'target_id'    => '42',
            'student_name' => 'John Doe',
        ]);
    }

    public function test_audit_logs_index_requires_admin_role()
    {
        $teacher = $this->createTeacher();

        // Teachers should receive 403 Forbidden
        $response = $this->actingAs($teacher)->get(route('admin.audit-logs.index'));
        $response->assertStatus(403);

        // Admins can access successfully
        $admin = $this->createAdmin();
        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('System Audit Logs');
    }

    public function test_multi_parameter_filters_work()
    {
        $admin = $this->createAdmin();

        // Create diverse sample logs
        UserActivityLog::record(
            action: 'IEP Creation',
            actionType: 'iep_creation',
            details: 'Created goal for Neo Vance',
            targetType: 'IepGoal',
            targetId: 101,
            studentName: 'Neo Vance',
            user: $admin
        );

        UserActivityLog::record(
            action: 'Document Approval/Stamping',
            actionType: 'document_approval',
            details: 'Approved report for Alice Wonderland',
            targetType: 'Report',
            targetId: 202,
            studentName: 'Alice Wonderland',
            user: $admin
        );

        // 1. Filter by student name
        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.index', ['student_name' => 'Neo Vance']));
        $response->assertStatus(200);
        $response->assertSee('Neo Vance');
        $response->assertDontSee('Alice Wonderland');

        // 2. Filter by action type
        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.index', ['action_type' => 'document_approval']));
        $response->assertStatus(200);
        $response->assertSee('Alice Wonderland');
        $response->assertDontSee('Neo Vance');
    }

    public function test_displayed_audit_action_matches_the_filter_label()
    {
        $admin = $this->createAdmin();
        config(['app.system_administrator.username' => 'system-admin']);
        $systemAdmin = User::factory()->create([
            'username' => 'system-admin',
            'email' => 'system-admin@example.com',
            'role' => 'admin',
        ]);

        UserActivityLog::record(
            action: 'Teacher Account Creation Date Backfilled',
            actionType: 'account_creation_date_backfill',
            details: 'The original creation date is recorded in the event details.',
            user: $admin,
        );

        UserActivityLog::record(
            action: 'Account Credentials Updated',
            actionType: 'account_credentials',
            details: 'The administrator changed the account username.',
            user: $admin,
        );

        UserActivityLog::record(
            action: 'Guardian Account Creation Date Backfilled',
            actionType: 'account_creation_date_backfill',
        );

        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.index', ['action_type' => 'account_creation_date_backfill']))
            ->assertOk()
            ->assertSee('>Account Creation</option>', false)
            ->assertSee('>Student Profile Creation</option>', false)
            ->assertSee('<span>Account Creation</span>', false)
            ->assertSee('&quot;action&quot;:&quot;Account Creation&quot;', false)
            ->assertSeeText('System Administrator')
            ->assertSeeText($systemAdmin->email)
            ->assertDontSeeText('Admin Import')
            ->assertSee('&quot;user_email&quot;:&quot;system-admin@example.com&quot;,&quot;user_role&quot;:&quot;Admin&quot;', false)
            ->assertSee('Effective date')
            ->assertSee('The original creation date is recorded in the event details.')
            ->assertDontSee('The administrator changed the account username.');
    }

    public function test_audit_list_combines_student_creation_with_its_effective_date()
    {
        $admin = $this->createAdmin();
        config([
            'app.system_administrator.username' => 'system-admin',
            'app.system_administrator.email' => 'imports@example.com',
        ]);
        $creation = UserActivityLog::record(
            action: 'Student Profile Enrolled',
            actionType: 'student_create',
            targetType: 'Student',
            targetId: 42,
            studentName: 'Iris Sample',
        );
        $creation->forceFill(['created_at' => '2026-11-30 05:55:48'])->save();

        $effectiveDate = UserActivityLog::record(
            action: 'Student Profile Creation Date Changed',
            actionType: 'student_creation_date_backfill',
            details: 'Linked to the guardian account guardian_sample.',
            targetType: 'Student',
            targetId: 42,
            studentName: 'Iris Sample',
        );
        $effectiveDate->forceFill(['created_at' => '2026-11-10 02:20:42'])->save();

        foreach (['2026-11-10', '2026-11-30'] as $date) {
            $this->actingAs($admin)
                ->withSession(['mfa_verified' => true])
                ->get(route('admin.audit-logs.index', [
                    'action_type' => 'student_create',
                    'start_date' => $date,
                    'end_date' => $date,
                    'search' => 'guardian_sample',
                ]))
                ->assertOk()
                ->assertViewHas('logs', fn ($logs) => $logs->total() === 1 && $logs->first()->id === $creation->id)
                ->assertSeeInOrder(['Nov 10, 2026', '02:20:42 AM', 'Effective date', 'Recorded Nov 30, 2026 05:55:48 AM'])
                ->assertSeeInOrder(['System Administrator', 'imports@example.com', 'bg-red-50 text-red-700 border-red-200', 'Admin'])
                ->assertSee('<span>Student Profile Creation</span>', false);
        }

        $this->assertDatabaseHas('user_activity_logs', ['id' => $creation->id, 'action_type' => 'student_create']);
        $this->assertDatabaseHas('user_activity_logs', ['id' => $effectiveDate->id, 'action_type' => 'student_creation_date_backfill']);
    }

    public function test_sample_audit_activity_uses_the_existing_action_filters()
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher();
        config(['app.system_administrator.email' => 'imports@example.com']);
        $categories = [
            ['sample_daily_log', 'Sample Daily Log Published', 'ai_formatting', 'Daily Log AI Formatting'],
            ['sample_iep_goal', 'Sample IEP Goal Created', 'iep_creation', 'IEP Creation'],
            ['sample_quarterly_report', 'Sample Quarterly Report Published', 'document_approval', 'Document Approval/Stamping'],
        ];

        foreach ($categories as [$sampleType, $sampleLabel, $actionType, $actionLabel]) {
            $isAdminSample = $sampleType === 'sample_quarterly_report';
            $actorName = $isAdminSample ? 'System Administrator' : $teacher->name;
            $role = $isAdminSample ? 'Admin' : 'SPED Teacher';
            $log = UserActivityLog::record(
                action: $sampleLabel,
                actionType: $sampleType,
                details: '[Sample] Generated for the guardian portal.',
            );
            $log->forceFill([
                'user_id' => $isAdminSample ? null : $teacher->id,
                'user_name' => $actorName,
                'user_username' => $isAdminSample ? null : $teacher->username,
                'user_role' => $role,
                'ip_address' => $isAdminSample ? null : '127.0.0.1',
                'user_agent' => $isAdminSample ? null : 'Mozilla/5.0 (Sample Browser)',
                'created_at' => '2026-11-10 03:24:37',
            ])->save();
            $regularLog = UserActivityLog::record(action: $actionLabel, actionType: $actionType, user: $isAdminSample ? $admin : $teacher);
            $regularLog->forceFill(['created_at' => '2026-11-12 03:24:37'])->save();

            $filter = ['action_type' => $actionType, 'role' => $role];
            $response = $this->actingAs($admin)
                ->withSession(['mfa_verified' => true])
                ->get(route('admin.audit-logs.index', $filter))
                ->assertOk()
                ->assertViewHas('logs', fn ($logs) => $logs->pluck('id')->all() === [$regularLog->id, $log->id])
                ->assertSeeInOrder(['Nov 10, 2026', '11:24:37 AM', 'Sample timestamp (Manila)', $actorName])
                ->assertSee("<span>{$actionLabel}</span>", false)
                ->assertSeeText('[Sample] Generated for the guardian portal.')
                ->assertDontSee('value="sample_', false)
                ->assertDontSee($sampleLabel);

            if ($isAdminSample) {
                $response->assertSeeText('imports@example.com');
            } else {
                $response->assertSee('@<span>sped_teacher</span>', false)
                    ->assertSee('bg-blue-50 text-blue-700 border-blue-200', false)
                    ->assertSee('&quot;ip_address&quot;:&quot;127.0.0.1&quot;', false)
                    ->assertSee('title="Mozilla/5.0 (Sample Browser)"', false)
                    ->assertDontSee('imports@example.com');
            }

            $this->get(route('admin.audit-logs.show', $log->id))
                ->assertOk()
                ->assertJsonPath('log.action', $actionLabel)
                ->assertJsonPath('log.action_type', $actionType);

            $csv = $this->get(route('admin.audit-logs.export', $filter))->assertOk()->streamedContent();
            $this->assertStringContainsString('[Sample] Generated for the guardian portal.', $csv);
            $this->assertStringNotContainsString($sampleType, $csv);
        }
    }

    public function test_audit_logs_csv_export_works()
    {
        $admin = $this->createAdmin();

        UserActivityLog::record(
            action: 'Student Archiving',
            actionType: 'student_archiving',
            details: 'Year-End Rollover completed for SY 2025-2026',
            targetType: 'ArchivedStudent',
            targetId: 99,
            studentName: 'Batch Archive',
            user: $admin
        );

        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.export'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Student Archiving', $response->streamedContent());
        $this->assertStringContainsString('Year-End Rollover completed for SY 2025-2026', $response->streamedContent());
    }

    public function test_student_profile_renders_historical_views_tab()
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher();
        $guardian = $this->createGuardian();

        $student = Student::create([
            'first_name'                => 'Timothy',
            'last_name'                 => 'Drake',
            'learners_reference_number' => '123456789012',
            'class_name'                => 'SPED Room 101',
            'date_of_birth'             => '2015-05-15',
            'gender'                    => 'Male',
            'diagnosis'                 => 'Autism Spectrum Disorder',
            'teacher_id'                => $teacher->id,
            'guardian_id'               => $guardian->id,
            'status'                    => 'active',
        ]);

        // Create an archived snapshot
        ArchivedStudent::create([
            'student_id'        => $student->id,
            'school_year'       => '2025-2026',
            'student_snapshot'  => $student->toArray(),
            'iep_snapshot'      => [
                [
                    'domain' => 'cognitive-academic',
                    'goal_description' => 'OBJECTIVE: Master single digit addition. ACTIVITIES: Token board.',
                    'progress_percentage' => 100,
                    'plop' => 'Can identify numerals 1 to 20.',
                ]
            ],
            'progress_snapshot' => [
                [
                    'report_type' => 'q1',
                    'report_date' => '2025-10-15',
                    'content' => 'Consistent growth shown during Q1 sessions.',
                ]
            ],
            'archived_at'       => now()->subYear(),
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.students.show', $student->id));

        $response->assertStatus(200);
        $response->assertSee('Active Year Records');
        $response->assertSee('Historical Views');
        $response->assertSee('SY 2025-2026');
        $response->assertSee('Longitudinal Domain Progress Matrix');

        // Verify Teacher view also renders Historical Views
        $teacherResponse = $this->actingAs($teacher)
            ->withSession(['mfa_verified' => true])
            ->get(route('teacher.students.show', $student->id));

        $teacherResponse->assertStatus(200);
        $teacherResponse->assertSee('Historical Views');
        $teacherResponse->assertSee('SY 2025-2026');
    }

    public function test_single_audit_log_show_endpoint_returns_json()
    {
        $admin = $this->createAdmin();

        $log = UserActivityLog::record(
            action: 'User Login',
            actionType: 'login',
            details: 'Successful user authentication',
            targetType: 'User',
            targetId: $admin->id,
            user: $admin
        );

        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('admin.audit-logs.show', $log->id));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'log' => [
                'id'        => $log->id,
                'user_name' => $admin->name,
                'action'    => 'User Login',
            ]
        ]);
    }

    public function test_login_and_logout_automatically_record_audit_logs()
    {
        $admin = $this->createAdmin();

        // 1. Test Login
        $response = $this->post(route('login'), [
            'username' => 'admin_audit',
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('user_activity_logs', [
            'user_name'   => $admin->name,
            'action'      => 'User Login',
            'action_type' => 'login',
        ]);

        // 2. Test Logout
        $logoutResponse = $this->actingAs($admin)
            ->post(route('logout'));

        $this->assertDatabaseHas('user_activity_logs', [
            'user_name'   => $admin->name,
            'action'      => 'User Logout',
            'action_type' => 'logout',
        ]);
    }

    public function test_iep_creation_records_audit_log()
    {
        $teacher = $this->createTeacher();
        $guardian = $this->createGuardian();

        $student = Student::create([
            'first_name'                => 'Bruce',
            'last_name'                 => 'Wayne',
            'learners_reference_number' => '987654321098',
            'class_name'                => 'Room 2B',
            'date_of_birth'             => '2016-02-19',
            'gender'                    => 'Male',
            'diagnosis'                 => 'Speech Delay',
            'teacher_id'                => $teacher->id,
            'guardian_id'               => $guardian->id,
            'status'                    => 'active',
        ]);

        $response = $this->actingAs($teacher)
            ->withSession(['mfa_verified' => true])
            ->post(route('teacher.iep-goals.store'), [
                'student_id'       => $student->id,
                'domain'           => 'communication-language',
                'plop'             => 'Communicates in 2-word phrases.',
                'goal_description' => 'OBJECTIVE: Speak in 4-word sentences.',
            ]);

        $this->assertDatabaseHas('user_activity_logs', [
            'action'       => 'IEP Creation',
            'action_type'  => 'iep_creation',
            'student_name' => 'Bruce Wayne',
        ]);
    }

    public function test_report_approval_records_audit_log()
    {
        $admin = $this->createAdmin();
        $teacher = $this->createTeacher();
        $guardian = $this->createGuardian();

        $student = Student::create([
            'first_name'                => 'Clark',
            'last_name'                 => 'Kent',
            'learners_reference_number' => '112233445566',
            'class_name'                => 'Room 3C',
            'date_of_birth'             => '2016-06-18',
            'gender'                    => 'Male',
            'diagnosis'                 => 'ADHD',
            'teacher_id'                => $teacher->id,
            'guardian_id'               => $guardian->id,
            'status'                    => 'active',
        ]);

        $report = Report::create([
            'student_id'  => $student->id,
            'teacher_id'  => $teacher->id,
            'report_type' => 'q1',
            'content'     => 'Clark has excelled this quarter.',
            'status'      => 'pending_approval',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.report-approval.update-status', $report->id), [
                'status' => 'approved',
            ]);

        $this->assertDatabaseHas('user_activity_logs', [
            'action'       => 'Document Approval/Stamping',
            'action_type'  => 'document_approval',
            'target_id'    => (string) $report->id,
            'student_name' => 'Clark Kent',
        ]);
    }
}
