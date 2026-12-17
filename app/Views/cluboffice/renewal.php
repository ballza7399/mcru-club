<?php
/**
 * @var array $club
 * @var array $years
 * @var string $targetYear
 * @var string $currentYear
 * @var array|null $existingRenewal
 * @var array $renewalHistory
 * @var array $clubAdvisors
 * @var array $allAdvisors
 * @var array $templates
 * @var bool $isEdit
 */
$clubIdQuery = '?club_id=' . (int)$club['id'];
$defaultAdvisorId = !empty($existingRenewal['advisor_id'])
    ? (int)$existingRenewal['advisor_id']
    : (!empty($clubAdvisors[0]['user_id']) ? (int)$clubAdvisors[0]['user_id'] : 0);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-rotate text-warning me-2"></i>ระบบยื่นคำขอต่ออายุชมรม
        </h4>
        <p class="text-muted small m-0 mt-1">แนบเอกสารต่ออายุรูปแบบ PDF ส่งผ่านอาจารย์ที่ปรึกษาตรวจสอบก่อนส่งต่อเจ้าหน้าที่กองพัฒนานักศึกษา</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <label class="small fw-bold m-0 text-nowrap">เลือกปีการศึกษา:</label>
        <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('cluboffice/renewal' . $clubIdQuery . '&academic_year=') ?>' + this.value">
            <?php foreach ($years as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $targetYear === $ay['year_label'] ? 'selected' : '' ?>>
                    ปีการศึกษา <?= e($ay['year_label']) ?><?= !empty($ay['is_current']) ? ' (ปัจจุบัน)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- ดาวน์โหลดแบบฟอร์มต่ออายุชมรม -->
<div class="alert alert-light border shadow-sm rounded-4 p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-left: 4px solid var(--primary-blue) !important;">
    <div class="small">
        <strong class="text-primary-custom"><i class="fa-solid fa-file-arrow-down text-warning me-1"></i> ดาวน์โหลดแบบฟอร์มขอต่ออายุชมรม:</strong>
        <span class="text-muted">ดาวน์โหลดแบบฟอร์ม กรอกข้อมูลและลงนามแล้วบันทึกเป็นไฟล์ PDF เพื่อแนบยื่นด้านล่าง</span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('documents/blank/renewal') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> แบบฟอร์มต่ออายุ (พร้อมพิมพ์)
        </a>
        <?php foreach ($templates as $tpl): ?>
            <a href="<?= url('documents/download/' . (int)$tpl['id']) ?>" class="btn btn-sm btn-gold-custom rounded-pill px-3">
                <i class="fa-solid fa-download me-1"></i> <?= e($tpl['title']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($existingRenewal && !$isEdit): ?>
    <!-- แสดงสถานะคำขอต่ออายุในปีการศึกษาที่เลือก -->
    <div class="card-custom p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 border-bottom mb-3">
            <div>
                <span class="badge bg-primary mb-1">คำขอต่ออายุชมรม ปีการศึกษา <?= e($existingRenewal['academic_year']) ?></span>
                <h5 class="fw-bold text-primary-custom m-0"><?= e($existingRenewal['club_name']) ?></h5>
                <small class="text-muted">ยื่นเมื่อ: <?= formatThaiDateTime($existingRenewal['created_at'] ?? null, true) ?></small>
            </div>
            <div class="d-flex flex-column align-items-end gap-2">
                <?= renderRequestStatusBadge($existingRenewal['status']) ?>
                <div class="d-flex gap-2">
                    <a href="<?= url('print/request/' . (int)$existingRenewal['id']) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
                        <i class="fa-solid fa-print me-1"></i> ปริ้นใบคำขอ
                    </a>
                    <?php if (!empty($existingRenewal['document_pdf'])): ?>
                        <a href="<?= url($existingRenewal['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                            <i class="fa-solid fa-file-pdf me-1"></i> เปิด/ปริ้น PDF แนบ
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 border">
                    <small class="text-muted fw-bold d-block">1. การตรวจสอบโดยอาจารย์ที่ปรึกษา</small>
                    <div class="fw-semibold"><?= e($existingRenewal['advisor_reviewer_name'] ?: $existingRenewal['advisor_user_name'] ?: $existingRenewal['advisor_name'] ?: '-') ?></div>
                    <small class="text-muted">
                        <?= !empty($existingRenewal['advisor_reviewed_at']) ? 'พิจารณาเมื่อ: ' . formatThaiDateTime($existingRenewal['advisor_reviewed_at'], true) : 'อยู่ระหว่างรอตรวจสอบ' ?>
                    </small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 border">
                    <small class="text-muted fw-bold d-block">2. การอนุมัติโดยเจ้าหน้าที่กองพัฒฯ</small>
                    <?php if ($existingRenewal['status'] === 'approved'): ?>
                        <div class="fw-bold text-success"><?= e($existingRenewal['approver_name'] ?: 'เจ้าหน้าที่กองพัฒนานักศึกษา') ?></div>
                        <small class="text-success fw-bold">อนุมัติเมื่อ: <?= formatThaiDateTime($existingRenewal['approved_at'] ?? null, true) ?></small>
                    <?php else: ?>
                        <div class="text-muted small">รอการอนุมัติขั้นสุดท้าย</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($existingRenewal['status'] === 'correcting'): ?>
            <?php
                $commentText = ($existingRenewal['returned_by_role'] === 'advisor')
                    ? ($existingRenewal['advisor_comment'] ?? '')
                    : ($existingRenewal['staff_comment'] ?? '');
                $who = ($existingRenewal['returned_by_role'] === 'advisor') ? 'อาจารย์ที่ปรึกษา' : 'เจ้าหน้าที่กองพัฒนานักศึกษา';
            ?>
            <div class="alert alert-warning rounded-3">
                <h6 class="fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i> ส่งกลับแก้ไขโดย<?= $who ?></h6>
                <div class="p-3 bg-white rounded border my-2" style="white-space: pre-wrap;"><?= e($commentText ?: 'กรุณาตรวจสอบและแก้ไขเอกสาร') ?></div>
                <a href="<?= url('cluboffice/renewal' . $clubIdQuery . '&academic_year=' . urlencode($targetYear) . '&edit=1') ?>" class="btn btn-gold-custom rounded-pill px-4 fw-bold mt-1">
                    <i class="fa-solid fa-pen-to-square me-1"></i> แก้ไขข้อมูลและแนบ PDF ใหม่
                </a>
            </div>
        <?php elseif ($existingRenewal['status'] === 'approved'): ?>
            <div class="alert alert-success mb-0">
                <i class="fa-solid fa-circle-check me-1"></i> ชมรมได้รับการอนุมัติต่ออายุประจำปีการศึกษา <strong><?= e($existingRenewal['academic_year']) ?></strong> เรียบร้อยแล้ว และแสดงผลบนหน้าเว็บไซต์โดยอัตโนมัติ
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- ฟอร์มยื่น/แก้ไขคำขอต่ออายุชมรม -->
    <div class="card-custom p-4 mb-4">
        <h5 class="fw-bold text-primary-custom border-bottom pb-2 mb-3">
            <i class="fa-solid fa-file-pdf text-danger me-2"></i>
            <?= $isEdit ? 'แก้ไขเอกสารคำขอต่ออายุชมรม' : 'ยื่นคำขอต่ออายุชมรม' ?> (ปีการศึกษา <?= e($targetYear) ?>)
        </h5>

        <?php if ($isEdit && $existingRenewal): ?>
            <?php $cMsg = ($existingRenewal['returned_by_role'] === 'advisor') ? ($existingRenewal['advisor_comment'] ?? '') : ($existingRenewal['staff_comment'] ?? ''); ?>
            <?php if ($cMsg !== ''): ?>
                <div class="alert alert-warning rounded-3 mb-3">
                    <strong>จุดที่ต้องแก้ไข:</strong>
                    <div class="mt-1" style="white-space: pre-wrap;"><?= e($cMsg) ?></div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form method="POST" action="<?= url('cluboffice/renewal' . $clubIdQuery) ?>" enctype="multipart/form-data">
            <input type="hidden" name="academic_year" value="<?= e($targetYear) ?>">

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label fw-bold">ชื่อชมรม <span class="text-danger">*</span></label>
                    <input type="text" name="club_name" class="form-control" value="<?= e($existingRenewal['club_name'] ?? $club['club_name']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">จำนวนรับสมาชิกสูงสุด (คน) <span class="text-danger">*</span></label>
                    <input type="number" name="max_members" class="form-control" value="<?= (int)($existingRenewal['max_members'] ?? $club['max_members']) ?>" min="5" max="500" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">รายละเอียดชมรม <span class="text-danger">*</span></label>
                <textarea name="description" class="form-control" rows="3" required><?= e($existingRenewal['description'] ?? $club['description']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">เลือกอาจารย์ที่ปรึกษาชมรมผู้ตรวจสอบเอกสาร <span class="text-danger">*</span></label>
                <select name="advisor_id" class="form-select" required>
                    <option value="">-- เลือกอาจารย์ที่ปรึกษาชมรม --</option>
                    <?php foreach ($allAdvisors as $adv): ?>
                        <option value="<?= (int)$adv['id'] ?>" <?= $defaultAdvisorId === (int)$adv['id'] ? 'selected' : '' ?>>
                            <?= e($adv['name']) ?><?= !empty($adv['email']) ? ' (' . e($adv['email']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">แนบไฟล์เอกสารขอต่ออายุชมรม (PDF เท่านั้น) <span class="text-danger">*</span></label>
                <input type="file" name="renewal_document" class="form-control" accept="application/pdf,.pdf" <?= (!$isEdit || empty($existingRenewal['document_pdf'])) ? 'required' : '' ?>>
                <small class="text-muted">รองรับเฉพาะไฟล์ <strong>.pdf</strong> ขนาดไม่เกิน 10MB</small>
                <?php if ($isEdit && !empty($existingRenewal['document_pdf'])): ?>
                    <div class="mt-2">
                        <a href="<?= url($existingRenewal['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill">
                            <i class="fa-solid fa-file-pdf me-1"></i> ดูไฟล์ PDF เดิมที่แนบไว้
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-bold">อัปเดตโลโก้ชมรม (ไม่บังคับ)</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">อัปเดต QR Code กลุ่มไลน์ใหม่ (ไม่บังคับ)</label>
                    <input type="file" name="qr_code" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="text-end border-top pt-3">
                <button type="submit" class="btn btn-gold-custom rounded-pill px-5 py-2 fw-bold">
                    <i class="fa-solid fa-paper-plane me-2"></i><?= $isEdit ? 'ส่งคำขอต่ออายุฉบับแก้ไข' : 'ยื่นคำขอต่ออายุชมรมให้อาจารย์ที่ปรึกษาตรวจ' ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- ประวัติการยื่นคำขอจัดตั้ง/ต่ออายุชมรมย้อนหลัง -->
<?php if (!empty($renewalHistory)): ?>
<div class="card-custom p-4">
    <h6 class="fw-bold text-primary-custom mb-3 pb-2 border-bottom">
        <i class="fa-solid fa-clock-rotate-left me-2"></i>ประวัติคำขอจัดตั้ง / ต่ออายุชมรมทั้งหมด
    </h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr>
                    <th>ปีการศึกษา</th>
                    <th>ประเภท</th>
                    <th>สถานะ</th>
                    <th>วัน-เวลาที่อนุมัติ</th>
                    <th class="text-end">เอกสาร / ปริ้น</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($renewalHistory as $h): ?>
                    <tr>
                        <td class="fw-bold"><?= e($h['academic_year']) ?></td>
                        <td><?= $h['request_type'] === 'renewal' ? 'ต่ออายุชมรม' : 'จัดตั้งชมรมใหม่' ?></td>
                        <td><?= renderRequestStatusBadge($h['status']) ?></td>
                        <td class="small"><?= !empty($h['approved_at']) ? formatThaiDateTime($h['approved_at'], true) : '-' ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= url('print/request/' . (int)$h['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark me-1">
                                <i class="fa-solid fa-print me-1"></i>ปริ้น
                            </a>
                            <?php if (!empty($h['document_pdf'])): ?>
                                <a href="<?= url($h['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                    <i class="fa-solid fa-file-pdf me-1"></i>PDF
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
