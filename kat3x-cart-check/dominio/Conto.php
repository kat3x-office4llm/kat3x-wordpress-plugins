<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * The calculation of a test cart, in memory and in minor units (integers, never a float in the path).
 * PURE: no WordPress and no WooCommerce call. It receives the extract that Estratto reads from the shop (plain arrays) and
 * returns the steps of contract 0.1 (CC-01..CC-14) as elements with a receipt, the checkpoints that link them, and the
 * total. A value that could not be read stays null with its reason; it never becomes zero. A value changed by a source
 * that cannot be read is "not seen" and carries no component name.
 */
final class Conto
{
    public const CONTRATTO = 'cart-check.facts/0.1';
    public const ESITI = ['nessun_problema_visto', 'da_controllare', 'non_visto', 'non_applicabile'];
    /** One hundred percent in micro-percent (a rate of "10.0000" is 100000). */
    private const CENTO = 1000000;
    public const COUPON_LETTI = ['percent', 'fixed_cart', 'fixed_product'];
    public const METODI_LETTI = ['flat_rate', 'free_shipping', 'local_pickup'];

    private array $el = [];
    private array $passi = [];
    private array $motiviParziale = [];
    private array $e;

    private function __construct(array $e) { $this->e = $e; }

    /** The whole calculation of one extract. */
    public static function esegui(array $e): array
    {
        return (new self($e))->corri();
    }

    /** Rate "10.0000" -> 100000 micro-percent; null when not a plain non-negative decimal. */
    public static function micro(string $aliquota): ?int
    {
        if (preg_match('/^(\d{1,6})(?:\.(\d{0,8}))?$/D', trim($aliquota), $m) !== 1) { return null; }
        $f = substr(str_pad($m[2] ?? '', 4, '0'), 0, 4);
        return (int) $m[1] * 10000 + (int) $f;
    }

    /** Integer division rounded half up, for a non-negative numerator and a positive denominator. */
    public static function arrotonda(int $num, int $den): int
    {
        return intdiv(2 * $num + $den, 2 * $den);
    }

    /** Minor units of the lines before any discount, in the order of the extract (used by Estratto for the package). */
    public static function righe(array $e): array
    {
        $out = [];
        foreach ($e['righe'] as $i => $r) {
            $prezzo = $r['prezzo_visto'] ?? null;
            $out[$i] = ($r['stato'] ?? '') === 'ok' && is_int($prezzo) ? $prezzo * (int) $r['quantita'] : null;
        }
        return $out;
    }

    private function corri(): array
    {
        $e = $this->e;
        $valuta = (string) ($e['valuta'] ?? '');
        $scala = (int) ($e['decimali'] ?? 2);
        // CC-01 and CC-04: price of each line, as WooCommerce reads it in context view, and the change from the stored price.
        $sub = [];
        $ruoloLeggibile = $this->ruolo();
        foreach ($e['righe'] as $i => $r) {
            $sub[$i] = $this->riga($i, $r, $ruoloLeggibile);
        }
        // CC-03: one coupon of the test.
        $sconti = $this->coupon($sub);
        $netto = [];
        foreach ($sub as $i => $s) { $netto[$i] = $s === null ? null : $s - ($sconti[$i] ?? 0); }
        // CC-05: fees. Core WooCommerce adds none; another component adds them while WooCommerce computes its own cart.
        $this->quote();
        // CC-07, CC-08, CC-09: packages, rates and destination.
        $sped = $this->spedizione($netto);
        // CC-06: taxes of the lines and of the shipping.
        $tasse = $this->tasse($netto, $sped);
        // CC-13 and CC-14.
        $this->superficie();
        $sentinelle = $this->sentinelle();
        // CC-11: the total, only when every part needed is read.
        $totale = null;
        if ($sentinelle > 0) { $this->motiviParziale[] = 'prova_sospesa'; }
        if ($this->motiviParziale === []) {
            $totale = array_sum(array_map('intval', $netto)) + (int) $sped['costo'] + (int) $tasse;
        }
        $idTot = $this->elemento('CC-11', 'importo', $totale === null ? null : $this->importo($totale), 'minor',
            $totale === null ? 'non_visto' : 'nessun_problema_visto', $totale === null ? 'bloccante' : 'nota',
            $totale === null ? 'totale_incompleto' : 'totale', $totale === null ? substr((string) reset($this->motiviParziale), 0, 80) : null,
            ['tipo' => 'somma', 'riferimento' => 'passi_letti', 'campo' => 'totale', 'versione' => self::CONTRATTO],
            'Somma delle righe dopo gli sconti, piu spedizione e tasse lette, in unita minori.', ['Il totale reale di una cassa con regole fuori copertura.']);
        if ($sentinelle === 0 && array_key_exists('woocommerce', $e)) { $this->woocommerce($sub, $totale, $idTot); }
        $this->confronto($totale, $idTot);
        return [
            'contract' => self::CONTRATTO,
            'valuta' => $valuta,
            'scala' => $scala,
            'totale' => $totale === null ? null : (string) $totale,
            'parziale' => $totale === null,
            'motivi_parziale' => array_values(array_unique($this->motiviParziale)),
            'sintesi' => self::sintesi($this->el),
            'elements' => $this->el,
            'checkpoints' => $this->passi,
        ];
    }

    /** The overall result, as contract 0.1 says: a verified difference first, then a missing reading, then all not applicable. */
    public static function sintesi(array $elements): string
    {
        $esiti = array_column($elements, 'esito');
        if (in_array('da_controllare', $esiti, true)) { return 'da_controllare'; }
        if (in_array('non_visto', $esiti, true)) { return 'non_visto'; }
        if ($esiti !== [] && array_unique($esiti) === ['non_applicabile']) { return 'non_applicabile'; }
        return 'nessun_problema_visto';
    }

    private function importo(int $minor): array
    {
        return ['minor' => (string) $minor, 'scala' => (int) ($this->e['decimali'] ?? 2), 'valuta' => (string) ($this->e['valuta'] ?? '')];
    }

    private function elemento(string $check, string $tipo, mixed $valore, string $unita, string $esito, string $gravita, string $messaggio,
        ?string $motivo, array $fonte, string $comeRifare, array $limiti = [], array $parametri = [], ?array $conteggio = null): string
    {
        $id = 'E' . str_pad((string) (count($this->el) + 1), 3, '0', STR_PAD_LEFT);
        if (!in_array($esito, self::ESITI, true)) { $esito = 'non_visto'; $motivo = 'esito_sconosciuto'; }
        // A missing value is null with its reason: "not seen" without a reason is not allowed by the contract.
        if (in_array($esito, ['non_visto', 'non_applicabile'], true) && ($motivo === null || $motivo === '')) { $motivo = 'motivo_assente'; }
        $this->el[] = [
            'id' => $id, 'check_id' => $check, 'tipo' => $tipo, 'valore' => $valore, 'unita' => $unita, 'esito' => $esito,
            'gravita' => $gravita, 'messaggio' => $messaggio, 'parametri' => $parametri, 'motivo' => $motivo,
            'ricevuta' => [
                'fonte' => $fonte,
                'intervallo' => ['istante' => (string) ($this->e['orologio'] ?? ''), 'ragione' => 'orologio della prova, fissato all inizio'],
                'filtri' => ['modalita' => 'prova_in_memoria', 'scenario' => 'carrello_di_prova_dell_amministratore'],
                'conteggio' => $conteggio,
                'come_rifare' => $comeRifare,
                'limiti' => $limiti,
                'motivo' => $motivo,
            ],
        ];
        return $id;
    }

    private function passo(?string $prima, string $dopo, string $prova, ?string $motivo): void
    {
        $this->passi[] = ['id' => 'P' . str_pad((string) (count($this->passi) + 1), 2, '0', STR_PAD_LEFT), 'ordine' => count($this->passi) + 1,
            'prima_id' => $prima, 'dopo_id' => $dopo,
            // Attribution: the component, its version and the rule id stay null unless a readable source exposes them.
            'attribuzione' => ['prova' => $prova, 'componente' => null, 'versione' => null, 'regola_id' => null, 'motivo' => $motivo]];
    }

    /** CC-02: can the price of the chosen role be read? */
    private function ruolo(): bool
    {
        $r = $this->e['ruolo'] ?? [];
        $agganci = (int) ($r['agganci_prezzo'] ?? 0);
        $fonte = ['tipo' => 'agganci', 'riferimento' => 'filtri_del_prezzo', 'campo' => 'callback_esterni', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        if (!empty($r['e_il_contesto'])) {
            $this->elemento('CC-02', 'esito', 'ruolo_del_contesto', 'esito', 'nessun_problema_visto', 'nota', 'ruolo_letto', null, $fonte,
                'Il conto gira con il ruolo dell utente che fa la prova; i prezzi letti sono quelli di questo ruolo.', [], [], ['valore' => $agganci, 'unita' => 'agganci', 'denominatore' => null]);
            return true;
        }
        if ($agganci === 0) {
            $this->elemento('CC-02', 'esito', 'nessun_aggancio_sul_prezzo', 'esito', 'non_applicabile', 'nota', 'ruolo_non_cambia', 'nessun_aggancio_sul_prezzo', $fonte,
                'Nessun componente fuori da WooCommerce e agganciato ai filtri del prezzo: il ruolo scelto non cambia il prezzo.', [], [], ['valore' => 0, 'unita' => 'agganci', 'denominatore' => null]);
            return true;
        }
        $this->elemento('CC-02', 'esito', null, 'esito', 'non_visto', 'attenzione', 'ruolo_non_leggibile', 'ruolo_non_leggibile', $fonte,
            'Il prezzo di un altro ruolo si leggerebbe solo cambiando identita, e la prova non lo fa.', ['Regole di un account reale o di gruppi non leggibili.'], [], ['valore' => $agganci, 'unita' => 'agganci', 'denominatore' => null]);
        $this->motiviParziale[] = 'ruolo_non_leggibile';
        return false;
    }

    /** CC-01 for one line, and CC-04 when the price seen differs from the stored one. Returns the line subtotal or null. */
    private function riga(int $i, array $r, bool $ruoloLeggibile): ?int
    {
        $q = (int) ($r['quantita'] ?? 0);
        $fonte = ['tipo' => 'catalogo', 'riferimento' => ($r['variante'] ?? null) ? 'variante:' . (int) $r['variante'] : 'prodotto:' . (int) ($r['prodotto'] ?? 0),
            'campo' => 'price', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        if (($r['stato'] ?? '') !== 'ok' || !is_int($r['prezzo_visto'] ?? null) || !is_int($r['prezzo_base'] ?? null)) {
            $motivo = (string) (($r['stato'] ?? '') === 'ok' ? 'prezzo_illeggibile' : ($r['stato'] ?? 'prodotto_illeggibile'));
            $this->elemento('CC-01', 'importo', null, 'minor', 'non_visto', 'attenzione', 'prezzo_non_letto', $motivo, $fonte,
                'Rileggere il prodotto o la variante nel catalogo.', ['Prezzo personalizzato privo di fonte.'], ['riga' => $i + 1]);
            $this->motiviParziale[] = $motivo;
            return null;
        }
        $base = $r['prezzo_base']; $visto = $r['prezzo_visto'];
        $idBase = $this->elemento('CC-01', 'importo', $this->importo($base), 'minor', 'nessun_problema_visto', 'nota',
            ($r['variante'] ?? null) ? 'prezzo_variante' : 'prezzo_prodotto', null, $fonte,
            'Prezzo salvato nel catalogo (contesto edit), per unita.', [], ['riga' => $i + 1, 'quantita' => $q]);
        $usato = $idBase;
        if ($visto !== $base) {
            // The price WooCommerce would use differs from the stored one: a filter changed it. The change is read, its rule is not.
            $idDelta = $this->elemento('CC-04', 'importo', $this->importo($visto - $base), 'minor', 'non_visto', 'attenzione', 'cambio_da_aggancio',
                'regola_interna_non_esposta', ['tipo' => 'differenza', 'riferimento' => 'prezzo_edit_contro_view', 'campo' => 'price', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')],
                'Confrontare il prezzo salvato con quello che WooCommerce usa (contesto view) per lo stesso prodotto.',
                ['Identita e motivazione interne di regole opache.'], ['riga' => $i + 1]);
            $this->passo($idBase, $idDelta, 'differenza_controllata', 'regola_interna_non_esposta');
            $usato = $idDelta;
        }
        if (!$ruoloLeggibile) { return null; }
        $id = $this->elemento('CC-01', 'importo', $this->importo($visto * $q), 'minor', 'nessun_problema_visto', 'nota', 'subtotale_riga', null,
            ['tipo' => 'calcolo', 'riferimento' => 'prezzo_per_quantita', 'campo' => 'line_subtotal', 'versione' => self::CONTRATTO],
            'Prezzo usato per la quantita, in unita minori.', [], ['riga' => $i + 1, 'quantita' => $q]);
        $this->passo($usato, $id, 'osservazione', null);
        return $visto * $q;
    }

    /**
     * The discount of the one coupon of the test, PURE: per line, with the result and its reason. Estratto uses it too, to
     * put the discounted lines in the shipping package as WooCommerce does.
     * Returns ['sconti' => [line => minor], 'esito' => ..., 'motivo' => ?string, 'parziale' => bool, 'idonee' => int].
     */
    public static function scontiCoupon(array $e, array $sub): array
    {
        $c = $e['coupon'] ?? null;
        $zero = array_fill_keys(array_keys($sub), 0);
        $ferma = static fn(string $esito, string $motivo, bool $parziale): array =>
            ['sconti' => $zero, 'esito' => $esito, 'motivo' => $motivo, 'parziale' => $parziale, 'idonee' => 0];
        if ($c === null) { return $ferma('non_applicabile', 'nessun_coupon_nella_prova', false); }
        if (empty($c['esiste'])) { return $ferma('da_controllare', 'inesistente', false); }
        if ((int) ($c['agganci'] ?? 0) > 0) { return $ferma('non_visto', 'regole_esterne_non_lette', true); }
        if (!in_array($c['tipo'] ?? '', self::COUPON_LETTI, true)) { return $ferma('non_visto', 'tipo_non_letto', true); }
        if (($c['condizioni_non_lette'] ?? []) !== []) { return $ferma('non_visto', 'condizioni_non_lette', true); }
        $ora = (string) ($e['orologio'] ?? '');
        if (!empty($c['scadenza']) && $ora !== '' && strcmp($ora, (string) $c['scadenza']) >= 0) { return $ferma('da_controllare', 'scaduto', false); }
        if (isset($c['limite_uso']) && (int) $c['limite_uso'] > 0 && (int) ($c['usi'] ?? 0) >= (int) $c['limite_uso']) { return $ferma('da_controllare', 'esaurito', false); }
        $leggibili = array_filter($sub, static fn($s) => $s !== null);
        $totaleRighe = array_sum($leggibili);
        if (count($leggibili) !== count($sub)) { return $ferma('non_visto', 'righe_non_lette', true); }
        if (isset($c['minimo']) && $totaleRighe < (int) $c['minimo']) { return $ferma('da_controllare', 'sotto_il_minimo', false); }
        if (isset($c['massimo']) && (int) $c['massimo'] > 0 && $totaleRighe > (int) $c['massimo']) { return $ferma('da_controllare', 'sopra_il_massimo', false); }
        $idonee = [];
        foreach ($e['righe'] as $i => $r) {
            $ids = array_values(array_filter([(int) ($r['prodotto'] ?? 0), (int) ($r['variante'] ?? 0), (int) ($r['padre'] ?? 0)]));
            $ok = ($c['prodotti'] ?? []) === [] || array_intersect($ids, array_map('intval', $c['prodotti'])) !== [];
            if (array_intersect($ids, array_map('intval', $c['esclusi'] ?? [])) !== []) { $ok = false; }
            if (!empty($c['escludi_saldi']) && !empty($r['in_saldo'])) { $ok = false; }
            if ($ok) { $idonee[$i] = (int) $sub[$i]; }
        }
        if ($idonee === []) { return $ferma('da_controllare', 'nessuna_riga_idonea', false); }
        $micro = self::micro((string) ($c['importo'] ?? ''));
        if ($micro === null) { return $ferma('non_visto', 'importo_illeggibile', true); }
        $sconti = $zero;
        $dec = (int) ($e['decimali'] ?? 2);
        // Lines by line amount (price times quantity), highest first, as WooCommerce sorts the items it discounts; ties keep
        // the order of the cart.
        $ordine = array_keys($idonee);
        usort($ordine, static fn($a, $b) => ($idonee[$b] <=> $idonee[$a]) ?: ($a <=> $b));
        if ($c['tipo'] === 'percent') {
            // As WooCommerce computes it: the line in minor units as a float, each line floored, the whole-cart discount rounded
            // HALF DOWN (measured on the bench, classic cart and Store API: 76.5 gives 76, 276.5 gives 276, 99.9 gives 100), the
            // difference given out one unit at a time.
            $pct = min((float) $c['importo'], 100.0);
            $totaleF = 0.0;
            foreach ($ordine as $i) {
                $lineaF = ($e['righe'][$i]['prezzo_visto'] / (10 ** $dec)) * (10 ** $dec) * (int) $e['righe'][$i]['quantita'];
                if (isset($e['righe'][$i]['prezzo_decimale']) && is_numeric($e['righe'][$i]['prezzo_decimale'])) {
                    $lineaF = (float) $e['righe'][$i]['prezzo_decimale'] * (10 ** $dec) * (int) $e['righe'][$i]['quantita'];
                }
                $sconti[$i] = min((int) floor($lineaF * ($pct / 100)), $idonee[$i]);
                $totaleF += $lineaF;
            }
            self::restoPerUnita($sconti, $idonee, $ordine, $e, (int) round($totaleF * ($pct / 100), 0, PHP_ROUND_HALF_DOWN));
        } elseif ($c['tipo'] === 'fixed_cart') {
            // As WooCommerce computes it: the amount split evenly per unit in whole minor units, the rest one unit at a time.
            $importo = min(intdiv($micro * (10 ** $dec), 10000), array_sum($idonee));
            $unita = array_sum(array_map(static fn($i) => (int) $e['righe'][$i]['quantita'], $ordine));
            $per = $unita > 0 ? intdiv($importo, $unita) : 0;
            if ($per > 0) {
                foreach ($ordine as $i) { $sconti[$i] = min($per * (int) $e['righe'][$i]['quantita'], $idonee[$i]); }
            }
            self::restoPerUnita($sconti, $idonee, $ordine, $e, $importo);
        } else {
            $unita = intdiv($micro * (10 ** $dec), 10000);
            foreach ($ordine as $i) { $sconti[$i] = min($unita * (int) $e['righe'][$i]['quantita'], $idonee[$i]); }
        }
        return ['sconti' => $sconti, 'esito' => 'nessun_problema_visto', 'motivo' => null, 'parziale' => false, 'idonee' => count($idonee)];
    }

    /** CC-03: the element of the coupon, from scontiCoupon. */
    private function coupon(array $sub): array
    {
        $fonte = ['tipo' => 'coupon', 'riferimento' => 'coupon_della_prova', 'campo' => 'discount_type', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        $s = self::scontiCoupon($this->e, $sub);
        if ($s['motivo'] === 'nessun_coupon_nella_prova') {
            $this->elemento('CC-03', 'esito', 'nessun_coupon', 'esito', 'non_applicabile', 'nota', 'coupon_assente', 'nessun_coupon_nella_prova', $fonte, 'La prova non chiede un coupon.');
            return $s['sconti'];
        }
        if ($s['motivo'] !== null) {
            $this->elemento('CC-03', 'importo', $s['parziale'] ? null : $this->importo(0), 'minor', $s['esito'], 'attenzione', 'coupon_' . $s['motivo'], $s['motivo'], $fonte,
                'Controllare condizioni, date e articoli coperti del coupon.', ['Disponibilita futura del coupon.']);
            if ($s['parziale']) { $this->motiviParziale[] = 'coupon_' . $s['motivo']; }
            return $s['sconti'];
        }
        $id = $this->elemento('CC-03', 'importo', $this->importo(array_sum($s['sconti'])), 'minor', 'nessun_problema_visto', 'nota', 'coupon_applicato', null, $fonte,
            'Sconto calcolato sulle righe idonee con le regole del tipo di coupon, in unita minori.', ['Disponibilita futura del coupon.'],
            ['tipo' => (string) $this->e['coupon']['tipo']], ['valore' => $s['idonee'], 'unita' => 'righe_idonee', 'denominatore' => count($sub)]);
        $this->passo(null, $id, 'regola_esposta', null);
        return $s['sconti'];
    }

    /**
     * Gives out what is left of the target one minor unit per unit of each line, line after line in order, in one pass, never
     * beyond the line: the way WooCommerce spreads a coupon remainder.
     */
    private static function restoPerUnita(array &$sconti, array $idonee, array $ordine, array $e, int $obiettivo): void
    {
        $resto = $obiettivo - array_sum($sconti);
        foreach ($ordine as $i) {
            for ($k = 0; $k < (int) $e['righe'][$i]['quantita'] && $resto > 0; $k++) {
                if ($sconti[$i] < $idonee[$i]) { $sconti[$i]++; $resto--; }
            }
            if ($resto <= 0) { break; }
        }
    }

    /** CC-05: fees. */
    private function quote(): void
    {
        $agganci = (int) ($this->e['agganci_carrello'] ?? 0);
        $fonte = ['tipo' => 'agganci', 'riferimento' => 'agganci_del_carrello', 'campo' => 'callback_esterni', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        if ($agganci > 0) {
            $this->elemento('CC-05', 'importo', null, 'minor', 'non_visto', 'attenzione', 'quote_non_lette', 'agganci_del_carrello_non_letti', $fonte,
                'Un altro componente e agganciato al conto del carrello di WooCommerce (quote o prezzi): la prova non lo esegue.',
                ['Origine di voci visibili solo in totale.'], [], ['valore' => $agganci, 'unita' => 'agganci', 'denominatore' => null]);
            $this->motiviParziale[] = 'agganci_del_carrello_non_letti';
            return;
        }
        $this->elemento('CC-05', 'esito', 'nessuna_quota', 'esito', 'non_applicabile', 'nota', 'nessuna_quota', 'nessun_aggancio_delle_quote', $fonte,
            'Nessun componente fuori da WooCommerce aggiunge quote o cambia prezzi durante il conto del carrello.', [], [], ['valore' => 0, 'unita' => 'agganci', 'denominatore' => null]);
    }

    /** CC-07, CC-08, CC-09. Returns ['costo' => int|null, 'tassabili' => [package => cost]]. */
    private function spedizione(array $netto): array
    {
        $s = $this->e['spedizione'] ?? [];
        $ver = (string) ($this->e['versioni']['woocommerce'] ?? '');
        if (empty($s['necessaria'])) {
            $this->elemento('CC-07', 'conteggio', 0, 'pacchi', 'nessun_problema_visto', 'nota', 'pacchi_trovati', null,
                ['tipo' => 'catalogo', 'riferimento' => 'prodotti_della_prova', 'campo' => 'needs_shipping', 'versione' => $ver], 'Ogni prodotto della prova e virtuale o non richiede spedizione.', [], ['conteggio' => 0], ['valore' => 0, 'unita' => 'pacchi', 'denominatore' => null]);
            $this->elemento('CC-09', 'esito', 'spedizione_non_necessaria', 'esito', 'non_applicabile', 'nota', 'spedizione_non_necessaria', 'carrello_senza_spedizione',
                ['tipo' => 'catalogo', 'riferimento' => 'prodotti_della_prova', 'campo' => 'needs_shipping', 'versione' => $ver], 'Il carrello di prova non contiene prodotti da spedire.');
            return ['costo' => 0, 'pacchi' => []];
        }
        $dest = $s['destinazione'] ?? [];
        $fonteDest = ['tipo' => 'destinazione', 'riferimento' => 'profilo_di_prova', 'campo' => 'country,state,postcode', 'versione' => $ver];
        if (empty($dest['completa'])) {
            $this->elemento('CC-09', 'esito', null, 'esito', 'non_visto', 'attenzione', 'mancano_dati_destinazione', 'indirizzo_incompleto', $fonteDest,
                'Completare il Paese e i campi che le regole di spedizione richiedono, poi rifare la prova.', ['Campi necessari per metodi non qualificati.'],
                ['campi' => implode(',', array_map('strval', $dest['mancanti'] ?? []))]);
            $this->motiviParziale[] = 'indirizzo_incompleto';
            return ['costo' => null, 'pacchi' => []];
        }
        $pacchi = $s['pacchi'] ?? [];
        $core = (int) ($s['pacchi_core'] ?? 1);
        $fontePacchi = ['tipo' => 'agganci', 'riferimento' => 'woocommerce_cart_shipping_packages', 'campo' => 'pacchi', 'versione' => $ver];
        if (count($pacchi) !== $core) {
            $id = $this->elemento('CC-07', 'conteggio', count($pacchi), 'pacchi', 'da_controllare', 'attenzione', 'pacchi_trovati', 'pacchi_cambiati_da_aggancio', $fontePacchi,
                'Confrontare i pacchi che WooCommerce forma da solo con quelli resi dopo il filtro dei pacchi.', ['Composizione interna di pacchi opachi.'],
                ['conteggio' => count($pacchi)], ['valore' => count($pacchi), 'unita' => 'pacchi', 'denominatore' => $core]);
            $this->passo(null, $id, 'differenza_controllata', 'pacchi_cambiati_da_aggancio');
        } else {
            $this->elemento('CC-07', 'conteggio', count($pacchi), 'pacchi', 'nessun_problema_visto', 'nota', 'pacchi_trovati', null, $fontePacchi,
                'Pacchi formati da WooCommerce per i prodotti da spedire.', [], ['conteggio' => count($pacchi)], ['valore' => count($pacchi), 'unita' => 'pacchi', 'denominatore' => null]);
        }
        $costo = 0; $tassabili = [];
        $scelte = $s['scelte'] ?? [];
        foreach ($pacchi as $p => $pk) {
            $fonte = ['tipo' => 'zona', 'riferimento' => 'zona:' . (string) ($pk['zona'] ?? 'nessuna'), 'campo' => 'shipping_methods', 'versione' => $ver];
            $tariffe = $pk['tariffe'] ?? [];
            $prima = array_map('strval', $pk['tariffe_prima'] ?? array_column($tariffe, 'id'));
            $dopo = array_map('strval', array_column($tariffe, 'id'));
            $tolte = array_values(array_diff($prima, $dopo));
            $aggiunte = array_values(array_diff($dopo, $prima));
            $cambiate = array_values(array_map('strval', $pk['costi_cambiati'] ?? []));
            if ($tolte !== [] || $aggiunte !== [] || $cambiate !== []) {
                $id = $this->elemento('CC-08', 'esito', 'tariffe_cambiate', 'esito', 'da_controllare', 'attenzione', 'tariffe_cambiate_da_aggancio', 'tariffe_cambiate_da_aggancio',
                    ['tipo' => 'agganci', 'riferimento' => 'woocommerce_package_rates', 'campo' => 'rates', 'versione' => $ver],
                    'Confrontare le tariffe dei metodi della zona con quelle rese dopo il filtro delle tariffe.', ['Identita e motivazione interne di regole opache.'],
                    ['pacco' => $p + 1, 'tolte' => implode(',', $tolte), 'aggiunte' => implode(',', $aggiunte), 'cambiate' => implode(',', $cambiate)]);
                $this->passo(null, $id, 'differenza_controllata', 'tariffe_cambiate_da_aggancio');
            }
            $nonLetti = array_values(array_map('strval', $pk['metodi_non_letti'] ?? []));
            if ($nonLetti !== []) {
                $this->elemento('CC-08', 'esito', null, 'esito', 'non_visto', 'attenzione', 'metodo_non_letto', 'metodo_non_qualificato', $fonte,
                    'Un metodo della zona non e fra quelli che questa versione sa leggere: la sua tariffa non entra nella prova.', ['Tariffe ottenibili solo da un servizio esterno.'],
                    ['pacco' => $p + 1, 'metodi' => (string) count($nonLetti)]);
            }
            if ($tariffe === [] && $nonLetti === []) {
                $this->elemento('CC-09', 'esito', 'nessun_metodo_valido', 'esito', 'da_controllare', 'attenzione', 'nessuna_tariffa', 'nessun_metodo_valido', $fonte,
                    'La ricerca e terminata e non ha trovato una tariffa per questa destinazione: controllare zone e metodi.', [], ['pacco' => $p + 1],
                    ['valore' => 0, 'unita' => 'tariffe', 'denominatore' => null]);
                $this->motiviParziale[] = 'nessun_metodo_valido';
                $costo = null;
                continue;
            }
            $scelta = $scelte[$p] ?? null;
            $t = null;
            foreach ($tariffe as $r) { if ($scelta !== null && (string) $r['id'] === (string) $scelta) { $t = $r; } }
            if ($t === null && $scelta === null && count($tariffe) === 1 && $nonLetti === []) { $t = $tariffe[0]; }
            if ($t === null || !is_int($t['costo'] ?? null)) {
                $this->elemento('CC-08', 'importo', null, 'minor', 'non_visto', 'attenzione', 'tariffa_non_scelta', $scelta === null ? 'scelta_mancante' : 'scelta_non_leggibile', $fonte,
                    'Scegliere il metodo di spedizione nella prova: ce ne sono piu d uno, o quello scelto non e leggibile.', [], ['pacco' => $p + 1],
                    ['valore' => count($tariffe), 'unita' => 'tariffe', 'denominatore' => null]);
                $this->motiviParziale[] = 'tariffa_non_scelta';
                $costo = null;
                continue;
            }
            $id = $this->elemento('CC-08', 'importo', $this->importo($t['costo']), 'minor', 'nessun_problema_visto', 'nota', 'tariffa_scelta', null,
                ['tipo' => 'metodo', 'riferimento' => (string) $t['id'], 'campo' => 'cost', 'versione' => $ver],
                'Tariffa calcolata dal metodo della zona per questo pacco e questa destinazione.', ['Tariffe ottenibili solo da un servizio esterno.'],
                ['pacco' => $p + 1, 'metodo' => (string) ($t['metodo'] ?? '')], ['valore' => count($tariffe), 'unita' => 'tariffe', 'denominatore' => null]);
            $this->passo(null, $id, 'osservazione', null);
            if ($costo !== null) { $costo += $t['costo']; }
            if (!empty($t['tassabile'])) { $tassabili[$p] = $t['costo']; }
        }
        if ($costo !== null) {
            $this->elemento('CC-09', 'esito', 'tariffa_osservata', 'esito', 'nessun_problema_visto', 'nota', 'destinazione_completa', null, $fonteDest,
                'La destinazione di prova ha i campi che servono e la ricerca delle tariffe e terminata.');
        }
        return ['costo' => $costo, 'pacchi' => $tassabili];
    }

    /** CC-06: taxes of the lines and of the shipping, prices without tax. Returns the tax in minor units, or null. */
    private function tasse(array $netto, array $sped): ?int
    {
        $t = $this->e['tasse'] ?? [];
        $ver = (string) ($this->e['versioni']['woocommerce'] ?? '');
        $fonte = ['tipo' => 'impostazioni', 'riferimento' => 'woocommerce_calc_taxes', 'campo' => 'tax_rates', 'versione' => $ver];
        if (empty($t['attive'])) {
            $this->elemento('CC-06', 'esito', 'tasse_spente', 'esito', 'non_applicabile', 'nota', 'tasse_spente', 'tasse_spente_nelle_impostazioni', $fonte,
                'Le tasse sono spente nelle impostazioni di WooCommerce.');
            return 0;
        }
        $parziale = function (string $motivo) use ($fonte): ?int {
            $this->elemento('CC-06', 'importo', null, 'minor', 'non_visto', 'attenzione', 'tasse_non_lette', $motivo, $fonte,
                'Verificare classe, destinazione e arrotondamento nelle impostazioni.', ['Aliquote esterne, esenzioni personali e correttezza fiscale.']);
            $this->motiviParziale[] = $motivo;
            return null;
        };
        if (!empty($t['prezzi_con_tassa'])) { return $parziale('prezzi_con_tassa_inclusa'); }
        if (empty($t['destinazione_letta'])) { return $parziale('destinazione_delle_tasse_mancante'); }
        $aliquote = $t['aliquote'] ?? [];
        $subtotale = !empty($t['arrotonda_subtotale']);
        $somma = 0; $grezzo = 0;
        foreach ($this->e['righe'] as $i => $r) {
            if (($netto[$i] ?? null) === null || ($r['stato_tassa'] ?? 'taxable') !== 'taxable') { continue; }
            $classe = (string) ($r['classe_tassa'] ?? '');
            if (!array_key_exists($classe, $aliquote)) { return $parziale('aliquote_della_classe_non_lette'); }
            foreach ($aliquote[$classe] as $a) {
                if (!empty($a['composta'])) { return $parziale('aliquota_composta_fuori_gradino'); }
                $m = self::micro((string) $a['aliquota']);
                if ($m === null) { return $parziale('aliquota_illeggibile'); }
                if ($subtotale) { $grezzo += $netto[$i] * $m; } else { $somma += self::arrotonda($netto[$i] * $m, self::CENTO); }
            }
        }
        if ($sped['pacchi'] !== []) {
            $as = $t['aliquote_spedizione'] ?? null;
            if (!is_array($as)) { return $parziale('aliquote_della_spedizione_non_lette'); }
            foreach ($sped['pacchi'] as $costo) {
                foreach ($as as $a) {
                    if (!empty($a['composta'])) { return $parziale('aliquota_composta_fuori_gradino'); }
                    $m = self::micro((string) $a['aliquota']);
                    if ($m === null) { return $parziale('aliquota_illeggibile'); }
                    if ($subtotale) { $grezzo += $costo * $m; } else { $somma += self::arrotonda($costo * $m, self::CENTO); }
                }
            }
        }
        if ($subtotale) { $somma = self::arrotonda($grezzo, self::CENTO); }
        $id = $this->elemento('CC-06', 'importo', $this->importo($somma), 'minor', 'nessun_problema_visto', 'nota', 'tasse_paese', null, $fonte,
            'Aliquote della classe di ogni riga e della spedizione per la destinazione di prova, arrotondate ' . ($subtotale ? 'sul totale.' : 'per riga.'),
            ['Aliquote esterne, esenzioni personali e correttezza fiscale.'], ['paese' => (string) ($this->e['spedizione']['destinazione']['paese'] ?? '')]);
        $this->passo(null, $id, 'regola_esposta', null);
        return $somma;
    }

    /** CC-13: which checkout the shop uses, and whether this version was tested on it. */
    private function superficie(): void
    {
        $c = $this->e['checkout'] ?? [];
        $modo = (string) ($c['modo'] ?? 'non_visto');
        $fonte = ['tipo' => 'pagina', 'riferimento' => 'pagina_cassa', 'campo' => 'post_content', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        if (!in_array($modo, ['classico', 'blocks'], true)) {
            $this->elemento('CC-13', 'esito', null, 'esito', 'non_visto', 'attenzione', 'cassa_non_letta', 'pagina_cassa_non_letta', $fonte,
                'Controllare che la pagina della cassa abbia il blocco della cassa o lo shortcode della cassa.');
            return;
        }
        if (empty($c['qualificata'])) {
            $this->elemento('CC-13', 'esito', $modo, 'esito', 'non_visto', 'attenzione', 'cassa_non_provata', 'superficie_non_qualificata', $fonte,
                'Usare una versione provata o chiedere una verifica per questa configurazione.', ['Equivalenza fra classico e Blocks senza prova.'], ['modo' => $modo]);
            return;
        }
        $this->elemento('CC-13', 'esito', $modo, 'esito', 'nessun_problema_visto', 'nota', 'cassa_provata', null, $fonte,
            'Il conto di questa versione e stato confrontato col carrello di WooCommerce su carrelli sintetici, per questa modalita di cassa.', ['Temi, estensioni e versioni diverse da quelle provate.'], ['modo' => $modo]);
    }

    /** CC-14: attempts blocked by the plugin's own sentinels during the calculation. Returns their count. */
    private function sentinelle(): int
    {
        $s = $this->e['sentinelle'] ?? null;
        $fonte = ['tipo' => 'sentinelle', 'riferimento' => 'finestra_del_conto', 'campo' => 'scritture,http,posta', 'versione' => self::CONTRATTO];
        if (!is_array($s)) {
            $this->elemento('CC-14', 'esito', null, 'esito', 'non_visto', 'bloccante', 'sentinelle_assenti', 'sentinelle_non_attive', $fonte, 'Rifare la prova dalla bacheca.');
            return 1;
        }
        $n = (int) ($s['scritture'] ?? 0) + (int) ($s['http'] ?? 0) + (int) ($s['posta'] ?? 0);
        $par = ['scritture' => (int) ($s['scritture'] ?? 0), 'http' => (int) ($s['http'] ?? 0), 'posta' => (int) ($s['posta'] ?? 0),
            'transient' => (int) ($s['transient'] ?? 0), 'tabelle' => substr((string) ($s['tabelle'] ?? ''), 0, 200)];
        if ($n > 0) {
            $this->elemento('CC-14', 'conteggio', $n, 'tentativi', 'da_controllare', 'bloccante', 'prova_sospesa', 'tentativo_di_modifica', $fonte,
                'Rifare la prova in un ambiente isolato e controllare il passaggio segnalato.', ['Dati o canali fuori dal raggio del metro.'], $par,
                ['valore' => $n, 'unita' => 'tentativi_bloccati', 'denominatore' => null]);
            return $n;
        }
        $this->elemento('CC-14', 'conteggio', 0, 'tentativi', 'nessun_problema_visto', 'nota', 'nessun_tentativo', null, $fonte,
            'Durante il conto le scritture nel database, le richieste di rete e le email sono bloccate e contate; le scritture di cache temporanea (transient) sono bloccate e contate a parte.',
            ['Cache esterne, file e connessioni dirette fuori dalle funzioni di WordPress.'], $par, ['valore' => 0, 'unita' => 'tentativi_bloccati', 'denominatore' => null]);
        return 0;
    }

    /**
     * The comparison with WooCommerce's own calculation of the same cart (Carrello): a line, a fee or a total that differs is
     * a rule applied on the cart by a component this plugin cannot read. The difference is read; its rule and its component
     * are not, and stay null.
     */
    private function woocommerce(array $sub, ?int $totale, string $idTot): void
    {
        $w = $this->e['woocommerce'];
        $fonte = ['tipo' => 'carrello_in_memoria', 'riferimento' => 'WC_Cart::calculate_totals', 'campo' => 'totals', 'versione' => (string) ($this->e['versioni']['woocommerce'] ?? '')];
        if (!is_array($w) || ($w['stato'] ?? '') !== 'letto') {
            $this->elemento('CC-11', 'importo', null, 'minor', 'non_visto', 'attenzione', 'conto_woocommerce_non_disponibile',
                'conto_woocommerce_' . (string) (is_array($w) ? ($w['motivo'] ?? 'non_disponibile') : 'non_disponibile'), $fonte,
                'Il conto del carrello di WooCommerce sullo stesso carrello non e stato possibile: le regole applicate sul carrello da altri plugin non sono viste.',
                ['Regole applicate sul carrello da altri plugin.']);
            return;
        }
        foreach ($sub as $i => $s) {
            $wl = $w['righe'][$i] ?? null;
            if ($s === null || !is_int($wl) || $wl === $s) { continue; }
            $id = $this->elemento('CC-04', 'importo', $this->importo($wl - $s), 'minor', 'da_controllare', 'attenzione', 'cambio_nel_carrello', 'regola_sul_carrello_non_esposta', $fonte,
                'Confrontare la riga del carrello di WooCommerce con la stessa riga del conto del plugin.', ['Identita e motivazione interne di regole opache.'], ['riga' => $i + 1]);
            $this->passo(null, $id, 'differenza_controllata', 'regola_sul_carrello_non_esposta');
        }
        if (is_int($w['quote'] ?? null) && $w['quote'] !== 0) {
            $id = $this->elemento('CC-05', 'importo', $this->importo($w['quote']), 'minor', 'da_controllare', 'attenzione', 'quota_nel_carrello', 'origine_della_quota_non_esposta', $fonte,
                'Rileggere la voce e la sua condizione di applicazione nel plugin che la aggiunge.', ['Origine di voci visibili solo in totale.']);
            $this->passo(null, $id, 'differenza_controllata', 'origine_della_quota_non_esposta');
        }
        $wt = $w['totale'] ?? null;
        if (!is_int($wt)) { return; }
        if ($totale === null) {
            $this->elemento('CC-11', 'importo', $this->importo($wt), 'minor', 'da_controllare', 'attenzione', 'totale_di_woocommerce', 'passi_non_letti_dal_plugin', $fonte,
                'Il carrello di WooCommerce rende questo totale; il plugin non ha potuto leggere ogni passo che lo forma.', ['Totale reale di una cassa con dati o regole fuori copertura.']);
            return;
        }
        if ($wt === $totale) {
            $id = $this->elemento('CC-11', 'importo', $this->importo($wt), 'minor', 'nessun_problema_visto', 'nota', 'totale_confermato', null, $fonte,
                'Lo stesso carrello calcolato da WooCommerce in memoria rende lo stesso totale.');
            $this->passo($idTot, $id, 'osservazione', null);
            return;
        }
        $id = $this->elemento('CC-04', 'importo', $this->importo($wt - $totale), 'minor', 'da_controllare', 'attenzione', 'differenza_col_carrello', 'regola_sul_carrello_non_esposta', $fonte,
            'Confrontare i passi del plugin con il carrello di WooCommerce: la differenza viene da una regola che il plugin non legge.', ['Identita e motivazione interne di regole opache.'],
            ['totale_woocommerce' => (string) $wt]);
        $this->passo($idTot, $id, 'differenza_controllata', 'regola_sul_carrello_non_esposta');
    }

    /** CC-12: the test total against the expected total given by the administrator. */
    private function confronto(?int $totale, string $idTot): void
    {
        $a = $this->e['atteso'] ?? null;
        $fonte = ['tipo' => 'atteso', 'riferimento' => 'atteso_dell_amministratore', 'campo' => 'totale_atteso', 'versione' => self::CONTRATTO];
        if (!is_array($a) || !isset($a['minor'])) {
            $this->elemento('CC-12', 'esito', 'nessun_atteso', 'esito', 'non_applicabile', 'nota', 'nessun_atteso', 'nessun_atteso', $fonte, 'Scrivere un totale atteso per avere il confronto.');
            return;
        }
        if ((string) ($a['valuta'] ?? '') !== (string) ($this->e['valuta'] ?? '')) {
            $this->elemento('CC-12', 'importo', null, 'minor', 'non_visto', 'attenzione', 'confronto_impossibile', 'valuta_non_comparabile', $fonte,
                'Controllare prima la valuta, poi i passaggi che cambiano il conto.', ['Confronto se una delle due cifre manca o non e confrontabile.']);
            return;
        }
        if ($totale === null) {
            $this->elemento('CC-12', 'importo', null, 'minor', 'non_visto', 'attenzione', 'confronto_impossibile', 'totale_incompleto', $fonte,
                'Rileggere le componenti in sospeso e rifare la prova.', ['Confronto se una delle due cifre manca o non e confrontabile.']);
            return;
        }
        $differenza = $totale - (int) $a['minor'];
        $id = $this->elemento('CC-12', 'importo', $this->importo($differenza), 'minor', $differenza === 0 ? 'nessun_problema_visto' : 'da_controllare',
            $differenza === 0 ? 'nota' : 'attenzione', $differenza === 0 ? 'uguale_all_atteso' : 'diverso_dall_atteso', null, $fonte,
            'Differenza con segno: totale della prova meno atteso, nella stessa valuta e scala.', [], ['atteso' => (string) $a['minor']]);
        $this->passo($idTot, $id, 'osservazione', null);
    }
}
