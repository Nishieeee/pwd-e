{{-- Position Filled - Close Job Prompt Modal --}}
@if ($showCloseJobPromptModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-label="{{ __('Position Filled - Close Job Listing') }}">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 sm:p-7 shadow-2xl space-y-4" wire:click.stop>
            <div class="flex items-start justify-between border-b border-primary-border pb-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 mb-1">
                        {{ __('Hire Completed') }}
                    </div>
                    <h2 class="font-heading text-lg font-bold text-primary-dark">{{ __('Close Filled Job Listing?') }}</h2>
                </div>
                <button type="button" wire:click="keepJobListingOpen" class="text-body-muted hover:text-primary-dark text-xl leading-none cursor-pointer" aria-label="{{ __('Keep open and close dialog') }}">&times;</button>
            </div>

            <p class="text-xs sm:text-sm text-body-muted leading-relaxed">
                {{ __(':name has been hired for ":title". Do you want to close this job listing now to stop receiving new applications?', ['name' => $hiredCandidateName, 'title' => $promptCloseJobTitle]) }}
            </p>

            <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3 text-xs text-sky-900 leading-relaxed">
                <strong>{{ __('Recruitment Tip:') }}</strong> {{ __('Closing the job removes it from public search immediately. If you plan to hire multiple candidates for this role, you can keep it open.') }}
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-primary-border">
                <button type="button" wire:click="keepJobListingOpen" class="rounded-xl border border-primary-border px-4 py-2 text-xs font-semibold text-primary-dark hover:bg-primary-tint transition-colors cursor-pointer">
                    {{ __('Keep Open for More Hires') }}
                </button>
                <button type="button" wire:click="closeJobListing" class="rounded-xl bg-primary-dark px-4 py-2 text-xs font-bold text-white hover:bg-primary shadow-xs transition-colors cursor-pointer">
                    {{ __('Close Job Listing') }}
                </button>
            </div>
        </div>
    </div>
@endif
