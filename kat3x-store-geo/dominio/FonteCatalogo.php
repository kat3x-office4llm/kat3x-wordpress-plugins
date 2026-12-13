<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Kat3x\StoreCatalog\Proiezione as Catalogo;

final class FonteCatalogo implements Fonte
{
    private const PLUGIN = 'kat3x-store-catalog/kat3x-store-catalog.php';

    public static function attivo(): bool
    {
        // A plugin loaded by the current WordPress bootstrap is active for this request.
        // The configured list also lets the caller distinguish a plugin that failed to load.
        return function_exists('kat3x_store_catalog_carta')
            || in_array(self::PLUGIN, (array) get_option('active_plugins', []), true)
            || (is_multisite() && isset(get_site_option('active_sitewide_plugins', [])[self::PLUGIN]));
    }

    public function id(): string
    {
        return 'S04';
    }

    public function voci(): array
    {
        if (!class_exists(Catalogo::class, false) || !function_exists('wc_get_product_id_by_sku')) {
            throw new FonteNonDisponibile('catalogo_non_disponibile');
        }

        try {
            $assente = new \stdClass();
            $salvata = get_option(Catalogo::OPZIONE, $assente);
            $proiezione = Catalogo::leggi();
            $corrente = $proiezione['corrente'] ?? null;
            // Catalogo::leggi() also returns an empty projection for malformed options.
            // A new installation can have an empty list. A malformed option is an error.
            if (!is_array($corrente) || ($proiezione['schema'] ?? null) !== 's04.proiezione/0.1'
                || ($salvata !== $assente && (!is_array($salvata)
                    || ($salvata['schema'] ?? null) !== $proiezione['schema']
                    || ($salvata['corrente'] ?? null) !== $corrente))) {
                throw new FonteNonDisponibile('proiezione_catalogo_non_valida');
            }

            $voci = [];
            foreach ($corrente as $prodotto) {
                if (!is_array($prodotto) || !self::formatoValido($prodotto)) {
                    throw new FonteNonDisponibile('voce_catalogo_non_valida');
                }
                $post = (int) wc_get_product_id_by_sku($prodotto['product_id']);
                foreach ($prodotto['lingue'] as $locale) {
                    if (!is_string($locale) || $locale === '') {
                        throw new FonteNonDisponibile('lingua_catalogo_non_valida');
                    }
                    $lingua = Catalogo::lingua($locale);
                    $voci[] = [
                        'id' => $prodotto['product_id'],
                        'fonte' => $this->id(),
                        'tipo' => 'prodotto',
                        'titolo' => $prodotto['nome'],
                        'lingua' => $lingua['codice'] ?? str_replace('_', '-', $locale),
                        'revisione_fonte' => $prodotto['release'],
                        'stato' => 'PUBBLICATO',
                        'approval_ref' => $prodotto['approval_ref'],
                        'post_id' => $post,
                    ];
                }
            }
            return $voci;
        } catch (FonteNonDisponibile $errore) {
            throw $errore;
        } catch (\Throwable) {
            throw new FonteNonDisponibile('catalogo_non_disponibile');
        }
    }

    private static function formatoValido(array $prodotto): bool
    {
        foreach (['product_id', 'nome', 'release', 'approval_ref'] as $campo) {
            if (!is_string($prodotto[$campo] ?? null) || $prodotto[$campo] === '') {
                return false;
            }
        }
        return is_array($prodotto['lingue'] ?? null) && array_is_list($prodotto['lingue']);
    }
}
