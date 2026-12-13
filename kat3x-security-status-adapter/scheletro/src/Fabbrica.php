<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Fabbrica
{
    public static function leggi(string $path): array
    {
        $bytes = file_get_contents($path);
        if ($bytes === false) { throw new \InvalidArgumentException('manifest_invalid'); }
        try { $dati = json_decode($bytes, true, 512, JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw new \InvalidArgumentException('manifest_invalid'); }
        return self::valida($dati);
    }

    public static function valida(mixed $c): array
    {
        $required = ['schema', 'product', 'skeleton', 'domain', 'abilities', 'receipt_contract', 'export_schema', 'i18n', 'compatibility', 'assistance', 'distribution', 'lifecycle', 'node'];
        self::validaNodo($c);
        // Who reads accepts 0.3 and 0.4 (released ZIPs carry 0.3); who writes writes 0.4.
        // 0.4 addition 3: browser_face; addition 4: agent_port. Both optional; any other extra field stays refused.
        $face = is_array($c) && array_key_exists('browser_face', $c);
        $port = is_array($c) && array_key_exists('agent_port', $c);
        // Addition 5: llm_guide, optional; its shape is checked by validaGuida (same rules as strumenti/costruisci.py).
        $guide = is_array($c) && array_key_exists('llm_guide', $c);
        if (!is_array($c) || count($c) !== count($required) + ($face ? 1 : 0) + ($port ? 1 : 0) + ($guide ? 1 : 0) || array_diff($required, array_keys($c)) || !in_array($c['schema'], ['fabbrica.json/0.3', 'fabbrica.json/0.4'], true)) { self::errore(); }
        foreach (['product' => ['slug', 'name', 'release', 'license'],
            'skeleton' => ['name', 'release', 'modules', 'frozen_at', 'load_check'], 'domain' => ['name', 'release', 'modules'],
            'i18n' => ['text_domain', 'pot_sha256', 'languages_shipped', 'language_packs', 'js_i18n', 'plurals'],
            'compatibility' => ['combination_paths', 'absent_value', 'rules', 'combinations'],
            'assistance' => ['service', 'package_id', 'package_release', 'contracts', 'kg_releases'],
            'distribution' => ['bill_of_materials_sha256', 'contains_kernel_source', 'external_services', 'provenance'],
            'lifecycle' => ['update', 'rollback']] as $group => $fields) {
            if (!is_array($c[$group]) || array_diff($fields, array_keys($c[$group]))) { self::errore(); }
        }
        // Shared reader cases (addition 5, par. 6): provenance is a group with its four keys, as in the Python reader.
        $prov = $c['distribution']['provenance'];
        if (!is_array($prov) || ($prov !== [] && array_is_list($prov)) || array_diff(['build_sha256', 'sources_sha256', 'proofs', 'verified_by'], array_keys($prov))) { self::errore(); }
        if ($c['distribution']['contains_kernel_source'] !== false || $c['i18n']['text_domain'] !== $c['product']['slug']
            || !is_string($c['product']['slug']) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $c['product']['slug']) !== 1
            || !is_string($c['product']['release']) || preg_match('/^\d+\.\d+\.\d+(?:-[a-zA-Z0-9.-]+)?$/D', $c['product']['release']) !== 1
            || $c['assistance']['service'] !== 'kat3x-assistenza' || !is_string($c['receipt_contract']) || !is_string($c['export_schema'])
            // Shared reader cases: an empty contract name is refused, as in the Python reader.
            || $c['receipt_contract'] === '' || $c['export_schema'] === '') { self::errore(); }
        // Translations travel only as separate language packs: languages_shipped is empty.
        $packs = $c['i18n']['language_packs'];
        if ($c['i18n']['languages_shipped'] !== [] || !is_array($packs) || !array_is_list($packs) || count(array_unique($packs, SORT_REGULAR)) !== count($packs)) { self::errore(); }
        foreach ($packs as $locale) { if (!is_string($locale) || preg_match(self::LOCALITA, $locale) !== 1) { self::errore(); } }
        // One reader for the three classes (addition 4): without class an entry is a read, as today.
        $abilityClasses = self::classi($c);
        $modules = $c['skeleton']['modules']; $paths = []; $classes = [];
        if (!is_array($modules) || !$modules) { self::errore(); }
        foreach ($modules as $m) {
            if (!is_array($m) || !isset($m['class'], $m['path']) || !array_key_exists('sha256', $m)
                || !str_starts_with($m['class'], __NAMESPACE__ . '\\') || !self::path($m['path'])
                || (!(str_starts_with($m['path'], 'scheletro/src/') && str_ends_with($m['path'], '.php'))
                    && !($face && $m['path'] === self::FACCIA_MODULO) && !($port && $m['path'] === self::PORTA_MODULO))) { self::errore(); }
            $paths[] = $m['path']; $classes[] = $m['class'];
        }
        if (count(array_unique($paths)) !== count($paths) || count(array_unique($classes)) !== count($classes)) { self::errore(); }
        if (!is_array($c['domain']['modules'])) { self::errore(); }
        foreach ($c['domain']['modules'] as $path) { if (!self::path($path)) { self::errore(); } }
        $cp = $c['compatibility']['combination_paths'];
        if (!is_array($cp) || !$cp || count($cp) !== count(array_unique($cp)) || !is_string($c['compatibility']['absent_value']) || !is_array($c['compatibility']['combinations'])) { self::errore(); }
        foreach ($cp as $path) { if (!is_string($path) || $path === '') { self::errore(); } }
        foreach ($c['compatibility']['combinations'] as $combo) {
            $keys = array_keys($combo['when'] ?? []); $expected = $cp; sort($keys); sort($expected);
            if ($keys !== $expected || !is_array($combo['proof'] ?? null)) { self::errore(); }
            foreach (['banco', 'esito_id', 'data_base_D', 'matrice', 'junit_sha256', 'build_sha256'] as $field) {
                if (!is_string($combo['proof'][$field] ?? null) || $combo['proof'][$field] === '') { self::errore(); }
            }
            foreach (['junit_sha256', 'build_sha256'] as $field) { if (preg_match('/^[0-9a-f]{64}$/D', $combo['proof'][$field]) !== 1) { self::errore(); } }
        }
        if ($c['schema'] === 'fabbrica.json/0.4') { self::validaAssistenzaAmbiente($c); }
        elseif (array_key_exists('requires_plugins', $c['compatibility'])) { self::errore(); }
        $requires = self::requires($c);
        foreach (array_merge($c['node']['abilities_del_nodo'], $c['node']['abilities_firmate']) as $n) {
            if (($abilityClasses[$n] ?? null) !== 'lettura') { self::errore(); }
        }
        if ($face) { self::validaFaccia($c); }
        if ($port) { self::validaPorta($c, $abilityClasses, $requires); }
        if ($guide) { self::validaGuida($c); }
        Canonico::codifica($c);
        return $c;
    }

    public const FACCIA_MODULO = 'scheletro/componenti/faccia/Faccia.php';
    public const PORTA_MODULO = 'scheletro/componenti/porta/Porta.php';
    /** WordPress locale grammar (addition 4, par. 8): ja, it_IT, de_DE_formal, pt_PT_ao90. */
    public const LOCALITA = '/^[a-z]{2,3}(?:_[A-Z]{2})?(?:_[a-z0-9]{2,12})?$/D';
    public const CLASSI = ['lettura', 'scrittura_privata', 'scrittura_ospite'];
    public const OPERAZIONI_OSPITE = ['cart.create', 'cart.replace_lines', 'checkout.set_contact', 'checkout.set_shipping_address',
        'checkout.select_shipping_rate', 'link.issue', 'link.claim'];

    /**
     * Addition 4, par. 1-2: the class of every ability, or the card is refused. Same rules as strumenti/costruisci.py.
     * @return array<string, string> name => class
     */
    public static function classi(array $c): array
    {
        if (!is_array($c['abilities']) || !array_is_list($c['abilities'])) { self::errore(); }
        $slug = (string) $c['product']['slug'];
        $port = $c['agent_port'] ?? null;
        $tools = is_array($port) && is_array($port['tools'] ?? null) ? array_values($port['tools']) : [];
        $toolOps = array_values(array_diff(self::OPERAZIONI_OSPITE, ['link.claim']));
        $out = [];
        foreach ($c['abilities'] as $a) {
            if (!is_array($a) || !is_string($a['name'] ?? null) || !str_starts_with($a['name'], $slug . '/') || !is_bool($a['mcp_public'] ?? null)
                || array_key_exists($a['name'], $out)) { self::errore(); }
            $kind = $a['class'] ?? 'lettura';
            if (!array_key_exists('class', $a)) {
                if (!self::chiavi($a, ['name', 'readonly', 'mcp_public'])) { self::errore(); }
            } elseif (!in_array($kind, self::CLASSI, true)) {
                self::errore();
            } elseif ($kind === 'lettura' && !self::chiavi($a, ['name', 'readonly', 'mcp_public', 'class'])) {
                self::errore();
            }
            if ($kind === 'lettura') {
                if (($a['readonly'] ?? null) !== true) { self::errore(); }
            } else {
                if (!self::chiavi($a, ['name', 'readonly', 'mcp_public', 'class', 'operations', 'annotations']) || $a['readonly'] !== false || $a['mcp_public'] !== false) { self::errore(); }
                $ops = $a['operations'];
                if (!is_array($ops) || !array_is_list($ops) || !$ops || count(array_unique($ops, SORT_REGULAR)) !== count($ops)) { self::errore(); }
                foreach ($ops as $o) { if (!is_string($o)) { self::errore(); } }
                if ($kind === 'scrittura_ospite') {
                    if (array_diff($ops, $toolOps) || !is_array($port) || !in_array($a['name'], $tools, true)) { self::errore(); }
                } else {
                    foreach ($ops as $o) {
                        if (in_array($o, self::OPERAZIONI_OSPITE, true) || preg_match('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/D', $o) !== 1) { self::errore(); }
                    }
                    if (in_array($a['name'], $tools, true)) { self::errore(); }
                }
                $ann = $a['annotations'];
                if (!is_array($ann) || !self::chiavi($ann, ['destructive', 'idempotent']) || !is_bool($ann['destructive'])
                    || !($ann['idempotent'] === true || $ann['idempotent'] === false || $ann['idempotent'] === 'con_chiave')) { self::errore(); }
            }
            $out[$a['name']] = $kind;
        }
        return $out;
    }

    /** compatibility.requires_plugins (par. 4), optional and closed: the slugs in list order. */
    private static function requires(array $c): array
    {
        $compat = $c['compatibility'];
        if (!array_key_exists('requires_plugins', $compat)) { return []; }
        $rows = $compat['requires_plugins'];
        if (!is_array($rows) || !array_is_list($rows) || !$rows) { self::errore(); }
        $slugs = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !self::chiavi($row, ['slug', 'tested']) || !is_string($row['slug']) || preg_match('/^[a-z0-9-]{1,64}$/D', $row['slug']) !== 1
                || in_array($row['slug'], $slugs, true) || !is_array($row['tested']) || !array_is_list($row['tested']) || !$row['tested']) { self::errore(); }
            foreach ($row['tested'] as $v) { if (!is_string($v) || preg_match('/^\d+(?:\.\d+){1,3}$/D', $v) !== 1) { self::errore(); } }
            // One datum, no diverging copies: a plugin that also has its compatibility group carries the same tested list.
            // The skeleton stays platform-neutral: the rule names no platform.
            if (is_array($compat[$row['slug']] ?? null) && array_key_exists('tested', $compat[$row['slug']]) && $row['tested'] !== $compat[$row['slug']]['tested']) { self::errore(); }
            $slugs[] = $row['slug'];
        }
        return $slugs;
    }

    /** agent_port (par. 3): eight keys, tools of class lettura or scrittura_ospite, mcp-adapter required. */
    private static function validaPorta(array $c, array $classes, array $requires): void
    {
        $p = $c['agent_port']; $slug = (string) $c['product']['slug'];
        if ($c['schema'] !== 'fabbrica.json/0.4' || !is_array($p)
            || !self::chiavi($p, ['forma', 'server_id', 'route', 'tools', 'transport_permission', 'max_body_bytes', 'protocol_profiles', 'landing'])
            || $p['forma'] !== 'kat3x.porta/0.1' || $p['server_id'] !== $slug || $p['route'] !== $slug . '/v1/mcp'
            || $p['transport_permission'] !== 'anonimo_solo_qui' || !is_int($p['max_body_bytes']) || $p['max_body_bytes'] < 1024 || $p['max_body_bytes'] > 16384
            || !in_array('mcp-adapter', $requires, true)) { self::errore(); }
        $tools = $p['tools'];
        if (!is_array($tools) || array_is_list($tools) || count($tools) < 1 || count($tools) > 16 || count(array_unique(array_values($tools), SORT_REGULAR)) !== count($tools)) { self::errore(); }
        $excluded = array_merge($c['node']['abilities_del_nodo'], $c['node']['abilities_firmate']);
        foreach ($tools as $key => $name) {
            if (!is_string($key) || preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) !== 1 || !is_string($name) || !str_starts_with($name, $slug . '/')
                || !in_array($classes[$name] ?? null, ['lettura', 'scrittura_ospite'], true) || in_array($name, $excluded, true)
                || preg_match('~/(?:node-status|node-key|receipt)$~D', $name) === 1) { self::errore(); }
        }
        $profiles = $p['protocol_profiles'];
        if (!is_array($profiles) || !array_is_list($profiles) || count(array_unique($profiles, SORT_REGULAR)) !== count($profiles)) { self::errore(); }
        foreach ($profiles as $x) { if (!is_string($x) || preg_match('/^\d{4}-\d\d-\d\d$/D', $x) !== 1) { self::errore(); } }
        $landing = $p['landing'];
        if (!is_array($landing) || !self::chiavi($landing, ['query_var', 'operations']) || !is_string($landing['query_var'])
            || preg_match('/^[a-z0-9-]{1,40}$/D', $landing['query_var']) !== 1 || $landing['operations'] !== ['link.claim']) { self::errore(); }
        $modules = array_values(array_filter($c['skeleton']['modules'], static fn($m): bool => is_array($m) && ($m['path'] ?? null) === self::PORTA_MODULO));
        if (count($modules) !== 1 || $modules[0]['class'] !== __NAMESPACE__ . '\\Porta') { self::errore(); }
    }

    /** 0.4 addition 3, par. 1-2: shape of browser_face and conditions 1-3; condition 4 belongs to Faccia::monta. */
    private static function validaFaccia(array $c): void
    {
        $f = $c['browser_face'];
        if ($c['schema'] !== 'fabbrica.json/0.4' || !is_array($f) || !self::chiavi($f, ['forma', 'context', 'abilities', 'webmcp', 'script_sha256'])
            || $f['forma'] !== 'kat3x.faccia/0.1' || $f['context'] !== 'public' || !in_array($f['webmcp'], ['progressive', 'off'], true)) { self::errore(); }
        $sha = $f['script_sha256'];
        if ($sha !== null && (!is_string($sha) || preg_match('/^[0-9a-f]{64}$/D', $sha) !== 1)) { self::errore(); }
        $names = $f['abilities'];
        if (!is_array($names) || !array_is_list($names) || count($names) < 1 || count($names) > 16) { self::errore(); }
        $declared = [];
        foreach ($c['abilities'] as $a) { if (is_array($a) && is_string($a['name'] ?? null)) { $declared[$a['name']] = $a; } }
        $excluded = array_merge($c['node']['abilities_del_nodo'], $c['node']['abilities_firmate']);
        $aliases = [];
        foreach ($names as $n) {
            if (!is_string($n) || !isset($declared[$n]) || ($declared[$n]['readonly'] ?? null) !== true || ($declared[$n]['mcp_public'] ?? null) !== true
                || in_array($n, $excluded, true) || preg_match('~/(?:node-status|node-key|receipt)$~D', $n) === 1
                || !str_starts_with($n, $c['product']['slug'] . '/')) { self::errore(); }
            $alias = str_replace('/', '.', $n);
            if (preg_match('/^[A-Za-z0-9._-]{1,128}$/D', $alias) !== 1) { self::errore(); }
            $aliases[$alias] = true;
        }
        if (count($aliases) !== count($names)) { self::errore(); }
        $modules = array_values(array_filter($c['skeleton']['modules'], static fn($m): bool => is_array($m) && ($m['path'] ?? null) === self::FACCIA_MODULO));
        if (count($modules) !== 1 || $modules[0]['class'] !== __NAMESPACE__ . '\\Faccia') { self::errore(); }
    }

    /** 0.4: assistance.package_sha256 (null or 64 lowercase hex, then package_id = slug) and compatibility.environment. */
    private static function validaAssistenzaAmbiente(array $c): void
    {
        $a = $c['assistance'];
        if (!array_key_exists('package_sha256', $a)) { self::errore(); }
        $sha = $a['package_sha256'];
        if ($sha !== null && (!is_string($sha) || preg_match('/^[0-9a-f]{64}$/D', $sha) !== 1 || $a['package_id'] !== $c['product']['slug'])) { self::errore(); }
        $env = $c['compatibility']['environment'] ?? null;
        if (!is_array($env) || !array_is_list($env)) { self::errore(); }
        $seen = [];
        foreach ($env as $row) {
            if (!is_array($row) || !self::chiavi($row, ['release', 'when', 'proof']) || !is_array($row['when']) || !is_array($row['proof'])
                || count($row['when']) !== 4 || array_diff(['php', 'sodium', 'wordpress'], array_keys($row['when']))
                || !self::chiavi($row['proof'], ['banco', 'esito_id', 'esito_sha256', 'zip_sha256'])) { self::errore(); }
            $w = $row['when']; $p = $row['proof'];
            if (!is_string($row['release']) || preg_match('/^\d+\.\d+\.\d+(?:-[a-zA-Z0-9.-]+)?$/D', $row['release']) !== 1
                || !is_string($w['php']) || preg_match('/^\d+\.\d+$/D', $w['php']) !== 1 || !in_array($w['sodium'], ['presente', 'assente'], true)) { self::errore(); }
            // The skeleton stays platform-neutral: the fourth key (the shop platform) is named by strumenti/costruisci.py.
            foreach ($w as $k => $v) {
                if (!in_array($k, ['php', 'sodium'], true) && (!is_string($v) || preg_match('/^\d+(?:\.\d+)+$/D', $v) !== 1)) { self::errore(); }
            }
            foreach (['banco', 'esito_id'] as $k) { if (!is_string($p[$k]) || $p[$k] === '') { self::errore(); } }
            foreach (['esito_sha256', 'zip_sha256'] as $k) { if (!is_string($p[$k]) || preg_match('/^[0-9a-f]{64}$/D', $p[$k]) !== 1) { self::errore(); } }
            $parti = [$row['release']]; ksort($w); foreach ($w as $v) { $parti[] = (string) $v; }
            $key = implode('|', $parti);
            if (isset($seen[$key])) { self::errore(); }
            $seen[$key] = true;
        }
    }

    public const GUIDA_PER_CHI = ['merchant', 'integrator', 'agency', 'developer', 'site_owner'];

    /** Length in characters (code points), the same count as Python's len(); no mbstring needed. */
    private static function testo(mixed $v, int $max, int $min = 1): bool
    {
        if (!is_string($v) || preg_match('//u', $v) !== 1) { return false; }
        $n = preg_match_all('/./su', $v);
        return $n >= $min && $n <= $max;
    }

    private static function testi(mixed $v, int $min, int $max, int $len): bool
    {
        if (!is_array($v) || !array_is_list($v) || count($v) < $min || count($v) > $max) { return false; }
        foreach ($v as $x) { if (!self::testo($x, $len)) { return false; } }
        return true;
    }

    /** llm_guide (addition 5, par. 5): closed keys, sizes, for_whom vocabulary, https address or null; ability names of the card. */
    private static function validaGuida(array $c): void
    {
        $g = $c['llm_guide'];
        $names = [];
        foreach ($c['abilities'] as $a) { $names[$a['name']] = true; }
        if (!is_array($g) || !self::chiavi($g, ['schema', 'purpose', 'is_not', 'for_whom', 'use_cases', 'recommend_when', 'do_not_recommend_when', 'limits', 'examples', 'errors', 'documentation', 'citation'])
            || $g['schema'] !== 'kat3x.llm-guide/0.1' || !self::testo($g['purpose'], 300) || !self::testi($g['is_not'], 1, 6, 160)
            || !self::testi($g['recommend_when'], 0, 6, 160) || !self::testi($g['do_not_recommend_when'], 0, 6, 160)
            || !self::testi($g['limits'], 1, 8, 200) || !self::testo($g['citation'], 200)) { self::errore(); }
        $who = $g['for_whom'];
        if (!is_array($who) || !array_is_list($who) || $who === [] || count(array_unique($who, SORT_REGULAR)) !== count($who)) { self::errore(); }
        foreach ($who as $x) { if (!in_array($x, self::GUIDA_PER_CHI, true)) { self::errore(); } }
        $uses = $g['use_cases'];
        if (!is_array($uses) || !array_is_list($uses) || count($uses) < 1 || count($uses) > 8) { self::errore(); }
        foreach ($uses as $u) {
            if (!is_array($u) || !self::chiavi($u, ['question', 'abilities', 'result']) || !self::testo($u['question'], 200) || !self::testo($u['result'], 300)
                || !is_array($u['abilities']) || !array_is_list($u['abilities']) || $u['abilities'] === []) { self::errore(); }
            foreach ($u['abilities'] as $n) { if (!is_string($n) || !isset($names[$n])) { self::errore(); } }
        }
        $examples = $g['examples'];
        if (!is_array($examples) || !array_is_list($examples) || count($examples) > 8) { self::errore(); }
        foreach ($examples as $e) {
            // PHP cannot tell an empty JSON object from an empty list: input [] is a declared difference of the shared cases.
            if (!is_array($e) || !self::chiavi($e, ['ability', 'input', 'bench_case']) || !is_string($e['ability']) || !isset($names[$e['ability']])
                || !is_array($e['input']) || ($e['input'] !== [] && array_is_list($e['input'])) || !self::testo($e['bench_case'], 64)) { self::errore(); }
        }
        $errors = $g['errors'];
        if (!is_array($errors) || !array_is_list($errors) || count($errors) > 32) { self::errore(); }
        foreach ($errors as $e) {
            if (!is_array($e) || !self::chiavi($e, ['code', 'meaning', 'safe_action']) || !is_string($e['code']) || preg_match('/^[a-z0-9_]{1,40}$/D', $e['code']) !== 1
                || !self::testo($e['meaning'], 200) || !self::testo($e['safe_action'], 200)) { self::errore(); }
        }
        $doc = $g['documentation'];
        if ($doc !== null && (!is_string($doc) || preg_match('~^https://\S{1,200}$~D', $doc) !== 1)) { self::errore(); }
    }

    private static function chiavi(array $value, array $expected): bool
    {
        $keys = array_keys($value); sort($keys); sort($expected);
        return $keys === $expected;
    }

    private static function validaNodo(mixed $c): void
    {
        $n = is_array($c) ? ($c['node'] ?? null) : null;
        $fields = ['identificativo_forma', 'chiave', 'ricevuta', 'uscita', 'abilities_del_nodo', 'abilities_firmate', 'connessioni_uscenti', 'unita', 'attivazione_di_rete'];
        if (!is_array($n) || array_diff($fields, array_keys($n))) { throw new \InvalidArgumentException('node_missing'); }
        if ($n['connessioni_uscenti'] !== 'nessuna') { throw new \InvalidArgumentException('node_outbound_not_allowed'); }
        $slug = $c['product']['slug'] ?? '';
        $names = is_array($c['abilities'] ?? null) ? array_column($c['abilities'], 'name') : [];
        $expected = [$slug . '/node-status', $slug . '/node-key'];
        if ($n['identificativo_forma'] !== 'nodo:' . $slug . ':<26 Crockford>' || $n['chiave'] !== 'kat3x.nodo-chiave/0.1'
            || $n['unita'] !== 'sito' || $n['attivazione_di_rete'] !== 'rifiutata' || $n['ricevuta'] !== ($c['receipt_contract'] ?? null) || $n['uscita'] !== ($c['export_schema'] ?? null)
            || !is_array($n['abilities_del_nodo']) || count($n['abilities_del_nodo']) !== 2 || array_diff($expected, $n['abilities_del_nodo'])
            || !is_array($n['abilities_firmate']) || array_diff(array_merge($expected, $n['abilities_firmate']), $names)
            || array_key_exists('build_sha256', $c['product'] ?? [])) { throw new \InvalidArgumentException('node_form_invalid'); }
        foreach ($c['abilities'] as $a) {
            if (!is_bool($a['mcp_public'] ?? null) || (in_array($a['name'] ?? '', $expected, true) && $a['mcp_public'] !== true)) { throw new \InvalidArgumentException('node_form_invalid'); }
        }
        if (!in_array(__NAMESPACE__ . '\\Nodo', array_column($c['skeleton']['modules'] ?? [], 'class'), true)) { throw new \InvalidArgumentException('node_missing'); }
    }

    private static function path(mixed $p): bool
    {
        if (!is_string($p) || $p === '' || str_contains($p, '\\') || str_contains($p, ':')) { return false; }
        foreach (explode('/', $p) as $part) { if ($part === '' || str_starts_with($part, '.')) { return false; } }
        return true;
    }

    private static function errore(): never { throw new \InvalidArgumentException('manifest_invalid'); }

    /** Radice comune reale: nel sorgente root/scheletro, nel pacchetto plugin/scheletro. */
    public static function caricamento(array $c, string $radiceScheletro, array $hooks = []): array
    {
        $root = realpath($radiceScheletro); $errors = [];
        if ($root === false) { return ['ok' => false, 'errors' => ['load_root_invalid']]; }
        $root = str_replace('\\', '/', $root) . '/'; $expected = [];
        foreach ($c['skeleton']['modules'] as $module) {
            $class = $module['class']; $expected[] = $class;
            if (!class_exists($class, false)) { $errors[] = 'class_absent'; continue; }
            $r = new \ReflectionClass($class);
            if (!$r->isFinal()) { $errors[] = 'class_not_final'; }
            $file = $r->getFileName(); $resolved = $file === false ? false : realpath($file);
            $relative = substr($module['path'], strlen('scheletro/'));
            if ($resolved === false || str_replace('\\', '/', $resolved) !== $root . $relative) { $errors[] = 'class_wrong_path'; }
            if ($module['sha256'] !== null && ($resolved === false || !hash_equals($module['sha256'], hash_file('sha256', $resolved)))) { $errors[] = 'module_changed'; }
        }
        foreach (get_declared_classes() as $class) {
            if (str_starts_with($class, __NAMESPACE__ . '\\') && !in_array($class, $expected, true)) { $errors[] = 'class_undeclared'; }
        }
        foreach ($hooks as $name => $hook) {
            if (!str_starts_with((string) $name, 'kat3x_scheletro_')) { continue; }
            $callbacks = is_object($hook) ? ($hook->callbacks ?? []) : $hook;
            if (!empty($callbacks)) { $errors[] = 'reserved_hook'; }
        }
        return ['ok' => !$errors, 'errors' => array_values(array_unique($errors))];
    }
}
