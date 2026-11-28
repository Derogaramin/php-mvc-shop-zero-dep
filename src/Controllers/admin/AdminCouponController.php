<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Bazarche\Models\Coupon;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * مدیریت کوپن‌ها: لیست + ایجاد + حذف.
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level security
 */
final class AdminCouponController extends BaseController
{
    public function index(): void
    {
        $couponModel = new Coupon($this->db);
        $this->renderAdmin('admin/coupons/index', [
            'coupons'   => $couponModel->allActive(),
            'pageTitle' => Lang::t('coupons') . ' — ' . Lang::t('admin_panel'),
            'activeNav' => 'coupons',
        ]);
    }

    public function create(): void
    {
        $code = Request::string('code');
        $type = Request::string('type');
        $value = Request::int('value');
        $minSubtotal = Request::int('min_subtotal', 0);
        $expiresAt = Request::string('expires_at');
        $usageLimit = Request::int('usage_limit', 0);

        $v = new Validator(compact('code', 'type', 'value'));
        $v->required('code')->length('code', 3, 40)
          ->required('type')->in('type', ['percent', 'fixed'])
          ->required('value')->int('value', 1);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/admin/coupons');
            return;
        }
        $couponModel = new Coupon($this->db);
        $couponModel->create([
            'code'          => strtoupper($code),
            'type'          => $type,
            'value'         => $value,
            'min_subtotal'  => $minSubtotal,
            'expires_at'    => $expiresAt !== '' ? $expiresAt : null,
            'usage_limit'   => $usageLimit > 0 ? $usageLimit : null,
        ]);
        $this->logger->info('coupon created', ['code' => $code]);
        $this->flash(Lang::t('coupon_created'), 'success');
        Response::redirect('/admin/coupons');
    }

    public function delete(int $id): void
    {
        $couponModel = new Coupon($this->db);
        $couponModel->delete($id);
        $this->logger->info('coupon deleted', ['coupon_id' => $id]);
        $this->flash(Lang::t('coupon_deleted'), 'success');
        Response::redirect('/admin/coupons');
    }
}
