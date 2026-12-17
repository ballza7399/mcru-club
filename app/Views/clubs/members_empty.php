<div class="card-custom p-5 text-center">
    <i class="fa-solid fa-folder-open fs-1 text-muted opacity-50 mb-3"></i>
    <h5 class="fw-bold text-primary-custom mb-2"><?= e($pageTitle ?? 'ไม่พบข้อมูลชมรม') ?></h5>
    <p class="text-muted mb-3"><?= e($message ?? 'ยังไม่มีข้อมูลชมรมที่สามารถจัดการได้ในขณะนี้') ?></p>
    <a href="<?= url('backoffice') ?>" class="btn btn-outline-primary rounded-pill px-4">กลับหน้าภาพรวม</a>
</div>
