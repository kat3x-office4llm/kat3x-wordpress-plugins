<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * pipeline:geo.publish and pipeline:geo.rollback.
 * Read the sources again -> build the candidate in staging -> check it -> switch the pointer only if the served
 * revision is the expected one -> read the served bytes again -> receipt -> event.
 * An error before the switch leaves the previous revision served. Records hold codes and digests only.
 */
final class Pubblicazione
{
    private static function ora(): string { return gmdate('Y-m-d\TH:i:s\Z'); }

    public static function chiave(string $url): string
    {
        $path=(string)wp_parse_url($url,PHP_URL_PATH);
        $home=rtrim((string)wp_parse_url(home_url('/'),PHP_URL_PATH),'/');
        if ($home!=='' && str_starts_with($path,$home)) { $path=substr($path,strlen($home)); }
        return '/'.trim($path,'/');
    }

    private static function emetti(array &$s, string $name, array $corpo): void
    {
        $b=['event_id'=>wp_generate_uuid4(),'event_name'=>$name,'event_version'=>'0.1','occurred_at'=>self::ora(),'producer'=>'S02',
            'ambiente'=>wp_get_environment_type(),'product_ref'=>Prodotto::SLUG,'release'=>Prodotto::VERSIONE,'consent_state'=>'non_applicabile',
            'correlazione_opaca'=>substr(hash('sha256',wp_generate_uuid4()),0,16),'copertura'=>Prodotto::COPERTURA,'corpo'=>$corpo];
        $s['uscita'][]=$b;
        do_action('kat3x_store_geo_evento_emesso',$b);
    }

    private static function fallito(array $s, string $motivo): array
    {
        $served=Archivio::servita();
        $s['staging']=null;
        $s['ultimo_tentativo']=['stato'=>'publish_failed','motivo'=>$motivo,'il'=>self::ora()];
        self::emetti($s,'geo_index_publish_failed',['revisione_servita'=>$served,'esito'=>'publish_failed','motivo'=>$motivo]);
        Archivio::salva($s);
        return ['esito'=>'publish_failed','motivo'=>$motivo,'revisione_servita'=>$served,'revisione_nuova'=>false];
    }

    /** After an interruption (process stopped between staging and switch) the leftover candidate is dropped and declared. */
    public static function recupera(): ?array
    {
        $s=Archivio::leggi();
        if (($s['ultimo_tentativo']['stato']??null)!=='in_corso') { return null; }
        return self::fallito($s,'interrotta');
    }

    /** Applies an incoming event of S03 or S04. The event only starts the work: visibility is re-read from the server. */
    public static function riceviEvento(mixed $busta): array
    {
        $expected=array_merge(Prodotto::BUSTA,['corpo']);
        if (!is_array($busta) || count($busta)!==count($expected) || array_diff($expected,array_keys($busta))!==[]) { return ['esito'=>'INPUT_INVALID']; }
        $name=$busta['event_name'];
        if (!is_string($name) || !isset(Prodotto::INGRESSI[$name]) || $busta['producer']!==Prodotto::INGRESSI[$name] || $busta['event_version']!=='0.1'
            || !is_string($busta['event_id']) || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D',$busta['event_id'])!==1 || !is_array($busta['corpo'])) {
            return ['esito'=>'INPUT_INVALID'];
        }
        $digest=Prodotto::shaCanonico($busta);
        $s=Archivio::leggi();
        if (isset($s['eventi_ricevuti'][$busta['event_id']])) {
            $same=$s['eventi_ricevuti'][$busta['event_id']]===$digest;
            return ['esito'=>$same?'replay':'conflict','revisione_nuova'=>false,'revisione_servita'=>Archivio::servita()];
        }
        $s['eventi_ricevuti'][$busta['event_id']]=$digest;
        if (count($s['eventi_ricevuti'])>500) { $s['eventi_ricevuti']=array_slice($s['eventi_ricevuti'],-500,null,true); }
        Archivio::salva($s);
        $r=self::prepara('evento');
        if ($r['esito']!=='candidate_built') { return $r; }
        if (Impostazioni::valore('pubblicazione_automatica_da_eventi')!==true) { return $r+['in_attesa_di_approvazione'=>true]; }
        return self::pubblicaStaging(null);
    }

    /** Builds and checks a candidate in staging. Nothing is served yet. */
    public static function prepara(string $origine='amministrazione'): array
    {
        self::recupera();
        $s=Archivio::leggi();
        $s['ultimo_tentativo']=['stato'=>'in_corso','motivo'=>null,'il'=>self::ora(),'origine'=>in_array($origine,['evento','amministrazione','cli'],true)?$origine:'altro'];
        Archivio::salva($s);
        $sources=Fonti::attive();
        if ($sources===[]) { return self::fallito($s,'nessuna_fonte'); }
        $all=[];
        foreach ($sources as $id=>$source) {
            try { $voci=$source->voci(); }
            catch (\Throwable $e) { return self::fallito($s,'fonte_non_disponibile'); }
            if (!is_array($voci)) { return self::fallito($s,'fonte_non_disponibile'); }
            $all=array_merge($all,Proiezione::filtra($id,$voci)['pubbliche']);
        }
        usort($all,static fn($a,$b)=>[$a['tipo'],$a['id'],$a['lingua']]<=>[$b['tipo'],$b['id'],$b['lingua']]);
        // Records and digests use a scrubbed copy: a bad byte from a source must end as a refused publication, not as an error.
        $safe=array_map(static fn($v)=>array_map(static fn($x)=>is_string($x)&&!mb_check_encoding($x,'UTF-8')?mb_scrub($x,'UTF-8'):$x,$v),$all);
        $digest=Prodotto::shaCanonico($safe);
        $served=Archivio::servita();
        if ($served!=='' && ($s['revisioni'][$served]['digest_fonti']??null)===$digest) {
            $s['ultimo_tentativo']=['stato'=>'replay','motivo'=>null,'il'=>self::ora()];
            Archivio::salva($s);
            return ['esito'=>'replay','revisione_nuova'=>false,'revisione_servita'=>$served];
        }
        $s['contatore']=(int)$s['contatore']+1;
        $rev='R'.$s['contatore']; $now=self::ora();
        $bytes=Indice::costruisci($all,$rev,$now,(string)get_bloginfo('name'));
        $refs=array_values(array_unique(array_column($safe,'approval_ref'))); sort($refs,SORT_STRING);
        $s['staging']=['revisione'=>$rev,'attesa'=>$served,'voci'=>$safe,'digest_fonti'=>$digest,'approval_refs'=>$refs,
            'generata_il'=>$now,'sha256'=>Prodotto::sha($bytes),'byte'=>base64_encode($bytes)];
        Archivio::salva($s);
        // Observation point between the candidate written in staging and its check (used by the bench to stop the process here).
        do_action('kat3x_store_geo_staging_scritto',$rev);
        $error=Indice::valida($bytes,$safe);
        if ($error!==null) { return self::fallito($s,'validazione:'.$error); }
        self::emetti($s,'geo_index_candidate_built',['revisione'=>$rev,'sha256'=>Prodotto::sha($bytes),'digest_fonti'=>$digest,'esito'=>'candidate_built']);
        $s['ultimo_tentativo']=['stato'=>'candidato','motivo'=>null,'il'=>self::ora()];
        Archivio::salva($s);
        return ['esito'=>'candidate_built','revisione'=>$rev,'revisione_attesa'=>$served,'sha256'=>Prodotto::sha($bytes),'revisione_nuova'=>true];
    }

    /**
     * Serves the candidate in staging. With $approvazione (a person approved it from the admin screen or WP-CLI),
     * geo_publication_approved is recorded and emitted BEFORE the switch, with the same approval_ref of the receipt.
     */
    public static function pubblicaStaging(?array $approvazione): array
    {
        $s=Archivio::leggi(); $st=$s['staging'];
        if (!is_array($st)) { return ['esito'=>'NEGATO','motivo'=>'nessun_candidato','revisione_servita'=>Archivio::servita()]; }
        $bytes=base64_decode((string)$st['byte'],true);
        if ($bytes===false || Prodotto::sha($bytes)!==$st['sha256'] || Indice::valida($bytes,$st['voci'])!==null) { return self::fallito($s,'validazione:staging'); }
        $rev=$st['revisione']; $refs=$st['approval_refs'];
        if ($approvazione!==null) {
            $ref='geo-appr-'.substr(hash('sha256',wp_generate_uuid4()),0,20);
            $s['approvazioni'][]=['approval_ref'=>$ref,'revisione'=>$rev,'sha256'=>$st['sha256'],'il'=>self::ora(),'via'=>$approvazione['via']??'amministrazione'];
            self::emetti($s,'geo_publication_approved',['revisione'=>$rev,'sha256'=>$st['sha256'],'digest_fonti'=>$st['digest_fonti'],'esito'=>'approved','approval_ref'=>$ref]);
            Archivio::salva($s);
            $refs[]=$ref; sort($refs,SORT_STRING);
        }
        if (!Archivio::scriviByte($rev,$bytes)) { return self::fallito($s,'scrittura'); }
        if (!Archivio::commuta((string)$st['attesa'],$rev)) {
            Archivio::eliminaByte($rev);
            return self::fallito($s,'revisione_attesa_cambiata');
        }
        $s=Archivio::leggi();
        $served=Archivio::servita(); $servedBytes=(string)Archivio::byte($served);
        $receipt=['approval_refs'=>$refs,'digest_fonti'=>$st['digest_fonti'],'esito'=>'published','generata_il'=>$st['generata_il'],
            'revisione'=>$served,'revisione_precedente'=>$st['attesa']===''?null:$st['attesa'],'sha256'=>Prodotto::sha($servedBytes)];
        ksort($receipt);
        $public=array_map(static fn($v)=>array_intersect_key($v,array_flip(['id','fonte','tipo','titolo','url','lingua','revisione_fonte'])),$st['voci']);
        $s['revisioni'][$rev]=['sha256'=>$receipt['sha256'],'digest_fonti'=>$st['digest_fonti'],'approval_refs'=>$refs,'generata_il'=>$st['generata_il'],
            'pubblicata_il'=>self::ora(),'voci'=>$public];
        foreach ($public as $v) { $s['storico_url'][self::chiave($v['url'])]=['id'=>$v['id'],'lingua'=>$v['lingua'],'tipo'=>$v['tipo']]; }
        $s['ricevute'][]=$receipt;
        self::emetti($s,'geo_index_published',['revisione'=>$served,'sha256'=>$receipt['sha256'],'digest_fonti'=>$st['digest_fonti'],'esito'=>'published']);
        if ($st['attesa']!=='' && isset($s['revisioni'][$st['attesa']])) {
            $now=array_map(static fn($v)=>$v['id'].'|'.$v['lingua'],$public);
            foreach ($s['revisioni'][$st['attesa']]['voci'] as $old) {
                if (!in_array($old['id'].'|'.$old['lingua'],$now,true)) {
                    self::emetti($s,'geo_url_retired',['revisione'=>$served,'esito'=>'retired','tipo'=>$old['tipo'],'url'=>$old['url']]);
                }
            }
        }
        $s['staging']=null;
        $s['ultimo_tentativo']=['stato'=>'published','motivo'=>null,'il'=>self::ora()];
        self::sfoltisci($s,$served);
        Archivio::salva($s);
        return ['esito'=>'published','revisione'=>$served,'revisione_precedente'=>$receipt['revisione_precedente'],'ricevuta'=>$receipt,'revisione_nuova'=>true];
    }

    /** Builds and serves in one step (events, WP-CLI). */
    public static function pubblica(string $origine='cli'): array
    {
        $r=self::prepara($origine);
        return $r['esito']==='candidate_built'?self::pubblicaStaging(null):$r;
    }

    /** Serves again the kept bytes of an older revision. Nothing is rebuilt from the current sources. */
    public static function ritorna(string $target): array
    {
        $s=Archivio::leggi();
        if (preg_match(Prodotto::REVISIONE,$target)!==1 || !isset($s['revisioni'][$target]) || Archivio::byte($target)===null) {
            return ['esito'=>'NEGATO','motivo'=>'revisione_sconosciuta','revisione_servita'=>Archivio::servita()];
        }
        $served=Archivio::servita();
        if ($served===$target) { return ['esito'=>'replay','revisione_servita'=>$served]; }
        if (!Archivio::commuta($served,$target)) { return self::fallito($s,'revisione_attesa_cambiata'); }
        $now=Archivio::servita(); $bytes=(string)Archivio::byte($now);
        $meta=$s['revisioni'][$target];
        $receipt=['approval_refs'=>$meta['approval_refs'],'digest_fonti'=>$meta['digest_fonti'],'esito'=>'rolled_back','generata_il'=>$meta['generata_il'],
            'revisione'=>$now,'revisione_precedente'=>$served===''?null:$served,'sha256'=>Prodotto::sha($bytes)];
        ksort($receipt);
        $s['ricevute'][]=$receipt;
        self::emetti($s,'geo_index_rolled_back',['revisione'=>$now,'sha256'=>$receipt['sha256'],'digest_fonti'=>$meta['digest_fonti'],'esito'=>'rolled_back']);
        $s['ultimo_tentativo']=['stato'=>'rolled_back','motivo'=>null,'il'=>self::ora()];
        Archivio::salva($s);
        return ['esito'=>'rolled_back','revisione'=>$now,'revisione_precedente'=>$receipt['revisione_precedente'],'ricevuta'=>$receipt,
            'byte_uguali_alla_revisione'=>$receipt['sha256']===$meta['sha256']];
    }

    private static function sfoltisci(array &$s, string $served): void
    {
        $keep=(int)Impostazioni::valore('revisioni_conservate');
        $revs=array_keys($s['revisioni']);
        usort($revs,static fn($a,$b)=>(int)substr((string)$a,1)<=>(int)substr((string)$b,1));
        while (count($revs)>$keep) {
            $old=(string)array_shift($revs);
            if ($old===$served) { $revs[]=$old; if (count($revs)<=$keep) { break; } continue; }
            unset($s['revisioni'][$old]); Archivio::eliminaByte($old);
        }
    }
}
