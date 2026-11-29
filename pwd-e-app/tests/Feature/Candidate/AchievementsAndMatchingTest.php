<?php

use App\Livewire\Candidate\Apply;
use App\Livewire\Candidate\JobMatches;
use App\Livewire\Candidate\ProfileBuilder;
use App\Livewire\Candidate\ShowProfile;
use App\Livewire\Employer\Talents;
use App\Models\Accommodation;
use App\Models\Application;
use App\Models\CandidateAchievement;
use App\Models\CandidateProfile;
use App\Models\EmployerProfile;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\Matching\MatchScorer;
use App\Services\Resume\ResumeParserService;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['candidate', 'employer', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

test('candidate can save hackathon and ctf achievements in profile builder, view them on profile, and be discovered in employer talent search', function () {
    Storage::fake('public');

    $candidate = User::factory()->create([
        'name' => 'Alex Dev',
        'first_name' => 'Alex',
        'last_name' => 'Dev',
        'role' => 'candidate',
        'status' => 'active',
        'verified_at' => now(),
    ]);
    $candidate->assignRole('candidate');

    $profile = CandidateProfile::create([
        'user_id' => $candidate->id,
        'disability_type' => 'Motor/Physical',
        'disability_types' => ['Motor/Physical'],
    ]);

    Livewire::actingAs($candidate)
        ->test(ProfileBuilder::class, ['step' => 2])
        ->set('achievements.0.title', '1st Place National Accessibility Hackathon')
        ->set('achievements.0.issuer', 'DICT & Google Developer Groups')
        ->set('achievements.0.category', CandidateAchievement::CATEGORY_COMPETITION)
        ->set('achievements.0.year_achieved', '2025')
        ->set('achievements.0.description', 'Built accessible Laravel and React WCAG scanner')
        ->call('addAchievement')
        ->set('achievements.1.title', 'Grand Champion Collegiate Capture the Flag (CTF)')
        ->set('achievements.1.issuer', 'Philippine Cyber Defense')
        ->set('achievements.1.category', CandidateAchievement::CATEGORY_COMPETITION)
        ->set('achievements.1.year_achieved', '2024')
        ->set('achievements.1.description', 'Solved web exploitation and reverse engineering challenges')
        ->call('saveDraftAndExit')
        ->assertHasNoErrors();

    expect($profile->achievements()->count())->toBe(2)
        ->and($profile->achievements()->pluck('title')->all())
        ->toContain('1st Place National Accessibility Hackathon')
        ->toContain('Grand Champion Collegiate Capture the Flag (CTF)');

    // Visible on candidate's public/employer-facing profile
    Livewire::actingAs($candidate)
        ->test(ShowProfile::class)
        ->assertSee('Achievements, Hackathons & Awards')
        ->assertSee('1st Place National Accessibility Hackathon')
        ->assertSee('Grand Champion Collegiate Capture the Flag (CTF)');

    // Discoverable by employer searching "Hackathon" or "CTF" in Talent Discovery
    $employer = User::factory()->create([
        'role' => 'employer',
        'status' => 'active',
        'verified_at' => now(),
    ]);
    $employer->assignRole('employer');
    $empProfile = EmployerProfile::create([
        'user_id' => $employer->id,
        'company_name' => 'CyberScale Tech Inc.',
    ]);
    JobPosting::create([
        'employer_profile_id' => $empProfile->id,
        'title' => 'Application Security Developer',
        'description' => 'Build accessible Laravel applications and conduct security reviews.',
        'required_skills' => ['Laravel', 'React'],
        'status' => 'published',
        'published_at' => now(),
    ]);

    Livewire::actingAs($employer)
        ->test(Talents::class)
        ->set('search', 'Capture the Flag')
        ->assertSee('Alex Dev')
        ->assertSee('2 Awards')
        ->assertSee('% Match')
        ->assertSee('Application Security Developer')
        ->assertDontSee('Hide Match Breakdown');
});

test('resume parser extracts hackathons, ctfs, and academic honors into achievements', function () {
    $resumeText = <<<'TXT'
Marco Villanueva
Full-Stack Software Developer
Email: marco.dev@example.com
Phone: +63 917 555 0199

Skills:
PHP, Laravel, Python, Docker

Achievements & Awards:
- 1st Place Regional Civic Tech Hackathon - DICT Region IX (2025)
- Top 3 Finalist National Capture the Flag (CTF) - ROOTCON (2024)
- Magna Cum Laude - Western Mindanao State University (2025)
TXT;

    $parsed = app(ResumeParserService::class)->extractProfileData($resumeText, 'marco_resume.txt');

    expect($parsed['achievements'])->toHaveCount(3)
        ->and($parsed['achievements'][0]['title'])->toContain('1st Place Regional Civic Tech Hackathon')
        ->and($parsed['achievements'][0]['category'])->toBe(CandidateAchievement::CATEGORY_COMPETITION)
        ->and($parsed['achievements'][1]['title'])->toContain('Top 3 Finalist National Capture the Flag (CTF)')
        ->and($parsed['achievements'][2]['category'])->toBe(CandidateAchievement::CATEGORY_ACADEMIC);
});

test('hackathon and ctf achievements measurably boost software developer job match score and breakdown', function () {
    $acc = Accommodation::firstOrCreate(['name' => 'Remote work option'], ['category' => 'flexible_work']);

    $employer = User::factory()->create(['role' => 'employer', 'status' => 'active', 'verified_at' => now()]);
    $employer->assignRole('employer');
    $empProfile = EmployerProfile::create([
        'user_id' => $employer->id,
        'company_name' => 'DevCore Systems PH',
    ]);

    $job = JobPosting::create([
        'employer_profile_id' => $empProfile->id,
        'title' => 'Junior Software & Security Engineer',
        'description' => 'Build secure Laravel web services and perform application security testing.',
        'employment_type' => 'full_time',
        'work_arrangement' => 'remote',
        'location' => 'Makati City',
        'required_skills' => ['Laravel', 'PHP', 'Python', 'Docker'],
        'status' => 'published',
        'published_at' => now(),
    ]);
    $job->accommodations()->sync([$acc->id]);

    // Baseline candidate with 2 of 4 skills and NO achievements
    $baseUser = User::factory()->create(['role' => 'candidate', 'status' => 'active', 'verified_at' => now()]);
    $baseUser->assignRole('candidate');
    $baseProfile = CandidateProfile::create([
        'user_id' => $baseUser->id,
        'skills' => ['Laravel', 'PHP'],
    ]);
    $baseProfile->accessibilityNeeds()->create(['accommodation_id' => $acc->id, 'is_required' => true, 'visible_to_employers' => true]);

    // Achiever candidate with identical 2 explicit skills PLUS Hackathon & CTF wins mentioning Python
    $winnerUser = User::factory()->create([
        'role' => 'candidate',
        'status' => 'active',
        'verified_at' => now(),
        'pwd_id_number' => 'PWD-WIN-2026-001',
    ]);
    $winnerUser->assignRole('candidate');
    $winnerProfile = CandidateProfile::create([
        'user_id' => $winnerUser->id,
        'skills' => ['Laravel', 'PHP'],
    ]);
    $winnerProfile->accessibilityNeeds()->create(['accommodation_id' => $acc->id, 'is_required' => true, 'visible_to_employers' => true]);
    $winnerProfile->achievements()->create([
        'title' => '1st Place National Software Hackathon',
        'issuer' => 'GDG Philippines',
        'category' => CandidateAchievement::CATEGORY_COMPETITION,
        'year_achieved' => '2025',
        'description' => 'Developed Python & Laravel automation platform',
    ]);
    $winnerProfile->achievements()->create([
        'title' => 'Champion University Capture the Flag (CTF)',
        'issuer' => 'CyberPH',
        'category' => CandidateAchievement::CATEGORY_COMPETITION,
        'year_achieved' => '2024',
        'description' => 'Web security & vulnerability analysis',
    ]);

    $scorer = app(MatchScorer::class);
    $baseScores = $scorer->score($baseProfile->id, $job->id);
    $winnerScores = $scorer->score($winnerProfile->id, $job->id);

    expect($winnerScores['skills_score'])->toBeGreaterThan($baseScores['skills_score'])
        ->and($winnerScores['total_score'])->toBeGreaterThan($baseScores['total_score'])
        ->and((int) round($winnerScores['total_score'] * 100))->toBeGreaterThanOrEqual(90);

    // JobMatches surfaces the higher score & dedicated Achievements, Hackathons & Awards breakdown pillar
    Livewire::actingAs($winnerUser)
        ->test(JobMatches::class, ['job' => $job->id])
        ->assertSee('Achievements, Hackathons & Awards')
        ->assertSee('2 Role-Relevant')
        ->assertSee('1st Place National Software Hackathon');

    // Applying via Apply component records the boosted fit_score_at_apply
    Livewire::actingAs($winnerUser)
        ->test(Apply::class, ['job' => $job])
        ->set('includeResume', false)
        ->call('submit')
        ->assertHasNoErrors();

    $application = Application::where('candidate_profile_id', $winnerProfile->id)->where('job_posting_id', $job->id)->first();
    expect($application)->not->toBeNull()
        ->and((float) $application->fit_score_at_apply)->toBeGreaterThan((float) round($baseScores['total_score'] * 100, 2));

    // Employer Talent Discovery displays job match % for candidates and supports sorting by Highest Job Match %
    Livewire::actingAs($employer)
        ->test(Talents::class)
        ->set('matchJobFilter', (string) $job->id)
        ->set('sort', 'match_desc')
        ->assertSee(round($winnerScores['total_score'] * 100).'% Match')
        ->assertSee('Junior Software & Security Engineer');
});
