<?php
declare(strict_types=1);
namespace Kat3x\ViewStatistics;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shared vocabulary of the statistics component (S07): names, the generated contract and a small checker for the words
 * the contract uses. Nothing here writes to the store.
 */
final class Prodotto
{
    public const SLUG='kat3x-view-statistics';
    public const VERSIONE='0.1.0';

    private static ?array $contratto=null;

    /** The generated contract (dominio/abilities.generato.php): the same array the skeleton registers from. */
    public static function contratto(): array
    {
        return self::$contratto ??= (\Kat3x\ViewStatistics\Scheletro\Abilities::leggiContratto(dirname(__DIR__)) ?? []);
    }

    /** The input schema of one ability of the contract, or null when the name is not in it. */
    public static function schemaIngresso(string $name): ?array
    {
        foreach ((array) (self::contratto()['abilities'] ?? []) as $v) {
            if (is_array($v) && ($v['name'] ?? null)===$name) { return $v['input_schema']; }
        }
        return null;
    }

    /**
     * The input of an ability checked against ITS input schema in the contract (no copy of the schema here).
     * Returns the input as an array, or null when it does not fit. A missing input is the empty object.
     */
    public static function ingresso(string $name, mixed $input): ?array
    {
        $schema=self::schemaIngresso($name);
        $input=$input ?? [];
        if ($schema===null || !is_array($input) || ($input!==[] && array_is_list($input))) { return null; }
        return self::conforme($input,$schema) ? $input : null;
    }

    /** A small validator for the words the contract uses: type, enum, pattern, lengths, bounds, properties, required, items. */
    public static function conforme(mixed $v, array $s): bool
    {
        $tipi=(array) ($s['type'] ?? []);
        $oggetto=is_array($v) && ($v===[] || !array_is_list($v));
        $lista=is_array($v) && array_is_list($v);
        $ok=$tipi===[]
            || (in_array('null',$tipi,true) && $v===null)
            || (in_array('string',$tipi,true) && is_string($v))
            || (in_array('boolean',$tipi,true) && is_bool($v))
            || (in_array('integer',$tipi,true) && is_int($v))
            || (in_array('object',$tipi,true) && $oggetto)
            || (in_array('array',$tipi,true) && $lista);
        if (!$ok) { return false; }
        if ($v===null) { return true; }
        if (isset($s['enum']) && !in_array($v,$s['enum'],true)) { return false; }
        if (is_int($v) && ((isset($s['minimum']) && $v<$s['minimum']) || (isset($s['maximum']) && $v>$s['maximum']))) { return false; }
        if (is_string($v)) {
            $n=strlen($v);
            if ((isset($s['maxLength']) && $n>$s['maxLength']) || (isset($s['minLength']) && $n<$s['minLength'])) { return false; }
            if (isset($s['pattern']) && preg_match('~'.$s['pattern'].'~D',$v)!==1) { return false; }
        }
        if ($oggetto && in_array('object',$tipi,true)) {
            $props=(array) ($s['properties'] ?? []);
            if (($s['additionalProperties'] ?? true)===false && array_diff(array_map('strval',array_keys($v)),array_keys($props))!==[]) { return false; }
            if (array_diff((array) ($s['required'] ?? []),array_map('strval',array_keys($v)))!==[]) { return false; }
            foreach ($v as $k=>$x) {
                if (isset($props[$k]) && !self::conforme($x,$props[$k])) { return false; }
            }
        } elseif ($lista && in_array('array',$tipi,true)) {
            if (isset($s['maxItems']) && count($v)>$s['maxItems']) { return false; }
            if (($s['uniqueItems'] ?? false)===true && count(array_unique(array_map('serialize',$v)))!==count($v)) { return false; }
            if (isset($s['items'])) { foreach ($v as $x) { if (!self::conforme($x,$s['items'])) { return false; } } }
        }
        return true;
    }
}
