<?php
namespace App\Controllers;

class Maintex extends BaseController
{
    private function renderProtectedPage(string $page, array $allowedRoles = [])
    {
        $sessionUser = session()->get('maintex_user');
        $userId = (int)($sessionUser['id'] ?? 0);

        if ($userId <= 0) {
            return redirect()->to(base_url('login'));
        }

        $user = db_connect()
            ->table('users')
            ->select('id, name, email, role, is_blocked')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (!$user || (int)$user['is_blocked'] === 1) {
            session()->destroy();
            return redirect()->to(base_url('login'));
        }

        if ($allowedRoles && !in_array($user['role'], $allowedRoles, true)) {
            return redirect()->to(base_url('dashboard'));
        }

        return view($page, ['currentUser' => $user]);
    }

    public function login()
    {
        return view('login');
    }

    public function dashboard()
    {
        return $this->renderProtectedPage('dashboard');
    }

    public function keuangan()
    {
        return $this->renderProtectedPage('keuangan', ['admin', 'admin_gudang', 'operator']);
    }

    public function statistik()
    {
        return $this->renderProtectedPage('statistik', ['admin', 'viewer']);
    }

    public function laporan()
    {
        return $this->renderProtectedPage('laporan', ['admin']);
    }

    public function akun()
    {
        return $this->renderProtectedPage('akun', ['admin']);
    }
}