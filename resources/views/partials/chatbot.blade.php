@if (config('ai.features.chatbot'))
    @php
        $intro = app(\App\Services\ChatbotService::class)->intro();
        $cbConfig = [
            'greeting' => $intro['greeting'],
            'chips' => $intro['chips'],
            'locale' => app()->getLocale(),
            'error' => __('chat.ui.error'),
        ];
    @endphp
    <div id="cb" class="cb" data-url="{{ route('public.ai.chat') }}" data-token="{{ csrf_token() }}">
        <button type="button" id="cb-launch" class="cb-launch" aria-expanded="false" aria-controls="cb-panel">
            <x-icon name="chat" :size="22" /><span>{{ __('chat.ui.launcher') }}</span>
        </button>

        <section id="cb-panel" class="cb-panel" role="dialog" aria-label="{{ __('chat.ui.title') }}" hidden>
            <header class="cb-head">
                <span class="cb-avatar"><img src="{{ asset('images/mascot.png') }}?v=2"
                        alt="{{ __('public.mascot_alt') }}" width="22" height="36"></span>
                <div class="cb-who"><b>{{ __('chat.ui.title') }}</b>
                    <div class="cb-meta"><small>{{ __('chat.ui.subtitle') }}</small><span
                            class="cb-online">{{ __('chat.ui.online') }}</span></div>
                </div>
                <button type="button" id="cb-restart" class="cb-ic" aria-label="{{ __('chat.ui.restart') }}"
                    title="{{ __('chat.ui.restart') }}"><x-icon name="refresh" :size="17" /></button>
                <button type="button" id="cb-close" class="cb-ic" aria-label="{{ __('chat.ui.close') }}"
                    title="{{ __('chat.ui.close') }}"><x-icon name="x" :size="19" /></button>
            </header>
            <div id="cb-body" class="cb-body" tabindex="0" role="log" aria-live="polite"></div>
            <button type="button" id="cb-down" class="cb-down" hidden
                aria-label="{{ __('chat.ui.scroll') }}"><x-icon name="arrow-down" :size="18" /></button>
            <div id="cb-chips" class="cb-chips"></div>
            <form id="cb-form" class="cb-form" autocomplete="off">
                <input id="cb-input" type="text" maxlength="300" placeholder="{{ __('chat.ui.placeholder') }}"
                    aria-label="{{ __('chat.ui.placeholder') }}" enterkeyhint="send">
                <button type="submit" id="cb-send" class="cb-send" aria-label="{{ __('chat.ui.send') }}"><x-icon
                        name="send" :size="19" /></button>
            </form>
            <p class="cb-note">{{ __('chat.ui.note') }}</p>
        </section>
        <script type="application/json" id="cb-config">{!! json_encode($cbConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    </div>
    <script src="{{ asset('js/chatbot.js') }}?v={{ filemtime(public_path('js/chatbot.js')) }}" defer></script>
@endif
