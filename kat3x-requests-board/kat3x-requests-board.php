<?php
/**
 * Plugin Name: Kat3x Requests Board
 * Description: Public board of moderated plugin requests for the store: search, read, compare and own requests; new requests stay off.
 * Version: 0.1.1
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-requests-board
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\RequestsBoard\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\RequestsBoard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
foreach (['Prodotto','Registro','Confronto','Spente','Letture'] as $kat3xModule) {
    require_once __DIR__.'/dominio/'.$kat3xModule.'.php';
}
require_once __DIR__.'/admin/Pagina.php';
function kat3x_requests_board_carta(): array { return \Kat3x\RequestsBoard\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_requests_board_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\RequestsBoard\Scheletro\Fabbrica::caricamento(kat3x_requests_board_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_requests_board_attiva(bool $network_wide=false): void
{
    if (!kat3x_requests_board_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\RequestsBoard\Scheletro\Nodo(kat3x_requests_board_carta()))->attiva($network_wide);
}
function kat3x_requests_board_elimina(): void
{
    (new \Kat3x\RequestsBoard\Scheletro\Nodo(kat3x_requests_board_carta()))->disinstalla();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- the plugin's own declared table, removed on uninstall.
    $GLOBALS['wpdb']->query($GLOBALS['wpdb']->prepare('DROP TABLE IF EXISTS %i', $GLOBALS['wpdb']->prefix.'kat3x_requests_board_richieste'));
}
// Name and publicity come from the card; title, description and the two schemas only from the generated contract
// (dominio/abilities.generato.php); the permission of each function from Prodotto::permessi(). The skeleton compares card,
// definitions and contract; Prodotto::registraLetture registers all or nothing.
function kat3x_requests_board_abilities(): array
{
    if (!kat3x_requests_board_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_requests_board_carta();
    $nodeNames=array_merge($c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']);
    $definitions=[];
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$nodeNames,true)) { continue; }
        $op=substr($a['name'],strlen(\Kat3x\RequestsBoard\Prodotto::SLUG.'/'));
        $read=match ($op) {
            'requests-search'=>static fn($input=[])=>\Kat3x\RequestsBoard\Letture::cerca($input),
            'requests-get'=>static fn($input=[])=>\Kat3x\RequestsBoard\Letture::leggi($input),
            'requests-match'=>static fn($input=[])=>\Kat3x\RequestsBoard\Letture::confronta($input),
            'requests-own'=>static fn($input=[])=>\Kat3x\RequestsBoard\Letture::proprie($input),
            'requests-submit'=>static fn($input=[])=>\Kat3x\RequestsBoard\Spente::invio($input),
            default=>static fn($input=[])=>\Kat3x\RequestsBoard\Spente::bozza($input),
        };
        if (($a['class']??'lettura')==='scrittura_privata') {
            // The private write as the card declares it (class, operations, annotations); it answers NOT_ENABLED and writes nothing.
            $definitions[]=['name'=>$a['name'],'class'=>'scrittura_privata','readonly'=>false,'mcp_public'=>false,'operations'=>$a['operations'],
                'annotations'=>$a['annotations'],'capability'=>\Kat3x\RequestsBoard\Prodotto::permessi()[$a['name']][1],'category'=>'kat3x-requests-board','esegui'=>$read];
            continue;
        }
        $definitions[]=['name'=>$a['name'],'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-requests-board','read'=>$read];
    }
    return \Kat3x\RequestsBoard\Prodotto::registraLetture($c,\Kat3x\RequestsBoard\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():array=>\Kat3x\RequestsBoard\Scheletro\Abilities::registra((new \Kat3x\RequestsBoard\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')));
}
register_activation_hook(__FILE__,'kat3x_requests_board_attiva');
register_uninstall_hook(__FILE__,'kat3x_requests_board_elimina');
add_action('init',static function ():void { (new \Kat3x\RequestsBoard\Scheletro\Testo('kat3x-requests-board'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\RequestsBoard\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-requests-board'))) {
        wp_register_ability_category('kat3x-requests-board',['label'=>'Kat3x Requests Board','description'=>__('Public board of moderated plugin requests of the store.','kat3x-requests-board')]);
    }
});
add_action('wp_abilities_api_init','kat3x_requests_board_abilities');
// WordPress validation errors of the domain functions must not echo the refused free-form arguments.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&isset(\Kat3x\RequestsBoard\Prodotto::permessi()[$name])) {
        return new \WP_Error('input_invalid',__('The request has a field or a value that is not accepted.','kat3x-requests-board'));
    }
    return $validity;
},PHP_INT_MAX,3);
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
