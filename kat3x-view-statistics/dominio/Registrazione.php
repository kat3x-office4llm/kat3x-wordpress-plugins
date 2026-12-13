<?php
declare(strict_types=1);
namespace Kat3x\ViewStatistics;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registration of the node and of the three domain reads from the generated contract, all or nothing (skeleton 0.3.0).
 * The three reads have one permission (the shop role of the study, QB05 open): card, definitions and contract are compared
 * once before any registration, then the node registers and the reads register in one call with the contract. If a call
 * does not register or throws (for example ability_collision), every ability this registration added is removed again.
 */
final class Registrazione
{
    /** @param callable $nodo registers the node abilities and returns the skeleton's result */
    public static function registra(array $carta, ?array $contratto, array $definizioni, callable $permesso, callable $nodo): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\ViewStatistics\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']!=='ok') {
            return ['status'=>$whole['status'],'point'=>$whole['point']??'contract','registered'=>[],'already_registered'=>[],'contract'=>$contratto===null?'absent':'present'];
        }
        $nodeNames=array_merge($carta['node']['abilities_del_nodo'],$carta['node']['abilities_firmate']);
        $tutti=array_merge($nodeNames,array_column($definizioni,'name'));
        $prima=array_values(array_filter($tutti,static fn(string $n): bool=>function_exists('wp_has_ability') && wp_has_ability($n)));
        $out=['status'=>'registrate','registered'=>[],'already_registered'=>[]];
        try {
            foreach ([$nodo,static fn(): array=>\Kat3x\ViewStatistics\Scheletro\Abilities::registra($definizioni,$permesso,$carta,$contratto)] as $chiamata) {
                $r=$chiamata();
                $out['status']=$r['status'];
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

    /** Removes again the abilities this registration added (nothing registered before it, nothing of another product). */
    private static function togli(array $names): void
    {
        foreach ($names as $n) { if (function_exists('wp_unregister_ability') && wp_has_ability($n)) { wp_unregister_ability($n); } }
    }
}
