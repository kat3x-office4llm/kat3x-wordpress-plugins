<?php
declare(strict_types=1);
namespace Kat3x\StoreCatalog;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The plugin's own state, never shop data: a derived projection of approved
 * releases (option kat3x_store_catalog_proiezione, autoload off) and a technical
 * cache (transients kat3x_store_catalog_cache_<locale>). It changes only through
 * WP-CLI or the admin screen, both with capability and nonce, never through a
 * public read. No cron, no log, no outgoing connection.
 */
final class Proiezione
{
    public const OPZIONE = 'kat3x_store_catalog_proiezione';
    public const CACHE = 'kat3x_store_catalog_cache_';
    /** Language registry (option kat3x_store_catalog_lingue, autoload off); no fixed list of languages in code. */
    public const OPZIONE_LINGUE = 'kat3x_store_catalog_lingue';
    public const REGISTRO_INIZIALE = ['schema' => 's04.lingue/0.1', 'nome' => 'kat3x-store-catalog lingue', 'versione' => '0.1.0', 'lingue' => [
        ['codice' => 'en', 'locale_wp' => 'en_US', 'direzione' => 'ltr', 'ripiego' => null],
        ['codice' => 'it', 'locale_wp' => 'it_IT', 'direzione' => 'ltr', 'ripiego' => 'en'],
        ['codice' => 'de', 'locale_wp' => 'de_DE', 'direzione' => 'ltr', 'ripiego' => 'en'],
        ['codice' => 'fr', 'locale_wp' => 'fr_FR', 'direzione' => 'ltr', 'ripiego' => 'en'],
        ['codice' => 'es', 'locale_wp' => 'es_ES', 'direzione' => 'ltr', 'ripiego' => 'en']]];
    private const CODICE = '/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/D';
    private const LOCALE_WP = '/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D';
    /** S08 interface: release_approved is read through this filter (null = not approved). */
    public const FILTRO_APPROVAZIONE = 'kat3x_store_catalog_release_approvata';
    /** S07 interface: every event leaves through this action, common envelope of registry 0.2. */
    public const AZIONE_EVENTO = 'kat3x_store_catalog_evento';
    public const ID = '/^[A-Za-z0-9][A-Za-z0-9:._-]{0,99}$/D';
    private const VERSIONE = '/^\d+\.\d+\.\d+$/D';
    private const SHA = '/^[0-9a-f]{64}$/D';
    private const CAMPI_TESTO = ['problema', 'cosa_fa', 'cosa_non_fa', 'esempio', 'requisiti'];

    public static function vuota(): array
    {
        return ['schema' => 's04.proiezione/0.1', 'revisione' => 0, 'corrente' => [], 'precedente' => null,
            'candidati' => [], 'ritirati' => [], 'eventi' => [], 'woo' => [], 'lingue_testi' => []];
    }

    public static function leggi(): array
    {
        $value = get_option(self::OPZIONE, null);
        return is_array($value) && ($value['schema'] ?? null) === 's04.proiezione/0.1' ? $value + self::vuota() : self::vuota();
    }

    private static function salva(array $p): void { update_option(self::OPZIONE, $p, false); }

    public static function svuotaCache(): void
    {
        foreach (self::locali() as $locale) { delete_transient(self::CACHE . $locale); }
    }

    public static function registroLingue(): array
    {
        $r = get_option(self::OPZIONE_LINGUE, null);
        return is_array($r) && ($r['schema'] ?? null) === 's04.lingue/0.1' && is_array($r['lingue'] ?? null) ? $r : self::REGISTRO_INIZIALE;
    }

    public static function locali(): array { return array_values(array_column(self::registroLingue()['lingue'], 'locale_wp')); }

    /** A language of the registry, found by BCP47 code or WordPress locale; null when it is not in the registry. */
    public static function lingua(string $code): ?array
    {
        $n = strtolower(str_replace('_', '-', $code));
        foreach (self::registroLingue()['lingue'] as $l) {
            if (is_array($l) && ($n === strtolower((string) ($l['codice'] ?? '')) || $n === strtolower(str_replace('_', '-', (string) ($l['locale_wp'] ?? ''))))) { return $l; }
        }
        return null;
    }

    /**
     * Language package s04.lingua/0.1 from the localisation component: registry entry plus texts,
     * checked by sha256. Loading it needs no code change; the plugin never translates by itself.
     */
    public static function caricaLingua(string $raw, string $sha): array
    {
        if (preg_match(self::SHA, $sha) !== 1 || !hash_equals($sha, hash('sha256', $raw))) { return self::rifiuto('pacchetto_sha_diverso'); }
        $l = json_decode($raw, true);
        if (!is_array($l) || ($l['schema'] ?? null) !== 's04.lingua/0.1') { return self::rifiuto('schema_diverso'); }
        $codice = $l['codice'] ?? null; $locale = $l['locale_wp'] ?? null; $ripiego = $l['ripiego'] ?? null;
        if (!is_string($codice) || preg_match(self::CODICE, $codice) !== 1 || !is_string($locale) || preg_match(self::LOCALE_WP, $locale) !== 1
            || !in_array($l['direzione'] ?? null, ['ltr', 'rtl'], true) || !is_string($l['release'] ?? null) || preg_match(self::VERSIONE, $l['release']) !== 1
            || ($ripiego !== null && (!is_string($ripiego) || self::lingua($ripiego) === null)) || !is_array($l['testi'] ?? null)) {
            return self::rifiuto('pacchetto_lingua_invalido');
        }
        $r = self::registroLingue();
        $r['lingue'] = array_values(array_filter($r['lingue'], static fn($x): bool => is_array($x) && ($x['codice'] ?? null) !== $codice));
        $r['lingue'][] = ['codice' => $codice, 'locale_wp' => $locale, 'direzione' => $l['direzione'], 'ripiego' => $ripiego, 'release' => $l['release'], 'sha256' => $sha];
        update_option(self::OPZIONE_LINGUE, $r, false);
        $p = self::leggi();
        $n = 0;
        foreach ($l['testi'] as $pid => $t) {
            if (!is_string($pid) || preg_match(self::ID, $pid) !== 1 || !is_array($t)) { continue; }
            foreach (self::CAMPI_TESTO as $k) { $p['lingue_testi'][$locale][$pid][$k] = is_string($t[$k] ?? null) ? $t[$k] : ''; }
            ++$n;
        }
        self::salva($p);
        self::svuotaCache();
        return ['esito' => 'LINGUA_CARICATA', 'codice' => $codice, 'locale_wp' => $locale, 'prodotti' => $n];
    }

    public static function daCache(string $locale, string $key): ?array
    {
        $all = get_transient(self::CACHE . $locale);
        return is_array($all) && isset($all[$key]) && is_array($all[$key]) ? $all[$key] : null;
    }

    public static function inCache(string $locale, string $key, array $value): void
    {
        $all = get_transient(self::CACHE . $locale);
        $all = is_array($all) && count($all) < 200 ? $all : [];
        $all[$key] = $value;
        set_transient(self::CACHE . $locale, $all, HOUR_IN_SECONDS);
    }

    /** Exposure check of a release: never purchasable without the exit gate and matching digests. */
    public static function esposizione(array $m): array
    {
        $stato = $m['stato'] ?? '';
        $gate = $m['cancello']['verdetto'] ?? 'assente';
        if ($stato === 'dossier') { return ['esponibile' => false, 'motivo' => 'solo_dossier']; }
        if ($stato !== 'release' || $gate === 'assente') { return ['esponibile' => false, 'motivo' => 'gate_non_dimostrato']; }
        if ($gate !== 'vendibile') { return ['esponibile' => false, 'motivo' => 'vendibilita_non_dimostrata']; }
        if (($m['cancello']['zip_sha256'] ?? null) !== ($m['zip']['sha256'] ?? '')) { return ['esponibile' => false, 'motivo' => 'digest_discordante']; }
        return ['esponibile' => true, 'motivo' => null];
    }

    private static function rifiuto(string $motivo, array $extra = []): array
    {
        return ['esito' => 'RIFIUTATA', 'motivo' => $motivo, 'esponibile' => false] + $extra;
    }

    private static function stringa(mixed $v, int $max): bool { return is_string($v) && $v !== '' && strlen($v) <= $max; }

    private static function listaStringhe(mixed $v): bool
    {
        if (!is_array($v) || !array_is_list($v)) { return false; }
        foreach ($v as $x) { if (!self::stringa($x, 100)) { return false; } }
        return true;
    }

    private static function valida(array $m): ?string
    {
        if (($m['schema'] ?? null) !== 's04.release/0.1') { return 'schema_diverso'; }
        if (!is_string($m['product_id'] ?? null) || preg_match(self::ID, $m['product_id']) !== 1) { return 'product_id_invalido'; }
        if (!is_string($m['release'] ?? null) || preg_match(self::VERSIONE, $m['release']) !== 1) { return 'release_invalida'; }
        if (!self::stringa($m['nome'] ?? null, 100) || !self::stringa($m['slug'] ?? null, 100)) { return 'nome_invalido'; }
        if (!in_array($m['stato'] ?? null, ['release', 'in_costruzione', 'dossier'], true)) { return 'stato_invalido'; }
        if (!is_array($m['zip'] ?? null) || !is_string($m['zip']['sha256'] ?? null) || preg_match(self::SHA, $m['zip']['sha256']) !== 1) { return 'zip_invalido'; }
        $g = $m['cancello'] ?? null;
        if (!is_array($g) || !in_array($g['verdetto'] ?? null, ['vendibile', 'non_vendibile', 'assente'], true)) { return 'cancello_invalido'; }
        if (($g['zip_sha256'] ?? null) !== null && (!is_string($g['zip_sha256']) || preg_match(self::SHA, $g['zip_sha256']) !== 1)) { return 'cancello_invalido'; }
        $c = $m['compatibilita'] ?? null;
        if (!is_array($c) || !self::listaStringhe($c['tested_wp'] ?? null) || !self::listaStringhe($c['tested_wc'] ?? null)
            || !is_array($c['combinazioni'] ?? null) || !array_is_list($c['combinazioni'])
            || (($c['requires_wp'] ?? null) !== null && !self::stringa($c['requires_wp'], 32))) { return 'compatibilita_invalida'; }
        if (!is_array($m['readme'] ?? null)) { return 'readme_invalido'; }
        return null;
    }

    /** Only the allowlisted content of s04.contenuti/0.1 is kept; everything else is dropped. */
    private static function contenuti(array $c): array
    {
        $out = ['testi' => [], 'problemi' => [], 'fatti' => [], 'guide' => [], 'knowledge' => [], 'funzioni' => [],
            'directory' => ['stato' => 'non_inviato', 'approvato' => false], 'alternative' => []];
        foreach ((array) ($c['testi'] ?? []) as $locale => $t) {
            if (!is_string($locale) || preg_match(self::LOCALE_WP, $locale) !== 1 || !is_array($t)) { continue; }
            foreach (self::CAMPI_TESTO as $k) { $out['testi'][$locale][$k] = is_string($t[$k] ?? null) ? $t[$k] : ''; }
        }
        foreach ((array) ($c['problemi'] ?? []) as $x) { if (is_string($x) && preg_match(self::ID, $x) === 1) { $out['problemi'][] = $x; } }
        foreach ((array) ($c['fatti'] ?? []) as $release => $facts) {
            if (!is_array($facts)) { continue; }
            foreach ($facts as $key => $fact) {
                if (is_string($key) && preg_match('/^[a-z0-9_-]{1,40}$/D', $key) === 1 && is_array($fact) && is_scalar($fact['valore'] ?? null)) {
                    $out['fatti'][(string) $release][$key] = ['valore' => $fact['valore'], 'fonte' => self::fonte($fact['fonte'] ?? null)];
                }
            }
        }
        foreach ((array) ($c['guide'] ?? []) as $release => $g) {
            if (is_array($g)) { $out['guide'][(string) $release] = ['release' => (string) ($g['release'] ?? ''), 'url' => (string) ($g['url'] ?? '')]; }
        }
        foreach ((array) ($c['knowledge'] ?? []) as $release => $k) { $out['knowledge'][(string) $release] = $k === 'PRESENTE' ? 'PRESENTE' : 'ASSENTE'; }
        foreach ((array) ($c['funzioni'] ?? []) as $release => $list) {
            if (self::listaStringhe($list)) { $out['funzioni'][(string) $release] = $list; }
        }
        if (is_array($c['directory'] ?? null)) {
            $out['directory'] = ['stato' => is_string($c['directory']['stato'] ?? null) ? $c['directory']['stato'] : 'non_inviato',
                'approvato' => ($c['directory']['approvato'] ?? false) === true];
        }
        foreach ((array) ($c['alternative'] ?? []) as $a) {
            if (!is_array($a) || !is_string($a['id'] ?? null) || preg_match(self::ID, $a['id']) !== 1) { continue; }
            $facts = [];
            foreach ((array) ($a['fatti'] ?? []) as $key => $value) { if (is_string($key) && is_scalar($value)) { $facts[$key] = $value; } }
            $out['alternative'][] = ['id' => $a['id'], 'fonte' => self::fonte($a['fonte'] ?? null), 'fatti' => $facts];
        }
        return $out;
    }

    /** Public source reference: identifier, revision, digest and a public locator, never an internal path. */
    public static function fonte(mixed $f): ?array
    {
        if (!is_array($f) || !self::stringa($f['source_id'] ?? null, 100) || !is_string($f['source_digest'] ?? null)
            || preg_match(self::SHA, $f['source_digest']) !== 1) { return null; }
        $locator = is_string($f['locator'] ?? null) && preg_match('~^(?:https://|synthetic:)[^\s<>"]{1,200}$~D', $f['locator']) === 1 ? $f['locator'] : null;
        return ['source_id' => $f['source_id'], 'source_revision' => is_string($f['source_revision'] ?? null) ? $f['source_revision'] : null,
            'source_digest' => $f['source_digest'], 'locator' => $locator];
    }

    /** release_candidate_received: the candidate is stored and never published by itself. */
    public static function importa(string $raw, string $sha, string $contenutiRaw = '', string $eventId = ''): array
    {
        if (preg_match(self::SHA, $sha) !== 1 || !hash_equals($sha, hash('sha256', $raw))) { return self::rifiuto('manifest_sha_diverso'); }
        $m = json_decode($raw, true);
        $c = $contenutiRaw === '' ? [] : json_decode($contenutiRaw, true);
        if (!is_array($m) || !is_array($c)) { return self::rifiuto('json_invalido'); }
        $errore = self::valida($m);
        if ($errore !== null) { return self::rifiuto($errore); }
        $esposizione = self::esposizione($m);
        if ($esposizione['motivo'] === 'solo_dossier') { return self::rifiuto('solo_dossier', ['product_id' => $m['product_id']]); }
        $digest = hash('sha256', $sha . '|' . hash('sha256', $contenutiRaw));
        $eventId = $eventId === '' ? 'evt:' . substr($digest, 0, 32) : $eventId;
        if (preg_match(self::ID, $eventId) !== 1) { return self::rifiuto('evento_invalido'); }
        $p = self::leggi();
        if (isset($p['eventi'][$eventId])) {
            return hash_equals((string) $p['eventi'][$eventId], $digest)
                ? ['esito' => 'GIA_RICEVUTA', 'product_id' => $m['product_id'], 'release' => $m['release']] + $esposizione
                : self::rifiuto('evento_in_conflitto');
        }
        $p['candidati'][$m['product_id']][$m['release']] = ['manifest' => $m, 'manifest_sha256' => $sha, 'contenuti' => self::contenuti($c)];
        $p['eventi'][$eventId] = $digest;
        self::salva($p);
        self::evento('release_candidate_received', $m['product_id'], $m['release'],
            ['source_revision' => (string) $p['revisione'], 'digest' => $sha, 'approval_ref' => null]);
        return ['esito' => 'RICEVUTA', 'product_id' => $m['product_id'], 'release' => $m['release']] + $esposizione;
    }

    public static function approvazione(string $pid, string $release, string $zip): ?string
    {
        $ref = apply_filters('kat3x_store_catalog_release_approvata', null, $pid, $release, $zip);
        return is_string($ref) && $ref !== '' ? $ref : null;
    }

    /** One release as a public entry, if gate, digests and S08 approval all hold. */
    public static function voce(array $p, string $pid, string $release): array
    {
        $r = $p['candidati'][$pid][$release] ?? null;
        if (!is_array($r)) { return ['stato' => 'ASSENTE']; }
        $m = $r['manifest']; $c = $r['contenuti'];
        if (($m['stato'] ?? '') !== 'release' || ($m['cancello']['verdetto'] ?? '') !== 'vendibile') { return ['stato' => 'NON_QUALIFICATA']; }
        if (($m['cancello']['zip_sha256'] ?? null) !== $m['zip']['sha256']) { return ['stato' => 'NON_VERIFICABILE']; }
        $ref = self::approvazione($pid, $release, $m['zip']['sha256']);
        if ($ref === null) { return ['stato' => 'NON_APPROVATA']; }
        $knowledge = ($c['knowledge'][$release] ?? 'ASSENTE') === 'PRESENTE' ? 'PRESENTE' : 'ASSENTE';
        return ['stato' => 'OK', 'voce' => [
            'product_id' => $pid, 'slug' => $m['slug'], 'nome' => $m['nome'], 'release' => $release,
            'zip_sha256' => $m['zip']['sha256'], 'manifest_sha256' => $r['manifest_sha256'], 'approval_ref' => $ref,
            'qualification_ref' => $m['cancello']['verdetto_sha256'] ?? null,
            'problemi' => $c['problemi'], 'testi' => $c['testi'], 'fatti' => $c['fatti'][$release] ?? [],
            'guida' => $c['guide'][$release] ?? null,
            'download' => ['release' => $release, 'zip_sha256' => $m['zip']['sha256']],
            'compatibilita' => $m['compatibilita'], 'readme' => $m['readme'],
            'knowledge' => $knowledge, 'funzioni' => $knowledge === 'PRESENTE' ? ($c['funzioni'][$release] ?? []) : 'NON_VERIFICABILE',
            'directory' => $c['directory'], 'alternative' => $c['alternative'],
            'lingue' => array_keys($c['testi'])]];
    }

    /** Page, guide and download must name the same release and the same ZIP. */
    public static function coerente(array $v): bool
    {
        if (($v['download']['release'] ?? null) !== $v['release'] || ($v['download']['zip_sha256'] ?? null) !== $v['zip_sha256']) { return false; }
        $g = $v['guida'];
        return $g === null || (is_array($g) && ($g['release'] ?? null) === $v['release'] && is_string($g['url'] ?? null)
            && preg_match('~^(?:https://|synthetic:)[^\s<>"]{1,200}$~D', $g['url']) === 1);
    }

    private static function fotoWoo(string $pid): ?array
    {
        $w = Woo::leggi($pid);
        return $w === null ? null : ['esiste' => ($w['esiste'] ?? false) === true, 'pubblico' => ($w['pubblico'] ?? false) === true];
    }

    /** Staging, coherence check, then one pointer switch. A failed update keeps the previous coherent entry. */
    public static function promuovi(): array
    {
        $p = self::leggi();
        $staging = []; $falliti = [];
        foreach ($p['candidati'] as $pid => $releases) {
            $pid = (string) $pid;
            if (in_array($pid, $p['ritirati'], true)) { continue; }
            $versions = array_map('strval', array_keys($releases));
            usort($versions, static fn(string $a, string $b): int => version_compare($b, $a));
            foreach ($versions as $release) {
                $v = self::voce($p, $pid, $release);
                if ($v['stato'] !== 'OK') { continue; }
                if (!self::coerente($v['voce'])) {
                    $falliti[] = $pid;
                    if (isset($p['corrente'][$pid])) { $staging[$pid] = $p['corrente'][$pid]; }
                    break;
                }
                $staging[$pid] = $v['voce'];
                break;
            }
        }
        ksort($staging, SORT_STRING);
        foreach ($falliti as $pid) {
            self::evento('catalog_sync_failed', $pid, $p['corrente'][$pid]['release'] ?? null,
                ['source_revision' => (string) $p['revisione'], 'digest' => null, 'approval_ref' => null]);
        }
        if ($staging === $p['corrente']) {
            return ['esito' => $falliti ? 'SYNC_FAILED' : 'INVARIATA', 'revisione' => $p['revisione'], 'falliti' => $falliti];
        }
        $before = $p['corrente'];
        $p['precedente'] = ['revisione' => $p['revisione'], 'corrente' => $before];
        $p['corrente'] = $staging;
        $p['revisione'] = (int) $p['revisione'] + 1;
        foreach (array_keys($staging) as $pid) { $p['woo'][$pid] = self::fotoWoo((string) $pid); }
        self::salva($p);
        self::svuotaCache();
        foreach ($staging as $pid => $v) {
            if (($before[$pid] ?? null) !== $v) {
                self::evento('catalog_projection_changed', (string) $pid, $v['release'],
                    ['source_revision' => (string) $p['revisione'], 'digest' => $v['zip_sha256'], 'approval_ref' => $v['approval_ref']]);
            }
        }
        foreach (array_diff(array_keys($before), array_keys($staging)) as $pid) {
            self::evento('catalog_product_withdrawn', (string) $pid, $before[$pid]['release'] ?? null,
                ['source_revision' => (string) $p['revisione'], 'digest' => null, 'approval_ref' => null]);
        }
        return ['esito' => $falliti ? 'PROMOSSA_IN_PARTE' : 'PROMOSSA', 'revisione' => $p['revisione'], 'falliti' => $falliti];
    }

    /** Back to the previous coherent revision when the current one is not coherent. */
    public static function ripristina(): array
    {
        $p = self::leggi();
        $incoerenti = array_keys(array_filter($p['corrente'], static fn($v): bool => !is_array($v) || !self::coerente($v)));
        self::svuotaCache();
        if ($incoerenti === []) { return ['esito' => 'COERENTE', 'revisione' => $p['revisione']]; }
        if (!is_array($p['precedente'])) { return self::rifiuto('nessuna_revisione_precedente'); }
        $p['corrente'] = $p['precedente']['corrente'];
        $p['precedente'] = null;
        $p['revisione'] = (int) $p['revisione'] + 1;
        self::salva($p);
        self::svuotaCache();
        foreach ($p['corrente'] as $pid => $v) {
            self::evento('catalog_projection_restored', (string) $pid, $v['release'] ?? null,
                ['source_revision' => (string) $p['revisione'], 'digest' => $v['zip_sha256'] ?? null, 'approval_ref' => $v['approval_ref'] ?? null]);
        }
        return ['esito' => 'RIPRISTINATA', 'revisione' => $p['revisione']];
    }

    /** catalog_product_withdrawn: withdrawal wins over every cache. */
    public static function ritira(string $pid): array
    {
        if (preg_match(self::ID, $pid) !== 1) { return self::rifiuto('product_id_invalido'); }
        $p = self::leggi();
        $release = $p['corrente'][$pid]['release'] ?? null;
        if (!in_array($pid, $p['ritirati'], true)) { $p['ritirati'][] = $pid; }
        unset($p['corrente'][$pid]);
        $p['revisione'] = (int) $p['revisione'] + 1;
        self::salva($p);
        self::svuotaCache();
        self::evento('catalog_product_withdrawn', $pid, $release, ['source_revision' => (string) $p['revisione'], 'digest' => null, 'approval_ref' => null]);
        return ['esito' => 'RITIRATO', 'revisione' => $p['revisione']];
    }

    /** Common envelope of registry 0.2; no user, order or customer data. */
    public static function evento(string $name, string $pid, ?string $release, array $corpo): void
    {
        do_action('kat3x_store_catalog_evento', [
            'event_id' => wp_generate_uuid4(), 'event_name' => $name, 'event_version' => '0.1',
            'occurred_at' => gmdate('Y-m-d\TH:i:s\Z'), 'producer' => 'S04',
            'ambiente' => function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production',
            'product_ref' => $pid, 'release' => $release, 'consent_state' => 'non_applicabile',
            'correlazione_opaca' => hash('sha256', $name . '|' . $pid . '|' . (string) $release . '|' . (string) ($corpo['source_revision'] ?? '')),
            'copertura' => 'completa',
            'corpo' => ['source_revision' => $corpo['source_revision'] ?? null, 'digest' => $corpo['digest'] ?? null, 'approval_ref' => $corpo['approval_ref'] ?? null],
        ]);
    }
}
