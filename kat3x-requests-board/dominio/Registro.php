<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The register of requests (contract C1, C3, C4, C6). In 0.1.0 no part of this plugin writes it: registration, moderation
 * and state changes are not built yet. It is a declared input (the filter kat3x_requests_board_registro) given by whoever
 * sets the store up; absent, the board is empty and says so. Every public view is built from closed lists of fields,
 * never from the private record: account, e-mail, sites and any other field of the record never leave (S12-C04).
 */
final class Registro
{
    public const FILTRO='kat3x_requests_board_registro';
    public const FILTRO_RICEVUTE='kat3x_requests_board_ricevute';
    public const FILTRO_DIRITTI='kat3x_requests_board_diritti';
    public const DIRITTI=['richiesto','concesso','revocato','scaduto'];

    /**
     * The valid records of the declared input; a record without the required shape is left out (never repaired).
     * @param list<mixed>|null $voci
     * @return array{letto: bool, richieste: list<array>}
     */
    public static function valide(?array $voci): array
    {
        if ($voci===null) { return ['letto'=>false,'richieste'=>[]]; }
        $out=[]; $visti=[];
        foreach ($voci as $v) {
            if (!self::forma($v) || isset($visti[$v['id']])) { continue; }
            $visti[$v['id']]=true;
            $out[]=$v;
        }
        return ['letto'=>true,'richieste'=>$out];
    }

    private static function forma(mixed $v): bool
    {
        if (!is_array($v) || array_is_list($v)) { return false; }
        $storia=$v['storia']??null; $ricevute=$v['ricevute']??[];
        $okStoria=is_array($storia) && array_is_list($storia) && count($storia)<=20
            && array_filter($storia,static fn($s)=>!is_array($s) || !in_array($s['stato']??null,Prodotto::STATI,true)
                || !is_string($s['data']??null) || preg_match(Prodotto::DATA,$s['data'])!==1)===[];
        return is_string($v['id']??null) && preg_match(Prodotto::ID,$v['id'])===1
            && Prodotto::testo($v['titolo']??null,1,120) && Prodotto::testo($v['riassunto']??'',0,2000)
            && in_array($v['stato_pubblico']??null,Prodotto::STATI,true)
            && in_array($v['moderazione']??null,Prodotto::MODERAZIONE,true)
            && is_string($v['data_registrazione']??null) && preg_match(Prodotto::DATA,$v['data_registrazione'])===1
            && is_int($v['voti_verificati']??null) && $v['voti_verificati']>=0
            && is_int($v['account_ref']??null) && $v['account_ref']>0
            && is_bool($v['consenso_attribuzione']??null)
            && (($v['alias']??null)===null || Prodotto::testo($v['alias'],1,60))
            && $okStoria && is_array($ricevute) && array_is_list($ricevute) && count($ricevute)<=20;
    }

    /** The register as read now through the declared input. */
    public static function leggi(): array
    {
        return self::valide(Prodotto::ingresso(self::FILTRO));
    }

    /** Only moderated and published requests are public (S12-C01, S12-C02). */
    public static function pubblica(array $r): bool
    {
        return $r['moderazione']==='pubblicata';
    }

    /** «Idea by» only with explicit consent, as an alias (S12-C21). */
    public static function ideatoDa(array $r): ?string
    {
        return $r['consenso_attribuzione']===true && is_string($r['alias']??null) ? $r['alias'] : null;
    }

    /** The board entry: exactly five fields (S12-C01). */
    public static function voce(array $r): array
    {
        return ['id'=>$r['id'],'titolo'=>$r['titolo'],'stato_pubblico'=>$r['stato_pubblico'],
            'data_registrazione'=>$r['data_registrazione'],'voti_verificati'=>$r['voti_verificati']];
    }

    /**
     * The page of a published request (contract C2 requests.get, C4): moderated summary, state and its history with dates,
     * «idea by» if consented, and only the receipts that exist in the declared list of receipts (S12-C27). No delivery date,
     * and the answer says that the state is not a commitment (S12-C08).
     * @param list<mixed>|null $ricevute declared receipts: {riferimento, sha256}
     */
    public static function pagina(array $r, ?array $ricevute): array
    {
        $esistenti=[];
        foreach ($ricevute??[] as $x) {
            if (is_array($x) && is_string($x['riferimento']??null) && preg_match(Prodotto::RIFERIMENTO,$x['riferimento'])===1
                && is_string($x['sha256']??null) && preg_match(Prodotto::SHA,$x['sha256'])===1) {
                $esistenti[$x['riferimento']]=$x['sha256'];
            }
        }
        $prove=[];
        foreach ($r['ricevute']??[] as $rif) {
            if (is_string($rif) && isset($esistenti[$rif]) && !in_array($rif,array_column($prove,'riferimento'),true)) {
                $prove[]=['riferimento'=>$rif,'sha256'=>$esistenti[$rif]];
            }
        }
        $storia=array_map(static fn($s)=>['stato'=>$s['stato'],'data'=>$s['data']],$r['storia']);
        return self::voce($r)+['riassunto'=>$r['riassunto']??'','storia'=>$storia,'ideato_da'=>self::ideatoDa($r),
            'ricevute'=>$prove,'stato_e_un_impegno'=>false];
    }

    /**
     * The state of the free preview right of one request, as S08 gives it through the declared input (contract C2
     * requests.own). Absent input: non_verificabile; present without an entry: non_richiesto.
     * @param list<mixed>|null $diritti
     */
    public static function diritto(string $id, ?array $diritti): string
    {
        if ($diritti===null) { return 'non_verificabile'; }
        foreach ($diritti as $d) {
            if (is_array($d) && ($d['id']??null)===$id && in_array($d['stato']??null,self::DIRITTI,true)) { return $d['stato']; }
        }
        return 'non_richiesto';
    }
}
