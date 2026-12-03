<?php

declare(strict_types=1);

namespace Lju\Controllers;

use Lju\Core\App;
use Lju\Services\PbjService;

/**
 * Integrasi baca-saja ke sistem Pengadaan Barang & Jasa (PBJ).
 *
 * Data rencana, kebutuhan, dan penerimaan ditampilkan apa adanya dari database
 * PBJ. Penarikan ke PO lokal dilakukan dari halaman detail rencana.
 */
final class PbjController extends BaseController
{
    public function index(): void
    {
        $this->requireCan('procurement.view');

        $tab = (string) input('tab', 'rencana');
        if (!in_array($tab, ['rencana', 'kebutuhan', 'penerimaan'], true)) {
            $tab = 'rencana';
        }

        $q = trim((string) input('q', ''));
        $status = trim((string) input('status', ''));

        $tersedia = PbjService::tersedia();
        $tabelHilang = PbjService::pdo() !== null ? PbjService::tabelHilang() : [];
        $error = null;
        $ringkasan = PbjService::ringkasan();
        $rencana = [];
        $kebutuhan = [];
        $penerimaan = [];

        if ($tersedia) {
            try {
                if ($tab === 'rencana') {
                    $rencana = PbjService::rencana($q, $status);
                } elseif ($tab === 'kebutuhan') {
                    $kebutuhan = PbjService::kebutuhan($q, $status);
                } else {
                    $penerimaan = PbjService::penerimaan($q, $status);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $statusList = match ($tab) {
            'kebutuhan'  => PbjService::STATUS_KEBUTUHAN,
            'penerimaan' => PbjService::STATUS_PENERIMAAN,
            default      => PbjService::STATUS_RENCANA,
        };

        $this->page('pages/pbj/index', [
            'pageTitle'    => 'Rencana Pengadaan PBJ',
            'pageSubtitle' => 'Data pengadaan barang & jasa dari sistem PBJ (baca-saja).',
            'breadcrumbs'  => [
                ['label' => 'Pengadaan & Persediaan', 'url' => null],
                ['label' => 'Rencana PBJ', 'url' => null],
            ],
            'pageActions'  => '<a class="btn" href="' . e(url('procurement')) . '">' . icon('truck', 15) . ' Purchase Order</a>',
            'tab'          => $tab,
            'q'            => $q,
            'status'       => $status,
            'statusList'   => $statusList,
            'tersedia'     => $tersedia,
            'tabelHilang'  => $tabelHilang,
            'error'        => $error,
            'ringkasan'    => $ringkasan,
            'rencana'      => $rencana,
            'kebutuhan'    => $kebutuhan,
            'penerimaan'   => $penerimaan,
            'canManage'    => can('procurement.manage'),
        ]);
    }

    public function showRencana(string $id): void
    {
        $this->requireCan('procurement.view');

        $planId = (int) $id;
        $plan = PbjService::tersedia() ? PbjService::rencanaDetail($planId) : null;
        if ($plan === null) {
            App::abort(404, 'Rencana pengadaan PBJ tidak ditemukan atau database PBJ tidak tersedia.');
        }

        $items = PbjService::rencanaItems($planId);
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) $item['qty'] * (float) $item['est_price'];
        }

        $po = PbjService::poTertaut($planId);
        $actions = '<a class="btn" href="' . e(url('pbj')) . '">' . icon('arrow-left', 15) . ' Daftar</a>';
        if ($po !== null) {
            $actions .= '<a class="btn" href="' . e(url('procurement/' . (int) $po['id'])) . '">' . icon('truck', 15) . ' PO ' . e((string) $po['nomor']) . '</a>';
        } elseif (can('procurement.manage')) {
            $actions .= '<a class="btn btn--primary" href="' . e(url('pbj/rencana/' . $planId . '/tarik')) . '">' . icon('download', 15) . ' Tarik ke PO</a>';
        }

        $this->page('pages/pbj/rencana', [
            'pageTitle'    => 'Rencana ' . (string) $plan['plan_no'],
            'pageSubtitle' => (string) ($plan['requesting_units'] ?: 'Tanpa unit peminta') . ' · ' . rupiah((float) $plan['budget']),
            'breadcrumbs'  => [
                ['label' => 'Pengadaan & Persediaan', 'url' => null],
                ['label' => 'Rencana PBJ', 'url' => url('pbj')],
                ['label' => (string) $plan['plan_no'], 'url' => null],
            ],
            'pageActions'  => $actions,
            'plan'         => $plan,
            'items'        => $items,
            'total'        => $total,
            'po'           => $po,
            'canManage'    => can('procurement.manage'),
        ]);
    }

    public function showPenerimaan(string $id): void
    {
        $this->requireCan('procurement.view');

        $receptionId = (int) $id;
        $reception = PbjService::tersedia() ? PbjService::penerimaanDetail($receptionId) : null;
        if ($reception === null) {
            App::abort(404, 'Penerimaan barang PBJ tidak ditemukan atau database PBJ tidak tersedia.');
        }

        $items = PbjService::penerimaanItems($receptionId);
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) $item['qty_received'] * (float) $item['price'];
        }

        $this->page('pages/pbj/penerimaan', [
            'pageTitle'    => 'Penerimaan ' . (string) $reception['receive_no'],
            'pageSubtitle' => (string) ($reception['supplier'] ?: 'Supplier tidak dicatat') . ' · ' . rupiah($total),
            'breadcrumbs'  => [
                ['label' => 'Pengadaan & Persediaan', 'url' => null],
                ['label' => 'Rencana PBJ', 'url' => url('pbj', ['tab' => 'penerimaan'])],
                ['label' => (string) $reception['receive_no'], 'url' => null],
            ],
            'pageActions'  => '<a class="btn" href="' . e(url('pbj', ['tab' => 'penerimaan'])) . '">' . icon('arrow-left', 15) . ' Daftar</a>',
            'reception'    => $reception,
            'items'        => $items,
            'total'        => $total,
        ]);
    }
}
