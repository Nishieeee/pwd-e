<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.admin')]
#[Title('Audit Log')]
class AuditLog extends Component
{
    use WithPagination;

    #[Url(as: 'user')]
    public string $userFilter = '';

    #[Url(as: 'role')]
    public string $roleFilter = '';

    #[Url(as: 'category')]
    public string $categoryFilter = '';

    #[Url(as: 'subject')]
    public string $subjectFilter = '';

    #[Url(as: 'event')]
    public string $eventFilter = '';

    #[Url(as: 'action')]
    public string $actionFilter = '';

    #[Url(as: 'from')]
    public string $fromDate = '';

    #[Url(as: 'to')]
    public string $toDate = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized. Admin access required.');
        }
    }

    public function updatingUserFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSubjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatingEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->userFilter = '';
        $this->roleFilter = '';
        $this->categoryFilter = '';
        $this->subjectFilter = '';
        $this->eventFilter = '';
        $this->actionFilter = '';
        $this->fromDate = '';
        $this->toDate = '';
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Activity::with('causer')->latest();

        if (filled($this->userFilter)) {
            $term = '%'.trim($this->userFilter).'%';
            $query->whereHas('causer', function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($this->roleFilter === 'system') {
            $query->whereNull('causer_id');
        } elseif (in_array($this->roleFilter, ['admin', 'employer', 'candidate'], true)) {
            $query->whereHas('causer', fn ($q) => $q->where('role', $this->roleFilter));
        }

        if (filled($this->categoryFilter)) {
            $query->where('log_name', $this->categoryFilter);
        }

        if (filled($this->subjectFilter)) {
            $query->where('subject_type', $this->subjectFilter);
        }

        if (filled($this->eventFilter)) {
            $query->where('event', $this->eventFilter);
        }

        if (filled($this->actionFilter)) {
            $term = '%'.trim($this->actionFilter).'%';
            $query->where(function ($q) use ($term) {
                $q->where('event', 'like', $term)
                    ->orWhere('log_name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if (filled($this->fromDate)) {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if (filled($this->toDate)) {
            $query->whereDate('created_at', '<=', $this->toDate);
        }

        $categories = Activity::query()
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name');

        $subjects = Activity::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type')
            ->mapWithKeys(fn (string $type) => [$type => class_basename($type)]);

        $events = Activity::query()
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return view('livewire.admin.audit-log', [
            'activities' => $query->paginate(20),
            'categories' => $categories,
            'subjects' => $subjects,
            'events' => $events,
        ]);
    }
}
