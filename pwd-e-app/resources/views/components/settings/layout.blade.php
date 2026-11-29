@php
    $navItems = [
        [
            'label' => __('Profile'),
            'description' => __('Name, email & account status'),
            'href' => route('profile.edit'),
            'active' => request()->routeIs('profile.edit'),
            'visible' => true,
            'icon' => 'user',
        ],
        [
            'label' => __('Linked Accounts'),
            'description' => __('Role-switching pairing'),
            'href' => route('linked-accounts.edit'),
            'active' => request()->routeIs('linked-accounts.edit'),
            'visible' => auth()->check() && ! auth()->user()->isAdmin(),
            'icon' => 'link',
        ],
        [
            'label' => __('Security'),
            'description' => __('Password & sign-in protection'),
            'href' => route('security.edit'),
            'active' => request()->routeIs('security.edit'),
            'visible' => true,
            'icon' => 'shield',
        ],
        [
            'label' => __('Appearance'),
            'description' => __('Theme & display accessibility'),
            'href' => route('appearance.edit'),
            'active' => request()->routeIs('appearance.edit'),
            'visible' => true,
            'icon' => 'sparkles',
        ],
    ];
@endphp

<div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left Settings Navigation Card -->
    <aside class="lg:col-span-4 xl:col-span-3 rounded-2xl border border-primary-border bg-white p-3 shadow-xs" aria-label="{{ __('Settings navigation') }}">
        <div class="px-2.5 pt-1 pb-2 text-[11px] font-bold uppercase tracking-wider text-body-muted">
            {{ __('Preferences') }}
        </div>
        <nav class="space-y-1" aria-label="{{ __('Settings') }}">
            @foreach ($navItems as $item)
                @if ($item['visible'])
                    <a href="{{ $item['href'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] focus-visible:ring-offset-1 {{ $item['active'] ? 'bg-[#244F73] text-white font-semibold shadow-2xs' : 'text-[#25313B] hover:bg-[#F4F7FA] hover:text-[#1A2840] font-medium' }}">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg transition-colors {{ $item['active'] ? 'bg-white/15 text-white' : 'bg-[#F4F7FA] text-[#244F73] group-hover:bg-[#DCEAF4]/70' }}">
                            @if ($item['icon'] === 'user')
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            @elseif ($item['icon'] === 'link')
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                            @elseif ($item['icon'] === 'shield')
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            @else
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block leading-tight">{{ $item['label'] }}</span>
                            <span class="block text-[11px] leading-snug truncate mt-0.5 {{ $item['active'] ? 'text-sky-100 font-normal' : 'text-body-muted font-normal' }}">
                                {{ $item['description'] }}
                            </span>
                        </span>
                    </a>
                @endif
            @endforeach
        </nav>
    </aside>

    <!-- Right Settings Content Card -->
    <div class="lg:col-span-8 xl:col-span-9 rounded-2xl border border-primary-border bg-white p-6 sm:p-8 shadow-xs">
        <div class="border-b border-gray-100 pb-5 mb-6">
            <h2 class="font-heading text-lg sm:text-xl font-bold text-primary-dark">
                {{ $heading ?? '' }}
            </h2>
            @if (! empty($subheading))
                <p class="text-xs sm:text-sm text-body-muted mt-1 leading-relaxed">
                    {{ $subheading }}
                </p>
            @endif
        </div>

        <div class="w-full">
            {{ $slot }}
        </div>
    </div>
</div>
