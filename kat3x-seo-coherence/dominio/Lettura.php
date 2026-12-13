<?php
declare(strict_types=1);
namespace Kat3x\SeoCoherence;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Reading A of contract 0.1 (decision of the Founder, D13-261): capture in the same request.
 * Only when an administrator opens a page of the site with this plugin's parameter and a valid nonce, an output buffer is
 * provided by WordPress and read at the end of the response. The page goes out unchanged; only a summary is kept in
 * the plugin's own option. For everybody else nothing is hooked and the page goes out byte for byte as before.
 * No connection is made: the page is the one PHP is already sending.
 */
final class Lettura
{
    public const PARAMETRO = 'kat3x_seo_coherence_leggi';
    public const AZIONE = 'kat3x_seo_coherence_leggi';
    public const OPZIONE = 'kat3x_seo_coherence_lettura';
    /** 0.1.1: a summary of 0.1.0 counts questions with other rules (no references by @id, no folding) and is ignored. */
    public const CONTRATTO = 'kat3x-seo-coherence.lettura/0.1.1';
    /** A page larger than this is not analysed: the check says so instead of reading half of it. */
    public const TETTO_PAGINA = 2097152;
    /** Declared ceiling of the stored summary, in bytes of JSON. */
    public const TETTO_STATO = 16384;

    private static string $richiesto = '';

    public static function aggancia(): void
    {
        add_action('template_redirect', [self::class, 'apri'], PHP_INT_MIN);
    }

    /** True only with the nonce of this action, the parameter and manage_options, in this order. */
    public static function deveLeggere(): bool
    {
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), self::AZIONE)) {
            return false;
        }
        if (!isset($_GET[self::PARAMETRO])) {
            return false;
        }
        return current_user_can('manage_options');
    }

    /** The address the administrator asked for, without this plugin's two parameters. */
    public static function indirizzo(): string
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
        $uri = remove_query_arg([self::PARAMETRO, '_wpnonce'], $uri);
        $casa = wp_parse_url(home_url('/'));
        if (!is_array($casa) || !isset($casa['scheme'], $casa['host'])) { return ''; }
        $percorso = (string) wp_parse_url($uri, PHP_URL_PATH);
        $query = (string) wp_parse_url($uri, PHP_URL_QUERY);
        return $casa['scheme'] . '://' . $casa['host'] . (isset($casa['port']) ? ':' . $casa['port'] : '')
            . ($percorso === '' ? '/' : $percorso) . ($query === '' ? '' : '?' . $query);
    }

    /** The link the panel offers for one page of this site. */
    public static function link(string $pagina): string
    {
        return wp_nonce_url(add_query_arg(self::PARAMETRO, '1', $pagina), self::AZIONE);
    }

    public static function apri(): void
    {
        if (!self::deveLeggere()) { return; }
        self::$richiesto = self::indirizzo();
        // The administrator's toolbar is not part of what a visitor receives.
        add_filter('show_admin_bar', '__return_false', PHP_INT_MAX);
        add_filter('wp_should_output_buffer_template_for_enhancement', [self::class, 'abilitaBuffer']);
        add_action('wp_finalized_template_enhancement_output_buffer', [self::class, 'raccogli']);
    }

    public static function abilitaBuffer(): bool
    {
        return true;
    }

    /** Read the finalized output without printing it or altering it. */
    public static function raccogli(string $pagina): void
    {
        remove_action('wp_finalized_template_enhancement_output_buffer', [self::class, 'raccogli']);
        remove_filter('wp_should_output_buffer_template_for_enhancement', [self::class, 'abilitaBuffer']);
        $troppo = strlen($pagina) > self::TETTO_PAGINA;
        $stato = [
            'contract' => self::CONTRATTO,
            'letto_il' => gmdate('Y-m-d\TH:i:s\Z'),
            'modo' => 'a',
            'pagina' => Analisi::taglia(self::$richiesto),
            'riassunto' => $troppo ? null : Analisi::pagina($pagina, self::$richiesto),
            'motivo' => $troppo ? 'pagina_troppo_grande' : null,
        ];
        self::salva($stato);
    }

    /** Writes the plugin's own option within the declared ceiling; a larger summary keeps only the counts. */
    public static function salva(array $stato): void
    {
        $json = (string) wp_json_encode($stato);
        if (strlen($json) > self::TETTO_STATO && is_array($stato['riassunto'] ?? null)) {
            $stato['riassunto']['canonical']['valori'] = [];
            $stato['riassunto']['jsonld']['tipi'] = [];
            $json = (string) wp_json_encode($stato);
        }
        if (strlen($json) > self::TETTO_STATO) {
            $stato['riassunto'] = null; $stato['motivo'] = 'riassunto_oltre_il_tetto';
        }
        update_option(self::OPZIONE, $stato, false);
    }

    /** The last stored reading, or null. A value of another shape is treated as absent. */
    public static function ultima(): ?array
    {
        $s = get_option(self::OPZIONE, null);
        return is_array($s) && ($s['contract'] ?? null) === self::CONTRATTO ? $s : null;
    }
}
