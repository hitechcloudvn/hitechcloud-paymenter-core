<?php

// Minimal Paymenter stubs so extensions can be unit tested without Paymenter (never loaded by Paymenter).

namespace App\Attributes {
    if (!class_exists(ExtensionMeta::class)) {
        #[\Attribute(\Attribute::TARGET_CLASS)]
        class ExtensionMeta
        {
            public function __construct(public string $name, public string $description, public string $version, public string $author, public string $url = '', public string $icon = '', public string $extensionId = 'unknown')
            {
            }
        }
    }
}

namespace App\Classes\Extension {
    if (!class_exists(Server::class)) {
        class Server
        {
            public function __construct(public $config = [])
            {
            }

            public function config($key)
            {
                return $this->config[$key] ?? null;
            }
        }
    }
}

namespace App\Models {
    if (!class_exists(Service::class)) {
        class Service
        {
            public int $id = 1;
            public object $plan;
            /** @var array<string, array{name: string, value: string}> */
            public array $props = [];

            public function __construct()
            {
                $this->plan = (object) ['type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month'];
            }

            public function properties(): object
            {
                $svc = $this;

                return new class ($svc) {
                    public function __construct(private $svc)
                    {
                    }

                    public function updateOrCreate(array $where, array $values): void
                    {
                        $this->svc->props[$where['key']] = $values;
                    }
                };
            }

            /** @return array<string, string> */
            public function propertyValues(): array
            {
                return array_map(static fn (array $p): string => $p['value'], $this->props);
            }
        }
    }
}
