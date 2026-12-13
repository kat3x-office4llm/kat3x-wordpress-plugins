<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * localization.find 0.1.0 (public read, public material only): is there a qualified, current, public translation for this
 * key? Never returns translated text and never translates on the fly (S13-C15). A guide that is not public answers exactly
 * as a guide that does not exist (S13-C36). An artifact that is not qualified is never served (S13-C28); one made on an older
 * source or glossary is not current (S13-C13, S13-C14); the package of a release is never served for another (S13-C33).
 * When the language is not available, lang_served is the fallback of the registry and lingua_non_disponibile is in limits.
 */
final class Trova
{
    public const NOME=Prodotto::SLUG.'/localization-find';

    public static function cerca(mixed $input=[]): array
    {
        [$errore,$ctx]=self::contesto(self::NOME,$input);
        if ($errore!==null) { return $errore; }
        ['chiave'=>$k,'registro'=>$r,'catalogo'=>$cat]=$ctx;
        $loc=$k['locale']; $sha=$r['sha256'];
        if (!self::pubblico($k,$cat)) { return self::nonTrovato($loc,$sha); }
        $archivio=Fonti::archivio();
        $limits=$archivio===null ? ['archivio_assente'] : [];
        $vis=['pubblico'];
        [$valido,$stato,$motivo]=self::migliore($archivio ?? [],$k,$vis,$r,$cat);
        if ($valido!==null) {
            return Busta::crea('OK',$loc,$loc,$limits,$valido['artifact_sha256'],$sha,
                ['disponibile'=>true,'stato'=>'qualificata','consegna'=>$valido['consegna'],'chiave'=>$k,'motivo_non_corrente'=>null],null);
        }
        $servita=self::ripiego($archivio ?? [],$k,$vis,$r,$cat);
        return Busta::crea('EMPTY',$loc,$servita,array_merge($limits,['lingua_non_disponibile']),null,$sha,
            ['disponibile'=>false,'stato'=>$stato,'consegna'=>null,'chiave'=>$k,'motivo_non_corrente'=>$motivo],'lingua_non_disponibile');
    }

    /**
     * Shared by find and prepare: input, key, registry (absent EMPTY, malformed NON_VERIFICABILE, language outside it
     * VALIDATION_FAILED locale_non_supportata, S13-C02) and catalogue (absent EMPTY).
     * @return array{0: ?array, 1: array}
     */
    public static function contesto(string $nome, mixed $input): array
    {
        $in=Prodotto::ingresso($nome,$input);
        $k=$in===null ? null : Prodotto::chiave($in);
        if ($k===null) { return [Busta::invalida(),[]]; }
        $loc=$k['locale'];
        $r=Registro::leggi();
        if ($r['stato']==='assente') { return [Busta::crea('EMPTY',$loc,null,['registro_assente'],null,null,null,'registro_assente'),[]]; }
        if ($r['stato']!=='ok') { return [Busta::crea('NON_VERIFICABILE',$loc,null,['registro_non_valido'],null,null,null,'registro_non_valido'),[]]; }
        if (!isset($r['voci'][$loc])) {
            return [Busta::crea('VALIDATION_FAILED',$loc,null,[],null,$r['sha256'],null,'locale_non_supportata'),[]];
        }
        $cat=Fonti::catalogo();
        if ($cat===null) { return [Busta::crea('EMPTY',$loc,null,['catalogo_assente'],null,$r['sha256'],null,'catalogo_assente'),[]]; }
        return [null,['input'=>$in,'chiave'=>$k,'registro'=>$r,'catalogo'=>$cat]];
    }

    /** The object of the key exists in the catalogue: a published release of a known product, or a known guide. */
    public static function esiste(array $k, array $cat): bool
    {
        if ($k['tipo']==='interfaccia') { return in_array($k['release'],$cat['prodotti'][$k['product_id']] ?? [],true); }
        return isset($cat['documenti'][$k['document_id']]);
    }

    /** Public material only: an interface of a published release, or a public guide. */
    public static function pubblico(array $k, array $cat): bool
    {
        if (!self::esiste($k,$cat)) { return false; }
        return $k['tipo']==='interfaccia' || $cat['documenti'][$k['document_id']]['visibilita']==='pubblico';
    }

    public static function nonTrovato(string $loc, ?string $sha): array
    {
        return Busta::crea('NOT_FOUND',$loc,null,[],null,$sha,null,'non_trovato');
    }

    /**
     * The best artifact of the key among the visibilities given: [qualified and current artifact or null, state of the
     * most advanced current artifact or null, reason why a qualified one is not current or null].
     * @param list<string> $vis
     * @return array{0: ?array, 1: ?string, 2: ?string}
     */
    public static function migliore(array $archivio, array $k, array $vis, array $r, array $cat): array
    {
        $stato=null; $motivo=null;
        foreach ($archivio as $a) {
            if ($a['tipo']!==$k['tipo'] || $a['locale']!==$k['locale'] || !in_array($a['visibilita'],$vis,true)) { continue; }
            if ($k['tipo']==='interfaccia' && ($a['product_id']!==$k['product_id'] || $a['release']!==$k['release'])) { continue; }
            if ($k['tipo']==='documento' && $a['document_id']!==$k['document_id']) { continue; }
            $nonCorrente=self::nonCorrente($a,$k,$r,$cat);
            if ($nonCorrente!==null) { if ($a['stato']==='qualificata') { $motivo ??= $nonCorrente; } continue; }
            if ($a['stato']==='qualificata') { return [$a,'qualificata',null]; }
            $stato ??= $a['stato'];
        }
        return [null,$stato,$stato===null ? $motivo : null];
    }

    /** Why an artifact is no longer current: made on another glossary revision, or (a guide) on an older source. */
    private static function nonCorrente(array $a, array $k, array $r, array $cat): ?string
    {
        if ($a['glossary_revision']!==null && $r['glossary_revision']!==null && $a['glossary_revision']!==$r['glossary_revision']) { return 'glossary_revision'; }
        if ($k['tipo']==='documento') {
            $src=$cat['documenti'][$k['document_id']]['source_sha256'] ?? null;
            if ($src!==null && $a['source_sha256']!==null && $a['source_sha256']!==$src) { return 'source_sha256'; }
        }
        return null;
    }

    /** The served language when the requested one is not available: the first of the registry chain that is, else en. */
    public static function ripiego(array $archivio, array $k, array $vis, array $r, array $cat): string
    {
        foreach ($r['voci'][$k['locale']]['ripiego'] as $fb) {
            if ($fb==='en') { break; }
            if (self::migliore($archivio,['locale'=>$fb]+$k,$vis,$r,$cat)[0]!==null) { return $fb; }
        }
        return 'en';
    }
}
