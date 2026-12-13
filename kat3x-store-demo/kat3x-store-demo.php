<?php
/**
 * Plugin Name: Kat3x Store Demo
 * Description: Lists synthetic product demos of the store and shows their approved public snapshots; live demo starts stay off until decided.
 * Version: 0.1.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-store-demo
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\StoreDemo\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\StoreDemo\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Catalogo','Istantanee','Avvio','Letture'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_store_demo_carta(): array { return \Kat3x\StoreDemo\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_store_demo_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\StoreDemo\Scheletro\Fabbrica::caricamento(kat3x_store_demo_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_store_demo_attiva(bool $network_wide=false): void
{
    if (!kat3x_store_demo_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\StoreDemo\Scheletro\Nodo(kat3x_store_demo_carta()))->attiva($network_wide);
}
function kat3x_store_demo_elimina(): void
{
    (new \Kat3x\StoreDemo\Scheletro\Nodo(kat3x_store_demo_carta()))->disinstalla();
    // No own state is declared for removal.
}
// Name and publicity come from the card; title, description and the two schemas only from the generated contract
// (dominio/abilities.generato.php); the permission of each read from Prodotto::permessi(). The skeleton compares card,
// definitions and contract; Prodotto::registraLetture registers all or nothing.
function kat3x_store_demo_abilities(): array
{
    if (!kat3x_store_demo_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_store_demo_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $op=substr($a['name'],strlen(\Kat3x\StoreDemo\Prodotto::SLUG.'/'));
        $read=match ($op) {
            'demo-list'=>static fn($input=[])=>\Kat3x\StoreDemo\Letture::elenco($input),
            'demo-start-allowed'=>static fn($input=[])=>\Kat3x\StoreDemo\Letture::avvio($input),
            default=>static fn($input=[])=>\Kat3x\StoreDemo\Letture::risultato($input),
        };
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-store-demo','read'=>$read];
    }
    return \Kat3x\StoreDemo\Prodotto::registraLetture($c,\Kat3x\StoreDemo\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():array=>\Kat3x\StoreDemo\Scheletro\Abilities::registra((new \Kat3x\StoreDemo\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_store_demo_attiva');
register_uninstall_hook(__FILE__,'kat3x_store_demo_elimina');
add_action('init',static function ():void { (new \Kat3x\StoreDemo\Scheletro\Testo('kat3x-store-demo'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\StoreDemo\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-store-demo'))) {
        wp_register_ability_category('kat3x-store-demo',['label'=>'Kat3x Store Demo','description'=>__('Synthetic product demos of the store and their public snapshots.','kat3x-store-demo')]);
    }
});
add_action('wp_abilities_api_init','kat3x_store_demo_abilities');
// WordPress validation errors of the domain reads must not echo the refused free-form arguments.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&isset(\Kat3x\StoreDemo\Prodotto::permessi()[$name])) {
        return new \WP_Error('input_invalid',__('The request has a field or a value that is not accepted.','kat3x-store-demo'));
    }
    return $validity;
},PHP_INT_MAX,3);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
