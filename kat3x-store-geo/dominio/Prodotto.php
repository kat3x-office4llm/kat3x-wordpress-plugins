<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared vocabulary of the index component (S02): names, closed sets, permissions and messages. */
final class Prodotto
{
    public const SLUG='kat3x-store-geo';
    public const VERSIONE='0.1.3';
    public const SCHEMA_RICEVUTA='s02.ricevuta/0.1';
    public const TIPI=['guida','prodotto','prezzi_terzi'];
    /** Events read by S02, with their only producer (registro unico 0.2). */
    public const INGRESSI=['guide_bundle_activated'=>'S03','guide_bundle_stale'=>'S03','guide_bundle_rolled_back'=>'S03',
        'catalog_projection_changed'=>'S04','catalog_product_withdrawn'=>'S04','catalog_projection_restored'=>'S04'];
    /** Events produced by S02 (registro unico 0.2, PROPOSTO_DA_S02). */
    public const USCITE=['geo_index_candidate_built','geo_index_published','geo_index_publish_failed','geo_index_rolled_back','geo_url_retired','geo_publication_approved'];
    /** busta_comune of the registro unico: 11 fields, plus the body. */
    public const BUSTA=['event_id','event_name','event_version','occurred_at','producer','ambiente','product_ref','release','consent_state','correlazione_opaca','copertura'];
    /** Closed receipt fields (S02-C13). */
    public const CAMPI_RICEVUTA=['approval_refs','digest_fonti','esito','generata_il','revisione','revisione_precedente','sha256'];
    public const COPERTURA='indice_pubblico_dei_contenuti_approvati_non_misura';
    public const REVISIONE='/^R[1-9][0-9]{0,6}$/D';
    public const ID='/^[A-Za-z0-9][A-Za-z0-9._:-]{0,99}$/D';
    public const APPROVAL='/^[A-Za-z0-9][A-Za-z0-9._:-]{2,99}$/D';

    /** Public reads: anonymous visitors allowed; the domain serves only the published index. */
    public static function permessoPubblico(): bool { return true; }
    /** Preview, approval and going back: the approver setting (provisional: administrators). */
    public static function permessoApprovatore(): bool { return current_user_can(Impostazioni::permessoApprovatoreCap()); }

    /**
     * Registers the node and the domain reads from the generated contract, all or nothing (skeleton 0.3.0).
     * The skeleton takes one permission per call and compares the whole card in each call; the reads of this product have
     * two permissions. So: the whole card, the definitions and the contract are compared once, before any registration;
     * then the node, the public reads and the preview register in three calls, each carrying the card and the contract
     * restricted to its own names (the skeleton compares again and takes title, description and schemas from the contract).
     * If a call does not register, every ability this call registered is removed again: nothing of the product stays.
     * @param array<string,string> $permessi name => 'pubblico'|'approvatore', in card order
     */
    public static function registraLetture(array $carta, ?array $contratto, array $definizioni, array $permessi, callable $nodo): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\StoreGeo\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']==='ok' && array_keys($permessi)!==array_column($definizioni,'name')) { $whole=['status'=>'card_mismatch','point'=>'permission']; }
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        $nodeNames=array_merge($carta['node']['abilities_del_nodo'],$carta['node']['abilities_firmate']);
        // What was already registered before this call: a failure removes everything else of the product, also the names
        // registered inside a call that threw half-way (the skeleton registers one definition after the other).
        $tutti=array_merge($nodeNames,array_column($definizioni,'name'));
        $prima=array_values(array_filter($tutti,static fn(string $n): bool=>function_exists('wp_has_ability') && wp_has_ability($n)));
        $out=['status'=>'registrate','registered'=>[],'already_registered'=>[]];
        $add=static function (array $r) use (&$out): void {
            $out['status']=$r['status'];
            $out['registered']=array_merge($out['registered'],$r['registered']??[]);
            $out['already_registered']=array_merge($out['already_registered'],$r['already_registered']??[]);
        };
        try {
            $add($nodo());
            foreach (['pubblico'=>static fn():bool=>self::permessoPubblico(),'approvatore'=>static fn():bool=>self::permessoApprovatore()] as $kind=>$permission) {
                if ($out['status']!=='registrate') { break; }
                $names=array_keys(array_filter($permessi,static fn(string $p): bool=>$p===$kind));
                $card=$carta; $card['abilities']=array_values(array_filter($carta['abilities'],static fn($a)=>in_array($a['name'],$names,true)||in_array($a['name'],$nodeNames,true)));
                $part=$contratto; $part['abilities']=array_values(array_filter($contratto['abilities'],static fn($v)=>in_array($v['name']??null,$names,true)));
                $r=\Kat3x\StoreGeo\Scheletro\Abilities::registra(array_values(array_filter($definizioni,static fn($d)=>in_array($d['name'],$names,true))),$permission,$card,$part);
                $add($r);
                if (isset($r['point'])) { $out['point']=$r['point']; }
            }
        } catch (\Throwable $e) {
            self::togli(array_diff($tutti,$prima));
            throw $e;
        }
        if ($out['status']!=='registrate') {
            self::togli(array_diff($tutti,$prima));
            $out['registered']=[]; $out['already_registered']=[];
        }
        return $out+['contract'=>'present'];
    }

    /** Removes again the abilities this registration added (nothing registered before it is touched, nothing of another product). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability') && wp_has_ability($n)) { wp_unregister_ability($n); } }
    }

    public static function sha(string $bytes): string { return hash('sha256',$bytes); }
    public static function shaCanonico(mixed $value): string { return self::sha(\Kat3x\StoreGeo\Scheletro\Canonico::codifica($value)); }

    public static function messaggio(string $code): string
    {
        return match ($code) {
            'permission_denied'=>__('Only the person who approves the index can do this. Ask an administrator of the store.','kat3x-store-geo'),
            'richiesta_rifiutata'=>__('The request was refused. Reload the page and try again.','kat3x-store-geo'),
            'nessun_candidato'=>__('There is no new version to approve. Prepare a preview first.','kat3x-store-geo'),
            'revisione_sconosciuta'=>__('This version of the index is no longer kept.','kat3x-store-geo'),
            'nessuna_fonte'=>__('No guides or products are connected yet, so there is nothing to list.','kat3x-store-geo'),
            'fonte_non_disponibile'=>__('The list of guides or products could not be read. The current index stays online.','kat3x-store-geo'),
            'validazione'=>__('The new version did not pass the checks. The current index stays online.','kat3x-store-geo'),
            'revisione_attesa_cambiata'=>__('Someone published another version a moment ago. Prepare the preview again.','kat3x-store-geo'),
            default=>__('The index cannot be changed right now. The current index stays online.','kat3x-store-geo'),
        };
    }
}
