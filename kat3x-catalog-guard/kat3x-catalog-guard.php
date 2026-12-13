<?php
/**
 * Plugin Name: Kat3x Catalog Guard
 * Description: Compare product lists and read the store catalog without changing it.
 * Version: 0.5.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-catalog-guard
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }

$kat3xGuardRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xGuardModule) {
    if (!class_exists('Kat3x\\CatalogGuard\\Scheletro\\'.$kat3xGuardModule,false)) { require_once $kat3xGuardRoot.'/src/'.$kat3xGuardModule.'.php'; }
}
$kat3xGuardCarta=\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xGuardCarta['skeleton']['modules'] as $kat3xGuardModule) {
    if (!class_exists($kat3xGuardModule['class'],false)) { require_once $kat3xGuardRoot.'/'.substr($kat3xGuardModule['path'],10); }
}
foreach (['Csv','Abbinamento','Valori','Confronto','Esportazione','LetturaDb','LetturaRest','Osservati','Negozio','Guard'] as $kat3xGuardModule) { require_once __DIR__.'/dominio/'.$kat3xGuardModule.'.php'; }
require_once __DIR__.'/admin/Temporanei.php'; require_once __DIR__.'/admin/Pagina.php';

function kat3x_catalog_guard_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\CatalogGuard\Scheletro\Fabbrica::caricamento(\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_catalog_guard_attiva(bool $network_wide=false): void
{
    if (!kat3x_catalog_guard_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\CatalogGuard\Scheletro\Nodo(\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json')))->attiva($network_wide);
    \Kat3x\CatalogGuard\Admin\Temporanei::cartella();
    if (!wp_next_scheduled('kat3x_catalog_guard_cleanup')) { wp_schedule_event(time()+3600,'hourly','kat3x_catalog_guard_cleanup'); }
}
function kat3x_catalog_guard_disattiva(): void
{
    wp_clear_scheduled_hook('kat3x_catalog_guard_cleanup');
    \Kat3x\CatalogGuard\Admin\Temporanei::pulisci(true);
    delete_transient('kat3x_catalog_guard_'.get_current_user_id());
}
function kat3x_catalog_guard_abilities(): array
{
    if (!function_exists('wp_register_ability')) { return ['status'=>'api_assente','registered'=>[]]; }
    if (!kat3x_catalog_guard_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    // Skeleton 0.3.0: title, description and the two schemas of stato come only from the generated contract
    // (dominio/abilities.generato.php); the skeleton compares card, definitions and contract before registering.
    // receipt and the node stay outside the contract (signed and node abilities, frozen with the neighbours).
    $d=['name'=>'kat3x-catalog-guard/stato','readonly'=>true,
        'category'=>'kat3x-catalog-guard','read'=>static function (): array|\WP_Error {
            if (!\Kat3x\CatalogGuard\Scheletro\Firma::sodio()) { return new \WP_Error('node_sodium_missing','node_sodium_missing'); }
            $p=(new \Kat3x\CatalogGuard\Scheletro\Chiavi('kat3x_catalog_guard_installation'))->pubblica();
            $c=\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
            return ['release'=>$c['product']['release'],'key_id'=>$p['key_id'],'receipt_contract'=>$c['receipt_contract'],'export_schema'=>$c['export_schema']];
        }];
    $receipt=['name'=>'kat3x-catalog-guard/receipt','readonly'=>true,'mcp_public'=>true,
        'label'=>__('Signed catalog receipt','kat3x-catalog-guard'),
        'description'=>__('Read the store now and sign the catalog comparison.','kat3x-catalog-guard'),
        'category'=>'kat3x-catalog-guard','input_schema'=>\Kat3x\CatalogGuard\Guard::schemaIngresso(),
        'read'=>static fn(mixed $input):array|\WP_Error=>\Kat3x\CatalogGuard\Scheletro\Firma::sodio()
            ? \Kat3x\CatalogGuard\Guard::ricevuta($input,\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'))
            : new \WP_Error('node_sodium_missing','node_sodium_missing')];
    $c=\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
    $permesso=static fn():bool=>current_user_can('manage_woocommerce');
    // All or nothing (Guard::registra): stato from the contract first, then receipt and the node, same order as before.
    return \Kat3x\CatalogGuard\Guard::registra($c,\Kat3x\CatalogGuard\Scheletro\Abilities::leggiContratto(__DIR__),[$d],
        static fn():array=>\Kat3x\CatalogGuard\Scheletro\Abilities::registra(array_merge([$receipt],(new \Kat3x\CatalogGuard\Scheletro\Nodo($c))->definizioni()),$permesso),$permesso);
}
function kat3x_catalog_guard_elimina(): void
{
    (new \Kat3x\CatalogGuard\Scheletro\Nodo(\Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json')))->disinstalla();
}
register_uninstall_hook(__FILE__,'kat3x_catalog_guard_elimina');
register_activation_hook(__FILE__,'kat3x_catalog_guard_attiva');
register_deactivation_hook(__FILE__,'kat3x_catalog_guard_disattiva');
add_action('init',static function ():void { (new \Kat3x\CatalogGuard\Scheletro\Testo('kat3x-catalog-guard'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\CatalogGuard\Admin\Pagina::class,'menu']);
add_action('admin_init',[\Kat3x\CatalogGuard\Admin\Pagina::class,'azioni']);
add_action('admin_enqueue_scripts',[\Kat3x\CatalogGuard\Admin\Pagina::class,'script']);
add_action('kat3x_catalog_guard_cleanup',static function ():void { \Kat3x\CatalogGuard\Admin\Temporanei::pulisci(); });
add_action('before_woocommerce_init',static function ():void {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables',__FILE__,true);
    }
});
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-catalog-guard'))) {
        wp_register_ability_category('kat3x-catalog-guard',['label'=>__('Catalog Guard','kat3x-catalog-guard'),
            'description'=>__('Read-only catalog comparison status.','kat3x-catalog-guard')]);
    }
});
add_action('wp_abilities_api_init','kat3x_catalog_guard_abilities');
unset($kat3xGuardRoot,$kat3xGuardModule,$kat3xGuardCarta);
