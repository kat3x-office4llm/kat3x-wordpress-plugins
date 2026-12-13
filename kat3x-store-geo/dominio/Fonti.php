<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Declared internal interface towards the catalog (S04) and the guides (S03).
 * In 0.1 no real adapter ships: S04 and S03 are built in parallel. Adapters join through the
 * kat3x_store_geo_fonti filter; the tests use a synthetic adapter shaped like their 0.4 contracts.
 *
 * voci() re-reads the current public projection from the server and returns a list of entries:
 * id, fonte (S03|S04), tipo (guida|prodotto|prezzi_terzi), titolo, lingua, revisione_fonte, stato, approval_ref, post_id.
 * Any other field is ignored by the index. It throws FonteNonDisponibile when the source cannot answer.
 */
interface Fonte
{
    public function id(): string;
    public function voci(): array;
}

final class FonteNonDisponibile extends \RuntimeException {}

final class Fonti
{
    public const AMMESSE=['S03','S04'];

    /** @return array<string,Fonte> the connected sources, by id. */
    public static function attive(): array
    {
        $out=[];
        foreach ((array)apply_filters('kat3x_store_geo_fonti',[]) as $f) {
            if ($f instanceof Fonte && in_array($f->id(),self::AMMESSE,true) && !isset($out[$f->id()])) { $out[$f->id()]=$f; }
        }
        ksort($out);
        return $out;
    }
}
