<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * localization.request.prepare 0.1.0 (signed-in customer with the right of S08): a preview of what a request would find.
 * The customer sees public artifacts and those of their own tenant, never another tenant's (S13-C35). Without the right on
 * the product or guide: NEGATO (S13-C09). The class of charge is a decision of the Founder (DF-S13-02): always null, and
 * said in limits. Sending the request is not enabled in this release (DF-S13-01): richiesta_abilitata is false.
 */
final class Prepara
{
    public const NOME=Prodotto::SLUG.'/localization-request-prepare';

    public static function anteprima(mixed $input=[]): array
    {
        [$errore,$ctx]=Trova::contesto(self::NOME,$input);
        if ($errore!==null) { return $errore; }
        ['chiave'=>$k,'registro'=>$r,'catalogo'=>$cat]=$ctx;
        $loc=$k['locale']; $sha=$r['sha256'];
        if (!Trova::esiste($k,$cat)) { return Trova::nonTrovato($loc,$sha); }
        $user=function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $oggetto=$k['tipo']==='interfaccia' ? $k['product_id'] : $k['document_id'];
        if (!Fonti::diritto($user,$k['tipo']==='interfaccia' ? 'prodotto' : 'documento',(string) $oggetto)) {
            return Busta::crea('NEGATO',$loc,null,[],null,$sha,null,'diritto_assente');
        }
        $limits=['classe_di_costo_non_decisa','richiesta_non_abilitata'];
        $archivio=Fonti::archivio();
        if ($archivio===null) { return Busta::crea('EMPTY',$loc,null,array_merge(['archivio_assente'],$limits),null,$sha,null,'archivio_assente'); }
        $tenant=Fonti::tenant($user);
        $vis=$tenant===null ? ['pubblico'] : ['pubblico','tenant:'.$tenant];
        [$valido,$stato]=Trova::migliore($archivio,$k,$vis,$r,$cat);
        $revisione=$k['tipo']==='documento' ? $cat['documenti'][$k['document_id']]['critico'] : null;
        return Busta::crea('OK',$loc,null,$limits,$valido['artifact_sha256'] ?? null,$sha,
            ['esiste_gia'=>$valido!==null || $stato!==null,'stato'=>$valido!==null ? 'qualificata' : $stato,'richiede_revisione_umana'=>$revisione,
                'classe_di_costo'=>null,'richiesta_abilitata'=>false,'chiave'=>$k],null);
    }
}
