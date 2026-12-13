<?php
declare(strict_types=1);
namespace Kat3x\LicenseUpdatesBridge;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The only place where the provisional settings live (D13-139).
 * Each value has a name, a provisional value and a WordPress filter:
 * kat3x_license_updates_bridge_<name>. Nothing else in the plugin repeats a value.
 */
final class Impostazioni
{
    public const FILTRO = 'kat3x_license_updates_bridge_';
    public const PREDEFINITI = [
        // F01: the rights engine is WooCommerce itself, behind the MotoreDiritti adapter.
        'motore' => 'woocommerce_core',
        // F02: full refund, cancellation or chargeback recorded as one of these order states ends the right of every line.
        'stati_che_tolgono_il_diritto' => ['refunded', 'cancelled'],
        // F02: a partial refund ends only the refunded lines.
        'rimborso_parziale' => 'solo_righe_rimborsate',
        // F03: months of downloads and updates from the paid date; also the per-offer duration of a Studio artifact right.
        'durata_mesi' => 12,
        // F03: no grace period; a renewal is a new order.
        'grazia_giorni' => 0,
        // F04: no per-site keys or activations in 0.1; the right belongs to the account.
        'chiavi_per_sito' => false,
        // F05: who approves releases and rollbacks, and the WordPress permission that stands for that role here.
        'approva_release' => 'founder',
        'permesso_approvazione' => 'manage_options',
        // F06: signed download links are valid for this many hours.
        'validita_link_ore' => 24,
        // E03: free releases hosted on wordpress.org stay outside this plugin.
        'prodotti_canale_wordpress_org' => ['kat3x-catalog-guard'],
        // B09 is not decided: no release key is trusted until the shop owner adds one (base64 Ed25519 public keys).
        'chiavi_fidate_release' => [],
    ];
    public const FONTE = [
        'motore' => 'F01 D13-139', 'stati_che_tolgono_il_diritto' => 'F02 D13-139', 'rimborso_parziale' => 'F02 D13-139',
        'durata_mesi' => 'F03 D13-139', 'grazia_giorni' => 'F03 D13-139', 'chiavi_per_sito' => 'F04 D13-139',
        'approva_release' => 'F05 D13-139', 'permesso_approvazione' => 'F05 D13-139', 'validita_link_ore' => 'F06 D13-139',
        'prodotti_canale_wordpress_org' => 'E03 D13-139', 'chiavi_fidate_release' => 'B09 not decided',
    ];

    public static function valore(string $nome): mixed
    {
        if (!array_key_exists($nome, self::PREDEFINITI)) { throw new \InvalidArgumentException('setting_unknown'); }
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the literal prefix kat3x_license_updates_bridge_ is ours; $nome is a key of PREDEFINITI, checked above.
        $valore = function_exists('apply_filters') ? apply_filters('kat3x_license_updates_bridge_' . $nome, self::PREDEFINITI[$nome]) : self::PREDEFINITI[$nome];
        $atteso = gettype(self::PREDEFINITI[$nome]);
        // A filter that returns another type is ignored: the provisional value stays.
        return gettype($valore) === $atteso ? $valore : self::PREDEFINITI[$nome];
    }

    public static function tutte(): array
    {
        $out = [];
        foreach (array_keys(self::PREDEFINITI) as $nome) {
            $out[$nome] = ['valore' => self::valore($nome), 'provvisorio' => self::PREDEFINITI[$nome], 'fonte' => self::FONTE[$nome], 'filtro' => self::FILTRO . $nome];
        }
        return $out;
    }

    public static function scadenza(int $pagato_il): int
    {
        $mesi = max(0, (int) self::valore('durata_mesi'));
        $grazia = max(0, (int) self::valore('grazia_giorni'));
        $data = (new \DateTimeImmutable('@' . $pagato_il))->modify('+' . $mesi . ' months');
        return $data->getTimestamp() + $grazia * 86400;
    }

    public static function solo_righe_rimborsate(): bool
    {
        return self::valore('rimborso_parziale') === 'solo_righe_rimborsate';
    }

    public static function stati_revoca(): array
    {
        return array_values(array_filter((array) self::valore('stati_che_tolgono_il_diritto'), 'is_string'));
    }
}
