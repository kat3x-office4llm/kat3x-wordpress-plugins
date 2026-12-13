<?php
/**
 * Plugin Name: Kat3x Store Catalog
 * Description: Public catalog of Kat3x plugins: which plugin solves which shop problem, with releases, facts with sources and proven compatibility.
 * Version: 0.1.2
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-store-catalog
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\StoreCatalog\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\StoreCatalog\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
require_once __DIR__.'/dominio/Woo.php';
require_once __DIR__.'/dominio/Proiezione.php';
require_once __DIR__.'/dominio/Prodotto.php';
require_once __DIR__.'/dominio/Scheda.php';
require_once __DIR__.'/admin/Pagina.php';
require_once __DIR__.'/admin/Comando.php';
function kat3x_store_catalog_carta(): array { return \Kat3x\StoreCatalog\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_store_catalog_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\StoreCatalog\Scheletro\Fabbrica::caricamento(kat3x_store_catalog_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_store_catalog_attiva(bool $network_wide=false): void
{
    if (!kat3x_store_catalog_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\StoreCatalog\Scheletro\Nodo(kat3x_store_catalog_carta()))->attiva($network_wide);
}
function kat3x_store_catalog_elimina(): void
{
    (new \Kat3x\StoreCatalog\Scheletro\Nodo(kat3x_store_catalog_carta()))->disinstalla();
    \Kat3x\StoreCatalog\Proiezione::svuotaCache();
    delete_option(\Kat3x\StoreCatalog\Proiezione::OPZIONE);
    delete_option(\Kat3x\StoreCatalog\Proiezione::OPZIONE_LINGUE);
}
function kat3x_store_catalog_abilities(): array
{
    if (!kat3x_store_catalog_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_store_catalog_carta();
    // First call: node status and node key keep the starter's administrative permission.
    $node=(new \Kat3x\StoreCatalog\Scheletro\Nodo($c))->definizioni();
    $first=\Kat3x\StoreCatalog\Scheletro\Abilities::registra($node,static fn():bool=>current_user_can('manage_woocommerce'));
    // Second call: the public reads. Name and publicity come from the card; title, description and the two schemas
    // only from the generated contract. The skeleton compares card, definitions and contract before registering.
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $op=substr($a['name'],strlen(\Kat3x\StoreCatalog\Prodotto::PREFISSO));
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-store-catalog',
            'read'=>static fn($input=[])=>(new \Kat3x\StoreCatalog\Prodotto())->esegui($op,$input)];
    }
    $second=\Kat3x\StoreCatalog\Scheletro\Abilities::registra($definitions,static fn():bool=>\Kat3x\StoreCatalog\Prodotto::permessoPubblico(),
        $c,\Kat3x\StoreCatalog\Scheletro\Abilities::leggiContratto(__DIR__));
    return ['status'=>$second['status'],'registered'=>array_merge($first['registered'],$second['registered']),
        'already_registered'=>array_merge($first['already_registered']??[],$second['already_registered']??[]),
        'contract'=>$second['contract']]+(isset($second['point'])?['point'=>$second['point']]:[]);
}
register_activation_hook(__FILE__,'kat3x_store_catalog_attiva');
register_uninstall_hook(__FILE__,'kat3x_store_catalog_elimina');
add_action('init',static function ():void {
    (new \Kat3x\StoreCatalog\Scheletro\Testo('kat3x-store-catalog'))->carica(__FILE__);
    add_shortcode('kat3x_store_catalog',[\Kat3x\StoreCatalog\Scheda::class,'shortcode']);
});
add_action('admin_menu',[\Kat3x\StoreCatalog\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-store-catalog'))) {
        wp_register_ability_category('kat3x-store-catalog',['label'=>'Kat3x Store Catalog','description'=>__('Public, read-only catalog of Kat3x plugins.','kat3x-store-catalog')]);
    }
});
add_action('wp_abilities_api_init','kat3x_store_catalog_abilities');
// A refused request never echoes what was sent.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&in_array($name,\Kat3x\StoreCatalog\Prodotto::LETTURE,true)) {
        return new \WP_Error('VALIDATION_FAILED',\Kat3x\StoreCatalog\Prodotto::messaggio('VALIDATION_FAILED'));
    }
    return $validity;
},PHP_INT_MAX,3);
// Any change to a shop product empties the technical cache in every language.
foreach (['woocommerce_update_product','woocommerce_new_product','save_post_product','trashed_post','deleted_post'] as $kat3xHook) {
    add_action($kat3xHook,[\Kat3x\StoreCatalog\Proiezione::class,'svuotaCache']);
}
if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
    \WP_CLI::add_command('kat3x-store-catalog',\Kat3x\StoreCatalog\Admin\Comando::class);
}
/** Field names a person reads in the browser panel, translated when the panel is printed. */
function kat3x_store_catalog_etichette_faccia(): array
{
    return ['query'=>__('What do you need? For example: product list errors','kat3x-store-catalog'),'locale'=>__('Language code, for example en','kat3x-store-catalog'),
        'limit'=>__('How many results (1 to 20)','kat3x-store-catalog'),'cursor'=>__('Next page code, from a previous answer','kat3x-store-catalog'),
        'problem_id'=>__('Problem code, from a previous answer','kat3x-store-catalog'),'product_id'=>__('Plugin code, for example from a search answer','kat3x-store-catalog'),
        'release'=>__('Plugin version, for example 1.2.0','kat3x-store-catalog'),'product_ids'=>__('Two plugin codes, separated by a comma','kat3x-store-catalog'),
        'facts'=>__('Facts to compare, separated by a comma','kat3x-store-catalog'),'wordpress'=>__('Your WordPress version, for example 7.1.3','kat3x-store-catalog'),
        'woocommerce'=>__('Your WooCommerce version, for example 11.2.1','kat3x-store-catalog'),'translation_plugin'=>__('Translation plugin you use, if any','kat3x-store-catalog')];
}
// M3-01 model: the browser face mounts only when the card has browser_face (fabbrica.json 0.4, addition 3).
if (isset($kat3xCarta['browser_face'])) {
    \Kat3x\StoreCatalog\Scheletro\Faccia::monta($kat3xCarta,[\Kat3x\StoreCatalog\Prodotto::class,'permessoPubblico'],'kat3x_store_catalog_etichette_faccia');
}
unset($kat3xRoot,$kat3xModule,$kat3xCarta,$kat3xHook);
