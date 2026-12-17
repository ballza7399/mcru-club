<?php
/**
 * @var array $years
 * @var string $selectedYear
 * @var array $clubs
 * @var array $stats
 * @var string $role
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-box-archive text-warning me-2"></i>ข้อมูลชมรมและรายชื่อย้อนหลัง แยกตามปีการศึกษา
        </h4>
        <p class="text-muted small m-0 mt-1">เลือกปีการศึกษาเพื่อเปิดดูรายชื่อชมรม รายชื่อสมาชิก และสั่งพิมพ์เพื่อส่งคะแนนกิจกรรมนักศึกษา</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <label class="small fw-bold text-nowrap m-0">เลือกปีการศึกษา:</label>
        <select class="form-select form-select-sm w-auto shadow-sm fw-bold" onchange="window.location.href='<?= url('backoffice/archive?academic_year=') ?>' + this.value">
            <?php foreach ($years as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>
                    ปีการศึกษา <?= e($ay['year_label']) ?><?= !empty($ay['is_current']) ? ' (ปัจจุบัน)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <a href="<?= url('print/clubs?academic_year=' . urlencode($selectedYear)) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นสรุปชมรมปี <?= e($selectedYear) ?>
        </a>
    </div>
</div>

<!-- การ์ดสถิติของปีการศึกษาที่เลือก -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-custom p-3 text-center">
            <small class="text-muted fw-bold">ชมรมที่เปิดดำเนินการ (ปี <?= e($selectedYear) ?>)</small>
            <h3 class="fw-bold text-primary-custom m-0 mt-1"><?= count($clubs) ?> ชมรม</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 text-center">
            <small class="text-muted fw-bold">จำนวนการสมัครสมาชิกทั้งหมด</small>
            <h3 class="fw-bold text-success m-0 mt-1"><?= (int)$stats['total_memberships'] ?> รายการ</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 text-center">
            <small class="text-muted fw-bold">นักศึกษาที่เข้าร่วมชมรม (ไม่ซ้ำคน)</small>
            <h3 class="fw-bold text-warning-ink m-0 mt-1"><?= (int)$stats['unique_students'] ?> คน</h3>
        </div>
    </div>
</div>

<div class="card-custom p-4">
    <?php if (empty($clubs)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-folder-open fs-1 mb-3 opacity-25"></i>
            <p class="m-0">ยังไม่มีข้อมูลชมรมในปีการศึกษา <?= e($selectedYear) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>ชื่อชมรม</th>
                        <th>ประธาน / อาจารย์ที่ปรึกษา</th>
                        <th>วัน-เวลาที่อนุมัติ</th>
                        <th class="text-center">จำนวนสมาชิก</th>
                        <th class="text-end">ดูรายชื่อ / ปริ้น / PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clubs as $idx => $c): ?>
                        <?php $apprTime = $c['req_approved_at'] ?: $c['club_approved_at']; ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-primary-custom"><?= e($c['club_name']) ?></div>
                                <?php if (!empty($c['req_type'])): ?>
                                    <small class="badge bg-light text-muted border"><?= $c['req_type'] === 'renewal' ? 'ต่ออายุชมรม' : 'จัดตั้งชมรมใหม่' ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><strong>ประธาน:</strong> <?= e($c['pres_name'] ?: '-') ?></div>
                                <div class="text-muted"><strong>อ.ที่ปรึกษา:</strong> <?= e($c['advisors_names'] ?: '-') ?></div>
                            </td>
                            <td class="small text-nowrap">
                                <?= !empty($apprTime) ? '<span class="text-success fw-semibold">' . formatThaiDateTime($apprTime, true) . '</span>' : '-' ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary rounded-pill px-3 py-2"><?= (int)$c['member_count'] ?> คน</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= url('backoffice/clubs/members?club_id=' . (int)$c['id'] . '&academic_year=' . urlencode($selectedYear)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 me-1">
                                    <i class="fa-solid fa-users me-1"></i>ดูรายชื่อ
                                </a>
                                <a href="<?= url('print/club-members/' . (int)$c['id'] . '?academic_year=' . urlencode($selectedYear)) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3 me-1">
                                    <i class="fa-solid fa-print me-1"></i>ปริ้นรายชื่อ
                                </a>
                                <?php if (!empty($c['req_pdf'])): ?>
                                    <a href="<?= url($c['req_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill" title="เปิดไฟล์ PDF คำขอ">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
