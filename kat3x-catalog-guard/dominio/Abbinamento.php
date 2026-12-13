<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard;
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Kat3x\CatalogGuard\Scheletro\Canonico;

final class Abbinamento
{
    private const ALIAS = [
        'chiave' => ['sku', 'codice articolo', 'codice', 'product code'],
        'nome' => ['name', 'nome', 'descrizione', 'product name'],
        'prezzo' => ['regular price', 'prezzo', 'price', 'prezzo regolare'],
        'scorta' => ['stock', 'giacenza', 'scorta', 'stock quantity', 'quantita'],
        'stato' => ['published', 'stato', 'status', 'pubblicato'],
    ];

    public const EXTRA = [
        'tipo'=>['type','tipo'], 'padre'=>['parent','padre','parent sku'],
        'saldo'=>['sale price','prezzo in offerta'],
        'inizio_saldo'=>['date sale price starts','inizio saldo'],
        'fine_saldo'=>['date sale price ends','fine saldo'],
    ];
    public static function campi(): array { return array_keys(self::ALIAS + self::EXTRA); }
    public static function esclusi(array $header, array $mapping): array
    {
        $known=['tax class'=>'tax_class','images'=>'images','categories'=>'categories','tags'=>'tags',
            'description'=>'description','short description'=>'short_description','attributes'=>'attributes',
            'tax status'=>'tax_status','weight (kg)'=>'weight','shipping class'=>'shipping_class',
            'downloadable'=>'downloadable','virtual'=>'virtual','upsells'=>'upsell_ids','cross-sells'=>'cross_sell_ids'];
        $no=[];$ignored=[];
        foreach ($header as $column) {
            if (in_array($column,$mapping,true)) { continue; }
            $n=self::normalizza($column);
            if (isset($known[$n])) { $no[]=$known[$n]; }
            elseif (preg_match('/^(attribute |meta:|download )/',$n)===1) { $no[]='meta_custom'; }
            else { $ignored[]=$column; }
        }
        return ['not_observable'=>array_values(array_unique($no)),'colonne_ignorate'=>$ignored];
    }

    public static function normalizza(string $s): string
    {
        $s = strtr($s, ['À'=>'a','Á'=>'a','Ä'=>'a','È'=>'e','É'=>'e','Ì'=>'i','Ò'=>'o','Ö'=>'o','Ù'=>'u','Ü'=>'u',
            'à'=>'a','á'=>'a','ä'=>'a','è'=>'e','é'=>'e','ì'=>'i','ò'=>'o','ö'=>'o','ù'=>'u','ü'=>'u']);
        return strtolower(trim(preg_replace('/\s+/u', ' ', $s) ?? $s));
    }

    public static function proponi(array $header): array
    {
        $out = [];
        foreach (self::ALIAS + self::EXTRA as $field => $aliases) {
            $exact = []; $partial = [];
            foreach ($header as $column) {
                $normal = self::normalizza($column);
                if (in_array($normal, $aliases, true)) { $exact[] = $column; continue; }
                foreach ($aliases as $alias) {
                    if (str_contains($normal, $alias)) { $partial[] = $column; break; }
                }
            }
            $candidates = array_merge($exact, $partial);
            if (isset(self::EXTRA[$field]) && !$exact) { continue; }
            $out[$field] = ['colonna' => $candidates[0] ?? null, 'motivo' => $exact ? 'esatto' : ($partial ? 'parziale' : 'assente'),
                'alternative' => array_slice($candidates, 1)];
        }
        return $out;
    }

    public static function mappa(array $file): array { return array_map(static fn(array $p): ?string => $p['colonna'], self::proponi($file['intestazioni'])); }
    public static function digest(array $mapping): string { return hash('sha256', Canonico::codifica(array_replace(array_fill_keys(self::campi(),null),$mapping))); }

    public static function valida(array $mapping, array $header): void
    {
        if (!is_string($mapping['chiave']??null) || $mapping['chiave']==='' || array_diff(array_keys($mapping),self::campi())) { throw new \InvalidArgumentException('mapping_invalid'); }
        $bound=array_filter($mapping,static fn($v):bool=>$v!==null && $v!=='');
        if (count(array_unique($bound))!==count($bound)) { throw new \InvalidArgumentException('mapping_invalid'); }
        foreach ($bound as $column) { if (!is_string($column) || !in_array($column,$header,true)) { throw new \InvalidArgumentException('mapping_invalid'); } }
    }
}
