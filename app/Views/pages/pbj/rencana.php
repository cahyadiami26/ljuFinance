<?php
/**
 * Detail rencana pengadaan PBJ.
 *
 * @var array $plan
 * @var array $items
 * @var float $total
 * @var array|null $po
 * @var bool $canManage
 */
use Lju\Services\PbjService;
?>
<div class="summary-strip mb-16" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="summary-item">
        <div class="summary-label">Anggaran Rencana</div>
        <div class="summary-value"><?= e(rupiah_short((float) $plan['budget'])) ?></div>
        <div class="tiny muted">Kolom budget PBJ</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Nilai Estimasi Item</div>
        <div class="summary-value"><?= e(rupiah_short($total)) ?></div>
        <div class="tiny muted">Qty × harga estimasi</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Jumlah Item</div>
        <div class="summary-value"><?= count($items) ?></div>
        <div class="tiny muted">Baris rencana</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Status PBJ</div>
        <div class="summary-value" style="font-size:16px">
            <span class="badge badge--<?= e(PbjService::varianStatus((string) $plan['status'])) ?>">
                <?= e(PbjService::labelStatus((string) $plan['status'])) ?>
            </span>
        </div>
        <div class="tiny muted"><?= e((string) $plan['priority']) ?></div>
    </div>
</div>

<?php if ($po !== null): ?>
    <div class="notice notice--info mb-16">
        <?= icon('truck', 16) ?>
        <div class="small">
            Rencana ini sudah ditarik menjadi PO lokal
            <a class="strong" href="<?= e(url('procurement/' . (int) $po['id'])) ?>"><?= e((string) $po['nomor']) ?></a>
            (status <?= e((string) $po['status']) ?>).
        </div>
    </div>
<?php endif; ?>

<div class="grid-main mb-16">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Informasi Rencana</h2>
                <div class="card-sub">Nomor dan tanggal mengikuti dokumen PBJ.</div>
            </div>
            <span class="pill mono"><?= e((string) $plan['plan_no']) ?></span>
        </div>
        <div class="card-body">
            <dl class="small" style="display:grid;grid-template-columns:150px 1fr;gap:8px 12px">
                <dt class="muted">Tanggal Rencana</dt><dd><?= e(tanggal($plan['plan_date'])) ?></dd>
                <dt class="muted">Unit Peminta</dt><dd><?= e((string) ($plan['requesting_units'] ?: '—')) ?></dd>
                <dt class="muted">Prioritas</dt><dd><?= e((string) $plan['priority']) ?></dd>
                <dt class="muted">Status</dt><dd><?= e(PbjService::labelStatus((string) $plan['status'])) ?></dd>
                <dt class="muted">Dibuat</dt><dd><?= e(tanggal_waktu($plan['created_at'])) ?></dd>
                <dt class="muted">Diperbarui</dt><dd><?= e(tanggal_waktu($plan['updated_at'])) ?></dd>
            </dl>
            <?php if (!empty($plan['note'])): ?>
                <div class="notice notice--info mt-16">
                    <?= icon('info', 15) ?>
                    <div class="tiny"><?= nl2br(e((string) $plan['note'])) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Penarikan ke PO</h2>
                <div class="card-sub">Vendor dan akun tetap dipilih di aplikasi keuangan.</div>
            </div>
        </div>
        <div class="card-body">
            <p class="small muted">
                Rencana PBJ tidak menyimpan vendor final maupun akun COA. Saat ditarik, item, qty,
                satuan, dan harga estimasi akan disalin ke form PO baru; lengkapi vendor dan akun
                sebelum menyimpan.
            </p>
            <?php if ($po !== null): ?>
                <a class="btn btn--primary mt-12" href="<?= e(url('procurement/' . (int) $po['id'])) ?>">
                    <?= icon('truck', 15) ?> Buka PO <?= e((string) $po['nomor']) ?>
                </a>
            <?php elseif ($canManage): ?>
                <a class="btn btn--primary mt-12" href="<?= e(url('pbj/rencana/' . (int) $plan['id'] . '/tarik')) ?>">
                    <?= icon('download', 15) ?> Tarik ke PO
                </a>
            <?php else: ?>
                <div class="notice notice--warning mt-12">
                    <?= icon('lock', 15) ?>
                    <div class="tiny">Anda tidak memiliki hak <span class="mono">procurement.manage</span> untuk menarik rencana ini.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card card--flush">
    <div class="card-head">
        <div>
            <h2 class="card-title">Item Rencana</h2>
            <div class="card-sub"><?= count($items) ?> baris · estimasi <?= e(rupiah($total)) ?></div>
        </div>
    </div>
    <?php if ($items === []): ?>
        <div class="empty-state">
            <div class="icon-wrap"><?= icon('package', 22) ?></div>
            <h3>Rencana tanpa item</h3>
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
                        <th class="num" style="width:80px">Qty</th>
                        <th style="width:80px">Satuan</th>
                        <th class="num" style="width:140px">Harga Estimasi</th>
                        <th class="num" style="width:150px">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td class="muted"><?= $index + 1 ?></td>
                            <td class="small strong"><?= e((string) $item['item_name']) ?></td>
                            <td><span class="pill"><?= e(str_replace('_', ' ', (string) $item['category'])) ?></span></td>
                            <td class="num mono"><?= e(number_format((float) $item['qty'], 0, ',', '.')) ?></td>
                            <td class="small"><?= e((string) $item['unit']) ?></td>
                            <td class="num mono"><?= e(rupiah((float) $item['est_price'])) ?></td>
                            <td class="num mono"><?= e(rupiah((float) $item['qty'] * (float) $item['est_price'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="right strong small">Total estimasi</td>
                        <td class="num mono strong"><?= e(rupiah($total)) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
