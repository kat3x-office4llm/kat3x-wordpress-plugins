<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Every setting of the index lives here, and only here.
 * Each value has a name, a provisional value, a source and one WordPress filter (kat3x_store_geo_<name>) to change it.
 * A filtered value outside its allowed form is ignored: the provisional value stays in force and the status says so.
 */
final class Impostazioni
{
    /** Provisional settings of the Senior (D13-140) and the two of the contract. Change them with the filters, never here in place. */
    public const PARAMETRI=[
        'approvazione_per_assistenti'=>['valore'=>false,'fonte'=>'D13-140','sostituisce'=>'D-S02-01','ammessi'=>[false]],
        'alias_llm_txt'=>['valore'=>'301','fonte'=>'D13-140','sostituisce'=>'D-S02-02','ammessi'=>['301','nessuno']],
        'llms_full_txt'=>['valore'=>false,'fonte'=>'D13-140','sostituisce'=>'D-S02-03','ammessi'=>[false]],
        'guide_stantie_nell_indice'=>['valore'=>false,'fonte'=>'D13-140','sostituisce'=>'D-S02-04','ammessi'=>[false,true]],
        'prezzi_di_terzi'=>['valore'=>false,'fonte'=>'D13-140','sostituisce'=>'D-S02-05','ammessi'=>[false,true]],
        'risposta_url_ritirato'=>['valore'=>410,'fonte'=>'D13-140','sostituisce'=>'D-S02-06','ammessi'=>[410,404]],
        'agenti_bloccati'=>['valore'=>[],'fonte'=>'D13-140','sostituisce'=>'D-S02-07','ammessi'=>'elenco'],
        'altro_indice'=>['valore'=>'farsi_da_parte','fonte'=>'D13-140','sostituisce'=>'X04','ammessi'=>['farsi_da_parte','servire']],
        'permesso_approvatore'=>['valore'=>'manage_options','fonte'=>'D13-140','sostituisce'=>'ruolo approvatore','ammessi'=>'permesso'],
        'pubblicazione_automatica_da_eventi'=>['valore'=>false,'fonte'=>'decisione del Founder del 12/12/2026','sostituisce'=>null,'ammessi'=>[true,false]],
        'revisioni_conservate'=>['valore'=>10,'fonte'=>'scelta della corsa 13-STORE-S02-COSTRUZIONE-R1','sostituisce'=>null,'ammessi'=>'intero_2_50'],
        // The store is global: no fixed list of five languages. A new language joins here, with no code change.
        'registro_lingue'=>['valore'=>['nome'=>'kat3x-store-geo-lingue','versione'=>'0.1.0','lingue'=>[
            ['codice'=>'en','direzione'=>'ltr','ripiego'=>null],
            ['codice'=>'it','direzione'=>'ltr','ripiego'=>'en'],
            ['codice'=>'de','direzione'=>'ltr','ripiego'=>'en'],
            ['codice'=>'fr','direzione'=>'ltr','ripiego'=>'en'],
            ['codice'=>'es','direzione'=>'ltr','ripiego'=>'en'],
        ]],'fonte'=>'integrazione del Senior sulle lingue (D13-142; decisione del Founder dell 8/11 sera)','sostituisce'=>'elenco chiuso di cinque lingue','ammessi'=>'registro'],
    ];
    public const BCP47='/^[a-z]{2,3}(?:-[A-Z][a-z]{3})?(?:-(?:[A-Z]{2}|[0-9]{3}))?$/D';

    /** Language codes of the registry, in order. */
    public static function lingue(): array { return array_column(self::valore('registro_lingue')['lingue'],'codice'); }

    /** Fallback of a registered language, or null. */
    public static function ripiego(string $codice): ?string
    {
        foreach (self::valore('registro_lingue')['lingue'] as $l) { if ($l['codice']===$codice) { return $l['ripiego']; } }
        return null;
    }

    public static function valore(string $nome): mixed
    {
        if (!isset(self::PARAMETRI[$nome])) { throw new \InvalidArgumentException('parametro_sconosciuto'); }
        $default=self::PARAMETRI[$nome]['valore'];
        $value=apply_filters('kat3x_store_geo_'.$nome,$default);
        return self::valido($nome,$value)?$value:$default;
    }

    /** True when a filter asked for a value that this release does not accept. */
    public static function rifiutato(string $nome): bool
    {
        $value=apply_filters('kat3x_store_geo_'.$nome,self::PARAMETRI[$nome]['valore']);
        return !self::valido($nome,$value);
    }

    public static function valido(string $nome, mixed $value): bool
    {
        $allowed=self::PARAMETRI[$nome]['ammessi'];
        return match ($allowed) {
            'elenco'=>is_array($value) && array_is_list($value) && count($value)<=50
                && array_filter($value,static fn($v)=>!is_string($v)||preg_match('/^[A-Za-z0-9 ._\/-]{2,60}$/D',$v)!==1)===[],
            'permesso'=>is_string($value) && preg_match('/^[a-z][a-z0-9_]{2,63}$/D',$value)===1 && !in_array($value,['read','exist','level_0'],true),
            'intero_2_50'=>is_int($value) && $value>=2 && $value<=50,
            'registro'=>self::registroValido($value),
            default=>in_array($value,$allowed,true),
        };
    }

    private static function registroValido(mixed $r): bool
    {
        if (!is_array($r) || array_keys($r)!==['nome','versione','lingue'] || !is_string($r['nome']) || !is_string($r['versione'])
            || !is_array($r['lingue']) || !array_is_list($r['lingue']) || $r['lingue']===[] || count($r['lingue'])>300) { return false; }
        $codes=[];
        foreach ($r['lingue'] as $l) {
            if (!is_array($l) || array_keys($l)!==['codice','direzione','ripiego'] || !is_string($l['codice']) || preg_match(self::BCP47,$l['codice'])!==1
                || !in_array($l['direzione'],['ltr','rtl'],true) || !($l['ripiego']===null || is_string($l['ripiego']))) { return false; }
            $codes[]=$l['codice'];
        }
        if (count(array_unique($codes))!==count($codes)) { return false; }
        foreach ($r['lingue'] as $l) { if ($l['ripiego']!==null && (!in_array($l['ripiego'],$codes,true) || $l['ripiego']===$l['codice'])) { return false; } }
        return true;
    }

    /** Every setting with its value in force, for the status page and the guide. */
    public static function tutte(): array
    {
        $out=[];
        foreach (self::PARAMETRI as $nome=>$p) {
            $out[$nome]=['valore'=>self::valore($nome),'provvisorio'=>$p['valore'],'fonte'=>$p['fonte'],'sostituisce'=>$p['sostituisce'],
                'filtro'=>'kat3x_store_geo_'.$nome,'valore_rifiutato'=>self::rifiutato($nome)];
        }
        return $out;
    }

    public static function permessoApprovatoreCap(): string { return (string)self::valore('permesso_approvatore'); }
}
