<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\StoreCatalog\Proiezione;

/** Shop managers only (manage_woocommerce and nonce): receive a release, publish approved releases, restore, withdraw. */
final class Pagina
{
    public const NONCE = 'kat3x_store_catalog_gestione';

    public static function menu(): void
    {
        add_submenu_page('woocommerce',__('Kat3x Store Catalog','kat3x-store-catalog'),__('Store Catalog','kat3x-store-catalog'),
            'manage_woocommerce','kat3x-store-catalog',[self::class,'mostra']);
    }

    /** One action at a time; the shop's own data is never changed here. */
    public static function esegui(array $post,string $nonce): array
    {
        if (!current_user_can('manage_woocommerce')) { return ['esito'=>'RIFIUTATA','motivo'=>'permesso_negato']; }
        if (!wp_verify_nonce($nonce,self::NONCE)) { return ['esito'=>'RIFIUTATA','motivo'=>'richiesta_scaduta']; }
        $action=is_string($post['azione']??null)?$post['azione']:'';
        $text=static fn(string $k):string=>is_string($post[$k]??null)?$post[$k]:'';
        return match ($action) {
            'importa'=>Proiezione::importa($text('manifest'),trim($text('sha256')),$text('contenuti')),
            'promuovi'=>Proiezione::promuovi(),
            'ripristina'=>Proiezione::ripristina(),
            'ritira'=>Proiezione::ritira(trim($text('product_id'))),
            'lingua'=>Proiezione::caricaLingua($text('manifest'),trim($text('sha256'))),
            default=>['esito'=>'RIFIUTATA','motivo'=>'azione_sconosciuta'],
        };
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to open this page.','kat3x-store-catalog')); }
        echo '<div class="wrap"><h1>'.esc_html__('Kat3x Store Catalog','kat3x-store-catalog').'</h1><p>'.
            esc_html__('Shows which plugin solves which shop problem. Prices, stock and checkout stay in WooCommerce. A release appears only after the exit check and the release approval.','kat3x-store-catalog').'</p>';
        if (isset($_SERVER['REQUEST_METHOD']) && sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))==='POST') {
            if (isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])),self::NONCE)) {
                // Every field the form sends, read by name once the nonce is verified. Release data is JSON checked by sha256
                // and by a closed allowlist; it is never printed back. A cleaning that changes the manifest makes its sha256 differ.
                $post=['azione'=>isset($_POST['azione'])?sanitize_text_field(wp_unslash($_POST['azione'])):'',
                    'sha256'=>isset($_POST['sha256'])?sanitize_text_field(wp_unslash($_POST['sha256'])):'',
                    'product_id'=>isset($_POST['product_id'])?sanitize_text_field(wp_unslash($_POST['product_id'])):'',
                    'manifest'=>isset($_POST['manifest'])?sanitize_textarea_field(wp_unslash($_POST['manifest'])):'',
                    'contenuti'=>isset($_POST['contenuti'])?sanitize_textarea_field(wp_unslash($_POST['contenuti'])):''];
                $result=self::esegui($post,sanitize_text_field(wp_unslash($_POST['_wpnonce'])));
                echo '<p><strong>'.esc_html((string)($result['esito']??'')).'</strong> '.esc_html((string)($result['motivo']??'')).'</p>';
            }
        }
        $p=Proiezione::leggi();
        echo '<p>'.esc_html(sprintf(
            /* translators: 1: revision number, 2: number of plugins shown. */
            __('Catalog revision %1$d, plugins shown: %2$d.','kat3x-store-catalog'),(int)$p['revisione'],count($p['corrente']))).'</p>';
        echo '<form method="post">';wp_nonce_field(self::NONCE);
        echo '<p><label>'.esc_html__('Release file (s04 JSON)','kat3x-store-catalog').'<br><textarea name="manifest" rows="6" cols="80"></textarea></label></p>';
        echo '<p><label>'.esc_html__('SHA-256 of the release file','kat3x-store-catalog').' <input type="text" name="sha256" size="70"></label></p>';
        echo '<p><label>'.esc_html__('Texts and facts (JSON)','kat3x-store-catalog').'<br><textarea name="contenuti" rows="6" cols="80"></textarea></label></p>';
        echo '<p><label>'.esc_html__('Plugin to withdraw','kat3x-store-catalog').' <input type="text" name="product_id"></label></p>';
        echo '<p>';
        foreach (['importa'=>__('Receive release','kat3x-store-catalog'),'promuovi'=>__('Publish approved releases','kat3x-store-catalog'),
            'ripristina'=>__('Restore previous revision','kat3x-store-catalog'),'ritira'=>__('Withdraw plugin','kat3x-store-catalog'),
            'lingua'=>__('Load language package','kat3x-store-catalog')] as $value=>$label) {
            echo '<button type="submit" class="button" name="azione" value="'.esc_attr($value).'">'.esc_html($label).'</button> ';
        }
        echo '</p></form></div>';
    }
}
