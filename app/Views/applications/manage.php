<?php
/**
 * @var array $apps
 * @var array $academicYears
 * @var string $selectedYear
 * @var int $selectedClubId
 * @var string $q
 * @var array $clubsList
 * @var int $totalApps
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$exportQuery = http_build_query([
    'academic_year' => $selectedYear,
    'club_id'       => $selectedClubId ?: '',
]);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-clock-rotate-left text-warning me-2"></i>ประวัติการสมัครเข้าชมรม (ระบุวัน/เดือน/ปี และเวลา)
        </h4>
        <p class="text-muted small m-0 mt-1">แสดงหลักฐานการกดสมัครเข้าชมรมพร้อมวันและเวลาอย่างละเอียด (นักศึกษาเข้าเป็นสมาชิกทันทีโดยประธานไม่ต้องกดอนุมัติ)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= url('print/applications?' . $exportQuery) ?>" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3 shadow-sm">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายงาน (A4)
        </a>
        <a href="<?= url('backoffice/applications/export?' . $exportQuery) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm">
            <i class="fa-solid fa-file-csv me-1"></i> ส่งออก CSV
        </a>
    </div>
</div>

<!-- ตัวกรอง -->
<div class="card-custom p-3 mb-4">
    <form method="GET" action="<?= url('backoffice/applications') ?>" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">ปีการศึกษา</label>
            <select name="academic_year" class="form-select form-select-sm">
                <option value="all" <?= $selectedYear === 'all' ? 'selected' : '' ?>>ทุกปีการศึกษา</option>
                <?php foreach ($academicYears as $ay): ?>
                    <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>
                        ปีการศึกษา <?= e($ay['year_label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (!empty($clubsList)): ?>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">ชมรม</label>
            <select name="club_id" class="form-select form-select-sm">
                <option value="0">-- ทุกชมรม --</option>
                <?php foreach ($clubsList as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $selectedClubId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['club_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-4">
            <label class="form-label small fw-bold mb-1">ค้นหา (รหัสนักศึกษา / ชื่อ / ชมรม)</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="พิมพ์รหัสนักศึกษาหรือชื่อ...">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-custom flex-grow-1"><i class="fa-solid fa-filter me-1"></i>กรอง</button>
            <a href="<?= url('backoffice/applications') ?>" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<div class="card-custom p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="small text-muted">พบประวัติการสมัครทั้งหมด <strong><?= (int)$totalApps ?></strong> รายการ</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle text-nowrap">
            <thead class="table-light">
                <tr>
                    <th>วัน/เดือน/ปี และเวลาที่สมัคร</th>
                    <th>ปีการศึกษา</th>
                    <th>รหัสนักศึกษา</th>
                    <th>ชื่อ-นามสกุล</th>
                    <th>คณะ / สาขา</th>
                    <th>ชมรมที่สมัคร</th>
                    <th>สถานะ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($apps as $row): ?>
                <tr>
                    <td class="small fw-bold text-primary-custom">
                        <i class="fa-regular fa-clock me-1 text-warning"></i><?= formatThaiDateTime($row['applied_at'] ?? null, true) ?>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= e($row['academic_year'] ?? '-') ?></span></td>
                    <td class="fw-bold font-monospace"><?= e($row['student_id']) ?></td>
                    <td>
                        <div><?= e($row['name']) ?></div>
                        <small class="text-muted"><?= e($row['phone'] ?: '-') ?></small>
                    </td>
                    <td class="small">
                        <div><?= e($row['faculty'] ?: '-') ?></div>
                        <small class="text-muted"><?= e($row['major'] ?: '-') ?></small>
                    </td>
                    <td><span class="badge bg-light text-dark border px-2 py-1"><?= e($row['club_name']) ?></span></td>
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
                <?php if (empty($apps)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">ยังไม่มีประวัติการสมัครเข้าชมรมตามเงื่อนไขที่เลือก</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($currentPage, $totalPages, 'backoffice/applications', $limit) ?>
</div>
