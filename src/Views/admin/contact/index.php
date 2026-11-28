<?php
/** @var array $messages */
/** @var int $unreadCount */
?>
<div class="flex-between mb-4">
    <h2 class="section-title" style="margin:0"><?= View::e(Lang::t('contact_messages')) ?></h2>
    <?php if ($unreadCount > 0): ?>
        <span class="badge-status badge-pending"><?= (int) $unreadCount ?> <?= View::e(Lang::t('message')) ?> <?= View::e(Lang::t('unread')) ?></span>
    <?php endif; ?>
</div>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('id')) ?></th>
            <th><?= View::e(Lang::t('name')) ?></th>
            <th><?= View::e(Lang::t('email')) ?></th>
            <th><?= View::e(Lang::t('subject')) ?></th>
            <th><?= View::e(Lang::t('message')) ?></th>
            <th><?= View::e(Lang::t('created_at')) ?></th>
            <th><?= View::e(Lang::t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($messages)): ?>
            <tr><td colspan="7" class="text-center text-muted"><?= View::e(Lang::t('no_data')) ?></td></tr>
        <?php else: foreach ($messages as $m): ?>
            <tr style="<?= (int) $m['is_read'] === 0 ? 'font-weight:bold;background:var(--bg)' : '' ?>">
                <td><?= (int) $m['id'] ?></td>
                <td><?= View::e($m['name']) ?></td>
                <td><?= View::e($m['email']) ?></td>
                <td><?= View::e($m['subject']) ?></td>
                <td><small><?= View::e(mb_substr((string) $m['message'], 0, 80)) ?><?= mb_strlen((string) $m['message']) > 80 ? '...' : '' ?></small></td>
                <td><?= View::e($m['created_at']) ?></td>
                <td>
                    <?php if ((int) $m['is_read'] === 0): ?>
                    <form method="post" action="/admin/contact/<?= (int) $m['id'] ?>/read" style="display:inline">
                        <?= $csrfField ?>
                        <button type="submit" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('mark_read')) ?></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
