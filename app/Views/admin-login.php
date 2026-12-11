<?php

declare(strict_types=1);

/** @var array{csrfToken: string, error: string} $view */

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrator login - Streambase</title>
    <link rel="stylesheet" href="/assets/viewer.css">
</head>
<body>
    <main class="viewer-shell auth-shell">
        <section class="access-panel" aria-labelledby="admin-login-title">
            <h1 id="admin-login-title">Administrator login</h1>
            <?php if ($view['error'] !== ''): ?>
                <p class="form-error" role="alert"><?= $escape($view['error']) ?></p>
            <?php endif; ?>
            <form method="post" action="/admin/login">
                <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                <label for="admin-password">Password</label>
                <input id="admin-password" name="password" type="password" autocomplete="current-password" required>
                <button type="submit">Sign in</button>
            </form>
        </section>
    </main>
</body>
</html>
