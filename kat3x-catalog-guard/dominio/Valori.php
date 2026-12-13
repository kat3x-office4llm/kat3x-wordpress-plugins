<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Valori
{
    private static function centesimi(string $raw, string $decimal): ?int
    {
        $pattern = $decimal === '.' ? '/^[+-]?(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d{1,2})?$/D' : '/^[+-]?(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?$/D';
        if (preg_match($pattern, $raw) !== 1) { return null; }
        $normalized = str_replace($decimal === '.' ? ',' : '.', '', $raw);
        $negative = str_starts_with($normalized, '-');
        $parts = explode($decimal, ltrim($normalized, '+-'));
        // Bounded before integer arithmetic; rejects values that could overflow totals.
        if (strlen(ltrim($parts[0], '0')) > 13) { return null; }
        $cents = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
        return $negative ? -$cents : $cents;
    }

    public static function prezzo(string $raw, string $decimal): array
    {
        if (!in_array($decimal, ['.', ','], true)) { throw new \InvalidArgumentException('decimal_invalid'); }
        $raw = trim($raw);
        if ($raw === '') { return ['stato'=>'assente', 'valore'=>null]; }
        $value = self::centesimi($raw, $decimal);
        if ($value !== null) { return ['stato'=>'valido', 'valore'=>$value]; }
        $other = self::centesimi($raw, $decimal === '.' ? ',' : '.');
        if ($other !== null) { return ['stato'=>'lettura_ambigua', 'valore'=>null, 'lettura_alternativa'=>self::decimale($other), 'corretto'=>false, 'letture'=>[$raw,str_replace($decimal==='.'?',':'.','',$raw)]]; }
        return ['stato'=>'valore_illeggibile', 'valore'=>null];
    }

    public static function convenzione(array $values): string
    {
        $votes = ['.'=>0, ','=>0];
        foreach ($values as $raw) {
            $dot = self::centesimi(trim((string) $raw), '.'); $comma = self::centesimi(trim((string) $raw), ',');
            if ($dot !== null && $comma === null) { $votes['.']++; }
            if ($comma !== null && $dot === null) { $votes[',']++; }
        }
        return $votes[','] > $votes['.'] ? ',' : '.';
    }

    public static function intero(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') { return ['stato'=>'assente','valore'=>null]; }
        if (preg_match('/^[+-]?\d+$/D', $raw) !== 1 || strlen(ltrim($raw, '+-0')) > 15) { return ['stato'=>'valore_illeggibile','valore'=>null]; }
        return ['stato'=>'valido','valore'=>(int) $raw];
    }

    public static function stato(string $raw): array
    {
        $raw = Abbinamento::normalizza($raw);
        if ($raw === '') { return ['stato'=>'assente','valore'=>null]; }
        $table = ['1'=>'publish','pubblicato'=>'publish','publish'=>'publish','published'=>'publish',
            '0'=>'private','privato'=>'private','private'=>'private','-1'=>'draft','bozza'=>'draft','draft'=>'draft','pending'=>'pending','in attesa'=>'pending'];
        return isset($table[$raw]) ? ['stato'=>'valido','valore'=>$table[$raw]] : ['stato'=>'valore_illeggibile','valore'=>null];
    }

    public static function decimale(int $cents): string
    {
        return ($cents < 0 ? '-' : '') . intdiv(abs($cents), 100) . '.' . str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function data(string $raw, string $zone): ?string
    {
        if ($raw==='') { return null; }
        try { $d=new \DateTimeImmutable($raw,new \DateTimeZone($zone)); }
        catch (\Throwable $e) { throw new \InvalidArgumentException('date_invalid'); }
        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
    public static function effettivo(array $r, string $at): ?int
    {
        $now=(new \DateTimeImmutable($at))->getTimestamp();
        $from=empty($r['sale_from'])?null:(new \DateTimeImmutable($r['sale_from']))->getTimestamp();
        $to=empty($r['sale_to'])?null:(new \DateTimeImmutable($r['sale_to']))->getTimestamp();
        return $r['sale_price']!==null && ($from===null || $now>=$from) && ($to===null || $now<=$to) ? $r['sale_price'] : $r['regular_price'];
    }
    public static function cambioOra(string $day): bool
    {
        $z=new \DateTimeZone('Europe/Rome');$a=new \DateTimeImmutable($day.' 00:00:00',$z);
        return $a->getOffset()!==$a->modify('+1 day')->getOffset();
    }

    public static function nome(string $a, string $b): array
    {
        if (class_exists('\Normalizer') && \Normalizer::normalize($a, \Normalizer::FORM_C) === \Normalizer::normalize($b, \Normalizer::FORM_C)) { return ['solo_normalizzazione_unicode', '']; }
        if (trim($a) === trim($b)) { return ['solo_spazi_ai_bordi','']; }
        $lower = static fn(string $s): string => function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower(strtr($s, ['À'=>'à','È'=>'è','É'=>'é','Ì'=>'ì','Ò'=>'ò','Ù'=>'ù']));
        if ($lower($a) === $lower($b)) { return ['solo_maiuscole','']; }
        return ['valore_diverso', class_exists('\Normalizer') ? '' : 'normalizzazione_non_disponibile'];
    }
}
