<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
use Kat3x\CatalogGuard\{Csv,Abbinamento,Valori,Guard,Negozio,Esportazione};
use Kat3x\CatalogGuard\Scheletro\{Chiavi,Firma,Fabbrica,Nodo,Aiuto};

final class Pagina
{
    /** Il filtro delle eccezioni, in coda come script in linea solo sulla pagina del plugin. */
    private const FILTRO = '(function(){var f=document.getElementById("kat3x-cg-filter");if(!f){return;}'
        . 'f.addEventListener("change",function(){const v=this.value;document.querySelectorAll("#kat3x-cg-exceptions tbody tr").forEach(function(r){r.hidden=v!==""&&r.dataset.kind!==v;});});})();';
    private static string $suffisso = '';
    private static function key(): string { return 'kat3x_catalog_guard_' . get_current_user_id(); }
    private static function state(): array { $s=get_transient(self::key()); return is_array($s)?$s:[]; }
    private static function save(array $s): void { set_transient(self::key(),$s,3600); }
    private static function h(mixed $s): string { return esc_html((string)$s); }
    private static function label(string $code): string
    {
        $labels = [
            'tipo'=>__('Product type','kat3x-catalog-guard'),'padre'=>__('Parent','kat3x-catalog-guard'),
            'saldo'=>__('Sale price','kat3x-catalog-guard'),'inizio_saldo'=>__('Sale starts','kat3x-catalog-guard'),'fine_saldo'=>__('Sale ends','kat3x-catalog-guard'),
            'verified'=>__('Two complete independent readings agree. This does not establish store truth.','kat3x-catalog-guard'),
            'partial'=>__('The available evidence is incomplete.','kat3x-catalog-guard'),
            'conflict'=>__('The independent readings disagree; no value is selected.','kat3x-catalog-guard'),
            'stale'=>__('The catalog changed during the readings.','kat3x-catalog-guard'),
            'unknown'=>__('The reading could not finish.','kat3x-catalog-guard'),
            'denied'=>__('Permission is missing for a required source.','kat3x-catalog-guard'),
            'chiave'=>__('Key','kat3x-catalog-guard'),'nome'=>__('Name','kat3x-catalog-guard'),
            'prezzo'=>__('Price','kat3x-catalog-guard'),'scorta'=>__('Stock','kat3x-catalog-guard'),'stato'=>__('Status','kat3x-catalog-guard'),
            'esatto'=>__('Exact alias','kat3x-catalog-guard'),'parziale'=>__('Partial alias','kat3x-catalog-guard'),'assente'=>__('No proposal','kat3x-catalog-guard'),
            'valore_diverso'=>__('Different value','kat3x-catalog-guard'),'solo_in_a'=>__('Only in A','kat3x-catalog-guard'),
            'solo_in_b'=>__('Only in B','kat3x-catalog-guard'),'chiave_duplicata'=>__('Duplicate key','kat3x-catalog-guard'),
            'lettura_ambigua'=>__('Ambiguous reading','kat3x-catalog-guard'),'valore_illeggibile'=>__('Unreadable value','kat3x-catalog-guard'),
            'scorte'=>__('Stock units','kat3x-catalog-guard'),'valore_cent'=>__('Value in cents','kat3x-catalog-guard'),
            'abbinate'=>__('Matched keys','kat3x-catalog-guard'),'chiavi_duplicate'=>__('Duplicate keys','kat3x-catalog-guard'),
            'non_confrontabili'=>__('Not comparable','kat3x-catalog-guard'),
            'solo_normalizzazione_unicode'=>__('Unicode normalization only','kat3x-catalog-guard'),
            'solo_spazi_ai_bordi'=>__('Edge spaces only','kat3x-catalog-guard'),'solo_maiuscole'=>__('Case only','kat3x-catalog-guard'),
            'normalizzazione_non_disponibile'=>__('Unicode normalization is unavailable; the original difference is retained.','kat3x-catalog-guard'),
            'firma_assente'=>__('The receipt has no signature.','kat3x-catalog-guard'),
            'non_verificabile'=>__('The signature check could not run.','kat3x-catalog-guard'),
            'firma_non_valida'=>__('The signature does not match the receipt.','kat3x-catalog-guard'),
            'contenuto_cambiato'=>__('A referenced content has changed.','kat3x-catalog-guard'),
            'chiave_sconosciuta'=>__('The signing key is not known to this installation.','kat3x-catalog-guard'),
            'firma_valida'=>__('The signature matches this installation key. This does not establish freshness or store truth.','kat3x-catalog-guard'),
        ];
        return $labels[$code]??$code;
    }

    public static function menu(): void
    {
        $suffisso = add_submenu_page('woocommerce',__('Kat3x Catalog Guard','kat3x-catalog-guard'),__('Kat3x Catalog Guard','kat3x-catalog-guard'),
            'manage_woocommerce','kat3x-catalog-guard',[self::class,'render']);
        if (!is_string($suffisso) || $suffisso === '') { return; }
        self::$suffisso = $suffisso;
        Aiuto::aggancia($suffisso, [
            ['id'=>'kat3x-cg-purpose', 'titolo'=>__('What Catalog Guard does','kat3x-catalog-guard'),
                'testo'=>'<p>' . __('Compare recurring price lists or check a catalog after an import before handing a report to a client. Catalog Guard reports differences, duplicate keys and ambiguous readings. It does not import or change products and does not certify an importer.','kat3x-catalog-guard') . '</p>'],
            ['id'=>'kat3x-cg-compare', 'titolo'=>__('Compare lists or read the store','kat3x-catalog-guard'),
                'testo'=>'<p>' . __('Load two CSV files, confirm the proposed columns and decimal convention, then compare. Only SKU is required. For a store comparison, load File A, choose the read-only store mode, the import phase and optionally whole-catalog scope. Review exceptions and stock/value reconciliation; an unmapped field cannot be compared. Start with the demonstration sample.','kat3x-catalog-guard') . '</p>'],
            ['id'=>'kat3x-cg-receipt', 'titolo'=>__('Signed receipt and its limits','kat3x-catalog-guard'),
                'testo'=>'<p>' . __('The signature permits checks of integrity and signing key. The receipt describes the readings and comparisons declared by the node; it does not guarantee that the catalog is correct. A compromised site can sign false data. A signature does not establish store truth, freshness, revocation status, or importer compatibility. Both store readers use the same database; independence concerns the layers above it. A single reading gives partial coverage. The local report and signed ability response have different export policies; product names are omitted from the signed receipt.','kat3x-catalog-guard') . '</p><p>' . __('The signing key is stored in a database option with autoload disabled. Database access or code running on the site can read it. Protect backups and staging copies; use a new identity on each copy. Uninstalling does not revoke a key in an external register. Optional assistance uses the customer-configured connectors; the admission and kernel verification path still requires its own checks.','kat3x-catalog-guard') . '</p>'],
            ['id'=>'kat3x-cg-privacy', 'titolo'=>__('Data and privacy','kat3x-catalog-guard'),
                'testo'=>'<p>' . __('The plugin reads uploaded product lists and, in store mode, product catalog data. It reads no orders or customers and calls no external services. The local report contains full product names. Uploads are private temporary files retained for one hour and removed on cleanup. WP-Cron runs when WordPress receives requests, so cleanup may run later. If you choose assistance, the reduced receipt passes through your configured model and Kat3x; review those services before sharing it.','kat3x-catalog-guard') . '</p>'],
            ['id'=>'kat3x-cg-troubleshooting', 'titolo'=>__('Common problems','kat3x-catalog-guard'),
                'testo'=>'<p>' . __('If a column is not recognized, select its mapping explicitly or leave it unmatched; do not guess a total that needs it. Each CSV is limited to 5 MB, with 10000 data rows across the files. The page requires manage_woocommerce. Check the delimiter, encoding and decimal convention if a value cannot be read. Without intl the original Unicode difference is retained; Windows-1252 conversion needs iconv. Conflicting or stale readings need investigation, not an automatic approval.','kat3x-catalog-guard') . '</p>'],
        ], [
            '<p>' . __('Version 0.4.0','kat3x-catalog-guard') . '</p>',
            '<p>' . __('Catalog Guard user guide in English, Italian, German, French and Spanish: docs/ inside the plugin.','kat3x-catalog-guard') . '</p>',
        ]);
    }

    /** admin_enqueue_scripts: solo quando l'hook e' il suffisso reso da add_submenu_page. */
    public static function script(string $hook): void
    {
        if (self::$suffisso === '' || $hook !== self::$suffisso) { return; }
        $release = (string) Fabbrica::leggi(dirname(__DIR__).'/fabbrica.json')['product']['release'];
        wp_register_script('kat3x-catalog-guard-admin', false, [], $release, true);
        wp_enqueue_script('kat3x-catalog-guard-admin');
        wp_add_inline_script('kat3x-catalog-guard-admin', self::FILTRO);
    }

    public static function permesso(): void
    {
        if (!current_user_can('manage_woocommerce')) { wp_die(esc_html__('You do not have permission to use Catalog Guard.','kat3x-catalog-guard')); }
    }

    /** @var array<string,string> the form fields, read by name in azioni() once the nonce is verified */
    private static array $in = [];
    /** @var array<string,mixed> the three uploads, read by name in azioni() once the nonce is verified */
    private static array $file = [];

    private static function input(string $name): string
    {
        return self::$in[$name] ?? '';
    }

    private static function upload(string $name): string
    {
        $f=self::$file[$name]??null;
        if (!is_array($f)||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']??'')) { throw new \InvalidArgumentException('upload_invalid'); }
        if (($f['size']??0)>Csv::MAX_BYTES) { throw new \InvalidArgumentException('file_too_large'); }
        $bytes=file_get_contents($f['tmp_name'],false,null,0,Csv::MAX_BYTES+1);
        if (!is_string($bytes)||strlen($bytes)>Csv::MAX_BYTES) { throw new \InvalidArgumentException('file_too_large'); }
        return $bytes;
    }

    public static function azioni(): void
    {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST'||(isset($_GET['page'])?sanitize_key(wp_unslash($_GET['page'])):'')!=='kat3x-catalog-guard') { return; }
        self::permesso(); check_admin_referer('kat3x_cg');
        // Every field the forms send, read by name once the nonce is verified; no other key reaches the domain.
        self::$in=['azione'=>isset($_POST['azione'])&&is_string($_POST['azione'])?sanitize_text_field(wp_unslash($_POST['azione'])):'',
            'shop_ref'=>isset($_POST['shop_ref'])&&is_string($_POST['shop_ref'])?sanitize_text_field(wp_unslash($_POST['shop_ref'])):'',
            'admission_code'=>isset($_POST['admission_code'])&&is_string($_POST['admission_code'])?sanitize_text_field(wp_unslash($_POST['admission_code'])):'',
            'mode'=>isset($_POST['mode'])&&is_string($_POST['mode'])?sanitize_text_field(wp_unslash($_POST['mode'])):'',
            'decimal_a'=>isset($_POST['decimal_a'])&&is_string($_POST['decimal_a'])?sanitize_text_field(wp_unslash($_POST['decimal_a'])):'',
            'decimal_b'=>isset($_POST['decimal_b'])&&is_string($_POST['decimal_b'])?sanitize_text_field(wp_unslash($_POST['decimal_b'])):'',
            'whole'=>isset($_POST['whole'])&&is_string($_POST['whole'])?sanitize_text_field(wp_unslash($_POST['whole'])):'',
            'phase'=>isset($_POST['phase'])&&is_string($_POST['phase'])?sanitize_text_field(wp_unslash($_POST['phase'])):'',
            'which'=>isset($_POST['which'])&&is_string($_POST['which'])?sanitize_text_field(wp_unslash($_POST['which'])):'',
            'a_chiave'=>isset($_POST['a_chiave'])&&is_string($_POST['a_chiave'])?sanitize_text_field(wp_unslash($_POST['a_chiave'])):'',
            'a_nome'=>isset($_POST['a_nome'])&&is_string($_POST['a_nome'])?sanitize_text_field(wp_unslash($_POST['a_nome'])):'',
            'a_prezzo'=>isset($_POST['a_prezzo'])&&is_string($_POST['a_prezzo'])?sanitize_text_field(wp_unslash($_POST['a_prezzo'])):'',
            'a_scorta'=>isset($_POST['a_scorta'])&&is_string($_POST['a_scorta'])?sanitize_text_field(wp_unslash($_POST['a_scorta'])):'',
            'a_stato'=>isset($_POST['a_stato'])&&is_string($_POST['a_stato'])?sanitize_text_field(wp_unslash($_POST['a_stato'])):'',
            'a_tipo'=>isset($_POST['a_tipo'])&&is_string($_POST['a_tipo'])?sanitize_text_field(wp_unslash($_POST['a_tipo'])):'',
            'a_padre'=>isset($_POST['a_padre'])&&is_string($_POST['a_padre'])?sanitize_text_field(wp_unslash($_POST['a_padre'])):'',
            'a_saldo'=>isset($_POST['a_saldo'])&&is_string($_POST['a_saldo'])?sanitize_text_field(wp_unslash($_POST['a_saldo'])):'',
            'a_inizio_saldo'=>isset($_POST['a_inizio_saldo'])&&is_string($_POST['a_inizio_saldo'])?sanitize_text_field(wp_unslash($_POST['a_inizio_saldo'])):'',
            'a_fine_saldo'=>isset($_POST['a_fine_saldo'])&&is_string($_POST['a_fine_saldo'])?sanitize_text_field(wp_unslash($_POST['a_fine_saldo'])):'',
            'b_chiave'=>isset($_POST['b_chiave'])&&is_string($_POST['b_chiave'])?sanitize_text_field(wp_unslash($_POST['b_chiave'])):'',
            'b_nome'=>isset($_POST['b_nome'])&&is_string($_POST['b_nome'])?sanitize_text_field(wp_unslash($_POST['b_nome'])):'',
            'b_prezzo'=>isset($_POST['b_prezzo'])&&is_string($_POST['b_prezzo'])?sanitize_text_field(wp_unslash($_POST['b_prezzo'])):'',
            'b_scorta'=>isset($_POST['b_scorta'])&&is_string($_POST['b_scorta'])?sanitize_text_field(wp_unslash($_POST['b_scorta'])):'',
            'b_stato'=>isset($_POST['b_stato'])&&is_string($_POST['b_stato'])?sanitize_text_field(wp_unslash($_POST['b_stato'])):'',
            'b_tipo'=>isset($_POST['b_tipo'])&&is_string($_POST['b_tipo'])?sanitize_text_field(wp_unslash($_POST['b_tipo'])):'',
            'b_padre'=>isset($_POST['b_padre'])&&is_string($_POST['b_padre'])?sanitize_text_field(wp_unslash($_POST['b_padre'])):'',
            'b_saldo'=>isset($_POST['b_saldo'])&&is_string($_POST['b_saldo'])?sanitize_text_field(wp_unslash($_POST['b_saldo'])):'',
            'b_inizio_saldo'=>isset($_POST['b_inizio_saldo'])&&is_string($_POST['b_inizio_saldo'])?sanitize_text_field(wp_unslash($_POST['b_inizio_saldo'])):'',
            'b_fine_saldo'=>isset($_POST['b_fine_saldo'])&&is_string($_POST['b_fine_saldo'])?sanitize_text_field(wp_unslash($_POST['b_fine_saldo'])):''];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- uploads: error code, is_uploaded_file and byte limits in upload() validate the file without altering CSV bytes.
        self::$file=['a'=>$_FILES['a']??null,'b'=>$_FILES['b']??null,'receipt'=>$_FILES['receipt']??null];
        try {
            if (!kat3x_catalog_guard_controllo()['ok']) { throw new \RuntimeException('load_check_failed'); }
            $action=self::input('azione'); $s=self::state();
            if (str_starts_with($action,'node_')) {
                if (!current_user_can('manage_options')) { throw new \RuntimeException('node_permission_denied'); }
                $node=new Nodo(Fabbrica::leggi(dirname(__DIR__).'/fabbrica.json'));
                if ($action==='node_shop') { $node->configura(self::input('shop_ref')); }
                elseif ($action==='node_same') { $node->stessaIdentita(); }
                elseif ($action==='node_new') { $node->nuovaIdentita(); }
                elseif ($action==='node_rotate') { $node->ruota(); }
                elseif ($action==='node_admission') { $GLOBALS['kat3x_catalog_guard_admission']=$node->ammissione(self::input('admission_code')); }
                else { throw new \InvalidArgumentException('action_invalid'); }
                return;
            }
            if ($action==='demo'||$action==='upload') {
                Temporanei::togli($s); delete_transient(self::key()); $s=[]; $saved=[];
                try {
                    $mode=$action==='demo'?'files':self::input('mode');
                    if (!in_array($mode,['files','shop'],true)) { throw new \InvalidArgumentException('mode_invalid'); }
                    $a=$action==='demo'?file_get_contents(dirname(__DIR__).'/demo/listino-a.csv'):self::upload('a');
                    $fa=Csv::leggi($a); $saved[]=Temporanei::salva($a);
                    if ($mode==='files') {
                        $b=$action==='demo'?file_get_contents(dirname(__DIR__).'/demo/listino-b.csv'):self::upload('b');
                        $fb=Csv::leggi($b);
                        if (count($fa['righe'])+count($fb['righe'])>Csv::MAX_ROWS) { throw new \InvalidArgumentException('row_limit_exceeded'); }
                        $saved[]=Temporanei::salva($b);
                    }
                    $s=['files'=>$saved,'mode'=>$mode,'step'=>'mapping']; self::save($s);
                } catch (\Throwable $e) { Temporanei::togli(['files'=>$saved]); throw $e; }
            } elseif ($action==='mapping') {
                unset($s['result']);$s['step']='mapping';self::save($s);
            } elseif ($action==='compare') {
                $a=Csv::leggi(Temporanei::leggi($s['files'][0]??'')); $ma=self::mapping('a',$a); $da=self::input('decimal_a');
                if (($s['mode']??'')==='files') {
                    $b=Csv::leggi(Temporanei::leggi($s['files'][1]??'')); $mb=self::mapping('b',$b);$db=self::input('decimal_b');
                    $r=Guard::file($a,$b,$ma,$mb,$da,$db);
                } else {
                    if (!function_exists('wc_get_products')) { throw new \RuntimeException('woocommerce_unavailable'); }
                    // Without PHP sodium: the store comparison and the local report, no signed receipt.
                    $keyId='';$signer=null;
                    if (Firma::sodio()) { $keys=new Nodo(Fabbrica::leggi(dirname(__DIR__).'/fabbrica.json'));$keyId=$keys->chiave()['id_chiave'];$signer=[$keys,'firma']; }
                    global $wp_version;
                    $r=Guard::negozio($a,$ma,$da,new Negozio(),self::input('whole')==='1',self::input('phase'),
                        Fabbrica::leggi(dirname(__DIR__).'/fabbrica.json'),['wordpress'=>(string)$wp_version,'woocommerce'=>defined('WC_VERSION')?WC_VERSION:'non_dichiarato'],
                        $keyId,$signer);
                }
                $s['result']=$r;$s['step']='result';self::save($s);
            } elseif ($action==='download') {
                // Files must still belong to this user's live transient, even for cached results.
                foreach ($s['files']??[] as $name) { Temporanei::leggi($name); }
                $r=$s['result']??null;
                if (!is_array($r)) { throw new \RuntimeException('session_expired'); }
                $which=self::input('which');
                $exports=['exceptions'=>['eccezioni.csv','text/csv; charset=UTF-8',Esportazione::csv($r)],
                    'report'=>['resoconto.json','application/json; charset=UTF-8',Esportazione::resoconto($r)]];
                if (isset($r['ricevuta'])) { $exports['receipt']=['ricevuta.json','application/json; charset=UTF-8',\Kat3x\CatalogGuard\Scheletro\Canonico::codifica($r['ricevuta'])]; }
                if (!isset($exports[$which])) { throw new \InvalidArgumentException('download_invalid'); }
                [$filename,$type,$bytes]=$exports[$which];nocache_headers();header('Content-Type: '.$type);header('Content-Disposition: attachment; filename="'.$filename.'"');
                header('X-Content-Type-Options: nosniff');
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV/JSON attachment; HTML escaping corrupts the export bytes.
                echo $bytes;exit;
            } elseif ($action==='verify') {
                $r=json_decode(self::upload('receipt'),true,128,JSON_THROW_ON_ERROR);
                if (!is_array($r)) { throw new \InvalidArgumentException('receipt_invalid'); }
                $pub=(new Chiavi('kat3x_catalog_guard_installation'))->pubblica();
                $GLOBALS['kat3x_catalog_guard_notice']=self::label(Firma::verifica($r,[$pub['key_id']=>$pub['public']]));
            } else { throw new \InvalidArgumentException('action_invalid'); }
        } catch (\Throwable $e) {
            // Do not expose or log uploaded data, transport errors, or filesystem paths.
            $known=['file_too_large','row_limit_exceeded','mapping_invalid','decimal_invalid','encoding_invalid','encoding_unsupported','header_invalid',
                'header_missing','row_width_invalid','identity_invalid','session_expired','upload_invalid','woocommerce_unavailable','numeric_range_exceeded','load_check_failed','node_address_changed','key_invalid','shop_ref_invalid','node_permission_denied','admission_code_invalid','node_sodium_missing'];
            $code=in_array($e->getMessage(),$known,true)?$e->getMessage():'operation_failed';
            $GLOBALS['kat3x_catalog_guard_notice']=__('The operation could not finish. Code:','kat3x-catalog-guard').' '.$code;
        }
    }

    private static function mapping(string $side,array $file): array
    {
        $m=[];foreach (Abbinamento::campi() as $field) { $v=self::input($side.'_'.$field);$m[$field]=$v===''?null:$v; }
        Abbinamento::valida($m,$file['intestazioni']);return $m;
    }

    private static function form(string $action,bool $multipart=false): void
    {
        echo '<form method="post"'.($multipart?' enctype="multipart/form-data"':'').'>';
        wp_nonce_field('kat3x_cg');echo '<input type="hidden" name="azione" value="'.esc_attr($action).'">';
    }
    private static function button(string $text): void { echo '<p><button class="button button-primary" type="submit">'.esc_html((string)($text)).'</button></p></form>'; }

    public static function render(): void
    {
        self::permesso();$s=self::state();
        echo '<div class="wrap"><h1>'.esc_html((string)(__('Kat3x Catalog Guard','kat3x-catalog-guard'))).'</h1>';
        echo '<p>'.esc_html((string)(__('Compare product lists or read the store. Catalog Guard does not change the catalog.','kat3x-catalog-guard'))).'</p>';
        if (!Firma::sodio()) { echo '<div class="notice notice-warning"><p>'.esc_html(self::senzaSodio()).'</p></div>'; }
        if (isset($GLOBALS['kat3x_catalog_guard_notice'])) { echo '<div class="notice notice-info"><p>'.esc_html((string)($GLOBALS['kat3x_catalog_guard_notice'])).'</p></div>'; }
        try {
            if (($s['step']??'')==='mapping') { self::renderMapping($s); }
            elseif (($s['step']??'')==='result') { self::renderResult($s['result']); }
        } catch (\Throwable $e) { echo '<p>'.esc_html((string)(__('The session has expired. Load the files again.','kat3x-catalog-guard'))).'</p>'; }
        if (current_user_can('manage_options') && Firma::sodio()) {
            try {
                $node=new Nodo(Fabbrica::leggi(dirname(__DIR__).'/fabbrica.json'));$status=$node->stato();
                echo '<h2>'.esc_html((string)(__('Node identity','kat3x-catalog-guard'))).'</h2><p>'.esc_html((string)($status['nodo'])).'</p>';
                echo '<p>'.esc_html((string)(Nodo::mostra(substr($status['nodo'],strrpos($status['nodo'],':')+1)))).'</p><p>'.esc_html((string)($status['stato'])).'</p>';
                self::form('node_shop');echo '<label>'.esc_html((string)(__('Shop reference','kat3x-catalog-guard'))).' <input name="shop_ref" value="'.esc_attr($status['shop_ref']).'"></label>';self::button(__('Save shop reference','kat3x-catalog-guard'));
                foreach (['node_same'=>__('Keep the same identity','kat3x-catalog-guard'),'node_new'=>__('Create a new identity','kat3x-catalog-guard'),'node_rotate'=>__('Rotate the signing key','kat3x-catalog-guard')] as $action=>$label) { self::form($action);self::button($label); }
                self::form('node_admission');echo '<label>'.esc_html((string)(__('Admission code','kat3x-catalog-guard'))).' <input name="admission_code" required></label>';self::button(__('Create an admission request','kat3x-catalog-guard'));
                if (isset($GLOBALS['kat3x_catalog_guard_admission'])) { echo '<pre>'.esc_html((string)(json_encode($GLOBALS['kat3x_catalog_guard_admission'],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))).'</pre>'; }
            } catch (\Throwable $e) { echo '<p>'.esc_html((string)(__('Node unavailable. Reactivate the plugin or review the local key.','kat3x-catalog-guard'))).'</p>'; }
        }
        echo '<h2>'.esc_html((string)(__('1. Load','kat3x-catalog-guard'))).'</h2>';
        self::form('upload',true);
        echo '<p><label>'.esc_html((string)(__('File A (CSV, up to 5 MB)','kat3x-catalog-guard'))).' <input type="file" name="a" accept=".csv,text/csv" required></label></p>';
        echo '<p><label><input type="radio" name="mode" value="files" checked> '.esc_html((string)(__('Compare two files','kat3x-catalog-guard'))).'</label> ';
        echo '<label><input type="radio" name="mode" value="shop"> '.esc_html((string)(__('Compare with the store (read only)','kat3x-catalog-guard'))).'</label></p>';
        echo '<p><label>'.esc_html((string)(__('File B (required for two files)','kat3x-catalog-guard'))).' <input type="file" name="b" accept=".csv,text/csv"></label></p>';
        self::button(__('Load files','kat3x-catalog-guard'));
        self::form('demo');self::button(__('Use the demonstration sample','kat3x-catalog-guard'));
        echo '<h2>'.esc_html((string)(__('5. Check a receipt signature','kat3x-catalog-guard'))).'</h2>';
        self::form('verify',true);echo '<input type="file" name="receipt" accept=".json,application/json" required>';
        self::button(__('Check signature','kat3x-catalog-guard'));
        echo '<p>'.esc_html((string)(__('Uploads are retained for one hour and removed on the next cleanup. The local report contains the full comparison; the signed receipt omits product names.','kat3x-catalog-guard'))).'</p></div>';
    }

    private static function renderMapping(array $s): void
    {
        echo '<h2>'.esc_html((string)(__('2. Match columns','kat3x-catalog-guard'))).'</h2>';self::form('compare');
        foreach ($s['files'] as $i=>$name) {
            $side=$i===0?'a':'b';$file=Csv::leggi(Temporanei::leggi($name));$proposals=Abbinamento::proponi($file['intestazioni']);foreach (Abbinamento::campi() as $field) { $proposals[$field]=$proposals[$field]??['colonna'=>null,'motivo'=>'assente','alternative'=>[]]; }
            echo '<fieldset><legend>'.esc_html((string)($i===0?__('File A','kat3x-catalog-guard'):__('File B','kat3x-catalog-guard'))).'</legend>';
            foreach ($proposals as $field=>$p) {
                echo '<p><label>'.esc_html((string)(self::label($field))).' <select '.($field==='chiave'?'required ':'').'name="'.esc_attr($side.'_'.$field).'">';
                echo '<option value="">'.esc_html((string)(($field==='chiave'?__('Choose a column','kat3x-catalog-guard'):__('Not matched','kat3x-catalog-guard')))).'</option>';
                foreach ($file['intestazioni'] as $column) { echo '<option value="'.esc_attr($column).'"'.selected($column,$p['colonna'],false).'>'.esc_html((string)($column)).'</option>'; }
                echo '</select></label> '.esc_html((string)(self::label($p['motivo']))).' â€” '.esc_html((string)(__('Alternatives:','kat3x-catalog-guard'))).' '.esc_html((string)(implode(', ',$p['alternative']))).'</p>';
            }
            $price=$proposals['prezzo']['colonna'];$values=[];
            foreach ($file['righe'] as $row) { $values[]=$price===null?'':$row['celle'][$price]; }
            $decimal=$s['mode']==='shop'?(string)get_option('woocommerce_price_decimal_sep'):Valori::convenzione($values);
            echo '<p><label>'.esc_html((string)(__('Price decimal convention','kat3x-catalog-guard'))).' <select name="'.esc_attr('decimal_'.$side).'">';
            foreach (['.'=>__('Dot decimal, comma thousands','kat3x-catalog-guard'),','=>__('Comma decimal, dot thousands','kat3x-catalog-guard')] as $value=>$label) {
                echo '<option value="'.esc_attr($value).'"'.selected($value,$decimal,false).'>'.esc_html((string)($label)).'</option>';
            }
            echo '</select></label></p></fieldset>';
        }
        if ($s['mode']==='shop') {
            echo '<p><label><input type="checkbox" name="whole" value="1"> '.esc_html((string)(__('The file describes the entire catalog (report unexpected products)','kat3x-catalog-guard'))).'</label></p>';
            echo '<p><label>'.esc_html((string)(__('Import phase','kat3x-catalog-guard'))).' <select name="phase"><option value="prima">'.esc_html((string)(__('Before import','kat3x-catalog-guard'))).'</option><option value="dopo">'.esc_html((string)(__('After import','kat3x-catalog-guard'))).'</option></select></label></p>';
        }
        self::button(__('Compare','kat3x-catalog-guard'));
    }

    /** The existing notice, one msgid: no new string to translate. */
    private static function senzaSodio(): string
    {
        return (string) __('Signed receipts are off on this site: the PHP sodium extension is missing. You can still compare two files and download the local report. To turn signed receipts on, ask your hosting provider to enable the PHP sodium extension, for example from the PHP settings of your hosting panel, then deactivate and activate Catalog Guard again.','kat3x-catalog-guard');
    }

    private static function renderResult(array $r): void
    {
        echo '<h2>'.esc_html((string)(__('3. Result','kat3x-catalog-guard'))).'</h2><ul>';
        foreach ($r['conteggi'] as $kind=>$count) { echo '<li>'.esc_html((string)(self::label($kind))).': '.esc_html((string)($count)).'</li>'; }echo '</ul>';
        // Store comparison without a signer: say in plain words that there is no signed receipt.
        if (isset($r['osservati']) && !isset($r['ricevuta'])) { echo '<p>'.esc_html(self::senzaSodio()).'</p>'; }
        if (isset($r['ricevuta'])) {
            echo '<p>'.esc_html((string)(self::label($r['ricevuta']['state']))).'</p>';
            echo '<p>'.esc_html((string)(__('Reasons:','kat3x-catalog-guard'))).' '.esc_html((string)(implode(', ',$r['ricevuta']['state_reasons']))).'</p>';
            echo '<p>'.esc_html((string)(__('Both readings use the same database; their independence concerns the layers above it.','kat3x-catalog-guard'))).'</p>';
            foreach ($r['letture'] as $o) { echo '<p>'.esc_html((string)($o['source'])).': '.esc_html((string)($o['pages_read'])).'/'.esc_html((string)($o['pages_expected'])).' â€” '.esc_html((string)($o['records_unique'])).' â€” '.esc_html((string)($o['complete']?__('Complete','kat3x-catalog-guard'):__('Incomplete','kat3x-catalog-guard'))).'</p>'; }
            echo '<p>'.esc_html((string)(__('Products without SKU (not compared):','kat3x-catalog-guard'))).' '.esc_html((string)($r['senza_sku'])).'</p>';
        }
        echo '<p>'.esc_html((string)(__('Fields not compared:','kat3x-catalog-guard'))).' '.esc_html((string)(implode(', ',array_map([self::class,'label'],$r['campi_non_confrontati'])))).'</p>';
        foreach ($r['note'] as $note) { echo '<p>'.esc_html((string)(self::label($note))).'</p>'; }
        echo '<h3>'.esc_html((string)(__('Totals reconciliation','kat3x-catalog-guard'))).'</h3>';
        foreach ($r['quadratura'] as $metric=>$q) {
            if (($q['stato']??'')==='non_calcolabile') { echo '<p>'.esc_html((string)(self::label($metric))).': '.esc_html((string)(__('Not calculable; missing evidence:','kat3x-catalog-guard'))).' '.esc_html((string)(implode(', ',array_map([self::class,'label'],$q['campi_mancanti'])))).'</p>';continue; }
            echo '<h4>'.esc_html((string)(self::label($metric))).'</h4><table class="widefat striped"><tbody>';
            foreach ([__('Total A','kat3x-catalog-guard')=>$q['totale_a'],__('Total B','kat3x-catalog-guard')=>$q['totale_b'],__('Difference A minus B','kat3x-catalog-guard')=>$q['differenza']] as $label=>$n) { echo '<tr><th>'.esc_html((string)($label)).'</th><td>'.esc_html((string)($n)).'</td></tr>'; }
            foreach (['abbinate','solo_in_a','solo_in_b','chiavi_duplicate','non_confrontabili'] as $bucket) { echo '<tr><th>'.esc_html((string)(self::label($bucket))).'</th><td>'.esc_html((string)($q['per_voce'][$bucket]??0)).'</td></tr>'; }
            echo '</tbody></table><p>'.esc_html((string)(__('The entire difference is explained by these categories.','kat3x-catalog-guard'))).'</p>';
        }
        echo '<h3>'.esc_html((string)(__('Exceptions','kat3x-catalog-guard'))).'</h3><p><label>'.esc_html((string)(__('Filter by type','kat3x-catalog-guard'))).' <select id="kat3x-cg-filter"><option value="">'.esc_html((string)(__('All types','kat3x-catalog-guard'))).'</option>';
        foreach (array_keys($r['conteggi']) as $kind) { echo '<option value="'.esc_attr($kind).'">'.esc_html((string)(self::label($kind))).'</option>'; }echo '</select></label></p>';
        echo '<table id="kat3x-cg-exceptions" class="widefat striped"><thead><tr>';
        foreach ([__('Type','kat3x-catalog-guard'),__('Key','kat3x-catalog-guard'),__('Field','kat3x-catalog-guard'),__('Row A','kat3x-catalog-guard'),__('Row B','kat3x-catalog-guard'),__('Value A','kat3x-catalog-guard'),__('Value B','kat3x-catalog-guard'),__('Difference class','kat3x-catalog-guard')] as $label) { echo '<th>'.esc_html((string)($label)).'</th>'; }echo '</tr></thead><tbody>';
        foreach ($r['eccezioni'] as $e) {
            echo '<tr data-kind="'.esc_attr($e['tipo']).'">';
            foreach ([self::label($e['tipo']),$e['chiave'],self::label($e['campo']??''),implode(', ',$e['righe_a']),implode(', ',$e['righe_b']),$e['a']??$e['valore_a']??'', $e['b']??$e['valore_b']??'',self::label($e['classe_differenza']??'')] as $v) { echo '<td style="white-space:pre-wrap">'.esc_html((string)($v)).'</td>'; }echo '</tr>';
        }
        echo '</tbody></table>';
        self::form('mapping');self::button(__('Change column mapping','kat3x-catalog-guard'));
        echo '<h2>'.esc_html((string)(__('4. Download','kat3x-catalog-guard'))).'</h2>';
        $downloads=['exceptions'=>__('Download exceptions CSV','kat3x-catalog-guard'),'report'=>__('Download local report JSON (unsigned)','kat3x-catalog-guard')];
        if (isset($r['ricevuta'])) { $downloads['receipt']=__('Download signed receipt JSON (names omitted)','kat3x-catalog-guard'); }
        foreach ($downloads as $which=>$label) { self::form('download');echo '<input type="hidden" name="which" value="'.esc_attr($which).'">';self::button($label); }
    }
}
