<?php
namespace App\Models;

use App\Core\Model;

class User extends Model
{
    /** ค้นหา user ด้วย student_id หรือ email พร้อมตรวจรหัสผ่าน */
    public function findByCredentials(string $loginId, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name, u.password, u.status, r.role_key AS role
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.student_id = ? OR u.email = ?'
        );
        $stmt->execute([$loginId, $loginId]);
        $user = $stmt->fetch() ?: null;

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);

            if ($user['role'] === 'student') {
                $stmtPres = $this->db->prepare('SELECT COUNT(*) FROM clubs WHERE president_id = ? AND status = "approved"');
                $stmtPres->execute([$user['id']]);
                if ((int)$stmtPres->fetchColumn() > 0) {
                    $user['role'] = 'president';
                }
            }
            return $user;
        }

        return null;
    }

    /** บันทึกวันเวลาเข้าสู่ระบบล่าสุด */
    public function recordLogin(int $userId): void
    {
        try {
            $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
            $stmt->execute([$userId]);
        } catch (\Exception $e) {
            // fail silently if column not yet migrated
        }
    }

    /** ตรวจว่า student_id หรือ email ซ้ำ — คืน 'student_id'|'email'|null */
    public function findDuplicate(string $studentId, string $email): ?string
    {
        if ($email !== '') {
            $stmt = $this->db->prepare('SELECT student_id, email FROM users WHERE student_id = ? OR email = ?');
            $stmt->execute([$studentId, $email]);
        } else {
            $stmt = $this->db->prepare('SELECT student_id, email FROM users WHERE student_id = ?');
            $stmt->execute([$studentId]);
        }
        $row = $stmt->fetch();
        if (!$row) return null;
        return $row['student_id'] === $studentId ? 'student_id' : 'email';
    }

    public function create(array $data): bool
    {
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (student_id, email, password, name, faculty, major, phone, role_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, 2)'
        );
        return $stmt->execute([
            $data['student_id'], $data['email'], $hashedPassword,
            $data['name'], $data['faculty'], $data['major'], $data['phone'],
        ]);
    }

    public function createWithRole(array $data): int
    {
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (student_id, email, password, name, faculty, major, phone, role_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['student_id'],
            ($data['email'] ?? '') !== '' ? $data['email'] : null,
            $hashedPassword,
            $data['name'],
            ($data['faculty'] ?? '') !== '' ? $data['faculty'] : null,
            ($data['major'] ?? '') !== '' ? $data['major'] : null,
            ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            (int)$data['role_id'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function findByStudentId(string $studentId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE student_id = ?');
        $stmt->execute([$studentId]);
        return $stmt->fetch() ?: null;
    }

    /** ค้นหาข้อมูลผู้ใช้ด้วยรหัสผู้ใช้ ID พร้อม role_key */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT u.*, r.role_key, r.role_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = ?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** ตรวจสอบว่าอีเมลนี้ถูกใช้งานโดยผู้ใช้คนอื่นหรือไม่ */
    public function isEmailTakenByAnother(string $email, int $currentUserId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $currentUserId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** อัปเดตข้อมูลส่วนตัว (Profile) ของผู้ใช้งาน */
    public function updateProfile(int $id, array $data): bool
    {
        $sql = 'UPDATE users SET email = ?, faculty = ?, major = ?, phone = ?';
        $params = [
            $data['email'],
            $data['faculty'],
            $data['major'],
            $data['phone'],
        ];

        if (!empty($data['name'])) {
            $sql .= ', name = ?';
            $params[] = $data['name'];
        }

        if (!empty($data['password'])) {
            $sql .= ', password = ?';
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (array_key_exists('avatar', $data)) {
            $sql .= ', avatar = ?';
            $params[] = $data['avatar'];
        }

        $sql .= ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /** อัปเดตข้อมูลผู้ใช้งานโดยแอดมิน/เจ้าหน้าที่/อาจารย์/ประธาน */
    public function updateUserInfo(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET name = ?, student_id = ?, email = ?, phone = ?, faculty = ?, major = ? WHERE id = ?'
        );
        return $stmt->execute([
            $data['name'],
            $data['student_id'],
            ($data['email'] ?? '') !== '' ? $data['email'] : null,
            ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            ($data['faculty'] ?? '') !== '' ? $data['faculty'] : null,
            ($data['major'] ?? '') !== '' ? $data['major'] : null,
            $id,
        ]);
    }

    public function setRole(int $userId, string $role): void
    {
        $stmtRole = $this->db->prepare('SELECT id FROM roles WHERE role_key = ?');
        $stmtRole->execute([$role]);
        $roleRow = $stmtRole->fetch();
        if ($roleRow) {
            $stmt = $this->db->prepare('UPDATE users SET role_id = ? WHERE id = ?');
            $stmt->execute([$roleRow['id'], $userId]);
        }
    }

    /** ดึงรายการผู้ใช้งานทั้งหมดพร้อมข้อมูลบทบาทและชมรมที่เข้าร่วม (รองรับการค้นหา/กรอง) */
    public function allWithRoleFiltered(array $filters = [], int $limit = 15, int $offset = 0): array
    {
        $year = !empty($filters['academic_year']) ? $filters['academic_year'] : getCurrentAcademicYear();
        [$whereSql, $params] = $this->buildFilterWhere($filters);

        $sql = "SELECT u.*, r.role_name, r.role_key,
                       (SELECT COUNT(DISTINCT cm.club_id) FROM club_members cm WHERE cm.user_id = u.id AND cm.academic_year = ?) AS clubs_count,
                       (SELECT GROUP_CONCAT(DISTINCT c.club_name SEPARATOR ', ')
                        FROM club_members cm
                        JOIN clubs c ON cm.club_id = c.id
                        WHERE cm.user_id = u.id AND cm.academic_year = ?) AS clubs_list
                FROM users u
                JOIN roles r ON u.role_id = r.id
                {$whereSql}
                ORDER BY u.id DESC";

        $allParams = array_merge([$year, $year], $params);

        if ($limit > 0) {
            $sql .= ' LIMIT ? OFFSET ?';
            $stmt = $this->db->prepare($sql);
            $i = 1;
            foreach ($allParams as $p) {
                $stmt->bindValue($i++, $p);
            }
            $stmt->bindValue($i++, $limit, \PDO::PARAM_INT);
            $stmt->bindValue($i, $offset, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($allParams);
        return $stmt->fetchAll();
    }

    public function countFiltered(array $filters = []): int
    {
        [$whereSql, $params] = $this->buildFilterWhere($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON u.role_id = r.id {$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function buildFilterWhere(array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['q'])) {
            $kw = '%' . $filters['q'] . '%';
            $where[] = '(u.student_id LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.faculty LIKE ? OR u.major LIKE ?)';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }
        if (!empty($filters['role_key'])) {
            $where[] = 'r.role_key = ?';
            $params[] = $filters['role_key'];
        }
        if (!empty($filters['login_status'])) {
            if ($filters['login_status'] === 'never') {
                $where[] = 'u.last_login_at IS NULL';
            } elseif ($filters['login_status'] === 'logged_in') {
                $where[] = 'u.last_login_at IS NOT NULL';
            }
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    /** ดึงรายการผู้ใช้งานทั้งหมดแบบแบ่งหน้า (backward compatibility) */
    public function allWithRole(int $limit = 10, int $offset = 0): array
    {
        return $this->allWithRoleFiltered([], $limit, $offset);
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function setRoleId(int $userId, int $roleId): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET role_id = ? WHERE id = ?');
        return $stmt->execute([$roleId, $userId]);
    }

    public function setStatus(int $userId, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $userId]);
    }

    public function resetPassword(int $userId, string $newPassword): bool
    {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([$hashed, $userId]);
    }
}
