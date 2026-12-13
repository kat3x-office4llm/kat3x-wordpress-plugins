<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * localization.request 0.1.0: NOT ENABLED in this release. The study wants a reversible write of a signed-in customer with
 * the right of S08 (DF-S13-01, a waiver of D13-102 par. 4, still open); the skeleton 0.3.0 has no customer write class.
 * The ability is registered (shop administrators only, narrower than the study) and every call answers NOT_ENABLED: nothing
 * is recorded, forwarded, sent or charged, and no request table is created.
 */
final class Richiesta
{
    public const NOME=Prodotto::SLUG.'/localization-request';

    public static function invia(mixed $input=[]): array
    {
        return Busta::crea('NOT_ENABLED',null,null,['richiesta_non_abilitata'],null,null,null,'df_s13_01_non_decisa');
    }
}
