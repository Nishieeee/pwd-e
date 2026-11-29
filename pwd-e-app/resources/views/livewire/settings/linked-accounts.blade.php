<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Linked role accounts') }}</flux:heading>

    <x-settings.layout
        :heading="__('Linked Role Accounts')"
        :subheading="$user->role === 'employer'
            ? __('Link a verified PWD Candidate account (such as an HR staff member\'s personal profile) to enable password-protected role switching.')
            : __('Link a verified Employer Company account to switch between your personal Candidate portal and Employer HR workspace.')"
    >
        <div class="space-y-6">
            @if ($statusMessage)
                <div class="rounded-xl border border-[#A5D6A7] bg-[#E8F5E9] p-4 text-xs sm:text-sm font-semibold text-[#176B47] flex items-center gap-2.5 shadow-2xs" role="status">
                    <svg class="size-4 shrink-0 text-[#176B47]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ $statusMessage }}</span>
                </div>
            @endif

            <!-- Security & Offboarding Notice -->
            <div class="rounded-xl border border-[#B8D0E2] bg-[#F4F7FA] p-4 text-xs sm:text-sm leading-relaxed text-[#25313B] space-y-1.5">
                <div class="font-bold text-[#1A2840] flex items-center gap-2">
                    <span class="inline-flex size-6 items-center justify-center rounded-lg bg-[#DCEAF4] text-[#244F73] shrink-0">
                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </span>
                    <span>{{ __('Password-Protected Role Switching & Instant Unlinking') }}</span>
                </div>
                <p class="text-xs text-body-muted sm:pl-8">
                    {{ __('Both accounts must already be verified by an administrator. Switching roles always prompts for the destination account\'s password so shared company logins cannot access an HR member\'s personal Candidate profile. Either party can unlink below at any time.') }}
                </p>
            </div>

            <!-- Currently Linked Accounts -->
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-heading text-sm sm:text-base font-bold text-[#1A2840]">
                        {{ __('Currently Linked :role Account(s)', ['role' => $targetRoleLabel]) }}
                    </h3>
                    <span class="inline-flex items-center rounded-full bg-[#F4F7FA] border border-[#CBD5E1] px-2.5 py-0.5 text-[11px] font-bold text-[#244F73]">
                        {{ $links->count() }} {{ $links->count() === 1 ? __('Linked') : __('Linked') }}
                    </span>
                </div>

                @if ($links->isEmpty())
                    <div class="rounded-xl border border-dashed border-[#B8D0E2] bg-[#F4F7FA]/60 p-5 text-center">
                        <p class="text-xs sm:text-sm font-medium text-body-muted">
                            {{ __('No :role account is currently linked to this profile.', ['role' => $targetRoleLabel]) }}
                        </p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($links as $link)
                            @php
                                $counterpart = $user->role === 'employer' ? $link->candidateUser : $link->employerUser;
                                $subtitle = $user->role === 'employer'
                                    ? ($counterpart?->email ?? '—')
                                    : (($counterpart?->employerProfile?->company_name ? $counterpart->employerProfile->company_name.' · ' : '').($counterpart?->email ?? '—'));
                            @endphp
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5 rounded-xl border border-[#B8D0E2] bg-white p-4 shadow-2xs hover:border-[#244F73]/50 transition-colors">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[#DCEAF4] text-[#1A2840] flex items-center justify-center font-heading font-bold text-xs uppercase shrink-0 border border-[#B8D0E2]">
                                        {{ $counterpart?->initials() ?? 'PW' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-sm text-[#1A2840] truncate">
                                                {{ $counterpart?->name ?? __('Removed User') }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $user->role === 'employer' ? 'bg-[#E8F5E9] text-[#176B47] border border-[#A5D6A7]' : 'bg-[#DCEAF4] text-[#1A2840] border border-[#B8D0E2]' }}">
                                                {{ $targetRoleLabel }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-body-muted truncate mt-0.5">{{ $subtitle }}</div>
                                        <div class="text-[11px] text-gray-400 mt-0.5">
                                            {{ __('Linked :date', ['date' => $link->created_at?->format('M d, Y') ?? '—']) }}
                                        </div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    wire:click="unlinkAccount({{ $link->id }})"
                                    wire:confirm="{{ __('Unlink this account? Role switching between these accounts will be disabled immediately.') }}"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-1 cursor-pointer shrink-0"
                                >
                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                    </svg>
                                    <span>{{ __('Unlink Account') }}</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Link New Counterpart Account Form -->
            <form wire:submit="linkAccount" class="space-y-4 pt-6 border-t border-gray-100 max-w-xl">
                <div>
                    <h3 class="font-heading text-sm sm:text-base font-bold text-[#1A2840]">
                        {{ __('Link Verified :role Account', ['role' => $targetRoleLabel]) }}
                    </h3>
                    <p class="text-xs text-body-muted mt-0.5">
                        {{ __('Enter the email address and password of the verified :role account to authorize linking.', ['role' => $targetRoleLabel]) }}
                    </p>
                </div>

                <div>
                    <label for="link-account-email" class="block text-xs sm:text-sm font-semibold text-[#1A2840] mb-1.5">
                        {{ __(':role Email Address', ['role' => $targetRoleLabel]) }} <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="link-account-email"
                        wire:model="email"
                        type="email"
                        required
                        autocomplete="off"
                        placeholder="name@example.com"
                        class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#25313B] placeholder-gray-400 shadow-2xs transition focus:border-[#244F73] focus:outline-none focus:ring-2 focus:ring-[#244F73]/25"
                    />
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="link-account-password" class="block text-xs sm:text-sm font-semibold text-[#1A2840] mb-1.5">
                        {{ __(':role Account Password', ['role' => $targetRoleLabel]) }} <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="link-account-password"
                        wire:model="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#25313B] placeholder-gray-400 shadow-2xs transition focus:border-[#244F73] focus:outline-none focus:ring-2 focus:ring-[#244F73]/25"
                    />
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#244F73] hover:bg-[#1A2840] px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] focus-visible:ring-offset-2 cursor-pointer"
                    >
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                        </svg>
                        <span>{{ __('Verify & Link Account') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </x-settings.layout>
</section>
