<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

use HiTechCloud\Reseller\Catalog\Markup;
use Illuminate\Console\Command;

/**
 * php artisan hitechcloud:import cloudserver --server=1 --markup=1.2 --rounding=1000
 * Creates (hidden) Paymenter products with one plan per HiTechCloud billing cycle.
 */
final class ImportCommand extends Command
{
    protected $signature = 'hitechcloud:import {group : Service group, e.g. cloudserver}
        {--server= : Paymenter server id that uses the HiTechCloud extension of this group}
        {--markup=1.0 : Price multiplier} {--fixed=0 : Fixed amount added} {--rounding=integer : none, integer, or a step such as 1000}
        {--currency=VND : Currency code of the created prices} {--rate=1 : Exchange rate applied after markup (VND → currency)}
        {--category= : Paymenter category name (default: HiTechCloud <group>)} {--only= : Comma-separated upstream product ids}
        {--publish : Create the products visible instead of hidden} {--dry-run : Only print what would be created}';

    protected $description = 'Import HiTechCloud products and prices of one service group with a markup';

    public function handle(): int
    {
        $server = \App\Models\Server::find($this->option('server'));
        if (!$server || !str_starts_with((string) $server->extension, 'HiTechCloud')) {
            $this->error('Give --server=<id> of a server that uses a HiTechCloud extension.');

            return self::FAILURE;
        }
        /** @var BaseServer $ext */
        $ext = \App\Helpers\ExtensionHelper::getExtension('server', $server->extension, $server->settings);
        $group = (string) $this->argument('group');
        if ($group !== $ext::GROUP) {
            $this->error(sprintf('Server %d uses the %s extension; it cannot provision group %s.', $server->id, $server->extension, $group));

            return self::FAILURE;
        }
        $markup = new Markup((float) $this->option('markup'), (float) $this->option('fixed'), (string) $this->option('rounding'));
        $only = array_values(array_filter(array_map('intval', explode(',', (string) $this->option('only')))));
        $rows = (new Importer($ext->api()))->plan($group, $markup, $only, (float) $this->option('rate'));

        $categoryName = (string) ($this->option('category') ?: 'HiTechCloud ' . $ext->group()->titleEn);
        $created = 0;
        foreach ($rows as $row) {
            $this->line(sprintf('#%d %s: %d plan(s)', $row['upstream_id'], $row['name'], count($row['plans'])));
            if ($this->option('dry-run') || $row['plans'] === []) {
                continue;
            }
            $slug = \Illuminate\Support\Str::slug($categoryName);
            $category = \App\Models\Category::firstOrCreate(['slug' => $slug], ['name' => $categoryName, 'full_slug' => $slug]);
            $product = \App\Models\Product::create([
                'category_id' => $category->id,
                'name' => $row['name'],
                'slug' => \Illuminate\Support\Str::slug($row['name'] . '-' . $row['upstream_id']),
                'description' => nl2br(htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8')),
                'server_id' => $server->id,
                'hidden' => !$this->option('publish'),
            ]);
            foreach (['upstream_product_id' => (string) $row['upstream_id'], 'suspend_mode' => 'api'] as $key => $value) {
                $product->settings()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
            foreach ($row['plans'] as $plan) {
                $p = $product->plans()->create(['name' => $plan['billing_period'] . ' ' . $plan['billing_unit'], 'type' => 'recurring', 'billing_period' => $plan['billing_period'], 'billing_unit' => $plan['billing_unit']]);
                $p->prices()->create(['price' => $plan['price'], 'setup_fee' => $plan['setup_fee'], 'currency_code' => (string) $this->option('currency')]);
            }
            $created++;
        }
        $this->info(sprintf('%d product(s) %s.', $this->option('dry-run') ? count($rows) : $created, $this->option('dry-run') ? 'found' : 'created'));

        return self::SUCCESS;
    }
}
