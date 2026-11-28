<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use Bazarche\Models\Order;
use Bazarche\Models\Payment;
use Bazarche\Services\PaymentGateway;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use View;

/**
 * کنترلر درگاه پرداخت mock: redirect + simulate + callback.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level security
 */
final class PaymentController extends BaseController
{
    public function redirect(): void
    {
        // این صفحه mock است — از query params امضاشده استفاده می‌کند
        $orderId = Request::int('order_id');
        $amount = Request::int('amount');
        $sig = Request::string('sig');

        $expected = PaymentGateway::initiate($orderId, $amount);
        // مقدار sig باید با initiate مطابقت داشته باشد؛ اگر نه، احتمالا دستکاری است.
        $parsed = parse_url($expected, PHP_URL_QUERY);
        parse_str((string) $parsed, $expectedParams);
        $expectedSig = (string) ($expectedParams['sig'] ?? '');
        if ($sig === '' || !hash_equals($expectedSig, $sig)) {
            $this->flash(Lang::t('invalid_payment_signature'), 'error');
            Response::redirect('/');
            return;
        }

        $this->render('payment/mock-redirect', [
            'orderId'   => $orderId,
            'amount'    => $amount,
            'sig'       => $sig,
            'pageTitle' => Lang::t('payment_gateway') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }

    public function mockPay(): void
    {
        // شبیه‌سازی POST از درگاه به callback
        $orderId = Request::int('order_id');
        $amount = Request::int('amount');
        $sig = Request::string('sig');

        $callbackUrl = '/payment/callback?' . http_build_query([
            'order_id' => $orderId,
            'amount'   => $amount,
            'sig'      => $sig,
        ]);
        Response::redirect($callbackUrl);
    }

    public function callback(): void
    {
        $result = PaymentGateway::verifyCallback($_GET);
        if (!$result['ok']) {
            $this->logger->warning('payment callback rejected', ['reason' => $result['reason']]);
            $this->render('payment/failed', [
                'reason'    => $result['reason'],
                'pageTitle' => Lang::t('payment_failed') . ' — ' . Lang::t('store_name'),
                'activeNav' => '',
            ]);
            return;
        }

        $orderModel = new Order($this->db);
        $paymentModel = new Payment($this->db);
        $order = $orderModel->find($result['order_id']);

        if ($order === null) {
            $this->render('payment/failed', [
                'reason'    => 'order not found',
                'pageTitle' => Lang::t('payment_failed') . ' — ' . Lang::t('store_name'),
                'activeNav' => '',
            ]);
            return;
        }

        // Idempotency: اگر قبلا پرداخت شده، فقط نمایش موفقیت
        $existingPayment = $paymentModel->findByOrderId($result['order_id']);
        if ($existingPayment !== null && $existingPayment['status'] === 'paid') {
            $this->render('payment/success', [
                'order'     => $order,
                'gatewayRef'=> $existingPayment['gateway_ref'],
                'pageTitle' => Lang::t('payment_success') . ' — ' . Lang::t('store_name'),
                'activeNav' => '',
            ]);
            return;
        }

        // اگر مبلغ mismatch باشد، رد کن
        if ((int) $order['total'] !== $result['amount']) {
            $this->logger->error('payment amount mismatch', [
                'order_id' => $order['id'],
                'expected' => (int) $order['total'],
                'got' => $result['amount'],
            ]);
            $this->render('payment/failed', [
                'reason'    => 'amount mismatch',
                'pageTitle' => Lang::t('payment_failed') . ' — ' . Lang::t('store_name'),
                'activeNav' => '',
            ]);
            return;
        }

        $orderModel->markPaid($order['id'], $result['gateway_ref'], $result['amount']);
        $this->logger->info('payment verified', ['order_id' => $order['id'], 'ref' => $result['gateway_ref']]);

        $freshOrder = $orderModel->find($order['id']);
        $this->render('payment/success', [
            'order'     => $freshOrder,
            'gatewayRef'=> $result['gateway_ref'],
            'pageTitle' => Lang::t('payment_success') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }
}
