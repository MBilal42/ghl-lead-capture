<?php

declare(strict_types=1);

/**
 * Zero-dependency PSR-4-ish autoloader for the LeadCapture\ namespace.
 * Keeps this project runnable on plain shared hosting with no Composer step.
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'LeadCapture\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
