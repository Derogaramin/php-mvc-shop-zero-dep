<?php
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
                    <span class="badge-status <?= in_array($u['role'], ['admin', 'super_admin'], true) ? 'badge-paid' : ($u['role'] === 'staff' ? 'badge-pending' : 'badge-shipped') ?>"><?= View::e(Lang::t('role_' . $u['role'])) ?></span>
                </td>
                <td><?= View::e($u['created_at']) ?></td>
                <td>
                    <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/role" style="display:inline-flex;gap:4px">
                        <?= $csrfField ?>
                        <select name="role" class="form-control" style="width:auto;padding:4px 8px">
                            <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>><?= View::e(Lang::t('role_customer')) ?></option>
                            <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>><?= View::e(Lang::t('role_staff')) ?></option>
                            <option value="accountant" <?= $u['role'] === 'accountant' ? 'selected' : '' ?>><?= View::e(Lang::t('role_accountant')) ?></option>
                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>><?= View::e(Lang::t('role_admin')) ?></option>
                            <option value="super_admin" <?= $u['role'] === 'super_admin' ? 'selected' : '' ?>><?= View::e(Lang::t('role_super_admin')) ?></option>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('save')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
