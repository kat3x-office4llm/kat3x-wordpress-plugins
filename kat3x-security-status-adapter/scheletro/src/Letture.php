<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Letture
{
    private const ERRORI = ['timeout', 'http_5xx', 'rate_limited', 'truncated_payload', 'permission_denied'];

    /** Il trasporto restituisce pacchetti con id pagina, totale e record con identità generica.
     * Massimo tre riletture dopo il tentativo iniziale; nessuna rete è incorporata.
     */
    public static function leggi(string $source, callable $pagina, callable $watermark, array $dependencies, array $independentOf): array
    {
        for ($tentativo = 0; $tentativo <= 3; $tentativo++) {
            $prima = $watermark();
            $obs = ['source' => $source, 'independent_of' => $independentOf, 'dependencies' => $dependencies,
                'read_at' => gmdate('Y-m-d\TH:i:s\Z'), 'pages_expected' => 0, 'pages_read' => 0,
                'page_ids' => [], 'records_seen' => 0, 'records_unique' => 0, 'records_total' => null,
                'duplicates_dropped' => 0, 'http_status' => [], 'errors' => [], 'watermark' => null,
                'watermark_before' => $prima, 'watermark_after' => null, 'retries' => $tentativo,
                'cache_hint' => null, 'permission_scope' => null, 'records' => [], 'complete' => false];
            $attese = 1; $seen = [];
            for ($numero = 1; $numero <= $attese; $numero++) {
                try { $p = $pagina($numero, $tentativo); }
                catch (\Throwable $e) { $p = ['error' => 'timeout']; }
                if (!is_array($p)) { $p = ['error' => 'truncated_payload']; }
                $status = $p['http_status'] ?? 200;
                $obs['http_status'][] = $status;
                $errore = $p['error'] ?? ($status === 429 ? 'rate_limited' : ($status >= 500 ? 'http_5xx' : ($status === 401 || $status === 403 ? 'permission_denied' : null)));
                if ($errore !== null) {
                    $obs['errors'][] = in_array($errore, self::ERRORI, true) ? $errore : 'truncated_payload';
                    if ($errore === 'permission_denied') { $obs['permission_scope'] = $p['permission_scope'] ?? 'source'; }
                    break;
                }
                if (!isset($p['page'], $p['pages_expected'], $p['records_total'], $p['records']) || !is_int($p['page']) || !is_int($p['pages_expected']) || !is_int($p['records_total']) || !is_array($p['records']) || $p['pages_expected'] < 1 || $p['pages_expected'] > 100000 || $p['records_total'] < 0 || $p['page'] < 1 || $p['page'] > $p['pages_expected']) {
                    $obs['errors'][] = 'truncated_payload'; break;
                }
                if ($numero === 1) { $attese = $p['pages_expected']; $obs['records_total'] = $p['records_total']; }
                elseif ($attese !== $p['pages_expected'] || $obs['records_total'] !== $p['records_total']) { $obs['errors'][] = 'truncated_payload'; break; }
                $obs['pages_expected'] = $attese;
                $obs['page_ids'][] = $p['page'];
                foreach ($p['records'] as $record) {
                    if (!is_array($record) || !is_string($record['id'] ?? null)) { $obs['errors'][] = 'truncated_payload'; break 2; }
                    $obs['records_seen']++;
                    $id = 'id:' . $record['id'];
                    if (isset($seen[$id]) && Canonico::codifica($seen[$id]) !== Canonico::codifica($record)) { $obs['identity_ambiguous'] = true; }
                    $seen[$id] = $record;
                    $obs['records'][] = $record;
                }
            }
            $obs['pages_read'] = count(array_unique($obs['page_ids']));
            $obs['records_unique'] = count($seen);
            $ids = array_values(array_unique($obs['page_ids'])); sort($ids);
            $coperta = $obs['pages_expected'] > 0 && $ids === range(1, $obs['pages_expected']) && count($seen) === $obs['records_total'] && !$obs['errors'] && empty($obs['identity_ambiguous']);
            $obs['complete'] = $coperta;
            if ($coperta) { $obs['duplicates_dropped'] = $obs['records_seen'] - count($seen); $obs['records'] = array_values($seen); }
            $dopo = $watermark(); $obs['watermark_after'] = $dopo; $obs['watermark'] = $dopo;
            if ($prima === $dopo || $obs['errors']) { return $obs; }
        }
        return $obs;
    }
}
