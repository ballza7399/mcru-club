<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\Role;

class UserController extends Controller
{
    /** หน้าต่างหลักสำหรับแอดมินในการจัดการผู้ใช้งานระบบทั้งหมด */
    public function manage(): void
    {
        $this->requireRole('admin');

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 10;
        $offset = ($currentPage - 1) * $limit;

        $userModel = new User;
        $roleModel = new Role;
        $facultyModel = new \App\Models\Faculty;

        $totalUsers = $userModel->countAll();
        $totalPages = (int)ceil($totalUsers / $limit);

        $users = $userModel->allWithRole($limit, $offset);
        $roles = $roleModel->listSystemRoles();
        $majorsData = $facultyModel->allWithMajors();

        $this->view('users/manage', [
            'users' => $users,
            'roles' => $roles,
            'majorsData' => $majorsData,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'limit' => $limit,
            'pageTitle' => 'จัดการผู้ใช้ในระบบ'
        ], 'backoffice');
    }

    /** อัปเดตบทบาทสิทธิ์ใช้งานของผู้ใช้ */
    public function updateRole(): void
    {
        $this->requireRole('admin');

        $userId = (int)$_POST['user_id'];
        $roleId = (int)$_POST['role_id'];

        // ป้องกันสิทธิ์แอดมินสูงสุดล็อกตัวเองออกจากระบบ
        if ($userId === (int)$_SESSION['user_id'] && $roleId !== 1) {
            $this->flash('ผิดพลาด: คุณไม่สามารถปลดสิทธิ์ผู้ดูแลระบบหลักของตัวคุณเองได้');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $userModel->setRoleId($userId, $roleId);

        $this->flash('อัปเดตบทบาทผู้ใช้งานสำเร็จแล้ว');
        $this->redirect('/backoffice/users');
    }

    /** เปิด/ปิดการใช้งาน บัญชีผู้ใช้งาน */
    public function toggleStatus(): void
    {
        $this->requireRole('admin');

        $userId = (int)$_POST['user_id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'disabled';

        // ป้องกันแอดมินระงับบัญชีของตัวเอง
        if ($userId === (int)$_SESSION['user_id']) {
            $this->flash('ผิดพลาด: คุณไม่สามารถระงับการใช้งานบัญชีของผู้ดูแลระบบของคุณเองได้');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $userModel->setStatus($userId, $status);

        $statusText = $status === 'active' ? 'เปิดใช้งานบัญชี' : 'ระงับบัญชีผู้ใช้งาน';
        $this->flash($statusText . ' เรียบร้อยแล้ว');
        $this->redirect('/backoffice/users');
    }

    /** เปลี่ยนหรือตั้งรหัสผ่านใหม่ (Reset Password) */
    public function resetPassword(): void
    {
        $this->requireRole('admin');

        $userId = (int)$_POST['user_id'];
        $newPassword = $_POST['new_password'] ?? '';

        if (trim($newPassword) === '') {
            $this->flash('ผิดพลาด: กรุณากรอกรหัสผ่านใหม่');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $userModel->resetPassword($userId, $newPassword);

        $this->flash('รีเซ็ตรหัสผ่านใหม่ให้กับผู้ใช้งานสำเร็จเสร็จสิ้น');
        $this->redirect('/backoffice/users');
    }

    /** เพิ่มผู้ใช้งานใหม่จากระบบหลังบ้าน (Add New User) */
    public function store(): void
    {
        $this->requireRole('admin');

        $studentId = trim($_POST['student_id'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $name      = trim($_POST['name'] ?? '');
        $faculty   = $_POST['faculty'] ?? '';
        $major     = $_POST['major'] ?? '';
        $phone     = trim($_POST['phone'] ?? '');
        $roleId    = (int)($_POST['role_id'] ?? 0);

        if ($studentId === '' || $name === '' || $password === '' || $roleId <= 0) {
            $this->flash('ผิดพลาด: กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน (รหัสผู้ใช้งาน, รหัสผ่าน, ชื่อ-นามสกุล, และบทบาท)');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        
        // ตรวจสอบรหัสผู้ใช้ซ้ำ
        $db = \App\Core\Database::instance();
        $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE student_id = ?');
        $stmt->execute([$studentId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->flash('ผิดพลาด: รหัสผู้ใช้งาน/รหัสนักศึกษานี้ ถูกใช้งานในระบบแล้ว');
            $this->redirect('/backoffice/users');
        }

        // ตรวจสอบอีเมลซ้ำ
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('ผิดพลาด: รูปแบบอีเมลไม่ถูกต้อง');
                $this->redirect('/backoffice/users');
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ((int)$stmt->fetchColumn() > 0) {
                $this->flash('ผิดพลาด: อีเมลนี้ ถูกใช้งานในระบบแล้ว');
                $this->redirect('/backoffice/users');
            }
        }

        // บันทึกข้อมูล
        $ok = $userModel->createWithRole([
            'student_id' => $studentId,
            'email'      => $email,
            'password'   => $password,
            'name'       => $name,
            'faculty'    => $faculty,
            'major'      => $major,
            'phone'      => $phone,
            'role_id'    => $roleId
        ]);

        if ($ok) {
            $this->flash('เพิ่มผู้ใช้งานใหม่เข้าสู่ระบบเรียบร้อยแล้ว');
        } else {
            $this->flash('ผิดพลาด: เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        }

        $this->redirect('/backoffice/users');
    }

    /** แก้ไขข้อมูลโปรไฟล์ผู้ใช้งานโดยแอดมิน (Edit User Details) */
    public function updateUser(): void
    {
        $this->requireRole('admin');

        $userId    = (int)($_POST['user_id'] ?? 0);
        $studentId = trim($_POST['student_id'] ?? '');
        $name      = trim($_POST['name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $faculty   = trim($_POST['faculty'] ?? '');
        $major     = trim($_POST['major'] ?? '');

        if ($userId <= 0 || $studentId === '' || $name === '') {
            $this->flash('ผิดพลาด: กรุณากรอกรหัสผู้ใช้งาน และ ชื่อ-นามสกุลให้ถูกต้อง');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $db = \App\Core\Database::instance();

        // ตรวจสอบรหัสผู้ใช้ซ้ำ (กรณีเปลี่ยน student_id)
        $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE student_id = ? AND id != ?');
        $stmt->execute([$studentId, $userId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->flash('ผิดพลาด: รหัสผู้ใช้งาน/รหัสนักศึกษานี้ถูกใช้งานโดยสมาชิกท่านอื่นแล้ว');
            $this->redirect('/backoffice/users');
        }

        // ตรวจสอบอีเมลซ้ำ (กรณีเปลี่ยน email)
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('ผิดพลาด: รูปแบบอีเมลไม่ถูกต้อง');
                $this->redirect('/backoffice/users');
            }
            if ($userModel->isEmailTakenByAnother($email, $userId)) {
                $this->flash('ผิดพลาด: อีเมลนี้ถูกใช้งานโดยสมาชิกท่านอื่นแล้ว');
                $this->redirect('/backoffice/users');
            }
        }

        $ok = $userModel->updateUserInfo($userId, [
            'student_id' => $studentId,
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'faculty'    => $faculty,
            'major'      => $major
        ]);

        if ($ok) {
            $this->flash('แก้ไขข้อมูลผู้ใช้งานสำเร็จเรียบร้อยแล้ว');
        } else {
            $this->flash('ผิดพลาด: เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        }

        $this->redirect('/backoffice/users');
    }
}
