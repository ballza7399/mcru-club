<?php
/**
 * @var array $club
 * @var array $members
 * @var array $advisors
 * @var string $academicYear
 */
$advisorText = !empty($advisors)
    ? implode(', ', array_map(fn($a) => $a['name'], $advisors))
    : ($club['advisor_name'] ?: '-');
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;">บัญชีรายชื่อสมาชิกชมรม (สำหรับบันทึกคะแนนกิจกรรมนักศึกษา)</h4>
    <div style="font-size: 14px;"><strong><?= e($club['club_name']) ?></strong> &bull; ประจำปีการศึกษา <strong><?= e($academicYear) ?></strong></div>
</div>

<div class="info-box">
    <div class="row" style="font-size: 13px;">
        <div class="col-6 mb-1"><strong>ชื่อชมรม:</strong> <?= e($club['club_name']) ?></div>
        <div class="col-6 mb-1"><strong>ปีการศึกษา:</strong> <?= e($academicYear) ?></div>
        <div class="col-6 mb-1"><strong>ประธานชมรม:</strong> <?= e($club['pres_name'] ?: '-') ?></div>
        <div class="col-6 mb-1"><strong>จำนวนสมาชิกทั้งหมด:</strong> <?= count($members) ?> คน</div>
        <div class="col-12"><strong>อาจารย์ที่ปรึกษาชมรม:</strong> <?= e($advisorText) ?></div>
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 38px;">ลำดับ</th>
            <th style="width: 95px;">รหัสนักศึกษา</th>
            <th style="width: 165px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 90px;">เบอร์โทรศัพท์</th>
            <th style="width: 85px;">ตำแหน่ง</th>
            <th style="width: 125px;">วัน-เวลาที่สมัคร</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($members as $i => $m): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center" style="font-family: monospace;"><?= e($m['student_id']) ?></td>
                <td><?= e($m['name']) ?></td>
                <td style="font-size: 11.5px;"><?= e($m['faculty'] ?: '-') ?> / <?= e($m['major'] ?: '-') ?></td>
                <td class="text-center" style="font-size: 11.5px;"><?= e($m['phone'] ?: '-') ?></td>
                <td class="text-center" style="font-size: 11.5px;"><?= e($m['role_name'] ?: 'สมาชิกชมรม') ?></td>
                <td class="text-center" style="font-size: 11px;"><?= formatThaiDateTime($m['joined_at'] ?? null, true) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($members)): ?>
            <tr><td colspan="7" class="text-center py-3">ยังไม่มีรายชื่อสมาชิกในปีการศึกษา <?= e($academicYear) ?></td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="sig-grid">
    <div class="sig-box">
        <div>ลงชื่อ ..........................................</div>
        <div style="margin-top: 4px;">(<?= e($club['pres_name'] ?: '........................................') ?>)</div>
        <div><strong>ประธานชมรม</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>ลงชื่อ ..........................................</div>
        <div style="margin-top: 4px;">(<?= e(!empty($advisors[0]['name']) ? $advisors[0]['name'] : ($club['advisor_name'] ?: '........................................')) ?>)</div>
        <div><strong>อาจารย์ที่ปรึกษาชมรม</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>ลงชื่อ ..........................................</div>
        <div style="margin-top: 4px;">(........................................)</div>
        <div><strong>เจ้าหน้าที่กองพัฒนานักศึกษา</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
</div>
