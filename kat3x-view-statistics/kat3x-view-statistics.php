<?php
/**
 * Plugin Name: Kat3x View Statistics
 * Description: Aggregated store statistics for the shop team: visits, guide reads, downloads, orders and first tasks, with no personal data.
 * Version: 0.1.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-view-statistics
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\ViewStatistics\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\ViewStatistics\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Registrazione','Lettura','Ingresso'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_view_statistics_carta(): array
{
    static $c=null;
    return $c ??= \Kat3x\ViewStatistics\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
}
function kat3x_view_statistics_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\ViewStatistics\Scheletro\Fabbrica::caricamento(kat3x_view_statistics_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_view_statistics_attiva(bool $network_wide=false): void
{
    if (!kat3x_view_statistics_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\ViewStatistics\Scheletro\Nodo(kat3x_view_statistics_carta()))->attiva($network_wide);
}
function kat3x_view_statistics_elimina(): void
{
    (new \Kat3x\ViewStatistics\Scheletro\Nodo(kat3x_view_statistics_carta()))->disinstalla();
    // No own state is declared for removal.
}
/**
 * The permission of the three domain reads, as the study of S07 assigns it (contract 0.4 par. 2: private read, a shop
 * role; the generator's model fixes manage_woocommerce and which role sees the statistics is still QB05). Never wider.
 */
function kat3x_view_statistics_capability(): string { return 'manage_woocommerce'; }
/**
 * The abilities. Node status and key keep the permission of the starter. The three reads of the product register from
 * the generated contract (dominio/abilities.generato.php), all or nothing (Registrazione). Title, description and the two
 * schemas come only from the contract; here only names, publicity and callbacks.
 */
function kat3x_view_statistics_abilities(): array
{
    if (!kat3x_view_statistics_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_view_statistics_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $op=substr($a['name'],strlen(\Kat3x\ViewStatistics\Prodotto::SLUG.'/'));
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>\Kat3x\ViewStatistics\Prodotto::SLUG,
            'read'=>static fn($input=[])=>\Kat3x\ViewStatistics\Ingresso::esegui($op,$input)];
    }
    $capability=kat3x_view_statistics_capability();
    return \Kat3x\ViewStatistics\Registrazione::registra($c,\Kat3x\ViewStatistics\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():bool=>current_user_can($capability),
        static fn():array=>\Kat3x\ViewStatistics\Scheletro\Abilities::registra((new \Kat3x\ViewStatistics\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_view_statistics_attiva');
register_uninstall_hook(__FILE__,'kat3x_view_statistics_elimina');
add_action('init',static function ():void { (new \Kat3x\ViewStatistics\Scheletro\Testo('kat3x-view-statistics'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\ViewStatistics\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-view-statistics'))) {
        wp_register_ability_category('kat3x-view-statistics',['label'=>'Kat3x View Statistics','description'=>__('Aggregated store statistics, read only.','kat3x-view-statistics')]);
    }
});
add_action('wp_abilities_api_init','kat3x_view_statistics_abilities');
// A refused input is answered with a fixed code and text: the rejected fields are never echoed.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&str_starts_with($name,'kat3x-view-statistics/')
        &&!in_array($name,['kat3x-view-statistics/node-status','kat3x-view-statistics/node-key'],true)) {
        return new \WP_Error('input_invalid',__('The request was refused: a field is missing, unknown or malformed.','kat3x-view-statistics'));
    }
    return $validity;
},PHP_INT_MAX,3);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
