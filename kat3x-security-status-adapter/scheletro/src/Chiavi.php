<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Chiavi
{
    private \Closure $disponibile;

    /** $disponibile si inietta nei test come in Firma::verifica; senza, decide Firma::sodio(). */
    public function __construct(private string $opzione, ?callable $disponibile = null)
    {
        if (preg_match('/^[a-z0-9_]+$/D', $opzione) !== 1) { throw new \InvalidArgumentException('option_invalid'); }
        $this->disponibile = $disponibile === null ? static fn(): bool => Firma::sodio() : \Closure::fromCallable($disponibile);
    }

    public function disponibile(): bool { return ($this->disponibile)() === true; }

    /**
     * Un errore nato vicino ai byte di chiave esce come eccezione NUOVA: stessa classe e messaggio,
     * nessun previous, nessuna traccia della funzione che teneva la chiave (su PHP 8.1 la traccia
     * stampa gli argomenti, e #[\SensitiveParameter] protegge solo dalla 8.2).
     */
    public static function senzaSegreti(string $classe, string $messaggio): \Throwable
    {
        // Classe e messaggio come stringhe: l eccezione originale non entra negli argomenti della traccia nuova.
        try { $nuova = new $classe($messaggio); } catch (\Throwable $x) { $nuova = null; }
        return $nuova instanceof \Throwable ? $nuova : new \RuntimeException('key_invalid');
    }

    public function attiva(bool $crea = true): string
    {
        if (!$this->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        $creata = false;
        try {
        if ($crea && self::leggiPersistita($this->opzione) === null) {
            $pair = sodium_crypto_sign_keypair();
            $pub = sodium_crypto_sign_publickey($pair); $priv = sodium_crypto_sign_secretkey($pair);
            $value = ['id' => 'ed25519:' . hash('sha256', $pub), 'public' => base64_encode($pub), 'private' => base64_encode($priv), 'generated_at' => gmdate('Y-m-d\TH:i:s\Z')];
            // INSERT IGNORE non aggiorna il vincitore; add_option puo sovrascriverlo.
            try { $creata = self::inserisciUnaVolta($this->opzione, $value); }
            finally { sodium_memzero($pair); sodium_memzero($priv); unset($value); }
        }
        $m = $this->materiale(true);
        try {
            $public = ['id' => $m['id'], 'public' => base64_encode($m['public']), 'generated_at' => $m['generated_at']];
            $ripristinata = self::leggiPersistita($this->opzione . '_public') !== $public;
            self::svuotaCache($this->opzione . '_public');
            if ($ripristinata) { update_option($this->opzione . '_public', $public, false); }
            self::svuotaCache($this->opzione . '_public');
            $p = $this->pubblica();
            if ($p['key_id'] !== $m['id'] || !hash_equals($p['public'], $m['public'])) { throw new \RuntimeException('key_invalid'); }
            return $creata ? 'creata' : ($ripristinata ? 'pubblica_ripristinata' : 'esistente');
        } finally { sodium_memzero($m['private']); }
        } catch (\Throwable $e) {
            // Nessuna identita a meta: si toglie solo cio che questa chiamata ha creato.
            if ($creata) { $this->elimina(); }
            $pulita = self::senzaSegreti($e::class, $e->getMessage()); throw $pulita;
        }
    }

    private static function svuotaCache(string $opzione): void
    {
        wp_cache_delete($opzione, 'options'); wp_cache_delete('notoptions', 'options'); wp_cache_delete('alloptions', 'options');
    }

    /** Legge il vincitore dal database, senza cache ne filtri get_option. */
    public static function leggiPersistita(string $opzione): mixed
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared persistence access must observe the database winner and INSERT IGNORE atomicity; option caches and filters cannot establish the winning key.
        $raw = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $opzione));
        if ($wpdb->last_error !== '') { throw new \RuntimeException('key_invalid'); }
        return $raw === null ? null : maybe_unserialize($raw);
    }

    public static function inserisciUnaVolta(string $opzione, #[\SensitiveParameter] array $valore): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared persistence access must observe the database winner and INSERT IGNORE atomicity; option caches and filters cannot establish the winning key.
        $rows = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", $opzione, maybe_serialize($valore)));
        if ($rows === false || $wpdb->last_error !== '') { throw new \RuntimeException('key_invalid'); }
        self::svuotaCache($opzione);
        return $rows === 1;
    }

    private function materiale(bool $persistita = false): array
    {
        try {
        $m = $persistita ? self::leggiPersistita($this->opzione) : get_option($this->opzione, null);
        if (!is_array($m) || !isset($m['id'], $m['public'], $m['private'])) { throw new \RuntimeException('key_invalid'); }
        $pub = is_string($m['public']) ? base64_decode($m['public'], true) : false;
        $priv = is_string($m['private']) ? base64_decode($m['private'], true) : false;
        if (!is_string($pub) || !is_string($priv) || strlen($priv) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || base64_encode($pub) !== $m['public'] || base64_encode($priv) !== $m['private']
            || !hash_equals($pub, sodium_crypto_sign_publickey_from_secretkey($priv)) || $m['id'] !== 'ed25519:' . hash('sha256', $pub)) { throw new \RuntimeException('key_invalid'); }
        $seed = substr($priv, 0, SODIUM_CRYPTO_SIGN_SEEDBYTES);
        try { $derived = sodium_crypto_sign_seed_keypair($seed); } finally { sodium_memzero($seed); }
        try { if (!hash_equals(sodium_crypto_sign_secretkey($derived), $priv)) { throw new \RuntimeException('key_invalid'); } }
        finally { sodium_memzero($derived); }
        return ['id' => $m['id'], 'public' => $pub, 'private' => $priv, 'generated_at' => $m['generated_at'] ?? gmdate('Y-m-d\TH:i:s\Z')];
        } catch (\Throwable $e) { $pulita = self::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
    }

    /** La lettura pubblica non carica mai l opzione privata. */
    public function metadatiPubblici(): array
    {
        $m = get_option($this->opzione . '_public', null);
        if (!is_array($m) || !is_string($m['public'] ?? null) || !is_string($m['id'] ?? null) || !is_string($m['generated_at'] ?? null)) { throw new \RuntimeException('key_invalid'); }
        $pub = base64_decode($m['public'], true);
        if (!is_string($pub) || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || base64_encode($pub) !== $m['public'] || $m['id'] !== 'ed25519:' . hash('sha256', $pub)) { throw new \RuntimeException('key_invalid'); }
        return ['key_id' => $m['id'], 'public' => $pub, 'generated_at' => $m['generated_at']];
    }

    public function pubblica(): array
    {
        $m = $this->metadatiPubblici();
        return ['key_id' => $m['key_id'], 'public' => $m['public']];
    }

    public function ruota(): void
    {
        if (!$this->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        try {
        $pair = sodium_crypto_sign_keypair(); $pub = sodium_crypto_sign_publickey($pair); $priv = sodium_crypto_sign_secretkey($pair);
        $m = ['id' => 'ed25519:' . hash('sha256', $pub), 'public' => base64_encode($pub), 'private' => base64_encode($priv), 'generated_at' => gmdate('Y-m-d\TH:i:s\Z')];
        try {
            update_option($this->opzione, $m, false);
            update_option($this->opzione . '_public', ['id' => $m['id'], 'public' => $m['public'], 'generated_at' => $m['generated_at']], false);
        } finally { sodium_memzero($pair); sodium_memzero($priv); unset($m); }
        } catch (\Throwable $e) { $pulita = self::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
    }

    public function elimina(): void { delete_option($this->opzione); delete_option($this->opzione . '_public'); }

    private function validaPerFirma(): array
    {
        $m = $this->materiale();
        try {
            $p = $this->pubblica();
            if ($p['key_id'] !== $m['id'] || !hash_equals($p['public'], $m['public'])) { throw new \RuntimeException('key_invalid'); }
            return $m;
        } catch (\Throwable $e) { sodium_memzero($m['private']); throw new \RuntimeException('key_invalid'); }
    }

    public function firmaFrase(string $frase): string
    {
        if (!$this->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        $m = $this->validaPerFirma();
        try { return base64_encode(sodium_crypto_sign_detached($frase, $m['private'])); }
        catch (\Throwable $e) { $pulita = self::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
        finally { sodium_memzero($m['private']); }
    }

    public function firma(array $ricevuta): array
    {
        if (!$this->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        $m = $this->validaPerFirma();
        try { return Firma::firma($ricevuta, $m['private'], $m['id']); }
        catch (\Throwable $e) { $pulita = self::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
        finally { sodium_memzero($m['private']); }
    }
}
