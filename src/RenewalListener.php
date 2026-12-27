<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

/**
 * Paymenter has no "renew" hook for server extensions: when a customer pays a renewal invoice,
 * Paymenter only moves expires_at. This listener renews the upstream service at the same moment.
 * The first invoice of a service (paid before the upstream order exists) is skipped.
 */
final class RenewalListener
{
    /** @param class-string<BaseServer> $class */
    public static function handle(string $class, object $invoice): void
    {
        $name = substr($class, (int) strrpos($class, '\\') + 1);
        foreach ($invoice->items as $item) {
            if (($item->reference_type ?? null) !== \App\Models\Service::class || !$item->reference) {
                continue;
            }
            $service = $item->reference;
            $server = $service->product->server ?? null;
            if (!$server || $server->extension !== $name) {
                continue;
            }
            $props = $service->properties->pluck('value', 'key')->toArray();
            $upstream = (int) ($props[BaseServer::PROP_SERVICE] ?? 0);
            $created = (int) ($props[BaseServer::PROP_CREATED] ?? 0);
            if (!self::isRenewal($upstream, $created, $invoice->created_at?->getTimestamp())) {
                continue;
            }
            /** @var BaseServer $ext */
            $ext = \App\Helpers\ExtensionHelper::getExtension('server', $server->extension, $server->settings);
            if (!filter_var($ext->config('renew_on_payment') ?? true, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            try {
                $ext->renewUpstream($upstream);
                $service->properties()->updateOrCreate(['key' => 'hitechcloud_last_renewal'], ['name' => 'HiTechCloud last renewal', 'value' => date('c') . ' invoice #' . $invoice->id]);
            } catch (\Throwable $e) {
                $service->properties()->updateOrCreate(['key' => 'hitechcloud_last_error'], ['name' => 'HiTechCloud last error', 'value' => mb_substr($e->getMessage(), 0, 250)]);
                if (function_exists('report')) {
                    report($e);
                }
            }
        }
    }

    /** A renewal invoice is one created after the upstream service was ordered. */
    public static function isRenewal(int $upstreamId, int $upstreamCreatedAt, ?int $invoiceCreatedAt): bool
    {
        return $upstreamId > 0 && $upstreamCreatedAt > 0 && $invoiceCreatedAt !== null && $invoiceCreatedAt > $upstreamCreatedAt;
    }
}
