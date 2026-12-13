<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The plugin's own state. Nothing of the store is written.
 * - kat3x_store_geo_stato: revisions metadata, staging, receipts, events, URL history (autoload off);
 * - kat3x_store_geo_rev_R<n>: the bytes of each revision, written once (autoload off);
 * - kat3x_store_geo_servita: the pointer to the served revision, changed only by a conditional update.
 * Everything is removed when the plugin is uninstalled.
 */
final class Archivio
{
    public const OPZIONE='kat3x_store_geo_stato';
    public const PUNTATORE='kat3x_store_geo_servita';
    public const PREFISSO_BYTE='kat3x_store_geo_rev_';
    public const USCITA_MAX=200;
    public const RICEVUTE_MAX=100;

    public static function vuoto(): array
    {
        return ['contatore'=>0,'revisioni'=>[],'staging'=>null,'ultimo_tentativo'=>null,'eventi_ricevuti'=>[],
            'approvazioni'=>[],'ricevute'=>[],'uscita'=>[],'storico_url'=>[]];
    }

    public static function leggi(): array
    {
        wp_cache_delete(self::OPZIONE,'options');
        $value=get_option(self::OPZIONE,null);
        return is_array($value)?$value+self::vuoto():self::vuoto();
    }

    public static function salva(array $state): void
    {
        if (count($state['uscita'])>self::USCITA_MAX) { $state['uscita']=array_slice($state['uscita'],-self::USCITA_MAX); }
        if (count($state['ricevute'])>self::RICEVUTE_MAX) { $state['ricevute']=array_slice($state['ricevute'],-self::RICEVUTE_MAX); }
        if (get_option(self::OPZIONE,null)===null) { add_option(self::OPZIONE,$state,'',false); return; }
        update_option(self::OPZIONE,$state,false);
    }

    /** The served revision label, read from the database (never from a cache of this request). */
    public static function servita(): string
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The pointer must be read from the database to compare it with the expected revision.
        $value=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",self::PUNTATORE));
        return is_string($value) && preg_match(Prodotto::REVISIONE,$value)===1?$value:'';
    }

    /**
     * Moves the pointer from $attesa to $nuova only if it still points to $attesa.
     * One UPDATE with the expected value in the WHERE clause: two publications cannot both win.
     */
    public static function commuta(string $attesa, string $nuova): bool
    {
        global $wpdb;
        if (preg_match(Prodotto::REVISIONE,$nuova)!==1 || ($attesa!=='' && preg_match(Prodotto::REVISIONE,$attesa)!==1)) { return false; }
        if (get_option(self::PUNTATORE,null)===null) { add_option(self::PUNTATORE,'','',false); }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Conditional update: the switch happens only if the served revision is still the expected one.
        $changed=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",$nuova,self::PUNTATORE,$attesa));
        wp_cache_delete(self::PUNTATORE,'options');
        wp_cache_delete('notoptions','options');
        wp_cache_delete('alloptions','options');
        return $changed===1;
    }

    public static function scriviByte(string $revisione, string $bytes): bool
    {
        if (preg_match(Prodotto::REVISIONE,$revisione)!==1 || get_option(self::PREFISSO_BYTE.$revisione,null)!==null) { return false; }
        return add_option(self::PREFISSO_BYTE.$revisione,base64_encode($bytes),'',false);
    }

    public static function byte(string $revisione): ?string
    {
        if (preg_match(Prodotto::REVISIONE,$revisione)!==1) { return null; }
        wp_cache_delete(self::PREFISSO_BYTE.$revisione,'options');
        $value=get_option(self::PREFISSO_BYTE.$revisione,null);
        if (!is_string($value)) { return null; }
        $bytes=base64_decode($value,true);
        return $bytes===false?null:$bytes;
    }

    public static function eliminaByte(string $revisione): void
    {
        if (preg_match(Prodotto::REVISIONE,$revisione)===1) { delete_option(self::PREFISSO_BYTE.$revisione); }
    }

    /** Removes every option of the plugin. */
    public static function elimina(): void
    {
        $state=self::leggi();
        foreach (array_keys($state['revisioni']) as $rev) { self::eliminaByte((string)$rev); }
        for ($i=1; $i<=(int)$state['contatore']; $i++) { self::eliminaByte('R'.$i); }
        delete_option(self::OPZIONE);
        delete_option(self::PUNTATORE);
    }
}
