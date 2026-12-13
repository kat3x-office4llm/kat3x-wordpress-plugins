<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\StoreGeo\{Archivio,FonteCatalogo,Fonti,FonteNonDisponibile,Impostazioni,Letture,Prodotto,Proiezione,Pubblicazione};

/**
 * The screen where an administrator looks at the next version of the index, approves it, or goes back to an older one.
 * Every change needs the approver permission and a nonce. Nothing here is reachable by an AI assistant.
 */
final class Pagina
{
    public const NONCE='kat3x_store_geo_gestione';

    public static function menu(): void
    {
        add_submenu_page('woocommerce',__('Index for AI assistants','kat3x-store-geo'),__('Index for AI assistants','kat3x-store-geo'),
            Impostazioni::permessoApprovatoreCap(),'kat3x-store-geo',[self::class,'mostra']);
    }

    /** One entry point for every change: permission first, then the nonce, then the closed list of actions. */
    public static function richiedi(string $azione, mixed $input, string $nonce): array
    {
        if (!Prodotto::permessoApprovatore()) { return ['esito'=>'NEGATO','motivo'=>'permission_denied','revisione_servita'=>Archivio::servita()]; }
        if (!wp_verify_nonce($nonce,self::NONCE) || !is_array($input)) { return ['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata','revisione_servita'=>Archivio::servita()]; }
        return match ($azione) {
            'anteprima'=>Pubblicazione::prepara('amministrazione'),
            'approva'=>Pubblicazione::pubblicaStaging(['via'=>'amministrazione']),
            'ritorna'=>Pubblicazione::ritorna(is_string($input['revisione']??null)?$input['revisione']:''),
            default=>['esito'=>'NEGATO','motivo'=>'richiesta_rifiutata','revisione_servita'=>Archivio::servita()],
        };
    }

    private static function bottone(string $azione, string $label, array $hidden=[]): void
    {
        echo '<form method="post" style="display:inline">';
        wp_nonce_field(self::NONCE,'_wpnonce',false);
        echo '<input type="hidden" name="azione" value="'.esc_attr($azione).'">';
        foreach ($hidden as $k=>$v) { echo '<input type="hidden" name="'.esc_attr($k).'" value="'.esc_attr($v).'">'; }
        submit_button($label,'secondary','submit',false);
        echo '</form> ';
    }

    private static function fonti(): string
    {
        if (!FonteCatalogo::attivo()) {
            $motivo = __('Store Catalog inactive', 'kat3x-store-geo');
        } else {
            try {
                $fonte = Fonti::attive()['S04'] ?? null;
                if ($fonte === null) {
                    throw new FonteNonDisponibile('catalogo_non_disponibile');
                }
                $voci = $fonte->voci();
                if ($voci !== []) {
                    $esito = Proiezione::filtra('S04', $voci);
                    $scarti = array_count_values($esito['scartate']);
                    arsort($scarti, SORT_NUMERIC);
                    $piuFrequente = match (array_key_first($scarti)) {
                        null => '—',
                        'locale_non_supportata' => __('unsupported language', 'kat3x-store-geo'),
                        'non_verificabile' => __('page unavailable', 'kat3x-store-geo'),
                        'non_pubblica', 'non_pubblicata' => __('not public', 'kat3x-store-geo'),
                        'nascosta' => __('hidden product', 'kat3x-store-geo'),
                        'protetta' => __('password protection', 'kat3x-store-geo'),
                        default => __('invalid entry', 'kat3x-store-geo'),
                    };
                    return sprintf(
                        /* translators: 1: entries included, 2: entries skipped, 3: most common reason. */
                        __('Store products are connected (%1$d included, %2$d skipped, most common reason: %3$s).', 'kat3x-store-geo'),
                        count($esito['pubbliche']),
                        count($esito['scartate']),
                        $piuFrequente
                    );
                }
                $motivo = __('no approved product entries', 'kat3x-store-geo');
            } catch (FonteNonDisponibile $errore) {
                $motivo = match ($errore->getMessage()) {
                    'proiezione_catalogo_non_valida', 'voce_catalogo_non_valida', 'lingua_catalogo_non_valida'
                        => __('invalid product list data in Store Catalog', 'kat3x-store-geo'),
                    default => __('catalog list unavailable', 'kat3x-store-geo'),
                };
            } catch (\Throwable) {
                $motivo = __('catalog list unavailable', 'kat3x-store-geo');
            }
        }
        /* translators: %s: reason why Store Catalog products are not connected. */
        return sprintf(__('Store products are not connected (%s).', 'kat3x-store-geo'), $motivo);
    }

    public static function mostra(): void
    {
        if (!Prodotto::permessoApprovatore()) { wp_die(esc_html(Prodotto::messaggio('permission_denied'))); }
        echo '<div class="wrap"><h1>'.esc_html__('Index for AI assistants','kat3x-store-geo').'</h1>';
        echo '<p>' . esc_html(self::fonti()) . '</p>';
        echo '<p>' . esc_html__('Guides are not connected in this release.', 'kat3x-store-geo') . ' '
            . esc_html__('By default, publication waits for approval.', 'kat3x-store-geo') . '</p>';
        $method=isset($_SERVER['REQUEST_METHOD'])?sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'])):'get';
        if ($method==='post') {
            // The nonce first; then only the fields the form sends, each by name. A refused nonce gives the refusal of richiedi().
            if (!isset($_POST['_wpnonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])),self::NONCE)) { $r=self::richiedi('',[],''); }
            else { $r=self::richiedi(isset($_POST['azione'])&&is_string($_POST['azione'])?sanitize_key(wp_unslash($_POST['azione'])):'',['revisione'=>isset($_POST['revisione'])&&is_string($_POST['revisione'])?sanitize_text_field(wp_unslash($_POST['revisione'])):''],sanitize_text_field(wp_unslash($_POST['_wpnonce']))); }
            $motivo=is_string($r['motivo']??null)?Prodotto::messaggio(explode(':',$r['motivo'])[0]):'';
            echo '<div class="notice notice-info"><p><strong>'.esc_html((string)$r['esito']).'</strong> '.esc_html($motivo).'</p></div>';
        }
        $status=Letture::stato();
        echo '<h2>'.esc_html__('What is online now','kat3x-store-geo').'</h2><p>'.esc_html(sprintf(
            /* translators: 1: version of the index, 2: state */
            __('Version %1$s, state: %2$s.','kat3x-store-geo'),(string)($status['revisione']??'-'),(string)$status['stato'])).'</p>';
        $preview=Letture::anteprima();
        echo '<h2>'.esc_html__('Next version','kat3x-store-geo').'</h2>';
        if ($preview['candidato']===null) {
            echo '<p>'.esc_html__('No new version is waiting. Prepare a preview to see what would change.','kat3x-store-geo').'</p>';
        } else {
            $c=$preview['candidato'];
            echo '<p>'.esc_html(sprintf(
                /* translators: 1: version, 2: number of added pages, 3: number of removed pages */
                __('Version %1$s: %2$d pages added, %3$d pages removed.','kat3x-store-geo'),$c['revisione'],count($c['aggiunte']),count($c['tolte']))).'</p>';
            echo '<pre style="max-height:20em;overflow:auto">'.esc_html($c['testo']).'</pre>';
            self::bottone('approva',__('Approve and publish','kat3x-store-geo'));
        }
        self::bottone('anteprima',__('Prepare a preview','kat3x-store-geo'));
        echo '<h2>'.esc_html__('Older versions','kat3x-store-geo').'</h2><table class="widefat"><tbody>';
        foreach (Archivio::leggi()['revisioni'] as $rev=>$meta) {
            echo '<tr><td>'.esc_html((string)$rev).'</td><td>'.esc_html((string)$meta['pubblicata_il']).'</td><td>';
            if ((string)$rev!==Archivio::servita()) { self::bottone('ritorna',__('Go back to this version','kat3x-store-geo'),['revisione'=>(string)$rev]); }
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<h2>'.esc_html__('Settings','kat3x-store-geo').'</h2><p>'.esc_html__('These are provisional settings. A developer changes each one with the filter shown, in one place, without editing the plugin.','kat3x-store-geo').'</p><table class="widefat"><tbody>';
        foreach (Impostazioni::tutte() as $nome=>$p) {
            echo '<tr><td><code>'.esc_html($nome).'</code></td><td><code>'.esc_html((string)wp_json_encode($p['valore'])).'</code></td><td><code>'.esc_html($p['filtro']).'</code></td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
