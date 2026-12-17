<?php
/**
 * @var array $docs
 */
$catMap = [
    'establishment' => ['label' => 'แบบฟอร์มขอจัดตั้งชมรมใหม่', 'badge' => 'bg-primary'],
    'renewal'       => ['label' => 'แบบฟอร์มขอต่ออายุชมรม', 'badge' => 'bg-success'],
    'other'         => ['label' => 'เอกสารอื่น ๆ', 'badge' => 'bg-secondary'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-file-pdf text-warning me-2"></i>จัดการแบบฟอร์มเอกสาร (จัดตั้ง / ต่ออายุชมรม)
        </h4>
        <p class="text-muted small m-0 mt-1">อัปโหลดไฟล์แบบฟอร์ม (.pdf, .doc, .docx) เพื่อให้ประธานชมรมและนักศึกษากดดาวน์โหลดไปใช้งาน</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('documents') ?>" target="_blank" class="btn btn-outline-primary rounded-pill px-3">
            <i class="fa-solid fa-eye me-1"></i> ดูหน้าดาวน์โหลด
        </a>
        <button class="btn btn-gold-custom rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addDocModal">
            <i class="fa-solid fa-upload me-1"></i> อัปโหลดแบบฟอร์มใหม่
        </button>
    </div>
</div>

<div class="card-custom p-4">
    <?php if (empty($docs)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-file-pdf fs-1 mb-3 opacity-50"></i>
            <p class="mb-2">ยังไม่มีไฟล์แบบฟอร์มที่อัปโหลด (ระบบมีแบบฟอร์มเปล่าพร้อมพิมพ์ให้ใช้งานแล้ว)</p>
            <button class="btn btn-gold-custom rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addDocModal">
                <i class="fa-solid fa-upload me-1"></i> อัปโหลดแบบฟอร์มแรก
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ชื่อเอกสาร</th>
                        <th>หมวดหมู่</th>
                        <th>ชื่อไฟล์</th>
                        <th>ผู้อัปโหลด / วันที่</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docs as $d): ?>
                        <?php $cat = $catMap[$d['category']] ?? $catMap['other']; ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-primary-custom"><?= e($d['title']) ?></div>
                                <?php if (!empty($d['description'])): ?>
                                    <small class="text-muted"><?= e($d['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $cat['badge'] ?>"><?= $cat['label'] ?></span></td>
                            <td><small class="font-monospace text-muted"><?= e($d['original_filename'] ?: basename($d['file_path'])) ?></small></td>
                            <td>
                                <div class="small"><?= e($d['uploader_name'] ?: '-') ?></div>
                                <small class="text-muted"><?= formatThaiDateTime($d['created_at'] ?? null) ?></small>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= url('documents/download/' . (int)$d['id']) ?>" class="btn btn-sm btn-outline-primary me-1" target="_blank">
                                    <i class="fa-solid fa-download me-1"></i>ดาวน์โหลด
                                </a>
                                <a href="<?= url('backoffice/documents/delete/' . (int)$d['id']) ?>" class="btn btn-sm btn-outline-danger" data-confirm="ยืนยันการลบไฟล์แบบฟอร์มนี้?">
                                    <i class="fa-solid fa-trash me-1"></i>ลบ
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: อัปโหลดแบบฟอร์ม -->
<div class="modal fade" id="addDocModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-upload me-2"></i>อัปโหลดแบบฟอร์มเอกสาร</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/documents/store') ?>" enctype="multipart/form-data">
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">หมวดหมู่แบบฟอร์ม <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="establishment">แบบฟอร์มขอจัดตั้งชมรมใหม่</option>
                            <option value="renewal">แบบฟอร์มขอต่ออายุชมรม</option>
                            <option value="other">เอกสาร / คู่มืออื่น ๆ</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ชื่อเอกสาร <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="เช่น แบบฟอร์มขอจัดตั้งชมรมใหม่ ประจำปีการศึกษา 2569" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">คำอธิบายเพิ่มเติม</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="ระบุคำแนะนำการใช้งานแบบฟอร์ม..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ไฟล์เอกสาร (.pdf, .doc, .docx) <span class="text-danger">*</span></label>
                        <input type="file" name="document_file" class="form-control" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">บันทึกและอัปโหลด</button>
                </div>
            </form>
        </div>
    </div>
</div>
