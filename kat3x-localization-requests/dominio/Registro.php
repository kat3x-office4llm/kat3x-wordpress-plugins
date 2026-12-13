<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The language registry package (contract S1), read from its declared input and checked before any use (S13-C01). It is
 * a data package, never a list written in the code: languages, direction, fallback chain, plural forms and qualification
 * state come from it. A package that does not hold is refused as a whole (non_valido): no entry is repaired or guessed.
 *
 * Package: {"schema":"kat3x.registro-lingue/0.1","revisione","glossary_revision","policy_revision","voci":[...]}. Entry:
 * language_id (= bcp47), bcp47, wp_locale, variante, direzione (ltr|rtl), ripiego (chain of registry languages ending in
 * en; empty for en), plural_forms, stato_qualifica {interfaccia, documento}. The fingerprint is the sha256 of the bytes.
 */
final class Registro
{
    public const SCHEMA='kat3x.registro-lingue/0.1';
    public const MASSIMO_BYTE=262144;
    private const CHIAVI=['schema','revisione','glossary_revision','policy_revision','voci'];
    private const CHIAVI_VOCE=['language_id','bcp47','wp_locale','variante','direzione','ripiego','plural_forms','stato_qualifica'];
    public const STATI=['non_disponibile','in_qualifica','qualificata','sospesa'];

    /**
     * @return array{stato: string, sha256: ?string, voci: array<string, array>, revisione: ?string, glossary_revision: ?string}
     */
    public static function leggi(?string $bytes=null): array
    {
        $bytes ??= Fonti::registro();
        $vuoto=['stato'=>'assente','sha256'=>null,'voci'=>[],'revisione'=>null,'glossary_revision'=>null];
        if ($bytes===null) { return $vuoto; }
        $vuoto['stato']='non_valido';
        if (strlen($bytes)>self::MASSIMO_BYTE) { return $vuoto; }
        $sha=hash('sha256',$bytes);
        try { $p=json_decode($bytes,true,32,JSON_THROW_ON_ERROR); } catch (\JsonException $e) { return $vuoto; }
        $voci=self::valida($p);
        if ($voci===null) { return $vuoto; }
        return ['stato'=>'ok','sha256'=>$sha,'voci'=>$voci,'revisione'=>$p['revisione'],'glossary_revision'=>$p['glossary_revision']];
    }

    /** @return array<string, array>|null the entries by language, or null when the package does not hold */
    public static function valida(mixed $p): ?array
    {
        if (!is_array($p) || !self::chiavi($p,self::CHIAVI) || $p['schema']!==self::SCHEMA) { return null; }
        foreach (['revisione','glossary_revision','policy_revision'] as $k) {
            if (!is_string($p[$k]) || preg_match(Prodotto::ID,$p[$k])!==1) { return null; }
        }
        if (!is_array($p['voci']) || !array_is_list($p['voci']) || count($p['voci'])<1 || count($p['voci'])>200) { return null; }
        $voci=[];
        foreach ($p['voci'] as $v) {
            if (!is_array($v) || !self::chiavi($v,self::CHIAVI_VOCE) || !is_string($v['bcp47']) || preg_match(Prodotto::BCP47,$v['bcp47'])!==1
                || $v['language_id']!==$v['bcp47'] || isset($voci[$v['bcp47']])
                || !is_string($v['wp_locale']) || preg_match(Prodotto::WP_LOCALE,$v['wp_locale'])!==1
                || ($v['variante']!==null && (!is_string($v['variante']) || strlen($v['variante'])>40))
                || !in_array($v['direzione'],['ltr','rtl'],true)
                || ($v['plural_forms']!==null && (!is_string($v['plural_forms']) || strlen($v['plural_forms'])>200))
                || !is_array($v['ripiego']) || !array_is_list($v['ripiego']) || count($v['ripiego'])>8
                || !is_array($v['stato_qualifica']) || !self::chiavi($v['stato_qualifica'],['interfaccia','documento'])
                || !in_array($v['stato_qualifica']['interfaccia'],self::STATI,true) || !in_array($v['stato_qualifica']['documento'],self::STATI,true)) {
                return null;
            }
            $voci[$v['bcp47']]=$v;
        }
        if (!isset($voci['en']) || $voci['en']['ripiego']!==[]) { return null; }
        // Every fallback chain names registry languages only, without repeats or itself, and ends in en.
        foreach ($voci as $id=>$v) {
            if ($id==='en') { continue; }
            $chain=$v['ripiego'];
            if ($chain===[] || end($chain)!=='en' || in_array($id,$chain,true) || count(array_unique($chain))!==count($chain)) { return null; }
            foreach ($chain as $x) { if (!is_string($x) || !isset($voci[$x])) { return null; } }
        }
        return $voci;
    }

    private static function chiavi(array $v, array $attese): bool
    {
        $k=array_keys($v); sort($k); sort($attese);
        return $k===$attese;
    }
}
