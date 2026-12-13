<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Check of a Guard receipt brought by the customer (operazione verifica_ricevuta). Proves signature integrity and release
 * with the skeleton's Firma::verifica; it does NOT prove who owns the key: the trust model of node keys is a decision of
 * the Founder (S05-C36), so no key is admitted and the origin is never attested. Nothing of the receipt is kept and no
 * free text of it comes back. Events towards S07 are not built in 0.1.0 (transport not agreed).
 */
final class Verifica
{
    public const CONTRATTO_GUARD='catalog-guard.receipt/0.4';
    public const SLUG_GUARD='kat3x-catalog-guard';
    public const MASSIMO_BYTE=65536;

    /** Admitted node keys (id => raw public key). Empty while the trust model is undecided (S05-C36). */
    public static function chiaviAmmesse(): array { return []; }

    public static function ricevuta(array $in): array
    {
        $op=['operazione'=>'verifica_ricevuta'];
        if (($in['consenso_invio_ricevuta'] ?? false)!==true) { return ['stato'=>'NEGATO']+$op+['esito'=>'NEGATO']; }
        $r=$in['ricevuta'] ?? null;
        $json=is_array($r) ? wp_json_encode($r) : false;
        if (!is_array($r) || !is_string($json) || strlen($json)>self::MASSIMO_BYTE) { return ['stato'=>'INPUT_INVALID']+$op+['esito'=>'INPUT_INVALID']; }
        $plugin=$r['producer']['plugin'];
        $release=preg_match('/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}$/D',$plugin['release'])===1 ? $plugin['release'] : null;
        $f=\Kat3x\StoreOnboarding\Scheletro\Firma::verifica($r,self::chiaviAmmesse());
        $origine=($f==='firma_valida');
        $avvisi=$origine?[]:['origine_non_attestata'];
        if ($f==='non_verificabile') {
            $integrita='non_verificabile'; $esito='NON_VERIFICABILE'; $avvisi[]='sodium_assente';
        } elseif ($f==='firma_valida' || $f==='chiave_sconosciuta') {
            $integrita='valida';
            if ($r['contract']!==self::CONTRATTO_GUARD || $plugin['slug']!==self::SLUG_GUARD) { $esito='NON_VERIFICABILE'; $avvisi[]='prodotto_non_corrispondente'; }
            elseif ($release!==PrimoCompito::RELEASE) { $esito='NON_VERIFICABILE'; $avvisi[]='release_non_corrispondente'; }
            else { $esito='VERIFICATA_INTEGRITA'; }
        } else {
            $integrita='non_valida'; $esito='RIFIUTATA';
        }
        return ['stato'=>'OK']+$op+['prodotto_ref'=>PrimoCompito::PRODOTTO,'release'=>PrimoCompito::RELEASE,'esito'=>$esito,
            'integrita_firma'=>$integrita,'release_osservata'=>$release,'origine_attestata'=>$origine,'avvisi'=>$avvisi];
    }
}
