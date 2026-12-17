<?php
/**
 * @var array $users
 * @var array $filters
 * @var string $academicYear
 */
?>
<div class="text-center mb-3">
    <h4 class="fw-bold mb-1" style="color: #0b2c5c;">บัญชีรายชื่อผู้สมัครสมาชิกในระบบทั้งหมด</h4>
    <div style="font-size: 13px; color: #4b5563;">
        จำนวนทั้งหมด <strong><?= count($users) ?></strong> รายการ
        &bull; อ้างอิงข้อมูลชมรมปีการศึกษา <?= e($academicYear) ?>
        <?php if (($filters['login_status'] ?? '') === 'never'): ?>
            &bull; เฉพาะผู้ที่สมัครแล้วแต่ยังไม่เคยเข้าสู่ระบบ
        <?php endif; ?>
    </div>
</div>

<table class="table-print">
    <thead>
        <tr>
            <th style="width: 36px;">ลำดับ</th>
            <th style="width: 90px;">รหัสนักศึกษา</th>
            <th style="width: 140px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 85px;">บทบาท</th>
            <th style="width: 120px;">วัน-เวลาสมัครสมาชิก</th>
            <th style="width: 110px;">การเข้าสู่ระบบ</th>
            <th>ชมรมที่สมัคร (<?= e($academicYear) ?>)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $i => $u): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center" style="font-family: monospace;"><?= e($u['student_id']) ?></td>
                <td>
                    <div><strong><?= e($u['name']) ?></strong></div>
                    <?php if (!empty($u['phone'])): ?><div style="font-size: 11px;">โทร. <?= e($u['phone']) ?></div><?php endif; ?>
                </td>
                <td style="font-size: 11.5px;">
                    <?= e($u['faculty'] ?: '-') ?><br><?= e($u['major'] ?: '-') ?>
                </td>
                <td class="text-center" style="font-size: 11.5px;"><?= e($u['role_name']) ?></td>
                <td class="text-center" style="font-size: 11px;"><?= formatThaiDateTime($u['created_at'] ?? null, true) ?></td>
                <td class="text-center" style="font-size: 11px;">
                    <?= !empty($u['last_login_at']) ? formatThaiDateTime($u['last_login_at']) : 'ยังไม่เคยเข้าสู่ระบบ' ?>
                </td>
                <td style="font-size: 11.5px;"><?= e($u['clubs_list'] ?: '-') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
            <tr><td colspan="8" class="text-center py-3">ไม่พบข้อมูลผู้ใช้งาน</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="sig-grid" style="grid-template-columns: repeat(2, 1fr);">
    <div class="sig-box">
        <div>ผู้จัดทำรายงาน</div>
        <div class="sig-line"></div>
        <div>(<?= e($_SESSION['name'] ?? '........................................') ?>)</div>
        <div>เจ้าหน้าที่กองพัฒนานักศึกษา</div>
    </div>
    <div class="sig-box">
        <div>ผู้ตรวจสอบ / รับรองข้อมูล</div>
        <div class="sig-line"></div>
        <div>(......................................................)</div>
        <div>หัวหน้างานกิจกรรมนักศึกษา / ผู้อำนวยการกองพัฒฯ</div>
    </div>
</div>
