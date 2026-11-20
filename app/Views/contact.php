<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT contact page">
    <title>Contact - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <div class="about-banner contact-banner">
        <div class="container">
            <p class="about-eyebrow">Contact</p>
            <h1>Talk to the roastery.</h1>
        </div>
    </div>
    <main class="container contact-page">
        <section class="contact-intro">
            <div class="contact-intro-copy">
                <p class="contact-kicker">A direct line to CoffeeIT</p>
                <h2>Questions about a roast, a brew method, or an order?</h2>
                <p class="contact-lead">Send us a message and we will help you choose the next bag or find the details on an order already on its way.</p>
            </div>
            <div class="contact-visual" aria-label="Coffee beans ready for roasting">
                <img src="<?= base_url('images/Coffee.png') ?>" alt="Fresh coffee prepared for roasting">
                <span>Small-batch coffee, delivered from Cabancalan</span>
            </div>
        </section>

        <section class="contact-methods" aria-labelledby="contact-methods-title">
            <div class="contact-section-heading">
                <p class="contact-kicker">Reach us</p>
                <h2 id="contact-methods-title">Choose the channel that suits you</h2>
            </div>
            <div class="contact-method-grid">
                <a class="contact-method" href="mailto:kenneth@coffeeit.ph">
                    <span class="contact-method-label">Email</span>
                    <strong>kenneth@coffeeit.ph</strong>
                    <span class="contact-method-action">Send an email <span aria-hidden="true">&rarr;</span></span>
                </a>
                <a class="contact-method" href="tel:+639913432768">
                    <span class="contact-method-label">Phone</span>
                    <strong>+63 991 343 2768</strong>
                    <span class="contact-method-action">Call or text <span aria-hidden="true">&rarr;</span></span>
                </a>
            </div>
        </section>

        <section class="contact-support" aria-labelledby="contact-support-title">
            <div>
                <p class="contact-kicker">Delivery notes</p>
                <h2 id="contact-support-title">Before you place an order</h2>
            </div>
            <div class="contact-delivery-list">
                <div><strong>₱15</strong><span>per bag</span></div>
                <div><strong>3+ bags</strong><span>free delivery</span></div>
                <div><strong>COD</strong><span>cash on delivery</span></div>
            </div>
            <p class="contact-support-copy">CoffeeIT delivers from the roastery in Cabancalan, Mandaue City, Cebu. Your delivery address and contact number can be changed from your profile or during checkout.</p>
        </section>

        <section class="contact-order-help" aria-labelledby="contact-order-title">
            <div>
                <p class="contact-kicker">Order support</p>
                <h2 id="contact-order-title">Need help with an order?</h2>
                <p>Have your order reference ready, such as <code>CFF-261014-ABF3</code>. You can find it in your confirmation page and profile history.</p>
            </div>
            <a class="contact-action" href="<?= base_url('profile') ?>">View my orders <span aria-hidden="true">&rarr;</span></a>
        </section>

        <section class="contact-faq" aria-labelledby="contact-faq-title">
            <div class="contact-section-heading">
                <p class="contact-kicker">Common questions</p>
                <h2 id="contact-faq-title">A few quick answers</h2>
            </div>
            <details>
                <summary>How much is delivery?</summary>
                <p>Delivery is ₱15 per bag and free when your order contains three or more bags.</p>
            </details>
            <details>
                <summary>How can I pay?</summary>
                <p>CoffeeIT currently accepts cash on delivery.</p>
            </details>
            <details>
                <summary>Can I change my delivery details?</summary>
                <p>Yes. Update them from your profile, or change them in the checkout dialog before placing your order.</p>
            </details>
        </section>

        <p class="contact-footer-note">New roasts and delivery updates will be shared here.</p>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
