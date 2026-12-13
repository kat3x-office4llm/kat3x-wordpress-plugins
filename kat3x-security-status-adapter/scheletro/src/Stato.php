<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Stato
{
    public static function combinazione(array $ricevuta, array $compat): bool
    {
        $paths = $compat['combination_paths'] ?? [];
        if (!$paths || !array_key_exists('absent_value', $compat)) { return false; }
        foreach ($compat['combinations'] ?? [] as $combo) {
            $when = $combo['when'] ?? [];
            $keys = array_keys($when); $expected = $paths; sort($keys); sort($expected);
            if ($keys !== $expected || empty($combo['proof'])) { continue; }
            $ok = true;
            foreach ($paths as $path) {
                $value = $ricevuta;
                foreach (explode('.', $path) as $key) {
                    if (!is_array($value) || !array_key_exists($key, $value)) { $value = $compat['absent_value']; break; }
                    $value = $value[$key];
                }
                if ($value !== $when[$path]) { $ok = false; break; }
            }
            if ($ok) { return true; }
        }
        return false;
    }

    public static function coperta(array $o): bool
    {
        $n = $o['pages_expected'] ?? null; $ids = $o['page_ids'] ?? [];
        if (!is_int($n) || $n < 1 || !is_array($ids)) { return false; }
        foreach ($ids as $id) { if (!is_int($id) || $id < 1 || $id > $n) { return false; } }
        $unici = array_values(array_unique($ids)); sort($unici);
        return $unici === range(1, $n) && ($o['pages_read'] ?? null) === $n
            && is_int($o['records_total'] ?? null) && ($o['records_unique'] ?? null) === $o['records_total']
            && empty($o['errors']) && empty($o['identity_ambiguous']);
    }

    private static function indipendenti(array $a, array $b): bool
    {
        return ($a['source'] ?? '') !== ($b['source'] ?? '')
            && in_array($b['source'], $a['independent_of'] ?? [], true)
            && in_array($a['source'], $b['independent_of'] ?? [], true)
            && isset($a['dependencies'], $b['dependencies'])
            && is_array($a['dependencies']) && is_array($b['dependencies'])
            && count($a['dependencies']) > 0 && count($b['dependencies']) > 0
            && !array_intersect($a['dependencies'], $b['dependencies']);
    }

    /** comparison contiene soltanto valori osservati nei campi confrontabili scelti dal dominio. */
    public static function calcola(array $osservazioni, array $fatti = [], ?array $ricevuta = null, ?array $compat = null): array
    {
        $partial = []; $unknown = []; $stale = []; $denied = []; $conflict = [];
        $notObservable = array_values(array_unique($fatti['not_observable'] ?? []));
        foreach ($osservazioni as $o) {
            foreach ($o['errors'] ?? [] as $e) {
                if (in_array($e, ['timeout', 'http_5xx', 'rate_limited', 'truncated_payload'], true)) { $unknown[] = $e; }
                elseif ($e === 'permission_denied') {
                    if (($o['permission_scope'] ?? 'source') === 'source' && ($o['required'] ?? true)) { $denied[] = $e; }
                    else { $partial[] = $e; }
                } else { $unknown[] = 'truncated_payload'; }
            }
            if (!self::coperta($o)) {
                $partial[] = 'pages_missing';
                if (count($o['page_ids'] ?? []) !== count(array_unique($o['page_ids'] ?? []))) { $partial[] = 'pages_duplicated'; }
            }
            if (!array_key_exists('watermark_before', $o) || !array_key_exists('watermark_after', $o) || $o['watermark_before'] === null || $o['watermark_after'] === null) {
                $unknown[] = 'truncated_payload';
            } elseif ($o['watermark_before'] !== $o['watermark_after']) {
                $stale[] = 'watermark_moved';
                if (($o['retries'] ?? 0) >= 3) { $stale[] = 'retry_cap_reached'; }
            }
            if (!empty($o['identity_ambiguous'])) { $partial[] = 'identity_ambiguous'; }
            if (!empty($o['permission_elements'])) { $partial[] = 'permission_denied'; }
            $notObservable = array_merge($notObservable, $o['not_observable'] ?? []);
        }
        $pair = false;
        for ($i = 0; $i < count($osservazioni); $i++) {
            for ($j = $i + 1; $j < count($osservazioni); $j++) {
                $a = $osservazioni[$i]; $b = $osservazioni[$j];
                if (!self::indipendenti($a, $b)) { continue; }
                $pair = true;
                if (!array_key_exists('comparison', $a) || !array_key_exists('comparison', $b)) { $unknown[] = 'truncated_payload'; continue; }
                if (self::coperta($a) && self::coperta($b) && Canonico::codifica($a['comparison']) !== Canonico::codifica($b['comparison'])) { $conflict[] = 'independent_disagree'; }
            }
        }
        if (count($osservazioni) < 2) { $partial[] = 'single_observation'; }
        elseif (!$pair) { $partial[] = 'same_dependency'; }
        if (!empty($fatti['identity_ambiguous'])) { $partial[] = 'identity_ambiguous'; }
        if ($notObservable) { $partial[] = 'field_excluded'; }
        if (!empty($fatti['permission_elements'])) { $partial[] = 'permission_denied'; }
        if (!empty($fatti['import_uncovered'])) { $partial[] = 'import_partial'; }
        $state = 'verified'; $reasons = [];
        foreach (['denied' => $denied, 'unknown' => $unknown, 'stale' => $stale, 'conflict' => $conflict, 'partial' => $partial] as $candidate => $list) {
            if ($list) { $state = $candidate; $reasons = $list; break; }
        }
        if ($ricevuta !== null && $compat !== null && !self::combinazione($ricevuta, $compat)) { $reasons[] = 'combo_unknown'; }
        return ['state' => $state, 'state_reasons' => array_values(array_unique($reasons)), 'not_observable' => array_values(array_unique($notObservable))];
    }
}
