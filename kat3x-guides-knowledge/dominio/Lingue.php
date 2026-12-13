<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Language registry: which languages may be asked for, their direction and their fallback. No translation happens here. */
final class Lingue
{
    public const OPZIONE='kat3x_guides_knowledge_lingue';
    public const FORMA='/^[a-z]{2,3}(?:-[A-Z][a-z]{3})?(?:-(?:[A-Z]{2}|\d{3}))?$/D';

    public static function predefinito(): array
    {
        $out=[['codice'=>'en','direzione'=>'ltr','ripiego'=>null]];
        foreach (['it','de','fr','es'] as $l) { $out[]=['codice'=>$l,'direzione'=>'ltr','ripiego'=>'en']; }
        return ['nome'=>'kat3x-guides-lingue','versione'=>'0.1.0','lingue'=>$out];
    }

    public static function valido(mixed $r): bool
    {
        if (!is_array($r) || !is_string($r['nome']??null) || !is_string($r['versione']??null) || !is_array($r['lingue']??null) || $r['lingue']===[]) { return false; }
        $codes=[];
        foreach ($r['lingue'] as $l) {
            if (!is_array($l) || !is_string($l['codice']??null) || preg_match(self::FORMA,$l['codice'])!==1 || !in_array($l['direzione']??null,['ltr','rtl'],true)) { return false; }
            $codes[]=$l['codice'];
        }
        foreach ($r['lingue'] as $l) { if (($l['ripiego']??null)!==null && !in_array($l['ripiego'],$codes,true)) { return false; } }
        return count(array_unique($codes))===count($codes);
    }

    public static function registro(): array
    {
        $r=get_option(self::OPZIONE,null);
        return self::valido($r)?$r:self::predefinito();
    }

    /** BCP47 code or WordPress locale (it_IT) to the registry code; null when the form is wrong. */
    public static function forma(mixed $code): ?string
    {
        if (!is_string($code) || strlen($code)>35) { return null; }
        $code=str_replace('_','-',$code);
        return preg_match(self::FORMA,$code)===1?$code:null;
    }

    /** The registry code for a well formed code: exact, else its primary language; null when not registered. */
    public static function codice(string $code): ?string
    {
        $codes=array_column(self::registro()['lingue'],'codice');
        if (in_array($code,$codes,true)) { return $code; }
        $primary=explode('-',$code)[0];
        return in_array($primary,$codes,true)?$primary:null;
    }

    /** Requested language first, then its fallbacks, without loops. */
    public static function catena(string $code): array
    {
        $map=array_column(self::registro()['lingue'],'ripiego','codice'); $out=[];
        while ($code!==null && !in_array($code,$out,true)) { $out[]=$code; $code=$map[$code]??null; }
        return $out;
    }

    public static function direzione(string $code): string
    {
        foreach (self::registro()['lingue'] as $l) { if ($l['codice']===$code) { return $l['direzione']; } }
        return 'ltr';
    }

    /** Adds or replaces one language in the registry (WP-CLI, manage_woocommerce). */
    public static function aggiungi(string $codice, string $direzione, ?string $ripiego): array
    {
        if (!Prodotto::permesso()) { return ['esito'=>'NEGATO','motivo'=>'permission_denied']; }
        $r=self::registro(); $r['lingue']=array_values(array_filter($r['lingue'],static fn($l)=>$l['codice']!==$codice));
        $r['lingue'][]=['codice'=>$codice,'direzione'=>$direzione,'ripiego'=>$ripiego];
        if (!self::valido($r)) { return ['esito'=>'NEGATO','motivo'=>'registro_non_valido']; }
        if (get_option(self::OPZIONE,null)===null) { add_option(self::OPZIONE,$r,'',false); } else { update_option(self::OPZIONE,$r,false); }
        return ['esito'=>'REGISTRATA','lingue'=>array_column($r['lingue'],'codice')];
    }

    public static function elimina(): void { delete_option(self::OPZIONE); }
}
