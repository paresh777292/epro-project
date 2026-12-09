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
        try {
            $col_res = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '" . mysqli_real_escape_string($conn, $column) . "'");
            if ($col_res && mysqli_num_rows($col_res) === 0) {
                mysqli_query($conn, "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        } catch (\Throwable $e) {
            error_log("E-PRO column sync warning ({$table}.{$column}): " . $e->getMessage());
        }
    }
}

if (!function_exists('epro_ensure_table')) {
    /**
     * Create a table if missing; if FK constraints fail on legacy column types, retry without FKs.
     */
    function epro_ensure_table($conn, $sql_with_fk) {
        try {
            mysqli_query($conn, $sql_with_fk);
        } catch (\Throwable $e) {
            $stripped = preg_replace('/,\s*CONSTRAINT\s+[^\r\n,]+(?:REFERENCES[^\r\n,]+)?/i', '', $sql_with_fk);
            if ($stripped && $stripped !== $sql_with_fk) {
                mysqli_query($conn, $stripped);
            } else {
                throw $e;
            }
        }
    }
}

if (!function_exists('epro_bootstrap_database')) {
    /**
     * Auto-apply missing core tables, columns, OTP schema, and section catalog seed once per database
     * so cloud deployments (e.g. Render + Aiven MySQL) work even on a fresh or rebuilt database.
     */
    function epro_bootstrap_database($conn) {
        static $bootstrapped = false;
        if ($bootstrapped || !$conn) {
            return;
        }
        $bootstrapped = true;

        $migration_key = 'full_schema_sync_2026_12_v3';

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

            $tables = [
                'users' => "CREATE TABLE IF NOT EXISTS users (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    name VARCHAR(100) NOT NULL,
                    email VARCHAR(100) NOT NULL,
                    phone VARCHAR(15) DEFAULT NULL,
                    is_verified TINYINT(1) NOT NULL DEFAULT 0,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uniq_users_email (email)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'admin' => "CREATE TABLE IF NOT EXISTS admin (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    username VARCHAR(50) NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'products' => "CREATE TABLE IF NOT EXISTS products (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    name VARCHAR(150) NOT NULL,
                    price DECIMAL(10,2) NOT NULL,
                    mrp DECIMAL(10,2) DEFAULT NULL,
                    image VARCHAR(255) DEFAULT NULL,
                    category VARCHAR(50) DEFAULT 'General',
                    is_special INT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'feedback' => "CREATE TABLE IF NOT EXISTS feedback (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    user_name VARCHAR(100) DEFAULT NULL,
                    message TEXT DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'cart' => "CREATE TABLE IF NOT EXISTS cart (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    user_id INT(11) DEFAULT NULL,
                    product_id INT(11) DEFAULT NULL,
                    quantity INT(11) DEFAULT 1,
                    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY user_id (user_id),
                    KEY product_id (product_id),
                    CONSTRAINT cart_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                    CONSTRAINT cart_ibfk_2 FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'orders' => "CREATE TABLE IF NOT EXISTS orders (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    user_id INT(11) DEFAULT NULL,
                    total_amount DECIMAL(10,2) DEFAULT NULL,
                    subtotal DECIMAL(10,2) DEFAULT 0,
                    payment_status VARCHAR(50) DEFAULT 'Pending',
                    coupon_code VARCHAR(50) DEFAULT NULL,
                    discount_amount DECIMAL(10,2) DEFAULT 0,
                    tax_amount DECIMAL(10,2) DEFAULT 0,
                    utr_number VARCHAR(50) DEFAULT NULL,
                    payment_method VARCHAR(50) DEFAULT 'UPI',
                    order_status VARCHAR(50) DEFAULT 'pending',
                    delivery_address TEXT DEFAULT NULL,
                    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY user_id (user_id),
                    CONSTRAINT orders_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'order_items' => "CREATE TABLE IF NOT EXISTS order_items (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    order_id INT(11) NOT NULL,
                    product_id INT(11) NOT NULL,
                    product_name VARCHAR(150) NOT NULL,
                    product_price DECIMAL(10,2) NOT NULL,
                    quantity INT(11) NOT NULL,
                    subtotal DECIMAL(10,2) NOT NULL,
                    PRIMARY KEY (id),
                    KEY order_id (order_id),
                    KEY product_id (product_id),
                    CONSTRAINT order_items_ibfk_1 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
                    CONSTRAINT order_items_ibfk_2 FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'product_reactions' => "CREATE TABLE IF NOT EXISTS product_reactions (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    product_id INT(11) NOT NULL,
                    user_id INT(11) DEFAULT NULL,
                    user_ip VARCHAR(45) DEFAULT NULL,
                    reaction_type ENUM('like', 'wishlist') DEFAULT 'wishlist',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY unique_reaction (product_id, user_id, user_ip),
                    KEY product_id (product_id),
                    KEY user_id (user_id),
                    CONSTRAINT reactions_ibfk_1 FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
                    CONSTRAINT reactions_ibfk_2 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'product_reviews' => "CREATE TABLE IF NOT EXISTS product_reviews (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    product_id INT(11) NOT NULL,
                    user_name VARCHAR(100) NOT NULL,
                    email VARCHAR(100) DEFAULT NULL,
                    rating INT(1) NOT NULL,
                    review_text TEXT DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY product_id (product_id),
                    CONSTRAINT reviews_ibfk_1 FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'coupons' => "CREATE TABLE IF NOT EXISTS coupons (
                    id INT(11) NOT NULL AUTO_INCREMENT,
                    code VARCHAR(50) NOT NULL,
                    discount_type ENUM('percent', 'fixed') NOT NULL,
                    discount_value DECIMAL(10,2) NOT NULL,
                    min_order DECIMAL(10,2) DEFAULT 0,
                    max_discount DECIMAL(10,2) DEFAULT NULL,
                    usage_limit INT(11) DEFAULT NULL,
                    usage_count INT(11) DEFAULT 0,
                    expiry_date DATETIME NOT NULL,
                    status ENUM('active', 'inactive') DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY code_unique (code),
                    INDEX status_idx (status),
                    INDEX expiry_idx (expiry_date)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                'email_otps' => "CREATE TABLE IF NOT EXISTS email_otps (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            ];

            foreach ($tables as $ddl) {
                epro_ensure_table($conn, $ddl);
            }

            $column_map = [
                'users' => [
                    'name' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'email' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'phone' => 'VARCHAR(15) DEFAULT NULL',
                    'is_verified' => 'TINYINT(1) NOT NULL DEFAULT 0',
                    'password' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'admin' => [
                    'username' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'password' => "VARCHAR(255) NOT NULL DEFAULT ''",
                ],
                'products' => [
                    'name' => "VARCHAR(150) NOT NULL DEFAULT ''",
                    'price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'mrp' => 'DECIMAL(10,2) DEFAULT NULL',
                    'image' => 'VARCHAR(255) DEFAULT NULL',
                    'category' => "VARCHAR(50) DEFAULT 'General'",
                    'is_special' => 'INT(1) DEFAULT 0',
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'cart' => [
                    'user_id' => 'INT(11) DEFAULT NULL',
                    'product_id' => 'INT(11) DEFAULT NULL',
                    'quantity' => 'INT(11) DEFAULT 1',
                    'added_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'feedback' => [
                    'user_name' => 'VARCHAR(100) DEFAULT NULL',
                    'message' => 'TEXT DEFAULT NULL',
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'orders' => [
                    'user_id' => 'INT(11) DEFAULT NULL',
                    'total_amount' => 'DECIMAL(10,2) DEFAULT NULL',
                    'subtotal' => 'DECIMAL(10,2) DEFAULT 0',
                    'payment_status' => "VARCHAR(50) DEFAULT 'Pending'",
                    'coupon_code' => 'VARCHAR(50) DEFAULT NULL',
                    'discount_amount' => 'DECIMAL(10,2) DEFAULT 0',
                    'tax_amount' => 'DECIMAL(10,2) DEFAULT 0',
                    'utr_number' => 'VARCHAR(50) DEFAULT NULL',
                    'payment_method' => "VARCHAR(50) DEFAULT 'UPI'",
                    'order_status' => "VARCHAR(50) DEFAULT 'pending'",
                    'delivery_address' => 'TEXT DEFAULT NULL',
                    'order_date' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'order_items' => [
                    'order_id' => 'INT(11) NOT NULL DEFAULT 0',
                    'product_id' => 'INT(11) NOT NULL DEFAULT 0',
                    'product_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
                    'product_price' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'quantity' => 'INT(11) NOT NULL DEFAULT 1',
                    'subtotal' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                ],
                'product_reactions' => [
                    'product_id' => 'INT(11) NOT NULL DEFAULT 0',
                    'user_id' => 'INT(11) DEFAULT NULL',
                    'user_ip' => 'VARCHAR(45) DEFAULT NULL',
                    'reaction_type' => "ENUM('like', 'wishlist') DEFAULT 'wishlist'",
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'product_reviews' => [
                    'product_id' => 'INT(11) NOT NULL DEFAULT 0',
                    'user_name' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'email' => 'VARCHAR(100) DEFAULT NULL',
                    'rating' => 'INT(1) NOT NULL DEFAULT 5',
                    'review_text' => 'TEXT DEFAULT NULL',
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'coupons' => [
                    'code' => "VARCHAR(50) NOT NULL DEFAULT ''",
                    'discount_type' => "ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent'",
                    'discount_value' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
                    'min_order' => 'DECIMAL(10,2) DEFAULT 0',
                    'max_discount' => 'DECIMAL(10,2) DEFAULT NULL',
                    'usage_limit' => 'INT(11) DEFAULT NULL',
                    'usage_count' => 'INT(11) DEFAULT 0',
                    'expiry_date' => "DATETIME NOT NULL DEFAULT '2030-12-31 23:59:59'",
                    'status' => "ENUM('active', 'inactive') DEFAULT 'active'",
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
                'email_otps' => [
                    'email' => "VARCHAR(100) NOT NULL DEFAULT ''",
                    'otp_hash' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'purpose' => "ENUM('signup', 'login') NOT NULL DEFAULT 'login'",
                    'attempts' => 'INT(11) DEFAULT 0',
                    'is_used' => 'TINYINT(1) DEFAULT 0',
                    'expires_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
                    'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                ],
            ];

            foreach ($column_map as $tbl => $cols) {
                foreach ($cols as $col => $def) {
                    epro_ensure_column($conn, $tbl, $col, $def);
                }
            }

            $adm_res = mysqli_query($conn, "SELECT 1 FROM admin LIMIT 1");
            if ($adm_res && mysqli_num_rows($adm_res) === 0) {
                $default_admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
                $adm_stmt = $conn->prepare("INSERT INTO admin (username, password) VALUES ('admin', ?)");
                if ($adm_stmt) {
                    $adm_stmt->bind_param('s', $default_admin_hash);
                    $adm_stmt->execute();
                    $adm_stmt->close();
                }
            }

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

            $all_ready = true;
            foreach (array_keys($tables) as $tbl_name) {
                $t_chk = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $tbl_name) . "'");
                if (!$t_chk || mysqli_num_rows($t_chk) === 0) {
                    $all_ready = false;
                    break;
                }
            }

            if ($all_ready) {
                mysqli_query($conn, "INSERT IGNORE INTO epro_migrations (migration_key) VALUES ('{$migration_key}')");
            }
        } catch (\Throwable $e) {
            error_log('E-PRO DB bootstrap warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('epro_asset_url')) {
    /**
     * Resolve a cache-busted asset URL (?v=filemtime) so browser caches never serve stale CSS/JS after deploys.
     */
    function epro_asset_url($rel_path) {
        $clean = ltrim(str_replace('\\', '/', $rel_path), '/');
        $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $ver = is_file($full) ? filemtime($full) : time();
        return epro_base_url() . '/' . $clean . '?v=' . $ver;
    }
}
