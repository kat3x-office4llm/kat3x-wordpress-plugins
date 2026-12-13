<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * localization.own 0.1.0 (signed-in customer, own requests only): the states of the requester's language requests as the
 * translation workshop reports them on the declared input. A request of another user is never shown: asked by reference it
 * answers NOT_FOUND, as one that does not exist. Only a qualified request is servable (S13-C28, S13-C34); a rejected one
 * shows its fallback (S13-C32). Input absent: EMPTY with richieste_assenti.
 */
final class Proprie
{
    public const NOME=Prodotto::SLUG.'/localization-own';

    public static function leggi(mixed $input=[]): array
    {
        $in=Prodotto::ingresso(self::NOME,$input);
        if ($in===null) { return Busta::invalida(); }
        $ref=$in['request_ref'] ?? null;
        $tutte=Fonti::richieste();
        if ($tutte===null) { return Busta::crea('EMPTY',null,null,['richieste_assenti'],null,null,['richieste'=>[]],'richieste_assenti'); }
        $user=function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $mie=[];
        foreach ($tutte as $x) {
            if ($user<=0 || $x['richiedente']!==$user || ($ref!==null && $x['request_ref']!==$ref)) { continue; }
            $mie[]=['request_ref'=>$x['request_ref'],
                'chiave'=>['product_id'=>$x['product_id'],'release'=>$x['release'],'tipo'=>$x['tipo'],'document_id'=>$x['document_id'],'locale'=>$x['locale']],
                'stato'=>$x['stato'],'servibile'=>$x['stato']==='qualificata','ripiego'=>$x['ripiego'],'aggiornata_il'=>$x['aggiornata_il']];
            if (count($mie)>=100) { break; }
        }
        if ($ref!==null && $mie===[]) { return Busta::crea('NOT_FOUND',null,null,[],null,null,null,'non_trovato'); }
        return Busta::crea($mie===[] ? 'EMPTY' : 'OK',null,null,[],null,null,['richieste'=>$mie],null);
    }
}
