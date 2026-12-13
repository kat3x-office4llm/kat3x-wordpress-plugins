<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * What the site answers for /llms.txt, /llm.txt and for the address of a page that left the index.
 * decidi() is pure and returns the status, the headers and the body; applica() only sends them.
 */
final class Risposta
{
    /** Another plugin or a file already serves /llms.txt (X04): S02 steps aside and says so in its status. */
    public static function altroIndice(): bool
    {
        return is_file(ABSPATH.'llms.txt') || apply_filters('kat3x_store_geo_altro_indice_presente',false)===true;
    }

    public static function daParte(): bool { return Impostazioni::valore('altro_indice')==='farsi_da_parte' && self::altroIndice(); }

    private static function testo(int $status, string $body, array $extra=[]): array
    {
        return ['status'=>$status,'headers'=>array_merge(['Content-Type'=>'text/plain; charset=utf-8','X-Content-Type-Options'=>'nosniff'],$extra),'body'=>$body];
    }

    public static function decidi(string $path, string $agente='', bool $is404=true): ?array
    {
        $key=Pubblicazione::chiave($path);
        if ($key==='/llms.txt') {
            if (self::daParte()) { return null; }
            foreach ((array)Impostazioni::valore('agenti_bloccati') as $blocked) {
                if ($agente!=='' && stripos($agente,(string)$blocked)!==false) { return self::testo(403,"This index is not available to this reader.\n"); }
            }
            $served=Archivio::servita(); $bytes=$served===''?null:Archivio::byte($served);
            if ($bytes===null) { return self::testo(404,"No index has been published yet.\n"); }
            return self::testo(200,$bytes,['ETag'=>'"'.Prodotto::sha($bytes).'"','Cache-Control'=>'public, max-age=300','X-Kat3x-Index-Version'=>$served]);
        }
        if ($key==='/llm.txt') {
            if (Impostazioni::valore('alias_llm_txt')!=='301' || self::daParte()) { return null; }
            return ['status'=>301,'headers'=>['Location'=>home_url('/llms.txt')],'body'=>''];
        }
        if (!$is404) { return null; }
        $s=Archivio::leggi();
        $past=$s['storico_url'][$key]??null;
        if (!is_array($past)) { return null; }
        $served=Archivio::servita();
        foreach (($s['revisioni'][$served]['voci']??[]) as $v) {
            if ($v['id']===$past['id'] && $v['lingua']===$past['lingua']) {
                return Pubblicazione::chiave($v['url'])===$key?null:['status'=>301,'headers'=>['Location'=>$v['url']],'body'=>''];
            }
        }
        $code=(int)Impostazioni::valore('risposta_url_ritirato');
        return self::testo($code,$code===410?"This page was removed from the store.\n":"Page not found.\n");
    }

    /** template_redirect, before the canonical redirect of WordPress. */
    public static function applica(): void
    {
        $uri=isset($_SERVER['REQUEST_URI'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])):'';
        $agent=isset($_SERVER['HTTP_USER_AGENT'])?sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])):'';
        $r=self::decidi((string)wp_parse_url($uri,PHP_URL_PATH),$agent,is_404());
        if ($r===null) { return; }
        status_header($r['status']);
        foreach ($r['headers'] as $name=>$value) {
            header($name.': '.($name==='Location'?esc_url_raw($value):$value));
        }
        // Plain text index bytes, checked by Indice::valida before they could be served.
        echo $r['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }
}
