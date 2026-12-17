<?php
/**
 * @var array $clubs
 * @var string $academicYear
 */
$totalMembersAll = 0;
foreach ($clubs as $c) {
    $totalMembersAll += (int)$c['member_count'];
}
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;">สรุปรายชื่อชมรมนักศึกษา ประจำปีการศึกษา <?= e($academicYear) ?></h4>
    <div style="font-size: 13px; color: #4b5563;">
        จำนวนชมรมทั้งหมด <strong><?= count($clubs) ?></strong> ชมรม &bull; จำนวนการสมัครสมาชิกรวม <strong><?= $totalMembersAll ?></strong> รายการ
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 40px;">ลำดับ</th>
            <th>ชื่อชมรม</th>
            <th style="width: 150px;">ประธานชมรม</th>
            <th style="width: 160px;">อาจารย์ที่ปรึกษา</th>
            <th style="width: 75px;">สมาชิก (คน)</th>
            <th style="width: 135px;">วัน-เวลาที่อนุมัติ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($clubs as $i => $c): ?>
            <?php $appr = $c['req_approved_at'] ?: $c['club_approved_at']; ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><strong><?= e($c['club_name']) ?></strong></td>
                <td>
                    <?= e($c['pres_name'] ?: '-') ?>
                    <?php if (!empty($c['pres_student_id'])): ?><div style="font-size: 11px;"><?= e($c['pres_student_id']) ?></div><?php endif; ?>
                </td>
                <td style="font-size: 12px;"><?= e($c['advisors_names'] ?: '-') ?></td>
                <td class="text-center"><strong><?= (int)$c['member_count'] ?></strong></td>
                <td class="text-center" style="font-size: 11.5px;"><?= formatThaiDateTime($appr, true) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($clubs)): ?>
            <tr><td colspan="6" class="text-center py-3">ไม่พบข้อมูลชมรมในปีการศึกษา <?= e($academicYear) ?></td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="sig-grid" style="grid-template-columns: repeat(2, 1fr);">
    <div class="sig-box">
        <div>ผู้จัดทำรายงาน</div>
        <div class="sig-line"></div>
        <div>(<?= e($_SESSION['name'] ?? '........................................') ?>)</div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>ผู้รับรองข้อมูล (กองพัฒนานักศึกษา)</div>
        <div class="sig-line"></div>
        <div>(......................................................)</div>
        <div>วันที่ ........./........./...........</div>
    </div>
</div>
