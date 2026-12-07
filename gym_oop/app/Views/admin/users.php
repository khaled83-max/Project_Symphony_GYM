<?php
// Variables: $users, $siteUrl
require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="page-header">
  <div>
    <h2>Members</h2>
    <p class="text-muted"><?= count($users) ?> registered accounts.</p>
  </div>
</div>

<div style="margin-bottom:1rem;">
  <input type="text" id="user-search" placeholder="Search by name or email…"
    style="max-width:300px;" oninput="filterTable('user-search','user-table')"/>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <table class="admin-table" id="user-table">
    <thead>
      <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Bookings</th><th>Joined</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><?= $u['id'] ?></td>
        <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><span class="tag tag-<?= $u['role']==='admin' ? 'fire' : 'muted' ?>"><?= $u['role'] ?></span></td>
        <td><?= $u['active_bookings'] ?></td>
        <td class="text-muted" style="font-size:.8rem;">
          <?= date('M d, Y', strtotime($u['created_at'])) ?>
        </td>
        <td>
          <?php if ($u['role'] !== 'admin'): ?>
          <form method="POST" action="<?= $siteUrl ?>/admin/users.php"
            style="display:inline;" onsubmit="return confirm('Delete this user and all their data?')">
            <input type="hidden" name="action" value="delete"/>
            <input type="hidden" name="id" value="<?= $u['id'] ?>"/>
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
          <?php else: ?>
          <span class="text-muted" style="font-size:.8rem;">Protected</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
