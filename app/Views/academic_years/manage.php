<?php
/**
 * @var array $years
 * @var array $yearStatsMap
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-calendar-week text-warning me-2"></i>จัดการปีการศึกษา
        </h4>
        <p class="text-muted small m-0 mt-1">เพิ่มปีการศึกษาใหม่และกำหนดปีการศึกษาปัจจุบัน เพื่อแยกข้อมูลชมรมและรายชื่อสมาชิกย้อนหลังอย่างเป็นระบบ</p>
    </div>
    <button class="btn btn-gold-custom rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addYearModal">
        <i class="fa-solid fa-plus me-1"></i> เพิ่มปีการศึกษาใหม่
    </button>
</div>

<div class="alert alert-light border shadow-sm rounded-4 p-3 mb-4 small" style="border-left: 4px solid var(--primary-blue) !important;">
    <i class="fa-solid fa-database text-primary me-2"></i>
    <strong>คำแนะนำด้านการจัดเก็บข้อมูลย้อนหลัง:</strong> ระบบแยกข้อมูลตามปีการศึกษาพร้อมดัชนี (Index) ทำให้สามารถเก็บข้อมูลชมรมและรายชื่อนักศึกษาย้อนหลังได้ยาวนาน <strong>10–20 ปีขึ้นไป</strong> โดยไม่ทำให้ระบบช้าลง (ข้อมูลรายชื่อนักศึกษา 5,000 คน/ปี ใช้พื้นที่ฐานข้อมูลน้อยกว่า 1–2 MB ต่อปี)
</div>

<div class="card-custom p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>ปีการศึกษา (พ.ศ.)</th>
                    <th>สถานะ</th>
                    <th>จำนวนชมรมที่อนุมัติ</th>
                    <th>นักศึกษาที่เป็นสมาชิก</th>
                    <th class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($years as $y): ?>
                    <?php $st = $yearStatsMap[$y['year_label']] ?? ['total_clubs' => 0, 'unique_students' => 0, 'total_memberships' => 0]; ?>
                    <tr>
                        <td class="fs-5 fw-bold text-primary-custom">ปีการศึกษา <?= e($y['year_label']) ?></td>
                        <td>
                            <?php if (!empty($y['is_current'])): ?>
                                <span class="badge bg-success px-3 py-2"><i class="fa-solid fa-check-circle me-1"></i>ปีการศึกษาปัจจุบัน</span>
                            <?php else: ?>
                                <span class="badge bg-secondary px-3 py-2">ข้อมูลย้อนหลัง / ปีอื่น</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= (int)$st['total_clubs'] ?></strong> ชมรม</td>
                        <td><strong><?= (int)$st['unique_students'] ?></strong> คน (รวม <?= (int)$st['total_memberships'] ?> รายการสมัคร)</td>
                        <td class="text-end text-nowrap">
                            <a href="<?= url('backoffice/archive?academic_year=' . urlencode($y['year_label'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 me-1">
                                <i class="fa-solid fa-box-archive me-1"></i>ดูข้อมูลย้อนหลัง
                            </a>
                            <?php if (empty($y['is_current'])): ?>
                                <a href="<?= url('backoffice/academic-years/set-current/' . (int)$y['id']) ?>"
                                   class="btn btn-sm btn-success rounded-pill px-3"
                                   data-confirm="ยืนยันเปลี่ยนปีการศึกษาปัจจุบันเป็น <?= e($y['year_label']) ?>? ชมรมที่จะแสดงบนหน้าเว็บไซต์จะเป็นชมรมที่ได้รับอนุมัติในปีการศึกษานี้">
                                    <i class="fa-solid fa-check me-1"></i>ตั้งเป็นปีปัจจุบัน
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal เพิ่มปีการศึกษา -->
<div class="modal fade" id="addYearModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-calendar-plus me-2"></i>เพิ่มปีการศึกษาใหม่</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/academic-years/store') ?>">
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">ปีการศึกษา พ.ศ. (4 หลัก) <span class="text-danger">*</span></label>
                        <input type="text" name="year_label" class="form-control" placeholder="เช่น 2570" pattern="\d{4}" maxlength="4" required>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_current" value="1" class="form-check-input" id="chkSetCurrent">
                        <label class="form-check-label" for="chkSetCurrent">ตั้งเป็นปีการศึกษาปัจจุบันทันที</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">บันทึกปีการศึกษา</button>
                </div>
            </form>
        </div>
    </div>
</div>
