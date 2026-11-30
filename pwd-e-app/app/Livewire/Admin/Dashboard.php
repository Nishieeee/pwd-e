<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\HandlesVerificationApprovals;
use App\Models\Application;
use App\Models\EmployerProfile;
use App\Models\JobPosting;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\UserReport;
use App\Models\VerificationRequest;
use App\Models\WorkforceRecord;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Admin Dashboard')]
class Dashboard extends Component
{
    use HandlesVerificationApprovals;
    use WithPagination;

    public string $pwdTaxDeductionRate = '20';

    public ?int $reviewingDisputeId = null;

    public string $disputeResolutionNotes = '';

    public ?int $reviewingReportId = null;

    public string $reportAdminNotes = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Admin access required.');
        }

        $rate = PlatformSetting::pwdTaxDeductionRate();
        $this->pwdTaxDeductionRate = floor($rate) == $rate ? (string) (int) $rate : (string) $rate;
    }

    public function saveTaxDeductionRate(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403);
        }

        $this->validate([
            'pwdTaxDeductionRate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $normalized = round((float) $this->pwdTaxDeductionRate, 2);
        PlatformSetting::setValue(PlatformSetting::KEY_PWD_TAX_RATE, $normalized, $user->id);

        $this->pwdTaxDeductionRate = floor($normalized) == $normalized ? (string) (int) $normalized : (string) $normalized;

        if (function_exists('activity')) {
            activity('platform_settings')
                ->causedBy($user)
                ->withProperties(['pwd_tax_deduction_rate' => $normalized])
                ->log('Updated statutory PWD wage tax deduction rate to '.$this->pwdTaxDeductionRate.'%');
        }

        Flux::toast(variant: 'success', text: __('Statutory PWD tax deduction rate updated to :rate%.', ['rate' => $this->pwdTaxDeductionRate]));
    }

    public function openDisputeModal(int $id): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403);
        }

        $this->reviewingDisputeId = $id;
        $this->disputeResolutionNotes = '';
    }

    public function closeDisputeModal(): void
    {
        $this->reviewingDisputeId = null;
        $this->disputeResolutionNotes = '';
    }

    /**
     * Uphold the candidate's dispute: reject the separation notice and retain staff as active.
     */
    public function rejectSeparationDispute(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin() || ! $this->reviewingDisputeId) {
            abort(403);
        }

        $record = WorkforceRecord::where('separation_status', 'disputed')->findOrFail($this->reviewingDisputeId);
        $notes = trim($this->disputeResolutionNotes);

        $record->update([
            'ended_at' => null,
            'ended_reason' => null,
            'ended_notes' => null,
            'separation_status' => 'active',
            'separation_notice_at' => null,
            'candidate_response_at' => null,
            'candidate_dispute_reason' => null,
            'resolution_notes' => $notes !== '' ? $notes : null,
            'resolved_at' => now(),
        ]);

        if (function_exists('activity')) {
            activity('workforce')
                ->performedOn($record)
                ->causedBy($user)
                ->withProperties([
                    'resolution' => 'separation_rejected_staff_retained',
                    'admin_notes' => $notes !== '' ? $notes : null,
                ])
                ->log('Admin upheld candidate dispute and rejected employment separation');
        }

        $this->closeDisputeModal();
        Flux::toast(variant: 'success', text: __('Separation rejected. Employee has been retained as active in workforce.'));
    }

    /**
     * Overrule the candidate's dispute and finalize the separation as acknowledged.
     */
    public function approveSeparationDispute(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin() || ! $this->reviewingDisputeId) {
            abort(403);
        }

        $record = WorkforceRecord::where('separation_status', 'disputed')->findOrFail($this->reviewingDisputeId);
        $notes = trim($this->disputeResolutionNotes);

        $updatedNotes = $record->ended_notes;
        if ($notes !== '') {
            $updatedNotes = trim(($updatedNotes ? $updatedNotes."\n\n" : '').'[Admin Compliance Resolution]: '.$notes);
        }

        $record->update([
            'separation_status' => 'acknowledged',
            'ended_notes' => $updatedNotes,
            'ended_at' => $record->ended_at ?? now(),
            'resolution_notes' => $notes !== '' ? $notes : null,
            'resolved_at' => now(),
        ]);

        if (function_exists('activity')) {
            activity('workforce')
                ->performedOn($record)
                ->causedBy($user)
                ->withProperties([
                    'resolution' => 'separation_approved_dispute_overruled',
                    'admin_notes' => $notes !== '' ? $notes : null,
                ])
                ->log('Admin overruled candidate dispute and finalized employment separation');
        }

        $this->closeDisputeModal();
        Flux::toast(variant: 'success', text: __('Separation finalized. Workforce record moved to separated status.'));
    }

    public function openReportModal(int $id): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403);
        }

        $this->reviewingReportId = $id;
        $this->reportAdminNotes = '';
    }

    public function closeReportModal(): void
    {
        $this->reviewingReportId = null;
        $this->reportAdminNotes = '';
    }

    public function resolveUserReport(string $resolution): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin() || ! $this->reviewingReportId) {
            abort(403);
        }

        if (! in_array($resolution, [UserReport::STATUS_RESOLVED, UserReport::STATUS_DISMISSED], true)) {
            return;
        }

        $report = UserReport::with(['reporter', 'reportedUser'])
            ->where('status', UserReport::STATUS_PENDING)
            ->findOrFail($this->reviewingReportId);

        $notes = trim($this->reportAdminNotes);

        $report->update([
            'status' => $resolution,
            'admin_notes' => $notes !== '' ? $notes : null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        if (function_exists('activity')) {
            activity('moderation')
                ->performedOn($report)
                ->causedBy($user)
                ->withProperties([
                    'status' => $resolution,
                    'reported_user_id' => $report->reported_user_id,
                    'admin_notes' => $notes !== '' ? $notes : null,
                ])
                ->log('Admin marked user report #'.$report->id.' as '.$resolution);
        }

        $this->closeReportModal();
        Flux::toast(variant: 'success', text: $resolution === UserReport::STATUS_RESOLVED
            ? __('Report marked as resolved.')
            : __('Report dismissed.'));
    }

    public function getSelectableRequestIds(): array
    {
        $query = VerificationRequest::whereIn('status', ['pending', 'needs_more_docs']);
        if ($this->category === 'pwd') {
            $query->whereHas('user', fn ($q) => $q->where('role', 'candidate'));
        } elseif ($this->category === 'employer') {
            $query->whereHas('user', fn ($q) => $q->where('role', 'employer'));
        }

        return $query->pluck('id')->all();
    }

    public function render(): View
    {
        $usersByRole = [
            'candidates' => User::where('role', 'candidate')->count(),
            'employers' => User::where('role', 'employer')->count(),
            'admins' => User::where('role', 'admin')->count(),
        ];

        $stats = [
            'pending_verifications' => VerificationRequest::where('status', 'pending')->count(),
            'active_postings' => JobPosting::where('status', 'published')->count(),
            'applications_this_week' => Application::where('created_at', '>=', now()->subDays(7))->count(),
            'total_users' => User::count(),
            'disputed_separations' => WorkforceRecord::where('separation_status', 'disputed')->count(),
        ];

        $topEmployers = EmployerProfile::query()
            ->withCount('jobPostings')
            ->orderByDesc('job_postings_count')
            ->limit(5)
            ->get();

        $pendingQuery = VerificationRequest::with(['user.candidateProfile', 'user.employerProfile'])
            ->whereIn('status', ['pending', 'needs_more_docs'])
            ->latest();

        if ($this->category === 'pwd') {
            $pendingQuery->whereHas('user', fn ($q) => $q->where('role', 'candidate'));
        } elseif ($this->category === 'employer') {
            $pendingQuery->whereHas('user', fn ($q) => $q->where('role', 'employer'));
        }

        $pendingVerifications = $pendingQuery->paginate(6, ['*'], 'verif_page');

        $pendingCounts = [
            'all' => VerificationRequest::whereIn('status', ['pending', 'needs_more_docs'])->count(),
            'pwd' => VerificationRequest::whereIn('status', ['pending', 'needs_more_docs'])
                ->whereHas('user', fn ($q) => $q->where('role', 'candidate'))
                ->count(),
            'employer' => VerificationRequest::whereIn('status', ['pending', 'needs_more_docs'])
                ->whereHas('user', fn ($q) => $q->where('role', 'employer'))
                ->count(),
        ];

        $disputedSeparations = WorkforceRecord::with(['candidateProfile.user', 'employerProfile', 'application.jobPosting'])
            ->where('separation_status', 'disputed')
            ->latest('candidate_response_at')
            ->get();

        $reviewingDisputeRecord = $this->reviewingDisputeId
            ? WorkforceRecord::with(['candidateProfile.user', 'employerProfile', 'application.jobPosting'])
                ->where('separation_status', 'disputed')
                ->find($this->reviewingDisputeId)
            : null;

        $pendingReports = UserReport::with(['reporter', 'reportedUser.employerProfile'])
            ->where('status', UserReport::STATUS_PENDING)
            ->latest()
            ->get();

        $reviewingReport = $this->reviewingReportId
            ? UserReport::with(['reporter', 'reportedUser.employerProfile'])
                ->where('status', UserReport::STATUS_PENDING)
                ->find($this->reviewingReportId)
            : null;

        return view('livewire.admin.dashboard', [
            'usersByRole' => $usersByRole,
            'stats' => $stats,
            'topEmployers' => $topEmployers,
            'pendingVerifications' => $pendingVerifications,
            'pendingCounts' => $pendingCounts,
            'disputedSeparations' => $disputedSeparations,
            'reviewingDisputeRecord' => $reviewingDisputeRecord,
            'pendingReports' => $pendingReports,
            'reviewingReport' => $reviewingReport,
        ]);
    }
}
