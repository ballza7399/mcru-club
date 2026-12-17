<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\AcademicYear;

class AcademicYearController extends Controller
{
    /** หน้าจัดการปีการศึกษา (เพิ่มปีการศึกษาใหม่ / กำหนดปีปัจจุบัน) */
    public function manage(): void
    {
        $this->requirePermission('manage_academic_years');

        $yearModel = new AcademicYear;
        $years = $yearModel->all();

        // นับจำนวนชมรมและสมาชิกในแต่ละปีการศึกษา
        $yearStatsMap = [];
        foreach ($years as $y) {
            $yearStatsMap[$y['year_label']] = $yearModel->getYearStats($y['year_label']);
        }

        $this->view('academic_years/manage', [
            'years'        => $years,
            'yearStatsMap' => $yearStatsMap,
            'pageTitle'    => 'จัดการปีการศึกษา'
        ], 'backoffice');
    }

    public function store(): void
    {
        $this->requirePermission('manage_academic_years');

        $yearLabel = trim($_POST['year_label'] ?? '');
        $setAsCurrent = !empty($_POST['is_current']);

        if (!preg_match('/^\d{4}$/', $yearLabel)) {
            $this->flash('ผิดพลาด: กรุณาระบุปีการศึกษาเป็นตัวเลข พ.ศ. 4 หลัก เช่น 2569 หรือ 2570');
            $this->redirect('/backoffice/academic-years');
            return;
        }

        $yearModel = new AcademicYear;
        if ($yearModel->exists($yearLabel)) {
            $this->flash('ผิดพลาด: มีปีการศึกษา ' . $yearLabel . ' อยู่ในระบบแล้ว');
            $this->redirect('/backoffice/academic-years');
            return;
        }

        $yearModel->create($yearLabel, $setAsCurrent);
        $this->flash('เพิ่มปีการศึกษา ' . $yearLabel . ' เรียบร้อยแล้ว');
        $this->redirect('/backoffice/academic-years');
    }

    public function setCurrent(string $id): void
    {
        $this->requirePermission('manage_academic_years');

        (new AcademicYear)->setCurrent((int)$id);
        $this->flash('เปลี่ยนปีการศึกษาปัจจุบันเรียบร้อยแล้ว');
        $this->redirect('/backoffice/academic-years');
    }

    /** หน้าเรียกดูข้อมูลชมรมและรายชื่อสมาชิกย้อนหลังแยกตามปีการศึกษา */
    public function archive(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $yearModel = new AcademicYear;
        $years = $yearModel->all();
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $advisorFilter = ($role === 'advisor') ? $userId : null;

        $clubs = $yearModel->getClubsByAcademicYear($selectedYear, $advisorFilter);

        // กรณีเป็นประธานชมรม ให้เห็นเฉพาะชมรมของตน
        if ($role === 'president') {
            $db = \App\Core\Database::instance();
            $stmtMy = $db->prepare('SELECT id FROM clubs WHERE president_id = ?');
            $stmtMy->execute([$userId]);
            $myIds = array_map('intval', $stmtMy->fetchAll(\PDO::FETCH_COLUMN));
            $clubs = array_values(array_filter($clubs, fn($c) => in_array((int)$c['id'], $myIds, true)));
        }

        $stats = $yearModel->getYearStats($selectedYear);

        $this->view('academic_years/archive', [
            'years'        => $years,
            'selectedYear' => $selectedYear,
            'clubs'        => $clubs,
            'stats'        => $stats,
            'role'         => $role,
            'pageTitle'    => 'ข้อมูลชมรมและรายชื่อย้อนหลัง ปีการศึกษา ' . $selectedYear
        ], 'backoffice');
    }
}
