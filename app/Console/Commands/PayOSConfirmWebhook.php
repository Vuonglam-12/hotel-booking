<?php

namespace App\Console\Commands;

use App\Services\Payments\PayOSClient;
use Illuminate\Console\Command;

/** Registers the public webhook URL with payOS (payOS calls it once to validate). */
final class PayOSConfirmWebhook extends Command
{
    protected $signature = 'payos:confirm-webhook {url : URL công khai, vd. https://ten-mien/api/payos/webhook}';
    protected $description = 'Đăng ký webhook URL với payOS.';

    public function handle(PayOSClient $client): int
    {
        $url = (string) $this->argument('url');
        if (!preg_match('~^https://[^\s/]+/.*api/payos/webhook$~', $url)) {
            $this->error('URL phải là https và kết thúc bằng /api/payos/webhook.');
            return self::INVALID;
        }
        try {
            $client->confirmWebhook($url);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info('payOS đã xác nhận webhook: '.$url);
        return self::SUCCESS;
    }
}
