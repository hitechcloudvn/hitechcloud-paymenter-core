<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Testing;

use App\Models\Service;
use HiTechCloud\Paymenter\BaseServer;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\Group;
use PHPUnit\Framework\TestCase;

/** Shared lifecycle tests for every generated Paymenter extension (mock HTTP, no Paymenter). */
abstract class ServerTestCase extends TestCase
{
    /** @return class-string<BaseServer> */
    abstract protected function extensionClass(): string;

    /** @param list<array{0: int, 1: array<mixed>}> $responses */
    protected function ext(array $responses, ?MockApi &$mock = null): BaseServer
    {
        $class = $this->extensionClass();
        $ext = new $class(['environment' => 'ote', 'token' => 'hbuat_test']);
        $mock = new MockApi($responses);
        $ext->setApi($mock->api);

        return $ext;
    }

    /** @return array<string, string> */
    protected function settings(): array
    {
        return ['upstream_product_id' => '3028', 'custom' => '{"3656":{"21223":1}}', 'suspend_mode' => 'api'];
    }

    public function testConfigFormsAndGroup(): void
    {
        $ext = $this->ext([[500, ['error' => ['down']]]]);
        $names = array_column($ext->getConfig(), 'name');
        self::assertSame(['environment', 'token', 'pay_with_credit', 'renew_on_payment'], $names);
        $product = $ext->getProductConfig();
        self::assertSame('upstream_product_id', $product[0]['name']);
        self::assertSame('number', $product[0]['type'], 'catalogue failure falls back to a number field');
        self::assertNotSame('', $ext::GROUP);
        self::assertSame($ext::GROUP, $ext->group()->key);
    }

    public function testCreateOrdersPaysAndStoresProperties(): void
    {
        $ext = $this->ext([
            [200, ['order_num' => 5, 'invoice_id' => 90, 'items' => [['id' => 700000106]]]],
            [200, ['success' => true]],
        ], $m);
        $svc = new Service();
        $svc->plan = (object) ['type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'year'];
        $r = $ext->createServer($svc, $this->settings(), ['hostname' => 'vm1.example.com']);
        self::assertSame(700000106, $r['service_id']);
        self::assertSame(['POST /order/3028', 'POST /invoice/90/credit'], $m->calls());
        self::assertSame('a', $m->body(0)['cycle']);
        self::assertSame('vm1.example.com', $m->body(0)['domain']);
        self::assertSame('700000106', $svc->propertyValues()[BaseServer::PROP_SERVICE]);
        self::assertSame('1', $svc->propertyValues()[BaseServer::PROP_INVOICE_PAID]);
    }

    public function testUnpaidCreateFailsAndRetryOnlyPays(): void
    {
        $ext = $this->ext([
            [200, ['order_num' => 5, 'invoice_id' => 90, 'items' => [['id' => 700000106]]]],
            [402, ['error' => ['not_enough_credit']]],
            [200, ['success' => true]],
        ], $m);
        $svc = new Service();
        try {
            $ext->createServer($svc, $this->settings(), []);
            self::fail('unpaid invoice must fail');
        } catch (ResellerException $e) {
            self::assertStringContainsString('not_enough_credit', $e->getMessage());
        }
        $ext->createServer($svc, $this->settings(), $svc->propertyValues());
        self::assertSame(['POST /order/3028', 'POST /invoice/90/credit', 'POST /invoice/90/credit'], $m->calls());
        self::assertSame('1', $svc->propertyValues()[BaseServer::PROP_INVOICE_PAID]);
    }

    public function testUnsupportedCycleIsRejectedBeforeOrdering(): void
    {
        $ext = $this->ext([], $m);
        $svc = new Service();
        $svc->plan = (object) ['type' => 'recurring', 'billing_period' => 2, 'billing_unit' => 'week'];
        $this->expectException(ResellerException::class);
        $ext->createServer($svc, $this->settings(), []);
    }

    public function testSuspendFollowsGroupStrategyAndLocalMode(): void
    {
        $ext = $this->ext([[200, ['vms' => [['id' => '1']]]], [200, ['success' => true]]], $m);
        $props = [BaseServer::PROP_SERVICE => '55'];
        self::assertTrue($ext->suspendServer(new Service(), ['suspend_mode' => 'local'] + $this->settings(), $props));
        self::assertSame([], $m->calls());
        $strategy = $ext->group()->suspendStrategy;
        if ($strategy === Group::SUSPEND_UNSUPPORTED) {
            $this->expectException(UnsupportedOperationException::class);
        }
        self::assertTrue($ext->suspendServer(new Service(), $this->settings(), $props));
        self::assertContains($strategy === Group::SUSPEND_VM ? 'POST /service/55/vms/1/suspend' : 'POST /service/55/poweroff', $m->calls());
    }

    public function testTerminateSkipsAlreadyCancelled(): void
    {
        $ext = $this->ext([[200, ['service' => ['id' => 55, 'status' => 'Cancelled']]]], $m);
        self::assertTrue($ext->terminateServer(new Service(), $this->settings(), [BaseServer::PROP_SERVICE => '55']));
        self::assertSame(['GET /service/55'], $m->calls());
        self::assertTrue($ext->terminateServer(new Service(), $this->settings(), []), 'never created upstream');
    }

    public function testTerminateActive(): void
    {
        $ext = $this->ext([[200, ['service' => ['id' => 55, 'status' => 'Active']]], [200, ['success' => true]]], $m);
        $ext->terminateServer(new Service(), $this->settings(), [BaseServer::PROP_SERVICE => '55']);
        self::assertSame('true', $m->body(1)['immediate']);
    }

    public function testUpgradeAndRenew(): void
    {
        $ext = $this->ext([
            [200, ['success' => true, 'invoice_id' => 91]], [200, ['success' => true]],
            [200, ['success' => true, 'invoice_id' => 92]], [200, ['success' => true]],
        ], $m);
        self::assertTrue($ext->upgradeServer(new Service(), ['upstream_product_id' => '3029'] + $this->settings(), [BaseServer::PROP_SERVICE => '55']));
        self::assertTrue($ext->renewUpstream(55));
        self::assertSame(['POST /service/55/upgrade', 'POST /invoice/91/credit', 'POST /service/55/renew', 'POST /invoice/92/credit'], $m->calls());
        self::assertSame(3029, (int) $m->body(0)['package']);
    }

    public function testActionsOnlyExposeRealMethods(): void
    {
        $ext = $this->ext([[200, ['service' => ['id' => 55, 'status' => 'Active', 'domain' => 'a.example.com']]]]);
        $actions = $ext->getActions(new Service(), $this->settings(), [BaseServer::PROP_SERVICE => '55']);
        foreach ($actions as $a) {
            if (isset($a['function'])) {
                self::assertTrue(method_exists($ext, $a['function']), $a['function']);
            }
        }
        self::assertContains('a.example.com', array_column($actions, 'text'));
        self::assertSame([], $ext->getActions(new Service(), [], []));
    }
}
