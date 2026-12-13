<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * security.health 0.1.0: the protection state of the site, reduced to closed values. The adapter does not protect anything:
 * the chosen security component does. Without its state the answer is NON_VERIFICABILE, never protetto; a broken state is
 * NON_DISPONIBILE with source_unavailable and without the original message; a state older than the profile window is STALE.
 */
final class Salute
{
    public const NOME=Prodotto::SLUG.'/security-health';

    /**
     * The shared reading of the three abilities: source, profile and freshness.
     * @return array{stato: string, coverage: string, dati?: array, profilo?: ?array}
     *   stato: OK, NON_VERIFICABILE (no source, provider inactive or absent, or no profile), STALE or NON_DISPONIBILE.
     */
    public static function lettura(): array
    {
        $s=Fonti::sorgente();
        if ($s['stato']==='assente') { return ['stato'=>'NON_VERIFICABILE','coverage'=>'nessuna']; }
        if ($s['stato']!=='ok') { return ['stato'=>'NON_DISPONIBILE','coverage'=>'nessuna']; }
        $d=$s['dati']; $p=Fonti::profilo();
        $completa=$d['protezione_login']!=='UNKNOWN' && $d['mfa_amministratori']!=='UNKNOWN' && $d['scartati']===0 && $p!==null;
        $out=['dati'=>$d,'profilo'=>$p,'coverage'=>$completa ? 'completa' : 'parziale'];
        if ($p===null || in_array($d['fornitore_stato'],['inattivo','assente'],true)) { return ['stato'=>'NON_VERIFICABILE']+$out; }
        if (time()-$d['quando']>$p['finestra_stale_s']) { return ['stato'=>'STALE']+$out; }
        return ['stato'=>'OK']+$out;
    }

    public static function leggi(mixed $input=[]): array
    {
        if (Prodotto::ingresso(self::NOME,$input)===null) { return ['stato'=>'INPUT_INVALID']; }
        $l=self::lettura();
        if ($l['stato']==='NON_DISPONIBILE') {
            return ['stato'=>'NON_DISPONIBILE','codice_errore'=>'source_unavailable','observed_at'=>null,'coverage'=>'nessuna'];
        }
        if (!isset($l['dati'])) {
            return ['stato'=>'NON_VERIFICABILE','fornitore_stato'=>'assente','protezione_login'=>'UNKNOWN','mfa_amministratori'=>'UNKNOWN',
                'observed_at'=>null,'coverage'=>'nessuna'];
        }
        $d=$l['dati'];
        $stato=$l['stato'];
        if ($stato==='OK') {
            $protetto=$d['fornitore_stato']==='attivo' && $d['protezione_login']==='attiva' && $d['mfa_amministratori']==='attiva';
            $stato=$protetto ? 'protetto' : 'attenzione';
        }
        return ['stato'=>$stato,'fornitore_stato'=>$d['fornitore_stato'],'protezione_login'=>$d['protezione_login'],
            'mfa_amministratori'=>$d['mfa_amministratori'],'observed_at'=>$d['observed_at'],'coverage'=>$l['coverage']];
    }
}
