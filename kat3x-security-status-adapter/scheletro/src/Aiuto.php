<?php
/** Contextual help supplied and translated by the product. */
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Aiuto
{
    public static function aggancia(string $suffissoPagina, array $sezioni, array $collegamenti = []): void
    {
        if ($suffissoPagina === '') { return; }
        add_action('load-' . $suffissoPagina, static function () use ($sezioni, $collegamenti): void {
            $schermata = get_current_screen();
            if ($schermata === null) { return; }
            foreach ($sezioni as $sezione) {
                $schermata->add_help_tab([
                    'id' => $sezione['id'],
                    'title' => esc_html($sezione['titolo']),
                    'content' => wp_kses_post($sezione['testo']),
                ]);
            }
            if ($collegamenti !== []) {
                $schermata->set_help_sidebar(wp_kses_post(implode("\n", $collegamenti)));
            }
        });
    }
}
