<?php
/**
 * @var array $user
 * @var array $clubsHistory
 */
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;">เอกสารยืนยันการสมัครและเป็นสมาชิกชมรมนักศึกษา</h4>
    <div style="font-size: 13px; color: #4b5563;">สำหรับใช้อ้างอิงวันและเวลาการเข้าร่วมชมรม / กิจกรรมนักศึกษา</div>
</div>

<div class="info-box">
    <div class="row" style="font-size: 13.5px;">
        <div class="col-6 mb-1"><strong>ชื่อ-นามสกุล:</strong> <?= e($user['name'] ?? '-') ?></div>
        <div class="col-6 mb-1"><strong>รหัสนักศึกษา:</strong> <?= e($user['student_id'] ?? '-') ?></div>
        <div class="col-6 mb-1"><strong>คณะ:</strong> <?= e($user['faculty'] ?: '-') ?></div>
        <div class="col-6 mb-1"><strong>สาขาวิชา:</strong> <?= e($user['major'] ?: '-') ?></div>
        <div class="col-6"><strong>เบอร์โทรศัพท์:</strong> <?= e($user['phone'] ?: '-') ?></div>
        <div class="col-6"><strong>วันที่สมัครบัญชีระบบ:</strong> <?= formatThaiDateTime($user['created_at'] ?? null, true) ?></div>
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 40px;">ลำดับ</th>
            <th style="width: 85px;">ปีการศึกษา</th>
            <th>ชื่อชมรม</th>
            <th style="width: 110px;">ตำแหน่งในชมรม</th>
            <th style="width: 165px;">วัน/เดือน/ปี และเวลาที่สมัคร</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($clubsHistory as $i => $ch): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center"><strong><?= e($ch['academic_year']) ?></strong></td>
                <td><strong><?= e($ch['club_name']) ?></strong></td>
                <td class="text-center"><?= e($ch['member_role'] ?: 'สมาชิกชมรม') ?></td>
                <td class="text-center"><?= formatThaiDateTime($ch['joined_at'] ?? null, true) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($clubsHistory)): ?>
            <tr><td colspan="5" class="text-center py-3">ยังไม่มีประวัติการเข้าร่วมชมรม</td></tr>
        <?php endif; ?>
    </tbody>
</table>
