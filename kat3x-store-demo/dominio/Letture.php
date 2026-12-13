<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The three reads of the product, as the abilities call them. Every answer has the shape of the output schema of its
 * ability in dominio/abilities.json, the good one, the empty one and every error. WordPress already checks the input
 * against the input schema; the same closed checks run here too, so a direct call cannot pass what the schema refuses.
 */
final class Letture
{
    /** demo-list: the demos of the catalogue, optionally only those in one language. */
    public static function elenco(mixed $input=[], ?array $catalogo=null, ?array $istantanee=null): array
    {
        $input=$input??[];
        if (!is_array($input) || array_diff(array_keys($input),['lingua'])!==[]
            || (array_key_exists('lingua',$input) && !in_array($input['lingua'],Prodotto::LINGUE,true))) {
            return ['stato'=>'INPUT_INVALID','demos'=>[],'scartate'=>[],'copertura'=>'non_letto'];
        }
        $catalogo??=Catalogo::leggi();
        $pubblicate=Istantanee::pubblicate($istantanee??Istantanee::grezze());
        $demos=[];
        foreach ($catalogo['ammesse'] as $d) {
            if (isset($input['lingua']) && !in_array($input['lingua'],$d['lingue'],true)) { continue; }
            $snap=Istantanee::perDemo($d,$pubblicate,$catalogo['ammesse']);
            // No demo can start in 0.1: the start check is off (D-S10-01) and the demo runner is not part of this plugin.
            $demos[]=['demo_ref'=>$d['demo_ref'],'prodotto'=>$d['prodotto'],'release'=>$d['release'],'zip_sha256'=>$d['zip_sha256'],
                'compiti'=>$d['compiti'],'lingue'=>$d['lingue'],'stato'=>$snap===null?'non_disponibile':'solo_istantanea','istantanea'=>$snap];
        }
        $vuoto=$catalogo['ammesse']===[] && $catalogo['scartate']===[];
        return ['stato'=>'OK','demos'=>$demos,'scartate'=>$catalogo['scartate'],'copertura'=>$vuoto?'catalogo_vuoto':'catalogo_letto'];
    }

    /** demo-start-allowed: off until D-S10-01 (the answer does not depend on the input). */
    public static function avvio(mixed $input=[]): array
    {
        return Avvio::risposta();
    }

    /**
     * demo-result-read: one published snapshot by its opaque reference. An unknown reference is the declared empty answer
     * (no snapshot); a reference that exists but is not published is refused with NOT_PUBLISHED; a published snapshot that
     * is not clean is WITHHELD. $istantanee is the declared input as given (published or not).
     */
    public static function risultato(mixed $input=[], ?array $catalogo=null, ?array $istantanee=null): array
    {
        $input=$input??[];
        if (!is_array($input) || array_keys($input)!==['snapshot_ref'] || !is_string($input['snapshot_ref'])
            || preg_match(Prodotto::SNAPSHOT_REF,$input['snapshot_ref'])!==1) {
            return ['stato'=>'INPUT_INVALID','istantanea'=>null];
        }
        $grezze=$istantanee??Istantanee::grezze();
        $esiste=array_filter($grezze,static fn($v)=>is_array($v) && ($v['snapshot_ref']??null)===$input['snapshot_ref'])!==[];
        if (!$esiste) { return ['stato'=>'OK','istantanea'=>null]; }
        $trovate=array_values(array_filter(Istantanee::pubblicate($grezze),static fn($v)=>$v['snapshot_ref']===$input['snapshot_ref']));
        if (count($trovate)!==1) { return ['stato'=>'NOT_PUBLISHED','istantanea'=>null]; }
        if (!Istantanee::pulita($trovate[0])) { return ['stato'=>'WITHHELD','istantanea'=>null]; }
        $catalogo??=Catalogo::leggi();
        return ['stato'=>'OK','istantanea'=>Istantanee::vista($trovate[0],$catalogo['ammesse'])];
    }
}
