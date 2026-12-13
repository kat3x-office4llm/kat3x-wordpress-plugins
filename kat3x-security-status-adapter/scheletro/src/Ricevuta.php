<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Ricevuta
{
    private const NONCE = '^[0-9a-f]{32}$';

    public static function uuid(): string
    {
        $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 15) | 64); $b[8] = chr((ord($b[8]) & 63) | 128);
        $h = bin2hex($b);
        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-' . substr($h, 12, 4) . '-' . substr($h, 16, 4) . '-' . substr($h, 20);
    }

    public static function richiesta(string $emittente = 'plugin-locale'): array
    {
        if (!in_array($emittente, ['plugin-locale', 'kernel'], true)) { throw new \InvalidArgumentException('request_invalid'); }
        return ['request_id' => bin2hex(random_bytes(16)), 'nonce' => bin2hex(random_bytes(16)), 'issued_at' => gmdate('Y-m-d\TH:i:s\Z'), 'issued_by' => $emittente];
    }

    public static function schemaRichiesta(bool $soloKernel = false): array
    {
        return ['type'=>'object','additionalProperties'=>false,
            'required'=>['request_id','nonce','issued_at','issued_by'], 'properties'=>[
                'request_id'=>['type'=>'string','pattern'=>self::NONCE],
                'nonce'=>['type'=>'string','pattern'=>self::NONCE],
                'issued_at'=>['type'=>'string','pattern'=>'^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$'],
                'issued_by'=>['type'=>'string','enum'=>$soloKernel ? ['kernel'] : ['kernel','plugin-locale']]]];
    }

    /** Closed recursive schemas supplied by the domain. Errors never contain input. */
    public static function schema(mixed $value, array $schema): void
    {
        $types = (array) ($schema['type'] ?? []);
        $object = is_array($value) && ($value === [] || !array_is_list($value));
        $valid = (in_array('null',$types,true) && $value === null)
            || (in_array('string',$types,true) && is_string($value))
            || (in_array('integer',$types,true) && is_int($value))
            || (in_array('boolean',$types,true) && is_bool($value))
            || (in_array('object',$types,true) && $object)
            || (in_array('array',$types,true) && is_array($value) && array_is_list($value));
        if (!$valid || (isset($schema['enum']) && !in_array($value,$schema['enum'],true))) { throw new \InvalidArgumentException('input_invalid'); }
        if (is_string($value)) {
            if ((isset($schema['maxLength']) && strlen($value)>$schema['maxLength'])
                || (isset($schema['pattern']) && preg_match('~'.$schema['pattern'].'~D',$value)!==1)) { throw new \InvalidArgumentException('input_invalid'); }
        }
        if (is_int($value) && isset($schema['minimum']) && $value<$schema['minimum']) { throw new \InvalidArgumentException('input_invalid'); }
        if ($object && in_array('object',$types,true)) {
            $properties = $schema['properties'] ?? [];
            if (($schema['additionalProperties'] ?? null)!==false || array_diff(array_keys($value),array_keys($properties))
                || array_diff($schema['required'] ?? [],array_keys($value))) { throw new \InvalidArgumentException('input_invalid'); }
            foreach ($value as $key=>$child) { self::schema($child,$properties[$key]); }
        } elseif (is_array($value)) {
            if (!isset($schema['items'])) { throw new \InvalidArgumentException('input_invalid'); }
            foreach ($value as $child) { self::schema($child,$schema['items']); }
        }
    }

    public static function validaRichiesta(mixed $request): array
    {
        if (!is_array($request) || count($request) !== 4 || !isset($request['request_id'], $request['nonce'], $request['issued_at'], $request['issued_by'])) { throw new \InvalidArgumentException('receipt_invalid'); }
        foreach (['request_id', 'nonce', 'issued_at', 'issued_by'] as $field) {
            if (!is_string($request[$field])) { throw new \InvalidArgumentException('receipt_invalid'); }
        }
        if (preg_match('/'.self::NONCE.'/D', $request['nonce']) !== 1
            || preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D', $request['issued_at']) !== 1
            || preg_match('/'.self::NONCE.'/D', $request['request_id']) !== 1
            || !in_array($request['issued_by'], ['kernel', 'plugin-locale'], true)) { throw new \InvalidArgumentException('receipt_invalid'); }
        $issuedAt = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $request['issued_at'], new \DateTimeZone('UTC'));
        if ($issuedAt === false || !checkdate((int) substr($request['issued_at'], 5, 2), (int) substr($request['issued_at'], 8, 2), (int) substr($request['issued_at'], 0, 4))
            || $issuedAt->format('Y-m-d\TH:i:s\Z') !== $request['issued_at']) { throw new \InvalidArgumentException('receipt_invalid'); }
        return $request;
    }

    public static function crea(array $dati, array $compat, array $fatti = [], ?array $schema = null): array
    {
        $required = ['contract', 'phase', 'request', 'producer', 'platform', 'source_file', 'scope', 'observations', 'result', 'calculation', 'privacy'];
        $keys = array_keys($dati); sort($keys); $sorted = $required; sort($sorted);
        if ($keys !== $sorted || !is_string($dati['contract']) || !in_array($dati['phase'], ['prima', 'dopo'], true)) { throw new \InvalidArgumentException('receipt_invalid'); }
        if (!is_array($dati['producer'] ?? null) || !is_array($dati['producer']['plugin'] ?? null)
            || !array_key_exists('build_digest', $dati['producer']['plugin']) || array_key_exists('build_sha256', $dati['producer']['plugin'])) { throw new \InvalidArgumentException('receipt_invalid'); }
        $request = self::validaRichiesta($dati['request']);
        if ($schema !== null) { self::schema($dati,$schema); }
        Canonico::codifica($dati);
        foreach ($dati['result']['findings'] ?? [] as $finding) {
            foreach (['expected', 'observed'] as $field) {
                if (array_key_exists($field, $finding) && $finding[$field] !== null && !is_string($finding[$field])) { throw new \InvalidArgumentException('receipt_value_invalid'); }
            }
        }
        $state = Stato::calcola($dati['observations'], $fatti, $dati, $compat);
        $output = ['contract' => $dati['contract'], 'receipt_id' => self::uuid(), 'phase' => $dati['phase'],
            'request' => $request, 'producer' => $dati['producer'], 'platform' => $dati['platform'],
            'source_file' => $dati['source_file'], 'scope' => $dati['scope']];
        $fields = ['source', 'independent_of', 'read_at', 'pages_expected', 'pages_read', 'records_seen', 'records_unique', 'duplicates_dropped', 'http_status', 'errors', 'watermark', 'cache_hint'];
        $output['observations'] = [];
        foreach ($dati['observations'] as $obs) {
            $public = [];
            foreach ($fields as $field) {
                if (!array_key_exists($field, $obs)) { throw new \InvalidArgumentException('receipt_observation_invalid'); }
                $public[$field] = $obs[$field];
            }
            $output['observations'][] = $public;
        }
        $output['result'] = $dati['result'];
        $output += $state;
        $output['calculation'] = $dati['calculation'];
        $output['privacy'] = ['export_schema' => $dati['privacy']['export_schema']];
        $output['signature'] = null;
        Canonico::codifica($output);
        return $output;
    }
}
