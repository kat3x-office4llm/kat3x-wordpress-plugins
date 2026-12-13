<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Nodo
{
    private const CIFRE = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    private const CONTROLLO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ*~$=U';
    private string $opzione;
    private Chiavi $chiavi;
    private \Closure $casuale;

    /** $disponibile si inietta nei test; senza, decide Firma::sodio() attraverso Chiavi. */
    public function __construct(private array $carta, ?callable $casuale = null, ?callable $disponibile = null)
    {
        $this->carta = Fabbrica::valida($carta);
        $prefix = str_replace('-', '_', $carta['product']['slug']);
        $this->opzione = $prefix . '_node';
        $this->chiavi = new Chiavi($prefix . '_installation', $disponibile);
        $this->casuale = $casuale === null ? static fn(int $n): string => random_bytes($n) : \Closure::fromCallable($casuale);
    }

    public static function codifica(string $bytes): string
    {
        if (strlen($bytes) !== 16) { throw new \InvalidArgumentException('node_random_invalid'); }
        $bits = '00';
        foreach (str_split($bytes) as $b) { $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT); }
        $code = '';
        foreach (str_split($bits, 5) as $part) { $code .= self::CIFRE[bindec($part)]; }
        return $code;
    }

    public static function macchina(string $code): string
    {
        if (preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/D', $code) !== 1) { throw new \InvalidArgumentException('node_code_invalid'); }
        return $code;
    }

    private static function controllo(string $code): string
    {
        $resto = 0;
        foreach (str_split(self::macchina($code)) as $c) { $resto = ($resto * 32 + strpos(self::CIFRE, $c)) % 37; }
        return self::CONTROLLO[$resto];
    }

    public static function mostra(string $code): string { return implode('-', str_split(self::macchina($code), 4)) . '-' . self::controllo($code); }

    public static function persona(string $input): string
    {
        $input = strtoupper($input);
        if (preg_match('/^(?:[0-9A-Z]{4}-){6}[0-9A-Z]{2}-[0-9A-Z*~$=]$/D', $input) !== 1) { throw new \InvalidArgumentException('node_code_invalid'); }
        $plain = str_replace('-', '', $input); $check = substr($plain, -1);
        $code = strtr(substr($plain, 0, -1), ['I' => '1', 'L' => '1', 'O' => '0']);
        self::macchina($code);
        $check = strtr($check, ['I' => '1', 'L' => '1', 'O' => '0']);
        if (self::controllo($code) !== $check) { throw new \InvalidArgumentException('node_check_invalid'); }
        return $code;
    }

    public static function indirizzo(string $url): string
    {
        $u = wp_parse_url($url);
        if (!is_array($u) || !isset($u['host'], $u['scheme']) || !in_array(strtolower($u['scheme']), ['http', 'https'], true)) { throw new \InvalidArgumentException('node_address_invalid'); }
        $port = $u['port'] ?? null; $default = strtolower($u['scheme']) === 'https' ? 443 : 80;
        return strtolower($u['host']) . ($port !== null && $port !== $default ? ':' . $port : '') . rtrim($u['path'] ?? '', '/');
    }

    private function impronta(#[\SensitiveParameter] string $segreto): string { return hash_hmac('sha256', self::indirizzo(home_url()), $segreto); }

    private function materiale(): array
    {
        $m = get_option($this->opzione, null);
        if (!is_array($m) || !is_string($m['code'] ?? null) || !is_string($m['secret'] ?? null) || !is_string($m['address'] ?? null)) { throw new \RuntimeException('node_invalid'); }
        self::macchina($m['code']);
        $s = base64_decode($m['secret'], true);
        if (!is_string($s) || strlen($s) !== 32 || base64_encode($s) !== $m['secret']) { throw new \RuntimeException('node_invalid'); }
        $m['secret'] = $s;
        if (!in_array($m['state'] ?? '', ['nuovo', 'shop_ref_configurato', 'chiave_non_valida', 'chiave_da_ammettere'], true)
            || !self::shopValido($m['shop_ref'] ?? null)) { throw new \RuntimeException('node_invalid'); }
        return $m;
    }

    public function attiva(bool $rete = false): array
    {
        if ($rete) {
            if (function_exists('wp_die')) { wp_die(esc_html__('Network activation is not supported. Code: node_network_activation_refused', 'kat3x-security-status-adapter')); }
            throw new \RuntimeException('node_network_activation_refused');
        }
        // Senza l estensione sodium: nessuna estrazione, nessuna chiave, nessuna opzione, nessuna eccezione.
        if (!$this->chiavi->disponibile()) { return ['nodo' => 'non_disponibile', 'chiave' => 'non_disponibile', 'codice' => 'node_sodium_missing']; }
        if (get_option($this->opzione, null) !== null) {
            try { $this->materiale(); }
            catch (\Throwable $e) { wp_die(esc_html('node_invalid')); throw new \RuntimeException('node_invalid'); }
            try { $key = $this->chiavi->attiva(false); }
            catch (\RuntimeException $e) {
                try { $this->guastoChiave($e); } catch (\RuntimeException $guasto) { $key = 'non_valida'; }
            }
            return ['nodo' => 'esistente', 'chiave' => $key];
        }
        $creata = false; $creato = false;
        try {
        // Tutte le estrazioni prima di qualsiasi opzione: un guasto non crea identita parziali.
        $code = self::codifica(($this->casuale)(16)); $secret = ($this->casuale)(32);
        if (strlen($secret) !== 32) { throw new \RuntimeException('node_random_invalid'); }
        $m = ['code' => $code, 'secret' => base64_encode($secret), 'address' => $this->impronta($secret), 'shop_ref' => 'locale-non-ammesso', 'state' => 'nuovo'];
        try {
            $key = $this->chiavi->attiva();
            $creata = $key === 'creata';
            $creato = Chiavi::inserisciUnaVolta($this->opzione, $m);
        } finally { sodium_memzero($secret); unset($m); }
        Chiavi::leggiPersistita($this->opzione);
        $this->materiale();
        return ['nodo' => $creato ? 'creato' : 'esistente', 'chiave' => $key];
        } catch (\Throwable $e) {
            // Nessuna identita a meta: si toglie solo cio che questa attivazione ha scritto.
            if ($creato) { delete_option($this->opzione); }
            if ($creata) { $this->chiavi->elimina(); }
            $pulita = Chiavi::senzaSegreti($e::class, $e->getMessage()); throw $pulita;
        }
    }

    private function salva(#[\SensitiveParameter] array $m): void
    {
        $m['secret'] = base64_encode($m['secret']);
        update_option($this->opzione, $m, false);
    }

    public function stato(): array
    {
        if (!$this->chiavi->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        try {
        $m = $this->materiale(); $state = $m['state']; $key = null;
        try { $key = $this->chiavi->pubblica()['key_id']; }
        catch (\RuntimeException $e) { $state = 'chiave_non_valida'; }
        if (!hash_equals($m['address'], $this->impronta($m['secret']))) { $state = 'indirizzo_cambiato'; }
        return ['nodo' => 'nodo:' . $this->carta['product']['slug'] . ':' . $m['code'], 'slug' => $this->carta['product']['slug'],
            'release' => $this->carta['product']['release'], 'build_digest' => $this->carta['distribution']['bill_of_materials_sha256'],
            'stato' => $state, 'shop_ref' => $m['shop_ref'], 'id_chiave' => $key];
        } catch (\Throwable $e) { $pulita = Chiavi::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
    }

    public function chiave(): array
    {
        $s = $this->stato(); $p = $this->chiavi->metadatiPubblici();
        return ['forma' => 'kat3x.nodo-chiave/0.1', 'nodo' => $s['nodo'], 'slug' => $s['slug'], 'release' => $s['release'], 'build_digest' => $s['build_digest'],
            'algoritmo' => 'ed25519', 'id_chiave' => $p['key_id'], 'chiave_pubblica' => base64_encode($p['public']), 'generata_il' => $p['generated_at']];
    }

    private function puoFirmare(): void
    {
        $s = $this->stato()['stato'];
        if ($s === 'indirizzo_cambiato') { throw new \RuntimeException('node_address_changed'); }
        if ($s === 'chiave_non_valida') { throw new \RuntimeException('key_invalid'); }
    }

    private function guastoChiave(\Throwable $e): never
    {
        $m = $this->materiale(); $m['state'] = 'chiave_non_valida'; $this->salva($m);
        throw new \RuntimeException('key_invalid');
    }

    public function firma(array $ricevuta): array
    {
        $this->puoFirmare(); $s = $this->stato();
        $ricevuta['contract'] = $this->carta['receipt_contract'];
        $ricevuta['producer']['node'] = $s['nodo']; $ricevuta['producer']['shop_ref'] = $s['shop_ref'];
        $ricevuta['producer']['plugin'] = ['slug' => $s['slug'], 'release' => $s['release'], 'build_digest' => $s['build_digest']];
        $ricevuta['producer']['installation_key_id'] = $s['id_chiave'];
        try { return $this->chiavi->firma($ricevuta); }
        catch (\RuntimeException $e) { $this->guastoChiave($e); }
    }

    private static function shopValido(mixed $v): bool
    {
        return is_string($v) && ($v === 'locale-non-ammesso' || preg_match('/^negozio:[0-9A-HJKMNP-TV-Z]{26}$/D', $v) === 1);
    }

    public function configura(string $shop): void
    {
        if (!self::shopValido($shop)) { throw new \InvalidArgumentException('shop_ref_invalid'); }
        $m = $this->materiale(); $m['shop_ref'] = $shop;
        if (!in_array($m['state'], ['chiave_non_valida', 'chiave_da_ammettere'], true)) { $m['state'] = $shop === 'locale-non-ammesso' ? 'nuovo' : 'shop_ref_configurato'; }
        $this->salva($m);
    }

    public function stessaIdentita(): void
    {
        try { $m = $this->materiale(); $m['address'] = $this->impronta($m['secret']); $this->salva($m); }
        catch (\Throwable $e) { $pulita = Chiavi::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
    }

    public function nuovaIdentita(): void
    {
        if (!$this->chiavi->disponibile()) { throw new \RuntimeException('node_sodium_missing'); }
        try {
        $code = self::codifica(($this->casuale)(16)); $secret = ($this->casuale)(32);
        if (strlen($secret) !== 32) { throw new \RuntimeException('node_random_invalid'); }
        $m = ['code' => $code, 'secret' => $secret, 'address' => $this->impronta($secret), 'shop_ref' => 'locale-non-ammesso', 'state' => 'nuovo'];
        $this->chiavi->ruota(); $this->salva($m); sodium_memzero($secret);
        } catch (\Throwable $e) { $pulita = Chiavi::senzaSegreti($e::class, $e->getMessage()); throw $pulita; }
    }

    public function ruota(): void
    {
        $m = $this->materiale(); $this->chiavi->ruota(); $m['state'] = 'chiave_da_ammettere'; $this->salva($m);
    }

    public function ammissione(string $codice): array
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $codice) !== 1) { throw new \InvalidArgumentException('admission_code_invalid'); }
        $this->puoFirmare(); $key = $this->chiave();
        $frase = 'kat3x.nodo-ammissione/0.1|' . $key['nodo'] . '|' . $key['id_chiave'] . '|' . $codice;
        try { $signature = $this->chiavi->firmaFrase($frase); }
        catch (\RuntimeException $e) { $this->guastoChiave($e); }
        return ['chiave' => $key, 'frase' => $frase, 'firma' => $signature];
    }

    public function disinstalla(): void { delete_option($this->opzione); $this->chiavi->elimina(); }

    public function definizioni(): array
    {
        $slug = $this->carta['product']['slug'];
        return [['name' => $slug . '/node-status', 'readonly' => true, 'mcp_public' => true, 'label' => __('Node status', 'kat3x-security-status-adapter'), 'description' => __('Read local node identity and state.', 'kat3x-security-status-adapter'), 'category' => $slug, 'read' => fn(): array|\WP_Error => $this->chiavi->disponibile() ? $this->stato() : new \WP_Error('node_sodium_missing', 'node_sodium_missing')],
            ['name' => $slug . '/node-key', 'readonly' => true, 'mcp_public' => true, 'label' => __('Node public key', 'kat3x-security-status-adapter'), 'description' => __('Read the public signing key.', 'kat3x-security-status-adapter'), 'category' => $slug, 'read' => fn(): array|\WP_Error => $this->chiavi->disponibile() ? $this->chiave() : new \WP_Error('node_sodium_missing', 'node_sodium_missing')]];
    }
}
