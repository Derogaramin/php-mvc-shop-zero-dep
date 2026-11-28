<?php

declare(strict_types=1);

/**
 * Entry point وب — فقط bootstrap را require می‌کند و dispatch آن اجرا می‌شود.
 * برای هاست اشتراکی با mod_rewrite همه‌ی درخواست‌ها به این فایل می‌رسند.
 *
 * @package Bazarche
 * @version 0.1.0
 * @security-level core
 */

require __DIR__ . '/../config/bootstrap.php';
