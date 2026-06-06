<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * AI-powered SMS copy generation via OpenAI. The API key comes from settings
 * (admin UI) or .env; without a key the feature reports a clean error.
 */
class AiSmsGenerator
{
    public function isConfigured(): bool
    {
        return (bool) $this->apiKey();
    }

    /** @return array{ok:bool, text?:string, error?:string} */
    public function generate(string $prompt, int $maxChars = 320): array
    {
        $key = $this->apiKey();
        if (! $key) {
            return ['ok' => false, 'error' => 'AI API key is not configured (Admin → Settings → AI).'];
        }

        $model = $this->model();
        $endpoint = rtrim($this->baseUrl(), '/').'/chat/completions';

        try {
            $res = Http::withToken($key)->timeout(30)->post($endpoint, [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' =>
                        "You are an SMS marketing copywriter. Write a single concise SMS under {$maxChars} characters. "
                        ."No quotes, no preamble. You may use merge tags like {first_name}."],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'max_tokens' => 200,
                'temperature' => 0.8,
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'AI request failed: '.$e->getMessage()];
        }

        if (! $res->successful()) {
            return ['ok' => false, 'error' => 'AI error: '.($res->json('error.message') ?? $res->status())];
        }

        $text = trim((string) $res->json('choices.0.message.content'));
        return $text === '' ? ['ok' => false, 'error' => 'Empty AI response.'] : ['ok' => true, 'text' => $text];
    }

    private function apiKey(): ?string
    {
        return Setting::get('ai_api_key') ?: Setting::get('openai_api_key') ?: env('OPENAI_API_KEY');
    }

    private function baseUrl(): string
    {
        // OpenAI: https://api.openai.com/v1 · DeepSeek: https://api.deepseek.com/v1
        return Setting::get('ai_base_url') ?: env('OPENAI_BASE_URL', 'https://api.openai.com/v1');
    }

    private function model(): string
    {
        // OpenAI: gpt-4o-mini · DeepSeek: deepseek-chat
        return Setting::get('ai_model') ?: Setting::get('openai_model', env('OPENAI_MODEL', 'gpt-4o-mini'));
    }
}
