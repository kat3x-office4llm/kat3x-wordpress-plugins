<?php
/**
 * Plugin Name: Kat3x Guides Knowledge
 * Description: Public guides of each plugin release, with sources and limits, readable as pages, search and four read-only queries.
 * Version: 0.1.2
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: kat3x-guides-knowledge
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\GuidesKnowledge\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\GuidesKnowledge\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
require_once __DIR__.'/dominio/Prodotto.php';
require_once __DIR__.'/dominio/Lingue.php';
require_once __DIR__.'/dominio/Archivio.php';
require_once __DIR__.'/dominio/Pacchetto.php';
require_once __DIR__.'/dominio/Guide.php';
require_once __DIR__.'/dominio/Gestione.php';
require_once __DIR__.'/admin/Pagina.php';
function kat3x_guides_knowledge_carta(): array { return \Kat3x\GuidesKnowledge\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_guides_knowledge_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\GuidesKnowledge\Scheletro\Fabbrica::caricamento(kat3x_guides_knowledge_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_guides_knowledge_attiva(bool $network_wide=false): void
{
    if (!kat3x_guides_knowledge_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\GuidesKnowledge\Scheletro\Nodo(kat3x_guides_knowledge_carta()))->attiva($network_wide);
}
function kat3x_guides_knowledge_elimina(): void
{
    (new \Kat3x\GuidesKnowledge\Scheletro\Nodo(kat3x_guides_knowledge_carta()))->disinstalla();
    \Kat3x\GuidesKnowledge\Archivio::elimina();
    \Kat3x\GuidesKnowledge\Lingue::elimina();
}
// The domain reads are the card's abilities without the node's, in card order.
function kat3x_guides_knowledge_letture(): array
{
    $c=kat3x_guides_knowledge_carta();
    return array_values(array_diff(array_column($c['abilities'],'name'),$c['node']['abilities_del_nodo'],$c['node']['abilities_firmate']));
}
function kat3x_guides_knowledge_abilities(): array
{
    if (!kat3x_guides_knowledge_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_guides_knowledge_carta();
    // Name and publicity from the card; title, description and both schemas only from the generated contract.
    $definitions=[];
    foreach (kat3x_guides_knowledge_letture() as $name) {
        $a=array_values(array_filter($c['abilities'],static fn($x)=>$x['name']===$name))[0];
        $op=\Kat3x\GuidesKnowledge\Guide::LETTURE[substr($name,strlen(\Kat3x\GuidesKnowledge\Prodotto::SLUG.'/'))]??null;
        if ($op===null) { return ['status'=>'card_mismatch','point'=>$name,'registered'=>[],'already_registered'=>[],'contract'=>'present']; }
        $definitions[]=['name'=>$name,'readonly'=>true,'mcp_public'=>$a['mcp_public'],'category'=>'kat3x-guides-knowledge',
            'read'=>static fn($input=[])=>(new \Kat3x\GuidesKnowledge\Guide())->esegui($op,$input)];
    }
    // First the node with the starter permission, then the four public reads (limited by the domain to the published
    // corpus); the skeleton compares card and contract before registering. All or nothing: Prodotto::registra.
    return \Kat3x\GuidesKnowledge\Prodotto::registra($c,\Kat3x\GuidesKnowledge\Scheletro\Abilities::leggiContratto(__DIR__),$definitions,
        static fn():array=>\Kat3x\GuidesKnowledge\Scheletro\Abilities::registra((new \Kat3x\GuidesKnowledge\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_woocommerce')),
        static fn():array=>\Kat3x\GuidesKnowledge\Scheletro\Abilities::registra($definitions,static fn():bool=>\Kat3x\GuidesKnowledge\Prodotto::permessoPubblico(),$c,\Kat3x\GuidesKnowledge\Scheletro\Abilities::leggiContratto(__DIR__)));
}
function kat3x_guides_knowledge_pagina_pubblica(): void
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only page: three fields, each read by name and sanitized.
    $guide=isset($_GET['kat3x_guide'])&&is_string($_GET['kat3x_guide'])?sanitize_text_field(wp_unslash($_GET['kat3x_guide'])):null; $lang=isset($_GET['kat3x_lang'])&&is_string($_GET['kat3x_lang'])?sanitize_key(wp_unslash($_GET['kat3x_lang'])):'en'; $release=isset($_GET['kat3x_release'])&&is_string($_GET['kat3x_release'])?sanitize_text_field(wp_unslash($_GET['kat3x_release'])):null;
    if ($guide===null) { return; }
    nocache_headers();
    // Escaped inside paginaHtml, field by field.
    echo \Kat3x\GuidesKnowledge\Guide::paginaHtml($guide,$lang,$release); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}
register_activation_hook(__FILE__,'kat3x_guides_knowledge_attiva');
register_uninstall_hook(__FILE__,'kat3x_guides_knowledge_elimina');
add_action('init',static function ():void { (new \Kat3x\GuidesKnowledge\Scheletro\Testo('kat3x-guides-knowledge'))->carica(__FILE__); });
add_action('init',static function ():void {
    add_shortcode('kat3x_guide',static function ($atts):string {
        $a=shortcode_atts(['document'=>'','lang'=>'en','release'=>''],is_array($atts)?$atts:[]);
        return \Kat3x\GuidesKnowledge\Guide::corpoHtml((string)$a['document'],(string)$a['lang'],$a['release']===''?null:(string)$a['release']);
    });
    add_shortcode('kat3x_guides_search',static function ($atts):string {
        $a=shortcode_atts(['lang'=>'en'],is_array($atts)?$atts:[]);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only search form.
        $q=isset($_GET['kat3x_q'])&&is_string($_GET['kat3x_q'])?sanitize_text_field(wp_unslash($_GET['kat3x_q'])):'';
        return \Kat3x\GuidesKnowledge\Guide::ricercaHtml($q,(string)$a['lang']);
    });
});
add_action('template_redirect','kat3x_guides_knowledge_pagina_pubblica');
add_action('admin_menu',[\Kat3x\GuidesKnowledge\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-guides-knowledge'))) {
        wp_register_ability_category('kat3x-guides-knowledge',['label'=>'Kat3x Guides Knowledge','description'=>__('Read the published guides of plugin releases.','kat3x-guides-knowledge')]);
    }
});
add_action('wp_abilities_api_init','kat3x_guides_knowledge_abilities');
// WordPress validation errors must not echo rejected free-form arguments.
add_filter('wp_ability_validate_input',static function ($validity,$input,$name) {
    if ((is_wp_error($validity)||$validity===false)&&is_string($name)&&in_array($name,kat3x_guides_knowledge_letture(),true)) {
        return new \WP_Error('validation_failed',\Kat3x\GuidesKnowledge\Prodotto::messaggio('richiesta_rifiutata'));
    }
    return $validity;
},PHP_INT_MAX,3);
if (defined('WP_CLI') && WP_CLI) {
    require_once __DIR__.'/dominio/Cli.php';
    \WP_CLI::add_command('kat3x-guides',\Kat3x\GuidesKnowledge\Cli::class);
}
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
