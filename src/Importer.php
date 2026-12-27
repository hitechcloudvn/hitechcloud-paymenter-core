<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Catalog\Catalog;
use HiTechCloud\Reseller\Catalog\Markup;
use HiTechCloud\Reseller\Catalog\Product;
use HiTechCloud\Reseller\Group\GroupRegistry;

/** Builds Paymenter product/plan rows from the HiTechCloud catalogue of one group (no database access). */
final class Importer
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * @param list<int> $only upstream product ids to keep (empty = all)
     * @return list<array{upstream_id: int, name: string, description: string, category: string, plans: list<array{billing_period: int, billing_unit: string, price: float, setup_fee: float}>}>
     */
    public function plan(string $group, Markup $markup, array $only = [], float $rate = 1.0): array
    {
        $rows = [];
        foreach ((new Catalog($this->api))->products(GroupRegistry::get($group), $markup) as $p) {
            if ($only !== [] && !in_array($p->id, $only, true)) {
                continue;
            }
            $rows[] = $this->row($p, $rate);
        }

        return $rows;
    }

    /** @return array{upstream_id: int, name: string, description: string, category: string, plans: list<array{billing_period: int, billing_unit: string, price: float, setup_fee: float}>} */
    private function row(Product $p, float $rate): array
    {
        $plans = [];
        foreach ($p->pricing as $code => $price) {
            try {
                [$period, $unit] = Cycle::toPlan((string) $code);
            } catch (\Throwable $e) {
                continue;
            }
            $plans[] = ['billing_period' => $period, 'billing_unit' => $unit, 'price' => round($price['price'] * $rate, 2), 'setup_fee' => round($price['setup'] * $rate, 2)];
        }

        return ['upstream_id' => $p->id, 'name' => $p->name, 'description' => $p->description, 'category' => $p->categoryName, 'plans' => $plans];
    }
}
