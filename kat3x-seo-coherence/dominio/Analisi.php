<?php
declare(strict_types=1);
namespace Kat3x\SeoCoherence;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Pure reading of what a page and two site files say, without any connection. It calls only wp_parse_url and
 * wp_strip_all_tags of WordPress (the pure bench runner brings faithful copies of the two).
 * Every function returns counts, types and short addresses only: never the page text.
 * Checks of contract 0.1: LS-01, LS-02 (main address), LS-04, LS-05 (structured data), LS-08 (visible questions),
 * LS-16 (robots.txt). LS-18 (llms.txt) is decided in Prodotto from the sources this class cannot see.
 * 0.1.1: questions linked by @id inside one @graph (D1), typographic punctuation folded by class (D2), the same address
 * counted once (D3), the root of the domain (D4), Disallow: /* (O7) and the same host for the address field (O3).
 */
final class Analisi
{
    public const ESTRATTO_MAX = 200;
    public const CANONICAL_MAX = 5;
    public const TIPI_MAX = 20;
    /** LS-05: a repeated entity of these types is an error, of the others a warning (contract 0.1). */
    public const TIPI_ERRORE = ['WebPage', 'FAQPage', 'Product'];
    /**
     * D2. Typographic punctuation folded to the plain character, one CLASS per group of lines, after the entities are decoded
     * and before spaces and case are folded, the same for the page text and for the JSON-LD. It is the folding of what
     * wptexturize writes in the page (and of what a person writes by hand), while structured data usually keep the plain
     * characters: apostrophes and primes -> ' ; quotation marks -> " ; dashes and minus -> - (and a run of dashes is one
     * dash, because wptexturize writes -- as one dash) ; ellipsis -> ... ; special spaces -> space ; the multiplication sign
     * wptexturize puts between numbers -> x ; the trade mark sign it writes for (tm) -> (tm). Each class has its own case.
     */
    public const PIEGATURA = [
        // apostrophes and primes
        "\u{2018}" => "'",
        "\u{2019}" => "'",
        "\u{201A}" => "'",
        "\u{201B}" => "'",
        "\u{2032}" => "'",
        // quotation marks
        "\u{201C}" => '"',
        "\u{201D}" => '"',
        "\u{201E}" => '"',
        "\u{201F}" => '"',
        "\u{2033}" => '"',
        "\u{00AB}" => '"',
        "\u{00BB}" => '"',
        // dashes and minus
        "\u{2010}" => '-',
        "\u{2011}" => '-',
        "\u{2012}" => '-',
        "\u{2013}" => '-',
        "\u{2014}" => '-',
        "\u{2212}" => '-',
        // ellipsis
        "\u{2026}" => '...',
        // special spaces
        "\u{00A0}" => ' ',
        "\u{1680}" => ' ',
        "\u{2000}" => ' ',
        "\u{2001}" => ' ',
        "\u{2002}" => ' ',
        "\u{2003}" => ' ',
        "\u{2004}" => ' ',
        "\u{2005}" => ' ',
        "\u{2006}" => ' ',
        "\u{2007}" => ' ',
        "\u{2008}" => ' ',
        "\u{2009}" => ' ',
        "\u{200A}" => ' ',
        "\u{202F}" => ' ',
        "\u{205F}" => ' ',
        "\u{3000}" => ' ',
        // multiplication sign
        "\u{00D7}" => 'x',
        // trade mark sign
        "\u{2122}" => '(tm)',
    ];

    /** Summary of one captured page. $richiesto is the address the administrator opened. */
    public static function pagina(string $html, string $richiesto): array
    {
        $testa = self::testa($html);
        return [
            'canonical' => self::canonical($testa, $richiesto),
            'jsonld' => self::jsonld($html),
            'faq' => self::faq($html),
            'byte' => strlen($html),
        ];
    }

    /** The head of the document, or the whole page when no head is found (some themes print none). */
    public static function testa(string $html): string
    {
        if (preg_match('#<head\b[^>]*>(.*?)</head\s*>#is', $html, $m) === 1) { return $m[1]; }
        return $html;
    }

    /** Attributes of one tag as lower-case name => raw value (entities decoded). */
    public static function attributi(string $tag): array
    {
        $out = [];
        if (preg_match_all('#([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))#', $tag, $m, PREG_SET_ORDER) > 0) {
            foreach ($m as $a) {
                $v = $a[2] !== '' ? $a[2] : (($a[3] ?? '') !== '' ? $a[3] : ($a[4] ?? ''));
                $out[strtolower($a[1])] = html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        return $out;
    }

    /** LS-01 and LS-02: every link with rel canonical in the head, counted; their values compared with the requested address. */
    public static function canonical(string $testa, string $richiesto): array
    {
        $valori = [];
        if (preg_match_all('#<link\b[^>]*>#is', $testa, $m) > 0) {
            foreach ($m[0] as $tag) {
                $a = self::attributi($tag);
                $rel = preg_split('/\s+/', strtolower(trim($a['rel'] ?? ''))) ?: [];
                if (in_array('canonical', $rel, true)) { $valori[] = trim($a['href'] ?? ''); }
            }
        }
        // D3: distinct addresses are counted with the same comparison as stessoIndirizzo (LS-02), never on the raw strings.
        $distinti = [];
        foreach ($valori as $v) {
            $chiave = self::chiaveIndirizzo($v);
            if (!isset($distinti[$chiave])) { $distinti[$chiave] = $v; }
        }
        $distinti = array_values($distinti);
        $altra = 0;
        foreach ($distinti as $v) {
            if (!self::stessoIndirizzo($v, $richiesto)) { $altra++; }
        }
        return [
            'n' => count($valori),
            'distinti' => count($distinti),
            'valori' => array_map(static fn(string $v): string => self::taglia($v), array_slice($distinti, 0, self::CANONICAL_MAX)),
            'verso_altra_pagina' => $altra,
        ];
    }

    /** Scheme, host (any case) and path (a final slash does not count) of two addresses; query and fragment are not compared. */
    public static function stessoIndirizzo(string $a, string $b): bool
    {
        $pa = wp_parse_url($a); $pb = wp_parse_url($b);
        if (!is_array($pa) || !is_array($pb) || !isset($pa['host'], $pb['host'])) { return false; }
        return self::chiaveIndirizzo($a) === self::chiaveIndirizzo($b);
    }

    /** The key that stessoIndirizzo compares; an address without a host keeps its raw string (it is equal only to itself). */
    public static function chiaveIndirizzo(string $a): string
    {
        $p = wp_parse_url($a);
        if (!is_array($p) || !isset($p['host'])) { return $a; }
        return strtolower($p['scheme'] ?? '').'://'.strtolower((string)$p['host']).(isset($p['port']) ? ':'.$p['port'] : '').rtrim($p['path'] ?? '', '/');
    }

    /** D4: true when the home address is the root of its domain. A site in a sub-folder does not serve the robots.txt that search engines read. */
    public static function radiceDelDominio(string $home): bool
    {
        $p = wp_parse_url($home);
        if (!is_array($p) || !isset($p['host'])) { return false; }
        return trim((string)($p['path'] ?? ''), '/') === '';
    }

    /** O3: true when an address written by the administrator is http or https and has the same host and port as the site. */
    public static function stessoHost(string $indirizzo, string $casa): bool
    {
        $pu = wp_parse_url($indirizzo); $pc = wp_parse_url($casa);
        if (!is_array($pu) || !is_array($pc) || !isset($pu['scheme'], $pu['host'], $pc['host'])) { return false; }
        if (!in_array(strtolower((string)$pu['scheme']), ['http', 'https'], true)) { return false; }
        return strtolower((string)$pu['host']) === strtolower((string)$pc['host']) && ($pu['port'] ?? null) === ($pc['port'] ?? null);
    }

    /** The JSON-LD blocks of the page: raw content of each script element with that type. */
    public static function blocchi(string $html): array
    {
        $out = [];
        if (preg_match_all('#<(script)\b([^>]*)>(.*?)</\1\s*>#is', $html, $m, PREG_SET_ORDER) > 0) {
            foreach ($m as $s) {
                $type = strtolower(trim(self::attributi('<x '.$s[2].'>')['type'] ?? ''));
                if ($type === 'application/ld+json') { $out[] = $s[3]; }
            }
        }
        return $out;
    }

    /** The entities a block declares: the nodes of @graph, or the object, or the items of a list. A node with only @id is a reference. */
    public static function entita(mixed $dati): array
    {
        if (!is_array($dati)) { return []; }
        if (array_is_list($dati)) {
            $out = [];
            foreach ($dati as $d) { $out = array_merge($out, self::entita($d)); }
            return $out;
        }
        if (isset($dati['@graph']) && is_array($dati['@graph'])) {
            return array_values(array_filter($dati['@graph'], static fn($n): bool => is_array($n) && isset($n['@type'])));
        }
        return isset($dati['@type']) ? [$dati] : [];
    }

    /** The types of one entity as a list of strings. */
    public static function tipi(array $n): array
    {
        $t = $n['@type'] ?? [];
        return array_values(array_filter(is_array($t) ? $t : [$t], 'is_string'));
    }

    /**
     * LS-04 and LS-05. A block that is not valid JSON is counted (LS-04). An entity type found in more than one block is a
     * repetition (LS-05). Inside one @graph a node cited by @id is not a repetition, and the @context written once at the
     * top of the block is enough: no node is asked for its own @context.
     */
    public static function jsonld(string $html): array
    {
        $blocchi = self::blocchi($html);
        $illeggibili = 0; $perTipo = []; $dati = [];
        foreach ($blocchi as $i => $b) {
            $d = json_decode(trim($b), true, 64);
            if (!is_array($d)) { $illeggibili++; continue; }
            $dati[] = $d;
            foreach (self::entita($d) as $n) {
                foreach (self::tipi($n) as $t) { $perTipo[$t][$i] = true; }
            }
        }
        $doppi = [];
        foreach ($perTipo as $t => $in) {
            if (count($in) > 1) { $doppi[(string)$t] = count($in); }
        }
        ksort($doppi);
        $errori = array_values(array_intersect(array_keys($doppi), self::TIPI_ERRORE));
        return [
            'blocchi' => count($blocchi),
            'illeggibili' => $illeggibili,
            'tipi' => array_slice(array_map('strval', array_keys($perTipo)), 0, self::TIPI_MAX),
            'doppi' => array_slice($doppi, 0, self::TIPI_MAX, true),
            'doppi_gravi' => $errori,
        ];
    }

    /** Text a person can read on the page: without head, scripts, styles and tags; entities decoded; spaces and case folded. */
    public static function testoVisibile(string $html): string
    {
        $t = preg_replace('#<head\b[^>]*>.*?</head\s*>#is', ' ', $html) ?? '';
        $t = preg_replace('#<(script|style|template|noscript)\b[^>]*>.*?</\1\s*>#is', ' ', $t) ?? '';
        return self::normalizza(wp_strip_all_tags($t));
    }

    public static function normalizza(string $s): string
    {
        $s = html_entity_decode(wp_strip_all_tags(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = self::piega($s);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return trim(function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s));
    }

    /** D2: the folding of PIEGATURA, then a run of dashes becomes one dash. */
    public static function piega(string $s): string
    {
        $s = strtr($s, self::PIEGATURA);
        return preg_replace('/-{2,}/', '-', $s) ?? $s;
    }

    /** The nodes of one block that carry an @id, by @id: a reference is resolved only inside the same block (the same @graph). */
    public static function perId(mixed $dati): array
    {
        $out = [];
        foreach (self::entita($dati) as $n) {
            if (is_string($n['@id'] ?? null) && !isset($out[$n['@id']])) { $out[$n['@id']] = $n; }
        }
        return $out;
    }

    /** An item that carries only @id (and at most @type) is a reference: the node with that @id, or null when none has it. */
    public static function risolvi(mixed $x, array $perId): mixed
    {
        if (!is_array($x) || !is_string($x['@id'] ?? null) || array_diff(array_keys($x), ['@id', '@type']) !== []) { return $x; }
        return $perId[$x['@id']] ?? null;
    }

    /**
     * LS-08: every question of a FAQPage, and its accepted answer, looked for in the visible text after folding spaces and
     * case. A closed accordion is in the page and counts as visible. Only counts leave this function.
     * D1: an item of mainEntity (or an accepted answer) given only by @id is the node with that @id in the same block. An item
     * that cannot be read (a reference that leads nowhere in the block, an empty question, an item of another type) is
     * counted in 'illeggibili': the check then says it could not read, never that there are no questions.
     */
    public static function faq(string $html): array
    {
        $visibile = self::testoVisibile($html);
        $domande = 0; $nonVisibili = 0; $pagine = 0; $illeggibili = 0;
        foreach (self::blocchi($html) as $b) {
            $d = json_decode(trim($b), true, 64);
            $perId = self::perId($d);
            foreach (self::entita($d) as $n) {
                if (!in_array('FAQPage', self::tipi($n), true)) { continue; }
                $pagine++;
                $lista = $n['mainEntity'] ?? [];
                $lista = is_array($lista) && !array_is_list($lista) ? [$lista] : (is_array($lista) ? $lista : []);
                foreach ($lista as $q) {
                    $q = self::risolvi($q, $perId);
                    if (!is_array($q) || (isset($q['@type']) && !in_array('Question', self::tipi($q), true))) { $illeggibili++; continue; }
                    $nome = is_string($q['name'] ?? null) ? self::normalizza($q['name']) : '';
                    $r = $q['acceptedAnswer'] ?? null;
                    $r = self::risolvi(is_array($r) && array_is_list($r) ? ($r[0] ?? null) : $r, $perId);
                    $testo = is_array($r) && is_string($r['text'] ?? null) ? self::normalizza($r['text']) : '';
                    if ($nome === '') { $illeggibili++; continue; }
                    $domande++;
                    if (!str_contains($visibile, $nome) || ($testo !== '' && !str_contains($visibile, $testo))) { $nonVisibili++; }
                }
            }
        }
        return ['faqpage' => $pagine, 'domande' => $domande, 'non_visibili' => $nonVisibili, 'illeggibili' => $illeggibili];
    }

    /**
     * LS-16: the groups of robots.txt. A total block is a group for every reader (User-agent: *) with "Disallow: /" or
     * "Disallow: /*" (O7: the same thing written with a wildcard), unless the same group has "Allow: /" or "Allow: /*".
     * Disallow of a folder (for example /api/ or /_next/) is NOT a total block. Sitemap lines are counted.
     */
    public static function robots(string $testo): array
    {
        $gruppi = []; $corrente = null; $agentiAperti = false; $sitemap = 0;
        foreach (preg_split('/\r\n|\r|\n/', $testo) ?: [] as $riga) {
            $riga = trim((string)preg_replace('/#.*$/', '', $riga));
            if ($riga === '' || !str_contains($riga, ':')) { continue; }
            [$k, $v] = array_map('trim', explode(':', $riga, 2));
            $k = strtolower($k);
            if ($k === 'sitemap') { if ($v !== '') { $sitemap++; } continue; }
            if ($k === 'user-agent') {
                if (!$agentiAperti) { $gruppi[] = ['agenti' => [], 'disallow' => [], 'allow' => []]; $corrente = count($gruppi) - 1; }
                $gruppi[$corrente]['agenti'][] = strtolower($v); $agentiAperti = true; continue;
            }
            $agentiAperti = false;
            if ($corrente === null) { continue; }
            if ($k === 'disallow') { $gruppi[$corrente]['disallow'][] = $v; }
            if ($k === 'allow') { $gruppi[$corrente]['allow'][] = $v; }
        }
        $totale = false;
        $tutto = static fn(array $righe): bool => in_array('/', $righe, true) || in_array('/*', $righe, true);
        foreach ($gruppi as $g) {
            if (in_array('*', $g['agenti'], true) && $tutto($g['disallow']) && !$tutto($g['allow'])) { $totale = true; }
        }
        return ['gruppi' => count($gruppi), 'blocco_totale' => $totale, 'sitemap' => $sitemap];
    }

    public static function taglia(string $s): string
    {
        return function_exists('mb_substr') ? mb_substr($s, 0, self::ESTRATTO_MAX, 'UTF-8') : substr($s, 0, self::ESTRATTO_MAX);
    }
}
