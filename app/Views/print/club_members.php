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
    <div class="doc-heading">บัญชีรายชื่อสมาชิกชมรม (สำหรับบันทึกคะแนนกิจกรรมนักศึกษา)</div>
    <div class="doc-meta-sub"><strong><?= e($club['club_name']) ?></strong> &bull; ประจำปีการศึกษา <strong><?= e($academicYear) ?></strong></div>
</div>

<div class="info-box">
    <div class="row">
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
            <th style="width: 88px;">รหัสนักศึกษา</th>
            <th style="width: 155px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 88px;">เบอร์โทรศัพท์</th>
            <th style="width: 82px;">ตำแหน่ง</th>
            <th style="width: 122px;">วัน-เวลาที่สมัคร</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($members as $i => $m): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center"><?= e($m['student_id']) ?></td>
                <td><?= e($m['name']) ?></td>
                <td style="font-size: 13pt;"><?= e($m['faculty'] ?: '-') ?> / <?= e($m['major'] ?: '-') ?></td>
                <td class="text-center" style="font-size: 13pt;"><?= e($m['phone'] ?: '-') ?></td>
                <td class="text-center" style="font-size: 13pt;"><?= e($m['role_name'] ?: 'สมาชิกชมรม') ?></td>
                <td class="text-center" style="font-size: 12.5pt;"><?= formatThaiDateTime($m['joined_at'] ?? null, true) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($members)): ?>
            <tr><td colspan="7" class="text-center py-3">ยังไม่มีรายชื่อสมาชิกในปีการศึกษา <?= e($academicYear) ?></td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="sig-grid">
    <div class="sig-box">
        <div>&nbsp;</div>
        <div class="sig-line"></div>
        <div>(<?= e($club['pres_name'] ?: '........................................') ?>)</div>
        <div><strong>ประธานชมรม</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>&nbsp;</div>
        <div class="sig-line"></div>
        <div>(<?= e(!empty($advisors[0]['name']) ? $advisors[0]['name'] : ($club['advisor_name'] ?: '........................................')) ?>)</div>
        <div><strong>อาจารย์ที่ปรึกษาชมรม</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
    <div class="sig-box">
        <div>&nbsp;</div>
        <div class="sig-line"></div>
        <div>(........................................)</div>
        <div><strong>เจ้าหน้าที่กองพัฒนานักศึกษา</strong></div>
        <div>วันที่ ........./........./...........</div>
    </div>
</div>
