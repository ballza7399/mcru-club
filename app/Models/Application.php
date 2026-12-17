<?php
namespace App\Models;

use App\Core\Model;

class Application extends Model
{
    public const MAX_CLUBS_PER_STUDENT = 2;

    /** สถานะการสมัครของ user กับชมรมหนึ่งในปีการศึกษาที่ระบุ */
    public function statusFor(int $userId, int $clubId, ?string $academicYear = null): ?string
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT status FROM applications WHERE user_id = ? AND club_id = ? AND academic_year = ? ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$userId, $clubId, $year]);
        $row = $stmt->fetch();
        return $row ? $row['status'] : null;
    }

    public function exists(int $userId, int $clubId, ?string $academicYear = null): bool
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT id FROM applications WHERE user_id = ? AND club_id = ? AND academic_year = ? AND status IN ("pending", "approved")'
        );
        $stmt->execute([$userId, $clubId, $year]);
        return (bool)$stmt->fetch();
    }

    /**
     * สมัครเข้าชมรมแบบอนุมัติอัตโนมัติทันที (ประธานไม่ต้องกดอนุมัติ)
     * - ตรวจสอบความจุชมรม
     * - ตรวจสอบโควตาสูงสุด 2 ชมรมต่อนักศึกษาต่อปีการศึกษา
     * - บันทึกวัน/เดือน/ปี และเวลาที่สมัครอย่างชัดเจน
     */
    public function applyInstant(int $userId, int $clubId, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $this->db->beginTransaction();
        try {
            // ตรวจสอบข้อมูลชมรมและล็อกแถวเพื่อกันสมัครเกินจำนวนพร้อมกัน
            $stmtClub = $this->db->prepare('SELECT id, club_name, max_members, status, academic_year, president_id FROM clubs WHERE id = ? FOR UPDATE');
            $stmtClub->execute([$clubId]);
            $club = $stmtClub->fetch();

            if (!$club || $club['status'] !== 'approved') {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'not_open'];
            }

            // ตรวจว่าสมัครชมรมนี้ไปแล้วหรือยังในปีการศึกษานี้
            $stmtAlready = $this->db->prepare('SELECT id, joined_at FROM club_members WHERE club_id = ? AND user_id = ? AND academic_year = ?');
            $stmtAlready->execute([$clubId, $userId, $year]);
            $already = $stmtAlready->fetch();
            if ($already) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'already_member', 'joined_at' => $already['joined_at']];
            }

            // ตรวจโควตาชมรมของนักศึกษา (สูงสุด 2 ชมรมต่อปีการศึกษา)
            $stmtCountUser = $this->db->prepare('
                SELECT COUNT(DISTINCT cm.club_id)
                FROM club_members cm
                JOIN clubs c ON cm.club_id = c.id
                WHERE cm.user_id = ? AND cm.academic_year = ? AND c.status = "approved"
            ');
            $stmtCountUser->execute([$userId, $year]);
            if ((int)$stmtCountUser->fetchColumn() >= self::MAX_CLUBS_PER_STUDENT) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'limit_reached'];
            }

            // ตรวจความจุชมรม
            $stmtCur = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND academic_year = ?');
            $stmtCur->execute([$clubId, $year]);
            $currentMembers = (int)$stmtCur->fetchColumn();
            if ($currentMembers >= (int)$club['max_members']) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'full'];
            }

            $now = date('Y-m-d H:i:s');

            // บันทึกประวัติการสมัครใน applications (อนุมัติทันทีพร้อมวันเวลา)
            $stmtApp = $this->db->prepare('
                INSERT INTO applications (user_id, club_id, status, academic_year, applied_at)
                VALUES (?, ?, "approved", ?, ?)
            ');
            $stmtApp->execute([$userId, $clubId, $year, $now]);

            // เพิ่มเป็นสมาชิกชมรมทันทีใน club_members (role_id = 5 สมาชิกชมรม)
            $stmtMem = $this->db->prepare('
                INSERT INTO club_members (club_id, user_id, role_id, academic_year, joined_at)
                VALUES (?, ?, 5, ?, ?)
            ');
            $stmtMem->execute([$clubId, $userId, $year, $now]);

            // แจ้งเตือนนักศึกษาเพื่อเก็บเป็นหลักฐานวันเวลาสมัคร
            $thaiTime = formatThaiDateTime($now, true);
            $stmtNotifStudent = $this->db->prepare('INSERT INTO notifications (user_id, title, message, is_read) VALUES (?, ?, ?, 0)');
            $stmtNotifStudent->execute([
                $userId,
                'สมัครเข้าชมรมสำเร็จเรียบร้อย',
                'คุณได้เข้าเป็นสมาชิกชมรม "' . $club['club_name'] . '" (ปีการศึกษา ' . $year . ') เมื่อวันที่ ' . $thaiTime . ' สามารถสแกน QR Code กลุ่มไลน์ได้ที่หน้าชมรม'
            ]);

            // แจ้งเตือนประธานชมรมว่ามีสมาชิกใหม่เข้าร่วม
            if (!empty($club['president_id']) && (int)$club['president_id'] !== $userId) {
                $stmtName = $this->db->prepare('SELECT name, student_id FROM users WHERE id = ?');
                $stmtName->execute([$userId]);
                $student = $stmtName->fetch();
                if ($student) {
                    $stmtNotifPres = $this->db->prepare('INSERT INTO notifications (user_id, title, message, is_read) VALUES (?, ?, ?, 0)');
                    $stmtNotifPres->execute([
                        (int)$club['president_id'],
                        'มีสมาชิกใหม่เข้าร่วมชมรม',
                        $student['name'] . ' (' . $student['student_id'] . ') เข้าร่วมชมรม "' . $club['club_name'] . '" เมื่อวันที่ ' . $thaiTime
                    ]);
                }
            }

            $this->db->commit();
            return ['ok' => true, 'applied_at' => $now, 'club_name' => $club['club_name']];
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function create(int $userId, int $clubId, ?string $academicYear = null): void
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'INSERT INTO applications (user_id, club_id, status, academic_year, applied_at) VALUES (?, ?, "approved", ?, NOW())'
        );
        $stmt->execute([$userId, $clubId, $year]);
    }

    /** ดึงข้อมูลใบสมัครเดี่ยว */
    public function find(int $appId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM applications WHERE id = ?');
        $stmt->execute([$appId]);
        return $stmt->fetch() ?: null;
    }

    /** รายการประวัติการสมัครเข้าชมรม (พร้อมวัน/เดือน/ปี และเวลาที่สมัคร) แบบแบ่งหน้า */
    public function listForManage(string $role, int $userId, int $limit = 15, int $offset = 0, array $filters = []): array
    {
        [$whereSql, $params] = $this->buildManageWhere($role, $userId, $filters);

        $sql = "SELECT a.id, a.club_id, a.user_id, u.name, u.student_id, u.faculty, u.major, u.phone, u.email,
                       c.club_name, a.status, a.academic_year, a.applied_at
                FROM applications a
                JOIN users u ON a.user_id = u.id
                JOIN clubs c ON a.club_id = c.id
                {$whereSql}
                ORDER BY a.applied_at DESC, a.id DESC";

        if ($limit > 0) {
            $sql .= ' LIMIT ? OFFSET ?';
            $stmt = $this->db->prepare($sql);
            $i = 1;
            foreach ($params as $p) {
                $stmt->bindValue($i++, $p);
            }
            $stmt->bindValue($i++, $limit, \PDO::PARAM_INT);
            $stmt->bindValue($i, $offset, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** นับจำนวนรายการคำขอทั้งหมดตามบทบาทและตัวกรอง */
    public function countForManage(string $role, int $userId, array $filters = []): int
    {
        [$whereSql, $params] = $this->buildManageWhere($role, $userId, $filters);
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM applications a
            JOIN users u ON a.user_id = u.id
            JOIN clubs c ON a.club_id = c.id
            {$whereSql}
        ");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function buildManageWhere(string $role, int $userId, array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($role === 'advisor') {
            $where[] = 'EXISTS (SELECT 1 FROM club_advisors ca WHERE ca.club_id = a.club_id AND ca.user_id = ?)';
            $params[] = $userId;
        } elseif ($role !== 'admin' && $role !== 'staff') {
            $where[] = 'c.president_id = ?';
            $params[] = $userId;
        }

        if (!empty($filters['academic_year']) && $filters['academic_year'] !== 'all') {
            $where[] = 'a.academic_year = ?';
            $params[] = $filters['academic_year'];
        }
        if (!empty($filters['club_id'])) {
            $where[] = 'a.club_id = ?';
            $params[] = (int)$filters['club_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.name LIKE ? OR u.student_id LIKE ? OR c.club_name LIKE ?)';
            $kw = '%' . $filters['q'] . '%';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    /** club_id ของคำขอ */
    public function clubIdOf(int $appId): ?int
    {
        $stmt = $this->db->prepare('SELECT club_id FROM applications WHERE id = ?');
        $stmt->execute([$appId]);
        $row = $stmt->fetch();
        return $row ? (int)$row['club_id'] : null;
    }

    public function updateStatus(int $appId, string $status): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE applications SET status = ? WHERE id = ?');
            $stmt->execute([$status, $appId]);

            if ($status === 'approved') {
                $stmtFetch = $this->db->prepare('SELECT club_id, user_id, academic_year FROM applications WHERE id = ?');
                $stmtFetch->execute([$appId]);
                $app = $stmtFetch->fetch();

                if ($app) {
                    $year = $app['academic_year'] ?: getCurrentAcademicYear();
                    $stmtCheck = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND user_id = ? AND academic_year = ?');
                    $stmtCheck->execute([$app['club_id'], $app['user_id'], $year]);
                    if ((int)$stmtCheck->fetchColumn() === 0) {
                        $stmtInsert = $this->db->prepare('INSERT INTO club_members (club_id, user_id, role_id, academic_year) VALUES (?, ?, 5, ?)');
                        $stmtInsert->execute([$app['club_id'], $app['user_id'], $year]);
                    }
                }
            }

            $stmtDetails = $this->db->prepare('SELECT a.user_id, c.club_name FROM applications a JOIN clubs c ON a.club_id = c.id WHERE a.id = ?');
            $stmtDetails->execute([$appId]);
            $details = $stmtDetails->fetch();
            if ($details) {
                $title = ($status === 'approved') ? 'คำขอสมัครเข้าชมรมได้รับการอนุมัติ' : 'คำขอสมัครเข้าชมรมถูกปฏิเสธ';
                $msg = ($status === 'approved')
                    ? 'คำขอสมัครเข้าร่วมชมรม "' . $details['club_name'] . '" ของคุณได้รับการอนุมัติแล้ว ยินดีต้อนรับเข้าสู่ชมรม!'
                    : 'คำขอสมัครเข้าร่วมชมรม "' . $details['club_name'] . '" ของคุณถูกปฏิเสธ';

                $stmtNotif = $this->db->prepare('INSERT INTO notifications (user_id, title, message, is_read) VALUES (?, ?, ?, 0)');
                $stmtNotif->execute([$details['user_id'], $title, $msg]);
            }

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** ดึงรายการผู้สมัครทั้งหมดสำหรับส่งออก CSV หรือหน้าพิมพ์ */
    public function listForExport(string $role, int $userId, ?int $clubId = null, ?string $academicYear = null): array
    {
        $filters = [];
        if ($clubId !== null && $clubId > 0) {
            $filters['club_id'] = $clubId;
        }
        if ($academicYear !== null && $academicYear !== '' && $academicYear !== 'all') {
            $filters['academic_year'] = $academicYear;
        }
        return $this->listForManage($role, $userId, 0, 0, $filters);
    }

    /** อนุมัติแบบเป็นกลุ่ม (คงไว้สำหรับคำขอเดิมที่ยังค้างสถานะ pending) */
    public function bulkApprove(array $appIds, ?int $restrictClubId = null): int
    {
        $count = 0;
        foreach ($appIds as $id) {
            $id = (int)$id;
            if ($id <= 0) continue;

            if ($restrictClubId !== null && $this->clubIdOf($id) !== $restrictClubId) {
                continue;
            }

            $stmt = $this->db->prepare('SELECT status FROM applications WHERE id = ?');
            $stmt->execute([$id]);
            $status = $stmt->fetchColumn();
            if ($status === 'pending') {
                $this->updateStatus($id, 'approved');
                $count++;
            }
        }
        return $count;
    }
}
