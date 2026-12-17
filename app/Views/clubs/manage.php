<?php
/**
 * @var array $clubs
 * @var array $academicYears
 * @var string $selectedYear
 * @var array $advisorsList
 * @var int $currentPage
 * @var int $totalPages
 * @var int $limit
 */
$role = $_SESSION['role'];
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="text-primary-custom fw-bold m-0"><i class="fa-solid fa-layer-group text-warning me-2"></i>จัดการข้อมูลชมรม</h4>
        <p class="text-muted small m-0 mt-1">ดูรายชื่อชมรมแยกตามปีการศึกษา วัน-เวลาที่อนุมัติ และเพิ่ม/แก้ไขข้อมูลชมรม</p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <select class="form-select form-select-sm w-auto shadow-sm" onchange="window.location.href='<?= url('backoffice/clubs?academic_year=') ?>' + this.value">
            <option value="all" <?= $selectedYear === 'all' ? 'selected' : '' ?>>ทุกปีการศึกษา</option>
            <?php foreach ($academicYears as $ay): ?>
                <option value="<?= e($ay['year_label']) ?>" <?= $selectedYear === $ay['year_label'] ? 'selected' : '' ?>>
                    ปีการศึกษา <?= e($ay['year_label']) ?><?= !empty($ay['is_current']) ? ' (ปัจจุบัน)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <a href="<?= url('print/clubs?academic_year=' . urlencode($selectedYear === 'all' ? getCurrentAcademicYear() : $selectedYear)) ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="fa-solid fa-print me-1"></i> ปริ้นรายชื่อชมรม
        </a>

        <?php if ($role === 'admin' || $role === 'staff'): ?>
            <button class="btn btn-gold-custom btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#addClubModal">
                <i class="fa-solid fa-plus me-1"></i> เพิ่มชมรมด้วยมือ
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card-custom p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>ชมรม</th>
                    <th>ปีการศึกษา</th>
                    <th>ประธาน / อาจารย์ที่ปรึกษา</th>
                    <th>สมาชิก</th>
                    <th>สถานะ & วัน-เวลาที่อนุมัติ</th>
                    <th class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clubs as $row): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (assetExists($row['club_logo'])): ?>
                                <img src="<?= asset($row['club_logo']) ?>" style="width:42px;height:42px;border-radius:50%;object-fit:cover;" alt="">
                            <?php else: ?>
                                <div style="width:42px;height:42px;border-radius:50%;background:var(--surface-alt);" class="d-flex align-items-center justify-content-center text-muted small"><i class="fa-solid fa-users"></i></div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-bold text-primary-custom"><?= e($row['club_name']) ?></div>
                                <a href="<?= url('clubs/detail/' . (int)$row['id']) ?>" target="_blank" class="small text-decoration-none text-muted">
                                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>ดูหน้าเว็บ
                                </a>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= e($row['academic_year'] ?? getCurrentAcademicYear()) ?></span></td>
                    <td class="small">
                        <div><strong>ประธาน:</strong> <?= $row['pres_name'] ? e($row['pres_name']) . ' (' . e($row['pres_id']) . ')' : '<span class="text-muted">ยังไม่ระบุ</span>' ?></div>
                        <div class="text-muted"><strong>อ.ที่ปรึกษา:</strong> <?= e($row['advisors_names'] ?: $row['advisor_name'] ?: '-') ?></div>
                    </td>
                    <td class="text-nowrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                            <?= (int)$row['member_count'] ?> / <?= (int)$row['max_members'] ?> คน
                        </span>
                    </td>
                    <td class="small">
                        <?= renderRequestStatusBadge($row['status']) ?>
                        <?php if ($row['status'] === 'approved' && !empty($row['approved_at'])): ?>
                            <div class="text-success fw-semibold mt-1" style="font-size: 0.78rem;">
                                <i class="fa-regular fa-clock me-1"></i>อนุมัติ: <?= formatThaiDateTime($row['approved_at'], true) ?>
                            </div>
                            <?php if (!empty($row['approver_name'])): ?>
                                <div class="text-muted" style="font-size: 0.72rem;">โดย: <?= e($row['approver_name']) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end flex-wrap">
                            <a href="<?= url('backoffice/clubs/members?club_id=' . (int)$row['id'] . '&academic_year=' . urlencode($selectedYear === 'all' ? getCurrentAcademicYear() : $selectedYear)) ?>" class="btn btn-sm btn-outline-primary" title="จัดการรายชื่อสมาชิก">
                                <i class="fa-solid fa-users me-1"></i>สมาชิก
                            </a>
                            <a href="<?= url('print/club-members/' . (int)$row['id'] . '?academic_year=' . urlencode($selectedYear === 'all' ? getCurrentAcademicYear() : $selectedYear)) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="ปริ้นรายชื่อสมาชิก">
                                <i class="fa-solid fa-print"></i>
                            </a>
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$row['id'] ?>" title="แก้ไขข้อมูล">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="<?= url('cluboffice?club_id=' . (int)$row['id']) ?>" class="btn btn-sm btn-dark text-white" title="เปิดหลังบ้านชมรม">
                                <i class="fa-solid fa-screwdriver-wrench"></i>
                            </a>
                            <?php if ($role === 'admin' || $role === 'staff'): ?>
                                <a href="<?= url('backoffice/clubs/delete/' . (int)$row['id']) ?>" class="btn btn-sm btn-outline-danger" data-confirm="ยืนยันการลบชมรมนี้และข้อมูลที่เกี่ยวข้องทั้งหมด?">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($clubs)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลชมรมในปีการศึกษาที่เลือก</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= renderPagination($currentPage, $totalPages, 'backoffice/clubs', $limit) ?>
</div>

<!-- Modals แก้ไขข้อมูลชมรม -->
<?php foreach ($clubs as $row): ?>
<div class="modal fade" id="editModal<?= (int)$row['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header modal-header--brand">
                <h5 class="modal-title text-white">แก้ไขข้อมูลชมรม: <?= e($row['club_name']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/clubs/update') ?>" enctype="multipart/form-data">
                <div class="modal-body text-start">
                    <input type="hidden" name="club_id" value="<?= (int)$row['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">ชื่อชมรม</label>
                        <input type="text" name="club_name" class="form-control" value="<?= e($row['club_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รายละเอียด</label>
                        <textarea name="description" class="form-control" rows="4" required><?= e($row['description']) ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">จำกัดสมาชิก (คน)</label>
                            <input type="number" name="max_members" class="form-control" value="<?= (int)$row['max_members'] ?>" required>
                        </div>
                        <?php if ($role === 'admin' || $role === 'staff'): ?>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">ปีการศึกษาที่เปิดรับ</label>
                            <select name="academic_year" class="form-select">
                                <?php foreach ($academicYears as $ay): ?>
                                    <option value="<?= e($ay['year_label']) ?>" <?= ($row['academic_year'] ?? '') === $ay['year_label'] ? 'selected' : '' ?>><?= e($ay['year_label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">รหัสนักศึกษาประธานชมรม</label>
                            <input type="text" name="pres_student_id" class="form-control" value="<?= e($row['pres_id']) ?>" placeholder="เว้นว่างถ้าไม่มี">
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="row border-top pt-3 mt-2">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">อัปโหลดโลโก้ใหม่</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">อัปโหลด QR Code กลุ่มไลน์ใหม่</label>
                            <input type="file" name="qr_code" class="form-control" accept="image/*">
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
<?php endforeach; ?>

<?php if ($role === 'admin' || $role === 'staff'): ?>
<!-- Modal: เจ้าหน้าที่เพิ่มชมรมใหม่ด้วยมือ -->
<div class="modal fade" id="addClubModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header modal-header--gold">
                <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-plus-circle me-2"></i>เพิ่มข้อมูลชมรมด้วยมือ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('backoffice/clubs/store') ?>" enctype="multipart/form-data">
                <div class="modal-body text-start">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold">ชื่อชมรม <span class="text-danger">*</span></label>
                            <input type="text" name="club_name" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">ปีการศึกษา <span class="text-danger">*</span></label>
                            <select name="academic_year" class="form-select" required>
                                <?php foreach ($academicYears as $ay): ?>
                                    <option value="<?= e($ay['year_label']) ?>" <?= !empty($ay['is_current']) ? 'selected' : '' ?>><?= e($ay['year_label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รายละเอียดชมรม <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">จำกัดจำนวนสมาชิก (คน)</label>
                            <input type="number" name="max_members" class="form-control" value="50" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">รหัสนักศึกษาประธานชมรม</label>
                            <input type="text" name="pres_student_id" class="form-control" placeholder="ไม่บังคับ">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">อาจารย์ที่ปรึกษาหลัก</label>
                            <select name="advisor_id" class="form-select">
                                <option value="">-- เลือกอาจารย์ (ไม่บังคับ) --</option>
                                <?php foreach ($advisorsList as $adv): ?>
                                    <option value="<?= (int)$adv['id'] ?>"><?= e($adv['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">โลโก้ชมรม</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">QR Code กลุ่มไลน์ชมรม</label>
                            <input type="file" name="qr_code" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn-gold-custom fw-bold">สร้างชมรมและขึ้นหน้าเว็บทันที</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
