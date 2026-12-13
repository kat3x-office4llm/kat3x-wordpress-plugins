<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\StoreCatalog\Proiezione;

/**
 * WP-CLI: wp kat3x-store-catalog <importa|promuovi|ripristina|ritira|stato>.
 * The only other way, besides the admin screen, to change the plugin's own state.
 */
final class Comando
{
    private static function stampa(array $result): void
    {
        \WP_CLI::line((string) wp_json_encode($result, JSON_UNESCAPED_SLASHES));
        if (($result['esito'] ?? '') === 'RIFIUTATA') { \WP_CLI::halt(1); }
    }

    private static function leggiFile(string $path): string
    {
        $data = is_readable($path) ? file_get_contents($path) : false;
        if (!is_string($data)) { \WP_CLI::error('file_illeggibile'); }
        return (string) $data;
    }

    /**
     * Receive a release file (release_candidate_received). It is never published by itself.
     *
     * <manifest>
     * : Release file written by catalogo_manifest.py.
     *
     * [--contenuti=<file>]
     * : Texts and facts (s04.contenuti/0.1).
     */
    public function importa(array $args, array $assoc): void
    {
        $raw = self::leggiFile((string) $args[0]);
        $sha = hash('sha256', $raw);
        $side = is_readable($args[0] . '.sha256') ? trim((string) strtok((string) file_get_contents($args[0] . '.sha256'), ' ')) : $sha;
        $contenuti = isset($assoc['contenuti']) ? self::leggiFile((string) $assoc['contenuti']) : '';
        self::stampa(Proiezione::importa($raw, $side, $contenuti));
    }

    /** Publish the approved, qualified and coherent releases. */
    public function promuovi(array $args, array $assoc): void { self::stampa(Proiezione::promuovi()); }

    /** Go back to the previous coherent revision when the current one is not coherent. */
    public function ripristina(array $args, array $assoc): void { self::stampa(Proiezione::ripristina()); }

    /**
     * Withdraw one plugin from the catalog.
     *
     * <product_id>
     * : Plugin identifier.
     */
    public function ritira(array $args, array $assoc): void { self::stampa(Proiezione::ritira((string) $args[0])); }

    /**
     * Load a language package (s04.lingua/0.1) checked by its sha256; no code change.
     *
     * <package>
     * : Language package file.
     */
    public function lingua(array $args, array $assoc): void
    {
        $raw = self::leggiFile((string) $args[0]);
        $side = is_readable($args[0] . '.sha256') ? trim((string) strtok((string) file_get_contents($args[0] . '.sha256'), ' ')) : hash('sha256', $raw);
        self::stampa(Proiezione::caricaLingua($raw, $side));
    }

    /** Show revision and plugins in the catalog. */
    public function stato(array $args, array $assoc): void
    {
        $p = Proiezione::leggi();
        $rows = [];
        foreach ($p['corrente'] as $pid => $v) { $rows[] = ['product_id' => (string) $pid, 'release' => $v['release']]; }
        self::stampa(['esito' => 'STATO', 'revisione' => $p['revisione'], 'prodotti' => $rows, 'ritirati' => $p['ritirati']]);
    }
}
