<?php
/**
 * Plugin Name: Kat3x Localization Requests
 * Description: Reads the published language registry, finds existing translations of products and guides, and shows the state of your own requests.
 * Version: 0.1.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-localization-requests
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\LocalizationRequests\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\LocalizationRequests\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Busta','Fonti','Registro','Lingue','Trova','Prepara','Richiesta','Proprie','Varianti','Registrazione'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_localization_requests_carta(): array
{
    static $c=null;
    return $c ??= \Kat3x\LocalizationRequests\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
}
function kat3x_localization_requests_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\LocalizationRequests\Scheletro\Fabbrica::caricamento(kat3x_localization_requests_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_localization_requests_attiva(bool $network_wide=false): void
{
    if (!kat3x_localization_requests_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\LocalizationRequests\Scheletro\Nodo(kat3x_localization_requests_carta()))->attiva($network_wide);
}
function kat3x_localization_requests_elimina(): void
{
    (new \Kat3x\LocalizationRequests\Scheletro\Nodo(kat3x_localization_requests_carta()))->disinstalla();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- the plugin's own declared table, removed on uninstall.
    $GLOBALS['wpdb']->query($GLOBALS['wpdb']->prepare('DROP TABLE IF EXISTS %i', $GLOBALS['wpdb']->prefix.'kat3x_localization_requests_richieste'));
}
/**
 * The permission of each domain ability, as the study of S13 assigns it (PARTE_DA_COSTRUIRE par. 1a, decision of the Senior):
 * the language list and the search of public material are public; the preview and the own requests need a signed-in
 * customer (the right of S08 and the requester are checked in the domain). The request is a write of the customer in the
 * study; skeleton 0.3.0 has no customer write class, so it registers for shop administrators only, NARROWER than the
 * study, and answers NOT_ENABLED (DF-S13-01). Never wider than the study.
 */
function kat3x_localization_requests_permessi(): array
{
    return ['kat3x-localization-requests/languages-list'=>'pubblico','kat3x-localization-requests/localization-find'=>'pubblico',
        'kat3x-localization-requests/localization-request-prepare'=>'cliente','kat3x-localization-requests/localization-request'=>'solo_amministratore',
        'kat3x-localization-requests/localization-own'=>'cliente'];
}
/**
 * The abilities. Node status and key keep the permission of the starter. The five domain abilities register from the
 * generated contract (dominio/abilities.generato.php), all or nothing, one call per permission (Registrazione). Title,
 * description and the two schemas come only from the contract; here only names, publicity, class and callbacks.
 */
function kat3x_localization_requests_abilities(): array
{
    if (!kat3x_localization_requests_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_localization_requests_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $d=['name'=>$a['name'],'mcp_public'=>$a['mcp_public'],'category'=>\Kat3x\LocalizationRequests\Prodotto::SLUG];
        $fn=match (substr($a['name'],strlen(\Kat3x\LocalizationRequests\Prodotto::SLUG.'/'))) {
            'languages-list'=>static fn($input=[])=>\Kat3x\LocalizationRequests\Lingue::elenca($input),
            'localization-find'=>static fn($input=[])=>\Kat3x\LocalizationRequests\Trova::cerca($input),
            'localization-request-prepare'=>static fn($input=[])=>\Kat3x\LocalizationRequests\Prepara::anteprima($input),
            'localization-request'=>static fn($input=[])=>\Kat3x\LocalizationRequests\Richiesta::invia($input),
            default=>static fn($input=[])=>\Kat3x\LocalizationRequests\Proprie::leggi($input),
        };
        if (($a['class'] ?? 'lettura')==='lettura') { $d+=['readonly'=>true,'read'=>$fn]; }
        else { $d+=['class'=>$a['class'],'readonly'=>false,'operations'=>$a['operations'],'annotations'=>$a['annotations'],'capability'=>'manage_options','esegui'=>$fn]; }
        $definitions[]=$d;
    }
    return \Kat3x\LocalizationRequests\Registrazione::registra($c,\Kat3x\LocalizationRequests\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,kat3x_localization_requests_permessi(),
        static fn():array=>\Kat3x\LocalizationRequests\Scheletro\Abilities::registra((new \Kat3x\LocalizationRequests\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_localization_requests_attiva');
register_uninstall_hook(__FILE__,'kat3x_localization_requests_elimina');
add_action('init',static function ():void { (new \Kat3x\LocalizationRequests\Scheletro\Testo('kat3x-localization-requests'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\LocalizationRequests\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-localization-requests'))) {
        wp_register_ability_category('kat3x-localization-requests',['label'=>'Kat3x Localization Requests','description'=>__('Supported languages, existing translations and the state of your own language requests.','kat3x-localization-requests')]);
    }
});
add_action('wp_abilities_api_init','kat3x_localization_requests_abilities');
// A refused input is answered with a fixed code and text: the rejected fields are never echoed.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&array_key_exists($name,kat3x_localization_requests_permessi())) {
        return new \WP_Error('validation_failed',__('The request was refused: a field is missing, unknown or malformed.','kat3x-localization-requests'));
    }
    return $validity;
},PHP_INT_MAX,3);
// The public language variants for S02 (hreflang and llms.txt): data, not an ability.
add_filter('kat3x_localization_requests_varianti_pubbliche',[\Kat3x\LocalizationRequests\Varianti::class,'filtro']);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
