<?php

// Autoloader of the libraries bundled with this Paymenter extension.
// Guzzle and PSR packages come from Paymenter itself.

spl_autoload_register(static function (string $class): void {
    static $map = [
        'HiTechCloud\\Paymenter\\' => __DIR__ . '/paymenter-core/src/',
        'HiTechCloud\\Reseller\\' => __DIR__ . '/reseller/src/',
        'HiTechCloud\\SDK\\' => __DIR__ . '/sdk/src/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

if (!class_exists(\HiTechCloud\SDK\HiTechCloudException::class, false)) {
    require __DIR__ . '/sdk/src/Exceptions.php';
}
