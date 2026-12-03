<?php
/**
 * Detail penerimaan barang PBJ.
 *
 * @var array $reception
 * @var array $items
 * @var float $total
 */
use Lju\Services\PbjService;
$checklist = [
    'chk_qty'       => 'Kuantitas',
    'chk_spec'      => 'Spesifikasi',
    'chk_condition' => 'Kondisi',
    'chk_docs'      => 'Dokumen',
];
?>
<div class="summary-strip mb-16" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="summary-item">
        <div class="summary-label">Nilai Penerimaan</div>
        <div class="summary-value"><?= e(rupiah_short($total)) ?></div>
        <div class="tiny muted">Qty diterima × harga</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Jumlah Item</div>
        <div class="summary-value"><?= count($items) ?></div>
        <div class="tiny muted">Baris penerimaan</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Supplier</div>
        <div class="summary-value" style="font-size:16px"><?= e((string) ($reception['supplier'] ?: '—')) ?></div>
        <div class="tiny muted"><?= e((string) ($reception['invoice_no'] ?: 'Tanpa nomor invoice')) ?></div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Status PBJ</div>
        <div class="summary-value" style="font-size:16px">
            <span class="badge badge--<?= e(PbjService::varianStatus((string) $reception['status'])) ?>">
                <?= e(PbjService::labelStatus((string) $reception['status'], 'penerimaan')) ?>
            </span>
        </div>
        <div class="tiny muted"><?= e(tanggal($reception['receive_date'])) ?></div>
    </div>
</div>

<div class="grid-main mb-16">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Informasi Penerimaan</h2>
                <div class="card-sub">Dokumen penerimaan dari sistem PBJ.</div>
            </div>
            <span class="pill mono"><?= e((string) $reception['receive_no']) ?></span>
        </div>
        <div class="card-body">
            <dl class="small" style="display:grid;grid-template-columns:150px 1fr;gap:8px 12px">
                <dt class="muted">Tanggal Terima</dt><dd><?= e(tanggal($reception['receive_date'])) ?></dd>
                <dt class="muted">Supplier</dt><dd><?= e((string) ($reception['supplier'] ?: '—')) ?></dd>
                <dt class="muted">Invoice</dt><dd class="mono"><?= e((string) ($reception['invoice_no'] ?: '—')) ?></dd>
                <dt class="muted">Rencana Terkait</dt>
                <dd><?= $reception['plan_id'] ? 'PBJ #' . (int) $reception['plan_id'] : '—' ?></dd>
                <dt class="muted">Permintaan Terkait</dt>
                <dd><?= $reception['need_id'] ? 'PBJ #' . (int) $reception['need_id'] : '—' ?></dd>
                <dt class="muted">Dicatat</dt><dd><?= e(tanggal_waktu($reception['created_at'])) ?></dd>
            </dl>
            <?php if (!empty($reception['note'])): ?>
                <div class="notice notice--info mt-16">
                    <?= icon('info', 15) ?>
                    <div class="tiny"><?= nl2br(e((string) $reception['note'])) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pemeriksaan</h2>
                <div class="card-sub">Checklist yang dicatat petugas penerima.</div>
            </div>
        </div>
        <div class="card-body">
            <?php foreach ($checklist as $key => $label): ?>
                <div class="row" style="justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                    <span class="small"><?= e($label) ?></span>
                    <?= ((int) ($reception[$key] ?? 0) === 1) ? badge('Sesuai', 'sukses') : badge('Belum / tidak', 'warning') ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card card--flush">
    <div class="card-head">
        <div>
            <h2 class="card-title">Item Diterima</h2>
            <div class="card-sub"><?= count($items) ?> baris · nilai <?= e(rupiah($total)) ?></div>
        </div>
    </div>
    <?php if ($items === []): ?>
        <div class="empty-state">
            <div class="icon-wrap"><?= icon('truck', 22) ?></div>
            <h3>Belum ada item penerimaan</h3>
            <p>Periksa kembali data pada sistem PBJ.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>Nama Barang / Jasa</th>
                        <th style="width:130px">Kategori</th>
                        <th class="num" style="width:90px">Dipesan</th>
                        <th class="num" style="width:90px">Diterima</th>
                        <th style="width:80px">Satuan</th>
                        <th class="num" style="width:140px">Harga</th>
                        <th class="num" style="width:150px">Subtotal</th>
                        <th style="width:90px">Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td class="muted"><?= $index + 1 ?></td>
                            <td class="small strong"><?= e((string) $item['item_name']) ?></td>
                            <td><span class="pill"><?= e(str_replace('_', ' ', (string) $item['category'])) ?></span></td>
                            <td class="num mono"><?= e(number_format((float) $item['qty_ordered'], 0, ',', '.')) ?></td>
                            <td class="num mono"><?= e(number_format((float) $item['qty_received'], 0, ',', '.')) ?></td>
                            <td class="small"><?= e((string) $item['unit']) ?></td>
                            <td class="num mono"><?= e(rupiah((float) $item['price'])) ?></td>
                            <td class="num mono"><?= e(rupiah((float) $item['qty_received'] * (float) $item['price'])) ?></td>
                            <td><?= ((int) $item['to_stock'] === 1) ? badge('Masuk', 'info') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="7" class="right strong small">Total diterima</td>
                        <td class="num mono strong"><?= e(rupiah($total)) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
