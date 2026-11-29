<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your primary contact name and sign-in email address.')">
        @php
            $authUser = auth()->user();
        @endphp

        @if ($authUser?->isEmployer())
            <div class="mb-6 rounded-xl border border-[#B8D0E2] bg-[#F4F7FA] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs leading-relaxed text-[#25313B]">
                    <span class="font-bold text-[#1A2840]">{{ __('Looking for Company Details or Accessibility Matrix?') }}</span>
                    <p class="text-body-muted mt-0.5">{{ __('Manage your organization name, branch office info, and workplace accessibility accommodations in Company Profile.') }}</p>
                </div>
                <a href="{{ route('employer.profile') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-[#B8D0E2] px-3 py-1.5 text-xs font-semibold text-[#244F73] hover:bg-[#DCEAF4]/50 hover:text-[#1A2840] transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73]">
                    <span>{{ __('Company Profile') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        @elseif ($authUser?->isCandidate())
            <div class="mb-6 rounded-xl border border-[#B8D0E2] bg-[#F4F7FA] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs leading-relaxed text-[#25313B]">
                    <span class="font-bold text-[#1A2840]">{{ __('Looking to update your Résumé, Skills, or Accommodations?') }}</span>
                    <p class="text-body-muted mt-0.5">{{ __('Edit your professional bio, work experience, skills, and disability accommodation preferences in the Profile Builder.') }}</p>
                </div>
                <a href="{{ route('candidate.profile.builder') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-[#B8D0E2] px-3 py-1.5 text-xs font-semibold text-[#244F73] hover:bg-[#DCEAF4]/50 hover:text-[#1A2840] transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73]">
                    <span>{{ __('Open Profile Builder') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        @endif

        <form wire:submit="updateProfileInformation" class="w-full max-w-xl space-y-5">
            <div>
                <label for="settings-name" class="block text-xs sm:text-sm font-semibold text-[#1A2840] mb-1.5">
                    {{ __('Full Name') }} <span class="text-rose-600" aria-hidden="true">*</span>
                </label>
                <input
                    id="settings-name"
                    wire:model="name"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#25313B] placeholder-gray-400 shadow-2xs transition focus:border-[#244F73] focus:outline-none focus:ring-2 focus:ring-[#244F73]/25"
                />
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="settings-email" class="block text-xs sm:text-sm font-semibold text-[#1A2840] mb-1.5">
                    {{ __('Sign-In Email Address') }} <span class="text-rose-600" aria-hidden="true">*</span>
                </label>
                <input
                    id="settings-email"
                    wire:model="email"
                    type="email"
                    required
                    autocomplete="email"
                    class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#25313B] placeholder-gray-400 shadow-2xs transition focus:border-[#244F73] focus:outline-none focus:ring-2 focus:ring-[#244F73]/25"
                />
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#244F73] hover:bg-[#1A2840] px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] focus-visible:ring-offset-2 cursor-pointer"
                >
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
