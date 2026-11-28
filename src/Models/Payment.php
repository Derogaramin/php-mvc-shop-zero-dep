<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Payment — رکوردهای درگاه پرداخت.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Payment extends BaseModel
{
    protected string $table = 'payments';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findByGatewayRef(string $ref): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM payments WHERE gateway_ref = ? LIMIT 1",
            [$ref]
        );
    }

    public function findByOrderId(int $orderId): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM payments WHERE order_id = ? LIMIT 1",
            [$orderId]
        );
    }

    /** رکورد پرداخت در حالت pending — برای callback اتمیک. */
    public function createPending(int $orderId, string $gatewayRef, int $amount): int
    {
        $this->db->execute(
            "INSERT INTO payments (order_id, gateway_ref, amount, status, created_at)
             VALUES (?, ?, ?, 'pending', ?)",
            [$orderId, $gatewayRef, $amount, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }
}
