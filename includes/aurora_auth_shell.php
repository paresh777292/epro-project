<?php
/**
 * Shared Aurora Auth Scene Chrome & Helpers for E-PRO Login and Sign Up pages.
 */

require_once __DIR__ . '/helpers.php';

if (!function_exists('epro_aurora_is_ajax')) {
    function epro_aurora_is_ajax() {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }
}

if (!function_exists('epro_aurora_send_json')) {
    function epro_aurora_send_json($ok, $payload = []) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_merge(['ok' => (bool)$ok], $payload));
        exit();
    }
}

if (!function_exists('epro_render_aurora_auth_head')) {
    function epro_render_aurora_auth_head($page_title) {
        $css_url = htmlspecialchars(epro_asset_url('assets/css/aurora-auth.css'), ENT_QUOTES, 'UTF-8');
        $safe_title = htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safe_title}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{$css_url}">
</head>
HTML;
    }
}

if (!function_exists('epro_render_aurora_scene_chrome')) {
    function epro_render_aurora_scene_chrome($back_href = '../index.php') {
        $safe_back = htmlspecialchars($back_href, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<canvas id="auroraCanvas" aria-hidden="true"></canvas>
<canvas id="auroraFormationCanvas" aria-hidden="true"></canvas>
<div id="vig" aria-hidden="true"></div>
<canvas id="fx-burst" aria-hidden="true"></canvas>

<a href="{$safe_back}" class="aurora-back-pill" aria-label="Back to E-PRO Store">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5"></path>
        <path d="M12 19l-7-7 7-7"></path>
    </svg>
    <span>E-PRO</span>
</a>

<button type="button" id="auroraAudioToggle" class="aurora-audio-btn" aria-label="Toggle ambient audio" aria-pressed="false" title="Enable ambient aurora audio">
    <svg class="icon-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M11 5L6 9H2v6h4l5 4V5z"></path>
        <line x1="23" y1="9" x2="17" y2="15"></line>
        <line x1="17" y1="9" x2="23" y2="15"></line>
    </svg>
    <svg class="icon-unmuted" style="display:none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M11 5L6 9H2v6h4l5 4V5z"></path>
        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path>
        <path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path>
    </svg>
</button>
HTML;
    }
}

if (!function_exists('epro_render_aurora_brand_badge')) {
    function epro_render_aurora_brand_badge() {
        echo <<<HTML
<div id="auroraBrandBadge" class="aurora-brand-badge" title="E-PRO Aurora" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="url(#eproPulseGrad)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <defs>
            <linearGradient id="eproPulseGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#5ef2c8" />
                <stop offset="100%" stop-color="#839eff" />
            </linearGradient>
        </defs>
        <path d="M4 16l4.5-8L14 15l6-9"></path>
    </svg>
</div>
HTML;
    }
}

if (!function_exists('epro_render_aurora_password_toggle')) {
    function epro_render_aurora_password_toggle($target_id) {
        $safe_target = htmlspecialchars($target_id, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<button type="button" class="aurora-eye-btn" data-target="{$safe_target}" aria-label="Toggle password visibility" aria-pressed="false">
    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
        <circle cx="12" cy="12" r="3"></circle>
    </svg>
    <svg class="eye-off" style="display:none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-7 0-11-7-11-7a18.45 18.45 0 0 1 5.06-5.94"></path>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19"></path>
        <line x1="1" y1="1" x2="23" y2="23"></line>
    </svg>
</button>
HTML;
    }
}

if (!function_exists('epro_aurora_init_session')) {
    function epro_aurora_init_session($mode, $timeout = 30) {
        $_SESSION['aurora_auth_session'] = [
            'mode' => (string)$mode,
            'started_at' => time(),
            'timeout' => intval($timeout)
        ];
        return $_SESSION['aurora_auth_session'];
    }
}

if (!function_exists('epro_aurora_session_is_expired')) {
    function epro_aurora_session_is_expired($mode, $timeout = 30) {
        $sess = $_SESSION['aurora_auth_session'] ?? null;
        if (!$sess || ($sess['mode'] ?? '') !== (string)$mode) {
            return false;
        }
        $started = intval($sess['started_at'] ?? 0);
        return $started > 0 && (time() - $started) >= intval($timeout);
    }
}

if (!function_exists('epro_render_aurora_session_note')) {
    function epro_render_aurora_session_note($timeout = 30) {
        $t = intval($timeout);
        echo <<<HTML
<div id="auroraSessionNote" class="aurora-session-note" aria-live="polite">
    <span class="aurora-session-dot" aria-hidden="true"></span>
    <span id="auroraSessionText">Session auto-refresh in <strong>{$t}s</strong> if no password is entered</span>
</div>
HTML;
    }
}

if (!function_exists('epro_render_aurora_auth_scripts')) {
    function epro_render_aurora_auth_scripts() {
        $js_url = htmlspecialchars(epro_asset_url('assets/js/aurora-auth.js'), ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="{$js_url}" defer></script>
HTML;
    }
}
