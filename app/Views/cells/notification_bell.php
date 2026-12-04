<?php
/**
 * @var string $scope
 * @var int $unread
 * @var string $signature
 * @var list<array<string, mixed>> $notifications
 */
$panelId = 'notification-panel-' . esc($scope, 'attr');
$buttonLabel = 'Notifications' . ($unread > 0 ? ', ' . $unread . ' unread' : '');
?>
<div class="notification-dropdown" data-dropdown
     data-notification-scope="<?= esc($scope, 'attr') ?>"
     data-notification-signature="<?= esc($signature ?? '', 'attr') ?>"
     data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-csrf-token="<?= esc(csrf_hash(), 'attr') ?>">
    <button type="button" class="icon-btn notification-bell" aria-label="<?= esc($buttonLabel, 'attr') ?>"
            aria-expanded="false" aria-controls="<?= $panelId ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <?php if ($unread > 0): ?>
            <span class="notification-count" aria-hidden="true"><?= esc((string) min($unread, 99)) ?></span>
        <?php endif; ?>
    </button>

    <div class="notification-menu" id="<?= $panelId ?>">
        <div class="notification-menu-head">
            <p>Notifications</p>
            <?php if ($unread > 0): ?>
                <form method="post" action="/notifications/read-all">
                    <?= csrf_field() ?>
                    <input type="hidden" name="scope" value="<?= esc($scope, 'attr') ?>">
                    <button type="submit" class="notification-read-all">Mark all read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($notifications === []): ?>
            <p class="notification-empty">You're all caught up.</p>
        <?php else: ?>
            <ul class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $isRead = ! empty($notification['read_at']);
                    $stamp = (new \DateTimeImmutable(
                        (string) $notification['created_at'],
                        new \DateTimeZone('UTC')
                    ))->setTimezone(new \DateTimeZone('Asia/Manila'))->format('M j, g:i a');
                    ?>
                    <li class="notification-item <?= $isRead ? 'is-read' : 'is-unread' ?>">
                        <form method="post" action="/notifications/open">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= esc((string) $notification['id'], 'attr') ?>">
                            <input type="hidden" name="scope" value="<?= esc($scope, 'attr') ?>">
                            <button type="submit" class="notification-link">
                                <span class="notification-title"><?= esc($notification['title']) ?></span>
                                <span class="notification-body"><?= esc($notification['body']) ?></span>
                                <span class="notification-time"><?= esc($stamp) ?></span>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
