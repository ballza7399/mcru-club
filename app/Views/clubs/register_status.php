<?php
/**
 * @var array $req
 */
$status = $req['status'];
?>
<div class="row justify-content-center">
    <div class="col-lg-9 col-md-10">
        <div class="card-custom shadow-lg border-0 overflow-hidden mb-5" style="border-radius: 20px;">
            <div class="text-center text-white py-5 px-4" style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-soft) 100%); border-bottom: 4px solid var(--accent-gold);">
                <span class="badge bg-warning text-dark rounded-pill px-3 py-2 mb-2 fw-bold">
                    ปีการศึกษา <?= e($req['academic_year']) ?>
                </span>
                <h2 class="fw-bold mb-2 text-white">สถานะคำขอจัดตั้งชมรมใหม่</h2>
                <p class="mb-0 text-white-50">ติดตามขั้นตอนการพิจารณาจากอาจารย์ที่ปรึกษาและเจ้าหน้าที่กองพัฒนานักศึกษา</p>
            </div>

            <div class="p-4 p-md-5 bg-white">
                <!-- ข้อมูลสรุปคำขอ -->
                <div class="p-4 bg-light rounded-4 border mb-4 d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <small class="text-muted fw-bold">ชื่อชมรมที่เสนอขอจัดตั้ง</small>
                        <h4 class="fw-bold text-primary-custom mb-1"><?= e($req['club_name']) ?></h4>
                        <div class="small text-muted">
                            <i class="fa-solid fa-chalkboard-user me-1 text-primary"></i>อาจารย์ที่ปรึกษา: <strong><?= e($req['advisor_user_name'] ?: $req['advisor_name'] ?: '-') ?></strong>
                            &nbsp;|&nbsp;
                            <i class="fa-regular fa-clock me-1 text-primary"></i>ยื่นคำขอเมื่อ: <strong><?= formatThaiDateTime($req['created_at'] ?? null, true) ?></strong>
                        </div>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-2">
                        <?= renderRequestStatusBadge($status) ?>
                        <div class="d-flex gap-2">
                            <a href="<?= url('print/request/' . (int)$req['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                <i class="fa-solid fa-print me-1"></i> ปริ้นใบคำขอ
                            </a>
                            <?php if (!empty($req['document_pdf'])): ?>
                                <a href="<?= url($req['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    <i class="fa-solid fa-file-pdf me-1"></i> เปิด/ปริ้น PDF แนบ
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Stepper 4 ขั้นตอน -->
                <div class="row g-3 text-center mb-4">
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 border bg-success-subtle border-success h-100">
                            <div class="fs-4 text-success mb-1"><i class="fa-solid fa-circle-check"></i></div>
                            <div class="fw-bold small">1. ยื่นคำขอ + PDF</div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= formatThaiDateTime($req['created_at'] ?? null) ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <?php
                            $step2Class = match (true) {
                                in_array($status, ['pending_staff', 'approved'], true) => 'bg-success-subtle border-success',
                                $status === 'pending_advisor' => 'bg-warning-subtle border-warning',
                                $status === 'correcting' && $req['returned_by_role'] === 'advisor' => 'bg-danger-subtle border-danger',
                                default => 'bg-light'
                            };
                        ?>
                        <div class="p-3 rounded-4 border <?= $step2Class ?> h-100">
                            <div class="fs-4 mb-1">
                                <?php if (in_array($status, ['pending_staff', 'approved'], true)): ?>
                                    <i class="fa-solid fa-circle-check text-success"></i>
                                <?php else: ?>
                                    <i class="fa-solid fa-user-tie text-warning"></i>
                                <?php endif; ?>
                            </div>
                            <div class="fw-bold small">2. อาจารย์ที่ปรึกษาตรวจ</div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <?= !empty($req['advisor_reviewed_at']) ? formatThaiDateTime($req['advisor_reviewed_at']) : 'รอตรวจสอบ' ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <?php
                            $step3Class = match (true) {
                                $status === 'approved' => 'bg-success-subtle border-success',
                                $status === 'pending_staff' => 'bg-warning-subtle border-warning',
                                $status === 'correcting' && $req['returned_by_role'] === 'staff' => 'bg-danger-subtle border-danger',
                                $status === 'rejected' => 'bg-danger-subtle border-danger',
                                default => 'bg-light'
                            };
                        ?>
                        <div class="p-3 rounded-4 border <?= $step3Class ?> h-100">
                            <div class="fs-4 mb-1">
                                <?php if ($status === 'approved'): ?>
                                    <i class="fa-solid fa-circle-check text-success"></i>
                                <?php elseif ($status === 'rejected'): ?>
                                    <i class="fa-solid fa-circle-xmark text-danger"></i>
                                <?php else: ?>
                                    <i class="fa-solid fa-building-columns text-primary"></i>
                                <?php endif; ?>
                            </div>
                            <div class="fw-bold small">3. กองพัฒฯ อนุมัติ</div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <?= !empty($req['approved_at']) ? formatThaiDateTime($req['approved_at']) : ($status === 'pending_staff' ? 'รอพิจารณา' : '-') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-4 border <?= $status === 'approved' ? 'bg-success-subtle border-success' : 'bg-light' ?> h-100">
                            <div class="fs-4 mb-1">
                                <i class="fa-solid fa-globe <?= $status === 'approved' ? 'text-success' : 'text-muted' ?>"></i>
                            </div>
                            <div class="fw-bold small">4. ขึ้นหน้าเว็บอัตโนมัติ</div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <?= $status === 'approved' ? 'เปิดรับสมัครแล้ว' : 'รอการอนุมัติ' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- รายละเอียดตามสถานะ -->
                <?php if ($status === 'pending_advisor'): ?>
                    <div class="alert alert-warning rounded-4 p-4">
                        <h6 class="fw-bold"><i class="fa-solid fa-hourglass-half me-2"></i>อยู่ระหว่างรออาจารย์ที่ปรึกษาตรวจสอบเอกสาร</h6>
                        <p class="mb-0 small">เมื่ออาจารย์ที่ปรึกษาตรวจสอบและกดเห็นชอบแล้ว เอกสารจะถูกส่งต่อให้เจ้าหน้าที่กองพัฒนานักศึกษาพิจารณาอนุมัติโดยอัตโนมัติ</p>
                    </div>
                <?php elseif ($status === 'pending_staff'): ?>
                    <div class="alert alert-info rounded-4 p-4">
                        <h6 class="fw-bold"><i class="fa-solid fa-paper-plane me-2"></i>อาจารย์ที่ปรึกษาเห็นชอบแล้ว — รอเจ้าหน้าที่กองพัฒนานักศึกษาอนุมัติ</h6>
                        <p class="mb-0 small">
                            อาจารย์ที่ปรึกษา (<?= e($req['advisor_reviewer_name'] ?? '-') ?>) อนุมัติส่งต่อเมื่อ <?= formatThaiDateTime($req['advisor_reviewed_at'] ?? null, true) ?>
                        </p>
                    </div>
                <?php elseif ($status === 'correcting'): ?>
                    <?php
                        $commentText = ($req['returned_by_role'] === 'advisor') ? ($req['advisor_comment'] ?? '') : ($req['staff_comment'] ?? '');
                        $who = ($req['returned_by_role'] === 'advisor') ? 'อาจารย์ที่ปรึกษา' : 'เจ้าหน้าที่กองพัฒนานักศึกษา';
                    ?>
                    <div class="alert alert-warning border-warning rounded-4 p-4">
                        <h6 class="fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>คำขอถูกส่งกลับให้แก้ไขโดย<?= $who ?></h6>
                        <div class="p-3 bg-white rounded-3 border my-3" style="white-space: pre-wrap;"><?= e($commentText ?: 'กรุณาตรวจสอบและแก้ไขข้อมูล/เอกสาร PDF') ?></div>
                        <a href="<?= url('clubs/register?edit=1') ?>" class="btn btn-gold-custom rounded-pill px-4 fw-bold">
                            <i class="fa-solid fa-pen me-1"></i> แก้ไขข้อมูลและแนบเอกสาร PDF ใหม่
                        </a>
                    </div>
                <?php elseif ($status === 'approved'): ?>
                    <div class="alert alert-success rounded-4 p-4">
                        <h5 class="fw-bold text-success mb-2"><i class="fa-solid fa-circle-check me-2"></i>อนุมัติจัดตั้งชมรมเรียบร้อยแล้ว!</h5>
                        <p class="mb-2 small">
                            อนุมัติโดย: <strong><?= e($req['approver_name'] ?? 'เจ้าหน้าที่กองพัฒนานักศึกษา') ?></strong>
                            เมื่อวันที่ <strong><?= formatThaiDateTime($req['approved_at'] ?? null, true) ?></strong>
                        </p>
                        <p class="mb-3 small text-muted">รายชื่อชมรมของคุณได้แสดงขึ้นสู่หน้าเว็บไซต์โดยอัตโนมัติ และคุณได้รับสิทธิ์ประธานชมรมเรียบร้อยแล้ว</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= url('cluboffice') ?>" class="btn btn-success rounded-pill px-4">
                                <i class="fa-solid fa-house-laptop me-1"></i> เข้าสู่ระบบจัดการชมรม (ClubOffice)
                            </a>
                            <?php if (!empty($req['club_id'])): ?>
                                <a href="<?= url('clubs/detail/' . (int)$req['club_id']) ?>" class="btn btn-outline-primary rounded-pill px-4">
                                    <i class="fa-solid fa-globe me-1"></i> ดูหน้าชมรมบนเว็บไซต์
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: // rejected ?>
                    <div class="alert alert-danger rounded-4 p-4">
                        <h6 class="fw-bold"><i class="fa-solid fa-circle-xmark me-2"></i>คำขอจัดตั้งชมรมไม่ผ่านการอนุมัติ</h6>
                        <div class="p-3 bg-white rounded-3 border my-3" style="white-space: pre-wrap;"><?= e($req['staff_comment'] ?: 'ไม่ระบุเหตุผล') ?></div>
                        <a href="<?= url('clubs/register/reset') ?>" class="btn btn-danger rounded-pill px-4" onclick="return confirm('ยืนยันล้างประวัติคำขอนี้เพื่อยื่นจัดตั้งใหม่?')">
                            <i class="fa-solid fa-rotate-left me-1"></i> ยื่นคำขอจัดตั้งใหม่อีกครั้ง
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
