<?php
/**
 * @var object|null $user
 * @var list<array<string, mixed>> $orders
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 */
$orderCount = count($orders);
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
    <script>
        document.documentElement.classList.add('js');
        // Safety net: if profile.js never runs, reveal everything anyway.
        setTimeout(function () {
            if (window.__profileRevealReady) return;
            document.querySelectorAll('[data-reveal]').forEach(function (el) {
                el.classList.add('is-visible');
            });
        }, 2000);
    </script>
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <main id="main-content" class="container profile-page">
        <?php if (session()->getFlashdata('error')): ?>
            <div class="flash-error"><p><?= esc(session()->getFlashdata('error')) ?></p></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="flash-success"><?= session()->getFlashdata('success') ?></div>
        <?php endif; ?>

        <!-- Editorial identity band: unboxed, serif display, inline photo upload. -->
        <section class="profile-identity" data-reveal>
            <div class="profile-identity-head">
                <p class="profile-eyebrow">Your account</p>
                <a href="/logout" class="profile-logout">Log out</a>
            </div>
            <div class="profile-identity-row">
                <div class="profile-avatar-widget">
                    <form class="profile-avatar-form" method="post" action="/profile/avatar" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="profile-avatar-wrap">
                            <input class="profile-avatar-input" type="file" id="edit_avatar" name="avatar"
                                   accept="image/jpeg,image/png,image/webp"
                                   aria-label="Choose a new profile photo">
                            <?php if (!empty($user->avatar) && avatarFileExists($user->avatar)): ?>
                                <img class="profile-avatar profile-avatar--image"
                                     src="<?= esc(base_url('avatar/' . $user->avatar), 'attr') ?>"
                                     alt="Profile photo of <?= esc($user->name ?? 'CoffeeIT member', 'attr') ?>"
                                     width="96" height="96">
                            <?php else: ?>
                                <span class="profile-avatar" aria-hidden="true"><?= esc(strtoupper(substr($user->name ?? '?', 0, 1))) ?></span>
                            <?php endif; ?>
                            <label class="profile-avatar-pick" for="edit_avatar">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14.5 4h-5L8 6H4.5A2.5 2.5 0 0 0 2 8.5v9A2.5 2.5 0 0 0 4.5 20h15a2.5 2.5 0 0 0 2.5-2.5v-9A2.5 2.5 0 0 0 19.5 6H16l-1.5-2Z"/>
                                    <circle cx="12" cy="13" r="3.5"/>
                                </svg>
                            </label>
                        </div>
                        <div class="profile-avatar-actions">
                            <button type="submit" class="profile-avatar-btn">Upload photo</button>
                            <?php if (!empty($user->avatar)): ?>
                                <!-- Same form, different endpoint: formaction
                                     avoids nesting forms while keeping one CSRF
                                     token for both actions. -->
                                <button type="submit" formaction="/profile/avatar/remove" formmethod="post"
                                        class="profile-avatar-btn profile-avatar-btn--quiet">Remove photo</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="profile-identity-info">
                    <h1><?= esc($user->name ?? 'My Profile') ?></h1>
                    <p class="profile-identity-meta">
                        <span><?= esc($user->email ?? '') ?></span>
                        <?php if (!empty($user->created_at)): ?>
                            <span>Member since <?= esc(date('F Y', strtotime($user->created_at))) ?></span>
                        <?php endif; ?>
                        <span><?= $orderCount ?> <?= $orderCount === 1 ? 'order' : 'orders' ?></span>
                    </p>
                </div>
            </div>
        </section>

        <div class="profile-edit" data-reveal>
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
                               value="<?= esc($old['name'] ?? $user->name ?? '', 'attr') ?>">
                    </div>
                    <div class="profile-form-field">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email" required autocomplete="email"
                               value="<?= esc($old['email'] ?? $user->email ?? '', 'attr') ?>">
                    </div>
                    <div class="profile-form-field profile-form-field--full">
                        <label for="edit_contact">Contact number</label>
                        <input type="tel" id="edit_contact" name="contact_number" autocomplete="tel"
                               placeholder="0917 555 9999"
                               class="<?= isset($errors['contact_number']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($old['contact_number'] ?? $user->contact_number ?? '', 'attr') ?>">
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
                               value="<?= esc($addr['delivery_house'], 'attr') ?>">
                    </div>
                    <div class="field">
                        <label for="edit_barangay">Barangay</label>
                        <input type="text" id="edit_barangay" name="delivery_barangay" autocomplete="address-line3"
                               class="<?= isset($errors['delivery_barangay']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_barangay'], 'attr') ?>">
                    </div>
                    <div class="field field--wide">
                        <label for="edit_street">Street / Sitio</label>
                        <input type="text" id="edit_street" name="delivery_street" autocomplete="address-line1"
                               class="<?= isset($errors['delivery_street']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_street'], 'attr') ?>">
                    </div>
                    <div class="field">
                        <label for="edit_city">City / Municipality</label>
                        <input type="text" id="edit_city" name="delivery_city" autocomplete="address-level2"
                               class="<?= isset($errors['delivery_city']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_city'], 'attr') ?>">
                    </div>
                    <div class="field">
                        <label for="edit_landmark">Landmark <span class="field-optional">(optional)</span></label>
                        <input type="text" id="edit_landmark" name="delivery_landmark" autocomplete="off"
                               placeholder="e.g. beside the chapel"
                               class="<?= isset($errors['delivery_landmark']) ? 'field-invalid' : '' ?>"
                               value="<?= esc($addr['delivery_landmark'], 'attr') ?>">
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

        <!-- Order history ledger: hairline rows, mono references, pastel badges. -->
        <div class="profile-orders" data-reveal>
            <div class="profile-section-intro">
                <h2>Order history</h2>
                <p>Your recent CoffeeIT orders and their current status.</p>
            </div>
            <?php if (empty($orders)): ?>
                <p class="profile-ledger-empty">No orders yet. Your roast-to-order history will appear here.</p>
            <?php else: ?>
                <ul class="profile-ledger">
                    <?php foreach ($orders as $index => $order): ?>
                        <?php
                        // A cancelled order is not arriving, and orders that
                        // predate the promise columns simply show nothing.
                        $arrival = $order['status'] === 'cancelled'
                            ? ''
                            : arrivalRangeFromRow($order);
                        ?>
                        <li>
                            <a class="profile-ledger-row" data-reveal style="--index: <?= (int) $index ?>"
                               href="<?= esc(base_url('order/' . $order['reference']), 'attr') ?>">
                                <span class="ledger-ref">
                                    <?= esc($order['reference']) ?>
                                    <?php if ($arrival !== ''): ?>
                                        <span class="ledger-arrival">arrives <?= esc($arrival) ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="ledger-status"><span class="<?= esc(statusPillClass((string) $order['status'])) ?>"><?= esc(orderStatusLabel((string) $order['status'])) ?></span></span>
                                <span class="ledger-total"><?= esc(formatPrice($order['total'])) ?></span>
                                <span class="ledger-date"><?= esc(date('M j, Y', strtotime($order['created_at']))) ?></span>
                            </a>
                            <?php if (in_array($order['status'], ['pending', 'confirmed'], true)): ?>
                                <!-- Sibling of the row link (never inside it —
                                     interactive content may not nest). The
                                     [data-confirm] handler in nav.js owns the
                                     confirmation dialog. -->
                                <form method="post" action="/order/cancel" class="ledger-cancel">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="reference" value="<?= esc($order['reference'], 'attr') ?>">
                                    <button type="submit" class="ledger-cancel-btn"
                                            data-confirm="Cancel <?= esc($order['reference'], 'attr') ?>? The bags return to stock and this cannot be undone.">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
    <script src="<?= base_url('js/profile.js') ?>" defer></script>
</body>
</html>
