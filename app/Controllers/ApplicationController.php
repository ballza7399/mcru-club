<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Application;
use App\Models\Club;

class ApplicationController extends Controller
{
    public function apply(): void
    {
        $this->requireRole('student');

        $userId = $_SESSION['user_id'];
        $clubId = (int) ($_POST['club_id'] ?? 0);
        $appModel  = new Application;
        $clubModel = new Club;

        $cap = $clubModel->capacity($clubId);
        if (!$cap || $cap['current_members'] >= $cap['max_members']) {
            $this->redirect('/clubs/detail/' . $clubId . '?err=full');
        }

        if (!$appModel->exists($userId, $clubId)) {
            $appModel->create($userId, $clubId);

            // ส่งการแจ้งเตือนไปยังประธานชมรม
            $club = $clubModel->findWithDetail($clubId);
            if ($club && !empty($club['president_id'])) {
                $db = \App\Core\Database::instance();
                $stmtUser = $db->prepare('SELECT name FROM users WHERE id = ?');
                $stmtUser->execute([$userId]);
                $studentName = $stmtUser->fetchColumn();
                
                (new \App\Models\Notification)->createNotification(
                    (int)$club['president_id'],
                    'มีผู้ยื่นสมัครเข้าชมรมใหม่',
                    $studentName . ' ได้ยื่นคำขอสมัครเข้าชมรม "' . $club['club_name'] . '" ของคุณ โปรดตรวจสอบและพิจารณาอนุมัติ'
                );
            }
        }

        $this->redirect('/clubs/detail/' . $clubId);
    }

    public function manage(): void
    {
        $this->requireRole('admin', 'president', 'staff');

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 10;
        $offset = ($currentPage - 1) * $limit;

        $appModel = new Application;
        $totalApps = $appModel->countForManage($_SESSION['role'], $_SESSION['user_id']);
        $totalPages = (int)ceil($totalApps / $limit);

        $apps = $appModel->listForManage($_SESSION['role'], $_SESSION['user_id'], $limit, $offset);

        $this->view('applications/manage', [
            'apps' => $apps,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'limit' => $limit
        ], 'backoffice');
    }

    public function approve(string $id): void
    {
        $this->requireRole('admin', 'president', 'staff');
        $this->updateStatus((int) $id, 'approved');
    }

    public function reject(string $id): void
    {
        $this->requireRole('admin', 'president', 'staff');
        $this->updateStatus((int) $id, 'rejected');
    }

    private function updateStatus(int $appId, string $status): void
    {
        $appModel = new Application;
        $canUpdate = false;

        if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'staff') {
            $canUpdate = true;
        } else {
            $clubId = $appModel->clubIdOf($appId);
            if ($clubId !== null) {
                $canUpdate = (new Club)->isPresident($clubId, $_SESSION['user_id']);
            }
        }

        if ($canUpdate) {
            $appModel->updateStatus($appId, $status);
            if ($status === 'approved') {
                $this->flash('อนุมัติคำขอเข้าสมัครชมรมสำเร็จแล้ว');
            } else {
                $this->flash('ปฏิเสธคำขอสมัครเข้าชมรมสำเร็จแล้ว');
            }
        }

        $this->redirect('/backoffice/applications');
    }

    /** ส่งออกรายชื่อผู้สมัครเป็นไฟล์ CSV (Export CSV) */
    public function export(): void
    {
        $this->requireRole('admin', 'president', 'staff');

        $appModel = new Application;
        $apps = $appModel->listForExport($_SESSION['role'], $_SESSION['user_id']);

        $filename = 'applications_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, ['ลำดับ', 'รหัสนักศึกษา', 'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา', 'อีเมล', 'เบอร์โทรศัพท์', 'ชมรมที่สมัคร', 'สถานะการสมัคร'], ",", '"', "\\");

        $statusMap = [
            'pending' => 'รอตรวจสอบ',
            'approved' => 'อนุมัติแล้ว',
            'rejected' => 'ปฏิเสธ'
        ];

        $i = 1;
        foreach ($apps as $row) {
            fputcsv($output, [
                $i++,
                $row['student_id'],
                $row['name'],
                $row['faculty'],
                $row['major'],
                $row['email'],
                $row['phone'],
                $row['club_name'],
                $statusMap[$row['status']] ?? $row['status']
            ], ",", '"', "\\");
        }

        fclose($output);
        exit;
    }

    /** อนุมัติการสมัครเข้าชมรมแบบเป็นกลุ่ม (Bulk Approve) */
    public function bulkApprove(): void
    {
        $this->requireRole('admin', 'president', 'staff');

        $appIds = $_POST['app_ids'] ?? [];
        if (!is_array($appIds) || empty($appIds)) {
            $this->flash('กรุณาเลือกคำขอที่ต้องการอนุมัติอย่างน้อย 1 รายการ');
            $this->redirect('/backoffice/applications');
            return;
        }

        $appModel = new Application;
        $restrictClubId = null;

        if ($_SESSION['role'] === 'president') {
            $db = \App\Core\Database::instance();
            $stmt = $db->prepare('SELECT id FROM clubs WHERE president_id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $myClub = $stmt->fetch();
            if ($myClub) {
                $restrictClubId = (int)$myClub['id'];
            }
        }

        $count = $appModel->bulkApprove($appIds, $restrictClubId);
        $this->flash("อนุมัติคำขอสมัครเข้าชมรมจำนวน {$count} รายการ เรียบร้อยแล้ว");
        $this->redirect('/backoffice/applications');
    }
}
