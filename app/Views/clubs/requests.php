<?php
/**
 * @var array $requests
 * @var array $filters
 * @var array $academicYears
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 * @var string $role
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-file-signature text-warning me-2"></i>
            <?= $role === 'advisor' ? 'ตรวจสอบคำขอจัดตั้ง / ต่ออายุชมรม (อาจารย์ที่ปรึกษา)' : 'ตรวจสอบคำขอจัดตั้งชมรมใหม่ & ต่ออายุชมรม' ?>
        </h4>
        <p class="text-muted small m-0 mt-1">
            <?php if ($role === 'advisor'): ?>
                เอกสารจัดตั้งและต่ออายุชมรมต้องผ่านการตรวจสอบจากอาจารย์ที่ปรึกษาก่อนส่งต่อให้เจ้าหน้าที่กองพัฒนานักศึกษา
            <?php else: ?>
                รายการคำขอทั้งหมด (จัดตั้งชมรมใหม่ & ต่ออายุชมรม) พร้อมบันทึกวันและเวลาที่อนุมัติ
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- ตัวกรองรายการ -->
<div class="card-custom p-3 mb-4">
    <form method="GET" action="<?= url('backoffice/clubs/requests') ?>" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">ประเภทคำขอ</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">-- ทั้งหมด --</option>
                <option value="establishment" <?= ($filters['request_type'] ?? '') === 'establishment' ? 'selected' : '' ?>>ขอจัดตั้งชมรมใหม่</option>
                <option value="renewal" <?= ($filters['request_type'] ?? '') === 'renewal' ? 'selected' : '' ?>>ขอต่ออายุชมรม</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">ปีการศึกษา</label>
            <select name="academic_year" class="form-select form-select-sm">
                <option value="">ทุกปีการศึกษา</option>
                <?php foreach ($academicYears as $ay): ?>
                    <option value="<?= e($ay['year_label']) ?>" <?= ($filters['academic_year'] ?? '') === $ay['year_label'] ? 'selected' : '' ?>>
                        <?= e($ay['year_label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">สถานะ</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">-- ทุกสถานะ --</option>
                <option value="pending_advisor" <?= ($filters['status'] ?? '') === 'pending_advisor' ? 'selected' : '' ?>>รออาจารย์ที่ปรึกษาตรวจสอบ</option>
                <option value="pending_staff" <?= ($filters['status'] ?? '') === 'pending_staff' ? 'selected' : '' ?>>รอเจ้าหน้าที่กองพัฒฯ อนุมัติ</option>
                <option value="correcting" <?= ($filters['status'] ?? '') === 'correcting' ? 'selected' : '' ?>>ส่งกลับแก้ไข</option>
                <option value="approved" <?= ($filters['status'] ?? '') === 'approved' ? 'selected' : '' ?>>อนุมัติเรียบร้อย</option>
                <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>ไม่อนุมัติ</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold mb-1">ค้นหาชื่อชมรม</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($filters['q'] ?? '') ?>" placeholder="ชื่อชมรม...">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-custom flex-grow-1"><i class="fa-solid fa-filter me-1"></i>กรอง</button>
            <a href="<?= url('backoffice/clubs/requests') ?>" class="btn btn-sm btn-outline-secondary" title="ล้างตัวกรอง"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<div class="card-custom p-4">
    <?php if (empty($requests)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-folder-open fa-3x mb-3 text-secondary opacity-50"></i>
            <p class="m-0 fw-bold">ไม่พบรายการคำขอจัดตั้งหรือต่ออายุชมรม</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ประเภท / ปี</th>
                        <th>ชื่อชมรม</th>
                        <th>ผู้ยื่น / อาจารย์ที่ปรึกษา</th>
                        <th>สถานะการพิจารณา</th>
                        <th>วัน-เวลาที่อนุมัติ</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $row): ?>
                    <tr>
                        <td class="text-nowrap">
                            <?php if ($row['request_type'] === 'renewal'): ?>
                                <span class="badge bg-info-subtle text-primary border border-primary-subtle d-inline-block mb-1">
                                    <i class="fa-solid fa-rotate me-1"></i>ต่ออายุชมรม
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle d-inline-block mb-1">
                                    <i class="fa-solid fa-plus-circle me-1"></i>จัดตั้งชมรมใหม่
                                </span>
                            <?php endif; ?>
                            <div class="small text-muted">ปีการศึกษา <?= e($row['academic_year']) ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-primary-custom"><?= e($row['club_name']) ?></div>
                            <small class="text-muted">ยื่นเมื่อ: <?= formatThaiDateTime($row['created_at'] ?? null) ?></small>
                        </td>
                        <td>
                            <div class="small"><strong>ผู้ยื่น:</strong> <?= e($row['proposer_name']) ?> (<?= e($row['proposer_student_id']) ?>)</div>
                            <div class="small text-muted"><i class="fa-solid fa-chalkboard-user me-1"></i><?= e($row['advisor_user_name'] ?: $row['advisor_name'] ?: '-') ?></div>
                        </td>
                        <td>
                            <?= renderRequestStatusBadge($row['status']) ?>
                            <?php if (!empty($row['advisor_reviewed_at'])): ?>
                                <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                    อ.ตรวจ: <?= formatThaiDateTime($row['advisor_reviewed_at']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="small text-nowrap">
                            <?php if ($row['status'] === 'approved' && !empty($row['approved_at'])): ?>
                                <div class="fw-bold text-success">
                                    <i class="fa-solid fa-calendar-check me-1"></i><?= formatThaiDateTime($row['approved_at'], true) ?>
                                </div>
                                <small class="text-muted">โดย: <?= e($row['approver_name'] ?: '-') ?></small>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= url('backoffice/clubs/requests/detail/' . (int)$row['id']) ?>" class="btn btn-sm btn-primary-custom rounded-pill px-3 me-1">
                                <i class="fa-solid fa-magnifying-glass me-1"></i>ตรวจสอบ
                            </a>
                            <a href="<?= url('print/request/' . (int)$row['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill" title="ปริ้นใบคำขอ">
                                <i class="fa-solid fa-print"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'backoffice/clubs/requests', $limit) ?>
    <?php endif; ?>
</div>
