<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">ประวัติการแจ้งเตือนอีเมล</h1>
            <p class="page-subtitle">รายการล่าสุดสูงสุด 100 รายการจาก <span class="mono">storage/logs/email.log</span></p>
        </div>
        <span class="chip-badge mono"><?= count($entries) ?> รายการ</span>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (empty($entries)): ?>
                <div class="empty-state">
                    <p class="empty-state-title">ยังไม่มีประวัติการส่งอีเมล</p>
                    <p class="empty-state-text">เมื่อมีการเปิดใบงาน จ่ายงาน หรือปิดงาน บันทึกการแจ้งเตือนจะปรากฏที่นี่</p>
                </div>
            <?php else: ?>
                <pre class="log-pre"><?php foreach ($entries as $line): ?><?= e($line) . "\n" ?><?php endforeach; ?></pre>
            <?php endif; ?>
        </div>
    </div>
</div>
