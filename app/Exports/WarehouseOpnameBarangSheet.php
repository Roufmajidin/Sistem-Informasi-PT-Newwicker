<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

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

            // ROW 1 - Download timestamp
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

            // ROW 2 - Company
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

            // ROW 3 - Title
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

            // ROW 4 - Main header
            [
                'NO',
                'NAMA BARANG',
                'KODE BARANG',
                'JENIS',
                'ID BARANG',
                'HARGA',
                'OPNAME SALDO',
                'DATE OPNAME',
                'AFTER OPNAME',
                '',
                'SALDO',
                'DATE SALDO'
            ],

            // ROW 5 - Sub header
            [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'IN',
                'OUT',
                '',
                ''
            ],
        ];

        // ==========================================
        // DATA BARANG - MULAI ROW 6
        // ==========================================

        foreach ($this->stoks->values() as $index => $stok) {

            $in = round(
                (float) ($stok->total_in ?? 0),
                3
            );

            $out = round(
                (float) ($stok->total_out ?? 0),
                3
            );

            $opname = round(
                (float) ($stok->stok_awal ?? 0),
                3
            );

            $harga = $stok->harga !== null
                ? round((float) $stok->harga, 2)
                : null;

            // Saldo tetap mengikuti Controller.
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

        $rows[] = array_fill(0, 12, '');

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
        $firstDataRow = 6;
        $lastDataRow = 5 + $this->stoks->count();

        // ==========================================
        // DEFAULT FONT
        // ==========================================

        $sheet->getParent()
            ->getDefaultStyle()
            ->getFont()
            ->setName('Calibri')
            ->setSize(11);

        // ==========================================
        // HEADER PERUSAHAAN
        // ==========================================

        $sheet->mergeCells('J1:L1');
        $sheet->mergeCells('E2:H2');
        $sheet->mergeCells('E3:H3');

        $sheet->getStyle('J1:L1')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getStyle('J1:L1')
            ->getFont()
            ->setItalic(true)
            ->setSize(9)
            ->getColor()
            ->setRGB('64748B');

        $sheet->getStyle('E2:H3')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->getStyle('E2:H2')
            ->getFont()
            ->setBold(true)
            ->setSize(15)
            ->getColor()
            ->setRGB('17365D');

        $sheet->getStyle('E3:H3')
            ->getFont()
            ->setBold(true)
            ->setSize(13);

        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(27);
        $sheet->getRowDimension(3)->setRowHeight(25);

        // ==========================================
        // MERGE HEADER VERTIKAL
        // ==========================================

        foreach ([
            'A',
            'B',
            'C',
            'D',
            'E',
            'F',
            'G',
            'H',
            'K',
            'L'
        ] as $col) {

            $sheet->mergeCells(
                "{$col}4:{$col}5"
            );
        }

        // ==========================================
        // MERGE AFTER OPNAME
        // ==========================================

        $sheet->mergeCells('I4:J4');

        // Pastikan IN dan OUT terpisah.
        $sheet->setCellValue('I4', 'AFTER OPNAME');
        $sheet->setCellValue('I5', 'IN');
        $sheet->setCellValue('J5', 'OUT');

        // ==========================================
        // STYLE HEADER
        // ==========================================

        $sheet->getStyle('A4:L5')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
            ],

            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => '17365D',
                ],
            ],

            'alignment' => [
                'horizontal' =>
                    Alignment::HORIZONTAL_CENTER,

                'vertical' =>
                    Alignment::VERTICAL_CENTER,

                'wrapText' => true,
            ],

            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => [
                        'rgb' => 'B8C9DD',
                    ],
                ],
            ],
        ]);

        $sheet->getRowDimension(4)->setRowHeight(25);
        $sheet->getRowDimension(5)->setRowHeight(23);

        // ==========================================
        // WARNA HEADER IN
        // ==========================================

        $sheet->getStyle('I5')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('218354');

        // ==========================================
        // WARNA HEADER OUT
        // ==========================================

        $sheet->getStyle('J5')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('C0504D');

        // ==========================================
        // WARNA HEADER SALDO
        // ==========================================

        $sheet->getStyle('K4:K5')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('176B52');

        // ==========================================
        // STYLE DATA BARANG
        // ==========================================

        if ($lastDataRow >= $firstDataRow) {

            $dataRange = "A{$firstDataRow}:L{$lastDataRow}";

            $sheet->getStyle($dataRange)->applyFromArray([
                'font' => [
                    'bold' => false,
                    'size' => 11,
                    'color' => [
                        'rgb' => '1E293B',
                    ],
                ],

                'alignment' => [
                    'vertical' =>
                        Alignment::VERTICAL_CENTER,
                ],

                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => [
                            'rgb' => 'DCE3EB',
                        ],
                    ],
                ],
            ]);

            // Alternating row colors
            for (
                $row = $firstDataRow;
                $row <= $lastDataRow;
                $row++
            ) {

                $sheet->getRowDimension($row)
                    ->setRowHeight(22);

                if ($row % 2 === 0) {

                    $sheet->getStyle("A{$row}:L{$row}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('F1F5F9');
                }
            }

            // ======================================
            // ALIGNMENT
            // ======================================

            $sheet->getStyle("A6:A{$lastDataRow}")
                ->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_CENTER
                );

            $sheet->getStyle("B6:D{$lastDataRow}")
                ->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_LEFT
                );

            $sheet->getStyle("E6:G{$lastDataRow}")
                ->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_RIGHT
                );

            $sheet->getStyle("I6:K{$lastDataRow}")
                ->getAlignment()
                ->setHorizontal(
                    Alignment::HORIZONTAL_RIGHT
                );

            foreach (['H', 'L'] as $col) {

                $sheet->getStyle(
                    "{$col}6:{$col}{$lastDataRow}"
                )
                    ->getAlignment()
                    ->setHorizontal(
                        Alignment::HORIZONTAL_CENTER
                    );
            }

            // ======================================
            // FORMAT HARGA
            // ======================================

            $sheet->getStyle("F6:F{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('"Rp" #,##0');

            // ======================================
            // FORMAT QTY
            // Tidak ada titik menggantung.
            // Tetap numeric untuk SUM.
            // ======================================

            $sheet->getStyle("G6:G{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('General');

            $sheet->getStyle("I6:K{$lastDataRow}")
                ->getNumberFormat()
                ->setFormatCode('General');

            // ======================================
            // WARNA ANGKA IN
            // ======================================

            $sheet->getStyle("I6:I{$lastDataRow}")
                ->getFont()
                ->getColor()
                ->setRGB('166534');

            // ======================================
            // WARNA ANGKA OUT
            // ======================================

            $sheet->getStyle("J6:J{$lastDataRow}")
                ->getFont()
                ->getColor()
                ->setRGB('B91C1C');

            // ======================================
            // HIGHLIGHT SALDO
            // ======================================

            $sheet->getStyle("K6:K{$lastDataRow}")
                ->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB('E2F0D9');

            $sheet->getStyle("K6:K{$lastDataRow}")
                ->getFont()
                ->setBold(true)
                ->getColor()
                ->setRGB('166534');

            // Saldo minus tetap ditampilkan apa adanya.
            for (
                $row = $firstDataRow;
                $row <= $lastDataRow;
                $row++
            ) {

                $saldo = $sheet
                    ->getCell("K{$row}")
                    ->getValue();

                if (is_numeric($saldo) && $saldo < 0) {

                    $sheet->getStyle("K{$row}")
                        ->getFont()
                        ->getColor()
                        ->setRGB('B91C1C');

                    $sheet->getStyle("K{$row}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('FEE2E2');
                }
            }
        }

        // ==========================================
        // LEBAR KOLOM
        // ==========================================

        foreach ([
            'A' => 7,
            'B' => 38,
            'C' => 19,
            'D' => 22,
            'E' => 13,
            'F' => 19,
            'G' => 18,
            'H' => 24,
            'I' => 14,
            'J' => 14,
            'K' => 18,
            'L' => 24,
        ] as $col => $width) {

            $sheet->getColumnDimension($col)
                ->setWidth($width);
        }

        // ==========================================
        // FREEZE HEADER
        // ==========================================

        $sheet->freezePane('A6');

        // Hilangkan gridlines bawaan Excel.
        $sheet->setShowGridlines(false);

        return [];
    }
}
