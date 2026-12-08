<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('users.view');

$users = $pdo->query("SELECT u.*, r.name AS role_name, r.slug AS role_slug
                      FROM users u
                      JOIN roles r ON r.id = u.role_id
                      ORDER BY u.role_id ASC, u.name ASC")->fetchAll();

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
$me = current_user();

$pageTitle = 'Manajemen Pengguna';
$activeMenu = 'users';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Manajemen User</span>
    </div>
    <h1 class="sc-page-title">Manajemen Pengguna</h1>
    <p class="sc-page-subtitle">Kelola akun Super Admin, Admin GOR, Kasir, dan Member SmashCourt.</p>
  </div>
  <?php if (can('users.create')): ?>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openUserModal()">
    <i class="bi bi-person-plus"></i> Tambah User
  </button>
  <?php endif; ?>
</div>

<div class="sc-card">
  <div class="sc-table-wrap p-3">
    <table class="table table-hover table-striped js-datatable w-100">
      <thead>
        <tr>
          <th>Pengguna</th>
          <th>No. HP</th>
          <th>Role</th>
          <th>Status</th>
          <th>Terdaftar</th>
          <?php if (can('users.update') || can('users.delete')): ?>
          <th class="text-end">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <span class="sc-avatar" style="background: <?= e($u['avatar_color'] ?: '#0F9D74') ?>;"><?= e(user_initials($u['name'])) ?></span>
              <div>
                <div class="fw-bold"><?= e($u['name']) ?> <?= (int)$u['id'] === (int)$me['id'] ? '<span class="badge bg-light text-dark border ms-1">Anda</span>' : '' ?></div>
                <small class="text-muted"><?= e($u['email']) ?></small>
              </div>
            </div>
          </td>
          <td><?= e($u['phone'] ?: '-') ?></td>
          <td><span class="badge bg-primary-subtle text-primary"><?= e($u['role_name']) ?></span></td>
          <td><?= $u['is_active'] ? status_badge('aktif') : status_badge('nonaktif') ?></td>
          <td class="small text-muted"><?= format_tanggal_id(substr($u['created_at'], 0, 10), false) ?></td>
          <?php if (can('users.update') || can('users.delete')): ?>
          <td class="text-end text-nowrap">
            <?php if (can('users.update')): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="Edit" onclick='editUser(<?= json_encode([
                "id" => $u["id"],
                "name" => $u["name"],
                "email" => $u["email"],
                "phone" => $u["phone"],
                "role_id" => $u["role_id"],
                "is_active" => $u["is_active"],
            ]) ?>)'>
              <i class="bi bi-pencil"></i>
            </button>
            <?php endif; ?>
            <?php if (can('users.delete') && (int)$u['id'] !== (int)$me['id'] && $u['role_slug'] !== 'super_admin'): ?>
            <form method="POST" action="<?= e(url('modules/users/delete.php')) ?>" class="js-confirm-delete d-inline" data-title="Hapus User?" data-text="Akun <?= e($u['name']) ?> akan dihapus.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Hapus">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (can('users.create') || can('users.update')): ?>
<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="<?= e(url('modules/users/save.php')) ?>" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="uId" value="0">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="userModalTitle">Tambah Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="name" id="uName" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" id="uEmail" class="form-control" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">No. HP</label>
            <input type="text" name="phone" id="uPhone" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label">Role</label>
            <select name="role_id" id="uRole" class="form-select" required>
              <?php foreach ($roles as $r): ?>
                <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="form-label">Kata Sandi <small class="text-muted" id="uPassHint">(Wajib)</small></label>
            <input type="password" name="password" id="uPass" class="form-control" placeholder="Min. 6 karakter">
          </div>
          <div class="col-5">
            <label class="form-label">Status</label>
            <select name="is_active" id="uActive" class="form-select">
              <option value="1">Aktif</option>
              <option value="0">Nonaktif</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan User</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openUserModal() {
  document.getElementById('userModalTitle').textContent = 'Tambah Pengguna';
  document.getElementById('uId').value = '0';
  document.getElementById('uName').value = '';
  document.getElementById('uEmail').value = '';
  document.getElementById('uPhone').value = '';
  document.getElementById('uRole').value = '4';
  document.getElementById('uActive').value = '1';
  document.getElementById('uPass').value = '';
  document.getElementById('uPass').required = true;
  document.getElementById('uPassHint').textContent = '(Wajib)';
}
function editUser(u) {
  document.getElementById('userModalTitle').textContent = 'Edit Pengguna';
  document.getElementById('uId').value = u.id;
  document.getElementById('uName').value = u.name;
  document.getElementById('uEmail').value = u.email;
  document.getElementById('uPhone').value = u.phone || '';
  document.getElementById('uRole').value = u.role_id;
  document.getElementById('uActive').value = u.is_active;
  document.getElementById('uPass').value = '';
  document.getElementById('uPass').required = false;
  document.getElementById('uPassHint').textContent = '(Kosongkan jika tetap)';
  new bootstrap.Modal(document.getElementById('userModal')).show();
}
</script>
HTML;
endif;
require ROOT_PATH . '/includes/footer.php';
?>

