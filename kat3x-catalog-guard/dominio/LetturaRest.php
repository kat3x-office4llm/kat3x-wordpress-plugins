<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** REST v3 GETs in process. No HTTP client, SQL values or cross-source fallback. */
final class LetturaRest
{
    private array $rows=[];
    private int $total=0;
    private ?string $error=null;
    public static function disponibile(): bool
    {
        if (!function_exists('rest_do_request') || !class_exists('\WP_REST_Request') || !function_exists('rest_get_server')) { return false; }
        $routes=rest_get_server()->get_routes();
        return isset($routes['/wc/v3/products']);
    }
    private function rotta(string $route,string $status): array
    {
        $all=[];$pages=1;$total=null;
        for ($page=1;$page<=$pages;$page++) {
            $req=new \WP_REST_Request('GET',$route);
            foreach (['context'=>'edit','status'=>$status,'per_page'=>100,'page'=>$page,'orderby'=>'id','order'=>'asc'] as $k=>$v) { $req->set_param($k,$v); }
            $response=rest_do_request($req);
            if (is_wp_error($response)) { throw new \RuntimeException('truncated_payload'); }
            $code=$response->get_status();
            if ($code>=400) { throw new \RuntimeException($code===401 || $code===403?'permission_denied':($code===429?'rate_limited':($code>=500?'http_5xx':'truncated_payload'))); }
            $headers=array_change_key_case($response->get_headers(),CASE_LOWER);$data=$response->get_data();
            if (!isset($headers['x-wp-total'],$headers['x-wp-totalpages']) || !is_array($data) || !array_is_list($data)
                || !ctype_digit((string)$headers['x-wp-total']) || !ctype_digit((string)$headers['x-wp-totalpages'])) { throw new \RuntimeException('truncated_payload'); }
            $n=(int)$headers['x-wp-total'];$p=max(1,(int)$headers['x-wp-totalpages']);
            if ($page===1) { $total=$n;$pages=$p; }
            elseif ($n!==$total || $p!==$pages) { throw new \RuntimeException('truncated_payload'); }
            foreach ($data as $row) {
                if (!is_array($row) || !isset($row['id'])) { throw new \RuntimeException('truncated_payload'); }
                $all[]=$row;
            }
        }
        if (count($all)!==$total) { throw new \RuntimeException('truncated_payload'); }
        $this->total+=$total;
        return $all;
    }
    private function prepara(): void
    {
        $products=array_merge($this->rotta('/wc/v3/products','any'),$this->rotta('/wc/v3/products','trash'));
        $raw=$products;
        foreach ($products as $p) {
            if (($p['type']??'')!=='variable') { continue; }
            foreach (['any','trash'] as $status) {
                foreach ($this->rotta('/wc/v3/products/'.(int)$p['id'].'/variations',$status) as $v) {
                    $v['type']='variation';$v['parent_id']=(int)$p['id'];$raw[]=$v;
                }
            }
        }
        foreach ($raw as $r) {
            $id=(int)$r['id'];
            if (!LetturaDb::permesso($id)) { $this->rows[]=['id'=>(string)$id,'authorized'=>false,'_denied_sku'=>(string)($r['sku']??'')];continue; }
            $out=['id'=>(string)$id,'parent_id'=>(string)($r['parent_id']??0)];
            foreach (['sku','name','type','status','regular_price','sale_price','manage_stock','stock_quantity'] as $field) {
                if (array_key_exists($field,$r)) { $out[$field]=$r[$field]; }
            }
            foreach (['sale_from'=>'date_on_sale_from_gmt','sale_to'=>'date_on_sale_to_gmt'] as $field=>$prop) {
                if (array_key_exists($prop,$r)) { $out[$field]=$r[$prop]===null?null:Valori::data((string)$r[$prop],'UTC'); }
            }
            $this->rows[]=$out;
        }
    }
    public function pagina(int $page,int $attempt=0): array
    {
        if (!LetturaDb::permesso()) { return ['error'=>'permission_denied','permission_scope'=>'source']; }
        if ($page===1) {
            $this->rows=[];$this->total=0;$this->error=null;
            try { $this->prepara(); } catch (\Throwable $e) { $this->error=$e->getMessage(); }
        }
        if ($this->error!==null) { return ['error'=>$this->error,'permission_scope'=>'source']; }
        return ['page'=>$page,'pages_expected'=>max(1,(int)ceil($this->total/100)),
            'records_total'=>$this->total,'records'=>array_slice($this->rows,($page-1)*100,100),'http_status'=>200];
    }
}
