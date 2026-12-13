<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registration of the node and of the three domain reads from the generated contract, all or nothing (skeleton 0.3.0).
 * The skeleton takes one permission per call and compares the whole card in each call; the reads of this product have
 * two permissions (public for the steps and the session check, signed-in customer for the first task). So, as the GEO
 * component does: the whole card, the definitions and the contract are compared once, before any registration; then the
 * node, the public reads and the customer read register in three calls, each with the card and the contract restricted to
 * its own names. If a call does not register, every ability this registration added is removed again.
 */
final class Registrazione
{
    /**
     * @param array<string,string> $permessi name => 'pubblico'|'cliente', in card order
     * @param callable $nodo registers the node abilities and returns the skeleton's result
     */
    public static function registra(array $carta, ?array $contratto, array $definizioni, array $permessi, callable $nodo): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\StoreOnboarding\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']==='ok' && (array_keys($permessi)!==array_column($definizioni,'name')
                || array_diff(array_values($permessi),['pubblico','cliente'])!==[])) {
            $whole=['status'=>'card_mismatch','point'=>'permission'];
        }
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
        try {
            $add($nodo());
            foreach (['pubblico'=>static fn():bool=>true,'cliente'=>static fn():bool=>function_exists('is_user_logged_in') && is_user_logged_in()] as $kind=>$permission) {
                if ($out['status']!=='registrate') { break; }
                $names=array_keys(array_filter($permessi,static fn(string $p): bool=>$p===$kind));
                if ($names===[]) { continue; }
                $card=$carta; $card['abilities']=array_values(array_filter($carta['abilities'],static fn($a)=>in_array($a['name'],$names,true)||in_array($a['name'],$nodeNames,true)));
                $part=$contratto; $part['abilities']=array_values(array_filter($contratto['abilities'],static fn($v)=>in_array($v['name']??null,$names,true)));
                $r=\Kat3x\StoreOnboarding\Scheletro\Abilities::registra(array_values(array_filter($definizioni,static fn($d)=>in_array($d['name'],$names,true))),$permission,$card,$part);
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
}
