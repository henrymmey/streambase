<?php

declare(strict_types=1);

/** @var array{title: string, description: string, logoUrl: ?string, hlsUrl: string, locked: bool, unlockError: string, csrfToken: string} $view */

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$title = $escape($view['title']);
$description = $escape($view['description']);
$hlsUrl = $escape($view['hlsUrl']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="/assets/viewer.css">
</head>
<body>
    <main class="viewer-shell">
        <header class="event-header">
            <?php if ($view['logoUrl'] !== null): ?>
                <img class="event-logo" src="<?= $escape($view['logoUrl']) ?>" alt="" width="160" height="80">
            <?php endif; ?>
            <div>
                <h1><?= $title ?></h1>
                <?php if ($view['description'] !== ''): ?>
                    <p class="event-description"><?= $description ?></p>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($view['locked']): ?>
            <section class="access-panel" aria-labelledby="viewer-access-title">
                <h2 id="viewer-access-title">Viewer access required</h2>
                <?php if ($view['unlockError'] !== ''): ?>
                    <p class="form-error" role="alert"><?= $escape($view['unlockError']) ?></p>
                <?php endif; ?>
                <form method="post" action="/viewer/unlock">
                    <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                    <label for="viewer-password">Viewer password</label>
                    <input id="viewer-password" name="viewer_password" type="password" autocomplete="current-password" required>
                    <button type="submit">Unlock stream</button>
                </form>
            </section>
        <?php else: ?>
        <section class="player-section" aria-label="Live stream player">
            <div class="player-frame">
                <video id="stream-player"
                       controls
                       playsinline
                       preload="metadata"
                       aria-label="Live stream"
                       data-hls-url="<?= $hlsUrl ?>">
                    Your browser does not support HTML5 video.
                </video>
                <div id="player-status" class="player-status" role="status" aria-live="polite" data-state="loading">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span id="player-status-text">Loading stream…</span>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <script src="/assets/hls.min.js"></script>
    <script src="/assets/viewer.js"></script>
</body>
</html>
