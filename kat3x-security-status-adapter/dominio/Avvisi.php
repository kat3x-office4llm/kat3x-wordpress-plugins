<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * security.alerts.summary 0.1.0: counts of the security alerts in a window, by closed category and gravity. Only counts:
 * no address, user name, email, user agent, request or file path ever passes (Fonti drops them). The incident register
 * is not built in 0.1.0 (its channel and times wait for the site owner): incidenti_aperti is always null.
 */
final class Avvisi
{
    public const NOME=Prodotto::SLUG.'/alerts-summary';
    public const FINESTRE=['24h'=>86400,'7d'=>604800,'30d'=>2592000];

    /** Zero counts of every closed category or gravity, in the closed order. */
    private static function zeri(array $chiavi): array { return array_fill_keys($chiavi,0); }

    public static function riassumi(mixed $input=[]): array
    {
        $in=Prodotto::ingresso(self::NOME,$input);
        if ($in===null) { return ['stato'=>'INPUT_INVALID']; }
        $finestra=$in['finestra'] ?? '7d';
        $l=Salute::lettura();
        if ($l['stato']==='NON_DISPONIBILE') {
            return ['stato'=>'NON_DISPONIBILE','codice_errore'=>'source_unavailable','finestra'=>$finestra,'observed_at'=>null,'coverage'=>'nessuna'];
        }
        $cat=self::zeri(Fonti::CATEGORIE); $grav=self::zeri(Fonti::GRAVITA); $totale=0;
        $out=['stato'=>$l['stato'],'finestra'=>$finestra];
        if (isset($l['dati'])) {
            $adesso=time(); $da=$adesso-self::FINESTRE[$finestra];
            foreach ($l['dati']['avvisi'] as $a) {
                if ($a['at']<$da || $a['at']>$adesso+60) { continue; }
                $cat[$a['categoria']]++; $grav[$a['gravita']]++; $totale++;
            }
        }
        // The incident register is NON_SCRITTO in 0.1.0: never a number here.
        $incidenti=null;
        return $out+['totale_avvisi'=>$totale,'per_categoria'=>$cat,'per_gravita'=>$grav,'incidenti_aperti'=>$incidenti,
            'observed_at'=>$l['dati']['observed_at'] ?? null,'coverage'=>$l['coverage']];
    }
}
