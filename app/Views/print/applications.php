<?php
/**
 * @var array $apps
 * @var string $academicYear
 */
$statusMap = ['pending' => 'รอตรวจสอบ', 'approved' => 'เป็นสมาชิกแล้ว', 'rejected' => 'ยกเลิก/คัดออก'];
?>
<div class="text-center mb-3">
    <div class="doc-heading">รายงานประวัติการสมัครเข้าชมรม (ระบุวัน/เดือน/ปี และเวลา)</div>
    <div class="doc-meta-sub">
        ปีการศึกษา <?= e($academicYear === 'all' ? 'ทั้งหมด' : $academicYear) ?> &bull; จำนวนทั้งหมด <strong><?= count($apps) ?></strong> รายการ
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 36px;">ลำดับ</th>
            <th style="width: 125px;">วัน/เดือน/ปี และเวลาสมัคร</th>
            <th style="width: 85px;">รหัสนักศึกษา</th>
            <th style="width: 140px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 145px;">ชมรมที่สมัคร</th>
            <th style="width: 78px;">สถานะ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($apps as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center" style="font-size: 13pt;"><strong><?= formatThaiDateTime($row['applied_at'] ?? null, true) ?></strong></td>
                <td class="text-center"><?= e($row['student_id']) ?></td>
                <td><?= e($row['name']) ?></td>
                <td style="font-size: 13pt;"><?= e($row['faculty'] ?: '-') ?> / <?= e($row['major'] ?: '-') ?></td>
                <td style="font-size: 13.5pt;"><?= e($row['club_name']) ?></td>
                <td class="text-center" style="font-size: 13pt;"><?= $statusMap[$row['status']] ?? e($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($apps)): ?>
            <tr><td colspan="7" class="text-center py-3">ไม่พบประวัติการสมัครเข้าชมรม</td></tr>
        <?php endif; ?>
    </tbody>
</table>
