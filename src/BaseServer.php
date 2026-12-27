<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

use App\Classes\Extension\Server;
use App\Models\Service;
use HiTechCloud\Reseller\Actions\ServiceActions;
use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Catalog\Catalog;
use HiTechCloud\Reseller\Config;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\Group;
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;

/**
 * Paymenter server extension for one HiTechCloud service group.
 * A group extension only declares GROUP and the #[ExtensionMeta] attribute.
 */
abstract class BaseServer extends Server
{
    public const GROUP = '';
    public const VERSION = '0.1.0';

    public const PROP_SERVICE = 'hitechcloud_service_id';
    public const PROP_ORDER = 'hitechcloud_order_num';
    public const PROP_INVOICE = 'hitechcloud_invoice_id';
    public const PROP_CREATED = 'hitechcloud_created_at';
    public const PROP_INVOICE_PAID = 'hitechcloud_invoice_paid';

    private ?Api $api = null;

    public function group(): Group
    {
        return GroupRegistry::get(static::GROUP);
    }

    /** True when a credit payment was attempted and failed. */
    private function paymentFailed(\HiTechCloud\Reseller\Provisioning\OrderResult $r): bool
    {
        return $r->invoiceId !== null && !$r->invoicePaid && $this->api()->config()->payWithCredit;
    }

    public function setApi(Api $api): void
    {
        $this->api = $api;
    }

    public function api(): Api
    {
        return $this->api ??= new Api(Config::fromArray([
            'environment' => (string) ($this->config('environment') ?: 'production'),
            'token' => $this->config('token'),
            'pay_with_credit' => $this->config('pay_with_credit') ?? true,
            'user_agent' => 'hitechcloud-paymenter/' . static::GROUP . ' ' . self::VERSION,
        ]));
    }

    public function provisioner(): Provisioner
    {
        return new Provisioner($this->api(), $this->group());
    }

    /** @param array<string, mixed> $values */
    public function getConfig($values = []): array
    {
        return [
            ['name' => 'environment', 'type' => 'select', 'label' => 'Environment', 'required' => true, 'default' => 'ote',
                'options' => ['ote' => 'OTE sandbox (https://ote.hitechcloud.vn/api)', 'production' => 'Production (https://api.hitechcloud.vn/api)'],
                'description' => 'Start with OTE: writes are simulated and never touch your account.'],
            ['name' => 'token', 'type' => 'text', 'label' => 'Personal access token (hbuat_...)', 'required' => true, 'encrypted' => true,
                'description' => 'my.hitechcloud.vn → Account → API tokens'],
            ['name' => 'pay_with_credit', 'type' => 'checkbox', 'label' => 'Pay upstream invoices from account credit', 'default' => true,
                'description' => 'Without it, ordered services stay unpaid upstream until you pay them on my.hitechcloud.vn.'],
            ['name' => 'renew_on_payment', 'type' => 'checkbox', 'label' => 'Renew upstream when the customer pays a renewal invoice', 'default' => true],
        ];
    }

    /** @param array<string, mixed> $values */
    public function getProductConfig($values = []): array
    {
        $options = [];
        try {
            foreach ((new Catalog($this->api()))->products($this->group(), new \HiTechCloud\Reseller\Catalog\Markup(1.0)) as $p) {
                $options[(string) $p->id] = sprintf('%s — %s (#%d)', $p->categoryName, $p->name, $p->id);
            }
        } catch (\Throwable $e) {
            $options = [];
        }
        $product = $options === []
            ? ['name' => 'upstream_product_id', 'type' => 'number', 'label' => 'HiTechCloud product id', 'required' => true,
                'description' => 'Could not load the catalogue (check the extension settings); enter the product id.']
            : ['name' => 'upstream_product_id', 'type' => 'select', 'label' => 'HiTechCloud product', 'required' => true, 'options' => $options];

        return [
            $product,
            ['name' => 'custom', 'type' => 'text', 'label' => 'Upstream config options (JSON)', 'required' => false,
                'description' => 'Optional, e.g. {"3656": {"21223": 1}} — ids from GET /order/{product_id}.'],
            ['name' => 'suspend_mode', 'type' => 'select', 'label' => 'Suspension', 'required' => true, 'default' => 'api',
                'options' => ['api' => 'Suspend upstream (fails if the API cannot)', 'local' => 'Local only (upstream keeps running and is billed)']],
        ];
    }

    public function testConfig(): bool|string
    {
        try {
            return $this->api()->testConnection() ? true : 'Unexpected answer from my.hitechcloud.vn';
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public function createServer(Service $service, $settings, $properties)
    {
        $prov = $this->provisioner();
        $existing = (int) ($properties[self::PROP_SERVICE] ?? 0);
        if ($existing > 0) {
            // Retry after a failed payment: never order twice.
            if (($properties[self::PROP_INVOICE_PAID] ?? '1') === '0' && !empty($properties[self::PROP_INVOICE])) {
                $paid = $prov->payIfConfigured(new \HiTechCloud\Reseller\Provisioning\OrderResult(null, (int) $properties[self::PROP_INVOICE], [], false, null, []));
                $this->saveProperty($service, self::PROP_INVOICE_PAID, 'HiTechCloud invoice paid', $paid->invoicePaid ? '1' : '0');
                if (!$paid->invoicePaid) {
                    throw new ResellerException('HiTechCloud invoice ' . $properties[self::PROP_INVOICE] . ' is still unpaid: ' . $paid->paymentNote);
                }
            }

            return ['service_id' => $existing];
        }

        $productId = (int) ($settings['upstream_product_id'] ?? 0);
        if ($productId <= 0) {
            throw new ResellerException('The product has no HiTechCloud product selected.');
        }
        $custom = [];
        if (!empty($settings['custom'])) {
            $custom = json_decode((string) $settings['custom'], true);
            if (!is_array($custom)) {
                throw new ResellerException('Upstream config options must be valid JSON.');
            }
        }
        $result = $prov->create($productId, $this->cycleOf($service), $this->domainOf($service, $properties), $custom);
        $id = $result->firstItemId();
        $this->saveProperty($service, self::PROP_SERVICE, 'HiTechCloud service id', (string) $id);
        $this->saveProperty($service, self::PROP_ORDER, 'HiTechCloud order', (string) $result->orderNumber);
        $this->saveProperty($service, self::PROP_INVOICE, 'HiTechCloud invoice', (string) $result->invoiceId);
        $this->saveProperty($service, self::PROP_CREATED, 'HiTechCloud created at', (string) time());
        $this->saveProperty($service, self::PROP_INVOICE_PAID, 'HiTechCloud invoice paid', $this->paymentFailed($result) ? '0' : '1');
        if ($this->paymentFailed($result)) {
            throw new ResellerException(sprintf('HiTechCloud service %d was ordered but invoice %d could not be paid: %s', $id, (int) $result->invoiceId, (string) $result->paymentNote));
        }

        return ['service_id' => $id, 'order' => $result->orderNumber];
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function suspendServer(Service $service, $settings, $properties)
    {
        if (($settings['suspend_mode'] ?? 'api') === 'local') {
            return true;
        }
        $this->provisioner()->suspend($this->upstreamId($properties));

        return true;
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function unsuspendServer(Service $service, $settings, $properties)
    {
        if (($settings['suspend_mode'] ?? 'api') === 'local') {
            return true;
        }
        $this->provisioner()->unsuspend($this->upstreamId($properties));

        return true;
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function terminateServer(Service $service, $settings, $properties)
    {
        $id = (int) ($properties[self::PROP_SERVICE] ?? 0);
        if ($id <= 0) {
            return true; // never created upstream
        }
        $prov = $this->provisioner();
        $status = strtolower($prov->status($id));
        if (!in_array($status, ['cancelled', 'terminated', 'fraud'], true)) {
            $prov->terminate($id, 'Terminated in Paymenter');
        }

        return true;
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function upgradeServer(Service $service, $settings, $properties)
    {
        $productId = (int) ($settings['upstream_product_id'] ?? 0);
        if ($productId <= 0) {
            throw new ResellerException('The new product has no HiTechCloud product selected.');
        }
        $result = $this->provisioner()->changePackage($this->upstreamId($properties), $productId, $this->cycleOf($service));
        if ($this->paymentFailed($result)) {
            throw new ResellerException('HiTechCloud upgrade invoice ' . $result->invoiceId . ' could not be paid: ' . $result->paymentNote);
        }

        return true;
    }

    /** Called from the Invoice\Paid listener for a renewal invoice. */
    public function renewUpstream(int $upstreamId): bool
    {
        $result = $this->provisioner()->renew($upstreamId);
        if ($this->paymentFailed($result)) {
            throw new ResellerException('HiTechCloud renewal invoice ' . $result->invoiceId . ' could not be paid: ' . $result->paymentNote);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $properties
     * @return list<array<string, mixed>>
     */
    public function getActions(Service $service, $settings = [], $properties = []): array
    {
        $id = (int) ($properties[self::PROP_SERVICE] ?? 0);
        if ($id <= 0) {
            return [];
        }
        $actions = [];
        try {
            $d = $this->provisioner()->details($id);
            foreach (['status' => 'Status', 'domain' => 'Domain', 'next_due' => 'Next due (upstream)', 'ip' => 'IP address', 'dedicated_ip' => 'IP address'] as $k => $label) {
                if (!empty($d[$k]) && is_scalar($d[$k])) {
                    $actions[] = ['type' => 'text', 'label' => $label, 'text' => (string) $d[$k]];
                }
            }
        } catch (\Throwable $e) {
            $actions[] = ['type' => 'text', 'label' => 'HiTechCloud', 'text' => 'Details unavailable: ' . $e->getMessage()];
        }
        foreach ($this->actions()->available() as $key => $def) {
            if ($def['write'] && isset(self::WRITE_METHODS[$key])) {
                $actions[] = ['type' => 'button', 'label' => $def['label_en'], 'function' => self::WRITE_METHODS[$key]];
            }
        }
        $actions[] = ['type' => 'view', 'name' => 'hitechcloud', 'label' => 'HiTechCloud', 'function' => 'hcView'];

        return $actions;
    }

    /** Client-area tab: read-only actions of the group rendered as escaped HTML. */
    public function hcView(Service $service, $settings, $properties, $view = null): string
    {
        $id = $this->upstreamId($properties);
        $html = '';
        foreach ($this->actions()->available() as $key => $def) {
            if ($def['write']) {
                continue;
            }
            try {
                $data = $this->actions()->run($key, $id);
                $html .= '<h4 class="font-semibold mt-4">' . self::esc($def['label_en']) . '</h4>' . self::table($data);
            } catch (\Throwable $ex) {
                $html .= '<h4 class="font-semibold mt-4">' . self::esc($def['label_en']) . '</h4><p>' . self::esc($ex->getMessage()) . '</p>';
            }
        }

        return $html !== '' ? $html : '<p>No additional information for this service.</p>';
    }

    public function actions(): ServiceActions
    {
        return new ServiceActions($this->api(), $this->group());
    }

    public static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Write actions → public method names (Paymenter calls buttons by method name). */
    public const WRITE_METHODS = [
        'vm_start' => 'hcVmStart', 'vm_stop' => 'hcVmStop', 'vm_reboot' => 'hcVmReboot',
        'power_on' => 'hcPowerOn', 'power_off' => 'hcPowerOff', 'reboot' => 'hcReboot',
        'instance_restart' => 'hcInstanceRestart', 'instance_sync' => 'hcInstanceSync',
    ];

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcVmStart(Service $service, $settings, $properties): string
    {
        return $this->runVm($service, $properties, 'start');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcVmStop(Service $service, $settings, $properties): string
    {
        return $this->runVm($service, $properties, 'stop');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcVmReboot(Service $service, $settings, $properties): string
    {
        return $this->runVm($service, $properties, 'reboot');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcPowerOn(Service $service, $settings, $properties): string
    {
        return $this->runWrite($service, $properties, 'power_on');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcPowerOff(Service $service, $settings, $properties): string
    {
        return $this->runWrite($service, $properties, 'power_off');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcReboot(Service $service, $settings, $properties): string
    {
        return $this->runWrite($service, $properties, 'reboot');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcInstanceRestart(Service $service, $settings, $properties): string
    {
        return $this->runWrite($service, $properties, 'instance_restart');
    }

    /** @param array<string, mixed> $settings @param array<string, mixed> $properties */
    public function hcInstanceSync(Service $service, $settings, $properties): string
    {
        return $this->runWrite($service, $properties, 'instance_sync');
    }

    /** VM actions apply to every VM of the service. @param array<string, mixed> $properties */
    protected function runVm(Service $service, array $properties, string $action): string
    {
        $id = $this->upstreamId($properties);
        if (!in_array('vm_' . $action, $this->group()->actions, true)) {
            throw new ResellerException('VM actions are not available for ' . $this->group()->titleEn . '.');
        }
        $prov = $this->provisioner();
        foreach ($prov->listVms($id) as $vm) {
            $prov->vmAction($id, (string) $vm['id'], $action);
        }

        return $this->serviceUrl($service);
    }

    /** @param array<mixed> $data */
    public static function table(array $data, int $depth = 0): string
    {
        if ($depth > 3) {
            return '';
        }
        $rows = '';
        foreach ($data as $k => $v) {
            $cell = is_array($v) ? self::table($v, $depth + 1) : self::esc(is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v);
            $rows .= '<tr><th class="text-left pr-4 align-top">' . self::esc((string) $k) . '</th><td>' . $cell . '</td></tr>';
        }

        return '<table class="text-sm">' . $rows . '</table>';
    }

    /** Runs a write action of the group and returns the service page URL. @param array<string, mixed> $properties */
    protected function runWrite(Service $service, array $properties, string $key): string
    {
        $this->actions()->run($key, $this->upstreamId($properties));

        return $this->serviceUrl($service);
    }

    protected function serviceUrl(Service $service): string
    {
        return function_exists('route') ? (string) route('services.show', $service) : '/services/' . $service->id;
    }

    /** @param array<string, mixed> $properties */
    protected function upstreamId(array $properties): int
    {
        $id = (int) ($properties[self::PROP_SERVICE] ?? 0);
        if ($id <= 0) {
            throw new ResellerException('This service has not been created at HiTechCloud yet.');
        }

        return $id;
    }

    protected function cycleOf(Service $service): string
    {
        $plan = $service->plan;

        return Cycle::fromPlan($plan->type ?? 'recurring', (int) ($plan->billing_period ?? 1), $plan->billing_unit ?? 'month');
    }

    /** @param array<string, mixed> $properties */
    protected function domainOf(Service $service, array $properties): string
    {
        foreach (['domain', 'hostname'] as $k) {
            if (!empty($properties[$k]) && is_string($properties[$k])) {
                return $properties[$k];
            }
        }

        return '';
    }

    protected function saveProperty(Service $service, string $key, string $name, string $value): void
    {
        $service->properties()->updateOrCreate(['key' => $key], ['name' => $name, 'value' => $value]);
    }

    /** Wires the renewal listener and the product import command (called by Paymenter on boot). */
    public function boot(): void
    {
        Hooks::register(static::class);
    }
}
