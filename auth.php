<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
function tb_is_logged_in(): bool { return !empty($_SESSION['tb_user_id']); }
function tb_require_login(): void {
    if (!tb_is_logged_in()) {
        $_SESSION['tb_after_login'] = 'store_cart.php';
        $_SESSION['tb_flash'] = 'Please log in first before placing your order.';
        header('Location: login.php'); exit;
    }
}
function tb_e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
