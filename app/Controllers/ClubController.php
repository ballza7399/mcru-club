<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Image;
use App\Models\Club;
use App\Models\ClubRequest;
use App\Models\ClubAdvisor;
use App\Models\DocumentTemplate;
use App\Models\User;
use App\Models\Application;
use App\Models\Notification;

class ClubController extends Controller
{
    public function list(): void
    {
        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(6, min(96, (int)$_GET['limit'])) : 9;
        $offset = ($currentPage - 1) * $limit;

        $currentYear = getCurrentAcademicYear();
        $clubModel = new Club;
        $totalClubs = $clubModel->countApproved($currentYear);
        $totalPages = (int)ceil($totalClubs / $limit);

        $clubs = $clubModel->allWithMemberCount($limit, $offset, $currentYear);

        $joinedClubIds = [];
        $joinedCount = 0;
        if (!empty($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['student', 'president'], true)) {
            $joined = $clubModel->getJoinedClubs((int)$_SESSION['user_id'], $currentYear);
            $joinedClubIds = array_map(fn($c) => (int)$c['id'], $joined);
            $joinedCount = count($joinedClubIds);
        }

        $this->view('clubs/list', [
            'clubs'               => $clubs,
            'joinedClubIds'       => $joinedClubIds,
            'joinedCount'         => $joinedCount,
            'maxClubsLimit'       => Application::MAX_CLUBS_PER_STUDENT,
            'currentAcademicYear' => $currentYear,
            'pageTitle'           => 'ชมรมทั้งหมด ปีการศึกษา ' . $currentYear,
            'currentPage'         => $currentPage,
            'totalPages'          => $totalPages,
            'limit'               => $limit
        ]);
    }

    public function detail(string $id): void
    {
        $clubId = (int)$id;
        $currentYear = getCurrentAcademicYear();
        $clubModel = new Club;
        $club = $clubModel->findWithDetail($clubId, $currentYear);

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $role = $_SESSION['role'] ?? '';

        if (!$club || ($club['status'] !== 'approved' && !in_array($role, ['admin', 'staff'], true) && (int)($club['president_id'] ?? 0) !== $userId && !(new ClubAdvisor)->isAdvisorOfClub($clubId, $userId))) {
            throw new \Exception('ไม่พบข้อมูลชมรมที่ต้องการ หรือชมรมยังไม่ได้รับการอนุมัติ', 404);
        }

        $membershipRecord = null;
        $joinedCount = 0;
        $isAdvisorOfThisClub = false;
        if ($userId > 0) {
            $membershipRecord = $clubModel->getMembershipRecord($userId, $clubId, $currentYear);
            $joinedCount = $clubModel->countJoinedClubs($userId, $currentYear);
            if ($role === 'advisor') {
                $isAdvisorOfThisClub = (new ClubAdvisor)->isAdvisorOfClub($clubId, $userId);
            }
        }

        // ป้องกันการแอบเข้ากลุ่มไลน์ก่อนสมัคร: แสดง QR Code เฉพาะเมื่อสมัครเป็นสมาชิกชมรมนี้แล้ว หรือเป็นเจ้าหน้าที่/แอดมิน/อาจารย์ที่ปรึกษา/ประธานของชมรมนี้เท่านั้น
        $isMember = $membershipRecord !== null;
        $canSeeQr = $isMember
            || in_array($role, ['admin', 'staff'], true)
            || $isAdvisorOfThisClub
            || ((int)($club['president_id'] ?? 0) === $userId && $userId > 0);

        $db = \App\Core\Database::instance();

        $stmtAnn = $db->prepare('SELECT a.*, u.name AS author_name FROM announcements a JOIN users u ON a.author_id = u.id WHERE a.club_id = ? ORDER BY a.id DESC LIMIT 6');
        $stmtAnn->execute([$clubId]);
        $announcements = $stmtAnn->fetchAll();

        $stmtEv = $db->prepare('SELECT * FROM events WHERE club_id = ? ORDER BY event_date ASC, start_time ASC LIMIT 10');
        $stmtEv->execute([$clubId]);
        $events = $stmtEv->fetchAll();

        $stmtGal = $db->prepare('SELECT * FROM gallery WHERE club_id = ? ORDER BY id DESC LIMIT 12');
        $stmtGal->execute([$clubId]);
        $gallery = $stmtGal->fetchAll();

        $roleModel = new \App\Models\Role;
        $allMembers = $roleModel->getClubMembers($clubId, $currentYear);
        $clubAdvisors = (new ClubAdvisor)->getAdvisorsForClub($clubId, $currentYear);

        $president = null;
        $officers = [];
        $members = [];

        foreach ($allMembers as $m) {
            if ($m['role_key'] === 'president') {
                $president = $m;
            } elseif ($m['role_key'] === 'officer' || ($m['role_key'] !== 'member' && !empty($m['role_key']))) {
                $officers[] = $m;
            } else {
                $members[] = $m;
            }
        }

        $this->view('clubs/detail', [
            'club'                => $club,
            'isMember'            => $isMember,
            'membershipRecord'    => $membershipRecord,
            'canSeeQr'            => $canSeeQr,
            'justJoined'          => isset($_GET['joined']) && $_GET['joined'] === '1',
            'joinedCount'         => $joinedCount,
            'maxClubsLimit'       => Application::MAX_CLUBS_PER_STUDENT,
            'isFull'              => (int)$club['current_members'] >= (int)$club['max_members'],
            'announcements'       => $announcements,
            'events'              => $events,
            'gallery'             => $gallery,
            'clubAdvisors'        => $clubAdvisors,
            'president'           => $president,
            'officers'            => $officers,
            'members'             => $members,
            'currentAcademicYear' => $currentYear,
        ]);
    }

    /** หน้ายื่นเสนอขอจัดตั้งชมรมใหม่ (แนบ PDF + ผ่านอาจารย์ที่ปรึกษาก่อนส่งต่อกองพัฒฯ) */
    public function registerPage(): void
    {
        $this->requireAuth();

        $userId = (int)$_SESSION['user_id'];
        $currentYear = getCurrentAcademicYear();
        $reqModel = new ClubRequest;
        $existingReq = $reqModel->findLatestEstablishmentByUser($userId, $currentYear);

        [$isOpen, $start, $end] = $this->checkProposalPeriod();
        $isAdminOrStaff = in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true);

        if (!$isOpen && !$isAdminOrStaff && (!$existingReq || $existingReq['status'] !== 'correcting' || !isset($_GET['edit']))) {
            $this->view('clubs/register_closed', [
                'startDate' => $start,
                'endDate'   => $end,
                'pageTitle' => 'ระบบเสนอขอจัดตั้งชมรมไม่อยู่ในช่วงเปิดรับ'
            ]);
            return;
        }

        $advisorsList = (new ClubAdvisor)->listAllAdvisorUsers();
        $templates = (new DocumentTemplate)->listActive('establishment');

        if ($existingReq) {
            if (isset($_GET['edit']) && $existingReq['status'] === 'correcting') {
                $this->view('clubs/register', [
                    'error'               => null,
                    'req'                 => $existingReq,
                    'isEdit'              => true,
                    'advisorsList'        => $advisorsList,
                    'templates'           => $templates,
                    'currentAcademicYear' => $currentYear,
                    'pageTitle'           => 'แก้ไขคำขอจัดตั้งชมรมใหม่'
                ]);
                return;
            }

            $this->view('clubs/register_status', [
                'req'       => $existingReq,
                'pageTitle' => 'สถานะการยื่นคำขอจัดตั้งชมรมใหม่'
            ]);
            return;
        }

        $this->view('clubs/register', [
            'error'               => null,
            'req'                 => null,
            'isEdit'              => false,
            'advisorsList'        => $advisorsList,
            'templates'           => $templates,
            'currentAcademicYear' => $currentYear,
            'pageTitle'           => 'ยื่นคำขอจัดตั้งชมรมใหม่'
        ]);
    }

    public function registerReset(): void
    {
        $this->requireAuth();
        (new ClubRequest)->deleteRejectedForUser((int)$_SESSION['user_id'], 'establishment', getCurrentAcademicYear());
        $this->redirect('/clubs/register');
    }

    public function registerSubmit(): void
    {
        $this->requireAuth();

        $userId = (int)$_SESSION['user_id'];
        $currentYear = getCurrentAcademicYear();
        $reqModel = new ClubRequest;
        $existingReq = $reqModel->findLatestEstablishmentByUser($userId, $currentYear);

        [$isOpen] = $this->checkProposalPeriod();
        $isAdminOrStaff = in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true);
        if (!$isOpen && !$isAdminOrStaff && (!$existingReq || $existingReq['status'] !== 'correcting')) {
            $this->redirect('/clubs/register');
            return;
        }

        $error = null;
        $clubName = trim($_POST['club_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $advisorId = (int)($_POST['advisor_id'] ?? 0);
        $advisorName = trim($_POST['advisor_name'] ?? '');
        $maxMembers = max(5, min(500, (int)($_POST['max_members'] ?? 50)));
        $objectivesInput = $_POST['objectives'] ?? [];

        $objectives = array_filter(array_map('trim', is_array($objectivesInput) ? $objectivesInput : []), fn($v) => $v !== '');
        $objectivesJson = !empty($objectives) ? json_encode(array_values($objectives), JSON_UNESCAPED_UNICODE) : null;

        // ดึงชื่ออาจารย์จากบัญชีอาจารย์ที่เลือก
        if ($advisorId > 0) {
            $advUser = (new User)->findById($advisorId);
            if ($advUser) {
                $advisorName = $advUser['name'];
            } else {
                $advisorId = 0;
            }
        }

        if ($clubName === '' || $description === '') {
            $error = 'กรุณากรอกชื่อชมรมและรายละเอียดชมรมให้ครบถ้วน';
        } elseif ($advisorId <= 0) {
            $error = 'กรุณาเลือกอาจารย์ที่ปรึกษาชมรม เพื่อให้ตรวจสอบเอกสารก่อนส่งต่อเจ้าหน้าที่กองพัฒฯ';
        } elseif (empty($objectives)) {
            $error = 'กรุณาระบุวัตถุประสงค์ในการจัดตั้งชมรมอย่างน้อย 1 ข้อ';
        } else {
            $db = \App\Core\Database::instance();
            $stmtCheck = $db->prepare('SELECT id FROM clubs WHERE club_name = ?');
            $stmtCheck->execute([$clubName]);
            $rowCheck = $stmtCheck->fetch();
            if ($rowCheck && (!$existingReq || (int)$existingReq['club_id'] !== (int)$rowCheck['id'])) {
                $error = 'มีชมรมชื่อนี้อยู่ในระบบแล้ว กรุณาใช้ชื่ออื่นหรือยื่นคำขอต่ออายุแทน';
            }
        }

        // อัปโหลดเอกสาร PDF เท่านั้น
        [$docPath, $pdfError] = $this->uploadPdfDocument('establishment_document');
        if ($pdfError !== null) {
            $error = $pdfError;
        }
        if ($docPath === '' && $existingReq) {
            $docPath = $existingReq['document_pdf'] ?? '';
        }
        if ($error === null && $docPath === '') {
            $error = 'กรุณาแนบไฟล์เอกสารขอจัดตั้งชมรมในรูปแบบ PDF (.pdf) เท่านั้น';
        }

        $advisorsList = (new ClubAdvisor)->listAllAdvisorUsers();
        $templates = (new DocumentTemplate)->listActive('establishment');

        if ($error !== null) {
            $this->view('clubs/register', [
                'error'               => $error,
                'req'                 => [
                    'club_name'        => $clubName,
                    'description'      => $description,
                    'advisor_id'       => $advisorId,
                    'advisor_name'     => $advisorName,
                    'objectives'       => $objectivesJson,
                    'max_members'      => $maxMembers,
                    'club_logo'        => $existingReq['club_logo'] ?? '',
                    'qr_code'          => $existingReq['qr_code'] ?? '',
                    'document_pdf'     => $existingReq['document_pdf'] ?? '',
                    'advisor_comment'  => $existingReq['advisor_comment'] ?? null,
                    'staff_comment'    => $existingReq['staff_comment'] ?? null,
                    'returned_by_role' => $existingReq['returned_by_role'] ?? null,
                ],
                'isEdit'              => (bool)$existingReq,
                'advisorsList'        => $advisorsList,
                'templates'           => $templates,
                'currentAcademicYear' => $currentYear,
                'pageTitle'           => $existingReq ? 'แก้ไขคำขอจัดตั้งชมรมใหม่' : 'ยื่นคำขอจัดตั้งชมรมใหม่'
            ]);
            return;
        }

        $logoPath = $this->uploadFile('logo');
        if ($logoPath === '' && $existingReq) {
            $logoPath = $existingReq['club_logo'] ?? '';
        }

        $qrPath = $this->uploadFile('qr_code');
        if ($qrPath === '' && $existingReq) {
            $qrPath = $existingReq['qr_code'] ?? '';
        }

        $payload = [
            'request_type'  => 'establishment',
            'academic_year' => $currentYear,
            'submitted_by'  => $userId,
            'club_name'     => $clubName,
            'description'   => $description,
            'objectives'    => $objectivesJson,
            'max_members'   => $maxMembers,
            'club_logo'     => $logoPath,
            'qr_code'       => $qrPath,
            'document_pdf'  => $docPath,
            'advisor_id'    => $advisorId,
            'advisor_name'  => $advisorName,
            'status'        => 'pending_advisor',
        ];

        if ($existingReq && $existingReq['status'] === 'correcting') {
            $reqModel->updateSubmission((int)$existingReq['id'], $payload);
            $flashMsg = 'บันทึกการแก้ไขและส่งคำขอจัดตั้งชมรมให้อาจารย์ที่ปรึกษาตรวจสอบอีกครั้งเรียบร้อยแล้ว';
        } else {
            $reqModel->create($payload);
            $flashMsg = 'ยื่นคำขอจัดตั้งชมรมใหม่เรียบร้อยแล้ว ระบบได้ส่งเอกสารให้อาจารย์ที่ปรึกษาตรวจสอบเป็นขั้นตอนแรก';
        }

        // แจ้งเตือนอาจารย์ที่ปรึกษา
        (new Notification)->createNotification(
            $advisorId,
            'มีคำขอจัดตั้งชมรมใหม่รอตรวจสอบ',
            'นักศึกษา ' . ($_SESSION['name'] ?? '') . ' ได้ยื่นคำขอจัดตั้งชมรม "' . $clubName . '" (ปีการศึกษา ' . $currentYear . ') โปรดตรวจสอบเอกสาร PDF และอนุมัติส่งต่อให้เจ้าหน้าที่กองพัฒฯ'
        );

        $this->flash($flashMsg);
        $this->redirect('/clubs/register');
    }

    /** หน้าตรวจสอบคำขอจัดตั้งชมรมใหม่ & ต่ออายุชมรม (สำหรับอาจารย์ที่ปรึกษา และเจ้าหน้าที่กองพัฒฯ/แอดมิน) */
    public function requests(): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $filters = [
            'request_type'  => trim($_GET['type'] ?? ''),
            'academic_year' => trim($_GET['academic_year'] ?? ''),
            'status'        => trim($_GET['status'] ?? ''),
            'q'             => trim($_GET['q'] ?? ''),
        ];

        $reqModel = new ClubRequest;
        $totalRequests = $reqModel->countForReview($role, $userId, $filters);
        $totalPages = (int)ceil($totalRequests / $limit);
        $requests = $reqModel->listForReview($role, $userId, $filters, $limit, $offset);

        $this->view('clubs/requests', [
            'requests'      => $requests,
            'filters'       => $filters,
            'academicYears' => getAllAcademicYears(),
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'role'          => $role,
            'pageTitle'     => $role === 'advisor'
                ? 'ตรวจสอบคำขอจัดตั้ง / ต่ออายุชมรม (อาจารย์ที่ปรึกษา)'
                : 'ตรวจสอบคำขอจัดตั้งชมรมใหม่ และต่ออายุชมรม'
        ], 'backoffice');
    }

    /** หน้ารายละเอียดคำขอจัดตั้ง/ต่ออายุชมรม พร้อมแสดง PDF และปุ่มพิจารณาอนุมัติ/ส่งกลับแก้ไข/ปริ้น */
    public function requestDetail(string $id): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $reqModel = new ClubRequest;
        $req = $reqModel->findDetail((int)$id);

        if (!$req) {
            throw new \Exception('ไม่พบข้อมูลคำขอจัดตั้ง/ต่ออายุชมรมนี้', 404);
        }

        if ($role === 'advisor' && !$reqModel->canAdvisorReview($req, $userId)) {
            throw new \Exception('คุณไม่มีสิทธิ์ตรวจสอบคำขอของชมรมนี้', 403);
        }

        $advisors = !empty($req['club_id'])
            ? (new ClubAdvisor)->getAdvisorsForClub((int)$req['club_id'], $req['academic_year'])
            : [];

        $canAdvisorAct = ($req['status'] === 'pending_advisor')
            && (($role === 'advisor' && $reqModel->canAdvisorReview($req, $userId)) || $role === 'admin');

        $canStaffAct = ($req['status'] === 'pending_staff')
            && in_array($role, ['admin', 'staff'], true);

        $this->view('clubs/request_detail', [
            'req'           => $req,
            'advisors'      => $advisors,
            'canAdvisorAct' => $canAdvisorAct,
            'canStaffAct'   => $canStaffAct,
            'role'          => $role,
            'pageTitle'     => ($req['request_type'] === 'renewal' ? 'คำขอต่ออายุชมรม: ' : 'คำขอจัดตั้งชมรมใหม่: ') . $req['club_name']
        ], 'backoffice');
    }

    /** ดำเนินการพิจารณาคำขอจัดตั้ง/ต่ออายุชมรม (2 ขั้นตอน: อาจารย์ที่ปรึกษา -> เจ้าหน้าที่กองพัฒฯ) */
    public function requestAction(): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = trim($_POST['action'] ?? '');
        $comment = trim($_POST['comment'] ?? '');

        $reqModel = new ClubRequest;
        $req = $reqModel->findDetail($requestId);
        if (!$req) {
            throw new \Exception('ไม่พบคำขอที่ต้องการดำเนินการ', 404);
        }

        $typeLabel = $req['request_type'] === 'renewal' ? 'ต่ออายุชมรม' : 'จัดตั้งชมรมใหม่';
        $notif = new Notification;

        // --- ขั้นตอนที่ 1: อาจารย์ที่ปรึกษาพิจารณา ---
        if ($action === 'advisor_approve') {
            if ($req['status'] !== 'pending_advisor' || ($role === 'advisor' && !$reqModel->canAdvisorReview($req, $userId)) || $role === 'staff') {
                $this->flash('ผิดพลาด: คุณไม่มีสิทธิ์ดำเนินการในขั้นตอนนี้ หรือสถานะคำขอไม่ถูกต้อง');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }

            $reqModel->advisorApprove($requestId, $userId, $comment);

            // แจ้งเตือนผู้ยื่นคำขอ
            $notif->createNotification(
                (int)$req['submitted_by'],
                'อาจารย์ที่ปรึกษาเห็นชอบคำขอ' . $typeLabel,
                'อาจารย์ที่ปรึกษาได้ตรวจสอบและส่งต่อคำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ไปยังเจ้าหน้าที่กองพัฒนานักศึกษาแล้ว'
            );

            // แจ้งเตือนเจ้าหน้าที่กองพัฒฯ และ Admin ทุกคน
            $db = \App\Core\Database::instance();
            $staffIds = $db->query('SELECT u.id FROM users u JOIN roles r ON u.role_id = r.id WHERE r.role_key IN ("staff", "admin") AND u.status = "active"')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($staffIds as $sid) {
                $notif->createNotification(
                    (int)$sid,
                    'มีคำขอ' . $typeLabel . 'ผ่านอาจารย์ที่ปรึกษาแล้ว',
                    'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" (ปีการศึกษา ' . $req['academic_year'] . ') ผ่านการตรวจจากอาจารย์ที่ปรึกษาแล้ว รอเจ้าหน้าที่กองพัฒฯ อนุมัติ'
                );
            }

            $this->flash('อนุมัติและส่งต่อคำขอไปยังเจ้าหน้าที่กองพัฒนานักศึกษาเรียบร้อยแล้ว');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        if ($action === 'advisor_correct') {
            if ($req['status'] !== 'pending_advisor' || ($role === 'advisor' && !$reqModel->canAdvisorReview($req, $userId)) || $role === 'staff') {
                $this->flash('ผิดพลาด: คุณไม่มีสิทธิ์ดำเนินการในขั้นตอนนี้');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }
            if ($comment === '') {
                $this->flash('กรุณาระบุจุดที่ต้องการให้แก้ไขในกล่องข้อความก่อนกดส่งกลับแก้ไข');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }

            $reqModel->advisorReturnForCorrection($requestId, $userId, $comment);
            $notif->createNotification(
                (int)$req['submitted_by'],
                'อาจารย์ที่ปรึกษาส่งกลับแก้ไขคำขอ' . $typeLabel,
                'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ถูกส่งกลับแก้ไขโดยอาจารย์ที่ปรึกษา: ' . $comment
            );

            $this->flash('ส่งกลับคำขอเพื่อแก้ไขเรียบร้อยแล้ว');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        // --- ขั้นตอนที่ 2: เจ้าหน้าที่กองพัฒฯ / Admin พิจารณาอนุมัติขั้นสุดท้าย ---
        if (!in_array($role, ['admin', 'staff'], true)) {
            $this->flash('ผิดพลาด: เฉพาะเจ้าหน้าที่กองพัฒนานักศึกษาเท่านั้นที่สามารถอนุมัติขั้นสุดท้ายได้');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        if ($action === 'staff_approve') {
            if ($req['status'] !== 'pending_staff') {
                $this->flash('ผิดพลาด: คำขอนี้ต้องผ่านการตรวจสอบจากอาจารย์ที่ปรึกษาก่อน จึงจะสามารถอนุมัติได้');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }

            $clubId = $reqModel->staffApprove($requestId, $userId, $comment);

            // ปรับบทบาทผู้ยื่นเป็นประธานชมรม (หากเป็น student)
            $submitter = (new User)->findById((int)$req['submitted_by']);
            if ($submitter && $submitter['role_key'] === 'student') {
                (new User)->setRole((int)$req['submitted_by'], 'president');
            }

            $nowThai = formatThaiDateTime(date('Y-m-d H:i:s'), true);
            $notif->createNotification(
                (int)$req['submitted_by'],
                'อนุมัติคำขอ' . $typeLabel . 'เรียบร้อยแล้ว',
                'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" (ปีการศึกษา ' . $req['academic_year'] . ') ได้รับการอนุมัติเมื่อ ' . $nowThai . ' และแสดงรายชื่อบนหน้าเว็บไซต์โดยอัตโนมัติแล้ว'
            );
            if (!empty($req['advisor_id'])) {
                $notif->createNotification(
                    (int)$req['advisor_id'],
                    'ชมรมที่ปรึกษาได้รับการอนุมัติแล้ว',
                    'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ได้รับการอนุมัติจากเจ้าหน้าที่กองพัฒฯ เมื่อ ' . $nowThai
                );
            }

            $this->flash('อนุมัติคำขอ' . $typeLabel . ' "' . $req['club_name'] . '" เรียบร้อยแล้ว รายชื่อชมรมถูกเผยแพร่ขึ้นหน้าเว็บไซต์อัตโนมัติ');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        if ($action === 'staff_correct') {
            if ($comment === '') {
                $this->flash('กรุณาระบุข้อความแจ้งจุดแก้ไขก่อนส่งกลับแก้ไข');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }

            $reqModel->staffReturnForCorrection($requestId, $userId, $comment);
            $notif->createNotification(
                (int)$req['submitted_by'],
                'เจ้าหน้าที่กองพัฒฯ ส่งกลับแก้ไขคำขอ' . $typeLabel,
                'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ต้องแก้ไขเพิ่มเติม: ' . $comment
            );
            if (!empty($req['advisor_id'])) {
                $notif->createNotification(
                    (int)$req['advisor_id'],
                    'แจ้งเตือน: เจ้าหน้าที่ส่งกลับแก้ไขเอกสารชมรม',
                    'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ถูกเจ้าหน้าที่กองพัฒฯ ส่งกลับแก้ไข: ' . $comment
                );
            }

            $this->flash('ส่งกลับแก้ไขคำขอเรียบร้อยแล้ว');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        if ($action === 'staff_reject') {
            if ($comment === '') {
                $this->flash('กรุณาระบุเหตุผลการไม่อนุมัติ');
                $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
                return;
            }

            $reqModel->staffReject($requestId, $userId, $comment);
            $notif->createNotification(
                (int)$req['submitted_by'],
                'คำขอ' . $typeLabel . 'ไม่ผ่านการอนุมัติ',
                'คำขอ' . $typeLabel . ' "' . $req['club_name'] . '" ไม่ผ่านการอนุมัติ: ' . $comment
            );

            $this->flash('บันทึกผลการไม่อนุมัติคำขอเรียบร้อยแล้ว');
            $this->redirect('/backoffice/clubs/requests/detail/' . $requestId);
            return;
        }

        throw new \Exception('การดำเนินการไม่ถูกต้อง', 400);
    }

    public function approveVerification(): void
    {
        $this->requirePermission('manage_clubs');
        $clubId = (int)($_POST['club_id'] ?? 0);
        $clubModel = new Club;
        $club = $clubModel->findWithDetail($clubId);
        if ($club) {
            $clubModel->update($clubId, [
                'member_verification_status'  => 'approved',
                'member_verification_comment' => null
            ]);
            if ($club['president_id']) {
                (new Notification)->createNotification(
                    (int)$club['president_id'],
                    'อนุมัติการตรวจสอบรายชื่อสมาชิกสำเร็จ',
                    'รายชื่อสมาชิกชมรม "' . $club['club_name'] . '" ของคุณผ่านการตรวจสอบเสร็จสมบูรณ์แล้ว'
                );
            }
            $this->flash('อนุมัติการตรวจสอบรายชื่อสมาชิกเรียบร้อยแล้ว');
        }
        $this->redirect('/backoffice/clubs');
    }

    public function correctVerification(): void
    {
        $this->requirePermission('manage_clubs');
        $clubId = (int)($_POST['club_id'] ?? 0);
        $comment = trim($_POST['member_verification_comment'] ?? '');
        $clubModel = new Club;
        $club = $clubModel->findWithDetail($clubId);
        if ($club) {
            $clubModel->update($clubId, [
                'member_verification_status'  => 'correcting',
                'member_verification_comment' => $comment
            ]);
            if ($club['president_id']) {
                (new Notification)->createNotification(
                    (int)$club['president_id'],
                    'ส่งกลับแก้ไขรายชื่อสมาชิก',
                    'คำขอตรวจสอบรายชื่อสมาชิกชมรม "' . $club['club_name'] . '" ของคุณถูกส่งกลับแก้ไข: ' . $comment
                );
            }
            $this->flash('ส่งกลับแก้ไขรายชื่อสมาชิกเรียบร้อยแล้ว');
        }
        $this->redirect('/backoffice/clubs');
    }

    /** หน้าจัดการข้อมูลชมรม (แยกตามปีการศึกษา + แสดงวันเวลาอนุมัติ + สร้าง/แก้ไข/ลบชมรมด้วยมือ) */
    public function manage(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());

        $clubModel = new Club;
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];

        $totalClubs = $clubModel->countForManage($role, $userId, $selectedYear);
        $totalPages = (int)ceil($totalClubs / $limit);
        $clubs = $clubModel->listForManage($role, $userId, $limit, $offset, $selectedYear);
        $advisorsList = (new ClubAdvisor)->listAllAdvisorUsers();

        $this->view('clubs/manage', [
            'clubs'         => $clubs,
            'academicYears' => getAllAcademicYears(),
            'selectedYear'  => $selectedYear,
            'advisorsList'  => $advisorsList,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'pageTitle'     => 'จัดการข้อมูลชมรม'
        ], 'backoffice');
    }

    /** เจ้าหน้าที่กองพัฒฯ / แอดมิน สร้างชมรมใหม่ด้วยมือ */
    public function store(): void
    {
        $this->requirePermission('manage_clubs');

        $clubName = trim($_POST['club_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $maxMembers = max(5, (int)($_POST['max_members'] ?? 50));
        $academicYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());
        $presStudentId = trim($_POST['pres_student_id'] ?? '');
        $advisorId = (int)($_POST['advisor_id'] ?? 0);

        if ($clubName === '') {
            $this->flash('ผิดพลาด: กรุณาระบุชื่อชมรม');
            $this->redirect('/backoffice/clubs');
            return;
        }

        $presidentId = null;
        if ($presStudentId !== '') {
            $presUser = (new User)->findByStudentId($presStudentId);
            if ($presUser) {
                $presidentId = (int)$presUser['id'];
            }
        }

        $advisorName = null;
        if ($advisorId > 0) {
            $advUser = (new User)->findById($advisorId);
            if ($advUser) {
                $advisorName = $advUser['name'];
            }
        }

        $logoPath = $this->uploadFile('logo');
        $qrPath = $this->uploadFile('qr_code');

        $clubId = (new Club)->create([
            'club_name'     => $clubName,
            'description'   => $description,
            'advisor_name'  => $advisorName,
            'max_members'   => $maxMembers,
            'club_logo'     => $logoPath,
            'qr_code'       => $qrPath,
            'president_id'  => $presidentId,
            'academic_year' => $academicYear,
            'approved_by'   => (int)$_SESSION['user_id'],
        ]);

        if ($presidentId) {
            (new \App\Models\Role)->addClubMemberManual($clubId, $presidentId, $academicYear, 3);
        }
        if ($advisorId > 0) {
            (new ClubAdvisor)->addAdvisor($clubId, $advisorId, $academicYear, true, (int)$_SESSION['user_id']);
        }

        $this->flash('เพิ่มข้อมูลชมรม "' . $clubName . '" เข้าสู่ระบบเรียบร้อยแล้ว');
        $this->redirect('/backoffice/clubs?academic_year=' . urlencode($academicYear));
    }

    public function update(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $clubId = (int)$_POST['club_id'];
        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $clubModel = new Club;

        $canEdit = in_array($role, ['admin', 'staff'], true)
            || ($role === 'president' && $clubModel->isPresident($clubId, $userId))
            || ($role === 'advisor' && (new ClubAdvisor)->isAdvisorOfClub($clubId, $userId));

        if (!$canEdit) {
            $this->flash('ขออภัย คุณไม่มีสิทธิ์แก้ไขชมรมนี้');
            $this->redirect('/backoffice/clubs');
            return;
        }

        $fields = [
            'club_name'   => trim($_POST['club_name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'max_members' => max(5, (int)($_POST['max_members'] ?? 50)),
        ];

        $logo = $this->uploadFile('logo');
        $qr = $this->uploadFile('qr_code');
        if ($logo) $fields['club_logo'] = $logo;
        if ($qr) $fields['qr_code'] = $qr;

        if ($role === 'admin' || $role === 'staff') {
            if (!empty($_POST['academic_year'])) {
                $fields['academic_year'] = trim($_POST['academic_year']);
            }
            $presStudentId = trim($_POST['pres_student_id'] ?? '');
            if ($presStudentId !== '') {
                $presUser = (new User)->findByStudentId($presStudentId);
                if ($presUser) {
                    $fields['president_id'] = (int)$presUser['id'];
                    $year = $fields['academic_year'] ?? getCurrentAcademicYear();
                    (new \App\Models\Role)->addClubMemberManual($clubId, (int)$presUser['id'], $year, 3);
                }
            } else {
                $fields['president_id'] = null;
            }
        }

        $clubModel->update($clubId, $fields);
        $this->flash('บันทึกการแก้ไขข้อมูลชมรมเรียบร้อยแล้ว');
        $this->redirect('/backoffice/clubs');
    }

    public function delete(string $id): void
    {
        $this->requirePermission('manage_clubs');
        (new Club)->delete((int)$id);
        $this->flash('ลบข้อมูลชมรมเรียบร้อยแล้ว');
        $this->redirect('/backoffice/clubs');
    }

    /** หน้าจัดการสมาชิกชมรม (รองรับ Admin, Staff, Advisor, President + เพิ่ม/แก้ไข/ลบรายชื่อด้วยมือ + แยกปีการศึกษา) */
    public function members(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $roleModel = new \App\Models\Role;
        $clubModel = new Club;
        $advisorModel = new ClubAdvisor;

        $userId = (int)$_SESSION['user_id'];
        $role = $_SESSION['role'];
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $clubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

        $allClubsList = [];
        if ($role === 'president') {
            $db = \App\Core\Database::instance();
            $stmt = $db->prepare('SELECT id FROM clubs WHERE president_id = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$userId]);
            $myClub = $stmt->fetch();
            if (!$myClub) {
                throw new \Exception('คุณไม่ได้เป็นประธานชมรมใด ๆ ในระบบ', 403);
            }
            $clubId = (int)$myClub['id'];
        } elseif ($role === 'advisor') {
            $allClubsList = $advisorModel->getClubsForAdvisor($userId);
            if (empty($allClubsList)) {
                $this->view('clubs/members_empty', [
                    'pageTitle' => 'จัดการสมาชิกชมรม',
                    'message'   => 'คุณยังไม่ได้รับมอบหมายให้เป็นอาจารย์ที่ปรึกษาชมรมใด ๆ ในระบบ'
                ], 'backoffice');
                return;
            }
            $allowedIds = array_map(fn($c) => (int)$c['id'], $allClubsList);
            if ($clubId === 0 || !in_array($clubId, $allowedIds, true)) {
                $clubId = $allowedIds[0];
            }
        } else {
            $allClubsList = $clubModel->listAllForSelect(null, null);
            if ($clubId === 0 && !empty($allClubsList)) {
                $clubId = (int)$allClubsList[0]['id'];
            }
        }

        $club = $clubId > 0 ? $clubModel->findWithDetail($clubId, $selectedYear) : null;
        if (!$club) {
            $this->view('clubs/members_empty', [
                'pageTitle' => 'จัดการสมาชิกชมรม',
                'message'   => 'ยังไม่มีข้อมูลชมรมในระบบ กรุณาสร้างชมรมหรืออนุมัติคำขอจัดตั้งชมรมก่อน'
            ], 'backoffice');
            return;
        }

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $totalMembers = $roleModel->countClubMembers($clubId, $selectedYear);
        $totalPages = (int)ceil($totalMembers / $limit);

        $members = $roleModel->getClubMembersPaginated($clubId, $limit, $offset, $selectedYear);
        $roles = $roleModel->listClubRoles($clubId);
        $majorsData = (new \App\Models\Faculty)->allWithMajors();

        $this->view('clubs/members', [
            'club'          => $club,
            'members'       => $members,
            'roles'         => $roles,
            'allClubsList'  => $allClubsList,
            'academicYears' => getAllAcademicYears(),
            'selectedYear'  => $selectedYear,
            'majorsData'    => $majorsData,
            'currentClubId' => $clubId,
            'totalMembers'  => $totalMembers,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'pageTitle'     => 'จัดการสมาชิกชมรม: ' . $club['club_name']
        ], 'backoffice');
    }

    /** เพิ่มรายชื่อนักศึกษาเข้าชมรมด้วยมือ (เจ้าหน้าที่ / อาจารย์ที่ปรึกษา / ประธานชมรม) */
    public function addMemberManual(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $clubId = (int)($_POST['club_id'] ?? 0);
        $academicYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());
        $studentId = trim($_POST['student_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $faculty = trim($_POST['faculty'] ?? '');
        $major = trim($_POST['major'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 5);
        $redirectBack = $_POST['redirect_to'] ?? ('/backoffice/clubs/members?club_id=' . $clubId . '&academic_year=' . urlencode($academicYear));

        if (!$this->canManageClubMembers($clubId)) {
            $this->flash('ขออภัย คุณไม่มีสิทธิ์เพิ่มสมาชิกในชมรมนี้');
            $this->redirect('/');
            return;
        }

        if ($studentId === '') {
            $this->flash('ผิดพลาด: กรุณาระบุรหัสนักศึกษา');
            $this->redirect($redirectBack);
            return;
        }

        $userModel = new User;
        $user = $userModel->findByStudentId($studentId);

        if (!$user) {
            // หากยังไม่มีบัญชีในระบบ ให้สร้างบัญชีนักศึกษาใหม่อัตโนมัติ (ใช้รหัสนักศึกษาเป็นรหัสผ่านเริ่มต้น)
            if ($name === '') {
                $this->flash('ไม่พบรหัสนักศึกษา "' . $studentId . '" ในระบบ กรุณากรอกชื่อ-นามสกุลเพื่อสร้างรายชื่อนักศึกษาใหม่พร้อมเพิ่มเข้าชมรม');
                $this->redirect($redirectBack);
                return;
            }
            $newUserId = $userModel->createWithRole([
                'student_id' => $studentId,
                'email'      => $email,
                'password'   => $studentId,
                'name'       => $name,
                'faculty'    => $faculty,
                'major'      => $major,
                'phone'      => $phone,
                'role_id'    => 2, // student
            ]);
            $targetUserId = $newUserId;
        } else {
            $targetUserId = (int)$user['id'];
        }

        $res = (new \App\Models\Role)->addClubMemberManual($clubId, $targetUserId, $academicYear, $roleId > 0 ? $roleId : 5);
        if ($res['ok']) {
            $this->flash('เพิ่มรายชื่อนักศึกษารหัส ' . $studentId . ' เข้าชมรม (ปีการศึกษา ' . $academicYear . ') เรียบร้อยแล้ว');
        } elseif ($res['reason'] === 'already_member') {
            $this->flash('นักศึกษารหัส ' . $studentId . ' เป็นสมาชิกชมรมนี้ในปีการศึกษา ' . $academicYear . ' อยู่แล้ว');
        } elseif ($res['reason'] === 'limit_reached') {
            $this->flash('ไม่สามารถเพิ่มได้ เนื่องจากนักศึกษารหัส ' . $studentId . ' เป็นสมาชิกชมรมครบ ' . Application::MAX_CLUBS_PER_STUDENT . ' ชมรมแล้วในปีการศึกษา ' . $academicYear);
        }

        $this->redirect($redirectBack);
    }

    /** แก้ไขข้อมูลนักศึกษาในชมรม (เจ้าหน้าที่ / อาจารย์ที่ปรึกษา / ประธานชมรม) */
    public function updateMemberInfo(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $clubId = (int)($_POST['club_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $academicYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());
        $redirectBack = $_POST['redirect_to'] ?? ('/backoffice/clubs/members?club_id=' . $clubId . '&academic_year=' . urlencode($academicYear));

        if (!$this->canManageClubMembers($clubId)) {
            $this->flash('ขออภัย คุณไม่มีสิทธิ์แก้ไขข้อมูลสมาชิกชมรมนี้');
            $this->redirect('/');
            return;
        }

        $studentId = trim($_POST['student_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $faculty = trim($_POST['faculty'] ?? '');
        $major = trim($_POST['major'] ?? '');

        if ($userId <= 0 || $studentId === '' || $name === '') {
            $this->flash('ผิดพลาด: กรุณากรอกรหัสนักศึกษาและชื่อ-นามสกุลให้ครบถ้วน');
            $this->redirect($redirectBack);
            return;
        }

        $db = \App\Core\Database::instance();
        $stmtDup = $db->prepare('SELECT COUNT(*) FROM users WHERE student_id = ? AND id != ?');
        $stmtDup->execute([$studentId, $userId]);
        if ((int)$stmtDup->fetchColumn() > 0) {
            $this->flash('ผิดพลาด: รหัสนักศึกษานี้ถูกใช้งานโดยผู้อื่นแล้ว');
            $this->redirect($redirectBack);
            return;
        }

        (new User)->updateUserInfo($userId, [
            'student_id' => $studentId,
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'faculty'    => $faculty,
            'major'      => $major,
        ]);

        $this->flash('แก้ไขข้อมูลสมาชิก "' . $name . '" เรียบร้อยแล้ว');
        $this->redirect($redirectBack);
    }

    public function assignRole(): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $clubId = (int)($_POST['club_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $roleId = !empty($_POST['role_id']) ? (int)$_POST['role_id'] : null;
        $academicYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());

        if (!$this->canManageClubMembers($clubId)) {
            $this->redirect('/');
            return;
        }

        (new \App\Models\Role)->assignMemberRole($clubId, $userId, $roleId, $academicYear);
        $this->flash('อัปเดตบทบาท/ตำแหน่งสมาชิกสำเร็จแล้ว');
        $this->redirect('/backoffice/clubs/members?club_id=' . $clubId . '&academic_year=' . urlencode($academicYear));
    }

    public function removeMember(string $clubId, string $userId): void
    {
        $this->requireRole('admin', 'staff', 'advisor', 'president');

        $cId = (int)$clubId;
        $uId = (int)$userId;
        $academicYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());

        if (!$this->canManageClubMembers($cId)) {
            $this->redirect('/');
            return;
        }

        (new \App\Models\Role)->removeClubMember($cId, $uId, $academicYear);
        $this->flash('ลบรายชื่อสมาชิกออกจากชมรมเรียบร้อยแล้ว');
        $this->redirect('/backoffice/clubs/members?club_id=' . $cId . '&academic_year=' . urlencode($academicYear));
    }

    /** จัดการรายชื่ออาจารย์ที่ปรึกษาชมรม (อาจารย์ที่ปรึกษาสามารถเพิ่มอาจารย์ที่ปรึกษาท่านอื่นเข้ามาได้) */
    public function advisors(): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $clubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

        $clubModel = new Club;
        $advisorModel = new ClubAdvisor;

        if ($role === 'advisor') {
            $clubsList = $advisorModel->getClubsForAdvisor($userId);
            if (empty($clubsList)) {
                $this->view('clubs/members_empty', [
                    'pageTitle' => 'อาจารย์ที่ปรึกษาชมรม',
                    'message'   => 'คุณยังไม่ได้รับมอบหมายให้เป็นอาจารย์ที่ปรึกษาชมรมใด ๆ ในระบบ'
                ], 'backoffice');
                return;
            }
            $allowedIds = array_map(fn($c) => (int)$c['id'], $clubsList);
            if ($clubId === 0 || !in_array($clubId, $allowedIds, true)) {
                $clubId = $allowedIds[0];
            }
        } else {
            $clubsList = $clubModel->listAllForSelect(null, null);
            if ($clubId === 0 && !empty($clubsList)) {
                $clubId = (int)$clubsList[0]['id'];
            }
        }

        $club = $clubId > 0 ? $clubModel->findWithDetail($clubId, $selectedYear) : null;
        if (!$club) {
            $this->view('clubs/members_empty', [
                'pageTitle' => 'อาจารย์ที่ปรึกษาชมรม',
                'message'   => 'ยังไม่มีข้อมูลชมรมในระบบ'
            ], 'backoffice');
            return;
        }

        $clubAdvisors = $advisorModel->getAdvisorsForClub($clubId, $selectedYear);
        $allAdvisorUsers = $advisorModel->listAllAdvisorUsers();
        $existingIds = array_map(fn($a) => (int)$a['user_id'], $clubAdvisors);
        $availableAdvisors = array_values(array_filter($allAdvisorUsers, fn($u) => !in_array((int)$u['id'], $existingIds, true)));

        $this->view('clubs/advisors', [
            'club'              => $club,
            'clubsList'         => $clubsList,
            'clubAdvisors'      => $clubAdvisors,
            'availableAdvisors' => $availableAdvisors,
            'academicYears'     => getAllAcademicYears(),
            'selectedYear'      => $selectedYear,
            'currentClubId'     => $clubId,
            'pageTitle'         => 'จัดการอาจารย์ที่ปรึกษาชมรม: ' . $club['club_name'],
        ], 'backoffice');
    }

    /** เพิ่มอาจารย์ที่ปรึกษาเข้าชมรม (เลือกจากบัญชีที่มีอยู่ หรือสร้างบัญชีอาจารย์ใหม่แล้วเพิ่มทันที) */
    public function addAdvisor(): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $clubId = (int)($_POST['club_id'] ?? 0);
        $academicYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());
        $mode = $_POST['mode'] ?? 'existing';
        $redirectBack = $_POST['redirect_to'] ?? ('/backoffice/clubs/advisors?club_id=' . $clubId . '&academic_year=' . urlencode($academicYear));

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $advisorModel = new ClubAdvisor;

        if ($role === 'advisor' && !$advisorModel->isAdvisorOfClub($clubId, $userId)) {
            $this->flash('ขออภัย คุณสามารถเพิ่มอาจารย์ที่ปรึกษาได้เฉพาะในชมรมที่คุณเป็นที่ปรึกษาเท่านั้น');
            $this->redirect('/backoffice/clubs/advisors');
            return;
        }

        if ($mode === 'new') {
            $username = trim($_POST['new_student_id'] ?? '');
            $name = trim($_POST['new_name'] ?? '');
            $email = trim($_POST['new_email'] ?? '');
            $phone = trim($_POST['new_phone'] ?? '');
            $password = $_POST['new_password'] ?? '';

            if ($username === '' || $name === '' || $password === '') {
                $this->flash('ผิดพลาด: กรุณากรอกรหัสผู้ใช้งาน ชื่อ-นามสกุล และรหัสผ่านของอาจารย์ที่ปรึกษา');
                $this->redirect($redirectBack);
                return;
            }

            $userModel = new User;
            $dup = $userModel->findDuplicate($username, $email);
            if ($dup !== null) {
                $this->flash('ผิดพลาด: ' . ($dup === 'student_id' ? 'รหัสผู้ใช้งาน' : 'อีเมล') . 'นี้มีอยู่ในระบบแล้ว กรุณาเลือกจากรายชื่ออาจารย์ที่มีอยู่');
                $this->redirect($redirectBack);
                return;
            }

            $advisorRoleId = $advisorModel->getAdvisorRoleId();
            if (!$advisorRoleId) {
                $this->flash('ผิดพลาด: ไม่พบบทบาทอาจารย์ที่ปรึกษาในระบบ');
                $this->redirect($redirectBack);
                return;
            }

            $targetAdvisorId = $userModel->createWithRole([
                'student_id' => $username,
                'email'      => $email,
                'password'   => $password,
                'name'       => $name,
                'faculty'    => '',
                'major'      => '',
                'phone'      => $phone,
                'role_id'    => $advisorRoleId,
            ]);
        } else {
            $targetAdvisorId = (int)($_POST['advisor_user_id'] ?? 0);
            if ($targetAdvisorId <= 0) {
                $this->flash('ผิดพลาด: กรุณาเลือกอาจารย์ที่ปรึกษาที่ต้องการเพิ่ม');
                $this->redirect($redirectBack);
                return;
            }
        }

        $advisorModel->addAdvisor($clubId, $targetAdvisorId, $academicYear, false, $userId);
        $club = (new Club)->findWithDetail($clubId, $academicYear);
        (new Notification)->createNotification(
            $targetAdvisorId,
            'คุณได้รับเชิญเป็นอาจารย์ที่ปรึกษาชมรม',
            'คุณถูกเพิ่มเป็นอาจารย์ที่ปรึกษาของชมรม "' . ($club['club_name'] ?? '') . '" ประจำปีการศึกษา ' . $academicYear
        );

        $this->flash('เพิ่มอาจารย์ที่ปรึกษาเข้าชมรมเรียบร้อยแล้ว');
        $this->redirect($redirectBack);
    }

    /** ลบอาจารย์ที่ปรึกษาออกจากชมรม */
    public function removeAdvisor(string $clubId, string $advisorUserId): void
    {
        $this->requireRole('admin', 'staff', 'advisor');

        $cId = (int)$clubId;
        $advId = (int)$advisorUserId;
        $academicYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $redirectBack = $_GET['redirect_to'] ?? ('/backoffice/clubs/advisors?club_id=' . $cId . '&academic_year=' . urlencode($academicYear));

        $role = $_SESSION['role'];
        $userId = (int)$_SESSION['user_id'];
        $advisorModel = new ClubAdvisor;

        if ($role === 'advisor' && !$advisorModel->isAdvisorOfClub($cId, $userId)) {
            $this->flash('ขออภัย คุณไม่มีสิทธิ์ลบอาจารย์ที่ปรึกษาของชมรมนี้');
            $this->redirect('/backoffice/clubs/advisors');
            return;
        }

        $currentAdvisors = $advisorModel->getAdvisorsForClub($cId, $academicYear);
        if (count($currentAdvisors) <= 1 && $role === 'advisor') {
            $this->flash('ไม่สามารถลบได้ เนื่องจากชมรมต้องมีอาจารย์ที่ปรึกษาอย่างน้อย 1 ท่าน');
            $this->redirect($redirectBack);
            return;
        }

        $advisorModel->removeAdvisor($cId, $advId, $academicYear);
        $this->flash('ลบรายชื่ออาจารย์ที่ปรึกษาออกจากชมรมเรียบร้อยแล้ว');
        $this->redirect($redirectBack);
    }

    // --- private helpers ---

    private function canManageClubMembers(int $clubId): bool
    {
        $role = $_SESSION['role'] ?? '';
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if (in_array($role, ['admin', 'staff'], true)) {
            return true;
        }
        if ($role === 'president') {
            return (new Club)->isPresident($clubId, $userId);
        }
        if ($role === 'advisor') {
            return (new ClubAdvisor)->isAdvisorOfClub($clubId, $userId);
        }
        return false;
    }

    private function checkProposalPeriod(): array
    {
        $periodMode = getSetting('club_proposal_period_enabled', 'always_open');
        if ($periodMode === 'false') {
            $periodMode = 'always_open';
        } elseif ($periodMode === 'true') {
            $periodMode = 'check_timeline';
        }

        $isOpen = true;
        $start = getSetting('club_proposal_period_start', '');
        $end = getSetting('club_proposal_period_end', '');

        if ($periodMode === 'always_closed') {
            $isOpen = false;
        } elseif ($periodMode === 'check_timeline') {
            $nowTime = time();
            $startTime = !empty($start) ? strtotime($start) : null;
            $endTime = !empty($end) ? strtotime($end) : null;
            if ($startTime && $nowTime < $startTime) $isOpen = false;
            if ($endTime && $nowTime > $endTime) $isOpen = false;
        }

        return [$isOpen, $start, $end];
    }

    private function uploadFile(string $field): string
    {
        if (!isset($_FILES[$field])) {
            return '';
        }
        return Image::uploadResized($_FILES[$field], $field);
    }

    /** อัปโหลดเอกสาร PDF เท่านั้น (พร้อมตรวจสอบนามสกุลและขนาดไม่เกิน 10MB) */
    private function uploadPdfDocument(string $field): array
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['', null];
        }
        if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return ['', 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์ PDF (กรุณาตรวจสอบขนาดไฟล์ไม่เกิน 10MB)'];
        }

        $file = $_FILES[$field];
        $origName = $file['name'] ?? '';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            return ['', 'รองรับเฉพาะไฟล์เอกสารรูปแบบ PDF (.pdf) เท่านั้น'];
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            return ['', 'ขนาดไฟล์ PDF ต้องไม่เกิน 10MB'];
        }

        $dir = BASE_PATH . '/uploads/';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $name = time() . '_' . $field . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $relPath = 'uploads/' . $name;
        if (@move_uploaded_file($file['tmp_name'], $dir . $name)) {
            return [$relPath, null];
        }
        return ['', 'ไม่สามารถบันทึกไฟล์เอกสาร PDF ได้ โปรดลองอีกครั้ง'];
    }
}
