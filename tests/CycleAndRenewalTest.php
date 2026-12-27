<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Tests;

use HiTechCloud\Paymenter\Cycle;
use HiTechCloud\Paymenter\Importer;
use HiTechCloud\Paymenter\RenewalListener;
use HiTechCloud\Paymenter\Testing\MockApi;
use HiTechCloud\Reseller\Catalog\Markup;
use PHPUnit\Framework\TestCase;

final class CycleAndRenewalTest extends TestCase
{
    public function testCycles(): void
    {
        self::assertSame('m', Cycle::fromPlan('recurring', 1, 'month'));
        self::assertSame('a', Cycle::fromPlan('recurring', 12, 'month'));
        self::assertSame('b', Cycle::fromPlan('recurring', 2, 'year'));
        self::assertSame('free', Cycle::fromPlan('free', 0, null));
        self::assertSame([3, 'month'], Cycle::toPlan('q'));
        self::assertSame([3, 'year'], Cycle::toPlan('t'));
    }

    public function testFirstInvoiceIsNotARenewal(): void
    {
        self::assertFalse(RenewalListener::isRenewal(0, 0, 100), 'not created upstream yet');
        self::assertFalse(RenewalListener::isRenewal(55, 200, 100), 'invoice older than the upstream order');
        self::assertTrue(RenewalListener::isRenewal(55, 200, 300));
    }

    public function testImporterBuildsPlansWithMarkup(): void
    {
        $m = new MockApi([
            [200, ['categories' => [['id' => 105, 'slug' => 'vstorage', 'name' => 'vStorage']]]],
            [200, ['products' => [['id' => 1589, 'name' => 'vStorage 01', 'description' => '2 TB', 'periods' => [['value' => 'm', 'price' => '100000', 'setup' => '0'], ['value' => 'a', 'price' => '1000000', 'setup' => '0']]]]]],
        ]);
        $rows = (new Importer($m->api))->plan('storage', new Markup(1.2, 0, '1000'));
        self::assertSame(1589, $rows[0]['upstream_id']);
        self::assertSame(['billing_period' => 1, 'billing_unit' => 'month', 'price' => 120000.0, 'setup_fee' => 0.0], $rows[0]['plans'][0]);
        self::assertSame([1, 'year', 1200000.0], [$rows[0]['plans'][1]['billing_period'], $rows[0]['plans'][1]['billing_unit'], $rows[0]['plans'][1]['price']]);
    }
}
