<?php
declare(strict_types=1);
namespace Kat3x\CartCheck\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Pagina
{
    public const AZIONE = 'kat3x_cart_check_prova';
    public const NONCE = 'kat3x_cart_check_nonce';
    public const AZIONE_CONSERVA = 'kat3x_cart_check_conserva';
    public const NONCE_CONSERVA = 'kat3x_cart_check_nonce_conserva';
    /** Rows shown by the form; the test itself accepts up to Estratto::RIGHE_MASSIME. */
    public const RIGHE_MODULO = 5;

    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x Cart Check','Kat3x Cart Check','manage_options','kat3x-cart-check',[self::class,'mostra']);
    }
    public static function mostra(): void
    {
        if (!current_user_can('manage_options')) { wp_die(esc_html('permission_denied')); }
        self::corpo();
    }

    /**
     * The test asked by the form, in this order: the nonce of the test, manage_options, then the fields (closed, validated by
     * Prova::valida). Returns null when the form was not sent, or ['stato' => ..., ...].
     */
    public static function richiesta(): ?array
    {
        if (!isset($_POST[self::NONCE])) { return null; }
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::AZIONE)) { return ['stato' => 'scaduto']; }
        if (!\Kat3x\CartCheck\Prodotto::permesso()) { return ['stato' => 'negato']; }
        $righe = [];
        $p = isset($_POST['k3xcc_prodotto']) && is_array($_POST['k3xcc_prodotto']) ? map_deep(wp_unslash($_POST['k3xcc_prodotto']), 'absint') : [];
        $v = isset($_POST['k3xcc_variante']) && is_array($_POST['k3xcc_variante']) ? map_deep(wp_unslash($_POST['k3xcc_variante']), 'absint') : [];
        $q = isset($_POST['k3xcc_quantita']) && is_array($_POST['k3xcc_quantita']) ? map_deep(wp_unslash($_POST['k3xcc_quantita']), 'absint') : [];
        foreach (array_slice($p, 0, \Kat3x\CartCheck\Estratto::RIGHE_MASSIME, true) as $i => $id) {
            if ($id <= 0) { continue; }
            $righe[] = ['prodotto' => $id, 'variante' => (int) ($v[$i] ?? 0), 'quantita' => (int) ($q[$i] ?? 1)];
        }
        // Each field by its literal key: a key built at run time could not be checked field by field.
        $testo = [
            'coupon' => isset($_POST['k3xcc_coupon']) && is_string($_POST['k3xcc_coupon']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_coupon'])) : '',
            'ruolo' => isset($_POST['k3xcc_ruolo']) && is_string($_POST['k3xcc_ruolo']) ? sanitize_key(wp_unslash($_POST['k3xcc_ruolo'])) : '',
            'paese' => isset($_POST['k3xcc_paese']) && is_string($_POST['k3xcc_paese']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_paese'])) : '',
            'stato' => isset($_POST['k3xcc_stato']) && is_string($_POST['k3xcc_stato']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_stato'])) : '',
            'cap' => isset($_POST['k3xcc_cap']) && is_string($_POST['k3xcc_cap']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_cap'])) : '',
            'citta' => isset($_POST['k3xcc_citta']) && is_string($_POST['k3xcc_citta']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_citta'])) : '',
            'scelta' => isset($_POST['k3xcc_scelta']) && is_string($_POST['k3xcc_scelta']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_scelta'])) : '',
            'atteso' => isset($_POST['k3xcc_atteso']) && is_string($_POST['k3xcc_atteso']) ? sanitize_text_field(wp_unslash($_POST['k3xcc_atteso'])) : '',
        ];
        $ingresso = ['righe' => $righe, 'coupon' => $testo['coupon'], 'ruolo' => $testo['ruolo'] === '' ? 'ospite' : $testo['ruolo'],
            'paese' => strtoupper($testo['paese']), 'stato' => $testo['stato'], 'cap' => $testo['cap'], 'citta' => $testo['citta'],
            'scelta' => $testo['scelta'], 'atteso' => $testo['atteso']];
        $valido = \Kat3x\CartCheck\Prova::valida($ingresso);
        if ($valido instanceof \WP_Error) { return ['stato' => 'ingresso_non_valido', 'campi' => $ingresso, 'motivo' => $valido->get_error_message()]; }
        $r = \Kat3x\CartCheck\Prova::esegui($valido);
        if ($r instanceof \WP_Error) { return ['stato' => 'interrotta', 'campi' => $ingresso]; }
        $conservata = null;
        // Saving is a separate action with its own nonce: the plain test never writes.
        if (isset($_POST['k3xcc_conserva'], $_POST[self::NONCE_CONSERVA])
            && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_CONSERVA])), self::AZIONE_CONSERVA)) {
            $conservata = \Kat3x\CartCheck\Archivio::conserva($r, \Kat3x\CartCheck\Estratto::cassa());
        }
        return ['stato' => 'fatta', 'campi' => $ingresso, 'risultato' => $r, 'conservata' => $conservata];
    }

    private static function campo(string $nome, string $etichetta, string $valore, string $tipo = 'text'): void
    {
        echo '<p><label for="' . esc_attr($nome) . '">' . esc_html($etichetta) . '</label><br /><input type="' . esc_attr($tipo) . '" id="' . esc_attr($nome)
            . '" name="' . esc_attr($nome) . '" value="' . esc_attr($valore) . '" class="regular-text" /></p>';
    }

    private static function corpo(): void
    {
        $x = self::richiesta();
        $c = $x['campi'] ?? [];
        echo '<div class="wrap"><h1>' . esc_html__('Kat3x Cart Check', 'kat3x-cart-check') . '</h1>';
        echo '<p>' . esc_html__('Build a test cart and the plugin computes it in memory, step by step, with the source of each step. It creates no order, saves no cart and sends no email.', 'kat3x-cart-check') . '</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin.php?page=kat3x-cart-check')) . '">';
        wp_nonce_field(self::AZIONE, self::NONCE, false);
        wp_nonce_field(self::AZIONE_CONSERVA, self::NONCE_CONSERVA, false);
        echo '<h2>' . esc_html__('Products', 'kat3x-cart-check') . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__('Product ID', 'kat3x-cart-check') . '</th><th>'
            . esc_html__('Variation ID (for a variable product)', 'kat3x-cart-check') . '</th><th>' . esc_html__('Quantity', 'kat3x-cart-check') . '</th></tr></thead><tbody>';
        for ($i = 0; $i < self::RIGHE_MODULO; $i++) {
            $r = $c['righe'][$i] ?? [];
            echo '<tr><td><input type="number" min="0" name="k3xcc_prodotto[' . (int) $i . ']" value="' . esc_attr((string) ($r['prodotto'] ?? '')) . '" /></td>'
                . '<td><input type="number" min="0" name="k3xcc_variante[' . (int) $i . ']" value="' . esc_attr((string) ($r['variante'] ?? '')) . '" /></td>'
                . '<td><input type="number" min="1" max="100" name="k3xcc_quantita[' . (int) $i . ']" value="' . esc_attr((string) ($r['quantita'] ?? 1)) . '" /></td></tr>';
        }
        echo '</tbody></table>';
        self::campo('k3xcc_coupon', __('Coupon code (optional)', 'kat3x-cart-check'), (string) ($c['coupon'] ?? ''));
        echo '<p><label for="k3xcc_ruolo">' . esc_html__('Role of the test', 'kat3x-cart-check') . '</label><br /><select id="k3xcc_ruolo" name="k3xcc_ruolo">';
        echo '<option value="ospite">' . esc_html__('Guest', 'kat3x-cart-check') . '</option>';
        foreach (wp_roles()->get_names() as $ruolo => $nome) {
            echo '<option value="' . esc_attr((string) $ruolo) . '"' . selected((string) ($c['ruolo'] ?? 'ospite'), (string) $ruolo, false) . '>' . esc_html(translate_user_role((string) $nome)) . '</option>';
        }
        echo '</select></p>';
        echo '<p><label for="k3xcc_paese">' . esc_html__('Destination country', 'kat3x-cart-check') . '</label><br /><select id="k3xcc_paese" name="k3xcc_paese"><option value="">-</option>';
        foreach (WC()->countries->get_shipping_countries() as $codice => $nome) {
            echo '<option value="' . esc_attr((string) $codice) . '"' . selected((string) ($c['paese'] ?? ''), (string) $codice, false) . '>' . esc_html((string) $nome) . '</option>';
        }
        echo '</select></p>';
        self::campo('k3xcc_stato', __('State or province code (if the country needs it)', 'kat3x-cart-check'), (string) ($c['stato'] ?? ''));
        self::campo('k3xcc_cap', __('Postcode (if your shipping zones use it)', 'kat3x-cart-check'), (string) ($c['cap'] ?? ''));
        self::campo('k3xcc_citta', __('City (if your settings ask for it)', 'kat3x-cart-check'), (string) ($c['citta'] ?? ''));
        self::campo('k3xcc_scelta', __('Shipping rate to use, for example flat_rate:3 (only if there is more than one)', 'kat3x-cart-check'), (string) ($c['scelta'] ?? ''));
        self::campo('k3xcc_atteso', __('Expected total, in the shop currency (optional)', 'kat3x-cart-check'), (string) ($c['atteso'] ?? ''));
        echo '<p>';
        submit_button(__('Run the test', 'kat3x-cart-check'), 'primary', 'k3xcc_prova', false);
        echo ' ';
        submit_button(__('Run the test and keep its summary', 'kat3x-cart-check'), 'secondary', 'k3xcc_conserva', false);
        echo '</p><p class="description">' . esc_html__('The summary keeps only the steps and their results, without coupon code, postcode or city. It replaces the previous one.', 'kat3x-cart-check') . '</p></form>';
        if ($x === null) { echo '</div>'; return; }
        if ($x['stato'] === 'scaduto') { echo '<p>' . esc_html__('The form has expired. Run the test again.', 'kat3x-cart-check') . '</p></div>'; return; }
        if ($x['stato'] === 'negato') { echo '<p>' . esc_html__('You do not have permission to run this test.', 'kat3x-cart-check') . '</p></div>'; return; }
        if ($x['stato'] === 'ingresso_non_valido') { echo '<p>' . esc_html__('Some fields are not valid: check the product IDs, the quantities (1 to 100) and the expected total.', 'kat3x-cart-check') . '</p></div>'; return; }
        if ($x['stato'] === 'interrotta') { echo '<p>' . esc_html__('The test stopped while reading the shop. Nothing was changed.', 'kat3x-cart-check') . '</p></div>'; return; }
        self::risultato($x['risultato'], $x['conservata']);
        echo '</div>';
    }

    private static function risultato(array $r, ?bool $conservata): void
    {
        echo '<h2>' . esc_html__('Result', 'kat3x-cart-check') . '</h2>';
        /* translators: %s: overall result (No issue seen, Needs review, Not seen, Not applicable). */
        echo '<p><strong>' . esc_html(sprintf(__('Overall: %s', 'kat3x-cart-check'), \Kat3x\CartCheck\Testi::esito((string) $r['sintesi']))) . '</strong></p>';
        if ($conservata === true) { echo '<p>' . esc_html__('The summary of this test is kept.', 'kat3x-cart-check') . '</p>'; }
        elseif ($conservata === false) { echo '<p>' . esc_html__('The summary of this test is too large to keep.', 'kat3x-cart-check') . '</p>'; }
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Step', 'kat3x-cart-check') . '</th><th>' . esc_html__('Result', 'kat3x-cart-check') . '</th><th>'
            . esc_html__('What the plugin found', 'kat3x-cart-check') . '</th><th>' . esc_html__('Source', 'kat3x-cart-check') . '</th><th>' . esc_html__('What you can do', 'kat3x-cart-check')
            . '</th></tr></thead><tbody>';
        foreach ($r['elements'] as $e) {
            $fonte = (string) ($e['ricevuta']['fonte']['tipo'] ?? '') . ': ' . (string) ($e['ricevuta']['fonte']['riferimento'] ?? '');
            $rimedio = $e['esito'] === 'nessun_problema_visto' || $e['esito'] === 'non_applicabile' ? '' : \Kat3x\CartCheck\Testi::rimedio((string) $e['check_id']);
            echo '<tr><td>' . esc_html(\Kat3x\CartCheck\Testi::passo((string) $e['check_id'])) . '</td><td>' . esc_html(\Kat3x\CartCheck\Testi::esito((string) $e['esito'])) . '</td><td>'
                . esc_html(\Kat3x\CartCheck\Testi::frase($e)) . '</td><td>' . esc_html($fonte) . '</td><td>' . esc_html($rimedio) . '</td></tr>';
        }
        echo '</tbody></table><p>' . esc_html(\Kat3x\CartCheck\Testi::chiusura()) . '</p>';
    }
}
