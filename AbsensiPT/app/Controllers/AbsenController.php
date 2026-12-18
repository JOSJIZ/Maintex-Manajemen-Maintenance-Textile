<?php

namespace App\Controllers;

class AbsenController extends BaseController
{
    private const KANTOR_LAT       = -6.87310;
    private const KANTOR_LON       = 107.57679;
    private const MAX_RADIUS_METER = 10000;

    public function index()
    {
        return view('index');
    }

    public function riwayat()
    {
        return view('riwayat');
    }

    private function pastikanKolomFoto($db)
    {
        try {
            $cek = $db->query("SHOW COLUMNS FROM absensi LIKE 'foto_masuk'")->getNumRows();
            if ($cek === 0) {
                $db->query("ALTER TABLE absensi ADD COLUMN foto_masuk VARCHAR(255) NULL AFTER lokasi_masuk");
            }
            $cek2 = $db->query("SHOW COLUMNS FROM absensi LIKE 'foto_pulang'")->getNumRows();
            if ($cek2 === 0) {
                $db->query("ALTER TABLE absensi ADD COLUMN foto_pulang VARCHAR(255) NULL AFTER lokasi_pulang");
            }
        } catch (\Throwable $e) {
            // Abaikan jika gagal memeriksa/menambah kolom
        }
    }

    public function api()
    {
        date_default_timezone_set('Asia/Jakarta');
        $mode = $this->request->getGet('mode');
        if (!$mode) {
            return redirect()->to('/index.html');
        }

        $db = \Config\Database::connect();

        try {
            if ($mode === 'hari_ini') {
                $tanggalHariIni = date('Y-m-d');
                $rows = $db->query("
                    SELECT k.nip, k.nama_lengkap, a.waktu_masuk, a.waktu_pulang, a.foto_masuk, a.foto_pulang, a.status_kehadiran
                    FROM absensi a
                    JOIN karyawan k ON a.id_karyawan = k.id_karyawan
                    WHERE a.tanggal = ?
                    ORDER BY a.waktu_masuk DESC
                    LIMIT 5
                ", [$tanggalHariIni])->getResultArray();

                $data = array_map(function ($row) {
                    return [
                        'nip'              => $row['nip'],
                        'nama_lengkap'     => $row['nama_lengkap'],
                        'waktu_masuk_fmt'  => date('H:i:s', strtotime($row['waktu_masuk'])),
                        'waktu_pulang_fmt' => $row['waktu_pulang'] ? date('H:i:s', strtotime($row['waktu_pulang'])) : '-',
                        'foto_masuk'       => $row['foto_masuk'] ?? null,
                        'foto_pulang'      => $row['foto_pulang'] ?? null,
                        'status_kehadiran' => $row['status_kehadiran'],
                    ];
                }, $rows);

                return $this->response->setJSON([
                    'tanggal_label' => date('d M Y'),
                    'data'          => $data,
                ]);
            }

            if ($mode === 'riwayat') {
                $perHalaman    = 5;
                $halaman       = max(1, (int) ($this->request->getGet('halaman') ?? 1));
                $offset        = ($halaman - 1) * $perHalaman;
                $filterTanggal = trim((string) ($this->request->getGet('tanggal') ?? ''));

                if ($filterTanggal !== '') {
                    $totalData = (int) $db->query('SELECT COUNT(*) AS total FROM absensi WHERE tanggal = ?', [$filterTanggal])->getRow()->total;
                } else {
                    $totalData = (int) $db->query('SELECT COUNT(*) AS total FROM absensi')->getRow()->total;
                }
                $totalHalaman = max(1, (int) ceil($totalData / $perHalaman));

                if ($filterTanggal !== '') {
                    $rows = $db->query("
                        SELECT k.nip, k.nama_lengkap, a.tanggal, a.waktu_masuk, a.waktu_pulang, a.foto_masuk, a.foto_pulang, a.status_kehadiran, a.lokasi_masuk
                        FROM absensi a
                        JOIN karyawan k ON a.id_karyawan = k.id_karyawan
                        WHERE a.tanggal = ?
                        ORDER BY a.tanggal DESC, a.waktu_masuk DESC
                        LIMIT $perHalaman OFFSET $offset
                    ", [$filterTanggal])->getResultArray();
                } else {
                    $rows = $db->query("
                        SELECT k.nip, k.nama_lengkap, a.tanggal, a.waktu_masuk, a.waktu_pulang, a.foto_masuk, a.foto_pulang, a.status_kehadiran, a.lokasi_masuk
                        FROM absensi a
                        JOIN karyawan k ON a.id_karyawan = k.id_karyawan
                        ORDER BY a.tanggal DESC, a.waktu_masuk DESC
                        LIMIT $perHalaman OFFSET $offset
                    ")->getResultArray();
                }

                $data = array_map(function ($row) {
                    return [
                        'tanggal_fmt'      => date('d M Y', strtotime($row['tanggal'])),
                        'nip'              => $row['nip'],
                        'nama_lengkap'     => $row['nama_lengkap'],
                        'waktu_masuk_fmt'  => date('H:i:s', strtotime($row['waktu_masuk'])),
                        'waktu_pulang_fmt' => $row['waktu_pulang'] ? date('H:i:s', strtotime($row['waktu_pulang'])) : '-',
                        'lokasi_masuk'     => $row['lokasi_masuk'] ?? '-',
                        'foto_masuk'       => $row['foto_masuk'] ?? null,
                        'foto_pulang'      => $row['foto_pulang'] ?? null,
                        'status_kehadiran' => $row['status_kehadiran'],
                    ];
                }, $rows);

                return $this->response->setJSON([
                    'halaman'       => $halaman,
                    'total_halaman' => $totalHalaman,
                    'data'          => $data,
                ]);
            }
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'error' => $e->getMessage(),
                'data'  => [],
            ]);
        }
    }

    private function redirectKeIndex($tipe, $teks)
    {
        $query = http_build_query([
            'status' => $tipe,
            'msg'    => $teks,
        ]);
        return redirect()->to('/index.html?' . $query);
    }

    private function hitungJarakMeter($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    private function simpanFotoWajah($base64Foto, $nip, $aksi)
    {
        if (empty($base64Foto) || strpos($base64Foto, 'data:image/') !== 0) {
            return null;
        }

        $parts = explode(',', $base64Foto, 2);
        if (count($parts) !== 2) {
            return null;
        }

        $imageData = base64_decode($parts[1]);
        if ($imageData === false) {
            return null;
        }

        $folder = FCPATH . 'uploads/absensi';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $namaFile    = $aksi . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $nip) . '_' . date('Ymd_His') . '.jpg';
        $pathLengkap = $folder . '/' . $namaFile;
        if (file_put_contents($pathLengkap, $imageData) !== false) {
            return 'uploads/absensi/' . $namaFile;
        }
        return null;
    }

    public function submit()
    {
        date_default_timezone_set('Asia/Jakarta');

        $nip       = trim((string) $this->request->getPost('nip'));
        $aksi      = (string) $this->request->getPost('aksi');
        $lokasi    = trim((string) $this->request->getPost('lokasi'));
        $fotoWajah = (string) $this->request->getPost('foto_wajah');
        $tanggal   = date('Y-m-d');
        $sekarang  = date('Y-m-d H:i:s');

        if ($nip === '' || ($aksi !== 'checkin' && $aksi !== 'checkout')) {
            return $this->redirectKeIndex('danger', 'Data NIP atau jenis absensi tidak valid!');
        }

        $koordinat = array_map('trim', explode(',', $lokasi));
        if (count($koordinat) !== 2 || !is_numeric($koordinat[0]) || !is_numeric($koordinat[1])) {
            return $this->redirectKeIndex('danger', 'Lokasi GPS tidak valid atau belum terdeteksi!');
        }

        $jarak = $this->hitungJarakMeter((float) $koordinat[0], (float) $koordinat[1], self::KANTOR_LAT, self::KANTOR_LON);
        if ($jarak > self::MAX_RADIUS_METER) {
            $jarakBulat = round($jarak);
            return $this->redirectKeIndex('danger', "Absensi ditolak! Jarak Anda {$jarakBulat} meter dari Gedung Rektorat ULBI (maksimal " . self::MAX_RADIUS_METER . ' meter).');
        }

        $pathFoto = $this->simpanFotoWajah($fotoWajah, $nip, $aksi);
        if (!$pathFoto) {
            return $this->redirectKeIndex('danger', 'Foto wajah dari kamera depan wajib diambil sebelum absensi!');
        }

        try {
            $db = \Config\Database::connect();
            $this->pastikanKolomFoto($db);

            $karyawan = $db->query('SELECT id_karyawan, nama_lengkap FROM karyawan WHERE nip = ? AND status_aktif = 1', [$nip])->getRowArray();
            if (!$karyawan) {
                return $this->redirectKeIndex('danger', 'NIP tidak ditemukan atau akun tidak aktif!');
            }

            $id_karyawan = $karyawan['id_karyawan'];
            $shift = $db->query('SELECT * FROM jam_kerja WHERE id_shift = 1')->getRowArray();
            if (!$shift) {
                return $this->redirectKeIndex('danger', 'Data shift jam kerja (id_shift = 1) belum tersedia di database!');
            }

            $absenHariIni = $db->query('SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal = ?', [$id_karyawan, $tanggal])->getRowArray();

            if ($aksi === 'checkin') {
                if ($absenHariIni) {
                    return $this->redirectKeIndex('warning', 'Anda sudah melakukan Check-in hari ini pada pukul ' . date('H:i', strtotime($absenHariIni['waktu_masuk'])));
                }
                $batasMasuk = strtotime($tanggal . ' ' . $shift['jam_masuk']) + ($shift['toleransi_menit'] * 60);
                $status     = (strtotime($sekarang) > $batasMasuk) ? 'Terlambat' : 'Hadir';

                $db->query(
                    'INSERT INTO absensi (id_karyawan, id_shift, tanggal, waktu_masuk, lokasi_masuk, foto_masuk, status_kehadiran) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$id_karyawan, $shift['id_shift'], $tanggal, $sekarang, $lokasi, $pathFoto, $status]
                );

                return $this->redirectKeIndex('success', "Check-in berhasil untuk {$karyawan['nama_lengkap']}! Status: $status.");
            } elseif ($aksi === 'checkout') {
                if (!$absenHariIni) {
                    return $this->redirectKeIndex('danger', 'Anda belum melakukan Check-in hari ini!');
                } elseif ($absenHariIni['waktu_pulang'] !== null) {
                    return $this->redirectKeIndex('warning', 'Anda sudah melakukan Check-out hari ini pada pukul ' . date('H:i', strtotime($absenHariIni['waktu_pulang'])));
                } else {
                    $db->query(
                        'UPDATE absensi SET waktu_pulang = ?, lokasi_pulang = ?, foto_pulang = ? WHERE id_absensi = ?',
                        [$sekarang, $lokasi, $pathFoto, $absenHariIni['id_absensi']]
                    );

                    return $this->redirectKeIndex('success', "Check-out berhasil untuk {$karyawan['nama_lengkap']}! Hati-hati di jalan.");
                }
            }
        } catch (\Throwable $e) {
            return $this->redirectKeIndex('danger', 'Kesalahan database: ' . $e->getMessage());
        }

        return redirect()->to('/index.html');
    }
}