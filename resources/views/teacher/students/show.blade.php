@extends('layouts.app')

@section('title', "{$student->first_name}'s Master File")

@section('content')

<!-- Student record -->
<div class="w-full max-w-[1200px] mx-auto space-y-6 md:space-y-8">

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <h1 class="portal-page-title flex items-center gap-3 m-0">
            <div class="w-10 h-10 rounded-md bg-[#3B82F6]/10 border border-[#3B82F6]/20 flex items-center justify-center text-[#3B82F6] shrink-0">
                <i class="fa fa-user-graduate text-lg"></i>
            </div>
            {{ $student->first_name }} {{ $student->last_name }}'s Master File
        </h1>
        
        <!-- Adjusted route for the Teacher context -->
        <a href="{{ route('teacher.students.index') }}" class="portal-secondary w-full sm:w-auto inline-flex justify-center items-center px-4 py-2.5 bg-white border border-[#9CA0AF] rounded-lg text-[13px] font-extrabold text-[#6B7086] hover:bg-slate-50 hover:text-[#1E2657] transition-colors focus:ring-2 focus:ring-[#3B82F6] focus:ring-offset-1">
            <i class="fa fa-arrow-left mr-2"></i> Back to Student List
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-5 w-full">
        
        <!-- LEFT COLUMN: Profile & Details -->
        <div class="lg:col-span-1 space-y-6 lg:space-y-8">
            
            <div data-tone="blue" class="portal-panel overflow-hidden">
                <div class="flex items-start gap-3 p-4 sm:p-5">
                    <div class="grid place-items-center w-11 h-11 shrink-0 rounded-md bg-[var(--portal-tint)] text-[var(--portal-accent)] text-base font-bold">
                        {{ strtoupper(substr($student->first_name, 0, 1)) }}{{ strtoupper(substr($student->last_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                    <h2 class="text-base font-semibold">{{ $student->first_name }} {{ $student->last_name }}</h2>
                    <p class="text-sm text-slate-600 mt-0.5 mb-2 tabular-nums">ID: {{ $student->student_id_number ?? 'N/A' }}</p>
                    
                    @if($student->status === 'active')
                        <span class="portal-status portal-status--green">
                            <i class="fa fa-check-circle mr-1.5 mt-0.5"></i> Currently Enrolled
                        </span>
                    @else
                        <span class="portal-status">
                            <i class="fa fa-archive mr-1.5 mt-0.5"></i> Archived
                        </span>
                    @endif
                    </div>
                </div>

                <div class="p-6 border-t border-black/10 bg-[#F4F6FA]/50">
                    <h6 class="font-extrabold text-[#9CA0AF] text-[10px] uppercase tracking-widest mb-4">Medical & Academic Info</h6>
                    
                    <div class="space-y-3.5">
                        <div class="flex justify-between items-start">
                            <span class="text-[13px] font-extrabold text-[#6B7086] uppercase tracking-widest">Diagnosis:</span>
                            <span class="text-[13px] font-bold text-[#1E2657] text-right">{{ $student->diagnosis ?? 'Not Specified' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-[13px] font-extrabold text-[#6B7086] uppercase tracking-widest">Date of Birth:</span>
                            <span class="text-[13px] font-bold text-[#1E2657]">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('M j, Y') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-[13px] font-extrabold text-[#6B7086] uppercase tracking-widest">Gender:</span>
                            <span class="text-[13px] font-bold text-[#1E2657]">{{ $student->gender }}</span>
                        </div>
                        @if($student->learners_reference_number)
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-[13px] font-extrabold text-[#6B7086] uppercase tracking-widest">LRN:</span>
                            <span class="text-[13px] font-bold text-[#3B82F6]">{{ $student->learners_reference_number }}</span>
                        </div>
                        @endif
                    </div>

                    <div class="mt-6 pt-5 border-t border-black/10 border-dashed">
                        @php
                            $allDocs = $student->documents;
                            $hasDocs = $allDocs->isNotEmpty();
                        @endphp
                        <span class="flex items-center text-[11px] font-extrabold text-[#1E2657] mb-3 uppercase tracking-widest">
                            <i class="fa fa-folder-open mr-2 text-[#3B82F6]"></i> Documents
                            @if($allDocs->count() > 0)
                                <span class="ml-auto text-[10px] text-[#3B82F6] font-bold">({{ $allDocs->count() }})</span>
                            @endif
                        </span>
                        
                        @if($hasDocs)
                            <div class="space-y-2">
                                @foreach($allDocs as $doc)
                                <a href="{{ route('secure.student-document', $doc->id) }}" target="_blank" class="document-action w-full inline-flex items-center justify-between p-3 border rounded-lg text-[12px] font-extrabold transition-colors decoration-transparent">
                                    <div class="flex items-center gap-2 truncate">
                                        <i class="fa fa-file-lines shrink-0"></i>
                                        <span class="truncate">{{ $doc->original_name }}</span>
                                    </div>
                                    <i class="fa fa-arrow-down shrink-0 ml-2 text-slate-400"></i>
                                </a>
                                @endforeach
                            </div>
                        @else
                            <div class="bg-[#F4F6FA] border border-black/5 rounded-lg p-4 text-center">
                                <p class="text-[12px] font-medium text-[#9CA0AF] m-0">No documents uploaded.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg border border-black/15 p-6">
                <h6 class="font-extrabold text-[#9CA0AF] text-[10px] uppercase tracking-widest mb-4">Assigned Personnel</h6>
                
                <div class="flex items-center p-3.5 mb-3 bg-[#F4F6FA] border border-black/5 rounded-lg">
                    <div class="w-10 h-10 rounded-md bg-[#3B82F6]/10 text-[#3B82F6] flex items-center justify-center shrink-0 mr-3 border border-[#3B82F6]/20">
                        <i class="fa fa-chalkboard-teacher text-sm"></i>
                    </div>
                    <div>
                        <div class="text-[10px] font-extrabold text-[#9CA0AF] uppercase tracking-widest mb-0.5">Special Ed Teacher</div>
                        <div class="text-[13px] font-bold text-[#1E2657]">{{ $student->teacher->name ?? 'Unassigned' }}</div>
                    </div>
                </div>

                <div class="p-3.5 bg-[#F4F6FA] border border-black/5 rounded-lg">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-md bg-[#10B981]/10 text-[#10B981] flex items-center justify-center shrink-0 mr-3 border border-[#10B981]/20">
                            <i class="fa fa-heart text-sm"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[10px] font-extrabold text-[#9CA0AF] uppercase tracking-widest mb-0.5">Primary Guardian</div>
                            <div class="text-[13px] font-bold text-[#1E2657] truncate">{{ $student->guardian->name ?? 'Unassigned' }}</div>
                        </div>
                    </div>
                    @if($student->guardian)
                    <div class="mt-3 pt-2.5 border-t border-black/5 space-y-1.5 pl-1">
                        <div class="text-[11px] font-medium text-[#6B7086] flex items-center gap-2 truncate">
                            <i class="fa fa-envelope text-[#10B981] w-3.5 text-center shrink-0 text-[10px]"></i>
                            @if($student->guardian->email)
                            <a href="mailto:{{ $student->guardian->email }}" class="text-[#3B82F6] hover:underline truncate" title="{{ $student->guardian->email }}">{{ $student->guardian->email }}</a>
                            @else
                            <span class="text-[#9CA0AF] italic">No email on file</span>
                            @endif
                        </div>
                        <div class="text-[11px] font-medium text-[#6B7086] flex items-center gap-2">
                            <i class="fa fa-phone text-[#10B981] w-3.5 text-center shrink-0 text-[10px]"></i>
                            @if($student->guardian->contact_number)
                            <a href="tel:{{ $student->guardian->contact_number }}" class="text-[#1E2657] font-bold hover:underline">{{ $student->guardian->contact_number }}</a>
                            @else
                            <span class="text-[#9CA0AF] italic">No phone number on file</span>
                            @endif
                        </div>

                        <!-- Guardian MFA / Sign-In Method Toggle for Teacher (Dynamic Modal + AJAX) -->
                        <div class="mt-3 pt-2.5 border-t border-black/10 flex items-center justify-between gap-2"
                             x-data="{
                                 mfaEnabled: {{ $student->guardian->mfa_enabled ? 'true' : 'false' }},
                                 toggleMfa() {
                                     const willEnable = !this.mfaEnabled;
                                     window.confirmAction({
                                         title: willEnable ? 'Require Authenticator App Code?' : 'Switch to Standard Sign-In?',
                                         message: willEnable 
                                             ? 'Are you sure you want to require an Authenticator App code for <strong>{{ addslashes($student->guardian->name) }}</strong>?<br><br><span class=\'text-[12px] text-[#6B7086]\'>On their next sign-in, they will be asked to scan a QR code using an authenticator app (such as Google Authenticator).</span>' 
                                             : 'Are you sure you want to switch <strong>{{ addslashes($student->guardian->name) }}</strong> to Standard Password Sign-In?<br><br><span class=\'text-[12px] text-[#6B7086]\'>They will only need their username and password to log in. Any connected authenticator apps will be removed.</span>',
                                         confirmText: willEnable ? 'Require Authenticator' : 'Switch to Password Only',
                                         confirmColor: willEnable ? 'purple' : 'blue',
                                         icon: willEnable ? 'fa-shield-halved' : 'fa-unlock-alt',
                                         onConfirm: async () => {
                                             const response = await fetch('{{ route('guardians.toggle-mfa', $student->guardian->id) }}', {
                                                 method: 'PATCH',
                                                 headers: {
                                                     'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                     'Accept': 'application/json',
                                                     'Content-Type': 'application/json'
                                                 }
                                             });
                                             const data = await response.json();
                                             if (data.success) {
                                                 this.mfaEnabled = data.mfa_enabled;
                                                 window.showToast?.(data.message, data.mfa_enabled ? 'purple' : 'info');
                                             } else {
                                                 window.showToast(data.message || 'Action could not be completed.', 'error');
                                             }
                                         }
                                     });
                                 }
                             }">
                            <div>
                                <span class="text-[9px] font-extrabold text-[#9CA0AF] uppercase tracking-widest block">Sign-In Method</span>
                                <span x-show="mfaEnabled"
                                      x-cloak
                                      class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#8B5CF6] transition-colors duration-150">
                                    <i class="fa fa-shield-alt text-[10px]"></i> MFA Required
                                </span>
                                <span x-show="!mfaEnabled"
                                      x-cloak
                                      class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#3B82F6] transition-colors duration-150">
                                    <i class="fa fa-key text-[10px]"></i> Normal Sign-In
                                </span>
                            </div>
                            <button type="button"
                                    @click="toggleMfa()"
                                    class="px-2.5 py-1.5 bg-white border border-black/15 text-[11px] font-extrabold rounded-lg hover:bg-slate-50 transition-colors flex items-center gap-1.5 cursor-pointer"
                                    :class="mfaEnabled ? 'text-[#8B5CF6] hover:border-[#8B5CF6]/40' : 'text-[#3B82F6] hover:border-[#3B82F6]/40'"
                                    :title="mfaEnabled ? 'Switch to Normal Sign-In' : 'Require Two-Factor Authentication'">
                                <i class="fa text-xs" :class="mfaEnabled ? 'fa-shield-halved' : 'fa-unlock-alt'"></i>
                                <span x-text="mfaEnabled ? 'Disable MFA' : 'Enable MFA'"></span>
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: IEP Goals & Historical Longitudinal Comparison -->
        <div class="lg:col-span-2">
            <x-student-historical-comparison 
                :student="$student" 
                :past-archives="$pastArchives" 
                :active-school-year="$activeSchoolYear" 
                :is-admin="false" 
            />
        </div>
        
    </div>
</div>

@endsection