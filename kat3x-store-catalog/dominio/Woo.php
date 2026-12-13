<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Read-only view of one WooCommerce product, found by SKU.
 * WooCommerce stays the source of truth for product, price, stock and checkout:
 * nothing here writes, caches or guesses a value.
 */
final class Woo
{
    /** @return array<string,mixed>|null null means the shop data cannot be read now. */
    public static function leggi(string $sku): ?array
    {
        if (!function_exists('wc_get_product_id_by_sku') || !function_exists('wc_get_product')) { return null; }
        $id = (int) wc_get_product_id_by_sku($sku);
        if ($id <= 0) { return ['esiste' => false]; }
        $product = wc_get_product($id);
        if (!is_object($product)) { return ['esiste' => false]; }
        $status = (string) $product->get_status();
        $visibility = (string) $product->get_catalog_visibility();
        $public = $status === 'publish' && in_array($visibility, ['visible', 'catalog', 'search'], true)
            && (string) $product->get_post_password() === '';
        $price = (string) $product->get_price('edit');
        $modified = $product->get_date_modified();
        return [
            'esiste' => true,
            'pubblico' => $public,
            'prezzo' => $price === '' ? null : $price,
            'valuta' => function_exists('get_woocommerce_currency') ? (string) get_woocommerce_currency() : null,
            'disponibilita' => (string) $product->get_stock_status('edit'),
            'acquistabile' => $public && $product->is_purchasable() && $product->is_in_stock(),
            'url' => $public ? (string) get_permalink($id) : null,
            'modificato' => is_object($modified) ? gmdate('Y-m-d\TH:i:s\Z', (int) $modified->getTimestamp()) : null,
        ];
    }
}
