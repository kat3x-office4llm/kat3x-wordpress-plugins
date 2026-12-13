<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Public snapshots of a demo (S10 contract par. 6): the redacted result of a coherent run, approved by a person and
 * published outside this plugin. The plugin only reads them through a declared input. A snapshot that is not approved,
 * not coherent or not in the closed shape is never listed and never read. A snapshot that still carries a secret marker,
 * an internal host or a server path is withheld: nothing of it is returned (last guard of S10-C10).
 */
final class Istantanee
{
    public const FILTRO='kat3x_store_demo_istantanee';
    public const CHIAVI=['snapshot_ref','demo_ref','prodotto','release','zip_sha256','approvata','pubblicata_il','ricevuta_stato','conteggi','limiti'];
    private const DATA='/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D';
    private const SEGRETO='/SYN-SECRET-|PRIVATE KEY|\b(?:password|passwd|secret|api[_-]?key|token|bearer)\b\s*[:=]/i';
    private const HOST='/\blocalhost\b|\b127\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\b|\b10\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\b|\b192\.168\.[0-9]{1,3}\.[0-9]{1,3}\b|\b172\.(?:1[6-9]|2[0-9]|3[01])\.[0-9]{1,3}\.[0-9]{1,3}\b|\b[a-z0-9-]+\.(?:local|internal|lan|intranet)\b/i';
    private const PERCORSO='~(?:^|[\s"\'(=:])(?:/(?:home|root|var|etc|srv|opt|tmp|usr|Users|mnt)/|[A-Za-z]:[\\\\/])~';

    /** @param list<mixed> $voci @return list<array> the snapshots in the closed shape, approved and from a coherent run */
    public static function pubblicate(array $voci): array
    {
        return array_values(array_filter($voci,static fn($v): bool=>self::forma($v) && $v['approvata']===true && $v['ricevuta_stato']==='COERENTE'));
    }

    public static function pulita(array $v): bool
    {
        foreach (self::testi($v) as $t) {
            if (preg_match(self::SEGRETO,$t)===1 || preg_match(self::HOST,$t)===1 || preg_match(self::PERCORSO,$t)===1) { return false; }
        }
        return true;
    }

    /** What a read returns of a published snapshot: the closed fields, whether its release is still the current one, its sha. */
    public static function vista(array $v, array $ammesse): array
    {
        $corrente=false;
        foreach ($ammesse as $d) { if ($d['demo_ref']===$v['demo_ref'] && $d['prodotto']===$v['prodotto'] && $d['release']===$v['release']) { $corrente=true; } }
        $out=['snapshot_ref'=>$v['snapshot_ref'],'demo_ref'=>$v['demo_ref'],'prodotto'=>$v['prodotto'],'release'=>$v['release'],
            'zip_sha256'=>$v['zip_sha256'],'pubblicata_il'=>$v['pubblicata_il'],'ricevuta_stato'=>$v['ricevuta_stato'],
            'conteggi'=>$v['conteggi'],'limiti'=>$v['limiti'],'superata'=>!$corrente];
        $out['sha256']=Prodotto::shaCanonico($out);
        return $out;
    }

    /** The snapshot a listed demo points to: one of its current release first, otherwise the newest one, marked superseded. */
    public static function perDemo(array $demo, array $pubblicate, array $ammesse): ?array
    {
        $mie=array_values(array_filter($pubblicate,static fn($v)=>$v['demo_ref']===$demo['demo_ref'] && $v['prodotto']===$demo['prodotto'] && self::pulita($v)));
        if ($mie===[]) { return null; }
        usort($mie,static fn($a,$b)=>[(int)($b['release']===$demo['release']),$b['pubblicata_il'],$b['snapshot_ref']]<=>[(int)($a['release']===$demo['release']),$a['pubblicata_il'],$a['snapshot_ref']]);
        $v=self::vista($mie[0],$ammesse);
        return ['snapshot_ref'=>$v['snapshot_ref'],'release'=>$v['release'],'superata'=>$v['superata']];
    }

    private static function forma(mixed $v): bool
    {
        if (!is_array($v) || array_is_list($v)) { return false; }
        $chiavi=array_map('strval',array_keys($v)); $attese=self::CHIAVI; sort($chiavi); sort($attese);
        if ($chiavi!==$attese) { return false; }
        $conteggi=$v['conteggi'];
        $limiti=$v['limiti'];
        return is_string($v['snapshot_ref']) && preg_match(Prodotto::SNAPSHOT_REF,$v['snapshot_ref'])===1
            && is_string($v['demo_ref']) && preg_match(Prodotto::DEMO_REF,$v['demo_ref'])===1
            && is_string($v['prodotto']) && preg_match(Prodotto::SLUG_PRODOTTO,$v['prodotto'])===1
            && is_string($v['release']) && preg_match(Prodotto::RELEASE,$v['release'])===1
            && is_string($v['zip_sha256']) && preg_match(Prodotto::SHA,$v['zip_sha256'])===1
            && is_bool($v['approvata']) && is_string($v['pubblicata_il']) && preg_match(self::DATA,$v['pubblicata_il'])===1
            && in_array($v['ricevuta_stato'],['COERENTE','NON_COERENTE','SCADUTO','NON_DISPONIBILE','NON_VERIFICABILE','RIFIUTATA'],true)
            && is_array($conteggi) && count($conteggi)<=20
            && array_filter($conteggi,static fn($x,$k)=>!is_string($k) || preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$k)!==1 || !is_int($x) || $x<0,ARRAY_FILTER_USE_BOTH)===[]
            && is_array($limiti) && array_is_list($limiti) && count($limiti)<=8
            && array_filter($limiti,static fn($x)=>!is_string($x) || $x==='' || strlen($x)>200)===[];
    }

    /** @return list<string> every text of a snapshot, keys of the counts included */
    private static function testi(array $v): array
    {
        $t=[];
        array_walk_recursive($v,static function ($x,$k) use (&$t): void { $t[]=(string)$k; if (is_string($x)) { $t[]=$x; } });
        return $t;
    }

    /** The declared input as given: published or not. A read tells an unknown reference from an unpublished one. */
    public static function grezze(): array { return Prodotto::ingresso(self::FILTRO); }

    public static function leggi(): array { return self::pubblicate(self::grezze()); }
}
