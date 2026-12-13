<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Releases held by the shop: a release enters only with type release_cliente, a signature
 * from a trusted key bound to slug, release and digest, and bytes that match the digest.
 * release_approved, release_promoted and release_rolled_back are written only from the
 * admin screen, with permission and nonce (F05).
 */
final class Release
{
    public const NONCE = 'kat3x_lub_release';
    private MotoreDiritti $motore;
    private Registro $registro;
    /** @var callable */
    private $orologio;

    public function __construct(?MotoreDiritti $motore = null, ?Registro $registro = null, ?callable $orologio = null)
    {
        $this->motore = $motore ?? new MotoreWooCommerce();
        $this->registro = $registro ?? new Registro();
        $this->orologio = $orologio ?? static fn(): int => time();
    }

    private function stato(): array
    {
        $s = get_option(Registro::OPZIONE_RELEASE, []);
        return is_array($s) ? $s : [];
    }

    private function salva(array $s): void { update_option(Registro::OPZIONE_RELEASE, $s, false); }

    public static function messaggio(string $slug, string $release, string $sha): string { return $slug . "\n" . $release . "\n" . $sha; }

    private function firma_valida(array $p): bool
    {
        if (!function_exists('sodium_crypto_sign_verify_detached') || !is_string($p['firma'] ?? null)) { return false; }
        $firma = base64_decode($p['firma'], true);
        if (!is_string($firma) || strlen($firma) !== SODIUM_CRYPTO_SIGN_BYTES) { return false; }
        foreach ((array) Impostazioni::valore('chiavi_fidate_release') as $k) {
            $pub = is_string($k) ? base64_decode($k, true) : false;
            if (is_string($pub) && strlen($pub) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
                && sodium_crypto_sign_verify_detached($firma, self::messaggio($p['slug'], $p['release'], $p['zip_sha256']), $pub)) {
                return true;
            }
        }
        return false;
    }

    /** Bytes measured now on the product file, compared to the declared digest. */
    public function byte_coerenti(int $prodotto, string $download, string $sha): bool
    {
        foreach ($this->motore->file($prodotto) as $f) {
            if ($f['download'] === $download) { return is_string($f['sha256']) && hash_equals($sha, $f['sha256']); }
        }
        return false;
    }

    public function registra(array $p): array
    {
        foreach (['slug', 'release', 'zip_sha256', 'tipo', 'firma', 'prodotto', 'download'] as $k) {
            if (!array_key_exists($k, $p)) { return ['esito' => 'NEGATA', 'motivo' => 'VALIDATION_FAILED']; }
        }
        if (!is_string($p['slug']) || preg_match('/^[a-z0-9-]{1,100}$/D', $p['slug']) !== 1 || !is_string($p['release']) || preg_match('/^[0-9A-Za-z.+-]{1,50}$/D', $p['release']) !== 1
            || !is_string($p['zip_sha256']) || preg_match('/^[0-9a-f]{64}$/D', $p['zip_sha256']) !== 1 || !is_int($p['prodotto']) || !is_string($p['download'])) {
            return ['esito' => 'NEGATA', 'motivo' => 'VALIDATION_FAILED'];
        }
        if ($p['tipo'] !== 'release_cliente') { return ['esito' => 'NEGATA', 'motivo' => 'tipo_non_ammesso', 'tipo_accettato' => 'release_cliente']; }
        if (!$this->firma_valida($p)) { return ['esito' => 'NEGATA', 'motivo' => 'RELEASE_UNVERIFIED', 'tipo_accettato' => 'release_cliente']; }
        if (!$this->byte_coerenti($p['prodotto'], $p['download'], $p['zip_sha256'])) { return ['esito' => 'NEGATA', 'motivo' => 'RELEASE_UNVERIFIED', 'tipo_accettato' => 'release_cliente']; }
        $s = $this->stato();
        $s[$p['slug']] = $s[$p['slug']] ?? ['corrente' => null, 'precedente' => null, 'guida' => null, 'release' => []];
        $s[$p['slug']]['release'][$p['release']] = ['release' => $p['release'], 'zip_sha256' => $p['zip_sha256'], 'prodotto' => $p['prodotto'], 'download' => $p['download'],
            'compatibilita' => isset($p['compatibilita']) && is_array($p['compatibilita']) ? $p['compatibilita'] : null,
            'guida' => isset($p['guida']) && is_string($p['guida']) ? $p['guida'] : null, 'approvata' => false];
        $this->salva($s);
        return ['esito' => 'REGISTRATA', 'tipo_accettato' => 'release_cliente'];
    }

    private function autorizzato(string $nonce): bool
    {
        return current_user_can((string) Impostazioni::valore('permesso_approvazione')) && wp_verify_nonce($nonce, self::NONCE) !== false;
    }

    public function approva(string $slug, string $release, string $nonce): array
    {
        if (!$this->autorizzato($nonce)) { return ['esito' => 'NEGATO']; }
        $s = $this->stato();
        if (!isset($s[$slug]['release'][$release])) { return ['esito' => 'NEGATO']; }
        $s[$slug]['release'][$release]['approvata'] = true;
        $this->salva($s);
        $this->registro->evento('release_approved:' . $slug . ':' . $release, 'release_approved', (int) ($this->orologio)(), ['release' => $release, 'product_ref' => $slug]);
        return ['esito' => 'REGISTRATO'];
    }

    public function promuovi(string $slug, string $release, string $nonce): array
    {
        if (!$this->autorizzato($nonce)) { return ['esito' => 'NEGATO']; }
        $s = $this->stato();
        $r = $s[$slug]['release'][$release] ?? null;
        if (!is_array($r) || $r['approvata'] !== true) { return ['esito' => 'NEGATA', 'motivo' => 'non_approvata']; }
        if (!$this->byte_coerenti((int) $r['prodotto'], (string) $r['download'], (string) $r['zip_sha256'])) { return ['esito' => 'NEGATA', 'motivo' => 'RELEASE_UNVERIFIED']; }
        $nuovo = $s[$slug];
        $nuovo['precedente'] = $s[$slug]['corrente'];
        $nuovo['corrente'] = $release;
        $nuovo['guida'] = $r['guida'];
        // Pointers move together or not at all: a failed synchronisation keeps the previous release.
        if (apply_filters('kat3x_license_updates_bridge_sincronizza', true, $slug, $release) !== true) {
            return ['esito' => 'NEGATA', 'motivo' => 'sincronizzazione_fallita'];
        }
        $s[$slug] = $nuovo;
        $this->salva($s);
        $this->registro->evento('release_promoted:' . $slug . ':' . $release, 'release_promoted', (int) ($this->orologio)(), ['release' => $release, 'product_ref' => $slug]);
        return ['esito' => 'PROMOSSA'];
    }

    public function rollback(string $slug, string $nonce): array
    {
        if (!$this->autorizzato($nonce)) { return ['esito' => 'NEGATO']; }
        $s = $this->stato();
        $prima = $s[$slug]['precedente'] ?? null;
        if (!is_string($prima) || !isset($s[$slug]['release'][$prima])) { return ['esito' => 'NEGATA', 'motivo' => 'nessuna_precedente']; }
        $s[$slug]['precedente'] = $s[$slug]['corrente'];
        $s[$slug]['corrente'] = $prima;
        $s[$slug]['guida'] = $s[$slug]['release'][$prima]['guida'];
        $this->salva($s);
        $this->registro->evento('release_rolled_back:' . $slug . ':' . $prima . ':' . (int) ($this->orologio)(), 'release_rolled_back', (int) ($this->orologio)(), ['release' => $prima, 'product_ref' => $slug]);
        return ['esito' => 'RIPRISTINATA'];
    }

    /** The release served now for a plugin slug, with its guide pointer and the previous one. */
    public function corrente(string $slug): ?array
    {
        $s = $this->stato();
        $c = $s[$slug]['corrente'] ?? null;
        if (!is_string($c) || !isset($s[$slug]['release'][$c])) { return null; }
        return $s[$slug]['release'][$c] + ['guida_release' => $s[$slug]['guida'] ?? null, 'precedente' => $s[$slug]['precedente'] ?? null];
    }
}
