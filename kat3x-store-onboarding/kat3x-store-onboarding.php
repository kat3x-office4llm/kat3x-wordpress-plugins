<?php
/**
 * Plugin Name: Kat3x Store Onboarding
 * Description: Neutral connection steps, a check of the caller's own store session and a guided first task with a receipt check.
 * Version: 0.1.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-store-onboarding
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\StoreOnboarding\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\StoreOnboarding\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Registrazione','Fonti','Istruzioni','Collegamento','PrimoCompito','Verifica'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_store_onboarding_carta(): array
{
    static $c=null;
    return $c ??= \Kat3x\StoreOnboarding\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
}
function kat3x_store_onboarding_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\StoreOnboarding\Scheletro\Fabbrica::caricamento(kat3x_store_onboarding_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_store_onboarding_attiva(bool $network_wide=false): void
{
    if (!kat3x_store_onboarding_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\StoreOnboarding\Scheletro\Nodo(kat3x_store_onboarding_carta()))->attiva($network_wide);
}
function kat3x_store_onboarding_elimina(): void
{
    (new \Kat3x\StoreOnboarding\Scheletro\Nodo(kat3x_store_onboarding_carta()))->disinstalla();
    // No own state is declared for removal.
}
/**
 * The permission of each domain read, as the study of S05 assigns it (PARTE_DA_COSTRUIRE, contract 0.4 par. 2): the
 * steps and the session check are public reads (anonymous through the store front door, public profile); the first
 * task needs a signed-in customer (private profile, Q08). Never wider than this.
 */
function kat3x_store_onboarding_permessi(): array
{
    return ['kat3x-store-onboarding/instructions'=>'pubblico','kat3x-store-onboarding/connection-check'=>'pubblico','kat3x-store-onboarding/first-task'=>'cliente'];
}
/**
 * The abilities. Node status and key keep the permission of the starter. The three reads of the product register from
 * the generated contract (dominio/abilities.generato.php), all or nothing, one call per permission (Registrazione).
 * Title, description and the two schemas come only from the contract; here only names, publicity and callbacks.
 */
function kat3x_store_onboarding_abilities(): array
{
    if (!kat3x_store_onboarding_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_store_onboarding_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $read=match (substr($a['name'],strlen(\Kat3x\StoreOnboarding\Prodotto::SLUG.'/'))) {
            'instructions'=>static fn($input=[])=>\Kat3x\StoreOnboarding\Istruzioni::leggi($input),
            'connection-check'=>static fn($input=[])=>\Kat3x\StoreOnboarding\Collegamento::controlla($input),
            default=>static fn($input=[])=>\Kat3x\StoreOnboarding\PrimoCompito::esegui($input),
        };
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>\Kat3x\StoreOnboarding\Prodotto::SLUG,'read'=>$read];
    }
    return \Kat3x\StoreOnboarding\Registrazione::registra($c,\Kat3x\StoreOnboarding\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,kat3x_store_onboarding_permessi(),
        static fn():array=>\Kat3x\StoreOnboarding\Scheletro\Abilities::registra((new \Kat3x\StoreOnboarding\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_store_onboarding_attiva');
register_uninstall_hook(__FILE__,'kat3x_store_onboarding_elimina');
add_action('init',static function ():void { (new \Kat3x\StoreOnboarding\Scheletro\Testo('kat3x-store-onboarding'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\StoreOnboarding\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-store-onboarding'))) {
        wp_register_ability_category('kat3x-store-onboarding',['label'=>'Kat3x Store Onboarding','description'=>__('Connection steps, store session check and first task check.','kat3x-store-onboarding')]);
    }
});
add_action('wp_abilities_api_init','kat3x_store_onboarding_abilities');
// A refused input is answered with a fixed code and text: the rejected fields are never echoed (S05-C02).
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&array_key_exists($name,kat3x_store_onboarding_permessi())) {
        return new \WP_Error('input_invalid',__('The request was refused: a field is missing, unknown or malformed.','kat3x-store-onboarding'));
    }
    return $validity;
},PHP_INT_MAX,3);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
