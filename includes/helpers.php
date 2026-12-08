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
