<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-settings.layout :heading="__('Update password')" :subheading="__('Ensure your account uses a strong, unique password to keep your portal data protected.')">
        <div class="mb-6 rounded-xl border border-[#B8D0E2] bg-[#F4F7FA] p-4 text-xs leading-relaxed text-[#25313B] flex items-start gap-3 max-w-xl">
            <span class="inline-flex size-6 items-center justify-center rounded-lg bg-[#DCEAF4] text-[#244F73] shrink-0 mt-0.5">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </span>
            <div>
                <span class="font-bold text-[#1A2840]">{{ __('Password Security Tip') }}</span>
                <p class="text-body-muted mt-0.5">
                    {{ __('Use at least 8 characters combining uppercase, lowercase, numbers, or symbols. If your account is linked for role switching, updating this password immediately updates the password required when switching into this role.') }}
                </p>
            </div>
        </div>

        <form method="POST" wire:submit="updatePassword" class="w-full max-w-xl space-y-5">
            <flux:input
                wire:model="current_password"
                :label="__('Current password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <flux:input
                wire:model="password"
                :label="__('New password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center gap-4 pt-1">
                <button
                    type="submit"
                    data-test="update-password-button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#244F73] hover:bg-[#1A2840] px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] focus-visible:ring-offset-2 cursor-pointer"
                >
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ __('Save Password') }}</span>
                </button>
            </div>
        </form>
    </x-settings.layout>
</section>
