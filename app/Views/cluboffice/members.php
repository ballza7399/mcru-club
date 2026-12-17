<?php
/**
 * @var array $members
 * @var array $roles
 * @var array $club
 * @var array $academicYears
 * @var string $selectedYear
 * @var array $majorsData
 * @var int $totalMembers
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$clubId = (int)$club['id'];
$clubIdQuery = '?club_id=' . $clubId . '&academic_year=' . urlencode($selectedYear);
$redirectSelf = '/cluboffice/members' . $clubIdQuery;
$role = $_SESSION['role'] ?? '';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0"><i class="fa-solid fa-users text-warning me-2"></i>จัดการสมาชิกชมรม (ปีการศึกษา <?= e($selectedYear) ?>)</h4>
        <p class="text-muted small m-0 mt-1">สมาชิกทั้งหมด <strong><?= (int)$totalMembers ?></strong> คน &bull; เพิ่มรายชื่อด้วยมือ แก้ไข ลบ และพิมพ์รายชื่อเพื่อส่งคะแนนกิจกรรม</p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <select class="form-select form-select-sm w-auto" onchange="window.location.href='<?= url('cluboffice/members?club_id=' . $clubId . '&academic_year=') ?>' + this.value">
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>ปีการศึกษา <?= e($ay['year_label']) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?= url('print/club-members/' . $clubId . '?academic_year=' . urlencode($selectedYear)) ?>" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายชื่อ (A4)
        </a>
        <a href="<?= url('cluboffice/members/export' . $clubIdQuery) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-file-csv me-1"></i> ส่งออก CSV
        </a>
        <button class="btn btn-gold-custom btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#coAddMemberModal">
            <i class="fa-solid fa-user-plus me-1"></i> เพิ่มรายชื่อด้วยมือ
        </button>
    </div>
</div>

<div class="card-custom p-4 border shadow-sm">
    <?php if (empty($members)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-solid fa-users fs-1 mb-3 opacity-25"></i>
            <p class="mb-3">ยังไม่มีรายชื่อสมาชิกชมรมในปีการศึกษา <?= e($selectedYear) ?></p>
            <button class="btn btn-gold-custom rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#coAddMemberModal">
                <i class="fa-solid fa-user-plus me-1"></i> เพิ่มรายชื่อนักศึกษาด้วยมือ
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>รหัสนักศึกษา</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>คณะ / สาขา</th>
                        <th>วัน-เวลาที่สมัคร</th>
                        <th>ตำแหน่ง</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $row): ?>
                        <tr>
                            <td class="fw-bold font-monospace text-primary-custom"><?= e($row['student_id']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['name']) ?></div>
                                <?php if (!empty($row['phone'])): ?><small class="text-muted"><?= e($row['phone']) ?></small><?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= e($row['faculty'] ?: '-') ?></div>
                                <small class="text-muted"><?= e($row['major'] ?: '-') ?></small>
                            </td>
                            <td class="small text-nowrap"><?= formatThaiDateTime($row['joined_at'] ?? null, true) ?></td>
                            <td>
                                <span class="badge <?= $row['role_key'] === 'president' ? 'bg-warning text-dark' : 'bg-info text-white' ?>">
                                    <?= e($row['role_name'] ?: 'สมาชิกชมรม') ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-info text-dark me-1" data-bs-toggle="modal" data-bs-target="#coEditMemberModal<?= (int)$row['user_id'] ?>" title="แก้ไขข้อมูล">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#roleModal<?= (int)$row['user_id'] ?>" title="แต่งตั้งตำแหน่ง">
                                    <i class="fa-solid fa-user-shield"></i>
                                </button>
                                <?php if ($row['role_key'] !== 'president' || in_array($role, ['admin', 'staff', 'advisor'], true)): ?>
                                    <a href="<?= url('cluboffice/members/remove/' . (int)$row['user_id']) . $clubIdQuery ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       data-confirm="ยืนยันลบ <?= e($row['name']) ?> ออกจากชมรม (ปีการศึกษา <?= e($selectedYear) ?>)?">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'cluboffice/members', $limit) ?>
    <?php endif; ?>
</div>

<!-- Modal เพิ่มสมาชิกด้วยมือ -->
<div class="modal fade" id="coAddMemberModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-user-plus me-2"></i>เพิ่มรายชื่อนักศึกษาด้วยมือ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/clubs/members/add') ?>">
                <div class="modal-body p-4 text-start">
                    <input type="hidden" name="club_id" value="<?= $clubId ?>">
                    <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                    <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">

                    <div class="alert alert-light border small mb-3">
                        หากนักศึกษาสมัครบัญชีในระบบแล้ว ระบุเพียง <strong>รหัสนักศึกษา</strong> ได้เลย (กรณีไม่พบรหัส กรอกชื่อ-นามสกุลและคณะ/สาขาเพื่อเพิ่มรายชื่อใหม่ทันที)
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รหัสนักศึกษา <span class="text-danger">*</span></label>
                        <input type="text" name="student_id" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ตำแหน่งในชมรม</label>
                        <select name="role_id" class="form-select">
                            <?php foreach ($roles as $r): ?>
                                <?php if ($r['role_key'] === 'president' && !in_array($role, ['admin', 'staff', 'advisor'], true)) continue; ?>
                                <option value="<?= (int)$r['id'] ?>" <?= $r['role_key'] === 'member' ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <hr>
                    <div class="small text-muted fw-bold mb-2">ข้อมูลเพิ่มเติม (กรณีนักศึกษายังไม่มีบัญชีในระบบ)</div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">ชื่อ-นามสกุล</label>
                        <input type="text" name="name" class="form-control form-control-sm">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">คณะ</label>
                            <select name="faculty" id="co_manual_faculty" class="form-select form-select-sm" onchange="updateCoManualMajors()">
                                <option value="">-- เลือกคณะ --</option>
                                <?php foreach (array_keys($majorsData) as $f): ?>
                                    <option value="<?= e($f) ?>"><?= e($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">สาขาวิชา</label>
                            <select name="major" id="co_manual_major" class="form-select form-select-sm">
                                <option value="">-- เลือกสาขาวิชา --</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label small fw-bold">เบอร์โทร</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small fw-bold">อีเมล</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">เพิ่มสมาชิก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modals แก้ไขข้อมูล & แต่งตั้งตำแหน่ง -->
<?php foreach ($members as $row): ?>
<div class="modal fade" id="coEditMemberModal<?= (int)$row['user_id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white">แก้ไขข้อมูลสมาชิก: <?= e($row['name']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/clubs/members/update') ?>">
                <div class="modal-body text-start">
                    <input type="hidden" name="club_id" value="<?= $clubId ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                    <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                    <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">
                    <div class="mb-3"><label class="form-label fw-bold">รหัสนักศึกษา</label><input type="text" name="student_id" class="form-control" value="<?= e($row['student_id']) ?>" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">ชื่อ-นามสกุล</label><input type="text" name="name" class="form-control" value="<?= e($row['name']) ?>" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">คณะ</label><input type="text" name="faculty" class="form-control" value="<?= e($row['faculty']) ?>"></div>
                    <div class="mb-3"><label class="form-label fw-bold">สาขาวิชา</label><input type="text" name="major" class="form-control" value="<?= e($row['major']) ?>"></div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label fw-bold">เบอร์โทร</label><input type="text" name="phone" class="form-control" value="<?= e($row['phone']) ?>"></div>
                        <div class="col-6 mb-3"><label class="form-label fw-bold">อีเมล</label><input type="email" name="email" class="form-control" value="<?= e($row['email']) ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn-primary-custom">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="roleModal<?= (int)$row['user_id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white">แต่งตั้งตำแหน่งสมาชิก: <?= e($row['name']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('cluboffice/members/assign-role') . $clubIdQuery ?>">
                <div class="modal-body text-start">
                    <input type="hidden" name="club_id" value="<?= $clubId ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
                    <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">เลือกตำแหน่ง</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <?php if ($r['role_key'] === 'president' && !in_array($role, ['admin', 'staff', 'advisor'], true) && $row['role_key'] !== 'president') continue; ?>
                                <option value="<?= (int)$r['id'] ?>" <?= (int)$row['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn-primary-custom">บันทึกตำแหน่ง</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
const coMajorsData = <?= json_encode($majorsData, JSON_UNESCAPED_UNICODE) ?>;
function updateCoManualMajors() {
    const f = document.getElementById('co_manual_faculty');
    const m = document.getElementById('co_manual_major');
    if (!f || !m) return;
    m.innerHTML = '<option value="">-- เลือกสาขาวิชา --</option>';
    if (f.value && coMajorsData[f.value]) {
        coMajorsData[f.value].forEach(v => {
            const o = document.createElement('option');
            o.value = o.text = v;
            m.appendChild(o);
        });
    }
}
</script>
