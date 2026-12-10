<?php

declare(strict_types=1);

/** @var array{title: string, description: string, logoUrl: ?string, hlsUrl: string} $view */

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
    </main>

    <script src="/assets/hls.min.js"></script>
    <script src="/assets/viewer.js"></script>
</body>
</html>
