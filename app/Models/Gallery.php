<?php
namespace App\Models;

use App\Core\Model;

class Gallery extends Model
{
    /** ดึงรายการรูปภาพกิจกรรมในระบบ */
    public function all(int $limit = 12): array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, c.club_name 
             FROM gallery g
             LEFT JOIN clubs c ON g.club_id = c.id
             ORDER BY g.created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** ดึงรายการรูปภาพกิจกรรมของชมรมเฉพาะเจาะจง */
    public function forClub(int $clubId): array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, c.club_name 
             FROM gallery g 
             LEFT JOIN clubs c ON g.club_id = c.id
             WHERE g.club_id = ?
             ORDER BY g.created_at DESC'
        );
        $stmt->execute([$clubId]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM gallery WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO gallery (club_id, title, image_path)
             VALUES (?, ?, ?)'
        );
        return $stmt->execute([
            $data['club_id'] ?? null,
            $data['title'],
            $data['image_path']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM gallery WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /** ดึงรายการรูปภาพกิจกรรมในระบบแบบแบ่งหน้า */
    public function allPaginated(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, c.club_name 
             FROM gallery g
             LEFT JOIN clubs c ON g.club_id = c.id
             ORDER BY g.created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** นับจำนวนรูปภาพกิจกรรมทั้งหมด */
    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
    }

    /** ดึงรายการรูปภาพกิจกรรมของชมรมเฉพาะเจาะจงแบบแบ่งหน้า */
    public function forClubPaginated(int $clubId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, c.club_name 
             FROM gallery g 
             LEFT JOIN clubs c ON g.club_id = c.id
             WHERE g.club_id = ?
             ORDER BY g.created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $clubId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** นับจำนวนรูปภาพกิจกรรมของชมรมเฉพาะเจาะจง */
    public function countForClub(int $clubId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM gallery WHERE club_id = ?');
        $stmt->execute([$clubId]);
        return (int)$stmt->fetchColumn();
    }
}
