<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The four public reads and the plain HTML pages. Read-only: no call here writes anything. */
final class Guide
{
    public const LETTURE=['guides-search'=>'search','guides-get'=>'get','product-help'=>'help','troubleshooting-lookup'=>'troubleshooting'];

    /** Input schema of a read: the generated contract (dominio/abilities.generato.php) is its only source. */
    public static function schema(string $op): array
    {
        $name=array_search($op,self::LETTURE,true);
        $a=$name===false?null:(Prodotto::contratto()[Prodotto::SLUG.'/'.$name]??null);
        return is_array($a)?$a['input_schema']:['type'=>'object','additionalProperties'=>false,'required'=>[],'properties'=>[]];
    }

    public static function valida(string $op, mixed $input): array
    {
        if (!in_array($op,self::LETTURE,true) || !is_array($input) || ($input!==[] && array_is_list($input))) { throw new \InvalidArgumentException('input'); }
        // Required and allowed fields, and the limits below, come from the same contract that WordPress registers.
        $schema=self::schema($op); $allowed=array_keys($schema['properties']);
        if ($allowed===[] || array_diff(array_keys($input),$allowed)!==[] || array_diff($schema['required'],array_keys($input))!==[]) { throw new \InvalidArgumentException('input'); }
        foreach (['document_id','product_id','task_id','symptom_id'] as $k) { if (array_key_exists($k,$input) && (!is_string($input[$k]) || preg_match(Prodotto::ID,$input[$k])!==1)) { throw new \InvalidArgumentException('id'); } }
        $form=Lingue::forma($input['lang']); if ($form===null) { throw new \InvalidArgumentException('lang'); }
        $code=Lingue::codice($form);
        if ($code===null) { throw new \InvalidArgumentException('locale_non_supportata'); }
        $input['lang']=$code;
        if (array_key_exists('release',$input) && (!is_string($input['release']) || preg_match(Prodotto::RELEASE,$input['release'])!==1)) { throw new \InvalidArgumentException('release'); }
        if (array_key_exists('section_id',$input) && (!is_string($input['section_id']) || preg_match('/^s\d{2}$/D',$input['section_id'])!==1)) { throw new \InvalidArgumentException('section'); }
        if ($op==='search') {
            $q=$schema['properties']['query']; $l=$schema['properties']['limit'];
            if (!is_string($input['query']) || trim($input['query'])==='' || mb_strlen($input['query'])>$q['maxLength'] || preg_match('/[\x00-\x1f\x7f]/',$input['query'])===1) { throw new \InvalidArgumentException('query'); }
            if (array_key_exists('limit',$input) && (!is_int($input['limit']) || $input['limit']<$l['minimum'] || $input['limit']>$l['maximum'])) { throw new \InvalidArgumentException('limit'); }
            if (array_key_exists('cursor',$input) && (!is_string($input['cursor']) || preg_match('/^[A-Za-z0-9_-]{1,2000}$/D',$input['cursor'])!==1)) { throw new \InvalidArgumentException('cursor'); }
            if (array_key_exists('release',$input) && !array_key_exists('product_id',$input)) { throw new \InvalidArgumentException('release'); }
        }
        return $input;
    }

    public function esegui(string $op, mixed $input=[]): array
    {
        try { $in=self::valida($op,$input); }
        catch (\InvalidArgumentException $e) { return Prodotto::risposta('VALIDATION_FAILED',null,[],[],$e->getMessage()==='locale_non_supportata'?'locale_non_supportata':'input_non_valido'); }
        $s=Archivio::leggi();
        return match ($op) {
            'search'=>self::cerca($s,$in),
            'get'=>self::documento($s,$in),
            'help'=>self::aiuto($s,$in),
            default=>self::problema($s,$in),
        };
    }

    /** Release resolution: no release means the public current one, returned explicitly; never a silent redirect. */
    private static function risolvi(array $s, string $pid, ?string $rel, string $part): array
    {
        $p=$s['prodotti'][$pid]??null;
        if ($p===null) { return ['status'=>'NOT_FOUND','reason'=>'nessuna_guida']; }
        $current=$p['puntatore'][$part];
        if ($rel===null) {
            if ($current===null) { return ['status'=>'NON_VERIFICABILE','reason'=>'nessuna_release_pubblicata']; }
            $rel=$current;
        }
        $r=$p['releases'][$rel]??null;
        if ($r===null) { return ['status'=>'NON_VERIFICABILE','reason'=>'release_assente']; }
        if (in_array($r['stato'],['CANDIDATO','RITIRATO'],true)) { return ['status'=>'NOT_FOUND','reason'=>'nessuna_guida']; }
        $status=$rel===$current?'OK':'STANTIO';
        return ['status'=>$status,'reason'=>$status==='OK'?null:'release_storica','release'=>$rel,'bundle'=>$r['bundle']];
    }

    private static function contesto(array $b): array
    {
        return ['product_id'=>$b['product_id'],'release'=>$b['release'],'doc_revision'=>$b['doc_revision'],'source_set_sha256'=>$b['source_set_sha256'],'bundle_sha256'=>$b['bundle_sha256']];
    }

    private static function fatti(array $b): array
    {
        $map=[]; foreach (($b['pack']['claims']??[]) as $c) { $map[$c['claim_id']]=$c; }
        return $map;
    }

    private static function fonti(array $b): array
    {
        $map=[]; foreach ($b['sources'] as $src) { $map[$src['source_public_id']]=$src['sha256']; }
        return $map;
    }

    /** A source changed after approval makes every derived claim stale. */
    private static function stantio(array $s, array $b, array $claims): bool
    {
        $changed=$s['fonti_cambiate'][$b['product_id']]??[]; if ($changed===[]) { return false; }
        $map=self::fatti($b); $src=self::fonti($b);
        foreach ($claims as $cid) {
            $sid=$map[$cid]['source_public_id']??null;
            if ($sid!==null && isset($changed[$sid]) && $changed[$sid]!==($src[$sid]??null)) { return true; }
        }
        return false;
    }

    /** A fallback language is always declared to the reader, never presented as the language asked for. */
    private static function ripiego(string $asked, string $served): array
    {
        return $asked===$served?[]:['lingua_di_ripiego:'.$asked.'->'.$served];
    }

    public static function link(string $doc, string $lang, string $rel): string
    {
        return add_query_arg(['kat3x_guide'=>$doc,'kat3x_lang'=>$lang,'kat3x_release'=>$rel],home_url('/'));
    }

    /** Split a guide into numbered sections: id sNN, title and body. */
    public static function sezioni(string $text): array
    {
        $out=[];
        if (preg_match_all('/^## (\d+)\. (.+)$/m',$text,$m,PREG_OFFSET_CAPTURE|PREG_SET_ORDER)<1) { return $out; }
        foreach ($m as $i=>$row) {
            $start=$row[0][1]+strlen($row[0][0]); $end=isset($m[$i+1])?$m[$i+1][0][1]:strlen($text);
            $out[sprintf('s%02d',(int)$row[1][0])]=['title'=>trim($row[2][0]),'body'=>trim(substr($text,$start,$end-$start))];
        }
        return $out;
    }

    private static function citazioni(array $b, array $doc, array $sections): array
    {
        $map=self::fatti($b); $src=self::fonti($b); $out=[];
        foreach ($sections as $sec) {
            foreach ($sec['claims'] as $cid) {
                $sid=$map[$cid]['source_public_id']??null;
                $out[]=['claim_id'=>$cid,'source_public_id'=>$sid,
                    'document_id'=>$doc['document_id'],'section_id'=>$sec['section_id'],'release'=>$b['release'],'doc_revision'=>$b['doc_revision'],
                    'canonical_public_ref'=>self::link($doc['document_id'],$doc['lang'],$b['release']).'#'.$sec['section_id'],'source_digest'=>$sid!==null?($src[$sid]??null):null];
            }
        }
        return $out;
    }

    private static function prodottoDi(array $s, string $docId): ?string
    {
        foreach ($s['prodotti'] as $pid=>$p) {
            foreach ($p['releases'] as $r) { foreach ($r['bundle']['documents'] as $d) { if ($d['document_id']===$docId) { return (string)$pid; } } }
        }
        return null;
    }

    private static function cerca(array $s, array $in): array
    {
        $lang=$in['lang']; $q=mb_strtolower(trim($in['query'])); $limit=$in['limit']??20;
        $targets=[];
        $pids=isset($in['product_id'])?[$in['product_id']]:array_map('strval',array_keys($s['prodotti']));
        foreach ($pids as $pid) {
            $res=self::risolvi($s,$pid,$in['release']??null,'guida');
            if (in_array($res['status'],['OK','STANTIO'],true)) { $targets[]=$res; }
            elseif (isset($in['product_id'])) { return Prodotto::risposta($res['status'],null,[],[],$res['reason'],$lang,null); }
        }
        if ($targets===[]) { return Prodotto::risposta('NON_VERIFICABILE',null,['items'=>[],'next_cursor'=>null],[],'nessuna_release_pubblicata',$lang,null); }
        $revisions=array_map(static fn($t)=>[$t['bundle']['product_id'],$t['release'],$t['bundle']['doc_revision']],$targets);
        $key=Prodotto::sha($q."\n".$lang."\n".($in['product_id']??'')."\n".($in['release']??''));
        $offset=0;
        if (isset($in['cursor'])) {
            $raw=strtr($in['cursor'],'-_','+/'); $raw.=str_repeat('=',(4-strlen($raw)%4)%4);
            $c=json_decode((string)base64_decode($raw,true),true);
            if (!is_array($c) || ($c['q']??null)!==$key || !is_int($c['o']??null) || $c['o']<0 || !is_array($c['r']??null)) { return Prodotto::risposta('VALIDATION_FAILED',null,[],[],'cursore_non_valido',$lang,null); }
            if ($c['r']!==$revisions) { return Prodotto::risposta('STANTIO',null,['items'=>[],'next_cursor'=>null],[],'cursore_scaduto',$lang,null); }
            $offset=$c['o'];
        }
        $hits=[]; $stale=false; $limits=[]; $served=$lang;
        foreach ($targets as $t) {
            $b=$t['bundle']; $have=array_column(array_filter($b['documents'],static fn($d)=>$d['state']==='PUBBLICATO'),'lang');
            $use=null; foreach (Lingue::catena($lang) as $l) { if (in_array($l,$have,true)) { $use=$l; break; } }
            if ($use===null) { continue; }
            $served=$use; $limits=array_merge($limits,self::ripiego($lang,$use));
            foreach ($b['documents'] as $d) {
                if ($d['state']!=='PUBBLICATO' || $d['lang']!==$use) { continue; }
                $body=self::sezioni($d['text']);
                foreach ($d['sections'] as $sec) {
                    if ($sec['claims']===[]) { continue; }
                    $part=$body[$sec['section_id']]??['title'=>'','body'=>''];
                    $hay=$part['title']."\n".$part['body']; $pos=mb_stripos($hay,$q);
                    if ($pos===false) { continue; }
                    $isStale=$t['status']==='STANTIO' || self::stantio($s,$b,$sec['claims']); $stale=$stale||$isStale;
                    $hits[]=['document_id'=>$d['document_id'],'lang'=>$d['lang'],'title'=>$d['title'],'section_id'=>$sec['section_id'],'section_title'=>$part['title'],
                        'snippet'=>mb_substr($hay,max(0,$pos-60),160),'product_id'=>$b['product_id'],'release'=>$b['release'],'stale'=>$isStale,
                        'citations'=>self::citazioni($b,$d,[$sec])];
                }
            }
        }
        $page=array_slice($hits,$offset,$limit);
        $next=null;
        if ($offset+$limit<count($hits)) { $next=rtrim(strtr(base64_encode((string)wp_json_encode(['q'=>$key,'o'=>$offset+$limit,'r'=>$revisions])),'+/','-_'),'='); }
        $citations=[]; foreach ($page as $h) { foreach ($h['citations'] as $c) { $citations[]=$c; } }
        $ctx=count($targets)===1?self::contesto($targets[0]['bundle']):null;
        $status=$page===[]?'EMPTY':($stale?'STANTIO':'OK');
        return Prodotto::risposta($status,$ctx,['items'=>$page,'next_cursor'=>$next,'total'=>count($hits)],$citations,$status==='STANTIO'?'contenuto_stantio':null,$lang,$served,array_values(array_unique($limits)));
    }

    private static function documento(array $s, array $in): array
    {
        $id=$in['document_id']; $lang=$in['lang'];
        $pid=self::prodottoDi($s,$id);
        if ($pid===null) { return Prodotto::risposta('NOT_FOUND',null,[],[],'nessuna_guida',$lang,null); }
        $res=self::risolvi($s,$pid,$in['release']??null,'guida');
        if (!in_array($res['status'],['OK','STANTIO'],true)) { return Prodotto::risposta($res['status'],null,[],[],$res['reason'],$lang,null); }
        $b=$res['bundle']; $doc=null; $langs=[];
        foreach ($b['documents'] as $d) { if ($d['document_id']===$id && $d['state']==='PUBBLICATO') { $langs[]=$d['lang']; } }
        foreach (Lingue::catena($lang) as $l) {
            foreach ($b['documents'] as $d) {
                if ($d['lang']===$l && $d['document_id']===$id) { $doc=$d; }
            }
            if ($doc!==null) { break; }
        }
        if ($doc===null) {
            if ($langs!==[]) { return Prodotto::risposta('NON_VERIFICABILE',self::contesto($b),['languages_available'=>$langs,'languages_missing'=>array_values(array_diff(array_column(Lingue::registro()['lingue'],'codice'),$langs)),'five_languages_complete'=>false,'notice'=>Prodotto::messaggio('lingua_mancante')],[],'lingua_mancante',$lang,null); }
            return Prodotto::risposta('NOT_FOUND',null,[],[],'nessuna_guida',$lang,null);
        }
        if ($doc['state']!=='PUBBLICATO') { return Prodotto::risposta('NOT_FOUND',null,[],[],'nessuna_guida',$lang,null); }
        $body=self::sezioni($doc['text']); $sections=$doc['sections']; $text=$doc['text'];
        if (isset($in['section_id'])) {
            $sections=array_values(array_filter($sections,static fn($x)=>$x['section_id']===$in['section_id']));
            if ($sections===[]) { return Prodotto::risposta('NOT_FOUND',self::contesto($b),[],[],'sezione_assente',$lang,null); }
            $text=$body[$in['section_id']]['body']??'';
        }
        $form=$doc['kind']==='guide'?Prodotto::forma($doc['text'],$doc['lang']):['stato'=>'riferimento_tecnico','motivi'=>[],'parole_elenco_chiuso'=>0];
        $claims=[]; foreach ($sections as $sec) { foreach ($sec['claims'] as $c) { $claims[]=$c; } }
        $stale=$res['status']==='STANTIO' || self::stantio($s,$b,$claims);
        $notices=[]; if ($res['status']==='STANTIO') { $notices[]=Prodotto::messaggio('storica'); } elseif ($stale) { $notices[]=Prodotto::messaggio('stantia'); }
        if ($form['stato']==='da_semplificare') { $notices[]=Prodotto::messaggio('da_semplificare'); }
        $limits=self::ripiego($lang,$doc['lang']); if ($limits!==[]) { $notices[]=Prodotto::messaggio('ripiego'); }
        $data=['document_id'=>$doc['document_id'],'lang'=>$doc['lang'],'kind'=>$doc['kind'],'title'=>$doc['title'],'document_sha256'=>$doc['sha256'],
            'sections'=>array_map(static fn($x)=>['section_id'=>$x['section_id'],'title'=>$body[$x['section_id']]['title']??'','claims'=>$x['claims']],$sections),
            'text'=>$text,'form'=>$form['stato'],'form_reasons'=>$form['motivi'],'closed_list_words'=>$form['parole_elenco_chiuso'],'notices'=>$notices,
            'languages_available'=>$langs,'five_languages_complete'=>count(array_unique($langs))===5,'direction'=>Lingue::direzione($doc['lang']),'link'=>self::link($doc['document_id'],$doc['lang'],$b['release'])];
        $status=$stale?'STANTIO':'OK';
        return Prodotto::risposta($status,self::contesto($b),$data,self::citazioni($b,$doc,$sections),$status==='STANTIO'?($res['reason']??'fonte_cambiata'):null,$lang,$doc['lang'],$limits);
    }

    private static function pacchetto(array $s, array $in): array
    {
        $pid=$in['product_id'];
        $res=self::risolvi($s,$pid,$in['release']??null,'pack');
        if (!in_array($res['status'],['OK','STANTIO'],true)) { return ['risposta'=>Prodotto::risposta($res['status'],null,[],[],$res['reason'],$in['lang'],null)]; }
        $b=$res['bundle'];
        if ($b['pack']===null) { return ['risposta'=>Prodotto::risposta('NON_VERIFICABILE',self::contesto($b),[],[],'pack_assente',$in['lang'],null)]; }
        return ['res'=>$res,'bundle'=>$b];
    }

    private static function voci(array $b, string $list, string $key, string $want, string $lang): array
    {
        $found=null; $langs=[];
        foreach ($b['pack'][$list] as $t) {
            if ($t[$key]===$want) { $langs[]=$t['lang']; }
            if ($t[$key]===$want && $t['lang']===$lang) { $found=$t; }
        }
        return [$found,$langs];
    }

    private static function fattiCitati(array $b, array $ids): array
    {
        $map=self::fatti($b); $out=[];
        foreach ($ids as $cid) {
            $c=$map[$cid]??null; if ($c===null) { continue; }
            $out[]=['claim_id'=>$cid,'kind'=>$c['kind'],'parents'=>$c['parents'],'attestation'=>'documentata','observed_on_site'=>false];
        }
        return $out;
    }

    private static function sezioneDi(array $b, string $docId, string $lang, string $sectionId): array
    {
        foreach ($b['documents'] as $d) {
            if ($d['document_id']===$docId && $d['lang']===$lang) {
                foreach ($d['sections'] as $sec) { if ($sec['section_id']===$sectionId) { return [$d,$sec]; } }
            }
        }
        return [null,null];
    }

    private static function aiuto(array $s, array $in): array
    {
        $r=self::pacchetto($s,$in); if (isset($r['risposta'])) { return $r['risposta']; }
        $b=$r['bundle']; $lang=$in['lang'];
        $t=null; $langs=[];
        foreach (Lingue::catena($lang) as $l) { [$t,$langs]=self::voci($b,'tasks','task_id',$in['task_id'],$l); if ($t!==null) { break; } }
        if ($t===null && $langs===[]) { return Prodotto::risposta('NON_VERIFICABILE',self::contesto($b),[],[],'funzione_assente',$lang,null); }
        if ($t===null) { return Prodotto::risposta('NON_VERIFICABILE',self::contesto($b),['languages_available'=>$langs,'languages_missing'=>array_values(array_diff(array_column(Lingue::registro()['lingue'],'codice'),$langs)),'five_languages_complete'=>false,'notice'=>Prodotto::messaggio('lingua_mancante')],[],'lingua_mancante',$lang,null); }
        [$doc,$sec]=self::sezioneDi($b,$t['document_id'],$t['lang'],$t['section_id']);
        $claims=$sec['claims']??[];
        $stale=$r['res']['status']==='STANTIO' || self::stantio($s,$b,$claims);
        $data=['task_id'=>$t['task_id'],'title'=>$t['title'],'prerequisites'=>$t['prerequisites'],'steps'=>$t['steps'],'verification'=>$t['verification'],
            'recovery'=>$t['recovery'],'limits'=>$t['limits'],'claims'=>self::fattiCitati($b,$claims),'observed_on_site'=>false,
            'languages_available'=>$langs,'five_languages_complete'=>count(array_unique($langs))===5];
        $status=$stale?'STANTIO':'OK';
        return Prodotto::risposta($status,self::contesto($b),$data,$doc!==null?self::citazioni($b,$doc,[$sec]):[],$status==='STANTIO'?($r['res']['reason']??'fonte_cambiata'):null,$lang,$t['lang'],self::ripiego($lang,$t['lang']));
    }

    private static function problema(array $s, array $in): array
    {
        $r=self::pacchetto($s,$in); if (isset($r['risposta'])) { return $r['risposta']; }
        $b=$r['bundle']; $lang=$in['lang'];
        $t=null; $langs=[];
        foreach (Lingue::catena($lang) as $l) { [$t,$langs]=self::voci($b,'symptoms','symptom_id',$in['symptom_id'],$l); if ($t!==null) { break; } }
        if ($t===null) {
            return Prodotto::risposta('NON_VERIFICABILE',self::contesto($b),$langs===[]?[]:['languages_available'=>$langs,'five_languages_complete'=>false,'notice'=>Prodotto::messaggio('lingua_mancante')],[],$langs===[]?'sintomo_assente':'lingua_mancante',$lang,null);
        }
        [$doc,$sec]=self::sezioneDi($b,$t['document_id'],$t['lang'],$t['section_id']);
        $claims=$sec['claims']??[];
        $stale=$r['res']['status']==='STANTIO' || self::stantio($s,$b,$claims);
        $data=['symptom_id'=>$t['symptom_id'],'symptom'=>$t['symptom'],'probable_cause'=>$t['probable_cause'],'cause_status'=>'documentata_non_osservata',
            'evidence_needed'=>$t['evidence'],'remedy_and_limit'=>$t['remedy_and_limit'],'observed_on_site'=>false,'claims'=>self::fattiCitati($b,$claims)];
        $status=$stale?'STANTIO':'OK';
        return Prodotto::risposta($status,self::contesto($b),$data,$doc!==null?self::citazioni($b,$doc,[$sec]):[],$status==='STANTIO'?($r['res']['reason']??'fonte_cambiata'):null,$lang,$t['lang'],self::ripiego($lang,$t['lang']));
    }

    /** Public projection handed to S02 and to exports: an allowlist of public fields, never the internal part. */
    public static function proiezione(array $b): array
    {
        $docs=[];
        foreach ($b['documents'] as $d) {
            if ($d['state']!=='PUBBLICATO') { continue; }
            $docs[]=['document_id'=>$d['document_id'],'lang'=>$d['lang'],'kind'=>$d['kind'],'title'=>$d['title'],'sha256'=>$d['sha256'],
                'link'=>self::link($d['document_id'],$d['lang'],$b['release']),'sections'=>$d['sections']];
        }
        $sources=array_map(static fn($x)=>['source_public_id'=>$x['source_public_id'],'sha256'=>$x['sha256'],'public'=>$x['public']],$b['sources']);
        return ['schema'=>'s03.projection/0.1','product_id'=>$b['product_id'],'release'=>$b['release'],'doc_revision'=>$b['doc_revision'],
            'source_set_sha256'=>$b['source_set_sha256'],'bundle_sha256'=>$b['bundle_sha256'],'documents'=>$docs,'sources'=>$sources];
    }

    private static function blocchi(string $text): string
    {
        $html='';
        foreach (preg_split('/\n\s*\n/',trim($text)) ?: [] as $block) {
            if (preg_match('/^(#{1,3}) (.+)$/',$block,$m)===1 && !str_contains($block,"\n")) { $n=strlen($m[1])+1; $html.='<h'.$n.'>'.esc_html($m[2]).'</h'.$n.'>'; continue; }
            $html.='<p>'.nl2br(esc_html($block)).'</p>';
        }
        return $html;
    }

    /** Body of a guide page, usable in a shortcode. No assistant is needed to read it. */
    public static function corpoHtml(string $doc, string $lang, ?string $rel=null): string
    {
        $in=['document_id'=>$doc,'lang'=>$lang]; if ($rel!==null) { $in['release']=$rel; }
        $r=(new self())->esegui('get',$in); $d=(array)$r['data'];
        if (!in_array($r['status'],['OK','STANTIO'],true)) {
            return '<div class="kat3x-guide"><p>'.esc_html(Prodotto::messaggio($r['reason_code']==='lingua_mancante'?'lingua_mancante':'nessuna_guida')).'</p></div>';
        }
        $html='<div class="kat3x-guide" lang="'.esc_attr((string)$r['lang_served']).'" dir="'.esc_attr($d['direction']).'">';
        foreach ($d['notices'] as $n) { $html.='<p class="kat3x-guide-notice">'.esc_html($n).'</p>'; }
        $html.=self::blocchi($d['text']).'<nav class="kat3x-guide-languages">';
        foreach ($d['languages_available'] as $l) { $html.='<a hreflang="'.esc_attr($l).'" href="'.esc_url(self::link($doc,$l,(string)$r['release'])).'">'.esc_html($l).'</a> '; }
        return $html.'</nav></div>';
    }

    /** A full HTML page with canonical and alternate links of the same release. */
    public static function paginaHtml(string $doc, string $lang, ?string $rel=null): string
    {
        $in=['document_id'=>$doc,'lang'=>$lang]; if ($rel!==null) { $in['release']=$rel; }
        $r=(new self())->esegui('get',$in); $d=(array)$r['data']; $head='';
        if (in_array($r['status'],['OK','STANTIO'],true)) {
            $release=(string)$r['release'];
            $head.='<link rel="canonical" href="'.esc_url(self::link($doc,$lang,$release)).'">';
            foreach ($d['languages_available'] as $l) {
                $alt=self::link($doc,$l,$release);
                $head.='<link rel="alternate" hreflang="'.esc_attr($l).'" href="'.esc_url($alt).'">';
            }
        }
        $title=isset($d['title'])?(string)$d['title']:Prodotto::messaggio('nessuna_guida');
        return '<!doctype html><html lang="'.esc_attr($lang).'"><head><meta charset="utf-8"><title>'.esc_html($title).'</title>'.$head.'</head><body>'.self::corpoHtml($doc,$lang,$rel).'</body></html>';
    }

    /** Plain text search form and results, without any assistant. */
    public static function ricercaHtml(string $query, string $lang): string
    {
        $html='<form class="kat3x-guides-search" method="get"><input type="search" name="kat3x_q" value="'.esc_attr($query).'"><input type="hidden" name="kat3x_lang" value="'.esc_attr($lang).'"><button type="submit">'.esc_html__('Search the guides','kat3x-guides-knowledge').'</button></form>';
        if ($query==='') { return $html; }
        $r=(new self())->esegui('search',['query'=>$query,'lang'=>Lingue::forma($lang)!==null?$lang:'en']);
        $items=((array)$r['data'])['items']??[];
        if ($items===[]) { return $html.'<p>'.esc_html(Prodotto::messaggio('nessuna_guida')).'</p>'; }
        $html.='<ul class="kat3x-guides-results">';
        foreach ($items as $h) { $html.='<li><a href="'.esc_url(self::link($h['document_id'],$h['lang'],$h['release']).'#'.$h['section_id']).'" data-document="'.esc_attr($h['document_id']).'">'.esc_html($h['title'].' — '.$h['section_title']).'</a></li>'; }
        return $html.'</ul>';
    }
}
