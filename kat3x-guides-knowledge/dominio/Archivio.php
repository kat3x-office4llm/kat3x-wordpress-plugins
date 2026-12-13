<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The plugin's own state, one option with autoload off. Changed only through Gestione. */
final class Archivio
{
    public const OPZIONE='kat3x_guides_knowledge_stato';
    public const USCITA_MAX=200;

    public static function vuoto(): array
    {
        return ['prodotti'=>[],'eventi_ricevuti'=>[],'qualifiche'=>[],'fonti_cambiate'=>[],'uscita'=>[]];
    }
    public static function leggi(): array
    {
        $value=get_option(self::OPZIONE,null);
        return is_array($value)?$value+self::vuoto():self::vuoto();
    }
    public static function salva(array $state): void
    {
        if (get_option(self::OPZIONE,null)===null) { add_option(self::OPZIONE,$state,'',false); return; }
        update_option(self::OPZIONE,$state,false);
    }
    public static function elimina(): void { delete_option(self::OPZIONE); }
}
