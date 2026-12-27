<?php

// Symbols provided by Paymenter / Laravel at runtime (static analysis only).

namespace Illuminate\Console {
    if (!class_exists(Command::class)) {
        abstract class Command
        {
            public const SUCCESS = 0;
            public const FAILURE = 1;
            protected $signature;
            protected $description;

            public function option($key = null)
            {
                return null;
            }

            public function argument($key = null)
            {
                return null;
            }

            public function line($s): void
            {
            }

            public function info($s): void
            {
            }

            public function error($s): void
            {
            }
        }
    }
}

namespace Illuminate\Support {
    if (!class_exists(Str::class)) {
        class Str
        {
            public static function slug(string $s): string
            {
                return $s;
            }
        }
    }
}

namespace App\Helpers {
    if (!class_exists(ExtensionHelper::class)) {
        class ExtensionHelper
        {
            public static function getExtension($type, $extension, $config = []): object
            {
                return new \stdClass();
            }
        }
    }
}

namespace App\Models {
    if (!class_exists(Server::class)) {
        class Server
        {
            public $id;
            public $extension;
            public $settings;

            public static function find($id): ?self
            {
                return null;
            }
        }

        class Category
        {
            public $id;

            public static function firstOrCreate(array $a, array $b = []): self
            {
                return new self();
            }
        }

        class Product
        {
            public static function create(array $a): object
            {
                return new \stdClass();
            }
        }
    }
}
