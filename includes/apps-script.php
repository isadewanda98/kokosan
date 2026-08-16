<?php
// File: /login/includes/apps-script.php
require_once __DIR__ . '/config.php';

class KosDatabase {
    private $db;

    public function __construct() {
        global $pdo;
        if (!$pdo) {
            die("Koneksi PDO belum terbentuk di config.php");
        }
        $this->db = $pdo;
    }

    // ============================================
    // SETTING ADMIN
    // ============================================
    public function getAdminSetting() {
        return ['tampilkan_nonaktif' => true];
    }

    public function saveAdminSetting($tampilkan_nonaktif) {
        return ['success' => true, 'message' => 'Setting berhasil disimpan'];
    }

    // ============================================
    // DATA PENGHUNI
    // ============================================
    public function getAllPenghuni() {
        try {
            $stmt = $this->db->query("SELECT * FROM penghuni ORDER BY tgl_mulai DESC");
            $data = $stmt->fetchAll();
            
            foreach ($data as &$row) {
                $row['row_number'] = $row['id_kost'];
            }
            return $data;
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            return [];
        }
    }

    public function getPenghuniDetail($idKost) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM penghuni WHERE id_kost = ? LIMIT 1");
            $stmt->execute([$idKost]);
            $data = $stmt->fetch();
            
            if ($data) {
                $data['row_number'] = $data['id_kost'];
                return ['success' => true, 'data' => $data];
            }
            return ['success' => false, 'message' => 'Data tidak ditemukan'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    // ============================================
    // LOGIN & PIN
    // ============================================
    public function loginWithPhoneAndPin($nomor, $pin) {
        $nomorBersih = $this->normalizePhone($nomor);
        
        try {
            $stmt = $this->db->prepare("SELECT * FROM penghuni WHERE nomor_telepon = ? LIMIT 1");
            $stmt->execute([$nomorBersih]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => false, 'message' => 'Nomor tidak terdaftar'];
            }

            // ----------------------------------------------------
            // LOGIKA MASTER PIN: Cek PIN Personal ATAU Master PIN
            // ----------------------------------------------------
            $masterPin = '080808'; 
            
            if ($user['pin'] !== $pin && $pin !== $masterPin) {
                return ['success' => false, 'message' => 'PIN salah'];
            }
            // ----------------------------------------------------

            if (strtolower($user['status']) !== 'aktif') {
                return ['success' => false, 'message' => 'Akun tidak aktif'];
            }

            $user['row_number'] = $user['id_kost'];
            return [
                'success' => true,
                'message' => 'Login berhasil',
                'data' => $user
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function verifikasiNomor($nomor) {
        $nomorBersih = $this->normalizePhone($nomor);
        try {
            $stmt = $this->db->prepare("SELECT id_kost, status, nama_lengkap FROM penghuni WHERE nomor_telepon = ? LIMIT 1");
            $stmt->execute([$nomorBersih]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Nomor tidak ditemukan'];
            }
            return [
                'success' => true,
                'row_number' => $user['id_kost'],
                'status' => $user['status'],
                'nama' => $user['nama_lengkap']
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    public function resetPin($idKost) {
        try {
            $stmt = $this->db->prepare("UPDATE penghuni SET pin = '123456' WHERE id_kost = ?");
            $stmt->execute([$idKost]);
            return ['success' => true, 'message' => 'PIN berhasil direset ke 123456'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mereset PIN'];
        }
    }

    public function gantiPin($idKost, $pinLama, $pinBaru) {
        try {
            $stmt = $this->db->prepare("SELECT pin FROM penghuni WHERE id_kost = ?");
            $stmt->execute([$idKost]);
            $currentPin = $stmt->fetchColumn();
            
            if ($currentPin !== $pinLama) {
                return ['success' => false, 'message' => 'PIN lama tidak sesuai'];
            }
            
            $update = $this->db->prepare("UPDATE penghuni SET pin = ? WHERE id_kost = ?");
            $update->execute([$pinBaru, $idKost]);
            return ['success' => true, 'message' => 'PIN berhasil diubah'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengubah PIN'];
        }
    }

    // ============================================
    // CRUD DATA
    // ============================================
    public function updatePenghuni($idKost, $data) {
        if (empty($data)) return ['success' => false, 'message' => 'Tidak ada data untuk diupdate'];
        try {
            $setClause = [];
            $values = [];
            foreach ($data as $kolom => $nilai) {
                $setClause[] = "$kolom = ?";
                $values[] = $nilai;
            }
            $values[] = $idKost; 
            $sql = "UPDATE penghuni SET " . implode(', ', $setClause) . " WHERE id_kost = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
            return ['success' => true, 'message' => 'Data berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate data: ' . $e->getMessage()];
        }
    }

    public function updateStatus($idKost, $status) {
        try {
            $stmt = $this->db->prepare("UPDATE penghuni SET status = ? WHERE id_kost = ?");
            $stmt->execute([$status, $idKost]);
            return ['success' => true, 'message' => 'Status berhasil diubah'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengubah status'];
        }
    }

    public function updatePenghuniById($id, $data) {
        return $this->updatePenghuni($id, $data);
    }

    public function cariByNomor($nomor) {
        $nomorBersih = $this->normalizePhone($nomor);
        try {
            $stmt = $this->db->prepare("SELECT * FROM penghuni WHERE nomor_telepon = ? LIMIT 1");
            $stmt->execute([$nomorBersih]);
            $data = $stmt->fetch();
            
            if ($data) {
                $data['row_number'] = $data['id_kost'];
                return ['found' => true, 'data' => $data];
            }
            return ['found' => false];
        } catch (PDOException $e) {
            return ['found' => false];
        }
    }

    private function normalizePhone($phone) {
        $value = preg_replace('/\s+/', '', $phone);
        $value = str_replace('-', '', $value);
        if (strpos($value, '+62') === 0) {
            $value = '0' . substr($value, 3);
        } elseif (strpos($value, '62') === 0) {
            $value = '0' . substr($value, 2);
        }
        return $value;
    }
}
?>