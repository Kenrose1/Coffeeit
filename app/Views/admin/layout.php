<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT roastery dashboard">
    <title><?= esc($title ?? 'Roastery Dashboard') ?> - CoffeeIT Admin</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/admin.css') ?>">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <?= $this->include('admin/partials/sidebar') ?>
        <main id="main-content" class="admin-main">
            <header class="admin-topbar">
                <p class="admin-eyebrow">CoffeeIT Admin</p>
                <h1><?= esc($title ?? 'Roastery Dashboard') ?></h1>
                <?php
                $adminName   = session()->get('user_name') ?: 'Admin';
                $adminAvatar = session()->get('user_avatar');
                ?>
                <div class="admin-topbar-actions">
                    <?= view_cell('NotificationBellCell::admin') ?>
                    <div class="admin-user">
                        <?php if ($adminAvatar && avatarFileExists($adminAvatar)): ?>
                            <img
                                class="admin-avatar admin-avatar--image"
                                src="<?= esc(base_url('avatar/' . $adminAvatar), 'attr') ?>"
                                alt=""
                                width="36"
                                height="36"
                            >
                        <?php else: ?>
                            <span class="admin-avatar" aria-hidden="true"><?= esc(strtoupper(substr(trim($adminName), 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="admin-username"><?= esc($adminName) ?></span>
                    </div>
                </div>
            </header>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="flash-success"><?= session()->getFlashdata('success') ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="flash-error admin-flash-error"><?= session()->getFlashdata('error') ?></div>
            <?php endif; ?>
            <?= $this->renderSection('content') ?>
        </main>

    </div>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
