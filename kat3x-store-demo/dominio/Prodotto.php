<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared vocabulary of the demo component (S10): names, closed sets, permissions, atomic registration. */
final class Prodotto
{
    public const SLUG='kat3x-store-demo';
    public const VERSIONE='0.1.0';
    public const LINGUE=['it','en','de','fr','es'];
    public const DEMO_REF='/^[A-Z0-9][A-Z0-9-]{2,63}$/D';
    public const SNAPSHOT_REF='/^[A-Za-z0-9][A-Za-z0-9._:-]{2,99}$/D';
    public const SLUG_PRODOTTO='/^kat3x-[a-z0-9]+(?:-[a-z0-9]+)*$/D';
    public const RELEASE='/^[0-9]{1,4}\.[0-9]{1,4}\.[0-9]{1,4}(?:-[A-Z0-9]{1,16})?$/D';
    public const SHA='/^[0-9a-f]{64}$/D';
    public const COMPITO='/^[a-z][a-z0-9_]{0,39}$/D';
    /** The decision of the Founder that keeps the start check off (S10-C38). */
    public const DECISIONE_AVVIO='D-S10-01';

    /**
     * The permission of each domain read, in card order (the study of 8/11): the two public reads of the registry are open
     * to the anonymous visitor; the start check is not published and never anonymous.
     * @return array<string,array{0:string,1:string}> name => [permission kind, capability]
     */
    public static function permessi(): array
    {
        return [
            self::SLUG.'/demo-list'=>['pubblico',''],
            self::SLUG.'/demo-start-allowed'=>['interno','manage_woocommerce'],
            self::SLUG.'/demo-result-read'=>['pubblico',''],
        ];
    }

    public static function permesso(string $tipo, string $capability): \Closure
    {
        return match ($tipo) {
            'pubblico'=>static fn(): bool=>true,
            default=>static fn(): bool=>function_exists('current_user_can') && $capability!=='' && current_user_can($capability),
        };
    }

    /**
     * Registers the node and the domain reads from the generated contract, all or nothing (skeleton 0.3.0).
     * The skeleton takes one permission per call and compares the whole card in each call; the reads of this product have
     * two permissions. The whole card, the definitions and the contract are compared once, before any registration; then
     * the node, the public reads and the internal read register in three calls, each with the card and the contract
     * restricted to its own names. If a call does not register, every ability this call registered is removed again.
     */
    public static function registraLetture(array $carta, ?array $contratto, array $definizioni, callable $nodo): array
    {
        $permessi=self::permessi();
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\StoreDemo\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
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
                $r=\Kat3x\StoreDemo\Scheletro\Abilities::registra(array_values(array_filter($definizioni,static fn($d)=>in_array($d['name'],$names,true))),self::permesso($tipo,$cap),$card,$part);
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

    public static function shaCanonico(mixed $value): string { return hash('sha256',\Kat3x\StoreDemo\Scheletro\Canonico::codifica($value)); }

    /** A declared input of another component: a WordPress filter with its own name, an empty list when absent. */
    public static function ingresso(string $filtro): array
    {
        if (!function_exists('apply_filters')) { return []; }
        $v=match ($filtro) {
            'kat3x_store_demo_catalogo' => apply_filters('kat3x_store_demo_catalogo',[]),
            'kat3x_store_demo_manifesti' => apply_filters('kat3x_store_demo_manifesti',[]),
            'kat3x_store_demo_istantanee' => apply_filters('kat3x_store_demo_istantanee',[]),
            default => [],
        };
        return is_array($v) && array_is_list($v) ? $v : [];
    }
}
