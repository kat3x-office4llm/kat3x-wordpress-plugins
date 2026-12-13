<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The page for the shop manager: what the plugin offers and which inputs of the other store parts are connected. Read only. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Store Onboarding','Kat3x Store Onboarding','manage_woocommerce','kat3x-store-onboarding',[self::class,'mostra']);
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-store-onboarding')); }
        $sessione=\Kat3x\StoreOnboarding\Fonti::sessione()!==null;
        [$client]=\Kat3x\StoreOnboarding\Fonti::client();
        $guida=\Kat3x\StoreOnboarding\Fonti::guidaStatica();
        echo '<div class="wrap"><h1>'.esc_html('Kat3x Store Onboarding').'</h1>';
        echo '<p>'.esc_html__('This plugin gives new customers the connection steps, a check of their own store session and a guided first task with the Guard, with a check of the receipt they bring.','kat3x-store-onboarding').'</p>';
        echo '<ul>';
        echo '<li>'.esc_html($sessione ? __('Store session details: connected.','kat3x-store-onboarding') : __('Store session details: not connected. The session check answers that it is not available.','kat3x-store-onboarding')).'</li>';
        /* translators: %d: number of chat apps in the list provided by the store. */
        echo '<li>'.esc_html(sprintf(_n('Known chat apps: %d.','Known chat apps: %d.',count($client),'kat3x-store-onboarding'),count($client))).'</li>';
        echo '<li>'.esc_html($guida!==null ? __('Static onboarding guide: connected.','kat3x-store-onboarding') : __('Static onboarding guide: not connected.','kat3x-store-onboarding')).'</li>';
        echo '</ul>';
        echo '<p>'.esc_html__('Nothing is installed on the customer site, no password or key is asked for, and no receipt is kept.','kat3x-store-onboarding').'</p></div>';
    }
}
