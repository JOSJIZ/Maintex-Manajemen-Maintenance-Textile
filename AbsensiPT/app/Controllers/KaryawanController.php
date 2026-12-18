<?php

namespace App\Controllers;

class KaryawanController extends BaseController
{
    public function index()
    {
        session();

        if (!isset($_SESSION['user'])) {
            return redirect()->to('/login.html?status=danger&msg=' . urlencode('Silakan login terlebih dahulu.'));
        }
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            return redirect()->to('/index.html?status=danger&msg=' . urlencode('Akses ditolak! Halaman Kelola Karyawan hanya untuk Admin.'));
        }

        $db             = \Config\Database::connect();
        $daftarKaryawan = $db->query('SELECT * FROM karyawan ORDER BY id_karyawan DESC')->getResultArray();

        $dataEdit = null;
        $editId   = $this->request->getGet('edit');
        if ($editId !== null) {
            $dataEdit = $db->query('SELECT * FROM karyawan WHERE id_karyawan = ?', [$editId])->getRowArray();
        }

        return view('karyawan', [
            'daftarKaryawan' => $daftarKaryawan,
            'dataEdit'       => $dataEdit,
        ]);
    }

    public function proses()
    {
        session();

        if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
            return redirect()->to('/index.html?status=danger&msg=' . urlencode('Akses ditolak! Hanya Admin yang dapat mengelola data karyawan.'));
        }

        $db = \Config\Database::connect();

        if ($this->request->getPost('tambah') !== null) {
            $nip          = trim((string) $this->request->getPost('nip'));
            $nama_lengkap = trim((string) $this->request->getPost('nama_lengkap'));
            $jabatan      = trim((string) $this->request->getPost('jabatan'));
            $departemen   = trim((string) $this->request->getPost('departemen'));
            $email        = trim((string) $this->request->getPost('email'));
            $password     = password_hash($nip, PASSWORD_DEFAULT);

            try {
                $db->query(
                    'INSERT INTO karyawan (nip, nama_lengkap, jabatan, departemen, email, password) VALUES (?, ?, ?, ?, ?, ?)',
                    [$nip, $nama_lengkap, $jabatan, $departemen, $email, $password]
                );
                $_SESSION['pesan'] = ['tipe' => 'success', 'teks' => "Karyawan $nama_lengkap ($nip) berhasil ditambahkan!"];
            } catch (\Throwable $e) {
                if ((int) $e->getCode() === 1062 || (int) $e->getCode() === 23000) {
                    $_SESSION['pesan'] = ['tipe' => 'danger', 'teks' => 'Gagal: NIP atau Email sudah terdaftar!'];
                } else {
                    $_SESSION['pesan'] = ['tipe' => 'danger', 'teks' => 'Terjadi kesalahan: ' . $e->getMessage()];
                }
            }
            return redirect()->to('/karyawan.php');
        }

        if ($this->request->getPost('edit') !== null) {
            $id_karyawan  = $this->request->getPost('id_karyawan');
            $nama_lengkap = trim((string) $this->request->getPost('nama_lengkap'));
            $jabatan      = trim((string) $this->request->getPost('jabatan'));
            $departemen   = trim((string) $this->request->getPost('departemen'));

            $db->query(
                'UPDATE karyawan SET nama_lengkap = ?, jabatan = ?, departemen = ? WHERE id_karyawan = ?',
                [$nama_lengkap, $jabatan, $departemen, $id_karyawan]
            );

            $_SESSION['pesan'] = ['tipe' => 'success', 'teks' => 'Data karyawan berhasil diperbarui!'];
            return redirect()->to('/karyawan.php');
        }

        return redirect()->to('/karyawan.php');
    }

    public function hapus()
    {
        session();

        if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
            return redirect()->to('/index.html?status=danger&msg=' . urlencode('Akses ditolak! Hanya Admin yang dapat mengelola data karyawan.'));
        }

        $id_karyawan = $this->request->getGet('hapus');
        if ($id_karyawan !== null) {
            $db = \Config\Database::connect();
            $db->query('DELETE FROM karyawan WHERE id_karyawan = ?', [$id_karyawan]);
            $_SESSION['pesan'] = ['tipe' => 'warning', 'teks' => 'Data karyawan beserta riwayat absensinya berhasil dihapus.'];
        }

        return redirect()->to('/karyawan.php');
    }
}