<div>
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4" role="dialog" aria-modal="true" aria-labelledby="report-user-modal-title">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 sm:p-7 shadow-xl space-y-5" wire:click.stop>
                <div class="flex items-start justify-between gap-3 border-b border-gray-200 pb-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 mb-1">
                            {{ __('Safety & RA 7277 Compliance') }}
                        </span>
                        <h2 id="report-user-modal-title" class="font-heading text-lg font-bold text-[#1A2840]">
                            {{ __('Report :name', ['name' => $subjectName]) }}
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ __('Reports are reviewed confidentially by PWD-E platform administrators.') }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-700 text-xl leading-none cursor-pointer" aria-label="{{ __('Close') }}">&times;</button>
                </div>

                <form wire:submit="submitReport" class="space-y-4">
                    <div class="space-y-1.5">
                        <label for="report-reason" class="block text-xs font-semibold text-[#1A2840]">
                            {{ __('Reason for Report') }} <span class="text-red-600">*</span>
                        </label>
                        <select id="report-reason"
                                wire:model="reason"
                                class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs text-[#1A2840] focus:border-[#244F73] focus:outline-none">
                            @foreach($reasons as $value => $label)
                                <option value="{{ $value }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                        @error('reason')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="report-details" class="block text-xs font-semibold text-[#1A2840]">
                            {{ __('Details & Evidence') }} <span class="text-red-600">*</span>
                        </label>
                        <textarea id="report-details"
                                  wire:model="details"
                                  rows="4"
                                  placeholder="{{ __('Describe what happened, including dates, job posting, or specific conduct...') }}"
                                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs text-[#1A2840] focus:border-[#244F73] focus:outline-none"></textarea>
                        @error('details')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100">
                        <button type="button"
                                wire:click="closeModal"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 shadow-xs cursor-pointer disabled:opacity-50">
                            <span wire:loading.remove wire:target="submitReport">{{ __('Submit Report') }}</span>
                            <span wire:loading wire:target="submitReport">{{ __('Submitting...') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
