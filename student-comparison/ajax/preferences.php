<?php
/**
 * ajax/preferences.php
 * Switch UI language or theme (dark/light) for the current session.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
csrf_require();

$action = $_POST['action'] ?? '';

if ($action === 'set_language') {
    $lang = $_POST['language'] ?? 'en';
    Language::load($lang);
    json_response(['success' => true, 'language' => Language::current()]);
}

if ($action === 'set_theme') {
    $theme = ($_POST['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
    $_SESSION['theme'] = $theme;
    json_response(['success' => true, 'theme' => $theme]);
}

json_response(['success' => false, 'message' => 'Unknown action.'], 400);
