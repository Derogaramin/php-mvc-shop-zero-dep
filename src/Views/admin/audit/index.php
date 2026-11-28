<?php
/** @var array $entries */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('admin_actions_log')) ?></h2>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('id')) ?></th>
            <th><?= View::e(Lang::t('created_at')) ?></th>
            <th><?= View::e(Lang::t('actor')) ?></th>
            <th><?= View::e(Lang::t('action')) ?></th>
            <th><?= View::e(Lang::t('resource')) ?></th>
            <th>IP</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($entries)): ?>
            <tr><td colspan="6" class="text-center text-muted"><?= View::e(Lang::t('no_data')) ?></td></tr>
        <?php else: foreach ($entries as $e): ?>
            <tr>
                <td><?= (int) $e['id'] ?></td>
                <td><?= View::e($e['created_at']) ?></td>
                <td><strong><?= View::e($e['actor_name']) ?></strong><br><small class="text-muted">#<?= (int) $e['actor_id'] ?></small></td>
                <td><code><?= View::e($e['action']) ?></code></td>
                <td><?= View::e($e['resource']) ?></td>
                <td><small><?= View::e($e['ip']) ?></small></td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
