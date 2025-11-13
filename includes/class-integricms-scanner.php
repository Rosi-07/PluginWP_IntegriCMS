<?php
if (!defined('ABSPATH')) exit;

class IntegriCMS_Scanner {

    // Scan a directory and return file hashes
    public static function scan_directory($directory) {
        $results = [];

        if (!is_dir($directory)) {
            error_log("IntegriCMS: directory not found -> $directory");
            return $results;
        }

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $directory,
                    FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS
                ),
                RecursiveIteratorIterator::SELF_FIRST
            );
        } catch (Exception $e) {
            error_log("IntegriCMS: Error creating iterator -> " . $e->getMessage());
            return $results;
        }

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;

            $path = $file->getPathname();

            // Exclude unnecessary folders or file types
            if (preg_match('/(cache|backup|log|\.zip|\.tar|\.gz|node_modules|vendor|uploads|integri-backups|\.git)/i', $path)) {
                continue;
            }

            if (!is_readable($path)) {
                error_log("IntegriCMS: No read permission for -> $path");
                continue;
            }

            $hash = @hash_file('sha256', $path);
            if (!$hash) continue;

            $relative_path = str_replace(ABSPATH, '', $path);
            $results[$relative_path] = $hash;

            // Brief pause to avoid overload
            usleep(3000);
        }

        error_log("IntegriCMS: Scan completed. Files found: " . count($results));
        return $results;
    }

    // Initial scan
    public static function initial_scan() {
        $dirs = [ABSPATH];
        $all_hashes = [];

        foreach ($dirs as $dir) {
            $all_hashes += self::scan_directory($dir);
        }

        if (!empty($all_hashes)) {
            IntegriCMS_DB::save_initial_hashes($all_hashes);
            IntegriCMS_DB::log_event('OK', 'Initial scan completed. ' . count($all_hashes) . ' files recorded.');
        } else {
            IntegriCMS_DB::log_event('ERROR', 'Initial scan failed — no files recorded.');
        }
    }

    // Compare to base
    public static function compare_to_base() {
        $dirs = [ABSPATH];
        $base_hashes = IntegriCMS_DB::get_base_hashes();
        $changes = [];

        foreach ($dirs as $dir) {
            $new_hashes = self::scan_directory($dir);

            foreach ($new_hashes as $path => $hash) {
                if (!isset($base_hashes[$path])) {
                    $changes[] = $path . ' (NEW)';
                    IntegriCMS_DB::update_current_hash($path, $hash, 'NEW');
                } elseif ($base_hashes[$path] !== $hash) {
                    $changes[] = $path . ' (MODIFIED)';
                    IntegriCMS_DB::update_current_hash($path, $hash, 'MODIFIED');
                } else {
                    IntegriCMS_DB::update_current_hash($path, $hash, 'OK');
                }
            }

            foreach ($base_hashes as $path => $old_hash) {
                if (!isset($new_hashes[$path])) {
                    $changes[] = $path . ' (DELETED)';
                    IntegriCMS_DB::update_current_hash($path, null, 'DELETED');
                }
            }
        }

        error_log("IntegriCMS: Comparison finished. Changes found: " . count($changes));
        return $changes;
    }
}
