<?php
namespace App\Models;

use App\Core\Model;

class ClubRequest extends Model
{
    /** สร้างคำขอจัดตั้งชมรมใหม่ หรือ คำขอต่ออายุชมรม */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO club_requests (
                club_id, request_type, academic_year, submitted_by,
                club_name, description, objectives, max_members,
                club_logo, qr_code, document_pdf, advisor_id, advisor_name, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['club_id'] ?? null,
            $data['request_type'],
            $data['academic_year'],
            $data['submitted_by'],
            $data['club_name'],
            $data['description'],
            $data['objectives'] ?? null,
            (int)($data['max_members'] ?? 50),
            $data['club_logo'] ?: null,
            $data['qr_code'] ?: null,
            $data['document_pdf'] ?: null,
            !empty($data['advisor_id']) ? (int)$data['advisor_id'] : null,
            $data['advisor_name'] ?: null,
            $data['status'] ?? 'pending_advisor',
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** อัปเดตคำขอเมื่อผู้ยื่นแก้ไขและส่งใหม่ */
    public function updateSubmission(int $id, array $data): bool
    {
        $stmt = $this->db->prepare('
            UPDATE club_requests
            SET club_name = ?,
                description = ?,
                objectives = ?,
                max_members = ?,
                club_logo = ?,
                qr_code = ?,
                document_pdf = ?,
                advisor_id = ?,
                advisor_name = ?,
                status = ?,
                returned_by_role = NULL
            WHERE id = ?
        ');
        return $stmt->execute([
            $data['club_name'],
            $data['description'],
            $data['objectives'] ?? null,
            (int)($data['max_members'] ?? 50),
            $data['club_logo'] ?: null,
            $data['qr_code'] ?: null,
            $data['document_pdf'] ?: null,
            !empty($data['advisor_id']) ? (int)$data['advisor_id'] : null,
            $data['advisor_name'] ?: null,
            $data['status'] ?? 'pending_advisor',
            $id,
        ]);
    }

    /** ดึงรายละเอียดคำขอแบบครบถ้วน พร้อมชื่อผู้ยื่น อาจารย์ และผู้อนุมัติ */
    public function findDetail(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT cr.*,
                   sub.name AS proposer_name, sub.student_id AS proposer_student_id,
                   sub.faculty AS proposer_faculty, sub.major AS proposer_major,
                   sub.phone AS proposer_phone, sub.email AS proposer_email,
                   adv.name AS advisor_user_name, adv.email AS advisor_email, adv.phone AS advisor_phone,
                   adv_rev.name AS advisor_reviewer_name,
                   stf_rev.name AS staff_reviewer_name,
                   appr.name AS approver_name
            FROM club_requests cr
            JOIN users sub ON cr.submitted_by = sub.id
            LEFT JOIN users adv ON cr.advisor_id = adv.id
            LEFT JOIN users adv_rev ON cr.advisor_reviewed_by = adv_rev.id
            LEFT JOIN users stf_rev ON cr.staff_reviewed_by = stf_rev.id
            LEFT JOIN users appr ON cr.approved_by = appr.id
            WHERE cr.id = ?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** ดึงคำขอล่าสุดของผู้ยื่น (สำหรับจัดตั้งชมรมใหม่ในปีการศึกษาปัจจุบัน) */
    public function findLatestEstablishmentByUser(int $userId, string $academicYear): ?array
    {
        $stmt = $this->db->prepare('
            SELECT cr.*,
                   adv.name AS advisor_user_name,
                   adv_rev.name AS advisor_reviewer_name,
                   stf_rev.name AS staff_reviewer_name,
                   appr.name AS approver_name
            FROM club_requests cr
            LEFT JOIN users adv ON cr.advisor_id = adv.id
            LEFT JOIN users adv_rev ON cr.advisor_reviewed_by = adv_rev.id
            LEFT JOIN users stf_rev ON cr.staff_reviewed_by = stf_rev.id
            LEFT JOIN users appr ON cr.approved_by = appr.id
            WHERE cr.submitted_by = ? AND cr.request_type = "establishment" AND cr.academic_year = ?
            ORDER BY cr.id DESC LIMIT 1
        ');
        $stmt->execute([$userId, $academicYear]);
        return $stmt->fetch() ?: null;
    }

    /** ดึงคำขอต่ออายุล่าสุดของชมรมในปีการศึกษาที่ระบุ */
    public function findLatestRenewalForClub(int $clubId, string $academicYear): ?array
    {
        $stmt = $this->db->prepare('
            SELECT cr.*,
                   adv.name AS advisor_user_name,
                   adv_rev.name AS advisor_reviewer_name,
                   stf_rev.name AS staff_reviewer_name,
                   appr.name AS approver_name
            FROM club_requests cr
            LEFT JOIN users adv ON cr.advisor_id = adv.id
            LEFT JOIN users adv_rev ON cr.advisor_reviewed_by = adv_rev.id
            LEFT JOIN users stf_rev ON cr.staff_reviewed_by = stf_rev.id
            LEFT JOIN users appr ON cr.approved_by = appr.id
            WHERE cr.club_id = ? AND cr.request_type = "renewal" AND cr.academic_year = ?
            ORDER BY cr.id DESC LIMIT 1
        ');
        $stmt->execute([$clubId, $academicYear]);
        return $stmt->fetch() ?: null;
    }

    /** ประวัติคำขอทั้งหมดของชมรม */
    public function listByClub(int $clubId): array
    {
        $stmt = $this->db->prepare('
            SELECT cr.*, appr.name AS approver_name, adv_rev.name AS advisor_reviewer_name
            FROM club_requests cr
            LEFT JOIN users appr ON cr.approved_by = appr.id
            LEFT JOIN users adv_rev ON cr.advisor_reviewed_by = adv_rev.id
            WHERE cr.club_id = ?
            ORDER BY cr.academic_year DESC, cr.id DESC
        ');
        $stmt->execute([$clubId]);
        return $stmt->fetchAll();
    }

    /** รายการคำขอสำหรับหน้าจัดการหลังบ้าน (กรองตามบทบาท, ประเภท, ปีการศึกษา, สถานะ) */
    public function listForReview(string $role, int $userId, array $filters = [], int $limit = 15, int $offset = 0): array
    {
        [$whereSql, $params] = $this->buildReviewWhere($role, $userId, $filters);

        $orderSql = ($role === 'advisor')
            ? 'ORDER BY CASE cr.status WHEN "pending_advisor" THEN 1 WHEN "correcting" THEN 2 WHEN "pending_staff" THEN 3 WHEN "approved" THEN 4 ELSE 5 END ASC, cr.id DESC'
            : 'ORDER BY CASE cr.status WHEN "pending_staff" THEN 1 WHEN "pending_advisor" THEN 2 WHEN "correcting" THEN 3 WHEN "approved" THEN 4 ELSE 5 END ASC, cr.id DESC';

        $sql = "
            SELECT cr.*,
                   sub.name AS proposer_name, sub.student_id AS proposer_student_id,
                   adv.name AS advisor_user_name,
                   adv_rev.name AS advisor_reviewer_name,
                   appr.name AS approver_name
            FROM club_requests cr
            JOIN users sub ON cr.submitted_by = sub.id
            LEFT JOIN users adv ON cr.advisor_id = adv.id
            LEFT JOIN users adv_rev ON cr.advisor_reviewed_by = adv_rev.id
            LEFT JOIN users appr ON cr.approved_by = appr.id
            {$whereSql}
            {$orderSql}
            LIMIT ? OFFSET ?
        ";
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

    public function countForReview(string $role, int $userId, array $filters = []): int
    {
        [$whereSql, $params] = $this->buildReviewWhere($role, $userId, $filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM club_requests cr {$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function buildReviewWhere(string $role, int $userId, array $filters): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($role === 'advisor') {
            $where[] = '(cr.advisor_id = ? OR EXISTS (SELECT 1 FROM club_advisors ca WHERE ca.club_id = cr.club_id AND ca.user_id = ?))';
            $params[] = $userId;
            $params[] = $userId;
        }

        if (!empty($filters['request_type']) && in_array($filters['request_type'], ['establishment', 'renewal'], true)) {
            $where[] = 'cr.request_type = ?';
            $params[] = $filters['request_type'];
        }
        if (!empty($filters['academic_year'])) {
            $where[] = 'cr.academic_year = ?';
            $params[] = $filters['academic_year'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'cr.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = 'cr.club_name LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    /** ตรวจสอบสิทธิ์ของอาจารย์ที่ปรึกษาต่อคำขอนี้ */
    public function canAdvisorReview(array $request, int $advisorUserId): bool
    {
        if (!empty($request['advisor_id']) && (int)$request['advisor_id'] === $advisorUserId) {
            return true;
        }
        if (!empty($request['club_id'])) {
            return (new ClubAdvisor)->isAdvisorOfClub((int)$request['club_id'], $advisorUserId);
        }
        return false;
    }

    /** อาจารย์ที่ปรึกษาอนุมัติเพื่อส่งต่อให้เจ้าหน้าที่กองพัฒฯ */
    public function advisorApprove(int $requestId, int $advisorUserId, ?string $comment = null): void
    {
        $stmt = $this->db->prepare('
            UPDATE club_requests
            SET status = "pending_staff",
                advisor_comment = ?,
                advisor_reviewed_at = NOW(),
                advisor_reviewed_by = ?,
                returned_by_role = NULL
            WHERE id = ?
        ');
        $stmt->execute([$comment ?: null, $advisorUserId, $requestId]);
    }

    /** อาจารย์ที่ปรึกษาส่งกลับแก้ไข */
    public function advisorReturnForCorrection(int $requestId, int $advisorUserId, string $comment): void
    {
        $stmt = $this->db->prepare('
            UPDATE club_requests
            SET status = "correcting",
                returned_by_role = "advisor",
                advisor_comment = ?,
                advisor_reviewed_at = NOW(),
                advisor_reviewed_by = ?
            WHERE id = ?
        ');
        $stmt->execute([$comment, $advisorUserId, $requestId]);
    }

    /** เจ้าหน้าที่กองพัฒฯ / Admin อนุมัติคำขอ -> สร้างหรืออัปเดตชมรมขึ้นหน้าเว็บอัตโนมัติพร้อมบันทึกวันเวลา */
    public function staffApprove(int $requestId, int $staffUserId, ?string $comment = null): int
    {
        $req = $this->findDetail($requestId);
        if (!$req) {
            throw new \Exception('ไม่พบคำขอที่ต้องการอนุมัติ', 404);
        }

        $this->db->beginTransaction();
        try {
            $clubId = !empty($req['club_id']) ? (int)$req['club_id'] : 0;

            if ($req['request_type'] === 'establishment' && $clubId === 0) {
                // สร้างชมรมใหม่ขึ้นหน้าเว็บอัตโนมัติ
                $stmtCreate = $this->db->prepare('
                    INSERT INTO clubs (
                        club_name, description, objectives, advisor_name, max_members,
                        club_logo, qr_code, establishment_document, president_id,
                        status, academic_year, request_type,
                        advisor_approved_at, advisor_approved_by,
                        approved_at, approved_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "approved", ?, "establishment", ?, ?, NOW(), ?)
                ');
                $stmtCreate->execute([
                    $req['club_name'],
                    $req['description'],
                    $req['objectives'],
                    $req['advisor_name'] ?: ($req['advisor_user_name'] ?? null),
                    (int)$req['max_members'],
                    $req['club_logo'],
                    $req['qr_code'],
                    $req['document_pdf'],
                    (int)$req['submitted_by'],
                    $req['academic_year'],
                    $req['advisor_reviewed_at'],
                    $req['advisor_reviewed_by'],
                    $staffUserId,
                ]);
                $clubId = (int)$this->db->lastInsertId();
            } else {
                // ต่ออายุ หรือ ชมรมมีอยู่แล้ว -> อัปเดตข้อมูล + สถานะ approved + ปีการศึกษา + วันเวลาอนุมัติ
                $stmtUpd = $this->db->prepare('
                    UPDATE clubs
                    SET club_name = ?,
                        description = ?,
                        objectives = COALESCE(?, objectives),
                        advisor_name = COALESCE(?, advisor_name),
                        max_members = ?,
                        club_logo = COALESCE(?, club_logo),
                        qr_code = COALESCE(?, qr_code),
                        establishment_document = COALESCE(?, establishment_document),
                        status = "approved",
                        academic_year = ?,
                        request_type = ?,
                        rejection_reason = NULL,
                        advisor_approved_at = COALESCE(?, advisor_approved_at),
                        advisor_approved_by = COALESCE(?, advisor_approved_by),
                        approved_at = NOW(),
                        approved_by = ?
                    WHERE id = ?
                ');
                $stmtUpd->execute([
                    $req['club_name'],
                    $req['description'],
                    $req['objectives'],
                    $req['advisor_name'] ?: ($req['advisor_user_name'] ?? null),
                    (int)$req['max_members'],
                    $req['club_logo'] ?: null,
                    $req['qr_code'] ?: null,
                    $req['document_pdf'] ?: null,
                    $req['academic_year'],
                    $req['request_type'],
                    $req['advisor_reviewed_at'],
                    $req['advisor_reviewed_by'],
                    $staffUserId,
                    $clubId,
                ]);
            }

            // อัปเดตสถานะในตาราง club_requests พร้อมบันทึกวันเวลาอนุมัติ
            $stmtReqUpd = $this->db->prepare('
                UPDATE club_requests
                SET club_id = ?,
                    status = "approved",
                    staff_comment = ?,
                    staff_reviewed_at = NOW(),
                    staff_reviewed_by = ?,
                    approved_at = NOW(),
                    approved_by = ?,
                    returned_by_role = NULL
                WHERE id = ?
            ');
            $stmtReqUpd->execute([$clubId, $comment ?: null, $staffUserId, $staffUserId, $requestId]);

            // เพิ่มผู้ยื่นเป็นประธานชมรมใน club_members ของปีการศึกษานั้น (ถ้ายังไม่เป็น)
            $stmtCheckMem = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND user_id = ? AND academic_year = ?');
            $stmtCheckMem->execute([$clubId, $req['submitted_by'], $req['academic_year']]);
            if ((int)$stmtCheckMem->fetchColumn() === 0) {
                $stmtAddMem = $this->db->prepare('INSERT INTO club_members (club_id, user_id, role_id, academic_year) VALUES (?, ?, 3, ?)');
                $stmtAddMem->execute([$clubId, $req['submitted_by'], $req['academic_year']]);
            }

            // เชื่อมอาจารย์ที่ปรึกษาลงตาราง club_advisors สำหรับปีการศึกษานี้
            if (!empty($req['advisor_id'])) {
                $stmtAdv = $this->db->prepare('
                    INSERT INTO club_advisors (club_id, user_id, academic_year, is_primary, added_by)
                    VALUES (?, ?, ?, 1, ?)
                    ON DUPLICATE KEY UPDATE is_primary = 1
                ');
                $stmtAdv->execute([$clubId, (int)$req['advisor_id'], $req['academic_year'], $staffUserId]);
            }

            // กรณีต่ออายุ: คัดลอกอาจารย์ที่ปรึกษาเดิมจากปีก่อนหน้ามาให้ด้วยหากยังไม่มีในปีใหม่
            if ($req['request_type'] === 'renewal') {
                $stmtPrevAdv = $this->db->prepare('
                    INSERT IGNORE INTO club_advisors (club_id, user_id, academic_year, is_primary, added_by)
                    SELECT club_id, user_id, ?, is_primary, ?
                    FROM club_advisors
                    WHERE club_id = ? AND academic_year != ?
                ');
                $stmtPrevAdv->execute([$req['academic_year'], $staffUserId, $clubId, $req['academic_year']]);
            }

            $this->db->commit();
            return $clubId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** เจ้าหน้าที่กองพัฒฯ ส่งกลับแก้ไข */
    public function staffReturnForCorrection(int $requestId, int $staffUserId, string $comment): void
    {
        $stmt = $this->db->prepare('
            UPDATE club_requests
            SET status = "correcting",
                returned_by_role = "staff",
                staff_comment = ?,
                staff_reviewed_at = NOW(),
                staff_reviewed_by = ?
            WHERE id = ?
        ');
        $stmt->execute([$comment, $staffUserId, $requestId]);
    }

    /** เจ้าหน้าที่กองพัฒฯ ปฏิเสธคำขอ */
    public function staffReject(int $requestId, int $staffUserId, string $comment): void
    {
        $stmt = $this->db->prepare('
            UPDATE club_requests
            SET status = "rejected",
                staff_comment = ?,
                staff_reviewed_at = NOW(),
                staff_reviewed_by = ?
            WHERE id = ?
        ');
        $stmt->execute([$comment, $staffUserId, $requestId]);
    }

    /** ลบคำขอที่ถูกปฏิเสธเพื่อให้ยื่นใหม่ได้ */
    public function deleteRejectedForUser(int $userId, string $requestType, string $academicYear): void
    {
        $stmt = $this->db->prepare('
            DELETE FROM club_requests
            WHERE submitted_by = ? AND request_type = ? AND academic_year = ? AND status = "rejected"
        ');
        $stmt->execute([$userId, $requestType, $academicYear]);
    }
}
