<?php
// Router for PHP's built-in server so WordPress pretty permalinks work.
$root = $_SERVER['DOCUMENT_ROOT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path !== '/' && file_exists($root . $path)) {
    if (is_dir($root . $path) && file_exists($root . rtrim($path, '/') . '/index.php')) {
        // Add the trailing slash, so relative links like "plugins.php" stay inside the folder.
        if (substr($path, -1) !== '/') {
            $query = $_SERVER['QUERY_STRING'] ?? '';
            header('Location: ' . $path . '/' . ($query !== '' ? '?' . $query : ''), true, 301);
            return true;
        }
        $_SERVER['SCRIPT_NAME'] = rtrim($path, '/') . '/index.php';
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        require $root . rtrim($path, '/') . '/index.php';
        return true;
    }
    return false; // Serve the file as-is.
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
