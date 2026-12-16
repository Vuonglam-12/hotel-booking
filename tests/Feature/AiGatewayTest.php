<?php

namespace Tests\Feature;

use App\Services\Itinerary\AiGateway;
use App\Services\Itinerary\GroqItineraryContract;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Http;

final class AiGatewayTest extends TestCase
{
    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    public function test_groq_stays_the_default_and_is_called_like_before(): void
    {
        config(['services.ai.provider' => 'groq', 'services.groq.api_key' => 'gk', 'services.groq.model' => 'openai/gpt-oss-20b']);
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => '{"ok":1}']]]])]);
        $this->assertSame('groq', AiGateway::provider());$this->assertTrue(AiGateway::enabled());$this->assertSame('openai/gpt-oss-20b', AiGateway::model());
        $r = app(AiGateway::class)->post(['model' => 'openai/gpt-oss-20b', 'messages' => [['role' => 'user', 'content' => 'x']]]);
        $this->assertSame('{"ok":1}', $r->json('choices.0.message.content'));
        Http::assertSent(fn ($req) => $req->url() === 'https://api.groq.com/openai/v1/chat/completions' && $req->hasHeader('Authorization', 'Bearer gk'));
    }

    public function test_claude_request_and_response_are_translated(): void
    {
        config(['services.ai.provider' => 'anthropic', 'services.anthropic.api_key' => 'ak', 'services.anthropic.model' => 'claude-sonnet-5-5']);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => "```json\n{\"title\":\"Đà Lạt\"}\n```"]]])]);
        $this->assertSame('anthropic', AiGateway::provider());$this->assertSame('claude-sonnet-5-5', AiGateway::model());$this->assertTrue(AiGateway::structured('claude-sonnet-5-5'));
        $schema = ['type' => 'object', 'properties' => ['title' => ['type' => 'string']]];
        $r = app(AiGateway::class)->post(['model' => 'claude-sonnet-5-5', 'temperature' => 1.7, 'max_tokens' => 900,
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'x', 'strict' => true, 'schema' => $schema]],
            'messages' => [['role' => 'system', 'content' => 'Bạn là trợ lý.'], ['role' => 'assistant', 'content' => 'Chào bạn'],
                ['role' => 'user', 'content' => 'Một'], ['role' => 'user', 'content' => 'Hai'], ['role' => 'system', 'content' => 'Sửa lại JSON.']]]);
        $this->assertTrue($r->successful());
        $this->assertSame('{"title":"Đà Lạt"}', $r->json('choices.0.message.content')); // đã bỏ rào ```json
        Http::assertSent(function ($req) {
            $b = $req->data();
            return $req->url() === 'https://api.anthropic.com/v1/messages' && $req->hasHeader('x-api-key', 'ak') && $req->hasHeader('anthropic-version', '2023-06-01')
                && !$req->hasHeader('Authorization')
                && $b['model'] === 'claude-sonnet-5-5' && $b['max_tokens'] === 900 && $b['temperature'] === 1.0
                && str_contains($b['system'], 'Bạn là trợ lý.') && str_contains($b['system'], 'Sửa lại JSON.') && str_contains($b['system'], '"title"')
                && array_column($b['messages'], 'role') === ['user', 'assistant', 'user'] // luôn bắt đầu bằng user, gộp các lượt cùng vai
                && $b['messages'][2]['content'] === "Một\n\nHai";
        });
    }

    public function test_claude_errors_keep_the_status_and_retry_after_for_the_callers(): void
    {
        config(['services.ai.provider' => 'anthropic', 'services.anthropic.api_key' => 'ak']);
        Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'secret-detail']], 429, ['retry-after' => '7'])]);
        $r = app(AiGateway::class)->post(['model' => 'm', 'messages' => [['role' => 'user', 'content' => 'x']]]);
        $this->assertSame(429, $r->status());$this->assertSame('7', $r->header('retry-after'));$this->assertSame('rate_limit_exceeded', $r->json('error.code'));
    }

    public function test_keys_are_required_and_planner_uses_a_strict_schema_for_claude(): void
    {
        config(['services.ai.provider' => 'anthropic', 'services.anthropic.api_key' => '  ']);
        $this->assertFalse(AiGateway::enabled());
        config(['services.ai.provider' => 'groq', 'services.groq.api_key' => 'gk']);
        $this->assertTrue(AiGateway::enabled());$this->assertFalse(AiGateway::structured('llama-3.3-70b-versatile'));
        $this->assertSame(['type' => 'json_object'], app(GroqItineraryContract::class)->fixedSlotFormat('llama-3.3-70b-versatile', ['2030-01-01'], 3));
        config(['services.ai.provider' => 'anthropic']);
        $this->assertSame('json_schema', app(GroqItineraryContract::class)->fixedSlotFormat('claude-sonnet-5-5', ['2030-01-01'], 3)['type']);
    }
}
