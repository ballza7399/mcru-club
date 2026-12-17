<?php
namespace App\Models;

use App\Core\Model;

class DocumentTemplate extends Model
{
    public function listActive(?string $category = null): array
    {
        $sql = 'SELECT d.*, u.name AS uploader_name FROM document_templates d LEFT JOIN users u ON d.uploaded_by = u.id WHERE d.is_active = 1';
        $params = [];
        if ($category !== null && $category !== '') {
            $sql .= ' AND d.category = ?';
            $params[] = $category;
        }
        $sql .= ' ORDER BY d.category ASC, d.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listAll(): array
    {
        return $this->db->query('
            SELECT d.*, u.name AS uploader_name
            FROM document_templates d
            LEFT JOIN users u ON d.uploaded_by = u.id
            ORDER BY d.category ASC, d.id DESC
        ')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM document_templates WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO document_templates (title, category, description, file_path, original_filename, uploaded_by, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ');
        $stmt->execute([
            $data['title'],
            $data['category'],
            $data['description'] ?: null,
            $data['file_path'],
            $data['original_filename'] ?: null,
            $data['uploaded_by'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $doc = $this->find($id);
        if ($doc && !empty($doc['file_path'])) {
            $abs = BASE_PATH . '/' . ltrim($doc['file_path'], '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        $stmt = $this->db->prepare('DELETE FROM document_templates WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
