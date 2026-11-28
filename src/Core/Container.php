<?php

declare(strict_types=1);

/**
 * کانتینر DI بسیار سبک — فقط برای وایر کردن وابستگی‌های هسته.
 * نه PSR-11 کامل؛ فقط چهار سینگلتون مورد نیاز Bazarche.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Container
{
    private static ?self $instance = null;
    private array $singletons = [];
    private array $factories = [];

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function set(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->singletons)) {
            return $this->singletons[$id];
        }
        if (!isset($this->factories[$id])) {
            throw new RuntimeException("Service not registered: {$id}");
        }
        return $this->singletons[$id] = ($this->factories[$id])($this);
    }
}
