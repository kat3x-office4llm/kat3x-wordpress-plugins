<?php
declare(strict_types=1);
namespace Kat3x\LocalizationRequests;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shared vocabulary of the languages component (S13): names, the input check that reads the generated contract, and the
 * grammar of language codes. Nothing here writes to the store.
 */
final class Prodotto
{
    public const SLUG='kat3x-localization-requests';
    public const VERSIONE='0.1.0';
    /** BCP 47 subset of the registry: language, optional script, optional region (it, ko-KR, zh-Hant-TW, es-419). */
    public const BCP47='/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-[A-Z]{2}|-[0-9]{3})?$/D';
    /** WordPress locale grammar of the card (addition 4, par. 8): ja, it_IT, de_DE_formal. */
    public const WP_LOCALE='/^[a-z]{2,3}(_[A-Z]{2})?(_[a-z0-9]{2,12})?$/D';
    /** Opaque identifiers of products, guides and tenants: never a path or an address. */
    public const ID='/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D';
    public const RELEASE='/^[0-9]{1,4}\.[0-9]{1,4}\.[0-9]{1,4}$/D';
    public const SHA='/^[0-9a-f]{64}$/D';

    private static ?array $contratto=null;

    /** The generated contract (dominio/abilities.generato.php): the same array the skeleton registers from. */
    public static function contratto(): array
    {
        return self::$contratto ??= (\Kat3x\LocalizationRequests\Scheletro\Abilities::leggiContratto(dirname(__DIR__)) ?? []);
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
        } elseif ($lista && in_array('array',$tipi,true)) {
            if (isset($s['maxItems']) && count($v)>$s['maxItems']) { return false; }
            if (!empty($s['uniqueItems']) && count(array_unique(array_map('serialize',$v)))!==count($v)) { return false; }
            if (isset($s['items'])) { foreach ($v as $x) { if (!self::conforme($x,$s['items'])) { return false; } } }
        }
        return true;
    }

    /**
     * The key of an artifact as the contract names it (S1): product and release for an interface, the guide for a document.
     * Returns null when the combination does not hold (an interface needs product and release and no guide; a document needs
     * a guide and no release).
     * @return array{product_id: ?string, release: ?string, tipo: string, document_id: ?string, locale: string}|null
     */
    public static function chiave(array $in): ?array
    {
        $tipo=$in['tipo']; $p=$in['product_id'] ?? null; $r=$in['release'] ?? null; $d=$in['document_id'] ?? null;
        if ($tipo==='interfaccia' && ($p===null || $r===null || $d!==null)) { return null; }
        if ($tipo==='documento' && ($d===null || $r!==null)) { return null; }
        return ['product_id'=>$p,'release'=>$r,'tipo'=>$tipo,'document_id'=>$d,'locale'=>$in['locale']];
    }
}
