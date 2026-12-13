<?php
/**
 * Plugin Name: Kat3x Store GEO
 * Description: Prepares an index of approved Store Catalog products for /llms.txt with review, publication receipts and older versions.
 * Version: 0.1.3
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-store-geo
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\StoreGeo\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\StoreGeo\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Impostazioni','Archivio','Fonti','FonteCatalogo','Proiezione','Indice','Pubblicazione','Risposta','Letture','Coerenza'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_store_geo_carta(): array { return \Kat3x\StoreGeo\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_store_geo_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\StoreGeo\Scheletro\Fabbrica::caricamento(kat3x_store_geo_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_store_geo_attiva(bool $network_wide=false): void
{
    if (!kat3x_store_geo_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\StoreGeo\Scheletro\Nodo(kat3x_store_geo_carta()))->attiva($network_wide);
}
function kat3x_store_geo_elimina(): void
{
    (new \Kat3x\StoreGeo\Scheletro\Nodo(kat3x_store_geo_carta()))->disinstalla();
    \Kat3x\StoreGeo\Archivio::elimina();
}
// The permission of each domain read. Name and publicity come from the card; title, description and the two schemas only
// from the generated contract (dominio/abilities.generato.php). The skeleton compares card, definitions and contract.
function kat3x_store_geo_dominio(): array
{
    return [
        ['name'=>'kat3x-store-geo/geo-public-index-read','permesso'=>'pubblico'],
        ['name'=>'kat3x-store-geo/geo-publication-status','permesso'=>'pubblico'],
        ['name'=>'kat3x-store-geo/geo-preview','permesso'=>'approvatore'],
    ];
}
function kat3x_store_geo_abilities(): array
{
    if (!kat3x_store_geo_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_store_geo_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $permessi=array_column(kat3x_store_geo_dominio(),'permesso','name');
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $op=substr($a['name'],strlen(\Kat3x\StoreGeo\Prodotto::SLUG.'/'));
        $read=match ($op) {
            'geo-public-index-read'=>static fn($input=[])=>\Kat3x\StoreGeo\Letture::indice($input),
            'geo-publication-status'=>static fn($input=[])=>\Kat3x\StoreGeo\Letture::stato($input),
            default=>static fn($input=[])=>\Kat3x\StoreGeo\Letture::anteprima($input),
        };
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-store-geo','read'=>$read];
    }
    // First call: the node keeps the permission of the starter. Then the public reads, then the preview for the approver,
    // all or nothing (Prodotto::registraLetture).
    return \Kat3x\StoreGeo\Prodotto::registraLetture($c,\Kat3x\StoreGeo\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,$permessi,
        static fn():array=>\Kat3x\StoreGeo\Scheletro\Abilities::registra((new \Kat3x\StoreGeo\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_store_geo_attiva');
register_uninstall_hook(__FILE__,'kat3x_store_geo_elimina');
add_action('init',static function ():void { (new \Kat3x\StoreGeo\Scheletro\Testo('kat3x-store-geo'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\StoreGeo\Admin\Pagina::class,'menu']);
add_action('template_redirect',[\Kat3x\StoreGeo\Risposta::class,'applica'],0);
add_filter('wp_sitemaps_posts_query_args',[\Kat3x\StoreGeo\Coerenza::class,'escludiProtetti']);
// Events of S03 and S04 enter here; the event only starts the work, the server is read again.
add_action('kat3x_store_geo_ricevi_evento',static function ($busta):void { \Kat3x\StoreGeo\Pubblicazione::riceviEvento($busta); });
add_action(
    'kat3x_store_catalog_evento',
    static function ($busta): void { \Kat3x\StoreGeo\Pubblicazione::riceviEvento($busta); }
);
add_filter('kat3x_store_geo_fonti', static function ($fonti): array {
    $fonti = (array) $fonti;
    if (\Kat3x\StoreGeo\FonteCatalogo::attivo()) {
        $fonti[] = new \Kat3x\StoreGeo\FonteCatalogo();
    }
    return $fonti;
}, PHP_INT_MAX);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-store-geo'))) {
        wp_register_ability_category('kat3x-store-geo',['label'=>'Kat3x Store GEO','description'=>__('Read the public index of the store.','kat3x-store-geo')]);
    }
});
add_action('wp_abilities_api_init','kat3x_store_geo_abilities');
// WordPress validation errors must not echo rejected free-form arguments.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&in_array($name,array_column(kat3x_store_geo_dominio(),'name'),true)) {
        return new \WP_Error('validation_failed',\Kat3x\StoreGeo\Prodotto::messaggio('richiesta_rifiutata'));
    }
    return $validity;
},PHP_INT_MAX,3);
if (defined('WP_CLI') && WP_CLI) {
    require_once __DIR__.'/dominio/Cli.php';
    \WP_CLI::add_command('kat3x-geo',\Kat3x\StoreGeo\Cli::class);
}
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
