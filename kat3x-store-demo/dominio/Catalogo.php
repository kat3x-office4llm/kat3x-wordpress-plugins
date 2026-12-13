<?php
declare(strict_types=1);
namespace Kat3x\StoreDemo;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The demo catalogue (S10 contract par. 1, 2 and 6). It reads three declared inputs and never another plugin:
 * the catalogue entries, the release manifests (product, release, sha of the release ZIP) and the published snapshots.
 * An entry enters the list only with the ZIP of its release manifest (never the -banco twin) and with an oracle;
 * otherwise it is listed among the refused ones with a closed reason. Nothing is written anywhere.
 */
final class Catalogo
{
    public const FILTRO_CATALOGO='kat3x_store_demo_catalogo';
    public const FILTRO_MANIFESTI='kat3x_store_demo_manifesti';
    public const CHIAVI=['demo_ref','prodotto','release','zip_sha256','compiti','oracolo_sha256','fixture_sha256','lingue'];
    public const MOTIVI=['forma_invalida','doppione','manifesto_assente','zip_non_di_release','oracolo_assente'];

    /**
     * @param list<mixed> $voci catalogue entries as given by the declared input
     * @param list<mixed> $manifesti release manifests as given by the declared input
     * @return array{ammesse: list<array>, scartate: list<array{demo_ref: ?string, esito: string, motivo: string}>}
     */
    public static function valida(array $voci, array $manifesti): array
    {
        $zip=[];
        foreach ($manifesti as $m) {
            if (is_array($m) && is_string($m['prodotto']??null) && is_string($m['release']??null) && is_string($m['zip_sha256']??null)
                && preg_match(Prodotto::SHA,$m['zip_sha256'])===1) {
                $zip[$m['prodotto'].'@'.$m['release']]=$m['zip_sha256'];
            }
        }
        $ammesse=[]; $scartate=[]; $visti=[];
        foreach ($voci as $v) {
            $ref=is_array($v) && is_string($v['demo_ref']??null) && preg_match(Prodotto::DEMO_REF,$v['demo_ref'])===1 ? $v['demo_ref'] : null;
            $motivo=self::forma($v) ? null : 'forma_invalida';
            if ($motivo===null && isset($visti[$ref])) { $motivo='doppione'; }
            if ($motivo===null) {
                $atteso=$zip[$v['prodotto'].'@'.$v['release']]??null;
                if ($atteso===null) { $motivo='manifesto_assente'; }
                elseif (!hash_equals($atteso,$v['zip_sha256'])) { $motivo='zip_non_di_release'; }
                elseif ($v['oracolo_sha256']===null) { $motivo='oracolo_assente'; }
            }
            if ($motivo!==null) { $scartate[]=['demo_ref'=>$ref,'esito'=>'NON_PUBBLICABILE','motivo'=>$motivo]; continue; }
            $visti[$ref]=true;
            $ammesse[]=$v;
        }
        return ['ammesse'=>$ammesse,'scartate'=>$scartate];
    }

    private static function forma(mixed $v): bool
    {
        if (!is_array($v) || array_is_list($v)) { return false; }
        $chiavi=array_map('strval',array_keys($v)); $attese=self::CHIAVI; sort($chiavi); sort($attese);
        if ($chiavi!==$attese) { return false; }
        $lista=static fn(mixed $l, string $rx, int $max): bool=>is_array($l) && array_is_list($l) && $l!==[] && count($l)<=$max
            && count(array_unique(array_map('strval',$l)))===count($l)
            && array_filter($l,static fn($x)=>!is_string($x) || preg_match($rx,$x)!==1)===[];
        return is_string($v['demo_ref']) && preg_match(Prodotto::DEMO_REF,$v['demo_ref'])===1
            && is_string($v['prodotto']) && preg_match(Prodotto::SLUG_PRODOTTO,$v['prodotto'])===1
            && is_string($v['release']) && preg_match(Prodotto::RELEASE,$v['release'])===1
            && is_string($v['zip_sha256']) && preg_match(Prodotto::SHA,$v['zip_sha256'])===1
            && ($v['oracolo_sha256']===null || (is_string($v['oracolo_sha256']) && preg_match(Prodotto::SHA,$v['oracolo_sha256'])===1))
            && $lista($v['compiti'],Prodotto::COMPITO,12) && $lista($v['fixture_sha256'],Prodotto::SHA,12)
            && $lista($v['lingue'],'/^(?:it|en|de|fr|es)$/D',5);
    }

    /** The reading of the catalogue through the declared inputs; an absent input is the declared empty catalogue. */
    public static function leggi(): array
    {
        return self::valida(Prodotto::ingresso(self::FILTRO_CATALOGO),Prodotto::ingresso(self::FILTRO_MANIFESTI));
    }
}
