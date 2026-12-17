<?php
/**
 * @var array $req
 * @var array $advisors
 */
$isRenewal = $req['request_type'] === 'renewal';
$title = $isRenewal ? 'ใบคำขอต่ออายุชมรม' : 'ใบคำขอจัดตั้งชมรมใหม่';
$objs = !empty($req['objectives']) ? (json_decode($req['objectives'], true) ?: []) : [];
$statusMap = [
    'pending_advisor' => 'รออาจารย์ที่ปรึกษาตรวจสอบ',
    'pending_staff'   => 'รอเจ้าหน้าที่กองพัฒนานักศึกษาอนุมัติ',
    'approved'        => 'อนุมัติเรียบร้อยแล้ว',
    'correcting'      => 'ส่งกลับแก้ไขเอกสาร',
    'rejected'        => 'ไม่อนุมัติ',
];
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;"><?= $title ?> ประจำปีการศึกษา <?= e($req['academic_year']) ?></h4>
    <div style="font-size: 13px; color: #4b5563;">เลขที่คำขอ #<?= (int)$req['id'] ?> &bull; สถานะ: <strong><?= $statusMap[$req['status']] ?? e($req['status']) ?></strong></div>
</div>

<?php if (!empty($req['document_pdf'])): ?>
<div class="alert alert-light border d-flex justify-content-between align-items-center py-2 px-3 mb-3 no-print">
    <span class="small"><i class="fa-solid fa-file-pdf text-danger me-1"></i> เอกสารแนบ PDF: <strong><?= e(basename($req['document_pdf'])) ?></strong></span>
    <a href="<?= url($req['document_pdf']) ?>" target="_blank" class="btn btn-sm btn-danger">เปิด/พิมพ์ไฟล์ PDF แนบ</a>
</div>
<?php endif; ?>

<div class="info-box">
    <table class="w-100" style="font-size: 13.5px;">
        <tr>
            <td style="width: 28%; padding: 3px 0;"><strong>ชื่อชมรม:</strong></td>
            <td style="padding: 3px 0;"><?= e($req['club_name']) ?></td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>ประเภทคำขอ / ปีการศึกษา:</strong></td>
            <td style="padding: 3px 0;"><?= $title ?> (ปีการศึกษา <?= e($req['academic_year']) ?>)</td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>จำนวนรับสมาชิกสูงสุด:</strong></td>
            <td style="padding: 3px 0;"><?= (int)$req['max_members'] ?> คน</td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>ผู้ยื่นคำขอ:</strong></td>
            <td style="padding: 3px 0;"><?= e($req['proposer_name']) ?> (รหัสนักศึกษา: <?= e($req['proposer_student_id']) ?>)</td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>คณะ / สาขาวิชา / โทรศัพท์:</strong></td>
            <td style="padding: 3px 0;"><?= e($req['proposer_faculty'] ?: '-') ?> / <?= e($req['proposer_major'] ?: '-') ?> / โทร. <?= e($req['proposer_phone'] ?: '-') ?></td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>อาจารย์ที่ปรึกษาชมรม:</strong></td>
            <td style="padding: 3px 0;">
                <?php if (!empty($advisors)): ?>
                    <?= e(implode(', ', array_map(fn($a) => $a['name'], $advisors))) ?>
                <?php else: ?>
                    <?= e($req['advisor_user_name'] ?: $req['advisor_name'] ?: '-') ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0;"><strong>วันและเวลาที่ยื่นคำขอ:</strong></td>
            <td style="padding: 3px 0;"><?= formatThaiDateTime($req['created_at'] ?? null, true) ?></td>
        </tr>
    </table>
</div>

<div class="mb-3">
    <strong class="d-block mb-1" style="color: #0b2c5c;">รายละเอียดชมรม:</strong>
    <div style="border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; white-space: pre-wrap;"><?= e($req['description']) ?></div>
</div>

<?php if (!empty($objs)): ?>
<div class="mb-3">
    <strong class="d-block mb-1" style="color: #0b2c5c;">วัตถุประสงค์ของชมรม:</strong>
    <ol style="border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px 10px 28px; margin: 0;">
        <?php foreach ($objs as $o): ?>
            <li><?= e($o) ?></li>
        <?php endforeach; ?>
    </ol>
</div>
<?php endif; ?>

<strong class="d-block mb-2" style="color: #0b2c5c;">บันทึกประวัติการตรวจสอบและอนุมัติ:</strong>
<table class="table-print mb-3">
    <thead>
        <tr>
            <th style="width: 28%;">ขั้นตอนการพิจารณา</th>
            <th style="width: 25%;">ผู้พิจารณา</th>
            <th style="width: 22%;">วัน/เดือน/ปี และเวลา</th>
            <th>ความเห็น / หมายเหตุ</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>1. อาจารย์ที่ปรึกษาชมรม</strong></td>
            <td><?= e($req['advisor_reviewer_name'] ?: $req['advisor_user_name'] ?: $req['advisor_name'] ?: '-') ?></td>
            <td class="text-center"><?= formatThaiDateTime($req['advisor_reviewed_at'] ?? null, true) ?></td>
            <td><?= e($req['advisor_comment'] ?: (!empty($req['advisor_reviewed_at']) ? 'เห็นชอบและส่งต่อกองพัฒนานักศึกษา' : '-')) ?></td>
        </tr>
        <tr>
            <td><strong>2. เจ้าหน้าที่กองพัฒนานักศึกษา</strong></td>
            <td><?= e($req['approver_name'] ?: $req['staff_reviewer_name'] ?: '-') ?></td>
            <td class="text-center"><?= formatThaiDateTime($req['approved_at'] ?: ($req['staff_reviewed_at'] ?? null), true) ?></td>
            <td><?= e($req['staff_comment'] ?: ($req['status'] === 'approved' ? 'อนุมัติเรียบร้อยแล้ว' : '-')) ?></td>
        </tr>
    </tbody>
</table>

<div class="sig-grid">
    <div class="sig-box">
        <div>ผู้ยื่นคำขอ / ประธานชมรม</div>
        <div class="sig-line"></div>
        <div>(<?= e($req['proposer_name']) ?>)</div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>อาจารย์ที่ปรึกษาชมรม</div>
        <div class="sig-line"></div>
        <div>(<?= e($req['advisor_reviewer_name'] ?: $req['advisor_user_name'] ?: $req['advisor_name'] ?: '........................................') ?>)</div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>เจ้าหน้าที่กองพัฒนานักศึกษา</div>
        <div class="sig-line"></div>
        <div>(<?= e($req['approver_name'] ?: '........................................') ?>)</div>
        <div>วันที่ ........./........./...........</div>
    </div>
</div>
