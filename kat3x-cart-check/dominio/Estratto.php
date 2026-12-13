<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * What the test reads from the shop, as plain arrays for Conto. Reads only: the catalogue (WC_Product), the coupon
 * (WC_Coupon, its counters never touched), the tax rates (WC_Tax), the shipping zones and the settings of their methods.
 * No WC_Cart, no session, no customer object, no order: the cart of a real customer is never loaded.
 * A component outside WooCommerce that hooks a step of the calculation is counted (never named); where the plugin can
 * observe its effect (the price WooCommerce uses, the packages, the rates) it applies the same filter and compares.
 */
final class Estratto
{
    /** WooCommerce versions and checkout surfaces measured on the bench with synthetic carts (Store API and classic cart). */
    public const QUALIFICATE = ['11.2.1' => ['classico', 'blocks']];
    public const AGGANCI_PREZZO = [
        'woocommerce_product_get_price', 'woocommerce_product_variation_get_price',
        'woocommerce_product_get_regular_price', 'woocommerce_product_variation_get_regular_price',
        'woocommerce_product_get_sale_price', 'woocommerce_product_variation_get_sale_price',
    ];
    public const AGGANCI_CARRELLO = [
        'woocommerce_before_calculate_totals', 'woocommerce_cart_calculate_fees', 'woocommerce_calculate_totals',
        'woocommerce_calculated_total', 'woocommerce_after_calculate_totals', 'woocommerce_cart_get_subtotal',
    ];
    public const AGGANCI_COUPON = [
        'woocommerce_coupon_is_valid', 'woocommerce_coupon_is_valid_for_product', 'woocommerce_coupon_is_valid_for_cart',
        'woocommerce_coupon_get_discount_amount', 'woocommerce_coupon_get_amount', 'woocommerce_coupon_get_discount_type',
    ];
    public const RIGHE_MASSIME = 30;

    /** Callbacks on a hook that live outside WooCommerce and outside this plugin's own code. A count, never a name. */
    public static function esterni(string $hook): int
    {
        global $wp_filter;
        if (!isset($wp_filter[$hook]) || !($wp_filter[$hook] instanceof \WP_Hook)) { return 0; }
        $wc = defined('WC_ABSPATH') ? wp_normalize_path((string) WC_ABSPATH) : null;
        $mio = wp_normalize_path(dirname(__DIR__));
        $n = 0;
        foreach ($wp_filter[$hook]->callbacks as $cbs) {
            foreach ($cbs as $cb) {
                $file = self::fileDi($cb['function'] ?? null);
                if ($file !== null && $wc !== null && str_starts_with($file, $wc)) { continue; }
                if ($file !== null && (str_starts_with($file, $mio . '/dominio/') || str_starts_with($file, $mio . '/admin/'))) { continue; }
                $n++;
            }
        }
        return $n;
    }

    private static function fileDi(mixed $f): ?string
    {
        try {
            if (is_string($f) && str_contains($f, '::')) { $f = explode('::', $f, 2); }
            if (is_array($f) && count($f) === 2) { $r = new \ReflectionMethod(is_object($f[0]) ? get_class($f[0]) : (string) $f[0], (string) $f[1]); }
            elseif ($f instanceof \Closure || is_string($f)) { $r = new \ReflectionFunction($f); }
            elseif (is_object($f) && method_exists($f, '__invoke')) { $r = new \ReflectionMethod($f, '__invoke'); }
            else { return null; }
            $x = $r->getFileName();
            return $x === false ? null : wp_normalize_path($x);
        } catch (\ReflectionException $e) {
            return null;
        }
    }

    private static function somma(array $hooks): int
    {
        return array_sum(array_map([self::class, 'esterni'], $hooks));
    }

    /** A decimal string or number as minor units, half up on the digits; null when it is not a plain decimal. */
    public static function minor(mixed $valore, int $decimali): ?int
    {
        if (is_int($valore)) { $valore = (string) $valore; }
        elseif (is_float($valore)) { $valore = function_exists('wc_format_decimal') ? (string) wc_format_decimal($valore, $decimali + 2) : sprintf('%.6F', $valore); }
        if (!is_string($valore) || preg_match('/^(-?)(\d*)(?:\.(\d*))?$/D', trim($valore), $m) !== 1 || ($m[2] === '' && ($m[3] ?? '') === '')) { return null; }
        $frazione = $m[3] ?? '';
        $su = strlen($frazione) > $decimali && (int) $frazione[$decimali] >= 5;
        $cifre = (int) (($m[2] === '' ? '0' : $m[2]) . str_pad(substr($frazione, 0, $decimali), $decimali, '0'));
        if ($su) { $cifre++; }
        return $m[1] === '-' ? -$cifre : $cifre;
    }

    /** Which checkout the shop page uses: the checkout block, the checkout shortcode, or not read. */
    public static function cassa(): array
    {
        $id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('checkout') : 0;
        $post = $id > 0 ? get_post($id) : null;
        $modo = 'non_visto';
        if ($post instanceof \WP_Post) {
            if (has_block('woocommerce/checkout', $post)) { $modo = 'blocks'; }
            elseif (has_shortcode($post->post_content, 'woocommerce_checkout')) { $modo = 'classico'; }
        }
        $v = defined('WC_VERSION') ? (string) WC_VERSION : '';
        return ['modo' => $modo, 'pagina' => $id, 'qualificata' => in_array($modo, self::QUALIFICATE[$v] ?? [], true)];
    }

    /** The whole extract of one validated test input (see Prova::valida). */
    public static function leggi(array $in, string $orologio): array
    {
        $dec = (int) wc_get_price_decimals();
        $utente = wp_get_current_user();
        $e = [
            'valuta' => (string) get_woocommerce_currency(),
            'decimali' => $dec,
            'orologio' => $orologio,
            'versioni' => ['woocommerce' => defined('WC_VERSION') ? (string) WC_VERSION : '', 'wordpress' => (string) get_bloginfo('version')],
            'ruolo' => ['scelto' => $in['ruolo'], 'e_il_contesto' => $in['ruolo'] !== 'ospite' && in_array($in['ruolo'], (array) $utente->roles, true),
                'agganci_prezzo' => self::somma(self::AGGANCI_PREZZO)],
            'agganci_carrello' => self::somma(self::AGGANCI_CARRELLO),
            'righe' => [],
            'checkout' => self::cassa(),
            'atteso' => $in['atteso'] === null ? null : ['minor' => (string) $in['atteso'], 'valuta' => (string) get_woocommerce_currency()],
        ];
        $prodotti = [];
        foreach ($in['righe'] as $i => $r) {
            [$e['righe'][$i], $prodotti[$i]] = self::riga($r, $dec);
        }
        $e['coupon'] = $in['coupon'] === '' ? null : self::coupon($in['coupon'], $dec);
        $e['tasse'] = self::tasse($in, $e['righe']);
        $e['spedizione'] = self::spedizione($in, $e, $prodotti, $dec);
        if (!empty($e['tasse']['attive']) && empty($e['tasse']['prezzi_con_tassa'])) {
            $e['tasse']['aliquote_spedizione'] = self::aliquoteSpedizione($in, $e['righe']);
        }
        return $e;
    }

    private static function riga(array $r, int $dec): array
    {
        $out = ['prodotto' => (int) $r['prodotto'], 'variante' => $r['variante'] > 0 ? (int) $r['variante'] : null, 'padre' => null,
            'quantita' => (int) $r['quantita'], 'stato' => 'ok', 'prezzo_base' => null, 'prezzo_visto' => null,
            'classe_tassa' => '', 'stato_tassa' => 'taxable', 'in_saldo' => false, 'spedibile' => false, 'classe_spedizione' => 0];
        $p = wc_get_product($r['variante'] > 0 ? (int) $r['variante'] : (int) $r['prodotto']);
        if (!($p instanceof \WC_Product)) {
            $out['stato'] = $r['variante'] > 0 ? 'variante_illeggibile' : 'prodotto_illeggibile';
            return [$out, null];
        }
        if ($r['variante'] > 0 && (!($p instanceof \WC_Product_Variation) || (int) $p->get_parent_id() !== (int) $r['prodotto'])) {
            $out['stato'] = 'variante_illeggibile';
            return [$out, null];
        }
        if ($r['variante'] <= 0 && $p->is_type('variable')) {
            $out['stato'] = 'variante_mancante';
            return [$out, null];
        }
        if (!$p->is_purchasable()) {
            $out['stato'] = 'non_acquistabile';
            return [$out, null];
        }
        $out['padre'] = $p->get_parent_id() > 0 ? (int) $p->get_parent_id() : null;
        // edit = the price stored in the catalogue; view = the price WooCommerce uses, after the price filters.
        $out['prezzo_base'] = self::minor((string) $p->get_price('edit'), $dec);
        $out['prezzo_visto'] = self::minor((string) $p->get_price(), $dec);
        // The decimal text WooCommerce works from: a percentage coupon is computed on it as a float (see Conto::scontiCoupon).
        $out['prezzo_decimale'] = substr((string) $p->get_price(), 0, 32);
        $out['classe_tassa'] = (string) $p->get_tax_class();
        $out['stato_tassa'] = (string) $p->get_tax_status();
        $out['in_saldo'] = (bool) $p->is_on_sale();
        $out['spedibile'] = (bool) $p->needs_shipping();
        $out['classe_spedizione'] = (int) $p->get_shipping_class_id();
        return [$out, $p];
    }

    private static function coupon(string $codice, int $dec): array
    {
        $c = new \WC_Coupon($codice);
        if ((int) $c->get_id() <= 0) { return ['esiste' => false]; }
        $nonLette = [];
        if ($c->get_product_categories() !== []) { $nonLette[] = 'categorie'; }
        if ($c->get_excluded_product_categories() !== []) { $nonLette[] = 'categorie_escluse'; }
        if ($c->get_email_restrictions() !== []) { $nonLette[] = 'email'; }
        if ((int) $c->get_usage_limit_per_user() > 0) { $nonLette[] = 'limite_per_utente'; }
        if ((int) $c->get_limit_usage_to_x_items() > 0) { $nonLette[] = 'limite_articoli'; }
        $scadenza = $c->get_date_expires();
        $minimo = (string) $c->get_minimum_amount();
        $massimo = (string) $c->get_maximum_amount();
        return [
            'esiste' => true,
            'tipo' => (string) $c->get_discount_type(),
            'importo' => (string) $c->get_amount('edit'),
            'scadenza' => $scadenza instanceof \WC_DateTime ? gmdate('Y-m-d\TH:i:s\Z', $scadenza->getTimestamp()) : null,
            'minimo' => $minimo === '' || (float) $minimo <= 0 ? null : self::minor($minimo, $dec),
            'massimo' => $massimo === '' || (float) $massimo <= 0 ? null : self::minor($massimo, $dec),
            'prodotti' => array_map('intval', $c->get_product_ids()),
            'esclusi' => array_map('intval', $c->get_excluded_product_ids()),
            'escludi_saldi' => (bool) $c->get_exclude_sale_items(),
            'limite_uso' => (int) $c->get_usage_limit(),
            'usi' => (int) $c->get_usage_count(),
            'spedizione_gratuita' => (bool) $c->get_free_shipping(),
            'condizioni_non_lette' => $nonLette,
            'agganci' => self::somma(self::AGGANCI_COUPON),
        ];
    }

    /** The address the taxes are computed on: the shop base, or the test destination. */
    private static function luogo(array $in): array
    {
        if (get_option('woocommerce_tax_based_on') === 'base') {
            return ['country' => (string) WC()->countries->get_base_country(), 'state' => (string) WC()->countries->get_base_state(),
                'postcode' => (string) WC()->countries->get_base_postcode(), 'city' => (string) WC()->countries->get_base_city()];
        }
        return ['country' => $in['paese'], 'state' => $in['stato'], 'postcode' => $in['cap'], 'city' => $in['citta']];
    }

    private static function aliquote(array $trovate): array
    {
        $out = [];
        foreach ($trovate as $id => $a) {
            $out[] = ['id' => (int) $id, 'aliquota' => sprintf('%.4F', (float) ($a['rate'] ?? 0)), 'composta' => ($a['compound'] ?? 'no') === 'yes'];
        }
        return $out;
    }

    private static function tasse(array $in, array $righe): array
    {
        if (!wc_tax_enabled()) { return ['attive' => false]; }
        $luogo = self::luogo($in);
        $t = ['attive' => true, 'prezzi_con_tassa' => wc_prices_include_tax(), 'arrotonda_subtotale' => get_option('woocommerce_tax_round_at_subtotal') === 'yes',
            'destinazione_letta' => $luogo['country'] !== '', 'aliquote' => []];
        if ($t['prezzi_con_tassa'] || !$t['destinazione_letta']) { return $t; }
        foreach ($righe as $r) {
            if ($r['stato'] !== 'ok' || array_key_exists($r['classe_tassa'], $t['aliquote'])) { continue; }
            $t['aliquote'][$r['classe_tassa']] = self::aliquote(\WC_Tax::find_rates($luogo + ['tax_class' => $r['classe_tassa']]));
        }
        return $t;
    }

    /** Shipping tax rates: the class of the setting, or, when it inherits, the class of the shipped lines (standard first). */
    private static function aliquoteSpedizione(array $in, array $righe): ?array
    {
        $luogo = self::luogo($in);
        if ($luogo['country'] === '') { return null; }
        $classe = (string) get_option('woocommerce_shipping_tax_class');
        if ($classe === 'inherit') {
            $classi = array_values(array_unique(array_map(static fn($r) => $r['classe_tassa'],
                array_filter($righe, static fn($r) => $r['stato'] === 'ok' && $r['spedibile'] && $r['stato_tassa'] === 'taxable'))));
            if ($classi === []) { return []; }
            if (in_array('', $classi, true)) { $classe = ''; }
            elseif (count($classi) === 1) { $classe = $classi[0]; }
            else {
                $classe = null;
                foreach (\WC_Tax::get_tax_class_slugs() as $s) { if (in_array($s, $classi, true)) { $classe = $s; break; } }
                if ($classe === null) { return null; }
            }
        }
        return self::aliquote(\WC_Tax::find_shipping_rates($luogo + ['tax_class' => $classe]));
    }

    /** Whether the test destination has what WooCommerce asks before it shows shipping rates. */
    private static function destinazione(array $in): array
    {
        $mancanti = [];
        if ($in['paese'] === '') { $mancanti[] = 'country'; }
        elseif (get_option('woocommerce_shipping_cost_requires_address') === 'yes') {
            $locale = WC()->countries->get_country_locale();
            $campi = ($locale[$in['paese']] ?? []) + ($locale['default'] ?? []);
            $stati = WC()->countries->get_states($in['paese']);
            if (is_array($stati) && $stati !== [] && ($campi['state']['required'] ?? true) !== false && $in['stato'] === '') { $mancanti[] = 'state'; }
            if (($campi['postcode']['required'] ?? true) !== false && empty($campi['postcode']['hidden']) && $in['cap'] === '') { $mancanti[] = 'postcode'; }
            if (($campi['city']['required'] ?? true) !== false && empty($campi['city']['hidden']) && $in['citta'] === '') { $mancanti[] = 'city'; }
        }
        return ['completa' => $mancanti === [], 'paese' => $in['paese'], 'mancanti' => $mancanti];
    }

    private static function spedizione(array $in, array $e, array $prodotti, int $dec): array
    {
        $spedibili = array_keys(array_filter($e['righe'], static fn($r) => $r['stato'] === 'ok' && $r['spedibile']));
        if ($spedibili === [] && !in_array(true, array_map(static fn($r) => $r['stato'] !== 'ok', $e['righe']), true)) {
            return ['necessaria' => false];
        }
        $dest = self::destinazione($in);
        $out = ['necessaria' => true, 'destinazione' => $dest, 'pacchi' => [], 'pacchi_core' => 1, 'scelte' => $in['scelta'] === '' ? [] : [0 => $in['scelta']]];
        if (!$dest['completa']) { return $out; }
        $sub = Conto::righe($e);
        $sconti = Conto::scontiCoupon($e, $sub)['sconti'];
        $contenuto = []; $costo = 0;
        foreach ($spedibili as $i) {
            $linea = (int) $sub[$i] - (int) ($sconti[$i] ?? 0);
            $contenuto['k3xcc-' . $i] = ['key' => 'k3xcc-' . $i, 'product_id' => $e['righe'][$i]['padre'] ?? $e['righe'][$i]['prodotto'],
                'variation_id' => (int) ($e['righe'][$i]['variante'] ?? 0), 'variation' => [], 'quantity' => $e['righe'][$i]['quantita'], 'data' => $prodotti[$i],
                'line_subtotal' => $sub[$i] / (10 ** $dec), 'line_subtotal_tax' => 0, 'line_total' => $linea / (10 ** $dec), 'line_tax' => 0,
                'line_tax_data' => ['subtotal' => [], 'total' => []]];
            $costo += $linea;
        }
        $pacco = ['contents' => $contenuto, 'contents_cost' => $costo / (10 ** $dec), 'applied_coupons' => [], 'user' => ['ID' => get_current_user_id()],
            'destination' => ['country' => $in['paese'], 'state' => $in['stato'], 'postcode' => $in['cap'], 'city' => $in['citta'], 'address' => '', 'address_1' => '', 'address_2' => ''],
            'cart_subtotal' => array_sum(array_map('intval', $sub)) / (10 ** $dec)];
        // The same filter WooCommerce applies to split the cart into packages: its effect is observed and compared.
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the core WooCommerce filter, applied as WooCommerce applies it.
        $pacchi = apply_filters('woocommerce_cart_shipping_packages', [$pacco]);
        if (!is_array($pacchi)) { $pacchi = [$pacco]; }
        foreach (array_values($pacchi) as $pk) {
            $out['pacchi'][] = is_array($pk) ? self::tariffe($pk, $e, $dec, array_sum($sconti)) : ['zona' => null, 'tariffe' => [], 'metodi_non_letti' => ['pacco_illeggibile']];
        }
        return $out;
    }

    /** The rates of one package: the readable core methods of its zone, then the rates filter, compared. */
    private static function tariffe(array $pk, array $e, int $dec, int $sconto): array
    {
        $zona = \WC_Shipping_Zones::get_zone_matching_package($pk);
        $tariffe = []; $nonLetti = []; $tassabili = [];
        $subtotale = (int) round(((float) ($pk['cart_subtotal'] ?? 0)) * (10 ** $dec));
        foreach ($zona->get_shipping_methods(true) as $m) {
            $id = $m->id . ':' . (int) $m->get_instance_id();
            if (!in_array($m->id, Conto::METODI_LETTI, true) || self::esterni('woocommerce_shipping_' . $m->id . '_is_available') > 0
                || self::esterni('woocommerce_shipping_method_add_rate_args') > 0 || self::esterni('woocommerce_evaluate_shipping_cost_args') > 0) {
                $nonLetti[] = $id;
                continue;
            }
            $costo = self::costoMetodo($m, $pk, $dec, $subtotale, $sconto, $e);
            if ($costo === false) { continue; } // not available for this package (free shipping below its threshold).
            if ($costo === null) { $nonLetti[] = $id; continue; }
            $tariffe[$id] = new \WC_Shipping_Rate($id, (string) $m->get_title(), (string) ($costo / (10 ** $dec)), [], (string) $m->id, (int) $m->get_instance_id());
            $tassabili[$id] = ($m->tax_status ?? 'taxable') === 'taxable';
        }
        $prima = [];
        foreach ($tariffe as $id => $t) { $prima[$id] = self::minor((string) $t->get_cost(), $dec); }
        // The same filter WooCommerce applies to the rates of a package: what it removes, adds or reprices is reported.
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the core WooCommerce filter, applied as WooCommerce applies it.
        $dopo = apply_filters('woocommerce_package_rates', $tariffe, $pk);
        $righe = []; $cambiati = [];
        foreach (is_array($dopo) ? $dopo : [] as $id => $t) {
            if (!($t instanceof \WC_Shipping_Rate)) { continue; }
            $c = self::minor((string) $t->get_cost(), $dec);
            if (array_key_exists((string) $id, $prima) && $prima[(string) $id] !== $c) { $cambiati[] = (string) $id; }
            $righe[] = ['id' => (string) $t->get_id(), 'metodo' => (string) $t->get_method_id(), 'costo' => $c, 'tassabile' => $tassabili[(string) $id] ?? false];
        }
        return ['zona' => (string) $zona->get_zone_name(), 'tariffe_prima' => array_map('strval', array_keys($prima)), 'tariffe' => $righe,
            'costi_cambiati' => $cambiati, 'metodi_non_letti' => $nonLetti];
    }

    /**
     * The cost of a core method from its own settings, in minor units. false = not available for this package; null = a
     * setting this version does not read (a cost formula, a condition on a displayed subtotal with tax).
     */
    private static function costoMetodo(object $m, array $pk, int $dec, int $subtotale, int $sconto, array $e): int|false|null
    {
        if ($m->id === 'free_shipping') {
            $richiede = (string) $m->get_option('requires', '');
            $minimo = self::minor((string) $m->get_option('min_amount', '0'), $dec) ?? 0;
            if (in_array($richiede, ['min_amount', 'either', 'both'], true) && wc_tax_enabled() && get_option('woocommerce_tax_display_cart') === 'incl') { return null; }
            $totale = $m->get_option('ignore_discounts', 'no') === 'yes' ? $subtotale : $subtotale - $sconto;
            $c = $e['coupon'] ?? null;
            $conCoupon = is_array($c) && !empty($c['spedizione_gratuita']) && Conto::scontiCoupon($e, Conto::righe($e))['motivo'] === null;
            $soglia = $totale >= $minimo;
            $ok = match ($richiede) { 'coupon' => $conCoupon, 'min_amount' => $soglia, 'either' => $conCoupon || $soglia, 'both' => $conCoupon && $soglia, default => true };
            return $ok ? 0 : false;
        }
        $base = (string) $m->get_option('cost', '0');
        $base = $base === '' ? '0' : $base;
        $costo = self::minor($base, $dec);
        if ($costo === null) { return null; } // a formula ([qty], [cost], [fee]) is not read in this version.
        if ($m->id === 'flat_rate') {
            $classi = [];
            foreach ($pk['contents'] as $voce) {
                $p = $voce['data'] ?? null;
                if ($p instanceof \WC_Product && $p->needs_shipping()) { $classi[(int) $p->get_shipping_class_id()] = true; }
            }
            $extra = [];
            foreach (array_keys($classi) as $cid) {
                $v = (string) $m->get_option($cid > 0 ? 'class_cost_' . $cid : 'no_class_cost', '');
                if ($v === '') { continue; }
                $x = self::minor($v, $dec);
                if ($x === null) { return null; }
                $extra[] = $x;
            }
            if ($extra !== []) { $costo += $m->get_option('type', 'class') === 'order' ? max($extra) : array_sum($extra); }
        }
        return $costo;
    }
}
