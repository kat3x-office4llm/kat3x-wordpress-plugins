<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * One test of a cart, in memory. The input is validated BEFORE any reading of the shop (type, allowed list, size);
 * while the shop is read the plugin's own sentinels are on: every database write, outgoing HTTP request and email
 * attempted by any code in that window is BLOCKED and counted, and a count above zero suspends the test (CC-14).
 * A write of a transient (a temporary cache entry in the options table, for example WooCommerce's cache versions) is
 * blocked too, but counted apart: it does not suspend the test. Only the verb and the table of a blocked write are kept.
 * Nothing is saved here: saving the reduced result is a separate, explicit action (Archivio::conserva).
 */
final class Prova
{
    private const SCRITTURA = '/^\s*(?:INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP|TRUNCATE|RENAME)\b/i';
    private const TRANSIENT = "/^\s*(?:INSERT|UPDATE|DELETE|REPLACE)\b[^;]*options`?\s[^;]*'_(?:site_)?transient_/i";
    private static array $conta = ['scritture' => 0, 'transient' => 0, 'http' => 0, 'posta' => 0];
    /** Verb and table of the blocked writes (at most 5), never values. */
    private static array $tabelle = [];
    private static bool $attive = false;

    /** The input of the test, closed: unknown keys, wrong types or sizes are refused before the calculation. */
    public static function valida(mixed $in): array|\WP_Error
    {
        $no = static fn(string $c): \WP_Error => new \WP_Error('invalid_input', $c);
        if (!is_array($in)) { return $no('ingresso_non_oggetto'); }
        $chiavi = ['righe', 'coupon', 'ruolo', 'paese', 'stato', 'cap', 'citta', 'scelta', 'atteso'];
        if (array_diff(array_keys($in), $chiavi) !== []) { return $no('chiave_sconosciuta'); }
        $righe = $in['righe'] ?? null;
        if (!is_array($righe) || $righe === [] || count($righe) > Estratto::RIGHE_MASSIME) { return $no('righe'); }
        $out = ['righe' => []];
        foreach (array_values($righe) as $r) {
            if (!is_array($r) || array_diff(array_keys($r), ['prodotto', 'variante', 'quantita']) !== []) { return $no('riga'); }
            $p = filter_var($r['prodotto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $v = filter_var($r['variante'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $q = filter_var($r['quantita'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            if ($p === false || $v === false || $q === false) { return $no('riga'); }
            $out['righe'][] = ['prodotto' => $p, 'variante' => $v, 'quantita' => $q];
        }
        foreach (['coupon' => 100, 'stato' => 40, 'cap' => 20, 'citta' => 60, 'scelta' => 60] as $k => $max) {
            $x = $in[$k] ?? '';
            if (!is_string($x) || strlen($x) > $max) { return $no($k); }
            $out[$k] = trim($x);
        }
        $paese = $in['paese'] ?? '';
        if (!is_string($paese) || ($paese !== '' && preg_match('/^[A-Z]{2}$/D', $paese) !== 1)) { return $no('paese'); }
        $out['paese'] = $paese;
        $ruolo = $in['ruolo'] ?? 'ospite';
        if (!is_string($ruolo) || ($ruolo !== 'ospite' && !array_key_exists($ruolo, wp_roles()->get_names()))) { return $no('ruolo'); }
        $out['ruolo'] = $ruolo;
        if (preg_match('/^[a-z0-9_-]{1,40}:\d{1,10}$/D', $out['scelta']) !== 1 && $out['scelta'] !== '') { return $no('scelta'); }
        $atteso = $in['atteso'] ?? '';
        if (!is_string($atteso)) { return $no('atteso'); }
        $atteso = trim($atteso);
        if ($atteso === '') { $out['atteso'] = null; }
        else {
            $m = preg_match('/^\d{1,9}(?:[.,]\d{1,4})?$/D', $atteso) === 1 ? Estratto::minor(str_replace(',', '.', $atteso), (int) wc_get_price_decimals()) : null;
            if ($m === null) { return $no('atteso'); }
            $out['atteso'] = $m;
        }
        return $out;
    }

    /** The sentinels: one write query, one HTTP request or one email in the window is blocked and counted. */
    public static function query(mixed $sql): mixed
    {
        if (!self::$attive || !is_string($sql) || preg_match(self::SCRITTURA, $sql) !== 1) { return $sql; }
        if (preg_match(self::TRANSIENT, $sql) === 1) { self::$conta['transient']++; return ''; }
        self::$conta['scritture']++;
        if (count(self::$tabelle) < 5 && preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP|TRUNCATE|RENAME)\b\W+(?:INTO\W+|FROM\W+|TABLE\W+)?`?([A-Za-z0-9_]{1,64})/i', $sql, $m) === 1) {
            // For the options table the name of the setting is kept too (at most 40 characters): it says which setting was touched.
            $nome = str_ends_with($m[2], 'options') && preg_match("/option_name`?\s*(?:=\s*|[^']*VALUES\s*\(\s*)'([A-Za-z0-9_.:-]{1,40})/i", $sql, $o) === 1 ? ':' . $o[1] : '';
            self::$tabelle[] = strtoupper($m[1]) . ' ' . $m[2] . $nome;
        }
        return '';
    }

    public static function http(mixed $pre): mixed
    {
        if (!self::$attive) { return $pre; }
        self::$conta['http']++;
        return new \WP_Error('kat3x_cart_check_rete_bloccata', 'blocked during the test');
    }

    public static function posta(mixed $pre): mixed
    {
        if (!self::$attive) { return $pre; }
        self::$conta['posta']++;
        return false;
    }

    /** The test: validated input -> extract (sentinels on) -> calculation. Returns the result of Conto, or a WP_Error. */
    public static function esegui(array $valido, ?string $orologio = null): array|\WP_Error
    {
        $orologio ??= gmdate('Y-m-d\TH:i:s\Z');
        self::$conta = ['scritture' => 0, 'transient' => 0, 'http' => 0, 'posta' => 0];
        self::$tabelle = [];
        add_filter('query', [self::class, 'query'], PHP_INT_MAX);
        add_filter('pre_http_request', [self::class, 'http'], PHP_INT_MAX);
        add_filter('pre_wp_mail', [self::class, 'posta'], PHP_INT_MAX);
        self::$attive = true;
        try {
            $e = Estratto::leggi($valido, $orologio);
            // The second calculation, WooCommerce's own on a cart in memory, inside the same sentinels (Carrello).
            $e['woocommerce'] = Carrello::conto($valido, $e);
        } catch (\Throwable $t) {
            return new \WP_Error('lettura_interrotta', 'lettura_interrotta');
        } finally {
            self::$attive = false;
            remove_filter('query', [self::class, 'query'], PHP_INT_MAX);
            remove_filter('pre_http_request', [self::class, 'http'], PHP_INT_MAX);
            remove_filter('pre_wp_mail', [self::class, 'posta'], PHP_INT_MAX);
        }
        $e['sentinelle'] = self::$conta + ['tabelle' => implode(',', array_unique(self::$tabelle))];
        return Conto::esegui($e);
    }
}
