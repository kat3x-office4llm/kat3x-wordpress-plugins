<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\CatalogGuard\Scheletro\Letture;
final class Negozio
{
    private \Closure $pagina;
    private \Closure $watermark;
    private ?\Closure $rest;
    private array $dependencies;
    public function __construct(?callable $pagina=null,?callable $watermark=null,?callable $rest=null,?array $dependencies=null)
    {
        $native=$pagina===null;$db=new LetturaDb();
        $this->pagina=\Closure::fromCallable($pagina??[$db,'pagina']);
        $this->watermark=\Closure::fromCallable($watermark??[$db,'watermark']);
        $this->rest=$rest!==null?\Closure::fromCallable($rest):($native && LetturaRest::disponibile()?\Closure::fromCallable([new LetturaRest(),'pagina']):null);
        $this->dependencies=$native?['db_crud'=>['wpdb_select'],'rest_api'=>['wc_rest_v3','wc_data_store','wp_object_cache']]:($dependencies??['db_crud'=>['synthetic_db'],'rest_api'=>['synthetic_rest']]);
    }
    public function leggi(): array
    {
        $observations=[];$projected=[];
        {
            $before=($this->watermark)();
            $raw=[Letture::leggi('db_crud',$this->pagina,$this->watermark,$this->dependencies['db_crud'],['rest_api'])];
            if ($this->rest!==null) { $raw[]=Letture::leggi('rest_api',$this->rest,$this->watermark,$this->dependencies['rest_api'],['db_crud']); }
            $after=($this->watermark)();
        }
        foreach ($raw as $o) {
            // Actual outer measurements include the interval between the sources.
            if ($before!==$after) { $o['watermark_before']=$before;$o['watermark_after']=$after; }
            if (str_contains((string)$o['watermark'],'|')) { $o['watermark']=Valori::data(explode('|',$o['watermark'],2)[0],'UTC'); }
            $p=Osservati::normalizza($o);$observations[]=$p['observation'];$projected[]=$p;
        }
        // Compare the same observable fields on both sides. Missing is not observed null.
        $excluded=[];foreach ($observations as $o) { $excluded=array_merge($excluded,$o['not_observable']); }
        foreach ($observations as &$o) {
            foreach ($o['comparison'] as &$item) { foreach ($excluded as $field) { unset($item[$field]); } }
            unset($item);
        }
        unset($o);
        $rows=[];$deleted=[];$without=0;$bySku=[];$byId=[];$denied=[];$ambiguous=[];
        foreach ($projected as $p) { $denied=array_merge($denied,$p['denied']);$ambiguous=array_merge($ambiguous,$p['ambiguous']); }
        $denied=array_values(array_unique($denied));$ambiguous=array_values(array_unique($ambiguous));
        foreach ($projected[0]['rows'] as $r) {
            if (!$r['authorized']) { continue; }
            if ($r['sku']===null || $r['sku']==='') { $without++;continue; }
            if (in_array($r['sku'],$denied,true) || in_array($r['sku'],$ambiguous,true)) { continue; }
            $bySku[$r['sku']]=$r;$byId[$r['id']]=$r;
            if ($r['status']==='trash') { $deleted[$r['sku']]=$r;continue; }
            $cells=['SKU'=>$r['sku'],'Name'=>$r['name']??'','Regular price'=>$r['regular_price']===null?'':Valori::decimale($r['regular_price']),
                'Stock'=>$r['stock_quantity']===null?'':(string)$r['stock_quantity'],'Published'=>$r['status']??'',
                'Type'=>$r['type']??'','Parent'=>$r['parent_sku'],
                'Sale price'=>$r['sale_price']===null?'':Valori::decimale($r['sale_price']),
                'Date sale price starts'=>$r['sale_from']??'','Date sale price ends'=>$r['sale_to']??''];
            $rows[]=['riga'=>count($rows)+2,'celle'=>$cells];
        }
        return ['osservazione'=>$observations[0],'osservazioni'=>$observations,'eliminati'=>$deleted,'senza_sku'=>$without,
            'permission_elements'=>$denied,'ambiguous'=>$ambiguous,'by_sku'=>$bySku,'by_id'=>$byId,'rest_unavailable'=>$this->rest===null,
            'file'=>['intestazioni'=>['SKU','Name','Regular price','Stock','Published','Type','Parent','Sale price','Date sale price starts','Date sale price ends'],
                'righe'=>$rows,'fatti'=>['sorgente'=>'db_crud','righe_dati'=>count($rows),'separatore'=>null,'codifica'=>'UTF-8','bom'=>false,'a_capo'=>null]]];
    }
}
