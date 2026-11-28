<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Coupon — کوپن تخفیف با percent/fixed و محدودیت استفاده.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Coupon extends BaseModel
{
    protected string $table = 'coupons';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findByCode(string $code): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM coupons WHERE code = ? LIMIT 1",
            [$code]
        );
    }

    /**
     * اعتبارسنجی کوپن — active، منقضی‌نشده، سقف استفاده، حداقل subtotal.
     * @return array{ok: bool, reason: string, coupon: ?array}
     */
    public function validate(string $code, int $subtotal): array
    {
        $coupon = $this->findByCode($code);
        if ($coupon === null) {
            return ['ok' => false, 'reason' => 'کوپن یافت نشد', 'coupon' => null];
        }
        if ((int) $coupon['is_active'] !== 1) {
            return ['ok' => false, 'reason' => 'کوپن غیرفعال است', 'coupon' => null];
        }
        if ($coupon['expires_at'] !== null && strtotime((string) $coupon['expires_at']) < time()) {
            return ['ok' => false, 'reason' => 'کوپن منقضی شده است', 'coupon' => null];
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['ok' => false, 'reason' => 'سقف استفاده از کوپن تمام شده', 'coupon' => null];
        }
        if ($subtotal < (int) $coupon['min_subtotal']) {
            return ['ok' => false, 'reason' => 'حداقل خرید برای این کوپن: ' . $coupon['min_subtotal'], 'coupon' => null];
        }
        return ['ok' => true, 'reason' => '', 'coupon' => $coupon];
    }

    /** محاسبه مبلغ تخفیف بر اساس نوع کوپن. */
    public function computeDiscount(array $coupon, int $subtotal): int
    {
        if ($coupon['type'] === 'percent') {
            $d = (int) round($subtotal * ((int) $coupon['value']) / 100);
            return max(0, min($d, $subtotal));
        }
        // fixed
        return max(0, min((int) $coupon['value'], $subtotal));
    }

    public function create(array $data): int
    {
        $this->db->execute(
            "INSERT INTO coupons (code, type, value, min_subtotal, expires_at, usage_limit, is_active, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)",
            [
                $data['code'],
                $data['type'],
                (int) $data['value'],
                (int) ($data['min_subtotal'] ?? 0),
                !empty($data['expires_at']) ? $data['expires_at'] : null,
                !empty($data['usage_limit']) ? (int) $data['usage_limit'] : null,
                date('c'),
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function allActive(): array
    {
        return $this->db->query("SELECT * FROM coupons ORDER BY id DESC");
    }
}
