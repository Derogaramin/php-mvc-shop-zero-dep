<?php

declare(strict_types=1);

/**
 *基底 کنترلر — تزریق Database، View، Logger، Cart.
 * همه کنترلرها از این ارث می‌برند تا از وایر کردن تکراری پرهیز کنند.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
abstract class BaseController
{
    protected Database $db;
    protected View $view;
    protected Logger $logger;

    public function __construct(Database $db, View $view, Logger $logger)
    {
        $this->db = $db;
        $this->view = $view;
        $this->logger = $logger;
    }

    /**
     * رندر قالب درون layout اصلی (با header/footer).
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = []): void
    {
        $csrfField = Csrf::field();
        $currentUser = Auth::user();
        $lang = Lang::current();
        $langDir = Lang::dir();

        $cartCount = Cart::count();
        $cartSubtotal = Cart::subtotalIrr($this->db);

        $content = $this->view->render($template, $data);
        $flash = SecureSession::flash('message');
        $flashType = SecureSession::flash('message_type') ?? 'info';

        $html = $this->view->render('layouts/main', [
            'content'      => $content,
            'currentUser'  => $currentUser,
            'lang'         => $lang,
            'langDir'      => $langDir,
            'csrfField'    => $csrfField,
            'cartCount'    => $cartCount,
            'cartSubtotal' => $cartSubtotal,
            'flash'        => $flash,
            'flashType'    => $flashType,
            'pageTitle'    => $data['pageTitle'] ?? Lang::t('store_name'),
            'activeNav'    => $data['activeNav'] ?? '',
        ]);
        Response::html($html);
    }

    /** رندر قالب admin با layout جدا. */
    protected function renderAdmin(string $template, array $data = []): void
    {
        $csrfField = Csrf::field();
        $currentUser = Auth::user();
        $content = $this->view->render($template, $data);
        $flash = SecureSession::flash('message');
        $flashType = SecureSession::flash('message_type') ?? 'info';

        $html = $this->view->render('layouts/admin', [
            'content'     => $content,
            'currentUser' => $currentUser,
            'csrfField'   => $csrfField,
            'flash'       => $flash,
            'flashType'   => $flashType,
            'pageTitle'   => $data['pageTitle'] ?? Lang::t('admin_panel'),
            'activeNav'   => $data['activeNav'] ?? '',
        ]);
        Response::html($html);
    }

    protected function flash(string $message, string $type = 'info'): void
    {
        SecureSession::flash('message', $message);
        SecureSession::flash('message_type', $type);
    }

    protected function redirect(string $path): void
    {
        Response::redirect($path);
    }
}
