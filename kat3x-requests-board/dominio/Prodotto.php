<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared vocabulary of the requests board (S12): names, closed sets, permissions, atomic registration. */
final class Prodotto
{
    public const SLUG='kat3x-requests-board';
    public const VERSIONE='0.1.0';
    public const ID='/^[A-Z0-9][A-Z0-9-]{2,63}$/D';
    public const RIFERIMENTO='/^[A-Za-z0-9][A-Za-z0-9._:-]{2,99}$/D';
    public const SHA='/^[0-9a-f]{64}$/D';
    public const DATA='/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D';
    /** The public path of a request (contract C4), and the states that close it. */
    public const STATI=['registrata','valutata','m0','in_costruzione','qualificata','nello_store','non_accolta','unita_a','ritirata'];
    public const CHIUSI=['nello_store','non_accolta','unita_a','ritirata'];
    public const MODERAZIONE=['pubblicata','in_attesa','nascosta'];

    /**
     * The permission of each domain function, in card order (the study of 8/11 and the decision of the Senior of 15/11):
     * the two public reads are open to the anonymous visitor; compare and own requests need a logged-in account; the
     * request registration (off) is a private write of the skeleton 0.3.0, for administrators only until the skeleton
     * supports writes by customers (0.3.1); the draft of a forum answer (off) is for store managers.
     * @return array<string,array{0:string,1:string}> name => [permission kind, capability]
     */
    public static function permessi(): array
    {
        return [
            self::SLUG.'/requests-search'=>['pubblico',''],
            self::SLUG.'/requests-get'=>['pubblico',''],
            self::SLUG.'/requests-match'=>['cliente',''],
            self::SLUG.'/requests-own'=>['cliente',''],
            self::SLUG.'/requests-submit'=>['solo_amministratore','manage_options'],
            self::SLUG.'/answer-prepare'=>['interno','manage_woocommerce'],
        ];
    }

    public static function permesso(string $tipo, string $capability): \Closure
    {
        return match ($tipo) {
            'pubblico'=>static fn(): bool=>true,
            'cliente'=>static fn(): bool=>function_exists('is_user_logged_in') && is_user_logged_in(),
            default=>static fn(): bool=>function_exists('current_user_can') && $capability!=='' && current_user_can($capability),
        };
    }

    /**
     * Registers the node and the domain functions from the generated contract, all or nothing (skeleton 0.3.0).
     * Base: Prodotto::registraLetture of kat3x-store-demo. The skeleton takes one permission per call; card, definitions and
     * contract are compared once, before any registration; then the node and one call per permission group register, each
     * with the card and the contract restricted to its own names. If a call does not register, every ability this call
     * registered is removed again.
     */
    public static function registraLetture(array $carta, ?array $contratto, array $definizioni, callable $nodo): array
    {
        $permessi=self::permessi();
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\RequestsBoard\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']==='ok' && array_keys($permessi)!==array_column($definizioni,'name')) { $whole=['status'=>'card_mismatch','point'=>'permission']; }
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        $nodeNames=array_merge($carta['node']['abilities_del_nodo'],$carta['node']['abilities_firmate']);
        $tutti=array_merge($nodeNames,array_column($definizioni,'name'));
        $prima=array_values(array_filter($tutti,static fn(string $n): bool=>function_exists('wp_has_ability') && wp_has_ability($n)));
        $out=['status'=>'registrate','registered'=>[],'already_registered'=>[]];
        $add=static function (array $r) use (&$out): void {
            $out['status']=$r['status'];
            $out['registered']=array_merge($out['registered'],$r['registered']??[]);
            $out['already_registered']=array_merge($out['already_registered'],$r['already_registered']??[]);
        };
        $gruppi=[];
        foreach ($permessi as $name=>[$tipo,$cap]) { $gruppi[$tipo.'|'.$cap][]=$name; }
        try {
            $add($nodo());
            foreach ($gruppi as $chiave=>$names) {
                if ($out['status']!=='registrate') { break; }
                [$tipo,$cap]=explode('|',$chiave,2);
                $card=$carta; $card['abilities']=array_values(array_filter($carta['abilities'],static fn($a)=>in_array($a['name'],$names,true)||in_array($a['name'],$nodeNames,true)));
                $part=$contratto; $part['abilities']=array_values(array_filter($contratto['abilities'],static fn($v)=>in_array($v['name']??null,$names,true)));
                $r=\Kat3x\RequestsBoard\Scheletro\Abilities::registra(array_values(array_filter($definizioni,static fn($d)=>in_array($d['name'],$names,true))),self::permesso($tipo,$cap),$card,$part);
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

    /** Removes again the abilities this registration added (nothing registered before it, nothing of another product). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability') && wp_has_ability($n)) { wp_unregister_ability($n); } }
    }

    /**
     * A declared input of another store part or of whoever sets the store up: a WordPress filter with its own name.
     * Returns null when nobody gives it (absent), a list otherwise; a malformed value counts as absent.
     */
    public static function ingresso(string $filtro): ?array
    {
        if (!function_exists('apply_filters')) { return null; }
        $v=match ($filtro) {
            'kat3x_requests_board_registro' => apply_filters('kat3x_requests_board_registro',null),
            'kat3x_requests_board_ricevute' => apply_filters('kat3x_requests_board_ricevute',null),
            'kat3x_requests_board_diritti' => apply_filters('kat3x_requests_board_diritti',null),
            'kat3x_requests_board_catalogo' => apply_filters('kat3x_requests_board_catalogo',null),
            default => null,
        };
        return is_array($v) && array_is_list($v) ? $v : null;
    }

    /** A text field of a closed input: a string within the bounds, without control characters. */
    public static function testo(mixed $v, int $min, int $max): bool
    {
        return is_string($v) && preg_match('/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u',$v)===1
            && strlen($v)>=$min && (function_exists('mb_strlen') ? mb_strlen($v,'UTF-8') : strlen($v))<=$max;
    }
}
