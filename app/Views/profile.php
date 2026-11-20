<?php
/**
 * @var object|null $user
 * @var list<array<string, mixed>> $orders
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
?>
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
    <main id="main-content" class="container profile-page">
        <p class="profile-eyebrow">Your account</p>
        <div class="profile-card">
            <span class="profile-avatar" aria-hidden="true"><?= esc(strtoupper(substr($user->name ?? '?', 0, 1))) ?></span>
            <div class="profile-info">
                <h1><?= esc($user->name ?? 'My Profile') ?></h1>
                <p><?= esc($user->email ?? '') ?></p>
                <?php if (!empty($user->created_at)): ?>
                    <p class="profile-meta">Member since <?= esc(date('F Y', strtotime($user->created_at))) ?></p>
                <?php endif; ?>
            </div>
            <a href="/logout" class="profile-logout">Log out</a>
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
            <div class="profile-section-intro">
                <h2>Account details</h2>
                <p>Keep your contact information current so each order reaches the right place.</p>
            </div>
            <form method="post" action="/profile">
                <?= csrf_field() ?>
                <div class="profile-form-grid">
                    <div class="profile-form-field">
                        <label for="edit_name">Name</label>
                        <input type="text" id="edit_name" name="name" required autocomplete="name"
                               value="<?= esc($old['name'] ?? $user->name ?? '') ?>">
                    </div>
                    <div class="profile-form-field">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email" required autocomplete="email"
                               value="<?= esc($old['email'] ?? $user->email ?? '') ?>">
                    </div>
                    <div class="profile-form-field profile-form-field--full">
                        <label for="edit_contact">Contact number</label>
                        <input type="tel" id="edit_contact" name="contact_number" autocomplete="tel"
                               placeholder="0917 555 9999"
                               class="<?= isset($errors['contact_number']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($old['contact_number'] ?? $user->contact_number ?? '') ?>">
                    </div>
                </div>

                <h3>Delivery details</h3>
                <p class="field-hint">Used for delivery and order updates. You can change it at checkout.</p>
                <?php
                $addr = [
                    'delivery_house'    => $old['delivery_house']    ?? $user->delivery_house    ?? '',
                    'delivery_street'   => $old['delivery_street']   ?? $user->delivery_street   ?? '',
                    'delivery_barangay' => $old['delivery_barangay'] ?? $user->delivery_barangay ?? '',
                    'delivery_city'     => $old['delivery_city']     ?? $user->delivery_city     ?? '',
                    'delivery_landmark' => $old['delivery_landmark'] ?? $user->delivery_landmark ?? '',
                ];
                $legacyUpsell = false;
                $legacy = trim((string) ($old['delivery_address'] ?? $user->delivery_address ?? ''));
                // Addresses saved before the fields were split live in one flat
                // string. Show it in Street so nothing is silently lost, and ask
                // the customer to divide it up. Skipped on a retry so typed input
                // is never overwritten by the old value.
                if (!isset($old) && $legacy !== '' && !hasStructuredAddress($addr)) {
                    $addr['delivery_street'] = $legacy;
                    $legacyUpsell = true;
                }
                ?>
                <div class="address-grid">
                    <div class="field">
                        <label for="edit_house">House / Unit no.</label>
                        <input type="text" id="edit_house" name="delivery_house" autocomplete="address-line2"
                               class="<?= isset($errors['delivery_house']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_house']) ?>">
                    </div>
                    <div class="field">
                        <label for="edit_barangay">Barangay</label>
                        <input type="text" id="edit_barangay" name="delivery_barangay" autocomplete="address-line3"
                               class="<?= isset($errors['delivery_barangay']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_barangay']) ?>">
                    </div>
                    <div class="field field--wide">
                        <label for="edit_street">Street / Sitio</label>
                        <input type="text" id="edit_street" name="delivery_street" autocomplete="address-line1"
                               class="<?= isset($errors['delivery_street']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_street']) ?>">
                    </div>
                    <div class="field">
                        <label for="edit_city">City / Municipality</label>
                        <input type="text" id="edit_city" name="delivery_city" autocomplete="address-level2"
                               class="<?= isset($errors['delivery_city']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_city']) ?>">
                    </div>
                    <div class="field">
                        <label for="edit_landmark">Landmark <span class="field-optional">(optional)</span></label>
                        <input type="text" id="edit_landmark" name="delivery_landmark" autocomplete="off"
                               placeholder="e.g. beside the chapel"
                               class="<?= isset($errors['delivery_landmark']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_landmark']) ?>">
                    </div>
                </div>
                <?php if ($legacyUpsell): ?>
                    <p class="field-hint field-hint--notice">Your saved address was placed in Street. Split it into the fields above when you can.</p>
                <?php endif; ?>

                <div class="profile-form-actions">
                    <button type="submit" class="btn-view-all">Save profile</button>
                    <span class="profile-form-note">Changes apply to your next order.</span>
                </div>
            </form>
        </div>
        <div class="profile-orders">
            <div class="profile-section-intro">
                <h2>Order history</h2>
                <p>Your recent CoffeeIT orders and their current status.</p>
            </div>
            <?php if (empty($orders)): ?>
                <p>No orders yet. Your roast-to-order history will appear here.</p>
            <?php else: ?>
                <ul class="profile-order-list">
                    <?php foreach ($orders as $order): ?>
                        <li>
                            <a href="<?= base_url('order/' . $order['reference']) ?>"><?= esc($order['reference']) ?></a>
                            <span class="<?= esc(statusPillClass((string) $order['status'])) ?>"><?= esc(orderStatusLabel((string) $order['status'])) ?></span>
                            <span><?= esc(formatPrice($order['total'])) ?></span>
                            <span><?= esc(date('M j, Y', strtotime($order['created_at']))) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
