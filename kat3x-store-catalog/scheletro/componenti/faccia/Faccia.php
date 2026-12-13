<?php
declare(strict_types=1);

namespace Kat3x\StoreCatalog\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The browser face (fabbrica.json 0.4, addition 3): the public read-only abilities of one product
 * as an HTML panel that works without JavaScript and, where the browser offers it, as page tools.
 *
 * One route per product, POST rest_url() . kat3x-faccia/v1/<slug>/run, body {"tool", "input"} up to
 * 8192 bytes, only the aliases of the map. Every call runs wp_get_ability($name)->execute($input)
 * as the anonymous visitor (current user 0, restored afterwards, also on error). No option,
 * transient, table or cron of its own; no request to any other site.
 */
final class Faccia
{
    public const FORMA = 'kat3x.faccia/0.1';
    public const TETTO_CORPO = 8192;
    public const TETTO_PAGINA = 16;
    public const CACHE_S = 60;
    public const SPAZIO = 'kat3x-faccia/v1';

    /** @var array<string, self> one face per product slug: mounting twice changes nothing. */
    private static array $montate = [];

    private array $carta;
    private string $slug;
    /** @var array<string, string> alias => ability name */
    private array $mappa = [];
    /** @var callable */
    private $permesso;
    /** @var callable|null */
    private $etichette;
    private string $integrita;

    private function __construct(array $carta, callable $permesso, ?callable $etichette)
    {
        $this->carta = $carta;
        $this->slug = (string) $carta['product']['slug'];
        $this->permesso = $permesso;
        $this->etichette = $etichette;
        foreach ($carta['browser_face']['abilities'] as $name) { $this->mappa[self::alias((string) $name)] = (string) $name; }
        $this->integrita = self::impronta((string) ($carta['browser_face']['script_sha256'] ?? ''));
    }

    public static function alias(string $name): string { return str_replace('/', '.', $name); }

    /** 'ok' only when faccia.js on disk has the sha the builder wrote in the card. */
    private static function impronta(string $expected): string
    {
        $file = __DIR__ . '/faccia.js';
        if (preg_match('/^[0-9a-f]{64}$/D', $expected) !== 1 || !is_file($file)) { return 'integrita'; }
        $actual = hash_file('sha256', $file);
        return is_string($actual) && hash_equals($expected, $actual) ? 'ok' : 'integrita';
    }

    /**
     * Mounts the face of a product whose card has browser_face. $permesso is the product's public
     * permission; $etichette, if given, returns translated field labels when the panel is printed.
     * @return array{stato: string, slug: string, strumenti: list<string>}
     */
    public static function monta(array $carta, callable $permesso, ?callable $etichette = null): array
    {
        if (!isset($carta['browser_face']) || !is_array($carta['browser_face'])) { return ['stato' => 'assente', 'slug' => '', 'strumenti' => []]; }
        $slug = (string) $carta['product']['slug'];
        if (!isset(self::$montate[$slug])) {
            $face = new self($carta, $permesso, $etichette);
            self::$montate[$slug] = $face;
            $shortcode = static function () use ($face): void { add_shortcode($face->shortcode(), [$face, 'pannello']); };
            if (function_exists('did_action') && did_action('init')) { $shortcode(); } else { add_action('init', $shortcode); }
            // A face whose script is not the packaged one does not mount: the panel only says so.
            if ($face->integrita === 'ok') {
                $route = static function () use ($face): void { $face->registraRotta(); };
                if (function_exists('did_action') && did_action('rest_api_init')) { $route(); } else { add_action('rest_api_init', $route); }
            }
        }
        $face = self::$montate[$slug];
        return ['stato' => $face->integrita === 'ok' ? 'montata' : 'integrita', 'slug' => $slug, 'strumenti' => array_keys($face->mappa)];
    }

    /** Only for the bench: the face mounted for a slug, or null. */
    public static function di(string $slug): ?self { return self::$montate[$slug] ?? null; }

    public function shortcode(): string { return 'kat3x_faccia_' . str_replace('-', '_', $this->slug); }
    public function handle(): string { return 'kat3x-' . $this->slug . '-faccia'; }
    public function rotta(): string { return '/' . $this->slug . '/run'; }
    /** @return array<string, string> */
    public function mappa(): array { return $this->mappa; }

    public function registraRotta(): void
    {
        register_rest_route(self::SPAZIO, $this->rotta(), ['methods' => 'POST', 'callback' => [$this, 'servi'],
            'permission_callback' => '__return_true', 'args' => []]);
    }

    /** Condition 4 of par. 2, checked when the face is used: every ability exists and says yes to the anonymous visitor. */
    public function stato(): string
    {
        if ($this->integrita !== 'ok') { return 'integrita'; }
        if (!function_exists('wp_get_ability')) { return 'non_disponibile'; }
        foreach ($this->mappa as $name) {
            $ability = wp_get_ability($name);
            if ($ability === null) { return 'non_disponibile'; }
            $ok = $this->comeAnonimo(fn(): bool => ($this->permesso)() === true && $ability->check_permissions() === true);
            if ($ok !== true) { return 'permesso'; }
        }
        return 'pronta';
    }

    /** Runs $fn as the anonymous visitor and puts the previous user back, also when $fn throws. */
    private function comeAnonimo(callable $fn): mixed
    {
        $before = get_current_user_id();
        wp_set_current_user(0);
        try { return $fn(); }
        finally { wp_set_current_user($before); }
    }

    /**
     * The one execution path: wp_get_ability($name)->execute($input) as the anonymous visitor.
     * @return array{codice: int, corpo: array}
     */
    public function esegui(string $alias, mixed $input): array
    {
        $name = $this->mappa[$alias] ?? null;
        if ($name === null) { return $this->rifiuto(400, 'richiesta_non_valida'); }
        $state = $this->stato();
        if ($state !== 'pronta') { return $this->rifiuto($state === 'permesso' ? 403 : 503, $state); }
        $ability = wp_get_ability($name);
        if ($ability === null) { return $this->rifiuto(503, 'non_disponibile'); }
        try {
            $result = $this->comeAnonimo(static fn(): mixed => $ability->execute($input));
        } catch (\Throwable $e) {
            return $this->rifiuto(500, 'errore');
        }
        if (is_wp_error($result) || !is_array($result)) { return $this->rifiuto(400, 'rifiutata'); }
        if (!array_key_exists('observed_at', $result)) { $result['observed_at'] = gmdate('Y-m-d\TH:i:s\Z'); }
        return ['codice' => 200, 'corpo' => $result];
    }

    /** A refused request never echoes what was sent. */
    private function rifiuto(int $code, string $reason): array
    {
        return ['codice' => $code, 'corpo' => ['errore' => $reason, 'messaggio' => $this->testi()[$reason] ?? $this->testi()['errore']]];
    }

    /** Decodes a body of at most 8192 bytes: {"tool": alias, "input": object}; anything else is null. */
    public static function corpo(string $raw): ?array
    {
        if (strlen($raw) > self::TETTO_CORPO) { return null; }
        $data = json_decode($raw, true);
        if (!is_array($data) || array_is_list($data) || array_diff(array_keys($data), ['tool', 'input']) || !is_string($data['tool'] ?? null)) { return null; }
        $input = $data['input'] ?? [];
        if (!is_array($input) || ($input !== [] && array_is_list($input))) { return null; }
        return ['tool' => $data['tool'], 'input' => $input];
    }

    public function servi(\WP_REST_Request $request): \WP_REST_Response
    {
        // The core answers cross-origin requests with Access-Control-Allow-*: not on this route.
        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        $raw = (string) $request->get_body();
        if (strlen($raw) > self::TETTO_CORPO) {
            $out = $this->rifiuto(413, 'troppo_grande');
        } else {
            $body = self::corpo($raw);
            $out = $body === null ? $this->rifiuto(400, 'richiesta_non_valida') : $this->esegui($body['tool'], $body['input']);
        }
        $response = new \WP_REST_Response($out['corpo'], $out['codice']);
        $response->header('Cache-Control', 'public, max-age=' . self::CACHE_S);
        return $response;
    }

    /** @return array<string, string> what a person reads; the script only switches between these. */
    private function testi(): array
    {
        return [
            'pronta' => __('Ask a question here. The answer comes from this site only.', 'kat3x-store-catalog'),
            'pannello' => __('This box works in your browser. The answers come from this site only.', 'kat3x-store-catalog'),
            'strumenti' => __('A browser assistant you chose can also read these answers. It only reads: nothing on this site changes.', 'kat3x-store-catalog'),
            'limite' => __('This page already offers as many tools as a browser assistant can take. The box below still works for you.', 'kat3x-store-catalog'),
            'collisione' => __('Another script on this page already uses one of these names. A browser assistant cannot use this box, but you still can.', 'kat3x-store-catalog'),
            'integrita' => __('This box is off because one of its files is not the expected one. Please tell the site owner.', 'kat3x-store-catalog'),
            'permesso' => __('This box is off because one of its questions is not open to visitors.', 'kat3x-store-catalog'),
            'non_disponibile' => __('This box is not available right now. Please try again later.', 'kat3x-store-catalog'),
            'attesa' => __('Reading the answer...', 'kat3x-store-catalog'),
            'errore' => __('The answer could not be read. Please try again.', 'kat3x-store-catalog'),
            'richiesta_non_valida' => __('The request was not accepted. Please check what you typed and try again.', 'kat3x-store-catalog'),
            'troppo_grande' => __('The request is too long. Please shorten it and try again.', 'kat3x-store-catalog'),
            'rifiutata' => __('The request was not accepted. Please check what you typed and try again.', 'kat3x-store-catalog'),
        ];
    }

    /**
     * The form sent to the page with GET, read field by field and sanitized. No nonce by contract: it
     * only reads public data and always runs as the anonymous visitor, on a page that may be cached.
     * Each ignore below covers its own line only, the presence check of that field included.
     * @return array{slug: string, tool: string, campi: array<string, string>, troppo: bool}|null
     */
    private static function inviato(): ?array
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only GET form, run as the anonymous visitor.
        $slug = isset($_GET['kat3x_faccia']) ? map_deep(wp_unslash($_GET['kat3x_faccia']), 'sanitize_key') : null;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only GET form, run as the anonymous visitor.
        $tool = isset($_GET['kat3x_faccia_tool']) ? map_deep(wp_unslash($_GET['kat3x_faccia_tool']), 'sanitize_text_field') : null;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only GET form, run as the anonymous visitor.
        $raw = isset($_GET['kat3x_faccia_input']) ? map_deep(wp_unslash($_GET['kat3x_faccia_input']), 'sanitize_text_field') : [];
        if (!is_string($slug) || !is_string($tool)) { return null; }
        $fields = [];
        foreach ((is_array($raw) ? $raw : []) as $key => $value) { if (is_string($key) && is_string($value)) { $fields[sanitize_key($key)] = $value; } }
        $troppo = strlen((string) wp_json_encode([$slug, $tool, $fields])) > self::TETTO_CORPO;
        return ['slug' => $slug, 'tool' => $tool, 'campi' => $fields, 'troppo' => $troppo];
    }

    /** Input from a posted form (no JavaScript): values follow the ability's input schema. */
    private static function daModulo(array $schema, array $posted): array
    {
        $input = [];
        foreach (($schema['properties'] ?? []) as $key => $rule) {
            if (!is_string($key) || !isset($posted[$key]) || !is_string($posted[$key])) { continue; }
            $value = trim(sanitize_text_field($posted[$key]));
            if ($value === '') { continue; }
            $type = is_array($rule) ? ($rule['type'] ?? 'string') : 'string';
            if ($type === 'integer') { $input[$key] = preg_match('/^-?\d{1,9}$/D', $value) === 1 ? (int) $value : $value; }
            elseif ($type === 'array') { $input[$key] = array_values(array_filter(array_map('trim', explode(',', $value)), static fn(string $x): bool => $x !== '')); }
            else { $input[$key] = $value; }
        }
        return $input;
    }

    /** The shortcode: a form per tool that posts to the page, so it works without JavaScript. */
    public function pannello(mixed $atts = []): string
    {
        $state = $this->stato();
        $texts = $this->testi();
        $labels = $this->etichette !== null ? ($this->etichette)() : [];
        $labels = is_array($labels) ? $labels : [];
        $tools = [];
        $forms = '';
        $posted = self::inviato();
        foreach ($this->mappa as $alias => $name) {
            $ability = $state === 'pronta' ? wp_get_ability($name) : null;
            $schema = $ability !== null ? $ability->get_input_schema() : [];
            $schema = is_array($schema) ? $schema : [];
            $title = $ability !== null ? (string) $ability->get_label() : $alias;
            $tools[] = ['alias' => $alias, 'titolo' => $title, 'descrizione' => $ability !== null ? (string) $ability->get_description() : '', 'schema' => $schema];
            $answer = '';
            if ($ability !== null && $posted !== null && $posted['slug'] === $this->slug && $posted['tool'] === $alias) {
                $out = $posted['troppo'] ? $this->rifiuto(413, 'troppo_grande') : $this->esegui($alias, self::daModulo($schema, $posted['campi']));
                $answer = (string) wp_json_encode($out['corpo'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            $forms .= '<form method="get"' . self::azione() . ' class="kat3x-faccia-modulo" data-tool="' . esc_attr($alias) . '">'
                . '<fieldset><legend>' . esc_html($title) . '</legend>'
                . '<input type="hidden" name="kat3x_faccia" value="' . esc_attr($this->slug) . '">'
                . '<input type="hidden" name="kat3x_faccia_tool" value="' . esc_attr($alias) . '">' . self::nascosti();
            foreach (($schema['properties'] ?? []) as $key => $rule) {
                if (!is_string($key)) { continue; }
                $id = 'kat3x-faccia-' . $this->slug . '-' . str_replace('.', '-', $alias) . '-' . $key;
                $required = in_array($key, $schema['required'] ?? [], true);
                $forms .= '<p><label for="' . esc_attr($id) . '">' . esc_html((string) ($labels[$key] ?? $key)) . '</label> '
                    . '<input type="text" id="' . esc_attr($id) . '" name="kat3x_faccia_input[' . esc_attr($key) . ']" data-campo="' . esc_attr($key) . '"'
                    . ($required ? ' required' : '') . '></p>';
            }
            $forms .= '<p><button type="submit">' . esc_html__('Ask', 'kat3x-store-catalog') . '</button></p>'
                . '<output class="kat3x-faccia-risposta" data-ruolo="risposta" aria-live="polite">'
                . ($answer !== '' ? '<pre>' . esc_html($answer) . '</pre>' : '') . '</output></fieldset></form>';
        }
        $config = ['forma' => self::FORMA, 'slug' => $this->slug, 'webmcp' => (string) $this->carta['browser_face']['webmcp'],
            'tetto' => self::TETTO_PAGINA, 'strumenti' => $state === 'pronta' ? $tools : [], 'stati' => $texts];
        if ($state === 'pronta') {
            $config['rotta'] = rest_url(self::SPAZIO . $this->rotta());
            wp_enqueue_script($this->handle(), plugins_url('faccia.js', __FILE__), [], (string) $this->carta['product']['release'], ['in_footer' => true, 'strategy' => 'defer']);
        }
        return '<div class="kat3x-faccia" data-kat3x-faccia="' . esc_attr((string) wp_json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '" data-stato="' . esc_attr($state) . '">'
            . '<p class="kat3x-faccia-stato" data-ruolo="stato" role="status">' . esc_html($texts[$state] ?? $texts['non_disponibile']) . '</p>'
            . ($state === 'pronta' ? $forms : '') . '</div>';
    }

    /** The page the GET form goes back to: its permalink when WordPress gives one, otherwise the current address. */
    private static function indirizzo(): string
    {
        $url = function_exists('get_permalink') ? get_permalink() : false;
        return is_string($url) ? $url : '';
    }

    private static function azione(): string
    {
        $url = self::indirizzo();
        return $url !== '' ? ' action="' . esc_url($url) . '"' : '';
    }

    /** A GET form replaces the query of its address: the arguments of the permalink (?page_id=12) travel as hidden fields. */
    private static function nascosti(): string
    {
        $query = (string) wp_parse_url(self::indirizzo(), PHP_URL_QUERY);
        if ($query === '') { return ''; }
        $args = [];
        wp_parse_str($query, $args);
        $out = '';
        foreach ($args as $key => $value) {
            if (is_string($key) && is_string($value) && !str_starts_with($key, 'kat3x_faccia')) {
                $out .= '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
            }
        }
        return $out;
    }
}
