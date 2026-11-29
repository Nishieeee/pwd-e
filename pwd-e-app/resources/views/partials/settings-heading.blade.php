@php
    $settingsUser = auth()->user();
    $roleBadgeLabel = $settingsUser?->isEmployer()
        ? __('Employer Account')
        : ($settingsUser?->isCandidate()
            ? __('PWD Candidate Account')
            : ($settingsUser?->isAdmin() ? __('Administrator Account') : __('Portal Account')));
    $displaySubLabel = $settingsUser?->isEmployer() && $settingsUser->employerProfile?->company_name
        ? $settingsUser->employerProfile->company_name . ' · ' . $settingsUser->email
        : ($settingsUser?->email ?? '');
@endphp

<div class="max-w-5xl mx-auto mb-6">
    <nav class="flex items-center text-xs text-body-muted gap-1.5 mb-3" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="font-medium text-primary hover:text-primary-dark hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] rounded px-0.5">
            {{ __('Dashboard') }}
        </a>
        <span class="text-gray-400" aria-hidden="true">/</span>
        <span class="text-primary-dark font-semibold" aria-current="page">{{ __('Account Settings') }}</span>
    </nav>

    <div class="w-full relative overflow-hidden rounded-2xl border border-primary-border bg-white p-5 sm:p-6 lg:p-7 shadow-sm" style="background: linear-gradient(135deg, #DCEAF4 0%, #FFFFFF 100%); box-shadow: 0 4px 20px rgba(26,40,64,0.06);">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-4 min-w-0">
                <div class="w-13 h-13 sm:w-14 sm:h-14 rounded-2xl bg-[#244F73] text-white flex items-center justify-center font-heading font-bold text-lg sm:text-xl uppercase shadow-sm shrink-0">
                    {{ $settingsUser?->initials() ?? 'PW' }}
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-[#244F73] border border-[#B8D0E2] shadow-2xs">
                            <svg class="size-3 text-[#176B47] shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>{{ $roleBadgeLabel }}</span>
                        </span>
                        @if ($displaySubLabel)
                            <span class="text-xs font-medium text-body-muted truncate max-w-xs sm:max-w-md">{{ $displaySubLabel }}</span>
                        @endif
                    </div>

                    <h1 class="font-heading text-xl sm:text-2xl font-bold text-primary-dark tracking-tight">
                        {{ __('Account Settings') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-body-muted">
                        {{ __('Manage your profile credentials, linked role accounts, security, and accessibility preferences.') }}
                    </p>
                </div>
            </div>

            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center justify-center gap-1.5 self-start sm:self-center rounded-xl border border-[#B8D0E2] bg-white px-3.5 py-2 text-xs font-semibold text-[#1A2840] hover:bg-[#F4F7FA] hover:border-[#244F73] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] focus-visible:ring-offset-1 shrink-0">
                <svg class="size-3.5 text-[#244F73]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ __('Back to Dashboard') }}</span>
            </a>
        </div>
    </div>
</div>
