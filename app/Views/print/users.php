<?php
/**
 * @var array $users
 * @var array $filters
 * @var string $academicYear
 */
?>
<div class="text-center mb-3">
    <div class="doc-heading">บัญชีรายชื่อผู้สมัครสมาชิกในระบบทั้งหมด</div>
    <div class="doc-meta-sub">
        จำนวนทั้งหมด <strong><?= count($users) ?></strong> รายการ
        &bull; อ้างอิงข้อมูลชมรมปีการศึกษา <?= e($academicYear) ?>
        <?php if (($filters['login_status'] ?? '') === 'never'): ?>
            &bull; เฉพาะผู้ที่สมัครแล้วแต่ยังไม่เคยเข้าสู่ระบบ
        <?php endif; ?>
    </div>
</div>

<table class="table-print" style="font-size: 13pt;">
    <thead>
        <tr>
            <th style="width: 34px;">ลำดับ</th>
            <th style="width: 82px;">รหัสนักศึกษา</th>
            <th style="width: 130px;">ชื่อ-นามสกุล</th>
            <th>คณะ / สาขาวิชา</th>
            <th style="width: 80px;">บทบาท</th>
            <th style="width: 112px;">วัน-เวลาสมัครสมาชิก</th>
            <th style="width: 102px;">การเข้าสู่ระบบ</th>
            <th>ชมรมที่สมัคร (<?= e($academicYear) ?>)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $i => $u): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center"><?= e($u['student_id']) ?></td>
                <td>
                    <div><strong><?= e($u['name']) ?></strong></div>
                    <?php if (!empty($u['phone'])): ?><div style="font-size: 12pt;">โทร. <?= e($u['phone']) ?></div><?php endif; ?>
                </td>
                <td style="font-size: 12.5pt;">
                    <?= e($u['faculty'] ?: '-') ?><br><?= e($u['major'] ?: '-') ?>
                </td>
                <td class="text-center" style="font-size: 12.5pt;"><?= e($u['role_name']) ?></td>
                <td class="text-center" style="font-size: 12pt;"><?= formatThaiDateTime($u['created_at'] ?? null, true) ?></td>
                <td class="text-center" style="font-size: 12pt;">
                    <?= !empty($u['last_login_at']) ? formatThaiDateTime($u['last_login_at']) : 'ยังไม่เคยเข้าสู่ระบบ' ?>
                </td>
                <td style="font-size: 12.5pt;"><?= e($u['clubs_list'] ?: '-') ?></td>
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
