<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The rights engine seen by the plugin. 0.1 ships one adapter, WooCommerce core
 * (MotoreWooCommerce). Another engine plugs in here without touching the reads.
 */
interface MotoreDiritti
{
    /** Whether the authoritative source answers now. */
    public function disponibile(): bool;

    /**
     * Normalized order read live from the source, or null if it does not exist.
     * ['id'=>int,'utente'=>int,'pagato'=>bool,'stato'=>string,'pagato_il'=>?int,
     *  'righe'=>[['riga'=>int,'prodotto'=>int,'scaricabile'=>bool,'rimborsata'=>bool,
     *             'progetto'=>?string,'revisione'=>?string,'offerta'=>?string]]]
     */
    public function ordine(int $ordine): ?array;

    /** Make sure the download permissions of one line exist and expire at $scade_il. Returns how many. */
    public function concedi(int $ordine, int $riga, int $scade_il): int;

    /** Remove the download permissions of one line. Returns how many downloads were already done. */
    public function revoca(int $ordine, int $riga): int;

    /** Download permissions of one line: [['download'=>string,'scaricati'=>int,'scade_il'=>?int]]. */
    public function permessi(int $ordine, int $riga): array;

    /** Files of a product: [['download'=>string,'nome'=>string,'sha256'=>?string]]; bytes measured now. */
    public function file(int $prodotto): array;

    /** Plugin slug sold by a product, or null. */
    public function slug(int $prodotto): ?string;
}
