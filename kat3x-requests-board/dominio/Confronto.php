<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The comparison of a need with the store catalogue (S04) and with the open public requests (contract C5, S12-C11..C13).
 * The catalogue is a declared input (the filter kat3x_requests_board_catalogo, a picture of S04); when it is absent the
 * comparison is NON_VERIFICABILE and never «no duplicate». Words of four letters or more, a few common words left out;
 * two texts are similar when they share at least two words and at least half of the shorter one. Nothing is written.
 */
final class Confronto
{
    public const FILTRO_CATALOGO='kat3x_requests_board_catalogo';
    private const COMUNI=['with','that','this','from','have','need','want','would','plugin','plugins','store','shop','della','delle',
        'degli','sono','come','anche','serve','vorrei','questo','questa','nella','dello','fuer','eine','einen','oder','pour','avec',
        'dans','para','como','sobre','richiesta','request'];

    /** @return list<string> */
    public static function parole(string $t): array
    {
        $t=function_exists('mb_strtolower') ? mb_strtolower($t,'UTF-8') : strtolower($t);
        $p=preg_split('/[^\p{L}\p{N}]+/u',$t,-1,PREG_SPLIT_NO_EMPTY);
        $p=array_filter(is_array($p)?$p:[],static fn(string $w): bool=>(function_exists('mb_strlen')?mb_strlen($w,'UTF-8'):strlen($w))>=4 && !in_array($w,self::COMUNI,true));
        $p=array_values(array_unique($p));
        sort($p,SORT_STRING);
        return $p;
    }

    public static function simili(string $a, string $b): bool
    {
        $x=self::parole($a); $y=self::parole($b);
        if ($x===[] || $y===[]) { return false; }
        $comuni=count(array_intersect($x,$y));
        return $comuni>=2 && $comuni*2>=min(count($x),count($y));
    }

    /** The valid catalogue entries of the declared input, or null when it is absent. */
    public static function catalogo(?array $voci): ?array
    {
        if ($voci===null) { return null; }
        $out=[];
        foreach ($voci as $v) {
            if (is_array($v) && is_string($v['product_ref']??null) && preg_match(Prodotto::RIFERIMENTO,$v['product_ref'])===1
                && Prodotto::testo($v['titolo']??null,1,120) && Prodotto::testo($v['descrizione']??'',0,2000)) {
                $out[]=['product_ref'=>$v['product_ref'],'titolo'=>$v['titolo'],'descrizione'=>$v['descrizione']??''];
            }
        }
        return $out;
    }

    /**
     * @param list<array> $richieste valid register records
     * @return array{candidati_catalogo: list<array>, richieste_simili: list<array>, suggerimento: string, confronto_catalogo: string}
     */
    public static function confronta(string $bisogno, ?array $catalogo, array $richieste): array
    {
        $candidati=[];
        foreach ($catalogo??[] as $p) {
            if (self::simili($bisogno,$p['titolo'].' '.$p['descrizione'])) { $candidati[]=['product_ref'=>$p['product_ref'],'titolo'=>$p['titolo']]; }
        }
        $simili=[];
        foreach ($richieste as $r) {
            if (Registro::pubblica($r) && !in_array($r['stato_pubblico'],Prodotto::CHIUSI,true)
                && self::simili($bisogno,$r['titolo'].' '.($r['riassunto']??''))) {
                $simili[]=['id'=>$r['id'],'titolo'=>$r['titolo'],'stato_pubblico'=>$r['stato_pubblico']];
            }
        }
        $suggerimento=$simili!==[] ? 'VOTA_O_UNISCI' : ($candidati!==[] ? 'USA_PRODOTTO' : 'NESSUNO');
        return ['candidati_catalogo'=>array_slice($candidati,0,20),'richieste_simili'=>array_slice($simili,0,20),'suggerimento'=>$suggerimento,
            'confronto_catalogo'=>$catalogo===null?'NON_VERIFICABILE':'VERIFICATO'];
    }
}
