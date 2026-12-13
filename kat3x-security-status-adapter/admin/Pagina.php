<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The page for the site administrator: what the plugin reads and which inputs are connected. Read only: it changes nothing. */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Security Status Adapter','Kat3x Security Status Adapter',\Kat3x\SecurityStatusAdapter\Registrazione::CAPABILITY,'kat3x-security-status-adapter',[self::class,'mostra']);
    }

    public static function mostra(): void
    {
        if (!current_user_can(\Kat3x\SecurityStatusAdapter\Registrazione::CAPABILITY)) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-security-status-adapter')); }
        $s=\Kat3x\SecurityStatusAdapter\Salute::leggi([]);
        $sorgente=$s['stato']!=='NON_VERIFICABILE' || ($s['observed_at'] ?? null)!==null;
        $profilo=\Kat3x\SecurityStatusAdapter\Fonti::profilo()!==null;
        echo '<div class="wrap"><h1>'.esc_html('Kat3x Security Status Adapter').'</h1>';
        echo '<p>'.esc_html__('This plugin shows the site administrator a short security status: whether the site is protected, how many alerts there were and which checks a person should do. It does not protect the site by itself and it never changes a setting.','kat3x-security-status-adapter').'</p>';
        echo '<ul>';
        echo '<li>'.esc_html($sorgente ? __('Security component state: connected.','kat3x-security-status-adapter') : __('Security component state: not connected. The status answers that it cannot be checked.','kat3x-security-status-adapter')).'</li>';
        echo '<li>'.esc_html($profilo ? __('Thresholds and time windows: connected.','kat3x-security-status-adapter') : __('Thresholds and time windows: not connected. The status answers that it cannot be checked.','kat3x-security-status-adapter')).'</li>';
        /* translators: %s: the current status code, from a closed list. */
        echo '<li>'.esc_html(sprintf(__('Current status: %s.','kat3x-security-status-adapter'),(string) $s['stato'])).'</li>';
        echo '</ul>';
        echo '<p>'.esc_html__('No address, user name or email is shown or kept, and no connection to another site is opened.','kat3x-security-status-adapter').'</p></div>';
    }
}
