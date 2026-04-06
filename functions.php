<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn()
{
    return isset($_SESSION['id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: index.php');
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
?>