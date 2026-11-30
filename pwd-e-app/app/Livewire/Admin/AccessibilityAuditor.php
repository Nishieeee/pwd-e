<?php

namespace App\Livewire\Admin;

use App\Models\AccessibilityLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Accessibility Auditor')]
class AccessibilityAuditor extends Component
{
    use WithPagination;

    #[Url(as: 'severity')]
    public string $severityFilter = 'all';

    #[Url(as: 'source')]
    public string $sourceFilter = 'all';

    #[Url(as: 'reviewed')]
    public string $reviewedFilter = 'all';

    #[Url(as: 'page')]
    public string $pageFilter = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Admin access required.');
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['severityFilter', 'sourceFilter', 'reviewedFilter', 'pageFilter'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->severityFilter = 'all';
        $this->sourceFilter = 'all';
        $this->reviewedFilter = 'all';
        $this->pageFilter = '';
        $this->resetPage();
    }

    public function markReviewed(int $id): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403);
        }

        $log = AccessibilityLog::findOrFail($id);
        $log->update([
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        if (function_exists('activity')) {
            activity('accessibility')
                ->performedOn($log)
                ->causedBy($user)
                ->event('reviewed')
                ->log('Marked accessibility finding as reviewed: '.$log->page.' — '.$log->metric);
        }

        Flux::toast(variant: 'success', text: __('Finding marked as reviewed.'));
    }

    public function render(): View
    {
        $query = AccessibilityLog::query()
            ->with('reviewer')
            ->latest('created_at');

        if (in_array($this->severityFilter, ['error', 'warning', 'info'], true)) {
            $query->where('severity', $this->severityFilter);
        }

        if (in_array($this->sourceFilter, ['automated', 'user_report'], true)) {
            $query->where('source', $this->sourceFilter);
        }

        if ($this->reviewedFilter === 'unreviewed') {
            $query->whereNull('reviewed_at');
        } elseif ($this->reviewedFilter === 'reviewed') {
            $query->whereNotNull('reviewed_at');
        }

        if (filled($this->pageFilter)) {
            $query->where('page', 'like', '%'.trim($this->pageFilter).'%');
        }

        $base = AccessibilityLog::query();

        return view('livewire.admin.accessibility-auditor', [
            'logs' => $query->paginate(15)->withQueryString(),
            'stats' => [
                'total' => (clone $base)->count(),
                'unreviewed' => (clone $base)->whereNull('reviewed_at')->count(),
                'errors' => (clone $base)->where('severity', 'error')->count(),
                'pages' => (clone $base)->distinct()->count('page'),
            ],
            'severityCounts' => [
                'error' => (clone $base)->where('severity', 'error')->count(),
                'warning' => (clone $base)->where('severity', 'warning')->count(),
                'info' => (clone $base)->where('severity', 'info')->count(),
            ],
        ]);
    }
}
