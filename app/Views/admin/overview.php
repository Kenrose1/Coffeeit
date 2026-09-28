<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="stat-grid">
    <?php foreach ($stats as $stat): ?>
        <div class="stat-card">
            <p class="stat-label"><?= esc($stat['label']) ?></p>
            <p class="stat-value"><?= esc($stat['value']) ?></p>
            <p class="stat-note"><?= esc($stat['note']) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel">
    <h2>Recent activity</h2>
    <ul class="activity-list">
        <?php foreach ($activity as $item): ?>
            <li>
                <span><?= esc($item['text']) ?></span>
                <span class="activity-time"><?= esc($item['time']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?= $this->endSection() ?>
