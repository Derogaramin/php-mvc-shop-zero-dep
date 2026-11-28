<?php

declare(strict_types=1);

namespace Shop\Controllers;

use Auth;
use BaseController;
use Shop\Models\Address;
use Shop\Models\Coupon;
use Shop\Models\Order;
use Shop\Models\Product;
use Shop\Services\PaymentGateway;
use Shop\Services\TaxService;
use Cart;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use SecureSession;
use Validator;
use View;

/**
 * کنترلر تسویه: مراحل آدرس + ثبت + redirect به درگاه.
 *
 * @package Shop\Controllers
 * @version 0.1.0
 * @security-level security
 */
final class CheckoutController extends BaseController
{
    public function index(): void
    {
        // حفره امنیتی: نقش‌های مدیریتی نباید بتوانند به صفحه تسویه دسترسی داشته باشند.
        if (Auth::check() && !Auth::isCustomer()) {
            $this->flash(Lang::t('staff_cannot_shop'), 'error');
            Response::redirect('/');
            return;
        }
        $cartItems = Cart::items();
        if ($cartItems === []) {
            $this->flash(Lang::t('empty_cart'), 'error');
            Response::redirect('/cart');
            return;
        }
        $user = Auth::user();
        $addressModel = new Address($this->db);
        $addresses = $addressModel->forUser((int) $user['id']);

        // کوپن ذخیره‌شده در session برای ادامه
        SecureSession::start();
        $appliedCouponCode = $_SESSION['_checkout_coupon'] ?? '';

        $subtotal = Cart::subtotalIrr($this->db);
        $discount = $this->discountForCoupon($appliedCouponCode, $subtotal);
        $totals = TaxService::compute(['subtotal' => $subtotal, 'discount' => $discount]);

        $this->render('checkout/index', [
            'addresses'  => $addresses,
            'cartItems'  => $cartItems,
            'subtotal'   => $subtotal,
            'couponCode' => $appliedCouponCode,
            'totals'     => $totals,
            'pageTitle'  => Lang::t('checkout') . ' — ' . Lang::t('store_name'),
            'activeNav'  => 'cart',
        ]);
    }

    /** محاسبه تخفیف برای کوپن ذخیره‌شده در session (برای نمایش در صفحه checkout). */
    private function discountForCoupon(string $couponCode, int $subtotal): int
    {
        if ($couponCode === '') {
            return 0;
        }
        $couponModel = new Coupon($this->db);
        $result = $couponModel->validate($couponCode, $subtotal);
        if (!$result['ok']) {
            return 0;
        }
        return $couponModel->computeDiscount($result['coupon'], $subtotal);
    }

    public function address(): void
    {
        // ذخیره آدرس انتخابی یا新建
        $user = Auth::user();
        $addressId = Request::int('address_id');
        $fullName = Request::string('full_name');
        $phone = Request::string('phone');
        $line1 = Request::string('line1');
        $city = Request::string('city');
        $postalCode = Request::string('postal_code');

        $addressModel = new Address($this->db);
        if ($addressId <= 0) {
            // Use snake_case keys to match the validator field names
            $v = new Validator([
                'full_name' => $fullName,
                'phone'     => $phone,
                'line1'     => $line1,
                'city'      => $city,
            ]);
            $v->required('full_name')->length('full_name', 2, 120)
              ->required('phone')->length('phone', 6, 20)
              ->required('line1')->length('line1', 5, 255)
              ->required('city')->length('city', 2, 80);
            if ($v->fails()) {
                $this->flash(implode(' ', $v->errors()), 'error');
                Response::redirect('/checkout');
                return;
            }
            $addressId = $addressModel->create((int) $user['id'], $fullName, $phone, $line1, $city, $postalCode !== '' ? $postalCode : null);
        }
        SecureSession::start();
        $_SESSION['_checkout_address_id'] = $addressId;

        // کوپن نیز در همین مرحله اعمال می‌شود
        $couponCode = Request::string('coupon_code');
        if ($couponCode !== '') {
            $_SESSION['_checkout_coupon'] = $couponCode;
        }

        $this->flash(Lang::t('address_saved'), 'success');
        Response::redirect('/checkout');
    }

    public function place(): void
    {
        // حفره امنیتی: نقش‌های مدیریتی نباید بتوانند سفارش ثبت کنند.
        if (Auth::check() && !Auth::isCustomer()) {
            $this->flash(Lang::t('staff_cannot_shop'), 'error');
            Response::redirect('/');
            return;
        }
        $user = Auth::user();
        SecureSession::start();

        $this->logger->info('checkout.place called', [
            'user_id' => $user['id'] ?? 0,
            'session_id' => session_id(),
            '_checkout_address_id_before' => $_SESSION['_checkout_address_id'] ?? 'NOT SET',
            'post_fields' => array_keys($_POST),
            'full_name_in_post' => isset($_POST['full_name']),
        ]);

        // اگر فرم آدرس همراه با Place Order ارسال شده (button form="checkout-form" + formaction=/checkout/place)
        // ابتدا آدرس را ذخیره کن تا _checkout_address_id در session ست شود.
        $fullName = Request::string('full_name');
        $phone = Request::string('phone');
        $line1 = Request::string('line1');
        $city = Request::string('city');
        if ($fullName !== '' && $phone !== '' && $line1 !== '' && $city !== '') {
            $addressIdFromPost = Request::int('address_id');
            $postalCode = Request::string('postal_code');

            // اگر address_id > 0 باشد، یعنی کاربر آدرس ذخیره‌شده را انتخاب کرده — آن را در session ست کن
            if ($addressIdFromPost > 0) {
                $_SESSION['_checkout_address_id'] = $addressIdFromPost;
                $this->logger->info('place: using saved address', ['address_id' => $addressIdFromPost]);
            } else {
                // اعتبارسنجی و ساخت آدرس جدید
                $v = new Validator([
                    'full_name' => $fullName,
                    'phone'     => $phone,
                    'line1'     => $line1,
                    'city'      => $city,
                ]);
                $v->required('full_name')->length('full_name', 2, 120)
                  ->required('phone')->length('phone', 6, 20)
                  ->required('line1')->length('line1', 5, 255)
                  ->required('city')->length('city', 2, 80);
                if ($v->passes()) {
                    $addressModel = new Address($this->db);
                    $newId = $addressModel->create((int) $user['id'], $fullName, $phone, $line1, $city, $postalCode !== '' ? $postalCode : null);
                    $_SESSION['_checkout_address_id'] = $newId;
                    $this->logger->info('place: created new address', ['address_id' => $newId]);
                } else {
                    $this->logger->warning('place: address validation failed', ['errors' => $v->errors()]);
                    $this->flash(Lang::t('address_required') . ': ' . implode(' ', $v->errors()), 'error');
                    Response::redirect('/checkout');
                    return;
                }
            }

            // کوپن نیز در همین مرحله اعمال می‌شود
            $couponCode = Request::string('coupon_code');
            if ($couponCode !== '') {
                $_SESSION['_checkout_coupon'] = $couponCode;
            }
        } else {
            $this->logger->warning('place: address fields missing from POST', [
                'full_name' => $fullName,
                'phone' => $phone,
                'line1' => $line1,
                'city' => $city,
            ]);
        }

        $addressId = (int) ($_SESSION['_checkout_address_id'] ?? 0);
        $this->logger->info('place: final address_id', ['address_id' => $addressId]);
        if ($addressId <= 0) {
            $this->flash(Lang::t('address_required'), 'error');
            Response::redirect('/checkout');
            return;
        }
        $cartItems = Cart::items();
        if ($cartItems === []) {
            $this->flash(Lang::t('empty_cart'), 'error');
            Response::redirect('/cart');
            return;
        }

        // بارگذاری محصولات برای snapshot
        $productModel = new Product($this->db);
        $ids = array_column($cartItems, 'product_id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->query("SELECT * FROM products WHERE id IN ({$placeholders})", $ids);
        $productsById = [];
        foreach ($rows as $r) {
            $productsById[(int) $r['id']] = $r;
        }
        $itemsForOrder = [];
        foreach ($cartItems as $item) {
            $p = $productsById[$item['product_id']] ?? null;
            if ($p === null) {
                continue;
            }
            $itemsForOrder[] = [
                'product_id' => $item['product_id'],
                'qty'        => $item['qty'],
                'title'      => $p['title_' . Lang::current()] ?? $p['title_fa'],
                'price_irr'  => (int) $p['price_irr'],
            ];
        }
        if ($itemsForOrder === []) {
            $this->flash(Lang::t('cart_empty_after_sync'), 'error');
            Response::redirect('/cart');
            return;
        }

        $subtotal = Cart::subtotalIrr($this->db);
        $couponCode = (string) ($_SESSION['_checkout_coupon'] ?? '');
        $discount = 0;
        $couponId = null;
        if ($couponCode !== '') {
            $couponModel = new Coupon($this->db);
            $couponCheck = $couponModel->validate($couponCode, $subtotal);
            if ($couponCheck['ok']) {
                $discount = $couponModel->computeDiscount($couponCheck['coupon'], $subtotal);
                $couponId = (int) $couponCheck['coupon']['id'];
            }
        }
        $totals = TaxService::compute(['subtotal' => $subtotal, 'discount' => $discount]);

        $orderModel = new Order($this->db);
        try {
            $orderId = $orderModel->place(
                (int) $user['id'],
                $addressId,
                $couponId,
                $itemsForOrder,
                $totals
            );
        } catch (\Throwable $e) {
            $this->logger->error('order placement failed', ['user_id' => (int) $user['id'], 'err' => $e->getMessage()]);
            $this->flash(Lang::t('order_failed') . ' ' . $e->getMessage(), 'error');
            Response::redirect('/checkout');
            return;
        }

        // پاک‌سازی سبد + کوپن checkout
        Cart::clear();
        unset($_SESSION['_checkout_address_id'], $_SESSION['_checkout_coupon']);

        $this->logger->info('order placed', ['order_id' => $orderId, 'user_id' => (int) $user['id']]);
        // redirect به درگاه mock
        $redirect = PaymentGateway::initiate($orderId, $totals['total']);
        Response::redirect($redirect);
    }
}
