<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo\Admin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The store manager's page: what the catalogue holds now, what is refused and why. Read only. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Store Demo','Kat3x Store Demo','manage_woocommerce','kat3x-store-demo',[self::class,'mostra']);
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-store-demo')); }
        $r=\Kat3x\StoreDemo\Letture::elenco([]);
        echo '<div class="wrap"><h1>'.esc_html__('Kat3x Store Demo','kat3x-store-demo').'</h1>';
        echo '<p>'.esc_html__('Visitors can see the demos listed here and read their approved snapshots. Live demo starts are off until you decide.','kat3x-store-demo').'</p>';
        echo '<p>'.esc_html(sprintf(
            /* translators: 1: number of listed demos, 2: number of refused catalogue entries */
            __('Demos listed: %1$d. Catalogue entries refused: %2$d.','kat3x-store-demo'),count($r['demos']),count($r['scartate']))).'</p>';
        if ($r['scartate']!==[]) {
            echo '<ul>';
            foreach ($r['scartate'] as $s) {
                echo '<li>'.esc_html(($s['demo_ref']??'?').': '.$s['motivo']).'</li>';
            }
            echo '</ul>';
        }
        echo '</div>';
    }
}
