<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Keeps only what is published and approved, as the server says now.
 * The event that started the work is never trusted for visibility: every entry is re-read here.
 */
final class Proiezione
{
    /** @return array{pubbliche:list<array>, scartate:array<string,string>} */
    public static function filtra(string $fonte, array $voci): array
    {
        $public=[]; $discarded=[];
        $stale=Impostazioni::valore('guide_stantie_nell_indice')===true;
        $thirdParty=Impostazioni::valore('prezzi_di_terzi')===true;
        foreach ($voci as $v) {
            $key=is_array($v)&&is_string($v['id']??null)?$v['id'].'|'.(is_string($v['lingua']??null)?$v['lingua']:'?'):'?';
            $reason=self::motivo($fonte,$v,$stale,$thirdParty);
            if ($reason!==null) { $discarded[$key]=$reason; continue; }
            $postId=(int)$v['post_id'];
            $url=wp_get_canonical_url($postId);
            if (!is_string($url) || $url==='') { $discarded[$key]='non_pubblica'; continue; }
            // Only the whitelisted public fields leave this method.
            $public[]=['id'=>$v['id'],'fonte'=>$fonte,'tipo'=>$v['tipo'],'titolo'=>$v['titolo'],'url'=>$url,'lingua'=>$v['lingua'],
                'revisione_fonte'=>$v['revisione_fonte'],'approval_ref'=>$v['approval_ref']];
        }
        usort($public,static fn($a,$b)=>[$a['tipo'],$a['id'],$a['lingua']]<=>[$b['tipo'],$b['id'],$b['lingua']]);
        ksort($discarded,SORT_STRING);
        return ['pubbliche'=>$public,'scartate'=>$discarded];
    }

    private static function motivo(string $fonte, mixed $v, bool $stale, bool $thirdParty): ?string
    {
        if (!is_array($v)) { return 'forma'; }
        foreach (['id','tipo','titolo','lingua','revisione_fonte','stato'] as $f) { if (!is_string($v[$f]??null)) { return 'forma'; } }
        if (preg_match(Prodotto::ID,$v['id'])!==1 || !in_array($v['tipo'],Prodotto::TIPI,true) || ($v['fonte']??null)!==$fonte) { return 'forma'; }
        if (!in_array($v['lingua'],Impostazioni::lingue(),true)) { return 'locale_non_supportata'; }
        if ($v['tipo']==='prezzi_terzi' && !$thirdParty) { return 'prezzi_di_terzi'; }
        if ($v['stato']==='STANTIO') { if (!$stale) { return 'stantia'; } }
        elseif ($v['stato']!=='PUBBLICATO') { return 'non_pubblicata'; }
        if (!is_string($v['approval_ref']??null) || preg_match(Prodotto::APPROVAL,$v['approval_ref'])!==1) { return 'non_approvata'; }
        if (!is_int($v['post_id']??null) || $v['post_id']<=0) { return 'non_verificabile'; }
        return self::pubblicoSulServer($v['post_id']);
    }

    /** What WordPress itself says about the page: published, not protected, publicly viewable, visible in the catalog. */
    public static function pubblicoSulServer(int $postId): ?string
    {
        $post=get_post($postId);
        if (!$post instanceof \WP_Post) { return 'non_pubblica'; }
        if (get_post_status($post)!=='publish' || !is_post_publicly_viewable($post)) { return 'non_pubblica'; }
        if ($post->post_password!=='') { return 'protetta'; }
        if ($post->post_type==='product' && function_exists('wc_get_product')) {
            $product=wc_get_product($postId);
            if (!$product || in_array($product->get_catalog_visibility(),['hidden','search'],true)) { return 'nascosta'; }
        }
        return null;
    }
}
