<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('roles.view');

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
$selectedRoleId = (int)($_GET['role_id'] ?? ($roles[0]['id'] ?? 1));

$selectedRole = null;
foreach ($roles as $r) {
    if ((int)$r['id'] === $selectedRoleId) {
        $selectedRole = $r;
        break;
    }
}
if (!$selectedRole && !empty($roles)) {
    $selectedRole = $roles[0];
    $selectedRoleId = (int)$selectedRole['id'];
}

// Ambil semua permissions dikelompokkan per module
$allPerms = $pdo->query("SELECT * FROM permissions ORDER BY id ASC")->fetchAll();
$matrix = [];
foreach ($allPerms as $p) {
    $matrix[$p['module']][$p['action']] = $p;
}

// Ambil permission milik role terpilih
$rpStmt = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role_id = ?");
$rpStmt->execute([$selectedRoleId]);
$rolePermIds = array_map('intval', $rpStmt->fetchAll(PDO::FETCH_COLUMN));

$moduleLabels = [
    'dashboard'  => 'Dashboard',
    'lapangan'   => 'Manajemen Lapangan',
    'jadwal'     => 'Jadwal & Tarif Harga',
    'booking'    => 'Booking Lapangan',
    'pembayaran' => 'Pembayaran & Verifikasi',
    'fasilitas'  => 'Fasilitas & Sewa Alat',
    'laporan'    => 'Laporan & Analitik',
    'users'      => 'Manajemen User',
    'roles'      => 'Role & Permission (RBAC)',
];

$isLockedSuperAdmin = ($selectedRole['slug'] ?? '') === 'super_admin';

$pageTitle = 'Manajemen Role & Permission';
$activeMenu = 'roles';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Role &amp; Permission</span>
    </div>
    <h1 class="sc-page-title">Manajemen Role &amp; Permission (RBAC)</h1>
    <p class="sc-page-subtitle">Atur matriks hak akses dinamis per peran. Perubahan disimpan secara real-time ke database.</p>
  </div>
  <?php if (can('roles.create')): ?>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRoleModal">
    <i class="bi bi-plus-lg"></i> Tambah Role Baru
  </button>
  <?php endif; ?>
</div>

<div class="row g-4">
  <!-- Daftar Role -->
  <div class="col-lg-3">
    <div class="sc-card p-3">
      <div class="small fw-bold text-uppercase text-muted px-2 mb-2" style="letter-spacing: 0.05em;">Pilih Role</div>
      <div class="list-group list-group-flush">
        <?php foreach ($roles as $r): ?>
        <a href="?role_id=<?= (int)$r['id'] ?>"
           class="list-group-item list-group-item-action rounded-3 border-0 mb-1 d-flex justify-content-between align-items-center <?= (int)$r['id'] === $selectedRoleId ? 'active bg-success text-white' : '' ?>">
          <div>
            <div class="fw-bold small"><?= e($r['name']) ?></div>
            <div class="opacity-75" style="font-size: 11px;"><?= e($r['slug']) ?></div>
          </div>
          <?php if ((int)$r['is_system'] === 1): ?>
            <i class="bi bi-shield-check"></i>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Matriks Permission -->
  <div class="col-lg-9">
    <div class="sc-card">
      <div class="sc-card-header">
        <div>
          <h5 class="sc-card-title">Matriks Hak Akses: <?= e($selectedRole['name']) ?></h5>
          <small class="text-muted"><?= e($selectedRole['description'] ?: 'Atur izin View, Create, Update, dan Delete untuk setiap modul.') ?></small>
        </div>
        <?php if (can('roles.update') && !$isLockedSuperAdmin): ?>
        <button type="button" class="btn btn-primary" id="saveMatrixBtn">
          <i class="bi bi-check2-circle"></i> Simpan Hak Akses
        </button>
        <?php elseif ($isLockedSuperAdmin): ?>
        <span class="badge bg-success-subtle text-success px-3 py-2"><i class="bi bi-lock-fill me-1"></i> Akses Penuh Terkunci</span>
        <?php endif; ?>
      </div>

      <?php if ($isLockedSuperAdmin): ?>
      <div class="alert alert-info m-3 mb-0 small rounded-3">
        <i class="bi bi-shield-lock-fill me-1"></i> Role <strong>Super Admin</strong> dilindungi oleh sistem dan tidak dapat dicabut hak aksesnya.
      </div>
      <?php endif; ?>

      <div class="sc-table-wrap p-3">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Modul</th>
              <th class="text-center">View (Lihat)</th>
              <th class="text-center">Create (Tambah)</th>
              <th class="text-center">Update (Ubah)</th>
              <th class="text-center">Delete (Hapus)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($matrix as $module => $actions): ?>
            <tr>
              <td>
                <div class="fw-bold"><?= e($moduleLabels[$module] ?? ucfirst($module)) ?></div>
                <small class="text-muted"><?= e($module) ?>.*</small>
              </td>
              <?php foreach (['view', 'create', 'update', 'delete'] as $act): ?>
              <td class="text-center">
                <?php if (isset($actions[$act])):
                  $perm = $actions[$act];
                  $checked = $isLockedSuperAdmin || in_array((int)$perm['id'], $rolePermIds, true);
                  $disabled = $isLockedSuperAdmin || !can('roles.update');
                ?>
                  <label class="sc-switch" data-bs-toggle="tooltip" title="<?= e($perm['name']) ?>">
                    <input type="checkbox"
                           class="js-perm-toggle"
                           value="<?= (int)$perm['id'] ?>"
                           <?= $checked ? 'checked' : '' ?>
                           <?= $disabled ? 'disabled' : '' ?>>
                    <span class="sc-switch-slider"></span>
                  </label>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if (can('roles.create')): ?>
<div class="modal fade" id="newRoleModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="<?= e(url('modules/roles/save_role.php')) ?>" class="modal-content">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Tambah Role Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Role</label>
          <input type="text" name="name" class="form-control" placeholder="Contoh: Staff Kebersihan / Manajer" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Deskripsi</label>
          <textarea name="description" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Buat Role</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
$saveUrl = json_encode(url('modules/roles/save_permissions.php'));
$csrfJson = json_encode(csrf_token());
$roleIdJson = json_encode($selectedRoleId);
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const saveBtn = document.getElementById('saveMatrixBtn');
  if (!saveBtn) return;

  async function savePermissions() {
    const selectedIds = Array.from(document.querySelectorAll('.js-perm-toggle:checked')).map(el => Number(el.value));
    const origHtml = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

    try {
      const res = await fetch({$saveUrl}, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': {$csrfJson}
        },
        body: JSON.stringify({
          role_id: {$roleIdJson},
          permission_ids: selectedIds,
          csrf_token: {$csrfJson}
        })
      });
      const data = await res.json();
      if (data.success) {
        window.scToast('success', data.message || 'Hak akses berhasil diperbarui!');
      } else {
        window.scToast('error', data.message || 'Gagal menyimpan hak akses.');
      }
    } catch (e) {
      window.scToast('error', 'Terjadi kesalahan jaringan.');
    } finally {
      saveBtn.disabled = false;
      saveBtn.innerHTML = origHtml;
    }
  }

  saveBtn.addEventListener('click', savePermissions);
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

