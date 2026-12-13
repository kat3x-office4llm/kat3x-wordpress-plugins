<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The declared inputs of other store components. The plugin never calls another plugin and never opens a connection: each
 * input is a WordPress filter with its own name that the neighbouring component fills. An absent or malformed input is the
 * declared empty answer, never an invented one. Only identifiers pass; no free text of a neighbour reaches an answer.
 *
 * - kat3x_store_onboarding_sessione (S01): the caller's session as the store front door sees it.
 * - kat3x_store_onboarding_client (registry of chat apps; owner still to be decided, E05): known chat apps and their test state.
 * - kat3x_store_onboarding_guida_statica (S03): revision and reference of the static onboarding guide.
 */
final class Fonti
{
    public const FILTRO_SESSIONE='kat3x_store_onboarding_sessione';
    public const FILTRO_CLIENT='kat3x_store_onboarding_client';
    public const FILTRO_GUIDA='kat3x_store_onboarding_guida_statica';

    /** Each input is read through its own literal hook name; a neighbour that throws gives the default. */
    private static function filtro(string $name, mixed $default): mixed
    {
        if (!function_exists('apply_filters')) { return $default; }
        try {
            return match ($name) {
                self::FILTRO_SESSIONE => apply_filters('kat3x_store_onboarding_sessione', $default),
                self::FILTRO_CLIENT => apply_filters('kat3x_store_onboarding_client', $default),
                self::FILTRO_GUIDA => apply_filters('kat3x_store_onboarding_guida_statica', $default),
                default => $default,
            };
        } catch (\Throwable $e) { return $default; }
    }

    /** The session of the caller, or null when the front door gives nothing usable (then the check is NON_DISPONIBILE). */
    public static function sessione(): ?array
    {
        $s=self::filtro(self::FILTRO_SESSIONE, null);
        if (!is_array($s) || array_diff(array_keys($s),['classe_sessione','registry_revision','capability_visibili'])!==[] || count($s)!==3) { return null; }
        if (!in_array($s['classe_sessione'],['anonima','autenticata'],true) || !is_string($s['registry_revision'])
            || preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D',$s['registry_revision'])!==1
            || !is_array($s['capability_visibili']) || !array_is_list($s['capability_visibili']) || count($s['capability_visibili'])>64) { return null; }
        $caps=[];
        foreach ($s['capability_visibili'] as $c) {
            if (!is_array($c) || count($c)!==2 || !is_string($c['nome'] ?? null) || !is_string($c['versione'] ?? null)
                || preg_match('/^[a-z][a-z0-9_.]{0,63}$/D',$c['nome'])!==1 || preg_match('/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}$/D',$c['versione'])!==1) { return null; }
            $caps[]=['nome'=>$c['nome'],'versione'=>$c['versione']];
        }
        return ['classe_sessione'=>$s['classe_sessione'],'registry_revision'=>$s['registry_revision'],'capability_visibili'=>$caps];
    }

    /**
     * Known chat apps with their test state. Malformed entries are dropped and counted. No configuration link is ever made
     * from this list in 0.1.0: a chat app without a test is NON_PROVATA.
     * @return array{0: list<array>, 1: int} entries, dropped
     */
    public static function client(): array
    {
        $raw=self::filtro(self::FILTRO_CLIENT, []);
        if (!is_array($raw) || !array_is_list($raw)) { return [[],1]; }
        $out=[]; $scartati=0; $visti=[];
        foreach (array_slice($raw,0,64) as $c) {
            $ok=is_array($c) && count($c)===4 && is_string($c['client_ref'] ?? null) && preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/D',$c['client_ref'])===1
                && in_array($c['stato_prova'] ?? null,['PROVATA','NON_PROVATA'],true)
                && array_key_exists('versione_provata',$c) && array_key_exists('evidence_ref',$c)
                && ($c['versione_provata']===null || (is_string($c['versione_provata']) && preg_match('/^[0-9]{1,4}(\.[0-9]{1,4}){0,3}$/D',$c['versione_provata'])===1))
                && ($c['evidence_ref']===null || (is_string($c['evidence_ref']) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,99}$/D',$c['evidence_ref'])===1))
                && !isset($visti[$c['client_ref']]);
            // A tested chat app needs the tested version and the evidence; without them it is not tested.
            if ($ok && $c['stato_prova']==='PROVATA' && ($c['versione_provata']===null || $c['evidence_ref']===null)) { $ok=false; }
            if (!$ok) { $scartati++; continue; }
            $visti[$c['client_ref']]=true;
            $out[]=['client_ref'=>$c['client_ref'],'stato_prova'=>$c['stato_prova'],'versione_provata'=>$c['versione_provata'],'evidence_ref'=>$c['evidence_ref']];
        }
        return [$out,$scartati+max(0,count($raw)-64)];
    }

    /** Revision and reference of the static guide published by S03, or null. No text of the guide passes. */
    public static function guidaStatica(): ?array
    {
        $g=self::filtro(self::FILTRO_GUIDA, null);
        if (!is_array($g) || count($g)!==2 || !is_string($g['revisione'] ?? null) || !is_string($g['ref'] ?? null)
            || preg_match('/^S05-I-R[1-9][0-9]{0,5}$/D',$g['revisione'])!==1 || preg_match('/^[a-z0-9][a-z0-9._:-]{0,119}$/D',$g['ref'])!==1) { return null; }
        return ['revisione'=>$g['revisione'],'ref'=>$g['ref']];
    }
}
