<?php
declare(strict_types=1);
namespace Kat3x\ActionDoctor;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\ActionDoctor\Scheletro\{Nodo,Chiavi,Ricevuta};

/** Bounded manual observations. Raw input never supplies output field names. */
final class Prodotto
{
    public const FONTI=['scheduler','cron','webhooks','email'];
    public const LIMITE=50;
    private \Closure $lettore;
    private \Closure $orologio;
    public function __construct(?callable $lettore=null, ?callable $orologio=null)
    {
        $this->lettore=\Closure::fromCallable($lettore ?? [self::class,'leggiDb']);
        $this->orologio=\Closure::fromCallable($orologio ?? static fn():int=>time());
    }
    private static function istante(mixed $value): ?int
    {
        if (!is_string($value)||preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D',$value)!==1) { return null; }
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$value,new \DateTimeZone('UTC'));
        return $d!==false && $d->format('Y-m-d\TH:i:s\Z')===$value ? $d->getTimestamp() : null;
    }
    public static function permesso(): bool { return current_user_can('manage_woocommerce'); }
    public static function parametri(mixed $input,int $now): array
    {
        if (!is_array($input)||array_diff(array_keys($input),['da_utc','a_utc','limite'])) { throw new \InvalidArgumentException('richiesta_rifiutata'); }
        $n=$input['limite']??self::LIMITE;
        if (!is_int($n)||$n<1||$n>self::LIMITE) { throw new \InvalidArgumentException('richiesta_rifiutata'); }
        $a=$input['da_utc']??gmdate('Y-m-d\TH:i:s\Z',$now-86400);$b=$input['a_utc']??gmdate('Y-m-d\TH:i:s\Z',$now+86400);
        $ta=self::istante($a);$tb=self::istante($b);
        if ($ta===null||$tb===null||$ta>=$tb||$tb-$ta>604800) { throw new \InvalidArgumentException('richiesta_rifiutata'); }
        return ['da_utc'=>$a,'a_utc'=>$b,'limite'=>$n];
    }
    public static function verifica(array $receipt,array $keys): string { return \Kat3x\ActionDoctor\Scheletro\Firma::verifica($receipt,$keys); }
    /**
     * Registers node status, node key and the five signed reads together (skeleton 0.3.1, addition 5 par. 3). Card,
     * definitions and contract are compared before the first registration; a failure removes only the names this attempt added.
     */
    public static function registraLetture(array $carta,?array $contratto,array $definizioni,callable $nodo): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\ActionDoctor\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        $names=array_column($carta['abilities'],'name');
        $prima=array_values(array_filter($names,static fn(string $n): bool=>function_exists('wp_has_ability')&&wp_has_ability($n)));
        $out=['status'=>'registrate','registered'=>[],'already_registered'=>[],'contract'=>'present'];
        try {
            $first=$nodo();
            $second=($first['status']??null)==='registrate'
                ?\Kat3x\ActionDoctor\Scheletro\Abilities::registra($definizioni,static fn(): bool=>self::permesso(),$carta,$contratto)
                :['status'=>$first['status']??'registrazione_fallita','registered'=>[],'already_registered'=>[]];
            $out['status']=$second['status'];
            $out['registered']=array_merge($first['registered']??[],$second['registered']??[]);
            $out['already_registered']=array_merge($first['already_registered']??[],$second['already_registered']??[]);
            if (isset($second['point'])) { $out['point']=$second['point']; }
        } catch (\Throwable $e) {
            self::togli(array_diff($names,$prima));
            throw $e;
        }
        if ($out['status']!=='registrate') {
            self::togli(array_diff($names,$prima));
            $out['registered']=[];$out['already_registered']=[];
        }
        return $out;
    }
    /** Removes again the abilities this registration added (only names of this product's card). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability')&&function_exists('wp_has_ability')&&wp_has_ability($n)) { wp_unregister_ability($n); } }
    }
    public static function messaggio(string $code): string
    {
        return match ($code) {
            'permission_denied'=>__('Permission denied.','kat3x-action-doctor'),
            'richiesta_rifiutata'=>__('Request refused.','kat3x-action-doctor'),
            'nodo_non_configurato'=>__('Local node unavailable. Activate the plugin before reading.','kat3x-action-doctor'),
            default=>__('Observation unavailable. No delivery or cause is established.','kat3x-action-doctor'),
        };
    }
    /** Authorization precedes all source/node/clock reads. No input reflection. */
    public function esegui(string $operation,mixed $input=[]): array|\WP_Error
    {
        if (!self::permesso()) { return new \WP_Error('permission_denied',self::messaggio('permission_denied')); }
        try {
            if (!in_array($operation,array_merge(self::FONTI,['dossier']),true)) { throw new \InvalidArgumentException('richiesta_rifiutata'); }
            $now=($this->orologio)();$scope=self::parametri($input,$now);
        } catch (\Throwable $e) { return new \WP_Error('richiesta_rifiutata',self::messaggio('richiesta_rifiutata')); }
        $card=kat3x_action_doctor_carta();$node=new Nodo($card);
        try {
            $id=$node->stato();
            if (in_array($id['stato'],['indirizzo_cambiato','chiave_non_valida'],true)) { throw new \RuntimeException('node_unavailable'); }
        } catch (\Throwable $e) { return new \WP_Error('nodo_non_configurato',self::messaggio('nodo_non_configurato')); }
        $observations=[];$channels=[];
        foreach ($operation==='dossier'?self::FONTI:[$operation] as $source) {
            $at=($this->orologio)();
            try { $raw=($this->lettore)($source,$scope); } catch (\Throwable $e) { $raw=['disponibile'=>false]; }
            $channel=self::normalizza($source,is_array($raw)?$raw:[],$scope,$at);$channels[]=$channel;$n=$channel['conteggio']??0;
            $observations[]=['source'=>$source,'independent_of'=>[],'read_at'=>gmdate('Y-m-d\TH:i:s\Z',$at),'pages_expected'=>1,
                'pages_read'=>1,'records_seen'=>$n,'records_unique'=>$n,'duplicates_dropped'=>0,'http_status'=>[],'errors'=>[],'watermark'=>null,'cache_hint'=>null];
        }
        $data=['contract'=>$card['receipt_contract'],'phase'=>'prima','request'=>Ricevuta::richiesta(),
            'producer'=>['node'=>$id['nodo'],'shop_ref'=>$id['shop_ref'],'plugin'=>['slug'=>$card['product']['slug'],'release'=>$card['product']['release'],
                'build_digest'=>$card['distribution']['bill_of_materials_sha256']],'installation_key_id'=>$id['id_chiave']],
            'platform'=>[],'source_file'=>null,'scope'=>['site'=>'current','at_instant'=>gmdate('Y-m-d\TH:i:s\Z',$now)]+$scope,
            'observations'=>$observations,'result'=>['channels'=>$channels],'calculation'=>['engine_release'=>'0.1.0','late_after_seconds'=>300],
            'privacy'=>['export_schema'=>$card['export_schema']]];
        try {
            $receipt=Ricevuta::crea($data,$card['compatibility'],['not_observable'=>['causes','system_cron','recipient_delivery','log_history']]);
            // Nodo::firma persists key-fault status on errors. This read path must not.
            return (new Chiavi('kat3x_action_doctor_installation'))->firma($receipt);
        } catch (\Throwable $e) { return new \WP_Error('observation_unavailable',self::messaggio('observation_unavailable')); }
    }
    /** Closed public projection, independent of source free text and key names. */
    public static function normalizza(string $source,array $raw,array $scope,int $at): array
    {
        $out=['fonte'=>$source,'istante_utc'=>gmdate('Y-m-d\TH:i:s\Z',$at),'esito'=>'non_osservabile','completezza'=>'non_osservabile',
            'motivo'=>'fonte_non_supportata','conteggio'=>null,'troncato'=>false,'records'=>[],'limiti'=>['causa_non_determinabile']];
        if ($source==='email') { $out['arrivo_destinatario']='non_osservabile'; }
        if (($raw['disponibile']??false)!==true||!is_array($raw['records']??null)) { return $out; }
        $truncated=count($raw['records'])>$scope['limite']||($raw['troncato']??false)===true;
        $rows=array_slice($raw['records'],0,$scope['limite']);$invalid=0;$late=0;
        foreach ($rows as $row) {
            if (!is_array($row)) { ++$invalid;continue; }
            $state=$row['stato']??null;$record=['alias'=>'e'.count($out['records'])];
            if ($source==='scheduler') {
                if (!in_array($state,['pending','failed','complete','in-progress','canceled'],true)) { ++$invalid;continue; }
                $record['stato']=$state;$record['worker_bloccato']='non_determinabile';
            } elseif ($source==='webhooks') {
                if (!in_array($state,['active','paused','disabled'],true)) { ++$invalid;continue; }
                $record['stato']=$state;$count=$row['fallimenti']??null;
                $record['fallimenti']=is_int($count)&&$count>=0?$count:null;
                $record['soglia_effettiva']='non_determinabile';$record['causa_disattivazione']='non_determinabile';
            } elseif ($source==='email') {
                if (!in_array($state,['consegnato_al_mailer','accettato_dal_provider','errore_osservato'],true)) { ++$invalid;continue; }
                $record['stadio']=$state;$record['arrivo_destinatario']='non_determinabile';
            } elseif ($source!=='cron') { ++$invalid;continue; }
            if (in_array($source,['scheduler','cron'],true)) {
                $ts=self::istante($row['istante_utc']??null);
                if ($ts===null) { ++$invalid;continue; }
                if ($ts<self::istante($scope['da_utc'])||$ts>self::istante($scope['a_utc'])) { continue; }
                $record['istante_utc']=gmdate('Y-m-d\TH:i:s\Z',$ts);
                $record['scaduto']=$ts<$at-300&&($source==='cron'||$state==='pending');
                if ($record['scaduto']) { ++$late; }
            }
            $out['records'][]=$record;
        }
        $out['esito']=$out['records']?'osservato':'osservato_vuoto';$out['conteggio']=count($out['records']);$out['troncato']=$truncated;
        $out['completezza']=$truncated||$invalid>0||$source==='webhooks'?'parziale':'completa_nella_finestra';
        $out['motivo']=$invalid>0?'record_non_interpretabili':($truncated?'limite_raggiunto':($source==='webhooks'?'storico_non_osservabile':'lettura_limitata_alla_fonte'));
        $out['record_non_interpretabili']=$invalid;
        if (in_array($source,['scheduler','cron'],true)) { $out['scaduti_osservati']=$late; }
        if ($source==='cron') { $out['cron_wp_disabilitato']=($raw['disabilitato']??false)===true;$out['cron_di_sistema']='non_osservabile'; }
        if ($source==='webhooks') { $out['consegne_mancanti']='non_determinabile'; }
        return $out;
    }
    /** SELECT-only: no store initialization, logs, callbacks, email or HTTP. */
    public static function leggiDb(string $source,array $scope): array
    {
        global $wpdb;
        if ($source==='email') { return ['disponibile'=>false]; }
        $n=$scope['limite']+1;
        if ($source==='cron') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read bypasses option filters and persistent option-cache writes.
            $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",'cron'));
            if ($wpdb->last_error!==''||!is_string($raw)) { return ['disponibile'=>false]; }
            $cron=@unserialize($raw,['allowed_classes'=>false]);if (!is_array($cron)) { return ['disponibile'=>false]; }
            $rows=[];ksort($cron,SORT_NUMERIC);
            foreach ($cron as $stamp=>$hooks) {
                if ($stamp==='version') { continue; }
                if (!is_numeric($stamp)||!is_array($hooks)) { $rows[]=['istante_utc'=>null];continue; }
                $ts=(int)$stamp;
                if ($ts<self::istante($scope['da_utc'])||$ts>self::istante($scope['a_utc'])) { continue; }
                foreach ($hooks as $events) {
                    if (!is_array($events)) { $rows[]=['istante_utc'=>null];continue; }
                    foreach ($events as $_event) { $rows[]=['istante_utc'=>gmdate('Y-m-d\TH:i:s\Z',$ts)];if (count($rows)>=$n) { break 3; } }
                }
            }
            return ['disponibile'=>true,'records'=>$rows,'disabilitato'=>defined('DISABLE_WP_CRON')&&DISABLE_WP_CRON];
        }
        $table=$source==='scheduler'?$wpdb->prefix.'actionscheduler_actions':$wpdb->prefix.'wc_webhooks';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Discover without constructing or initializing a store.
        $exists=$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)));
        if ($wpdb->last_error!==''||$exists!==$table) { return ['disponibile'=>false]; }
        if ($source==='scheduler') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Trusted current-site prefix; only bounded public status/date columns selected.
            $rows=$wpdb->get_results($wpdb->prepare("SELECT status, scheduled_date_gmt FROM %i WHERE scheduled_date_gmt >= %s AND scheduled_date_gmt <= %s ORDER BY scheduled_date_gmt, action_id LIMIT %d",$table,str_replace(['T','Z'],[' ',''],$scope['da_utc']),str_replace(['T','Z'],[' ',''],$scope['a_utc']),$n),ARRAY_A);
            $records=[];foreach ($rows??[] as $r) { $records[]=['stato'=>$r['status'],'istante_utc'=>str_replace(' ','T',$r['scheduled_date_gmt']).'Z']; }
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- No webhook CRUD object; no URL, secret or payload selected.
            $rows=$wpdb->get_results($wpdb->prepare("SELECT status, failure_count FROM %i ORDER BY webhook_id LIMIT %d",$table,$n),ARRAY_A);
            $records=[];foreach ($rows??[] as $r) { $records[]=['stato'=>$r['status'],'fallimenti'=>ctype_digit((string)$r['failure_count'])?(int)$r['failure_count']:null]; }
        }
        return $wpdb->last_error===''?['disponibile'=>true,'records'=>$records]:['disponibile'=>false];
    }
}
