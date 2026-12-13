<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Csv
{
    public const MAX_BYTES = 5242880;
    public const MAX_ROWS = 10000;

    public static function leggi(string $bytes): array
    {
        if (strlen($bytes) > self::MAX_BYTES) { throw new \InvalidArgumentException('file_too_large'); }
        $facts = ['sha256' => hash('sha256', $bytes), 'byte' => strlen($bytes), 'codifica' => 'UTF-8',
            'bom' => str_starts_with($bytes, "\xef\xbb\xbf"), 'a_capo' => str_contains($bytes, "\r\n") ? 'CRLF' : 'LF'];
        $text = $facts['bom'] ? substr($bytes, 3) : $bytes;
        if (preg_match('//u', $text) !== 1) {
            if (!function_exists('iconv')) { throw new \InvalidArgumentException('encoding_unsupported'); }
            $text = @iconv('Windows-1252', 'UTF-8', $text);
            if (!is_string($text)) { throw new \InvalidArgumentException('encoding_invalid'); }
            $facts['codifica'] = 'Windows-1252';
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp stream only; no filesystem path is opened.
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) { throw new \RuntimeException('temporary_unavailable'); }
        try {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://temp stream only; no filesystem path is opened.
            fwrite($stream, $text); rewind($stream);
            // Count parsed header cells: delimiters inside RFC4180 quotes do not split cells.
            $delimiter = ','; $best = 0;
            foreach ([',', ';', "\t"] as $candidate) {
                rewind($stream);
                $candidateHeader = fgetcsv($stream, 0, $candidate, '"', '');
                if ($candidateHeader === false) { throw new \InvalidArgumentException('header_missing'); }
                $count = count($candidateHeader);
                if ($count > $best) { $delimiter = $candidate; $best = $count; }
            }
            rewind($stream);
            $header = fgetcsv($stream, 0, $delimiter, '"', '');
            if (!$header || in_array(null, $header, true) || count(array_unique($header)) !== count($header)) { throw new \InvalidArgumentException('header_invalid'); }
            $rows = []; $line = 1 + substr_count(substr($text, 0, ftell($stream)), "\n");
            while (!feof($stream)) {
                $before = ftell($stream); $cells = fgetcsv($stream, 0, $delimiter, '"', ''); $after = ftell($stream);
                if ($cells === false) { break; }
                $start = $line;
                $line += substr_count(substr($text, $before, $after - $before), "\n");
                if ($cells === [null]) { continue; }
                if (count($cells) !== count($header)) { throw new \InvalidArgumentException('row_width_invalid'); }
                $rows[] = ['riga' => $start, 'celle' => array_combine($header, $cells)];
                if (count($rows) > self::MAX_ROWS) { throw new \InvalidArgumentException('row_limit_exceeded'); }
            }
            $facts += ['separatore' => $delimiter, 'righe_dati' => count($rows)];
            return ['intestazioni' => $header, 'righe' => $rows, 'fatti' => $facts];
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream only; no filesystem path is opened.
        } finally { fclose($stream); }
    }
}
