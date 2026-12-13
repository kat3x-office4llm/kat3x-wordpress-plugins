<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * onboarding.instructions 0.1.0: versioned, neutral steps for the two separate connections (store front door; the
 * customer's own WordPress site). Common steps name no vendor and carry no address; no step asks for a password, key or
 * code in the chat. The same revision serves the five languages; identifiers are never translated.
 */
final class Istruzioni
{
    public const REVISIONE='S05-I-R1';
    public const FONTE='s05-istruzioni.r1';

    public static function leggi(mixed $input=[]): array
    {
        $in=Prodotto::ingresso('kat3x-store-onboarding/instructions',$input);
        if ($in===null) { return ['stato'=>'INPUT_INVALID']; }
        $dest=$in['destinazione']; $lingua=$in['lingua'];
        [$passi,$tradotto]=Prodotto::inLingua($lingua,static fn(): array=>self::passi($dest));
        $avvertenze=[];
        if (!$tradotto) { $avvertenze[]='traduzione_assente'; }
        [$client,$scartati]=Fonti::client();
        if ($scartati>0) { $avvertenze[]='registro_client_scartato'; }
        if (isset($in['client_ref'])) {
            $client=array_values(array_filter($client,static fn(array $c): bool=>$c['client_ref']===$in['client_ref']));
            if ($client===[]) { $avvertenze[]='client_sconosciuto'; }
        }
        $guida=Fonti::guidaStatica();
        if ($guida===null) { $avvertenze[]='guida_statica_assente'; }
        elseif ($guida['revisione']!==self::REVISIONE) { $avvertenze[]='guida_statica_di_altra_revisione'; }
        return ['stato'=>'OK','revisione_istruzioni'=>self::REVISIONE,'destinazione'=>$dest,'lingua'=>$lingua,
            'lingua_testo'=>$tradotto?$lingua:'en','passi'=>$passi,'client'=>$client,'guida_statica_ref'=>$guida,'avvertenze'=>$avvertenze];
    }

    /** The steps of one destination, in the current language. Same ids, same order and same revision in every language. */
    public static function passi(string $destinazione): array
    {
        $f=self::FONTE;
        if ($destinazione==='store_edge') {
            return [
                ['id'=>'store-aggiungi-collegamento','tipo'=>'azione','fonte'=>$f,
                    'testo'=>__('In the settings of your chat app, add a new connection and enter the store connection address shown on the store help page.','kat3x-store-onboarding')],
                ['id'=>'store-nessun-segreto','tipo'=>'credenziale_fuori_chat','fonte'=>$f,
                    'testo'=>__('The public part of the store needs no password or key. Never type a password, a key or a code into the chat.','kat3x-store-onboarding')],
                ['id'=>'store-accesso-cliente','tipo'=>'credenziale_fuori_chat','fonte'=>$f,
                    'testo'=>__('For the first task, sign in on the store sign-in page that your chat app opens for you, outside the chat.','kat3x-store-onboarding')],
                ['id'=>'store-controllo','tipo'=>'verifica','fonte'=>$f,
                    'testo'=>__('Ask the chat to run the store connection check and read the session class and the visible capabilities.','kat3x-store-onboarding')],
                ['id'=>'store-revoca','tipo'=>'revoca','fonte'=>$f,
                    'testo'=>__('To stop, remove the store connection in your chat app and sign out of the store.','kat3x-store-onboarding')],
            ];
        }
        return [
            ['id'=>'sito-guard-attivo','tipo'=>'azione','fonte'=>$f,
                'testo'=>__('On your own WordPress site, install and activate the Guard plugin, release 0.4.1.','kat3x-store-onboarding')],
            ['id'=>'sito-credenziale-fuori-chat','tipo'=>'credenziale_fuori_chat','fonte'=>$f,
                'testo'=>__('Create an application password for a dedicated user in the WordPress profile page of your site. Enter it only in the settings of your chat app, never in the chat.','kat3x-store-onboarding')],
            ['id'=>'sito-collegamento-separato','tipo'=>'azione','fonte'=>$f,
                'testo'=>__('Add a second connection in your chat app for your own site. Use a credential that is different from the store one.','kat3x-store-onboarding')],
            ['id'=>'sito-leggi-node-status','tipo'=>'verifica','fonte'=>$f,
                'testo'=>__('Ask the chat to read node-status on your own site and check the release it shows.','kat3x-store-onboarding')],
            ['id'=>'sito-revoca','tipo'=>'revoca','fonte'=>$f,
                'testo'=>__('To revoke access, delete the application password in your WordPress profile, then check that node-status is refused.','kat3x-store-onboarding')],
        ];
    }
}
