<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'pengguna';
$adminTitle = 'Kelola Pengguna — RimbaRent Admin';
$adminPageHeader = 'Daftar Akun Pengguna & Penyewa';

$users = $pdo->query("
    SELECT u.*, COUNT(p.id) AS total_sewa 
    FROM users u 
    LEFT JOIN penyewaan p ON p.user_id = u.id 
    GROUP BY u.id 
    ORDER BY u.role ASC, u.id ASC
")->fetchAll();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="admin-card">
  <div class="admin-card__head">
    <div>
      <h3 class="admin-card__title">Akun Terdaftar</h3>
      <p class="text-muted" style="font-size:var(--fs-xs);margin:4px 0 0;">
        Total <?= count($users) ?> akun terdaftar di sistem.
      </p>
    </div>
  </div>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Pengguna</th>
          <th>Email (Login)</th>
          <th>No. WhatsApp</th>
          <th>Role</th>
          <th>Status</th>
          <th>Total Transaksi</th>
          <th>Terdaftar</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div><b><?= e($u['nama']) ?></b></div>
              <small class="text-muted"><?= e($u['alamat'] ?: 'Belum ada alamat') ?></small>
            </td>
            <td><code><?= e($u['email']) ?></code></td>
            <td><?= e($u['no_wa']) ?></td>
            <td>
              <?php if ($u['role'] === 'admin'): ?>
                <span class="badge badge--busy">Admin</span>
              <?php else: ?>
                <span class="badge badge--ok">Penyewa</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int)$u['aktif'] === 1): ?>
                <span class="badge badge--ok"><span class="badge__dot"></span>Aktif</span>
              <?php else: ?>
                <span class="badge badge--maint"><span class="badge__dot"></span>Nonaktif</span>
              <?php endif; ?>
            </td>
            <td><strong><?= (int)$u['total_sewa'] ?> sewa</strong></td>
            <td><small><?= format_tanggal($u['created_at']) ?></small></td>
            <td>
              <?php if ($u['role'] === 'admin'): ?>
                <span class="text-muted" style="font-size:var(--fs-xs);">Akun Utama</span>
              <?php else: ?>
                <form action="<?= url('actions/admin/pengguna-status.php') ?>" method="POST" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <input type="hidden" name="aktif" value="<?= (int)$u['aktif'] === 1 ? 0 : 1 ?>">
                  <?php if ((int)$u['aktif'] === 1): ?>
                    <button class="btn btn--ghost btn--sm" style="color:oklch(45% 0.16 27);" type="submit" onclick="return confirm('Nonaktifkan akun <?= e(addslashes($u['nama'])) ?>? Pengguna tidak akan bisa login.')">
                      Nonaktifkan
                    </button>
                  <?php else: ?>
                    <button class="btn btn--ghost btn--sm" style="color:var(--forest);" type="submit">
                      Aktifkan
                    </button>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
