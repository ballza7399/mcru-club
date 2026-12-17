<?php
/**
 * @var array $apps
 * @var array $club
 * @var array $academicYears
 * @var string $selectedYear
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$clubId = (int)$club['id'];
$clubIdQuery = '?club_id=' . $clubId . '&academic_year=' . urlencode($selectedYear);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0"><i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>ประวัติการสมัครเข้าชมรม</h4>
        <p class="text-muted small m-0 mt-1">แสดงวัน/เดือน/ปี และเวลาที่นักศึกษากดสมัครเข้าชมรม (นักศึกษาเข้าเป็นสมาชิกทันทีไม่ต้องรออนุมัติ)</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('cluboffice/applications?club_id=' . $clubId . '&academic_year=') ?>' + this.value">
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>ปีการศึกษา <?= e($ay['year_label']) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?= url('print/applications?club_id=' . $clubId . '&academic_year=' . urlencode($selectedYear)) ?>" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายงาน (A4)
        </a>
        <a href="<?= url('cluboffice/applications/export' . $clubIdQuery) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-file-csv me-1"></i> ส่งออก CSV
        </a>
    </div>
</div>

<div class="card-custom p-4 border shadow-sm">
    <?php if (empty($apps)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-folder-open fs-1 mb-2 opacity-25"></i>
            <p class="m-0">ยังไม่มีประวัติการสมัครเข้าชมรมในปีการศึกษา <?= e($selectedYear) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th>วัน/เดือน/ปี และเวลาที่สมัคร</th>
                        <th>รหัสนักศึกษา</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>คณะ / สาขา</th>
                        <th>เบอร์โทรศัพท์</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($apps as $row): ?>
                        <tr>
                            <td class="small fw-bold text-primary-custom">
                                <i class="fa-regular fa-clock text-warning me-1"></i><?= formatThaiDateTime($row['applied_at'] ?? null, true) ?>
                            </td>
                            <td class="fw-bold font-monospace"><?= e($row['student_id']) ?></td>
                            <td><?= e($row['name']) ?></td>
                            <td class="small">
                                <div><?= e($row['faculty'] ?: '-') ?></div>
                                <small class="text-muted"><?= e($row['major'] ?: '-') ?></small>
                            </td>
                            <td class="small"><?= e($row['phone'] ?: '-') ?></td>
                            <td>
                                <?php if ($row['status'] === 'approved'): ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>เป็นสมาชิกแล้ว</span>
                                <?php elseif ($row['status'] === 'pending'): ?>
                                    <span class="badge bg-warning text-dark">รอตรวจสอบ</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">ยกเลิก/คัดออก</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'cluboffice/applications', $limit) ?>
    <?php endif; ?>
</div>
