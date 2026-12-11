<?php

namespace App\Controllers;

class AuthController extends BaseController
{
    private const ADMIN_USERNAME = 'admin';
    private const ADMIN_PASSWORD = 'admin123';

    public function index()
    {
        return view('login');
    }

    public function handleGet()
    {
        session();

        if ($this->request->getGet('logout') !== null) {
            session()->destroy();
            $query = http_build_query([
                'status' => 'success',
                'msg'    => 'Anda berhasil logout.',
            ]);
            return redirect()->to('/login.html?' . $query);
        }

        if ($this->request->getGet('mode') === 'cek_session') {
            if (isset($_SESSION['user'])) {
                return $this->response->setJSON([
                    'logged_in' => true,
                    'user'      => $_SESSION['user'],
                ]);
            }
            return $this->response->setJSON(['logged_in' => false]);
        }

        return redirect()->to('/login.html');
    }

    public function login()
    {
        session();

        $username = trim((string) $this->request->getPost('nip'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            $query = http_build_query([
                'status' => 'danger',
                'msg'    => 'Email/Username dan Password wajib diisi!',
            ]);
            return redirect()->to('/login.html?' . $query);
        }

        if (strcasecmp($username, self::ADMIN_USERNAME) === 0 && $password === self::ADMIN_PASSWORD) {
            $_SESSION['user'] = [
                'id_karyawan'  => 0,
                'nip'          => self::ADMIN_USERNAME,
                'nama_lengkap' => 'Administrator',
                'role'         => 'admin',
            ];
            return redirect()->to('/index.html?login_ok=1');
        }

        try {
            $db   = \Config\Database::connect();
            $user = $db->query(
                'SELECT id_karyawan, nip, nama_lengkap, email, password, role, status_aktif FROM karyawan WHERE email = ? AND status_aktif = 1',
                [$username]
            )->getRowArray();

            if (!$user) {
                $query = http_build_query([
                    'status' => 'danger',
                    'msg'    => 'Email tidak terdaftar! Hanya akun yang dibuat oleh Admin yang dapat masuk.',
                ]);
                return redirect()->to('/login.html?' . $query);
            }

            if (!password_verify($password, $user['password'])) {
                $query = http_build_query([
                    'status' => 'danger',
                    'msg'    => 'Password salah! (Password default karyawan sesuai NIP masing-masing)',
                ]);
                return redirect()->to('/login.html?' . $query);
            }

            $_SESSION['user'] = [
                'id_karyawan'  => (int) $user['id_karyawan'],
                'nip'          => $user['nip'],
                'nama_lengkap' => $user['nama_lengkap'],
                'email'        => $user['email'],
                'role'         => $user['role'] ?? 'karyawan',
            ];

            return redirect()->to('/index.html?login_ok=1');
        } catch (\Throwable $e) {
            $query = http_build_query([
                'status' => 'danger',
                'msg'    => 'Kesalahan database: ' . $e->getMessage(),
            ]);
            return redirect()->to('/login.html?' . $query);
        }
    }
}