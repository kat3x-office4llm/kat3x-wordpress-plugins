<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The rights cycle, driven by WooCommerce order hooks only. Nothing here is callable
 * by an assistant: there is no write operation in the plugin's public surface.
 * Every signal re-reads the order from the engine; the payload of a signal is never trusted.
 */
final class Ciclo
{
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

    public static function aggancia(): void
    {
        add_action('woocommerce_order_status_changed', static function ($ordine, $da = '', $a = ''): void {
            (new self())->ricevi((int) $ordine, 'stato:' . (string) $a);
        }, 20, 3);
        add_action('woocommerce_order_partially_refunded', static function ($ordine, $rimborso = 0): void {
            (new self())->ricevi((int) $ordine, 'rimborso:' . (int) $rimborso);
        }, 20, 2);
        add_action(Registro::EVENTO_CRON, static function (): void { (new self())->scadenze(); });
    }

    private function ora(): int { return (int) ($this->orologio)(); }

    public static function rif(int $ordine, int $riga): string { return 'o' . $ordine . ':r' . $riga; }

    /**
     * One signal about one order. The key (order, signal) deduplicates a repeated
     * change of state; the effect is decided by the order as it is now.
     */
    public function ricevi(int $ordine, string $segnale, array $dichiarato = []): array
    {
        if (!$this->motore->disponibile()) { return ['esito' => 'NON_VERIFICABILE', 'concessi' => 0, 'revocati' => 0]; }
        Registro::pronto();
        $o = $this->motore->ordine($ordine);
        if ($o === null) { return ['esito' => 'ORDINE_ASSENTE', 'concessi' => 0, 'revocati' => 0]; }
        // A value declared by the caller (for example "paid") is never read: only the engine decides.
        unset($dichiarato);
        $adesso = $this->ora();
        if (!$this->registro->evento('segnale:' . $ordine . ':' . $segnale, 'interno_segnale', $adesso, ['order_ref' => 'o' . $ordine])) {
            return ['esito' => 'DUPLICATO', 'concessi' => 0, 'revocati' => 0];
        }
        $revoca_tutto = in_array($o['stato'], Impostazioni::stati_revoca(), true);
        $concessi = 0; $revocati = 0;
        foreach ($o['righe'] as $r) {
            if (!$r['scaricabile']) { continue; }
            $rif = self::rif($ordine, $r['riga']);
            $riga = $this->registro->diritto('prodotto', $rif);
            if ($revoca_tutto || ($r['rimborsata'] && Impostazioni::solo_righe_rimborsate())) {
                if ($this->revoca($ordine, $r, $riga, $adesso)) { ++$revocati; }
                continue;
            }
            if (!$o['pagato'] || $o['pagato_il'] === null) { continue; }
            if ($riga !== null && $riga['stato'] === 'revocato') { continue; }
            if ($riga !== null && $riga['stato'] === 'attivo') { continue; }
            if ($this->concedi($o, $r, $adesso)) { ++$concessi; }
        }
        if ($concessi > 0) {
            $this->registro->evento('payment_settled:' . $ordine, 'payment_settled', $adesso, ['order_ref' => 'o' . $ordine]);
        }
        return ['esito' => 'APPLICATO', 'concessi' => $concessi, 'revocati' => $revocati];
    }

    private function concedi(array $o, array $r, int $adesso): bool
    {
        $scade = Impostazioni::scadenza((int) $o['pagato_il']);
        $this->motore->concedi($o['id'], $r['riga'], $scade);
        $nuovo = $this->registro->inserisci(['tipo' => 'prodotto', 'rif' => self::rif($o['id'], $r['riga']), 'ordine' => $o['id'], 'riga' => $r['riga'],
            'prodotto' => $r['prodotto'], 'utente' => $o['utente'], 'progetto' => $r['progetto'], 'revisione' => $r['revisione'], 'offerta' => $r['offerta'],
            'concesso_il' => $adesso, 'scade_il' => $scade]);
        if ($nuovo) {
            $this->registro->evento('entitlement_granted:' . self::rif($o['id'], $r['riga']), 'entitlement_granted', $adesso,
                ['product_ref' => (string) $r['prodotto'], 'order_ref' => 'o' . $o['id'], 'line_ref' => 'r' . $r['riga'], 'entitlement_ref' => self::ref_esterno(self::rif($o['id'], $r['riga']))]);
        }
        return $nuovo;
    }

    private function revoca(int $ordine, array $r, ?array $riga, int $adesso): bool
    {
        if ($riga !== null && $riga['stato'] === 'revocato') { return false; }
        $fatti = $this->motore->revoca($ordine, $r['riga']);
        if ($riga === null) { return false; }
        $this->registro->cambia((int) $riga['id'], 'revocato', $adesso, $fatti);
        $rif = self::rif($ordine, $r['riga']);
        $this->registro->evento('refund:' . $rif, 'refund', $adesso, ['product_ref' => (string) $r['prodotto'], 'order_ref' => 'o' . $ordine, 'line_ref' => 'r' . $r['riga']]);
        $this->registro->evento('entitlement_revoked:' . $rif, 'entitlement_revoked', $adesso, ['product_ref' => (string) $r['prodotto'], 'entitlement_ref' => self::ref_esterno($rif)]);
        return true;
    }

    /** Daily sweep: marks expired rights and records entitlement_expired once. */
    public function scadenze(): int
    {
        Registro::pronto();
        $n = 0; $adesso = $this->ora();
        foreach ($this->registro->attivi() as $riga) {
            if ((int) $riga['scade_il'] > 0 && (int) $riga['scade_il'] < $adesso) {
                $this->registro->cambia((int) $riga['id'], 'scaduto', $adesso);
                $this->registro->evento('entitlement_expired:' . $riga['tipo'] . ':' . $riga['rif'], 'entitlement_expired', $adesso,
                    ['product_ref' => (string) $riga['prodotto'], 'entitlement_ref' => self::ref_esterno((string) $riga['rif'])]);
                ++$n;
            }
        }
        return $n;
    }

    /** Opaque reference: never the order number, the line or the customer. */
    public static function ref_esterno(string $rif): string
    {
        return 'ent_' . substr(hash_hmac('sha256', $rif, wp_salt('nonce')), 0, 24);
    }
}
