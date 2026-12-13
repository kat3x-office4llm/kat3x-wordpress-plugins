<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * onboarding.first_task 0.1.0, class PREPARAZIONE: the guided plan of the first Guard task (P01, release 0.4.1), or the
 * check of a receipt the customer brings with consent (Verifica). The store executes no step and writes nothing; every
 * step of the plan uses a read ability of the Guard on the customer's own site and cites its source.
 */
final class PrimoCompito
{
    public const PRODOTTO='P01';
    public const RELEASE='0.4.1';
    public const FONTE='kat3x-catalog-guard.0.4.1:docs';

    public static function esegui(mixed $input=[]): array
    {
        $in=Prodotto::ingresso('kat3x-store-onboarding/first-task',$input);
        if ($in===null) { return ['stato'=>'INPUT_INVALID','esito'=>'INPUT_INVALID']; }
        if ($in['operazione']==='piano') {
            // The plan takes no receipt and no consent: a mixed request is refused, not half read.
            if (array_diff(array_keys($in),['operazione','prodotto_ref','lingua'])!==[]) { return ['stato'=>'INPUT_INVALID','esito'=>'INPUT_INVALID']; }
            return self::piano($in['lingua'] ?? 'en');
        }
        return Verifica::ricevuta($in);
    }

    public static function piano(string $lingua): array
    {
        [$passi,$tradotto]=Prodotto::inLingua($lingua,static fn(): array=>self::passi());
        return ['stato'=>'OK','operazione'=>'piano','prodotto_ref'=>self::PRODOTTO,'release'=>self::RELEASE,'lingua_testo'=>$tradotto?$lingua:'en',
            'passi'=>$passi,'prerequisiti'=>['guard-0.4.1-attivo','collegamento-al-proprio-sito'],
            'criterio_finale'=>['ricevuta_firmata'=>true,'release'=>self::RELEASE]];
    }

    /** The four steps, in order; the first reads node-status. No step writes ('scrive' is false for every one). */
    public static function passi(): array
    {
        $f=self::FONTE;
        return [
            ['id'=>'leggere-node-status','ability'=>'kat3x-catalog-guard/node-status','fonte'=>$f,'scrive'=>false,
                'testo'=>__('On your own site, read the node status of the Guard: it shows the release and whether the node is ready.','kat3x-store-onboarding')],
            ['id'=>'leggere-node-key','ability'=>'kat3x-catalog-guard/node-key','fonte'=>$f,'scrive'=>false,
                'testo'=>__('Read the public key of your node. It is public: it is not a password and it never goes into the chat as a secret.','kat3x-store-onboarding')],
            ['id'=>'chiedere-ricevuta','ability'=>'kat3x-catalog-guard/receipt','fonte'=>$f,'scrive'=>false,
                'testo'=>__('Ask the Guard for a signed receipt of one catalog check. The Guard only reads the catalog; it changes nothing.','kat3x-store-onboarding')],
            ['id'=>'portare-ricevuta','ability'=>'kat3x-store-onboarding/first-task','fonte'=>$f,'scrive'=>false,
                'testo'=>__('If you agree, bring the receipt to the store and ask for its check. The store checks the signature and the release, nothing more.','kat3x-store-onboarding')],
        ];
    }
}
