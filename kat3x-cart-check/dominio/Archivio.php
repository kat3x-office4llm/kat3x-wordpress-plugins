<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The only thing the plugin writes: the reduced result of the last test, in its own option, without autoload, only when
 * the administrator asks for it (Admin\Pagina, own nonce). No input of the test is kept: no coupon code, no postcode, no
 * city, no person; only the steps, their results, their receipts and the country. The option is removed on uninstall by
 * the code the generator wrote. Reading it never writes it.
 */
final class Archivio
{
    public const OPZIONE = 'kat3x_cart_check_ultima_prova';
    public const SCHEMA = 'kat3x-cart-check.ultima-prova/0.1';
    /** Declared ceilings of contract 0.1. */
    public const ELEMENTI = 128;
    public const PASSI = 64;
    public const TETTO = 32768;

    /** The reduced form of one result of Conto; null if it cannot fit the ceiling even without checkpoints. */
    public static function riduci(array $r, array $cassa): ?array
    {
        $limiti = [];
        $el = array_slice($r['elements'], 0, self::ELEMENTI);
        $passi = array_slice($r['checkpoints'], 0, self::PASSI);
        if (count($r['elements']) > self::ELEMENTI) { $limiti[] = 'elementi_oltre_il_tetto'; }
        if (count($r['checkpoints']) > self::PASSI) { $limiti[] = 'passi_oltre_il_tetto'; }
        $versione = defined('WC_VERSION') ? (string) WC_VERSION : '';
        $out = [
            'schema' => self::SCHEMA,
            'contract' => Conto::CONTRATTO,
            'snapshot' => [
                'id' => 'cc-' . substr(hash('sha256', wp_generate_uuid4()), 0, 24),
                'osservato_utc' => gmdate('Y-m-d\TH:i:s\Z'),
                'modalita' => (string) ($cassa['modo'] ?? 'non_visto'),
                'versioni_qualificate' => array_keys(Estratto::QUALIFICATE),
                'versione_woocommerce' => $versione,
                'copertura' => empty($r['parziale']) && $limiti === [] ? 'completa_nel_raggio' : 'parziale',
                'limiti' => array_values(array_merge($limiti, array_map('strval', $r['motivi_parziale'] ?? []))),
            ],
            'sintesi' => (string) $r['sintesi'],
            'valuta' => (string) $r['valuta'],
            'scala' => (int) $r['scala'],
            'totale' => $r['totale'],
            'elements' => array_map([self::class, 'elemento'], $el),
            'checkpoints' => $passi,
        ];
        if (strlen((string) wp_json_encode($out)) > self::TETTO) {
            $out['checkpoints'] = [];
            $out['snapshot']['copertura'] = 'parziale';
            $out['snapshot']['limiti'][] = 'passi_tolti_per_il_tetto';
        }
        return strlen((string) wp_json_encode($out)) > self::TETTO ? null : $out;
    }

    /** One element, with only the keys of the contract: nothing else of the test travels into the option. */
    private static function elemento(array $e): array
    {
        $par = [];
        foreach (($e['parametri'] ?? []) as $k => $v) {
            if (in_array($k, ['riga', 'quantita', 'pacco', 'tipo', 'modo', 'metodo', 'metodi', 'conteggio', 'tolte', 'aggiunte', 'cambiate', 'paese', 'campi', 'atteso', 'scritture', 'http', 'posta', 'transient', 'tabelle', 'totale_woocommerce'], true)) {
                $par[$k] = is_int($v) ? $v : substr((string) $v, 0, 200);
            }
        }
        return ['id' => $e['id'], 'check_id' => $e['check_id'], 'tipo' => $e['tipo'], 'valore' => $e['valore'], 'unita' => $e['unita'],
            'esito' => $e['esito'], 'gravita' => $e['gravita'], 'messaggio' => $e['messaggio'], 'parametri' => $par, 'motivo' => $e['motivo'],
            'ricevuta' => $e['ricevuta']];
    }

    /** Explicit save of the administrator: replaces the previous test with this one, autoload off. */
    public static function conserva(array $r, array $cassa): bool
    {
        $ridotto = self::riduci($r, $cassa);
        if ($ridotto === null) { return false; }
        update_option(self::OPZIONE, $ridotto, false);
        return true;
    }

    /** The last saved test, or null. A value of another shape is treated as absent. */
    public static function ultima(): ?array
    {
        $s = get_option(self::OPZIONE, null);
        return is_array($s) && ($s['schema'] ?? null) === self::SCHEMA ? $s : null;
    }
}
