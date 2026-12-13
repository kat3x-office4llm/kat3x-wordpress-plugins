<?php
declare(strict_types=1);
namespace Kat3x\GuidesKnowledge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Manage guide packages from WP-CLI. Run with --user=<administrator>: every command checks manage_woocommerce.
 */
final class Cli
{
    private static function stampa(array $r): void
    {
        \WP_CLI::line((string)wp_json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
        if (in_array($r['esito']??'',['NEGATO','CONFLICT','VALIDATION_FAILED'],true)) { \WP_CLI::halt(1); }
    }
    private static function json(string $file): mixed
    {
        if (!is_file($file) || !is_readable($file) || filesize($file)>8388608) { return null; }
        return json_decode((string)file_get_contents($file),true);
    }
    /** Load a s03.guides/0.1 package. */
    public function carica(array $args): void { self::stampa(Gestione::carica(self::json((string)($args[0]??'')))); }
    /** Record the human approval. */
    public function approva(array $args, array $assoc): void { self::stampa(Gestione::approva((string)($args[0]??''),(string)($args[1]??''),(string)($assoc['ruolo']??'editor_guide'))); }
    /** Publish an approved and qualified release. */
    public function attiva(array $args): void { self::stampa(Gestione::attiva((string)($args[0]??''),(string)($args[1]??''))); }
    /** Apply a store event (release_qualified, release_promoted, release_rolled_back). */
    public function evento(array $args): void { self::stampa(Gestione::riceviEvento(self::json((string)($args[0]??'')))); }
    /** Record a changed source. */
    public function fonte(array $args): void { self::stampa(Gestione::fonteCambiata((string)($args[0]??''),(string)($args[1]??''),(string)($args[2]??''))); }
    /** Add a language to the registry: <code> <ltr|rtl> [<fallback>]. Guides in it come only from approved packages. */
    public function lingua(array $args): void { self::stampa(Lingue::aggiungi((string)($args[0]??''),(string)($args[1]??''),isset($args[2])?(string)$args[2]:null)); }
    /** Show packages, pointer and outgoing events. */
    public function stato(): void
    {
        $s=Archivio::leggi(); $out=[];
        foreach ($s['prodotti'] as $pid=>$p) {
            $rels=[]; foreach ($p['releases'] as $rel=>$r) { $rels[$rel]=['stato'=>$r['stato'],'bundle_sha256'=>$r['bundle']['bundle_sha256'],'approvazione'=>$r['approvazione']['approval_ref']??null]; }
            $out[$pid]=['puntatore'=>$p['puntatore'],'indice'=>$p['indice'],'releases'=>$rels];
        }
        \WP_CLI::line((string)wp_json_encode(['prodotti'=>$out,'eventi_in_uscita'=>count($s['uscita'])],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    }
}
