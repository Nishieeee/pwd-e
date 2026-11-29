<?php

namespace App\Livewire\Employer\Concerns;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\WorkforceRecord;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;

trait HandlesFilledJobClosePrompt
{
    public bool $showCloseJobPromptModal = false;

    public ?int $promptCloseJobId = null;

    public ?string $promptCloseJobTitle = '';

    public ?string $hiredCandidateName = '';

    public function checkPendingFilledJobPrompt(?int $scopedJobId = null): void
    {
        $profile = Auth::user()?->employerProfile;
        if (! $profile) {
            return;
        }

        $query = Application::with(['jobPosting', 'candidateProfile.user'])
            ->where('status', 'hired')
            ->whereHas('jobPosting', function ($q) use ($profile, $scopedJobId) {
                $q->where('employer_profile_id', $profile->id)
                    ->where('status', 'published');
                if ($scopedJobId) {
                    $q->where('id', $scopedJobId);
                }
            })
            ->latest('id');

        foreach ($query->get() as $app) {
            $details = is_array($app->offer_details) ? $app->offer_details : [];
            if (! empty($details['close_prompt_dismissed_at'])) {
                continue;
            }

            $isSeparated = WorkforceRecord::where('application_id', $app->id)
                ->where('separation_status', 'acknowledged')
                ->exists();
            if ($isSeparated) {
                continue;
            }

            $this->promptCloseJobId = $app->job_posting_id;
            $this->promptCloseJobTitle = $app->jobPosting?->title ?? 'Job Listing';
            $this->hiredCandidateName = $app->candidateProfile?->user?->name ?? 'Candidate';
            $this->showCloseJobPromptModal = true;

            return;
        }
    }

    public function openCloseJobPrompt(int $jobId): void
    {
        $profile = Auth::user()?->employerProfile;
        if (! $profile) {
            return;
        }

        $job = JobPosting::where('employer_profile_id', $profile->id)->find($jobId);
        if (! $job) {
            return;
        }

        $this->promptCloseJobId = $job->id;
        $this->promptCloseJobTitle = $job->title;
        $hiredApp = Application::with('candidateProfile.user')
            ->where('job_posting_id', $job->id)
            ->where('status', 'hired')
            ->latest('id')
            ->first();
        $this->hiredCandidateName = $hiredApp?->candidateProfile?->user?->name ?? 'Candidate';
        $this->showCloseJobPromptModal = true;
    }

    public function closeJobListing(?int $jobId = null): void
    {
        $targetJobId = $jobId ?? $this->promptCloseJobId;
        $profile = Auth::user()?->employerProfile;
        if (! $profile || ! $targetJobId) {
            return;
        }

        $job = JobPosting::where('employer_profile_id', $profile->id)->findOrFail($targetJobId);
        $job->update([
            'status' => 'closed',
            'closes_at' => now(),
        ]);

        $this->markFilledPromptDismissedForJob($job->id);

        $this->showCloseJobPromptModal = false;
        $this->promptCloseJobId = null;

        Flux::toast(variant: 'success', text: __('Job listing ":title" closed. No new applications will be received.', ['title' => $job->title]));
    }

    public function keepJobListingOpen(): void
    {
        if ($this->promptCloseJobId) {
            $this->markFilledPromptDismissedForJob($this->promptCloseJobId);
        }

        $this->showCloseJobPromptModal = false;
        $this->promptCloseJobId = null;
        Flux::toast(variant: 'info', text: __('Job listing remains published for additional hires.'));
    }

    protected function markFilledPromptDismissedForJob(int $jobId): void
    {
        $hiredApps = Application::where('job_posting_id', $jobId)
            ->where('status', 'hired')
            ->get();

        foreach ($hiredApps as $app) {
            $details = is_array($app->offer_details) ? $app->offer_details : [];
            $details['close_prompt_dismissed_at'] = now()->toIso8601String();
            $app->update(['offer_details' => $details]);
        }
    }
}
