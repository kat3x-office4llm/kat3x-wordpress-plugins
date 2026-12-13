<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Every state change of the plugin. Called only from WP-CLI or the admin page (capability and nonce); never from a public read. */
final class Gestione
{
    public const INGRESSI=['release_qualified'=>'FACTORY','release_promoted'=>'S08','release_rolled_back'=>'S08'];
    public const BUSTA=['event_id','event_name','event_version','occurred_at','producer','ambiente','product_ref','release','consent_state','correlazione_opaca','copertura'];

    private static function negato(): array { return ['esito'=>'NEGATO','motivo'=>'permission_denied']; }

    public static function carica(mixed $bundle): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        $reason=Pacchetto::motivoRifiuto($bundle);
        if ($reason!==null) { return ['esito'=>'NEGATO','motivo'=>$reason]; }
        $s=Archivio::leggi(); $pid=$bundle['product_id']; $rel=$bundle['release'];
        $old=$s['prodotti'][$pid]['releases'][$rel]['bundle']['bundle_sha256']??null;
        if ($old!==null) { return ['esito'=>$old===$bundle['bundle_sha256']?'DUPLICATO':'CONFLICT','motivo'=>$old===$bundle['bundle_sha256']?null:'release_gia_caricata']; }
        $s['prodotti'][$pid]=($s['prodotti'][$pid]??['releases'=>[],'puntatore'=>['guida'=>null,'pack'=>null],'precedente'=>null,'indice'=>null]);
        $s['prodotti'][$pid]['releases'][$rel]=['bundle'=>$bundle,'stato'=>'CANDIDATO','approvazione'=>null];
        Archivio::salva($s);
        return ['esito'=>'AMMESSO','product_id'=>$pid,'release'=>$rel,'stato'=>'CANDIDATO'];
    }

    /** Human approval of the guides of one release; registers guide_publication_approved. */
    public static function approva(string $pid, string $rel, string $ruolo): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        if (preg_match(Prodotto::ID,$pid)!==1 || preg_match(Prodotto::RELEASE,$rel)!==1 || preg_match('/^[a-z][a-z0-9_-]{0,39}$/D',$ruolo)!==1) { return ['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata']; }
        $s=Archivio::leggi(); $r=$s['prodotti'][$pid]['releases'][$rel]??null;
        if ($r===null || $r['stato']==='RITIRATO') { return ['esito'=>'NEGATO','motivo'=>'release_non_caricata']; }
        $sha=$r['bundle']['bundle_sha256'];
        $ref='appr-'.substr(Prodotto::sha($pid.'|'.$rel.'|'.$sha.'|'.$ruolo),0,16);
        $s['prodotti'][$pid]['releases'][$rel]['approvazione']=['approval_ref'=>$ref,'ruolo'=>$ruolo,'bundle_sha256'=>$sha,'approved_at'=>gmdate('Y-m-d\TH:i:s\Z'),'utente'=>get_current_user_id()];
        $s=self::emetti($s,'guide_publication_approved',$pid,$rel,['doc_revision'=>$r['bundle']['doc_revision'],'digest'=>$sha,'outcome'=>'approvata','approval_ref'=>$ref]);
        Archivio::salva($s);
        return ['esito'=>'APPROVATA','approval_ref'=>$ref];
    }

    public static function attiva(string $pid, string $rel): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        $s=Archivio::leggi(); $r=$s['prodotti'][$pid]['releases'][$rel]??null;
        if ($r===null || $r['stato']==='RITIRATO') { return ['esito'=>'NEGATO','motivo'=>'release_non_caricata']; }
        $b=$r['bundle'];
        if (Pacchetto::motivoRifiuto($b)!==null) { return ['esito'=>'NEGATO','motivo'=>'pacchetto_alterato']; }
        if (($r['approvazione']['bundle_sha256']??null)!==$b['bundle_sha256']) { return ['esito'=>'NEGATO','motivo'=>'approvazione_assente']; }
        if (($s['qualifiche'][$pid][$rel]??null)!==$b['zip']['sha256']) { return ['esito'=>'NEGATO','motivo'=>'release_non_qualificata']; }
        // Fault point before the switch: the previous pair keeps being served.
        if (apply_filters('kat3x_guides_knowledge_prima_dello_switch',true,$pid,$rel)!==true) { return ['esito'=>'INTERROTTA','motivo'=>'switch_non_eseguito','puntatore'=>$s['prodotti'][$pid]['puntatore']]; }
        $p=$s['prodotti'][$pid];
        if ($p['puntatore']['guida']!==null && $p['puntatore']['guida']!==$rel) {
            $p['precedente']=$p['puntatore'];
            $p['releases'][$p['puntatore']['guida']]['stato']='STORICO';
        }
        $p['puntatore']=['guida'=>$rel,'pack'=>$rel];
        $p['releases'][$rel]['stato']='PUBBLICATO';
        $s['prodotti'][$pid]=$p;
        $s=self::emetti($s,'guide_bundle_activated',$pid,$rel,['doc_revision'=>$b['doc_revision'],'digest'=>$b['bundle_sha256'],'outcome'=>'attivata','approval_ref'=>$r['approvazione']['approval_ref']]);
        // Index projection handed to S02; on failure S02 keeps the previous index.
        $delivered=apply_filters('kat3x_guides_knowledge_consegna_indice',null,Guide::proiezione($b));
        if ($delivered===true) { $s['prodotti'][$pid]['indice']=$rel; }
        else { $s=self::emetti($s,'projection_delivery_failed',$pid,$rel,['doc_revision'=>$b['doc_revision'],'digest'=>$b['bundle_sha256'],'outcome'=>$delivered===null?'consumatore_assente':'rifiutata','approval_ref'=>$r['approvazione']['approval_ref']]); }
        Archivio::salva($s);
        return ['esito'=>'ATTIVATA','guida_attiva'=>$rel,'pack_attivo'=>$rel,'indice_attivo'=>$s['prodotti'][$pid]['indice'],
            'revisione_attiva'=>$b['doc_revision'],'revisione_precedente'=>($p['precedente']['guida']??null)];
    }

    public static function ritira(string $pid, string $rel): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        $s=Archivio::leggi(); $p=$s['prodotti'][$pid]??null;
        if ($p===null || !isset($p['releases'][$rel])) { return ['esito'=>'NEGATO','motivo'=>'release_non_caricata']; }
        if ($p['puntatore']['guida']===$rel || $p['puntatore']['pack']===$rel) {
            $prev=$p['precedente']??['guida'=>null,'pack'=>null];
            $p['puntatore']=$prev;
            if ($prev['guida']!==null) { $p['releases'][$prev['guida']]['stato']='PUBBLICATO'; }
            $p['precedente']=null;
        }
        $p['releases'][$rel]['stato']='RITIRATO';
        $s['prodotti'][$pid]=$p;
        $b=$p['releases'][$rel]['bundle'];
        $s=self::emetti($s,'guide_bundle_rolled_back',$pid,$rel,['doc_revision'=>$b['doc_revision'],'digest'=>$b['bundle_sha256'],'outcome'=>'ritirata','approval_ref'=>$p['releases'][$rel]['approvazione']['approval_ref']??null]);
        Archivio::salva($s);
        return ['esito'=>'RITIRATA','guida_attiva'=>$p['puntatore']['guida'],'pack_attivo'=>$p['puntatore']['pack']];
    }

    /** S03 watches its sources: a changed source makes the guides that cite it stale until a new package is approved. */
    public static function fonteCambiata(string $pid, string $source, string $sha): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        if (preg_match(Prodotto::ID,$pid)!==1 || preg_match(Prodotto::ID,$source)!==1 || preg_match(Prodotto::HEX,$sha)!==1) { return ['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata']; }
        $s=Archivio::leggi();
        $s['fonti_cambiate'][$pid][$source]=$sha;
        $current=$s['prodotti'][$pid]['puntatore']['guida']??null;
        $s=self::emetti($s,'source_changed',$pid,$current,['doc_revision'=>null,'digest'=>$sha,'outcome'=>'fonte_cambiata','approval_ref'=>null]);
        if ($current!==null) {
            $b=$s['prodotti'][$pid]['releases'][$current]['bundle'];
            $s=self::emetti($s,'guide_bundle_stale',$pid,$current,['doc_revision'=>$b['doc_revision'],'digest'=>$b['bundle_sha256'],'outcome'=>'stantia','approval_ref'=>null]);
        }
        Archivio::salva($s);
        return ['esito'=>'REGISTRATA'];
    }

    /** A refresh without a new approved package attests nothing new: the last approved projection stays served. */
    public static function aggiorna(string $pid): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        $s=Archivio::leggi(); $p=$s['prodotti'][$pid]??null;
        $current=$p['puntatore']['guida']??null;
        foreach (($p['releases']??[]) as $rel=>$r) {
            if ($rel!==$current && $r['stato']==='CANDIDATO' && ($r['approvazione']['bundle_sha256']??null)===$r['bundle']['bundle_sha256']
                && ($s['qualifiche'][$pid][$rel]??null)===$r['bundle']['zip']['sha256']) { return ['esito'=>'DA_ATTIVARE','release'=>$rel,'nuovo_contenuto_attestato'=>false]; }
        }
        return ['esito'=>'NON_VERIFICABILE','servita'=>$current,'nuovo_contenuto_attestato'=>false];
    }

    /** Incoming events (release_qualified, release_promoted, release_rolled_back), idempotent by event_id. */
    public static function riceviEvento(mixed $busta): array
    {
        if (!Prodotto::permesso()) { return self::negato(); }
        if (!is_array($busta) || array_is_list($busta)) { return ['esito'=>'VALIDATION_FAILED']; }
        $keys=array_keys($busta); sort($keys); $want=array_merge(self::BUSTA,['corpo']); sort($want);
        if ($keys!==$want || !is_string($busta['event_id']) || preg_match('/^[A-Za-z0-9-]{8,64}$/D',$busta['event_id'])!==1
            || !is_string($busta['event_name']) || !isset(self::INGRESSI[$busta['event_name']]) || $busta['producer']!==self::INGRESSI[$busta['event_name']]
            || $busta['event_version']!=='0.1' || !is_string($busta['product_ref']) || preg_match(Prodotto::ID,$busta['product_ref'])!==1
            || !is_string($busta['release']) || preg_match(Prodotto::RELEASE,$busta['release'])!==1 || !is_array($busta['corpo'])) { return ['esito'=>'VALIDATION_FAILED']; }
        try { $digest=Prodotto::shaCanonico($busta); } catch (\InvalidArgumentException $e) { return ['esito'=>'VALIDATION_FAILED']; }
        $s=Archivio::leggi(); $id=$busta['event_id'];
        if (isset($s['eventi_ricevuti'][$id])) {
            return ['esito'=>$s['eventi_ricevuti'][$id]===$digest?'DUPLICATO':'CONFLICT'];
        }
        $s['eventi_ricevuti'][$id]=$digest;
        $pid=$busta['product_ref']; $rel=$busta['release'];
        if ($busta['event_name']==='release_qualified') {
            $zip=$busta['corpo']['zip_sha256']??null;
            if (!is_string($zip) || preg_match(Prodotto::HEX,$zip)!==1) { unset($s['eventi_ricevuti'][$id]); return ['esito'=>'VALIDATION_FAILED']; }
            $s['qualifiche'][$pid][$rel]=$zip; Archivio::salva($s);
            return ['esito'=>'OK','effetto'=>'qualificata'];
        }
        Archivio::salva($s);
        if ($busta['event_name']==='release_promoted') {
            $r=self::attiva($pid,$rel);
            return ['esito'=>'OK','effetto'=>$r['esito']==='ATTIVATA'?'attivata':'in_attesa','dettaglio'=>$r];
        }
        $r=self::ritira($pid,$rel);
        return ['esito'=>'OK','effetto'=>$r['esito']==='RITIRATA'?'ritirata':'ignorata','dettaglio'=>$r];
    }

    /** Outgoing event in the common envelope of the store registry; no personal identifier of a reader. */
    private static function emetti(array $s, string $name, string $pid, ?string $rel, array $corpo): array
    {
        $busta=['event_id'=>wp_generate_uuid4(),'event_name'=>$name,'event_version'=>'0.1','occurred_at'=>gmdate('Y-m-d\TH:i:s\Z'),
            'producer'=>'S03','ambiente'=>wp_get_environment_type(),'product_ref'=>$pid,'release'=>$rel,'consent_state'=>'non_applicabile',
            'correlazione_opaca'=>bin2hex(random_bytes(8)),'copertura'=>Prodotto::COPERTURA,'corpo'=>$corpo];
        $s['uscita'][]=$busta;
        if (count($s['uscita'])>Archivio::USCITA_MAX) { $s['uscita']=array_slice($s['uscita'],-Archivio::USCITA_MAX); }
        do_action('kat3x_guides_knowledge_evento',$busta);
        return $s;
    }
}
