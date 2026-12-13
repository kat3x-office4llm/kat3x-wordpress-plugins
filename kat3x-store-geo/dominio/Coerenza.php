<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Coherence of the index with parts it does not build: the core sitemap and the product structured data of WooCommerce. Read only. */
final class Coerenza
{
    private static function norm(string $url): string { return untrailingslashit(strtolower($url)); }

    /** The core sitemap must not list password-protected pages: they are not public (S02-C22). */
    public static function escludiProtetti(mixed $args): mixed
    {
        if (is_array($args)) { $args['has_password']=false; }
        return $args;
    }

    /** URLs listed by the core sitemap for the given post types. */
    public static function urlSitemap(array $postTypes): array
    {
        if (!function_exists('wp_sitemaps_get_server')) { return []; }
        $provider=wp_sitemaps_get_server()->registry->get_provider('posts');
        if (!$provider) { return []; }
        $out=[];
        foreach ($postTypes as $type) {
            foreach ($provider->get_url_list(1,$type) as $row) { if (isset($row['loc'])) { $out[]=self::norm((string)$row['loc']); } }
        }
        return array_values(array_unique($out));
    }

    /** S02-C22: non-public pages in the sitemap, and served index entries missing from the sitemap. */
    public static function sitemap(array $urlNonPubblici): array
    {
        $served=Archivio::servita();
        $voci=Archivio::leggi()['revisioni'][$served]['voci']??[];
        $types=[];
        foreach ($voci as $v) { $types[$v['tipo']==='prodotto'?'product':'post']=true; }
        $types['post']=true;
        $map=self::urlSitemap(array_keys($types));
        $bad=0; foreach ($urlNonPubblici as $u) { if (in_array(self::norm((string)$u),$map,true)) { $bad++; } }
        $missing=0; foreach ($voci as $v) { if (!in_array(self::norm($v['url']),$map,true)) { $missing++; } }
        return ['bozze_o_privati_in_sitemap'=>$bad,'url_approvati_assenti_dalla_sitemap'=>$missing];
    }

    /** S02-C23: Product blocks that WooCommerce would print for a product page, and whether a price appears that the server does not have. */
    public static function datiStrutturati(int $productId): array
    {
        if (!function_exists('wc_get_product') || !class_exists('WC_Structured_Data')) { return ['blocchi_product'=>0,'prezzo_non_letto_dal_server'=>false,'misurato'=>false]; }
        $product=wc_get_product($productId);
        if (!$product) { return ['blocchi_product'=>0,'prezzo_non_letto_dal_server'=>false,'misurato'=>false]; }
        // A fresh collector: only what WooCommerce generates for this one product page.
        $sd=new \WC_Structured_Data();
        $sd->generate_product_data($product);
        $data=$sd->get_data();
        $blocks=0; $price=false;
        foreach ($data as $row) {
            if (($row['@type']??null)!=='Product') { continue; }
            $blocks++;
            $offers=$row['offers']??[];
            foreach ((isset($offers['@type'])?[$offers]:(array)$offers) as $o) {
                $p=$o['price']??($o['priceSpecification'][0]['price']??($o['priceSpecification']['price']??null));
                if ($p!==null && $p!=='' && (string)$product->get_price()==='') { $price=true; }
            }
        }
        return ['blocchi_product'=>$blocks,'prezzo_non_letto_dal_server'=>$price,'misurato'=>true];
    }
}
