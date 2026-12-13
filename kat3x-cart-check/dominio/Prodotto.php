<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/Conto.php';
require_once __DIR__ . '/Estratto.php';
require_once __DIR__ . '/Prova.php';
require_once __DIR__ . '/Carrello.php';
require_once __DIR__ . '/Archivio.php';
require_once __DIR__ . '/Testi.php';

/**
 * Kat3x Cart Check 0.1.0: the test of a cart, for the administrator only (manage_options, checked here before any request
 * or state is read, also on a direct call of an ability). The two abilities read the last saved test and never compute or
 * save a new one: report-read gives the steps with their results, trace-read the checkpoints that link them.
 */
final class Prodotto
{
    public const ABILITY_REPORT = 'kat3x-cart-check/report-read';
    public const ABILITY_TRACE = 'kat3x-cart-check/trace-read';
    public const CHECK = ['CC-01', 'CC-02', 'CC-03', 'CC-04', 'CC-05', 'CC-06', 'CC-07', 'CC-08', 'CC-09', 'CC-10', 'CC-11', 'CC-12', 'CC-13', 'CC-14'];

    public static function permesso(): bool
    {
        return current_user_can('manage_options');
    }

    /** The entry of dominio/abilities.generato.php (written by the builder from dominio/abilities.json) for one ability. */
    public static function voce(string $nome): array
    {
        static $contratto = null;
        if ($contratto === null) { $contratto = \Kat3x\CartCheck\Scheletro\Abilities::leggiContratto(dirname(__DIR__)) ?? []; }
        foreach (($contratto['abilities'] ?? []) as $v) {
            if (is_array($v) && ($v['name'] ?? null) === $nome) { return $v; }
        }
        return ['title' => static fn(): string => $nome, 'description' => static fn(): string => $nome,
            'input_schema' => ['type' => 'object', 'additionalProperties' => false], 'output_schema' => ['type' => 'object']];
    }

    /** Entry point of the two abilities registered by the main file. Permission first, then the closed input. */
    public static function leggi(string $nome, mixed $input = null): array|\WP_Error
    {
        if (!self::permesso()) { return new \WP_Error('permission_denied', __('You do not have permission to read this report.', 'kat3x-cart-check')); }
        $in = $input === null ? [] : $input;
        if (!is_array($in)) { return new \WP_Error('invalid_input', __('This reading accepts only the fields of its schema.', 'kat3x-cart-check')); }
        $ammesse = $nome === self::ABILITY_TRACE ? ['locale', 'check_id', 'snapshot_id'] : ['locale'];
        if (array_diff(array_keys($in), $ammesse) !== []
            || (isset($in['locale']) && !in_array($in['locale'], ['it_IT', 'en_US'], true))
            || (isset($in['check_id']) && !in_array($in['check_id'], self::CHECK, true))
            || (isset($in['snapshot_id']) && (!is_string($in['snapshot_id']) || strlen($in['snapshot_id']) > 64))) {
            return new \WP_Error('invalid_input', __('This reading accepts only the fields of its schema.', 'kat3x-cart-check'));
        }
        $cambiata = isset($in['locale']) && $in['locale'] !== determine_locale() && switch_to_locale((string) $in['locale']);
        try {
            return match ($nome) {
                self::ABILITY_REPORT => self::rapporto(Archivio::ultima()),
                self::ABILITY_TRACE => self::traccia(Archivio::ultima(), $in['check_id'] ?? null, $in['snapshot_id'] ?? null),
                default => new \WP_Error('operation_unavailable', 'operation_unavailable'),
            };
        } finally {
            if ($cambiata) { restore_previous_locale(); }
        }
    }

    /** The report of a saved test, with the sentences in the current language. */
    public static function rapporto(?array $s): array
    {
        if ($s === null) {
            return ['contract' => Conto::CONTRATTO, 'status' => 'nessuna_prova', 'snapshot' => null, 'sintesi' => null, 'totale' => null, 'elements' => [], 'chiusura' => Testi::chiusura()];
        }
        $el = [];
        foreach ($s['elements'] as $e) {
            $e['messaggio'] = Testi::frase($e);
            unset($e['parametri']);
            $el[] = $e;
        }
        return ['contract' => Conto::CONTRATTO, 'status' => 'ok', 'snapshot' => $s['snapshot'], 'sintesi' => $s['sintesi'],
            'totale' => $s['totale'] === null ? null : ['minor' => (string) $s['totale'], 'scala' => (int) $s['scala'], 'valuta' => (string) $s['valuta']],
            'elements' => $el, 'chiusura' => Testi::chiusura()];
    }

    /** The checkpoints of a saved test; another snapshot id than the saved one says so instead of mixing two tests. */
    public static function traccia(?array $s, ?string $check, ?string $snapshot): array
    {
        if ($s === null) {
            return ['contract' => Conto::CONTRATTO, 'status' => 'nessuna_prova', 'snapshot' => null, 'checkpoints' => []];
        }
        if ($snapshot !== null && $snapshot !== ($s['snapshot']['id'] ?? null)) {
            return ['contract' => Conto::CONTRATTO, 'status' => 'istantanea_cambiata', 'snapshot' => $s['snapshot'], 'checkpoints' => []];
        }
        $perId = array_column($s['elements'], 'check_id', 'id');
        $passi = array_values(array_filter($s['checkpoints'], static fn($c) => $check === null || ($perId[$c['dopo_id']] ?? null) === $check));
        return ['contract' => Conto::CONTRATTO, 'status' => 'ok', 'snapshot' => $s['snapshot'], 'checkpoints' => $passi];
    }
}
