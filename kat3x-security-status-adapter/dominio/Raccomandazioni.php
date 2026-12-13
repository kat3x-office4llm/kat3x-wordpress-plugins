<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * security.recommendations 0.1.0: what a person should check, from a closed list of codes. Every recommendation asks for a
 * human action and names no tool that would act: capability_attuativa is always null, there is no command and no action link.
 * Two codes are read on the site itself (open registration, number of administrators against the profile threshold); the
 * others come from the security component's state.
 */
final class Raccomandazioni
{
    public const NOME=Prodotto::SLUG.'/recommendations';
    /** The gravity of each code (proposal of this release, declared in the report). */
    public const GRAVITA=['mfa_assente_amministratore'=>'alta','protezione_login_assente'=>'alta','fornitore_non_aggiornato'=>'alta',
        'registrazione_aperta'=>'media','amministratori_in_eccesso'=>'media'];

    /** Number of administrators of the site (a count, never a name). */
    private static function amministratori(): int
    {
        if (!function_exists('get_users')) { return 0; }
        return count(get_users(['role'=>'administrator','fields'=>'ID']));
    }

    public static function elenca(mixed $input=[]): array
    {
        if (Prodotto::ingresso(self::NOME,$input)===null) { return ['stato'=>'INPUT_INVALID']; }
        $l=Salute::lettura();
        $codici=[];
        if (isset($l['dati'])) {
            $d=$l['dati'];
            if ($d['mfa_amministratori']==='assente') { $codici[]='mfa_assente_amministratore'; }
            if ($d['protezione_login']==='assente') { $codici[]='protezione_login_assente'; }
            if ($d['fornitore_stato']==='non_aggiornato') { $codici[]='fornitore_non_aggiornato'; }
        }
        if (function_exists('get_option') && (string) get_option('users_can_register','0')==='1') { $codici[]='registrazione_aperta'; }
        $p=$l['profilo'] ?? Fonti::profilo();
        if ($p!==null && self::amministratori()>$p['soglia_amministratori']) { $codici[]='amministratori_in_eccesso'; }
        $guide=Fonti::guide();
        $racc=[];
        foreach ($codici as $c) {
            $racc[]=['codice'=>$c,'gravita'=>self::GRAVITA[$c],'azione_umana_richiesta'=>true,'capability_attuativa'=>null,'guida_ref'=>$guide[$c] ?? null];
        }
        $out=['stato'=>$l['stato'],'raccomandazioni'=>$racc,'observed_at'=>$l['dati']['observed_at'] ?? null,'coverage'=>$l['coverage']];
        if ($l['stato']==='NON_DISPONIBILE') { $out['codice_errore']='source_unavailable'; }
        return $out;
    }
}
