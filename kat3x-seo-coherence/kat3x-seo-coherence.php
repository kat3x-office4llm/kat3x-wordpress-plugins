<?php
/**
 * Plugin Name: Kat3x SEO Coherence
 * Description: Reads what your pages publish for search engines and assistants, and reports contradictions to the administrator. Changes nothing.
 * Version: 0.1.4
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Text Domain: kat3x-seo-coherence
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) { exit; }
$kat3xRoot=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
foreach (['Canonico','Fabbrica'] as $kat3xModule) {
    if (!class_exists('Kat3x\\SeoCoherence\\Scheletro\\'.$kat3xModule,false)) { require_once $kat3xRoot.'/src/'.$kat3xModule.'.php'; }
}
$kat3xCarta=\Kat3x\SeoCoherence\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json');
foreach ($kat3xCarta['skeleton']['modules'] as $kat3xModule) {
    if (!class_exists($kat3xModule['class'],false)) { require_once $kat3xRoot.'/'.substr($kat3xModule['path'],10); }
}
require_once __DIR__.'/dominio/Prodotto.php';
require_once __DIR__.'/admin/Pagina.php';
function kat3x_seo_coherence_carta(): array { return \Kat3x\SeoCoherence\Scheletro\Fabbrica::leggi(__DIR__.'/fabbrica.json'); }
function kat3x_seo_coherence_controllo(): array
{
    global $wp_filter;
    $root=is_dir(__DIR__.'/scheletro/src')?__DIR__.'/scheletro':dirname(__DIR__,2).'/scheletro';
    return \Kat3x\SeoCoherence\Scheletro\Fabbrica::caricamento(kat3x_seo_coherence_carta(),$root,is_array($wp_filter)?$wp_filter:[]);
}
function kat3x_seo_coherence_attiva(bool $network_wide=false): void
{
    if (!kat3x_seo_coherence_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
    (new \Kat3x\SeoCoherence\Scheletro\Nodo(kat3x_seo_coherence_carta()))->attiva($network_wide);
}
function kat3x_seo_coherence_elimina(): void
{
    (new \Kat3x\SeoCoherence\Scheletro\Nodo(kat3x_seo_coherence_carta()))->disinstalla();
    delete_option('kat3x_seo_coherence_lettura');
}
function kat3x_seo_coherence_permesso(string $tipo, string $capability): \Closure
{
    return match ($tipo) {
        'pubblico' => static fn():bool=>true,
        'cliente' => static fn():bool=>is_user_logged_in(),
        default => static fn():bool=>current_user_can($capability),
    };
}
function kat3x_seo_coherence_abilities(): array
{
    if (!kat3x_seo_coherence_controllo()['ok']) { return ['status'=>'load_check_failed','registered'=>[]]; }
    $c=kat3x_seo_coherence_carta();
    $out=[\Kat3x\SeoCoherence\Scheletro\Abilities::registra((new \Kat3x\SeoCoherence\Scheletro\Nodo($c))->definizioni(),static fn():bool=>current_user_can('manage_options'),$c)];
    // name => [class, permission, capability]: one permission per ability; a write is never anonymous.
    $permessi=['kat3x-seo-coherence/report-read'=>['lettura','solo_amministratore','manage_options'],'kat3x-seo-coherence/sources-read'=>['lettura','solo_amministratore','manage_options']];
    $unavailable=static fn():\WP_Error=>new \WP_Error('operation_unavailable','operation_unavailable');
    foreach ($c['abilities'] as $a) {
        if (in_array($a['name'],$c['node']['abilities_del_nodo'],true) || !isset($permessi[$a['name']])) { continue; }
        [$classe,$tipo,$capability]=$permessi[$a['name']];
        $d=['name'=>$a['name'],'mcp_public'=>$a['mcp_public'],'label'=>(string)(\Kat3x\SeoCoherence\Prodotto::voce($a['name'])['title'])(),
            'description'=>(string)(\Kat3x\SeoCoherence\Prodotto::voce($a['name'])['description'])(),'input_schema'=>\Kat3x\SeoCoherence\Prodotto::voce($a['name'])['input_schema'],'output_schema'=>\Kat3x\SeoCoherence\Prodotto::voce($a['name'])['output_schema'],'category'=>'kat3x-seo-coherence'];
        if ($classe==='lettura') { $d+=['readonly'=>true,'read'=>static fn($input=null)=>\Kat3x\SeoCoherence\Prodotto::leggi($a['name'],$input)]; }
        else { $d+=['class'=>$classe,'readonly'=>false,'operations'=>$a['operations'],'annotations'=>$a['annotations'],'capability'=>$capability,'esegui'=>$unavailable]; }
        $out[]=\Kat3x\SeoCoherence\Scheletro\Abilities::registra([$d],kat3x_seo_coherence_permesso($tipo,$capability),$c);
    }
    return $out;
}
register_activation_hook(__FILE__,'kat3x_seo_coherence_attiva');
register_uninstall_hook(__FILE__,'kat3x_seo_coherence_elimina');
add_action('init',static function ():void { (new \Kat3x\SeoCoherence\Scheletro\Testo('kat3x-seo-coherence'))->carica(__FILE__); });
add_action('admin_menu',[\Kat3x\SeoCoherence\Admin\Pagina::class,'menu']);
add_action('wp_abilities_api_categories_init',static function ():void {
    if (function_exists('wp_register_ability_category')&&(!function_exists('wp_has_ability_category')||!wp_has_ability_category('kat3x-seo-coherence'))) {
        wp_register_ability_category('kat3x-seo-coherence',['label'=>'Kat3x SEO Coherence','description'=>__('Read-only coherence checks of what the site publishes.','kat3x-seo-coherence')]);
    }
});
add_action('wp_abilities_api_init','kat3x_seo_coherence_abilities');
unset($kat3xRoot,$kat3xModule,$kat3xCarta);
