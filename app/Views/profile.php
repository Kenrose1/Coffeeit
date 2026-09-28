<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT profile">
    <title>My Profile - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <main class="container profile-page">
        <div class="profile-card">
            <span class="profile-avatar" aria-hidden="true"><?= esc(strtoupper(substr($user->name ?? '?', 0, 1))) ?></span>
            <div class="profile-info">
                <h1><?= esc($user->name ?? 'My Profile') ?></h1>
                <p><?= esc($user->email ?? '') ?></p>
                <?php if (!empty($user->created_at)): ?>
                    <p class="profile-meta">Member since <?= esc(date('F Y', strtotime($user->created_at))) ?></p>
                <?php endif; ?>
            </div>
            <a href="/logout" class="btn-view-all profile-logout">Log Out</a>
        </div>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="flash-success"><?= session()->getFlashdata('success') ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="flash-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= esc($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="profile-edit">
            <h2>Edit information</h2>
            <form method="post" action="/profile">
                <?= csrf_field() ?>
                <label for="edit_name">Name</label>
                <input type="text" id="edit_name" name="name" required autocomplete="name"
                    value="<?= esc($old['name'] ?? $user->name ?? '') ?>">
                <label for="edit_email">Email</label>
                <input type="email" id="edit_email" name="email" required autocomplete="email"
                    value="<?= esc($old['email'] ?? $user->email ?? '') ?>">
                <button type="submit" class="btn-view-all">Save Changes</button>
            </form>
        </div>
        <div class="profile-orders">
            <h2>Order history</h2>
            <p>No orders yet. Your roast-to-order history will appear here.</p>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
