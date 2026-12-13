<?php

namespace App\Services\Itinerary;

use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Điểm duy nhất gọi mô hình AI cho Lịch trình AI/trợ lý du lịch.
 * AI_PROVIDER=groq (mặc định, như cũ) hoặc anthropic (Claude). Với Claude, yêu cầu kiểu OpenAI/Groq được đổi sang
 * Messages API và câu trả lời được đưa về dạng choices[0].message.content để các lớp phía trên không phải đổi.
 */
final class AiGateway
{
    public static function provider(): string
    {
        return config('services.ai.provider') === 'anthropic' ? 'anthropic' : 'groq';
    }

    public static function key(): ?string
    {
        $key = config(self::provider() === 'anthropic' ? 'services.anthropic.api_key' : 'services.groq.api_key');
        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public static function enabled(): bool
    {
        return self::key() !== null;
    }

    public static function model(): ?string
    {
        $model = config(self::provider() === 'anthropic' ? 'services.anthropic.model' : 'services.groq.model');
        return is_string($model) && trim($model) !== '' ? trim($model) : null;
    }

    /** Mô hình có tuân theo JSON schema chặt (gpt-oss trên Groq, hoặc Claude kèm schema trong chỉ dẫn). */
    public static function structured(string $model): bool
    {
        return self::provider() === 'anthropic' || in_array($model, ['openai/gpt-oss-20b', 'openai/gpt-oss-120b'], true);
    }

    public function post(array $request): Response
    {
        $key = (string) self::key();
        if (self::provider() === 'anthropic') return $this->anthropic($key, $request);
        return Http::acceptJson()->withToken($key)->connectTimeout(5)->timeout(40)->withOptions(['allow_redirects' => false])
            ->post('https://api.groq.com/openai/v1/chat/completions', $request);
    }

    private function anthropic(string $key, array $request): Response
    {
        $system = [];
        $messages = [];
        foreach ($request['messages'] ?? [] as $m) {
            $content = (string) ($m['content'] ?? '');
            if (($m['role'] ?? '') === 'system') { $system[] = $content; continue; }
            $role = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            if ($messages && end($messages)['role'] === $role) { $messages[count($messages) - 1]['content'] .= "\n\n".$content; continue; }
            $messages[] = ['role' => $role, 'content' => $content];
        }
        if (!$messages || $messages[0]['role'] !== 'user') array_unshift($messages, ['role' => 'user', 'content' => '(Bắt đầu)']);
        $format = $request['response_format'] ?? null;
        if (($format['type'] ?? '') === 'json_schema') {
            $system[] = "Chỉ trả về MỘT đối tượng JSON hợp lệ (không markdown, không giải thích) đúng JSON Schema sau:\n"
                .json_encode($format['json_schema']['schema'] ?? new \stdClass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (($format['type'] ?? '') === 'json_object') {
            $system[] = 'Chỉ trả về MỘT đối tượng JSON hợp lệ, không markdown, không giải thích ngoài JSON.';
        }
        $body = ['model' => $request['model'], 'max_tokens' => max(256, (int) ($request['max_tokens'] ?? 1800)), 'messages' => $messages];
        if ($system) $body['system'] = implode("\n\n", $system);
        if (isset($request['temperature'])) $body['temperature'] = max(0.0, min(1.0, (float) $request['temperature']));
        try {
            $response = Http::acceptJson()->withHeaders(['x-api-key' => $key, 'anthropic-version' => (string) config('services.anthropic.version', '2023-06-01')])
                ->connectTimeout(5)->timeout(60)->withOptions(['allow_redirects' => false])
                ->post(rtrim((string) config('services.anthropic.base_url', 'https://api.anthropic.com/v1'), '/').'/messages', $body);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw $e; // các lớp phía trên đã xử lý lỗi kết nối như với Groq
        }
        $headers = [];
        foreach (['retry-after', 'request-id'] as $name) if ($response->header($name) !== '') $headers[$name] = $response->header($name);
        if (!$response->successful()) {
            $codes = ['rate_limit_error' => 'rate_limit_exceeded', 'not_found_error' => 'model_not_found', 'invalid_request_error' => 'invalid_request_error'];
            $type = (string) $response->json('error.type');
            return $this->wrap($response->status(), $headers, ['error' => ['code' => $codes[$type] ?? $type, 'message' => (string) $response->json('error.message')]]);
        }
        $text = '';
        foreach ((array) $response->json('content', []) as $block) if (($block['type'] ?? '') === 'text') $text .= (string) ($block['text'] ?? '');
        $text = trim(preg_replace(['/^```(?:json)?\s*/i', '/\s*```$/'], '', trim($text)));
        return $this->wrap(200, $headers, ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]]);
    }

    private function wrap(int $status, array $headers, array $body): Response
    {
        return new Response(new PsrResponse($status, $headers + ['Content-Type' => 'application/json'], json_encode($body, JSON_UNESCAPED_UNICODE)));
    }
}
