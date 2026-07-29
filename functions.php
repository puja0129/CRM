<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Global Path Prefix Calculation
if (!isset($path_prefix)) {
    $root_dir = realpath(__DIR__);
    $current_script_path = realpath($_SERVER['SCRIPT_FILENAME']);
    $relative_path = str_replace($root_dir, '', dirname($current_script_path));
    $level = substr_count(trim($relative_path, DIRECTORY_SEPARATOR), DIRECTORY_SEPARATOR);
    if (trim($relative_path, DIRECTORY_SEPARATOR) !== '') {
        $level++;
    }
    $path_prefix = str_repeat('../', $level);
}

function isLoggedIn()
{
    return isset($_SESSION['id']);
}

function requireLogin()
{
    global $path_prefix;
    if (!isLoggedIn()) {
        header('Location: ' . $path_prefix . 'index.php');
        exit();
    }
}

function getUserRole()
{
    return $_SESSION['role'] ?? null;
}

function sanitize($data)
{
    return htmlspecialchars(trim($data));
}

function setFlash($type, $msg, $detail = '')
{
    $_SESSION['flash'] = [
        'type' => $type,
        'msg' => $msg,
        'detail' => $detail
    ];
}

function getFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfInput() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}
?>