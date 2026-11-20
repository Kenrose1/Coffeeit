<?php
/**
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT sign up">
    <title>Sign Up - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth.css') ?>">
</head>
<body class="auth-body">
    <?= $this->include('partials/nav') ?>
    <main id="main-content" class="container">
        <div class="auth-card">
            <h1>Sign Up</h1>

            <?php if (!empty($errors)): ?>
                <div class="flash-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= esc($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="/signup">
                <?= csrf_field() ?>
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required autocomplete="name" placeholder="Your name" value="<?= esc($old['name'] ?? '') ?>">

                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email" placeholder="you@example.com" value="<?= esc($old['email'] ?? '') ?>">

                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Create a password">
                    <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
                        <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <label for="password_confirm">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" placeholder="Repeat your password">
                    <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
                        <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <button type="submit" class="btn-primary">Sign Up</button>
            </form>

            <p class="auth-alt">Already have an account? <a href="/login">Log in</a></p>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
