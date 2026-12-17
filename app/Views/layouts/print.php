<?php
/**
 * Layout สำหรับหน้าพิมพ์เอกสาร / รายงาน A4 อย่างเป็นทางการ (MCRU Official Print Layout)
 * @var string $content
 * @var string|null $pageTitle
 */
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'เอกสารพิมพ์ - ระบบจัดการชมรม MCRU') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    @page {
        size: A4 portrait;
        margin: 14mm 14mm 14mm 14mm;
    }
    body {
        font-family: 'Sarabun', sans-serif;
        color: #111827;
        background: #e5e7eb;
        font-size: 14px;
        line-height: 1.5;
    }
    .print-toolbar {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: #0b2c5c;
        color: #fff;
        padding: 12px 24px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    .print-sheet {
        background: #ffffff;
        max-width: 210mm;
        min-height: 297mm;
        margin: 20px auto 40px auto;
        padding: 18mm 16mm;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        border-radius: 6px;
    }
    .doc-header {
        display: flex;
        align-items: center;
        gap: 16px;
        border-bottom: 2.5px solid #0b2c5c;
        padding-bottom: 12px;
        margin-bottom: 18px;
    }
    .doc-header img {
        width: 60px;
        height: 60px;
        object-fit: contain;
    }
    .doc-title {
        font-size: 19px;
        font-weight: 700;
        color: #0b2c5c;
        margin: 0;
    }
    .doc-subtitle {
        font-size: 13px;
        color: #4b5563;
        margin: 2px 0 0 0;
    }
    .table-print {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .table-print th,
    .table-print td {
        border: 1px solid #9ca3af;
        padding: 6px 8px;
        vertical-align: top;
    }
    .table-print th {
        background-color: #f1f5f9 !important;
        font-weight: 700;
        color: #0b2c5c;
        text-align: center;
    }
    .info-box {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 12px 14px;
        background: #f8fafc;
        margin-bottom: 16px;
    }
    .sig-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: 32px;
        page-break-inside: avoid;
    }
    .sig-box {
        text-align: center;
        font-size: 13px;
    }
    .sig-line {
        border-bottom: 1px dotted #374151;
        height: 36px;
        margin: 12px 12px 6px 12px;
    }
    .print-footer-meta {
        margin-top: 24px;
        padding-top: 8px;
        border-top: 1px dashed #cbd5e1;
        font-size: 11.5px;
        color: #6b7280;
        display: flex;
        justify-content: space-between;
    }
    @media print {
        body {
            background: #ffffff;
            font-size: 13px;
        }
        .print-toolbar, .no-print {
            display: none !important;
        }
        .print-sheet {
            box-shadow: none;
            margin: 0;
            padding: 0;
            max-width: none;
            min-height: auto;
            border-radius: 0;
        }
        tr {
            page-break-inside: avoid;
        }
        thead {
            display: table-header-group;
        }
    }
</style>
</head>
<body>
<div class="print-toolbar d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-print text-warning fs-5"></i>
        <strong><?= e($pageTitle ?? 'เอกสารสำหรับพิมพ์') ?></strong>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-warning fw-bold px-4" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> พิมพ์เอกสาร / บันทึกเป็น PDF
        </button>
        <button type="button" class="btn btn-outline-light px-3" onclick="window.close()">
            <i class="fa-solid fa-xmark me-1"></i> ปิดหน้าต่าง
        </button>
    </div>
</div>

<div class="print-sheet">
    <div class="doc-header">
        <img src="<?= asset('assets/images/mcru.png') ?>" alt="MCRU Logo">
        <div class="flex-grow-1">
            <h1 class="doc-title">กองพัฒนานักศึกษา มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</h1>
            <p class="doc-subtitle">ระบบบริหารจัดการชมรมและกิจกรรมนักศึกษา (MCRU Clubs Management System)</p>
        </div>
        <div class="text-end text-nowrap" style="font-size: 12px; color: #4b5563; flex-shrink: 0;">
            <div><strong>วันที่พิมพ์เอกสาร</strong></div>
            <div><?= formatThaiDateTime(date('Y-m-d H:i:s'), true) ?></div>
        </div>
    </div>

    <?= $content ?>

    <div class="print-footer-meta">
        <span>พิมพ์จากระบบ MCRU Clubs โดย: <?= e($_SESSION['name'] ?? 'ผู้ใช้งานระบบ') ?></span>
        <span>เอกสารอ้างอิงกองพัฒนานักศึกษา มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</span>
    </div>
</div>
</body>
</html>
