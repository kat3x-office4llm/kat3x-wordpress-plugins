<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared vocabulary of the guides component: response shape, input rules and guide form. */
final class Prodotto
{
    public const SLUG='kat3x-guides-knowledge';
    public const SCHEMA_PACCHETTO='s03.guides/0.1';
    public const SCHEMA_RISPOSTA='s03.response/0.1';
    public const VERSIONE='0.1.0';
    public const LINGUE=['en','it','de','fr','es'];
    public const STATI=['OK','EMPTY','STANTIO','NON_VERIFICABILE','NEGATO','NOT_FOUND','VALIDATION_FAILED','RATE_LIMITED','SOURCE_UNAVAILABLE','CONFLICT'];
    public const COPERTURA='documentazione_pubblicata_non_osservazione_del_sito';
    public const ID='/^[A-Za-z0-9][A-Za-z0-9._:-]{0,199}$/D';
    public const RELEASE='/^\d{1,4}\.\d{1,4}\.\d{1,4}$/D';
    public const HEX='/^[0-9a-f]{64}$/D';
    /** Closed list of words a person must not meet in a guide (D13-135). */
    public const PAROLE_VIETATE=['llm','llms','mcp','edge','ability','abilities','capability','capabilities','scope','scopes','endpoint','endpoints','payload','payloads','token','tokens'];
    /** Form labels: problem, example, before, after, limits. */
    public const ETICHETTE=[
        'en'=>['The problem','Example','Before','After','Limits'],
        'it'=>['Il problema','Esempio','Prima','Dopo','Limiti'],
        'de'=>['Das Problem','Beispiel','Vorher','Nachher','Grenzen'],
        'fr'=>['Le problème','Exemple','Avant','Après','Limites'],
        'es'=>['El problema','Ejemplo','Antes','Después','Límites'],
    ];

    public static function permesso(): bool { return current_user_can('manage_woocommerce'); }
    /** Public reads: anonymous visitors allowed; the domain serves only the published corpus. */
    public static function permessoPubblico(): bool { return true; }

    /** The generated contract by ability name (dominio/abilities.generato.php, written by the builder from abilities.json). */
    private static ?array $contratto=null;

    public static function contratto(): array
    {
        if (self::$contratto===null) {
            $generated=is_file(__DIR__.'/abilities.generato.php')?require __DIR__.'/abilities.generato.php':[];
            self::$contratto=[];
            foreach ((is_array($generated)?$generated['abilities']??[]:[]) as $a) { self::$contratto[$a['name']]=$a; }
        }
        return self::$contratto;
    }

    /**
     * Registers the node and the four public reads from the generated contract, all or nothing (skeleton 0.3.0).
     * Card, read definitions and contract are compared once, before anything registers; then $nodo and $letture register
     * (the skeleton compares again and takes title, description and both schemas from the contract only). If one of them
     * does not register, or throws, every ability this call added is removed again: nothing of the product stays.
     */
    public static function registra(array $carta, ?array $contratto, array $definizioni, callable $nodo, callable $letture): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\GuidesKnowledge\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        // What was registered before this call stays; everything else of the product goes if the registration fails.
        $tutti=array_merge($carta['node']['abilities_del_nodo'],$carta['node']['abilities_firmate'],array_column($definizioni,'name'));
        $prima=array_values(array_filter($tutti,static fn(string $n): bool=>function_exists('wp_has_ability') && wp_has_ability($n)));
        try {
            $node=$nodo();
            $reads=$node['status']==='registrate'?$letture():$node;
        } catch (\Throwable $e) {
            self::togli(array_diff($tutti,$prima));
            throw $e;
        }
        if ($reads['status']!=='registrate') {
            self::togli(array_diff($tutti,$prima));
            return ['status'=>$reads['status'],'registered'=>[],'already_registered'=>[],'contract'=>'present']+(isset($reads['point'])?['point'=>$reads['point']]:[]);
        }
        return ['status'=>'registrate','registered'=>array_merge($node['registered'],$reads['registered']),
            'already_registered'=>array_merge($node['already_registered']??[],$reads['already_registered']??[]),'contract'=>'present'];
    }

    /** Removes again the abilities a failed registration added (nothing registered before it, nothing of another product). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability') && function_exists('wp_has_ability') && wp_has_ability($n)) { wp_unregister_ability($n); } }
    }

    public static function sha(string $bytes): string { return hash('sha256',$bytes); }
    public static function shaCanonico(mixed $value): string { return self::sha(\Kat3x\GuidesKnowledge\Scheletro\Canonico::codifica($value)); }

    public static function messaggio(string $code): string
    {
        return match ($code) {
            'permission_denied'=>__('You do not have permission to change the guides.','kat3x-guides-knowledge'),
            'richiesta_rifiutata'=>__('The request was refused. Reload the page and try again.','kat3x-guides-knowledge'),
            'da_semplificare'=>__('This guide is still being rewritten in plain words. Some parts may be hard to follow.','kat3x-guides-knowledge'),
            'ripiego'=>__('This guide is not available in your language yet. It is shown in another language; no automatic translation is used.','kat3x-guides-knowledge'),
            'lingua_mancante'=>__('This guide is not available in your language yet. No automatic translation is shown.','kat3x-guides-knowledge'),
            'storica'=>__('You are reading the guide of an older version of the plugin.','kat3x-guides-knowledge'),
            'stantia'=>__('This guide may be out of date: one of its sources changed after it was approved.','kat3x-guides-knowledge'),
            'nessuna_guida'=>__('No published guide matches this request.','kat3x-guides-knowledge'),
            default=>__('The guide cannot be shown right now.','kat3x-guides-knowledge'),
        };
    }

    /** Closed response envelope; values never echo raw input. */
    public static function risposta(string $status, ?array $ctx=null, array $data=[], array $citations=[], ?string $reason=null, ?string $langRequested=null, ?string $langServed=null, array $limits=[]): array
    {
        return ['schema'=>self::SCHEMA_RISPOSTA,'capability_version'=>self::VERSIONE,'status'=>$status,
            'product_id'=>$ctx['product_id']??null,'release'=>$ctx['release']??null,'doc_revision'=>$ctx['doc_revision']??null,
            'lang_requested'=>$langRequested,'lang_served'=>$langServed,
            'source_set_sha256'=>$ctx['source_set_sha256']??null,'bundle_sha256'=>$ctx['bundle_sha256']??null,
            'observed_at'=>gmdate('Y-m-d\TH:i:s\Z'),'data'=>(object)$data,'citations'=>$citations,
            'coverage'=>self::COPERTURA,'reason_code'=>$reason,'limits'=>array_values($limits)];
    }

    /** Measures the form of a guide shown to people: problem, example with before/after, steps, limits, closed words. */
    public static function forma(string $text, string $lang): array
    {
        $l=self::ETICHETTE[$lang]??self::ETICHETTE[explode('-',$lang)[0]]??self::ETICHETTE['en'];
        $plain=(string)preg_replace('/```.*?```/s','',$text);
        $label=static function (string $name) use ($plain): int|false {
            $q=preg_quote($name,'/');
            if (preg_match('/^(?:#{2,3} (?:\d+\. )?'.$q.'[ \t]*$|\*\*'.$q.':?\*\*)/mu',$plain,$m,PREG_OFFSET_CAPTURE)!==1) { return false; }
            return $m[0][1];
        };
        $second=preg_match('/^## 2\. /m',$plain,$s,PREG_OFFSET_CAPTURE)===1?$s[0][1]:strlen($plain);
        $problem=$label($l[0]); $example=$label($l[1]); $before=$label($l[2]); $after=$label($l[3]);
        $limits=$label($l[4])!==false || preg_match('/^## \d+\. .*\b'.preg_quote(mb_strtolower($l[4]),'/').'\b/miu',$plain)===1;
        $reasons=[];
        if ($problem===false || $problem>$second) { $reasons[]='problema_assente'; }
        if ($example===false) { $reasons[]='esempio_assente'; }
        elseif ($before===false || $after===false || $before<$example || $after<$before) { $reasons[]='prima_dopo_assenti'; }
        if (preg_match('/^\d+\. /m',$plain)!==1) { $reasons[]='passi_assenti'; }
        if (!$limits) { $reasons[]='limiti_assenti'; }
        $words=0;
        foreach (self::PAROLE_VIETATE as $w) { $words+=preg_match_all('/(?<![\p{L}\p{N}_])'.preg_quote($w,'/').'(?![\p{L}\p{N}_])/iu',$plain); }
        if ($words>0) { $reasons[]='parole_elenco_chiuso'; }
        return ['stato'=>$reasons===[]?'completa':'da_semplificare','motivi'=>$reasons,'parole_elenco_chiuso'=>$words];
    }
}
