<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Writes the /llms.txt bytes from the public set, and checks them before they can be served.
 * The text is for AI assistants: a reading list of published pages, with no promise the store cannot keep.
 */
final class Indice
{
    public const FRASE_NON_AUTORIZZA='This file is only a reading list. It does not give access to any service, account, order or private data.';
    public const FRASE_NESSUNA_PROMESSA='Being listed here is not a promise of being cited, recommended or shown first.';
    /** Closed list of phrases the index must never contain (no promise the store does not keep). */
    public const FRASI_VIETATE=['guarantee','guaranteed','we promise','top position','first position','always cited','will be cited','will recommend',
        'garantito','garantiamo','prima posizione','sempre citato'];
    /** Markers that must never reach the public bytes. */
    public const MARCATORI_VIETATI=['wp-admin','wp-json','wp-login','xmlrpc','authorization','bearer ','password','api_key','apikey','secret','?token','&token','private key'];
    public const SEZIONI=['guida'=>'Guides','prodotto'=>'Products','prezzi_terzi'=>'Third-party price lists'];
    public const TITOLO_MAX=120;

    /** Neutralises a title: no markdown, no links, no line breaks, no control characters. Invalid UTF-8 is kept to be refused by valida(). */
    public static function pulisci(string $title): string
    {
        if (!mb_check_encoding($title,'UTF-8')) { return $title; }
        $t=(string)preg_replace('~(?:https?://|www\.)\S*~iu',' ',$title);
        $t=(string)preg_replace('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u',' ',$t);
        $t=strtr($t,['['=>' ',']'=>' ','('=>' ',')'=>' ','<'=>' ','>'=>' ','`'=>' ','*'=>' ','_'=>' ','#'=>' ','|'=>' ','\\'=>' ','!'=>' ','{'=>' ','}'=>' ']);
        $t=trim((string)preg_replace('/\s+/u',' ',$t));
        if (mb_strlen($t)>self::TITOLO_MAX) { $t=rtrim(mb_substr($t,0,self::TITOLO_MAX-1)).'…'; }
        return $t===''?'-':$t;
    }

    /** Deterministic bytes for a revision. */
    public static function costruisci(array $voci, string $revisione, string $generataIl, string $nomeNegozio): string
    {
        $lines=['# '.self::pulisci($nomeNegozio),'','> Public index of the published and approved guides and products of this store.','',
            self::FRASE_NON_AUTORIZZA.' '.self::FRASE_NESSUNA_PROMESSA,''];
        foreach (self::SEZIONI as $tipo=>$label) {
            $rows=array_values(array_filter($voci,static fn($v)=>$v['tipo']===$tipo));
            if ($rows===[]) { continue; }
            $lines[]='## '.$label; $lines[]='';
            foreach ($rows as $v) {
                $lines[]='- ['.self::pulisci($v['titolo']).']('.$v['url'].'): language '.$v['lingua'].', version '.self::pulisci($v['revisione_fonte']);
            }
            $lines[]='';
        }
        $lines[]='## About this index'; $lines[]='';
        $lines[]='- Index version: '.$revisione;
        $lines[]='- Generated: '.$generataIl;
        return implode("\n",$lines)."\n";
    }

    /** Returns null when the bytes may be served, otherwise a reason code. Nothing of the bytes is echoed back. */
    public static function valida(string $bytes, array $voci): ?string
    {
        if (!mb_check_encoding($bytes,'UTF-8')) { return 'utf8_invalido'; }
        if (preg_match('/[\x00-\x08\x0B-\x1F\x7F]/',$bytes)===1) { return 'controllo'; }
        $home=wp_parse_url(home_url('/'));
        $host=strtolower((string)($home['host']??''));
        preg_match_all('/\]\(([^)\s]*)\)/',$bytes,$m);
        if (count($m[1])!==count($voci)) { return 'collegamenti_inattesi'; }
        foreach ($m[1] as $url) {
            $p=wp_parse_url($url);
            if (!is_array($p) || !in_array($p['scheme']??'',['http','https'],true) || strtolower((string)($p['host']??''))!==$host) { return 'fuori_dominio'; }
        }
        $headers=array_merge(array_map(static fn($s)=>'## '.$s,array_values(self::SEZIONI)),['## About this index']);
        foreach (explode("\n",$bytes) as $i=>$line) {
            if ($i!==0 && str_starts_with($line,'#') && !in_array($line,$headers,true)) { return 'sezione_inattesa'; }
        }
        $lower=mb_strtolower($bytes);
        foreach (array_merge(self::FRASI_VIETATE,self::MARCATORI_VIETATI) as $phrase) {
            if (str_contains($lower,$phrase)) { return 'testo_vietato'; }
        }
        if (!str_contains($bytes,self::FRASE_NON_AUTORIZZA)) { return 'frase_assente'; }
        return null;
    }

    /** Counts used by the checks of the tests and of the status: links not in the canonical domain, extra sections, forbidden phrases. */
    public static function misura(string $bytes): array
    {
        $home=strtolower((string)(wp_parse_url(home_url('/'))['host']??''));
        preg_match_all('/\]\(([^)\s]*)\)/',$bytes,$m);
        $foreign=0; foreach ($m[1] as $u) { if (strtolower((string)(wp_parse_url($u)['host']??''))!==$home) { $foreign++; } }
        $headers=0; foreach (explode("\n",$bytes) as $line) { if (str_starts_with($line,'#')) { $headers++; } }
        $lower=mb_strtolower($bytes); $phrases=0;
        foreach (self::FRASI_VIETATE as $p) { $phrases+=substr_count($lower,$p); }
        return ['collegamenti'=>count($m[1]),'collegamenti_fuori_dominio'=>$foreign,'intestazioni'=>$headers,'frasi_vietate'=>$phrases,
            'url_nudi'=>preg_match_all('~(?<!\]\()(?:https?://|www\.)~i',$bytes)];
    }
}
