@if (config('ai.features.suggest'))
<div class="ai-box" id="ai-box" data-url="{{ route('public.ai.suggest') }}" data-token="{{ csrf_token() }}"
     data-date="{{ $date ?? '' }}" data-time="{{ $time ?? '' }}"
     data-msg-empty="{{ __('public.ai.err_empty') }}" data-msg-fail="{{ __('public.ai.err_fail') }}"
     data-msg-nohost="{{ __('public.ai.no_host') }}" data-msg-done="{{ __('public.ai.done') }}">
    <label for="ai-text"><b>{{ __('public.ai.title') }}</b></label>
    <p class="hint" style="margin:2px 0 8px">{{ __('public.ai.sub') }}</p>
    <div class="ai-row">
        <input id="ai-text" type="text" class="input" maxlength="300" placeholder="{{ __('public.ai.placeholder') }}" autocomplete="off">
        <button type="button" id="ai-go" class="btn">{{ __('public.ai.button') }}</button>
    </div>
    <div id="ai-result" class="ai-result" role="status" aria-live="polite" hidden></div>
</div>
@endif
