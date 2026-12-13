<?php
declare(strict_types=1);
namespace Kat3x\CatalogGuard\Admin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Temporanei
{
    private static function filesystem(): \WP_Filesystem_Direct
    {
        if (!class_exists('WP_Filesystem_Direct',false)) {
            require_once ABSPATH.'wp-admin/includes/class-wp-filesystem-base.php';
            require_once ABSPATH.'wp-admin/includes/class-wp-filesystem-direct.php';
        }
        return new \WP_Filesystem_Direct(null);
    }

    public static function cartella(): string
    {
        $upload = wp_upload_dir();
        if (!empty($upload['error'])) { throw new \RuntimeException('upload_directory_unavailable'); }
        $dir = $upload['basedir'] . '/kat3x-catalog-guard';
        if (!wp_mkdir_p($dir)) { throw new \RuntimeException('upload_directory_unavailable'); }
        foreach (['index.php'=>"<?php http_response_code(403); exit;\n", '.htaccess'=>"Require all denied\nDeny from all\n"] as $name=>$bytes) {
            if (!is_file($dir.'/'.$name) && !self::filesystem()->put_contents($dir.'/'.$name,$bytes,0644)) { throw new \RuntimeException('upload_directory_unavailable'); }
        }
        return $dir;
    }

    public static function salva(string $bytes): string
    {
        if (strlen($bytes)>\Kat3x\CatalogGuard\Csv::MAX_BYTES) { throw new \InvalidArgumentException('file_too_large'); }
        $name = bin2hex(random_bytes(16)); $path = self::cartella().'/'.$name;
        $fs = self::filesystem();
        if ($fs->exists($path) || !$fs->put_contents($path,$bytes,0600)) { throw new \RuntimeException('temporary_unavailable'); }
        return $name;
    }

    public static function leggi(string $name): string
    {
        if (preg_match('/^[0-9a-f]{32}$/D',$name)!==1) { throw new \InvalidArgumentException('temporary_invalid'); }
        $path=self::cartella().'/'.$name;
        if (!is_file($path) || is_link($path) || filemtime($path)<time()-3600) { throw new \RuntimeException('session_expired'); }
        $bytes=file_get_contents($path,false,null,0,\Kat3x\CatalogGuard\Csv::MAX_BYTES+1);
        if (!is_string($bytes)) { throw new \RuntimeException('temporary_unavailable'); }
        if (strlen($bytes)>\Kat3x\CatalogGuard\Csv::MAX_BYTES) { throw new \InvalidArgumentException('file_too_large'); }
        return $bytes;
    }

    public static function togli(array $state): void
    {
        foreach ($state['files']??[] as $name) {
            if (is_string($name) && preg_match('/^[0-9a-f]{32}$/D',$name)===1) { $p=self::cartella().'/'.$name; if (is_file($p)&&!is_link($p)) { wp_delete_file($p); } }
        }
    }

    public static function pulisci(bool $all=false): void
    {
        foreach (glob(self::cartella().'/*')?:[] as $path) {
            if (preg_match('/^[0-9a-f]{32}$/D',basename($path))===1 && is_file($path) && !is_link($path) && ($all||filemtime($path)<time()-3600)) { wp_delete_file($path); }
        }
    }
}
