<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-settings.layout :heading="__('Appearance & Display Accessibility')" :subheading="__('Customize visual contrast, text sizing, readable typography, and color mode across your portal.')">
        <div class="space-y-6">
            <!-- Quick Accessibility Controls (Synced with Top Utility Bar) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Contrast Card -->
                <div class="rounded-xl border border-[#B8D0E2] bg-[#F4F7FA]/60 p-4 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#1A2840]">{{ __('Visual Contrast') }}</span>
                            <span class="inline-flex items-center rounded-full bg-white border border-[#CBD5E1] px-2.5 py-0.5 text-[11px] font-bold text-[#244F73] tabular-nums"
                                  x-text="(typeof a11yContrastLevel !== 'undefined' ? a11yContrastLevel : 100) + '%'">100%</span>
                        </div>
                        <p class="text-xs text-body-muted mt-1">
                            {{ __('Boost interface contrast up to 200% for low-vision readability (WCAG 2.1 AAA).') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <button type="button"
                                @click="if (typeof decreaseContrast === 'function') decreaseContrast()"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-bold text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            C-
                        </button>
                        <button type="button"
                                @click="if (typeof setContrast === 'function') setContrast(100)"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-semibold text-body-muted hover:text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            {{ __('Reset (100%)') }}
                        </button>
                        <button type="button"
                                @click="if (typeof increaseContrast === 'function') increaseContrast()"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-bold text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            C+
                        </button>
                    </div>
                </div>

                <!-- Text Scale Card -->
                <div class="rounded-xl border border-[#B8D0E2] bg-[#F4F7FA]/60 p-4 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#1A2840]">{{ __('Text Scaling') }}</span>
                            <span class="inline-flex items-center rounded-full bg-white border border-[#CBD5E1] px-2.5 py-0.5 text-[11px] font-bold text-[#244F73] tabular-nums"
                                  x-text="(typeof a11yScale !== 'undefined' ? a11yScale : 100) + '%'">100%</span>
                        </div>
                        <p class="text-xs text-body-muted mt-1">
                            {{ __('Scale portal typography between 90% and 150% without horizontal scrolling.') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <button type="button"
                                @click="if (typeof decreaseScale === 'function') decreaseScale()"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-bold text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            A-
                        </button>
                        <button type="button"
                                @click="if (typeof resetScale === 'function') resetScale()"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-semibold text-body-muted hover:text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            {{ __('Reset (100%)') }}
                        </button>
                        <button type="button"
                                @click="if (typeof increaseScale === 'function') increaseScale()"
                                class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] bg-white px-3 py-1.5 text-xs font-bold text-[#1A2840] hover:bg-[#DCEAF4]/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] cursor-pointer">
                            A+
                        </button>
                    </div>
                </div>

                <!-- Dyslexia-Friendly Font Card -->
                <div class="rounded-xl border border-[#B8D0E2] bg-[#F4F7FA]/60 p-4 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#1A2840]">{{ __('Dyslexia-Friendly Font') }}</span>
                        <p class="text-xs text-body-muted mt-0.5">
                            {{ __('Use Atkinson Hyperlegible Next with widened character spacing.') }}
                        </p>
                    </div>
                    <button type="button"
                            @click="if (typeof toggleDyslexia === 'function') toggleDyslexia()"
                            :class="(typeof a11yDyslexia !== 'undefined' && a11yDyslexia) ? 'bg-[#244F73] text-white border-[#244F73]' : 'bg-white text-[#25313B] border-[#CBD5E1] hover:bg-[#DCEAF4]/50'"
                            class="inline-flex items-center justify-center rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] shrink-0 cursor-pointer">
                        <span x-text="(typeof a11yDyslexia !== 'undefined' && a11yDyslexia) ? '{{ __('Enabled') }}' : '{{ __('Enable') }}'">{{ __('Enable') }}</span>
                    </button>
                </div>

                <!-- Screen Reader Live Announcements Card -->
                <div class="rounded-xl border border-[#B8D0E2] bg-[#F4F7FA]/60 p-4 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#1A2840]">{{ __('Screen Reader Announcements') }}</span>
                        <p class="text-xs text-body-muted mt-0.5">
                            {{ __('Enable polite ARIA live-region status cues for assistive technologies.') }}
                        </p>
                    </div>
                    <button type="button"
                            @click="if (typeof toggleScreenReader === 'function') toggleScreenReader()"
                            :class="(typeof a11yScreenReader !== 'undefined' && a11yScreenReader) ? 'bg-[#244F73] text-white border-[#244F73]' : 'bg-white text-[#25313B] border-[#CBD5E1] hover:bg-[#DCEAF4]/50'"
                            class="inline-flex items-center justify-center rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#244F73] shrink-0 cursor-pointer">
                        <span x-text="(typeof a11yScreenReader !== 'undefined' && a11yScreenReader) ? '{{ __('Enabled') }}' : '{{ __('Enable') }}'">{{ __('Enable') }}</span>
                    </button>
                </div>
            </div>

            <!-- Color Scheme Preference -->
            <div class="pt-5 border-t border-gray-100 max-w-md space-y-2.5">
                <div>
                    <h3 class="font-heading text-sm font-bold text-[#1A2840]">{{ __('Interface Color Mode') }}</h3>
                    <p class="text-xs text-body-muted mt-0.5">{{ __('Select your preferred surface brightness mode.') }}</p>
                </div>
                <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                    <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                    <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                    <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
                </flux:radio.group>
            </div>
        </div>
    </x-settings.layout>
</section>
