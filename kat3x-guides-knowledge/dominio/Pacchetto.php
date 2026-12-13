<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Admission of a s03.guides/0.1 package. Read-only checks: every digest is recomputed, nothing is trusted. */
final class Pacchetto
{
    private const CAMPI=['schema','product_id','product_name','release','zip','doc_revision','source_set_sha256','languages_expected','documents','sources','pack','internal','generated_by','bundle_sha256'];

    /** Returns null when the package is admissible, otherwise a fixed reason code. */
    public static function motivoRifiuto(mixed $b): ?string
    {
        if (!is_array($b) || array_is_list($b)) { return 'forma_non_valida'; }
        $keys=array_keys($b); sort($keys); $want=self::CAMPI; sort($want);
        if ($keys!==$want || $b['schema']!==Prodotto::SCHEMA_PACCHETTO) { return 'forma_non_valida'; }
        if (!is_string($b['product_id']) || preg_match(Prodotto::ID,$b['product_id'])!==1 || !is_string($b['release']) || preg_match(Prodotto::RELEASE,$b['release'])!==1
            || !is_string($b['product_name']) || $b['product_name']==='' || !is_array($b['zip']) || !is_string($b['zip']['sha256']??null) || preg_match(Prodotto::HEX,$b['zip']['sha256'])!==1
            || !is_array($b['documents']) || !array_is_list($b['documents']) || $b['documents']===[] || !is_array($b['sources']) || !array_is_list($b['sources'])) { return 'forma_non_valida'; }
        $copy=$b; unset($copy['bundle_sha256']);
        try { if (!is_string($b['bundle_sha256']) || Prodotto::shaCanonico($copy)!==$b['bundle_sha256']) { return 'pacchetto_sha_diverso'; } }
        catch (\InvalidArgumentException $e) { return 'forma_non_valida'; }
        $sources=[];
        foreach ($b['sources'] as $s) {
            if (!is_array($s) || !is_string($s['source_public_id']??null) || preg_match(Prodotto::ID,$s['source_public_id'])!==1 || !is_string($s['sha256']??null) || preg_match(Prodotto::HEX,$s['sha256'])!==1 || !is_bool($s['public']??null)) { return 'fonte_non_valida'; }
            if (isset($sources[$s['source_public_id']])) { return 'fonte_doppia'; }
            if (is_string($s['text']??null)) {
                if (Prodotto::sha($s['text'])!==$s['sha256']) { return 'fonte_sha_diverso'; }
            } elseif ($s['public']) { return 'fonte_pubblica_senza_testo'; }
            $sources[$s['source_public_id']]=$s['sha256'];
        }
        ksort($sources,SORT_STRING); $pairs=[]; foreach ($sources as $id=>$sha) { $pairs[]=[$id,$sha]; }
        if (Prodotto::shaCanonico($pairs)!==$b['source_set_sha256']) { return 'insieme_fonti_diverso'; }
        $claims=[];
        if ($b['pack']!==null) {
            if (!is_array($b['pack']) || !is_array($b['pack']['claims']??null) || !is_array($b['pack']['tasks']??null) || !is_array($b['pack']['symptoms']??null)) { return 'pack_non_valido'; }
            foreach ($b['pack']['claims'] as $c) {
                if (!is_array($c) || !is_string($c['claim_id']??null) || !in_array($c['kind']??null,['fatto','deduzione','interpretazione'],true) || !is_array($c['parents']??null) || !array_is_list($c['parents']) || count(array_filter($c['parents'],'is_string'))!==count($c['parents'])) { return 'claim_non_valido'; }
                if (!is_string($c['source_public_id']??null) || !isset($sources[$c['source_public_id']])) { return 'claim_senza_fonte'; }
                $claims[$c['claim_id']]=$c;
            }
            foreach ($b['pack']['tasks'] as $t) {
                if (!is_array($t) || array_diff(['task_id','lang','document_id','section_id','title','prerequisites','steps','verification','recovery','limits'],array_keys($t))!==[]
                    || !is_string($t['task_id']) || !is_string($t['lang']) || !is_array($t['steps'])) { return 'pack_non_valido'; }
            }
            foreach ($b['pack']['symptoms'] as $t) {
                if (!is_array($t) || array_diff(['symptom_id','lang','document_id','section_id','symptom','probable_cause','evidence','remedy_and_limit'],array_keys($t))!==[]
                    || !is_string($t['symptom_id']) || !is_string($t['lang'])) { return 'pack_non_valido'; }
            }
            foreach ($claims as $c) {
                if ($c['kind']==='deduzione' && $c['parents']===[]) { return 'deduzione_senza_genitori'; }
                foreach ($c['parents'] as $p) { if (!isset($claims[$p])) { return 'genitore_assente'; } }
            }
        }
        $seen=[]; $sets=[]; $revision=[];
        foreach ($b['documents'] as $d) {
            if (!is_array($d) || !is_string($d['document_id']??null) || preg_match(Prodotto::ID,$d['document_id'])!==1 || !is_string($d['lang']??null) || Lingue::forma($d['lang'])!==$d['lang'] || Lingue::codice($d['lang'])!==$d['lang']
                || !in_array($d['kind']??null,['guide','reference'],true) || !in_array($d['state']??null,['PUBBLICATO','BOZZA'],true)
                || !is_string($d['text']??null) || !is_string($d['title']??null) || !is_array($d['sections']??null) || !is_string($d['sha256']??null) || !is_int($d['bytes']??null)) { return 'documento_non_valido'; }
            if (Prodotto::sha($d['text'])!==$d['sha256'] || strlen($d['text'])!==$d['bytes']) { return 'documento_sha_diverso'; }
            $key=$d['document_id'].'|'.$d['lang'];
            if (isset($seen[$key])) { return 'documento_doppio'; }
            $seen[$key]=true; $revision[]=[$d['document_id'],$d['lang'],$d['sha256'],$d['state']];
            $set=[];
            foreach ($d['sections'] as $s) {
                if (!is_array($s) || !is_string($s['section_id']??null) || preg_match('/^s\d{2}$/D',$s['section_id'])!==1 || !is_array($s['claims']??null)) { return 'sezione_non_valida'; }
                foreach ($s['claims'] as $c) {
                    if (!is_string($c)) { return 'sezione_non_valida'; }
                    if ($b['pack']!==null && !isset($claims[$c])) { return 'claim_senza_fonte'; }
                }
                $ids=$s['claims']; sort($ids); $set[$s['section_id']]=$ids;
            }
            ksort($set,SORT_STRING); $sets[$d['document_id']][$d['lang']]=$set;
        }
        // The same guide in every language carries the same facts, section by section.
        foreach ($sets as $byLang) { if (count(array_unique(array_map('serialize',$byLang)))>1) { return 'insiemi_fatti_diversi'; } }
        usort($revision,static fn($x,$y)=>strcmp($x[0].'|'.$x[1],$y[0].'|'.$y[1]));
        if (Prodotto::shaCanonico($revision)!==$b['doc_revision']) { return 'revisione_diversa'; }
        return null;
    }
}
