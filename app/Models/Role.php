<?php
namespace App\Models;

use App\Core\Model;

class Role extends Model
{
    /** ดึงรายการบทบาทระบบหลัก (เช่น admin, staff, advisor, student) */
    public function listSystemRoles(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE scope = "system" ORDER BY id ASC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** ดึงรายการตำแหน่งของชมรม */
    public function listClubRoles(?int $clubId = null): array
    {
        if ($clubId === null) {
            $stmt = $this->db->prepare('SELECT * FROM roles WHERE scope = "club" AND club_id IS NULL');
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM roles
             WHERE scope = "club" AND (club_id IS NULL OR club_id = ?)
             ORDER BY club_id ASC, id ASC'
        );
        $stmt->execute([$clubId]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function createClubRole(?int $clubId, string $roleKey, string $roleName): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO roles (role_key, role_name, scope, club_id)
             VALUES (?, ?, "club", ?)'
        );
        return $stmt->execute([$roleKey, $roleName, $clubId]);
    }

    public function deleteClubRole(int $roleId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM roles WHERE id = ?');
        return $stmt->execute([$roleId]);
    }

    public function listPermissions(string $scope): array
    {
        $stmt = $this->db->prepare('SELECT * FROM permissions WHERE scope = ?');
        $stmt->execute([$scope]);
        return $stmt->fetchAll();
    }

    public function getRolePermissions(int $roleId): array
    {
        $stmt = $this->db->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
        $stmt->execute([$roleId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
    }

    public function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->beginTransaction();
        try {
            $stmtDel = $this->db->prepare('DELETE FROM role_permissions WHERE role_id = ?');
            $stmtDel->execute([$roleId]);

            if (!empty($permissionIds)) {
                $stmtIns = $this->db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
                foreach ($permissionIds as $permId) {
                    $stmtIns->execute([$roleId, (int)$permId]);
                }
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** ดึงข้อมูลสมาชิกชมรมทั้งหมดแยกตามปีการศึกษา พร้อมวันเวลาที่สมัคร */
    public function getClubMembers(int $clubId, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT cm.id AS member_record_id, cm.joined_at, cm.academic_year,
                    u.id AS user_id, u.student_id, u.name, u.email,
                    u.faculty, u.major, u.phone,
                    r.id AS role_id, r.role_name, r.role_key
             FROM club_members cm
             JOIN users u ON cm.user_id = u.id
             LEFT JOIN roles r ON cm.role_id = r.id
             WHERE cm.club_id = ? AND cm.academic_year = ?
             ORDER BY CASE WHEN r.role_key = "president" THEN 1
                           WHEN r.role_key = "officer" THEN 2
                           WHEN r.id IS NULL THEN 4
                           ELSE 3 END ASC, cm.joined_at ASC'
        );
        $stmt->execute([$clubId, $year]);
        return $stmt->fetchAll();
    }

    /** ดึงข้อมูลสมาชิกชมรมแบบแบ่งหน้า แยกตามปีการศึกษา */
    public function getClubMembersPaginated(int $clubId, int $limit, int $offset, ?string $academicYear = null): array
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare(
            'SELECT cm.id AS member_record_id, cm.joined_at, cm.academic_year,
                    u.id AS user_id, u.student_id, u.name, u.email,
                    u.faculty, u.major, u.phone,
                    r.id AS role_id, r.role_name, r.role_key
             FROM club_members cm
             JOIN users u ON cm.user_id = u.id
             LEFT JOIN roles r ON cm.role_id = r.id
             WHERE cm.club_id = ? AND cm.academic_year = ?
             ORDER BY CASE WHEN r.role_key = "president" THEN 1
                           WHEN r.role_key = "officer" THEN 2
                           WHEN r.id IS NULL THEN 4
                           ELSE 3 END ASC, cm.joined_at ASC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $clubId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $year);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** นับจำนวนสมาชิกชมรมในปีการศึกษาที่ระบุ */
    public function countClubMembers(int $clubId, ?string $academicYear = null): int
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND academic_year = ?');
        $stmt->execute([$clubId, $year]);
        return (int)$stmt->fetchColumn();
    }

    /** เพิ่มสมาชิกเข้าชมรมด้วยมือ (โดยเจ้าหน้าที่ / อาจารย์ที่ปรึกษา / ประธานชมรม) */
    public function addClubMemberManual(int $clubId, int $userId, string $academicYear, int $roleId = 5): array
    {
        $this->db->beginTransaction();
        try {
            // ตรวจว่าอยู่ในชมรมนี้ในปีการศึกษานี้แล้วหรือยัง
            $stmtCheck = $this->db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND user_id = ? AND academic_year = ?');
            $stmtCheck->execute([$clubId, $userId, $academicYear]);
            if ((int)$stmtCheck->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'already_member'];
            }

            // ตรวจโควตาสูงสุด 2 ชมรมของนักศึกษาในปีการศึกษานี้
            $stmtQuota = $this->db->prepare('
                SELECT COUNT(DISTINCT cm.club_id)
                FROM club_members cm
                JOIN clubs c ON cm.club_id = c.id
                WHERE cm.user_id = ? AND cm.academic_year = ? AND c.status = "approved"
            ');
            $stmtQuota->execute([$userId, $academicYear]);
            if ((int)$stmtQuota->fetchColumn() >= Application::MAX_CLUBS_PER_STUDENT) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'limit_reached'];
            }

            $now = date('Y-m-d H:i:s');
            $stmtIns = $this->db->prepare('INSERT INTO club_members (club_id, user_id, role_id, academic_year, joined_at) VALUES (?, ?, ?, ?, ?)');
            $stmtIns->execute([$clubId, $userId, $roleId, $academicYear, $now]);

            // บันทึกประวัติใน applications เพื่อให้มีวันเวลาอ้างอิงครบถ้วน
            $stmtApp = $this->db->prepare('INSERT INTO applications (user_id, club_id, status, academic_year, applied_at) VALUES (?, ?, "approved", ?, ?)');
            $stmtApp->execute([$userId, $clubId, $academicYear, $now]);

            // หากกำหนดตำแหน่งเป็นประธานชมรม ให้อัปเดต clubs.president_id ด้วย
            $role = $this->find($roleId);
            if ($role && $role['role_key'] === 'president') {
                $this->db->prepare('UPDATE clubs SET president_id = ? WHERE id = ?')->execute([$userId, $clubId]);
            }

            $this->db->commit();
            return ['ok' => true];
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** กำหนดตำแหน่ง (Role) ให้กับสมาชิกชมรมในปีการศึกษาที่ระบุ */
    public function assignMemberRole(int $clubId, int $userId, ?int $roleId, ?string $academicYear = null): bool
    {
        $year = $academicYear ?: getCurrentAcademicYear();

        if ($roleId !== null) {
            $role = $this->find($roleId);
            if ($role && $role['role_key'] === 'president') {
                $stmtClub = $this->db->prepare('UPDATE clubs SET president_id = ? WHERE id = ?');
                $stmtClub->execute([$userId, $clubId]);

                $stmtRevoke = $this->db->prepare(
                    'UPDATE club_members SET role_id = 5
                     WHERE club_id = ? AND role_id = ? AND user_id != ? AND academic_year = ?'
                );
                $stmtRevoke->execute([$clubId, $roleId, $userId, $year]);
            }
        } else {
            $stmtCheckPres = $this->db->prepare(
                'SELECT r.role_key FROM club_members cm
                 JOIN roles r ON cm.role_id = r.id
                 WHERE cm.club_id = ? AND cm.user_id = ? AND cm.academic_year = ?'
            );
            $stmtCheckPres->execute([$clubId, $userId, $year]);
            $currentRoleKey = $stmtCheckPres->fetchColumn();
            if ($currentRoleKey === 'president') {
                $stmtClub = $this->db->prepare('UPDATE clubs SET president_id = NULL WHERE id = ?');
                $stmtClub->execute([$clubId]);
            }
        }

        $stmt = $this->db->prepare(
            'UPDATE club_members SET role_id = ? WHERE club_id = ? AND user_id = ? AND academic_year = ?'
        );
        return $stmt->execute([$roleId, $clubId, $userId, $year]);
    }

    /** คัดสมาชิกออกจากชมรมในปีการศึกษาที่ระบุ */
    public function removeClubMember(int $clubId, int $userId, ?string $academicYear = null): bool
    {
        $year = $academicYear ?: getCurrentAcademicYear();
        $this->db->beginTransaction();
        try {
            $stmtCheck = $this->db->prepare('SELECT president_id FROM clubs WHERE id = ?');
            $stmtCheck->execute([$clubId]);
            $presId = $stmtCheck->fetchColumn();
            if ((int)$presId === $userId && $year === getCurrentAcademicYear()) {
                $stmtUpdateClub = $this->db->prepare('UPDATE clubs SET president_id = NULL WHERE id = ?');
                $stmtUpdateClub->execute([$clubId]);
            }

            $stmtDelMem = $this->db->prepare('DELETE FROM club_members WHERE club_id = ? AND user_id = ? AND academic_year = ?');
            $stmtDelMem->execute([$clubId, $userId, $year]);

            $stmtDelApp = $this->db->prepare(
                'UPDATE applications SET status = "rejected" WHERE club_id = ? AND user_id = ? AND academic_year = ? AND status = "approved"'
            );
            $stmtDelApp->execute([$clubId, $userId, $year]);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** ตรวจสอบว่าผู้ใช้มีสิทธิ์ใช้งานตามคีย์ที่กำหนดหรือไม่ */
    public function hasPermission(int $userId, string $permissionKey, ?int $clubId = null): bool
    {
        $stmtUser = $this->db->prepare(
            'SELECT u.role_id, r.role_key
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.id = ?'
        );
        $stmtUser->execute([$userId]);
        $user = $stmtUser->fetch();
        if (!$user) return false;

        if ($user['role_key'] === 'admin') {
            return true;
        }

        if ($clubId !== null) {
            $stmtPres = $this->db->prepare('SELECT COUNT(*) FROM clubs WHERE id = ? AND president_id = ?');
            $stmtPres->execute([$clubId, $userId]);
            if ((int)$stmtPres->fetchColumn() > 0) {
                return true;
            }

            $stmtAdv = $this->db->prepare('SELECT COUNT(*) FROM club_advisors WHERE club_id = ? AND user_id = ?');
            $stmtAdv->execute([$clubId, $userId]);
            if ((int)$stmtAdv->fetchColumn() > 0) {
                return true;
            }

            $stmtClubPerm = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM club_members cm
                 JOIN roles r ON cm.role_id = r.id
                 JOIN role_permissions rp ON r.id = rp.role_id
                 JOIN permissions p ON rp.permission_id = p.id
                 WHERE cm.club_id = ? AND cm.user_id = ? AND p.perm_key = ?'
            );
            $stmtClubPerm->execute([$clubId, $userId, $permissionKey]);
            if ((int)$stmtClubPerm->fetchColumn() > 0) {
                return true;
            }
        }

        $stmtSysPerm = $this->db->prepare(
            'SELECT COUNT(*)
             FROM role_permissions rp
             JOIN permissions p ON rp.permission_id = p.id
             WHERE rp.role_id = ? AND p.perm_key = ?'
        );
        $stmtSysPerm->execute([$user['role_id'], $permissionKey]);
        return (int)$stmtSysPerm->fetchColumn() > 0;
    }
}
