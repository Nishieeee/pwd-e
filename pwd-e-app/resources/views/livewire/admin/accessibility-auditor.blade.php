<div class="space-y-6">
    <div class="relative overflow-hidden rounded-2xl border border-primary-border bg-white p-6 sm:p-8 shadow-sm" style="background: linear-gradient(135deg, #DCEAF4 0%, #FFFFFF 100%); box-shadow: 0 4px 20px rgba(26,40,64,0.06);">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-2 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-border bg-white px-3 py-1 text-xs font-bold text-secondary shadow-xs">
                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z"/>
                    </svg>
                    {{ __('WCAG 2.1 AA Monitoring') }}
                </span>

                <h1 class="font-heading text-2xl sm:text-3xl font-bold text-primary-dark">
                    {{ __('Platform Accessibility Auditor') }}
                </h1>

                <p class="text-sm sm:text-base text-body-muted leading-relaxed">
                    {{ __('Review automated axe-core / Pa11y findings and manual accessibility reports for the public and portal surfaces.') }}
                </p>
            </div>

            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-primary-border bg-white px-4 py-2.5 text-sm font-semibold text-primary-dark shadow-xs transition hover:bg-primary-tint">
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                {{ __('Back to Dashboard') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-primary-border bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-body-muted">{{ __('Findings Logged') }}</p>
            <p class="mt-2 text-3xl font-bold text-primary-dark tabular-nums">{{ $stats['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-primary-border bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-body-muted">{{ __('Awaiting Review') }}</p>
            <p class="mt-2 text-3xl font-bold text-amber-700 tabular-nums">{{ $stats['unreviewed'] }}</p>
        </div>
        <div class="rounded-2xl border border-primary-border bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-body-muted">{{ __('Critical Errors') }}</p>
            <p class="mt-2 text-3xl font-bold text-rose-700 tabular-nums">{{ $stats['errors'] }}</p>
        </div>
        <div class="rounded-2xl border border-primary-border bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-body-muted">{{ __('Pages Monitored') }}</p>
            <p class="mt-2 text-3xl font-bold text-primary-dark tabular-nums">{{ $stats['pages'] }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-primary-border bg-white p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-body-muted">{{ __('Filter Findings') }}</h2>
            <button type="button"
                    wire:click="resetFilters"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-primary-border bg-white px-3 py-1.5 text-xs font-semibold text-primary-dark hover:bg-primary-tint transition">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                {{ __('Reset Filters') }}
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="a11y-severity" class="block text-xs font-semibold text-body-muted mb-1">{{ __('Severity') }}</label>
                <select id="a11y-severity" wire:model.live="severityFilter"
                        class="w-full rounded-xl border border-primary-border bg-surface px-3 py-2 text-sm text-primary-dark focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="all">{{ __('All severities') }}</option>
                    <option value="error">{{ __('Error') }}</option>
                    <option value="warning">{{ __('Warning') }}</option>
                    <option value="info">{{ __('Info') }}</option>
                </select>
            </div>

            <div>
                <label for="a11y-source" class="block text-xs font-semibold text-body-muted mb-1">{{ __('Source') }}</label>
                <select id="a11y-source" wire:model.live="sourceFilter"
                        class="w-full rounded-xl border border-primary-border bg-surface px-3 py-2 text-sm text-primary-dark focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="all">{{ __('All sources') }}</option>
                    <option value="automated">{{ __('Automated scan') }}</option>
                    <option value="user_report">{{ __('User report') }}</option>
                </select>
            </div>

            <div>
                <label for="a11y-reviewed" class="block text-xs font-semibold text-body-muted mb-1">{{ __('Review status') }}</label>
                <select id="a11y-reviewed" wire:model.live="reviewedFilter"
                        class="w-full rounded-xl border border-primary-border bg-surface px-3 py-2 text-sm text-primary-dark focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="all">{{ __('All findings') }}</option>
                    <option value="unreviewed">{{ __('Awaiting review') }}</option>
                    <option value="reviewed">{{ __('Reviewed') }}</option>
                </select>
            </div>

            <div>
                <label for="a11y-page" class="block text-xs font-semibold text-body-muted mb-1">{{ __('Page path') }}</label>
                <input id="a11y-page" type="search" wire:model.live.debounce.300ms="pageFilter"
                       placeholder="{{ __('e.g. /jobs or /profile') }}"
                       class="w-full rounded-xl border border-primary-border bg-surface px-3 py-2 text-sm text-primary-dark placeholder-gray-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary" />
            </div>
        </div>

        <p class="text-xs text-body-muted leading-relaxed">
            {{ __('Findings are ingested from scheduled axe-core / Pa11y runs and manual screen-reader reviews. Seeded rows are included for demonstration.') }}
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-primary-border bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ __('Platform accessibility audit findings') }}</caption>
                <thead>
                    <tr class="border-b border-primary-border bg-surface/60 text-left text-xs uppercase tracking-wider text-body-muted">
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Detected') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Page') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Finding') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Source') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Severity') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold">{{ __('Review') }}</th>
                        <th scope="col" class="px-6 py-3.5 font-bold text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-primary-border/60">
                    @forelse ($logs as $log)
                        <tr wire:key="a11y-log-{{ $log->id }}" class="transition hover:bg-surface/50">
                            <td class="px-6 py-4 text-xs text-body-muted whitespace-nowrap font-mono">
                                {{ $log->created_at?->format('Y-m-d H:i') ?? '—' }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-primary-dark whitespace-nowrap">
                                {{ $log->page }}
                            </td>
                            <td class="px-6 py-4 max-w-md">
                                <div class="font-semibold text-primary-dark">{{ $log->metric }}</div>
                                @if (! empty($log->details['rule']))
                                    <div class="text-[11px] font-semibold text-secondary mt-0.5">{{ $log->details['rule'] }}</div>
                                @endif
                                @if (! empty($log->details['help']))
                                    <p class="text-xs text-body-muted mt-1 leading-relaxed">{{ $log->details['help'] }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $log->source === 'automated' ? 'bg-primary-tint text-primary-dark' : 'bg-purple-50 text-purple-800 border border-purple-200' }}">
                                    {{ $log->source === 'automated' ? __('Automated') : __('User report') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $severityClass = match ($log->severity) {
                                        'error' => 'bg-rose-50 text-rose-800 border-rose-200',
                                        'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        default => 'bg-sky-50 text-sky-800 border-sky-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $severityClass }}">
                                    {{ ucfirst($log->severity) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                @if ($log->reviewed_at)
                                    <span class="font-semibold text-emerald-700">{{ __('Reviewed') }}</span>
                                    <div class="text-body-muted mt-0.5">
                                        {{ $log->reviewer?->name ?? __('Administrator') }} · {{ $log->reviewed_at->format('M j') }}
                                    </div>
                                @else
                                    <span class="font-semibold text-amber-700">{{ __('Awaiting review') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if (! $log->reviewed_at)
                                    <button type="button"
                                            wire:click="markReviewed({{ $log->id }})"
                                            wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center rounded-lg border border-primary-border bg-white px-3 py-1.5 text-xs font-semibold text-primary-dark hover:bg-primary-tint transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 whitespace-nowrap">
                                        {{ __('Mark reviewed') }}
                                    </button>
                                @else
                                    <span class="text-xs text-body-muted">{{ __('—') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <h3 class="font-heading text-base font-bold text-primary-dark">{{ __('No accessibility findings match your filters') }}</h3>
                                <p class="text-sm text-body-muted mt-1">{{ __('Clear the filters to see all recorded findings.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-primary-border">
            {{ $logs->links() }}
        </div>
    </div>
</div>
