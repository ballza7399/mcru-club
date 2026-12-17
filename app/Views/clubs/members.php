<?php
/**
 * @var array $club
 * @var array $members
 * @var array $roles
 * @var array $allClubsList
 * @var array $academicYears
 * @var string $selectedYear
 * @var array $majorsData
 * @var int $currentClubId
 * @var int $totalMembers
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$role = $_SESSION['role'];
$redirectSelf = '/backoffice/clubs/members?club_id=' . $currentClubId . '&academic_year=' . urlencode($selectedYear);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-users text-warning me-2"></i>รายชื่อสมาชิกชมรม (ปีการศึกษา <?= e($selectedYear) ?>)
        </h4>
        <p class="text-muted small m-0 mt-1">
            ชมรม: <strong class="text-primary"><?= e($club['club_name']) ?></strong>
            &bull; สมาชิกทั้งหมด <strong><?= (int)$totalMembers ?></strong> คน (สำหรับนำไปบันทึกคะแนนกิจกรรมนักศึกษา)
        </p>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (!empty($allClubsList) && count($allClubsList) > 1): ?>
            <select class="form-select form-select-sm w-auto shadow-sm" onchange="window.location.href='<?= url('backoffice/clubs/members?academic_year=' . urlencode($selectedYear) . '&club_id=') ?>' + this.value">
                <?php foreach ($allClubsList as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $currentClubId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['club_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <select class="form-select form-select-sm w-auto shadow-sm" onchange="window.location.href='<?= url('backoffice/clubs/members?club_id=' . $currentClubId . '&academic_year=') ?>' + this.value">
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>
                    ปีการศึกษา <?= e($ay['year_label']) ?><?= !empty($ay['is_current']) ? ' (ปัจจุบัน)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <a href="<?= url('print/club-members/' . $currentClubId . '?academic_year=' . urlencode($selectedYear)) ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายชื่อ (A4)
        </a>

        <a href="<?= url('cluboffice/members/export?club_id=' . $currentClubId . '&academic_year=' . urlencode($selectedYear)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="fa-solid fa-file-csv me-1"></i> ส่งออก CSV
        </a>

        <button class="btn btn-gold-custom btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#addMemberManualModal">
            <i class="fa-solid fa-user-plus me-1"></i> เพิ่มรายชื่อด้วยมือ
        </button>
    </div>
</div>

<div class="card-custom p-4">
    <?php if (empty($members)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-solid fa-users-slash fs-2 mb-2 opacity-50"></i>
            <p class="mb-3">ยังไม่มีรายชื่อสมาชิกในชมรมนี้สำหรับปีการศึกษา <?= e($selectedYear) ?></p>
            <button class="btn btn-gold-custom rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#addMemberManualModal">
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
                        <th>คณะ / สาขาวิชา</th>
                        <th>เบอร์โทร</th>
                        <th>วัน-เวลาที่สมัคร</th>
                        <th>ตำแหน่ง</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $mem): ?>
                        <tr>
                            <td class="fw-bold text-primary-custom font-monospace"><?= e($mem['student_id']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($mem['name']) ?></div>
                                <?php if (!empty($mem['email'])): ?>
                                    <small class="text-muted"><?= e($mem['email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="d-block"><?= e($mem['faculty'] ?: '-') ?></small>
                                <small class="text-muted"><?= e($mem['major'] ?: '-') ?></small>
                            </td>
                            <td class="small"><?= e($mem['phone'] ?: '-') ?></td>
                            <td class="small text-nowrap">
                                <i class="fa-regular fa-clock text-primary me-1"></i><?= formatThaiDateTime($mem['joined_at'] ?? null, true) ?>
                            </td>
                            <td>
                                <?php if ($mem['role_key'] === 'president'): ?>
                                    <span class="badge bg-warning text-dark px-2 py-1"><i class="fa-solid fa-crown me-1"></i><?= e($mem['role_name']) ?></span>
                                <?php elseif ($mem['role_key'] === 'officer'): ?>
                                    <span class="badge bg-info text-white px-2 py-1"><?= e($mem['role_name']) ?></span>
                                <?php elseif ($mem['role_id']): ?>
                                    <span class="badge bg-secondary text-white px-2 py-1"><?= e($mem['role_name']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border px-2 py-1">สมาชิกชมรม</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-info text-dark me-1" data-bs-toggle="modal" data-bs-target="#editMemberModal<?= (int)$mem['user_id'] ?>" title="แก้ไขข้อมูลนักศึกษา">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#assignRoleModal<?= (int)$mem['user_id'] ?>" title="กำหนดตำแหน่ง">
                                    <i class="fa-solid fa-user-tag"></i>
                                </button>
                                <?php if ($mem['role_key'] !== 'president' || in_array($role, ['admin', 'staff', 'advisor'], true)): ?>
                                    <a href="<?= url('backoffice/clubs/members/remove/' . $currentClubId . '/' . (int)$mem['user_id'] . '?academic_year=' . urlencode($selectedYear)) ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       data-confirm="ยืนยันลบ <?= e($mem['name']) ?> ออกจากชมรมนี้ (ปีการศึกษา <?= e($selectedYear) ?>)?">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'backoffice/clubs/members', $limit) ?>
    <?php endif; ?>
</div>

<!-- Modal: เพิ่มรายชื่อนักศึกษาเข้าชมรมด้วยมือ -->
<div class="modal fade" id="addMemberManualModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-user-plus me-2"></i>เพิ่มรายชื่อนักศึกษาเข้าชมรมด้วยมือ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/clubs/members/add') ?>">
                <div class="modal-body p-4 text-start">
                    <input type="hidden" name="club_id" value="<?= $currentClubId ?>">
                    <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                    <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">

                    <div class="alert alert-light border small mb-3">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        <strong>คำแนะนำ:</strong> หากนักศึกษามีบัญชีในระบบแล้ว กรอกเพียง <strong>รหัสนักศึกษา</strong> ระบบจะดึงข้อมูลเพิ่มเข้าชมรมทันที หากยังไม่มีบัญชี ให้กรอกชื่อ-นามสกุลและคณะ/สาขาเพื่อสร้างรายชื่อใหม่พร้อมเพิ่มเข้าชมรมได้เลย
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">รหัสนักศึกษา <span class="text-danger">*</span></label>
                        <input type="text" name="student_id" class="form-control" placeholder="เช่น 661234567" required>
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
                    <div class="small text-muted fw-bold mb-2">ข้อมูลเพิ่มเติม (กรณีนักศึกษายังไม่เคยสมัครบัญชีในระบบ)</div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">ชื่อ-นามสกุล</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="ชื่อ นามสกุล">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">คณะ</label>
                            <select name="faculty" id="manual_add_faculty" class="form-select form-select-sm" onchange="updateManualAddMajors()">
                                <option value="">-- เลือกคณะ --</option>
                                <?php foreach (array_keys($majorsData) as $f): ?>
                                    <option value="<?= e($f) ?>"><?= e($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">สาขาวิชา</label>
                            <select name="major" id="manual_add_major" class="form-select form-select-sm">
                                <option value="">-- เลือกสาขาวิชา --</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">อีเมล</label>
                            <input type="email" name="email" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">เพิ่มสมาชิกเข้าชมรม</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modals: แก้ไขข้อมูลนักศึกษา & มอบหมายตำแหน่ง -->
<?php foreach ($members as $mem): ?>
    <div class="modal fade" id="editMemberModal<?= (int)$mem['user_id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header--brand">
                    <h5 class="modal-title text-white">แก้ไขข้อมูลสมาชิก: <?= e($mem['name']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= url('backoffice/clubs/members/update') ?>">
                    <div class="modal-body text-start">
                        <input type="hidden" name="club_id" value="<?= $currentClubId ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$mem['user_id'] ?>">
                        <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                        <input type="hidden" name="redirect_to" value="<?= e($redirectSelf) ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold">รหัสนักศึกษา <span class="text-danger">*</span></label>
                            <input type="text" name="student_id" class="form-control" value="<?= e($mem['student_id']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= e($mem['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">คณะ</label>
                            <input type="text" name="faculty" class="form-control" value="<?= e($mem['faculty']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">สาขาวิชา</label>
                            <input type="text" name="major" class="form-control" value="<?= e($mem['major']) ?>">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">เบอร์โทรศัพท์</label>
                                <input type="text" name="phone" class="form-control" value="<?= e($mem['phone']) ?>">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">อีเมล</label>
                                <input type="email" name="email" class="form-control" value="<?= e($mem['email']) ?>">
                            </div>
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

    <div class="modal fade" id="assignRoleModal<?= (int)$mem['user_id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header--brand">
                    <h5 class="modal-title text-white">มอบหมายตำแหน่งในชมรม</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= url('backoffice/clubs/members/assign-role') ?>">
                    <div class="modal-body text-start">
                        <input type="hidden" name="club_id" value="<?= $currentClubId ?>">
                        <input type="hidden" name="user_id" value="<?= (int)$mem['user_id'] ?>">
                        <input type="hidden" name="academic_year" value="<?= e($selectedYear) ?>">
                        <p>เลือกตำแหน่งให้กับ: <strong><?= e($mem['name']) ?></strong> (<?= e($mem['student_id']) ?>)</p>
                        <div class="mb-3">
                            <label class="form-label fw-bold">ตำแหน่งหน้าที่</label>
                            <select name="role_id" class="form-select">
                                <option value="">-- สมาชิกทั่วไป --</option>
                                <?php foreach ($roles as $r): ?>
                                    <?php if ($r['role_key'] === 'president' && !in_array($role, ['admin', 'staff', 'advisor'], true) && $mem['role_key'] !== 'president') continue; ?>
                                    <option value="<?= (int)$r['id'] ?>" <?= (int)$mem['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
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
const manualMajorsData = <?= json_encode($majorsData, JSON_UNESCAPED_UNICODE) ?>;
function updateManualAddMajors() {
    const f = document.getElementById('manual_add_faculty');
    const m = document.getElementById('manual_add_major');
    if (!f || !m) return;
    m.innerHTML = '<option value="">-- เลือกสาขาวิชา --</option>';
    if (f.value && manualMajorsData[f.value]) {
        manualMajorsData[f.value].forEach(v => {
            const o = document.createElement('option');
            o.value = o.text = v;
            m.appendChild(o);
        });
    }
}
</script>
