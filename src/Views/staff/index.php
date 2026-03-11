<?php ob_start(); ?>
<div class="card">
  <h2>Staff users</h2>
  <p class="muted">Roles: owner can manage everything, admin manages most settings, editor can create forms, viewer is read-only.</p>
  <form method="post" action="/staff/create">
    <?= $app->renderCsrfField() ?>
    <div class="grid">
      <div><label>Full name</label><input type="text" name="full_name" required></div>
      <div><label>Email</label><input type="email" name="email" required></div>
      <div><label>Password</label><input type="password" name="password" required></div>
      <div><label>Role</label>
        <select name="role">
          <option value="viewer">viewer</option>
          <option value="editor">editor</option>
          <option value="admin">admin</option>
        </select>
      </div>
    </div>
    <button class="btn" type="submit">Add staff user</button>
  </form>
</div>

<div class="card">
  <h3>Existing staff</h3>
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Update</th><th>Delete</th></tr></thead>
    <tbody>
      <?php foreach ($staff as $member): ?>
        <tr>
          <td><?= htmlspecialchars($member['full_name']) ?></td>
          <td><?= htmlspecialchars($member['email']) ?></td>
          <td>
            <form method="post" action="/staff/update">
              <?= $app->renderCsrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$member['id'] ?>">
              <input type="text" name="full_name" value="<?= htmlspecialchars($member['full_name']) ?>" required>
          </td>
          <td><input type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>" required></td>
          <td>
              <select name="role">
                <?php foreach (['owner','admin','editor','viewer'] as $role): ?>
                    <option value="<?= $role ?>" <?= $member['role']===$role?'selected':'' ?>><?= $role ?></option>
                <?php endforeach; ?>
              </select>
          </td>
          <td>
              <select name="is_active">
                <option value="1" <?= (int)$member['is_active']===1?'selected':'' ?>>active</option>
                <option value="0" <?= (int)$member['is_active']===0?'selected':'' ?>>disabled</option>
              </select>
          </td>
          <td><button class="btn secondary" type="submit">Save</button></form></td>
          <td>
            <?php if (($user['id'] ?? 0) !== (int)$member['id'] && ($user['role'] ?? '') === 'owner'): ?>
            <form method="post" action="/staff/delete" onsubmit="return confirm('Delete this user?');">
              <?= $app->renderCsrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$member['id'] ?>">
              <button class="btn danger" type="submit">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
