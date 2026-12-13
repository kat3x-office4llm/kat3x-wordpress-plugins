<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\CatalogGuard\Scheletro\Canonico;
use Kat3x\CatalogGuard\Scheletro\Ricevuta;
use Kat3x\CatalogGuard\Scheletro\Stato;
use Kat3x\CatalogGuard\Scheletro\Nodo;

final class Guard
{
    public const RECEIPT_MAX_BYTES = 1048576;

    public static function file(array $a, array $b, array $ma, array $mb, string $da, string $db): array
    {
        return Confronto::confronta($a,$b,$ma,$mb,$da,$db);
    }

    public static function negozio(array $a, array $ma, string $decimal, Negozio $shop, bool $whole, string $phase, array $config, array $platform, string $keyId, ?callable $sign, ?string $at=null, ?string $zone=null, ?array $request=null, bool $porta=false): array
    {
        $at=$at??gmdate('Y-m-d\TH:i:s\Z');$zone=$zone??(function_exists('wp_timezone_string')?wp_timezone_string():'Europe/Rome');
        $snapshot=$shop->leggi();$b=$snapshot['file'];$input=$a;
        $extra=[];
        foreach ($input['righe'] as &$row) {
            $sku=(string)$row['celle'][$ma['chiave']];$store=$snapshot['by_sku'][$sku]??null;
            foreach (['inizio_saldo','fine_saldo'] as $field) {
                $col=$ma[$field]??null;
                if ($col!==null && $col!=='') { $row['celle'][$col]=Valori::data((string)$row['celle'][$col],$zone)??''; }
            }
            $col=$ma['padre']??null;$typeCol=$ma['tipo']??null;
            if ($col!==null && $col!=='') {
                $parent=(string)$row['celle'][$col];
                if (str_starts_with($parent,'id:')) { $parent=$snapshot['by_id'][substr($parent,3)]['sku']??$parent;$row['celle'][$col]=$parent; }
                if ($typeCol!==null && $row['celle'][$typeCol]==='variation') {
                    $inFile=false;foreach ($a['righe'] as $candidate) { if ($candidate['celle'][$ma['chiave']]===$parent) { $inFile=true;break; } }
                    if (!$inFile && !isset($snapshot['by_sku'][$parent])) { $extra[]=['tipo'=>'orphan_variation','chiave'=>$sku,'campo'=>'padre','a'=>$parent,'b'=>null,'righe_a'=>[$row['riga']],'righe_b'=>[]]; }
                }
            }
        }
        unset($row);
        $varianti=[];
        foreach ($snapshot['by_sku'] as $sku=>$item) { if ($item['type']==='variation') { $varianti[$sku]=true; } }
        $r=Confronto::confronta($input,$b,$ma,Abbinamento::mappa($b),$decimal,'.',false,$varianti);
        $r['campi_non_confrontati_varianti']=['name'=>'WooCommerce generates variation names from the parent and attributes; variation names are not compared.'];
        $r['eccezioni']=array_merge($r['eccezioni'],$extra);
        $r['osservati']=[];
        foreach ($snapshot['by_sku'] as $sku=>$item) {
            $r['osservati'][$sku]=['stock_quantity'=>$item['stock_quantity'],'provenance'=>$item['provenance'],
                'effective_price'=>Valori::effettivo($item,$at)===null?null:Valori::decimale(Valori::effettivo($item,$at))];
        }
        $r['letture']=[];
        foreach ($snapshot['osservazioni'] as $o) { $r['letture'][]=array_intersect_key($o,array_flip(['source','dependencies','independent_of','pages_expected','pages_read','records_unique','complete','watermark_before','watermark_after','errors'])); }
        $r['limite_database_comune']=true;
        $r['rest_unavailable']=$snapshot['rest_unavailable'];
        $findings = []; $kinds = ['valore_diverso'=>'difference','solo_in_a'=>'missing','solo_in_b'=>'unexpected',
            'chiave_duplicata'=>'duplicate_key','lettura_ambigua'=>'ambiguous_locale','orphan_variation'=>'orphan_variation'];
        $fields = ['nome'=>'name','prezzo'=>'regular_price','scorta'=>'stock_quantity','stato'=>'status','tipo'=>'type','padre'=>'parent_sku','saldo'=>'sale_price','inizio_saldo'=>'sale_from','fine_saldo'=>'sale_to'];
        foreach ($snapshot['osservazioni'] as $o) { $r['not_observable']=array_values(array_unique(array_merge($r['not_observable'],$o['not_observable']))); }
        foreach ($r['eccezioni'] as $e) {
            if (in_array($e['chiave'],$snapshot['permission_elements'],true) || in_array($e['chiave'],$snapshot['ambiguous'],true)) { continue; }
            if (!isset($kinds[$e['tipo']]) || ($e['tipo'] === 'solo_in_b' && !$whole)) { continue; }
            $kind = $kinds[$e['tipo']];
            if (($e['campo']??'')==='tipo' && ($e['a']??'')==='simple' && ($e['b']??'')==='variable') { $kind='type_changed'; } $field = $fields[$e['campo']??'']??'sku';
            if (in_array($field,$r['not_observable'],true)) { continue; }
            $expected = $e['a']??$e['valore_a']??null; $observed = $e['b']??$e['valore_b']??null;
            if ($kind === 'missing') {
                if (empty($snapshot['osservazione']['complete'])) { continue; }
                $expected = $e['chiave'];
                if (isset($snapshot['eliminati'][$e['chiave']])) { $kind='deleted'; $field='status'; $observed='trash'; }
            } elseif ($kind === 'unexpected') { $observed = $e['chiave']; }
            elseif ($kind === 'duplicate_key') { $expected=$e['chiave'];$observed=$e['chiave']; }
            $finding = ['kind'=>$kind,'entity'=>$e['chiave'],'field'=>$field,'expected'=>$expected,'observed'=>$observed,
                'provenance'=>'db_crud','evidence'=>array_keys($snapshot['osservazioni'])];
            if (!$porta && isset($e['classe_differenza'])) { $finding['classe_differenza']=$e['classe_differenza']; }
            if (!$porta && $kind==='ambiguous_locale') { $finding['readings']=$e['letture']; }
            if (!$porta && $kind==='duplicate_key') { $finding['rows']=$e['righe_a']; }
            $findings[] = $finding;
        }
        foreach ($snapshot['permission_elements'] as $sku) {
            $wanted=false;foreach ($a['righe'] as $row) { if ($row['celle'][$ma['chiave']]===$sku) { $wanted=true;break; } }
            if ($wanted) { $findings[]=['kind'=>'not_authorized','entity'=>$sku,'field'=>'sku','expected'=>null,'observed'=>null,'provenance'=>'permission','evidence'=>array_keys($snapshot['osservazioni'])]; }
        }
        $factsForState=['identity_ambiguous'=>(bool)$snapshot['ambiguous'],'permission_elements'=>$snapshot['permission_elements'], 'not_observable'=>$r['not_observable']];
        $decision=Stato::calcola($snapshot['osservazioni'],$factsForState);
        if (in_array($decision['state'],['conflict','stale','unknown','denied'],true)) { $findings=[];$r['eccezioni']=[];$r['osservati']=[];foreach ($r['quadratura'] as &$q) { $q=['stato'=>'non_calcolabile','campi_mancanti'=>[$decision['state']],'totale_a'=>null,'totale_b'=>null,'differenza'=>null,'per_voce'=>[]]; }unset($q); }
        foreach ($snapshot['ambiguous'] as $sku) { $r['osservati'][$sku]=null; }
        $kindCounts = array_count_values(array_column($findings,'kind'));
        // Without a signer (no PHP sodium) the comparison and the local report stay; no signed receipt is made.
        if ($sign === null) {
            $r['conteggi']=array_count_values(array_column($r['eccezioni'],'tipo'));
            $r['senza_sku'] = $snapshot['senza_sku'];
            return $r;
        }
        $facts = $a['fatti'];
        $data = ['contract'=>$config['receipt_contract'],'phase'=>$phase,'request'=>$request ?? Ricevuta::richiesta(),
            'producer'=>['shop_ref'=>'locale-non-ammesso','plugin'=>['slug'=>$config['product']['slug'],'release'=>$config['product']['release'],'build_digest'=>$config['distribution']['bill_of_materials_sha256']],'installation_key_id'=>$keyId],
            'platform'=>$platform + ['importer'=>['slug'=>'non_dichiarato','version'=>'non_dichiarato','zip_sha256'=>null]],
            'source_file'=>['sha256'=>$facts['sha256'],'bytes'=>$facts['byte'],'encoding'=>$facts['codifica'],'bom'=>$facts['bom'],
                'delimiter'=>$facts['separatore'],'quote'=>'"','newline'=>$facts['a_capo'],'rows_total'=>$facts['righe_dati'],'mapping_digest'=>Abbinamento::digest($ma)],
            'scope'=>['identity'=>'sku','fields_supported'=>array_values(array_diff(array_merge(['sku'],array_values(array_intersect_key($fields,array_filter($ma,static fn($v):bool=>$v!==null && $v!=='')))),$r['not_observable'])),'fields_excluded'=>$r['not_observable'], 'at_instant'=>$at],
            'observations'=>$snapshot['osservazioni'],
            'result'=>['counts'=>['expected'=>count($a['righe']),'observed'=>$snapshot['osservazione']['records_unique'],'matched'=>$r['chiavi']['abbinate_uniche'],
                'differing'=>$kindCounts['difference']??0,'missing'=>$kindCounts['missing']??0,'unexpected'=>$kindCounts['unexpected']??0], 'findings'=>$findings],
            'calculation'=>['engine_release'=>$config['domain']['release'],'ruleset_digest'=>hash('sha256',Canonico::codifica($r['regole']))],
            'privacy'=>['export_schema'=>'catalog-guard.export/0.1']];
        $receipt = Ricevuta::crea($data,$config['compatibility'],$factsForState,$porta ? self::schemaDati() : null);
        $receipt = Esportazione::ricevuta($receipt);
        if ($porta) { $receipt = self::uscitaPorta($receipt); Ricevuta::schema($receipt,self::schemaRicevuta(false)); }
        $r['ricevuta'] = $sign($receipt);
        if ($porta) { Ricevuta::schema($r['ricevuta'],self::schemaRicevuta()); }
        $r['conteggi']=array_count_values(array_column($r['eccezioni'],'tipo'));
        $r['senza_sku'] = $snapshot['senza_sku'];
        return $r;
    }

    private static function oggetto(array $properties, ?array $required=null): array
    {
        return ['type'=>'object','additionalProperties'=>false,'properties'=>$properties,'required'=>$required ?? array_keys($properties)];
    }

    private static function lista(array $items): array { return ['type'=>'array','items'=>$items]; }

    public static function schemaIngresso(): array
    {
        $mapping=[];
        foreach (Abbinamento::campi() as $field) { $mapping[$field]=['type'=>['string','null']]; }
        return self::oggetto([
            'csv'=>['type'=>'string','maxLength'=>self::RECEIPT_MAX_BYTES],
            'mapping'=>self::oggetto($mapping,['chiave']),
            'decimal'=>['type'=>'string','enum'=>['.',',']], 'whole'=>['type'=>'boolean'],
            'phase'=>['type'=>'string','enum'=>['prima','dopo']], 'request'=>Ricevuta::schemaRichiesta(true)
        ],['csv','mapping','decimal','whole','phase']);
    }

    /** Every object in the signed response has its own closed schema. */
    public static function schemaRicevuta(bool $firmata=true): array
    {
        $text=['type'=>'string']; $nullable=['type'=>['string','null']]; $number=['type'=>'integer','minimum'=>0];
        $texts=self::lista($text); $numbers=self::lista($number);
        $omitted=self::oggetto(['omesso'=>['type'=>'boolean','enum'=>[true]],'byte'=>$number,'classe_differenza'=>$text],['omesso','byte']);
        $value=$omitted; $value['type']=['string','null','object'];
        $value['pattern']='^(?:prodotto:[1-9][0-9]*|-?[0-9]+(?:\.[0-9]+)?|[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z|simple|variable|variation|external|grouped|publish|draft|pending|private|future|trash|parent|true|false|omesso)$';
        $observation=self::oggetto(['source'=>$text,'independent_of'=>$texts,'read_at'=>$text,
            'pages_expected'=>$number,'pages_read'=>$number,'records_seen'=>$number,'records_unique'=>$number,
            'duplicates_dropped'=>$number,'http_status'=>$numbers,'errors'=>$texts,'watermark'=>$nullable,'cache_hint'=>$nullable]);
        $plugin=self::oggetto(['slug'=>['type'=>'string','enum'=>['kat3x-catalog-guard']], 'release'=>$text,'build_digest'=>$nullable]);
        $producer=self::oggetto(['node'=>$text,'shop_ref'=>$text,'plugin'=>$plugin,'installation_key_id'=>$text],$firmata ? null : ['shop_ref','plugin','installation_key_id']);
        $platform=self::oggetto(['wordpress'=>$text,'woocommerce'=>$text,
            'importer'=>self::oggetto(['slug'=>$text,'version'=>$text,'zip_sha256'=>$nullable]),
            'translation_plugin'=>self::oggetto(['slug'=>$text,'version'=>$text])],[]);
        $source=self::oggetto(['sha256'=>$text,'bytes'=>$number,'encoding'=>$text,'bom'=>['type'=>'boolean'],
            'delimiter'=>$nullable,'quote'=>$text,'newline'=>$nullable,'rows_total'=>$number,'mapping_digest'=>$text]);
        $scope=self::oggetto(['identity'=>$text,'fields_supported'=>$texts,'fields_excluded'=>$texts,'at_instant'=>$text]);
        $counts=[]; foreach (['expected','observed','matched','differing','missing','unexpected'] as $field) { $counts[$field]=$number; }
        $finding=self::oggetto(['kind'=>['type'=>'string','enum'=>['difference','missing','unexpected','ambiguous_locale','orphan_variation','duplicate_key','type_changed','parent_managed_stock','sale_window','not_authorized','deleted']],
            'entity'=>['type'=>'string','pattern'=>'^prodotto:[1-9][0-9]*$'],
            'field'=>['type'=>'string','enum'=>['sku','name','regular_price','sale_price','stock_quantity','status','type','parent_sku','sale_from','sale_to','attributes']],
            'expected'=>$value,'observed'=>$value,'provenance'=>['type'=>'string','enum'=>['db_crud','permission']],'evidence'=>$numbers]);
        $signature=self::oggetto(['alg'=>['type'=>'string','enum'=>['ed25519']],'key_id'=>$text,'public_key'=>$text,'signed_at'=>$text,'value'=>$text]);
        if (!$firmata) { $signature['type']=['object','null']; }
        return self::oggetto(['contract'=>['type'=>'string','enum'=>['catalog-guard.receipt/0.4']],
            'receipt_id'=>$text,'phase'=>['type'=>'string','enum'=>['prima','dopo']], 'request'=>Ricevuta::schemaRichiesta(),
            'producer'=>$producer,'platform'=>$platform,'source_file'=>$source,'scope'=>$scope,'observations'=>self::lista($observation),
            'result'=>self::oggetto(['counts'=>self::oggetto($counts),'findings'=>self::lista($finding)]),
            'state'=>['type'=>'string','enum'=>['verified','partial','conflict','unknown','stale','denied']],
            'state_reasons'=>$texts,'not_observable'=>$texts,'calculation'=>self::oggetto(['engine_release'=>$text,'ruleset_digest'=>$text]),
            'privacy'=>self::oggetto(['export_schema'=>['type'=>'string','enum'=>['catalog-guard.export/0.1']]]),'signature'=>$signature]);
    }

    /** Internal observations are validated before the public projection. */
    public static function schemaDati(): array
    {
        $schema=self::schemaRicevuta(false);
        foreach (['receipt_id','state','state_reasons','not_observable','signature'] as $field) { unset($schema['properties'][$field]); }
        $schema['required']=array_keys($schema['properties']);
        $finding=&$schema['properties']['result']['properties']['findings']['items'];
        $finding['properties']['entity']=['type'=>'string'];
        foreach (['expected','observed'] as $side) { unset($finding['properties'][$side]['pattern']); }
        unset($finding);
        $obs=&$schema['properties']['observations']['items'];
        $text=['type'=>'string']; $nullable=['type'=>['string','null']]; $integer=['type'=>['integer','null']];
        $raw=[];
        foreach (['id','sku','name','type','parent_id','regular_price','sale_price','sale_from','sale_to','status','_denied_sku'] as $field) { $raw[$field]=$nullable; }
        $raw['authorized']=['type'=>'boolean']; $raw['manage_stock']=['type'=>['boolean','string','null']]; $raw['stock_quantity']=['type'=>['integer','string','null']];
        $comparison=$raw; $comparison['regular_price']=$integer; $comparison['sale_price']=$integer;
        $comparison['parent_sku']=$nullable; $comparison['provenance']=$text;
        $comparison['stock_quantity']=$integer;
        $comparison['name']=self::oggetto(['sha256'=>$text,'bytes'=>['type'=>'integer','minimum'=>0]]);
        $comparison['name']['type']=['object','null'];
        $obs['properties'] += ['dependencies'=>self::lista($text),'page_ids'=>self::lista(['type'=>'integer']),
            'records_total'=>$integer,'watermark_before'=>$nullable,'watermark_after'=>$nullable,'retries'=>['type'=>'integer'],
            'permission_scope'=>$nullable,'records'=>self::lista(self::oggetto($raw,[])), 'complete'=>['type'=>'boolean'],
            'comparison'=>self::lista(self::oggetto($comparison,[])), 'not_observable'=>self::lista($text),
            'permission_elements'=>self::lista($text),'identity_ambiguous'=>['type'=>'boolean'],'required'=>['type'=>'boolean']];
        unset($obs);
        return $schema;
    }

    /** Local opaque references retain equality without exporting technical free text. */
    private static function uscitaPorta(array $receipt): array
    {
        $references=[];
        $reference=static function (string $value) use (&$references): string {
            $key='value:'.$value;
            if (!isset($references[$key])) { $references[$key]='prodotto:'.(count($references)+1); }
            return $references[$key];
        };
        foreach ($receipt['result']['findings'] as &$finding) {
            $finding['entity']=$reference($finding['entity']);
            foreach (['expected','observed'] as $side) {
                $value=$finding[$side]; if ($value===null || is_array($value)) { continue; }
                if (in_array($finding['field'],['sku','parent_sku'],true)) { $finding[$side]=$reference($value); }
                elseif (in_array($finding['field'],['regular_price','sale_price','stock_quantity'],true)) {
                    if (preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D',$value)!==1) { $finding[$side]='omesso'; }
                } elseif (in_array($finding['field'],['sale_from','sale_to'],true)) {
                    if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D',$value)!==1) { $finding[$side]='omesso'; }
                } elseif (!in_array($value,['simple','variable','variation','external','grouped','publish','draft','pending','private','future','trash','parent','true','false','0','1'],true)) { $finding[$side]='omesso'; }
            }
        }
        unset($finding);
        return $receipt;
    }

    public static function ricevuta(mixed $input, array $config): array|\WP_Error
    {
        if (!current_user_can('manage_woocommerce')) { return new \WP_Error('permission_denied','permission_denied'); }
        try {
            Ricevuta::schema($input,self::schemaIngresso());
            if (strlen($input['csv'])>self::RECEIPT_MAX_BYTES) { throw new \InvalidArgumentException('input_invalid'); }
            $request=null;
            if (array_key_exists('request',$input)) {
                try { $request=Ricevuta::validaRichiesta($input['request']); }
                catch (\Throwable $error) { return new \WP_Error('request_invalid','request_invalid'); }
            }
            $file=Csv::leggi($input['csv']); Abbinamento::valida($input['mapping'],$file['intestazioni']);
            // Validate expected cells before accessing a source or a signing key.
            Confronto::prepara($file,$input['mapping'],$input['decimal']);
            if (!function_exists('wc_get_products')) { return new \WP_Error('woocommerce_unavailable','woocommerce_unavailable'); }
            $node=new Nodo($config); $key=$node->chiave(); global $wp_version;
            $result=self::negozio($file,$input['mapping'],$input['decimal'],new Negozio(),$input['whole'],$input['phase'],
                $config,['wordpress'=>(string)$wp_version,'woocommerce'=>defined('WC_VERSION')?WC_VERSION:'non_dichiarato'],
                $key['id_chiave'],[$node,'firma'],null,null,$request,true);
            return $result['ricevuta'];
        } catch (\InvalidArgumentException $error) { return new \WP_Error('input_invalid','input_invalid'); }
        catch (\Throwable $error) {
            $code=in_array($error->getMessage(),['node_address_changed','key_invalid','node_invalid'],true) ? $error->getMessage() : 'operation_failed';
            return new \WP_Error($code,$code);
        }
    }

    /**
     * Skeleton 0.3.0 (fabbrica.json 0.4, addition 5): registers the product's abilities all or nothing. Card, definitions
     * and contract are compared BEFORE the first registration (a difference registers nothing, not even the node); then the
     * contract abilities, then $resto (the signed receipt and the node, outside the contract); a result other than
     * 'registrate' or an exception removes again every name this call added. Nothing registered before it is touched.
     */
    public static function registra(array $carta, ?array $contratto, array $definizioni, callable $resto, callable $permesso): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\CatalogGuard\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        $tutti=array_column($carta['abilities'],'name');
        $prima=array_values(array_filter($tutti,static fn(string $n): bool=>function_exists('wp_has_ability') && wp_has_ability($n)));
        $out=['status'=>'registrate','registered'=>[],'already_registered'=>[]];
        try {
            foreach ([static fn(): array=>\Kat3x\CatalogGuard\Scheletro\Abilities::registra($definizioni,$permesso,$carta,$contratto),$resto] as $passo) {
                $r=$passo();
                $out['status']=$r['status']??'registrazione_fallita';
                $out['registered']=array_merge($out['registered'],$r['registered']??[]);
                $out['already_registered']=array_merge($out['already_registered'],$r['already_registered']??[]);
                if (isset($r['point'])) { $out['point']=$r['point']; }
                if ($out['status']!=='registrate') { break; }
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

    /** Removes again the abilities this registration added (only names of this product's card). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability') && function_exists('wp_has_ability') && wp_has_ability($n)) { wp_unregister_ability($n); } }
    }
}
