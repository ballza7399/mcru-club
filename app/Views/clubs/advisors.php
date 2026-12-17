<?php
/**
 * @var array $club
 * @var array $clubsList
 * @var array $clubAdvisors
 * @var array $availableAdvisors
 * @var array $academicYears
 * @var string $selectedYear
 * @var int $currentClubId
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-chalkboard-user text-warning me-2"></i>อาจารย์ที่ปรึกษาชมรม
        </h4>
        <p class="text-muted small m-0 mt-1">ชมรม: <strong class="text-primary"><?= e($club['club_name']) ?></strong> &bull; อาจารย์ที่ปรึกษาสามารถเพิ่มอาจารย์ที่ปรึกษาท่านอื่นเข้าร่วมดูแลชมรมได้</p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <?php if (count($clubsList) > 1): ?>
            <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('backoffice/clubs/advisors?academic_year=' . urlencode($selectedYear) . '&club_id=') ?>' + this.value">
                <?php foreach ($clubsList as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $currentClubId ? 'selected' : '' ?>><?= e($c['club_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('backoffice/clubs/advisors?club_id=' . $currentClubId . '&academic_year=') ?>' + this.value">
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>ปีการศึกษา <?= e($ay['year_label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-gold-custom btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#addAdvisorModal">
            <i class="fa-solid fa-user-plus me-1"></i> เพิ่มอาจารย์ที่ปรึกษา
        </button>
    </div>
</div>

<div class="card-custom p-4">
    <?php if (empty($clubAdvisors)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-solid fa-chalkboard-user fs-1 mb-3 opacity-25"></i>
            <p class="m-0">ยังไม่มีรายชื่ออาจารย์ที่ปรึกษาในปีการศึกษา <?= e($selectedYear) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>รหัสผู้ใช้งาน</th>
                        <th>ชื่อ-นามสกุลอาจารย์ที่ปรึกษา</th>
                        <th>อีเมล / เบอร์โทรศัพท์</th>
                        <th>สถานะ</th>
                        <th>เพิ่มเมื่อ</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clubAdvisors as $adv): ?>
                        <tr>
                            <td class="fw-bold text-primary-custom"><?= e($adv['student_id']) ?></td>
                            <td>
                                <div class="fw-bold"><?= e($adv['name']) ?></div>
                                <?php if (!empty($adv['added_by_name'])): ?>
                                    <small class="text-muted">เพิ่มโดย: <?= e($adv['added_by_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><i class="fa-regular fa-envelope me-1 text-muted"></i><?= e($adv['email'] ?: '-') ?></div>
                                <div><i class="fa-solid fa-phone me-1 text-muted"></i><?= e($adv['phone'] ?: '-') ?></div>
                            </td>
                            <td>
                                <?php if (!empty($adv['is_primary'])): ?>
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-star me-1"></i>ที่ปรึกษาหลัก</span>
                                <?php else: ?>
                                    <span class="badge bg-primary">ที่ปรึกษาร่วม</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= formatThaiDateTime($adv['created_at'] ?? null) ?></td>
                            <td class="text-end">
                                <a href="<?= url('backoffice/clubs/advisors/remove/' . $currentClubId . '/' . (int)$adv['user_id'] . '?academic_year=' . urlencode($selectedYear)) ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   data-confirm="ยืนยันลบ <?= e($adv['name']) ?> ออกจากรายชื่ออาจารย์ที่ปรึกษาชมรมนี้?">
                                    <i class="fa-solid fa-trash me-1"></i>ลบออก
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: เพิ่มอาจารย์ที่ปรึกษา (เลือกจากระบบ หรือ สร้างบัญชีอาจารย์ใหม่) -->
<div class="modal fade" id="addAdvisorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-user-plus me-2"></i>เพิ่มอาจารย์ที่ปรึกษาชมรม</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <ul class="nav nav-pills nav-fill mb-3" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabExistingAdv" type="button">เลือกจากรายชื่อในระบบ</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabNewAdv" type="button">สร้างบัญชีอาจารย์ใหม่</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- แท็บ 1: เลือกอาจารย์ที่มีบัญชีอยู่แล้ว -->
                    <div class="tab-pane fade show active" id="tabExistingAdv">
                        <form method="POST" action="<?= url('backoffice/clubs/advisors/add') ?>">
                            <input type="hidden" name="club_id" value="<?= $currentClubId ?>">
                            <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                            <input type="hidden" name="mode" value="existing">

                            <div class="mb-3">
                                <label class="form-label fw-bold">เลือกอาจารย์ที่ปรึกษา</label>
                                <select name="advisor_user_id" class="form-select" required>
                                    <option value="">-- เลือกอาจารย์ที่ปรึกษา --</option>
                                    <?php foreach ($availableAdvisors as $av): ?>
                                        <option value="<?= (int)$av['id'] ?>">
                                            <?= e($av['name']) ?> (<?= e($av['student_id']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($availableAdvisors)): ?>
                                    <small class="text-muted d-block mt-1">ไม่พบอาจารย์ที่ยังไม่ได้เพิ่ม สามารถสร้างบัญชีอาจารย์ใหม่ได้ที่แท็บ "สร้างบัญชีอาจารย์ใหม่"</small>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                                <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold" <?= empty($availableAdvisors) ? 'disabled' : '' ?>>เพิ่มอาจารย์ที่ปรึกษา</button>
                            </div>
                        </form>
                    </div>

                    <!-- แท็บ 2: สร้างบัญชีอาจารย์ใหม่และเพิ่มเข้าชมรมทันที -->
                    <div class="tab-pane fade" id="tabNewAdv">
                        <form method="POST" action="<?= url('backoffice/clubs/advisors/add') ?>">
                            <input type="hidden" name="club_id" value="<?= $currentClubId ?>">
                            <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                            <input type="hidden" name="mode" value="new">

                            <div class="mb-3">
                                <label class="form-label fw-bold">รหัสผู้ใช้งาน / Username <span class="text-danger">*</span></label>
                                <input type="text" name="new_student_id" class="form-control" placeholder="เช่น aj_somchai" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">ชื่อ-นามสกุลอาจารย์ <span class="text-danger">*</span></label>
                                <input type="text" name="new_name" class="form-control" placeholder="เช่น อ.ดร.สมชาย ใจดี" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">รหัสผ่านเริ่มต้น <span class="text-danger">*</span></label>
                                <input type="password" name="new_password" class="form-control" minlength="6" placeholder="อย่างน้อย 6 ตัวอักษร" required>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-bold">อีเมล</label>
                                    <input type="email" name="new_email" class="form-control">
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-bold">เบอร์โทรศัพท์</label>
                                    <input type="text" name="new_phone" class="form-control">
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                                <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">สร้างบัญชีและเพิ่มเข้าชมรม</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
