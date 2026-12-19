<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiNewsDraftService
{
    /**
     * @return array{
     *     title: string,
     *     summary: string,
     *     body: string,
     *     key_points: array<int, string>,
     *     new_tags: string,
     *     meta_title: string,
     *     meta_description: string,
     *     focus_keyword: string,
     *     secondary_keywords: array<int, string>
     * }
     */
    public function generate(string $topic, string $language = 'en'): array
    {
        if (! filter_var(Setting::get('ai.enabled', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('AI drafting is disabled in site settings.');
        }

        $apiKey = Setting::get('ai.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('AI API key is not configured in site settings.');
        }

        $provider = (string) Setting::get('ai.provider', 'openai');
        $baseUrl = rtrim((string) Setting::get('ai.base_url', 'https://api.openai.com/v1'), '/');
        $model = (string) Setting::get('ai.model', 'gpt-4o-mini');
        $maxTokens = max(256, (int) Setting::get('ai.max_tokens', 2048));
        $temperature = (float) Setting::get('ai.temperature', 0.4);
        $customSystem = trim((string) Setting::get('ai.system_prompt', ''));

        $systemPrompt = trim(implode("\n\n", array_filter([
            'You are a senior newsroom editor. Write accurate, neutral, well-structured journalism.',
            $customSystem,
            'Return ONLY valid JSON (no markdown fences) with these exact keys:
{
  "title": "Headline (max 180 chars)",
  "summary": "Concise 1-2 sentence summary (max 400 chars)",
  "body": "Full news article formatted with clean HTML <p> and <h2> tags",
  "key_points": ["Point 1", "Point 2", "Point 3"],
  "new_tags": "tag1, tag2, tag3, tag4",
  "meta_title": "SEO title (max 70 chars)",
  "meta_description": "SEO meta description (max 320 chars)",
  "focus_keyword": "Primary SEO keyword",
  "secondary_keywords": ["keyword 1", "keyword 2", "keyword 3", "keyword 4"]
}',
        ])));

        $userPrompt = "Language: {$language}\nTopic / Notes:\n{$topic}";

        $rawText = match ($provider) {
            'anthropic' => $this->callAnthropic($baseUrl, $apiKey, $model, $maxTokens, $temperature, $systemPrompt, $userPrompt),
            'gemini' => $this->callGemini($baseUrl, $apiKey, $model, $maxTokens, $temperature, $systemPrompt, $userPrompt),
            default => $this->callOpenAiCompatible($baseUrl, $apiKey, $model, $maxTokens, $temperature, $systemPrompt, $userPrompt),
        };

        return $this->parseJsonResponse($rawText);
    }

    private function callOpenAiCompatible(
        string $baseUrl,
        string $apiKey,
        string $model,
        int $maxTokens,
        float $temperature,
        string $systemPrompt,
        string $userPrompt,
    ): string {
        /** @var Response $response */
        $response = Http::timeout(60)
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('AI provider error: '.$response->body());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }

    private function callAnthropic(
        string $baseUrl,
        string $apiKey,
        string $model,
        int $maxTokens,
        float $temperature,
        string $systemPrompt,
        string $userPrompt,
    ): string {
        /** @var Response $response */
        $response = Http::timeout(60)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->post("{$baseUrl}/messages", [
                'model' => $model,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic API error: '.$response->body());
        }

        return (string) data_get($response->json(), 'content.0.text', '');
    }

    private function callGemini(
        string $baseUrl,
        string $apiKey,
        string $model,
        int $maxTokens,
        float $temperature,
        string $systemPrompt,
        string $userPrompt,
    ): string {
        $endpoint = "{$baseUrl}/models/{$model}:generateContent?key=".urlencode($apiKey);

        /** @var Response $response */
        $response = Http::timeout(60)->post($endpoint, [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
            ],
            'generationConfig' => [
                'maxOutputTokens' => $maxTokens,
                'temperature' => $temperature,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Gemini API error: '.$response->body());
        }

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    /**
     * @return array{
     *     title: string,
     *     summary: string,
     *     body: string,
     *     key_points: array<int, string>,
     *     new_tags: string,
     *     meta_title: string,
     *     meta_description: string,
     *     focus_keyword: string,
     *     secondary_keywords: array<int, string>
     * }
     */
    private function parseJsonResponse(string $raw): array
    {
        $cleaned = trim($raw);
        $cleaned = preg_replace('/\A```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```\z/', '', $cleaned) ?? $cleaned;

        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('AI response was not valid JSON.');
        }

        return [
            'title' => mb_substr(trim((string) ($decoded['title'] ?? '')), 0, 180),
            'summary' => mb_substr(trim((string) ($decoded['summary'] ?? '')), 0, 400),
            'body' => trim((string) ($decoded['body'] ?? '')),
            'key_points' => array_values(array_slice(array_filter(array_map(
                fn ($v): string => mb_substr(trim((string) $v), 0, 255),
                is_array($decoded['key_points'] ?? null) ? $decoded['key_points'] : [],
            )), 0, 5)),
            'new_tags' => mb_substr(trim((string) ($decoded['new_tags'] ?? '')), 0, 500),
            'meta_title' => mb_substr(trim((string) ($decoded['meta_title'] ?? '')), 0, 70),
            'meta_description' => mb_substr(trim((string) ($decoded['meta_description'] ?? '')), 0, 320),
            'focus_keyword' => mb_substr(trim((string) ($decoded['focus_keyword'] ?? '')), 0, 100),
            'secondary_keywords' => array_values(array_slice(array_filter(array_map(
                fn ($v): string => mb_substr(trim((string) $v), 0, 100),
                is_array($decoded['secondary_keywords'] ?? null) ? $decoded['secondary_keywords'] : [],
            )), 0, 6)),
        ];
    }
}
