<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Canonico
{
    public static function codifica(mixed $valore): string
    {
        if ($valore === null) { return 'null'; }
        if (is_bool($valore)) { return $valore ? 'true' : 'false'; }
        if (is_int($valore) && $valore >= -9007199254740991 && $valore <= 9007199254740991) {
            return (string) $valore;
        }
        if (is_string($valore)) {
            try {
                return str_replace(chr(127), '\u007f', json_encode($valore, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
            } catch (\JsonException $e) { throw new \InvalidArgumentException('canonical_invalid'); }
        }
        if (is_array($valore) && array_is_list($valore)) {
            return '[' . implode(',', array_map([self::class, 'codifica'], $valore)) . ']';
        }
        if (is_array($valore) || $valore instanceof \stdClass) {
            $dati = (array) $valore;
            $chiavi = array_map('strval', array_keys($dati));
            foreach ($chiavi as $chiave) {
                if (preg_match('/[^\x00-\x7f]/', $chiave) === 1) { throw new \InvalidArgumentException('canonical_invalid'); }
            }
            usort($chiavi, static fn(string $a, string $b): int => strcmp($a, $b));
            $parti = [];
            foreach ($chiavi as $chiave) { $parti[] = self::codifica($chiave) . ':' . self::codifica($dati[$chiave]); }
            return '{' . implode(',', $parti) . '}';
        }
        throw new \InvalidArgumentException('canonical_invalid');
    }
}
