<?php

namespace App\Services\Payments;

final class PayOSException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $payosCode = '', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
