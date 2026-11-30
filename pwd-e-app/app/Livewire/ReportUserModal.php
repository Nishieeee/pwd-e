<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\UserReport;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class ReportUserModal extends Component
{
    public bool $showModal = false;

    public ?int $reportedUserId = null;

    public string $subjectName = '';

    public ?string $contextType = null;

    public ?int $contextId = null;

    public string $reason = 'discriminatory_behavior';

    public string $details = '';

    #[On('open-report-modal')]
    public function openReportModal(
        int $userId,
        string $subjectName = '',
        ?string $contextType = null,
        ?int $contextId = null,
    ): void {
        $reporter = Auth::user();
        if (! $reporter || $reporter->isAdmin()) {
            return;
        }

        $target = User::find($userId);
        if (! $target || $target->id === $reporter->id || $target->isAdmin()) {
            Flux::toast(variant: 'danger', text: __('This account cannot be reported.'));

            return;
        }

        $this->resetValidation();
        $this->reportedUserId = $target->id;
        $this->subjectName = $subjectName !== '' ? $subjectName : $target->name;
        $this->contextType = $contextType;
        $this->contextId = $contextId;
        $this->reason = 'discriminatory_behavior';
        $this->details = '';
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['reportedUserId', 'subjectName', 'contextType', 'contextId', 'details']);
        $this->reason = 'discriminatory_behavior';
        $this->resetValidation();
    }

    public function submitReport(): void
    {
        $reporter = Auth::user();
        if (! $reporter || $reporter->isAdmin()) {
            abort(403);
        }

        $this->validate([
            'reportedUserId' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', Rule::in(array_keys(UserReport::REASONS))],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'details.min' => __('Please provide at least 10 characters explaining the reason for this report.'),
        ]);

        $target = User::findOrFail($this->reportedUserId);

        if ($target->id === $reporter->id || $target->isAdmin()) {
            $this->addError('details', __('You cannot report this account.'));

            return;
        }

        $alreadyPending = UserReport::where('reporter_id', $reporter->id)
            ->where('reported_user_id', $target->id)
            ->where('status', UserReport::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            $this->addError('details', __('You already have a pending report against this account under review by our compliance team.'));

            return;
        }

        $report = UserReport::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $target->id,
            'context_type' => $this->contextType,
            'context_id' => $this->contextId,
            'reason' => $this->reason,
            'details' => trim($this->details),
            'status' => UserReport::STATUS_PENDING,
        ]);

        if (function_exists('activity')) {
            activity('moderation')
                ->performedOn($report)
                ->causedBy($reporter)
                ->withProperties([
                    'reported_user_id' => $target->id,
                    'reported_role' => $target->role,
                    'reason' => $this->reason,
                    'context_type' => $this->contextType,
                    'context_id' => $this->contextId,
                ])
                ->log('User submitted compliance/safety report against '.$target->role.' #'.$target->id);
        }

        $this->closeModal();
        Flux::toast(variant: 'success', text: __('Report submitted. Our compliance team will review it shortly.'));
    }

    public function render(): View
    {
        return view('livewire.report-user-modal', [
            'reasons' => UserReport::REASONS,
        ]);
    }
}
