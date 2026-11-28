<?php

declare(strict_types=1);

/**
 * دیکشنری ترجمه دوزبانه (fa/en) + RTL/LTR.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Lang
{
    public const SUPPORTED = ['fa', 'en'];
    public const DEFAULT = 'fa';

    /** @var array<string, array<string, string>> */
    private static array $dicts = [];

    public static function current(): string
    {
        SecureSession::start();
        $lang = $_SESSION['lang'] ?? null;
        if (!in_array($lang, self::SUPPORTED, true)) {
            $lang = self::DEFAULT;
        }
        return $lang;
    }

    public static function set(string $lang): void
    {
        if (!in_array($lang, self::SUPPORTED, true)) {
            $lang = self::DEFAULT;
        }
        SecureSession::start();
        $_SESSION['lang'] = $lang;
    }

    public static function dir(): string
    {
        return self::current() === 'fa' ? 'rtl' : 'ltr';
    }

    public static function currency(): string
    {
        return self::current() === 'fa' ? 'IRR' : 'USD';
    }

    public static function t(string $key, array $vars = []): string
    {
        $lang = self::current();
        $dict = self::loadDict($lang);
        $text = $dict[$key] ?? (self::loadDict(self::DEFAULT)[$key] ?? $key);
        if ($vars === []) {
            return $text;
        }
        $replacements = [];
        foreach ($vars as $k => $v) {
            $replacements['{' . $k . '}'] = (string) $v;
        }
        return strtr($text, $replacements);
    }

    /** @return array<string, string> */
    private static function loadDict(string $lang): array
    {
        if (isset(self::$dicts[$lang])) {
            return self::$dicts[$lang];
        }
        $file = __DIR__ . '/../i18n/' . $lang . '.php';
        if (!is_file($file)) {
            return self::$dicts[$lang] = [];
        }
        /** @var array<string, string> $data */
        $data = require $file;
        return self::$dicts[$lang] = $data;
    }

    /** تبدیل مبلغ IRR به نمایش رشته‌ای بر اساس زبان جاری. */
    public static function money(int $irrAmount): string
    {
        if (self::current() === 'fa') {
            // تومان = IRR / 10
            $toman = intdiv($irrAmount, 10);
            return number_format($toman, 0, '.', ',') . ' تومان';
        }
        // USD تقریبی: 1 USD = 60000 IRR (نمایشی ثابت)
        $usd = $irrAmount / 60000;
        return '$' . number_format($usd, 2, '.', ',');
    }
}
