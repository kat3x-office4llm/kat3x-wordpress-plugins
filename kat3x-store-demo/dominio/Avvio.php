<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The start check of a demo (capability demo.start.allowed of the S10 registry). It is NOT published in 0.1 and is denied
 * to everybody until the Founder decides D-S10-01 (S10-C38). Off by construction: it answers always with the declared
 * NOT_ENABLED state, never with a decision. It creates nothing and writes nothing.
 */
final class Avvio
{
    public static function risposta(): array
    {
        return ['stato'=>'NOT_ENABLED','decisione_attesa'=>Prodotto::DECISIONE_AVVIO];
    }
}
