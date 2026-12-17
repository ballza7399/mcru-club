<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Club;
use App\Models\ClubRequest;
use App\Models\ClubAdvisor;
use App\Models\User;
use App\Models\Role;
use App\Models\Application;
use App\Models\AcademicYear;

class PrintController extends Controller
{
    /** ปริ้นใบคำขอจัดตั้งชมรมใหม่ / ต่ออายุชมรม (พร้อมประวัติการอนุมัติวัน-เวลา) */
    public function request(string $id): void
    {
        $this->requireAuth();

        $req = (new ClubRequest)->findDetail((int)$id);
        if (!$req) {
            throw new \Exception('ไม่พบคำขอที่ต้องการพิมพ์', 404);
        }

        $role = $_SESSION['role'] ?? '';
        $userId = (int)$_SESSION['user_id'];
        $canView = in_array($role, ['admin', 'staff'], true)
            || (int)$req['submitted_by'] === $userId
            || (new ClubRequest)->canAdvisorReview($req, $userId);

        if (!$canView) {
            throw new \Exception('คุณไม่มีสิทธิ์พิมพ์เอกสารคำขอนี้', 403);
        }

        $advisors = [];
        if (!empty($req['club_id'])) {
            $advisors = (new ClubAdvisor)->getAdvisorsForClub((int)$req['club_id'], $req['academic_year']);
        }

        $this->view('print/request', [
            'req'       => $req,
            'advisors'  => $advisors,
            'pageTitle' => ($req['request_type'] === 'renewal' ? 'คำขอต่ออายุชมรม' : 'คำขอจัดตั้งชมรมใหม่') . ' - ' . $req['club_name'],
        ], 'print');
    }

    /** ปริ้นรายชื่อผู้สมัครสมาชิกในระบบทั้งหมด (สำหรับเจ้าหน้าที่กองพัฒฯ ตรวจสอบการแอบอ้าง) */
    public function users(): void
    {
        $this->requirePermission('manage_users');

        $filters = [
            'q'             => trim($_GET['q'] ?? ''),
            'role_key'      => trim($_GET['role_key'] ?? ''),
            'login_status'  => trim($_GET['login_status'] ?? ''),
            'academic_year' => getCurrentAcademicYear(),
        ];

        $users = (new User)->allWithRoleFiltered($filters, 0, 0);

        $this->view('print/users', [
            'users'        => $users,
            'filters'      => $filters,
            'academicYear' => getCurrentAcademicYear(),
            'pageTitle'    => 'รายชื่อผู้สมัครสมาชิกในระบบทั้งหมด',
        ], 'print');
    }

    /** ปริ้นรายชื่อชมรมทั้งหมดแยกตามปีการศึกษา */
    public function clubs(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $academicYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $advisorFilter = ($role === 'advisor') ? $userId : null;

        $clubs = (new AcademicYear)->getClubsByAcademicYear($academicYear, $advisorFilter);

        $this->view('print/clubs', [
            'clubs'        => $clubs,
            'academicYear' => $academicYear,
            'pageTitle'    => 'รายชื่อชมรมทั้งหมด ประจำปีการศึกษา ' . $academicYear,
        ], 'print');
    }

    /** ปริ้นรายชื่อสมาชิกชมรมเพื่อบันทึกคะแนนกิจกรรมนักศึกษา (แยกตามปีการศึกษา) */
    public function clubMembers(string $clubId): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $cId = (int)$clubId;
        $academicYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];

        $clubModel = new Club;
        $club = $clubModel->findWithDetail($cId, $academicYear);
        if (!$club) {
            throw new \Exception('ไม่พบข้อมูลชมรม', 404);
        }

        // ตรวจสิทธิ์การเข้าดูรายชื่อสมาชิก
        if ($role === 'president' && !$clubModel->isPresident($cId, $userId)) {
            throw new \Exception('คุณไม่มีสิทธิ์พิมพ์รายชื่อสมาชิกชมรมนี้', 403);
        }
        if ($role === 'advisor' && !(new ClubAdvisor)->isAdvisorOfClub($cId, $userId)) {
            throw new \Exception('คุณไม่มีสิทธิ์พิมพ์รายชื่อสมาชิกชมรมนี้', 403);
        }

        $members = (new Role)->getClubMembers($cId, $academicYear);
        $advisors = (new ClubAdvisor)->getAdvisorsForClub($cId, $academicYear);

        $this->view('print/club_members', [
            'club'         => $club,
            'members'      => $members,
            'advisors'     => $advisors,
            'academicYear' => $academicYear,
            'pageTitle'    => 'รายชื่อสมาชิกชมรม ' . $club['club_name'] . ' ปีการศึกษา ' . $academicYear,
        ], 'print');
    }

    /** ปริ้นรายงานประวัติการสมัครเข้าชมรมพร้อมวัน/เดือน/ปี และเวลา */
    public function applications(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $academicYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $clubId = isset($_GET['club_id']) && (int)$_GET['club_id'] > 0 ? (int)$_GET['club_id'] : null;

        $apps = (new Application)->listForExport($_SESSION['role'], (int)$_SESSION['user_id'], $clubId, $academicYear);

        $this->view('print/applications', [
            'apps'         => $apps,
            'academicYear' => $academicYear,
            'pageTitle'    => 'รายงานการสมัครเข้าชมรม ประจำปีการศึกษา ' . $academicYear,
        ], 'print');
    }

    /** ปริ้นหลักฐานการเป็นสมาชิกชมรมของนักศึกษา */
    public function myClubs(): void
    {
        $this->requireAuth();

        $userId = (int)$_SESSION['user_id'];
        $user = (new User)->findById($userId);
        $clubsHistory = (new Club)->getAllJoinedClubsHistory($userId);

        $this->view('print/my_clubs', [
            'user'         => $user,
            'clubsHistory' => $clubsHistory,
            'pageTitle'    => 'หลักฐานการสมัครและเป็นสมาชิกชมรม - ' . ($user['name'] ?? ''),
        ], 'print');
    }
}
