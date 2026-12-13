<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The functions of the product, as the abilities call them. Every answer has the shape of the output schema of its ability
 * in dominio/abilities.json: the good one, the empty one and every error. WordPress already checks the input against the
 * input schema; the same closed checks run here too, so a direct call cannot pass what the schema refuses. The optional
 * arguments let the pure tests give the declared inputs directly; in WordPress they come from the filters.
 */
final class Letture
{
    /** requests-search: the published requests, filtered by text and state, a page at a time (S12-C01). */
    public static function cerca(mixed $input=[], ?array $registro=null): array
    {
        $input=$input??[];
        $vuoto=['stato'=>'INPUT_INVALID','richieste'=>[],'totale'=>0,'pagina'=>1,'copertura'=>'non_letto'];
        if (!is_array($input) || ($input!==[] && array_is_list($input)) || array_diff(array_map('strval',array_keys($input)),['testo','stato','pagina','per_pagina'])!==[]
            || (array_key_exists('testo',$input) && !Prodotto::testo($input['testo'],1,100))
            || (array_key_exists('stato',$input) && !in_array($input['stato'],Prodotto::STATI,true))
            || (array_key_exists('pagina',$input) && (!is_int($input['pagina']) || $input['pagina']<1 || $input['pagina']>1000))
            || (array_key_exists('per_pagina',$input) && (!is_int($input['per_pagina']) || $input['per_pagina']<1 || $input['per_pagina']>50))) {
            return $vuoto;
        }
        $reg=Registro::valide($registro??Prodotto::ingresso(Registro::FILTRO));
        $testo=isset($input['testo']) ? (function_exists('mb_strtolower') ? mb_strtolower($input['testo'],'UTF-8') : strtolower($input['testo'])) : null;
        $trovate=array_values(array_filter($reg['richieste'],static function (array $r) use ($input,$testo): bool {
            if (!Registro::pubblica($r)) { return false; }
            if (isset($input['stato']) && $r['stato_pubblico']!==$input['stato']) { return false; }
            if ($testo===null) { return true; }
            $dove=$r['titolo'].' '.($r['riassunto']??'');
            $dove=function_exists('mb_strtolower') ? mb_strtolower($dove,'UTF-8') : strtolower($dove);
            return str_contains($dove,$testo);
        }));
        usort($trovate,static fn($a,$b)=>[$b['data_registrazione'],$a['id']]<=>[$a['data_registrazione'],$b['id']]);
        $pagina=$input['pagina']??1; $per=$input['per_pagina']??20;
        $voci=array_map([Registro::class,'voce'],array_slice($trovate,($pagina-1)*$per,$per));
        return ['stato'=>'OK','richieste'=>$voci,'totale'=>count($trovate),'pagina'=>$pagina,
            'copertura'=>$reg['richieste']===[]?'registro_vuoto':'registro_letto'];
    }

    /**
     * requests-get: the page of one published request. Not published, hidden, of another account or inexistent: the same
     * NOT_FOUND answer, so the caller cannot tell them apart (S12-C02).
     */
    public static function leggi(mixed $input=[], ?array $registro=null, ?array $ricevute=null): array
    {
        $input=$input??[];
        if (!is_array($input) || array_keys($input)!==['id'] || !is_string($input['id']) || preg_match(Prodotto::ID,$input['id'])!==1) {
            return ['stato'=>'INPUT_INVALID','richiesta'=>null];
        }
        $reg=Registro::valide($registro??Prodotto::ingresso(Registro::FILTRO));
        foreach ($reg['richieste'] as $r) {
            if ($r['id']===$input['id'] && Registro::pubblica($r)) {
                return ['stato'=>'OK','richiesta'=>Registro::pagina($r,$ricevute??Prodotto::ingresso(Registro::FILTRO_RICEVUTE))];
            }
        }
        return ['stato'=>'NOT_FOUND','richiesta'=>null];
    }

    /** requests-match: catalogue candidates and similar open requests for a described need; nothing is written. */
    public static function confronta(mixed $input=[], ?array $registro=null, ?array $catalogo=null, bool $catalogoDato=false): array
    {
        $input=$input??[];
        if (!is_array($input) || array_keys($input)!==['bisogno'] || !Prodotto::testo($input['bisogno'],10,2000)) {
            return ['stato'=>'INPUT_INVALID','candidati_catalogo'=>[],'richieste_simili'=>[],'suggerimento'=>'NESSUNO','confronto_catalogo'=>'NON_VERIFICABILE'];
        }
        $reg=Registro::valide($registro??Prodotto::ingresso(Registro::FILTRO));
        $cat=Confronto::catalogo($catalogoDato ? $catalogo : Prodotto::ingresso(Confronto::FILTRO_CATALOGO));
        return ['stato'=>'OK']+Confronto::confronta($input['bisogno'],$cat,$reg['richieste']);
    }

    /**
     * requests-own: the requests of the account that calls, also not yet moderated, with moderation, «idea by» and the state
     * of the free preview right read from S08 (declared input). Never a request of another account.
     */
    public static function proprie(mixed $input=[], ?int $account=null, ?array $registro=null, ?array $diritti=null, bool $dirittiDati=false): array
    {
        $input=$input??[];
        if (!is_array($input) || ($input!==[] && array_is_list($input)) || array_diff(array_map('strval',array_keys($input)),['stato'])!==[]
            || (array_key_exists('stato',$input) && !in_array($input['stato'],Prodotto::STATI,true))) {
            return ['stato'=>'INPUT_INVALID','richieste'=>[]];
        }
        $account??=function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        if ($account<1) { return ['stato'=>'OK','richieste'=>[]]; }
        $reg=Registro::valide($registro??Prodotto::ingresso(Registro::FILTRO));
        $dir=$dirittiDati ? $diritti : Prodotto::ingresso(Registro::FILTRO_DIRITTI);
        $out=[];
        foreach ($reg['richieste'] as $r) {
            if ($r['account_ref']!==$account) { continue; }
            if (isset($input['stato']) && $r['stato_pubblico']!==$input['stato']) { continue; }
            $out[]=['id'=>$r['id'],'titolo'=>$r['titolo'],'stato_pubblico'=>$r['stato_pubblico'],'moderazione'=>$r['moderazione'],
                'data_registrazione'=>$r['data_registrazione'],'ideato_da'=>Registro::ideatoDa($r),'diritto_anteprima'=>Registro::diritto($r['id'],$dir)];
        }
        return ['stato'=>'OK','richieste'=>array_slice($out,0,100)];
    }
}
