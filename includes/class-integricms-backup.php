<?php
class IntegriCMS_Backup {
    public static function create_backup() {
        $timestamp = date('Y-m-d_H-i-s');
        $backup_dir = WP_CONTENT_DIR . "/integri-backups/backup_$timestamp";

        if (!wp_mkdir_p($backup_dir)) {
            return false;
        }

        $files_to_backup = [
            ABSPATH . 'wp-config.php',
            ABSPATH . '.htaccess',
            ABSPATH . 'wp-admin',
            ABSPATH . 'wp-includes',
            WP_CONTENT_DIR . '/themes',
        ];

        foreach ($files_to_backup as $file) {
            self::copy_recursive($file, $backup_dir . '/' . basename($file));
        }

        return $backup_dir;
    }

    private static function copy_recursive($src, $dst) {
        if (is_dir($src)) {
            wp_mkdir_p($dst);
            $files = scandir($src);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                self::copy_recursive("$src/$file", "$dst/$file");
            }
        } elseif (is_file($src)) {
            copy($src, $dst);
        }
    }
}