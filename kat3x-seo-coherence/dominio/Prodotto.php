<?php
declare(strict_types=1);
namespace Kat3x\SeoCoherence;
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/Analisi.php';
require_once __DIR__ . '/Lettura.php';

/**
 * The Kat3x SEO Coherence report: five checks of contract 0.1 (LS-16, LS-18, LS-01 with LS-02, LS-05 with LS-04,
 * LS-08), for the administrator only. It reads; it writes only its own option (Lettura::OPZIONE). Every check that could
 * not read its source says "not seen" with the reason, never a pass. No SEO plugin is recognised by name in this release:
 * the report says what the page really prints, whoever prints it.
 */
final class Prodotto
{
    public const CONTRATTO = 'kat3x-seo-coherence.report/0.1';
    public const STORE_GEO = 'kat3x-store-geo/geo-publication-status';

    public static function permesso(): bool
    {
        return current_user_can('manage_options');
    }

    /** The entry of dominio/abilities.generato.php (written by the builder from dominio/abilities.json) for one ability. */
    public static function voce(string $nome): array
    {
        static $contratto = null;
        if ($contratto === null) { $contratto = \Kat3x\SeoCoherence\Scheletro\Abilities::leggiContratto(dirname(__DIR__)) ?? []; }
        foreach (($contratto['abilities'] ?? []) as $v) {
            if (is_array($v) && ($v['name'] ?? null) === $nome) { return $v; }
        }
        return ['title' => static fn(): string => $nome, 'description' => static fn(): string => $nome,
            'input_schema' => ['type' => 'object', 'additionalProperties' => false], 'output_schema' => ['type' => 'object']];
    }

    /** Entry point of the two abilities registered by the main file. */
    public static function leggi(string $nome, mixed $input = null): array|\WP_Error
    {
        if (!self::permesso()) { return new \WP_Error('permission_denied', __('You do not have permission to read this report.', 'kat3x-seo-coherence')); }
        if ($input !== null && $input !== [] ) { return new \WP_Error('invalid_input', __('This reading accepts no input.', 'kat3x-seo-coherence')); }
        return match ($nome) {
            'kat3x-seo-coherence/report-read' => self::rapporto(),
            'kat3x-seo-coherence/sources-read' => self::fonti(),
            default => new \WP_Error('operation_unavailable', 'operation_unavailable'),
        };
    }

    /**
     * robots.txt as the site serves it: the file in the site folder, or the text WordPress builds when there is none.
     * D4: a site in a sub-folder of its domain serves no robots.txt that search engines read (they read only the one at the
     * root of the domain. This plugin does not connect to the internet, so it leaves that file unread).
     */
    public static function robots(): array
    {
        if (!Analisi::radiceDelDominio(home_url('/'))) {
            return ['fonte' => 'sottocartella', 'analisi' => null];
        }
        $file = ABSPATH . 'robots.txt';
        if (is_file($file) && is_readable($file)) {
            $testo = (string) file_get_contents($file, false, null, 0, 65536);
            return ['fonte' => 'file', 'analisi' => Analisi::robots($testo)];
        }
        $pubblico = (string) get_option('blog_public');
        $testo = "User-agent: *\n" . ($pubblico === '0' ? "Disallow: /\n" : "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n");
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the core filter is read, as WordPress applies it, to rebuild the virtual robots.txt without a request.
        $testo = (string) apply_filters('robots_txt', $testo, $pubblico);
        return ['fonte' => 'virtuale', 'analisi' => Analisi::robots($testo)];
    }

    /** Who serves llms.txt, as far as this plugin can see without connecting to the internet. */
    public static function llms(): array
    {
        $file = is_file(ABSPATH . 'llms.txt');
        $geo = ['attivo' => false, 'serve' => false];
        if (function_exists('wp_has_ability') && function_exists('wp_get_ability') && wp_has_ability(self::STORE_GEO)) {
            $a = wp_get_ability(self::STORE_GEO);
            if ($a instanceof \WP_Ability) {
                $geo['attivo'] = true;
                $r = $a->execute([]);
                $geo['serve'] = is_array($r) && in_array($r['stato'] ?? null, ['attivo', 'degradato'], true);
            }
        }
        $chi = $file && $geo['serve'] ? 'due_fonti' : ($file ? 'file_del_sito' : ($geo['serve'] ? 'kat3x_store_geo' : 'non_c_e'));
        return ['stato' => $chi, 'file' => $file, 'store_geo' => $geo];
    }

    private static function esito(string $id, string $stato, string $gravita, int $conteggio, string $frase, string $nonVede, array $dati = []): array
    {
        // O1: "not applicable" is its own result: the check read its source and there was nothing to check. Never "no problem seen".
        $esito = match ($stato) {
            'non_visto' => 'non_visto',
            'non_applicabile' => 'non_applicabile',
            default => in_array($gravita, ['errore', 'avviso'], true) ? 'problema' : 'ok',
        };
        return ['id' => $id, 'esito' => $esito, 'stato' => $stato, 'gravita' => $gravita, 'conteggio' => $conteggio, 'frase' => $frase, 'non_vede' => $nonVede] + $dati;
    }

    /** The five checks. Page checks come from the last capture; robots.txt and llms.txt are read now. */
    public static function rapporto(): array
    {
        $esiti = [];
        $r = self::robots();
        $vedeRobots = __('Rules that the web server answers before WordPress, without a file in the site folder.', 'kat3x-seo-coherence');
        if ($r['analisi'] === null) {
            $esiti[] = self::esito('LS-16', 'non_visto', 'nota', 0, __('Not seen: this site lives in a sub-folder of its domain. Search engines read only the robots.txt at the root of the domain, and this plugin does not read it, because it does not connect to the internet.', 'kat3x-seo-coherence'), $vedeRobots, ['fonte' => $r['fonte'], 'motivo' => 'sito_in_sottocartella']);
        } elseif ($r['analisi']['blocco_totale']) {
            $esiti[] = self::esito('LS-16', 'visto', 'errore', 1, __('The robots.txt file asks every search engine not to read any page of the site. Remove the line that blocks everything, or turn visibility back on in Settings > Reading.', 'kat3x-seo-coherence'), $vedeRobots, ['fonte' => $r['fonte']]);
        } else {
            $esiti[] = self::esito('LS-16', 'visto', 'nessuna', 0, $r['analisi']['sitemap'] > 0
                ? __('The robots.txt file does not block the whole site and names a sitemap.', 'kat3x-seo-coherence')
                : __('The robots.txt file does not block the whole site. It names no sitemap.', 'kat3x-seo-coherence'), $vedeRobots, ['fonte' => $r['fonte']]);
        }
        $l = self::llms();
        $vedeLlms = __('An llms.txt served by another plugin, or by the web server without a file in the site folder.', 'kat3x-seo-coherence');
        $frasiLlms = [
            'non_c_e' => __('We found no llms.txt: no file in the site folder and Kat3x Store GEO does not serve one. This is only information.', 'kat3x-seo-coherence'),
            // 0.1.1: an llms.txt in the folder of a site that lives in a sub-folder is allowed (llmstxt.org: "or at any subpath"),
            // but it is not at the root of the domain; the sentence says so, without saying what readers do.
            'file_del_sito' => Analisi::radiceDelDominio(home_url('/'))
                ? __('The llms.txt file is a file in the site folder.', 'kat3x-seo-coherence')
                : __('The llms.txt file is a file in the site folder. This site lives in a sub-folder of its domain, so the file is not at the root of the domain: some readers may look for it only there.', 'kat3x-seo-coherence'),
            'kat3x_store_geo' => __('The llms.txt file is served by Kat3x Store GEO.', 'kat3x-seo-coherence'),
            'due_fonti' => __('The llms.txt file has two sources: a file in the site folder and Kat3x Store GEO. Keep only one.', 'kat3x-seo-coherence'),
        ];
        $esiti[] = self::esito('LS-18', 'visto', $l['stato'] === 'due_fonti' ? 'avviso' : 'nota', $l['stato'] === 'due_fonti' ? 2 : ($l['stato'] === 'non_c_e' ? 0 : 1),
            $frasiLlms[$l['stato']], $vedeLlms, ['fonte' => $l['stato']]);
        $ultima = Lettura::ultima();
        $p = is_array($ultima['riassunto'] ?? null) ? $ultima['riassunto'] : null;
        if ($p === null) {
            $motivo = $ultima === null ? 'nessuna_lettura' : (string) ($ultima['motivo'] ?? 'nessuna_lettura');
            $frase = $motivo === 'nessuna_lettura'
                ? __('Not seen yet: open a page of your site from this screen so that the plugin can read it.', 'kat3x-seo-coherence')
                : __('Not seen: the last page read was too large to be read whole.', 'kat3x-seo-coherence');
            foreach (['LS-01', 'LS-02', 'LS-04', 'LS-05', 'LS-08'] as $id) {
                $esiti[] = self::esito($id, 'non_visto', 'nota', 0, $frase, __('Every page the plugin has not read.', 'kat3x-seo-coherence'), ['motivo' => $motivo]);
            }
        } else {
            $esiti = array_merge($esiti, self::pagina($p));
        }
        return ['contract' => self::CONTRATTO, 'letto_il' => $ultima['letto_il'] ?? null, 'modo' => $ultima === null ? null : 'a',
            'pagina' => $ultima['pagina'] ?? null, 'esiti' => $esiti,
            'limiti' => [
                __('One page at a time, opened by an administrator from this screen.', 'kat3x-seo-coherence'),
                __('The page read is the one a logged-in administrator receives, without the toolbar; an anonymous visitor can receive a different page.', 'kat3x-seo-coherence'),
                __('What the web server or a CDN changes after WordPress is not seen. A page served from a cache without PHP is not read.', 'kat3x-seo-coherence'),
                __('SEO plugins are not recognised by name in this version: the report says what the page prints, whoever prints it.', 'kat3x-seo-coherence'),
            ],
            'chiusura' => __('This report says what we read on your site. It does not say how search engines or assistants will use it.', 'kat3x-seo-coherence')];
    }

    /** LS-01, LS-02, LS-04, LS-05 and LS-08 from the stored summary of one page. */
    private static function pagina(array $p): array
    {
        $out = [];
        $c = $p['canonical'];
        $vedeHeader = __('A main address sent by the web server as a header.', 'kat3x-seo-coherence');
        if ($c['n'] === 0) {
            $out[] = self::esito('LS-01', 'visto', 'avviso', 0, __('This page declares no main address (canonical). Usually the theme or an SEO plugin prints one.', 'kat3x-seo-coherence'), $vedeHeader);
        } elseif ($c['distinti'] > 1) {
            /* translators: %d: number of different main addresses. */
            $out[] = self::esito('LS-01', 'visto', 'errore', $c['distinti'], sprintf(__('This page declares %d different main addresses. A reader cannot tell which one to keep. Let only one plugin print the main address.', 'kat3x-seo-coherence'), $c['distinti']), $vedeHeader, ['valori' => $c['valori']]);
        } elseif ($c['n'] > 1) {
            /* translators: %d: how many times the same main address is printed. */
            $out[] = self::esito('LS-01', 'visto', 'avviso', $c['n'], sprintf(__('This page prints the same main address %d times. It is usually two plugins doing the same job.', 'kat3x-seo-coherence'), $c['n']), $vedeHeader, ['valori' => $c['valori']]);
        } else {
            $out[] = self::esito('LS-01', 'visto', 'nessuna', 1, __('This page declares one main address.', 'kat3x-seo-coherence'), $vedeHeader, ['valori' => $c['valori']]);
        }
        if ($c['n'] === 0) {
            $out[] = self::esito('LS-02', 'non_applicabile', 'nota', 0, __('There is no main address to compare with this page.', 'kat3x-seo-coherence'), __('Whether a different main address was chosen on purpose.', 'kat3x-seo-coherence'));
        } elseif ($c['verso_altra_pagina'] > 0) {
            $out[] = self::esito('LS-02', 'visto', 'avviso', $c['verso_altra_pagina'], __('The main address of this page points to another page. If you did not choose this, check the settings of your SEO plugin.', 'kat3x-seo-coherence'), __('Whether a different main address was chosen on purpose.', 'kat3x-seo-coherence'), ['valori' => $c['valori']]);
        } else {
            $out[] = self::esito('LS-02', 'visto', 'nessuna', 0, __('The main address points to this same page.', 'kat3x-seo-coherence'), __('Whether a different main address was chosen on purpose.', 'kat3x-seo-coherence'));
        }
        $j = $p['jsonld'];
        $vedeJs = __('Structured data added by the browser after the page loads.', 'kat3x-seo-coherence');
        if ($j['blocchi'] === 0) {
            $out[] = self::esito('LS-04', 'non_applicabile', 'nota', 0, __('This page has no structured data blocks.', 'kat3x-seo-coherence'), $vedeJs);
            $out[] = self::esito('LS-05', 'non_applicabile', 'nota', 0, __('This page has no structured data blocks.', 'kat3x-seo-coherence'), $vedeJs);
        } else {
            $out[] = $j['illeggibili'] > 0
                /* translators: %d: number of structured data blocks that cannot be read. */
                ? self::esito('LS-04', 'visto', 'errore', $j['illeggibili'], sprintf(__('%d structured data blocks on this page cannot be read: they are malformed. Find the plugin or theme that prints them and tell its author.', 'kat3x-seo-coherence'), $j['illeggibili']), $vedeJs)
                : self::esito('LS-04', 'visto', 'nessuna', 0, __('Every structured data block on this page can be read.', 'kat3x-seo-coherence'), $vedeJs);
            if ($j['doppi'] !== []) {
                $grave = $j['doppi_gravi'] !== [];
                /* translators: %s: list of structured data types found in more than one block. */
                $out[] = self::esito('LS-05', 'visto', $grave ? 'errore' : 'avviso', count($j['doppi']), sprintf(__('This page describes the same thing in separate blocks: %s. This usually happens when two plugins do the same job. Turn off structured data in one of them.', 'kat3x-seo-coherence'), implode(', ', array_keys($j['doppi']))), __('Whether two items with different identifiers are the same thing.', 'kat3x-seo-coherence'), ['tipi' => array_keys($j['doppi'])]);
            } else {
                $out[] = self::esito('LS-05', 'visto', 'nessuna', 0, __('No item of the structured data is repeated in separate blocks.', 'kat3x-seo-coherence'), __('Whether two items with different identifiers are the same thing.', 'kat3x-seo-coherence'));
            }
        }
        $f = $p['faq'];
        $vedeFaq = __('Questions built by the browser after the page loads; text hidden by the style sheet.', 'kat3x-seo-coherence');
        // D1 (0.1.1): a question read and not visible is a proven fact and stays an Error, also when other
        // items could not be read (the sentence counts them); only when every question read is visible and some item could not
        // be read is the result "not seen". Never "no questions" and never a pass with items not read.
        $illeggibili = (int) ($f['illeggibili'] ?? 0);
        if ($f['non_visibili'] > 0) {
            /* translators: %d: number of questions of the structured data that are not in the page text. */
            $frase = sprintf(_n('%d question in the structured data is not in the page text. People cannot see it. Show the same question and answer on the page, or remove it from the structured data.', '%d questions in the structured data are not in the page text. People cannot see them. Show the same questions and answers on the page, or remove them from the structured data.', $f['non_visibili'], 'kat3x-seo-coherence'), $f['non_visibili']);
            if ($illeggibili > 0) {
                /* translators: %d: number of other items of the frequently asked questions that could not be read. */
                $frase .= ' ' . sprintf(_n('%d other item of the questions could not be read.', '%d other items of the questions could not be read.', $illeggibili, 'kat3x-seo-coherence'), $illeggibili);
            }
            $out[] = self::esito('LS-08', 'visto', 'errore', $f['non_visibili'], $frase, $vedeFaq);
        } elseif ($illeggibili > 0) {
            /* translators: %d: number of items of the frequently asked questions that could not be read. */
            $out[] = self::esito('LS-08', 'non_visto', 'nota', $illeggibili, sprintf(_n('Not seen: %d item of the frequently asked questions in the structured data could not be read (a reference that leads to no question on this page, an empty question or an item of another type). This does not mean that there are no questions.', 'Not seen: %d items of the frequently asked questions in the structured data could not be read (a reference that leads to no question on this page, an empty question or an item of another type). This does not mean that there are no questions.', $illeggibili, 'kat3x-seo-coherence'), $illeggibili), $vedeFaq, ['motivo' => 'faq_illeggibile']);
        } elseif ($f['domande'] === 0) {
            $out[] = self::esito('LS-08', 'non_applicabile', 'nota', 0, __('This page declares no frequently asked questions in its structured data.', 'kat3x-seo-coherence'), $vedeFaq);
        } else {
            $domande = $f['domande'];
            /* translators: %d: number of questions read in the structured data and found in the page text. */
            $frase = sprintf(_n('The %d question in the structured data is also in the page text.', 'The %d questions in the structured data are also in the page text.', $domande, 'kat3x-seo-coherence'), $domande);
            $out[] = self::esito('LS-08', 'visto', 'nessuna', 0, $frase, $vedeFaq);
        }
        return $out;
    }

    /** What the plugin could read and how: the last reading and the sources of robots.txt and llms.txt. */
    public static function fonti(): array
    {
        $ultima = Lettura::ultima();
        $r = self::robots(); $l = self::llms();
        return ['contract' => 'kat3x-seo-coherence.sources/0.1',
            'ultima_lettura' => $ultima === null ? null : ['letto_il' => $ultima['letto_il'], 'pagina' => $ultima['pagina'], 'modo' => 'a',
                'riassunto' => is_array($ultima['riassunto'] ?? null), 'motivo' => $ultima['motivo'] ?? null],
            'modi_di_lettura' => ['a' => true, 'b' => 'A', 'c' => true],
            'robots_txt' => $r['fonte'], 'llms_txt' => $l['stato'], 'store_geo' => $l['store_geo']];
    }
}
Lettura::aggancia();
