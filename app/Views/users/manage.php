<?php
/**
 * @var array $users
 * @var array $roles
 * @var array $majorsData
 * @var array $filters
 * @var int $totalUsers
 * @var int $allCount
 * @var int $neverLoginCount
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$curRole = $_SESSION['role'] ?? '';
$filterQuery = http_build_query([
    'q'            => $filters['q'] ?? '',
    'role_key'     => $filters['role_key'] ?? '',
    'login_status' => $filters['login_status'] ?? '',
]);
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="text-primary-custom fw-bold m-0">
            <i class="fa-solid fa-users-gear text-warning me-2"></i>รายชื่อสมาชิกที่สมัครในระบบ & จัดการผู้ใช้งาน
        </h4>
        <p class="text-muted small m-0 mt-1">
            ตรวจสอบรายชื่อผู้สมัครสมาชิกทั้งหมดในระบบ (รวมผู้ที่สมัครแล้วแต่ยังไม่เคยเข้าสู่ระบบ) พร้อมเพิ่มเจ้าหน้าที่/อาจารย์/นักศึกษา และสั่งพิมพ์รายชื่อทั้งหมดได้
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('print/users?' . $filterQuery) ?>" target="_blank" class="btn btn-dark rounded-pill px-3 shadow-sm">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายชื่อทั้งหมด (A4)
        </a>
        <a href="<?= url('backoffice/users/export?' . $filterQuery) ?>" class="btn btn-outline-primary rounded-pill px-3 shadow-sm">
            <i class="fa-solid fa-file-csv me-1"></i> ส่งออก CSV
        </a>
        <button class="btn btn-gold-custom rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fa-solid fa-user-plus me-1"></i> เพิ่มผู้ใช้ / เจ้าหน้าที่ / อาจารย์
        </button>
    </div>
</div>

<!-- สรุปภาพรวม & ตัวกรองค้นหา -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card-custom p-3 d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted fw-bold">ผู้สมัครสมาชิกในระบบทั้งหมด</small>
                <h4 class="fw-bold text-primary-custom m-0"><?= (int)$allCount ?> คน</h4>
            </div>
            <i class="fa-solid fa-users fs-2 text-primary opacity-25"></i>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted fw-bold">สมัครสมาชิกแล้ว (ยังไม่เคยเข้าสู่ระบบ)</small>
                <h4 class="fw-bold text-warning-ink m-0"><?= (int)$neverLoginCount ?> คน</h4>
            </div>
            <i class="fa-solid fa-user-clock fs-2 text-warning opacity-50"></i>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-custom p-3 d-flex justify-content-between align-items-center">
            <div>
                <small class="text-muted fw-bold">ผลลัพธ์ตามตัวกรองปัจจุบัน</small>
                <h4 class="fw-bold text-success m-0"><?= (int)$totalUsers ?> รายการ</h4>
            </div>
            <i class="fa-solid fa-filter fs-2 text-success opacity-25"></i>
        </div>
    </div>
</div>

<div class="card-custom p-3 mb-4">
    <form method="GET" action="<?= url('backoffice/users') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-bold mb-1">ค้นหา (รหัส / ชื่อ / คณะ / อีเมล)</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($filters['q'] ?? '') ?>" placeholder="พิมพ์รหัสนักศึกษา หรือชื่อ-นามสกุล...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">บทบาทผู้ใช้</label>
            <select name="role_key" class="form-select form-select-sm">
                <option value="">-- ทุกบทบาท --</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= e($r['role_key']) ?>" <?= ($filters['role_key'] ?? '') === $r['role_key'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold mb-1">สถานะการเข้าสู่ระบบ</label>
            <select name="login_status" class="form-select form-select-sm">
                <option value="">-- ทั้งหมด --</option>
                <option value="never" <?= ($filters['login_status'] ?? '') === 'never' ? 'selected' : '' ?>>สมัครแล้ว (ยังไม่เคยเข้าสู่ระบบ)</option>
                <option value="logged_in" <?= ($filters['login_status'] ?? '') === 'logged_in' ? 'selected' : '' ?>>เคยเข้าสู่ระบบแล้ว</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-custom flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i>ค้นหา</button>
            <a href="<?= url('backoffice/users') ?>" class="btn btn-sm btn-outline-secondary" title="ล้างตัวกรอง"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
    </form>
</div>

<div class="card-custom p-4 border shadow-sm">
    <?php if (empty($users)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-folder-open fs-2 mb-2"></i>
            <p class="m-0">ไม่พบข้อมูลผู้ใช้งานตามเงื่อนไขที่ค้นหา</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>รหัส / Username</th>
                        <th>ชื่อ-นามสกุล & ติดต่อ</th>
                        <th>คณะ / สาขาวิชา</th>
                        <th>บทบาท / ชมรมที่สมัคร</th>
                        <th>วัน-เวลาที่สมัคร & เข้าสู่ระบบ</th>
                        <th class="text-end" style="min-width: 220px;">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $isSelf = ((int)$u['id'] === (int)$_SESSION['user_id']);
                            $isTargetAdmin = ($u['role_key'] === 'admin');
                            $canManageRow = ($curRole === 'admin' || !$isTargetAdmin);
                            $roleBadge = match ($u['role_key']) {
                                'admin'   => 'bg-danger',
                                'staff'   => 'bg-warning text-dark',
                                'advisor' => 'bg-info text-dark',
                                default   => 'bg-primary',
                            };
                        ?>
                        <tr>
                            <td>
                                <strong class="text-primary-custom font-monospace"><?= e($u['student_id']) ?></strong>
                                <?php if ($isSelf): ?><span class="badge bg-secondary ms-1">คุณ</span><?php endif; ?>
                                <div class="mt-1">
                                    <span class="badge bg-<?= ($u['status'] === 'active') ? 'success' : 'danger' ?>"><?= ($u['status'] === 'active') ? 'ปกติ' : 'ระงับ' ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($u['name']) ?></div>
                                <?php if (!empty($u['email'])): ?><div class="text-muted small"><i class="fa-regular fa-envelope me-1"></i><?= e($u['email']) ?></div><?php endif; ?>
                                <?php if (!empty($u['phone'])): ?><div class="text-muted small"><i class="fa-solid fa-phone me-1"></i><?= e($u['phone']) ?></div><?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= e($u['faculty'] ?: '-') ?></div>
                                <div class="text-muted"><?= e($u['major'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $roleBadge ?> mb-1"><?= e($u['role_name']) ?></span>
                                <?php if ((int)($u['clubs_count'] ?? 0) > 0): ?>
                                    <div class="small text-success fw-semibold" title="<?= e($u['clubs_list']) ?>">
                                        <i class="fa-solid fa-people-group me-1"></i><?= (int)$u['clubs_count'] ?> ชมรม
                                    </div>
                                    <small class="text-muted d-block text-truncate" style="max-width: 180px;"><?= e($u['clubs_list']) ?></small>
                                <?php elseif ($u['role_key'] === 'student'): ?>
                                    <div class="small text-muted">ยังไม่ได้สมัครชมรม</div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><strong>สมัคร:</strong> <?= formatThaiDateTime($u['created_at'] ?? null, true) ?></div>
                                <?php if (!empty($u['last_login_at'])): ?>
                                    <div class="text-success"><i class="fa-solid fa-right-to-bracket me-1"></i>เข้าใช้ล่าสุด: <?= formatThaiDateTime($u['last_login_at']) ?></div>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning mt-1">ยังไม่เคยเข้าสู่ระบบ</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($canManageRow): ?>
                                    <button class="btn btn-sm btn-outline-info text-dark me-1" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int)$u['id'] ?>" title="แก้ไขข้อมูล">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#roleModal<?= (int)$u['id'] ?>" title="เปลี่ยนสิทธิ์">
                                        <i class="fa-solid fa-user-shield"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning text-dark me-1" data-bs-toggle="modal" data-bs-target="#passwordModal<?= (int)$u['id'] ?>" title="รีเซ็ตรหัสผ่าน">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <?php if (!$isSelf): ?>
                                        <form method="POST" action="<?= url('backoffice/users/toggle-status') ?>" class="d-inline-block" data-confirm="ยืนยันเปลี่ยนสถานะบัญชีนี้?">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'disabled' : 'active' ?>">
                                            <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $u['status'] === 'active' ? 'ระงับบัญชี' : 'เปิดใช้งาน' ?>">
                                                <i class="fa-solid <?= $u['status'] === 'active' ? 'fa-ban' : 'fa-circle-check' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">สงวนสิทธิ์ Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'backoffice/users', $limit) ?>
    <?php endif; ?>
</div>

<!-- Modals สำหรับแต่ละผู้ใช้ -->
<?php foreach ($users as $u): ?>
    <?php $isSelf = ((int)$u['id'] === (int)$_SESSION['user_id']); ?>
    <div class="modal fade" id="editUserModal<?= (int)$u['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header--brand">
                    <h5 class="modal-title text-white">แก้ไขข้อมูลผู้ใช้: <?= e($u['name']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= url('backoffice/users/update') ?>">
                    <div class="modal-body text-start p-4">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold">รหัสผู้ใช้งาน / รหัสนักศึกษา <span class="text-danger">*</span></label>
                            <input type="text" name="student_id" class="form-control" value="<?= e($u['student_id']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= e($u['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">อีเมล</label>
                            <input type="email" name="email" class="form-control" value="<?= e($u['email']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" class="form-control" value="<?= e($u['phone']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">คณะสังกัด</label>
                            <input type="text" name="faculty" class="form-control" value="<?= e($u['faculty']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">สาขาวิชา</label>
                            <input type="text" name="major" class="form-control" value="<?= e($u['major']) ?>">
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

    <div class="modal fade" id="roleModal<?= (int)$u['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header--brand">
                    <h5 class="modal-title text-white">เปลี่ยนบทบาทสิทธิ์: <?= e($u['name']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= url('backoffice/users/update-role') ?>">
                    <div class="modal-body text-start">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold">บทบาทของระบบหลัก</label>
                            <select name="role_id" class="form-select" required <?= $isSelf ? 'disabled' : '' ?>>
                                <?php foreach ($roles as $r): ?>
                                    <?php if ($curRole !== 'admin' && $r['role_key'] === 'admin') continue; ?>
                                    <option value="<?= (int)$r['id'] ?>" <?= (int)$u['role_id'] === (int)$r['id'] ? 'selected' : '' ?>>
                                        <?= e($r['role_name']) ?> (<?= e($r['role_key']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn-primary-custom" <?= $isSelf ? 'disabled' : '' ?>>บันทึกสิทธิ์ใหม่</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="passwordModal<?= (int)$u['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header--gold">
                    <h5 class="modal-title fw-bold text-white">รีเซ็ตรหัสผ่าน: <?= e($u['name']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="<?= url('backoffice/users/reset-password') ?>" data-confirm="ยืนยันเปลี่ยนรหัสผ่านใหม่ของผู้ใช้รายนี้?">
                    <div class="modal-body text-start">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold">รหัสผ่านใหม่</label>
                            <input type="password" name="new_password" class="form-control" placeholder="อย่างน้อย 6 ตัวขึ้นไป" required minlength="6">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn-primary-custom">รีเซ็ตรหัสผ่าน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal: เพิ่มผู้ใช้ใหม่ (เจ้าหน้าที่กองพัฒฯ / อาจารย์ที่ปรึกษา / นักศึกษา) -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-user-plus me-2 text-warning"></i>เพิ่มผู้ใช้งานใหม่</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/users/store') ?>">
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">บทบาทสิทธิ์การใช้งาน <span class="text-danger">*</span></label>
                        <select name="role_id" id="add_role_id" class="form-select" onchange="toggleFacultyMajorFields()" required>
                            <option value="">-- เลือกบทบาท --</option>
                            <?php foreach ($roles as $r): ?>
                                <?php if ($curRole !== 'admin' && $r['role_key'] === 'admin') continue; ?>
                                <option value="<?= (int)$r['id'] ?>" data-key="<?= e($r['role_key']) ?>">
                                    <?= e($r['role_name']) ?> (<?= e($r['role_key']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รหัสผู้ใช้งาน / รหัสนักศึกษา <span class="text-danger">*</span></label>
                        <input type="text" name="student_id" class="form-control" placeholder="เช่น staff01, aj_somchai หรือ 661234567" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รหัสผ่านเริ่มต้น <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="อย่างน้อย 6 ตัวอักษร" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="ชื่อ และ นามสกุล" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold">อีเมล</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                    </div>
                    <div id="student_only_fields" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label fw-bold">คณะสังกัด</label>
                            <select name="faculty" id="add_faculty" class="form-select" onchange="updateAddMajors()">
                                <option value="">-- เลือกคณะ --</option>
                                <?php foreach (array_keys($majorsData) as $f): ?>
                                    <option value="<?= e($f) ?>"><?= e($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">สาขาวิชา</label>
                            <select name="major" id="add_major" class="form-select" disabled>
                                <option value="">-- โปรดเลือกคณะก่อน --</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-gold-custom rounded-pill px-4 fw-bold">บันทึกผู้ใช้งาน</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const majorsData = <?= json_encode($majorsData, JSON_UNESCAPED_UNICODE) ?>;
function updateAddMajors() {
    const f = document.getElementById('add_faculty');
    const m = document.getElementById('add_major');
    m.innerHTML = '<option value="">-- เลือกสาขาวิชา --</option>';
    if (f.value && majorsData[f.value]) {
        m.disabled = false;
        majorsData[f.value].forEach(v => {
            const o = document.createElement('option');
            o.value = o.text = v;
            m.appendChild(o);
        });
    } else {
        m.disabled = true;
    }
}
function toggleFacultyMajorFields() {
    const roleSelect = document.getElementById('add_role_id');
    const studentFields = document.getElementById('student_only_fields');
    const selectedOption = roleSelect.options[roleSelect.selectedIndex];
    const isStudent = selectedOption ? selectedOption.getAttribute('data-key') === 'student' : false;
    studentFields.style.display = isStudent ? 'block' : 'none';
}
</script>
