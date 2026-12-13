<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Kat3x\LicenseUpdatesBridge\Impostazioni;
use Kat3x\LicenseUpdatesBridge\Release;

final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce', __('Kat3x License Updates Bridge', 'kat3x-license-updates-bridge'), __('Licenses and updates', 'kat3x-license-updates-bridge'),
            'manage_woocommerce', 'kat3x-license-updates-bridge', [self::class, 'mostra']);
    }

    /** One handler for the release actions: permission and nonce are checked by Release itself. */
    public static function richiedi(string $azione, array $dati, string $nonce, ?Release $release = null): array
    {
        $release = $release ?? new Release();
        $slug = isset($dati['slug']) && is_string($dati['slug']) ? $dati['slug'] : '';
        $versione = isset($dati['release']) && is_string($dati['release']) ? $dati['release'] : '';
        if ($azione === 'approva') { return $release->approva($slug, $versione, $nonce); }
        if ($azione === 'promuovi') { return $release->promuovi($slug, $versione, $nonce); }
        if ($azione === 'rollback') { return $release->rollback($slug, $nonce); }
        return ['esito' => 'NEGATO'];
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You do not have permission to open this page.', 'kat3x-license-updates-bridge')); }
        echo '<div class="wrap"><h1>' . esc_html__('Licenses and updates', 'kat3x-license-updates-bridge') . '</h1>';
        echo '<p>' . esc_html__('Problem: a customer needs to know what they bought, what they can download and which updates they are owed. This page shows the rules the shop uses today.', 'kat3x-license-updates-bridge') . '</p>';
        echo '<p>' . esc_html__('Example: an order paid on 1 March gives downloads and updates until 1 March of the next year. A refunded line stops new downloads and updates for that line only.', 'kat3x-license-updates-bridge') . '</p>';
        echo '<table class="widefat"><thead><tr><th>' . esc_html__('Setting', 'kat3x-license-updates-bridge') . '</th><th>' . esc_html__('Value now', 'kat3x-license-updates-bridge') . '</th><th>' . esc_html__('Source', 'kat3x-license-updates-bridge') . '</th></tr></thead><tbody>';
        foreach (Impostazioni::tutte() as $nome => $v) {
            echo '<tr><td>' . esc_html($nome) . '</td><td>' . esc_html((string) wp_json_encode($v['valore'])) . '</td><td>' . esc_html($v['fonte']) . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<p>' . esc_html__('These are provisional settings. A developer changes one with its WordPress filter, named in the developer guide; nothing else needs to change.', 'kat3x-license-updates-bridge') . '</p>';
        if ((isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET') === 'POST') {
            // The nonce first; then only the fields the form sends, each by name. Release checks permission and nonce again.
            if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), Release::NONCE)) { $esito = ['esito' => 'NEGATO']; }
            else {
                $azione = isset($_POST['azione']) && is_string($_POST['azione']) ? sanitize_key(wp_unslash($_POST['azione'])) : '';
                $dati = ['slug' => isset($_POST['slug']) && is_string($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '',
                    'release' => isset($_POST['release']) && is_string($_POST['release']) ? sanitize_text_field(wp_unslash($_POST['release'])) : ''];
                $esito = self::richiedi($azione, $dati, sanitize_text_field(wp_unslash($_POST['_wpnonce'])));
            }
            echo '<div class="notice"><p>' . esc_html(self::esito_leggibile((string) ($esito['esito'] ?? 'NEGATO'))) . '</p></div>';
        }
        echo '<h2>' . esc_html__('Release approval', 'kat3x-license-updates-bridge') . '</h2>';
        echo '<p>' . esc_html__('Only the person who approves releases can approve, publish or go back to the previous release.', 'kat3x-license-updates-bridge') . '</p>';
        echo '<form method="post">';
        wp_nonce_field(Release::NONCE, '_wpnonce', false);
        echo '<p><label>' . esc_html__('Plugin', 'kat3x-license-updates-bridge') . ' <input name="slug" type="text"></label> <label>' . esc_html__('Release', 'kat3x-license-updates-bridge') . ' <input name="release" type="text"></label></p>';
        echo '<p><select name="azione"><option value="approva">' . esc_html__('Approve', 'kat3x-license-updates-bridge') . '</option><option value="promuovi">' . esc_html__('Publish', 'kat3x-license-updates-bridge') . '</option><option value="rollback">' . esc_html__('Go back to the previous release', 'kat3x-license-updates-bridge') . '</option></select></p>';
        submit_button(__('Send', 'kat3x-license-updates-bridge'));
        echo '</form></div>';
    }

    public static function esito_leggibile(string $esito): string
    {
        $map = [
            'REGISTRATO' => __('Done: the approval is recorded.', 'kat3x-license-updates-bridge'),
            'PROMOSSA' => __('Done: customers now get this release.', 'kat3x-license-updates-bridge'),
            'RIPRISTINATA' => __('Done: customers get the previous release again.', 'kat3x-license-updates-bridge'),
        ];
        return $map[$esito] ?? __('Not done: check that you may approve releases, that the release exists and that its file matches.', 'kat3x-license-updates-bridge');
    }
}
