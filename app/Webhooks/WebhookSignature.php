<?php

namespace App\Webhooks;

class WebhookSignature
{
    private const TOLERANCE_SECONDS = 300;

    public static function sign(string $body, int $timestamp, string $secret): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public static function verify(string $body, string $header, string $secret): bool
    {
        if ($secret === '' || ! preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $header, $matches)) {
            return false;
        }

        $timestamp = (int) $matches[1];

        if (abs(now()->getTimestamp() - $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(self::sign($body, $timestamp, $secret), $header);
    }
}
