<?php
declare(strict_types=1);
namespace Kat3x\RequestsBoard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The two functions that are OFF in 0.1.0 (decision of the Senior of 15/11). Off by construction: they answer always
 * with the declared NOT_ENABLED state, never with an outcome, and they create and write nothing.
 * - requests-submit (contract C2, C3, C11): a write by the customer, which the generator of skeleton 0.3.0 cannot express
 *   (only internal writes). It is registered as the private write it is (operation requests.submit, administrators only,
 *   never public) and waits for skeleton 0.3.1. Its closed input is checked anyway (S12-C09).
 * - answer-prepare (contract C8, C10): a draft of a forum answer that needs the remote knowledge, which this plugin never
 *   connects to (no outgoing connection); it waits for a decided transport.
 */
final class Spente
{
    public const ATTESA_INVIO='skeleton-0.3.1';
    public const ATTESA_BOZZA='remote-transport';
    public const CAMPI_INVIO=['titolo','bisogno','requisiti','consenso_attribuzione','conferma_non_coperta','chiave_idempotenza','riferimento_progetto_s11'];
    public const CAMPI_BOZZA=['domanda','lingua'];

    public static function invio(mixed $input=[]): array
    {
        $input=$input??[];
        $ok=is_array($input) && ($input===[] || !array_is_list($input)) && array_diff(array_map('strval',array_keys($input)),self::CAMPI_INVIO)===[];
        return ['stato'=>$ok?'NOT_ENABLED':'INPUT_INVALID','attende'=>self::ATTESA_INVIO];
    }

    public static function bozza(mixed $input=[]): array
    {
        $input=$input??[];
        $ok=is_array($input) && ($input===[] || !array_is_list($input)) && array_diff(array_map('strval',array_keys($input)),self::CAMPI_BOZZA)===[];
        return ['stato'=>$ok?'NOT_ENABLED':'INPUT_INVALID','attende'=>self::ATTESA_BOZZA];
    }
}
