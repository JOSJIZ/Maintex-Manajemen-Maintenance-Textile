<?php

namespace App\Controllers;

use DateTimeImmutable;
use PDO;
use Throwable;

class Api extends BaseController
{
    private function getPdo(): PDO
    {
        $dbConfig = config('Database')->default;
        $host     = $dbConfig['hostname'] ?? 'localhost';
        $dbname   = $dbConfig['database'] ?? 'maintex_db';
        $username = $dbConfig['username'] ?? 'root';
        $password = $dbConfig['password'] ?? '';
        $port     = $dbConfig['port'] ?? 3306;

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    private function saveUploadedPhoto(string $fieldName, string $prefix, string $uploadDir): ?string
    {
        if (empty($_FILES[$fieldName]['name']) || !is_uploaded_file($_FILES[$fieldName]['tmp_name'])) {
            return null;
        }
        $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            $ext = 'jpg';
        }
        $fileName = $prefix . '_' . date('Ymd_His') . '_' . random_int(1000, 9999) . '.' . $ext;
        $targetPath = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetPath)) {
            return 'uploads/' . $fileName;
        }
        return null;
    }

    private function ensureArrivalColumns(PDO $pdo): void
    {
        $columns = [
            'arrival_confirmed_by' => 'VARCHAR(120) DEFAULT NULL',
            'arrived_at' => 'DATETIME DEFAULT NULL',
        ];
        foreach ($columns as $col => $def) {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `component_purchases` LIKE :col");
            $stmt->execute(['col' => $col]);
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE `component_purchases` ADD COLUMN `{$col}` {$def}");
            }
        }
    }

    private function ensureAccountColumns(PDO $pdo): void
    {
        $columns = [
            'address'       => 'TEXT DEFAULT NULL',
            'phone'         => 'VARCHAR(40) DEFAULT NULL',
            'is_blocked'    => 'TINYINT(1) NOT NULL DEFAULT 0',
            'blocked_reason' => 'VARCHAR(500) DEFAULT NULL',
        ];

        foreach ($columns as $column => $definition) {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `users` LIKE :column");
            $stmt->execute(['column' => $column]);

            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE `users` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }

    private function ensureFeatureTables(PDO $pdo): void
    {
        $this->ensureAccountColumns($pdo);

        $pdo->exec("CREATE TABLE IF NOT EXISTS `active_sessions` (
            `session_hash` CHAR(64) NOT NULL PRIMARY KEY,
            `user_id` INT NOT NULL,
            `page` VARCHAR(255) NOT NULL DEFAULT '',
            `last_seen` DATETIME NOT NULL,
            KEY `idx_active_sessions_last_seen` (`last_seen`),
            KEY `idx_active_sessions_user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `machine_reports` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `machine_id` INT NOT NULL,
            `reporter_id` INT DEFAULT NULL,
            `reporter_name` VARCHAR(160) NOT NULL,
            `event_type` VARCHAR(80) NOT NULL,
            `machine_status` VARCHAR(40) DEFAULT NULL,
            `rpm` INT DEFAULT NULL,
            `kain_code` VARCHAR(120) DEFAULT NULL,
            `beam_code` VARCHAR(120) DEFAULT NULL,
            `pakan_code` VARCHAR(120) DEFAULT NULL,
            `duration_minutes` INT DEFAULT NULL,
            `reason` TEXT DEFAULT NULL,
            `created_at` DATETIME NOT NULL,
            KEY `idx_machine_reports_created_at` (`created_at`),
            KEY `idx_machine_reports_machine_id` (`machine_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmt = $pdo->query("SHOW COLUMNS FROM `machine_reports` LIKE 'machine_status'");
        if (!$stmt->fetch()) {
            $pdo->exec('ALTER TABLE `machine_reports` ADD COLUMN `machine_status` VARCHAR(40) DEFAULT NULL');
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS `fabric_exports` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `qty_meters` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `fabric_type` VARCHAR(120) NOT NULL,
            `fabric_code` VARCHAR(120) NOT NULL,
            `company_name` VARCHAR(190) NOT NULL,
            `country` VARCHAR(120) NOT NULL,
            `destination_address` TEXT NOT NULL,
            `notes` TEXT DEFAULT NULL,
            `status` VARCHAR(40) NOT NULL DEFAULT 'menunggu_konfirmasi',
            `requested_by` VARCHAR(160) NOT NULL,
            `confirmed_by` VARCHAR(160) DEFAULT NULL,
            `confirmed_at` DATETIME DEFAULT NULL,
            `exported_by` VARCHAR(160) DEFAULT NULL,
            `exported_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL,
            KEY `idx_fabric_exports_status` (`status`),
            KEY `idx_fabric_exports_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `machine_status_history` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `machine_id` INT NOT NULL,
            `status` VARCHAR(32) NOT NULL,
            `rpm` INT NOT NULL DEFAULT 0,
            `changed_at` DATETIME NOT NULL,
            KEY `idx_machine_status_history_machine_time` (`machine_id`, `changed_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmt = $pdo->query("SHOW COLUMNS FROM `machine_status_history` LIKE 'rpm'");
        if (!$stmt->fetch()) {
            $pdo->exec('ALTER TABLE `machine_status_history` ADD COLUMN `rpm` INT NOT NULL DEFAULT 0');
        }
    }

    private function currentUser(PDO $pdo): ?array
    {
        $session = session();
        $sessionUser = $session->get('maintex_user');
        $userId = (int)($sessionUser['id'] ?? 0);

        if ($userId <= 0) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT id, name, email, role, is_blocked FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || (int)$user['is_blocked'] === 1) {
            $session->destroy();
            return null;
        }

        return $user;
    }

    private function requireRole(array $user, array $roles): void
    {
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.'
            ]);
            exit;
        }
    }

    private function createLoginSession(array $user): array
    {
        $session = session();
        $session->regenerate(true);
        $session->set('maintex_user', [
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);

        unset($user['password'], $user['is_blocked'], $user['blocked_reason']);

        return $user;
    }

    private function getMachineRuntimeSummary(PDO $pdo, int $machineId): array
    {
        $now = new DateTimeImmutable();
        $cutoff = $now->modify('-24 hours');

        $firstSeenStmt = $pdo->prepare(
            'SELECT MIN(changed_at) FROM machine_status_history WHERE machine_id = ?'
        );
        $firstSeenStmt->execute([$machineId]);
        $firstSeenValue = $firstSeenStmt->fetchColumn();

        if (!$firstSeenValue) {
            return ['efficiency' => 0.0, 'downtime_hours' => 0.0];
        }

        $firstSeen = new DateTimeImmutable($firstSeenValue);
        $trackedStart = $firstSeen > $cutoff ? $firstSeen : $cutoff;
        $totalSeconds = max(0, $now->getTimestamp() - $trackedStart->getTimestamp());

        $historyStmt = $pdo->prepare(
            'SELECT status, changed_at
             FROM machine_status_history
             WHERE machine_id = ? AND changed_at < ?
             ORDER BY changed_at DESC, id DESC
             LIMIT 1'
        );
        $historyStmt->execute([$machineId, $cutoff->format('Y-m-d H:i:s')]);
        $previousEvent = $historyStmt->fetch();

        $historyStmt = $pdo->prepare(
            'SELECT status, changed_at
             FROM machine_status_history
             WHERE machine_id = ? AND changed_at >= ? AND changed_at <= ?
             ORDER BY changed_at, id'
        );
        $historyStmt->execute([
            $machineId,
            $cutoff->format('Y-m-d H:i:s'),
            $now->format('Y-m-d H:i:s')
        ]);
        $events = $historyStmt->fetchAll();
        if ($previousEvent) {
            array_unshift($events, $previousEvent);
        }

        $runningSeconds = 0;
        foreach ($events as $index => $event) {
            if ($event['status'] !== 'nyala') {
                continue;
            }

            $intervalStart = new DateTimeImmutable($event['changed_at']);
            $intervalEnd = isset($events[$index + 1])
                ? new DateTimeImmutable($events[$index + 1]['changed_at'])
                : $now;
            $overlapStart = $intervalStart > $trackedStart ? $intervalStart : $trackedStart;
            $overlapEnd = $intervalEnd < $now ? $intervalEnd : $now;
            $runningSeconds += max(0, $overlapEnd->getTimestamp() - $overlapStart->getTimestamp());
        }

        $efficiency = $totalSeconds > 0
            ? round($runningSeconds / $totalSeconds * 100, 1)
            : 0.0;

        return [
            'efficiency'     => $efficiency,
            'downtime_hours' => round(max(0, $totalSeconds - $runningSeconds) / 3600, 2),
        ];
    }

    public function index()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        try {
            $pdo = $this->getPdo();
            $this->ensureFeatureTables($pdo);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Koneksi database gagal: ' . $e->getMessage()
            ]);
            exit;
        }

        $uploadDir = FCPATH . 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $action = $_GET['action'] ?? $_POST['action'] ?? '';

        try {
            $publicActions = ['login'];
            $currentUser = null;

            if (!in_array($action, $publicActions, true)) {
                $currentUser = $this->currentUser($pdo);

                if (!$currentUser) {
                    http_response_code(401);
                    echo json_encode([
                        'status'  => 'error',
                        'message' => 'Sesi tidak valid. Silakan masuk kembali.',
                        'blocked' => true
                    ]);
                    exit;
                }
            }

            switch ($action) {

                // ==========================================
                // 1. AUTENTIKASI USER (LOGIN, REGISTER, OAUTH)
                // ==========================================
                case 'login':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $email = strtolower(trim($input['email'] ?? $input['username'] ?? ''));
                    $password = (string)($input['password'] ?? '');

                    if ($email === '') {
                        echo json_encode([
                            'status'  => 'error',
                            'field'   => 'email',
                            'message' => 'Email wajib diisi.'
                        ]);
                        exit;
                    }

                    if ($password === '') {
                        echo json_encode([
                            'status'  => 'error',
                            'field'   => 'password',
                            'message' => 'Password wajib diisi.'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = :email LIMIT 1");
                    $stmt->execute(['email' => $email]);
                    $user = $stmt->fetch();

                    if (!$user) {
                        echo json_encode([
                            'status'  => 'error',
                            'field'   => 'email',
                            'message' => 'Email tidak terdaftar di sistem.'
                        ]);
                        exit;
                    }

                    $stored = (string)($user['password'] ?? '');
                    $storedHash = password_get_info($stored);
                    $hasPasswordHash = $storedHash['algo'] !== null;
                    $validPass = $hasPasswordHash
                        ? password_verify($password, $stored)
                        : hash_equals($stored, $password);

                    if (!$validPass) {
                        echo json_encode([
                            'status'  => 'error',
                            'field'   => 'password',
                            'message' => 'Password salah.'
                        ]);
                        exit;
                    }

                    if ((int)($user['is_blocked'] ?? 0) === 1) {
                        http_response_code(403);
                        echo json_encode([
                            'status'  => 'error',
                            'field'   => 'email',
                            'message' => 'Akun ini diblokir. Hubungi Admin Utama.'
                        ]);
                        exit;
                    }

                    if ($hasPasswordHash && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
                    } elseif (!$hasPasswordHash) {
                        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
                    }

                    $user = $this->createLoginSession($user);
                    echo json_encode([
                        'status' => 'ok',
                        'user'   => $user
                    ]);
                    break;

                case 'register':
                case 'social_login':
                    http_response_code(403);
                    echo json_encode([
                        'status'  => 'error',
                        'message' => 'Pendaftaran mandiri dan login sosial dinonaktifkan. Hanya akun terdaftar yang dapat masuk.'
                    ]);
                    break;

                case 'logout':
                    $sessionHash = hash('sha256', session_id());
                    $pdo->prepare('DELETE FROM active_sessions WHERE session_hash = ?')->execute([$sessionHash]);
                    session()->destroy();
                    echo json_encode(['status' => 'ok']);
                    break;

                case 'heartbeat':
                    $page = substr(trim((string)($_POST['page'] ?? '')), 0, 255);
                    $sessionHash = hash('sha256', session_id());
                    $stmt = $pdo->prepare(
                        'INSERT INTO active_sessions (session_hash, user_id, page, last_seen)
                         VALUES (?, ?, ?, NOW())
                         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), page = VALUES(page), last_seen = NOW()'
                    );
                    $stmt->execute([$sessionHash, (int)$currentUser['id'], $page]);
                    $pdo->exec('DELETE FROM active_sessions WHERE last_seen < DATE_SUB(NOW(), INTERVAL 2 MINUTE)');
                    echo json_encode(['status' => 'ok', 'user' => $currentUser]);
                    break;

                case 'admin_reports':
                    $this->requireRole($currentUser, ['admin']);

                    $machineReports = $pdo->query(
                        "SELECT r.*, m.code AS machine_code, m.model AS machine_model, m.status AS current_machine_status
                         FROM machine_reports r
                         LEFT JOIN machines m ON m.id = r.machine_id
                         ORDER BY r.created_at DESC, r.id DESC"
                    )->fetchAll();
                    $purchaseReports = $pdo->query(
                        'SELECT id, component_name, qty, unit_price, total_cost, status,
                                requested_by, warehouse_admin_name, confirmed_by,
                                report_to_admin, reason, operator_note, warehouse_note,
                                admin_note, created_at
                         FROM component_purchases ORDER BY created_at DESC, id DESC'
                    )->fetchAll();

                    $grossFabric = (float)$pdo->query('SELECT COALESCE(SUM(COALESCE(total_kain, 0)), 0) FROM machines')->fetchColumn();
                    $exportedFabric = (float)$pdo->query("SELECT COALESCE(SUM(qty_meters), 0) FROM fabric_exports WHERE status = 'terekspor'")->fetchColumn();
                    $reservedFabric = (float)$pdo->query("SELECT COALESCE(SUM(qty_meters), 0) FROM fabric_exports WHERE status IN ('menunggu_konfirmasi', 'dikonfirmasi')")->fetchColumn();
                    $fabricExports = $pdo->query('SELECT * FROM fabric_exports ORDER BY created_at DESC, id DESC')->fetchAll();

                    echo json_encode([
                        'status'          => 'ok',
                        'machine_reports' => $machineReports,
                        'purchase_reports'=> $purchaseReports,
                        'fabric_exports'  => $fabricExports,
                        'fabric_summary'  => [
                            'gross_meters'     => round($grossFabric, 2),
                            'exported_meters'  => round($exportedFabric, 2),
                            'reserved_meters'  => round($reservedFabric, 2),
                            'available_meters' => round(max(0, $grossFabric - $exportedFabric), 2),
                        ]
                    ]);
                    break;

                case 'admin_accounts':
                    $this->requireRole($currentUser, ['admin']);
                    $accounts = $pdo->query(
                        'SELECT id, name, email, gender, address, phone, role,
                                is_blocked, blocked_reason
                         FROM users ORDER BY role, name, id'
                    )->fetchAll();
                    $activeSessions = $pdo->query(
                        "SELECT s.user_id, u.name, u.email, u.role, s.page, s.last_seen
                         FROM active_sessions s
                         INNER JOIN users u ON u.id = s.user_id
                         WHERE s.last_seen >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
                           AND u.is_blocked = 0
                         ORDER BY s.last_seen DESC"
                    )->fetchAll();

                    echo json_encode([
                        'status'          => 'ok',
                        'accounts'        => $accounts,
                        'active_sessions' => $activeSessions
                    ]);
                    break;

                case 'create_account':
                    $this->requireRole($currentUser, ['admin']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $name = trim((string)($input['name'] ?? ''));
                    $email = strtolower(trim((string)($input['email'] ?? '')));
                    $gender = trim((string)($input['gender'] ?? ''));
                    $address = trim((string)($input['address'] ?? ''));
                    $phone = trim((string)($input['phone'] ?? ''));
                    $role = trim((string)($input['role'] ?? ''));
                    $password = (string)($input['password'] ?? '');

                    if (
                        $name === '' ||
                        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                        !in_array($role, ['admin', 'admin_gudang', 'operator', 'viewer'], true) ||
                        strlen($password) < 8
                    ) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Nama, email valid, peran, dan kata sandi minimal 8 karakter wajib diisi.'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        http_response_code(409);
                        echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar.']);
                        exit;
                    }

                    $stmt = $pdo->prepare(
                        'INSERT INTO users (name, email, gender, address, phone, password, role, is_blocked)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
                    );
                    $stmt->execute([
                        $name,
                        $email,
                        $gender,
                        $address,
                        $phone,
                        password_hash($password, PASSWORD_DEFAULT),
                        $role
                    ]);

                    echo json_encode(['status' => 'ok', 'message' => 'Akun berhasil didaftarkan.']);
                    break;

                case 'update_account':
                    $this->requireRole($currentUser, ['admin']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $id = (int)($input['id'] ?? 0);
                    $name = trim((string)($input['name'] ?? ''));
                    $email = strtolower(trim((string)($input['email'] ?? '')));
                    $gender = trim((string)($input['gender'] ?? ''));
                    $address = trim((string)($input['address'] ?? ''));
                    $phone = trim((string)($input['phone'] ?? ''));
                    $role = trim((string)($input['role'] ?? ''));
                    $password = (string)($input['password'] ?? '');

                    if (
                        $id <= 0 ||
                        $name === '' ||
                        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                        !in_array($role, ['admin', 'admin_gudang', 'operator', 'viewer'], true) ||
                        ($password !== '' && strlen($password) < 8)
                    ) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Data akun tidak valid; kata sandi baru harus minimal 8 karakter.'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $existing = $stmt->fetch();
                    if (!$existing) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Akun tidak ditemukan.']);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ? LIMIT 1');
                    $stmt->execute([$email, $id]);
                    if ($stmt->fetch()) {
                        http_response_code(409);
                        echo json_encode(['status' => 'error', 'message' => 'Email sudah digunakan akun lain.']);
                        exit;
                    }

                    if ($existing['role'] === 'admin' && $role !== 'admin') {
                        $activeAdmins = (int)$pdo->query(
                            'SELECT COUNT(*) FROM users WHERE role = "admin" AND is_blocked = 0'
                        )->fetchColumn();
                        if ($activeAdmins <= 1) {
                            http_response_code(409);
                            echo json_encode(['status' => 'error', 'message' => 'Setidaknya satu Admin Utama harus tetap aktif.']);
                            exit;
                        }
                    }

                    $sql = 'UPDATE users SET name = ?, email = ?, gender = ?, address = ?, phone = ?, role = ?';
                    $params = [$name, $email, $gender, $address, $phone, $role];
                    if ($password !== '') {
                        $sql .= ', password = ?';
                        $params[] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    $sql .= ' WHERE id = ?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);

                    echo json_encode(['status' => 'ok', 'message' => 'Data akun berhasil diperbarui.']);
                    break;

                case 'delete_account':
                case 'block_account':
                case 'unblock_account':
                    $this->requireRole($currentUser, ['admin']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $id = (int)($input['id'] ?? 0);
                    $reason = trim((string)($input['reason'] ?? ''));

                    if ($id <= 0 || $id === (int)$currentUser['id']) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'Akun tidak valid atau Anda tidak dapat mengubah akun sendiri.']);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $target = $stmt->fetch();
                    if (!$target) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Akun tidak ditemukan.']);
                        exit;
                    }

                    if ($action === 'block_account' && $target['role'] === 'admin') {
                        http_response_code(403);
                        echo json_encode(['status' => 'error', 'message' => 'Akun Admin Utama tidak dapat diblokir. Anda hanya dapat mengedit atau menghapusnya.']);
                        exit;
                    }

                    if ($action === 'delete_account') {
                        $pdo->prepare('DELETE FROM active_sessions WHERE user_id = ?')->execute([$id]);
                        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                        $message = 'Akun berhasil dihapus.';
                    } elseif ($action === 'block_account') {
                        $pdo->prepare('UPDATE users SET is_blocked = 1, blocked_reason = ? WHERE id = ?')
                            ->execute([$reason !== '' ? $reason : 'Diblokir oleh Admin Utama', $id]);
                        $pdo->prepare('DELETE FROM active_sessions WHERE user_id = ?')->execute([$id]);
                        $message = 'Akun diblokir dan semua sesi aktifnya dihentikan.';
                    } else {
                        $pdo->prepare('UPDATE users SET is_blocked = 0, blocked_reason = NULL WHERE id = ?')
                            ->execute([$id]);
                        $message = 'Blokir akun berhasil dibuka.';
                    }

                    echo json_encode(['status' => 'ok', 'message' => $message]);
                    break;

                case 'get_machine_reports':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator']);
                    $reports = $pdo->query(
                        "SELECT r.*, m.code AS machine_code, m.model AS machine_model
                         FROM machine_reports r
                         LEFT JOIN machines m ON m.id = r.machine_id
                         ORDER BY r.created_at DESC, r.id DESC"
                    )->fetchAll();
                    echo json_encode(['status' => 'ok', 'machine_reports' => $reports]);
                    break;

                case 'machine_statistics':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator', 'viewer']);
                    $mode = (string)($_GET['mode'] ?? 'weekly');
                    if (!in_array($mode, ['weekly', 'monthly'], true)) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'Periode statistik tidak valid.']);
                        exit;
                    }

                    $machines = $pdo->query('SELECT id, rpm, status FROM machines ORDER BY id')->fetchAll();
                    $now = new DateTimeImmutable();
                    $monthBase = $now->modify('first day of this month')->setTime(0, 0);
                    $monthNames = [
                        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                    ];
                    $periods = [];

                    for ($offset = 5; $offset >= 0; $offset--) {
                        if ($mode === 'weekly') {
                            $reference = $now->modify("-{$offset} weeks");
                            $start = $reference->modify('monday this week')->setTime(0, 0);
                            $end = $start->modify('+1 week');
                            $key = $start->format('o-\WW');
                            $label = 'Minggu (' . $start->format('d M') . ' - ' . $end->modify('-1 day')->format('d M Y') . ')';
                        } else {
                            $start = $monthBase->modify("-{$offset} months");
                            $end = $start->modify('+1 month');
                            $key = $start->format('Y-m');
                            $label = $monthNames[(int)$start->format('n') - 1] . ' ' . $start->format('Y');
                        }

                        $periods[] = [
                            'key'            => $key,
                            'label'          => $label,
                            'start'          => $start,
                            'end'            => $end > $now ? $now : $end,
                            'runningSeconds' => 0,
                            'totalSeconds'   => 0,
                            'production'     => 0.0,
                            'efficiency'     => 0.0,
                        ];
                    }

                    if ($periods && $machines) {
                        $earliest = $periods[0]['start']->format('Y-m-d H:i:s');
                        $latest = $periods[count($periods) - 1]['end']->format('Y-m-d H:i:s');
                        foreach ($machines as $machine) {
                            $stmt = $pdo->prepare(
                                'SELECT id FROM machine_status_history WHERE machine_id = ? LIMIT 1'
                            );
                            $stmt->execute([(int)$machine['id']]);
                            if (!$stmt->fetch()) {
                                $pdo->prepare(
                                    'INSERT INTO machine_status_history (machine_id, status, rpm, changed_at) VALUES (?, ?, ?, NOW())'
                                )->execute([
                                    (int)$machine['id'],
                                    (string)$machine['status'],
                                    (int)$machine['rpm']
                                ]);
                            }
                        }

                        $historyStmt = $pdo->prepare(
                            'SELECT h.id, h.machine_id, h.status, h.rpm, h.changed_at
                             FROM machine_status_history h
                             WHERE h.changed_at >= ? AND h.changed_at <= ?
                             UNION ALL
                             SELECT h.id, h.machine_id, h.status, h.rpm, h.changed_at
                             FROM machine_status_history h
                             INNER JOIN (
                                 SELECT machine_id, MAX(changed_at) AS changed_at
                                 FROM machine_status_history
                                 WHERE changed_at < ?
                                 GROUP BY machine_id
                             ) previous ON previous.machine_id = h.machine_id
                                       AND previous.changed_at = h.changed_at
                             ORDER BY machine_id, changed_at, id'
                        );
                        $historyStmt->execute([$earliest, $latest, $earliest]);
                        $historyByMachine = [];
                        foreach ($historyStmt->fetchAll() as $event) {
                            $historyByMachine[(int)$event['machine_id']][] = [
                                'status' => (string)$event['status'],
                                'rpm'    => (int)$event['rpm'],
                                'time'   => new DateTimeImmutable($event['changed_at']),
                            ];
                        }

                        $coverageStmt = $pdo->query(
                            'SELECT machine_id, MIN(changed_at) AS first_seen
                             FROM machine_status_history GROUP BY machine_id'
                        );
                        $firstSeenByMachine = [];
                        foreach ($coverageStmt->fetchAll() as $coverage) {
                            $firstSeenByMachine[(int)$coverage['machine_id']] = new DateTimeImmutable($coverage['first_seen']);
                        }

                        foreach ($machines as $machine) {
                            $machineId = (int)$machine['id'];
                            $events = $historyByMachine[$machineId] ?? [];
                            if (!$events) {
                                continue;
                            }

                            $firstSeen = $firstSeenByMachine[$machineId] ?? $events[0]['time'];
                            foreach ($periods as &$period) {
                                $coverageStart = $firstSeen > $period['start'] ? $firstSeen : $period['start'];
                                $coverageEnd = $now < $period['end'] ? $now : $period['end'];
                                $period['totalSeconds'] += max(
                                    0,
                                    $coverageEnd->getTimestamp() - $coverageStart->getTimestamp()
                                );
                            }
                            unset($period);

                            foreach ($events as $index => $event) {
                                $intervalStart = $event['time'];
                                $intervalEnd = $events[$index + 1]['time'] ?? $now;

                                if ($event['status'] !== 'nyala') {
                                    continue;
                                }

                                $eventRpm = $event['rpm'] > 0 ? $event['rpm'] : (int)$machine['rpm'];
                                $runningRate = max(0, $eventRpm) / 1000 * (220 / 18000);
                                foreach ($periods as &$period) {
                                    $overlapStart = $intervalStart > $period['start'] ? $intervalStart : $period['start'];
                                    $overlapEnd = $intervalEnd < $period['end'] ? $intervalEnd : $period['end'];
                                    $seconds = max(0, $overlapEnd->getTimestamp() - $overlapStart->getTimestamp());
                                    $period['runningSeconds'] += $seconds;
                                    $period['production'] += $seconds * $runningRate;
                                }
                                unset($period);
                            }
                        }

                    }

                    $exportedRows = $pdo->query(
                        "SELECT qty_meters, exported_at FROM fabric_exports WHERE status = 'terekspor' AND exported_at IS NOT NULL"
                    )->fetchAll();

                    foreach ($periods as &$period) {
                        $periodExported = 0.0;
                        foreach ($exportedRows as $exRow) {
                            $exTime = new DateTimeImmutable($exRow['exported_at']);
                            if ($exTime >= $period['start'] && $exTime <= $period['end']) {
                                $periodExported += (float)$exRow['qty_meters'];
                            }
                        }
                        $period['exported_meters'] = round($periodExported, 2);
                        $period['efficiency'] = $period['totalSeconds'] > 0
                            ? round($period['runningSeconds'] / $period['totalSeconds'] * 100, 1)
                            : 0;
                        $period['production'] = round($period['production'], 2);
                        unset($period['start'], $period['end']);
                    }
                    unset($period);

                    if ($currentUser['role'] === 'viewer') {
                        $periods = array_map(static function (array $period): array {
                            return [
                                'key'        => $period['key'],
                                'label'      => $period['label'],
                                'efficiency' => $period['efficiency'],
                                'production' => $period['production'],
                            ];
                        }, $periods);
                    }

                    echo json_encode([
                        'status'   => 'ok',
                        'periods'  => $periods,
                        'machines' => $currentUser['role'] === 'viewer' ? null : count($machines)
                    ]);
                    break;

                case 'report_operator':
                    $this->requireRole($currentUser, ['admin', 'operator']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $machineId = (int)($input['id'] ?? 0);
                    $event = trim((string)($input['event_type'] ?? ''));
                    $reason = trim((string)($input['reason'] ?? ''));

                    if ($machineId <= 0 || $event === '') {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'Mesin dan jenis laporan wajib dipilih.']);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT id, status, rpm FROM machines WHERE id = ? LIMIT 1');
                    $stmt->execute([$machineId]);
                    $machine = $stmt->fetch();
                    if (!$machine) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Mesin tidak ditemukan.']);
                        exit;
                    }

                    $machineStatus = trim((string)($input['machine_status'] ?? ''));
                    if ($machineStatus === '') {
                        $machineStatus = (string)$machine['status'];
                    }

                    $stmt = $pdo->prepare(
                        'INSERT INTO machine_reports
                            (machine_id, reporter_id, reporter_name, event_type, machine_status, rpm, kain_code,
                             beam_code, pakan_code, duration_minutes, reason, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
                    );
                    $stmt->execute([
                        $machineId,
                        (int)$currentUser['id'],
                        $currentUser['name'],
                        $event,
                        $machineStatus,
                        isset($input['rpm']) ? (int)$input['rpm'] : (int)$machine['rpm'],
                        trim((string)($input['kain_code'] ?? '')),
                        trim((string)($input['beam_code'] ?? '')),
                        trim((string)($input['pakan_code'] ?? '')),
                        isset($input['duration_minutes']) ? max(0, (int)$input['duration_minutes']) : null,
                        $reason
                    ]);

                    $newRpm = isset($input['rpm']) ? (int)$input['rpm'] : (int)$machine['rpm'];
                    $pdo->prepare(
                        'UPDATE machines SET rpm = ?, kain_code = ?, beam_code = ?, pakan_code = ? WHERE id = ?'
                    )->execute([
                        $newRpm,
                        trim((string)($input['kain_code'] ?? '')),
                        trim((string)($input['beam_code'] ?? '')),
                        trim((string)($input['pakan_code'] ?? '')),
                        $machineId
                    ]);

                    if ($newRpm !== (int)$machine['rpm']) {
                        $pdo->prepare(
                            'INSERT INTO machine_status_history (machine_id, status, rpm, changed_at) VALUES (?, ?, ?, NOW())'
                        )->execute([$machineId, $machine['status'], $newRpm]);
                    }

                    echo json_encode(['status' => 'ok', 'message' => 'Laporan mesin tersimpan.']);
                    break;

                // ==========================================
                // 2. MESIN TENUN (GET & UPDATE)
                // ==========================================
                case 'get_machines':
                    $machines = $pdo->query("SELECT * FROM machines ORDER BY id ASC")->fetchAll();
                    foreach ($machines as $machine) {
                        $stmt = $pdo->prepare(
                            'SELECT id FROM machine_status_history WHERE machine_id = ? LIMIT 1'
                        );
                        $stmt->execute([(int)$machine['id']]);
                        if (!$stmt->fetch()) {
                            $pdo->prepare(
                                'INSERT INTO machine_status_history (machine_id, status, rpm, changed_at) VALUES (?, ?, ?, NOW())'
                            )->execute([
                                (int)$machine['id'],
                                (string)$machine['status'],
                                (int)$machine['rpm']
                            ]);
                        }
                    }
                    foreach ($machines as &$machine) {
                        $runtimeSummary = $this->getMachineRuntimeSummary($pdo, (int)$machine['id']);
                        $machine['efficiency'] = $runtimeSummary['efficiency'];
                        $machine['downtime_hours'] = $runtimeSummary['downtime_hours'];
                    }
                    unset($machine);
                    echo json_encode([
                        'status'   => 'ok',
                        'machines' => $machines
                    ]);
                    break;

                case 'update_machine':
                    $this->requireRole($currentUser, ['admin', 'operator']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $id         = (int)($input['id'] ?? 0);
                    $status     = trim($input['status'] ?? '');
                    $rpm        = isset($input['rpm']) ? (int)$input['rpm'] : null;
                    $efficiency = isset($input['efficiency']) ? (float)$input['efficiency'] : null;

                    if ($id <= 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID mesin tidak valid.']);
                        exit;
                    }

                    if ($status !== '' && !in_array($status, ['nyala', 'maintenance', 'mati'], true)) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'Status mesin tidak valid.']);
                        exit;
                    }

                    $previousStmt = $pdo->prepare('SELECT status, rpm FROM machines WHERE id = ? LIMIT 1');
                    $previousStmt->execute([$id]);
                    $previousMachine = $previousStmt->fetch();
                    if (!$previousMachine) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Mesin tidak ditemukan.']);
                        exit;
                    }

                    $fields = [];
                    $params = [];
                    if ($status !== '') {
                        $fields[] = "status = ?";
                        $params[] = $status;
                    }
                    if ($rpm !== null) {
                        $fields[] = "rpm = ?";
                        $params[] = $rpm;
                    }
                    if ($efficiency !== null) {
                        $fields[] = "efficiency = ?";
                        $params[] = $efficiency;
                    }

                    if (!empty($fields)) {
                        $params[] = $id;
                        $sql = "UPDATE machines SET " . implode(', ', $fields) . " WHERE id = ?";
                        $pdo->prepare($sql)->execute($params);
                    }

                    $nextStatus = $status !== '' ? $status : $previousMachine['status'];
                    $nextRpm = $rpm !== null ? $rpm : (int)$previousMachine['rpm'];
                    if ($nextStatus !== $previousMachine['status'] || $nextRpm !== (int)$previousMachine['rpm']) {
                        $pdo->prepare(
                            'INSERT INTO machine_status_history (machine_id, status, rpm, changed_at) VALUES (?, ?, ?, NOW())'
                        )->execute([$id, $nextStatus, $nextRpm]);
                    }

                    echo json_encode(['status' => 'ok', 'message' => 'Data mesin diperbarui.']);
                    break;

                case 'update_admin':
                    $this->requireRole($currentUser, ['admin']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $id = (int)($input['id'] ?? 0);
                    $status = trim((string)($input['status'] ?? ''));
                    if ($id <= 0 || !in_array($status, ['nyala', 'maintenance', 'mati'], true)) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID atau status mesin tidak valid.']);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT status, rpm FROM machines WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $previousMachine = $stmt->fetch();
                    if (!$previousMachine) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Mesin tidak ditemukan.']);
                        exit;
                    }

                    $stmt = $pdo->prepare(
                        'UPDATE machines SET model = ?, status = ?, kain_code = ?, pakan_code = ?,
                         beam_code = ?, rpm = ?, total_kain = ?, kain_proses = ?,
                         beam_diproses = ?, keterangan = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        trim((string)($input['model'] ?? '')),
                        $status,
                        trim((string)($input['kain_code'] ?? '')),
                        trim((string)($input['pakan_code'] ?? '')),
                        trim((string)($input['beam_code'] ?? '')),
                        max(0, (int)($input['rpm'] ?? 0)),
                        max(0, (float)($input['total_kain'] ?? 0)),
                        max(0, (float)($input['kain_proses'] ?? 0)),
                        max(0, (float)($input['beam_diproses'] ?? 0)),
                        trim((string)($input['keterangan'] ?? '')),
                        $id
                    ]);

                    $newRpm = max(0, (int)($input['rpm'] ?? 0));
                    if ($status !== $previousMachine['status'] || $newRpm !== (int)$previousMachine['rpm']) {
                        $pdo->prepare(
                            'INSERT INTO machine_status_history (machine_id, status, rpm, changed_at) VALUES (?, ?, ?, NOW())'
                        )->execute([$id, $status, $newRpm]);
                    }

                    echo json_encode(['status' => 'ok', 'message' => 'Data mesin diperbarui.']);
                    break;

                case 'auto_progress':
                    $this->requireRole($currentUser, ['admin', 'operator']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: [];
                    $id = (int)($input['id'] ?? 0);
                    if ($id <= 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID mesin tidak valid.']);
                        exit;
                    }

                    $stmt = $pdo->prepare(
                        'UPDATE machines SET total_kain = ?, kain_proses = ?, beam_diproses = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        max(0, (float)($input['total_kain'] ?? 0)),
                        max(0, (float)($input['kain_proses'] ?? 0)),
                        max(0, (float)($input['beam_diproses'] ?? 0)),
                        $id
                    ]);
                    echo json_encode(['status' => 'ok', 'message' => 'Progres produksi tersimpan.']);
                    break;

                // ==========================================
                // 3. STOK KOMPONEN (TAMBAH & UPDATE)
                // ==========================================
                case 'add_component':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $code       = trim($_POST['code'] ?? '');
                    $name       = trim($_POST['name'] ?? '');
                    $stock      = (int)($_POST['stock'] ?? 0);
                    $unit_price = (int)($_POST['unit_price'] ?? 0);

                    if ($code === '' || $name === '' || $unit_price < 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'Kode, nama komponen, dan harga satuan wajib diisi.']);
                        exit;
                    }

                    $photoUrl = $this->saveUploadedPhoto('photo', 'cmp', $uploadDir);
                    $stmt = $pdo->prepare("INSERT INTO components (code, name, stock, unit_price, photo_url, updated_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$code, $name, $stock, $unit_price, $photoUrl]);

                    echo json_encode(['status' => 'ok', 'message' => 'Komponen baru ditambahkan ke stok.']);
                    break;

                case 'update_stock':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $id    = (int)($_POST['id'] ?? 0);
                    $stock = (int)($_POST['stock'] ?? 0);

                    if ($id <= 0 || $stock < 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID komponen atau jumlah stok tidak valid.']);
                        exit;
                    }

                    $pdo->prepare("UPDATE components SET stock = ?, updated_at = NOW() WHERE id = ?")->execute([$stock, $id]);
                    echo json_encode(['status' => 'ok', 'message' => 'Stok komponen diperbarui.']);
                    break;

                // ==========================================
                // 4. KEUANGAN, PEMBELIAN & KOMPONEN RUSAK
                // ==========================================
                case 'get_finance':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator']);
                    $components = $pdo->query("SELECT * FROM components ORDER BY id DESC")->fetchAll();
                    $purchases  = $pdo->query("SELECT * FROM component_purchases ORDER BY id DESC")->fetchAll();
                    $damaged    = $pdo->query("SELECT * FROM damaged_components ORDER BY id DESC")->fetchAll();

                    echo json_encode([
                        'status'     => 'ok',
                        'components' => $components,
                        'purchases'  => $purchases,
                        'damaged'    => $damaged
                    ]);
                    break;

                case 'add_purchase':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator']);
                    $component_name = trim($_POST['component_name'] ?? '');
                    $qty            = (int)($_POST['qty'] ?? 0);
                    $unit_price     = (int)($_POST['unit_price'] ?? 0);
                    $total_cost     = (int)($_POST['total_cost'] ?? ($qty * $unit_price));
                    $reason         = trim($_POST['reason'] ?? '');
                    $operator_note  = trim($_POST['operator_note'] ?? '');
                    $requested_by   = $currentUser['name'];

                    if (
                        $component_name === '' ||
                        $qty <= 0 ||
                        $unit_price <= 0 ||
                        $operator_note === '' ||
                        $requested_by === ''
                    ) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Nama barang, jumlah, harga satuan, nama pelapor, dan keterangan wajib diisi!'
                        ]);
                        exit;
                    }

                    if ($total_cost <= 0) {
                        $total_cost = $qty * $unit_price;
                    }

                    $photoUrl = $this->saveUploadedPhoto('photo', 'pr', $uploadDir);

                    $stmt = $pdo->prepare("INSERT INTO component_purchases
                        (component_name, qty, unit_price, total_cost, reason, operator_note, photo_url, status, requested_by, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pengajuan', ?, NOW())");
                    $stmt->execute([
                        $component_name,
                        $qty,
                        $unit_price,
                        $total_cost,
                        $reason !== '' ? $reason : $operator_note,
                        $operator_note,
                        $photoUrl,
                        $requested_by
                    ]);

                    echo json_encode(['status' => 'ok', 'message' => 'Pengajuan pembelian berhasil disimpan.']);
                    break;

                case 'approve_warehouse_purchase':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $id             = (int)($_POST['id'] ?? 0);
                    $warehouse_name = $currentUser['name'];
                    $warehouse_note = trim($_POST['warehouse_note'] ?? '');

                    if ($id <= 0 || $warehouse_name === '' || $warehouse_note === '') {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Nama Admin Gudang yang menyetujui dan keterangan wajib diisi!'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare("UPDATE component_purchases
                        SET warehouse_admin_name = ?,
                            confirmed_by = ?,
                            warehouse_note = ?
                        WHERE id = ?");
                    $stmt->execute([$warehouse_name, $warehouse_name, $warehouse_note, $id]);

                    echo json_encode(['status' => 'ok', 'message' => 'Pengajuan disetujui oleh Admin Gudang.']);
                    break;

                case 'confirm_arrival':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $id           = (int)($input['id'] ?? 0);
                    $confirmed_by = $currentUser['name'];

                    if ($id <= 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID pengajuan tidak valid.']);
                        exit;
                    }

                    $this->ensureArrivalColumns($pdo);

                    $pdo->beginTransaction();

                    $stmtGet = $pdo->prepare("SELECT * FROM component_purchases WHERE id = ? LIMIT 1");
                    $stmtGet->execute([$id]);
                    $pr = $stmtGet->fetch();

                    if (!$pr) {
                        $pdo->rollBack();
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Data pengajuan pembelian tidak ditemukan.']);
                        exit;
                    }

                    if (!empty($pr['arrived_at']) || strtolower((string)($pr['status'] ?? '')) === 'tiba') {
                        $pdo->rollBack();
                        echo json_encode(['status' => 'error', 'message' => 'Komponen ini sudah dikonfirmasi tiba.']);
                        exit;
                    }

                    $compName = trim((string)($pr['component_name'] ?? $input['component_name'] ?? ''));
                    $qty = max(1, (int)($pr['qty'] ?? $input['qty'] ?? 1));
                    $unitPrice = max(0, (int)($pr['unit_price'] ?? $input['unit_price'] ?? 0));
                    if ($unitPrice === 0 && (int)($pr['total_cost'] ?? 0) > 0) {
                        $unitPrice = (int)floor((int)$pr['total_cost'] / $qty);
                    }

                    $stmtUpd = $pdo->prepare("UPDATE component_purchases
                        SET status = 'tiba',
                            arrival_confirmed_by = ?,
                            arrived_at = NOW()
                        WHERE id = ?");
                    $stmtUpd->execute([$confirmed_by, $id]);

                    $stmtFind = $pdo->prepare("SELECT id, stock, unit_price FROM components WHERE LOWER(name) = LOWER(?) LIMIT 1");
                    $stmtFind->execute([$compName]);
                    $existing = $stmtFind->fetch();

                    if ($existing) {
                        $newStock = (int)$existing['stock'] + $qty;
                        $newPrice = $unitPrice > 0 ? $unitPrice : (int)$existing['unit_price'];
                        $pdo->prepare("UPDATE components SET stock = ?, unit_price = ?, updated_at = NOW() WHERE id = ?")
                            ->execute([$newStock, $newPrice, (int)$existing['id']]);
                    } else {
                        $prefixCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $compName), 0, 6));
                        if ($prefixCode === '') {
                            $prefixCode = 'CMP';
                        }
                        $code = 'CMP-' . $prefixCode . '-' . $id;
                        $photoUrl = (string)($pr['photo_url'] ?? '');
                        $pdo->prepare("INSERT INTO components (code, name, stock, unit_price, photo_url, updated_at) VALUES (?, ?, ?, ?, ?, NOW())")
                            ->execute([$code, $compName, $qty, $unitPrice, $photoUrl]);
                    }

                    $pdo->commit();

                    echo json_encode([
                        'status'  => 'ok',
                        'message' => 'Komponen tiba dikonfirmasi dan stok gudang bertambah ' . $qty . ' pcs.'
                    ]);
                    break;

                case 'report_to_admin_purchase':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $id             = (int)($_POST['id'] ?? 0);
                    $warehouse_name = $currentUser['name'];
                    $report_note    = trim($_POST['report_to_admin'] ?? '');
                    $admin_note     = trim($_POST['admin_note'] ?? $report_note);

                    if ($id <= 0 || $warehouse_name === '' || $report_note === '') {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Nama Admin Gudang dan keterangan laporan ke Admin Utama wajib diisi!'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare("UPDATE component_purchases
                        SET warehouse_admin_name = COALESCE(NULLIF(warehouse_admin_name, ''), ?),
                            confirmed_by = COALESCE(NULLIF(confirmed_by, ''), ?),
                            report_to_admin = ?,
                            admin_note = ?
                        WHERE id = ?");
                    $stmt->execute([$warehouse_name, $warehouse_name, $report_note, $admin_note, $id]);

                    echo json_encode(['status' => 'ok', 'message' => 'Laporan pengajuan diteruskan ke Admin Utama.']);
                    break;

                case 'add_damaged':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator']);
                    $component_name = trim($_POST['component_name'] ?? '');
                    $qty            = (int)($_POST['qty'] ?? 0);
                    $unit_price     = (int)($_POST['unit_price'] ?? 0);
                    $total_loss     = $qty * $unit_price;
                    $cause          = trim($_POST['cause'] ?? '');
                    $usage_duration = trim($_POST['usage_duration'] ?? '');
                    $keterangan     = trim($_POST['keterangan'] ?? '');
                    $reported_by    = $currentUser['name'];

                    if (
                        $component_name === '' ||
                        $qty <= 0 ||
                        $usage_duration === '' ||
                        $keterangan === '' ||
                        $reported_by === ''
                    ) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Semua field termasuk nama pelapor dan keterangan kerusakan wajib diisi!'
                        ]);
                        exit;
                    }

                    $photoUrl = $this->saveUploadedPhoto('photo', 'dm', $uploadDir);

                    $stmt = $pdo->prepare("INSERT INTO damaged_components
                        (component_name, qty, unit_price, total_loss, cause, usage_duration, keterangan, photo_url, reported_by, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'proses', NOW())");
                    $stmt->execute([
                        $component_name,
                        $qty,
                        $unit_price,
                        $total_loss,
                        $cause !== '' ? $cause : $keterangan,
                        $usage_duration,
                        $keterangan,
                        $photoUrl,
                        $reported_by
                    ]);

                    echo json_encode(['status' => 'ok', 'message' => 'Laporan komponen rusak tersimpan.']);
                    break;

                case 'confirm_damaged':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $id             = (int)($_POST['id'] ?? 0);
                    $warehouse_name = $currentUser['name'];
                    $confirm_note   = trim($_POST['warehouse_confirm_note'] ?? '');

                    if ($id <= 0 || $warehouse_name === '' || $confirm_note === '') {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Nama Admin Gudang yang mengonfirmasi dan keterangan wajib diisi!'
                        ]);
                        exit;
                    }

                    $stmtGet = $pdo->prepare("SELECT * FROM damaged_components WHERE id = ?");
                    $stmtGet->execute([$id]);
                    $dm = $stmtGet->fetch();

                    if (!$dm) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Data komponen rusak tidak ditemukan.']);
                        exit;
                    }

                    $alreadyConfirmed = !empty($dm['confirmed_by']);

                    $stmtUpd = $pdo->prepare("UPDATE damaged_components
                        SET confirmed_by = ?,
                            warehouse_confirm_note = ?
                        WHERE id = ?");
                    $stmtUpd->execute([$warehouse_name, $confirm_note, $id]);

                    if (!$alreadyConfirmed) {
                        $stmtStock = $pdo->prepare("UPDATE components
                            SET stock = GREATEST(0, stock - ?),
                                updated_at = NOW()
                            WHERE name = ?");
                        $stmtStock->execute([(int)$dm['qty'], $dm['component_name']]);
                    }

                    echo json_encode([
                        'status'  => 'ok',
                        'message' => 'Komponen rusak dikonfirmasi oleh Admin Gudang dan stok telah diperbarui.'
                    ]);
                    break;

                // ==========================================
                // 5. TOTAL KAIN GUDANG & EKSPOR KAIN
                // ==========================================
                case 'get_fabric_exports':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang', 'operator']);
                    $machinesList = $pdo->query(
                        'SELECT id, code, model, kain_code, total_kain, kain_proses, beam_diproses FROM machines ORDER BY id ASC'
                    )->fetchAll();
                    $exports = $pdo->query('SELECT * FROM fabric_exports ORDER BY created_at DESC, id DESC')->fetchAll();

                    $exportedByCode = [];
                    $exportedFabric = 0.0;
                    $reservedFabric = 0.0;
                    foreach ($exports as $ex) {
                        $codeKey = strtoupper(trim((string)($ex['fabric_code'] ?? '')));
                        if ($codeKey === '') {
                            $codeKey = 'TANPA-KODE';
                        }
                        $qty = (float)($ex['qty_meters'] ?? 0);
                        if ($ex['status'] === 'terekspor') {
                            $exportedFabric += $qty;
                            $exportedByCode[$codeKey] = ($exportedByCode[$codeKey] ?? 0.0) + $qty;
                        } elseif (in_array($ex['status'], ['menunggu_konfirmasi', 'dikonfirmasi'], true)) {
                            $reservedFabric += $qty;
                        }
                    }

                    $stockMap = [];
                    $grossFabric = 0.0;
                    foreach ($machinesList as $m) {
                        $machineNum = trim((string)($m['code'] ?? ''));
                        if ($machineNum === '') {
                            $machineNum = 'MESIN-' . (int)($m['id'] ?? 0);
                        }
                        $rawCode = trim((string)($m['kain_code'] ?? ''));
                        $codeKey = strtoupper($rawCode !== '' ? $rawCode : 'TANPA-KODE');
                        $displayCode = $rawCode !== '' ? $rawCode : 'TANPA-KODE';
                        $totalKain = (float)($m['total_kain'] ?? 0);
                        $kainProses = (float)($m['kain_proses'] ?? 0);
                        $beamDiproses = (float)($m['beam_diproses'] ?? 0);
                        // Jika meter beam melebihi total_kain + kain_proses, masukkan selisihnya ke total kain
                        $effectiveProduced = max($totalKain, max(0.0, $beamDiproses - $kainProses));
                        $grossFabric += $effectiveProduced;

                        if (!isset($stockMap[$codeKey])) {
                            $stockMap[$codeKey] = [
                                'fabric_code'     => $displayCode,
                                'machine_numbers' => [],
                                'machine_number'  => '',
                                'fabric_type'     => '',
                                'produced_meters' => 0.0,
                                'exported_meters' => (float)($exportedByCode[$codeKey] ?? 0.0),
                            ];
                        }
                        if (!in_array($machineNum, $stockMap[$codeKey]['machine_numbers'], true)) {
                            $stockMap[$codeKey]['machine_numbers'][] = $machineNum;
                        }
                        $stockMap[$codeKey]['produced_meters'] += $effectiveProduced;
                    }

                    $stockByCode = [];
                    $totalAvailableByCode = 0.0;
                    foreach ($stockMap as $row) {
                        $joinedNums = implode(', ', $row['machine_numbers']);
                        $row['machine_number'] = $joinedNums !== '' ? $joinedNums : '-';
                        $row['fabric_type'] = $row['machine_number'];
                        unset($row['machine_numbers']);
                        $row['produced_meters'] = round($row['produced_meters'], 2);
                        $row['exported_meters'] = round($row['exported_meters'], 2);
                        $row['available_meters'] = round(max(0.0, $row['produced_meters'] - $row['exported_meters']), 2);
                        $totalAvailableByCode += $row['available_meters'];
                        $stockByCode[] = $row;
                    }

                    echo json_encode([
                        'status'        => 'ok',
                        'summary'       => [
                            'gross_meters'     => round($grossFabric, 2),
                            'exported_meters'  => round($exportedFabric, 2),
                            'reserved_meters'  => round($reservedFabric, 2),
                            'available_meters' => round($totalAvailableByCode, 2),
                        ],
                        'stock_by_code' => $stockByCode,
                        'exports'       => $exports
                    ]);
                    break;

                case 'add_fabric_export':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $qtyMeters = round((float)($input['qty_meters'] ?? 0), 2);
                    $fabricType = trim((string)($input['machine_number'] ?? $input['fabric_type'] ?? ''));
                    $fabricCode = trim((string)($input['fabric_code'] ?? ''));
                    $companyName = trim((string)($input['company_name'] ?? ''));
                    $country = trim((string)($input['country'] ?? ''));
                    $destinationAddress = trim((string)($input['destination_address'] ?? ''));
                    $notes = trim((string)($input['notes'] ?? ''));

                    if ($qtyMeters <= 0 || $fabricType === '' || $fabricCode === '' || $companyName === '' || $country === '' || $destinationAddress === '') {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Jumlah meter, nomor mesin, kode kain, nama PT, negara, dan alamat tujuan wajib diisi.'
                        ]);
                        exit;
                    }

                    $codeKey = strtoupper($fabricCode);
                    $machinesCheck = $pdo->query(
                        'SELECT kain_code, total_kain, kain_proses, beam_diproses FROM machines'
                    )->fetchAll();
                    $grossFabric = 0.0;
                    $codeProduced = 0.0;
                    foreach ($machinesCheck as $mRow) {
                        $mCode = strtoupper(trim((string)($mRow['kain_code'] ?? '')));
                        if ($mCode === '') {
                            $mCode = 'TANPA-KODE';
                        }
                        $eff = max(
                            (float)($mRow['total_kain'] ?? 0),
                            max(0.0, (float)($mRow['beam_diproses'] ?? 0) - (float)($mRow['kain_proses'] ?? 0))
                        );
                        $grossFabric += $eff;
                        if ($mCode === $codeKey) {
                            $codeProduced += $eff;
                        }
                    }

                    $exCheckRows = $pdo->query(
                        "SELECT fabric_code, status, qty_meters FROM fabric_exports WHERE status IN ('terekspor', 'menunggu_konfirmasi', 'dikonfirmasi')"
                    )->fetchAll();
                    $exportedAll = 0.0;
                    $reservedAll = 0.0;
                    $codeExported = 0.0;
                    $codeReserved = 0.0;
                    foreach ($exCheckRows as $exR) {
                        $exCode = strtoupper(trim((string)($exR['fabric_code'] ?? '')));
                        if ($exCode === '') {
                            $exCode = 'TANPA-KODE';
                        }
                        $exQty = (float)($exR['qty_meters'] ?? 0);
                        if ($exR['status'] === 'terekspor') {
                            $exportedAll += $exQty;
                            if ($exCode === $codeKey) {
                                $codeExported += $exQty;
                            }
                        } else {
                            $reservedAll += $exQty;
                            if ($exCode === $codeKey) {
                                $codeReserved += $exQty;
                            }
                        }
                    }

                    $freeMeters = max(0.0, $grossFabric - $exportedAll - $reservedAll);
                    $freeForCode = max(0.0, $codeProduced - $codeExported - $codeReserved);

                    if ($codeProduced <= 0) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Tidak bisa ekspor: kode kain ' . $fabricCode . ' tidak memiliki stok di gudang (0,00 m).'
                        ]);
                        exit;
                    }
                    if ($qtyMeters > $freeForCode) {
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Tidak bisa ekspor ' . number_format($qtyMeters, 2, ',', '.') . ' m: stok gudang untuk kode kain ' . $fabricCode . ' hanya tersedia ' . number_format($freeForCode, 2, ',', '.') . ' m.'
                        ]);
                        exit;
                    }

                    $stmt = $pdo->prepare(
                        'INSERT INTO fabric_exports
                            (qty_meters, fabric_type, fabric_code, company_name, country, destination_address, notes, status, requested_by, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, \'menunggu_konfirmasi\', ?, NOW())'
                    );
                    $stmt->execute([
                        $qtyMeters,
                        $fabricType,
                        $fabricCode,
                        $companyName,
                        $country,
                        $destinationAddress,
                        $notes,
                        $currentUser['name']
                    ]);

                    echo json_encode(['status' => 'ok', 'message' => 'Pengajuan ekspor kain dikirim ke Admin Utama untuk konfirmasi.']);
                    break;

                case 'confirm_fabric_export':
                    $this->requireRole($currentUser, ['admin']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $id = (int)($input['id'] ?? 0);
                    if ($id <= 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID ekspor tidak valid.']);
                        exit;
                    }

                    $stmt = $pdo->prepare('SELECT status FROM fabric_exports WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $row = $stmt->fetch();
                    if (!$row) {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Data ekspor tidak ditemukan.']);
                        exit;
                    }
                    if ($row['status'] !== 'menunggu_konfirmasi') {
                        http_response_code(409);
                        echo json_encode(['status' => 'error', 'message' => 'Pengajuan ekspor ini sudah dikonfirmasi atau selesai.']);
                        exit;
                    }

                    $pdo->prepare("UPDATE fabric_exports SET status = 'dikonfirmasi', confirmed_by = ?, confirmed_at = NOW() WHERE id = ?")
                        ->execute([$currentUser['name'], $id]);

                    echo json_encode(['status' => 'ok', 'message' => 'Ekspor kain dikonfirmasi Admin Utama dan siap dikirim.']);
                    break;

                case 'complete_fabric_export':
                    $this->requireRole($currentUser, ['admin', 'admin_gudang']);
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $id = (int)($input['id'] ?? 0);
                    if ($id <= 0) {
                        http_response_code(400);
                        echo json_encode(['status' => 'error', 'message' => 'ID ekspor tidak valid.']);
                        exit;
                    }

                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare('SELECT * FROM fabric_exports WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $row = $stmt->fetch();
                    if (!$row) {
                        $pdo->rollBack();
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Data ekspor tidak ditemukan.']);
                        exit;
                    }
                    if ($row['status'] !== 'dikonfirmasi') {
                        $pdo->rollBack();
                        http_response_code(409);
                        echo json_encode(['status' => 'error', 'message' => 'Ekspor harus dikonfirmasi Admin Utama terlebih dahulu.']);
                        exit;
                    }

                    $rowCodeKey = strtoupper(trim((string)($row['fabric_code'] ?? '')));
                    if ($rowCodeKey === '') {
                        $rowCodeKey = 'TANPA-KODE';
                    }
                    $machinesCheck = $pdo->query(
                        'SELECT kain_code, total_kain, kain_proses, beam_diproses FROM machines'
                    )->fetchAll();
                    $grossFabric = 0.0;
                    $codeProduced = 0.0;
                    foreach ($machinesCheck as $mRow) {
                        $mCode = strtoupper(trim((string)($mRow['kain_code'] ?? '')));
                        if ($mCode === '') {
                            $mCode = 'TANPA-KODE';
                        }
                        $eff = max(
                            (float)($mRow['total_kain'] ?? 0),
                            max(0.0, (float)($mRow['beam_diproses'] ?? 0) - (float)($mRow['kain_proses'] ?? 0))
                        );
                        $grossFabric += $eff;
                        if ($mCode === $rowCodeKey) {
                            $codeProduced += $eff;
                        }
                    }

                    $exDoneRows = $pdo->query(
                        "SELECT fabric_code, qty_meters FROM fabric_exports WHERE status = 'terekspor'"
                    )->fetchAll();
                    $exportedAll = 0.0;
                    $codeExported = 0.0;
                    foreach ($exDoneRows as $exR) {
                        $exCode = strtoupper(trim((string)($exR['fabric_code'] ?? '')));
                        if ($exCode === '') {
                            $exCode = 'TANPA-KODE';
                        }
                        $exQty = (float)($exR['qty_meters'] ?? 0);
                        $exportedAll += $exQty;
                        if ($exCode === $rowCodeKey) {
                            $codeExported += $exQty;
                        }
                    }

                    $availableFabric = max(0.0, $grossFabric - $exportedAll);
                    $availableForCode = max(0.0, $codeProduced - $codeExported);
                    $reqQty = (float)$row['qty_meters'];

                    if ($reqQty > $availableForCode) {
                        $pdo->rollBack();
                        http_response_code(400);
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Tidak bisa ekspor ' . number_format($reqQty, 2, ',', '.') . ' m: stok gudang untuk kode kain ' . $row['fabric_code'] . ' hanya tersedia ' . number_format($availableForCode, 2, ',', '.') . ' m.'
                        ]);
                        exit;
                    }

                    $pdo->prepare("UPDATE fabric_exports SET status = 'terekspor', exported_by = ?, exported_at = NOW() WHERE id = ?")
                        ->execute([$currentUser['name'], $id]);
                    $pdo->commit();

                    echo json_encode(['status' => 'ok', 'message' => 'Ekspor kain selesai! Total kain di gudang telah berkurang.']);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode([
                        'status'  => 'error',
                        'message' => 'Action tidak dikenali: ' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8')
                    ]);
                    break;
            }
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Kesalahan server: ' . $e->getMessage()
            ]);
        }
        exit;
    }
}