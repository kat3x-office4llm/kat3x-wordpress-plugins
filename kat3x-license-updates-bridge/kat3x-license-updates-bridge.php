<?php
/**
 * Plugin Name: Kat3x License Updates Bridge
 * Description: Private views of your own rights, downloads and updates from authorized local sources.
 * Version: 0.1.2
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-license-updates-bridge
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\LicenseUpdatesBridge\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\LicenseUpdatesBridge\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Impostazioni','MotoreDiritti','MotoreWooCommerce','Registro','Ciclo','Release','Prodotto'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_license_updates_bridge_carta(): array { return \Kat3x\LicenseUpdatesBridge\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_license_updates_bridge_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\LicenseUpdatesBridge\Scheletro\Fabbrica::caricamento(kat3x_license_updates_bridge_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_license_updates_bridge_attiva(bool $network_wide=false): void
{
    if (!kat3x_license_updates_bridge_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\LicenseUpdatesBridge\Scheletro\Nodo(kat3x_license_updates_bridge_carta()))->attiva($network_wide);
    \Kat3x\LicenseUpdatesBridge\Registro::installa();
    if (!wp_next_scheduled(\Kat3x\LicenseUpdatesBridge\Registro::EVENTO_CRON)) { wp_schedule_event(time()+3600,'daily',\Kat3x\LicenseUpdatesBridge\Registro::EVENTO_CRON); }
}
function kat3x_license_updates_bridge_disattiva(): void { wp_clear_scheduled_hook(\Kat3x\LicenseUpdatesBridge\Registro::EVENTO_CRON); }
function kat3x_license_updates_bridge_elimina(): void
{
    (new \Kat3x\LicenseUpdatesBridge\Scheletro\Nodo(kat3x_license_updates_bridge_carta()))->disinstalla();
    \Kat3x\LicenseUpdatesBridge\Registro::disinstalla();
}
function kat3x_license_updates_bridge_abilities(): array
{
    if (!kat3x_license_updates_bridge_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_license_updates_bridge_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    // Names and publicity come from the card; texts and schemas come only from the generated contract.
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $lettura=substr($a['name'],strlen('kat3x-license-updates-bridge/'));
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],
            'category'=>'kat3x-license-updates-bridge',
            'read'=>static fn($input=[])=>(new \Kat3x\LicenseUpdatesBridge\Prodotto())->esegui($lettura,$input)];
    }
    return \Kat3x\LicenseUpdatesBridge\Prodotto::registraLetture($c,\Kat3x\LicenseUpdatesBridge\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():array=>\Kat3x\LicenseUpdatesBridge\Scheletro\Abilities::registra((new \Kat3x\LicenseUpdatesBridge\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_license_updates_bridge_attiva');
register_deactivation_hook(__FILE__,'kat3x_license_updates_bridge_disattiva');
register_uninstall_hook(__FILE__,'kat3x_license_updates_bridge_elimina');
add_action('init',static function ():void { (new \Kat3x\LicenseUpdatesBridge\Scheletro\Testo('kat3x-license-updates-bridge'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\LicenseUpdatesBridge\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-license-updates-bridge'))) {
        wp_register_ability_category('kat3x-license-updates-bridge',['label'=>'Kat3x License Updates Bridge','description'=>__('Private reads of your own licenses, downloads and updates.','kat3x-license-updates-bridge')]);
    }
});
add_action('wp_abilities_api_init','kat3x_license_updates_bridge_abilities');
\Kat3x\LicenseUpdatesBridge\Ciclo::aggancia();
\Kat3x\LicenseUpdatesBridge\Prodotto::aggancia();
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
