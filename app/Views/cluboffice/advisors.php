<?php
/**
 * @var array $club
 * @var array $clubAdvisors
 * @var array $availableAdvisors
 * @var array $academicYears
 * @var string $selectedYear
 * @var bool $canManageAdvisors
 */
$clubId = (int)$club['id'];
$redirectSelf = '/cluboffice/advisors?club_id=' . $clubId . '&academic_year=' . urlencode($selectedYear);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-chalkboard-user text-warning me-2"></i>อาจารย์ที่ปรึกษาชมรม
        </h4>
        <p class="text-muted small m-0 mt-1">ปีการศึกษา <?= e($selectedYear) ?> &bull; อาจารย์ที่ปรึกษาสามารถเพิ่มอาจารย์ที่ปรึกษาท่านอื่นเข้าร่วมดูแลชมรมได้</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('cluboffice/advisors?club_id=' . $clubId . '&academic_year=') ?>' + this.value">
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>ปีการศึกษา <?= e($ay['year_label']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($canManageAdvisors): ?>
            <button class="btn btn-gold-custom btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#clubAddAdvisorModal">
                <i class="fa-solid fa-user-plus me-1"></i> เพิ่มอาจารย์ที่ปรึกษา
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card-custom p-4">
    <?php if (empty($clubAdvisors)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-solid fa-chalkboard-user fs-1 mb-2 opacity-25"></i>
            <p class="m-0">ยังไม่มีรายชื่ออาจารย์ที่ปรึกษาในปีการศึกษา <?= e($selectedYear) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ชื่อ-นามสกุล</th>
                        <th>อีเมล / เบอร์โทรศัพท์</th>
                        <th>สถานะ</th>
                        <th>เพิ่มเมื่อ</th>
                        <?php if ($canManageAdvisors): ?><th class="text-end">จัดการ</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clubAdvisors as $adv): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-primary-custom"><?= e($adv['name']) ?></div>
                                <small class="text-muted"><?= e($adv['student_id']) ?></small>
                            </td>
                            <td class="small">
                                <div><?= e($adv['email'] ?: '-') ?></div>
                                <div class="text-muted"><?= e($adv['phone'] ?: '-') ?></div>
                            </td>
                            <td>
                                <?= !empty($adv['is_primary']) ? '<span class="badge bg-warning text-dark">ที่ปรึกษาหลัก</span>' : '<span class="badge bg-primary">ที่ปรึกษาร่วม</span>' ?>
                            </td>
                            <td class="small text-muted"><?= formatThaiDateTime($adv['created_at'] ?? null) ?></td>
                            <?php if ($canManageAdvisors): ?>
                            <td class="text-end">
                                <a href="<?= url('backoffice/clubs/advisors/remove/' . $clubId . '/' . (int)$adv['user_id'] . '?academic_year=' . urlencode($selectedYear) . '&redirect_to=' . urlencode($redirectSelf)) ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   data-confirm="ยืนยันลบ <?= e($adv['name']) ?> ออกจากอาจารย์ที่ปรึกษาชมรมนี้?">
                                    <i class="fa-solid fa-trash me-1"></i>ลบออก
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManageAdvisors): ?>
<div class="modal fade" id="clubAddAdvisorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-user-plus me-2"></i>เพิ่มอาจารย์ที่ปรึกษาชมรม</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <ul class="nav nav-pills nav-fill mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#coTabExistingAdv" type="button">เลือกจากในระบบ</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#coTabNewAdv" type="button">สร้างบัญชีอาจารย์ใหม่</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="coTabExistingAdv">
                        <form method="POST" action="<?= url('backoffice/clubs/advisors/add') ?>">
                            <input type="hidden" name="club_id" value="<?= $clubId ?>">
                            <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                            <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">
                            <input type="hidden" name="mode" value="existing">
                            <div class="mb-3">
                                <label class="form-label fw-bold">เลือกอาจารย์ที่ปรึกษา</label>
                                <select name="advisor_user_id" class="form-select" required>
                                    <option value="">-- เลือกอาจารย์ --</option>
                                    <?php foreach ($availableAdvisors as $av): ?>
                                        <option value="<?= (int)$av['id'] ?>"><?= e($av['name']) ?> (<?= e($av['student_id']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                                <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold" <?= empty($availableAdvisors) ? 'disabled' : '' ?>>เพิ่มอาจารย์ที่ปรึกษา</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="coTabNewAdv">
                        <form method="POST" action="<?= url('backoffice/clubs/advisors/add') ?>">
                            <input type="hidden" name="club_id" value="<?= $clubId ?>">
                            <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                            <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">
                            <input type="hidden" name="mode" value="new">
                            <div class="mb-3">
                                <label class="form-label fw-bold">รหัสผู้ใช้งาน / Username <span class="text-danger">*</span></label>
                                <input type="text" name="new_student_id" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">ชื่อ-นามสกุลอาจารย์ <span class="text-danger">*</span></label>
                                <input type="text" name="new_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">รหัสผ่านเริ่มต้น <span class="text-danger">*</span></label>
                                <input type="password" name="new_password" class="form-control" minlength="6" required>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3"><label class="form-label fw-bold">อีเมล</label><input type="email" name="new_email" class="form-control"></div>
                                <div class="col-6 mb-3"><label class="form-label fw-bold">เบอร์โทร</label><input type="text" name="new_phone" class="form-control"></div>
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
<?php endif; ?>
