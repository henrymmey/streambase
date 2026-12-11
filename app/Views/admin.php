<?php

declare(strict_types=1);

/** @var array{
 *   csrfToken: string,
 *   settings: array{event_title: string, event_description: string, event_logo_path: string},
 *   accessMode: string,
 *   hasViewerPassword: bool,
 *   streamStatus: ?bool,
 *   logoConfigured: bool,
 *   obsServer: string,
 *   notice: string,
 *   error: string
 * } $view
 */

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$status = $view['streamStatus'] === true
    ? 'Active'
    : ($view['streamStatus'] === false ? 'Offline' : 'Unknown');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration - Streambase</title>
    <link rel="stylesheet" href="/assets/viewer.css">
</head>
<body>
    <main class="admin-shell">
        <header class="admin-header">
            <h1>Streambase administration</h1>
            <form method="post" action="/admin/logout">
                <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                <button type="submit">Sign out</button>
            </form>
        </header>

        <?php if ($view['notice'] !== ''): ?>
            <p class="form-notice" role="status"><?= $escape($view['notice']) ?></p>
        <?php endif; ?>
        <?php if ($view['error'] !== ''): ?>
            <p class="form-error" role="alert"><?= $escape($view['error']) ?></p>
        <?php endif; ?>

        <section class="admin-section" aria-labelledby="event-settings-title">
            <h2 id="event-settings-title">Event settings</h2>
            <form method="post" action="/admin/settings" class="admin-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                <label for="event-title">Event title</label>
                <input id="event-title" name="event_title" type="text" maxlength="120"
                       value="<?= $escape($view['settings']['event_title']) ?>">
                <label for="event-description">Description</label>
                <textarea id="event-description" name="event_description" rows="5"
                          maxlength="3000"><?= $escape($view['settings']['event_description']) ?></textarea>
                <fieldset>
                    <legend>Viewer access</legend>
                    <label>
                        <input type="radio" name="viewer_access_mode" value="public"
                            <?= $view['accessMode'] === 'public' ? 'checked' : '' ?>>
                        Public
                    </label>
                    <label>
                        <input type="radio" name="viewer_access_mode" value="password"
                            <?= $view['accessMode'] === 'password' ? 'checked' : '' ?>>
                        Shared password
                    </label>
                </fieldset>
                <label for="viewer-password">Set or change viewer password</label>
                <input id="viewer-password" name="viewer_password" type="password"
                       autocomplete="new-password" minlength="12" maxlength="72">
                <p class="form-hint">
                    Passwords must be between 12 and 72 bytes.
                    <?= $view['hasViewerPassword']
                        ? 'Leave blank to keep the current password.'
                        : 'A password is required before protected access can be enabled.' ?>
                </p>
                <button type="submit">Save event settings</button>
            </form>
        </section>

        <section class="admin-section" aria-labelledby="logo-title">
            <h2 id="logo-title">Event logo</h2>
            <?php if ($view['logoConfigured']): ?>
                <img class="admin-logo" src="/uploads/<?= $escape($view['settings']['event_logo_path']) ?>"
                     alt="Current event logo">
            <?php endif; ?>
            <form method="post" action="/admin/logo" enctype="multipart/form-data" class="admin-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                <label for="event-logo">Upload PNG or JPEG (maximum 2 MB)</label>
                <input id="event-logo" name="logo" type="file" accept="image/png,image/jpeg" required>
                <button type="submit">Upload logo</button>
            </form>
            <?php if ($view['logoConfigured']): ?>
                <form method="post" action="/admin/logo/remove" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($view['csrfToken']) ?>">
                    <button type="submit">Remove logo</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="admin-section" aria-labelledby="stream-title">
            <h2 id="stream-title">Stream status</h2>
            <p>MediaMTX status: <strong><?= $escape($status) ?></strong></p>
            <?php if ($view['streamStatus'] === null): ?>
                <p>The MediaMTX status service could not be reached or returned an invalid response.</p>
            <?php endif; ?>
        </section>

        <section class="admin-section" aria-labelledby="obs-title">
            <h2 id="obs-title">OBS connection</h2>
            <dl>
                <dt>Server</dt>
                <dd><code><?= $escape($view['obsServer']) ?></code></dd>
                <dt>Stream key</dt>
                <dd><code>stream</code></dd>
            </dl>
            <p>Use the publishing username and password configured privately for this deployment. Do not share them with viewers.</p>
        </section>
    </main>
</body>
</html>
