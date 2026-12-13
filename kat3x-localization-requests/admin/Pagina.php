<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The page for the shop manager: what the plugin offers and which inputs of the other store parts are connected. Read only. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Localization Requests','Kat3x Localization Requests','manage_woocommerce','kat3x-localization-requests',[self::class,'mostra']);
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-localization-requests')); }
        $registro=\Kat3x\LocalizationRequests\Registro::leggi();
        $catalogo=\Kat3x\LocalizationRequests\Fonti::catalogo()!==null;
        $archivio=\Kat3x\LocalizationRequests\Fonti::archivio()!==null;
        echo '<div class="wrap"><h1>'.esc_html('Kat3x Localization Requests').'</h1>';
        echo '<p>'.esc_html__('This plugin tells your customers in which languages your plugins and guides can be read, whether a checked translation already exists, and how their own language requests are going.','kat3x-localization-requests').'</p>';
        echo '<ul>';
        if ($registro['stato']==='ok') {
            /* translators: %d: number of languages in the language list. */
            echo '<li>'.esc_html(sprintf(_n('Language list: connected, %d language.','Language list: connected, %d languages.',count($registro['voci']),'kat3x-localization-requests'),count($registro['voci']))).'</li>';
        } elseif ($registro['stato']==='assente') {
            echo '<li>'.esc_html__('Language list: not connected. The list of languages is empty.','kat3x-localization-requests').'</li>';
        } else {
            echo '<li>'.esc_html__('Language list: received but malformed. Nothing can be checked until it is fixed.','kat3x-localization-requests').'</li>';
        }
        echo '<li>'.esc_html($catalogo ? __('Catalogue of products and guides: connected.','kat3x-localization-requests') : __('Catalogue of products and guides: not connected.','kat3x-localization-requests')).'</li>';
        echo '<li>'.esc_html($archivio ? __('Checked translations: connected.','kat3x-localization-requests') : __('Checked translations: not connected.','kat3x-localization-requests')).'</li>';
        echo '</ul>';
        echo '<p>'.esc_html__('Sending a new language request is not enabled in this version. Nothing is translated here and no file is delivered from this page.','kat3x-localization-requests').'</p></div>';
    }
}
