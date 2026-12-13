<?php
declare(strict_types=1);

namespace Kat3x\SecurityStatusAdapter\Scheletro;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Piano
{
    /** Nessuna riga duplicata viene scelta: tutte restano nel gruppo ambiguo. */
    public static function prepara(array $righe, callable $identita, array $mapping): array
    {
        $gruppi = [];
        foreach ($righe as $indice => $riga) {
            $id = $identita($riga);
            if (!is_string($id) || $id === '') { throw new \InvalidArgumentException('identity_invalid'); }
            $gruppi[$id][] = ['row' => $indice, 'value' => $riga];
        }
        $duplicati = [];
        foreach ($gruppi as $id => $gruppo) {
            if (count($gruppo) > 1) { $duplicati[] = ['kind' => 'duplicate_key', 'entity' => (string) $id, 'rows' => array_column($gruppo, 'row')]; }
        }
        return ['expected' => $gruppi, 'findings' => $duplicati, 'mapping_digest' => hash('sha256', Canonico::codifica($mapping))];
    }
}
