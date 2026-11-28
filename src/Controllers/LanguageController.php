<?php

declare(strict_types=1);

namespace Bazarche\Controllers;

use BaseController;
use Database;
use Lang;
use Logger;
use Response;
use View;

/**
 * کنترلر سوییچ زبان — پایدار در session.
 *
 * @package Bazarche\Controllers
 * @version 0.1.0
 * @security-level core
 */
final class LanguageController extends BaseController
{
    public function switch(string $lang): void
    {
        Lang::set($lang);
        // بازگشت به صفحه قبلی برای UX بهتر
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '/');
        Response::redirect($referer);
    }
}
