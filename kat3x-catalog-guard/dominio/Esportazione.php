<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\CatalogGuard\Scheletro\Canonico;

final class Esportazione
{
    public static function cella(string $s): string
    {
        return preg_match('/^[=+\-@\t\r\n]/', $s) === 1 ? "'" . $s : $s;
    }

    public static function csv(array $result): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp stream only; no filesystem path is opened.
        $f = fopen('php://temp','w+');
        if ($f === false) { throw new \RuntimeException('temporary_unavailable'); }
        try {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://temp stream only; no filesystem path is opened.
            fwrite($f,"\xef\xbb\xbf");
            $columns = ['tipo','chiave','campo','riga_a','riga_b','valore_a','valore_b','classe_differenza','nota'];
            fputcsv($f,$columns,';','"','',"\r\n");
            foreach ($result['eccezioni'] as $e) {
                $values = [$e['tipo'],$e['chiave'],$e['campo']??'',implode(',',$e['righe_a']),implode(',',$e['righe_b']),
                    $e['a']??$e['valore_a']??'', $e['b']??$e['valore_b']??'', $e['classe_differenza']??'', $e['nota']??($e['lettura_alternativa']??'')];
                fputcsv($f,array_map(static fn($v): string => self::cella((string) $v),$values),';','"','',"\r\n");
            }
            rewind($f); return stream_get_contents($f);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream only; no filesystem path is opened.
        } finally { fclose($f); }
    }

    public static function resoconto(array $r): string
    {
        $r['release'] = \Kat3x\CatalogGuard\Scheletro\Fabbrica::leggi(dirname(__DIR__) . '/fabbrica.json')['product']['release'];
        $r['regole_digest'] = hash('sha256',Canonico::codifica($r['regole']));
        unset($r['ricevuta']);
        return json_encode($r, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }

    /** Default export policy only; runs after Ricevuta validates local string values, before signing. */
    public static function ricevuta(array $r): array
    {
        foreach ($r['result']['findings'] as &$f) {
            if ($f['field'] === 'name') {
                foreach (['expected','observed'] as $side) {
                    $value = $f[$side];
                    $f[$side] = ['omesso'=>true,'byte'=>strlen((string) $value)];
                    if ($f['kind'] === 'difference') { $f[$side]['classe_differenza'] = $f['classe_differenza'] ?? 'valore_diverso'; }
                }
            }
            unset($f['classe_differenza']);
        }
        unset($f);
        foreach ($r['observations'] as &$o) {
            $o['errors'] = array_values(array_intersect($o['errors'], ['timeout','http_5xx','rate_limited','truncated_payload','permission_denied']));
            $o['cache_hint'] = in_array($o['cache_hint'],['hit','miss','stale','assente'],true) ? $o['cache_hint'] : 'assente';
        }
        unset($o);
        $r['privacy'] = ['export_schema'=>'catalog-guard.export/0.1'];
        return $r;
    }
}
