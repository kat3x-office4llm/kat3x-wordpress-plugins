<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Pages for people, built from the same public data as the machine reads.
 * Order: the customer's problem, what it does, what it does not do, an example,
 * requirements, price from the shop server, buy, first guide. Plain words only.
 */
final class Scheda
{
    public const ORDINE = ['problema', 'cosa_fa', 'cosa_non_fa', 'esempio', 'requisiti_e_compatibilita', 'prezzo', 'acquista', 'prima_guida'];

    private static function sezione(string $id, string $title, string $body): string
    {
        return '<section data-sezione="' . esc_attr($id) . '"><h3>' . esc_html($title) . '</h3>' . $body . '</section>';
    }

    private static function paragrafo(string $text): string { return '<p>' . esc_html($text) . '</p>'; }

    /** Product sheet. $data is the `data` of a successful catalog-get. */
    public static function html(array $data): string
    {
        $t = $data['testi'];
        $c = $data['compatibility'];
        $requirements = $t['requisiti'] !== '' ? $t['requisiti'] . ' ' : '';
        $requirements .= sprintf(
            /* translators: %s: lowest WordPress version. */
            __('It needs WordPress %s or newer and WooCommerce.', 'kat3x-store-catalog'),
            (string) ($c['requires_wp'] ?? '?')
        );
        $requirements .= ' ' . ($c['tested_wp'] !== [] && $c['tested_wc'] !== []
            ? sprintf(
                /* translators: 1: WordPress versions, 2: WooCommerce versions. */
                __('We tried it on WordPress %1$s and on WooCommerce %2$s.', 'kat3x-store-catalog'),
                implode(', ', $c['tested_wp']),
                implode(', ', $c['tested_wc'])
            )
            : __('We have not tried it on a test shop yet.', 'kat3x-store-catalog'));
        $comm = $data['commercial'];
        $price = $comm['prezzo'] === null
            ? __('Price not available yet.', 'kat3x-store-catalog')
            : sprintf(
                /* translators: 1: price read from the shop, 2: currency. */
                __('Price: %1$s %2$s', 'kat3x-store-catalog'),
                (string) $comm['prezzo'],
                (string) ($comm['valuta'] ?? '')
            );
        $buy = $data['acquistabile'] === true && is_string($comm['url'])
            ? '<p><a class="button" href="' . esc_url($comm['url']) . '">' . esc_html__('Buy this plugin', 'kat3x-store-catalog') . '</a></p>'
            : '<p><button type="button" class="button" disabled>' . esc_html__('Buy this plugin', 'kat3x-store-catalog') . '</button></p>'
                . self::paragrafo(__('You cannot buy this plugin yet.', 'kat3x-store-catalog'));
        $guide = is_array($data['guida']) && is_string($data['guida']['url'] ?? null) && str_starts_with($data['guida']['url'], 'https://')
            ? '<p><a href="' . esc_url($data['guida']['url']) . '">' . esc_html__('Read the first guide', 'kat3x-store-catalog') . '</a></p>'
            : self::paragrafo(__('The guide for this version is not ready yet.', 'kat3x-store-catalog'));
        $out = '<article class="kat3x-store-catalog-scheda" data-prodotto="' . esc_attr((string) $data['product_id']) . '">';
        $out .= '<h2>' . esc_html((string) $data['name']) . '</h2>';
        $out .= self::sezione('problema', __('The problem it solves', 'kat3x-store-catalog'), self::paragrafo($t['problema']));
        $out .= self::sezione('cosa_fa', __('What it does', 'kat3x-store-catalog'), self::paragrafo($t['cosa_fa']));
        $out .= self::sezione('cosa_non_fa', __('What it does not do', 'kat3x-store-catalog'), self::paragrafo($t['cosa_non_fa']));
        $out .= self::sezione('esempio', __('An example', 'kat3x-store-catalog'), self::paragrafo($t['esempio']));
        $out .= self::sezione('requisiti_e_compatibilita', __('What you need', 'kat3x-store-catalog'), self::paragrafo($requirements));
        $out .= self::sezione('prezzo', __('Price', 'kat3x-store-catalog'), self::paragrafo($price));
        $out .= self::sezione('acquista', __('Buy', 'kat3x-store-catalog'), $buy);
        $out .= self::sezione('prima_guida', __('First guide', 'kat3x-store-catalog'), $guide);
        return $out . '</article>';
    }

    /** Comparison page: the shop owner's interest is stated first, every fact shows its source. */
    public static function confronto(array $data): string
    {
        $out = '<div class="kat3x-store-catalog-confronto">';
        $out .= '<p data-sezione="conflitto_interessi">' . esc_html__('The people who run this shop also sell these plugins. Check the sources before you choose.', 'kat3x-store-catalog') . '</p>';
        $out .= '<table><thead><tr><th>' . esc_html__('Fact', 'kat3x-store-catalog') . '</th>';
        foreach ($data['prodotti'] as $row) { $out .= '<th>' . esc_html((string) ($row['name'] ?? $row['product_id'])) . '</th>'; }
        $out .= '</tr></thead><tbody>';
        $keys = $data['prodotti'] === [] ? [] : array_keys($data['prodotti'][0]['fatti']);
        foreach ($keys as $key) {
            $out .= '<tr><td>' . esc_html((string) $key) . '</td>';
            foreach ($data['prodotti'] as $row) {
                $fact = $row['fatti'][$key] ?? ['stato' => 'UNKNOWN'];
                if (isset($fact['fonte']) && is_array($fact['fonte'])) {
                    $out .= '<td>' . esc_html((string) $fact['valore']) . ' <span data-fonte="' . esc_attr((string) $fact['fonte']['source_id']) . '">'
                        . esc_html(sprintf(
                            /* translators: %s: source name. */
                            __('Source: %s', 'kat3x-store-catalog'),
                            (string) $fact['fonte']['source_id']
                        )) . '</span></td>';
                } else {
                    $out .= '<td>' . esc_html__('Not known: no source yet.', 'kat3x-store-catalog') . '</td>';
                }
            }
            $out .= '</tr>';
        }
        return $out . '</tbody></table></div>';
    }

    /** Shortcode [kat3x_store_catalog id="..." lingua="en"]: the same data as the public read. */
    public static function shortcode(mixed $atts): string
    {
        $atts = shortcode_atts(['id' => '', 'lingua' => 'en'], is_array($atts) ? $atts : [], 'kat3x_store_catalog');
        $result = (new Prodotto())->esegui('catalog-get', ['product_id' => (string) $atts['id'], 'locale' => (string) $atts['lingua']]);
        if ($result['status'] !== 'OK') {
            return '<p class="kat3x-store-catalog-messaggio">' . esc_html(Prodotto::messaggio((string) $result['status'])) . '</p>';
        }
        return self::html($result['data']);
    }
}
