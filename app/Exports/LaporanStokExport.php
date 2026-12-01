<?php

namespace App\Exports;

use App\Models\Stok;
use App\Models\TransaksiStok;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanStokExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithColumnFormatting,
    WithStyles,
    WithStrictNullComparison
{
    protected $jenis;
    protected $search;
    protected $opname;

    protected $nomor = 0;

    public function __construct(
        $jenis = null,
        $search = null,
        $opname = null
    ) {
        $this->jenis = trim((string) $jenis);
        $this->search = trim((string) $search);
        $this->opname = trim((string) $opname);
    }

    /**
     * Ambil data laporan stok.
     * Mengikuti LaporanController@index.
     */
    public function collection()
    {
        $this->nomor = 0;

        // ==========================================
        // 1. AMBIL MASTER STOK
        // ==========================================

        $stoks = Stok::query()

            ->when(
                $this->opname === 'has_opname',
                function ($query) {
                    $query->where('is_opname', true)
                        ->whereNotNull('opname_at');
                }
            )

            ->when(
                $this->jenis !== '',
                function ($query) {
                    $query->where('jenis', $this->jenis);
                }
            )

            ->when(
                $this->search !== '',
                function ($query) {
                    $search = $this->search;

                    $query->where(function ($q) use ($search) {
                        $q->where(
                            'kode_barang',
                            'LIKE',
                            '%' . $search . '%'
                        )->orWhere(
                            'nama_barang',
                            'LIKE',
                            '%' . $search . '%'
                        );
                    });
                }
            )

            ->orderBy('nama_barang')
            ->orderBy('id')
            ->get();

        if ($stoks->isEmpty()) {
            return $stoks;
        }

        $ids = $stoks->pluck('id')->all();

        // ==========================================
        // 2. HITUNG TOTAL IN DAN OUT
        // ==========================================

        $totals = TransaksiStok::query()

            ->join(
                'stoks',
                'stoks.id',
                '=',
                'transaksi_stoks.stok_id'
            )

            ->whereIn(
                'transaksi_stoks.stok_id',
                $ids
            )

            ->where(function ($query) {

                // ==================================
                // BARANG SUDAH OPNAME
                // ==================================

                $query->where(function ($q) {

                    $q->where('stoks.is_opname', true)

                        ->whereNotNull('stoks.opname_at')

                        ->where(function ($cutoffQuery) {

                            // Transaksi setelah tanggal opname
                            $cutoffQuery->whereRaw(
                                'DATE(transaksi_stoks.tanggal)
                                > DATE(stoks.opname_at)'
                            )

                            // Transaksi pada tanggal yang sama
                            ->orWhere(function ($sameDay) {

                                $sameDay->whereRaw(
                                    'DATE(transaksi_stoks.tanggal)
                                    = DATE(stoks.opname_at)'
                                )

                                ->whereRaw(
                                    'TIME(transaksi_stoks.created_at)
                                    > TIME(stoks.opname_at)'
                                );
                            });
                        })

                        // Kecualikan transaksi penanda opname
                        ->where(function ($sub) {

                            $sub->whereNull(
                                'transaksi_stoks.keterangan'
                            )

                            ->orWhere(
                                'transaksi_stoks.keterangan',
                                'NOT LIKE',
                                '%opname%'
                            );
                        });
                })

                // ==================================
                // BARANG BELUM OPNAME
                // RUMUS ORIGINAL TETAP DIPAKAI
                // ==================================

                ->orWhere(function ($q) {

                    $q->where(function ($sub) {

                        $sub->where(
                            'stoks.is_opname',
                            false
                        )

                        ->orWhereNull('stoks.is_opname')

                        ->orWhereNull('stoks.opname_at');
                    });
                });
            })

            ->select('transaksi_stoks.stok_id')

            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN transaksi_stoks.tipe = 'in'
                            THEN transaksi_stoks.qty
                            ELSE 0
                        END
                    ), 0
                ) AS total_in
            ")

            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN transaksi_stoks.tipe = 'out'
                            THEN transaksi_stoks.qty
                            ELSE 0
                        END
                    ), 0
                ) AS total_out
            ")

            ->groupBy('transaksi_stoks.stok_id')

            ->get()

            ->keyBy('stok_id');

        // ==========================================
        // 3. HITUNG SALDO SETIAP BARANG
        // ==========================================

        return $stoks->map(function ($stok) use ($totals) {

            $total = $totals->get($stok->id);

            $totalIn = (float) ($total->total_in ?? 0);
            $totalOut = (float) ($total->total_out ?? 0);

            $hasOpnameCutoff =
                (bool) $stok->is_opname
                && !empty($stok->opname_at);

            if ($hasOpnameCutoff) {

                // Sudah opname
                $saldo =
                    (float) ($stok->stok_awal ?? 0)
                    + $totalIn
                    - $totalOut;

            } else {

                // Belum opname: rumus original
                $saldo = $totalIn - $totalOut;
            }

            // Pembulatan dilakukan setelah perhitungan
            $stok->total_in = round($totalIn, 3);
            $stok->total_out = round($totalOut, 3);
            $stok->saldo = round($saldo, 3);

            return $stok;
        });
    }

    /**
     * Header Excel.
     */
    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Jenis',
            'Satuan',
            'Harga',
            'Saldo',
            'Stok In',
            'Stok Out',
            'Tanggal',
            'Aksi',
            'Detail',
        ];
    }

    /**
     * Pemetaan setiap baris Excel.
     */
    public function map($stok): array
    {
        $this->nomor++;

        return [
            $this->nomor,

            $stok->kode_barang,

            $stok->nama_barang,

            $stok->jenis,

            $stok->satuan,

            round((float) ($stok->harga ?? 0), 2),

            round((float) ($stok->saldo ?? 0), 3),

            round((float) ($stok->total_in ?? 0), 3),

            round((float) ($stok->total_out ?? 0), 3),

            now()->format('Y-m-d'),

            '-',

            url('/laporan/detail/' . $stok->id),
        ];
    }

    /**
     * Format angka Excel.
     */
    public function columnFormats(): array
    {
        return [

            // Harga
            'F' => '#,##0.##',

            // Saldo
            'G' => '#,##0.###',

            // Stok In
            'H' => '#,##0.###',

            // Stok Out
            'I' => '#,##0.###',

            // Tanggal
            'J' => 'yyyy-mm-dd',
        ];
    }

    /**
     * Styling worksheet.
     */
    public function styles(Worksheet $sheet)
    {
        // Header tebal
        $sheet->getStyle('A1:L1')
            ->getFont()
            ->setBold(true);

        // Warna latar header
        $sheet->getStyle('A1:L1')
            ->getFill()
            ->setFillType(
                \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
            );

        $sheet->getStyle('A1:L1')
            ->getFill()
            ->getStartColor()
            ->setRGB('D9EAF7');

        // Header rata tengah
        $sheet->getStyle('A1:L1')
            ->getAlignment()
            ->setHorizontal('center');

        // Aktifkan filter Excel
        $sheet->setAutoFilter(
            'A1:L' . $sheet->getHighestRow()
        );

        // Bekukan header
        $sheet->freezePane('A2');

        return [];
    }
}
