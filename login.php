<?php
require __DIR__ . '/auth.php';

if (currentUser($db)) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]); $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user_id'] = $user['id']; $_SESSION['token'] = bin2hex(random_bytes(32));
        header('Location: index.php'); exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - StudentHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-topbar">Welcome to StudentHub</div>
    <header class="login-header">
        <div class="login-institution"><span class="login-crest" aria-hidden="true">S</span><span>STUDENT<br>INFORMATION</span></div>
        <div class="login-logo"><span aria-hidden="true">◇</span> StudentHub</div>
    </header>
    <main>
        <div class="login-content">
            <section class="login-panel" aria-labelledby="login-title">
                <h1 id="login-title">Log in to StudentHub</h1>
                <?php if ($error): ?><div class="errors" role="alert"><?= h($error) ?></div><?php endif; ?>
                <form method="post" class="login-form">
                    <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
                    <label for="username">Username</label>
                    <input id="username" name="username" required autocomplete="username" value="<?= h($username ?? '') ?>">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                    <button type="submit">Log in</button>
                    <div class="login-links"><a href="admin-login.php">Administrator sign in</a><a href="register.php">Create an Account</a></div>
                </form>
            </section>
            <aside class="login-shortcuts" aria-label="StudentHub services">
                <div class="login-shortcut"><span aria-hidden="true">▤</span>Student Directory</div>
                <div class="login-shortcut"><span aria-hidden="true">⌂</span>Admissions</div>
                <div class="login-shortcut"><span aria-hidden="true">▣</span>Courses</div>
                <div class="login-shortcut"><span aria-hidden="true">♧</span>Student Records</div>
                <div class="login-shortcut"><span aria-hidden="true">▦</span>Course Registration</div>
                <div class="login-shortcut"><span aria-hidden="true">◇</span>StudentHub</div>
            </aside>
        </div>
        <section class="login-info" aria-label="Portal information">
            <article><h2>Student Directory</h2><p>Access and manage student information in one place.</p></article>
            <article><h2>Admissions</h2><p>Submit and review admission applications through the portal.</p></article>
            <article><h2>Course Registration</h2><p>Explore available courses and manage your registrations.</p></article>
        </section>
    </main>
</body>
</html>
