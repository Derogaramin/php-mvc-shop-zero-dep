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

        // متغیرهای مشترک همه قالب‌ها
        $shared = [
            'csrfField'   => $csrfField,
            'currentUser' => $currentUser,
            'lang'        => $lang,
            'langDir'     => $langDir,
            'cartCount'   => $cartCount,
            'cartSubtotal'=> $cartSubtotal,
        ];
        $templateData = array_merge($shared, $data);

        // قالب‌های ویترین به categories برای نوار ناوبری نیاز دارند —
        // فقط اگر کنترلر از قبل categories نفرستاده باشد.
        if (!isset($templateData['categories'])) {
            $templateData['categories'] = $this->db->query(
                "SELECT c.slug, c.name_fa, c.name_en,
                        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
                 FROM categories c ORDER BY c.sort_order ASC, c.id ASC LIMIT 6"
            );
        }
        $categories = $templateData['categories'];

        $content = $this->view->render($template, $templateData);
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
            'categories'   => $categories,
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

        $templateData = array_merge(['csrfField' => $csrfField, 'currentUser' => $currentUser], $data);

        $content = $this->view->render($template, $templateData);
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
