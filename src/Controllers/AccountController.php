<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use Auth;
use BaseController;
use Bazarche\Models\Order;
use Bazarche\Models\User;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Validator;
use View;

/**
 * کنترلر حساب کاربری.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level core
 */
final class AccountController extends BaseController
{
    public function index(): void
    {
        $user = Auth::user();
        $this->render('account/index', [
            'user'      => $user,
            'pageTitle' => Lang::t('account') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'account',
        ]);
    }

    public function update(): void
    {
        $user = Auth::user();
        if ($user === null) {
            Response::redirect('/login');
            return;
        }
        $name = Request::string('name');
        $phone = Request::string('phone');

        $v = new Validator(['name' => $name]);
        $v->required('name')->length('name', 2, 100);
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/account');
            return;
        }
        $userModel = new User($this->db);
        $userModel->updateProfile((int) $user['id'], $name, $phone !== '' ? $phone : null);

        // Refresh session user
        $freshUser = $userModel->find((int) $user['id']);
        if ($freshUser !== null) {
            Auth::login($freshUser);
        }

        $this->flash(Lang::t('profile_updated'), 'success');
        Response::redirect('/account');
    }

    public function orders(): void
    {
        $user = Auth::user();
        $orderModel = new Order($this->db);
        $orders = $orderModel->forUser((int) $user['id']);
        $this->render('account/orders', [
            'orders'    => $orders,
            'pageTitle' => Lang::t('my_orders') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'account',
        ]);
    }
}
