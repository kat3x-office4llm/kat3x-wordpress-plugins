<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The four public reads of the catalog (search, get, compare, compatibility).
 * Anonymous visitors may call them: they only read deliberately published data,
 * the approved projection plus live WooCommerce state. No read writes shop data.
 */
final class Prodotto
{
    public const SCHEMA = 's04.catalog/0.1';
    public const VERSIONE = '0.1.0';
    public const PREFISSO = 'kat3x-store-catalog/';
    public const LETTURE = ['kat3x-store-catalog/catalog-search', 'kat3x-store-catalog/catalog-get',
        'kat3x-store-catalog/catalog-compare', 'kat3x-store-catalog/catalog-compatibility'];
    public const CAPABILITY = ['catalog-search' => 'catalog.search', 'catalog-get' => 'catalog.get',
        'catalog-compare' => 'catalog.compare', 'catalog-compatibility' => 'catalog.compatibility'];
    public const LIMITE = 20;
    /** A fact without a source is unknown, never absent. */
    private const IGNOTO = ['stato' => 'UNKNOWN', 'motivo' => 'fonte_assente'];
    /** Fields of a public product sheet; nothing else ever leaves. */
    public const CAMPI_SCHEDA = ['product_id', 'slug', 'name', 'problem_ids', 'release', 'release_zip_sha256', 'release_promossa',
        'qualification_ref', 'approval_ref', 'publication_state', 'pubblicazione_woocommerce', 'canonical_url', 'compatibility',
        'languages', 'lingua_resa', 'fallback', 'testi', 'guida', 'download', 'solved_problems', 'knowledge', 'funzioni',
        'directory', 'commercial', 'acquistabile', 'acquisto_proposto', 'diritto_download', 'link_commerciali', 'descrizione_stato', 'limiti'];
    private \Closure $woo;
    private \Closure $orologio;
    private array $lingueTesti = [];

    public function __construct(?callable $woo = null, ?callable $orologio = null)
    {
        $this->woo = \Closure::fromCallable($woo ?? [Woo::class, 'leggi']);
        $this->orologio = \Closure::fromCallable($orologio ?? static fn(): int => time());
    }

    /** Public permission of the domain: anonymous visitors are allowed, on published data only. */
    public static function permessoPubblico(): bool { return true; }

    /** The generated contract by ability name (dominio/abilities.generato.php, written by the builder from abilities.json). */
    private static ?array $contratto = null;

    private static function contratto(): array
    {
        if (self::$contratto === null) {
            $generated = require __DIR__ . '/abilities.generato.php';
            self::$contratto = [];
            foreach ($generated['abilities'] as $a) { self::$contratto[$a['name']] = $a; }
        }
        return self::$contratto;
    }

    /** Input schema of a read: the contract is its only source (BCP47 or WordPress locale; the registry decides which are served). */
    public static function schema(string $op): array
    {
        $a = self::contratto()[self::PREFISSO . $op] ?? null;
        return is_array($a) ? $a['input_schema'] : ['type' => 'object', 'additionalProperties' => false, 'properties' => [], 'required' => []];
    }

    private static function lunghezza(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }

    private static function valore(mixed $v, array $r): bool
    {
        if ($r['type'] === 'string') {
            if (!is_string($v) || preg_match('//u', $v) !== 1 || preg_match('/[\x00-\x1F\x7F]/', $v) === 1) { return false; }
            $n = self::lunghezza($v);
            if ($n < ($r['minLength'] ?? 0) || $n > ($r['maxLength'] ?? PHP_INT_MAX)) { return false; }
            if (isset($r['enum']) && !in_array($v, $r['enum'], true)) { return false; }
            return !isset($r['pattern']) || preg_match('/' . $r['pattern'] . '/D', $v) === 1;
        }
        if ($r['type'] === 'integer') { return is_int($v) && $v >= ($r['minimum'] ?? PHP_INT_MIN) && $v <= ($r['maximum'] ?? PHP_INT_MAX); }
        if ($r['type'] === 'array') {
            if (!is_array($v) || !array_is_list($v)) { return false; }
            $n = count($v);
            if ($n < ($r['minItems'] ?? 0) || $n > ($r['maxItems'] ?? PHP_INT_MAX)) { return false; }
            foreach ($v as $x) { if (!self::valore($x, $r['items'])) { return false; } }
            return empty($r['uniqueItems']) || count(array_unique($v, SORT_REGULAR)) === $n;
        }
        return false;
    }

    /** Closed input: unknown fields, private fields, paths and malformed values are refused, never echoed. */
    public static function valida(string $op, mixed $input): ?array
    {
        if ($input === null) { $input = []; }
        if (!is_array($input) || ($input !== [] && array_is_list($input))) { return null; }
        $schema = self::schema($op);
        if ($schema['properties'] === []) { return null; }
        foreach (array_keys($input) as $k) { if (!is_string($k) || !isset($schema['properties'][$k])) { return null; } }
        foreach ($schema['required'] as $k) { if (!array_key_exists($k, $input)) { return null; } }
        $out = [];
        foreach ($schema['properties'] as $k => $rule) {
            if (!array_key_exists($k, $input)) { continue; }
            if (!self::valore($input[$k], $rule)) { return null; }
            $out[$k] = $input[$k];
        }
        $out['locale'] = $out['locale'] ?? 'en';
        return $out;
    }

    public static function messaggio(string $code): string
    {
        return match ($code) {
            'NOT_FOUND' => __('We could not find this plugin in the catalog.', 'kat3x-store-catalog'),
            'VALIDATION_FAILED' => __('The request was not accepted. Please check what you typed and try again.', 'kat3x-store-catalog'),
            'NON_VERIFICABILE' => __('We cannot confirm this information.', 'kat3x-store-catalog'),
            default => __('The catalog cannot be read right now. Please try again later.', 'kat3x-store-catalog'),
        };
    }

    private function adesso(): string { return gmdate('Y-m-d\TH:i:s\Z', (int) ($this->orologio)()); }

    private function busta(string $cap, string $status, string $locale, int $rev, array $data, array $limits = [], array $errors = [], array $prov = []): array
    {
        return ['schema' => self::SCHEMA, 'capability' => $cap, 'version' => self::VERSIONE, 'status' => $status,
            'observed_at' => $this->adesso(), 'projection_revision' => $rev, 'locale' => $locale, 'data' => $data,
            'provenance' => $prov, 'limits' => $limits, 'errors' => $errors];
    }

    private function errore(string $cap, string $locale, string $code, int $rev, array $data = [], ?string $motivo = null): array
    {
        $error = ['code' => $code, 'message' => self::messaggio($code)];
        if ($motivo !== null) { $error['motivo'] = $motivo; }
        return $this->busta($cap, $code, $locale, $rev, $data, [], [$error]);
    }

    private function provenienza(array $p, string $kind): array
    {
        return [['source_id' => 's04.proiezione', 'source_revision' => (string) $p['revisione'],
            'source_digest' => hash('sha256', (string) wp_json_encode($p['corrente'])), 'locator' => 'catalogo',
            'observed_at' => $this->adesso(), 'evidence_kind' => $kind]];
    }

    public function esegui(string $op, mixed $input = []): array
    {
        $cap = self::CAPABILITY[$op] ?? 'catalog.unknown';
        $in = isset(self::CAPABILITY[$op]) ? self::valida($op, $input) : null;
        $p = Proiezione::leggi();
        if ($in === null) { return $this->errore($cap, 'en', 'VALIDATION_FAILED', (int) $p['revisione']); }
        $lingua = Proiezione::lingua($in['locale']);
        if ($lingua === null) { return $this->errore($cap, 'en', 'VALIDATION_FAILED', (int) $p['revisione'], [], 'locale_non_supportata'); }
        $in['locale'] = (string) $lingua['codice']; $in['wpl'] = (string) $lingua['locale_wp'];
        $this->lingueTesti = is_array($p['lingue_testi'] ?? null) ? $p['lingue_testi'] : [];
        try {
            return match ($op) {
                'catalog-search' => $this->cerca($p, $in),
                'catalog-get' => $this->scheda($p, $in),
                'catalog-compare' => $this->confronta($p, $in),
                default => $this->compatibilita($p, $in),
            };
        } catch (\Throwable $e) {
            return $this->errore($cap, $in['locale'], 'SOURCE_UNAVAILABLE', (int) $p['revisione']);
        }
    }

    /** Lower-case words of a text, letters and digits only. */
    public static function parole(string $text): array
    {
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text) ?: [];
        return array_values(array_unique(array_filter($words, static fn(string $w): bool => strlen($w) >= 2)));
    }

    /** Published means: in the approved projection, not withdrawn, and public or not yet listed in WooCommerce. */
    private function visibile(string $pid, array $p): bool
    {
        if (!isset($p['corrente'][$pid]) || in_array($pid, $p['ritirati'], true)) { return false; }
        $w = ($this->woo)($pid);
        if ($w === null) {
            $f = $p['woo'][$pid] ?? null;
            return !is_array($f) || ($f['esiste'] ?? false) === false || ($f['pubblico'] ?? false) === true;
        }
        return ($w['esiste'] ?? false) === false || ($w['pubblico'] ?? false) === true;
    }

    /** Texts of the asked language, else of its fallback chain in the registry; never translated here. */
    private function testi(array $v, string $wpl): array
    {
        $t = null; $lingua = $wpl; $seen = [];
        while ($lingua !== null && !in_array($lingua, $seen, true) && count($seen) < 6) {
            $seen[] = $lingua;
            $t = $v['testi'][$lingua] ?? ($this->lingueTesti[$lingua][$v['product_id']] ?? null);
            if (is_array($t)) { break; }
            $t = null;
            $next = Proiezione::lingua($lingua)['ripiego'] ?? null;
            $lingua = $next === null ? null : (Proiezione::lingua((string) $next)['locale_wp'] ?? null);
        }
        if (!is_array($t)) { $t = $v['testi']['en_US'] ?? []; $lingua = 'en_US'; }
        $fallback = $lingua === $wpl ? null : 'fonte_approvata_dichiarata';
        $out = [];
        foreach (['problema', 'cosa_fa', 'cosa_non_fa', 'esempio', 'requisiti'] as $k) { $out[$k] = is_string($t[$k] ?? null) ? $t[$k] : ''; }
        return ['testi' => $out, 'lingua' => $lingua, 'fallback' => $fallback];
    }

    private function trova(array $p, string $query, ?string $problem, string $wpl): array
    {
        $words = self::parole($query);
        $hits = []; $trovati = 0;
        foreach ($p['corrente'] as $pid => $v) {
            $pid = (string) $pid;
            if ($problem !== null && !in_array($problem, $v['problemi'], true)) { continue; }
            $t = $this->testi($v, $wpl)['testi'];
            $field = self::parole(implode(' ', array_merge([$v['nome'], $pid], $v['problemi'], [$t['problema'], $t['cosa_fa']])));
            $score = count(array_intersect($words, $field));
            if ($score === 0) { continue; }
            ++$trovati;
            if (!$this->visibile($pid, $p)) { continue; }
            $hits[] = [$score, $pid];
        }
        usort($hits, static fn(array $a, array $b): int => ($b[0] <=> $a[0]) ?: strcmp($a[1], $b[1]));
        return ['ids' => array_column($hits, 1), 'trovati' => $trovati];
    }

    private static function chiave(): string { return function_exists('wp_salt') ? wp_salt('nonce') : 'kat3x-store-catalog'; }

    private static function cursoreNuovo(int $offset, int $rev, string $key): string
    {
        $payload = rtrim(strtr(base64_encode((string) wp_json_encode(['o' => $offset, 'r' => $rev, 'k' => $key])), '+/', '-_'), '=');
        return $payload . '.' . hash_hmac('sha256', $payload, self::chiave());
    }

    /** An altered, foreign or expired cursor is refused: a new search is needed. */
    private static function cursore(string $cursor, int $rev, string $key): ?int
    {
        $parts = explode('.', $cursor);
        if (count($parts) !== 2 || !hash_equals(hash_hmac('sha256', $parts[0], self::chiave()), $parts[1])) { return null; }
        $data = json_decode((string) base64_decode(strtr($parts[0], '-_', '+/'), true), true);
        if (!is_array($data) || !is_int($data['o'] ?? null) || ($data['r'] ?? null) !== $rev || ($data['k'] ?? null) !== $key || $data['o'] < 0) { return null; }
        return $data['o'];
    }

    private function elemento(array $v, string $wpl): array
    {
        $t = $this->testi($v, $wpl);
        $w = ($this->woo)($v['product_id']);
        $c = $this->commerciale($w);
        return ['product_id' => $v['product_id'], 'name' => $v['nome'], 'release' => $v['release'], 'problem_ids' => $v['problemi'],
            'problema' => $t['testi']['problema'], 'acquistabile' => $c['acquistabile'], 'lingua_resa' => $t['lingua']];
    }

    private function cerca(array $p, array $in): array
    {
        $locale = $in['locale']; $wpl = $in['wpl']; $limit = $in['limit'] ?? self::LIMITE;
        $key = 'cerca|' . hash('sha256', (string) wp_json_encode([$in['query'], $in['problem_id'] ?? null]));
        $found = Proiezione::daCache($wpl, $key);
        if ($found === null) {
            $found = ['revisione' => (int) $p['revisione']] + $this->trova($p, $in['query'], $in['problem_id'] ?? null, $wpl);
            Proiezione::inCache($wpl, $key, $found);
        }
        $total = count($found['ids']);
        $offset = 0;
        if (isset($in['cursor'])) {
            $offset = self::cursore($in['cursor'], (int) $found['revisione'], $key);
            if ($offset === null) { return $this->errore('catalog.search', $locale, 'VALIDATION_FAILED', (int) $p['revisione']); }
        }
        $items = [];
        foreach (array_slice($found['ids'], $offset, $limit) as $pid) {
            if (is_array($p['corrente'][$pid] ?? null)) { $items[] = $this->elemento($p['corrente'][$pid], $wpl); }
        }
        $next = $offset + $limit < $total ? self::cursoreNuovo($offset + $limit, (int) $found['revisione'], $key) : null;
        return $this->busta('catalog.search', 'OK', $locale, (int) $found['revisione'],
            ['items' => $items, 'total' => $total, 'next_cursor' => $next], ['NO_RANKING_GUARANTEE', 'SOLA_LETTURA'], [], $this->provenienza($p, 'proiezione_pubblica'));
    }

    /** Live commercial data read from the WooCommerce server; no amount is ever invented. */
    private function commerciale(?array $w): array
    {
        $base = ['origine' => 'server_woocommerce', 'observed_at' => $this->adesso()];
        if ($w === null) {
            return $base + ['stato' => 'SOURCE_UNAVAILABLE', 'prezzo' => null, 'valuta' => null, 'disponibilita' => 'UNKNOWN',
                'motivo' => 'fonte_non_disponibile', 'acquistabile' => false, 'url' => null, 'revisione' => null];
        }
        if (($w['esiste'] ?? false) !== true) {
            return $base + ['stato' => 'NON_OSSERVATA', 'prezzo' => null, 'valuta' => null, 'disponibilita' => 'UNKNOWN',
                'motivo' => 'prodotto_non_nel_negozio', 'acquistabile' => false, 'url' => null, 'revisione' => null];
        }
        $price = is_string($w['prezzo'] ?? null) ? $w['prezzo'] : null;
        return $base + ['stato' => 'OSSERVATA', 'prezzo' => $price, 'valuta' => $w['valuta'] ?? null,
            'disponibilita' => (string) ($w['disponibilita'] ?? 'UNKNOWN'),
            'motivo' => $price === null ? 'prezzo_non_ancora_disponibile' : null,
            'acquistabile' => ($w['acquistabile'] ?? false) === true && $price !== null,
            'url' => is_string($w['url'] ?? null) ? $w['url'] : null,
            'revisione' => hash('sha256', (string) wp_json_encode([$price, $w['disponibilita'] ?? null, $w['modificato'] ?? null]))];
    }

    private function dati(array $v, string $wpl, string $promossa): array
    {
        $t = $this->testi($v, $wpl);
        $w = ($this->woo)($v['product_id']);
        $comm = $this->commerciale($w);
        $c = $v['compatibilita'];
        $solved = [];
        foreach ($v['fatti'] as $key => $fact) {
            if (is_array($fact['fonte'] ?? null)) { $solved[] = ['fatto' => (string) $key, 'valore' => $fact['valore'], 'fonte' => $fact['fonte']]; }
        }
        $limits = ['SOLA_LETTURA', 'PREZZO_DAL_SERVER', 'DIRITTO_DOWNLOAD_DI_S08'];
        if ($w === null) { $limits[] = 'NEGOZIO_NON_RAGGIUNGIBILE'; }
        if ($t['fallback'] !== null) { $limits[] = 'LINGUA_DI_RIPIEGO'; }
        return [
            'product_id' => $v['product_id'], 'slug' => $v['slug'], 'name' => $v['nome'], 'problem_ids' => $v['problemi'],
            'release' => $v['release'], 'release_zip_sha256' => $v['zip_sha256'], 'release_promossa' => $promossa,
            'qualification_ref' => $v['qualification_ref'], 'approval_ref' => $v['approval_ref'], 'publication_state' => 'approvata',
            'pubblicazione_woocommerce' => $w === null ? 'NON_OSSERVABILE_ORA' : (($w['esiste'] ?? false) === true ? 'OSSERVATA' : 'NON_OSSERVATA'),
            'canonical_url' => $comm['url'],
            'compatibility' => ['requires_wp' => $c['requires_wp'] ?? null, 'tested_wp' => $c['tested_wp'], 'tested_wc' => $c['tested_wc'],
                'tested_combinations' => count($c['combinazioni'])],
            'languages' => $v['lingue'], 'lingua_resa' => $t['lingua'], 'fallback' => $t['fallback'], 'testi' => $t['testi'],
            'guida' => $v['guida'], 'download' => $v['download'], 'solved_problems' => $solved,
            'knowledge' => $v['knowledge'], 'funzioni' => $v['funzioni'], 'directory' => $v['directory'],
            'commercial' => $comm, 'acquistabile' => $comm['acquistabile'], 'acquisto_proposto' => $comm['acquistabile'],
            'diritto_download' => 'NON_ATTESTATO',
            'link_commerciali' => $comm['acquistabile'] && $comm['url'] !== null ? [$comm['url']] : [],
            'descrizione_stato' => $w === null ? 'STANTIA_DICHIARATA' : 'CORRENTE',
            'limiti' => $limits,
        ];
    }

    private function scheda(array $p, array $in): array
    {
        $pid = $in['product_id']; $locale = $in['locale']; $wpl = $in['wpl']; $rev = (int) $p['revisione'];
        $key = 'scheda|' . hash('sha256', $pid . '|' . ($in['release'] ?? ''));
        $cached = Proiezione::daCache($wpl, $key);
        if ($cached === null) {
            if (!$this->visibile($pid, $p)) { return $this->errore('catalog.get', $locale, 'NOT_FOUND', $rev); }
            $v = $p['corrente'][$pid];
            $promossa = $v['release'];
            if (isset($in['release']) && $in['release'] !== $v['release']) {
                $r = Proiezione::voce($p, $pid, $in['release']);
                if ($r['stato'] === 'NON_VERIFICABILE') {
                    return $this->errore('catalog.get', $locale, 'NON_VERIFICABILE', $rev,
                        ['product_id' => $pid, 'release' => $in['release'], 'promozione' => false, 'release_servita' => $promossa]);
                }
                if ($r['stato'] !== 'OK') { return $this->errore('catalog.get', $locale, 'NOT_FOUND', $rev); }
                $v = $r['voce'];
            }
            $cached = ['revisione' => $rev, 'voce' => $v, 'promossa' => $promossa];
            Proiezione::inCache($wpl, $key, $cached);
        }
        $data = $this->dati($cached['voce'], $wpl, (string) $cached['promossa']);
        return $this->busta('catalog.get', 'OK', $locale, (int) $cached['revisione'], $data, $data['limiti'], [], $this->provenienza($p, 'proiezione_pubblica'));
    }

    private function alternativa(array $p, string $id): ?array
    {
        foreach ($p['corrente'] as $v) {
            foreach ($v['alternative'] ?? [] as $a) { if (($a['id'] ?? null) === $id) { return $a; } }
        }
        return null;
    }

    private function confronta(array $p, array $in): array
    {
        $rows = []; $withSource = 0;
        foreach ($in['product_ids'] as $pid) {
            $facts = [];
            if ($this->visibile($pid, $p)) {
                $v = $p['corrente'][$pid];
                foreach ($in['facts'] as $f) {
                    $x = $v['fatti'][$f] ?? null;
                    if (is_array($x) && is_array($x['fonte'] ?? null)) { $facts[$f] = ['valore' => $x['valore'], 'fonte' => $x['fonte']]; ++$withSource; }
                    else { $facts[$f] = self::IGNOTO; }
                }
                $rows[] = ['product_id' => $pid, 'tipo' => 'catalogo', 'stato' => 'PUBBLICO', 'release' => $v['release'], 'name' => $v['nome'], 'fatti' => $facts];
                continue;
            }
            $alt = $this->alternativa($p, $pid);
            $source = is_array($alt) ? ($alt['fonte'] ?? null) : null;
            foreach ($in['facts'] as $f) {
                if (is_array($source) && array_key_exists($f, $alt['fatti'] ?? [])) { $facts[$f] = ['valore' => $alt['fatti'][$f], 'fonte' => $source]; ++$withSource; }
                else { $facts[$f] = ['stato' => 'UNKNOWN', 'motivo' => 'fonte_assente']; }
            }
            $rows[] = ['product_id' => $pid, 'tipo' => is_array($alt) ? 'alternativa' : 'sconosciuto',
                'stato' => is_array($source) ? 'CON_FONTE' : 'UNKNOWN', 'release' => null, 'name' => null, 'fatti' => $facts];
        }
        return $this->busta('catalog.compare', 'OK', $in['locale'], (int) $p['revisione'],
            ['prodotti' => $rows, 'fatti_con_fonte' => $withSource, 'rating' => null, 'classifica' => null, 'primato' => null,
                'primato_stato' => 'NON_VERIFICABILE', 'conflitto_interessi' => 'gestore_vende_prodotti_factory'],
            ['NO_RANKING_GUARANTEE', 'CONFLITTO_DI_INTERESSI_DICHIARATO', 'SOLA_LETTURA'], [], $this->provenienza($p, 'fatti_con_fonte'));
    }

    /** Requires and tested are separate statements; only a recorded combination with its proof is verified. */
    private function compatibilita(array $p, array $in): array
    {
        $pid = $in['product_id']; $locale = $in['locale']; $rev = (int) $p['revisione'];
        if (!$this->visibile($pid, $p)) { return $this->errore('catalog.compatibility', $locale, 'NOT_FOUND', $rev); }
        $v = $p['corrente'][$pid];
        if (isset($in['release']) && $in['release'] !== $v['release']) {
            $r = Proiezione::voce($p, $pid, $in['release']);
            if ($r['stato'] !== 'OK') { return $this->errore('catalog.compatibility', $locale, $r['stato'] === 'NON_VERIFICABILE' ? 'NON_VERIFICABILE' : 'NOT_FOUND', $rev); }
            $v = $r['voce'];
        }
        $c = $v['compatibilita']; $readme = $v['readme'];
        $data = ['product_id' => $pid, 'release' => $v['release'], 'wordpress' => $in['wordpress'], 'woocommerce' => $in['woocommerce'],
            'translation_plugin' => $in['translation_plugin'] ?? null, 'requires_wp' => $c['requires_wp'] ?? null,
            'tested_wp' => $c['tested_wp'], 'tested_wc' => $c['tested_wc'], 'combinazione' => 'UNKNOWN', 'esito' => 'UNKNOWN',
            'motivo' => 'combinazione_non_osservata', 'prova' => null];
        $tested = is_string($readme['tested_up_to'] ?? null) ? $readme['tested_up_to'] : null;
        $requires = is_string($readme['requires_wp'] ?? null) ? $readme['requires_wp'] : null;
        $conflict = ($requires !== null && $requires !== ($c['requires_wp'] ?? null))
            || ($tested !== null && array_filter($c['tested_wp'], static fn(string $x): bool => $x === $tested || str_starts_with($x, $tested . '.')) === []);
        if ($conflict) {
            $data['esito'] = 'NON_VERIFICABILE'; $data['motivo'] = 'fonti_in_conflitto';
        } else {
            foreach ($c['combinazioni'] as $row) {
                if (is_array($row) && ($row['wordpress'] ?? null) === $in['wordpress'] && ($row['woocommerce'] ?? null) === $in['woocommerce']
                    && ($row['translation_plugin'] ?? null) === ($in['translation_plugin'] ?? null)
                    && ($row['zip_sha256'] ?? null) === $v['zip_sha256'] && is_string($row['prova'] ?? null) && $row['prova'] !== '') {
                    $data['combinazione'] = 'VERIFICATA'; $data['esito'] = 'VERIFICATA_NELLA_COMBINAZIONE'; $data['motivo'] = null; $data['prova'] = $row['prova'];
                    break;
                }
            }
        }
        return $this->busta('catalog.compatibility', 'OK', $locale, $rev, $data, ['REQUIRES_E_TESTED_SEPARATI', 'SOLA_LETTURA'], [], $this->provenienza($p, 'compatibilita_dichiarata'));
    }
}
