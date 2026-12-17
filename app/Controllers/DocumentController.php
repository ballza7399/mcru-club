<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\DocumentTemplate;

class DocumentController extends Controller
{
    /** หน้าดาวน์โหลดแบบฟอร์มเอกสารสำหรับผู้ใช้ทั่วไป / นักศึกษา / ประธานชมรม */
    public function index(): void
    {
        $docModel = new DocumentTemplate;
        $establishmentDocs = $docModel->listActive('establishment');
        $renewalDocs = $docModel->listActive('renewal');
        $otherDocs = $docModel->listActive('other');

        $this->view('documents/index', [
            'establishmentDocs' => $establishmentDocs,
            'renewalDocs'       => $renewalDocs,
            'otherDocs'         => $otherDocs,
            'pageTitle'         => 'ดาวน์โหลดแบบฟอร์มขอจัดตั้งและต่ออายุชมรม'
        ]);
    }

    /** แบบฟอร์มเปล่าแบบพิมพ์เป็น PDF ได้ทันที (กรณีเจ้าหน้าที่ยังไม่ได้อัปโหลดไฟล์หรือต้องการแบบฟอร์มพร้อมพิมพ์) */
    public function blankForm(string $type): void
    {
        if (!in_array($type, ['establishment', 'renewal'], true)) {
            throw new \Exception('ไม่พบแบบฟอร์มที่ต้องการ', 404);
        }

        $this->view('print/blank_form', [
            'formType'            => $type,
            'currentAcademicYear' => getCurrentAcademicYear(),
            'pageTitle'           => $type === 'establishment'
                ? 'แบบฟอร์มขอจัดตั้งชมรมใหม่ - มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง'
                : 'แบบฟอร์มขอต่ออายุชมรม - มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง',
        ], 'print');
    }

    /** ดาวน์โหลดไฟล์แบบฟอร์มจากฐานข้อมูล */
    public function download(string $id): void
    {
        $doc = (new DocumentTemplate)->find((int)$id);
        if (!$doc || empty($doc['file_path'])) {
            throw new \Exception('ไม่พบไฟล์เอกสารที่ต้องการดาวน์โหลด', 404);
        }

        $absPath = BASE_PATH . '/' . ltrim($doc['file_path'], '/');
        if (!is_file($absPath)) {
            throw new \Exception('ไม่พบไฟล์เอกสารบนเซิร์ฟเวอร์', 404);
        }

        $downloadName = $doc['original_filename'] ?: basename($absPath);
        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'  => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc'  => 'application/msword',
            default => 'application/octet-stream',
        };

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('Content-Length: ' . filesize($absPath));
        readfile($absPath);
        exit;
    }

    /** หน้าหลังบ้าน: เจ้าหน้าที่กองพัฒฯ / แอดมิน จัดการแบบฟอร์มดาวน์โหลด */
    public function manage(): void
    {
        $this->requirePermission('manage_document_templates');

        $docs = (new DocumentTemplate)->listAll();
        $this->view('documents/manage', [
            'docs'      => $docs,
            'pageTitle' => 'จัดการแบบฟอร์มเอกสาร (จัดตั้ง / ต่ออายุชมรม)'
        ], 'backoffice');
    }

    /** อัปโหลดแบบฟอร์มเอกสารใหม่ */
    public function store(): void
    {
        $this->requirePermission('manage_document_templates');

        $title = trim($_POST['title'] ?? '');
        $category = $_POST['category'] ?? 'establishment';
        $description = trim($_POST['description'] ?? '');

        if (!in_array($category, ['establishment', 'renewal', 'other'], true)) {
            $category = 'other';
        }

        if ($title === '' || !isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
            $this->flash('ผิดพลาด: กรุณาระบุชื่อเอกสารและเลือกไฟล์ที่ต้องการอัปโหลด');
            $this->redirect('/backoffice/documents');
            return;
        }

        $file = $_FILES['document_file'];
        $origName = $file['name'] ?? 'document.pdf';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            $this->flash('ผิดพลาด: รองรับเฉพาะไฟล์ .pdf, .doc หรือ .docx เท่านั้น');
            $this->redirect('/backoffice/documents');
            return;
        }

        $dir = BASE_PATH . '/uploads/templates/';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $storedName = time() . '_tpl_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $relPath = 'uploads/templates/' . $storedName;
        if (!@move_uploaded_file($file['tmp_name'], $dir . $storedName)) {
            $this->flash('ผิดพลาด: ไม่สามารถบันทึกไฟล์เอกสารได้');
            $this->redirect('/backoffice/documents');
            return;
        }

        (new DocumentTemplate)->create([
            'title'             => $title,
            'category'          => $category,
            'description'       => $description,
            'file_path'         => $relPath,
            'original_filename' => $origName,
            'uploaded_by'       => (int)$_SESSION['user_id'],
        ]);

        $this->flash('อัปโหลดแบบฟอร์มเอกสารเรียบร้อยแล้ว');
        $this->redirect('/backoffice/documents');
    }

    /** ลบแบบฟอร์มเอกสาร */
    public function delete(string $id): void
    {
        $this->requirePermission('manage_document_templates');
        (new DocumentTemplate)->delete((int)$id);
        $this->flash('ลบแบบฟอร์มเอกสารเรียบร้อยแล้ว');
        $this->redirect('/backoffice/documents');
    }
}
