<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Karyawan - PT. Teuku Persada Makmur</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="company-header">
        <div class="company-name">PT. Teuku Persada Makmur</div>
        <div class="company-location">Manajemen Data Karyawan</div>
    </div>

    <div class="user-bar">
        <span>Login sebagai: <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap']) ?></strong> (Admin)</span>
        <a href="proses_login.php?logout=1" class="btn-logout">Logout</a>
    </div>

    <div class="nav-bar">
        <h2>Manajemen Data Karyawan</h2>
        <a href="index.html">&larr; Kembali ke Form Absensi</a>
    </div>

    <?php if (isset($_SESSION['pesan'])): ?>
        <div class="alert alert-<?= $_SESSION['pesan']['tipe'] ?>">
            <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
        </div>
        <?php unset($_SESSION['pesan']); ?>
    <?php endif; ?>

    <!-- FORM INPUT / EDIT KARYAWAN -->
    <div class="card">
        <h3><?= $dataEdit ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' ?></h3>
        <form action="proses_karyawan.php" method="POST">
            <?php if ($dataEdit): ?>
                <input type="hidden" name="id_karyawan" value="<?= $dataEdit['id_karyawan'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>NIP (Nomor Induk Pegawai)</label>
                    <input type="text" name="nip" required placeholder="Contoh: EMP003" 
                           value="<?= $dataEdit ? htmlspecialchars($dataEdit['nip']) : '' ?>" 
                           <?= $dataEdit ? 'readonly' : '' ?>>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required placeholder="Masukkan nama lengkap" 
                           value="<?= $dataEdit ? htmlspecialchars($dataEdit['nama_lengkap']) : '' ?>">
                </div>

                <div class="form-group">
                    <label>Jabatan</label>
                    <input type="text" name="jabatan" placeholder="Contoh: Staff Gudang" 
                           value="<?= $dataEdit ? htmlspecialchars($dataEdit['jabatan']) : '' ?>">
                </div>

                <div class="form-group">
                    <label>Departemen</label>
                    <input type="text" name="departemen" placeholder="Contoh: Logistik" 
                           value="<?= $dataEdit ? htmlspecialchars($dataEdit['departemen']) : '' ?>">
                </div>

                <?php if (!$dataEdit): ?>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="nama@perusahaan.com">
                </div>
                <?php endif; ?>
            </div>

            <?php if ($dataEdit): ?>
                <button type="submit" name="edit" class="btn-update">Simpan Perubahan</button>
                <a href="karyawan.php" class="btn-batal">Batal</a>
            <?php else: ?>
                <button type="submit" name="tambah" class="btn-simpan">+ Tambah Karyawan</button>
            <?php endif; ?>
        </form>
    </div>

    <!-- TABEL DAFTAR KARYAWAN -->
    <div class="card">
        <h3>Daftar Karyawan Terdaftar</h3>
        <table>
            <thead>
                <tr>
                    <th>NIP</th>
                    <th>Nama Lengkap</th>
                    <th>Jabatan</th>
                    <th>Departemen</th>
                    <th>Email</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($daftarKaryawan) > 0): ?>
                    <?php foreach ($daftarKaryawan as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['nip']) ?></td>
                            <td><?= htmlspecialchars($k['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($k['jabatan'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($k['departemen'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($k['email'] ?? '-') ?></td>
                            <td>
                                <a href="karyawan.php?edit=<?= $k['id_karyawan'] ?>" class="aksi-link edit-btn">Edit</a>
                                <a href="proses_karyawan.php?hapus=<?= $k['id_karyawan'] ?>" 
                                   class="aksi-link hapus-btn" 
                                   onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars($k['nama_lengkap']) ?>? Semua riwayat absensinya juga akan terhapus.')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center-muted">Belum ada data karyawan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>