<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="panel empty-state">
    <p class="empty-icon" aria-hidden="true">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
    </p>
    <h2>No orders yet</h2>
    <p>Checkout isn't live, so there's nothing to show here. This lights up the moment the first order comes in.</p>
</div>
<?= $this->endSection() ?>
