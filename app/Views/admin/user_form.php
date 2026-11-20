<?php
/**
 * @var array<string, mixed> $user
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var string $action
 */
?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
$value = static function (string $field, string $fallback = '') use ($old, $user): string {
    return (string) ($old[$field] ?? $user[$field] ?? $fallback);
};
$role = $value('role', ((int) ($user['is_admin'] ?? 0) === 1) ? 'admin' : 'customer');
?>
<div class="panel-head">
    <p class="panel-sub">Update account information, delivery details, access role, or password.</p>
    <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/users') ?>">&larr; Back to users</a>
</div>

<?php if (! empty($errors)): ?>
    <div class="flash-error">
        <?php foreach ($errors as $error): ?><p><?= esc($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-field">
                <label class="form-label" for="u_name">Name</label>
                <input class="form-input" type="text" id="u_name" name="name" required maxlength="100" value="<?= esc($value('name')) ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="u_email">Email</label>
                <input class="form-input" type="email" id="u_email" name="email" required maxlength="255" value="<?= esc($value('email')) ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="u_contact">Contact number</label>
                <input class="form-input" type="tel" id="u_contact" name="contact_number" value="<?= esc($value('contact_number')) ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="u_role">Role</label>
                <select class="form-select" id="u_role" name="role" required>
                    <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
                <?php if ((int) session()->get('user_id') === (int) $user['id']): ?>
                    <p class="form-hint">Your own administrator access cannot be removed here.</p>
                <?php endif; ?>
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="u_house">House / Unit no.</label>
                <input class="form-input" type="text" id="u_house" name="delivery_house" maxlength="30" value="<?= esc($value('delivery_house')) ?>">
            </div>
            <div class="form-field form-field--full">
                <label class="form-label" for="u_street">Street / Sitio</label>
                <input class="form-input" type="text" id="u_street" name="delivery_street" maxlength="150" value="<?= esc($value('delivery_street')) ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="u_barangay">Barangay</label>
                <input class="form-input" type="text" id="u_barangay" name="delivery_barangay" maxlength="100" value="<?= esc($value('delivery_barangay')) ?>">
            </div>
            <div class="form-field">
                <label class="form-label" for="u_city">City / Municipality</label>
                <input class="form-input" type="text" id="u_city" name="delivery_city" maxlength="100" value="<?= esc($value('delivery_city')) ?>">
            </div>
            <div class="form-field form-field--full">
                <label class="form-label" for="u_landmark">Landmark <span class="field-optional">(optional)</span></label>
                <input class="form-input" type="text" id="u_landmark" name="delivery_landmark" maxlength="150" value="<?= esc($value('delivery_landmark')) ?>">
            </div>
            <div class="form-field form-field--full">
                <label class="form-label" for="u_password">New password <span class="field-optional">(optional)</span></label>
                <input class="form-input" type="password" id="u_password" name="password" minlength="8" autocomplete="new-password">
                <p class="form-hint">Leave blank to keep the current password. Minimum 8 characters when changing it.</p>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="admin-btn">Save user</button>
            <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/users') ?>">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
