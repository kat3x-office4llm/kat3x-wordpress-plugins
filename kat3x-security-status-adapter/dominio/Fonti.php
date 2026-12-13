<?php
declare(strict_types=1);
namespace Kat3x\SecurityStatusAdapter;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The declared inputs of the adapter. The plugin never calls another plugin and never opens a connection: each input is a
 * WordPress filter with its own name that the chosen security component, the site set-up or a neighbouring store part fills.
 * An absent input is the declared empty answer; a broken one is a declared failure; never an invented value.
 * Only closed values pass: every other field of an input is dropped here (projection), so raw data never reaches an answer.
 *
 * - kat3x_security_status_adapter_sorgente: the local state of the security component (its choice and form wait for the
 *   site owner's decisions). Keys: fornitore_stato, protezione_login, mfa_amministratori, observed_at, avvisi.
 * - kat3x_security_status_adapter_profilo: thresholds and windows of the profile (finestra_stale_s, soglia_amministratori).
 * - kat3x_security_status_adapter_guide: recommendation code => reference of the guide that explains it.
 */
final class Fonti
{
    public const FILTRO_SORGENTE='kat3x_security_status_adapter_sorgente';
    public const FILTRO_PROFILO='kat3x_security_status_adapter_profilo';
    public const FILTRO_GUIDE='kat3x_security_status_adapter_guide';

    public const FORNITORE=['attivo','inattivo','non_aggiornato','assente'];
    public const PROTEZIONE=['attiva','assente','UNKNOWN'];
    public const CATEGORIE=['login_bloccato','richiesta_bloccata','file_modificato','malware_segnalato','aggiornamento_mancante','altro'];
    public const GRAVITA=['bassa','media','alta','critica'];
    public const CODICI=['mfa_assente_amministratore','fornitore_non_aggiornato','registrazione_aperta','amministratori_in_eccesso','protezione_login_assente'];
    private const ISTANTE='/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D';
    private const MAX_AVVISI=5000;

    /** Each input is read through its own literal hook name; a neighbour that throws is reported as a failure. */
    private static function filtro(string $name, mixed $default): array
    {
        if (!function_exists('apply_filters')) { return [true,$default]; }
        try {
            return match ($name) {
                self::FILTRO_SORGENTE => [true,apply_filters('kat3x_security_status_adapter_sorgente', $default)],
                self::FILTRO_PROFILO => [true,apply_filters('kat3x_security_status_adapter_profilo', $default)],
                self::FILTRO_GUIDE => [true,apply_filters('kat3x_security_status_adapter_guide', $default)],
                default => [true,$default],
            };
        } catch (\Throwable $e) { return [false,null]; }
    }

    /** A UTC instant of the closed form, as a timestamp, or null. */
    public static function istante(mixed $v): ?int
    {
        if (!is_string($v) || preg_match(self::ISTANTE,$v)!==1) { return null; }
        $t=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$v,new \DateTimeZone('UTC'));
        return ($t!==false && $t->format('Y-m-d\TH:i:s\Z')===$v) ? $t->getTimestamp() : null;
    }

    /**
     * The state of the security component, projected on closed values.
     * @return array{stato: string, dati?: array} stato 'assente' (nothing connected), 'errore' (thrown, an error object or a
     *   malformed state: the original message is never kept) or 'ok' with the projected data and the count of dropped alerts.
     */
    public static function sorgente(): array
    {
        [$ok,$s]=self::filtro(self::FILTRO_SORGENTE, null);
        if (!$ok) { return ['stato'=>'errore']; }
        if ($s===null) { return ['stato'=>'assente']; }
        if (!is_array($s) || array_is_list($s)) { return ['stato'=>'errore']; }
        foreach (['fornitore_stato'=>self::FORNITORE,'protezione_login'=>self::PROTEZIONE,'mfa_amministratori'=>self::PROTEZIONE] as $k=>$vals) {
            if (!in_array($s[$k] ?? null,$vals,true)) { return ['stato'=>'errore']; }
        }
        $quando=self::istante($s['observed_at'] ?? null);
        if ($quando===null || !is_array($s['avvisi'] ?? null) || !array_is_list($s['avvisi'])) { return ['stato'=>'errore']; }
        $avvisi=[]; $scartati=max(0,count($s['avvisi'])-self::MAX_AVVISI);
        foreach (array_slice($s['avvisi'],0,self::MAX_AVVISI) as $a) {
            $at=is_array($a) ? self::istante($a['at'] ?? null) : null;
            if ($at===null || !is_string($a['categoria'] ?? null) || !in_array($a['gravita'] ?? null,self::GRAVITA,true)) { $scartati++; continue; }
            // A category outside the closed list is counted as 'altro': its own name never passes.
            $avvisi[]=['categoria'=>in_array($a['categoria'],self::CATEGORIE,true) ? $a['categoria'] : 'altro','gravita'=>$a['gravita'],'at'=>$at];
        }
        return ['stato'=>'ok','dati'=>['fornitore_stato'=>$s['fornitore_stato'],'protezione_login'=>$s['protezione_login'],
            'mfa_amministratori'=>$s['mfa_amministratori'],'observed_at'=>gmdate('Y-m-d\TH:i:s\Z',$quando),'quando'=>$quando,
            'avvisi'=>$avvisi,'scartati'=>$scartati]];
    }

    /** The profile, or null when it is absent or malformed: then nothing is judged fresh and no threshold is invented. */
    public static function profilo(): ?array
    {
        [$ok,$p]=self::filtro(self::FILTRO_PROFILO, null);
        if (!$ok || !is_array($p) || count($p)!==2) { return null; }
        $f=$p['finestra_stale_s'] ?? null; $a=$p['soglia_amministratori'] ?? null;
        if (!is_int($f) || $f<60 || $f>2592000 || !is_int($a) || $a<1 || $a>100) { return null; }
        return ['finestra_stale_s'=>$f,'soglia_amministratori'=>$a];
    }

    /** The guide reference of each recommendation code, only for known codes and plain references; anything else is dropped. */
    public static function guide(): array
    {
        [$ok,$g]=self::filtro(self::FILTRO_GUIDE, []);
        if (!$ok || !is_array($g)) { return []; }
        $out=[];
        foreach ($g as $codice=>$ref) {
            if (in_array($codice,self::CODICI,true) && is_string($ref) && preg_match('/^[a-z0-9][a-z0-9._-]{0,119}$/D',$ref)===1) { $out[$codice]=$ref; }
        }
        return $out;
    }
}
