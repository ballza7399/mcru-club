<?php
/**
 * @var array $establishmentDocs
 * @var array $renewalDocs
 * @var array $otherDocs
 */
?>
<div class="text-center text-white py-5 px-4 mb-5 rounded-4" style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-soft) 100%); border-bottom: 4px solid var(--accent-gold);">
    <span class="badge bg-warning text-dark rounded-pill px-3 py-2 mb-2 fw-bold">DOCUMENT TEMPLATES</span>
    <h1 class="fw-bold text-white mb-2">ดาวน์โหลดแบบฟอร์มเอกสารชมรม</h1>
    <p class="text-white-50 mb-0">แบบฟอร์มคำขอจัดตั้งชมรมใหม่ แบบฟอร์มขอต่ออายุชมรม และเอกสารประกอบสำหรับยื่นผ่านระบบ</p>
</div>

<div class="row g-4 mb-5">
    <!-- หมวดที่ 1: จัดตั้งชมรมใหม่ -->
    <div class="col-lg-6">
        <div class="card-custom p-4 h-100">
            <h5 class="fw-bold text-primary-custom border-bottom pb-3 mb-3">
                <i class="fa-solid fa-file-circle-plus text-warning me-2"></i>แบบฟอร์มขอจัดตั้งชมรมใหม่
            </h5>

            <!-- แบบฟอร์มพร้อมพิมพ์ของระบบ -->
            <div class="p-3 bg-light rounded-3 border mb-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold text-dark"><i class="fa-solid fa-print text-primary me-2"></i>แบบฟอร์มคำขอจัดตั้งชมรมใหม่ (แบบมาตรฐานพร้อมพิมพ์/PDF)</div>
                    <small class="text-muted">สามารถกดพิมพ์หรือบันทึกเป็น PDF เพื่อลงนามอาจารย์ที่ปรึกษาและแนบส่งในระบบ</small>
                </div>
                <a href="<?= url('documents/blank/establishment') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 text-nowrap">
                    <i class="fa-solid fa-print me-1"></i> เปิด/พิมพ์
                </a>
            </div>

            <?php foreach ($establishmentDocs as $doc): ?>
                <div class="p-3 bg-white rounded-3 border mb-2 d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold text-primary-custom"><i class="fa-solid fa-file-pdf text-danger me-2"></i><?= e($doc['title']) ?></div>
                        <?php if (!empty($doc['description'])): ?>
                            <small class="text-muted d-block"><?= e($doc['description']) ?></small>
                        <?php endif; ?>
                    </div>
                    <a href="<?= url('documents/download/' . (int)$doc['id']) ?>" class="btn btn-sm btn-gold-custom rounded-pill px-3 text-nowrap">
                        <i class="fa-solid fa-download me-1"></i> ดาวน์โหลด
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- หมวดที่ 2: ต่ออายุชมรม -->
    <div class="col-lg-6">
        <div class="card-custom p-4 h-100">
            <h5 class="fw-bold text-primary-custom border-bottom pb-3 mb-3">
                <i class="fa-solid fa-rotate text-success me-2"></i>แบบฟอร์มขอต่ออายุชมรม
            </h5>

            <!-- แบบฟอร์มพร้อมพิมพ์ของระบบ -->
            <div class="p-3 bg-light rounded-3 border mb-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold text-dark"><i class="fa-solid fa-print text-success me-2"></i>แบบฟอร์มคำขอต่ออายุชมรมประจำปีการศึกษา (พร้อมพิมพ์/PDF)</div>
                    <small class="text-muted">สำหรับชมรมเดิมใช้ยื่นต่ออายุประจำปีการศึกษาใหม่ผ่านอาจารย์ที่ปรึกษา</small>
                </div>
                <a href="<?= url('documents/blank/renewal') ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3 text-nowrap">
                    <i class="fa-solid fa-print me-1"></i> เปิด/พิมพ์
                </a>
            </div>

            <?php foreach ($renewalDocs as $doc): ?>
                <div class="p-3 bg-white rounded-3 border mb-2 d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold text-primary-custom"><i class="fa-solid fa-file-pdf text-danger me-2"></i><?= e($doc['title']) ?></div>
                        <?php if (!empty($doc['description'])): ?>
                            <small class="text-muted d-block"><?= e($doc['description']) ?></small>
                        <?php endif; ?>
                    </div>
                    <a href="<?= url('documents/download/' . (int)$doc['id']) ?>" class="btn btn-sm btn-gold-custom rounded-pill px-3 text-nowrap">
                        <i class="fa-solid fa-download me-1"></i> ดาวน์โหลด
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($otherDocs)): ?>
    <div class="col-12">
        <div class="card-custom p-4">
            <h5 class="fw-bold text-primary-custom border-bottom pb-3 mb-3">
                <i class="fa-solid fa-folder-open text-primary me-2"></i>เอกสารและคู่มืออื่น ๆ
            </h5>
            <div class="row g-3">
                <?php foreach ($otherDocs as $doc): ?>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold text-dark"><?= e($doc['title']) ?></div>
                                <?php if (!empty($doc['description'])): ?>
                                    <small class="text-muted"><?= e($doc['description']) ?></small>
                                <?php endif; ?>
                            </div>
                            <a href="<?= url('documents/download/' . (int)$doc['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 text-nowrap">
                                <i class="fa-solid fa-download me-1"></i> ดาวน์โหลด
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
