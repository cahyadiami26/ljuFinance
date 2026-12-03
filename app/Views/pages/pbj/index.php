<?php
/**
 * Integrasi rencana pengadaan PBJ (baca-saja).
 *
 * @var string $tab
 * @var string $q
 * @var string $status
 * @var array $statusList
 * @var bool $tersedia
 * @var array $tabelHilang
 * @var string|null $error
 * @var array $ringkasan
 * @var array $rencana
 * @var array $kebutuhan
 * @var array $penerimaan
 * @var bool $canManage
 */
use Lju\Services\PbjService;

$tabUrl = static fn (string $target): string => url('pbj', array_filter(['tab' => $target, 'q' => $q, 'status' => '']));
?>
<div class="summary-strip mb-16" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="summary-item">
        <div class="summary-label">Rencana Pengadaan</div>
        <div class="summary-value"><?= (int) ($ringkasan['rencana'] ?? 0) ?></div>
        <div class="tiny muted">Seluruh status</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Nilai Anggaran Rencana</div>
        <div class="summary-value"><?= e(rupiah_short((float) ($ringkasan['rencana_nilai'] ?? 0))) ?></div>
        <div class="tiny muted">Kolom budget PBJ</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Permintaan Kebutuhan</div>
        <div class="summary-value"><?= (int) ($ringkasan['kebutuhan'] ?? 0) ?></div>
        <div class="tiny muted">Seluruh unit</div>
    </div>
    <div class="summary-item">
        <div class="summary-label">Penerimaan Tercatat</div>
        <div class="summary-value"><?= (int) ($ringkasan['penerimaan'] ?? 0) ?></div>
        <div class="tiny muted"><?= e(rupiah_short((float) ($ringkasan['penerimaan_nilai'] ?? 0))) ?></div>
    </div>
</div>

<?php if (!$tersedia): ?>
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Koneksi PBJ belum tersedia</h2>
                <div class="card-sub">Integrasi bersifat baca-saja dan tidak mengubah data PBJ.</div>
            </div>
            <span class="badge badge--warning">Tidak terhubung</span>
        </div>
        <div class="card-body">
            <div class="notice notice--warning">
                <?= icon('alert', 16) ?>
                <div>
                    <div class="small strong">Aplikasi tidak dapat membaca database PBJ.</div>
                    <div class="tiny muted mt-8">
                        Periksa <span class="mono">pbj.db</span> (default <span class="mono">ljucoid_pbj</span>),
                        host/port, serta izin <span class="mono">SELECT</span> pengguna database ke tabel PBJ.
                        Kredensial dapat diisi terpisah melalui <span class="mono">pbj.user</span> dan
                        <span class="mono">pbj.pass</span> pada <span class="mono">config/config.local.php</span>.
                    </div>
                </div>
            </div>
            <?php if ($tabelHilang !== []): ?>
                <div class="mt-12 small">
                    <span class="muted">Tabel yang belum ditemukan:</span>
                    <?php foreach ($tabelHilang as $tabel): ?>
                        <span class="pill mono"><?= e((string) $tabel) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="notice notice--info mt-16">
                <?= icon('info', 16) ?>
                <div class="tiny">
                    Contoh izin: <span class="mono">GRANT SELECT ON ljucoid_pbj.* TO 'user_finance'@'localhost';</span>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php if ($error !== null): ?>
        <div class="flash flash--error mb-16">
            <?= icon('alert', 18) ?>
            <div><div class="small"><?= e($error) ?></div></div>
        </div>
    <?php endif; ?>

    <div class="toolbar mb-16">
        <div class="row" style="gap:6px">
            <a class="btn btn--sm <?= $tab === 'rencana' ? 'btn--primary' : '' ?>" href="<?= e($tabUrl('rencana')) ?>">
                <?= icon('file', 14) ?> Rencana
            </a>
            <a class="btn btn--sm <?= $tab === 'kebutuhan' ? 'btn--primary' : '' ?>" href="<?= e($tabUrl('kebutuhan')) ?>">
                <?= icon('list', 14) ?> Kebutuhan
            </a>
            <a class="btn btn--sm <?= $tab === 'penerimaan' ? 'btn--primary' : '' ?>" href="<?= e($tabUrl('penerimaan')) ?>">
                <?= icon('truck', 14) ?> Penerimaan
            </a>
        </div>
        <span class="spacer"></span>
        <form class="search-box" method="get" action="<?= e(url('pbj')) ?>">
            <input type="hidden" name="r" value="pbj">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <?= icon('search', 16) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nomor, unit, supplier…">
        </form>
        <form method="get" action="<?= e(url('pbj')) ?>" class="row" style="gap:8px">
            <input type="hidden" name="r" value="pbj">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="hidden" name="q" value="<?= e($q) ?>">
            <select class="filter-select" name="status" data-autosubmit>
                <option value="">Semua status</option>
                <?php foreach ($statusList as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= $status === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($tab === 'rencana'): ?>
        <div class="card card--flush">
            <?php if ($rencana === []): ?>
                <div class="empty-state">
                    <div class="icon-wrap"><?= icon('package', 22) ?></div>
                    <h3>Belum ada rencana pengadaan</h3>
                    <p>Rencana yang dibuat pada sistem PBJ akan tampil di sini setelah tersinkron.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:150px">Nomor Rencana</th>
                                <th style="width:105px">Tanggal</th>
                                <th>Unit Peminta</th>
                                <th style="width:110px">Prioritas</th>
                                <th class="num" style="width:150px">Anggaran</th>
                                <th style="width:110px">Item</th>
                                <th style="width:150px">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rencana as $row): ?>
                                <tr>
                                    <td>
                                        <a class="mono strong" href="<?= e(url('pbj/rencana/' . (int) $row['id'])) ?>"><?= e((string) $row['plan_no']) ?></a>
                                    </td>
                                    <td class="small"><?= e(tanggal($row['plan_date'])) ?></td>
                                    <td class="small"><?= e((string) ($row['requesting_units'] ?: '—')) ?></td>
                                    <td><span class="pill"><?= e((string) $row['priority']) ?></span></td>
                                    <td class="num mono"><?= e(rupiah((float) $row['budget'])) ?></td>
                                    <td class="small"><?= (int) $row['jumlah_item'] ?> item</td>
                                    <td>
                                        <span class="badge badge--<?= e(PbjService::varianStatus((string) $row['status'])) ?>">
                                            <?= e(PbjService::labelStatus((string) $row['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php elseif ($tab === 'kebutuhan'): ?>
        <div class="card card--flush">
            <?php if ($kebutuhan === []): ?>
                <div class="empty-state">
                    <div class="icon-wrap"><?= icon('list', 22) ?></div>
                    <h3>Belum ada permintaan kebutuhan</h3>
                    <p>Permintaan kebutuhan dari unit akan tampil di sini.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:150px">Nomor Permintaan</th>
                                <th style="width:105px">Diajukan</th>
                                <th>Bidang / Divisi</th>
                                <th>Keperluan</th>
                                <th style="width:110px">Item</th>
                                <th style="width:150px">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kebutuhan as $row): ?>
                                <tr>
                                    <td class="mono strong"><?= e((string) $row['request_no']) ?></td>
                                    <td class="small"><?= e(tanggal($row['created_at'])) ?></td>
                                    <td class="small"><?= e(trim((string) ($row['nama_bidang'] ?? '') . ' · ' . (string) ($row['nama_divisi'] ?? ''), ' ·') ?: '—') ?></td>
                                    <td class="small"><?= e(mb_substr((string) ($row['purpose'] ?? '—'), 0, 80)) ?></td>
                                    <td class="small"><?= (int) $row['jumlah_item'] ?> item</td>
                                    <td>
                                        <span class="badge badge--<?= e(PbjService::varianStatus((string) $row['status'])) ?>">
                                            <?= e(PbjService::labelStatus((string) $row['status'], 'kebutuhan')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card card--flush">
            <?php if ($penerimaan === []): ?>
                <div class="empty-state">
                    <div class="icon-wrap"><?= icon('truck', 22) ?></div>
                    <h3>Belum ada penerimaan barang</h3>
                    <p>Penerimaan yang dicatat pada sistem PBJ akan tampil di sini.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:150px">Nomor Terima</th>
                                <th style="width:105px">Tanggal</th>
                                <th>Supplier</th>
                                <th style="width:130px">Invoice</th>
                                <th style="width:110px">Item</th>
                                <th class="num" style="width:150px">Nilai</th>
                                <th style="width:150px">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penerimaan as $row): ?>
                                <tr>
                                    <td>
                                        <a class="mono strong" href="<?= e(url('pbj/penerimaan/' . (int) $row['id'])) ?>"><?= e((string) $row['receive_no']) ?></a>
                                    </td>
                                    <td class="small"><?= e(tanggal($row['receive_date'])) ?></td>
                                    <td class="small"><?= e((string) ($row['supplier'] ?: '—')) ?></td>
                                    <td class="mono small"><?= e((string) ($row['invoice_no'] ?: '—')) ?></td>
                                    <td class="small"><?= (int) $row['jumlah_item'] ?> item</td>
                                    <td class="num mono"><?= e(rupiah((float) $row['nilai_item'])) ?></td>
                                    <td>
                                        <span class="badge badge--<?= e(PbjService::varianStatus((string) $row['status'])) ?>">
                                            <?= e(PbjService::labelStatus((string) $row['status'], 'penerimaan')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
