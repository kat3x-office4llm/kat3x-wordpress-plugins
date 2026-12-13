<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The declared inputs of the other store parts (R4, D13-048). The plugin never calls another plugin and never opens a
 * connection: each input is a WordPress filter with its own literal name that the neighbouring part fills. An absent or
 * malformed input is the declared empty answer, never an invented one; a malformed entry is dropped, never repaired.
 *
 * - kat3x_localization_requests_registro (Factory, Q-S13-01): the JSON text of the language registry package; its sha256 is
 *   the fingerprint of those bytes.
 * - kat3x_localization_requests_catalogo (S04, S03): known products with their published releases, and guides with their
 *   visibility (pubblico or tenant:<opaque ref>), source fingerprint and critical flag.
 * - kat3x_localization_requests_archivio (Factory pipeline): artifacts with their key, state, visibility and fingerprint.
 * - kat3x_localization_requests_diritto (S08): whether a user holds the right on a product or guide; false by default.
 * - kat3x_localization_requests_tenant (S08): the opaque tenant reference of a user, or null.
 * - kat3x_localization_requests_richieste (Factory pipeline): the states of the language requests, with their requester.
 */
final class Fonti
{
    public const FILTRO_REGISTRO='kat3x_localization_requests_registro';
    public const FILTRO_CATALOGO='kat3x_localization_requests_catalogo';
    public const FILTRO_ARCHIVIO='kat3x_localization_requests_archivio';
    public const FILTRO_DIRITTO='kat3x_localization_requests_diritto';
    public const FILTRO_TENANT='kat3x_localization_requests_tenant';
    public const FILTRO_RICHIESTE='kat3x_localization_requests_richieste';
    public const STATI_ARTEFATTO=['in_generazione','in_controllo','in_revisione_umana','qualificata','respinta','sospesa'];
    public const STATI_RICHIESTA=['registrata','in_generazione','in_controllo','in_revisione_umana','qualificata','respinta','non_disponibile','sospesa'];
    private const VISIBILITA='/^(pubblico|tenant:[A-Za-z0-9][A-Za-z0-9._-]{0,63})$/D';

    /** Each input through its own literal hook name; a neighbour that throws gives the default. */
    private static function filtro(string $name, mixed $default, mixed ...$args): mixed
    {
        if (!function_exists('apply_filters')) { return $default; }
        try {
            return match ($name) {
                self::FILTRO_REGISTRO => apply_filters('kat3x_localization_requests_registro', $default),
                self::FILTRO_CATALOGO => apply_filters('kat3x_localization_requests_catalogo', $default),
                self::FILTRO_ARCHIVIO => apply_filters('kat3x_localization_requests_archivio', $default),
                self::FILTRO_DIRITTO => apply_filters('kat3x_localization_requests_diritto', $default, ...$args),
                self::FILTRO_TENANT => apply_filters('kat3x_localization_requests_tenant', $default, ...$args),
                self::FILTRO_RICHIESTE => apply_filters('kat3x_localization_requests_richieste', $default),
                default => $default,
            };
        } catch (\Throwable $e) { return $default; }
    }

    /** The raw bytes of the registry package, or null when nobody provides it. */
    public static function registro(): ?string
    {
        $r=self::filtro(self::FILTRO_REGISTRO, null);
        return is_string($r) && $r!=='' ? $r : null;
    }

    /** @return array{prodotti: array<string, list<string>>, documenti: array<string, array>}|null */
    public static function catalogo(): ?array
    {
        $c=self::filtro(self::FILTRO_CATALOGO, null);
        if (!is_array($c) || !is_array($c['prodotti'] ?? null) || !is_array($c['documenti'] ?? null)) { return null; }
        $out=['prodotti'=>[],'documenti'=>[]];
        foreach ($c['prodotti'] as $id=>$p) {
            if (!is_string($id) || preg_match(Prodotto::ID,$id)!==1 || !is_array($p['releases'] ?? null)) { continue; }
            $out['prodotti'][$id]=array_values(array_filter($p['releases'],static fn($r): bool=>is_string($r) && preg_match(Prodotto::RELEASE,$r)===1));
        }
        foreach ($c['documenti'] as $id=>$d) {
            if (!is_string($id) || preg_match(Prodotto::ID,$id)!==1 || !is_array($d) || !is_string($d['visibilita'] ?? null)
                || preg_match(self::VISIBILITA,$d['visibilita'])!==1) { continue; }
            $sha=$d['source_sha256'] ?? null;
            $out['documenti'][$id]=['visibilita'=>$d['visibilita'],'source_sha256'=>is_string($sha) && preg_match(Prodotto::SHA,$sha)===1 ? $sha : null,
                'critico'=>is_bool($d['critico'] ?? null) ? $d['critico'] : null];
        }
        return $out;
    }

    /** @return list<array>|null the well-formed artifacts, or null when nobody provides the archive */
    public static function archivio(): ?array
    {
        $a=self::filtro(self::FILTRO_ARCHIVIO, null);
        if (!is_array($a) || !array_is_list($a)) { return null; }
        $out=[];
        foreach ($a as $x) {
            if (!is_array($x) || !in_array($x['tipo'] ?? null,['interfaccia','documento'],true) || !is_string($x['locale'] ?? null)
                || preg_match(Prodotto::BCP47,$x['locale'])!==1 || !in_array($x['stato'] ?? null,self::STATI_ARTEFATTO,true)
                || !is_string($x['visibilita'] ?? null) || preg_match(self::VISIBILITA,$x['visibilita'])!==1
                || !in_array($x['consegna'] ?? null,['S03','S08'],true)) { continue; }
            $ok=true;
            foreach (['product_id'=>Prodotto::ID,'release'=>Prodotto::RELEASE,'document_id'=>Prodotto::ID,'artifact_sha256'=>Prodotto::SHA,
                'source_sha256'=>Prodotto::SHA,'glossary_revision'=>Prodotto::ID,'policy_revision'=>Prodotto::ID] as $k=>$re) {
                $v=$x[$k] ?? null;
                if ($v!==null && (!is_string($v) || preg_match($re,$v)!==1)) { $ok=false; }
            }
            if (!$ok || !is_string($x['artifact_sha256'] ?? null)) { continue; }
            $out[]=array_intersect_key($x,array_flip(['product_id','release','tipo','document_id','locale','source_sha256','glossary_revision',
                'policy_revision','visibilita','stato','artifact_sha256','consegna']))+['product_id'=>null,'release'=>null,'document_id'=>null,
                'source_sha256'=>null,'glossary_revision'=>null,'policy_revision'=>null];
        }
        return $out;
    }

    /** S08: the right of a user on a product or guide. Only a strict true counts. */
    public static function diritto(int $user, string $tipo, string $id): bool
    {
        if ($user<=0) { return false; }
        return self::filtro(self::FILTRO_DIRITTO, false, $user, $tipo, $id)===true;
    }

    /** S08: the opaque tenant reference of a user, or null. */
    public static function tenant(int $user): ?string
    {
        if ($user<=0) { return null; }
        $t=self::filtro(self::FILTRO_TENANT, null, $user);
        return is_string($t) && preg_match(Prodotto::ID,$t)===1 ? $t : null;
    }

    /** @return list<array>|null the well-formed request states, or null when nobody provides them */
    public static function richieste(): ?array
    {
        $r=self::filtro(self::FILTRO_RICHIESTE, null);
        if (!is_array($r) || !array_is_list($r)) { return null; }
        $out=[];
        foreach ($r as $x) {
            if (!is_array($x) || !is_string($x['request_ref'] ?? null) || preg_match('/^[a-z0-9][a-z0-9-]{7,63}$/D',$x['request_ref'])!==1
                || !is_int($x['richiedente'] ?? null) || !in_array($x['stato'] ?? null,self::STATI_RICHIESTA,true)
                || !in_array($x['tipo'] ?? null,['interfaccia','documento'],true) || !is_string($x['locale'] ?? null)
                || preg_match(Prodotto::BCP47,$x['locale'])!==1) { continue; }
            $ok=true;
            foreach (['product_id'=>Prodotto::ID,'release'=>Prodotto::RELEASE,'document_id'=>Prodotto::ID,'ripiego'=>Prodotto::BCP47,
                'aggiornata_il'=>'/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D'] as $k=>$re) {
                $v=$x[$k] ?? null;
                if ($v!==null && (!is_string($v) || preg_match($re,$v)!==1)) { $ok=false; }
            }
            if ($ok) { $out[]=$x+['product_id'=>null,'release'=>null,'document_id'=>null,'ripiego'=>null,'aggiornata_il'=>null]; }
        }
        return $out;
    }
}
