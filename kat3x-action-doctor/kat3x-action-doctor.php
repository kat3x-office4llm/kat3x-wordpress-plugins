<?php
/**
 * Plugin Name: Kat3x Action Doctor
 * Description: Read-only observations of Action Scheduler, WP-Cron and WooCommerce webhooks, with explicit evidence limits.
 * Version: 0.1.2
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-action-doctor
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\ActionDoctor\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\ActionDoctor\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
require_once __DIR__.'/dominio/Prodotto.php';
require_once __DIR__.'/admin/Pagina.php';
function kat3x_action_doctor_carta(): array { return \Kat3x\ActionDoctor\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_action_doctor_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\ActionDoctor\Scheletro\Fabbrica::caricamento(kat3x_action_doctor_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_action_doctor_attiva(bool $network_wide=false): void
{
    if (!kat3x_action_doctor_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\ActionDoctor\Scheletro\Nodo(kat3x_action_doctor_carta()))->attiva($network_wide);
}
function kat3x_action_doctor_elimina(): void { (new \Kat3x\ActionDoctor\Scheletro\Nodo(kat3x_action_doctor_carta()))->disinstalla(); }
function kat3x_action_doctor_abilities(): array
{
    if (!kat3x_action_doctor_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_action_doctor_carta();
    // Names and publicity come from the card; title, description and the two schemas only from the generated contract
    // (skeleton 0.3.1, addition 5): the skeleton compares card, definitions and contract before registering anything.
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$c['node']['abilities_del_nodo'],true)) { continue; }
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-action-doctor',
            'read'=>static fn($input=[])=>(new \Kat3x\ActionDoctor\Prodotto())->esegui(substr($a['name'],strlen('kat3x-action-doctor/read-')),$input)];
    }
    // All or nothing (Prodotto::registraLetture): node status and node key first, as before, then the five signed reads.
    return \Kat3x\ActionDoctor\Prodotto::registraLetture($c,\Kat3x\ActionDoctor\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():array=>\Kat3x\ActionDoctor\Scheletro\Abilities::registra((new \Kat3x\ActionDoctor\Scheletro\Nodo($c))->definizioni(),static fn():bool=>\Kat3x\ActionDoctor\Prodotto::permesso()));
}
register_activation_hook(__FILE__,'kat3x_action_doctor_attiva');
register_uninstall_hook(__FILE__,'kat3x_action_doctor_elimina');
add_action('init',static function ():void { (new \Kat3x\ActionDoctor\Scheletro\Testo('kat3x-action-doctor'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\ActionDoctor\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-action-doctor'))) {
        wp_register_ability_category('kat3x-action-doctor',['label'=>'Kat3x Action Doctor','description'=>__('Read-only local diagnostic observations.','kat3x-action-doctor')]);
    }
});
add_action('wp_abilities_api_init','kat3x_action_doctor_abilities');
// WordPress validation errors must not echo rejected free-form arguments.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&str_starts_with($name,'kat3x-action-doctor/read-')) {
        return new \WP_Error('richiesta_rifiutata',\Kat3x\ActionDoctor\Prodotto::messaggio('richiesta_rifiutata'));
    }
    return $validity;
},PHP_INT_MAX,3);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
