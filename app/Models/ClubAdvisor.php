<?php
namespace App\Models;

use App\Core\Model;

class ClubAdvisor extends Model
{
    /** ดึงรายชื่ออาจารย์ที่ปรึกษาทั้งหมดของชมรม (แยกตามปีการศึกษาหรือทั้งหมด) */
    public function getAdvisorsForClub(int $clubId, ?string $academicYear = null): array
    {
        $sql = '
            SELECT ca.*, u.student_id, u.name, u.email, u.phone, u.faculty, u.major,
                   adder.name AS added_by_name
            FROM club_advisors ca
            JOIN users u ON ca.user_id = u.id
            LEFT JOIN users adder ON ca.added_by = adder.id
            WHERE ca.club_id = ?
        ';
        $params = [$clubId];
        if ($academicYear !== null && $academicYear !== '') {
            $sql .= ' AND ca.academic_year = ?';
            $params[] = $academicYear;
        }
        $sql .= ' ORDER BY ca.is_primary DESC, ca.created_at ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** ตรวจสอบว่าผู้ใช้นี้เป็นอาจารย์ที่ปรึกษาของชมรมนี้หรือไม่ */
    public function isAdvisorOfClub(int $clubId, int $userId, ?string $academicYear = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM club_advisors WHERE club_id = ? AND user_id = ?';
        $params = [$clubId, $userId];
        if ($academicYear !== null && $academicYear !== '') {
            $sql .= ' AND academic_year = ?';
            $params[] = $academicYear;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** เพิ่มอาจารย์ที่ปรึกษาเข้าชมรม */
    public function addAdvisor(int $clubId, int $userId, string $academicYear, bool $isPrimary = false, ?int $addedBy = null): bool
    {
        $stmt = $this->db->prepare('
            INSERT INTO club_advisors (club_id, user_id, academic_year, is_primary, added_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE is_primary = GREATEST(is_primary, VALUES(is_primary))
        ');
        $ok = $stmt->execute([$clubId, $userId, $academicYear, $isPrimary ? 1 : 0, $addedBy]);

        // อัปเดต advisor_name ในตาราง clubs ให้เป็นรายชื่อรวมล่าสุด
        $this->syncAdvisorNameToClub($clubId, $academicYear);
        return $ok;
    }

    /** ลบอาจารย์ที่ปรึกษาออกจากชมรม */
    public function removeAdvisor(int $clubId, int $userId, string $academicYear): bool
    {
        $stmt = $this->db->prepare('DELETE FROM club_advisors WHERE club_id = ? AND user_id = ? AND academic_year = ?');
        $ok = $stmt->execute([$clubId, $userId, $academicYear]);
        $this->syncAdvisorNameToClub($clubId, $academicYear);
        return $ok;
    }

    /** ซิงค์รายชื่ออาจารย์ที่ปรึกษาลงฟิลด์ clubs.advisor_name เพื่อการแสดงผลที่รวดเร็ว */
    public function syncAdvisorNameToClub(int $clubId, string $academicYear): void
    {
        $advisors = $this->getAdvisorsForClub($clubId, $academicYear);
        if (!empty($advisors)) {
            $names = array_map(fn($a) => $a['name'], $advisors);
            $stmt = $this->db->prepare('UPDATE clubs SET advisor_name = ? WHERE id = ?');
            $stmt->execute([implode(', ', $names), $clubId]);
        }
    }

    /** ดึงรายการชมรมทั้งหมดที่อาจารย์ท่านนี้เป็นที่ปรึกษา */
    public function getClubsForAdvisor(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT DISTINCT c.*
            FROM clubs c
            JOIN club_advisors ca ON c.id = ca.club_id
            WHERE ca.user_id = ?
            ORDER BY c.status = "approved" DESC, c.id DESC
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** ดึงรายชื่อบัญชีผู้ใช้ทั้งหมดที่มีบทบาทเป็นอาจารย์ที่ปรึกษา (advisor) */
    public function listAllAdvisorUsers(): array
    {
        $stmt = $this->db->query('
            SELECT u.id, u.student_id, u.name, u.email, u.phone, u.faculty, u.major
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE r.role_key = "advisor" AND u.status = "active"
            ORDER BY u.name ASC
        ');
        return $stmt->fetchAll();
    }

    /** ดึง ID ของบทบาท advisor */
    public function getAdvisorRoleId(): ?int
    {
        $id = $this->db->query('SELECT id FROM roles WHERE role_key = "advisor" AND scope = "system" LIMIT 1')->fetchColumn();
        return $id !== false ? (int)$id : null;
    }
}
