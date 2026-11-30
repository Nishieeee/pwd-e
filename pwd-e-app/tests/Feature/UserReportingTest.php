<?php

use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Candidate\EmployerShow;
use App\Livewire\Candidate\JobMatches;
use App\Livewire\Candidate\ShowProfile;
use App\Livewire\Employer\Talents;
use App\Livewire\ReportUserModal;
use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\JobPosting;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['candidate', 'employer', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

test('candidate can report an employer and sees report trigger on job matches and employer profile', function () {
    $candidate = User::factory()->verified()->create(['role' => 'candidate']);
    $candidate->assignRole('candidate');
    CandidateProfile::create(['user_id' => $candidate->id, 'headline' => 'Developer']);

    $employerUser = User::factory()->verified()->create(['role' => 'employer']);
    $employerUser->assignRole('employer');
    $employerProfile = EmployerProfile::create([
        'user_id' => $employerUser->id,
        'company_name' => 'Test Inclusive Co',
        'verified_at' => now(),
    ]);
    $job = JobPosting::create([
        'employer_profile_id' => $employerProfile->id,
        'title' => 'Accessibility QA',
        'description' => 'Test web apps.',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($candidate);

    Livewire::test(EmployerShow::class, ['employer' => $employerProfile])
        ->assertSee('Report Employer');

    Livewire::test(JobMatches::class, ['job' => $job->id])
        ->assertSee('Report');

    Livewire::test(ReportUserModal::class)
        ->call('openReportModal', $employerUser->id, 'Test Inclusive Co', 'employer_profile', $employerProfile->id)
        ->assertSet('showModal', true)
        ->set('reason', 'discriminatory_behavior')
        ->set('details', 'Refused reasonable interview accommodation after requesting FSL support.')
        ->call('submitReport')
        ->assertHasNoErrors()
        ->assertSet('showModal', false);

    $report = UserReport::first();
    expect($report)->not->toBeNull()
        ->and($report->reporter_id)->toBe($candidate->id)
        ->and($report->reported_user_id)->toBe($employerUser->id)
        ->and($report->reason)->toBe('discriminatory_behavior')
        ->and($report->status)->toBe(UserReport::STATUS_PENDING);

    // Duplicate pending report from same reporter is blocked
    Livewire::test(ReportUserModal::class)
        ->call('openReportModal', $employerUser->id, 'Test Inclusive Co', 'employer_profile', $employerProfile->id)
        ->set('reason', 'harassment_or_abuse')
        ->set('details', 'Submitting a second pending report before first is reviewed.')
        ->call('submitReport')
        ->assertHasErrors(['details']);
});

test('employer can report a candidate and candidate can report another candidate', function () {
    $employerUser = User::factory()->verified()->create(['role' => 'employer']);
    $employerUser->assignRole('employer');
    EmployerProfile::create(['user_id' => $employerUser->id, 'company_name' => 'Acme Co', 'verified_at' => now()]);

    $candidate1 = User::factory()->verified()->create(['role' => 'candidate']);
    $candidate1->assignRole('candidate');
    $profile1 = CandidateProfile::create(['user_id' => $candidate1->id, 'headline' => 'QA Engineer', 'visibility_settings' => ['is_discoverable' => true]]);

    $candidate2 = User::factory()->verified()->create(['role' => 'candidate']);
    $candidate2->assignRole('candidate');
    CandidateProfile::create(['user_id' => $candidate2->id, 'headline' => 'Designer']);

    $this->actingAs($employerUser);

    Livewire::test(ShowProfile::class, ['candidateProfile' => $profile1])
        ->assertSee('Report Candidate');

    Livewire::test(Talents::class)
        ->assertSee('Report Candidate');

    Livewire::test(ReportUserModal::class)
        ->call('openReportModal', $candidate1->id, $candidate1->name, 'candidate_profile', $profile1->id)
        ->set('reason', 'misleading_information')
        ->set('details', 'Uploaded forged employment credentials during screening.')
        ->call('submitReport')
        ->assertHasNoErrors();

    // Candidate reporting another candidate
    $this->actingAs($candidate2);

    Livewire::test(ReportUserModal::class)
        ->call('openReportModal', $candidate1->id, $candidate1->name, 'candidate_profile', $profile1->id)
        ->set('reason', 'harassment_or_abuse')
        ->set('details', 'Sent abusive messages during a community session.')
        ->call('submitReport')
        ->assertHasNoErrors();

    // Cannot report self
    Livewire::test(ReportUserModal::class)
        ->call('openReportModal', $candidate2->id, $candidate2->name)
        ->assertSet('showModal', false);

    expect(UserReport::count())->toBe(2);
});

test('admin can review and resolve or dismiss user reports on admin dashboard', function () {
    $admin = User::factory()->verified()->create(['role' => 'admin']);
    $admin->assignRole('admin');

    $reporter = User::factory()->verified()->create(['role' => 'candidate']);
    $reporter->assignRole('candidate');

    $reported = User::factory()->verified()->create(['role' => 'employer']);
    $reported->assignRole('employer');
    EmployerProfile::create(['user_id' => $reported->id, 'company_name' => 'Bad Actor Corp']);

    $report = UserReport::create([
        'reporter_id' => $reporter->id,
        'reported_user_id' => $reported->id,
        'context_type' => 'employer_profile',
        'reason' => 'accessibility_noncompliance',
        'details' => 'Workplace does not have the advertised wheelchair ramp.',
        'status' => UserReport::STATUS_PENDING,
    ]);

    $this->actingAs($admin);

    Livewire::test(AdminDashboard::class)
        ->assertSee('User & Employer Compliance Reports')
        ->assertSee('Bad Actor Corp')
        ->call('openReportModal', $report->id)
        ->assertSee('Workplace does not have the advertised wheelchair ramp.')
        ->set('reportAdminNotes', 'Issued compliance warning to employer.')
        ->call('resolveUserReport', 'resolved')
        ->assertSet('reviewingReportId', null);

    expect($report->fresh()->status)->toBe(UserReport::STATUS_RESOLVED)
        ->and($report->fresh()->admin_notes)->toBe('Issued compliance warning to employer.')
        ->and($report->fresh()->reviewed_by)->toBe($admin->id);
});
