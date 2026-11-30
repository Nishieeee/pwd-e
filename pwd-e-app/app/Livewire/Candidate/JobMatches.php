<?php

namespace App\Livewire\Candidate;

use App\Models\Accommodation;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\JobPosting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.candidate')]
class JobMatches extends Component
{
    public string $search = '';

    public string $workArrangement = 'all';

    public bool $smartMatch = false;

    public array $selectedAccommodations = [];

    public ?int $selectedJobId = null;

    public bool $isFullScreen = false;

    public ?string $applicationSuccessMessage = null;

    public function mount(?int $job = null): void
    {
        $candidateProfile = Auth::user()?->candidateProfile;

        // Default to the 3 selected accommodations from candidate profile shown in Figma
        if ($candidateProfile) {
            $topNeeds = $candidateProfile->accessibilityNeeds()
                ->whereHas('accommodation', fn ($q) => $q->whereIn('name', [
                    'Wheelchair Ramp Access',
                    'Screen Reader Compatibility',
                    'FSL Bilingual Staff',
                ]))
                ->pluck('accommodation_id')
                ->map(fn ($id) => (string) $id)
                ->toArray();

            $this->selectedAccommodations = ! empty($topNeeds)
                ? $topNeeds
                : $candidateProfile->accessibilityNeeds()->take(3)->pluck('accommodation_id')->map(fn ($id) => (string) $id)->toArray();
        }

        // If specific job requested or set default to first job
        if ($job) {
            $this->selectedJobId = $job;
        } else {
            // Pick first job matching OpenPath Digital or first available
            $firstJob = JobPosting::where('status', 'published')
                ->whereHas('employerProfile', fn ($q) => $q->where('company_name', 'like', '%OpenPath%'))
                ->first()
                ?? JobPosting::where('status', 'published')->first();

            $this->selectedJobId = $firstJob?->id;
        }
    }

    public function selectJob(int $jobId): void
    {
        $this->selectedJobId = $jobId;
        $this->applicationSuccessMessage = null;
    }

    public function clearSelectedJob(): void
    {
        $this->selectedJobId = null;
    }

    public function toggleSmartMatch(): void
    {
        $this->smartMatch = ! $this->smartMatch;
    }

    public function resetToSavedProfile(): void
    {
        $candidateProfile = Auth::user()?->candidateProfile;
        if ($candidateProfile) {
            $topNeeds = $candidateProfile->accessibilityNeeds()
                ->whereHas('accommodation', fn ($q) => $q->whereIn('name', [
                    'Wheelchair Ramp Access',
                    'Screen Reader Compatibility',
                    'FSL Bilingual Staff',
                ]))
                ->pluck('accommodation_id')
                ->map(fn ($id) => (string) $id)
                ->toArray();

            $this->selectedAccommodations = ! empty($topNeeds)
                ? $topNeeds
                : $candidateProfile->accessibilityNeeds()->take(3)->pluck('accommodation_id')->map(fn ($id) => (string) $id)->toArray();
        }
    }

    public function toggleFullScreen(): void
    {
        $this->isFullScreen = ! $this->isFullScreen;
    }

    public function applyForJob(int $jobId): void
    {
        $user = Auth::user();
        $candidateProfile = $user->candidateProfile;

        if (! $candidateProfile) {
            return;
        }

        $job = JobPosting::with('employerProfile')->find($jobId);
        if (! $job || $job->status !== 'published' || ($job->closes_at && $job->closes_at->isPast())) {
            $this->applicationSuccessMessage = 'This job posting is no longer accepting applications.';
            return;
        }

        if ($user->isLinkedToEmployerProfile($job->employer_profile_id)) {
            $this->applicationSuccessMessage = 'You cannot apply to a job posting from an employer account linked to your profile.';
            return;
        }

        $existing = Application::where('candidate_profile_id', $candidateProfile->id)
            ->where('job_posting_id', $jobId)
            ->whereNotIn('status', ['withdrawn', 'closed', 'rejected'])
            ->latest()
            ->first();

        if ($existing) {
            if ($existing->status === 'hired') {
                $workforceRecord = \App\Models\WorkforceRecord::where('application_id', $existing->id)->first();
                if (! $workforceRecord || $workforceRecord->separation_status !== 'acknowledged') {
                    $this->applicationSuccessMessage = 'You are currently employed or under active separation review for this position.';
                    return;
                }
            } else {
                $this->applicationSuccessMessage = 'You already have an active application submitted for this role on '.($existing->applied_at ? $existing->applied_at->format('M d, Y') : 'recently').'.';
                return;
            }
        }

        $previousApp = Application::where('candidate_profile_id', $candidateProfile->id)
            ->where('job_posting_id', $jobId)
            ->latest()
            ->first();

        $match = $candidateProfile->jobMatches()->where('job_posting_id', $jobId)->first();
        if ($match) {
            $fitScore = (float) round($match->total_score * 100, 2);
        } else {
            try {
                $scorer = app(\App\Services\Matching\MatchScorer::class);
                $scores = $scorer->score($candidateProfile->id, $jobId);
                $fitScore = (float) round(($scores['total_score'] ?? 0.0) * 100, 2);
            } catch (\Throwable $e) {
                $fitScore = null;
            }
        }

        $materials = [
            'biodata' => true,
            'resume' => ! empty($candidateProfile->resume_pdf_path),
            'fsl_video' => ! empty($candidateProfile->fsl_video_path),
        ];

        Application::create([
            'candidate_profile_id' => $candidateProfile->id,
            'job_posting_id' => $jobId,
            'reapplied_from_id' => $previousApp?->id,
            'status' => 'applied',
            'status_subtext' => Application::computeStatusSubtext(Application::STATUS_APPLIED),
            'resume_path' => $candidateProfile->resume_pdf_path,
            'fsl_video_path' => $candidateProfile->fsl_video_path,
            'application_materials' => $materials,
            'fit_score_at_apply' => $fitScore,
            'applied_at' => Carbon::now(),
        ]);

        // Auto-accept pending job invitation for this role if one existed
        \App\Models\JobInvitation::where('candidate_profile_id', $candidateProfile->id)
            ->where('job_posting_id', $jobId)
            ->where('status', 'pending')
            ->update(['status' => 'accepted']);

        // Notify employer
        $employerUser = $job->employerProfile?->user;
        if ($employerUser) {
            $employerUser->notify(new \App\Notifications\ApplicationReceived(
                candidateName: $user->name,
                jobTitle: $job->title,
                applicationUrl: route('employer.jobs.index'),
            ));
        }

        $this->applicationSuccessMessage = "Application submitted successfully to {$job->employerProfile->company_name}! You can track it in Applications.";
        $this->dispatch('application-submitted');
    }

    public function render()
    {
        $user = Auth::user();
        $candidateProfile = $user?->candidateProfile ?? CandidateProfile::firstOrCreate(['user_id' => $user->id]);
        $relationsToLoad = ['workExperiences', 'trainings', 'certifications', 'accessibilityNeeds', 'jobMatches'];
        if (\Illuminate\Support\Facades\Schema::hasTable('candidate_achievements')) {
            $relationsToLoad[] = 'achievements';
        }
        $candidateProfile->loadMissing($relationsToLoad);

        $scorer = app(\App\Services\Matching\ProfileMatchScorer::class);
        $matchesByJobId = $candidateProfile->jobMatches->keyBy('job_posting_id');

        // Base query
        $query = JobPosting::where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('closes_at')->orWhere('closes_at', '>=', today());
            })
            ->with(['employerProfile', 'accommodations', 'jobAccommodations.accommodation'])
            ->whereHas('employerProfile');

        // Search filter
        if (! empty($this->search)) {
            $query->where(function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('employerProfile', fn ($emp) => $emp->where('company_name', 'like', $term));
            });
        }

        // Work arrangement filter
        if ($this->workArrangement !== 'all') {
            $query->where('work_arrangement', $this->workArrangement);
        }

        $selectedNeedModels = ! empty($this->selectedAccommodations)
            ? Accommodation::whereIn('id', array_map('intval', $this->selectedAccommodations))->get(['id', 'name'])->keyBy('id')
            : collect();

        $allJobs = $query->get()->map(function ($job) use ($candidateProfile, $matchesByJobId, $scorer, $selectedNeedModels) {
            $match = $matchesByJobId->get($job->id);
            if ($match) {
                $job->score = (int) round($match->total_score * 100);
                $job->accessibility_score_pct = (int) round($match->accessibility_score * 100);
            } else {
                $computed = $scorer->scoreModels($candidateProfile, $job, $this->selectedAccommodations);
                $job->score = (int) round($computed['total_score'] * 100);
                $job->accessibility_score_pct = (int) round($computed['accessibility_score'] * 100);
            }

            $jobAccIds = $job->accommodations->pluck('id')->map(fn ($id) => (string) $id)->toArray();
            $jobCanonKeys = $job->accommodations->map(fn ($a) => \App\Services\Matching\ProfileMatchScorer::canonicalAccommodationKey((string) $a->name))->all();
            $totalSelected = count($this->selectedAccommodations);

            if ($totalSelected > 0) {
                $matchedCount = 0;
                foreach ($this->selectedAccommodations as $selId) {
                    $selName = $selectedNeedModels->get((int) $selId)?->name ?? '';
                    $selCanon = $selName !== '' ? \App\Services\Matching\ProfileMatchScorer::canonicalAccommodationKey($selName) : '';
                    if (in_array((string) $selId, $jobAccIds, true) || ($selCanon !== '' && in_array($selCanon, $jobCanonKeys, true))) {
                        $matchedCount++;
                    }
                }
                $job->all_selected_supported = ($matchedCount === $totalSelected);
                $job->supported_accommodations_count = $matchedCount;
                $job->total_selected_accommodations_count = $totalSelected;
            } else {
                $job->all_selected_supported = true;
                $job->supported_accommodations_count = count($jobAccIds);
                $job->total_selected_accommodations_count = count($jobAccIds);
            }

            return $job;
        });

        // Smart Match filter (>= 85%)
        if ($this->smartMatch) {
            $allJobs = $allJobs->filter(fn ($j) => $j->score >= 85 || $j->accessibility_score_pct >= 85);
        }

        // Sort descending by score
        $jobs = $allJobs->sortByDesc('score')->values();

        // Selected Job details
        $selectedJob = null;
        $selectedJobBreakdown = null;
        if ($this->selectedJobId) {
            $selectedJob = JobPosting::with(['employerProfile', 'jobAccommodations.accommodation', 'accommodations'])
                ->find($this->selectedJobId);

            if ($selectedJob) {
                $match = $matchesByJobId->get($selectedJob->id);
                if ($match) {
                    $selectedJob->score = (int) round($match->total_score * 100);
                    $selectedJob->accessibility_score_pct = (int) round($match->accessibility_score * 100);
                } else {
                    $computed = $scorer->scoreModels($candidateProfile, $selectedJob, $this->selectedAccommodations);
                    $selectedJob->score = (int) round($computed['total_score'] * 100);
                    $selectedJob->accessibility_score_pct = (int) round($computed['accessibility_score'] * 100);
                }
                $selectedJobBreakdown = \App\Support\MatchBreakdownPresenter::build(
                    $candidateProfile,
                    $selectedJob,
                    (float) $selectedJob->score,
                    $this->selectedAccommodations
                );
            }
        }

        $allAccommodations = Accommodation::all();
        $blockingApplications = $candidateProfile
            ? Application::blockingApplicationMapForCandidate($candidateProfile->id)
            : [];
        $selectedBlockingApplication = $selectedJob ? ($blockingApplications[$selectedJob->id] ?? null) : null;
        $selectedJobIsLinkedEmployer = ($selectedJob && $user)
            ? $user->isLinkedToEmployerProfile($selectedJob->employer_profile_id)
            : false;

        return view('livewire.candidate.job-matches', [
            'user' => $user,
            'candidateProfile' => $candidateProfile,
            'jobs' => $jobs,
            'selectedJob' => $selectedJob,
            'selectedJobBreakdown' => $selectedJobBreakdown,
            'selectedJobId' => $this->selectedJobId,
            'selectedBlockingApplication' => $selectedBlockingApplication,
            'selectedJobIsLinkedEmployer' => $selectedJobIsLinkedEmployer,
            'allAccommodations' => $allAccommodations,
            'search' => $this->search,
            'workArrangement' => $this->workArrangement,
            'smartMatch' => $this->smartMatch,
            'selectedAccommodations' => $this->selectedAccommodations,
            'isFullScreen' => $this->isFullScreen,
            'applicationSuccessMessage' => $this->applicationSuccessMessage,
        ]);
    }
}
