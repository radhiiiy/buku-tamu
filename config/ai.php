<?php

return [
    // none   : AI mati. Semua fitur tetap jalan dengan aturan sederhana (tanpa internet / tanpa API key).
    // gemini : Google Gemini API (ada tier gratis, kunci dari https://aistudio.google.com/apikey)
    // openai : API kompatibel OpenAI, mis. Groq atau OpenRouter (keduanya punya model gratis)
    'driver' => env('AI_DRIVER', 'none'),

    // Batas keamanan agar jatah gratis tidak cepat habis dan halaman tidak menunggu terlalu lama.
    'timeout' => (int) env('AI_TIMEOUT', 8),
    'max_per_minute' => (int) env('AI_MAX_PER_MINUTE', 10),
    'cache_minutes' => (int) env('AI_CACHE_MINUTES', 10),

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // Nama model gratis berubah dari waktu ke waktu. Cek daftar terbaru di Google AI Studio.
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
    ],

    'openai' => [
        'key' => env('OPENAI_COMPAT_KEY'),
        // Groq       : https://api.groq.com/openai/v1
        // OpenRouter : https://openrouter.ai/api/v1  (pakai model berakhiran ":free")
        'base_url' => env('OPENAI_COMPAT_URL', 'https://api.groq.com/openai/v1'),
        'model' => env('OPENAI_COMPAT_MODEL', 'llama-3.3-70b-versatile'),
        // Sebagian model gratis tidak mendukung response_format JSON; matikan bila error 400.
        'json_mode' => (bool) env('OPENAI_COMPAT_JSON_MODE', true),
    ],

    // Saklar per fitur
    'features' => [
        'suggest' => (bool) env('AI_SUGGEST', true),
        'chatbot' => (bool) env('AI_CHATBOT', true),
        // Default: pesan WhatsApp hanya dipersonalisasi bila WHATSAPP_DRIVER=fonnte (benar-benar terkirim).
        // Set true untuk melihat hasil AI di storage/logs saat masih memakai driver log.
        'whatsapp_log_preview' => (bool) env('AI_WHATSAPP_LOG_PREVIEW', false),
    ],
];
