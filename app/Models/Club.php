<?php
namespace App\Models;

use App\Core\Model;

class Club extends Model
{
    /** รายการชมรมที่อนุมัติแล้ว พร้อมจำนวนสมาชิกในปีการศึกษาปัจจุบัน (หน้าแรก / หน้ารายชื่อชมรม) */
    public function allWithMemberCount(int $limit = 0, int $offset = 0, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $sql = 'SELECT c.*,
                    (SELECT COUNT(*) FROM club_members cm
                     WHERE cm.club_id = c.id AND cm.academic_year = ?) AS current_members,
                    (SELECT GROUP_CONCAT(DISTINCT ua.name SEPARATOR ", ")
                     FROM club_advisors ca
                     JOIN users ua ON ca.user_id = ua.id
                     WHERE ca.club_id = c.id AND ca.academic_year = ?) AS advisors_names
                FROM clubs c
                WHERE c.status = "approved"
                  AND (c.academic_year = ? OR EXISTS (SELECT 1 FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved"))
                ORDER BY c.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ? OFFSET ?';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $year);
            $stmt->bindValue(2, $year);
            $stmt->bindValue(3, $year);
            $stmt->bindValue(4, $year);
            $stmt->bindValue(5, $limit, \PDO::PARAM_INT);
            $stmt->bindValue(6, $offset, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$year, $year, $year, $year]);
        return $stmt->fetchAll();
    }

    /** รายชื่อชมรมทั้งหมดสำหรับ dropdown หลังบ้าน (ไม่จำกัดปีการศึกษาหรือกรองตามปี) */
    public function listAllForSelect(?string $academicYear = null, ?int $advisorUserId = null): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($academicYear !== null && $academicYear !== '') {
            $where[] = '(c.academic_year = ? OR EXISTS (SELECT 1 FROM club_members cm WHERE cm.club_id = c.id AND cm.academic_year = ?))';
            $params[] = $academicYear;
            $params[] = $academicYear;
        }
        if ($advisorUserId !== null) {
            $where[] = 'EXISTS (SELECT 1 FROM club_advisors ca WHERE ca.club_id = c.id AND ca.user_id = ?)';
            $params[] = $advisorUserId;
        }
        $sql = 'SELECT c.id, c.club_name, c.academic_year, c.status FROM clubs c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.club_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** นับจำนวนชมรมที่ได้รับการอนุมัติทั้งหมดในปีการศึกษาปัจจุบัน */
    public function countApproved(?string $academicYear = null): int
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare('
            SELECT COUNT(*)
            FROM clubs c
            WHERE c.status = "approved"
              AND (c.academic_year = ? OR EXISTS (SELECT 1 FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved"))
        ');
        $stmt->execute([$year, $year]);
        return (int)$stmt->fetchColumn();
    }

    /** ข้อมูลชมรมเดียว พร้อมชื่อประธาน ผู้อนุมัติ อาจารย์ที่ปรึกษา และจำนวนสมาชิก */
    public function findWithDetail(int $id, ?string $academicYear = null): ?array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT c.*, u.name AS pres_name, u.student_id AS pres_student_id,
                    appr.name AS approver_name,
                    adv_appr.name AS advisor_approver_name,
                    (SELECT COUNT(*) FROM club_members cm
                     WHERE cm.club_id = c.id AND cm.academic_year = ?) AS current_members
             FROM clubs c
             LEFT JOIN users u ON c.president_id = u.id
             LEFT JOIN users appr ON c.approved_by = appr.id
             LEFT JOIN users adv_appr ON c.advisor_approved_by = adv_appr.id
             WHERE c.id = ?'
        );
        $stmt->execute([$year, $id]);
        return $stmt->fetch() ?: null;
    }

    /** รายการชมรมสำหรับหน้าจัดการหลังบ้าน แยกตามบทบาทและปีการศึกษา */
    public function listForManage(string $role, int $userId, int $limit = 10, int $offset = 0, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $sql = 'SELECT c.*, u.student_id AS pres_id, u.name AS pres_name,
                       appr.name AS approver_name,
                       (SELECT COUNT(*) FROM club_members cm WHERE cm.club_id = c.id AND cm.academic_year = ?) AS member_count,
                       (SELECT COUNT(DISTINCT u2.faculty) FROM club_members cm2 JOIN users u2 ON cm2.user_id = u2.id WHERE cm2.club_id = c.id AND cm2.academic_year = ? AND u2.faculty IS NOT NULL AND u2.faculty != "") AS unique_faculties,
                       (SELECT GROUP_CONCAT(DISTINCT ua.name SEPARATOR ", ") FROM club_advisors ca JOIN users ua ON ca.user_id = ua.id WHERE ca.club_id = c.id AND ca.academic_year = ?) AS advisors_names
                FROM clubs c
                LEFT JOIN users u ON c.president_id = u.id
                LEFT JOIN users appr ON c.approved_by = appr.id';

        $where = [];
        $params = [$year, $year, $year];

        if ($academicYear !== null && $academicYear !== '' && $academicYear !== 'all') {
            $where[] = '(c.academic_year = ? OR EXISTS (SELECT 1 FROM club_members cm3 WHERE cm3.club_id = c.id AND cm3.academic_year = ?))';
            $params[] = $year;
            $params[] = $year;
        }

        if ($role === 'advisor') {
            $where[] = 'EXISTS (SELECT 1 FROM club_advisors ca2 WHERE ca2.club_id = c.id AND ca2.user_id = ?)';
            $params[] = $userId;
        } elseif ($role !== 'admin' && $role !== 'staff') {
            $where[] = 'c.president_id = ?';
            $params[] = $userId;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.id DESC';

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

    /** นับจำนวนชมรมทั้งหมดสำหรับหน้าจัดการ */
    public function countForManage(string $role, int $userId, ?string $academicYear = null): int
    {
        $where = [];
        $params = [];

        if ($academicYear !== null && $academicYear !== '' && $academicYear !== 'all') {
            $where[] = '(c.academic_year = ? OR EXISTS (SELECT 1 FROM club_members cm3 WHERE cm3.club_id = c.id AND cm3.academic_year = ?))';
            $params[] = $academicYear;
            $params[] = $academicYear;
        }

        if ($role === 'advisor') {
            $where[] = 'EXISTS (SELECT 1 FROM club_advisors ca2 WHERE ca2.club_id = c.id AND ca2.user_id = ?)';
            $params[] = $userId;
        } elseif ($role !== 'admin' && $role !== 'staff') {
            $where[] = 'c.president_id = ?';
            $params[] = $userId;
        }

        $sql = 'SELECT COUNT(*) FROM clubs c' . (!empty($where) ? ' WHERE ' . implode(' AND ', $where) : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** สร้างชมรมใหม่โดยเจ้าหน้าที่/ผู้ดูแลระบบ (เพิ่มด้วยมือ) */
    public function create(array $data): int
    {
        $year = $data['academic_year'] ?? getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'INSERT INTO clubs (
                club_name, description, advisor_name, max_members,
                club_logo, qr_code, president_id, status,
                academic_year, request_type, approved_at, approved_by
             ) VALUES (?, ?, ?, ?, ?, ?, ?, "approved", ?, "establishment", NOW(), ?)'
        );
        $stmt->execute([
            $data['club_name'],
            $data['description'],
            $data['advisor_name'] ?? null,
            (int)$data['max_members'],
            $data['club_logo'] ?: null,
            $data['qr_code'] ?: null,
            !empty($data['president_id']) ? (int)$data['president_id'] : null,
            $year,
            !empty($data['approved_by']) ? (int)$data['approved_by'] : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** ตรวจว่า user เป็นประธานของชมรมนี้หรือไม่ */
    public function isPresident(int $clubId, int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM clubs WHERE id = ? AND president_id = ?');
        $stmt->execute([$clubId, $userId]);
        return (bool)$stmt->fetch();
    }

    /** อัปเดตข้อมูลชมรมแบบ dynamic (เฉพาะ field ที่ส่งมา) */
    public function update(int $clubId, array $fields): void
    {
        $columns = [];
        $params = [];
        foreach ($fields as $col => $val) {
            if ($val === null && in_array($col, ['president_id', 'rejection_reason', 'member_verification_comment', 'approved_at', 'approved_by'], true)) {
                $columns[] = "$col = NULL";
                continue;
            }
            $columns[] = "$col = ?";
            $params[] = $val;
        }
        if (empty($columns)) {
            return;
        }
        $params[] = $clubId;
        $sql = 'UPDATE clubs SET ' . implode(', ', $columns) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM applications WHERE club_id = ?')->execute([$id]);
        $this->db->prepare('DELETE FROM clubs WHERE id = ?')->execute([$id]);
    }

    /** ข้อมูลความจุชมรม (max + จำนวนสมาชิกจริงในปีการศึกษาปัจจุบัน) */
    public function capacity(int $id, ?string $academicYear = null): ?array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT max_members, status, academic_year,
                (SELECT COUNT(*) FROM club_members
                 WHERE club_id = ? AND academic_year = ?) AS current_members
             FROM clubs WHERE id = ?'
        );
        $stmt->execute([$id, $year, $id]);
        return $stmt->fetch() ?: null;
    }

    /** ดึงรายชื่อชมรมที่ผู้ใช้งานเข้าร่วมในปีการศึกษาที่ระบุ พร้อมวันเวลาที่สมัคร */
    public function getJoinedClubs(int $userId, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT c.*, r.role_name AS member_role, r.role_key AS member_role_key,
                    cm.joined_at, cm.academic_year AS member_academic_year,
                    (SELECT COUNT(*) FROM club_members cm2 WHERE cm2.club_id = c.id AND cm2.academic_year = ?) AS current_members
             FROM club_members cm
             JOIN clubs c ON cm.club_id = c.id
             LEFT JOIN roles r ON cm.role_id = r.id
             WHERE cm.user_id = ? AND cm.academic_year = ? AND c.status = "approved"
             ORDER BY cm.joined_at DESC'
        );
        $stmt->execute([$year, $userId, $year]);
        return $stmt->fetchAll();
    }

    /** ดึงประวัติการเข้าร่วมชมรมของนักศึกษาทั้งหมดทุกปีการศึกษา */
    public function getAllJoinedClubsHistory(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.club_name, c.club_logo, c.qr_code,
                    r.role_name AS member_role, cm.joined_at, cm.academic_year
             FROM club_members cm
             JOIN clubs c ON cm.club_id = c.id
             LEFT JOIN roles r ON cm.role_id = r.id
             WHERE cm.user_id = ?
             ORDER BY cm.academic_year DESC, cm.joined_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** นับจำนวนชมรมที่ผู้ใช้งานเป็นสมาชิกในปีการศึกษาปัจจุบัน (จำกัดสูงสุด 2 ชมรม) */
    public function countJoinedClubs(int $userId, ?string $academicYear = null): int
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT cm.club_id)
             FROM club_members cm
             JOIN clubs c ON cm.club_id = c.id
             WHERE cm.user_id = ? AND cm.academic_year = ? AND c.status = "approved"'
        );
        $stmt->execute([$userId, $year]);
        return (int)$stmt->fetchColumn();
    }

    /** ดึงข้อมูลการเป็นสมาชิกของ user ในชมรมนี้ในปีการศึกษาปัจจุบัน (ใช้ตรวจสิทธิ์เห็น QR Code และแสดงวันเวลาสมัคร) */
    public function getMembershipRecord(int $userId, int $clubId, ?string $academicYear = null): ?array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT cm.*, r.role_name, r.role_key
             FROM club_members cm
             LEFT JOIN roles r ON cm.role_id = r.id
             WHERE cm.user_id = ? AND cm.club_id = ? AND cm.academic_year = ?
             LIMIT 1'
        );
        $stmt->execute([$userId, $clubId, $year]);
        return $stmt->fetch() ?: null;
    }

    /** ดึงรายการสมัครชมรมที่รอการอนุมัติ (คงไว้สำหรับความเข้ากันได้ย้อนหลัง) */
    public function getPendingApplications(int $userId, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT c.*, a.status, a.id AS app_id, a.applied_at,
                (SELECT COUNT(*) FROM club_members WHERE club_id = c.id AND academic_year = ?) AS current_members
             FROM applications a
             JOIN clubs c ON a.club_id = c.id
             WHERE a.user_id = ? AND a.academic_year = ? AND a.status = "pending" AND c.status = "approved"'
        );
        $stmt->execute([$year, $userId, $year]);
        return $stmt->fetchAll();
    }
}
