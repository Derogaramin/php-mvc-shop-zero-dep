<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $users */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('users')) ?></h2>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('id')) ?></th>
            <th><?= View::e(Lang::t('name')) ?></th>
            <th><?= View::e(Lang::t('email')) ?></th>
            <th><?= View::e(Lang::t('phone')) ?></th>
            <th><?= View::e(Lang::t('role')) ?></th>
            <th><?= View::e(Lang::t('created_at')) ?></th>
            <th><?= View::e(Lang::t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['id'] ?></td>
                <td><strong><?= View::e($u['name']) ?></strong></td>
                <td><?= View::e($u['email']) ?></td>
                <td><?= View::e($u['phone'] ?? '—') ?></td>
                <td>
                    <span class="badge-status <?= $u['role'] === 'admin' ? 'badge-paid' : 'badge-pending' ?>"><?= View::e(Lang::t($u['role'])) ?></span>
                </td>
                <td><?= View::e($u['created_at']) ?></td>
                <td>
                    <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/role" style="display:inline-flex;gap:4px">
                        <?= $csrfField ?>
                        <select name="role" class="form-control" style="width:auto;padding:4px 8px">
                            <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>><?= View::e(Lang::t('customer')) ?></option>
                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>><?= View::e(Lang::t('admin')) ?></option>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('save')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
