<?php
declare(strict_types=1);
namespace Kat3x\ActionDoctor\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\ActionDoctor\Prodotto;
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce',__('Kat3x Action Doctor','kat3x-action-doctor'),__('Action Doctor','kat3x-action-doctor'),
            'manage_woocommerce','kat3x-action-doctor',[self::class,'mostra']);
    }
    public static function richiedi(mixed $input,string $nonce): array|\WP_Error
    {
        if (!current_user_can('manage_woocommerce')) { return new \WP_Error('permission_denied',Prodotto::messaggio('permission_denied')); }
        if (!wp_verify_nonce($nonce,'kat3x_action_doctor_read')) { return new \WP_Error('richiesta_rifiutata',Prodotto::messaggio('richiesta_rifiutata')); }
        return (new Prodotto())->esegui('dossier',$input);
    }
    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html(Prodotto::messaggio('permission_denied'))); }
        echo '<div class="wrap"><h1>'.esc_html__('Kat3x Action Doctor','kat3x-action-doctor').'</h1><p>'.
            esc_html__('Manual read-only observations. No resend or repair. Email channel: none supported in 0.1. Single site only.','kat3x-action-doctor').'</p>';
        $method=isset($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'GET';
        if ($method==='POST') {
            if (!isset($_POST['_wpnonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])),'kat3x_action_doctor_read')) { $result=new \WP_Error('richiesta_rifiutata',Prodotto::messaggio('richiesta_rifiutata')); }
            else { $result=self::richiedi([],sanitize_text_field(wp_unslash($_POST['_wpnonce']))); }
            echo '<pre>'.esc_html(is_wp_error($result)?$result->get_error_message():(string)wp_json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre>';
        }
        echo '<form method="post">';wp_nonce_field('kat3x_action_doctor_read','_wpnonce',false);
        submit_button(__('Read local dossier','kat3x-action-doctor'));echo '</form><p>'.
            esc_html__('A signature covers declared observations, not causes, recipient delivery or hosting health. Source times can differ. No report is saved.','kat3x-action-doctor').'</p></div>';
    }
}
