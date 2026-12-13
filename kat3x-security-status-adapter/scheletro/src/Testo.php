<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Testo
{
    public function __construct(private string $domain) {}

    public function carica(string $pluginFile): bool
    {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The release ZIP ships no translations; language packs in WP_LANG_DIR/plugins load first. This only adds a languages/ folder placed next to the plugin.
        return load_plugin_textdomain($this->domain, false, dirname(plugin_basename($pluginFile)) . '/languages');
    }

}
