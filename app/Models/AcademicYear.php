<?php
namespace App\Models;

use App\Core\Model;

class AcademicYear extends Model
{
    public function all(): array
    {
        return $this->db->query('SELECT * FROM academic_years ORDER BY year_label DESC')->fetchAll();
    }

    public function getCurrent(): string
    {
        $year = $this->db->query('SELECT year_label FROM academic_years WHERE is_current = 1 ORDER BY id DESC LIMIT 1')->fetchColumn();
        return ($year !== false && $year !== '') ? (string)$year : (string)((int)date('Y') + 543);
    }

    public function exists(string $yearLabel): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM academic_years WHERE year_label = ?');
        $stmt->execute([$yearLabel]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(string $yearLabel, bool $setAsCurrent = false): bool
    {
        $this->db->beginTransaction();
        try {
            if ($setAsCurrent) {
                $this->db->exec('UPDATE academic_years SET is_current = 0');
            }
            $stmt = $this->db->prepare('INSERT INTO academic_years (year_label, is_current) VALUES (?, ?)');
            $stmt->execute([$yearLabel, $setAsCurrent ? 1 : 0]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function setCurrent(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->exec('UPDATE academic_years SET is_current = 0');
            $stmt = $this->db->prepare('UPDATE academic_years SET is_current = 1 WHERE id = ?');
            $stmt->execute([$id]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** ดึงสรุปข้อมูลชมรมและจำนวนสมาชิกแยกตามปีการศึกษา (สำหรับเรียกดูย้อนหลัง) */
    public function getClubsByAcademicYear(string $academicYear, ?int $advisorUserId = null): array
    {
        $sql = '
            SELECT c.id, c.club_name, c.club_logo, c.max_members, c.status,
                   c.academic_year AS club_active_year,
                   c.approved_at AS club_approved_at,
                   u.name AS pres_name, u.student_id AS pres_student_id,
                   (SELECT COUNT(*) FROM club_members cm WHERE cm.club_id = c.id AND cm.academic_year = ?) AS member_count,
                   (SELECT cr.request_type FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved" ORDER BY cr.id DESC LIMIT 1) AS req_type,
                   (SELECT cr.approved_at FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved" ORDER BY cr.id DESC LIMIT 1) AS req_approved_at,
                   (SELECT cr.id FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved" ORDER BY cr.id DESC LIMIT 1) AS req_id,
                   (SELECT cr.document_pdf FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved" ORDER BY cr.id DESC LIMIT 1) AS req_pdf,
                   (SELECT GROUP_CONCAT(DISTINCT ua.name SEPARATOR ", ")
                    FROM club_advisors ca
                    JOIN users ua ON ca.user_id = ua.id
                    WHERE ca.club_id = c.id AND ca.academic_year = ?) AS advisors_names
            FROM clubs c
            LEFT JOIN users u ON c.president_id = u.id
            WHERE (
                c.academic_year = ?
                OR EXISTS (SELECT 1 FROM club_members cm2 WHERE cm2.club_id = c.id AND cm2.academic_year = ?)
                OR EXISTS (SELECT 1 FROM club_requests cr2 WHERE cr2.club_id = c.id AND cr2.academic_year = ? AND cr2.status = "approved")
            )
        ';
        $params = [
            $academicYear, $academicYear, $academicYear, $academicYear, $academicYear,
            $academicYear, $academicYear, $academicYear, $academicYear
        ];

        if ($advisorUserId !== null) {
            $sql .= ' AND EXISTS (SELECT 1 FROM club_advisors ca3 WHERE ca3.club_id = c.id AND ca3.user_id = ?)';
            $params[] = $advisorUserId;
        }

        $sql .= ' ORDER BY c.club_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** สรุปจำนวนสถิติรวมของปีการศึกษาที่เลือก */
    public function getYearStats(string $academicYear): array
    {
        $stmtClubs = $this->db->prepare('
            SELECT COUNT(DISTINCT c.id)
            FROM clubs c
            WHERE c.status = "approved" AND (
                c.academic_year = ?
                OR EXISTS (SELECT 1 FROM club_members cm WHERE cm.club_id = c.id AND cm.academic_year = ?)
                OR EXISTS (SELECT 1 FROM club_requests cr WHERE cr.club_id = c.id AND cr.academic_year = ? AND cr.status = "approved")
            )
        ');
        $stmtClubs->execute([$academicYear, $academicYear, $academicYear]);
        $totalClubs = (int)$stmtClubs->fetchColumn();

        $stmtMembers = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE academic_year = ?');
        $stmtMembers->execute([$academicYear]);
        $totalMemberships = (int)$stmtMembers->fetchColumn();

        $stmtUnique = $this->db->prepare('SELECT COUNT(DISTINCT user_id) FROM club_members WHERE academic_year = ?');
        $stmtUnique->execute([$academicYear]);
        $uniqueStudents = (int)$stmtUnique->fetchColumn();

        $stmtReqs = $this->db->prepare('SELECT COUNT(*) FROM club_requests WHERE academic_year = ? AND status = "approved"');
        $stmtReqs->execute([$academicYear]);
        $approvedRequests = (int)$stmtReqs->fetchColumn();

        return [
            'total_clubs' => $totalClubs,
            'total_memberships' => $totalMemberships,
            'unique_students' => $uniqueStudents,
            'approved_requests' => $approvedRequests,
        ];
    }
}
