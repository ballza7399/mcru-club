<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Application;
use App\Models\Club;

class ApplicationController extends Controller
{
    /**
     * สมัครเข้าชมรมแบบอนุมัติทันที (ประธานไม่ต้องกดอนุมัติ)
     * - จำกัดสิทธิ์นักศึกษาไม่เกิน 2 ชมรมต่อปีการศึกษา
     * - บันทึกวัน/เดือน/ปี และเวลาที่สมัครอย่างชัดเจน
     * - แสดง QR Code กลุ่มไลน์ทันทีหลังสมัครสำเร็จ
     */
    public function apply(): void
    {
        $this->requireRole('student', 'president');

        $userId = (int)$_SESSION['user_id'];
        $clubId = (int)($_POST['club_id'] ?? 0);
        $currentYear = getCurrentAcademicYear();

        $appModel = new Application;
        $result = $appModel->applyInstant($userId, $clubId, $currentYear);

        if ($result['ok']) {
            $thaiTime = formatThaiDateTime($result['applied_at'], true);
            $this->flash('สมัครเข้าชมรม "' . $result['club_name'] . '" สำเร็จแล้วเมื่อวันที่ ' . $thaiTime . ' คุณสามารถสแกน QR Code กลุ่มไลน์ชมรมด้านล่างได้ทันที!');
            $this->redirect('/clubs/detail/' . $clubId . '?joined=1');
            return;
        }

        switch ($result['reason']) {
            case 'full':
                $this->flash('ขออภัย ชมรมนี้มีสมาชิกเต็มจำนวนแล้ว ไม่สามารถรับสมาชิกเพิ่มได้');
                break;
            case 'limit_reached':
                $this->flash('ไม่สามารถสมัครได้ เนื่องจากคุณเป็นสมาชิกชมรมครบ ' . Application::MAX_CLUBS_PER_STUDENT . ' ชมรมแล้วในปีการศึกษา ' . $currentYear);
                break;
            case 'already_member':
                $this->flash('คุณเป็นสมาชิกชมรมนี้อยู่แล้ว');
                break;
            default:
                $this->flash('ไม่สามารถสมัครเข้าชมรมนี้ได้ในขณะนี้');
                break;
        }

        $this->redirect('/clubs/detail/' . $clubId);
    }

    /** ประวัติการสมัครเข้าชมรมทั้งหมด (แสดงวัน/เดือน/ปี และเวลาที่สมัคร) */
    public function manage(): void
    {
        $this->requireRole('admin', 'president', 'staff', 'advisor');

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $selectedClubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;
        $q = trim($_GET['q'] ?? '');

        $filters = [
            'academic_year' => $selectedYear,
            'club_id'       => $selectedClubId,
            'q'             => $q,
        ];

        $appModel = new Application;
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];

        $totalApps = $appModel->countForManage($role, $userId, $filters);
        $totalPages = (int)ceil($totalApps / $limit);
        $apps = $appModel->listForManage($role, $userId, $limit, $offset, $filters);

        $clubModel = new Club;
        $advisorFilter = ($role === 'advisor') ? $userId : null;
        $clubsList = in_array($role, ['admin', 'staff', 'advisor'], true)
            ? $clubModel->listAllForSelect(null, $advisorFilter)
            : [];

        $this->view('applications/manage', [
            'apps'           => $apps,
            'academicYears'  => getAllAcademicYears(),
            'selectedYear'   => $selectedYear,
            'selectedClubId' => $selectedClubId,
            'q'              => $q,
            'clubsList'      => $clubsList,
            'totalApps'      => $totalApps,
            'currentPage'    => $currentPage,
            'totalPages'     => $totalPages,
            'limit'          => $limit,
            'pageTitle'      => 'ประวัติการสมัครเข้าชมรม (ระบุวัน-เวลา)'
        ], 'backoffice');
    }

    public function approve(string $id): void
    {
        $this->requireRole('admin', 'president', 'staff', 'advisor');
        $this->updateStatus((int)$id, 'approved');
    }

    public function reject(string $id): void
    {
        $this->requireRole('admin', 'president', 'staff', 'advisor');
        $this->updateStatus((int)$id, 'rejected');
    }

    private function updateStatus(int $appId, string $status): void
    {
        $appModel = new Application;
        $canUpdate = false;
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];

        if ($role === 'admin' || $role === 'staff') {
            $canUpdate = true;
        } else {
            $clubId = $appModel->clubIdOf($appId);
            if ($clubId !== null) {
                $canUpdate = (new Club)->isPresident($clubId, $userId)
                    || (new \App\Models\ClubAdvisor)->isAdvisorOfClub($clubId, $userId);
            }
        }

        if ($canUpdate) {
            $appModel->updateStatus($appId, $status);
            $this->flash($status === 'approved' ? 'อนุมัติคำขอเข้าสมัครชมรมสำเร็จแล้ว' : 'ปฏิเสธคำขอสมัครเข้าชมรมสำเร็จแล้ว');
        }

        $this->redirect('/backoffice/applications');
    }

    /** ส่งออกรายชื่อผู้สมัครเป็นไฟล์ CSV พร้อมวัน/เดือน/ปี และเวลาที่สมัคร */
    public function export(): void
    {
        $this->requireRole('admin', 'president', 'staff', 'advisor');

        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $clubId = isset($_GET['club_id']) && (int)$_GET['club_id'] > 0 ? (int)$_GET['club_id'] : null;

        $appModel = new Application;
        $apps = $appModel->listForExport($_SESSION['role'], (int)$_SESSION['user_id'], $clubId, $selectedYear);

        $filename = 'applications_' . $selectedYear . '_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, [
            'ลำดับ', 'ปีการศึกษา', 'วัน/เดือน/ปี และเวลาที่สมัคร', 'รหัสนักศึกษา',
            'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา', 'อีเมล', 'เบอร์โทรศัพท์', 'ชมรมที่สมัคร', 'สถานะ'
        ], ',', '"', '\\');

        $statusMap = [
            'pending'  => 'รอตรวจสอบ',
            'approved' => 'เป็นสมาชิกแล้ว',
            'rejected' => 'ยกเลิก/ปฏิเสธ'
        ];

        $i = 1;
        foreach ($apps as $row) {
            fputcsv($output, [
                $i++,
                $row['academic_year'] ?? '',
                formatThaiDateTime($row['applied_at'] ?? null, true),
                $row['student_id'],
                $row['name'],
                $row['faculty'],
                $row['major'],
                $row['email'],
                $row['phone'],
                $row['club_name'],
                $statusMap[$row['status']] ?? $row['status']
            ], ',', '"', '\\');
        }

        fclose($output);
        exit;
    }

    public function bulkApprove(): void
    {
        $this->requireRole('admin', 'president', 'staff', 'advisor');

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
