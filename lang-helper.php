<?php
/**
 * lang-helper.php
 * Language loader - JSON se translations load karta hai
 */

define('SUPPORTED_LANGS', ['en', 'hi', 'od']);
define('DEFAULT_LANG', 'en');

// ✅ Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set language from GET param and save to session
if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LANGS)) {
    $_SESSION['lang'] = $_GET['lang'];
}

// Default English
$current_lang = $_SESSION['lang'] ?? DEFAULT_LANG;

// Load JSON file
$lang_file = __DIR__ . "/lang/{$current_lang}.json";
if (!file_exists($lang_file)) {
    $lang_file = __DIR__ . "/lang/en.json";
}
$GLOBALS['lang'] = json_decode(file_get_contents($lang_file), true) ?? [];

// t() - Translation function
function t(string $key): string {
    return $GLOBALS['lang'][$key] ?? $key;
}

// lang_switcher() - Floating switcher with CSS
function lang_switcher(): void {
    $current = $_SESSION['lang'] ?? DEFAULT_LANG;
    $langs = [
        'en' => ['label' => 'EN',  'title' => 'English'],
        'hi' => ['label' => 'हि', 'title' => 'Hindi'],
        'od' => ['label' => 'ଓ',  'title' => 'Odia'],
    ];
    echo '
    <style>
    
                .floating-lang-switcher {
            position: fixed;
            top: 88px; right: 15px;
            display: flex; gap: 6px;
            z-index: 9999;
            background: rgba(0,0,0,0.5);
            padding: 6px 10px;
            border-radius: 20px;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .floating-lang-switcher a {
            padding: 4px 10px;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            font-size: 13px; font-weight: 600;
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.2s ease;
        }
        .floating-lang-switcher a:hover,
        .floating-lang-switcher a.active {
            background: rgba(255,255,255,0.3);
            border-color: white;
        }
        @media (max-width: 768px) {
            .floating-lang-switcher { top: 70px; right: 10px; }
        }
    </style>';

    echo '<div class="floating-lang-switcher">';
    foreach ($langs as $code => $info) {
        $active = ($code === $current) ? 'active' : '';
        // ✅ FIX: Single quotes ke andar variables — no quote mixing!
        $title = $info['title'];
        $label = $info['label'];
        echo "<a href='?lang=$code' class='$active' title='$title'>$label</a>";
    }
    echo '</div>';
}
?>
