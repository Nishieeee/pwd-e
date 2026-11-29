<section class="mt-10 pt-8 border-t border-gray-100">
    <div class="rounded-2xl border border-rose-200 bg-rose-50/40 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1 max-w-xl">
            <div class="flex items-center gap-2 text-rose-900">
                <svg class="size-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <h3 class="font-heading text-sm sm:text-base font-bold text-rose-950">{{ __('Delete account') }}</h3>
            </div>
            <p class="text-xs sm:text-sm text-rose-900/80 leading-relaxed">
                {{ __('Permanently delete your account and remove associated personal data. This action cannot be undone.') }}
            </p>
        </div>

        <flux:modal.trigger name="confirm-user-deletion">
            <button
                type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-300 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-rose-700 hover:bg-rose-600 hover:text-white hover:border-rose-600 shadow-2xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2 shrink-0 cursor-pointer"
            >
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>{{ __('Delete account') }}</span>
            </button>
        </flux:modal.trigger>
    </div>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form method="POST" wire:submit="deleteUser" class="space-y-5">
            <div class="space-y-1.5">
                <h3 class="font-heading text-lg font-bold text-[#1A2840]">
                    {{ __('Are you sure you want to delete your account?') }}
                </h3>

                <p class="text-xs sm:text-sm text-body-muted leading-relaxed">
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </p>
            </div>

            <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

            <div class="flex justify-end gap-2.5 pt-2">
                <flux:modal.close>
                    <button type="button" class="inline-flex items-center justify-center rounded-xl border border-[#CBD5E1] bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-[#25313B] hover:bg-[#F4F7FA] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                </flux:modal.close>

                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2 cursor-pointer">
                    {{ __('Delete account') }}
                </button>
            </div>
        </form>
    </flux:modal>
</section>
