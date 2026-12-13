<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\GuidesKnowledge\{Archivio,Gestione,Prodotto};

/** Store owners approve and publish guide packages here. Every change needs the capability and a nonce. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce',__('Kat3x Guides Knowledge','kat3x-guides-knowledge'),__('Plugin guides','kat3x-guides-knowledge'),
            'manage_woocommerce','kat3x-guides-knowledge',[self::class,'mostra']);
    }

    public static function richiedi(string $azione, mixed $input, string $nonce): array
    {
        if (!Prodotto::permesso()) { return ['esito'=>'NEGATO','motivo'=>'permission_denied']; }
        if (!wp_verify_nonce($nonce,'kat3x_guides_knowledge_gestione') || !is_array($input)) { return ['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata']; }
        $pid=is_string($input['product_id']??null)?$input['product_id']:''; $rel=is_string($input['release']??null)?$input['release']:'';
        return match ($azione) {
            'approva'=>Gestione::approva($pid,$rel,is_string($input['ruolo']??null)?$input['ruolo']:''),
            'attiva'=>Gestione::attiva($pid,$rel),
            default=>['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata'],
        };
    }

    public static function mostra(): void
    {
        if (!Prodotto::permesso()) { wp_die(esc_html(Prodotto::messaggio('permission_denied'))); }
        echo '<div class="wrap"><h1>'.esc_html__('Plugin guides','kat3x-guides-knowledge').'</h1><p>'.
            esc_html__('Each plugin release comes with its guides. Here you approve a guide package after reading it, then publish it. Visitors only see published guides.','kat3x-guides-knowledge').'</p>';
        $method=isset($_SERVER['REQUEST_METHOD'])?sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'])):'get';
        if ($method==='post') {
            // The nonce first; then only the fields the form sends, each by name. A refused nonce gives the refusal of richiedi().
            if (!isset($_POST['_wpnonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])),'kat3x_guides_knowledge_gestione')) { $r=self::richiedi('',[],''); }
            else { $r=self::richiedi(isset($_POST['azione'])&&is_string($_POST['azione'])?sanitize_key(wp_unslash($_POST['azione'])):'',
                ['product_id'=>isset($_POST['product_id'])&&is_string($_POST['product_id'])?sanitize_text_field(wp_unslash($_POST['product_id'])):'','release'=>isset($_POST['release'])&&is_string($_POST['release'])?sanitize_text_field(wp_unslash($_POST['release'])):'','ruolo'=>isset($_POST['ruolo'])&&is_string($_POST['ruolo'])?sanitize_key(wp_unslash($_POST['ruolo'])):''],
                sanitize_text_field(wp_unslash($_POST['_wpnonce']))); }
            echo '<p><strong>'.esc_html((string)$r['esito']).'</strong> '.esc_html((string)($r['motivo']??'')).'</p>';
        }
        $s=Archivio::leggi();
        echo '<table class="widefat"><thead><tr><th>'.esc_html__('Plugin','kat3x-guides-knowledge').'</th><th>'.esc_html__('Release','kat3x-guides-knowledge').'</th><th>'.
            esc_html__('State','kat3x-guides-knowledge').'</th><th>'.esc_html__('Approved','kat3x-guides-knowledge').'</th><th></th></tr></thead><tbody>';
        foreach ($s['prodotti'] as $pid=>$p) {
            foreach ($p['releases'] as $rel=>$r) {
                echo '<tr><td>'.esc_html((string)$pid).'</td><td>'.esc_html((string)$rel).'</td><td>'.esc_html($r['stato']).'</td><td>'.esc_html((string)($r['approvazione']['approval_ref']??'-')).'</td><td>';
                foreach (['approva'=>__('Approve','kat3x-guides-knowledge'),'attiva'=>__('Publish','kat3x-guides-knowledge')] as $azione=>$label) {
                    echo '<form method="post" style="display:inline">';
                    wp_nonce_field('kat3x_guides_knowledge_gestione','_wpnonce',false);
                    echo '<input type="hidden" name="azione" value="'.esc_attr($azione).'"><input type="hidden" name="product_id" value="'.esc_attr((string)$pid).'"><input type="hidden" name="release" value="'.esc_attr((string)$rel).'">';
                    if ($azione==='approva') { echo '<input type="text" name="ruolo" value="editor_guide" size="12">'; }
                    submit_button($label,'secondary','submit',false);
                    echo '</form> ';
                }
                echo '</td></tr>';
            }
        }
        echo '</tbody></table><p>'.esc_html__('Guide packages are loaded with WP-CLI: wp kat3x-guides carica <file>. A package is published only after approval and after the release is qualified.','kat3x-guides-knowledge').'</p></div>';
    }
}
