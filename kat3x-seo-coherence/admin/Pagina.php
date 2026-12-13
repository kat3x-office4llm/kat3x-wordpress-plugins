<?php
declare(strict_types=1);
namespace Kat3x\SeoCoherence\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Pagina
{
    /** O3: the field where the administrator writes the address of a page of this site, and the action of its own nonce. */
    public const CAMPO = 'kat3x_seo_coherence_indirizzo';
    public const AZIONE_CAMPO = 'kat3x_seo_coherence_indirizzo';
    public const NONCE_CAMPO = 'kat3x_seo_coherence_nonce';

    public static function menu(): void
    {
        add_management_page('Kat3x SEO Coherence','Kat3x SEO Coherence','manage_options','kat3x-seo-coherence',[self::class,'mostra']);
    }
    public static function mostra(): void
    {
        if (!current_user_can('manage_options')) { wp_die(esc_html('permission_denied')); }
        self::corpo();
    }

    /** The pages the administrator can have read: the home page and the ten most recent published pages and posts. */
    public static function pagine(): array
    {
        $out = [home_url('/')];
        $ids = get_posts(['post_type' => ['page', 'post'], 'post_status' => 'publish', 'numberposts' => 10, 'fields' => 'ids',
            'orderby' => 'modified', 'order' => 'DESC', 'suppress_filters' => false]);
        foreach ($ids as $id) {
            $u = get_permalink((int) $id);
            if (is_string($u) && $u !== '') { $out[] = $u; }
        }
        return array_values(array_unique($out));
    }

    /**
     * O3: the address written in the field, checked in this order: the nonce of its own action, manage_options, then the
     * same host as the site (Analisi::stessoHost). Nothing is downloaded: an accepted address only becomes the reading link,
     * and the administrator opens the page as with the list (reading A).
     */
    public static function campo(): array
    {
        if (!isset($_GET[self::CAMPO])) { return ['stato' => 'nessuno']; }
        if (!isset($_GET[self::NONCE_CAMPO]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET[self::NONCE_CAMPO])), self::AZIONE_CAMPO)) {
            return ['stato' => 'scaduto'];
        }
        if (!current_user_can('manage_options')) { return ['stato' => 'negato']; }
        // map_deep: an array in the query is cleaned too, and then refused below because it is not a string.
        $valore = map_deep(wp_unslash($_GET[self::CAMPO]), 'esc_url_raw');
        $indirizzo = is_string($valore) ? trim($valore) : '';
        if ($indirizzo === '' || !\Kat3x\SeoCoherence\Analisi::stessoHost($indirizzo, home_url('/'))) { return ['stato' => 'rifiutato']; }
        return ['stato' => 'accettato', 'indirizzo' => $indirizzo, 'link' => \Kat3x\SeoCoherence\Lettura::link($indirizzo)];
    }

    private static function corpo(): void
    {
        $r = \Kat3x\SeoCoherence\Prodotto::rapporto();
        $esiti = [
            'ok' => __('No problem seen', 'kat3x-seo-coherence'),
            'problema' => __('To check', 'kat3x-seo-coherence'),
            'non_visto' => __('Not seen', 'kat3x-seo-coherence'),
            'non_applicabile' => __('Not applicable', 'kat3x-seo-coherence'),
        ];
        $gravita = [
            'errore' => __('Error', 'kat3x-seo-coherence'),
            'avviso' => __('Warning', 'kat3x-seo-coherence'),
            'nota' => __('Note', 'kat3x-seo-coherence'),
            'nessuna' => __('None', 'kat3x-seo-coherence'),
        ];
        echo '<div class="wrap"><h1>' . esc_html__('Kat3x SEO Coherence', 'kat3x-seo-coherence') . '</h1>';
        echo '<p>' . esc_html__('This screen reads what your site publishes for search engines and assistants, and tells you where it contradicts itself. It changes nothing on your site.', 'kat3x-seo-coherence') . '</p>';
        echo '<h2>' . esc_html__('Read a page', 'kat3x-seo-coherence') . '</h2>';
        echo '<p>' . esc_html__('Open one of these pages. The plugin reads it while WordPress sends it to you, then come back to this screen.', 'kat3x-seo-coherence') . '</p><ul>';
        foreach (self::pagine() as $u) {
            echo '<li><a href="' . esc_url(\Kat3x\SeoCoherence\Lettura::link($u)) . '">' . esc_html($u) . '</a></li>';
        }
        echo '</ul>';
        $campo = self::campo();
        echo '<form method="get" action="' . esc_url(admin_url('tools.php')) . '"><input type="hidden" name="page" value="kat3x-seo-coherence" />';
        wp_nonce_field(self::AZIONE_CAMPO, self::NONCE_CAMPO, false);
        echo '<p><label for="' . esc_attr(self::CAMPO) . '">' . esc_html__('Or write the address of a page of this site:', 'kat3x-seo-coherence') . '</label> '
            . '<input type="url" class="regular-text" id="' . esc_attr(self::CAMPO) . '" name="' . esc_attr(self::CAMPO) . '" value="'
            . esc_attr($campo['indirizzo'] ?? '') . '" /> ';
        submit_button(__('Check the address', 'kat3x-seo-coherence'), 'secondary', '', false);
        echo '</p></form>';
        if ($campo['stato'] === 'accettato') {
            echo '<p>' . esc_html__('This address is on your site. Open it with this link; the plugin reads it while WordPress sends it to you:', 'kat3x-seo-coherence')
                . ' <a href="' . esc_url($campo['link']) . '">' . esc_html($campo['indirizzo']) . '</a></p>';
        } elseif ($campo['stato'] === 'rifiutato') {
            echo '<p>' . esc_html__('This address is not a page of this site. The plugin reads only pages of this site, with the same address at the start.', 'kat3x-seo-coherence') . '</p>';
        } elseif ($campo['stato'] === 'scaduto') {
            echo '<p>' . esc_html__('The form has expired. Write the address again.', 'kat3x-seo-coherence') . '</p>';
        }
        echo '<h2>' . esc_html__('Report', 'kat3x-seo-coherence') . '</h2>';
        if (is_string($r['pagina']) && is_string($r['letto_il'])) {
            /* translators: 1: address of the page read, 2: UTC time of the reading. */
            echo '<p>' . esc_html(sprintf(__('Last page read: %1$s, at %2$s UTC.', 'kat3x-seo-coherence'), $r['pagina'], $r['letto_il'])) . '</p>';
        }
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Check', 'kat3x-seo-coherence') . '</th><th>'
            . esc_html__('Result', 'kat3x-seo-coherence') . '</th><th>' . esc_html__('Severity', 'kat3x-seo-coherence') . '</th><th>'
            . esc_html__('What we read', 'kat3x-seo-coherence') . '</th><th>' . esc_html__('What this check cannot see', 'kat3x-seo-coherence') . '</th></tr></thead><tbody>';
        foreach ($r['esiti'] as $e) {
            echo '<tr><td>' . esc_html($e['id']) . '</td><td>' . esc_html($esiti[$e['esito']] ?? $e['esito']) . '</td><td>'
                . esc_html($gravita[$e['gravita']] ?? $e['gravita']) . '</td><td>' . esc_html($e['frase']) . '</td><td>' . esc_html($e['non_vede']) . '</td></tr>';
        }
        echo '</tbody></table><h2>' . esc_html__('Limits', 'kat3x-seo-coherence') . '</h2><ul>';
        foreach ($r['limiti'] as $l) { echo '<li>' . esc_html($l) . '</li>'; }
        echo '</ul><p>' . esc_html($r['chiusura']) . '</p></div>';
    }
}
