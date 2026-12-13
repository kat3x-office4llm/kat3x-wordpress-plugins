<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The only adapter of 0.1: WooCommerce core downloadable products and download permissions (F01). */
final class MotoreWooCommerce implements MotoreDiritti
{
    public function disponibile(): bool
    {
        return function_exists('wc_get_order') && class_exists('WC_Data_Store');
    }

    public function ordine(int $ordine): ?array
    {
        if (!$this->disponibile() || $ordine <= 0) { return null; }
        $o = wc_get_order($ordine);
        if (!$o instanceof \WC_Order || $o instanceof \WC_Order_Refund) { return null; }
        $paid = $o->get_date_paid();
        // A paid virtual order can be "processing" without a paid date: the last change of the order stands for it.
        $quando = $paid ?? ($o->is_paid() ? ($o->get_date_modified() ?? $o->get_date_created()) : null);
        $righe = [];
        foreach ($o->get_items('line_item') as $id => $item) {
            if (!$item instanceof \WC_Order_Item_Product) { continue; }
            $product = $item->get_product();
            $totale = (float) $item->get_total();
            $rimborsato = (float) $o->get_total_refunded_for_item((int) $id);
            $quantita = abs((int) $o->get_qty_refunded_for_item((int) $id));
            $meta = static function (string $k) use ($item): ?string {
                $v = $item->get_meta($k, true);
                return is_string($v) && $v !== '' ? $v : null;
            };
            $righe[] = ['riga' => (int) $id, 'prodotto' => (int) $item->get_product_id(),
                'scaricabile' => $product instanceof \WC_Product && $product->is_downloadable(),
                'rimborsata' => $quantita > 0 || ($totale > 0 && $rimborsato >= $totale),
                'progetto' => $meta('_kat3x_project_ref'), 'revisione' => $meta('_kat3x_revision_ref'), 'offerta' => $meta('_kat3x_offer_ref')];
        }
        return ['id' => (int) $o->get_id(), 'utente' => (int) $o->get_customer_id(), 'pagato' => (bool) $o->is_paid(),
            'stato' => (string) $o->get_status(), 'pagato_il' => $quando ? (int) $quando->getTimestamp() : null, 'righe' => $righe];
    }

    private function scaricamenti(int $ordine, int $riga): array
    {
        $o = wc_get_order($ordine);
        if (!$o instanceof \WC_Order) { return []; }
        $item = $o->get_item($riga);
        if (!$item instanceof \WC_Order_Item_Product) { return []; }
        $store = \WC_Data_Store::load('customer-download');
        return (array) $store->get_downloads(['order_id' => $ordine, 'product_id' => (int) $item->get_product_id(), 'return' => 'objects']);
    }

    public function concedi(int $ordine, int $riga, int $scade_il): int
    {
        if (function_exists('wc_downloadable_product_permissions')) { wc_downloadable_product_permissions($ordine); }
        $n = 0;
        foreach ($this->scaricamenti($ordine, $riga) as $d) {
            $d->set_access_expires($scade_il);
            $d->save();
            ++$n;
        }
        return $n;
    }

    public function revoca(int $ordine, int $riga): int
    {
        $fatti = 0;
        foreach ($this->scaricamenti($ordine, $riga) as $d) {
            $fatti += (int) $d->get_download_count();
            $d->delete(true);
        }
        return $fatti;
    }

    public function permessi(int $ordine, int $riga): array
    {
        $out = [];
        foreach ($this->scaricamenti($ordine, $riga) as $d) {
            $exp = $d->get_access_expires();
            $out[] = ['download' => (string) $d->get_download_id(), 'scaricati' => (int) $d->get_download_count(), 'scade_il' => $exp ? (int) $exp->getTimestamp() : null];
        }
        return $out;
    }

    public function file(int $prodotto): array
    {
        $p = function_exists('wc_get_product') ? wc_get_product($prodotto) : null;
        if (!$p instanceof \WC_Product || !$p->is_downloadable()) { return []; }
        $out = [];
        foreach ($p->get_downloads() as $id => $download) {
            $out[] = ['download' => (string) $id, 'nome' => (string) $download->get_name(), 'sha256' => self::impronta((string) $download->get_file())];
        }
        return $out;
    }

    public static function impronta(string $file): ?string
    {
        $path = null;
        $up = function_exists('wp_upload_dir') ? wp_upload_dir(null, false) : [];
        if (isset($up['baseurl'], $up['basedir']) && str_starts_with($file, (string) $up['baseurl'] . '/')) {
            $path = (string) $up['basedir'] . substr($file, strlen((string) $up['baseurl']));
        } elseif ($file !== '' && $file[0] === '/') {
            $path = $file;
        }
        if ($path === null || str_contains($path, '..') || !is_file($path)) { return null; }
        $h = hash_file('sha256', $path);
        return is_string($h) ? $h : null;
    }

    public function slug(int $prodotto): ?string
    {
        $s = get_post_meta($prodotto, '_kat3x_plugin_slug', true);
        return is_string($s) && preg_match('/^[a-z0-9-]{1,100}$/D', $s) === 1 ? $s : null;
    }
}
