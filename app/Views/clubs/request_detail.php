<?php
/**
 * @var array $req
 * @var array $advisors
 * @var bool $canAdvisorAct
 * @var bool $canStaffAct
 * @var string $role
 */
$isRenewal = $req['request_type'] === 'renewal';
$typeLabel = $isRenewal ? 'คำขอต่ออายุชมรม' : 'คำขอจัดตั้งชมรมใหม่';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= url('backoffice/clubs/requests') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับรายการคำขอ
    </a>
    <div class="d-flex gap-2">
        <a href="<?= url('print/request/' . (int)$req['id']) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นใบคำขอและประวัติอนุมัติ
        </a>
        <?php if (!empty($req['document_pdf'])): ?>
            <a href="<?= url($req['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-danger rounded-pill px-3">
                <i class="fa-solid fa-file-pdf me-1"></i> เปิด/ปริ้นไฟล์ PDF แนบ
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <span class="badge <?= $isRenewal ? 'bg-info text-dark' : 'bg-warning text-dark' ?> mb-1 px-3 py-1">
            <?= $typeLabel ?> &bull; ปีการศึกษา <?= e($req['academic_year']) ?>
        </span>
        <h4 class="text-primary-custom fw-bold m-0"><?= e($req['club_name']) ?></h4>
    </div>
    <div><?= renderRequestStatusBadge($req['status']) ?></div>
</div>

<!-- แถบแสดงเวลาการพิจารณา (อาจารย์ที่ปรึกษา -> เจ้าหน้าที่กองพัฒฯ) -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-custom p-3 h-100">
            <small class="text-muted fw-bold d-block mb-1"><i class="fa-solid fa-paper-plane text-primary me-1"></i> 1. ผู้ยื่นคำขอ</small>
            <div class="fw-bold text-dark"><?= e($req['proposer_name']) ?> (<?= e($req['proposer_student_id']) ?>)</div>
            <small class="text-muted">ยื่นเมื่อ: <?= formatThaiDateTime($req['created_at'] ?? null, true) ?></small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 h-100 <?= !empty($req['advisor_reviewed_at']) ? 'border-success' : '' ?>">
            <small class="text-muted fw-bold d-block mb-1"><i class="fa-solid fa-chalkboard-user text-warning me-1"></i> 2. การพิจารณาอาจารย์ที่ปรึกษา</small>
            <div class="fw-bold text-dark"><?= e($req['advisor_reviewer_name'] ?: $req['advisor_user_name'] ?: $req['advisor_name'] ?: '-') ?></div>
            <?php if (!empty($req['advisor_reviewed_at'])): ?>
                <small class="text-success fw-bold">พิจารณาเมื่อ: <?= formatThaiDateTime($req['advisor_reviewed_at'], true) ?></small>
            <?php else: ?>
                <small class="text-warning">รออาจารย์ที่ปรึกษาตรวจสอบ</small>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 h-100 <?= $req['status'] === 'approved' ? 'border-success bg-success-subtle' : '' ?>">
            <small class="text-muted fw-bold d-block mb-1"><i class="fa-solid fa-building-columns text-success me-1"></i> 3. การอนุมัติเจ้าหน้าที่กองพัฒฯ</small>
            <?php if ($req['status'] === 'approved' && !empty($req['approved_at'])): ?>
                <div class="fw-bold text-success"><?= e($req['approver_name'] ?: 'เจ้าหน้าที่กองพัฒนานักศึกษา') ?></div>
                <small class="text-success fw-bold">อนุมัติเมื่อ: <?= formatThaiDateTime($req['approved_at'], true) ?></small>
            <?php elseif (!empty($req['staff_reviewed_at'])): ?>
                <div class="fw-bold text-dark"><?= e($req['staff_reviewer_name'] ?: '-') ?></div>
                <small class="text-muted">พิจารณาเมื่อ: <?= formatThaiDateTime($req['staff_reviewed_at'], true) ?></small>
            <?php else: ?>
                <div class="text-muted small">รอการอนุมัติจากเจ้าหน้าที่กองพัฒฯ</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($req['advisor_comment'])): ?>
    <div class="alert alert-light border-start border-4 border-warning shadow-sm mb-3">
        <strong class="text-dark"><i class="fa-solid fa-comment-dots text-warning me-1"></i> ความเห็น/จุดแก้ไขจากอาจารย์ที่ปรึกษา:</strong>
        <div class="mt-1" style="white-space: pre-wrap;"><?= e($req['advisor_comment']) ?></div>
    </div>
<?php endif; ?>

<?php if (!empty($req['staff_comment'])): ?>
    <div class="alert alert-light border-start border-4 border-primary shadow-sm mb-3">
        <strong class="text-dark"><i class="fa-solid fa-comment-dots text-primary me-1"></i> ความเห็น/จุดแก้ไขจากเจ้าหน้าที่กองพัฒนานักศึกษา:</strong>
        <div class="mt-1" style="white-space: pre-wrap;"><?= e($req['staff_comment']) ?></div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- ฝั่งซ้าย: รายละเอียด + พรีวิวเอกสาร PDF -->
    <div class="col-lg-7">
        <div class="card-custom p-4 mb-4">
            <h5 class="fw-bold text-primary-custom mb-3 pb-2 border-bottom">
                <i class="fa-solid fa-circle-info me-2"></i>รายละเอียดชมรมตามคำขอ
            </h5>
            <div class="mb-3">
                <label class="text-muted small fw-bold">รายละเอียดชมรม</label>
                <div class="p-3 bg-light rounded-3 border" style="white-space: pre-wrap;"><?= e($req['description']) ?></div>
            </div>
            <?php $objs = !empty($req['objectives']) ? (json_decode($req['objectives'], true) ?: []) : []; ?>
            <?php if (!empty($objs)): ?>
                <div class="mb-3">
                    <label class="text-muted small fw-bold">วัตถุประสงค์</label>
                    <ol class="mb-0 bg-light p-3 ps-4 rounded-3 border">
                        <?php foreach ($objs as $o): ?>
                            <li><?= e($o) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <small class="text-muted d-block">จำนวนรับสมาชิกสูงสุด</small>
                        <strong class="text-primary-custom fs-5"><?= (int)$req['max_members'] ?> คน</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <small class="text-muted d-block">ข้อมูลผู้ยื่นคำขอ</small>
                        <strong class="text-dark"><?= e($req['proposer_name']) ?></strong>
                        <div class="small text-muted"><?= e($req['proposer_faculty'] ?: '-') ?> / <?= e($req['proposer_major'] ?: '-') ?></div>
                        <div class="small text-muted">โทร: <?= e($req['proposer_phone'] ?: '-') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- พรีวิวไฟล์เอกสาร PDF แนบในหน้าเดียว -->
        <div class="card-custom p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
                <h5 class="fw-bold text-primary-custom m-0">
                    <i class="fa-solid fa-file-pdf text-danger me-2"></i>เอกสารแนบ (PDF)
                </h5>
                <?php if (!empty($req['document_pdf'])): ?>
                    <div class="d-flex gap-2">
                        <a href="<?= url($req['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                            <i class="fa-solid fa-up-right-from-square me-1"></i> เปิดเต็มจอ / ปริ้น PDF
                        </a>
                        <a href="<?= url($req['document_pdf']) ?>" download class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            <i class="fa-solid fa-download me-1"></i> ดาวน์โหลด
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($req['document_pdf'])): ?>
                <div class="ratio" style="--bs-aspect-ratio: 120%; border: 1px solid var(--border); border-radius: 12px; overflow: hidden;">
                    <iframe src="<?= url($req['document_pdf']) ?>" title="PDF Preview" style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-muted bg-light rounded-3 border">ไม่ได้แนบไฟล์เอกสาร PDF</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ฝั่งขวา: แผงพิจารณาอนุมัติ / ส่งกลับแก้ไข + สื่อชมรม -->
    <div class="col-lg-5">
        <!-- แผงพิจารณาอนุมัติ / แก้ไข -->
        <div class="card-custom p-4 mb-4" style="border-top: 4px solid var(--accent-gold) !important;">
            <h5 class="fw-bold text-primary-custom mb-3">
                <i class="fa-solid fa-gavel text-warning me-2"></i>พิจารณาตรวจสอบเอกสาร
            </h5>

            <?php if ($canAdvisorAct): ?>
                <div class="alert alert-warning small mb-3">
                    <strong>ขั้นตอนที่ 1 (อาจารย์ที่ปรึกษา):</strong> กรุณาตรวจสอบเอกสาร PDF ด้านซ้าย หากถูกต้องกด <strong>"อนุมัติส่งต่อกองพัฒฯ"</strong> หรือระบุจุดแก้ไขแล้วกด <strong>"ส่งกลับแก้ไข"</strong>
                </div>
                <form method="POST" action="<?= url('backoffice/clubs/requests/action') ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                    <input type="hidden" id="review-action" name="action" value="">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">กล่องข้อความแจ้งจุดแก้ไข / ความเห็นของอาจารย์ที่ปรึกษา</label>
                        <div class="field">
                            <textarea name="comment" class="field__control pt-3" rows="4" style="height: auto;" placeholder="ระบุจุดที่ต้องแก้ไข (จำเป็นหากกดส่งกลับแก้ไข) หรือความเห็นประกอบการอนุมัติ..."></textarea>
                            <i class="fa-solid fa-comment-dots field__icon" style="top: 22px;"></i>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success py-2 fw-bold"
                                onclick="document.getElementById('review-action').value='advisor_approve'; this.form.setAttribute('data-confirm', 'ยืนยันอนุมัติเอกสารนี้และส่งต่อให้เจ้าหน้าที่กองพัฒนานักศึกษาพิจารณา?'); this.form.setAttribute('data-confirm-color', '#198754');">
                            <i class="fa-solid fa-circle-check me-1"></i> อนุมัติ (ส่งต่อให้เจ้าหน้าที่กองพัฒฯ)
                        </button>
                        <button type="submit" class="btn btn-warning text-dark py-2 fw-bold"
                                onclick="document.getElementById('review-action').value='advisor_correct'; this.form.setAttribute('data-confirm', 'ยืนยันส่งกลับแก้ไข? (ต้องระบุข้อความแจ้งจุดแก้ไขด้านบน)'); this.form.setAttribute('data-confirm-color', '#f59e0b');">
                            <i class="fa-solid fa-pen-to-square me-1"></i> ส่งกลับแก้ไข
                        </button>
                    </div>
                </form>

            <?php elseif ($canStaffAct): ?>
                <div class="alert alert-primary small mb-3">
                    <strong>ขั้นตอนที่ 2 (เจ้าหน้าที่กองพัฒฯ):</strong> เอกสารผ่านอาจารย์ที่ปรึกษาแล้ว เมื่อกด <strong>"อนุมัติ"</strong> รายชื่อชมรมจะขึ้นสู่หน้าเว็บไซต์โดยอัตโนมัติพร้อมบันทึกวัน-เวลาอนุมัติ
                </div>
                <form method="POST" action="<?= url('backoffice/clubs/requests/action') ?>">
                    <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                    <input type="hidden" id="review-action" name="action" value="">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">กล่องข้อความแจ้งจุดแก้ไข / หมายเหตุการอนุมัติ</label>
                        <div class="field">
                            <textarea name="comment" class="field__control pt-3" rows="4" style="height: auto;" placeholder="ระบุข้อความแจ้งจุดแก้ไข (จำเป็นหากส่งกลับแก้ไข/ไม่อนุมัติ) หรือหมายเหตุ..."></textarea>
                            <i class="fa-solid fa-comment-dots field__icon" style="top: 22px;"></i>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-success py-2 fw-bold"
                                onclick="document.getElementById('review-action').value='staff_approve'; this.form.setAttribute('data-confirm', 'ยืนยันอนุมัติ<?= $typeLabel ?>นี้? รายชื่อชมรมจะเผยแพร่ขึ้นหน้าเว็บไซต์อัตโนมัติทันที'); this.form.setAttribute('data-confirm-color', '#198754');">
                            <i class="fa-solid fa-circle-check me-1"></i> อนุมัติ (ขึ้นหน้าเว็บอัตโนมัติ)
                        </button>
                        <button type="submit" class="btn btn-warning text-dark py-2 fw-bold"
                                onclick="document.getElementById('review-action').value='staff_correct'; this.form.setAttribute('data-confirm', 'ยืนยันส่งกลับให้ผู้ยื่นแก้ไขเอกสาร? (ต้องกรอกจุดแก้ไขด้านบน)'); this.form.setAttribute('data-confirm-color', '#f59e0b');">
                            <i class="fa-solid fa-pen-to-square me-1"></i> ส่งกลับแก้ไข
                        </button>
                        <button type="submit" class="btn btn-outline-danger py-2"
                                onclick="document.getElementById('review-action').value='staff_reject'; this.form.setAttribute('data-confirm', 'ยืนยันไม่อนุมัติคำขอนี้? (ต้องระบุเหตุผลด้านบน)'); this.form.setAttribute('data-confirm-color', '#dc3545');">
                            <i class="fa-solid fa-circle-xmark me-1"></i> ไม่อนุมัติ
                        </button>
                    </div>
                </form>

            <?php elseif ($req['status'] === 'pending_advisor' && $role === 'staff'): ?>
                <div class="alert alert-warning mb-0 small">
                    <i class="fa-solid fa-lock me-1"></i> คำขอนี้กำลังรอ <strong>อาจารย์ที่ปรึกษา (<?= e($req['advisor_user_name'] ?: $req['advisor_name'] ?: '-') ?>)</strong> ตรวจสอบและอนุมัติก่อน จึงจะสามารถดำเนินการในส่วนของเจ้าหน้าที่กองพัฒฯ ได้
                </div>
            <?php elseif ($req['status'] === 'approved'): ?>
                <div class="alert alert-success mb-0">
                    <div class="fw-bold"><i class="fa-solid fa-circle-check me-1"></i> อนุมัติเรียบร้อยแล้ว</div>
                    <div class="small mt-1">วันที่อนุมัติ: <strong><?= formatThaiDateTime($req['approved_at'] ?? null, true) ?></strong></div>
                    <div class="small">ผู้อนุมัติ: <strong><?= e($req['approver_name'] ?: '-') ?></strong></div>
                    <?php if (!empty($req['club_id'])): ?>
                        <a href="<?= url('clubs/detail/' . (int)$req['club_id']) ?>" target="_blank" class="btn btn-sm btn-success rounded-pill mt-2">
                            <i class="fa-solid fa-globe me-1"></i> เปิดดูหน้าชมรมบนเว็บ
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary mb-0 small">
                    สถานะปัจจุบันไม่สามารถดำเนินการได้ในขณะนี้ (<?= strip_tags(renderRequestStatusBadge($req['status'])) ?>)
                </div>
            <?php endif; ?>
        </div>

        <!-- โลโก้และ QR Code -->
        <div class="card-custom p-4 text-center">
            <h6 class="fw-bold text-primary-custom text-start mb-3 pb-2 border-bottom">
                <i class="fa-regular fa-image me-2"></i>โลโก้ & QR Code กลุ่มไลน์
            </h6>
            <div class="row g-3">
                <div class="col-6">
                    <small class="text-muted d-block mb-2">โลโก้ชมรม</small>
                    <?php if (assetExists($req['club_logo'])): ?>
                        <img src="<?= asset($req['club_logo']) ?>" class="img-thumbnail rounded-circle" style="width:100px;height:100px;object-fit:cover;" alt="Logo">
                    <?php else: ?>
                        <div class="mx-auto rounded-circle bg-light border d-flex align-items-center justify-content-center" style="width:100px;height:100px;"><i class="fa-solid fa-image text-muted"></i></div>
                    <?php endif; ?>
                </div>
                <div class="col-6">
                    <small class="text-muted d-block mb-2">QR Code กลุ่มไลน์</small>
                    <?php if (assetExists($req['qr_code'])): ?>
                        <img src="<?= asset($req['qr_code']) ?>" class="img-thumbnail rounded" style="width:100px;height:100px;object-fit:cover;" alt="QR">
                    <?php else: ?>
                        <div class="mx-auto rounded bg-light border d-flex align-items-center justify-content-center" style="width:100px;height:100px;"><i class="fa-solid fa-qrcode text-muted"></i></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
