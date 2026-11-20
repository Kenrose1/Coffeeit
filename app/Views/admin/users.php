<?php
/**
 * @var list<array<string, mixed>> $users
 */
?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="panel">
    <table class="admin-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Contact</th>
                <th>Delivery address</th>
                <th>Joined</th>
                <th>Role</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= esc($user['id']) ?></td>
                    <td><?= esc($user['name']) ?></td>
                    <td><?= esc($user['email']) ?></td>
                    <td><?= esc($user['contact_number'] ?: '—') ?></td>
                    <td><?= esc($user['delivery_address'] ?: '—') ?></td>
                    <td><?= esc($user['joined']) ?></td>
                    <td><span class="admin-badge <?= $user['is_admin'] ? 'admin-badge-gold' : 'admin-badge-light' ?>"><?= esc($user['role']) ?></span></td>
                    <td class="admin-actions">
                        <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/users/' . (int) $user['id'] . '/edit') ?>">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
