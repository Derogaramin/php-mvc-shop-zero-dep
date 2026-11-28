<?php

declare(strict_types=1);

namespace Bazarche\Services;

use Config;

/**
 * درگاه پرداخت mock — با redirect و callback امضاشده با HMAC.
 * این کلاس آماده bridge به درگاه واقعی است؛ فقط دو متد initiate/verifyCallback
 * باید با API درگاه بانکی جایگزین شوند.
 *
 * @package Bazarche\Services
 * @version 0.1.0
 * @security-level security
 */
final class PaymentGateway
{
    /** مسیر redirect به صفحه درگاه شبیه‌سازی‌شده. */
    public const MOCK_REDIRECT_PATH = '/payment/mock-redirect';

    /** مسیر callback تأیید. */
    public const CALLBACK_PATH = '/payment/callback';

    /**
     * ساخت URL redirect به درگاه.
     *
     * @return string URL کامل با signature
     */
    public static function initiate(int $orderId, int $amountIrr): string
    {
        $sig = self::sign($orderId, $amountIrr);
        return self::MOCK_REDIRECT_PATH . '?' . http_build_query([
            'order_id' => $orderId,
            'amount'   => $amountIrr,
            'sig'      => $sig,
        ]);
    }

    /**
     * @param array<string, mixed> $query معمولاً $_GET
     * @return array{ok: bool, order_id: int, amount: int, gateway_ref: string|null, reason: string}
     */
    public static function verifyCallback(array $query): array
    {
        $orderId = filter_var($query['order_id'] ?? null, FILTER_VALIDATE_INT);
        $amount = filter_var($query['amount'] ?? null, FILTER_VALIDATE_INT);
        $sig = (string) ($query['sig'] ?? '');

        if ($orderId === false || $amount === false || $sig === '') {
            return ['ok' => false, 'order_id' => 0, 'amount' => 0, 'gateway_ref' => null, 'reason' => 'missing params'];
        }
        $expected = self::sign((int) $orderId, (int) $amount);
        if (!hash_equals($expected, $sig)) {
            return ['ok' => false, 'order_id' => (int) $orderId, 'amount' => (int) $amount, 'gateway_ref' => null, 'reason' => 'bad signature'];
        }
        // gateway_ref = یک شناسه یکتا برای هر پرداخت موفق
        $ref = 'MCK-' . strtoupper(substr(hash('sha256', $orderId . '|' . $amount . '|' . time()), 0, 12));
        return ['ok' => true, 'order_id' => (int) $orderId, 'amount' => (int) $amount, 'gateway_ref' => $ref, 'reason' => ''];
    }

    private static function sign(int $orderId, int $amount): string
    {
        $secret = Config::get('PAYMENT_GATEWAY_SECRET', 'change-me');
        return hash_hmac('sha256', "order_id={$orderId}&amount={$amount}", $secret);
    }
}
