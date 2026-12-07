<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';

start_session();
if (isset($_SESSION['user'])) { header('Location: /leads/dashboard.php', true, 303); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        $error = try_login($user, substr($pass, 0, 200));
    } catch (PDOException $e) {
        error_log('Leads login: ' . $e->getMessage());
        $error = 'The database is not reachable. Try again shortly.';
    }
    if ($error === null) { header('Location: /leads/dashboard.php', true, 303); exit; }
}
page_top('Sign in | Leads');
?>
<main class="login">
<h1>Leads</h1>
<p>Krishna Aircons</p>
<?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif ?>
<form method="post" action="/leads/login.php">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<label for="u">Username</label><input id="u" name="username" autocomplete="username" autocapitalize="none" required autofocus>
<label for="p">Password</label><input id="p" name="password" type="password" autocomplete="current-password" required>
<button>Sign in</button>
</form>
</main></body></html>
