<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal payOS client (https://payos.vn/docs). Keys come only from config/services.php → .env.
 * Signatures follow the official payOS SDK: HMAC-SHA256 with the checksum key.
 */
final class PayOSClient
{
    public function configured(): bool
    {
        $c = config('services.payos', []);
        return filled($c['client_id'] ?? null) && filled($c['api_key'] ?? null) && filled($c['checksum_key'] ?? null);
    }

    public function enabled(): bool
    {
        return filter_var(config('services.payos.enabled'), FILTER_VALIDATE_BOOL) && $this->configured();
    }

    /** POST /v2/payment-requests. Returns the verified `data` object. */
    public function createPaymentLink(array $request): array
    {
        foreach (['orderCode', 'amount', 'description', 'cancelUrl', 'returnUrl'] as $key) {
            if (!array_key_exists($key, $request)) throw new RuntimeException('payOS request missing '.$key.'.');
        }
        $request['signature'] = $this->paymentRequestSignature($request);
        return $this->send('post', '/v2/payment-requests', $request);
    }

    /** GET /v2/payment-requests/{orderCode|paymentLinkId}. Returns the verified `data` object. */
    public function getPaymentLink(int|string $id): array
    {
        return $this->send('get', '/v2/payment-requests/'.rawurlencode((string) $id));
    }

    /** POST /v2/payment-requests/{id}/cancel. */
    public function cancelPaymentLink(int|string $id, ?string $reason = null): array
    {
        return $this->send('post', '/v2/payment-requests/'.rawurlencode((string) $id).'/cancel',
            $reason !== null ? ['cancellationReason' => $reason] : []);
    }

    /** POST /confirm-webhook: payOS calls the URL once to validate it. */
    public function confirmWebhook(string $url): array
    {
        $response = $this->http()->post('/confirm-webhook', ['webhookUrl' => $url]);
        $json = $response->json();
        if (!$response->successful() || !is_array($json) || ($json['code'] ?? null) !== '00') {
            throw new PayOSException('payOS từ chối webhook URL: '.($json['desc'] ?? ('HTTP '.$response->status())));
        }
        return $json['data'] ?? [];
    }

    /** Verifies a webhook body; returns its `data` or null when the signature does not match. */
    public function verifyWebhook(array $payload): ?array
    {
        $data = $payload['data'] ?? null;
        $signature = $payload['signature'] ?? null;
        if (!is_array($data) || $data === [] || !is_string($signature) || $signature === '') return null;
        return hash_equals($this->objectSignature($data), strtolower($signature)) ? $data : null;
    }

    public function paymentRequestSignature(array $r): string
    {
        $text = 'amount='.$r['amount'].'&cancelUrl='.$r['cancelUrl'].'&description='.$r['description']
            .'&orderCode='.$r['orderCode'].'&returnUrl='.$r['returnUrl'];
        return hash_hmac('sha256', $text, (string) config('services.payos.checksum_key'));
    }

    /** Same canonical form as the SDK's createSignatureFromObj (keys sorted, key=value joined by &). */
    public function objectSignature(array $data): string
    {
        ksort($data, SORT_STRING);
        $parts = [];
        foreach ($data as $key => $value) {
            $parts[] = $key.'='.$this->canonicalValue($value);
        }
        return hash_hmac('sha256', implode('&', $parts), (string) config('services.payos.checksum_key'));
    }

    private function canonicalValue(mixed $value): string
    {
        if ($value === null || $value === 'null' || $value === 'undefined') return '';
        if (is_bool($value)) return $value ? 'true' : 'false';
        if (is_array($value)) {
            if (!array_is_list($value)) return '[object Object]';
            $items = array_map(function ($item) {
                if (is_array($item) && !array_is_list($item)) ksort($item, SORT_STRING);
                return $item;
            }, $value);
            return json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        return (string) $value;
    }

    private function http(): PendingRequest
    {
        if (!$this->configured()) throw new PayOSException('Chưa cấu hình đủ khóa payOS trong .env.');
        return Http::baseUrl(rtrim((string) config('services.payos.base_url', 'https://api-merchant.payos.vn'), '/'))
            ->acceptJson()->asJson()->timeout(max(3, (int) config('services.payos.timeout', 15)))
            ->withHeaders([
                'x-client-id' => (string) config('services.payos.client_id'),
                'x-api-key' => (string) config('services.payos.api_key'),
            ]);
    }

    private function send(string $method, string $path, array $body = []): array
    {
        try {
            $response = $method === 'get' ? $this->http()->get($path) : $this->http()->post($path, $body);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new PayOSException('Không kết nối được payOS. Vui lòng thử lại.', previous: $e);
        }
        $json = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($json) || ($json['code'] ?? null) !== '00' || !is_array($json['data'] ?? null)) {
            throw new PayOSException('payOS từ chối yêu cầu: '.(is_array($json) ? ($json['desc'] ?? 'không rõ lý do') : 'HTTP '.$response->status()),
                is_array($json) ? (string) ($json['code'] ?? '') : '');
        }
        $signature = $json['signature'] ?? null;
        if (!is_string($signature) || !hash_equals($this->objectSignature($json['data']), strtolower($signature))) {
            throw new PayOSException('Phản hồi payOS không đúng chữ ký; bỏ qua để an toàn.');
        }
        return $json['data'];
    }
}
