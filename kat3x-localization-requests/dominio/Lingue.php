<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * languages.list 0.1.0 (public read): the entries of the language registry with their qualification state, the registry
 * revision and fingerprint. With `tipo`, only the languages qualified for that type are listed (S13-C05: a language still
 * in qualification is never listed as qualified). Registry absent: EMPTY with registro_assente; malformed: NON_VERIFICABILE.
 */
final class Lingue
{
    public const NOME=Prodotto::SLUG.'/languages-list';

    public static function elenca(mixed $input=[]): array
    {
        $in=Prodotto::ingresso(self::NOME,$input);
        if ($in===null) { return Busta::invalida(); }
        $tipo=$in['tipo'] ?? null;
        $r=Registro::leggi();
        if ($r['stato']==='assente') {
            return Busta::crea('EMPTY',null,null,['registro_assente'],null,null,['voci'=>[],'revisione'=>null,'glossary_revision'=>null,'tipo'=>$tipo],'registro_assente');
        }
        if ($r['stato']!=='ok') {
            return Busta::crea('NON_VERIFICABILE',null,null,['registro_non_valido'],null,null,null,'registro_non_valido');
        }
        $voci=[];
        foreach ($r['voci'] as $v) {
            if ($tipo!==null && $v['stato_qualifica'][$tipo]!=='qualificata') { continue; }
            $voci[]=$v;
        }
        return Busta::crea($voci===[] ? 'EMPTY' : 'OK',null,null,[],null,$r['sha256'],
            ['voci'=>$voci,'revisione'=>$r['revisione'],'glossary_revision'=>$r['glossary_revision'],'tipo'=>$tipo],null);
    }
}
