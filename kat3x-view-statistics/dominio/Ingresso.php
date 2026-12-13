<?php
declare(strict_types=1);
namespace Kat3x\ViewStatistics;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The declared input of S07 0.1.0 and the three reads behind WordPress. The aggregated counts come from the filter
 * kat3x_view_statistics_istantanea (schema kat3x.view-statistics.istantanea/0.1): whoever aggregates the store events
 * answers it for a window and an environment. Nobody answers it today (event transport and EQ01 are open): the reads then
 * say NON_DISPONIBILE. No call to another plugin, no outgoing connection, nothing written.
 */
final class Ingresso
{
    public const FILTRO='kat3x_view_statistics_istantanea';

    /** The snapshot for a checked window and the site's environment, or null when no one provides it. */
    public static function istantanea(array $finestra, string $ambiente): ?array
    {
        $v=apply_filters('kat3x_view_statistics_istantanea',null,$finestra,$ambiente);
        return is_array($v) ? $v : null;
    }

    /** The site's own environment: production counts only production snapshots, any other site counts test ones. */
    public static function ambiente(): string
    {
        return function_exists('wp_get_environment_type') && wp_get_environment_type()==='production' ? 'produzione' : 'prova';
    }

    /** One read of the product, its input checked against the contract first (a refused input gives INPUT_INVALID). */
    public static function esegui(string $op, mixed $input): array
    {
        $in=Prodotto::ingresso(Prodotto::SLUG.'/'.$op,$input);
        if ($in===null) { return Lettura::ingressoNonConforme($op,self::ambiente()); }
        return Lettura::leggi($op,$in,[self::class,'istantanea'],self::ambiente());
    }
}
