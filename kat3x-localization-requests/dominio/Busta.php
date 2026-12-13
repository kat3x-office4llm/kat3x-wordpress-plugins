<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The common envelope of every answer of the component (contract S2, form of S03): schema s13.response/0.1. Every field is
 * always present; what is not known is null, never guessed. Only codes travel: no free text of a neighbour reaches an answer.
 */
final class Busta
{
    public const SCHEMA='s13.response/0.1';
    public const VERSIONE='0.1.0';

    /**
     * @param list<string> $limits
     */
    public static function crea(string $status, ?string $richiesta, ?string $servita, array $limits, ?string $artifact,
        ?string $registry, ?array $data, ?string $reason): array
    {
        return ['schema'=>self::SCHEMA,'capability_version'=>self::VERSIONE,'status'=>$status,'lang_requested'=>$richiesta,
            'lang_served'=>$servita,'limits'=>array_values(array_unique($limits)),'artifact_sha256'=>$artifact,
            'registry_sha256'=>$registry,'observed_at'=>gmdate('Y-m-d\TH:i:s\Z'),'data'=>$data,'reason_code'=>$reason];
    }

    /** A refused input: the rejected fields are never echoed. */
    public static function invalida(?array $data=null): array
    {
        return self::crea('VALIDATION_FAILED',null,null,[],null,null,$data,'ingresso_non_valido');
    }
}
