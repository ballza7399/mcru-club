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
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Role;
use App\Models\Notification;

class ClubOfficeController extends Controller
{
    protected int $clubId;
    protected array $club;
    protected array $accessibleClubs = [];

    public function __construct()
    {
        $this->requireAuth();

        $role = $_SESSION['role'] ?? '';
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $db = \App\Core\Database::instance();

        if ($role === 'president') {
            $stmt = $db->prepare('SELECT * FROM clubs WHERE president_id = ? AND status = "approved" ORDER BY id DESC');
            $stmt->execute([$userId]);
            $clubs = $stmt->fetchAll();
            if (empty($clubs)) {
                throw new \Exception('คุณไม่ได้รับอนุญาตให้เข้าถึงระบบนี้ หรือยังไม่มีชมรมที่ได้รับอนุมัติ', 403);
            }
            $this->accessibleClubs = $clubs;
            $reqClubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : (int)$clubs[0]['id'];
            $found = null;
            foreach ($clubs as $c) {
                if ((int)$c['id'] === $reqClubId) {
                    $found = $c;
                    break;
                }
            }
            $club = $found ?: $clubs[0];
            $this->clubId = (int)$club['id'];
            $this->club = $club;
        } elseif ($role === 'advisor') {
            $clubs = (new ClubAdvisor)->getClubsForAdvisor($userId);
            if (empty($clubs)) {
                throw new \Exception('คุณยังไม่ได้รับมอบหมายให้เป็นอาจารย์ที่ปรึกษาชมรมใด ๆ ในระบบ', 403);
            }
            $this->accessibleClubs = $clubs;
            $reqClubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : (int)$clubs[0]['id'];
            $found = null;
            foreach ($clubs as $c) {
                if ((int)$c['id'] === $reqClubId) {
                    $found = $c;
                    break;
                }
            }
            $club = $found ?: $clubs[0];
            $this->clubId = (int)$club['id'];
            $this->club = $club;
        } elseif ($role === 'admin' || $role === 'staff') {
            $this->accessibleClubs = $db->query('SELECT * FROM clubs ORDER BY status = "approved" DESC, id DESC')->fetchAll();
            $clubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;
            if ($clubId === 0) {
                $club = $this->accessibleClubs[0] ?? null;
                if ($club) {
                    $clubId = (int)$club['id'];
                }
            } else {
                $stmt = $db->prepare('SELECT * FROM clubs WHERE id = ?');
                $stmt->execute([$clubId]);
                $club = $stmt->fetch() ?: null;
            }

            if (!$club) {
                throw new \Exception('ไม่พบข้อมูลชมรมที่ระบุ', 404);
            }

            $this->clubId = $clubId;
            $this->club = $club;
        } else {
            $this->redirect('/');
        }
    }

    protected function view(string $template, array $data = [], string $layout = 'cluboffice'): void
    {
        $data['club'] = $this->club;
        $data['accessibleClubs'] = $this->accessibleClubs;
        parent::view($template, $data, $layout);
    }

    public function dashboard(): void
    {
        $db = \App\Core\Database::instance();
        $currentYear = getCurrentAcademicYear();

        $stmtMembers = $db->prepare('SELECT COUNT(*) FROM club_members WHERE club_id = ? AND academic_year = ?');
        $stmtMembers->execute([$this->clubId, $currentYear]);
        $totalMembers = (int)$stmtMembers->fetchColumn();

        $stmtFaculties = $db->prepare('
            SELECT COUNT(DISTINCT u.faculty)
            FROM club_members cm
            JOIN users u ON cm.user_id = u.id
            WHERE cm.club_id = ? AND cm.academic_year = ? AND u.faculty IS NOT NULL AND u.faculty != ""
        ');
        $stmtFaculties->execute([$this->clubId, $currentYear]);
        $uniqueFaculties = (int)$stmtFaculties->fetchColumn();

        $stmtEvents = $db->prepare('SELECT COUNT(*) FROM events WHERE club_id = ?');
        $stmtEvents->execute([$this->clubId]);
        $totalEvents = (int)$stmtEvents->fetchColumn();

        $stmtNews = $db->prepare('SELECT COUNT(*) FROM announcements WHERE club_id = ?');
        $stmtNews->execute([$this->clubId]);
        $totalNews = (int)$stmtNews->fetchColumn();

        $advisors = (new ClubAdvisor)->getAdvisorsForClub($this->clubId, $currentYear);
        $latestRenewal = (new ClubRequest)->findLatestRenewalForClub($this->clubId, $currentYear);

        $this->view('cluboffice/dashboard', [
            'totalMembers'        => $totalMembers,
            'uniqueFaculties'     => $uniqueFaculties,
            'totalEvents'         => $totalEvents,
            'totalNews'           => $totalNews,
            'advisors'            => $advisors,
            'latestRenewal'       => $latestRenewal,
            'currentAcademicYear' => $currentYear,
            'pageTitle'           => 'แผงควบคุมชมรม'
        ]);
    }

    /** ระบบยื่นคำขอต่ออายุชมรมประจำปีการศึกษา (แนบ PDF + ผ่านอาจารย์ที่ปรึกษา -> เจ้าหน้าที่กองพัฒฯ) */
    public function renewal(): void
    {
        $years = getAllAcademicYears();
        $currentYear = getCurrentAcademicYear();
        $targetYear = trim($_GET['academic_year'] ?? $currentYear);

        $reqModel = new ClubRequest;
        $existingRenewal = $reqModel->findLatestRenewalForClub($this->clubId, $targetYear);
        $renewalHistory = $reqModel->listByClub($this->clubId);

        $advisorModel = new ClubAdvisor;
        $clubAdvisors = $advisorModel->getAdvisorsForClub($this->clubId);
        $allAdvisors = $advisorModel->listAllAdvisorUsers();
        $templates = (new DocumentTemplate)->listActive('renewal');

        $isEdit = isset($_GET['edit']) && $existingRenewal && $existingRenewal['status'] === 'correcting';

        $this->view('cluboffice/renewal', [
            'years'           => $years,
            'targetYear'      => $targetYear,
            'currentYear'     => $currentYear,
            'existingRenewal' => $existingRenewal,
            'renewalHistory'  => $renewalHistory,
            'clubAdvisors'    => $clubAdvisors,
            'allAdvisors'     => $allAdvisors,
            'templates'       => $templates,
            'isEdit'          => $isEdit,
            'pageTitle'       => 'ยื่นคำขอต่ออายุชมรม'
        ]);
    }

    /** บันทึกการยื่นคำขอต่ออายุชมรม (PDF เท่านั้น -> ส่งอาจารย์ที่ปรึกษาก่อน) */
    public function renewalSubmit(): void
    {
        $targetYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());
        $clubName = trim($_POST['club_name'] ?? $this->club['club_name']);
        $description = trim($_POST['description'] ?? $this->club['description']);
        $maxMembers = max(5, min(500, (int)($_POST['max_members'] ?? $this->club['max_members'])));
        $advisorId = (int)($_POST['advisor_id'] ?? 0);
        $clubIdQuery = '?club_id=' . $this->clubId . '&academic_year=' . urlencode($targetYear);

        if ($advisorId <= 0) {
            $this->flash('ผิดพลาด: กรุณาเลือกอาจารย์ที่ปรึกษาชมรมเพื่อตรวจสอบเอกสารก่อนส่งต่อกองพัฒฯ');
            $this->redirect('/cluboffice/renewal' . $clubIdQuery);
            return;
        }

        $advUser = (new User)->findById($advisorId);
        $advisorName = $advUser ? $advUser['name'] : '';

        $reqModel = new ClubRequest;
        $existingRenewal = $reqModel->findLatestRenewalForClub($this->clubId, $targetYear);

        // อัปโหลดเอกสาร PDF เท่านั้น
        [$docPath, $pdfErr] = $this->uploadPdfDocument('renewal_document');
        if ($pdfErr !== null) {
            $this->flash('ผิดพลาด: ' . $pdfErr);
            $this->redirect('/cluboffice/renewal' . $clubIdQuery . ($existingRenewal ? '&edit=1' : ''));
            return;
        }
        if ($docPath === '' && $existingRenewal) {
            $docPath = $existingRenewal['document_pdf'] ?? '';
        }
        if ($docPath === '') {
            $this->flash('ผิดพลาด: กรุณาแนบไฟล์เอกสารขอต่ออายุชมรมในรูปแบบ PDF (.pdf)');
            $this->redirect('/cluboffice/renewal' . $clubIdQuery);
            return;
        }

        $logoPath = $this->uploadFile('logo');
        if ($logoPath === '') {
            $logoPath = $existingRenewal['club_logo'] ?? ($this->club['club_logo'] ?? '');
        }
        $qrPath = $this->uploadFile('qr_code');
        if ($qrPath === '') {
            $qrPath = $existingRenewal['qr_code'] ?? ($this->club['qr_code'] ?? '');
        }

        $payload = [
            'club_id'       => $this->clubId,
            'request_type'  => 'renewal',
            'academic_year' => $targetYear,
            'submitted_by'  => (int)$_SESSION['user_id'],
            'club_name'     => $clubName,
            'description'   => $description,
            'objectives'    => $this->club['objectives'] ?? null,
            'max_members'   => $maxMembers,
            'club_logo'     => $logoPath,
            'qr_code'       => $qrPath,
            'document_pdf'  => $docPath,
            'advisor_id'    => $advisorId,
            'advisor_name'  => $advisorName,
            'status'        => 'pending_advisor',
        ];

        if ($existingRenewal && $existingRenewal['status'] === 'correcting') {
            $reqModel->updateSubmission((int)$existingRenewal['id'], $payload);
            $msg = 'ส่งเอกสารขอต่ออายุชมรมฉบับแก้ไขให้อาจารย์ที่ปรึกษาตรวจสอบอีกครั้งเรียบร้อยแล้ว';
        } else {
            $reqModel->create($payload);
            $msg = 'ยื่นคำขอต่ออายุชมรมประจำปีการศึกษา ' . $targetYear . ' เรียบร้อยแล้ว รออาจารย์ที่ปรึกษาตรวจสอบเป็นขั้นตอนแรก';
        }

        (new Notification)->createNotification(
            $advisorId,
            'มีคำขอต่ออายุชมรมรอตรวจสอบ',
            'ชมรม "' . $clubName . '" ได้ยื่นคำขอต่ออายุประจำปีการศึกษา ' . $targetYear . ' โปรดตรวจสอบเอกสาร PDF และส่งต่อให้เจ้าหน้าที่กองพัฒฯ'
        );

        $this->flash($msg);
        $this->redirect('/cluboffice/renewal' . $clubIdQuery);
    }

    /** จัดการอาจารย์ที่ปรึกษาในระดับชมรม (อาจารย์ที่ปรึกษาสามารถเพิ่มอาจารย์ที่ปรึกษาท่านอื่นได้) */
    public function advisors(): void
    {
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $advisorModel = new ClubAdvisor;
        $clubAdvisors = $advisorModel->getAdvisorsForClub($this->clubId, $selectedYear);
        $allAdvisors = $advisorModel->listAllAdvisorUsers();
        $existingIds = array_map(fn($a) => (int)$a['user_id'], $clubAdvisors);
        $availableAdvisors = array_values(array_filter($allAdvisors, fn($u) => !in_array((int)$u['id'], $existingIds, true)));

        $canManageAdvisors = in_array($_SESSION['role'] ?? '', ['admin', 'staff', 'advisor'], true);

        $this->view('cluboffice/advisors', [
            'clubAdvisors'      => $clubAdvisors,
            'availableAdvisors' => $availableAdvisors,
            'academicYears'     => getAllAcademicYears(),
            'selectedYear'      => $selectedYear,
            'canManageAdvisors' => $canManageAdvisors,
            'pageTitle'         => 'อาจารย์ที่ปรึกษาชมรม'
        ]);
    }

    public function submitVerification(): void
    {
        $clubModel = new Club;
        $clubModel->update($this->clubId, [
            'member_verification_status'  => 'pending',
            'member_verification_comment' => null
        ]);

        $this->flash('ส่งรายชื่อสมาชิกให้เจ้าหน้าที่ตรวจสอบเรียบร้อยแล้ว โปรดรอการพิจารณา');
        $this->redirect('/cluboffice?club_id=' . $this->clubId);
    }

    public function info(): void
    {
        $this->view('cluboffice/info', [
            'pageTitle' => 'แก้ไขข้อมูลชมรม'
        ]);
    }

    public function updateInfo(): void
    {
        $fields = [
            'description' => $_POST['description'] ?? '',
            'max_members' => max(5, (int)($_POST['max_members'] ?? 50)),
        ];

        if (in_array($_SESSION['role'], ['admin', 'staff'], true)) {
            $fields['club_name'] = $_POST['club_name'] ?? '';
        }

        $logo = $this->uploadFile('logo');
        $qr = $this->uploadFile('qr_code');
        if ($logo !== '') $fields['club_logo'] = $logo;
        if ($qr !== '') $fields['qr_code'] = $qr;

        (new Club)->update($this->clubId, $fields);

        $db = \App\Core\Database::instance();
        $stmt = $db->prepare('SELECT * FROM clubs WHERE id = ?');
        $stmt->execute([$this->clubId]);
        $this->club = $stmt->fetch();

        $this->flash('บันทึกการแก้ไขข้อมูลชมรมสำเร็จแล้ว');
        $this->redirect('/cluboffice/info?club_id=' . $this->clubId);
    }

    /** จัดการสมาชิกชมรม (ประธาน/อาจารย์/เจ้าหน้าที่: เพิ่มด้วยมือ, แก้ไข, ลบ, แต่งตั้งตำแหน่ง, ปริ้น, CSV, แยกปีการศึกษา) */
    public function members(): void
    {
        $roleModel = new Role;
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());

        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $totalMembers = $roleModel->countClubMembers($this->clubId, $selectedYear);
        $totalPages = (int)ceil($totalMembers / $limit);

        $members = $roleModel->getClubMembersPaginated($this->clubId, $limit, $offset, $selectedYear);
        $roles = $roleModel->listClubRoles($this->clubId);
        $majorsData = (new \App\Models\Faculty)->allWithMajors();

        $this->view('cluboffice/members', [
            'members'       => $members,
            'roles'         => $roles,
            'academicYears' => getAllAcademicYears(),
            'selectedYear'  => $selectedYear,
            'majorsData'    => $majorsData,
            'totalMembers'  => $totalMembers,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'pageTitle'     => 'จัดการสมาชิกชมรม'
        ]);
    }

    public function assignRole(): void
    {
        $userId = (int)($_POST['user_id'] ?? 0);
        $roleId = !empty($_POST['role_id']) ? (int)$_POST['role_id'] : null;
        $selectedYear = trim($_POST['academic_year'] ?? getCurrentAcademicYear());

        (new Role)->assignMemberRole($this->clubId, $userId, $roleId, $selectedYear);

        $this->flash('อัปเดตตำแหน่งสมาชิกสำเร็จแล้ว');
        $this->redirect('/cluboffice/members?club_id=' . $this->clubId . '&academic_year=' . urlencode($selectedYear));
    }

    public function removeMember(string $userId): void
    {
        $uId = (int)$userId;
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        (new Role)->removeClubMember($this->clubId, $uId, $selectedYear);

        $this->flash('ลบรายชื่อสมาชิกออกจากชมรมเรียบร้อยแล้ว');
        $this->redirect('/cluboffice/members?club_id=' . $this->clubId . '&academic_year=' . urlencode($selectedYear));
    }

    /** ประวัติการสมัครเข้าชมรมของชมรมนี้ (แสดงวัน/เดือน/ปี และเวลาที่สมัคร) */
    public function applications(): void
    {
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
        $offset = ($currentPage - 1) * $limit;

        $db = \App\Core\Database::instance();
        $stmtCount = $db->prepare('SELECT COUNT(*) FROM applications WHERE club_id = ? AND academic_year = ?');
        $stmtCount->execute([$this->clubId, $selectedYear]);
        $totalApps = (int)$stmtCount->fetchColumn();
        $totalPages = (int)ceil($totalApps / $limit);

        $stmtApps = $db->prepare(
            'SELECT a.id, a.status, a.applied_at, a.academic_year,
                    u.name, u.student_id, u.email, u.phone, u.faculty, u.major
             FROM applications a
             JOIN users u ON a.user_id = u.id
             WHERE a.club_id = ? AND a.academic_year = ?
             ORDER BY a.applied_at DESC, a.id DESC LIMIT ? OFFSET ?'
        );
        $stmtApps->bindValue(1, $this->clubId, \PDO::PARAM_INT);
        $stmtApps->bindValue(2, $selectedYear);
        $stmtApps->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmtApps->bindValue(4, $offset, \PDO::PARAM_INT);
        $stmtApps->execute();
        $apps = $stmtApps->fetchAll();

        $this->view('cluboffice/applications', [
            'apps'          => $apps,
            'academicYears' => getAllAcademicYears(),
            'selectedYear'  => $selectedYear,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'pageTitle'     => 'ประวัติการสมัครเข้าชมรม'
        ]);
    }

    public function approveApplication(string $id): void
    {
        $appId = (int)$id;
        $appModel = new Application;
        if ($appModel->clubIdOf($appId) === $this->clubId) {
            $appModel->updateStatus($appId, 'approved');
            $this->flash('อนุมัติการรับสมัครเข้าชมรมเรียบร้อยแล้ว');
        }
        $this->redirect('/cluboffice/applications?club_id=' . $this->clubId);
    }

    public function rejectApplication(string $id): void
    {
        $appId = (int)$id;
        $appModel = new Application;
        if ($appModel->clubIdOf($appId) === $this->clubId) {
            $appModel->updateStatus($appId, 'rejected');
            $this->flash('ปฏิเสธคำสมัครเข้าชมรมเรียบร้อยแล้ว');
        }
        $this->redirect('/cluboffice/applications?club_id=' . $this->clubId);
    }

    public function announcements(): void
    {
        $annModel = new Announcement;
        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 10;
        $offset = ($currentPage - 1) * $limit;

        $totalNews = $annModel->countForClub($this->clubId);
        $totalPages = (int)ceil($totalNews / $limit);
        $announcements = $annModel->forClubPaginated($this->clubId, $limit, $offset);

        $this->view('cluboffice/announcements', [
            'announcements' => $announcements,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'limit'         => $limit,
            'pageTitle'     => 'จัดการข่าวประชาสัมพันธ์'
        ]);
    }

    public function storeAnnouncement(): void
    {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($title === '') {
            $this->flash('กรุณากรอกหัวข้อข่าว');
            $this->redirect('/cluboffice/announcements?club_id=' . $this->clubId);
            return;
        }

        $thumbnail = '';
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['thumbnail']['error'] !== UPLOAD_ERR_OK) {
                $this->flash('เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ');
                $this->redirect('/cluboffice/announcements?club_id=' . $this->clubId);
                return;
            }
            $thumbnail = Image::uploadResized($_FILES['thumbnail'], 'news');
        }

        (new Announcement)->create([
            'title'     => $title,
            'content'   => $content,
            'thumbnail' => $thumbnail ?: null,
            'club_id'   => $this->clubId,
            'author_id' => $_SESSION['user_id']
        ]);

        $this->flash('เพิ่มข่าวประชาสัมพันธ์ชมรมสำเร็จแล้ว');
        $this->redirect('/cluboffice/announcements?club_id=' . $this->clubId);
    }

    public function updateAnnouncement(): void
    {
        $id = (int)$_POST['id'];
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        $annModel = new Announcement;
        $news = $annModel->find($id);
        if (!$news || (int)$news['club_id'] !== $this->clubId) {
            throw new \Exception('คุณไม่มีสิทธิ์แก้ไขข่าวสารนี้', 403);
        }

        $thumbnail = null;
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $thumbnail = Image::uploadResized($_FILES['thumbnail'], 'news');
        }

        $annModel->update($id, [
            'title'     => $title,
            'content'   => $content,
            'thumbnail' => $thumbnail
        ]);

        $this->flash('แก้ไขข้อมูลข่าวประชาสัมพันธ์สำเร็จแล้ว');
        $this->redirect('/cluboffice/announcements?club_id=' . $this->clubId);
    }

    public function deleteAnnouncement(string $id): void
    {
        $annId = (int)$id;
        $annModel = new Announcement;
        $news = $annModel->find($annId);
        if ($news && (int)$news['club_id'] === $this->clubId) {
            $annModel->delete($annId);
            $this->flash('ลบข่าวประชาสัมพันธ์เรียบร้อยแล้ว');
        }
        $this->redirect('/cluboffice/announcements?club_id=' . $this->clubId);
    }

    public function events(): void
    {
        $eventModel = new Event;
        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 10;
        $offset = ($currentPage - 1) * $limit;

        $totalEvents = $eventModel->countForClub($this->clubId);
        $totalPages = (int)ceil($totalEvents / $limit);
        $events = $eventModel->forClubPaginated($this->clubId, $limit, $offset);

        $this->view('cluboffice/events', [
            'events'      => $events,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'limit'       => $limit,
            'pageTitle'   => 'จัดการปฏิทินกิจกรรม'
        ]);
    }

    public function storeEvent(): void
    {
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['event_date'] ?? '';
        if ($title === '' || $date === '') {
            $this->flash('กรุณากรอกหัวข้อและวันที่จัดกิจกรรม');
            $this->redirect('/cluboffice/events?club_id=' . $this->clubId);
            return;
        }

        (new Event)->create([
            'club_id'     => $this->clubId,
            'title'       => $title,
            'description' => $_POST['description'] ?? null,
            'event_date'  => $date,
            'start_time'  => !empty($_POST['start_time']) ? $_POST['start_time'] : null,
            'end_time'    => !empty($_POST['end_time']) ? $_POST['end_time'] : null,
            'location'    => $_POST['location'] ?? null,
        ]);

        $this->flash('เพิ่มกิจกรรมชมรมเข้าปฏิทินสำเร็จแล้ว');
        $this->redirect('/cluboffice/events?club_id=' . $this->clubId);
    }

    public function updateEvent(): void
    {
        $id = (int)$_POST['id'];
        $eventModel = new Event;
        $ev = $eventModel->find($id);
        if (!$ev || (int)$ev['club_id'] !== $this->clubId) {
            throw new \Exception('คุณไม่มีสิทธิ์แก้ไขกิจกรรมนี้', 403);
        }

        $eventModel->update($id, [
            'title'       => $_POST['title'],
            'description' => $_POST['description'] ?? null,
            'event_date'  => $_POST['event_date'],
            'start_time'  => !empty($_POST['start_time']) ? $_POST['start_time'] : null,
            'end_time'    => !empty($_POST['end_time']) ? $_POST['end_time'] : null,
            'location'    => $_POST['location'] ?? null,
        ]);

        $this->flash('แก้ไขข้อมูลปฏิทินกิจกรรมสำเร็จแล้ว');
        $this->redirect('/cluboffice/events?club_id=' . $this->clubId);
    }

    public function deleteEvent(string $id): void
    {
        $evId = (int)$id;
        $eventModel = new Event;
        $ev = $eventModel->find($evId);
        if ($ev && (int)$ev['club_id'] === $this->clubId) {
            $eventModel->delete($evId);
            $this->flash('ลบกิจกรรมออกจากปฏิทินเรียบร้อยแล้ว');
        }
        $this->redirect('/cluboffice/events?club_id=' . $this->clubId);
    }

    public function gallery(): void
    {
        $galModel = new Gallery;
        $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(12, min(96, (int)$_GET['limit'])) : 12;
        $offset = ($currentPage - 1) * $limit;

        $totalImages = $galModel->countForClub($this->clubId);
        $totalPages = (int)ceil($totalImages / $limit);
        $images = $galModel->forClubPaginated($this->clubId, $limit, $offset);

        $this->view('cluboffice/gallery', [
            'images'      => $images,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'limit'       => $limit,
            'pageTitle'   => 'คลังแกลเลอรีรูปภาพ'
        ]);
    }

    public function storeGallery(): void
    {
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || !isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $this->flash('กรุณากรอกคำอธิบายและเลือกภาพให้ถูกต้อง');
            $this->redirect('/cluboffice/gallery?club_id=' . $this->clubId);
            return;
        }

        $imagePath = Image::uploadResized($_FILES['image'], 'gallery');
        if (!$imagePath) {
            $this->flash('เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ');
            $this->redirect('/cluboffice/gallery?club_id=' . $this->clubId);
            return;
        }

        (new Gallery)->create([
            'club_id'    => $this->clubId,
            'title'      => $title,
            'image_path' => $imagePath
        ]);

        $this->flash('อัปโหลดภาพกิจกรรมชมรมสำเร็จแล้ว');
        $this->redirect('/cluboffice/gallery?club_id=' . $this->clubId);
    }

    public function deleteGallery(string $id): void
    {
        $galId = (int)$id;
        $galModel = new Gallery;
        $img = $galModel->find($galId);
        if ($img && (int)$img['club_id'] === $this->clubId) {
            $galModel->delete($galId);
            $this->flash('ลบรูปภาพกิจกรรมสำเร็จแล้ว');
        }
        $this->redirect('/cluboffice/gallery?club_id=' . $this->clubId);
    }

    /** ส่งออกรายชื่อผู้สมัครเข้าชมรมนี้เป็น CSV พร้อมวันเวลาที่สมัคร */
    public function exportApplications(): void
    {
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $apps = (new Application)->listForExport($_SESSION['role'], (int)$_SESSION['user_id'], $this->clubId, $selectedYear);

        $filename = 'applicants_' . $selectedYear . '_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, ['ลำดับ', 'ปีการศึกษา', 'วัน/เดือน/ปี และเวลาที่สมัคร', 'รหัสนักศึกษา', 'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา', 'อีเมล', 'เบอร์โทรศัพท์', 'ชมรม', 'สถานะ'], ',', '"', '\\');

        $statusMap = ['pending' => 'รอพิจารณา', 'approved' => 'เป็นสมาชิกแล้ว', 'rejected' => 'ยกเลิก/ปฏิเสธ'];
        $i = 1;
        foreach ($apps as $row) {
            fputcsv($output, [
                $i++,
                $row['academic_year'] ?? $selectedYear,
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

    /** ส่งออกรายชื่อสมาชิกชมรมนี้เป็น CSV (สำหรับนำไปใส่คะแนนกิจกรรมนักศึกษา) */
    public function exportMembers(): void
    {
        $selectedYear = trim($_GET['academic_year'] ?? getCurrentAcademicYear());
        $members = (new Role)->getClubMembers($this->clubId, $selectedYear);

        $filename = 'members_' . $selectedYear . '_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($output, ['ลำดับ', 'ปีการศึกษา', 'รหัสนักศึกษา', 'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา', 'เบอร์โทรศัพท์', 'ตำแหน่งชมรม', 'วัน/เดือน/ปี และเวลาที่สมัคร'], ',', '"', '\\');

        $i = 1;
        foreach ($members as $row) {
            fputcsv($output, [
                $i++,
                $selectedYear,
                $row['student_id'],
                $row['name'],
                $row['faculty'],
                $row['major'],
                $row['phone'],
                $row['role_name'] ?: 'สมาชิกทั่วไป',
                formatThaiDateTime($row['joined_at'] ?? null, true),
            ], ',', '"', '\\');
        }
        fclose($output);
        exit;
    }

    public function bulkApproveApplications(): void
    {
        $appIds = $_POST['app_ids'] ?? [];
        if (!is_array($appIds) || empty($appIds)) {
            $this->flash('กรุณาเลือกผู้สมัครที่ต้องการอนุมัติอย่างน้อย 1 รายการ');
            $this->redirect('/cluboffice/applications?club_id=' . $this->clubId);
            return;
        }
        $count = (new Application)->bulkApprove($appIds, $this->clubId);
        $this->flash("อนุมัติการสมัครเข้าชมรมจำนวน {$count} รายการ เรียบร้อยแล้ว");
        $this->redirect('/cluboffice/applications?club_id=' . $this->clubId);
    }

    private function uploadFile(string $field): string
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return '';
        }
        return Image::uploadResized($_FILES[$field], $field);
    }

    private function uploadPdfDocument(string $field): array
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return ['', null];
        }
        if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return ['', 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์ PDF'];
        }
        $file = $_FILES[$field];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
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
        return ['', 'ไม่สามารถบันทึกไฟล์ PDF ได้'];
    }
}
