<?php
/**
 * @var int $totalMembers
 * @var int $uniqueFaculties
 * @var int $totalEvents
 * @var int $totalNews
 * @var array $advisors
 * @var array|null $latestRenewal
 * @var string $currentAcademicYear
 * @var array $club
 */
$clubIdQuery = '?club_id=' . (int)$club['id'];
?>
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card-custom p-4 border shadow-sm text-center">
            <div class="fs-1 text-primary-custom mb-2"><i class="fa-solid fa-users"></i></div>
            <h5 class="text-muted small">สมาชิก (ปี <?= e($currentAcademicYear) ?>)</h5>
            <h2 class="fw-bold text-dark m-0"><?= (int)$totalMembers ?> / <?= (int)$club['max_members'] ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom p-4 border shadow-sm text-center">
            <div class="fs-1 text-warning mb-2"><i class="fa-solid fa-building-columns"></i></div>
            <h5 class="text-muted small">จำนวนคณะของสมาชิก</h5>
            <h2 class="fw-bold text-dark m-0"><?= (int)$uniqueFaculties ?> คณะ</h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom p-4 border shadow-sm text-center">
            <div class="fs-1 text-success mb-2"><i class="fa-solid fa-calendar-days"></i></div>
            <h5 class="text-muted small">กิจกรรมของชมรม</h5>
            <h2 class="fw-bold text-dark m-0"><?= (int)$totalEvents ?> กิจกรรม</h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom p-4 border shadow-sm text-center">
            <div class="fs-1 text-info mb-2"><i class="fa-solid fa-bullhorn"></i></div>
            <h5 class="text-muted small">ข่าวสารประชาสัมพันธ์</h5>
            <h2 class="fw-bold text-dark m-0"><?= (int)$totalNews ?> ข่าว</h2>
        </div>
    </div>
</div>

<!-- สถานะการอนุมัติและการต่ออายุชมรม -->
<div class="card-custom p-4 border shadow-sm mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-3 mb-3">
        <h5 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-circle-check text-success me-2"></i>สถานะชมรมและการต่ออายุประจำปีการศึกษา <?= e($currentAcademicYear) ?>
        </h5>
        <div class="d-flex gap-2">
            <a href="<?= url('cluboffice/renewal') . $clubIdQuery ?>" class="btn btn-sm btn-gold-custom rounded-pill px-3 fw-bold">
                <i class="fa-solid fa-rotate me-1"></i> ยื่น/ตรวจสอบการต่ออายุชมรม
            </a>
            <a href="<?= url('print/club-members/' . (int)$club['id']) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
                <i class="fa-solid fa-print me-1"></i> ปริ้นรายชื่อสมาชิก (A4)
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 border h-100">
                <small class="text-muted fw-bold d-block mb-1">วัน-เวลาที่ได้รับการอนุมัติล่าสุด</small>
                <div class="fw-bold text-success">
                    <?= !empty($club['approved_at']) ? formatThaiDateTime($club['approved_at'], true) : 'อนุมัติแล้ว' ?>
                </div>
                <small class="text-muted">ระบบรับสมัครสมาชิกเปิดแบบอนุมัติอัตโนมัติ (นักศึกษาสมัครได้สูงสุด 2 ชมรม และเห็น QR ไลน์ทันทีหลังสมัคร)</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 border h-100">
                <small class="text-muted fw-bold d-block mb-1">อาจารย์ที่ปรึกษาชมรม (<?= count($advisors) ?> ท่าน)</small>
                <?php if (!empty($advisors)): ?>
                    <div class="fw-semibold text-dark"><?= e(implode(', ', array_map(fn($a) => $a['name'], $advisors))) ?></div>
                <?php else: ?>
                    <div class="text-muted"><?= e($club['advisor_name'] ?: 'ยังไม่ได้กำหนดอาจารย์ที่ปรึกษา') ?></div>
                <?php endif; ?>
                <a href="<?= url('cluboffice/advisors') . $clubIdQuery ?>" class="small text-primary text-decoration-none mt-1 d-inline-block">
                    <i class="fa-solid fa-chalkboard-user me-1"></i> ดู / จัดการอาจารย์ที่ปรึกษา
                </a>
            </div>
        </div>
    </div>
</div>
