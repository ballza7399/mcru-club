<?php
/**
 * @var int $totalClubs
 * @var int $pendingRequests
 * @var int $totalMembers
 * @var int $totalUsers
 * @var int $totalAnnouncements
 * @var int $totalEvents
 * @var array $advisorClubs
 * @var array|null $presidentClub
 * @var string $currentAcademicYear
 * @var string $role
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-chart-pie me-2" style="color: var(--accent-gold) !important;"></i>แผงควบคุมระบบจัดการชมรม (ปีการศึกษา <?= e($currentAcademicYear) ?>)
        </h4>
        <p class="text-muted small m-0 mt-1">ยินดีต้อนรับ <?= e($_SESSION['name'] ?? '') ?> &bull; เลือกเมนูทางลัดด้านล่างเพื่อเริ่มทำงานได้ทันที</p>
    </div>
    <?php if (in_array($role, ['admin', 'staff'], true)): ?>
        <a href="<?= url('backoffice/academic-years') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="fa-solid fa-calendar-week me-1"></i> ปีการศึกษาปัจจุบัน: <strong><?= e($currentAcademicYear) ?></strong>
        </a>
    <?php endif; ?>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card-custom p-3 border-0 h-100 d-flex align-items-center justify-content-between shadow-sm" style="background-color: var(--info-bg); color: var(--info-ink) !important;">
            <div>
                <h6 class="small fw-bold mb-1" style="color: var(--info-ink); opacity: 0.85;">
                    <?= $role === 'advisor' ? 'ชมรมที่ปรึกษา' : ($role === 'president' ? 'ชมรมของคุณ' : 'ชมรมที่อนุมัติ (ปี ' . e($currentAcademicYear) . ')') ?>
                </h6>
                <h3 class="fw-bold m-0" style="color: var(--info-ink);"><?= (int)$totalClubs ?></h3>
            </div>
            <div class="fs-1" style="color: var(--info-ink); opacity: 0.35;"><i class="fa-solid fa-layer-group"></i></div>
        </div>
    </div>

    <?php if (in_array($role, ['admin', 'staff', 'advisor'], true)): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card-custom p-3 border-0 h-100 d-flex align-items-center justify-content-between shadow-sm" style="background-color: var(--warning-bg); color: var(--warning-ink) !important;">
            <div>
                <h6 class="small fw-bold mb-1" style="color: var(--warning-ink); opacity: 0.85;">
                    <?= $role === 'advisor' ? 'เอกสารรออาจารย์ตรวจ' : 'คำขอรอกองพัฒฯ อนุมัติ' ?>
                </h6>
                <h3 class="fw-bold m-0" style="color: var(--warning-ink);"><?= (int)$pendingRequests ?></h3>
            </div>
            <div class="fs-1" style="color: var(--warning-ink); opacity: 0.35;"><i class="fa-solid fa-file-signature"></i></div>
        </div>
    </div>
    <?php endif; ?>

    <div class="col-sm-6 col-lg-3">
        <div class="card-custom p-3 border-0 h-100 d-flex align-items-center justify-content-between shadow-sm" style="background-color: var(--success-bg); color: var(--success-ink) !important;">
            <div>
                <h6 class="small fw-bold mb-1" style="color: var(--success-ink); opacity: 0.85;">สมาชิกชมรม (ปี <?= e($currentAcademicYear) ?>)</h6>
                <h3 class="fw-bold m-0" style="color: var(--success-ink);"><?= (int)$totalMembers ?></h3>
            </div>
            <div class="fs-1" style="color: var(--success-ink); opacity: 0.35;"><i class="fa-solid fa-users"></i></div>
        </div>
    </div>

    <?php if (in_array($role, ['admin', 'staff'], true)): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card-custom p-3 border-0 h-100 d-flex align-items-center justify-content-between shadow-sm" style="background-color: var(--danger-bg); color: var(--danger-ink) !important;">
            <div>
                <h6 class="small fw-bold mb-1" style="color: var(--danger-ink); opacity: 0.85;">ผู้สมัครสมาชิกในระบบ</h6>
                <h3 class="fw-bold m-0" style="color: var(--danger-ink);"><?= (int)$totalUsers ?></h3>
            </div>
            <div class="fs-1" style="color: var(--danger-ink); opacity: 0.35;"><i class="fa-solid fa-user-check"></i></div>
        </div>
    </div>
    <?php else: ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card-custom p-3 border-0 h-100 d-flex align-items-center justify-content-between shadow-sm" style="background-color: var(--danger-bg); color: var(--danger-ink) !important;">
            <div>
                <h6 class="small fw-bold mb-1" style="color: var(--danger-ink); opacity: 0.85;">ข่าวสาร / กิจกรรม</h6>
                <h3 class="fw-bold m-0" style="color: var(--danger-ink);"><?= (int)$totalAnnouncements ?> / <?= (int)$totalEvents ?></h3>
            </div>
            <div class="fs-1" style="color: var(--danger-ink); opacity: 0.35;"><i class="fa-solid fa-bullhorn"></i></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- เมนูทางลัดใช้งานง่ายตามบทบาท -->
<div class="card-custom p-4 mb-4">
    <h5 class="fw-bold text-primary-custom mb-3 pb-2 border-bottom">
        <i class="fa-solid fa-bolt text-warning me-2"></i>เมนูทางลัด (เข้าใช้งานด่วน)
    </h5>
    <div class="row g-3">
        <?php if (in_array($role, ['admin', 'staff'], true)): ?>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs/requests') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-file-signature me-2 text-warning"></i>ตรวจคำขอจัดตั้ง & ต่ออายุ</div>
                    <small class="text-muted">อนุมัติ / ส่งกลับแก้ไขเอกสาร PDF พร้อมบันทึกวัน-เวลา</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/users') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-users-gear me-2 text-primary"></i>รายชื่อสมาชิก & เพิ่มเจ้าหน้าที่</div>
                    <small class="text-muted">ดูผู้สมัครทั้งหมด (รวมยังไม่ล็อกอิน) ปริ้นรายชื่อ & เพิ่มผู้ใช้</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/archive') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-box-archive me-2 text-success"></i>ข้อมูลย้อนหลังรายปีการศึกษา</div>
                    <small class="text-muted">ดูรายชื่อชมรมและพิมพ์รายชื่อสมาชิกส่งคะแนนกิจกรรม</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs') ?>" class="btn btn-outline-secondary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-layer-group me-2"></i>จัดการชมรม & เพิ่มชมรมด้วยมือ</div>
                    <small class="text-muted">เพิ่ม ลบ แก้ไขชมรม และดูวันเวลาที่อนุมัติ</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs/members') ?>" class="btn btn-outline-secondary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-users me-2"></i>จัดการรายชื่อนักศึกษาในชมรม</div>
                    <small class="text-muted">เพิ่มชื่อด้วยมือ แก้ไข ลบ และพิมพ์รายชื่อ A4</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/documents') ?>" class="btn btn-outline-secondary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-file-pdf me-2 text-danger"></i>อัปโหลดแบบฟอร์มจัดตั้ง/ต่ออายุ</div>
                    <small class="text-muted">จัดการไฟล์แบบฟอร์มให้นักศึกษาและประธานดาวน์โหลด</small>
                </a>
            </div>
        <?php elseif ($role === 'advisor'): ?>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs/requests') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-file-signature me-2 text-warning"></i>ตรวจเอกสารจัดตั้ง / ต่ออายุ</div>
                    <small class="text-muted">ตรวจสอบเอกสาร PDF ก่อนส่งต่อให้เจ้าหน้าที่กองพัฒฯ</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs/advisors') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-chalkboard-user me-2 text-info"></i>เพิ่มอาจารย์ที่ปรึกษาท่านอื่น</div>
                    <small class="text-muted">จัดการและเพิ่มอาจารย์ที่ปรึกษาร่วมในชมรมของคุณ</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('backoffice/clubs/members') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-users me-2 text-success"></i>จัดการรายชื่อสมาชิกชมรม</div>
                    <small class="text-muted">เพิ่ม ลบ แก้ไขรายชื่อนักศึกษา และพิมพ์รายชื่อ</small>
                </a>
            </div>
        <?php else: // president ?>
            <div class="col-md-4">
                <a href="<?= url('cluboffice/renewal') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-rotate me-2 text-warning"></i>ยื่นคำขอต่ออายุชมรม</div>
                    <small class="text-muted">แนบไฟล์ PDF ส่งผ่านอาจารย์ที่ปรึกษาและกองพัฒฯ</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('cluboffice/members') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-users me-2 text-success"></i>จัดการรายชื่อสมาชิกชมรม</div>
                    <small class="text-muted">เพิ่มชื่อด้วยมือ แก้ไข ลบ และพิมพ์รายชื่อ A4</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= url('cluboffice') ?>" class="btn btn-outline-primary w-100 p-3 text-start rounded-4 h-100">
                    <div class="fw-bold mb-1"><i class="fa-solid fa-house-laptop me-2 text-primary"></i>เข้าสู่ระบบจัดการชมรม</div>
                    <small class="text-muted">แก้ไขข้อมูลชมรม QR ไลน์ ข่าวสาร กิจกรรม และภาพถ่าย</small>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
