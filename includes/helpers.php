<?php
/**
 * Shared E-PRO URL and asset resolution helpers.
 */

if (!function_exists('epro_base_url')) {
    /**
     * Resolve the web base path (e.g. '/EPRO' on WAMP or '' at web root).
     */
    function epro_base_url() {
        if (defined('EPRO_BASE_URL')) {
            return EPRO_BASE_URL;
        }

        $app_root = realpath(__DIR__ . '/..');
        $doc_root = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $base_url = '';

        if ($app_root && $doc_root) {
            $app_norm = rtrim(str_replace('\\', '/', $app_root), '/');
            $doc_norm = rtrim(str_replace('\\', '/', $doc_root), '/');
            if (stripos($app_norm, $doc_norm) === 0) {
                $base_url = substr($app_norm, strlen($doc_norm));
                define('EPRO_BASE_URL', $base_url);
                return $base_url;
            }
        }

        // Fallback when project is mounted via an Apache Alias outside DOCUMENT_ROOT
        $script_file = !empty($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($app_root && $script_file && $script_name !== '') {
            $app_norm = rtrim(str_replace('\\', '/', $app_root), '/');
            $dir_norm = rtrim(str_replace('\\', '/', dirname($script_file)), '/');
            if (stripos($dir_norm, $app_norm) === 0) {
                $rel_dir = trim(substr($dir_norm, strlen($app_norm)), '/');
                $depth = ($rel_dir === '') ? 0 : count(explode('/', $rel_dir));
                $parts = explode('/', trim($script_name, '/'));
                $keep = count($parts) - ($depth + 1);
                if ($keep > 0) {
                    $base_url = '/' . implode('/', array_slice($parts, 0, $keep));
                }
            }
        }

        define('EPRO_BASE_URL', $base_url);
        return $base_url;
    }
}

if (!function_exists('epro_resolve_image')) {
    /**
     * Resolve a product image value across known E-PRO asset folders.
     *
     * @param string|null $img_file Image value stored in DB.
     * @param string $mode 'relative' (../assets/...), 'root' (assets/...), or 'url' (base_url/assets/...).
     */
    function epro_resolve_image($img_file, $mode = 'relative') {
        if (empty($img_file)) {
            return 'https://placehold.co/300x300/1e293b/38bdf8?text=No+Image';
        }

        $img_file = trim((string)$img_file);
        if (strpos($img_file, 'http://') === 0 || strpos($img_file, 'https://') === 0 || strpos($img_file, '//') === 0) {
            return $img_file;
        }

        $clean = ltrim(str_replace('\\', '/', $img_file), '/');
        $app_root = realpath(__DIR__ . '/..');

        $candidates = [
            'assets/images/' . $clean,
            'assets/images/products/' . $clean,
            'assets/images/product1/' . $clean,
            'assets/images/product2/' . $clean,
            'assets/images/product3/' . $clean,
            'assets/images/product4/' . $clean,
            'assets/images/clothing/' . $clean,
            'assets/images/fashion/' . $clean,
            $clean
        ];

        $matched = null;
        if ($app_root) {
            foreach ($candidates as $cand) {
                $full = $app_root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cand);
                if (is_file($full)) {
                    $matched = $cand;
                    break;
                }
            }
        }

        if ($matched === null) {
            $matched = (strpos($clean, 'assets/') === 0) ? $clean : 'assets/images/' . $clean;
        }

        if ($mode === 'url') {
            return epro_base_url() . '/' . $matched;
        }
        if ($mode === 'root') {
            return $matched;
        }
        return '../' . $matched;
    }
}

if (!function_exists('epro_verify_and_upgrade_password')) {
    /**
     * Verify a password against a stored hash (or legacy plaintext row and upgrade it to a hash).
     */
    function epro_verify_and_upgrade_password($conn, $table, $row_id, $plain_password, $stored_password) {
        if (!in_array($table, ['users', 'admin'], true)) {
            return false;
        }

        $stored_str = (string)$stored_password;
        $info = password_get_info($stored_str);

        if (!empty($info['algo'])) {
            return password_verify($plain_password, $stored_str);
        }

        if (!hash_equals($stored_str, (string)$plain_password)) {
            return false;
        }

        $new_hash = password_hash($plain_password, PASSWORD_DEFAULT);
        if ($new_hash && $conn) {
            $id_int = intval($row_id);
            $stmt = $conn->prepare("UPDATE `{$table}` SET password = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $new_hash, $id_int);
                $stmt->execute();
                $stmt->close();
            }
        }
        return true;
    }
}

if (!function_exists('epro_ensure_column')) {
    /**
     * Add a column to an existing table if missing (MySQL 8.0 & MariaDB safe).
     */
    function epro_ensure_column($conn, $table, $column, $definition) {
        $col_res = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '" . mysqli_real_escape_string($conn, $column) . "'");
        if ($col_res && mysqli_num_rows($col_res) === 0) {
            mysqli_query($conn, "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }
}

if (!function_exists('epro_bootstrap_database')) {
    /**
     * Auto-apply missing schema columns, OTP table, and section catalog seed once per database
     * so cloud deployments (e.g. Render + Aiven MySQL) stay in sync without manual SQL imports.
     */
    function epro_bootstrap_database($conn) {
        static $bootstrapped = false;
        if ($bootstrapped || !$conn) {
            return;
        }
        $bootstrapped = true;

        $migration_key = 'catalog_otp_2026_12_v1';

        try {
            mysqli_query($conn, "CREATE TABLE IF NOT EXISTS epro_migrations (
                migration_key VARCHAR(64) NOT NULL,
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (migration_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $chk = mysqli_query($conn, "SELECT 1 FROM epro_migrations WHERE migration_key = '{$migration_key}' LIMIT 1");
            if ($chk && mysqli_num_rows($chk) > 0) {
                return;
            }

            $u_tbl = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
            if ($u_tbl && mysqli_num_rows($u_tbl) > 0) {
                epro_ensure_column($conn, 'users', 'phone', 'VARCHAR(15) DEFAULT NULL');
                epro_ensure_column($conn, 'users', 'is_verified', 'TINYINT(1) NOT NULL DEFAULT 0');
            }

            mysqli_query($conn, "CREATE TABLE IF NOT EXISTS email_otps (
                id INT(11) NOT NULL AUTO_INCREMENT,
                email VARCHAR(100) NOT NULL,
                otp_hash VARCHAR(255) NOT NULL,
                purpose ENUM('signup', 'login') NOT NULL,
                attempts INT(11) DEFAULT 0,
                is_used TINYINT(1) DEFAULT 0,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_email_purpose (email, purpose)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $p_tbl = mysqli_query($conn, "SHOW TABLES LIKE 'products'");
            if ($p_tbl && mysqli_num_rows($p_tbl) > 0) {
                epro_ensure_column($conn, 'products', 'mrp', 'DECIMAL(10,2) DEFAULT NULL');
                epro_ensure_column($conn, 'products', 'category', "VARCHAR(50) DEFAULT 'General'");
                epro_ensure_column($conn, 'products', 'is_special', 'INT(1) DEFAULT 0');

                $seed_path = dirname(__DIR__) . '/database/seed_products.sql';
                if (is_file($seed_path)) {
                    $seed_sql = file_get_contents($seed_path);
                    if ($seed_sql && mysqli_multi_query($conn, $seed_sql)) {
                        do {
                            if ($r = mysqli_store_result($conn)) {
                                mysqli_free_result($r);
                            }
                        } while (mysqli_more_results($conn) && mysqli_next_result($conn));
                    }
                }
            }

            mysqli_query($conn, "INSERT IGNORE INTO epro_migrations (migration_key) VALUES ('{$migration_key}')");
        } catch (\Throwable $e) {
            error_log('E-PRO DB bootstrap warning: ' . $e->getMessage());
        }
    }
}
