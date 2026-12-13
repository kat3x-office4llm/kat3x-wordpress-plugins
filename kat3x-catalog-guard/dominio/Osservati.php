<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Pure projection; it never reads a source. */
final class Osservati
{
    public static function normalizza(array $obs): array
    {
        $rows=[];$missing=[];$denied=[];
        foreach ($obs['records'] as $raw) {
            if (($raw['authorized']??true)===false) {
                $denied[]=(string)($raw['_denied_sku']??'');$rows[]=['id'=>$raw['id'],'authorized'=>false];continue;
            }
            $r=['id'=>$raw['id'],'authorized'=>true];
            foreach (['sku','name','type','parent_id','regular_price','sale_price','sale_from','sale_to','manage_stock','stock_quantity','status'] as $f) {
                if (!array_key_exists($f,$raw)) { $missing[]=$f;$r[$f]=null;continue; }
                $v=$raw[$f];
                if ($f==='regular_price' || $f==='sale_price') {
                    $p=Valori::prezzo((string)$v,'.');
                    if (!in_array($p['stato'],['valido','assente'],true)) { $missing[]=$f; } $v=$p['valore'];
                } elseif ($f==='stock_quantity' && $v!==null) {
                    $p=Valori::intero((string)$v);if ($p['stato']!=='valido') { $missing[]=$f; } $v=$p['valore'];
                } elseif ($f==='manage_stock') {
                    if (!is_bool($v) && $v!=='parent') { $missing[]=$f;$v=null; }
                } elseif ($v!==null) { $v=(string)$v; }
                $r[$f]=$v;
            }
            $rows[]=$r;
        }
        $byId=[];foreach ($rows as $r) { $byId[$r['id']]=$r; }
        $comparison=[];$groups=[];
        foreach ($rows as &$r) {
            if (!$r['authorized']) { $comparison[$r['id']]=['id'=>$r['id'],'authorized'=>false];continue; }
            $r['parent_sku']='';$r['provenance']='self';
            if ($r['type']==='variation') {
                $p=$byId[$r['parent_id']??'']??null;
                if ($p!==null && $p['authorized']) {
                    $r['parent_sku']=$p['sku'];
                    if ($r['manage_stock']!==true && $p['manage_stock']===true) { $r['stock_quantity']=$p['stock_quantity'];$r['provenance']='parent';$r['manage_stock']='parent'; }
                } else { $missing[]='parent_sku'; }
            }
            $c=$r;$c['name']=$r['name']===null?null:['sha256'=>hash('sha256',$r['name']),'bytes'=>strlen($r['name'])];
            if ($r['type']==='variation') { unset($c['name']); }
            $comparison[$r['id']]=$c;
            if ($r['sku']!==null && $r['sku']!=='') { $groups[$r['sku']][]=$r['id']; }
        }
        unset($r);ksort($comparison,SORT_STRING);
        $obs['comparison']=array_values($comparison);$obs['not_observable']=array_values(array_unique($missing));$obs['permission_elements']=$denied;
        $ambiguous=[];foreach ($groups as $sku=>$ids) { if (count(array_unique($ids))>1) { $ambiguous[]=(string)$sku; } }
        return ['observation'=>$obs,'rows'=>$rows,'denied'=>$denied,'ambiguous'=>$ambiguous];
    }
}
