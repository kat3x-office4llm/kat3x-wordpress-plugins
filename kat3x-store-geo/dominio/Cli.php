<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Manage the index from WP-CLI. Run with --user=<administrator>: every command checks the approver permission.
 */
final class Cli
{
    private static function stampa(array $r): void
    {
        \WP_CLI::line((string)wp_json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
        if (in_array($r['esito']??'',['NEGATO','publish_failed','conflict'],true)) { \WP_CLI::halt(1); }
    }
    private static function permesso(): bool
    {
        if (Prodotto::permessoApprovatore()) { return true; }
        self::stampa(['esito'=>'NEGATO','motivo'=>'permission_denied']);
        return false;
    }
    /** Show the served version and the public state. */
    public function stato(): void { self::stampa(Letture::stato()+['impostazioni'=>Impostazioni::tutte()]); }
    /** Build the next version in preview, without publishing it. */
    public function anteprima(): void { if (self::permesso()) { self::stampa(Pubblicazione::prepara('cli')); } }
    /** Approve and publish the version in preview. */
    public function approva(): void { if (self::permesso()) { self::stampa(Pubblicazione::pubblicaStaging(['via'=>'wp-cli'])); } }
    /** Serve again an older version: wp kat3x-geo ritorna R1 */
    public function ritorna(array $args): void { if (self::permesso()) { self::stampa(Pubblicazione::ritorna((string)($args[0]??''))); } }
}
