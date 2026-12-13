<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Own state of the plugin, declared in readme.txt and removed on uninstall:
 * tables {prefix}kat3x_lub_diritti and {prefix}kat3x_lub_registro, options
 * kat3x_lub_schema and kat3x_lub_release, the daily event kat3x_lub_scadenze.
 */
final class Registro
{
    public const OPZIONE_SCHEMA = 'kat3x_lub_schema';
    public const OPZIONE_RELEASE = 'kat3x_lub_release';
    public const EVENTO_CRON = 'kat3x_lub_scadenze';
    public const VERSIONE_SCHEMA = '1';

    public static function tabella(string $nome): string
    {
        global $wpdb;
        return $wpdb->prefix . 'kat3x_lub_' . $nome;
    }

    public static function installa(): void
    {
        global $wpdb;
        $c = $wpdb->get_charset_collate();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Own tables of this plugin; identifiers come from the WordPress prefix only.
        $wpdb->query($wpdb->prepare('CREATE TABLE IF NOT EXISTS %i (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tipo VARCHAR(20) NOT NULL,
            rif VARCHAR(191) NOT NULL,
            ordine BIGINT UNSIGNED NOT NULL DEFAULT 0,
            riga BIGINT UNSIGNED NOT NULL DEFAULT 0,
            prodotto BIGINT UNSIGNED NOT NULL DEFAULT 0,
            utente BIGINT UNSIGNED NOT NULL DEFAULT 0,
            progetto VARCHAR(100) NULL,
            revisione VARCHAR(100) NULL,
            offerta VARCHAR(100) NULL,
            siti TEXT NULL,
            stato VARCHAR(20) NOT NULL,
            concesso_il BIGINT NOT NULL DEFAULT 0,
            scade_il BIGINT NOT NULL DEFAULT 0,
            revocato_il BIGINT NULL,
            scaricati INT NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY tipo_rif (tipo, rif),
            KEY utente_prodotto (utente, prodotto)
        ) ' . $c, self::tabella('diritti')));
        $wpdb->query($wpdb->prepare('CREATE TABLE IF NOT EXISTS %i (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            chiave VARCHAR(191) NOT NULL,
            evento VARCHAR(64) NOT NULL,
            istante BIGINT NOT NULL,
            dati LONGTEXT NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY chiave (chiave)
        ) ' . $c, self::tabella('registro')));
        // phpcs:enable
        update_option(self::OPZIONE_SCHEMA, self::VERSIONE_SCHEMA, false);
    }

    public static function pronto(): void
    {
        if (get_option(self::OPZIONE_SCHEMA) !== self::VERSIONE_SCHEMA) { self::installa(); }
    }

    public static function disinstalla(): void
    {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall removes the own tables declared in readme.txt.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', self::tabella('diritti')));
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', self::tabella('registro')));
        // phpcs:enable
        delete_option(self::OPZIONE_SCHEMA);
        delete_option(self::OPZIONE_RELEASE);
        wp_clear_scheduled_hook(self::EVENTO_CRON);
    }

    /** Idempotent event record: false when the same key was already recorded. */
    public function evento(string $chiave, string $nome, int $istante, array $corpo): bool
    {
        global $wpdb;
        $busta = ['event_id' => wp_generate_uuid4(), 'event_name' => $nome, 'event_version' => '0.1',
            'occurred_at' => gmdate('Y-m-d\TH:i:s\Z', $istante), 'producer' => 'S08',
            'ambiente' => function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production',
            'product_ref' => isset($corpo['product_ref']) ? (string) $corpo['product_ref'] : null,
            'release' => isset($corpo['release']) ? (string) $corpo['release'] : null,
            'consent_state' => 'non_applicabile', 'correlazione_opaca' => substr(hash('sha256', $chiave), 0, 16), 'copertura' => 'locale'];
        if (str_starts_with($nome, 'interno_')) { $busta = null; }
        unset($corpo['product_ref'], $corpo['release']);
        $corpo['idempotency_key'] = substr(hash('sha256', $chiave), 0, 32);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own event log, unique key gives idempotency.
        $n = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (chiave, evento, istante, dati) VALUES (%s, %s, %d, %s)',
            self::tabella('registro'), $chiave, $nome, $istante, (string) wp_json_encode(['busta' => $busta, 'corpo' => $corpo])));
        return $n === 1;
    }

    public function eventi(?string $nome = null): array
    {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own event log.
        $rows = $nome === null
            ? $wpdb->get_results($wpdb->prepare('SELECT chiave, evento, istante, dati FROM %i ORDER BY id', self::tabella('registro')), ARRAY_A)
            : $wpdb->get_results($wpdb->prepare('SELECT chiave, evento, istante, dati FROM %i WHERE evento = %s ORDER BY id', self::tabella('registro'), $nome), ARRAY_A);
        // phpcs:enable
        return is_array($rows) ? $rows : [];
    }

    /** Insert a right once: the unique key (tipo, rif) makes a second insert a no-op. */
    public function inserisci(array $d): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table; unique key gives one grant per line.
        $n = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (tipo, rif, ordine, riga, prodotto, utente, progetto, revisione, offerta, siti, stato, concesso_il, scade_il, scaricati) VALUES (%s, %s, %d, %d, %d, %d, %s, %s, %s, %s, %s, %d, %d, 0)',
            self::tabella('diritti'), $d['tipo'], $d['rif'], $d['ordine'] ?? 0, $d['riga'] ?? 0, $d['prodotto'] ?? 0, $d['utente'] ?? 0,
            (string) ($d['progetto'] ?? ''), (string) ($d['revisione'] ?? ''), (string) ($d['offerta'] ?? ''), (string) wp_json_encode($d['siti'] ?? []),
            'attivo', $d['concesso_il'], $d['scade_il']));
        return $n === 1;
    }

    public function diritto(string $tipo, string $rif): ?array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
        $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE tipo = %s AND rif = %s', self::tabella('diritti'), $tipo, $rif), ARRAY_A);
        return is_array($r) ? $r : null;
    }

    public function di_utente(int $utente, int $prodotto): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table; the owner filter is part of the query.
        $r = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE utente = %d AND prodotto = %d ORDER BY id', self::tabella('diritti'), $utente, $prodotto), ARRAY_A);
        return is_array($r) ? $r : [];
    }

    public function attivi(): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
        $r = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE stato = %s ORDER BY id', self::tabella('diritti'), 'attivo'), ARRAY_A);
        return is_array($r) ? $r : [];
    }

    public function cambia(int $id, string $stato, int $istante, ?int $scaricati = null): void
    {
        global $wpdb;
        $dati = ['stato' => $stato];
        if ($stato === 'revocato') { $dati['revocato_il'] = $istante; }
        if ($scaricati !== null) { $dati['scaricati'] = $scaricati; }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
        $wpdb->update(self::tabella('diritti'), $dati, ['id' => $id]);
    }

    public function conta(string $tipo, string $rif): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE tipo = %s AND rif = %s', self::tabella('diritti'), $tipo, $rif));
    }
}
