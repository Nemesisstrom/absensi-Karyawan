<?php

namespace App\Services;

use App\Models\Absensi;
use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

class AttendanceReportExcel
{
    /**
     * @param iterable<Absensi> $absensis
     * @param array{company_name: string, start_date: Carbon, end_date: Carbon, employee_name: string, generated_at: Carbon} $metadata
     */
    public function create(iterable $absensis, array $metadata): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip diperlukan untuk membuat file Excel.');
        }

        $rows = [
            [1, [['LAPORAN ABSENSI KARYAWAN', 1]]],
            [2, [['Perusahaan', 2], [$metadata['company_name'], 2]]],
            [3, [['Periode', 2], [
                $metadata['start_date']->format('d/m/Y') . ' - ' . $metadata['end_date']->format('d/m/Y'),
                2,
            ]]],
            [4, [['Karyawan', 2], [$metadata['employee_name'], 2]]],
            [5, [['Dicetak pada', 2], [$metadata['generated_at']->format('d/m/Y H:i') . ' WIB', 2]]],
            [6, []],
            [7, [
                ['No.', 3],
                ['Nama Karyawan', 3],
                ['Tanggal', 3],
                ['Jam Masuk', 3],
                ['Jam Pulang', 3],
                ['Status', 3],
                ['Alasan', 3],
            ]],
        ];

        $counts = [
            'hadir' => 0,
            'terlambat' => 0,
            'alpha' => 0,
            'izin' => 0,
            'sakit' => 0,
            'cuti' => 0,
        ];
        $rowNumber = 8;
        $index = 1;

        foreach ($absensis as $absensi) {
            $counts[$absensi->status] = ($counts[$absensi->status] ?? 0) + 1;
            $rows[] = [$rowNumber++, [
                [$index++, 4],
                [$absensi->user?->name ?? 'Tidak diketahui', 0],
                [Carbon::parse($absensi->date)->format('d/m/Y'), 4],
                [$absensi->check_in_formatted, 4],
                [$absensi->check_out_formatted, 4],
                [ucfirst($absensi->status), 4],
                [$absensi->keterangan ?? '-', 4],
            ]];
        }

        $lastDataRow = $rowNumber - 1;
        if ($index === 1) {
            $rows[] = [$rowNumber++, [['Tidak ada data absensi pada periode ini.', 5]]];
        }

        $rows[] = [$rowNumber++, []];
        $rows[] = [$rowNumber++, [['RINGKASAN', 1]]];
        $rows[] = [$rowNumber++, [['Total data absensi', 2], [$index - 1, 6]]];
        foreach ([
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'alpha' => 'Alpha',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'cuti' => 'Cuti',
        ] as $status => $label) {
            $rows[] = [$rowNumber++, [[$label, 2], [$counts[$status], 6]]];
        }

        $path = tempnam(sys_get_temp_dir(), 'attendance-report-');
        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara untuk laporan Excel.');
        }

        $archive = new ZipArchive();
        $opened = $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($path);
            throw new RuntimeException("Tidak dapat membuat file Excel (kode ZIP: {$opened}).");
        }

        try {
            $this->addFile($archive, '[Content_Types].xml', $this->contentTypes());
            $this->addFile($archive, '_rels/.rels', $this->rootRelationships());
            $this->addFile($archive, 'xl/workbook.xml', $this->workbook());
            $this->addFile($archive, 'xl/_rels/workbook.xml.rels', $this->workbookRelationships());
            $this->addFile($archive, 'xl/styles.xml', $this->styles());
            $this->addFile($archive, 'xl/worksheets/sheet1.xml', $this->worksheet($rows, $lastDataRow));

            if (!$archive->close()) {
                throw new RuntimeException('Gagal menyelesaikan file Excel.');
            }
        } catch (\Throwable $exception) {
            $archive->close();
            @unlink($path);
            throw $exception;
        }

        $contents = file_get_contents($path);
        @unlink($path);

        if ($contents === false) {
            throw new RuntimeException('Gagal membaca file Excel yang telah dibuat.');
        }

        return $contents;
    }

    private function addFile(ZipArchive $archive, string $name, string $contents): void
    {
        if (!$archive->addFromString($name, $contents)) {
            throw new RuntimeException("Gagal menambahkan {$name} ke file Excel.");
        }
    }

    /**
     * @param array<int, array{0: int, 1: array}> $rows
     */
    private function worksheet(array $rows, int $lastDataRow): string
    {
        $xmlRows = '';
        foreach ($rows as [$rowNumber, $cells]) {
            $xmlCells = '';
            foreach ($cells as $columnIndex => [$value, $style]) {
                $address = $this->columnName($columnIndex + 1) . $rowNumber;
                $xmlCells .= $this->cell($address, $value, (int) $style);
            }

            $xmlRows .= "<row r=\"{$rowNumber}\">{$xmlCells}</row>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A8" sqref="A8"/></sheetView></sheetViews>'
            . '<cols><col min="1" max="1" width="8" customWidth="1"/>'
            . '<col min="2" max="2" width="30" customWidth="1"/>'
            . '<col min="3" max="6" width="18" customWidth="1"/><col min="7" max="7" width="35" customWidth="1"/></cols>'
            . "<sheetData>{$xmlRows}</sheetData>"
            . '<autoFilter ref="A7:G' . max(7, $lastDataRow) . '"/>'
            . '<mergeCells count="1"><mergeCell ref="A1:G1"/></mergeCells>'
            . '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0" paperSize="9"/>'
            . '</worksheet>';
    }

    private function cell(string $address, mixed $value, int $style): string
    {
        $styleAttribute = $style === 0 ? '' : " s=\"{$style}\"";
        if (is_int($value) || is_float($value)) {
            return "<c r=\"{$address}\"{$styleAttribute}><v>{$value}</v></c>";
        }

        $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return "<c r=\"{$address}\" t=\"inlineStr\"{$styleAttribute}><is><t xml:space=\"preserve\">{$text}</t></is></c>";
    }

    private function columnName(int $column): string
    {
        $name = '';
        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $column = intdiv($column - 1, 26);
        }

        return $name;
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Laporan Absensi" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3"><font><name val="Arial"/><sz val="10"/></font>'
            . '<font><name val="Arial"/><b/><color rgb="FF243B5A"/><sz val="16"/></font>'
            . '<font><name val="Arial"/><b/><color rgb="FFFFFFFF"/><sz val="10"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF243B5A"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAF0F6"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD9E0E8"/></left><right style="thin"><color rgb="FFD9E0E8"/></right>'
            . '<top style="thin"><color rgb="FFD9E0E8"/></top><bottom style="thin"><color rgb="FFD9E0E8"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="0" xfId="0" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
