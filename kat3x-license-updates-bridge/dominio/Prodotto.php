<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Three private reads for the signed-in owner: license-status, downloads-available,
 * updates-info. Identity comes from the WordPress session, never from the input.
 * Every answer re-reads the order in the engine; a stored row alone never opens access.
 */
final class Prodotto
{
    public const VERSIONE_PLUGIN = '0.1.0';
    public const LETTURE = [
        'license-status' => ['capability_id' => 'license.status', 'version' => '0.2.0'],
        'downloads-available' => ['capability_id' => 'downloads.available', 'version' => '0.1.0'],
        'updates-info' => ['capability_id' => 'updates.info', 'version' => '0.1.0'],
    ];
    private MotoreDiritti $motore;
    private Registro $registro;
    private Release $release;
    /** @var callable */
    private $orologio;

    public function __construct(?MotoreDiritti $motore = null, ?Registro $registro = null, ?callable $orologio = null)
    {
        $this->motore = $motore ?? new MotoreWooCommerce();
        $this->registro = $registro ?? new Registro();
        $this->orologio = $orologio ?? static fn(): int => time();
        $this->release = new Release($this->motore, $this->registro, $this->orologio);
    }

    /** Domain permission of the three reads: a signed-in user; ownership is checked inside the read. */
    public static function permesso(): bool { return is_user_logged_in(); }

    public static function stato(): array { return ['status' => 'ready', 'letture' => array_keys(self::LETTURE)]; }

    private static ?array $contratto = null;

    /** The generated contract is the only source of the three exposed input schemas. */
    private static function contratto(): array
    {
        if (self::$contratto === null) {
            $generated = require __DIR__ . '/abilities.generato.php';
            self::$contratto = [];
            foreach ($generated['abilities'] as $a) {
                self::$contratto[substr($a['name'], strlen('kat3x-license-updates-bridge/'))] = $a;
            }
        }
        return self::$contratto;
    }

    public static function schema(string $lettura): array
    {
        return self::contratto()[$lettura]['input_schema'] ?? [];
    }

    /** Registers node and private reads together; a failure removes only names added by this attempt. */
    public static function registraLetture(array $carta, ?array $contratto, array $definizioni, callable $nodo): array
    {
        $whole = $contratto === null ? ['status' => 'contract_incomplete', 'point' => 'contract']
            : \Kat3x\LicenseUpdatesBridge\Scheletro\Abilities::confronta($carta, $definizioni, $contratto);
        if ($whole['status'] !== 'ok') {
            return ['status' => $whole['status'], 'point' => $whole['point'] ?? 'contract', 'registered' => [],
                'already_registered' => [], 'contract' => $contratto === null ? 'absent' : 'present'];
        }
        $names = array_merge($carta['node']['abilities_del_nodo'], $carta['node']['abilities_firmate'], array_column($definizioni, 'name'));
        $prima = array_values(array_filter($names, static fn(string $n): bool => function_exists('wp_has_ability') && wp_has_ability($n)));
        $out = ['status' => 'registrate', 'registered' => [], 'already_registered' => [], 'contract' => 'present'];
        try {
            $first = $nodo();
            $second = $first['status'] === 'registrate'
                ? \Kat3x\LicenseUpdatesBridge\Scheletro\Abilities::registra($definizioni, static fn(): bool => self::permesso(), $carta, $contratto)
                : ['status' => $first['status'], 'registered' => [], 'already_registered' => []];
            $out['status'] = $second['status'];
            $out['registered'] = array_merge($first['registered'] ?? [], $second['registered'] ?? []);
            $out['already_registered'] = array_merge($first['already_registered'] ?? [], $second['already_registered'] ?? []);
            if (isset($second['point'])) { $out['point'] = $second['point']; }
        } catch (\Throwable $e) {
            self::togli(array_diff($names, $prima));
            throw $e;
        }
        if ($out['status'] !== 'registrate') {
            self::togli(array_diff($names, $prima));
            $out['registered'] = []; $out['already_registered'] = [];
        }
        return $out;
    }

    private static function togli(array $names): void
    {
        foreach ($names as $n) {
            if (function_exists('wp_unregister_ability') && wp_has_ability($n)) { wp_unregister_ability($n); }
        }
    }

    private function busta(string $lettura, string $status, ?array $data, ?string $errore, string $freshness = 'CURRENT'): array
    {
        $l = self::LETTURE[$lettura];
        $wc = defined('WC_VERSION') ? (string) constant('WC_VERSION') : 'unknown';
        return ['capability_id' => $l['capability_id'], 'version' => $l['version'], 'status' => $status,
            'observed_at' => gmdate('Y-m-d\TH:i:s\Z', (int) ($this->orologio)()), 'source_revision' => 'woocommerce:' . $wc . ';bridge:' . self::VERSIONE_PLUGIN,
            'freshness' => $freshness, 'data' => $data, 'error' => $errore];
    }

    private function valida(string $lettura, mixed $input): ?array
    {
        if (!isset(self::LETTURE[$lettura]) || !is_array($input)) { return null; }
        $schema = self::schema($lettura);
        foreach ($input as $k => $v) {
            if (!is_string($k) || !isset($schema['properties'][$k]) || !is_string($v) || $v === '' || strlen($v) > $schema['properties'][$k]['maxLength'] || preg_match('/[\x00-\x1f]/', $v) === 1) { return null; }
        }
        foreach ($schema['required'] as $k) { if (!isset($input[$k])) { return null; } }
        if (isset($input['project_ref']) !== isset($input['revision_ref'])) { return null; }
        if (preg_match('/^[1-9][0-9]{0,19}$/D', $input['product_ref']) !== 1) { return null; }
        return $input;
    }

    /** Effective state of one stored right, decided by the engine now. */
    private function effettivo(array $riga, int $adesso): string
    {
        if ($riga['stato'] === 'revocato') { return 'revocato'; }
        $o = $this->motore->ordine((int) $riga['ordine']);
        if ($o === null || (int) $o['utente'] !== (int) $riga['utente']) { return 'revocato'; }
        if (in_array($o['stato'], Impostazioni::stati_revoca(), true) || !$o['pagato']) { return 'revocato'; }
        foreach ($o['righe'] as $r) {
            if ($r['riga'] === (int) $riga['riga'] && $r['rimborsata']) { return 'revocato'; }
        }
        if ((int) $riga['scade_il'] < $adesso) { return 'scaduto'; }
        return 'attivo';
    }

    /** Rights of the signed-in user for one product; other people's rights never enter. */
    private function propri(int $prodotto, array $in, int $utente): array
    {
        $righe = $this->registro->di_utente($utente, $prodotto);
        if (isset($in['license_ref'])) {
            $righe = array_values(array_filter($righe, static fn(array $r): bool => hash_equals(Ciclo::ref_esterno((string) $r['rif']), $in['license_ref'])));
        }
        if (isset($in['project_ref'])) {
            $righe = array_values(array_filter($righe, static fn(array $r): bool => $r['progetto'] === $in['project_ref'] && $r['revisione'] === $in['revision_ref']));
        }
        return $righe;
    }

    public function esegui(string $lettura, mixed $input = []): array
    {
        if (!isset(self::LETTURE[$lettura])) { return $this->busta('license-status', 'NEGATO', null, 'CAPABILITY_DENIED'); }
        $in = $this->valida($lettura, $input);
        if ($in === null) { return $this->busta($lettura, 'NEGATO', null, 'VALIDATION_FAILED'); }
        $utente = (int) get_current_user_id();
        if ($utente <= 0) { return $this->busta($lettura, 'NEGATO', null, 'ACCESS_DENIED'); }
        $prodotto = (int) $in['product_ref'];
        $slug = $this->motore->disponibile() ? $this->motore->slug($prodotto) : null;
        if ($lettura === 'updates-info' && $slug !== null && in_array($slug, (array) Impostazioni::valore('prodotti_canale_wordpress_org'), true)) {
            return $this->busta($lettura, 'NON_DISPONIBILE', ['canale' => 'wordpress.org', 's08_update' => false, 'site_ref' => $in['site_ref']], null);
        }
        if (!$this->motore->disponibile()) {
            return $this->busta($lettura, 'NON_VERIFICABILE', ['nuovo_diritto' => false, 'guida_statica' => 'servibile'], 'SOURCE_UNAVAILABLE', 'UNKNOWN');
        }
        Registro::pronto();
        $adesso = (int) ($this->orologio)();
        $righe = $this->propri($prodotto, $in, $utente);
        if ($righe === []) { return $this->busta($lettura, 'NEGATO', null, 'ACCESS_DENIED'); }
        $stati = [];
        foreach ($righe as $r) { $stati[] = ['riga' => $r, 'stato' => $this->effettivo($r, $adesso)]; }
        $attivi = array_values(array_filter($stati, static fn(array $s): bool => $s['stato'] === 'attivo'));
        $migliore = $attivi[0] ?? $stati[count($stati) - 1];
        $stato = $migliore['stato'];
        $r = $migliore['riga'];
        if ($lettura === 'license-status') {
            $artefatto = isset($in['project_ref'])
                ? ['chiave' => $r['progetto'] . ':' . $r['revisione'] . ':' . $r['offerta'], 'attivo' => $stato === 'attivo', 'gia_scaricati' => (int) $r['scaricati']]
                : null;
            return $this->busta($lettura, $stato === 'attivo' ? 'OK' : 'NEGATO', [
                'stato' => $stato, 'entitlement_ref' => Ciclo::ref_esterno((string) $r['rif']),
                'diritti' => ['prodotto' => ['attivo' => $stato === 'attivo'], 'artefatto_studio' => $artefatto,
                    'anteprima_proponente' => null, 'motivo_assenti' => 'non_misurati_in_0_1'],
                'scadenza' => (int) $r['scade_il'] > 0 ? gmdate('Y-m-d\TH:i:s\Z', (int) $r['scade_il']) : null,
            ], null);
        }
        if ($stato !== 'attivo') { return $this->busta($lettura, 'NEGATO', ['stato' => $stato], 'ACCESS_DENIED'); }
        $rel = $slug !== null ? $this->release->corrente($slug) : null;
        if ($lettura === 'downloads-available') {
            $offerte = [];
            if ($rel !== null && (!isset($in['release_ref']) || $in['release_ref'] === $rel['release'])
                && $this->release->byte_coerenti((int) $rel['prodotto'], (string) $rel['download'], (string) $rel['zip_sha256'])) {
                $offerte[] = ['release' => $rel['release'], 'sha256' => $rel['zip_sha256'], 'compatibilita' => $rel['compatibilita'],
                    'disponibilita' => 'disponibile', 'percorso' => function_exists('wc_get_account_endpoint_url') ? (string) wc_get_account_endpoint_url('downloads') : null];
            }
            return $this->busta($lettura, $offerte === [] ? 'NON_DISPONIBILE' : 'OK', ['release' => $offerte], $offerte === [] && $rel !== null ? 'RELEASE_UNVERIFIED' : null);
        }
        // updates-info: site_ref is a selector, not a proof of control (F04: no per-site keys in 0.1).
        if ($rel === null) { return $this->busta($lettura, 'NON_DISPONIBILE', ['site_ref' => $in['site_ref'], 'attivazioni_contate' => 0], null); }
        $compatibile = is_array($rel['compatibilita']) && $rel['compatibilita'] !== [];
        return $this->busta($lettura, $compatibile ? 'OK' : 'NON_VERIFICABILE', [
            'release' => $rel['release'], 'sha256' => $rel['zip_sha256'], 'aggiornamento_disponibile' => $rel['release'] !== $in['installed_release'],
            'update_automatico' => $compatibile && $rel['release'] !== $in['installed_release'], 'compatibilita' => $rel['compatibilita'],
            'guida_release' => $rel['guida_release'], 'precedente' => $rel['precedente'], 'recovery_disponibile' => $rel['precedente'] !== null,
            'site_ref' => $in['site_ref'], 'attivazioni_contate' => 0,
        ], $compatibile ? null : 'COMPATIBILITY_UNKNOWN');
    }

    // ---------------------------------------------------------------- signed links (F06)

    private static function segreto(): string { return wp_salt('auth') . '|kat3x-lub-link'; }

    public static function firma_link(int $ordine, int $prodotto, string $download, int $scade): string
    {
        return hash_hmac('sha256', $ordine . '|' . $prodotto . '|' . $download . '|' . $scade, self::segreto());
    }

    /** Adds an expiry and a signature to a WooCommerce download URL. */
    public function link(string $url, int $ordine, int $prodotto, string $download): string
    {
        $scade = (int) ($this->orologio)() + max(1, (int) Impostazioni::valore('validita_link_ore')) * 3600;
        return add_query_arg(['kat3x_lub_scade' => $scade, 'kat3x_lub_firma' => self::firma_link($ordine, $prodotto, $download, $scade)], $url);
    }

    /** Final check before bytes are served: signature, expiry and the right as it is now. */
    public function verifica_link(int $ordine, int $prodotto, string $download, array $q): bool
    {
        $adesso = (int) ($this->orologio)();
        $scade = isset($q['kat3x_lub_scade']) && is_numeric($q['kat3x_lub_scade']) ? (int) $q['kat3x_lub_scade'] : 0;
        $firma = isset($q['kat3x_lub_firma']) && is_string($q['kat3x_lub_firma']) ? $q['kat3x_lub_firma'] : '';
        if ($scade < $adesso || $scade > $adesso + max(1, (int) Impostazioni::valore('validita_link_ore')) * 3600) { return false; }
        if (!hash_equals(self::firma_link($ordine, $prodotto, $download, $scade), $firma)) { return false; }
        if (!$this->motore->disponibile()) { return false; }
        $o = $this->motore->ordine($ordine);
        if ($o === null) { return false; }
        foreach ($o['righe'] as $r) {
            if ($r['prodotto'] !== $prodotto) { continue; }
            $riga = $this->registro->diritto('prodotto', Ciclo::rif($ordine, $r['riga']));
            if ($riga !== null && $this->effettivo($riga, $adesso) === 'attivo') { return true; }
        }
        return false;
    }

    public static function aggancia(): void
    {
        add_filter('woocommerce_customer_get_downloadable_products', static function ($downloads) {
            if (!is_array($downloads)) { return $downloads; }
            $p = new self();
            foreach ($downloads as $i => $d) {
                if (is_array($d) && isset($d['download_url'], $d['order_id'], $d['product_id'], $d['download_id'])) {
                    $downloads[$i]['download_url'] = $p->link((string) $d['download_url'], (int) $d['order_id'], (int) $d['product_id'], (string) $d['download_id']);
                }
            }
            return $downloads;
        });
        add_filter('woocommerce_get_item_downloads', static function ($files, $item, $order) {
            if (!is_array($files) || !$item instanceof \WC_Order_Item_Product || !$order instanceof \WC_Order) { return $files; }
            $p = new self();
            foreach ($files as $id => $f) {
                if (is_array($f) && isset($f['download_url'])) {
                    $files[$id]['download_url'] = $p->link((string) $f['download_url'], (int) $order->get_id(), (int) $item->get_product_id(), (string) $id);
                }
            }
            return $files;
        }, 10, 3);
        add_action('woocommerce_download_product', static function ($email, $chiave, $prodotto, $utente, $download, $ordine): void {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The signed link carries its own HMAC check below; no state changes.
            $q = ['kat3x_lub_scade' => isset($_GET['kat3x_lub_scade']) ? sanitize_text_field(wp_unslash($_GET['kat3x_lub_scade'])) : '',
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Same signed link.
                'kat3x_lub_firma' => isset($_GET['kat3x_lub_firma']) ? sanitize_text_field(wp_unslash($_GET['kat3x_lub_firma'])) : ''];
            if (!(new self())->verifica_link((int) $ordine, (int) $prodotto, (string) $download, $q)) {
                wp_die(esc_html__('This download link is not valid any more. Open My account > Downloads to get a fresh link.', 'kat3x-license-updates-bridge'), '', ['response' => 403]);
            }
            (new Registro())->evento('download_completed:' . (int) $ordine . ':' . (string) $download . ':' . time(), 'download_completed', time(), ['product_ref' => (string) (int) $prodotto]);
        }, 1, 6);
    }
}
