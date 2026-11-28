<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use Auth;
use BaseController;
use Bazarche\Models\PasswordReset;
use Bazarche\Models\User;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use SecureSession;
use Validator;
use View;

/**
 * کنترلر احراز هویت: ثبت‌نام، ورود، خروج، فراموشی رمز.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level security
 */
final class AuthController extends BaseController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            Response::redirect('/account');
            return;
        }
        $next = (string) ($_GET['next'] ?? '/account');
        $this->render('auth/login', [
            'next'      => $next,
            'pageTitle' => Lang::t('login') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }

    public function loginSubmit(): void
    {
        $email = Request::string('email');
        $password = Request::string('password');
        $next = Request::string('next', '/account');
        if ($next === '') {
            $next = '/account';
        }

        // Rate limit ساده: ۵ تلاش در ۱۰ دقیقه
        SecureSession::start();
        $attempts = $_SESSION['_login_attempts'] ?? 0;
        $firstAttempt = $_SESSION['_login_first_attempt'] ?? time();
        if (time() - (int) $firstAttempt > 600) {
            $_SESSION['_login_attempts'] = 0;
            $_SESSION['_login_first_attempt'] = time();
            $attempts = 0;
        }
        if ($attempts >= 5) {
            $this->flash(Lang::t('too_many_attempts'), 'error');
            Response::redirect('/login');
            return;
        }

        $v = new Validator(['email' => $email, 'password' => $password]);
        $v->required('email')->email('email')->required('password');
        if ($v->fails()) {
            $_SESSION['_login_attempts'] = $attempts + 1;
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/login?next=' . urlencode($next));
            return;
        }

        $userModel = new User($this->db);
        $user = $userModel->verifyPassword($email, $password);
        if ($user === null || (int) $user['is_active'] !== 1) {
            $_SESSION['_login_attempts'] = $attempts + 1;
            $this->logger->warning('login failed', ['email' => $email]);
            $this->flash(Lang::t('invalid_credentials'), 'error');
            Response::redirect('/login?next=' . urlencode($next));
            return;
        }

        unset($_SESSION['_login_attempts'], $_SESSION['_login_first_attempt']);
        Auth::login($user);
        $this->logger->info('user logged in', ['user_id' => (int) $user['id']]);
        $this->flash(Lang::t('welcome_back', ['name' => $user['name']]), 'success');
        Response::redirect($next);
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            Response::redirect('/account');
            return;
        }
        $this->render('auth/register', [
            'pageTitle' => Lang::t('register') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }

    public function registerSubmit(): void
    {
        $name = Request::string('name');
        $email = Request::string('email');
        $password = Request::string('password');
        $passwordConfirm = Request::string('password_confirm');
        $phone = Request::string('phone');

        $v = new Validator(compact('name', 'email', 'password'));
        $v->required('name')->length('name', 2, 100)
          ->required('email')->email('email')
          ->required('password')->length('password', 8, 72);

        if ($password !== $passwordConfirm) {
            $v->errors()['password'] = Lang::t('password_mismatch');
        }

        $userModel = new User($this->db);
        if ($userModel->findByEmail($email) !== null) {
            $v->errors()['email'] = Lang::t('email_taken');
        }

        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/register');
            return;
        }

        $userId = $userModel->create($name, $email, $password, 'customer', $phone !== '' ? $phone : null);
        $user = $userModel->find($userId);
        if ($user === null) {
            $this->flash(Lang::t('register_failed'), 'error');
            Response::redirect('/register');
            return;
        }
        Auth::login($user);
        $this->logger->info('user registered', ['user_id' => $userId]);
        $this->flash(Lang::t('welcome_new_user'), 'success');
        Response::redirect('/account');
    }

    public function logout(): void
    {
        $userId = Auth::id();
        Auth::logout();
        if ($userId !== null) {
            $this->logger->info('user logged out', ['user_id' => $userId]);
        }
        $this->flash(Lang::t('logged_out'), 'success');
        Response::redirect('/');
    }

    public function forgotForm(): void
    {
        $this->render('auth/forgot', [
            'pageTitle' => Lang::t('forgot_password') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }

    public function forgotSubmit(): void
    {
        $email = Request::string('email');
        $v = new Validator(['email' => $email]);
        $v->required('email')->email('email');
        if ($v->fails()) {
            $this->flash(Lang::t('invalid_email'), 'error');
            Response::redirect('/forgot');
            return;
        }
        $userModel = new User($this->db);
        $user = $userModel->findByEmail($email);
        // برای جلوگیری از email enumeration همیشه پیام موفقیت می‌دهیم
        if ($user !== null) {
            $resetModel = new PasswordReset($this->db);
            $token = $resetModel->issue((int) $user['id']);
            // در محیط production این توکن باید ایمیل شود.
            // در دمو آن را در flash نمایش می‌دهیم.
            if (getenv('APP_DEBUG') === 'true') {
                $this->flash(Lang::t('reset_link_debug', ['link' => '/reset?token=' . $token]), 'info');
            } else {
                $this->flash(Lang::t('reset_link_sent'), 'info');
            }
            $this->logger->info('password reset issued', ['user_id' => (int) $user['id']]);
        } else {
            $this->flash(Lang::t('reset_link_sent'), 'info');
        }
        Response::redirect('/forgot');
    }

    public function resetForm(): void
    {
        $token = Request::string('token');
        $this->render('auth/reset', [
            'token'     => $token,
            'pageTitle' => Lang::t('reset_password') . ' — ' . Lang::t('store_name'),
            'activeNav' => '',
        ]);
    }

    public function resetSubmit(): void
    {
        $token = Request::string('token');
        $password = Request::string('password');
        $passwordConfirm = Request::string('password_confirm');

        $v = new Validator(['password' => $password, 'token' => $token]);
        $v->required('token')->required('password')->length('password', 8, 72);
        if ($password !== $passwordConfirm) {
            $v->errors()['password'] = Lang::t('password_mismatch');
        }
        if ($v->fails()) {
            $this->flash(implode(' ', $v->errors()), 'error');
            Response::redirect('/reset?token=' . urlencode($token));
            return;
        }

        $resetModel = new PasswordReset($this->db);
        $result = $resetModel->consume($token);
        if (!$result['ok']) {
            $this->flash(Lang::t('invalid_or_expired_token'), 'error');
            Response::redirect('/forgot');
            return;
        }

        $userModel = new User($this->db);
        $userModel->updatePassword((int) $result['user_id'], $password);
        $this->logger->info('password reset completed', ['user_id' => $result['user_id']]);
        $this->flash(Lang::t('password_reset_done'), 'success');
        Response::redirect('/login');
    }
}
