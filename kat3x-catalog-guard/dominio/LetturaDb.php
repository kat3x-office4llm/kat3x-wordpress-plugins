<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Catalog values come exclusively from prepared SELECTs, never from WC objects. */
final class LetturaDb
{
    public static function permesso(int $id=0): bool
    {
        return function_exists('wc_rest_check_post_permissions')
            && wc_rest_check_post_permissions('product','read',$id)
            && ($id===0 || current_user_can('read_post',$id));
    }
    public function watermark(): string
    {
        global $wpdb;
        if (!isset($wpdb) || !method_exists($wpdb,'prepare')) { throw new \RuntimeException('database_unavailable'); }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared catalog SELECTs must read the current database consistently with watermark checks; cached or filtered WC objects would hide changes.
        $row=$wpdb->get_row($wpdb->prepare("SELECT MAX(post_modified_gmt) AS modified, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type IN (%s,%s) AND post_status <> %s",'product','product_variation','auto-draft'),ARRAY_A);
        if (!is_array($row) || $wpdb->last_error!=='') { throw new \RuntimeException('database_unavailable'); }
        return (string)($row['modified']??'1970-01-01 00:00:00').'|'.(string)$row['total'];
    }
    public function pagina(int $page,int $attempt=0): array
    {
        global $wpdb;
        if (!self::permesso()) { return ['error'=>'permission_denied','permission_scope'=>'source']; }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared catalog SELECTs must read the current database consistently with watermark checks; cached or filtered WC objects would hide changes.
        $total=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN (%s,%s) AND post_status <> %s",'product','product_variation','auto-draft'));
        if ($total===null || $wpdb->last_error!=='') { return ['error'=>'truncated_payload']; }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared catalog SELECTs must read the current database consistently with watermark checks; cached or filtered WC objects would hide changes.
        $posts=$wpdb->get_results($wpdb->prepare("SELECT ID,post_type,post_parent,post_status,post_title FROM {$wpdb->posts} WHERE post_type IN (%s,%s) AND post_status <> %s ORDER BY ID LIMIT %d OFFSET %d",'product','product_variation','auto-draft',100,($page-1)*100),ARRAY_A);
        if (!is_array($posts) || $wpdb->last_error!=='') { return ['error'=>'truncated_payload']; }
        $rows=[];
        foreach ($posts as $p) {
            $id=(int)$p['ID'];
            // SKU is used locally only to associate a denied element with a file row.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared catalog SELECTs must read the current database consistently with watermark checks; cached or filtered WC objects would hide changes.
            $metaRows=$wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key IN (%s,%s,%s,%s,%s,%s,%s)",$id,'_sku','_regular_price','_sale_price','_sale_price_dates_from','_sale_price_dates_to','_manage_stock','_stock'),ARRAY_A);
            if (!is_array($metaRows) || $wpdb->last_error!=='') { return ['error'=>'truncated_payload']; }
            $meta=[];
            foreach ($metaRows as $m) {
                if (array_key_exists($m['meta_key'],$meta)) { return ['error'=>'truncated_payload']; }
                $meta[$m['meta_key']]=$m['meta_value'];
            }
            if (!self::permesso($id)) { $rows[]=['id'=>(string)$id,'authorized'=>false,'_denied_sku'=>(string)($meta['_sku']??'')];continue; }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared catalog SELECTs must read the current database consistently with watermark checks; cached or filtered WC objects would hide changes.
            $types=$wpdb->get_col($wpdb->prepare("SELECT t.slug FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id=tt.term_id INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id=tt.term_taxonomy_id WHERE tr.object_id=%d AND tt.taxonomy=%s ORDER BY t.slug",$id,'product_type'));
            if (!is_array($types) || $wpdb->last_error!=='') { return ['error'=>'truncated_payload']; }
            $r=['id'=>(string)$id,'sku'=>(string)($meta['_sku']??''),'name'=>(string)$p['post_title'],
                'type'=>$p['post_type']==='product_variation'?'variation':($types[0]??'simple'),
                'parent_id'=>(string)$p['post_parent'],'status'=>(string)$p['post_status'],
                'regular_price'=>(string)($meta['_regular_price']??''),'sale_price'=>(string)($meta['_sale_price']??''),
                'sale_from'=>empty($meta['_sale_price_dates_from'])?null:gmdate('Y-m-d\TH:i:s\Z',(int)$meta['_sale_price_dates_from']),
                'sale_to'=>empty($meta['_sale_price_dates_to'])?null:gmdate('Y-m-d\TH:i:s\Z',(int)$meta['_sale_price_dates_to']),
                'manage_stock'=>($meta['_manage_stock']??'no')==='yes',
                'stock_quantity'=>!isset($meta['_stock']) || $meta['_stock']===''?null:$meta['_stock']];
            $rows[]=$r;
        }
        return ['page'=>$page,'pages_expected'=>max(1,(int)ceil((int)$total/100)),'records_total'=>(int)$total,'records'=>$rows,'http_status'=>200];
    }
}
