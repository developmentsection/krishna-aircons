<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';

start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    check_csrf();
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/leads/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
}
header('Location: /leads/login.php', true, 303);
