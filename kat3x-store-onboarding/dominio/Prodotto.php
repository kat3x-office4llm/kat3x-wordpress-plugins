<?php
declare(strict_types=1);
namespace Kat3x\StoreOnboarding;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shared vocabulary of the onboarding component (S05): names, languages, the input check that reads the generated
 * contract, and the change of language for the texts. Nothing here writes to the store.
 */
final class Prodotto
{
    public const SLUG='kat3x-store-onboarding';
    public const VERSIONE='0.1.0';
    /** Request language => WordPress locale. Technical identifiers are never translated. */
    public const LINGUE=['it'=>'it_IT','en'=>'en_US','de'=>'de_DE','fr'=>'fr_FR','es'=>'es_ES'];

    private static ?array $contratto=null;

    /** The generated contract (dominio/abilities.generato.php): the same array the skeleton registers from. */
    public static function contratto(): array
    {
        return self::$contratto ??= (\Kat3x\StoreOnboarding\Scheletro\Abilities::leggiContratto(dirname(__DIR__)) ?? []);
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

    /** A small validator for the words the contract uses: type, enum, pattern, lengths, properties, required, items. */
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
        if (isset($s['enum']) && !in_array($v,$s['enum'],true)) { return false; }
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
        } elseif ($lista && in_array('array',$tipi,true) && isset($s['items'])) {
            foreach ($v as $x) { if (!self::conforme($x,$s['items'])) { return false; } }
        }
        return true;
    }

    /**
     * Runs $fn with the texts in $lingua and tells whether the product's texts were really translated. English is always
     * itself; for another language the texts count as translated only if they differ from the English ones (no language
     * pack installed: the texts stay English and the answer says so).
     * @return array{0: mixed, 1: bool}
     */
    public static function inLingua(string $lingua, callable $fn): array
    {
        $inglese=$fn();
        if ($lingua==='en' || !function_exists('switch_to_locale')) { return [$inglese,$lingua==='en']; }
        $cambiata=switch_to_locale(self::LINGUE[$lingua]);
        try { $tradotto=$fn(); }
        finally { if ($cambiata && function_exists('restore_previous_locale')) { restore_previous_locale(); } }
        return [$tradotto,$tradotto!==$inglese];
    }

    /** A random uuid4 without the store: the check reference is a correlation, not a secret. */
    public static function uuid(): string
    {
        if (function_exists('wp_generate_uuid4')) { return wp_generate_uuid4(); }
        $b=random_bytes(16); $b[6]=chr((ord($b[6]) & 15) | 64); $b[8]=chr((ord($b[8]) & 63) | 128);
        $h=bin2hex($b);
        return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);
    }
}
