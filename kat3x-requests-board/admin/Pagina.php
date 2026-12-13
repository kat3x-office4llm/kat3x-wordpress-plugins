<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard\Admin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The store manager's page: what the board shows now and what is still off. Read only. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Requests Board','Kat3x Requests Board','manage_woocommerce','kat3x-requests-board',[self::class,'mostra']);
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-requests-board')); }
        $reg=\Kat3x\RequestsBoard\Registro::leggi();
        $pubbliche=count(array_filter($reg['richieste'],[\Kat3x\RequestsBoard\Registro::class,'pubblica']));
        echo '<div class="wrap"><h1>'.esc_html__('Kat3x Requests Board','kat3x-requests-board').'</h1>';
        echo '<p>'.esc_html__('Visitors can search and read the published requests. Logged-in customers can compare a need with your catalogue and see their own requests.','kat3x-requests-board').'</p>';
        if (!$reg['letto']) {
            echo '<p>'.esc_html__('No list of requests is given to this plugin yet, so the board is empty.','kat3x-requests-board').'</p>';
        } else {
            echo '<p>'.esc_html(sprintf(
                /* translators: 1: number of requests in the list, 2: number of published requests */
                __('Requests in the list: %1$d. Published: %2$d.','kat3x-requests-board'),count($reg['richieste']),$pubbliche)).'</p>';
        }
        echo '<p>'.esc_html__('Sending new requests and preparing answers for forums are off in this release.','kat3x-requests-board').'</p>';
        echo '</div>';
    }
}
