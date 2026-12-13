<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registration of the node and of the three security reads from the generated contract, all or nothing (skeleton 0.3.0).
 * The three reads have one permission, the administrator only (study of S06, contract 0.4 par. 3): the capability
 * manage_options of the generator's 'solo_amministratore', which a shop manager does not have. The whole card, the
 * definitions and the contract are compared once, before any registration; then the node and the three reads register in
 * two calls. If a call does not register or throws, every ability this registration added is removed again.
 */
final class Registrazione
{
    /** The capability of 'solo_amministratore' in nuovo_prodotto/2 (strumenti/nuovo_prodotto.py, permessi_php). */
    public const CAPABILITY='manage_options';

    /** The permission of the three reads: a signed-in user with the administrator capability, nobody else. */
    public static function permesso(): bool
    {
        return function_exists('is_user_logged_in') && is_user_logged_in() && function_exists('current_user_can') && current_user_can(self::CAPABILITY);
    }

    /**
     * @param array<string,string> $permessi name => 'solo_amministratore', in card order
     * @param callable $nodo registers the node abilities and returns the skeleton's result
     */
    public static function registra(array $carta, ?array $contratto, array $definizioni, array $permessi, callable $nodo): array
    {
        $whole=$contratto===null?['status'=>'contract_incomplete','point'=>'contract']:\Kat3x\SecurityStatusAdapter\Scheletro\Abilities::confronta($carta,$definizioni,$contratto);
        if ($whole['status']==='ok' && (array_keys($permessi)!==array_column($definizioni,'name')
                || array_diff(array_values($permessi),['solo_amministratore'])!==[])) {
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
            if (isset($r['point'])) { $out['point']=$r['point']; }
        };
        try {
            $add($nodo());
            if ($out['status']==='registrate') {
                $add(\Kat3x\SecurityStatusAdapter\Scheletro\Abilities::registra($definizioni,[self::class,'permesso'],$carta,$contratto));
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
