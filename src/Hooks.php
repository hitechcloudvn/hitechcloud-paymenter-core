<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

/** Registers the renewal listener (per extension) and the import command (once). */
final class Hooks
{
    /** @var array<string, true> */
    private static array $listeners = [];
    private static bool $command = false;

    /** @param class-string<BaseServer> $class */
    public static function register(string $class): void
    {
        if (!isset(self::$listeners[$class]) && class_exists(\Illuminate\Support\Facades\Event::class) && class_exists(\App\Events\Invoice\Paid::class)) {
            self::$listeners[$class] = true;
            \Illuminate\Support\Facades\Event::listen(\App\Events\Invoice\Paid::class, static function ($event) use ($class): void {
                RenewalListener::handle($class, $event->invoice);
            });
        }
        if (!self::$command && class_exists(\Illuminate\Console\Application::class)) {
            self::$command = true;
            \Illuminate\Console\Application::starting(static function ($artisan): void {
                $artisan->add(new ImportCommand());
            });
        }
    }
}
