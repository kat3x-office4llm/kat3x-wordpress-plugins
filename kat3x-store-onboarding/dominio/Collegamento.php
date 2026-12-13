<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * onboarding.connection.check 0.1.0: what the store server observes for the caller's own session, read from the declared
 * input of S01. The customer's site is never observed from the store. A missing input is NON_DISPONIBILE, never OK.
 */
final class Collegamento
{
    public static function controlla(mixed $input=[]): array
    {
        $base=['canale'=>'edge_store','stato_sito_cliente'=>'NON_OSSERVABILE_DALLO_STORE'];
        if (Prodotto::ingresso('kat3x-store-onboarding/connection-check',$input)===null) { return ['stato'=>'INPUT_INVALID']+$base; }
        $base=['check_ref'=>Prodotto::uuid(),'observed_at'=>gmdate('Y-m-d\TH:i:s\Z')]+$base;
        $sessione=Fonti::sessione();
        if ($sessione===null) {
            return ['stato'=>'NON_DISPONIBILE']+$base;
        }
        return ['stato'=>'OK']+$base+$sessione;
    }
}
