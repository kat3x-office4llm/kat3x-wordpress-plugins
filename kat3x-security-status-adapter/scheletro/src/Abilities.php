<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Abilities
{
    private static array $proprie = [];
    private static array $ingressiNodo = [];

    public static function normalizzaErrore(mixed $validity, mixed $input, mixed $name): mixed
    {
        if (!is_wp_error($validity) && $validity !== false) { return $validity; }
        if (is_string($name) && isset(self::$ingressiNodo[$name],self::$proprie[$name])
            && wp_get_ability($name) === self::$proprie[$name]) {
            return new \WP_Error('input_invalid','input_invalid');
        }
        return $validity;
    }

    /**
     * Registers the product's abilities. A read is the shape of always ('readonly' true, 'read' callable).
     * The two write classes of addition 4 are registered only against the card ($carta, already read by
     * Fabbrica): class, operations and annotations of the definition must be those of the card.
     * - scrittura_privata: 'capability' (never read or exist) plus the REST nonce for browser calls; never anonymous.
     * - scrittura_ospite: only with agent_port and only inside the context opened by the Porta dispatcher.
     */
    /**
     * Skeleton 0.3.1 (fabbrica.json 0.4, addition 5, par. 3). With the product's generated contract ($contratto, from
     * leggiContratto) card, definitions and contract are compared BEFORE the first registration: on any difference
     * nothing of this call registers ('card_mismatch' or 'contract_incomplete' with the first point that differs).
     * When they agree, title, description, input and output schema come from the contract only. Without a contract
     * the call registers as in 0.2 and the result says 'contract' => 'absent' (transition rule).
     */
    public static function registra(array $definitions, callable $permesso, ?array $carta = null, ?array $contratto = null): array
    {
        if (!function_exists('wp_register_ability')) { return ['status' => 'api_assente', 'registered' => [], 'already_registered' => [], 'contract' => $contratto === null ? 'absent' : 'present']; }
        if ($contratto !== null) {
            $esito = $carta === null ? ['status' => 'card_mismatch', 'point' => 'card'] : self::confronta($carta, $definitions, $contratto);
            if ($esito['status'] !== 'ok') { return $esito + ['registered' => [], 'already_registered' => [], 'contract' => 'present']; }
            $definitions = $esito['definitions'];
        }
        $out = self::registraDefinizioni($definitions, $permesso, $carta);
        return $out + ['contract' => $contratto === null ? 'absent' : 'present'];
    }

    /** The generated contract next to the product's main file (dominio/abilities.generato.php), or null when absent. */
    public static function leggiContratto(string $radicePlugin): ?array
    {
        $file = rtrim(str_replace('\\', '/', $radicePlugin), '/') . '/dominio/abilities.generato.php';
        if (!is_file($file)) { return null; }
        $c = require $file;
        return is_array($c) ? $c : [];
    }

    /**
     * Card, definitions and contract: same names in the same order, same class (read or write) and same publicity;
     * every contract entry complete (title, own description, object input and output schemas with
     * additionalProperties written, output with properties, error list). Returns status 'ok' with the
     * definitions completed from the contract, or the first point that does not hold.
     * @return array{status: string, point?: string, definitions?: array}
     */
    public static function confronta(array $carta, array $definitions, array $contratto): array
    {
        $voci = $contratto['abilities'] ?? null;
        if (($contratto['schema'] ?? null) !== 'kat3x.abilities/0.1' || ($contratto['product'] ?? null) !== ($carta['product']['slug'] ?? null)
            || !is_array($voci) || !array_is_list($voci) || $voci === []) {
            return ['status' => 'contract_incomplete', 'point' => 'contract'];
        }
        $seen = [];
        foreach ($voci as $i => $v) {
            $n = is_array($v) && is_string($v['name'] ?? null) ? $v['name'] : 'abilities[' . $i . ']';
            if (!is_array($v) || !is_string($v['name'] ?? null) || !is_callable($v['title'] ?? null) || !is_callable($v['description'] ?? null)
                || !is_array($v['errors'] ?? null) || !array_is_list($v['errors'])) {
                return ['status' => 'contract_incomplete', 'point' => $n];
            }
            foreach (['input_schema', 'output_schema'] as $k) {
                $s = $v[$k] ?? null;
                if (!is_array($s) || ($s['type'] ?? null) !== 'object' || !array_key_exists('additionalProperties', $s)) {
                    return ['status' => 'contract_incomplete', 'point' => $n . '.' . $k];
                }
            }
            if (!is_array($v['output_schema']['properties'] ?? null) || $v['output_schema']['properties'] === []) {
                return ['status' => 'contract_incomplete', 'point' => $n . '.output_schema'];
            }
            $d = (string) ($v['description'])();
            if ($d === '' || isset($seen[$d])) { return ['status' => 'contract_incomplete', 'point' => $n . '.description']; }
            $seen[$d] = true;
        }
        $classes = Fabbrica::classi($carta);
        $nodo = array_merge((array) ($carta['node']['abilities_del_nodo'] ?? []), [($carta['product']['slug'] ?? '') . '/receipt']);
        $card = array_values(array_filter($carta['abilities'], static fn($a): bool => !in_array($a['name'], $nodo, true)));
        $definitions = array_values($definitions);
        $n = max(count($card), count($voci), count($definitions));
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $c = $card[$i] ?? null; $v = $voci[$i] ?? null; $d = $definitions[$i] ?? null;
            $p = 'abilities[' . $i . ']';
            if (!is_array($c) || !is_array($v) || !is_array($d) || !is_string($d['name'] ?? null)
                || $c['name'] !== $v['name'] || $d['name'] !== $c['name']) { return ['status' => 'card_mismatch', 'point' => $p . '.name']; }
            $kind = $d['class'] ?? 'lettura';
            if ($kind !== ($classes[$c['name']] ?? null) || ($d['readonly'] ?? null) !== ($kind === 'lettura')) {
                return ['status' => 'card_mismatch', 'point' => $p . '.class'];
            }
            if (($d['mcp_public'] ?? false) !== $c['mcp_public']) { return ['status' => 'card_mismatch', 'point' => $p . '.mcp_public']; }
            $d['label'] = (string) ($v['title'])();
            $d['description'] = (string) ($v['description'])();
            $d['input_schema'] = $v['input_schema'];
            $d['output_schema'] = $v['output_schema'];
            $out[] = $d;
        }
        return ['status' => 'ok', 'definitions' => $out];
    }

    private static function registraDefinizioni(array $definitions, callable $permesso, ?array $carta): array
    {
        $classes = $carta !== null ? Fabbrica::classi($carta) : [];
        $tools = is_array($carta['agent_port']['tools'] ?? null) ? array_values($carta['agent_port']['tools']) : [];
        $byName = [];
        foreach (($carta['abilities'] ?? []) as $a) { $byName[$a['name']] = $a; }
        $prepared = [];
        // Every definition is checked before the first registration: a refused write registers nothing.
        foreach ($definitions as $d) { $prepared[] = self::forma($d, $permesso, $carta, $classes, $byName, $tools); }
        if (function_exists('add_filter')) {
            add_filter('wp_ability_validate_input',[self::class,'normalizzaErrore'],PHP_INT_MAX,3);
        }
        $registered = []; $already = [];
        foreach ($prepared as [$d, $callback, $execute, $meta]) {
            if (function_exists('wp_has_ability') && wp_has_ability($d['name'])) {
                if (!isset(self::$proprie[$d['name']]) || wp_get_ability($d['name']) !== self::$proprie[$d['name']]) { throw new \RuntimeException('ability_collision'); }
                $registered[] = $d['name']; $already[] = $d['name']; continue;
            }
            $ability = wp_register_ability($d['name'], ['label' => $d['label'], 'description' => $d['description'],
                'category' => $d['category'], 'input_schema' => $d['input_schema'] ?? ['type' => 'object', 'additionalProperties' => false],
                'output_schema' => $d['output_schema'] ?? ['type' => 'object'], 'execute_callback' => $execute, 'permission_callback' => $callback,
                'meta' => $meta]);
            if (!$ability) { throw new \RuntimeException('ability_registration_failed'); }
            self::$proprie[$d['name']] = $ability;
            if (($d['mcp_public'] ?? false) === true && preg_match('~/(?:node-status|node-key|receipt)$~D',$d['name']) === 1) { self::$ingressiNodo[$d['name']] = true; }
            $registered[] = $d['name'];
        }
        return ['status' => 'registrate', 'registered' => $registered, 'already_registered' => $already];
    }

    /** @return array{0: array, 1: callable, 2: callable, 3: array} definition, permission, execute, meta */
    private static function forma(mixed $d, callable $permesso, ?array $carta, array $classes, array $byName, array $tools): array
    {
        if (!is_array($d) || !is_string($d['name'] ?? null)) { throw new \InvalidArgumentException('ability_invalid'); }
        $kind = $d['class'] ?? 'lettura';
        $porta = in_array($d['name'], $tools, true);
        $meta = ['mcp' => ['public' => ($d['mcp_public'] ?? false) === true]];
        if ($porta) {
            // The Porta's server is anonymous by contract: its descriptor says so (passo zero G: _meta.securitySchemes noauth).
            $schemes = ['securitySchemes' => [['type' => 'noauth']]];
            $meta['mcp'] += ['type' => 'tool', '_meta' => $schemes, 'name' => (string) array_search($d['name'], $carta['agent_port']['tools'], true)];
            $meta['_meta'] = $schemes;
        }
        if ($kind === 'lettura') {
            if (($d['readonly'] ?? false) !== true || !is_callable($d['read'] ?? null) || ($carta !== null && isset($classes[$d['name']]) && $classes[$d['name']] !== 'lettura')) {
                throw new \InvalidArgumentException('ability_invalid');
            }
            $meta['annotations'] = ['readonly' => true, 'destructive' => false, 'idempotent' => true];
            return [$d, $permesso, $d['read'], $meta];
        }
        // A write exists only as the card declares it: same class, operations and annotations.
        $card = $byName[$d['name']] ?? null;
        if ($carta === null || !in_array($kind, ['scrittura_privata', 'scrittura_ospite'], true) || ($classes[$d['name']] ?? null) !== $kind
            || !is_array($card) || ($d['readonly'] ?? null) !== false || ($d['mcp_public'] ?? null) !== false
            || ($d['operations'] ?? null) !== $card['operations'] || ($d['annotations'] ?? null) !== $card['annotations'] || !is_callable($d['esegui'] ?? null)) {
            throw new \InvalidArgumentException('ability_invalid');
        }
        $meta['annotations'] = ['readonly' => false, 'destructive' => $card['annotations']['destructive'], 'idempotent' => $card['annotations']['idempotent'] === true];
        $esegui = $d['esegui'];
        if ($kind === 'scrittura_privata') {
            $cap = $d['capability'] ?? null;
            if (!is_string($cap) || preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $cap) !== 1 || in_array($cap, ['read', 'exist'], true) || $porta) {
                throw new \InvalidArgumentException('ability_invalid');
            }
            return [$d, static fn(): bool => is_user_logged_in() && current_user_can($cap) && self::nonceDelBrowser(), $esegui, $meta];
        }
        // scrittura_ospite: only with agent_port, only in its tools, only inside the Porta's context.
        $slug = (string) $carta['product']['slug'];
        if (!$porta || !isset($carta['agent_port'])) { throw new \InvalidArgumentException('ability_invalid'); }
        $contesto = static fn(): bool => self::contestoOspite($slug);
        $execute = static function (mixed $input = null) use ($esegui, $contesto): mixed {
            // Defence in depth (the permission already says no): an existing, documented code, no new one for the guides.
            if (!$contesto()) { return new \WP_Error('input_invalid', 'input_invalid'); }
            return $esegui($input);
        };
        return [$d, $contesto, $execute, $meta];
    }

    /** True only while the Porta of this product dispatches a request of its own route with a valid handle. */
    public static function contestoOspite(string $slug): bool
    {
        $class = __NAMESPACE__ . '\\Porta';
        return class_exists($class, false) && $class::contesto() === $slug;
    }

    /** A call authenticated by the browser cookie passes only with the WordPress REST nonce. */
    public static function nonceDelBrowser(): bool
    {
        // True only with a valid cookie; without a cookie WordPress stores a string there (for example 'malformed').
        if (($GLOBALS['wp_rest_auth_cookie'] ?? null) !== true) { return true; }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads the REST nonce itself in order to verify it below.
        $nonce = isset($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])) : '';
        if ($nonce === '' && isset($_SERVER['HTTP_X_WP_NONCE'])) { $nonce = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE'])); }
        return $nonce !== '' && wp_verify_nonce($nonce, 'wp_rest') !== false;
    }
}
