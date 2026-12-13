<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Small wrapper around the Gemini REST API.
 *
 * Google retires models and some models are often busy (503), so we try a
 * short list of models in order and remember the one that answered.
 * Every AI feature also has a non-AI fallback, so the site never breaks.
 */
class GeminiService
{
    /** Model that answered the last request (null = AI did not answer). */
    public ?string $lastModel = null;

    public function isEnabled(): bool
    {
        return ! empty(config('services.gemini.key'));
    }

    /** Models to try, best first: the remembered one, the configured one, then the fallbacks. */
    private function models(): array
    {
        $list = array_merge(
            [Cache::get('gemini.working_model')],
            [config('services.gemini.model')],
            config('services.gemini.fallbacks', [])
        );

        return array_values(array_unique(array_filter($list)));
    }

    /**
     * Ask Gemini for a JSON answer. Returns the decoded array or null on failure.
     */
    public function json(string $prompt, float $temperature = 0.6, array $preferred = [], int $timeout = 15): ?array
    {
        $this->lastModel = null;
        if (! $this->isEnabled()) {
            return null;
        }

        if (! $this->mayCall()) {
            return null;
        }
        $deadline = microtime(true) + min($timeout + 5, 25);   // one request never waits longer than this in total

        // $preferred: stronger models for a harder job (e.g. drawing), tried before the usual list
        $models = array_values(array_unique(array_merge($preferred, array_slice($this->models(), 0, 3))));
        foreach (array_slice($models, 0, 4) as $model) {
            $left = (int) floor($deadline - microtime(true));
            if ($left < 3) {
                break;   // no time left for another model
            }
            $data = $this->callModel($model, $prompt, $temperature, min($timeout, $left));
            if ($data !== null) {
                $this->lastModel = $model;
                if (! $preferred) {   // a model picked for one hard job does not become everyone's default
                    Cache::put('gemini.working_model', $model, now()->addHours(6));
                }

                return $data;
            }
        }
        Cache::put('gemini.resting', true, now()->addMinute());   // every model failed: the next minute uses the fallback at once

        return null;
    }

    // Protect the server: every AI call keeps one PHP worker waiting. When Google is down, or too many people
    // ask at once (or someone floods the AI pages from many addresses), answer at once with the non-AI fallback
    // instead of filling every worker with a waiting request.
    private function mayCall(): bool
    {
        if (Cache::get('gemini.resting')) {
            return false;   // Google failed a moment ago: rest a minute before trying again
        }

        return RateLimiter::attempt('gemini:all-visitors', (int) config('services.gemini.per_minute', 60), fn () => true, 60);   // false = the whole site's AI budget for this minute is used up
    }

    // One model, one try: the decoded JSON answer, or null so the next model is tried.
    private function callModel(string $model, string $prompt, float $temperature, int $timeout): ?array
    {
        try {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->connectTimeout(5)
                ->timeout($timeout)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => $temperature,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning("Gemini {$model} exception: " . $e->getMessage());

            return null;
        }

        if (! $response->successful()) {
            // 404 = model retired, 429/503 = busy: try the next model.
            Log::warning('Gemini failed', ['model' => $model, 'status' => $response->status()]);
            if ($response->status() === 404) {
                Cache::forget('gemini.working_model');
            }

            return null;
        }

        $text = (string) $response->json('candidates.0.content.parts.0.text');
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text));
        $data = json_decode($text, true);

        return is_array($data) ? $data : null;
    }

    /** Language instruction for prompts, following the visitor's language. */
    public function languageHint(): string
    {
        return app()->getLocale() === 'ar'
            ? 'Write every human-readable text value in Arabic (warm, simple, Jordanian-friendly).'
            : 'Write every human-readable text value in English.';
    }
}
