@extends('layouts.app')

@section('title', 'School Reports')

@section('content')

@if($myChildren->count() > 1)
    @include('components.comment-thread-scripts')
@endif

<style>
    [x-cloak] { display: none !important; }
</style>

<div class="font-['Inter'] py-6 sm:py-8 px-4 sm:px-6 lg:px-8 w-full max-w-7xl mx-auto block min-h-[100dvh]" x-data="{
         @include('guardian.partials.student-switcher-state')
         activeViewModal: {{ request('report_id') ? (int)request('report_id') : 'null' }}, enlargedPhotoUrl: null, enlargedPhotoTitle: '',
         resetStudentView() {
             this.activeViewModal = null;
             this.enlargedPhotoUrl = null;
         },
         openReport(id) {
             this.activeViewModal = id;
             this.$nextTick(() => document.getElementById('guardian-close-report-' + id)?.focus());
         },
         closeReport() {
             const id = this.activeViewModal;
             this.activeViewModal = null;
             this.$nextTick(() => document.getElementById('guardian-open-report-' + id)?.focus());
         }
     }"
     @click="switchStudent($event)"
     x-init="if (activeViewModal !== null) openReport(activeViewModal)">

    <!-- HEADER SECTION -->
    <div class="flex flex-col md:flex-row md:justify-between md:items-center mb-6 sm:mb-8 gap-4 w-full">
        <div>
            <h1 class="guardian-page-title mb-1 m-0 leading-tight">School reports</h1>
            <p class="guardian-copy mt-2">Read approved progress reports.</p>
        </div>
        
        @if(isset($activeChild) && isset($myChildren))
            <div class="w-full md:w-80 shrink-0">
                <x-guardian-student-picker :students="$myChildren" :selected="$activeChild" />
            </div>
        @endif
    </div>

    <div id="guardian-school-reports" x-ref="studentContent" data-student-panel :aria-busy="switchingStudent" :inert="switchingStudent">
    @if(isset($activeChild))
    <form method="GET" action="{{ route('guardian.reports') }}" class="guardian-report-filter">
        <input type="hidden" name="student_id" value="{{ $activeChild->id }}">
        <div>
            <label for="guardian-report-term">Report term</label>
            <select name="type" id="guardian-report-term">
                <option value="">All terms</option>
                @foreach(\App\Models\Report::SCHOOL_TERMS as $type => $label)
                    <option value="{{ $type }}" @selected(request('type') === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="guardian-control portal-primary">Show reports</button>
    </form>
    <div class="portal-panel portal-panel--responsive overflow-hidden" data-tone="blue">
        
        <div class="px-4 sm:px-6 py-4 sm:py-5 border md:border-x-0 md:border-t-0 border-slate-200 border-t-4 border-t-indigo-600 md:border-b bg-white rounded-lg md:rounded-none mb-4 md:mb-0">
            <h5 class="font-extrabold text-slate-800 m-0 text-base sm:text-lg flex items-center">
                <i class="fa fa-file-signature text-indigo-600 mr-2.5"></i> Available reports
            </h5>
        </div>
        
        <div class="w-full">
            <table class="portal-table guardian-report-table w-full text-left border-collapse block md:table">
                <!-- DESKTOP HEADER -->
                <thead class="hidden md:table-header-group bg-slate-50 border-b border-slate-300">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-xs font-extrabold text-slate-600 uppercase tracking-wider">Student</th>
                        <th scope="col" class="px-6 py-4 text-xs font-extrabold text-slate-600 uppercase tracking-wider">Report Type</th>
                        <th scope="col" class="px-6 py-4 text-xs font-extrabold text-slate-600 uppercase tracking-wider">Prepared By</th>
                        <th scope="col" class="px-6 py-4 text-xs font-extrabold text-slate-600 uppercase tracking-wider">Date Generated</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-extrabold text-slate-600 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <!-- MOBILE CARDS / DESKTOP ROWS -->
                <tbody class="block md:table-row-group space-y-4 md:space-y-0 divide-y-0 md:divide-y-2 divide-slate-200 bg-transparent md:bg-white">
                    @forelse($reports as $report)
                        <tr id="report-{{ $report->id }}" class="block md:table-row relative bg-white md:bg-transparent rounded-lg md:rounded-none border border-slate-200 md:border-none hover:bg-slate-50 transition-colors duration-150 pt-2 md:pt-0 {{ request('report_id') == $report->id ? 'ring-2 ring-indigo-500 bg-indigo-50/40' : '' }}">
                            
                            <!-- 1. Student Name -->
                            <td class="block md:table-cell px-4 py-3 md:px-6 md:py-4 border-b border-slate-100 md:border-none">
                                <span class="guardian-report-label md:hidden block mb-1">Student Name</span>
                                <div class="guardian-report-value font-semibold">
                                    {{ $report->student->first_name }} {{ $report->student->last_name }}
                                </div>
                            </td>
                            
                            <!-- 2. Report Type -->
                            <td class="flex justify-between items-center gap-3 md:table-cell px-4 py-2.5 md:px-6 md:py-4 border-b border-slate-100 md:border-none mt-1 md:mt-0">
                                <span class="guardian-report-label md:hidden">Report Type</span>
                                <span class="guardian-report-value font-semibold">
                                    {{ $report->isSample() ? 'Sample ' : '' }}{{ ucwords(str_replace('_', ' ', $report->report_type)) }}
                                </span>
                            </td>
                            
                            <!-- 3. Prepared By -->
                            <td class="flex justify-between items-center gap-3 md:table-cell px-4 py-2.5 md:px-6 md:py-4 border-b border-slate-100 md:border-none">
                                <span class="guardian-report-label md:hidden">Prepared By</span>
                                <span class="guardian-report-value">
                                    {{ $report->isSample() ? 'System Administrator' : 'Teacher ' . ($report->teacher->name ?? 'N/A') }}
                                </span>
                            </td>

                            <!-- 4. Date Generated -->
                            <td class="flex justify-between items-center gap-3 md:table-cell px-4 py-2.5 md:px-6 md:py-4 border-b border-slate-100 md:border-none">
                                <span class="guardian-report-label md:hidden">Date Generated</span>
                                <span class="guardian-report-value">
                                    @if($report->report_type === 'daily' && $report->report_date)
                                        {{ \Carbon\Carbon::parse($report->report_date)->format('M d, Y') }}
                                    @else
                                        {{ $report->created_at->format('M d, Y') }}
                                    @endif
                                </span>
                            </td>
                            
                            <!-- 5. Actions Footer (2-col Grid on mobile) -->
                            <td class="block md:table-cell px-4 py-4 md:px-6 md:py-4 bg-slate-50 md:bg-transparent rounded-b-lg md:rounded-none">
                                <div class="flex flex-wrap gap-2 w-full md:justify-end">
                                    <button type="button" id="guardian-open-report-{{ $report->id }}" @click="openReport({{ $report->id }})" class="guardian-control portal-secondary">
                                        <i class="fa fa-book-open" aria-hidden="true"></i> Read report
                                    </button>
                                    
                                    <a href="{{ route('guardian.reports.pdf', $report->id) }}" target="_blank" aria-label="Open report PDF in a new tab" class="guardian-control document-action">
                                        <i class="fa fa-file-pdf" aria-hidden="true"></i> Open PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="block md:table-row">
                            <td colspan="5" class="block md:table-cell p-4 sm:p-6 bg-white rounded-lg md:rounded-none">
                                <div class="w-full text-center py-10 sm:py-12 border border-dashed border-slate-300 rounded-lg sm:rounded-lg bg-slate-50/50">
                                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-md bg-indigo-50 flex items-center justify-center mx-auto mb-3 sm:mb-4 border-2 border-indigo-200">
                                        <i class="fa fa-folder-open text-2xl sm:text-3xl text-indigo-400"></i>
                                    </div>
                                    <h6 class="text-[14px] sm:text-base font-extrabold text-slate-800 m-0 mb-1">No reports available</h6>
                                    <p class="guardian-copy">
                                        @if(request()->filled('type'))
                                            No reports have been published for this term. Choose another term or show all reports.
                                        @else
                                            No reports have been published for {{ $activeChild->first_name }} yet.
                                        @endif
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- READING MODALS (Placed outside <table> so HTML parser does not foster-parent or corrupt the forms) -->
        @foreach($reports as $report)
            <div hidden :hidden="activeViewModal !== {{ $report->id }}" class="guardian-report-dialog fixed inset-0 z-[100] overflow-y-auto text-left" aria-labelledby="guardian-report-title-{{ $report->id }}" role="dialog" aria-modal="true" @keydown.escape="if (!enlargedPhotoUrl) closeReport()">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div class="fixed inset-0 bg-slate-900/50" @click="closeReport()"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                    <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden sm:my-8 sm:align-middle sm:max-w-3xl w-full border border-slate-300 relative z-10">
                        
                        <!-- Modal Header -->
                        <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-slate-200 bg-slate-50 flex justify-between items-start shrink-0">
                            <div>
                                <h5 id="guardian-report-title-{{ $report->id }}" class="guardian-section-title">{{ $report->student->first_name }}'s {{ ucwords(str_replace('_', ' ', $report->report_type)) }} Report</h5>
                                <p class="text-[11px] sm:text-xs font-medium text-slate-500 m-0">Generated on {{ $report->created_at->format('F j, Y') }}</p>
                            </div>
                            <button type="button" id="guardian-close-report-{{ $report->id }}" @click="closeReport()" class="guardian-control portal-secondary shrink-0"><i class="fa fa-times" aria-hidden="true"></i> Close</button>
                        </div>
                        
                        <!-- Modal Body (Scrollable) -->
                        <div class="p-4 sm:p-6 max-h-[60vh] sm:max-h-[600px] overflow-y-auto bg-white [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-slate-50 [&::-webkit-scrollbar-thumb]:bg-slate-300">
                            @if($report->report_type === 'daily')
                                <p class="mb-3 sm:mb-4 text-slate-800 font-extrabold text-[14px] sm:text-base">Dear Parent/Guardian,</p>
                                
                                @php
                                    $reportDate = $report->report_date ? $report->report_date : $report->created_at->format('Y-m-d');
                                    $dailyLogWithPhoto = \App\Models\DailyLog::where('student_id', $report->student_id)
                                        ->whereDate('log_date', $reportDate)
                                        ->latest()
                                        ->first();

                                    $photoUrl = null;
                                    if ($report->image_path) {
                                        $photoUrl = route('secure.report-photo', $report->id);
                                    } elseif ($dailyLogWithPhoto && $dailyLogWithPhoto->image_path) {
                                        $photoUrl = route('secure.log-photo', $dailyLogWithPhoto->id);
                                    }
                                @endphp

                                @if($photoUrl)
                                    <div class="mb-5 sm:mb-6 p-3 sm:p-4 bg-slate-50 rounded-lg border border-slate-200 flex flex-col items-center">
                                        <div class="relative group cursor-pointer max-w-md w-full overflow-hidden rounded-lg border border-slate-200 bg-white"
                                             @click="enlargedPhotoUrl = '{{ $photoUrl }}'; enlargedPhotoTitle = 'Observation Photo - {{ addslashes($report->student->first_name) }}'"
                                             title="Click to enlarge photo">
                                            <img src="{{ $photoUrl }}" alt="Observation Photo" class="max-h-56 sm:max-h-72 w-full object-cover transition-colors duration-150">
                                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-2">
                                                <i class="fa-solid fa-magnifying-glass-plus text-base"></i> Click to enlarge
                                            </div>
                                        </div>
                                        <button type="button" 
                                                @click="enlargedPhotoUrl = '{{ $photoUrl }}'; enlargedPhotoTitle = 'Observation Photo - {{ addslashes($report->student->first_name) }}'"
                                                class="mt-2.5 text-indigo-600 hover:text-indigo-800 font-bold text-xs flex items-center gap-1.5 cursor-pointer bg-transparent border-0 p-0">
                                            <i class="fa-solid fa-camera text-indigo-500"></i> View enlarged photo
                                        </button>
                                    </div>
                                @endif
                                
                                <div class="guardian-copy p-4 sm:p-5 bg-white rounded-lg border-y border-r border-l-4 border-slate-200 border-l-indigo-600 text-slate-700 whitespace-pre-wrap">{{ $report->content }}</div>

                                @if($dailyLogWithPhoto && $dailyLogWithPhoto->home_recommendations)
                                    <div class="mt-4 p-4 sm:p-5 flex flex-col justify-center bg-emerald-50/60 rounded-lg border-y border-r border-l-4 border-emerald-200 border-l-emerald-500">
                                        <h6 class="font-extrabold text-emerald-800 mb-1.5 flex items-center m-0 text-[13px] sm:text-[14px]">
                                            <i class="fa fa-house-user mr-2 text-emerald-600"></i> Tonight's Suggested Home Activity:
                                        </h6>
                                        <p class="m-0 text-[13px] sm:text-[14px] leading-relaxed text-emerald-950 whitespace-pre-wrap font-medium">{{ $dailyLogWithPhoto->home_recommendations }}</p>
                                    </div>
                                @endif
                                
                                @unless($report->isSample())
                                    <p class="mt-5 sm:mt-6 mb-0 text-slate-600 font-medium italic text-[13px] sm:text-base">Warmly,<br>Teacher {{ $report->teacher->name ?? 'Staff' }}</p>
                                @endunless
                            @else
                                @if($report->image_path)
                                    <div class="mb-5 p-3 sm:p-4 bg-slate-50 rounded-lg border border-slate-200 flex flex-col items-center">
                                        <div class="relative group cursor-pointer max-w-md w-full overflow-hidden rounded-lg border border-slate-200 bg-white"
                                             @click="enlargedPhotoUrl = '{{ route('secure.report-photo', $report->id) }}'; enlargedPhotoTitle = 'Observation Photo - {{ addslashes($report->student->first_name) }}'"
                                             title="Click to enlarge photo">
                                            <img src="{{ route('secure.report-photo', $report->id) }}" alt="Report Photo" class="max-h-56 sm:max-h-72 w-full object-cover transition-colors duration-150">
                                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-2">
                                                <i class="fa-solid fa-magnifying-glass-plus text-base"></i> Click to enlarge
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <div class="guardian-copy p-4 sm:p-5 bg-white rounded-lg border border-slate-300 whitespace-pre-wrap">{{ $report->content }}</div>
                            @endif

                            <div class="mt-6 sm:mt-8 pt-5 sm:pt-6 border-t-[3px] border-dashed border-slate-300">
                                @include('components.comment-thread', ['item' => $report])
                            </div>
                        </div>
                        
                        <!-- Modal Footer -->
                        <div class="px-4 sm:px-6 py-4 sm:py-5 bg-slate-50 border-t border-slate-200 flex flex-col-reverse sm:flex-row justify-between items-center gap-3 shrink-0">
                            <button type="button" @click="closeReport()" class="guardian-control portal-secondary w-full sm:w-auto">
                                Close report
                            </button>
                            <a href="{{ route('guardian.reports.pdf', $report->id) }}" target="_blank" aria-label="Open report PDF in a new tab" class="document-action guardian-control w-full sm:w-auto">
                                <i class="fa fa-file-pdf" aria-hidden="true"></i> Open PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @else
        <div class="bg-sky-50 border border-sky-300 text-sky-800 px-4 sm:px-5 py-3 sm:py-4 rounded-lg flex items-center gap-3">
            <i class="fa fa-info-circle text-sky-600 text-lg sm:text-xl shrink-0"></i> 
            <span class="text-[13px] sm:text-sm font-bold leading-snug">No children are currently linked to your account.</span>
        </div>
    @endif
    </div>

    <p role="status" class="sr-only" x-text="studentStatus"></p>

    <!-- Enlarge Photo Lightbox Modal -->
    <div x-show="enlargedPhotoUrl" x-cloak class="fixed inset-0 z-[120] flex items-center justify-center bg-black/80 p-4 sm:p-6" @keydown.escape.window="enlargedPhotoUrl = null">
        <div x-show="enlargedPhotoUrl" x-transition.opacity class="fixed inset-0 bg-black/80" @click="enlargedPhotoUrl = null"></div>
        <div x-show="enlargedPhotoUrl" x-transition.opacity.duration.120ms class="relative max-w-4xl w-full max-h-[90vh] bg-white rounded-lg overflow-hidden flex flex-col z-10 border border-slate-200">
            <div class="px-5 py-3.5 bg-[#1E2657] text-white flex items-center justify-between">
                <h4 class="font-extrabold text-sm sm:text-base truncate pr-4 m-0" x-text="enlargedPhotoTitle"></h4>
                <button type="button" @click="enlargedPhotoUrl = null" class="portal-row-action w-8 h-8 rounded-md bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-4 overflow-auto flex items-center justify-center bg-slate-900/5 max-h-[calc(90vh-60px)]">
                <img :src="enlargedPhotoUrl" :alt="enlargedPhotoTitle" class="max-h-[75vh] w-auto max-w-full object-contain rounded-lg">
            </div>
        </div>
    </div>

</div>

@endsection
