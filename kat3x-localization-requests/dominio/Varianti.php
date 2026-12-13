<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The projection of the public language variants for S02 (hreflang and llms.txt), offered on the filter
 * kat3x_localization_requests_varianti_pubbliche: only public, qualified and current artifacts; no private entry, none
 * under review, and a missing language is never covered by another (S13-C39). Not an ability: it is data for S02.
 */
final class Varianti
{
    public const FILTRO='kat3x_localization_requests_varianti_pubbliche';

    /** @return list<array{tipo: string, product_id: ?string, release: ?string, document_id: ?string, locale: string, artifact_sha256: string}> */
    public static function elenco(): array
    {
        $r=Registro::leggi(); $cat=Fonti::catalogo(); $archivio=Fonti::archivio();
        if ($r['stato']!=='ok' || $cat===null || $archivio===null) { return []; }
        $out=[]; $visti=[];
        foreach ($archivio as $a) {
            if ($a['visibilita']!=='pubblico' || $a['stato']!=='qualificata' || !isset($r['voci'][$a['locale']])) { continue; }
            $k=['product_id'=>$a['product_id'],'release'=>$a['tipo']==='interfaccia' ? $a['release'] : null,'tipo'=>$a['tipo'],
                'document_id'=>$a['tipo']==='documento' ? $a['document_id'] : null,'locale'=>$a['locale']];
            if (($k['tipo']==='interfaccia' && ($k['product_id']===null || $k['release']===null)) || ($k['tipo']==='documento' && $k['document_id']===null)
                || !Trova::pubblico($k,$cat)) { continue; }
            [$valido]=Trova::migliore($archivio,$k,['pubblico'],$r,$cat);
            if ($valido===null || $valido['artifact_sha256']!==$a['artifact_sha256']) { continue; }
            $id=json_encode($k);
            if (isset($visti[$id])) { continue; }
            $visti[$id]=true;
            $out[]=$k+['artifact_sha256'=>$a['artifact_sha256']];
        }
        return $out;
    }

    /** The filter callback: what S02 gets, replacing whatever it passed in. */
    public static function filtro(mixed $valore=null): array
    {
        return self::elenco();
    }
}
