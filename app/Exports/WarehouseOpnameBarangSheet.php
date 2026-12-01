<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class WarehouseOpnameBarangSheet implements
    FromArray,
    WithTitle,
    WithStyles,
    WithStrictNullComparison
{
    public function __construct(
        private Collection $stoks,
        private Collection $transactions
    ) {
    }

    public function title(): string
    {
        return 'barang';
    }

    public function array(): array
    {
        $now = now();

        $rows = [
            [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'downloaded at ' . $now->format('d/m/Y H:i:s'),
                '',
                ''
            ],
            [
                '',
                '',
                '',
                '',
                'PT NEWWICKER INDONESIA',
                '',
                '',
                '',
                '',
                '',
                '',
                ''
            ],
            [
                '',
                '',
                '',
                '',
                'WAREHOUSE REPORT OPNAME',
                '',
                '',
                '',
                '',
                '',
                '',
                ''
            ],
            [],
            [
                'no',
                'nama',
                'kode',
                'jenis',
                'id_barang',
                'harga',
                'opname saldo',
                'date_opname',
                'AFTER OPNAME',
                '',
                'saldo',
                'date_saldo'
            ],
            [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'in',
                'out',
                '',
                ''
            ],
        ];

        // ==========================================
        // DATA BARANG
        // ==========================================

        foreach ($this->stoks as $index => $stok) {

            // Total IN setelah opname
            $in = round(
                (float) ($stok->total_in ?? 0),
                3
            );

            // Total OUT setelah opname
            $out = round(
                (float) ($stok->total_out ?? 0),
                3
            );

            // Saldo awal hasil opname
            $opname = round(
                (float) ($stok->stok_awal ?? 0),
                3
            );

            // Harga barang
            $harga = $stok->harga !== null
                ? round((float) $stok->harga, 2)
                : null;

            // Saldo mengikuti hasil Controller.
            // Tidak menghitung ulang saldo.
            $saldo = round(
                (float) $stok->saldo,
                3
            );

            $rows[] = [
                $index + 1,

                $stok->nama_barang,

                $stok->kode_barang,

                $stok->jenis,

                (int) $stok->id,

                $harga,

                $opname,

                $stok->opname_at
                ? \Carbon\Carbon::parse($stok->opname_at)
                    ->format('d/m/Y H:i:s')
                : '',

                $in,

                $out,

                $saldo,

                $now->format('d/m/Y H:i:s'),
            ];
        }

        // ==========================================
        // FOOTER
        // ==========================================

        $rows[] = [];

        $rows[] = [
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            'Cirebon, ' . $now->format('d/m/Y'),
            '',
            ''
        ];

        $rows[] = [
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            'Warehouse',
            '',
            ''
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastDataRow = max(
            7,
            6 + $this->stoks->count()
        );

        // ==========================================
        // HEADER PERUSAHAAN
        // ==========================================

        $sheet->mergeCells('E2:H2');
        $sheet->mergeCells('E3:H3');

        // Header transaksi IN / OUT
        $sheet->mergeCells('I5:J5');

        // ==========================================
        // FORMAT HEADER
        // ==========================================

        $sheet->getStyle('A5:L6')
            ->getFont()
            ->setBold(true);

        $sheet->getStyle('A5:L6')
            ->getAlignment()
            ->setHorizontal(
                Alignment::HORIZONTAL_CENTER
            );

        $sheet->getStyle('A5:L6')
            ->getAlignment()
            ->setVertical(
                Alignment::VERTICAL_CENTER
            );

        $sheet->getStyle('A5:L6')
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle('thin');

        // ==========================================
        // JUDUL
        // ==========================================

        $sheet->getStyle('E2:H3')
            ->getAlignment()
            ->setHorizontal(
                Alignment::HORIZONTAL_CENTER
            );

        // ==========================================
        // ISI TABEL
        // ==========================================

        $sheet->getStyle("A7:L{$lastDataRow}")
            ->getFont()
            ->setBold(false);

        $sheet->getStyle("A7:L{$lastDataRow}")
            ->getAlignment()
            ->setHorizontal(
                Alignment::HORIZONTAL_LEFT
            );

        // ==========================================
        // ALIGNMENT KOLOM ANGKA
        // ==========================================

        $sheet->getStyle("E7:G{$lastDataRow}")
            ->getAlignment()
            ->setHorizontal(
                Alignment::HORIZONTAL_RIGHT
            );

        $sheet->getStyle("I7:K{$lastDataRow}")
            ->getAlignment()
            ->setHorizontal(
                Alignment::HORIZONTAL_RIGHT
            );

        // ==========================================
        // FORMAT HARGA RUPIAH
        // ==========================================

        $sheet->getStyle("F7:F{$lastDataRow}")
            ->getNumberFormat()
            ->setFormatCode('"Rp" #,##0');

        // ==========================================
        // FORMAT QTY OPNAME
        // Maksimal 3 desimal
        // ==========================================

        $sheet->getStyle("G7:G{$lastDataRow}")
            ->getNumberFormat()
            ->setFormatCode('#,##0.###');

        // ==========================================
        // FORMAT QTY IN, OUT, DAN SALDO
        // Maksimal 3 desimal
        // ==========================================

        $sheet->getStyle("I7:K{$lastDataRow}")
            ->getNumberFormat()
            ->setFormatCode('#,##0.###');

        // ==========================================
        // LEBAR KOLOM
        // ==========================================

        foreach ([
            'A' => 7,
            'B' => 34,
            'C' => 20,
            'D' => 22,
            'E' => 15,
            'F' => 19,
            'G' => 19,
            'H' => 23,
            'I' => 15,
            'J' => 15,
            'K' => 18,
            'L' => 23,
        ] as $col => $width) {

            $sheet->getColumnDimension($col)
                ->setWidth($width);
        }

        // ==========================================
        // FREEZE HEADER
        // ==========================================

        $sheet->freezePane('A7');

        return [];
    }
}
