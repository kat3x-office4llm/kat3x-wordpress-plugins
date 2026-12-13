<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Firma
{
    /** Le sole funzioni sodium che lo scheletro chiama. */
    public const FUNZIONI_SODIUM = ['sodium_crypto_sign_keypair', 'sodium_crypto_sign_publickey', 'sodium_crypto_sign_secretkey',
        'sodium_crypto_sign_publickey_from_secretkey', 'sodium_crypto_sign_seed_keypair', 'sodium_crypto_sign_detached',
        'sodium_crypto_sign_verify_detached', 'sodium_memzero'];

    /**
     * Il solo controllo di disponibilita dello scheletro. Vero solo con l estensione caricata:
     * WordPress carica il polyfill sodium_compat da wp-includes/compat.php, quindi function_exists da solo dice si
     * anche quando sodium_memzero non e implementato.
     */
    public static function sodio(): bool
    {
        if (!extension_loaded('sodium')) { return false; }
        foreach (self::FUNZIONI_SODIUM as $funzione) { if (!function_exists($funzione)) { return false; } }
        return true;
    }

    public static function bytes(array $ricevuta): string
    {
        unset($ricevuta['signature']['value']);
        return Canonico::codifica($ricevuta);
    }

    public static function firma(array $ricevuta, #[\SensitiveParameter] string $privata, string $id): array
    {
        if (strlen($privata) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) { throw new \InvalidArgumentException('signing_invalid'); }
        $pubblica = sodium_crypto_sign_publickey_from_secretkey($privata);
        if ($id !== 'ed25519:' . hash('sha256', $pubblica) || ($ricevuta['producer']['installation_key_id'] ?? null) !== $id) {
            throw new \InvalidArgumentException('signing_invalid');
        }
        $ricevuta['signature'] = ['alg' => 'ed25519', 'key_id' => $id, 'public_key' => base64_encode($pubblica), 'signed_at' => gmdate('Y-m-d\TH:i:s\Z')];
        $ricevuta['signature']['value'] = base64_encode(sodium_crypto_sign_detached(self::bytes($ricevuta), $privata));
        return $ricevuta;
    }

    /** Verifica locale; revoca e freschezza spettano al verificatore della richiesta.
     * $pubbliche: id => byte grezzi; $coperti: percorso puntato di uno sha256 => byte del contenuto.
     */
    public static function verifica(array $ricevuta, array $pubbliche, array $coperti = [], ?callable $disponibile = null): string
    {
        if (!isset($ricevuta['signature']) || (is_array($ricevuta['signature']) && !array_key_exists('value', $ricevuta['signature']))) { return 'firma_assente'; }
        try {
            if (!($disponibile ?? static fn(): bool => self::sodio())()) { return 'non_verificabile'; }
            $s = $ricevuta['signature'];
            if (!is_array($s) || ($s['alg'] ?? null) !== 'ed25519' || !is_string($s['key_id'] ?? null)
                || !is_string($s['signed_at'] ?? null) || preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D', $s['signed_at']) !== 1) { return 'firma_non_valida'; }
            $pubblica = self::decodifica($s['public_key'] ?? null, 32);
            $firma = self::decodifica($s['value'] ?? null, 64);
            if ($pubblica === null || $firma === null || $s['key_id'] !== 'ed25519:' . hash('sha256', $pubblica)
                || ($ricevuta['producer']['installation_key_id'] ?? null) !== $s['key_id']) { return 'firma_non_valida'; }
            try { $bytes = self::bytes($ricevuta); }
            catch (\InvalidArgumentException $e) { return 'firma_non_valida'; }
            if (!sodium_crypto_sign_verify_detached($firma, $bytes, $pubblica)) { return 'firma_non_valida'; }
            foreach ($coperti as $path => $contenuto) {
                $digest = $ricevuta;
                foreach (explode('.', (string) $path) as $key) {
                    if (!is_array($digest) || !array_key_exists($key, $digest)) { return 'contenuto_cambiato'; }
                    $digest = $digest[$key];
                }
                if (!is_string($contenuto) || !is_string($digest) || !hash_equals(hash('sha256', $contenuto), $digest)) { return 'contenuto_cambiato'; }
            }
            if (!isset($pubbliche[$s['key_id']]) || !is_string($pubbliche[$s['key_id']]) || !hash_equals($pubblica, $pubbliche[$s['key_id']])) { return 'chiave_sconosciuta'; }
            return 'firma_valida';
        } catch (\Throwable $e) { return 'non_verificabile'; }
    }

    private static function decodifica(mixed $encoded, int $lunghezza): ?string
    {
        if (!is_string($encoded)) { return null; }
        $bytes = base64_decode($encoded, true);
        return is_string($bytes) && strlen($bytes) === $lunghezza && base64_encode($bytes) === $encoded ? $bytes : null;
    }
}
