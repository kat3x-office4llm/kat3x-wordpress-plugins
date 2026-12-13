<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The sentences for the person, in plain words (English source, Italian in the language pack). The calculation keeps keys;
 * the words are chosen when the report is shown, in the language of the reader. No sentence promises what the checkout
 * will charge: it says what the plugin computed with the rules it could read.
 */
final class Testi
{
    public static function esito(string $e): string
    {
        return match ($e) {
            'nessun_problema_visto' => __('No issue seen', 'kat3x-cart-check'),
            'da_controllare' => __('Needs review', 'kat3x-cart-check'),
            'non_visto' => __('Not seen', 'kat3x-cart-check'),
            'non_applicabile' => __('Not applicable', 'kat3x-cart-check'),
            default => $e,
        };
    }

    public static function passo(string $check): string
    {
        return match ($check) {
            'CC-01' => __('Product price', 'kat3x-cart-check'),
            'CC-02' => __('Role of the test', 'kat3x-cart-check'),
            'CC-03' => __('Coupon', 'kat3x-cart-check'),
            'CC-04' => __('Change by another component', 'kat3x-cart-check'),
            'CC-05' => __('Fees', 'kat3x-cart-check'),
            'CC-06' => __('Taxes', 'kat3x-cart-check'),
            'CC-07' => __('Packages', 'kat3x-cart-check'),
            'CC-08' => __('Shipping rate', 'kat3x-cart-check'),
            'CC-09' => __('Shipping destination', 'kat3x-cart-check'),
            'CC-11' => __('Total', 'kat3x-cart-check'),
            'CC-12' => __('Expected total', 'kat3x-cart-check'),
            'CC-13' => __('Checkout', 'kat3x-cart-check'),
            'CC-14' => __('Read-only check', 'kat3x-cart-check'),
            default => $check,
        };
    }

    public static function rimedio(string $check): string
    {
        return match ($check) {
            'CC-01' => __('Check the product or the variation and its price in the catalogue.', 'kat3x-cart-check'),
            'CC-02' => __('Check the role and the price list that another plugin assigns to it.', 'kat3x-cart-check'),
            'CC-03' => __('Check the coupon conditions, its dates and the products it covers.', 'kat3x-cart-check'),
            'CC-04' => __('Compare the rules of your plugins on the same cart.', 'kat3x-cart-check'),
            'CC-05' => __('Check which plugin adds fees or changes prices in the cart.', 'kat3x-cart-check'),
            'CC-06' => __('Check the tax class, the destination and the rounding in the tax settings.', 'kat3x-cart-check'),
            'CC-07' => __('Check the products and the plugin that splits the cart into packages.', 'kat3x-cart-check'),
            'CC-08' => __('Check the shipping zone, the country and the method chosen.', 'kat3x-cart-check'),
            'CC-09' => __('Fill in the destination of the test, or check the zones and their methods.', 'kat3x-cart-check'),
            'CC-11' => __('Read the steps marked Not seen or Needs review, then run the test again.', 'kat3x-cart-check'),
            'CC-12' => __('Check the currency first, then the steps that change the amount.', 'kat3x-cart-check'),
            'CC-13' => __('Use a tested setup, or ask for a check of this one.', 'kat3x-cart-check'),
            'CC-14' => __('Run the test again on a copy of the site and check the step that tried to write.', 'kat3x-cart-check'),
            default => '',
        };
    }

    /** An amount of the report as text: digits of the minor units with the currency code, without rounding. */
    public static function importo(mixed $v): string
    {
        if (!is_array($v) || !isset($v['minor'], $v['scala'])) { return '-'; }
        $m = (string) $v['minor']; $neg = str_starts_with($m, '-'); $m = ltrim($m, '-');
        $s = (int) $v['scala'];
        $m = str_pad($m, $s + 1, '0', STR_PAD_LEFT);
        $testo = $s > 0 ? substr($m, 0, -$s) . wc_get_price_decimal_separator() . substr($m, -$s) : $m;
        return ($neg ? '-' : '') . $testo . ' ' . (string) ($v['valuta'] ?? '');
    }

    /** The sentence of one element. */
    public static function frase(array $el): string
    {
        $v = self::importo($el['valore'] ?? null);
        $p = $el['parametri'] ?? [];
        $n = is_int($el['valore'] ?? null) ? (int) $el['valore'] : 0;
        return match ((string) $el['messaggio']) {
            /* translators: %s: amount with currency code. */
            'prezzo_prodotto' => sprintf(__('The product price is %s per unit.', 'kat3x-cart-check'), $v),
            /* translators: %s: amount with currency code. */
            'prezzo_variante' => sprintf(__('The price of the selected variation is %s per unit.', 'kat3x-cart-check'), $v),
            /* translators: 1: line number, 2: amount with currency code. */
            'subtotale_riga' => sprintf(__('Line %1$d comes to %2$s before discounts.', 'kat3x-cart-check'), (int) ($p['riga'] ?? 0), $v),
            'prezzo_non_letto' => __('Not seen: the price of this product or variation could not be read.', 'kat3x-cart-check'),
            /* translators: %s: amount with currency code, with sign. */
            'cambio_da_aggancio' => sprintf(__('Another component changed this price by %s. Not seen: which rule did it.', 'kat3x-cart-check'), $v),
            'ruolo_letto' => __('The test uses your own role, so the prices read are the prices of this role.', 'kat3x-cart-check'),
            'ruolo_non_cambia' => __('No other plugin changes product prices here, so the role of the test does not change them.', 'kat3x-cart-check'),
            'ruolo_non_leggibile' => __('Not seen: another plugin can change prices by role, and the price of the chosen role cannot be read without logging in as that role.', 'kat3x-cart-check'),
            'coupon_assente' => __('This test has no coupon.', 'kat3x-cart-check'),
            /* translators: %s: amount with currency code. */
            'coupon_applicato' => sprintf(__('The coupon takes %s off the test total.', 'kat3x-cart-check'), $v),
            'coupon_inesistente' => __('This coupon does not exist in the shop.', 'kat3x-cart-check'),
            'coupon_scaduto' => __('This coupon has expired, so it takes nothing off.', 'kat3x-cart-check'),
            'coupon_esaurito' => __('This coupon has reached its usage limit, so it takes nothing off.', 'kat3x-cart-check'),
            'coupon_sotto_il_minimo' => __('The cart is below the minimum spend of this coupon, so it takes nothing off.', 'kat3x-cart-check'),
            'coupon_sopra_il_massimo' => __('The cart is above the maximum spend of this coupon, so it takes nothing off.', 'kat3x-cart-check'),
            'coupon_nessuna_riga_idonea' => __('No product of the test is covered by this coupon.', 'kat3x-cart-check'),
            'coupon_regole_esterne_non_lette' => __('Not seen: another plugin can change coupons, and its rules could not be read.', 'kat3x-cart-check'),
            'coupon_tipo_non_letto' => __('Not seen: this kind of coupon comes from another plugin and is not read in this version.', 'kat3x-cart-check'),
            'coupon_condizioni_non_lette' => __('Not seen: this coupon has conditions (categories, emails or limits per customer) that this version does not read.', 'kat3x-cart-check'),
            'coupon_righe_non_lette' => __('Not seen: the coupon cannot be computed while a line of the test is not read.', 'kat3x-cart-check'),
            'coupon_importo_illeggibile' => __('Not seen: the amount of this coupon could not be read.', 'kat3x-cart-check'),
            'quote_non_lette' => __('Not seen: another plugin works on the cart while WooCommerce computes it (fees or prices), and the test does not run it.', 'kat3x-cart-check'),
            'nessuna_quota' => __('No plugin adds fees to the cart, so there are no fees.', 'kat3x-cart-check'),
            /* translators: %d: number of packages. */
            'pacchi_trovati' => sprintf(_n('The test found %d package.', 'The test found %d packages.', $n, 'kat3x-cart-check'), $n),
            'spedizione_non_necessaria' => __('This test cart does not need shipping.', 'kat3x-cart-check'),
            'mancano_dati_destinazione' => __('More information is needed to look up shipping rates.', 'kat3x-cart-check'),
            'tariffe_cambiate_da_aggancio' => __('Another component removed, added or repriced shipping rates for this package. Not seen: which rule did it.', 'kat3x-cart-check'),
            'metodo_non_letto' => __('Not seen: a shipping method of this zone is not read in this version.', 'kat3x-cart-check'),
            'nessuna_tariffa' => __('The search finished and found no rate for this destination.', 'kat3x-cart-check'),
            'tariffa_non_scelta' => __('Not seen: choose the shipping rate of the test, there is more than one.', 'kat3x-cart-check'),
            /* translators: %s: amount with currency code. */
            'tariffa_scelta' => sprintf(__('The selected rate for this package is %s.', 'kat3x-cart-check'), $v),
            'destinazione_completa' => __('The destination of the test has what is needed to look up rates.', 'kat3x-cart-check'),
            'tasse_spente' => __('Taxes are turned off in the WooCommerce settings.', 'kat3x-cart-check'),
            'tasse_non_lette' => __('Not seen: the taxes of this test could not be computed.', 'kat3x-cart-check'),
            /* translators: 1: country code, 2: amount with currency code. */
            'tasse_paese' => sprintf(__('For %1$s the calculation includes %2$s of tax.', 'kat3x-cart-check'), (string) ($p['paese'] ?? ''), $v),
            'cassa_non_letta' => __('Not seen: the checkout page has neither the checkout block nor the checkout shortcode.', 'kat3x-cart-check'),
            'cassa_non_provata' => __('Not seen: this checkout mode has yet to be tested with this version of WooCommerce.', 'kat3x-cart-check'),
            /* translators: %s: classic or blocks. */
            'cassa_provata' => sprintf(__('Your shop uses the %s checkout. This calculation was compared with WooCommerce on synthetic carts for this version.', 'kat3x-cart-check'),
                ($p['modo'] ?? '') === 'blocks' ? __('block', 'kat3x-cart-check') : __('classic', 'kat3x-cart-check')),
            'sentinelle_assenti' => __('Not seen: the read-only check did not run.', 'kat3x-cart-check'),
            'prova_sospesa' => __('This test stopped after an attempted change was detected. The change was blocked.', 'kat3x-cart-check'),
            'nessun_tentativo' => __('During the test no database write, email or network request was attempted.', 'kat3x-cart-check'),
            /* translators: %s: amount with currency code. */
            'totale' => sprintf(__('The total for this test is %s.', 'kat3x-cart-check'), $v),
            'totale_incompleto' => __('Not seen: the total cannot be computed while a step is not read.', 'kat3x-cart-check'),
            'nessun_atteso' => __('No expected total was given.', 'kat3x-cart-check'),
            'confronto_impossibile' => __('Not seen: the test total cannot be compared with the expected amount.', 'kat3x-cart-check'),
            'uguale_all_atteso' => __('The test total matches the expected amount.', 'kat3x-cart-check'),
            /* translators: %s: amount with currency code, with sign. */
            'diverso_dall_atteso' => sprintf(__('The test total differs from the expected amount by %s.', 'kat3x-cart-check'), $v),
            'conto_woocommerce_non_disponibile' => __('Not seen: WooCommerce could not compute the same cart in memory, so rules that other plugins apply in the cart are not seen.', 'kat3x-cart-check'),
            /* translators: 1: line number, 2: amount with currency code, with sign. */
            'cambio_nel_carrello' => sprintf(__('In the WooCommerce cart, line %1$d changes by %2$s. Not seen: which rule did it.', 'kat3x-cart-check'), (int) ($p['riga'] ?? 0), $v),
            /* translators: %s: amount with currency code. */
            'quota_nel_carrello' => sprintf(__('The calculation includes a fee of %s added by another plugin. Not seen: which rule adds it.', 'kat3x-cart-check'), $v),
            /* translators: %s: amount with currency code. */
            'totale_di_woocommerce' => sprintf(__('The WooCommerce cart computes %s for this test, but the plugin could not read every step that makes it.', 'kat3x-cart-check'), $v),
            /* translators: %s: amount with currency code. */
            'totale_confermato' => sprintf(__('The same cart computed by WooCommerce in memory also comes to %s.', 'kat3x-cart-check'), $v),
            /* translators: %s: amount with currency code, with sign. */
            'differenza_col_carrello' => sprintf(__('The WooCommerce cart differs from the steps of the plugin by %s. Not seen: which rule did it.', 'kat3x-cart-check'), $v),
            default => (string) $el['messaggio'],
        };
    }

    /** The closing sentence of every report. */
    public static function chiusura(): string
    {
        return __('This is the calculation made with the rules the plugin could read. It is not the price the checkout will charge.', 'kat3x-cart-check');
    }
}
