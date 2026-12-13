<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The second calculation: WooCommerce's own, on a NEW cart object built without its constructor, so that the cart
 * session is never initialised (no cookie, no persistent cart, no hook left behind). For the few milliseconds of the
 * calculation WooCommerce's session, customer and cart are replaced by objects in memory and then put back as they were.
 * It runs inside the sentinels of Prova (writes, HTTP and email blocked and counted). Its purpose is the comparison:
 * what the rules of other plugins do on the cart (prices set in the cart, fees, totals) shows as a difference with the
 * plugin's own calculation, at its point of the calculation and without a plugin name.
 */
final class Carrello
{
    /** WooCommerce's calculation of the validated input; ['stato' => 'letto'|'non_disponibile', ...]. */
    public static function conto(array $in, array $e): array
    {
        if (!class_exists('\WC_Cart') || !class_exists('\WC_Session') || !function_exists('WC')) {
            return ['stato' => 'non_disponibile', 'motivo' => 'woocommerce_assente'];
        }
        require_once __DIR__ . '/SessioneProva.php';
        $wc = WC();
        $prima = ['cart' => $wc->cart, 'session' => $wc->session, 'customer' => $wc->customer];
        $dec = (int) ($e['decimali'] ?? 2);
        try {
            $wc->session = new SessioneProva();
            if (($in['scelta'] ?? '') !== '') { $wc->session->set('chosen_shipping_methods', [0 => (string) $in['scelta']]); }
            $cliente = new \WC_Customer(0, false);
            foreach (['shipping', 'billing'] as $tipo) {
                $cliente->{'set_' . $tipo . '_country'}((string) $in['paese']);
                $cliente->{'set_' . $tipo . '_state'}((string) $in['stato']);
                $cliente->{'set_' . $tipo . '_postcode'}((string) $in['cap']);
                $cliente->{'set_' . $tipo . '_city'}((string) $in['citta']);
            }
            $wc->customer = $cliente;
            $cart = (new \ReflectionClass(\WC_Cart::class))->newInstanceWithoutConstructor();
            // What the constructor would set, without WC_Cart_Session::init(): no hook, no cookie, no persistent cart.
            $sessione = new \WC_Cart_Session($cart);
            $quote = new \WC_Cart_Fees();
            foreach (['session' => $sessione, 'fees_api' => $quote] as $nome => $valore) {
                $p = new \ReflectionProperty(\WC_Cart::class, $nome);
                $p->setValue($cart, $valore);
            }
            $wc->cart = $cart;
            $voci = [];
            foreach ($e['righe'] as $i => $r) {
                if (($r['stato'] ?? '') !== 'ok') { return ['stato' => 'non_disponibile', 'motivo' => 'righe_non_lette']; }
                $p = wc_get_product((int) ($r['variante'] ?? 0) > 0 ? (int) $r['variante'] : (int) $r['prodotto']);
                $chiave = 'k3xcc' . $i;
                $voci[$chiave] = ['key' => $chiave, 'product_id' => (int) ($r['padre'] ?? $r['prodotto']), 'variation_id' => (int) ($r['variante'] ?? 0),
                    'variation' => [], 'quantity' => (int) $r['quantita'], 'data' => $p, 'data_hash' => ''];
            }
            $cart->set_cart_contents($voci);
            // The coupon enters only when the plugin's own reading accepts it: WooCommerce's totals do not check a coupon again.
            if (is_array($e['coupon'] ?? null) && Conto::scontiCoupon($e, Conto::righe($e))['motivo'] === null) {
                $cart->set_applied_coupons([(string) $in['coupon']]);
            }
            $cart->calculate_totals();
            $righe = [];
            foreach ($cart->get_cart_contents() as $k => $v) {
                $righe[(int) substr((string) $k, 5)] = Estratto::minor(wc_format_decimal((string) ($v['line_subtotal'] ?? ''), $dec), $dec);
            }
            $metodi = $wc->session->get('chosen_shipping_methods');
            return ['stato' => 'letto',
                'righe' => $righe,
                'sconto' => Estratto::minor(wc_format_decimal((string) $cart->get_discount_total(), $dec), $dec),
                'quote' => Estratto::minor(wc_format_decimal((string) $cart->get_fee_total(), $dec), $dec),
                'spedizione' => Estratto::minor(wc_format_decimal((string) $cart->get_shipping_total(), $dec), $dec),
                'tasse' => Estratto::minor(wc_format_decimal((string) $cart->get_total_tax(), $dec), $dec),
                'totale' => Estratto::minor(wc_format_decimal((string) $cart->get_total('edit'), $dec), $dec),
                'metodo' => is_array($metodi) && isset($metodi[0]) ? (string) $metodi[0] : null];
        } catch (\Throwable $t) {
            return ['stato' => 'non_disponibile', 'motivo' => 'conto_interrotto', 'classe' => get_class($t)];
        } finally {
            $wc->cart = $prima['cart'];
            $wc->session = $prima['session'];
            $wc->customer = $prima['customer'];
        }
    }
}
