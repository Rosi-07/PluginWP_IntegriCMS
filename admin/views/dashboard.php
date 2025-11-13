<body>
<div class="header">
    <div class="team-name">Codesisters</div>
    <h1 class="title">🛡️ IntegriCMS</h1>
    <p class="subtitle">File Integrity Monitor for Content Management Systems</p>
</div>

<div class="content">
    <div class="section">
        <h2 class="section-title">About IntegriCMS</h2>
        <p class="description">
            IntegriCMS is an open-source tool designed to protect file integrity in Content Management Systems such as WordPress. Its main purpose is to detect unauthorized modifications in system files and templates that could compromise website security.
        </p>
    </div>

    <div class="section">
        <h2 class="section-title">Integrity Scan</h2>
        <div class="scan-section">
            <p class="scan-description">
                This feature checks if your WordPress files have been modified, replaced, or corrupted. Click the button below to run a complete integrity scan.
            </p>

            <form method="post">
                <?php wp_nonce_field('integricms_scan_action', 'integricms_scan_nonce'); ?>
                <?php submit_button('🔍 Run Integrity Scan Now', 'primary', 'submit', false, [
                    'class' => 'scan-btn',
                    'style' => 'margin-bottom:20px;'
                ]); ?>
            </form>

            <?php
            // === Escaneo de integridad ===
            if (
                $_SERVER['REQUEST_METHOD'] === 'POST'
                && isset($_POST['integricms_scan_nonce'])
                && wp_verify_nonce($_POST['integricms_scan_nonce'], 'integricms_scan_action')
            ) {
                $changes = IntegriCMS_Scanner::compare_to_base();

                if (empty($changes)) {
                    echo '<div class="results success">';
                    echo '<div class="results-title">✅ All files are safe</div>';
                    echo '<p>No unauthorized modifications detected. Your WordPress installation is secure.</p>';
                    echo '</div>';
                } else {
                    echo '<div class="results warning">';
                    echo '<div class="results-title">⚠️ Warning: Modified files detected</div>';
                    echo '<p>The following files have been modified since the last scan:</p>';
                    echo '<table class="results-table">';
                    echo '<thead><tr><th>File Path</th></tr></thead><tbody>';
                    foreach ($changes as $file) {
                        echo '<tr><td>' . esc_html($file) . '</td></tr>';
                    }
                    echo '</tbody></table>';
                    echo '</div>';
                }
            }
            ?>

            <!-- === create backup === -->
            <hr style="margin:30px 0;">
            <h3 style="margin-bottom:10px;">🗂️ Create Local Backup</h3>
            <p>Create a secure local backup of your main WordPress files. The backup will be saved inside <code>wp-content/integri-backups/</code>.</p>

            <form method="post" style="margin-top:10px;">
                <?php wp_nonce_field('integricms_backup_action', 'integricms_backup_nonce'); ?>
                <?php submit_button('🗂️ Create Backup Now', 'secondary', 'create_backup', false, [
                    'class' => 'backup-btn',
                    'style' => 'margin-bottom:20px;'
                ]); ?>
            </form>

            <?php
            // === Backup creation logic ===
            if (
                $_SERVER['REQUEST_METHOD'] === 'POST'
                && isset($_POST['integricms_backup_nonce'])
                && wp_verify_nonce($_POST['integricms_backup_nonce'], 'integricms_backup_action')
            ) {
                // Create the backup using the IntegriCMS_Backup class
                $backup_dir = IntegriCMS_Backup::create_backup();

                if ($backup_dir) {
                    // Show the path (relative for clarity)
                    $rel_path = str_replace(ABSPATH, '', $backup_dir);
                    echo '<div class="results success">';
                    echo '<div class="results-title">✅ Backup created successfully</div>';
                    echo '<p>Backup stored at: <code>' . esc_html($rel_path) . '</code></p>';
                    echo '</div>';
                } else {
                    echo '<div class="results warning">';
                    echo '<div class="results-title">⚠️ Backup failed</div>';
                    echo '<p>Unable to create backup directory or copy files. Check filesystem permissions.</p>';
                    echo '</div>';
                }
            }
            ?>

            <!-- === Restore local backup === -->
            <hr style="margin:30px 0;">
            <h3 style="margin-bottom:10px;">♻️ Restore Local Backup</h3>
            <p>Select a previous backup to restore your CMS files from local storage.</p>

            <form method="post" style="margin-top:10px;">
                <?php wp_nonce_field('integricms_restore_action', 'integricms_restore_nonce'); ?>

                <select name="backup_folder" required style="min-width:300px; margin-right:10px;">
                    <option value="">Select a backup...</option>
                    <?php
                    // We use the consistent path: wp-content/integri-backups/
                    $backup_dir = WP_CONTENT_DIR . '/integri-backups/';
                    if (is_dir($backup_dir)) {
                        // list only folders starting with 'backup_' (if that is the pattern)
                        $folders = array_filter(glob($backup_dir . 'backup_*'), 'is_dir');
                        if (!empty($folders)) {
                            // sort by descending date
                            usort($folders, function($a, $b) {
                                return filemtime($b) - filemtime($a);
                            });
                            foreach ($folders as $folder) {
                                $basename = basename($folder);
                                echo '<option value="' . esc_attr($basename) . '">' . esc_html($basename) . '</option>';
                            }
                        } else {
                            echo '<option disabled>No backups found</option>';
                        }
                    } else {
                        echo '<option disabled>No backups directory</option>';
                    }
                    ?>
                </select>

                <?php submit_button('♻️ Restore Selected Backup', 'secondary', 'restore_backup', false, [
                    'class' => 'restore-btn'
                ]); ?>
            </form>

            <?php
            // === Restore logic ===
            if (
                $_SERVER['REQUEST_METHOD'] === 'POST'
                && isset($_POST['integricms_restore_nonce'])
                && wp_verify_nonce($_POST['integricms_restore_nonce'], 'integricms_restore_action')
                && !empty($_POST['backup_folder'])
            ) {
                $selected_folder = sanitize_text_field($_POST['backup_folder']);
                // full path to the backup
                $backup_path = WP_CONTENT_DIR . '/integri-backups/' . $selected_folder;

                if (is_dir($backup_path)) {
                    // Optional: create a backup of the current state before restoring
                    // $pre_restore = IntegriCMS_Backup::create_backup();

                    $root_path = rtrim(ABSPATH, DIRECTORY_SEPARATOR);

                    $iterator = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($backup_path, RecursiveDirectoryIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::SELF_FIRST
                    );

                    foreach ($iterator as $item) {
                        $subPathName = $iterator->getSubPathName();
                        $dest_path = $root_path . DIRECTORY_SEPARATOR . $subPathName;

                        if ($item->isDir()) {
                            if (!file_exists($dest_path)) {
                                mkdir($dest_path, 0755, true);
                            }
                        } else {
                            // try to copy, if it fails, mark the error
                            if (!@copy($item->getPathname(), $dest_path)) {
                                $copy_error = true;
                            }
                        }
                    }

                    if (empty($copy_error)) {
                        echo '<div class="results success">';
                        echo '<div class="results-title">✅ Backup Restored Successfully</div>';
                        echo '<p>The selected backup has been restored to your WordPress installation.</p>';
                        echo '</div>';
                    } else {
                        echo '<div class="results warning">';
                        echo '<div class="results-title">⚠️ Restore completed with errors</div>';
                        echo '<p>Some files could not be copied. Check filesystem permissions and free space.</p>';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="results warning">';
                    echo '<div class="results-title">⚠️ Backup Not Found</div>';
                    echo '<p>The selected backup folder does not exist or is inaccessible.</p>';
                    echo '</div>';
                }
            }
            ?>

            <!-- Quick list of existing backups -->
            <?php
            $list_dir = WP_CONTENT_DIR . '/integri-backups/';
            if (is_dir($list_dir)) {
                $existing = array_filter(glob($list_dir . 'backup_*'), 'is_dir');
                if (!empty($existing)) {
                    echo '<h4 style="margin-top:20px;">Existing backups:</h4><ul style="padding-left:20px;">';
                    usort($existing, function($a,$b){ return filemtime($b)-filemtime($a); });
                    foreach ($existing as $f) {
                        echo '<li>' . esc_html(basename($f)) . ' — ' . date('Y-m-d H:i:s', filemtime($f)) . '</li>';
                    }
                    echo '</ul>';
                }
            }
            ?>

        </div>
    </div>

    <div class="section">
        <h2 class="section-title">Key Features</h2>
        <div class="features-grid">
            <div class="feature-card"><div class="feature-number">1</div><div class="feature-title">File Scanning</div><p class="feature-desc">Periodically analyzes CMS files and templates to ensure system integrity.</p></div>
            <div class="feature-card"><div class="feature-number">2</div><div class="feature-title">Cryptographic Hash Generation</div><p class="feature-desc">Generates a cryptographic hash for each file and stores it in the database.</p></div>
            <div class="feature-card"><div class="feature-number">3</div><div class="feature-title">Hash Comparison</div><p class="feature-desc">Compares current hashes with previously stored ones to detect modifications.</p></div>
            <div class="feature-card"><div class="feature-number">4</div><div class="feature-title">Modification Detection</div><p class="feature-desc">Identifies files that have been altered or manipulated after the initial scan.</p></div>
            <div class="feature-card"><div class="feature-number">5</div><div class="feature-title">Automatic Alerts</div><p class="feature-desc">Notifies the site administrator about any suspicious changes detected.</p></div>
            <div class="feature-card"><div class="feature-number">6</div><div class="feature-title">File Restoration</div><p class="feature-desc">Allows restoration of modified files to their original state.</p></div>
            <div class="feature-card"><div class="feature-number">7</div><div class="feature-title">Comprehensive Logging</div><p class="feature-desc">Records analysis results and actions taken via email or system alerts.</p></div>
        </div>
    </div>

    <div class="section">
        <h2 class="section-title">Downloads</h2>
        <div class="download-section">
            <p style="color: #4a5568; margin-bottom: 20px;">Access our repositories and documentation</p>
            <a href="#" class="download-btn">GitHub Repository</a>
            <a href="#" class="download-btn">Documentation</a>
        </div>
    </div>
</div>

<div class="credits">
    <h3 class="credits-title">Project Credits</h3>
    <div class="credits-content">
        <div class="credits-left">
            <div class="credits-label">Development Team</div>
            <div class="credits-value">
                Eylin Cabrera Lukes<br>
                Rosicela Cubero Flores<br>
                Glenda Moraga Gutiérrez
            </div>
        </div>
        <div class="credits-right">
            <div class="credits-label">Academic Information</div>
            <div class="credits-value">
                Advanced Topics in Databases<br>
                Manuel Espinoza Guerrero<br>
                Universidad Nacional de Costa Rica
            </div>
        </div>
        <div class="credits-bottom">
            <div class="credits-label">Version & Date</div>
            <div class="credits-value">Version 2.0 | November 7, 2025</div>
        </div>
    </div>
</div>
</body>
