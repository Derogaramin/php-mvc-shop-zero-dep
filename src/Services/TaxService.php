<?php

declare(strict_types=1);

namespace Bazarche\Services;

use Config;

/**
 * محاسبه مالیات (9% پیش‌فرض) و هزینه ارسال ثابت (45000 IRR).
 *
 * @package Bazarche\Services
 * @version 0.1.0
 * @security-level core
 */
final class TaxService
{
    public static function taxRate(): float
    {
        return (float) Config::get('STORE_TAX_RATE', '0.09');
    }

    public static function shippingFlat(): int
    {
        return Config::getInt('STORE_SHIPPING_FLAT', 45000);
    }

    /**
     * @param array{subtotal:int, discount:int} $input
     * @return array{subtotal:int, discount:int, tax:int, shipping:int, total:int}
     */
    public static function compute(array $input): array
    {
        $subtotal = max(0, (int) $input['subtotal']);
        $discount = max(0, (int) ($input['discount'] ?? 0));
        $taxable = max(0, $subtotal - $discount);
        $tax = (int) round($taxable * self::taxRate());
        $shipping = self::shippingFlat();
        $total = $taxable + $tax + $shipping;
        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax'      => $tax,
            'shipping' => $shipping,
            'total'    => $total,
        ];
    }
}
