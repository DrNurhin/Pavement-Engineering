<?php
// ============================================
// Session Helper — Pavement Engineering Dashboard
// ============================================

define('SESSION_TIMEOUT', 1800); // 30 minit

/**
 * Semak session sah, role, dan timeout.
 * Redirect ke login jika gagal.
 */
function requireLogin($role = null) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . _loginPath());
        exit;
    }

    // Semak timeout — 30 minit idle
    if (isset($_SESSION['last_active'])) {
        if ((time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . _loginPath() . '?timeout=1');
            exit;
        }
    }
    $_SESSION['last_active'] = time();

    // Semak role jika dinyatakan
    if ($role !== null && $_SESSION['role'] !== $role) {
        header('Location: ' . _loginPath());
        exit;
    }
}

/**
 * Pulangkan path relatif ke index.php bergantung pada kedalaman folder.
 */
function _loginPath() {
    // Tentukan berapa banyak ../ perlu berdasarkan REQUEST_URI
    $uri   = $_SERVER['REQUEST_URI'] ?? '/';
    $depth = substr_count(trim(parse_url($uri, PHP_URL_PATH), '/'), '/');
    return str_repeat('../', $depth) . 'index.php';
}

/**
 * Jana CSRF token baharu atau kembalikan yang sedia ada.
 */
function generateCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Sahkan CSRF token dari request.
 * Pulangkan false jika tidak sah.
 */
function verifyCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
