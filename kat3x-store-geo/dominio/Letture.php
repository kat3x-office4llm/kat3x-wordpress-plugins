<?php
declare(strict_types=1);
namespace Kat3x\StoreGeo;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The three reads: the public index, its public status, and the preview for the approver. Nothing is changed.
 * Their input and output schemas live in the contract only (dominio/abilities.json, generated into abilities.generato.php). */
final class Letture
{
    /** geo.public_index.read 0.1.0: the served revision, with the same bytes as /llms.txt. */
    public static function indice(mixed $input=[]): array
    {
        $input=is_array($input)?$input:[];
        if (array_diff(array_keys($input),['lingua','revisione'])!==[] || (isset($input['lingua']) && !is_string($input['lingua']))) {
            return ['stato'=>'INPUT_INVALID'];
        }
        // A language outside the registry is refused; a registered language without content falls back, and says so.
        if (isset($input['lingua']) && !in_array($input['lingua'],Impostazioni::lingue(),true)) {
            return ['stato'=>'VALIDATION_FAILED','motivo'=>'locale_non_supportata'];
        }
        if (Risposta::daParte()) { return ['stato'=>'NON_DISPONIBILE']; }
        $served=Archivio::servita(); $bytes=$served===''?null:Archivio::byte($served);
        if ($bytes===null) { return ['stato'=>'NON_DISPONIBILE']; }
        if (isset($input['revisione']) && $input['revisione']!==$served) { return ['stato'=>'VERSION_UNSUPPORTED']; }
        $meta=Archivio::leggi()['revisioni'][$served]??null;
        if (!is_array($meta)) { return ['stato'=>'NON_VERIFICABILE']; }
        $voci=[]; $limits=[]; $lang=$input['lingua']??null;
        if ($lang!==null && !in_array($lang,array_column($meta['voci'],'lingua'),true)) {
            $fallback=Impostazioni::ripiego($lang);
            $limits[]=['codice'=>'lingua_di_ripiego','lingua_chiesta'=>$lang,'lingua_servita'=>$fallback];
            $lang=$fallback??'__nessuna__';
        }
        foreach ($meta['voci'] as $v) {
            if ($lang!==null && $v['lingua']!==$lang) { continue; }
            $voci[]=['url_canonico'=>$v['url'],'titolo'=>Indice::pulisci($v['titolo']),'lingua'=>$v['lingua'],'tipo'=>$v['tipo'],'fonte'=>$v['fonte'],'revisione_fonte'=>$v['revisione_fonte']];
        }
        return ['stato'=>'OK','revisione'=>$served,'sha256'=>Prodotto::sha($bytes),'generata_il'=>$meta['generata_il'],'voci'=>$voci,'limits'=>$limits];
    }

    /** geo.publication.status 0.1.0: revision, sha256, published_at and public state only. No approver, no internal reason, no measure. */
    public static function stato(mixed $input=[]): array
    {
        if (is_array($input) && $input!==[]) { return ['stato'=>'INPUT_INVALID']; }
        $served=Archivio::servita(); $s=Archivio::leggi();
        if (Risposta::daParte()) { $state='da_parte'; }
        elseif ($served==='') { $state='non_pubblicato'; }
        elseif (in_array($s['ultimo_tentativo']['stato']??null,['publish_failed','in_corso'],true)) { $state='degradato'; }
        else { $state='attivo'; }
        $bytes=$served===''?null:Archivio::byte($served);
        return ['revisione'=>$served===''?null:$served,'sha256'=>$bytes===null?null:Prodotto::sha($bytes),
            'published_at'=>$s['revisioni'][$served]['pubblicata_il']??null,'stato'=>$state];
    }

    /** geo.preview 0.1.0, approver only: the candidate in staging and what changes against the served revision. */
    public static function anteprima(mixed $input=[]): array
    {
        if (is_array($input) && $input!==[]) { return ['stato'=>'INPUT_INVALID']; }
        $s=Archivio::leggi(); $st=$s['staging']; $served=Archivio::servita();
        if (!is_array($st)) { return ['stato'=>'OK','candidato'=>null,'revisione_servita'=>$served===''?null:$served]; }
        $key=static fn($v)=>$v['id'].'|'.$v['lingua'];
        $new=array_map($key,$st['voci']); $old=array_map($key,$s['revisioni'][$served]['voci']??[]);
        return ['stato'=>'OK','revisione_servita'=>$served===''?null:$served,'candidato'=>['revisione'=>$st['revisione'],'sha256'=>$st['sha256'],
            'aggiunte'=>array_values(array_diff($new,$old)),'tolte'=>array_values(array_diff($old,$new)),'testo'=>(string)base64_decode((string)$st['byte'],true)]];
    }
}
