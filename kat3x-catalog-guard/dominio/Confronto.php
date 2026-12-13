<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Kat3x\CatalogGuard\Scheletro\Piano;

final class Confronto
{
    public static function prepara(array $file, array $mapping, string $decimal): array
    {
        Abbinamento::valida($mapping, $file['intestazioni']);
        $rows = [];
        foreach ($file['righe'] as $row) {
            $raw = [];
            foreach (Abbinamento::campi() as $field) { $column=$mapping[$field]??null; $raw[$field]=$column===null || $column==='' ? '' : (string)$row['celle'][$column]; }
            if ($raw['chiave'] === '') { throw new \InvalidArgumentException('identity_invalid'); }
            $rows[] = ['chiave'=>$raw['chiave'], 'riga'=>$row['riga'], 'raw'=>$raw,
                'prezzo'=>Valori::prezzo($raw['prezzo'], $decimal), 'scorta'=>Valori::intero($raw['scorta']),
                'stato'=>Valori::stato($raw['stato']), 'nome'=>['stato'=>'valido','valore'=>$raw['nome']],
                'tipo'=>['stato'=>'valido','valore'=>$raw['tipo']], 'padre'=>['stato'=>'valido','valore'=>$raw['padre']],
                'saldo'=>Valori::prezzo($raw['saldo'],$decimal),
                'inizio_saldo'=>['stato'=>'valido','valore'=>$raw['inizio_saldo']],
                'fine_saldo'=>['stato'=>'valido','valore'=>$raw['fine_saldo']]];
        }
        $plan = Piano::prepara($rows, static fn(array $r): string => $r['chiave'], $mapping);
        return ['gruppi'=>array_map(static fn(array $g): array => array_column($g, 'value'), $plan['expected']), 'mapping_digest'=>$plan['mapping_digest']];
    }

    private static function limite(int|float $n): int
    {
        if (!is_int($n) || abs($n) > 9007199254740991) { throw new \InvalidArgumentException('numeric_range_exceeded'); }
        return $n;
    }

    private static function misura(array $row, string $metric): ?int
    {
        if ($row['scorta']['stato'] !== 'valido') { return null; }
        if ($metric === 'scorte') { return $row['scorta']['valore']; }
        if ($row['prezzo']['stato'] !== 'valido') { return null; }
        return self::limite($row['scorta']['valore'] * $row['prezzo']['valore']);
    }

    private static function somma(array $rows, string $metric): int
    {
        $n = 0;
        foreach ($rows as $row) { $n = self::limite($n + (self::misura($row, $metric) ?? 0)); }
        return $n;
    }

    private static function valore(array $r, string $f): ?string
    {
        $v = $r[$f]['valore'];
        return $v === null ? null : (in_array($f,['prezzo','saldo'],true) ? Valori::decimale($v) : (string) $v);
    }

    public static function confronta(array $a, array $b, array $ma, array $mb, string $da, string $db, bool $limiteCombinato=true, array $varianti=[]): array
    {
        if ($limiteCombinato && count($a['righe']) + count($b['righe']) > Csv::MAX_ROWS) { throw new \InvalidArgumentException('row_limit_exceeded'); }
        $pa = self::prepara($a, $ma, $da); $pb = self::prepara($b, $mb, $db);
        $ga = $pa['gruppi']; $gb = $pb['gruppi']; $keys = array_unique(array_merge(array_keys($ga), array_keys($gb)));
        $exceptions = []; $quadratura = []; $matched = 0; $notes = [];
        foreach (['scorte','valore_cent'] as $metric) {
            $quadratura[$metric] = ['totale_a'=>0,'totale_b'=>0,'differenza'=>0,'per_voce'=>[]];
        }
        foreach ($keys as $key) {
            $ra = $ga[$key] ?? []; $rb = $gb[$key] ?? [];
            $duplicate = count($ra) > 1 || count($rb) > 1;
            $base = ['chiave'=>(string) $key, 'righe_a'=>array_column($ra,'riga'), 'righe_b'=>array_column($rb,'riga')];
            $category = $duplicate ? 'chiavi_duplicate' : (!$ra ? 'solo_in_b' : (!$rb ? 'solo_in_a' : 'abbinate'));
            foreach (['scorte','valore_cent'] as $metric) {
                $sa = self::somma($ra,$metric); $sb = self::somma($rb,$metric);
                $q =& $quadratura[$metric];
                $q['totale_a'] = self::limite($q['totale_a'] + $sa); $q['totale_b'] = self::limite($q['totale_b'] + $sb);
                $bucket = $category;
                if ($category === 'abbinate' && (self::misura($ra[0],$metric) === null || self::misura($rb[0],$metric) === null)) { $bucket = 'non_confrontabili'; }
                $q['per_voce'][$bucket] = self::limite(($q['per_voce'][$bucket] ?? 0) + $sa - $sb);
                unset($q);
            }
            if ($duplicate) { $exceptions[] = ['tipo'=>'chiave_duplicata'] + $base; continue; }
            if (!$ra || !$rb) { $exceptions[] = ['tipo'=>$category] + $base; continue; }
            $matched++;
            foreach (array_diff(Abbinamento::campi(),['chiave']) as $field) {
                if ($field==='nome' && isset($varianti[$key])) { continue; }
                if (empty($ma[$field]) || empty($mb[$field])) { continue; }
                $x = $ra[0]; $y = $rb[0]; $invalid = false;
                foreach (['a'=>$x,'b'=>$y] as $side => $r) {
                    $state = $r[$field]['stato'];
                    if (in_array($state, ['lettura_ambigua','valore_illeggibile'], true)) {
                        $extra = ['valore_'.$side=>$r['raw'][$field]];
                        if ($state === 'lettura_ambigua') { $extra += ['lettura_alternativa'=>$r[$field]['lettura_alternativa'],'corretto'=>false,'letture'=>$r[$field]['letture']]; }
                        $exceptions[] = ['tipo'=>$state,'campo'=>$field] + $base + $extra; $invalid = true;
                    }
                }
                if ($invalid || $x[$field]['valore'] === $y[$field]['valore']) { continue; }
                $extra = ['a'=>self::valore($x,$field),'b'=>self::valore($y,$field)];
                if ($field === 'nome') {
                    [$class,$note] = Valori::nome($x['nome']['valore'],$y['nome']['valore']);
                    $extra += ['classe_differenza'=>$class,'nota'=>$note];
                    if ($note !== '') { $notes[] = $note; }
                }
                $exceptions[] = ['tipo'=>'valore_diverso','campo'=>$field] + $base + $extra;
            }
        }
        foreach ($quadratura as &$q) {
            $q['differenza'] = self::limite($q['totale_a'] - $q['totale_b']);
            if ($q['differenza'] !== array_sum($q['per_voce'])) { throw new \LogicException('reconciliation_failed'); }
        }
        unset($q);
        $notCompared=[];
        foreach (array_diff(Abbinamento::campi(),['chiave']) as $field) { if (empty($ma[$field]) || empty($mb[$field])) { $notCompared[]=$field; } }
        foreach (['scorte'=>['scorta'],'valore_cent'=>['prezzo','scorta']] as $metric=>$needed) {
            $missing=array_values(array_intersect($needed,$notCompared));
            if ($missing) { $quadratura[$metric]=['stato'=>'non_calcolabile','campi_mancanti'=>$missing,'totale_a'=>null,'totale_b'=>null,'differenza'=>null,'per_voce'=>[]]; }
        }
        $excludedA=Abbinamento::esclusi($a['intestazioni'],$ma);$excludedB=Abbinamento::esclusi($b['intestazioni'],$mb);
        $counts = [];
        foreach ($exceptions as $e) { $counts[$e['tipo']] = ($counts[$e['tipo']] ?? 0) + 1; }
        ksort($counts);
        return ['campi_non_confrontati'=>$notCompared,'not_observable'=>array_values(array_unique(array_merge($excludedA['not_observable'],$excludedB['not_observable']))),'colonne_ignorate'=>['a'=>$excludedA['colonne_ignorate'],'b'=>$excludedB['colonne_ignorate']],
            'eccezioni'=>$exceptions,'conteggi'=>$counts,'chiavi'=>['in_a'=>count($ga),'in_b'=>count($gb),'abbinate_uniche'=>$matched],
            'quadratura'=>$quadratura,'note'=>array_values(array_unique($notes)), 'file_a'=>$a['fatti'],'file_b'=>$b['fatti'],
            'abbinamento'=>['a'=>$ma,'b'=>$mb], 'mapping_digest'=>Abbinamento::digest(['a'=>$ma,'b'=>$mb]),
            'regole'=>['decimale_a'=>$da,'decimale_b'=>$db,'prezzi'=>'centesimi_interi','identita'=>'esatta']];
    }
}
