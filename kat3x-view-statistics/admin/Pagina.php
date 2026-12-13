<?php
declare(strict_types=1);
namespace Kat3x\ViewStatistics\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Kat3x\ViewStatistics\Ingresso;

/**
 * The statistics page for the shop team (contract 0.4 par. 5): the SAME three reads the store offers, on the same
 * snapshot, with the same digest. Read only; nothing is computed here that the reads do not give.
 */
final class Pagina
{
    public static function menu(): void
    {
        add_submenu_page('woocommerce','Kat3x View Statistics','Kat3x View Statistics','manage_woocommerce','kat3x-view-statistics',[self::class,'mostra']);
    }

    /** The last seven whole days in UTC, ending today at midnight. */
    public static function finestraPredefinita(?int $adesso=null): array
    {
        $fine=intdiv($adesso ?? time(),86400)*86400;
        return ['inizio'=>gmdate('Y-m-d\TH:i:s\Z',$fine-7*86400),'fine'=>gmdate('Y-m-d\TH:i:s\Z',$fine)];
    }

    /** The three reads of the page for one window: the same answers the abilities give. */
    public static function dati(array $finestra): array
    {
        return ['totali'=>Ingresso::esegui('summary',['finestra'=>$finestra]),'guide'=>Ingresso::esegui('guide-funnel',['finestra'=>$finestra]),
            'prodotti'=>Ingresso::esegui('product-funnel',['finestra'=>$finestra])];
    }

    public static function mostra(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You are not allowed to see this page.','kat3x-view-statistics')); }
        $finestra=self::finestraPredefinita();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page: the window only selects what is shown.
        if (isset($_GET['inizio'],$_GET['fine'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page: the window only selects what is shown.
            $finestra=['inizio'=>sanitize_text_field(wp_unslash($_GET['inizio'])),'fine'=>sanitize_text_field(wp_unslash($_GET['fine']))];
        }
        self::stampa(self::dati($finestra));
    }

    /** Prints the page for the given reads. */
    public static function stampa(array $d): void
    {
        $t=$d['totali'];
        echo '<div class="wrap"><h1>'.esc_html('Kat3x View Statistics').'</h1>';
        echo '<p>'.esc_html__('Aggregated counts of the store for one window: no person, no address, no order number is shown.','kat3x-view-statistics').'</p>';
        echo '<p class="k3xvs-stato">'.esc_html__('State:','kat3x-view-statistics').' '.esc_html($t['stato'].($t['codice']!==null?' ('.$t['codice'].')':'')).'</p>';
        if (is_array($t['finestra'])) {
            echo '<p>'.esc_html__('Window (UTC):','kat3x-view-statistics').' '.esc_html($t['finestra']['inizio'].' - '.$t['finestra']['fine']).'</p>';
        }
        echo '<p class="k3xvs-digest">'.esc_html__('Snapshot digest:','kat3x-view-statistics').' <code>'.esc_html((string) ($t['aggregato_digest'] ?? '-')).'</code></p>';
        if (is_array($t['copertura'])) {
            echo '<p>'.esc_html__('Coverage:','kat3x-view-statistics').' '.esc_html($t['copertura']['stato'].', '.$t['copertura']['giorni_osservati'].' / '.implode(', ',$t['copertura']['sorgenti_mancanti'])).'</p>';
        }
        echo '<p class="k3xvs-cams">'.esc_html__('Citation and assimilation measures:','kat3x-view-statistics').' '.esc_html($t['cams_chkcd']).'</p>';
        if (is_array($t['metriche'])) {
            echo '<table class="widefat k3xvs-totali"><tbody>';
            foreach ($t['metriche'] as $m) {
                echo '<tr data-nome="'.esc_attr($m['nome']).'" data-valore="'.esc_attr($m['valore']===null?'null':(string) $m['valore']).'"><td>'.esc_html($m['nome']).'</td><td>'
                    .esc_html($m['valore']===null?'-':(string) $m['valore']).'</td><td>'.esc_html($m['stato_misura']).'</td></tr>';
            }
            echo '</tbody></table>';
        }
        foreach (['guide'=>['guida_ref','lingua'],'prodotti'=>['product_ref','release']] as $parte=>[$a,$b]) {
            if (!is_array($d[$parte]['righe'] ?? null)) { continue; }
            echo '<table class="widefat k3xvs-'.esc_attr($parte).'"><tbody>';
            foreach ($d[$parte]['righe'] as $r) {
                foreach ($r['passi'] as $p) {
                    echo '<tr><td>'.esc_html($r[$a]).'</td><td>'.esc_html($r[$b]).'</td><td>'.esc_html($p['evento']).'</td><td>'.esc_html($p['valore']===null?'-':(string) $p['valore']).'</td></tr>';
                }
            }
            echo '</tbody></table>';
        }
        echo '</div>';
    }
}
