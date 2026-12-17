<?php
/**
 * @var array $apps
 * @var string $academicYear
 */
$statusMap = ['pending' => 'รอตรวจสอบ', 'approved' => 'เป็นสมาชิกแล้ว', 'rejected' => 'ยกเลิก/คัดออก'];
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;">รายงานประวัติการสมัครเข้าชมรม (ระบุวัน/เดือน/ปี และเวลา)</h4>
    <div style="font-size: 13px; color: #4b5563;">
        ปีการศึกษา <?= e($academicYear === 'all' ? 'ทั้งหมด' : $academicYear) ?> &bull; จำนวนทั้งหมด <strong><?= count($apps) ?></strong> รายการ
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 36px;">ลำดับ</th>
            <th style="width: 130px;">วัน/เดือน/ปี และเวลาสมัคร</th>
            <th style="width: 90px;">รหัสนักศึกษา</th>
            <th style="width: 145px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 150px;">ชมรมที่สมัคร</th>
            <th style="width: 75px;">สถานะ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($apps as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center" style="font-size: 11px;"><strong><?= formatThaiDateTime($row['applied_at'] ?? null, true) ?></strong></td>
                <td class="text-center" style="font-family: monospace;"><?= e($row['student_id']) ?></td>
                <td><?= e($row['name']) ?></td>
                <td style="font-size: 11.5px;"><?= e($row['faculty'] ?: '-') ?> / <?= e($row['major'] ?: '-') ?></td>
                <td style="font-size: 12px;"><?= e($row['club_name']) ?></td>
                <td class="text-center" style="font-size: 11.5px;"><?= $statusMap[$row['status']] ?? e($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($apps)): ?>
            <tr><td colspan="7" class="text-center py-3">ไม่พบประวัติการสมัครเข้าชมรม</td></tr>
        <?php endif; ?>
    </tbody>
</table>
