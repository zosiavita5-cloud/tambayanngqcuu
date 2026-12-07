<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function tb_is_logged_in(): bool {
    return !empty($_SESSION['tb_user_id']);
}

function tb_require_login(): void {
    if (!tb_is_logged_in()) {
        $_SESSION['tb_after_login'] = 'store_cart.php';
        $_SESSION['tb_flash'] = 'Please log in first before placing your order.';
        header('Location: login.php');
        exit;
    }
}

function tb_is_admin(mysqli $conn): bool {
    if (!tb_is_logged_in()) return false;
    $userId = (int)$_SESSION['tb_user_id'];
    $stmt = $conn->prepare("SELECT role FROM tb_users WHERE id = ? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ($row['role'] ?? '') === 'admin';
}

function tb_require_admin(mysqli $conn): void {
    if (!tb_is_admin($conn)) {
        http_response_code(403);
        exit('403 Forbidden: Admin access only.');
    }
}

function tb_csrf_token(): string {
    if (empty($_SESSION['tb_csrf'])) {
        $_SESSION['tb_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['tb_csrf'];
}

function tb_verify_csrf(): void {
    $sent = (string)($_POST['csrf_token'] ?? '');
    $known = (string)($_SESSION['tb_csrf'] ?? '');
    if ($sent === '' || $known === '' || !hash_equals($known, $sent)) {
        http_response_code(419);
        exit('Your session form token expired. Please go back, refresh, and try again.');
    }
}

function tb_e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
