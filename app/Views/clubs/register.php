<?php
/**
 * @var string|null $error
 * @var array|null $req
 * @var bool $isEdit
 * @var array $advisorsList
 * @var array $templates
 * @var string $currentAcademicYear
 */
$isEdit = $isEdit ?? false;
$req = $req ?? null;
$advisorsList = $advisorsList ?? [];
$templates = $templates ?? [];
?>
<div class="row justify-content-center">
    <div class="col-lg-9 col-md-10">
        <div class="card-custom shadow-lg border-0 overflow-hidden mb-5" style="border-radius: 20px;">
            <!-- Header Banner -->
            <div class="text-center text-white py-5 px-4 position-relative" style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-soft) 100%); border-bottom: 4px solid var(--accent-gold);">
                <span class="badge bg-warning text-dark rounded-pill px-3 py-2 mb-2 fw-bold">
                    ปีการศึกษา <?= e($currentAcademicYear ?? getCurrentAcademicYear()) ?>
                </span>
                <h2 class="fw-bold mb-2 text-white">
                    <?= $isEdit ? 'แก้ไขคำขอจัดตั้งชมรมใหม่' : 'ยื่นคำขอจัดตั้งชมรมใหม่' ?>
                </h2>
                <p class="mb-0 text-white-50">เอกสารคำขอต้องแนบไฟล์ PDF และผ่านการตรวจสอบจากอาจารย์ที่ปรึกษาก่อนส่งต่อเจ้าหน้าที่กองพัฒฯ</p>
            </div>

            <div class="p-4 p-md-5 bg-white">
                <!-- ขั้นตอนการทำงาน + ดาวน์โหลดแบบฟอร์ม -->
                <div class="alert alert-light border shadow-sm rounded-4 p-4 mb-4" style="border-left: 5px solid var(--primary-blue) !important;">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div>
                            <h6 class="fw-bold text-primary-custom mb-2">
                                <i class="fa-solid fa-list-check text-warning me-2"></i>ขั้นตอนการยื่นขอจัดตั้งชมรมใหม่
                            </h6>
                            <ol class="small text-muted mb-0 ps-3" style="line-height: 1.8;">
                                <li>ดาวน์โหลดแบบฟอร์มคำขอจัดตั้งชมรม กรอกและลงนามให้เรียบร้อยแล้วบันทึกเป็นไฟล์ <strong>PDF (.pdf)</strong></li>
                                <li>กรอกข้อมูลชมรม เลือกอาจารย์ที่ปรึกษา และแนบไฟล์เอกสาร PDF ด้านล่าง</li>
                                <li><strong>ขั้นตอนที่ 1:</strong> อาจารย์ที่ปรึกษาตรวจสอบเอกสารและกดอนุมัติส่งต่อให้เจ้าหน้าที่กองพัฒฯ</li>
                                <li><strong>ขั้นตอนที่ 2:</strong> เจ้าหน้าที่กองพัฒฯ อนุมัติ — รายชื่อชมรมจะขึ้นสู่หน้าเว็บไซต์โดยอัตโนมัติ</li>
                            </ol>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <a href="<?= url('documents/blank/establishment') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="fa-solid fa-print me-1"></i> แบบฟอร์มขอจัดตั้งชมรม (พร้อมพิมพ์)
                            </a>
                            <?php foreach ($templates as $tpl): ?>
                                <a href="<?= url('documents/download/' . (int)$tpl['id']) ?>" class="btn btn-sm btn-gold-custom rounded-pill px-3">
                                    <i class="fa-solid fa-file-arrow-down me-1"></i> <?= e($tpl['title']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if ($isEdit && $req): ?>
                    <?php
                        $returnMsg = ($req['returned_by_role'] === 'advisor') ? ($req['advisor_comment'] ?? '') : ($req['staff_comment'] ?? '');
                        $returnBy = ($req['returned_by_role'] === 'advisor') ? 'อาจารย์ที่ปรึกษาชมรม' : 'เจ้าหน้าที่กองพัฒนานักศึกษา';
                    ?>
                    <?php if ($returnMsg !== ''): ?>
                        <div class="alert alert-warning rounded-4 p-4 mb-4 border-warning">
                            <h6 class="fw-bold text-dark mb-1">
                                <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
                                แจ้งจุดแก้ไขจาก<?= $returnBy ?>:
                            </h6>
                            <div class="p-3 bg-white rounded-3 border mt-2 text-dark" style="white-space: pre-wrap;"><?= e($returnMsg) ?></div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger rounded-3 d-flex align-items-center mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= url('clubs/register') ?>" enctype="multipart/form-data">
                    <h5 class="fw-bold text-primary-custom border-bottom pb-2 mb-4">
                        <span class="badge bg-primary rounded-circle me-2">1</span>ข้อมูลชมรมและอาจารย์ที่ปรึกษา
                    </h5>

                    <div class="mb-4">
                        <label class="form-label fw-bold">ชื่อชมรมที่ต้องการจัดตั้ง <span class="text-danger">*</span></label>
                        <div class="field">
                            <input type="text" name="club_name" class="field__control" placeholder="เช่น ชมรมพัฒนาซอฟต์แวร์และนวัตกรรม" value="<?= $req ? e($req['club_name']) : '' ?>" required>
                            <i class="fa-solid fa-signature field__icon"></i>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">รายละเอียดและแนวทางการดำเนินกิจกรรมของชมรม <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control rounded-3 p-3" rows="4" placeholder="อธิบายรายละเอียดเบื้องต้นของชมรม..." required><?= $req ? e($req['description']) : '' ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">เลือกอาจารย์ที่ปรึกษาชมรม (ผู้ตรวจสอบเอกสารขั้นตอนแรก) <span class="text-danger">*</span></label>
                        <select name="advisor_id" class="form-select form-select-lg rounded-3" required>
                            <option value="">-- เลือกอาจารย์ที่ปรึกษาชมรม --</option>
                            <?php foreach ($advisorsList as $adv): ?>
                                <option value="<?= (int)$adv['id'] ?>" <?= ($req && (int)($req['advisor_id'] ?? 0) === (int)$adv['id']) ? 'selected' : '' ?>>
                                    <?= e($adv['name']) ?><?= !empty($adv['email']) ? ' (' . e($adv['email']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($advisorsList)): ?>
                            <div class="alert alert-warning mt-2 small mb-0">
                                <i class="fa-solid fa-circle-info me-1"></i> ยังไม่มีบัญชีอาจารย์ที่ปรึกษาในระบบ กรุณาแจ้งเจ้าหน้าที่กองพัฒนานักศึกษาเพิ่มบัญชีอาจารย์ที่ปรึกษาในเมนู "รายชื่อสมาชิก & ผู้ใช้งาน"
                            </div>
                        <?php else: ?>
                            <small class="text-muted d-block mt-1">* อาจารย์ที่ปรึกษาสามารถเพิ่มอาจารย์ที่ปรึกษาท่านอื่นเข้าร่วมชมรมได้ภายหลัง</small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">วัตถุประสงค์ของการจัดตั้งชมรม <span class="text-danger">*</span></label>
                        <div id="objectives-container">
                            <?php
                            $objs = [];
                            if ($req && !empty($req['objectives'])) {
                                $objs = json_decode($req['objectives'], true) ?: [];
                            }
                            if (empty($objs)) {
                                $objs = [''];
                            }
                            foreach ($objs as $index => $obj):
                            ?>
                                <div class="objective-row d-flex align-items-center mb-2 gap-2">
                                    <input type="text" name="objectives[]" class="form-control rounded-3 py-2" placeholder="ระบุวัตถุประสงค์ข้อที่ <?= $index + 1 ?>" value="<?= e($obj) ?>" required>
                                    <?php if ($index > 0): ?>
                                        <button type="button" class="btn btn-outline-danger btn-remove-objective">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" id="btn-add-objective" class="btn btn-sm btn-outline-primary rounded-pill mt-1">
                            <i class="fa-solid fa-plus me-1"></i> เพิ่มวัตถุประสงค์
                        </button>
                    </div>

                    <h5 class="fw-bold text-primary-custom border-bottom pb-2 mb-4 mt-5">
                        <span class="badge bg-primary rounded-circle me-2">2</span>แนบเอกสารคำขอจัดตั้งชมรม (ไฟล์ PDF เท่านั้น)
                    </h5>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">จำนวนรับสมาชิกสูงสุด (คน) <span class="text-danger">*</span></label>
                            <input type="number" name="max_members" class="form-control rounded-3 py-2" value="<?= $req ? (int)$req['max_members'] : 50 ?>" min="5" max="500" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">ไฟล์เอกสารคำขอจัดตั้งชมรม (.pdf) <span class="text-danger">*</span></label>
                            <input type="file" name="establishment_document" class="form-control rounded-3 py-2" accept="application/pdf,.pdf" <?= (!$isEdit || empty($req['document_pdf'])) ? 'required' : '' ?>>
                            <small class="text-muted">รองรับเฉพาะไฟล์ <strong>PDF (.pdf)</strong> ขนาดไม่เกิน 10MB</small>
                            <?php if ($req && !empty($req['document_pdf'])): ?>
                                <div class="mt-2">
                                    <a href="<?= url($req['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill">
                                        <i class="fa-solid fa-file-pdf me-1"></i> เปิดดูไฟล์ PDF เดิมที่แนบไว้
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary-custom border-bottom pb-2 mb-4 mt-5">
                        <span class="badge bg-primary rounded-circle me-2">3</span>รูปโลโก้ และ QR Code กลุ่มไลน์ชมรม (ไม่บังคับในขั้นแรก)
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">โลโก้ชมรม (JPG/PNG)</label>
                            <input type="file" name="logo" class="form-control rounded-3" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">QR Code กลุ่มไลน์ชมรม (จะแสดงให้เฉพาะนักศึกษาที่สมัครแล้วเท่านั้น)</label>
                            <input type="file" name="qr_code" class="form-control rounded-3" accept="image/*">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-4 mt-4">
                        <a href="<?= $isEdit ? url('clubs/register') : url('clubs') ?>" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับ
                        </a>
                        <button type="submit" class="btn btn-gold-custom rounded-pill px-5 py-2 fw-bold shadow-sm">
                            <i class="fa-solid fa-paper-plane me-2"></i><?= $isEdit ? 'บันทึกการแก้ไขและส่งตรวจสอบใหม่' : 'ยื่นคำขอจัดตั้งชมรม' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btn-add-objective').addEventListener('click', function() {
    const container = document.getElementById('objectives-container');
    const newIndex = container.getElementsByClassName('objective-row').length + 1;
    const div = document.createElement('div');
    div.className = 'objective-row d-flex align-items-center mb-2 gap-2';
    div.innerHTML = `
        <input type="text" name="objectives[]" class="form-control rounded-3 py-2" placeholder="ระบุวัตถุประสงค์ข้อที่ ${newIndex}" required>
        <button type="button" class="btn btn-outline-danger btn-remove-objective"><i class="fa-solid fa-trash-can"></i></button>
    `;
    container.appendChild(div);
    div.querySelector('.btn-remove-objective').addEventListener('click', function() {
        div.remove();
    });
});
document.querySelectorAll('.btn-remove-objective').forEach(btn => {
    btn.addEventListener('click', function() {
        this.closest('.objective-row').remove();
    });
});
</script>
