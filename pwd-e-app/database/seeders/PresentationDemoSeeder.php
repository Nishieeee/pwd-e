<?php

namespace Database\Seeders;

use App\Models\AccessibilityLog;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\JobPosting;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\WorkforceRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

/**
 * Fills the screens that the base seeders leave empty so the SE1 demo can show
 * every state without registering accounts live. Safe to run repeatedly.
 */
class PresentationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@pwd-e.local')->first()
            ?? User::where('role', 'admin')->first();

        $this->seedPendingVerifications();
        $this->seedApplicationPipeline();
        $this->seedWorkforceRecords();
        $this->seedNotifications();
        $this->seedAuditEntries($admin);
        $this->seedAccessibilityLogs();

        $this->command?->info('Presentation demo data ready: pending verifications, pipeline statuses, workforce, notifications, audit and accessibility logs.');
    }

    private function seedPendingVerifications(): void
    {
        $pwdDocument = $this->sampleDocument('pwd_ids');
        $medCertDocument = $this->sampleDocument('medical_certificates');

        $pendingCandidate = $this->demoUser('demo.pending.candidate@pwd-e.local', 'candidate', 'pending', [
            'name' => 'Liza Dela Cruz',
            'first_name' => 'Liza',
            'last_name' => 'Dela Cruz',
            'pwd_id_number' => 'RR-2026-0001234',
            'pwd_document_type' => 'pwd_id',
        ]);

        CandidateProfile::firstOrCreate(
            ['user_id' => $pendingCandidate->id],
            [
                'headline' => 'Junior Records Officer',
                'disability_types' => ['Physical / Motor'],
                'city' => 'Zamboanga City',
                'province' => 'Zamboanga del Sur',
                'skills' => ['Records Management', 'Data Entry', 'Customer Service'],
                'visibility_settings' => ['is_discoverable' => true],
            ]
        );

        VerificationRequest::firstOrCreate(
            ['user_id' => $pendingCandidate->id, 'type' => 'pwd_id'],
            [
                'id_number' => 'RR-2026-0001234',
                'document_path' => $pwdDocument,
                'status' => 'pending',
            ]
        );

        $medCertCandidate = $this->demoUser('demo.pending.medcert@pwd-e.local', 'candidate', 'pending', [
            'name' => 'Marco Villanueva',
            'first_name' => 'Marco',
            'last_name' => 'Villanueva',
            'pwd_document_type' => 'medical_certificate',
        ]);

        CandidateProfile::firstOrCreate(
            ['user_id' => $medCertCandidate->id],
            [
                'headline' => 'Warehouse Inventory Assistant',
                'disability_types' => ['Hearing / Hard of Hearing'],
                'city' => 'Zamboanga City',
                'province' => 'Zamboanga del Sur',
                'visibility_settings' => ['is_discoverable' => true],
            ]
        );

        VerificationRequest::firstOrCreate(
            ['user_id' => $medCertCandidate->id, 'type' => 'medical_certificate'],
            [
                'document_path' => $medCertDocument,
                'status' => 'pending',
            ]
        );

        $needsDocs = $this->demoUser('demo.needsdocs@pwd-e.local', 'candidate', 'pending', [
            'name' => 'Ana Reyes',
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'pwd_document_type' => 'pwd_id',
        ]);

        CandidateProfile::firstOrCreate(
            ['user_id' => $needsDocs->id],
            [
                'headline' => 'Customer Support Associate',
                'disability_types' => ['Visual / Low Vision'],
                'city' => 'Zamboanga City',
                'visibility_settings' => ['is_discoverable' => true],
            ]
        );

        VerificationRequest::firstOrCreate(
            ['user_id' => $needsDocs->id, 'type' => 'pwd_id'],
            [
                'document_path' => $pwdDocument,
                'status' => 'needs_more_docs',
                'rejection_reason' => 'The uploaded PWD ID photo is blurred. Please re-upload a clear photo of the front side.',
            ]
        );

        $rejected = $this->demoUser('demo.rejected@pwd-e.local', 'candidate', 'rejected', [
            'name' => 'Ramon Santos',
            'first_name' => 'Ramon',
            'last_name' => 'Santos',
        ]);

        CandidateProfile::firstOrCreate(
            ['user_id' => $rejected->id],
            [
                'headline' => 'Delivery Helper',
                'disability_types' => ['Physical / Motor'],
                'city' => 'Zamboanga City',
            ]
        );

        VerificationRequest::firstOrCreate(
            ['user_id' => $rejected->id, 'type' => 'pwd_id'],
            [
                'status' => 'rejected',
                'rejection_reason' => 'The submitted ID number does not match the document. Please re-submit with the correct PWD ID.',
            ]
        );

        $pendingEmployer = $this->demoUser('demo.pending.employer@pwd-e.local', 'employer', 'pending', [
            'name' => 'Harbor Light Trading',
            'first_name' => 'Harbor',
            'last_name' => 'Light',
        ]);

        EmployerProfile::firstOrCreate(
            ['user_id' => $pendingEmployer->id],
            [
                'company_name' => 'Harbor Light Trading',
                'company_type' => 'Small and Medium Enterprise',
                'industry' => 'Retail and Distribution',
                'city' => 'Zamboanga City',
                'province' => 'Zamboanga del Sur',
                'workforce_total' => 24,
            ]
        );

        $employerRequest = VerificationRequest::firstOrCreate(
            ['user_id' => $pendingEmployer->id, 'type' => 'business_permit'],
            [
                'id_number' => 'BP-2026-004512',
                'document_path' => 'documents/permits/sample_permit.pdf',
                'status' => 'pending',
            ]
        );

        // Administrators cannot approve a business registration review without a
        // document on file, so keep the demo request attached to the sample permit.
        if (empty($employerRequest->document_path)) {
            $employerRequest->update(['document_path' => 'documents/permits/sample_permit.pdf']);
        }
    }

    private function seedApplicationPipeline(): void
    {
        $employer = EmployerProfile::withCount('jobPostings')
            ->orderByDesc('job_postings_count')
            ->first();

        if (! $employer) {
            return;
        }

        $jobs = JobPosting::where('employer_profile_id', $employer->id)
            ->where('status', 'published')
            ->orderBy('id')
            ->take(3)
            ->get();

        if ($jobs->isEmpty()) {
            return;
        }

        $statuses = [
            'applied' => ['subtext' => 'Application received', 'score' => 91.5],
            'under_review' => ['subtext' => 'Employer is reviewing your profile', 'score' => 88.0],
            'shortlisted' => ['subtext' => 'Shortlisted for interview', 'score' => 86.5],
            'interview' => ['subtext' => 'Interview invitation received', 'score' => 84.0],
            'offered' => ['subtext' => 'Formal job offer received', 'score' => 82.5],
            'hired' => ['subtext' => 'Offer accepted and hired', 'score' => 80.0],
            'rejected' => ['subtext' => 'Application declined', 'score' => 74.0],
        ];

        $index = 0;
        foreach ($statuses as $status => $meta) {
            $index++;
            $user = $this->demoUser('demo.pipeline.'.$status.'@pwd-e.local', 'candidate', 'active', [
                'name' => 'Pipeline Demo '.ucfirst(str_replace('_', ' ', $status)),
                'first_name' => 'Pipeline',
                'last_name' => ucfirst($status),
                'verified_at' => now(),
                'pwd_id_number' => 'RR-2026-00990'.$index,
                'pwd_document_type' => 'pwd_id',
            ]);

            $profile = CandidateProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'headline' => 'Demo candidate — '.str_replace('_', ' ', $status),
                    'disability_types' => ['Physical / Motor'],
                    'city' => 'Zamboanga City',
                    'province' => 'Zamboanga del Sur',
                    'skills' => ['Communication', 'Customer Service', 'Microsoft Office'],
                    'visibility_settings' => ['is_discoverable' => true],
                ]
            );

            $job = $jobs[$index % $jobs->count()];

            $application = Application::firstOrCreate(
                [
                    'candidate_profile_id' => $profile->id,
                    'job_posting_id' => $job->id,
                ],
                [
                    'status' => $status,
                    'status_subtext' => $meta['subtext'],
                    'cover_letter' => 'I am interested in this role and have attached my accessibility profile for review.',
                    'fit_score_at_apply' => $meta['score'],
                    'applied_at' => now()->subDays(14 - $index),
                ]
            );

            if ($status === 'interview') {
                $application->update([
                    'interview_at' => now()->addDays(3)->setTime(10, 0),
                    'interview_location' => 'PWD-E Accessible Virtual Room',
                    'interview_url' => 'https://meet.google.com/pwde-demo-interview',
                    'interview_accommodations' => 'Filipino Sign Language interpreter and captioned meeting enabled.',
                ]);
            }

            if ($status === 'offered') {
                $application->update([
                    'offer_extended_at' => now()->subDay(),
                    'offer_details' => [
                        'salary' => 32000,
                        'pay_period' => 'monthly',
                        'employment_type' => 'full_time',
                        'work_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                        'shift_start' => '08:00',
                        'shift_end' => '17:00',
                        'is_flexible' => false,
                        'start_date' => now()->addWeeks(2)->format('Y-m-d'),
                        'expires_at' => now()->addDays(6)->format('Y-m-d'),
                        'accommodations' => 'Step-free access, adjustable desk, and screen-reader ready workstation.',
                        'notes' => 'We are pleased to extend this offer for the demo presentation.',
                    ],
                ]);
            }

            if ($status === 'rejected') {
                $application->update([
                    'rejected_at' => now()->subDays(2),
                    'rejection_reason' => 'The role requires a certification that is not yet on the profile. We encourage re-applying after completing training.',
                ]);
            }
        }
    }

    private function seedWorkforceRecords(): void
    {
        $employer = EmployerProfile::withCount('jobPostings')
            ->orderByDesc('job_postings_count')
            ->first();

        if (! $employer) {
            return;
        }

        $hiredApplication = Application::with('candidateProfile')
            ->where('status', 'hired')
            ->whereHas('jobPosting', fn ($q) => $q->where('employer_profile_id', $employer->id))
            ->latest()
            ->first();

        if ($hiredApplication && $hiredApplication->candidateProfile) {
            WorkforceRecord::firstOrCreate(
                ['application_id' => $hiredApplication->id],
                [
                    'employer_profile_id' => $employer->id,
                    'candidate_profile_id' => $hiredApplication->candidate_profile_id,
                    'hired_at' => now()->subMonths(4),
                    'pwd_verified' => true,
                    'annual_wage' => 384000,
                    'separation_status' => 'active',
                ]
            );
        }

        $additional = CandidateProfile::whereHas('user', fn ($q) => $q->where('role', 'candidate')->where('status', 'active')
            ->where('email', 'not like', 'demo.pipeline.%'))
            ->whereNotIn('id', WorkforceRecord::where('employer_profile_id', $employer->id)->pluck('candidate_profile_id'))
            ->take(2)
            ->get();

        $wages = [336000, 300000];
        foreach ($additional as $i => $profile) {
            WorkforceRecord::firstOrCreate(
                [
                    'employer_profile_id' => $employer->id,
                    'candidate_profile_id' => $profile->id,
                ],
                [
                    'application_id' => null,
                    'hired_at' => now()->subMonths(8 - $i),
                    'pwd_verified' => true,
                    'annual_wage' => $wages[$i] ?? 288000,
                    'separation_status' => 'active',
                ]
            );
        }
    }

    private function seedNotifications(): void
    {
        if (DB::table('notifications')->where('type', 'demo.seed')->exists()) {
            return;
        }

        $candidate = User::where('email', 'candidate1@pwd-e.local')->first()
            ?? User::where('role', 'candidate')->where('status', 'active')->first();

        if (! $candidate) {
            return;
        }

        $rows = [
            [
                'type' => 'application_status',
                'status' => 'interview',
                'job_title' => 'Frontend Developer (Accessible Web)',
                'action_url' => route('candidate.applications'),
            ],
            [
                'type' => 'job_invitation',
                'job_title' => 'Data Encoder',
                'employer_name' => 'BrightPath Technology Solutions',
                'action_url' => route('candidate.jobs'),
            ],
            [
                'type' => 'application_status',
                'status' => 'rejected',
                'job_title' => 'Customer Support Associate',
                'note' => 'The role was filled by an internal candidate.',
            ],
        ];

        foreach ($rows as $i => $data) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'demo.seed',
                'notifiable_type' => User::class,
                'notifiable_id' => $candidate->id,
                'data' => json_encode($data),
                'read_at' => null,
                'created_at' => now()->subHours(6 - $i),
                'updated_at' => now()->subHours(6 - $i),
            ]);
        }
    }

    private function seedAuditEntries(?User $admin): void
    {
        if (! $admin || ! class_exists(Activity::class) || Activity::where('log_name', 'demo')->exists()) {
            return;
        }

        $candidate = User::where('email', 'candidate1@pwd-e.local')->first()
            ?? User::where('role', 'candidate')->first();

        $entries = [
            ['event' => 'approved', 'description' => 'Approved PWD ID verification for a candidate account.'],
            ['event' => 'suspended', 'description' => 'Suspended an account pending compliance review.'],
            ['event' => 'updated', 'description' => 'Updated the statutory PWD wage tax deduction rate to 20%.'],
            ['event' => 'reviewed', 'description' => 'Requested clearer business permit documents from an employer.'],
        ];

        foreach ($entries as $entry) {
            $activity = activity('demo')
                ->causedBy($admin)
                ->event($entry['event'])
                ->withProperties(['seeded' => true]);

            if ($candidate) {
                $activity->performedOn($candidate);
            }

            $activity->log($entry['description']);
        }
    }

    private function seedAccessibilityLogs(): void
    {
        $findings = [
            ['page' => '/', 'metric' => 'color-contrast', 'severity' => 'error', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 1.4.3', 'help' => 'Hero eyebrow text contrast measured 3.9:1 against the gradient background.'],
            ['page' => '/jobs', 'metric' => 'aria-label', 'severity' => 'warning', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 4.1.2', 'help' => 'Filter icon button is missing an accessible name.'],
            ['page' => '/jobs/matches', 'metric' => 'keyboard-focus', 'severity' => 'warning', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 2.1.1', 'help' => 'Match breakdown drawer does not return focus to its trigger.'],
            ['page' => '/profile/builder', 'metric' => 'form-label', 'severity' => 'error', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 3.3.2', 'help' => 'Text scale slider has no programmatic label association.'],
            ['page' => '/jobs/1/apply', 'metric' => 'target-size', 'severity' => 'warning', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 2.5.5', 'help' => 'Remove-file chip measures 40x40 px; minimum target is 44x44 px.'],
            ['page' => '/employer/jobs/1/applicants', 'metric' => 'aria-live', 'severity' => 'info', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 4.1.3', 'help' => 'Status filter updates are announced politely; no change required.'],
            ['page' => '/register', 'metric' => 'color-contrast', 'severity' => 'error', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 1.4.3', 'help' => 'Required-field asterisk uses a low-contrast red on the tinted card.'],
            ['page' => '/employer/workforce', 'metric' => 'screen-reader-report', 'severity' => 'warning', 'source' => 'user_report', 'rule' => 'Manual NVDA review', 'help' => 'Tax deduction total is announced before its table caption.'],
            ['page' => '/admin', 'metric' => 'landmark-structure', 'severity' => 'info', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 1.3.1', 'help' => 'Admin dashboard exposes one main landmark and one navigation landmark.'],
            ['page' => '/about', 'metric' => 'heading-order', 'severity' => 'warning', 'source' => 'automated', 'rule' => 'WCAG 2.1 AA 1.3.1', 'help' => 'Section jumps from h2 to h4 in the accessibility commitments grid.'],
        ];

        foreach ($findings as $i => $finding) {
            AccessibilityLog::firstOrCreate(
                [
                    'page' => $finding['page'],
                    'metric' => $finding['metric'],
                    'source' => $finding['source'],
                ],
                [
                    'severity' => $finding['severity'],
                    'details' => [
                        'rule' => $finding['rule'],
                        'help' => $finding['help'],
                        'seeded' => true,
                    ],
                    'created_at' => now()->subHours(30 - $i),
                ]
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function demoUser(string $email, string $role, string $status, array $attributes): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            array_merge([
                'name' => 'Demo User',
                'first_name' => 'Demo',
                'last_name' => ucfirst($role),
                'password' => 'password',
                'role' => $role,
                'status' => $status,
                'email_verified_at' => now(),
            ], $attributes)
        );

        $roleModel = Role::where('name', $role)->where('guard_name', 'web')->first();
        if ($roleModel) {
            $user->syncRoles([$role]);
        }

        return $user;
    }

    private function sampleDocument(string $directory): ?string
    {
        $files = glob(storage_path('app/private/documents/'.$directory.'/*')) ?: [];

        if ($files === []) {
            return null;
        }

        return 'documents/'.$directory.'/'.basename($files[0]);
    }
}
