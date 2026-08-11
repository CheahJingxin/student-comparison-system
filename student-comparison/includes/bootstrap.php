<?php
/**
 * bootstrap.php
 * Single entry point that loads configuration, all classes, and helper
 * functions. Every page/endpoint should require this file first.
 */

require_once __DIR__ . '/config.php';

spl_autoload_register(function ($class) {
    $path = BASE_PATH . '/classes/' . $class . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
});

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once BASE_PATH . '/classes/Language.php';

Language::load(Settings::get('default_language', DEFAULT_LANGUAGE));
