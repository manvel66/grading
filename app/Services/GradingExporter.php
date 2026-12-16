<?php

namespace App\Services;

use App\Models\Exam;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradingExporter
{
    /** Header sheet "Periksa" (baris 3). */
    public const HEADERS = [
        'ID', 'Nama Siswa', 'Email', 'No Soal', 'Pertanyaan', 'Jawaban Siswa',
        'Skor ASAG (0-4)', 'Alasan ASAG', 'Skor Guru (0-4)', 'Nilai Butir (0-100)',
        'Selisih Guru − ASAG', 'Status', 'Urut',
    ];

    /** Header tabel datar untuk CSV (tanpa kolom bantu "Urut"). */
    private const CSV_HEADERS = [
        'ID', 'Nama Siswa', 'Email', 'No Soal', 'Pertanyaan', 'Jawaban Siswa',
        'Skor ASAG (0-4)', 'Alasan ASAG', 'Skor Guru (0-4)', 'Nilai Butir (0-100)',
        'Selisih Guru − ASAG', 'Status',
    ];

    private const WARNA_HEADER = 'FF1B2A41';
    private const WARNA_KUNING = 'FFFFF2CC';
    private const WARNA_GARIS = 'FFDDE3DC';
    private const WARNA_PETUNJUK = 'FFE8EDF8';

    public static function download(Exam $exam, string $format): StreamedResponse
    {
        [$questions, $submissions, $answers] = self::data($exam);

        if ($format === 'csv') {
            return self::csv($exam, $questions, $submissions, $answers);
        }

        $ss = new Spreadsheet();
        $petaBaris = self::sheetPeriksa($ss, $questions, $submissions, $answers);
        self::sheetRekap($ss, $questions, $submissions, $petaBaris);
        self::sheetRubrik($ss, $questions);
        $ss->setActiveSheetIndex(0);

        $nama = 'penilaian-' . str($exam->title)->slug() . '.xlsx';
        $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()->streamDownload(
            fn () => (new Xlsx($ss))->save('php://output'),
            $nama,
            ['Content-Type' => $mime]
        );
    }

    /**
     * Ambil soal, pengumpulan, dan jawaban sekali jalan.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: \Illuminate\Support\Collection}
     */
    private static function data(Exam $exam): array
    {
        $questions = $exam->questions()->orderBy('position')->get();

        $submissions = $exam->submissions()->with('student')->get()
            ->sort(fn ($a, $b) => [
                (string) ($a->student?->name ?? ''),
                (string) ($a->student?->email ?? ''),
            ] <=> [
                (string) ($b->student?->name ?? ''),
                (string) ($b->student?->email ?? ''),
            ])
            ->values();

        $answers = $exam->answers()->get()
            ->keyBy(fn ($a) => $a->submission_id . ':' . $a->question_id);

        return [$questions, $submissions, $answers];
    }

    /**
     * Sheet 1: satu baris per jawaban, urut siswa lalu nomor soal.
     *
     * @return array<string,int> peta "submission_id:question_id" => nomor baris di sheet Periksa
     */
    private static function sheetPeriksa(
        Spreadsheet $ss,
        $questions,
        $submissions,
        $answers
    ): array {
        $sh = $ss->getActiveSheet()->setTitle('Periksa');

        $barisAwal = 4;
        $jumlahBaris = $questions->count() * $submissions->count();
        $barisAkhir = max($barisAwal, $barisAwal + $jumlahBaris - 1);

        // Baris 1: petunjuk pengisian.
        $sh->mergeCells('A1:M1');
        $sh->setCellValue('A1', 'Petunjuk: isi kolom Skor Guru (I) dengan bilangan bulat 0–4. '
            . 'Kolom Nilai Butir (J), Selisih (K), dan Status (L) terisi otomatis. '
            . 'Kolom G–H dapat diciutkan.');
        $sh->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => self::WARNA_HEADER]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_PETUNJUK]],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sh->getRowDimension(1)->setRowHeight(34);

        // Baris 2: jumlah jawaban yang sudah diperiksa (otomatis mengikuti kolom I).
        $sh->mergeCells('A2:M2');
        $sh->setCellValueExplicit(
            'A2',
            '=COUNT(I4:I' . $barisAkhir . ')&" dari "&COUNTA(A4:A' . $barisAkhir . ')&" jawaban sudah diperiksa"',
            DataType::TYPE_FORMULA
        );
        $sh->getStyle('A2:M2')->getFont()->setBold(true);

        // Baris 3: header.
        $sh->fromArray(self::HEADERS, null, 'A3');
        $sh->getStyle('A3:M3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_HEADER]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sh->getRowDimension(3)->setRowHeight(30);

        // Data.
        $petaBaris = [];
        $row = $barisAwal;
        $urut = 0;

        foreach ($submissions as $submission) {
            $urut++;
            $pertamaUntukSiswa = true;

            foreach ($questions as $question) {
                $answer = $answers->get($submission->id . ':' . $question->id);
                $petaBaris[$submission->id . ':' . $question->id] = $row;

                if ($answer) {
                    $sh->setCellValue("A{$row}", (int) $answer->id);
                }
                self::teks($sh, "B{$row}", $submission->student?->name);
                self::teks($sh, "C{$row}", $submission->student?->email);
                $sh->setCellValue("D{$row}", (int) $question->position);
                self::teks($sh, "E{$row}", $question->body);
                self::teks($sh, "F{$row}", $answer?->answer_text);

                // Skor ASAG kosong tetap kosong (bukan 0).
                if ($answer && $answer->ai_score !== null) {
                    $sh->setCellValue("G{$row}", (int) $answer->ai_score);
                }
                self::teks($sh, "H{$row}", $answer?->ai_reason);

                // I sengaja kosong: diisi guru. J/K/L otomatis.
                $sh->setCellValueExplicit(
                    "J{$row}",
                    '=IF(I' . $row . '="","",I' . $row . '/4*100)',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "K{$row}",
                    '=IF(OR(I' . $row . '="",G' . $row . '=""),"",I' . $row . '-G' . $row . ')',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "L{$row}",
                    '=IF(I' . $row . '="","Belum diperiksa",IF(I' . $row . '=G' . $row
                        . ',"Sama dengan ASAG","Dikoreksi"))',
                    DataType::TYPE_FORMULA
                );

                // Nomor urut siswa hanya di baris pertama tiap siswa.
                if ($pertamaUntukSiswa) {
                    $sh->setCellValue("M{$row}", $urut);
                    $pertamaUntukSiswa = false;
                }

                $row++;
            }
        }

        // Gaya area data.
        $sh->getStyle("A4:M{$barisAkhir}")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::WARNA_GARIS]],
            ],
        ]);

        foreach (['G', 'I', 'J', 'K', 'L', 'M'] as $kolom) {
            $sh->getStyle("{$kolom}4:{$kolom}{$barisAkhir}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Kolom I: kuning + validasi bilangan bulat 0–4.
        $sh->getStyle("I4:I{$barisAkhir}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_KUNING]],
            'font' => ['bold' => true],
        ]);

        $validasi = $sh->getDataValidation("I4:I{$barisAkhir}");
        $validasi->setType(DataValidation::TYPE_WHOLE)
            ->setOperator(DataValidation::OPERATOR_BETWEEN)
            ->setFormula1('0')->setFormula2('4')
            ->setAllowBlank(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Input tidak valid')
            ->setError('Isi bilangan bulat 0 sampai 4.');

        $sh->getStyle("J4:J{$barisAkhir}")->getNumberFormat()->setFormatCode('0.00');
        $sh->getStyle("K4:K{$barisAkhir}")->getNumberFormat()->setFormatCode('0.##');

        // Warna status mengikuti isi kolom L.
        $belum = self::aturanStatus('$L4="Belum diperiksa"', 'FFF2F2F2', 1);
        $sama = self::aturanStatus('$L4="Sama dengan ASAG"', 'FFE2EFDA', 2);
        $koreksi = self::aturanStatus('$L4="Dikoreksi"', 'FFFCE4D6', 3);
        $sh->setConditionalStyles("L4:L{$barisAkhir}", [$belum, $sama, $koreksi]);

        // Lebar kolom.
        foreach ([
            'A' => 8, 'B' => 22, 'C' => 26, 'D' => 8, 'E' => 38, 'F' => 45,
            'G' => 12, 'H' => 40, 'I' => 14, 'J' => 14, 'K' => 14, 'L' => 18, 'M' => 6,
        ] as $kolom => $lebar) {
            $sh->getColumnDimension($kolom)->setWidth($lebar);
        }

        // G–H dikelompokkan agar bisa diciutkan.
        $sh->getColumnDimension('G')->setOutlineLevel(1);
        $sh->getColumnDimension('H')->setOutlineLevel(1);

        // Kolom bantu disembunyikan.
        $sh->getColumnDimension('M')->setVisible(false);

        $sh->freezePane('E4');
        $sh->setAutoFilter("A3:M{$barisAkhir}");

        return $petaBaris;
    }

    /** Sheet 2: satu baris per siswa, seluruh nilai memakai rumus. */
    private static function sheetRekap(
        Spreadsheet $ss,
        $questions,
        $submissions,
        array $petaBaris
    ): void {
        $sh = $ss->createSheet()->setTitle('Rekap_Nilai');

        $jumlahSoal = $questions->count();
        $kolomTotal = Coordinate::stringFromColumnIndex(4 + $jumlahSoal);
        $kolomNilai = Coordinate::stringFromColumnIndex(5 + $jumlahSoal);
        $kolomStatus = Coordinate::stringFromColumnIndex(6 + $jumlahSoal);
        $kolomSkorAkhir = Coordinate::stringFromColumnIndex(3 + $jumlahSoal);

        $header = ['No', 'Nama', 'Email'];
        foreach ($questions as $question) {
            $header[] = 'Soal ' . $question->position;
        }
        $header[] = 'Total';
        $header[] = 'Nilai Akhir';
        $header[] = 'Status';

        $sh->fromArray($header, null, 'A1');
        $sh->getStyle('A1:' . $kolomStatus . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_HEADER]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $row = 2;

        foreach ($submissions as $index => $submission) {
            $sh->setCellValue("A{$row}", $index + 1);
            self::teks($sh, "B{$row}", $submission->student?->name);
            self::teks($sh, "C{$row}", $submission->student?->email);

            if ($jumlahSoal > 0) {
                foreach ($questions as $i => $question) {
                    $kolom = Coordinate::stringFromColumnIndex(4 + $i);
                    $sumber = $petaBaris[$submission->id . ':' . $question->id] ?? null;

                    if ($sumber) {
                        $sh->setCellValueExplicit(
                            "{$kolom}{$row}",
                            '=IF(Periksa!I' . $sumber . '="","",Periksa!I' . $sumber . ')',
                            DataType::TYPE_FORMULA
                        );
                    }
                }

                $rentang = 'D' . $row . ':' . $kolomSkorAkhir . $row;

                $sh->setCellValueExplicit(
                    "{$kolomTotal}{$row}",
                    '=IF(COUNT(' . $rentang . ')<' . $jumlahSoal . ',"",SUM(' . $rentang . '))',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "{$kolomNilai}{$row}",
                    '=IF(COUNT(' . $rentang . ')<' . $jumlahSoal . ',"",SUM(' . $rentang
                        . ')/(' . $jumlahSoal . '*4)*100)',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "{$kolomStatus}{$row}",
                    '=IF(COUNT(' . $rentang . ')=' . $jumlahSoal . ',"Lengkap","Belum lengkap")',
                    DataType::TYPE_FORMULA
                );
            }

            $row++;
        }

        $barisTerakhir = max(1, $row - 1);

        // Rata-rata kelas.
        if ($submissions->isNotEmpty()) {
            $barisRata = $row;
            $sh->mergeCells("B{$barisRata}:C{$barisRata}");
            $sh->setCellValue("B{$barisRata}", 'Rata-rata kelas');

            if ($jumlahSoal > 0) {
                foreach ($questions as $i => $question) {
                    $kolom = Coordinate::stringFromColumnIndex(4 + $i);
                    $sh->setCellValueExplicit(
                        "{$kolom}{$barisRata}",
                        '=IFERROR(AVERAGE(' . $kolom . '2:' . $kolom . $barisTerakhir . '),"")',
                        DataType::TYPE_FORMULA
                    );
                }

                foreach ([$kolomTotal, $kolomNilai] as $kolom) {
                    $sh->setCellValueExplicit(
                        "{$kolom}{$barisRata}",
                        '=IFERROR(AVERAGE(' . $kolom . '2:' . $kolom . $barisTerakhir . '),"")',
                        DataType::TYPE_FORMULA
                    );
                }
            }

            $sh->getStyle("A{$barisRata}:{$kolomStatus}{$barisRata}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::WARNA_GARIS]],
                ],
            ]);

            $sh->getStyle("A2:{$kolomStatus}{$barisTerakhir}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::WARNA_GARIS]],
                ],
            ]);

            foreach (['A', 'B', 'C'] as $kolom) {
                $sh->getStyle("{$kolom}2:{$kolom}{$barisTerakhir}")
                    ->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            }

            if ($jumlahSoal > 0) {
                $sh->getStyle("D2:{$kolomNilai}{$barisTerakhir}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sh->getStyle("{$kolomNilai}2:{$kolomNilai}{$barisTerakhir}")
                    ->getNumberFormat()->setFormatCode('0.00');
            }
        }

        $sh->getColumnDimension('A')->setWidth(6);
        $sh->getColumnDimension('B')->setWidth(24);
        $sh->getColumnDimension('C')->setWidth(28);
        for ($i = 0; $i < $jumlahSoal; $i++) {
            $sh->getColumnDimension(Coordinate::stringFromColumnIndex(4 + $i))->setWidth(10);
        }
        $sh->getColumnDimension($kolomTotal)->setWidth(9);
        $sh->getColumnDimension($kolomNilai)->setWidth(12);
        $sh->getColumnDimension($kolomStatus)->setWidth(14);

        $sh->freezePane('A2');
    }

    /** Sheet 3: kunci jawaban dan rubrik yang sama dengan yang dikirim ke LLM. */
    private static function sheetRubrik(Spreadsheet $ss, $questions): void
    {
        $sh = $ss->createSheet()->setTitle('Soal_Rubrik');

        $sh->fromArray(
            ['No Soal', 'Pertanyaan', 'Kunci Jawaban', 'Skor 0', 'Skor 1', 'Skor 2', 'Skor 3', 'Skor 4'],
            null,
            'A1'
        );

        $sh->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_HEADER]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $row = 2;

        foreach ($questions as $question) {
            $sh->setCellValue("A{$row}", (int) $question->position);
            self::teks($sh, "B{$row}", $question->body);
            self::teks($sh, "C{$row}", $question->reference_answer);

            foreach (range(0, 4) as $skor) {
                $kolom = Coordinate::stringFromColumnIndex(4 + $skor);
                self::teks($sh, "{$kolom}{$row}", $question->{"rubric_{$skor}"});
            }

            $row++;
        }

        $barisTerakhir = max(1, $row - 1);

        if ($questions->isNotEmpty()) {
            $sh->getStyle("A2:H{$barisTerakhir}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::WARNA_GARIS]],
                ],
            ]);

            $sh->getStyle("A2:A{$barisTerakhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sh->getColumnDimension('A')->setWidth(8);
        $sh->getColumnDimension('B')->setWidth(45);
        $sh->getColumnDimension('C')->setWidth(45);
        foreach (['D', 'E', 'F', 'G', 'H'] as $kolom) {
            $sh->getColumnDimension($kolom)->setWidth(30);
        }

        $sh->freezePane('A2');
    }

    /** CSV: satu tabel datar, tanpa rumus. */
    private static function csv(
        Exam $exam,
        $questions,
        $submissions,
        $answers
    ): StreamedResponse {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet()->setTitle('Penilaian');

        $sh->fromArray(self::CSV_HEADERS, null, 'A1');
        $sh->getStyle('A1:L1')->getFont()->setBold(true);

        $row = 2;

        foreach ($submissions as $submission) {
            foreach ($questions as $question) {
                $answer = $answers->get($submission->id . ':' . $question->id);

                if ($answer) {
                    $sh->setCellValue("A{$row}", (int) $answer->id);
                }
                self::teks($sh, "B{$row}", $submission->student?->name);
                self::teks($sh, "C{$row}", $submission->student?->email);
                $sh->setCellValue("D{$row}", (int) $question->position);
                self::teks($sh, "E{$row}", $question->body);
                self::teks($sh, "F{$row}", $answer?->answer_text);

                if ($answer && $answer->ai_score !== null) {
                    $sh->setCellValue("G{$row}", (int) $answer->ai_score);
                }
                self::teks($sh, "H{$row}", $answer?->ai_reason);

                // I–K tidak ada di database (diisi guru di Excel), jadi dikosongkan.
                self::teks($sh, "L{$row}", 'Belum diperiksa');

                $row++;
            }
        }

        $writer = new Csv($ss);
        $writer->setUseBOM(true);
        $writer->setPreCalculateFormulas(false);

        $nama = 'penilaian-' . str($exam->title)->slug() . '.csv';

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            $nama,
            ['Content-Type' => 'text/csv']
        );
    }

    /** Tulis teks dengan sanitasi formula injection. */
    private static function teks(Worksheet $sh, string $sel, ?string $nilai): void
    {
        $nilai = (string) $nilai;

        if ($nilai === '') {
            return;
        }

        $sh->setCellValueExplicit($sel, self::safe($nilai), DataType::TYPE_STRING);
    }

    /** Aturan pewarnaan status di kolom L. */
    private static function aturanStatus(string $kondisi, string $warna, int $prioritas): Conditional
    {
        $conditional = new Conditional();
        $conditional->setConditionType(Conditional::CONDITION_EXPRESSION)
            ->addCondition($kondisi)
            ->setPriority($prioritas);

        $conditional->getStyle()->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB($warna);

        return $conditional;
    }

    /** Cegah formula injection dari teks pengguna. */
    private static function safe(string $s): string
    {
        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
    }
}
