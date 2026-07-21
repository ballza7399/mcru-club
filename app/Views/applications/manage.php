<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 class="text-primary-custom fw-bold m-0">จัดการคำขอเข้าชมรม (สมาชิก)</h4>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= url('backoffice/applications/export') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm">
            <i class="fa-solid fa-file-csv me-1"></i> ดาวน์โหลดรายชื่อผู้สมัคร (CSV)
        </a>
    </div>
</div>

<form method="POST" action="<?= url('backoffice/applications/bulk-approve') ?>" id="bulkApproveForm">
    <div class="card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="small text-muted">
                <i class="fa-solid fa-info-circle me-1"></i>ติ๊กเลือกคำขอสถานะรอตรวจสอบเพื่ออนุมัติพร้อมกันได้หลายรายการ
            </div>
            <button type="submit" id="btnBulkApprove" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm d-none" 
                    data-confirm="ยืนยันการอนุมัติคำขอสมัครเข้าชมรมตามรายการที่เลือกทั้งหมด?"
                    data-confirm-title="อนุมัติการสมัครแบบเป็นกลุ่ม"
                    data-confirm-icon="question"
                    data-confirm-color="#198754"
                    data-confirm-btn="อนุมัติที่เลือก">
                <i class="fa-solid fa-check-double me-1"></i> อนุมัติรายการที่เลือก (<span id="selectedCount">0</span>)
            </button>
        </div>

        <div class="table-responsive">
            <table class="table align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;" class="text-center">
                            <input type="checkbox" id="selectAll" class="form-check-input" title="เลือกทั้งหมด">
                        </th>
                        <th>รหัสนักศึกษา</th><th>ชื่อ-นามสกุล</th><th>คณะ/สาขา</th>
                        <th>เบอร์โทร</th><th>ชมรม</th><th>สถานะ</th><th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($apps as $row): ?>
                    <tr>
                        <td class="text-center">
                            <?php if ($row['status'] === 'pending'): ?>
                                <input type="checkbox" name="app_ids[]" value="<?= (int)$row['id'] ?>" class="form-check-input app-checkbox">
                            <?php else: ?>
                                <input type="checkbox" class="form-check-input" disabled>
                            <?php endif; ?>
                        </td>
                        <td class="fw-bold text-primary-custom"><?= e($row['student_id']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['faculty']) ?><br><small class="text-muted"><?= e($row['major']) ?></small></td>
                        <td><?= e($row['phone']) ?></td>
                        <td><span class="badge bg-light text-dark border px-2 py-1"><?= e($row['club_name']) ?></span></td>
                        <td>
                            <?php if ($row['status'] === 'pending'): ?>
                                <span class="status-badge status-badge--pending"><i class="fa-solid fa-clock"></i> รอตรวจสอบ</span>
                            <?php elseif ($row['status'] === 'approved'): ?>
                                <span class="status-badge status-badge--approved"><i class="fa-solid fa-circle-check"></i> อนุมัติแล้ว</span>
                            <?php else: ?>
                                <span class="status-badge status-badge--rejected"><i class="fa-solid fa-circle-xmark"></i> ปฏิเสธ</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($row['status'] === 'pending'): ?>
                                <a href="<?= url('backoffice/applications/approve/' . (int) $row['id']) ?>" 
                                   class="btn btn-sm btn-success px-3 me-1"
                                   data-confirm="ยืนยันรับนักศึกษารายนี้เข้าชมรม? เมื่ออนุมัติแล้วจะเพิ่มชื่อเข้าสมาชิกชมรมโดยอัตโนมัติ"
                                   data-confirm-title="อนุมัติคำขอสมัครเข้าชมรม"
                                   data-confirm-icon="question"
                                   data-confirm-color="#198754"
                                   data-confirm-btn="อนุมัติ">
                                    <i class="fa-solid fa-check me-1"></i>อนุมัติ
                                </a>
                                <a href="<?= url('backoffice/applications/reject/' . (int) $row['id']) ?>" 
                                   class="btn btn-sm btn-outline-danger px-3"
                                   data-confirm="ยืนยันปฏิเสธคำขอสมัครเข้าร่วมชมรมนี้?"
                                   data-confirm-title="ปฏิเสธคำขอสมัครเข้าชมรม"
                                   data-confirm-icon="warning"
                                   data-confirm-color="#dc3545"
                                   data-confirm-btn="ปฏิเสธ">
                                    <i class="fa-solid fa-xmark me-1"></i>ปฏิเสธ
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">- ดำเนินการแล้ว -</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($apps)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">ไม่มีคำขอสมัครในขณะนี้</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= renderPagination($currentPage, $totalPages, 'backoffice/applications', $limit) ?>
    </div>
</form>

<script>
(function() {
    function updateBulkButton() {
        const checked = document.querySelectorAll('.app-checkbox:checked');
        const count = checked.length;
        const selectedCount = document.getElementById('selectedCount');
        const btnBulk = document.getElementById('btnBulkApprove');
        if (selectedCount) selectedCount.textContent = count;
        if (btnBulk) {
            if (count > 0) {
                btnBulk.classList.remove('d-none');
            } else {
                btnBulk.classList.add('d-none');
            }
        }
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.id === 'selectAll') {
            const checkboxes = document.querySelectorAll('.app-checkbox:not(:disabled)');
            checkboxes.forEach(cb => { cb.checked = e.target.checked; });
            updateBulkButton();
        } else if (e.target && e.target.classList.contains('app-checkbox')) {
            const selectAll = document.getElementById('selectAll');
            if (!e.target.checked && selectAll) {
                selectAll.checked = false;
            } else if (selectAll) {
                const allCheckboxes = document.querySelectorAll('.app-checkbox:not(:disabled)');
                const checkedCheckboxes = document.querySelectorAll('.app-checkbox:not(:disabled):checked');
                if (allCheckboxes.length > 0 && allCheckboxes.length === checkedCheckboxes.length) {
                    selectAll.checked = true;
                }
            }
            updateBulkButton();
        }
    });

    updateBulkButton();
})();
</script>
