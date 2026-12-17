<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\Role;

class UserController extends Controller
{
    /** หน้าจัดการผู้ใช้งานและดูรายชื่อสมาชิกที่สมัครในระบบทั้งหมด (Admin & Staff) */
    public function manage(): void
    {
        $this->requirePermission('manage_users');

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $filters = [
            'q'             => trim($_GET['q'] ?? ''),
            'role_key'      => trim($_GET['role_key'] ?? ''),
            'login_status'  => trim($_GET['login_status'] ?? ''),
            'academic_year' => getCurrentAcademicYear(),
        ];

        $userModel = new User;
        $roleModel = new Role;
        $facultyModel = new \App\Models\Faculty;

        $totalUsers = $userModel->countFiltered($filters);
        $totalPages = (int)ceil($totalUsers / $limit);

        $users = $userModel->allWithRoleFiltered($filters, $limit, $offset);
        $roles = $roleModel->listSystemRoles();
        $majorsData = $facultyModel->allWithMajors();

        // นับสรุปผู้สมัครสมาชิกทั้งหมด / ยังไม่เคยเข้าสู่ระบบ
        $db = \App\Core\Database::instance();
        $allCount = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $neverLoginCount = (int)$db->query('SELECT COUNT(*) FROM users WHERE last_login_at IS NULL')->fetchColumn();

        $this->view('users/manage', [
            'users'           => $users,
            'roles'           => $roles,
            'majorsData'      => $majorsData,
            'filters'         => $filters,
            'totalUsers'      => $totalUsers,
            'allCount'        => $allCount,
            'neverLoginCount' => $neverLoginCount,
            'currentPage'     => $currentPage,
            'totalPages'      => $totalPages,
            'limit'           => $limit,
            'pageTitle'       => 'รายชื่อผู้สมัครและจัดการผู้ใช้ในระบบ'
        ], 'backoffice');
    }

    /** ส่งออกรายชื่อผู้ใช้งานทั้งหมดเป็นไฟล์ CSV */
    public function export(): void
    {
        $this->requirePermission('manage_users');

        $filters = [
            'q'             => trim($_GET['q'] ?? ''),
            'role_key'      => trim($_GET['role_key'] ?? ''),
            'login_status'  => trim($_GET['login_status'] ?? ''),
            'academic_year' => getCurrentAcademicYear(),
        ];

        $users = (new User)->allWithRoleFiltered($filters, 0, 0);
        $filename = 'registered_users_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, [
            'ลำดับ', 'รหัสนักศึกษา/Username', 'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา',
            'อีเมล', 'เบอร์โทรศัพท์', 'บทบาท', 'วันเวลาที่สมัครสมาชิก',
            'สถานะการเข้าสู่ระบบ', 'ชมรมที่เข้าร่วม (' . getCurrentAcademicYear() . ')'
        ], ',', '"', '\\');

        $i = 1;
        foreach ($users as $u) {
            fputcsv($output, [
                $i++,
                $u['student_id'],
                $u['name'],
                $u['faculty'] ?: '-',
                $u['major'] ?: '-',
                $u['email'] ?: '-',
                $u['phone'] ?: '-',
                $u['role_name'],
                formatThaiDateTime($u['created_at'] ?? null, true),
                !empty($u['last_login_at']) ? 'เข้าสู่ระบบล่าสุด ' . formatThaiDateTime($u['last_login_at']) : 'ยังไม่เคยเข้าสู่ระบบ',
                $u['clubs_list'] ?: '-',
            ], ',', '"', '\\');
        }

        fclose($output);
        exit;
    }

    /** อัปเดตบทบาทสิทธิ์ใช้งานของผู้ใช้ */
    public function updateRole(): void
    {
        $this->requirePermission('manage_users');

        $userId = (int)$_POST['user_id'];
        $roleId = (int)$_POST['role_id'];
        $currentRole = $_SESSION['role'] ?? '';

        if ($userId === (int)$_SESSION['user_id']) {
            $this->flash('ผิดพลาด: คุณไม่สามารถเปลี่ยนบทบาทของบัญชีตัวคุณเองได้');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $targetUser = $userModel->findById($userId);
        $newRole = (new Role)->find($roleId);

        // ป้องกัน staff แก้ไขบัญชี admin หรือเลื่อนยศเป็น admin
        if ($currentRole !== 'admin') {
            if (($targetUser && $targetUser['role_key'] === 'admin') || ($newRole && $newRole['role_key'] === 'admin')) {
                $this->flash('ผิดพลาด: เฉพาะผู้ดูแลระบบหลัก (Admin) เท่านั้นที่สามารถจัดการสิทธิ์ Admin ได้');
                $this->redirect('/backoffice/users');
            }
        }

        $userModel->setRoleId($userId, $roleId);
        $this->flash('อัปเดตบทบาทผู้ใช้งานสำเร็จแล้ว');
        $this->redirect('/backoffice/users');
    }

    /** เปิด/ปิดการใช้งานบัญชีผู้ใช้งาน */
    public function toggleStatus(): void
    {
        $this->requirePermission('manage_users');

        $userId = (int)$_POST['user_id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'disabled';

        if ($userId === (int)$_SESSION['user_id']) {
            $this->flash('ผิดพลาด: คุณไม่สามารถระงับการใช้งานบัญชีของคุณเองได้');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $targetUser = $userModel->findById($userId);
        if (($_SESSION['role'] ?? '') !== 'admin' && $targetUser && $targetUser['role_key'] === 'admin') {
            $this->flash('ผิดพลาด: คุณไม่มีสิทธิ์ระงับบัญชีผู้ดูแลระบบหลัก');
            $this->redirect('/backoffice/users');
        }

        $userModel->setStatus($userId, $status);
        $statusText = $status === 'active' ? 'เปิดใช้งานบัญชี' : 'ระงับบัญชีผู้ใช้งาน';
        $this->flash($statusText . ' เรียบร้อยแล้ว');
        $this->redirect('/backoffice/users');
    }

    /** รีเซ็ตรหัสผ่าน */
    public function resetPassword(): void
    {
        $this->requirePermission('manage_users');

        $userId = (int)$_POST['user_id'];
        $newPassword = $_POST['new_password'] ?? '';

        if (trim($newPassword) === '') {
            $this->flash('ผิดพลาด: กรุณากรอกรหัสผ่านใหม่');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $targetUser = $userModel->findById($userId);
        if (($_SESSION['role'] ?? '') !== 'admin' && $targetUser && $targetUser['role_key'] === 'admin') {
            $this->flash('ผิดพลาด: คุณไม่มีสิทธิ์รีเซ็ตรหัสผ่านของผู้ดูแลระบบหลัก');
            $this->redirect('/backoffice/users');
        }

        $userModel->resetPassword($userId, $newPassword);
        $this->flash('รีเซ็ตรหัสผ่านใหม่ให้กับผู้ใช้งานสำเร็จเรียบร้อยแล้ว');
        $this->redirect('/backoffice/users');
    }

    /** เพิ่มผู้ใช้งานใหม่จากระบบหลังบ้าน (เจ้าหน้าที่กองพัฒฯ สามารถเพิ่มเจ้าหน้าที่ อาจารย์ และนักศึกษาได้) */
    public function store(): void
    {
        $this->requirePermission('manage_users');

        $studentId = trim($_POST['student_id'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $name      = trim($_POST['name'] ?? '');
        $faculty   = trim($_POST['faculty'] ?? '');
        $major     = trim($_POST['major'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $roleId    = (int)($_POST['role_id'] ?? 0);

        if ($studentId === '' || $name === '' || $password === '' || $roleId <= 0) {
            $this->flash('ผิดพลาด: กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน (รหัสผู้ใช้งาน, รหัสผ่าน, ชื่อ-นามสกุล, และบทบาท)');
            $this->redirect('/backoffice/users');
        }

        $roleRow = (new Role)->find($roleId);
        if (($_SESSION['role'] ?? '') !== 'admin' && $roleRow && $roleRow['role_key'] === 'admin') {
            $this->flash('ผิดพลาด: เฉพาะผู้ดูแลระบบหลักเท่านั้นที่สามารถสร้างบัญชี Admin ได้');
            $this->redirect('/backoffice/users');
        }

        $userModel = new User;
        $db = \App\Core\Database::instance();

        $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE student_id = ?');
        $stmt->execute([$studentId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->flash('ผิดพลาด: รหัสผู้ใช้งาน/รหัสนักศึกษานี้ ถูกใช้งานในระบบแล้ว');
            $this->redirect('/backoffice/users');
        }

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

        $newId = $userModel->createWithRole([
            'student_id' => $studentId,
            'email'      => $email,
            'password'   => $password,
            'name'       => $name,
            'faculty'    => $faculty,
            'major'      => $major,
            'phone'      => $phone,
            'role_id'    => $roleId
        ]);

        if ($newId > 0) {
            $this->flash('เพิ่มผู้ใช้งานใหม่เข้าสู่ระบบเรียบร้อยแล้ว');
        } else {
            $this->flash('ผิดพลาด: เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        }

        $this->redirect('/backoffice/users');
    }

    /** แก้ไขข้อมูลผู้ใช้งานโดยแอดมินหรือเจ้าหน้าที่กองพัฒฯ */
    public function updateUser(): void
    {
        $this->requirePermission('manage_users');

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
        $targetUser = $userModel->findById($userId);
        if (($_SESSION['role'] ?? '') !== 'admin' && $targetUser && $targetUser['role_key'] === 'admin') {
            $this->flash('ผิดพลาด: คุณไม่มีสิทธิ์แก้ไขข้อมูลผู้ดูแลระบบหลัก');
            $this->redirect('/backoffice/users');
        }

        $db = \App\Core\Database::instance();
        $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE student_id = ? AND id != ?');
        $stmt->execute([$studentId, $userId]);
        if ((int)$stmt->fetchColumn() > 0) {
            $this->flash('ผิดพลาด: รหัสผู้ใช้งาน/รหัสนักศึกษานี้ถูกใช้งานโดยสมาชิกท่านอื่นแล้ว');
            $this->redirect('/backoffice/users');
        }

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

        $this->flash($ok ? 'แก้ไขข้อมูลผู้ใช้งานสำเร็จเรียบร้อยแล้ว' : 'ผิดพลาด: เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        $this->redirect('/backoffice/users');
    }
}
