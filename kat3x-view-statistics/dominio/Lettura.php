<?php
declare(strict_types=1);
namespace Kat3x\ViewStatistics;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The three reads of S07 (contract 0.4 par. 2, 4 and 5) on ONE snapshot of already aggregated counts. The snapshot comes
 * from a declared input (Ingresso): this plugin does not collect events, does not deduplicate, does not attribute channels
 * and does not aggregate (decision of the Senior for S07: event transport and EQ01 are open). What it does here:
 * - checks the request (UTC window with Z, allowed dimensions and metrics; CAMS/CHKCD metrics refused by name);
 * - checks the snapshot (shape, same window, same environment, not older than the end of the window) and never fills a gap:
 *   a source that is not connected gives null with NON_DISPONIBILE, never zero; a partial source is not extrapolated;
 * - copies only the declared fields to the answer, so nothing else of the input ever leaves (no personal data);
 * - computes one digest of the normalised snapshot, the same for the three reads and for the admin page.
 * Pure PHP: no WordPress function here, so the same code runs in the pure tests.
 */
final class Lettura
{
    /** Metric => source that provides it (contract par. 4, closed list 0.1). */
    public const METRICHE=['sessioni'=>'provider_sessioni','viste_pagina'=>'provider_sessioni','letture_guide'=>'pagine',
        'viste_prodotto'=>'pagine','download'=>'s08','tentativi_installazione'=>'s05_installazioni','primi_compiti_riusciti'=>'s05_primi_compiti',
        'checkout_iniziati'=>'s09','ordini_saldati'=>'s08','rimborsi'=>'s08','rinnovi_dovuti'=>'s08','rinnovi_saldati'=>'s08',
        'non_attribuito'=>'provider_sessioni','sessioni_nuova_acquisizione'=>'provider_sessioni'];
    public const SORGENTI=['provider_sessioni','pagine','s05_installazioni','s05_primi_compiti','s08','s09'];
    public const PASSI_GUIDA=['guide_view'=>'pagine','product_view'=>'pagine','download_completed'=>'s08'];
    public const PASSI_PRODOTTO=['product_view'=>'pagine','checkout_started'=>'s09','payment_settled'=>'s08','refund'=>'s08','renewal_settled'=>'s08'];
    public const DIMENSIONI=['periodo','prodotto','release','canale','lingua'];
    /** Metrics of assimilation, citation or lift: refused by name, CAMS and CHKCD are OFF (R2:184, D102:110). */
    public const CAMS=['citation_rate','citations','assimilation','lift','share_of_voice','ai_visibility','cams','chkcd'];
    public const LINGUE=['it','en','de','fr','es'];
    public const CAPABILITY=['summary'=>'statistics.summary','guide-funnel'=>'statistics.guide_funnel','product-funnel'=>'statistics.product_funnel'];
    public const SCHEMA_ISTANTANEA='kat3x.view-statistics.istantanea/0.1';
    private const ISTANTE='/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D';
    private const REF='/^[A-Za-z0-9._-]{1,64}$/D';
    private const RELEASE='/^[0-9]{1,4}(\.[0-9]{1,4}){1,3}$/D';
    private const RICHIESTA='/^[A-Za-z0-9._:-]{1,64}$/D';
    private const GIORNO=86400;

    /**
     * One read. $op is summary, guide-funnel or product-funnel; $fonte(array $finestra, string $ambiente): ?array gives the
     * snapshot for the checked window (called only after the request is valid); $ambiente is the site's own environment.
     */
    public static function leggi(string $op, array $input, callable $fonte, string $ambiente): array
    {
        $campo=$op==='summary'?'metriche':'righe';
        $ref=$input['request_ref'] ?? null;
        $out=['request_ref'=>is_string($ref) && preg_match(self::RICHIESTA,$ref)===1?$ref:null,'capability'=>self::CAPABILITY[$op],
            'version'=>Prodotto::VERSIONE,'stato'=>'INPUT_INVALID','codice'=>null,'finestra'=>null,'ambiente'=>$ambiente==='produzione'?'produzione':'prova',
            'aggregato_al'=>null,'aggregato_digest'=>null,'copertura'=>null,$campo=>null,'cams_chkcd'=>'OFF','receipt_ref'=>null];
        $f=self::finestra($input['finestra'] ?? null);
        if (is_string($f)) { return self::errore($out,'INPUT_INVALID',$f); }
        [$inizio,$fine,$tInizio,$tFine]=$f;
        $metriche=array_keys(self::METRICHE);
        if ($op==='summary') {
            $dim=$input['dimensioni'] ?? [];
            if (!is_array($dim) || array_diff($dim,self::DIMENSIONI)!==[]) { return self::errore($out,'INPUT_INVALID','DIMENSIONE_NON_AMMESSA'); }
            if (isset($input['metriche'])) {
                $chieste=is_array($input['metriche'])?array_map(static fn($m)=>strtolower((string) $m),$input['metriche']):['?'];
                if (array_intersect($chieste,self::CAMS)!==[]) { return self::errore($out,'NEGATO','CAMS_CHKCD_OFF'); }
                if ($chieste===[] || array_diff($chieste,$metriche)!==[]) { return self::errore($out,'INPUT_INVALID','METRICA_NON_AMMESSA'); }
                $metriche=array_values(array_intersect($metriche,$chieste));
            }
        } elseif (!self::filtriValidi($op,$input)) {
            return self::errore($out,'INPUT_INVALID','FILTRO_NON_AMMESSO');
        }
        $out['finestra']=['inizio'=>$inizio,'fine'=>$fine];
        $sorgenti=match ($op) {
            'summary'=>array_values(array_unique(array_map(static fn($m)=>self::METRICHE[$m],$metriche))),
            'guide-funnel'=>array_values(array_unique(self::PASSI_GUIDA)),
            default=>array_values(array_unique(self::PASSI_PRODOTTO)),
        };
        $sorgenti=array_values(array_intersect(self::SORGENTI,$sorgenti));
        $grezza=$fonte(['inizio'=>$inizio,'fine'=>$fine],$out['ambiente']);
        if (!is_array($grezza)) {
            $out['copertura']=['stato'=>'assente','giorni_osservati'=>0,'sorgenti_mancanti'=>$sorgenti];
            return self::errore($out,'NON_DISPONIBILE','INGRESSO_ASSENTE');
        }
        $giorni=intdiv($tFine-$tInizio+self::GIORNO-1,self::GIORNO);
        $n=self::normalizza($grezza,$inizio,$fine,$giorni);
        if ($n===null) { return self::errore($out,'NON_VERIFICABILE','ISTANTANEA_INVALIDA'); }
        if ($n['ambiente']!==$out['ambiente']) { return self::errore($out,'NON_VERIFICABILE','AMBIENTE_DIVERSO'); }
        $out['aggregato_al']=$n['aggregato_al'];
        $agg=self::istante($n['aggregato_al']);
        // An aggregate older than the end of the window is not checked against it and never recomputed here (S07-C14).
        if ($agg<$tFine) {
            return self::errore($out,'NON_VERIFICABILE','ISTANTANEA_VECCHIA');
        }
        $out['aggregato_digest']=self::digest($n);
        $out['copertura']=self::copertura($n['sorgenti'],$sorgenti,$giorni);
        if ($op==='summary') {
            $righe=[];
            foreach ($metriche as $m) {
                [$valore,$stato,$motivo]=self::misura($n['sorgenti'][self::METRICHE[$m]],$giorni,$n['metriche'][$m]);
                $righe[]=['nome'=>$m,'valore'=>$valore,'stato_misura'=>$stato,'motivo'=>$motivo,'definizione_ref'=>'S07-M-'.$m];
            }
        } elseif ($op==='guide-funnel') {
            $righe=[];
            foreach ($n['guide'] as $r) {
                if ((isset($input['guida_ref']) && $r['guida_ref']!==$input['guida_ref']) || (isset($input['lingua']) && $r['lingua']!==$input['lingua'])) { continue; }
                $righe[]=['guida_ref'=>$r['guida_ref'],'lingua'=>$r['lingua'],'passi'=>self::passi(self::PASSI_GUIDA,$r,$n['sorgenti'],$giorni)];
            }
        } else {
            $righe=[];
            foreach ($n['prodotti'] as $r) {
                if ((isset($input['product_ref']) && $r['product_ref']!==$input['product_ref']) || (isset($input['release']) && $r['release']!==$input['release'])) { continue; }
                $passi=self::passi(self::PASSI_PRODOTTO,$r,$n['sorgenti'],$giorni);
                $righe[]=['product_ref'=>$r['product_ref'],'release'=>$r['release'],'passi'=>$passi];
            }
        }
        $out[$campo]=$righe;
        $out['stato']='OK';
        return $out;
    }

    /** The UTC window: two instants with Z, start before end, at most 366 days. Returns the parts or the refusal code. */
    public static function finestra(mixed $f): array|string
    {
        if (!is_array($f) || !is_string($f['inizio'] ?? null) || !is_string($f['fine'] ?? null)
            || preg_match(self::ISTANTE,$f['inizio'])!==1 || preg_match(self::ISTANTE,$f['fine'])!==1) { return 'FINESTRA_AMBIGUA'; }
        $i=self::istante($f['inizio']); $e=self::istante($f['fine']);
        if ($i===null || $e===null) { return 'FINESTRA_AMBIGUA'; }
        if ($e<=$i || $e-$i>366*self::GIORNO) { return 'FINESTRA_INVALIDA'; }
        return [$f['inizio'],$f['fine'],$i,$e];
    }

    /** Seconds since 1970 of an instant written YYYY-MM-DDTHH:MM:SSZ, or null when it is not a real date. */
    public static function istante(mixed $s): ?int
    {
        if (!is_string($s) || preg_match(self::ISTANTE,$s)!==1) { return null; }
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$s,new \DateTimeZone('UTC'));
        return $d!==false && $d->format('Y-m-d\TH:i:s\Z')===$s ? $d->getTimestamp() : null;
    }

    /**
     * The snapshot with only its declared fields, or null when it does not fit (kat3x.view-statistics.istantanea/0.1):
     * schema, the same window, environment, aggregato_al, the state of each source, the count of each metric of a
     * connected source, and the guide and product rows. Unknown fields are dropped here and never reach an answer.
     */
    public static function normalizza(array $s, string $inizio, string $fine, int $giorni): ?array
    {
        if (($s['schema'] ?? null)!==self::SCHEMA_ISTANTANEA || !is_array($s['finestra'] ?? null)
            || ($s['finestra']['inizio'] ?? null)!==$inizio || ($s['finestra']['fine'] ?? null)!==$fine
            || !in_array($s['ambiente'] ?? null,['produzione','prova'],true) || self::istante($s['aggregato_al'] ?? null)===null) { return null; }
        $sorgenti=[];
        foreach (self::SORGENTI as $nome) {
            $x=$s['sorgenti'][$nome] ?? ['collegata'=>false,'giorni_osservati'=>0];
            if (!is_array($x) || !is_bool($x['collegata'] ?? null) || !is_int($x['giorni_osservati'] ?? null)
                || $x['giorni_osservati']<0 || $x['giorni_osservati']>$giorni) { return null; }
            $sorgenti[$nome]=['collegata'=>$x['collegata'],'giorni_osservati'=>$x['collegata']?$x['giorni_osservati']:0];
        }
        $conto=static function (mixed $v, string $sorgente) use ($sorgenti): int|null|false {
            if (!$sorgenti[$sorgente]['collegata']) { return null; }
            return is_int($v) && $v>=0 ? $v : false;
        };
        $metriche=[];
        foreach (self::METRICHE as $m=>$sorgente) {
            $v=$conto($s['metriche'][$m] ?? null,$sorgente);
            if ($v===false) { return null; }
            $metriche[$m]=$v;
        }
        $righe=static function (mixed $lista, array $passi, array $chiavi) use ($conto): ?array {
            if ($lista===null) { return []; }
            if (!is_array($lista) || !array_is_list($lista) || count($lista)>500) { return null; }
            $out=[];
            foreach ($lista as $r) {
                if (!is_array($r)) { return null; }
                $riga=[];
                foreach ($chiavi as $k=>$re) {
                    if (!is_string($r[$k] ?? null) || preg_match($re,$r[$k])!==1) { return null; }
                    $riga[$k]=$r[$k];
                }
                foreach ($passi as $evento=>$sorgente) {
                    $v=$conto($r[$evento] ?? null,$sorgente);
                    if ($v===false) { return null; }
                    $riga[$evento]=$v;
                }
                $out[]=$riga;
            }
            return $out;
        };
        $guide=$righe($s['guide'] ?? null,self::PASSI_GUIDA,['guida_ref'=>self::REF,'lingua'=>'/^(it|en|de|fr|es)$/D']);
        $prodotti=$righe($s['prodotti'] ?? null,self::PASSI_PRODOTTO,['product_ref'=>self::REF,'release'=>self::RELEASE]);
        if ($guide===null || $prodotti===null) { return null; }
        return ['finestra'=>['inizio'=>$inizio,'fine'=>$fine],'ambiente'=>$s['ambiente'],'aggregato_al'=>$s['aggregato_al'],
            'sorgenti'=>$sorgenti,'metriche'=>$metriche,'guide'=>$guide,'prodotti'=>$prodotti];
    }

    /** sha256 of the canonical form of the normalised snapshot: the same for the three reads and the admin page. */
    public static function digest(array $normalizzata): string
    {
        return hash('sha256',\Kat3x\ViewStatistics\Scheletro\Canonico::codifica($normalizzata));
    }

    /** Value, measurement state and reason of one count from its source. Never zero for a source that is not connected. */
    private static function misura(array $sorgente, int $giorni, ?int $valore): array
    {
        if (!$sorgente['collegata']) { return [null,'NON_DISPONIBILE','fonte_non_collegata']; }
        return [$valore,'MISURATO',$sorgente['giorni_osservati']<$giorni?'copertura_parziale':null];
    }

    private static function passi(array $passi, array $riga, array $sorgenti, int $giorni): array
    {
        $out=[];
        foreach ($passi as $evento=>$sorgente) {
            [$valore,$stato,$motivo]=self::misura($sorgenti[$sorgente],$giorni,$riga[$evento]);
            $out[]=['evento'=>$evento,'valore'=>$valore,'stato_misura'=>$stato,'motivo'=>$motivo];
        }
        return $out;
    }

    /** Coverage of the sources a read uses: complete, partial (days observed, missing sources) or absent. */
    private static function copertura(array $sorgenti, array $usate, int $giorni): array
    {
        $mancanti=[]; $osservati=[];
        foreach ($usate as $nome) {
            $x=$sorgenti[$nome];
            if ($x['collegata']) { $osservati[]=$x['giorni_osservati']; }
            if (!$x['collegata'] || $x['giorni_osservati']<$giorni) { $mancanti[]=$nome; }
        }
        $stato=$osservati===[] || max($osservati)===0 ? 'assente' : ($mancanti===[] ? 'completa' : 'parziale');
        return ['stato'=>$stato,'giorni_osservati'=>$osservati===[]?0:min($osservati),'sorgenti_mancanti'=>$mancanti];
    }

    private static function filtriValidi(string $op, array $input): bool
    {
        if ($op==='guide-funnel') {
            return (!isset($input['guida_ref']) || (is_string($input['guida_ref']) && preg_match(self::REF,$input['guida_ref'])===1))
                && (!isset($input['lingua']) || in_array($input['lingua'],self::LINGUE,true));
        }
        return (!isset($input['product_ref']) || (is_string($input['product_ref']) && preg_match(self::REF,$input['product_ref'])===1))
            && (!isset($input['release']) || (is_string($input['release']) && preg_match(self::RELEASE,$input['release'])===1));
    }

    /** An input that does not fit the contract's input schema: refused before any read, nothing of it echoed. */
    public static function ingressoNonConforme(string $op, string $ambiente): array
    {
        $out=self::leggi($op,['finestra'=>null],static fn(): ?array=>null,$ambiente);
        return self::errore($out,'INPUT_INVALID','INGRESSO_NON_CONFORME');
    }

    /** A refusal or an unavailable answer: the declared state and code, no data. */
    private static function errore(array $out, string $stato, string $codice): array
    {
        $out['stato']=$stato; $out['codice']=$codice;
        return $out;
    }
}
