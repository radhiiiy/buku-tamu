<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Pembungkus model AI. Driver dipilih lewat AI_DRIVER (none | gemini | openai).
 *
 * Aturan utama: kegagalan AI TIDAK PERNAH melempar error. Semua method mengembalikan null,
 * lalu pemanggil memakai cadangan berbasis aturan. Isi prompt tidak ditulis ke log.
 */
class AiService
{
    private const LIMIT_KEY = 'ai:requests';

    public function driver(): string
    {
        return (string) config('ai.driver', 'none');
    }

    /** True bila driver dipilih dan kuncinya terisi. */
    public function enabled(): bool
    {
        return match ($this->driver()) {
            'gemini' => filled(config('ai.gemini.key')),
            'openai' => filled(config('ai.openai.key')),
            default => false,
        };
    }

    public function model(): string
    {
        return match ($this->driver()) {
            'gemini' => (string) config('ai.gemini.model'),
            'openai' => (string) config('ai.openai.model'),
            default => '-',
        };
    }

    /**
     * Minta jawaban JSON. Mengembalikan array, atau null bila AI mati / gagal / jawaban bukan JSON.
     *
     * @return array<string, mixed>|null
     */
    public function json(string $system, string $user): ?array
    {
        $raw = $this->ask($system, $user, true);
        if ($raw === null) {
            return null;
        }

        return $this->decode($raw);
    }

    /** Ambil objek JSON dari teks, termasuk bila model membungkusnya dengan ```json ... ```. */
    public function decode(string $raw): ?array
    {
        $raw = trim($raw);
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }
        $data = json_decode(substr($raw, $start, $end - $start + 1), true);

        return is_array($data) ? $data : null;
    }

    private function ask(string $system, string $user, bool $json): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $cacheKey = 'ai:'.sha1($this->driver().'|'.$this->model().'|'.$system.'|'.$user);
        if (($hit = Cache::get($cacheKey)) !== null) {
            return $hit;
        }

        // Jatah gratis terbatas: lewat batas per menit langsung pakai cadangan, jangan antre.
        $max = (int) config('ai.max_per_minute', 10);
        if ($max > 0) {
            if (RateLimiter::tooManyAttempts(self::LIMIT_KEY, $max)) {
                Log::info('[AI] dilewati: batas per menit tercapai.');

                return null;
            }
            RateLimiter::hit(self::LIMIT_KEY, 60);
        }

        try {
            $text = match ($this->driver()) {
                'gemini' => $this->gemini($system, $user, $json),
                'openai' => $this->openai($system, $user, $json),
                default => null,
            };
        } catch (Throwable $e) {
            Log::warning('[AI] gagal: '.get_class($e).' '.$e->getMessage());

            return null;
        }

        if ($text !== null && $text !== '') {
            Cache::put($cacheKey, $text, now()->addMinutes((int) config('ai.cache_minutes', 10)));

            return $text;
        }

        return null;
    }

    private function gemini(string $system, string $user, bool $json): ?string
    {
        $cfg = config('ai.gemini');
        $url = rtrim($cfg['endpoint'], '/').'/models/'.$cfg['model'].':generateContent';

        $res = Http::withHeaders(['x-goog-api-key' => (string) $cfg['key']])
            ->connectTimeout(4)->timeout((int) config('ai.timeout', 8))->acceptJson()
            ->post($url, [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig' => array_filter([
                    'temperature' => 0.2,
                    'maxOutputTokens' => 2048,
                    'responseMimeType' => $json ? 'application/json' : null,
                ], fn ($v) => $v !== null),
            ]);

        if ($res->failed()) {
            Log::warning('[AI:gemini] HTTP '.$res->status().' '.($res->json('error.status') ?? ''));

            return null;
        }

        $parts = $res->json('candidates.0.content.parts') ?? [];
        $text = collect($parts)->pluck('text')->filter()->implode('');

        return $text !== '' ? $text : null;
    }

    private function openai(string $system, string $user, bool $json): ?string
    {
        $cfg = config('ai.openai');

        $res = Http::withToken((string) $cfg['key'])
            ->connectTimeout(4)->timeout((int) config('ai.timeout', 8))->acceptJson()
            ->post(rtrim($cfg['base_url'], '/').'/chat/completions', array_filter([
                'model' => $cfg['model'],
                'temperature' => 0.2,
                'max_tokens' => 1024,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
                'response_format' => ($json && $cfg['json_mode']) ? ['type' => 'json_object'] : null,
            ], fn ($v) => $v !== null));

        if ($res->failed()) {
            Log::warning('[AI:openai] HTTP '.$res->status());

            return null;
        }

        $text = trim((string) $res->json('choices.0.message.content'));

        return $text !== '' ? $text : null;
    }
}
