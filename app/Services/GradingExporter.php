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
    private const WARNA_RINGKASAN = 'FFE8EDF8';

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
     * Sheet 1: satu baris ringkasan per siswa yang dapat dibuka-tutup, diikuti
     * baris jawaban tiap soal (outline level 1, tersembunyi secara bawaan).
     *
     * @return array<string,int> peta "submission_id:question_id" => nomor baris jawaban
     */
    private static function sheetPeriksa(
        Spreadsheet $ss,
        $questions,
        $submissions,
        $answers
    ): array {
        $sh = $ss->getActiveSheet()->setTitle('Periksa');

        $jumlahSoal = $questions->count();
        $barisAwal = 4;
        // Setiap siswa memakai 1 baris ringkasan + satu baris per soal.
        $jumlahBaris = ($jumlahSoal + 1) * $submissions->count();
        $barisAkhir = max($barisAwal, $barisAwal + $jumlahBaris - 1);

        // Baris ringkasan berada di atas baris jawaban yang bisa dibuka-tutup.
        $sh->setShowSummaryBelow(false);

        // Baris 1: petunjuk pengisian.
        $sh->mergeCells('A1:M1');
        $sh->setCellValue('A1', 'Petunjuk: klik tombol [+] di kolom paling kiri untuk membuka/menutup jawaban tiap siswa. '
            . 'Isi kolom Skor Guru (I) dengan bilangan bulat 0–4 pada baris jawaban. '
            . 'Baris tebal berlatar biru adalah ringkasan (Total dan Nilai Akhir) per siswa. '
            . 'Kolom G–H dapat diciutkan.');
        $sh->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => self::WARNA_HEADER]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_PETUNJUK]],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sh->getRowDimension(1)->setRowHeight(34);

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

        // Tata letak baris: kumpulkan nomor baris ringkasan dan rentang baris jawaban.
        $ringkasanBaris = [];
        $rentangJawaban = [];
        $petaBaris = [];
        $row = $barisAwal;

        foreach ($submissions as $submission) {
            $ringkasanBaris[$submission->id] = $row;
            $awal = $row + 1;
            $akhir = $row + $jumlahSoal;
            $rentangJawaban[$submission->id] = [$awal, $akhir];

            foreach ($questions as $offset => $question) {
                $petaBaris[$submission->id . ':' . $question->id] = $awal + $offset;
            }

            $row = $akhir + 1;
        }

        // Baris 2: jumlah jawaban yang sudah diperiksa. Hanya menjumlahkan
        // rentang baris jawaban agar baris ringkasan tidak ikut terhitung.
        $sh->mergeCells('A2:M2');
        $rentangI = collect($rentangJawaban)->map(fn ($r) => "I{$r[0]}:I{$r[1]}")->implode(',');
        $rentangA = collect($rentangJawaban)->map(fn ($r) => "A{$r[0]}:A{$r[1]}")->implode(',');

        if ($rentangI === '') {
            $sh->setCellValue('A2', '0 dari 0 jawaban sudah diperiksa');
        } else {
            $sh->setCellValueExplicit(
                'A2',
                '=COUNT(' . $rentangI . ')&" dari "&COUNTA(' . $rentangA . ')&" jawaban sudah diperiksa"',
                DataType::TYPE_FORMULA
            );
        }
        $sh->getStyle('A2:M2')->getFont()->setBold(true);

        // Data.
        $urut = 0;

        foreach ($submissions as $submission) {
            $urut++;
            $ringkasan = $ringkasanBaris[$submission->id];
            [$awal, $akhir] = $rentangJawaban[$submission->id];

            // Baris ringkasan siswa: seluruh total memakai rumus.
            self::teks($sh, "B{$ringkasan}", $submission->student?->name);
            self::teks($sh, "C{$ringkasan}", $submission->student?->email);
            self::teks($sh, "D{$ringkasan}", 'Total');
            self::teks($sh, "E{$ringkasan}", 'Klik [+] di kiri untuk melihat jawaban');

            if ($jumlahSoal > 0) {
                $rG = "G{$awal}:G{$akhir}";
                $rI = "I{$awal}:I{$akhir}";

                // Total Skor ASAG: kosong bila belum ada yang dinilai.
                $sh->setCellValueExplicit(
                    "G{$ringkasan}",
                    '=IF(COUNT(' . $rG . ')=0,"",SUM(' . $rG . '))',
                    DataType::TYPE_FORMULA
                );
                // Total Skor Guru: kosong sampai seluruh soal siswa diisi.
                $sh->setCellValueExplicit(
                    "I{$ringkasan}",
                    '=IF(COUNT(' . $rI . ')<' . $jumlahSoal . ',"",SUM(' . $rI . '))',
                    DataType::TYPE_FORMULA
                );
                // Nilai akhir dihitung dari total Skor Guru.
                $sh->setCellValueExplicit(
                    "J{$ringkasan}",
                    '=IF(I' . $ringkasan . '="","",I' . $ringkasan . '/(' . $jumlahSoal . '*4)*100)',
                    DataType::TYPE_FORMULA
                );
                // Selisih: kosong bila Skor Guru/ASAG kosong atau ASAG belum lengkap.
                $sh->setCellValueExplicit(
                    "K{$ringkasan}",
                    '=IF(OR(I' . $ringkasan . '="",G' . $ringkasan . '="",COUNT(' . $rG . ')<' . $jumlahSoal . '),"",I' . $ringkasan . '-G' . $ringkasan . ')',
                    DataType::TYPE_FORMULA
                );
                // Status pemeriksaan siswa.
                $sh->setCellValueExplicit(
                    "L{$ringkasan}",
                    '=IF(COUNT(' . $rI . ')=0,"Belum diperiksa",IF(COUNT(' . $rI . ')<' . $jumlahSoal . ',"Belum lengkap","Lengkap"))',
                    DataType::TYPE_FORMULA
                );
            }

            // Nomor urut siswa (kolom M tetap disembunyikan).
            $sh->setCellValue("M{$ringkasan}", $urut);

            // Baris jawaban, urut nomor soal.
            $r = $awal;
            foreach ($questions as $question) {
                $answer = $answers->get($submission->id . ':' . $question->id);

                if ($answer) {
                    $sh->setCellValue("A{$r}", (int) $answer->id);
                }
                $sh->setCellValue("D{$r}", (int) $question->position);
                self::teks($sh, "E{$r}", $question->body);
                self::teks($sh, "F{$r}", $answer?->answer_text);

                // Skor ASAG kosong tetap kosong (bukan 0).
                if ($answer && $answer->ai_score !== null) {
                    $sh->setCellValue("G{$r}", (int) $answer->ai_score);
                }
                self::teks($sh, "H{$r}", $answer?->ai_reason);

                // I sengaja kosong: diisi guru. J/K/L otomatis.
                $sh->setCellValueExplicit(
                    "J{$r}",
                    '=IF(I' . $r . '="","",I' . $r . '/4*100)',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "K{$r}",
                    '=IF(OR(I' . $r . '="",G' . $r . '=""),"",I' . $r . '-G' . $r . ')',
                    DataType::TYPE_FORMULA
                );
                $sh->setCellValueExplicit(
                    "L{$r}",
                    '=IF(I' . $r . '="","Belum diperiksa",IF(I' . $r . '=G' . $r
                        . ',"Sama dengan ASAG","Dikoreksi"))',
                    DataType::TYPE_FORMULA
                );

                $r++;
            }
        }

        // Gaya dasar area data.
        if ($submissions->isNotEmpty()) {
            $sh->getStyle("A{$barisAwal}:M{$barisAkhir}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::WARNA_GARIS]],
                ],
            ]);
        }

        foreach ($submissions as $index => $submission) {
            $ringkasan = $ringkasanBaris[$submission->id];
            [$awal, $akhir] = $rentangJawaban[$submission->id];

            // Baris ringkasan: latar biru muda + huruf tebal.
            $sh->getStyle("A{$ringkasan}:M{$ringkasan}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_RINGKASAN]],
            ]);
            foreach (['D', 'G', 'I', 'J', 'K', 'L', 'M'] as $kolom) {
                $sh->getStyle("{$kolom}{$ringkasan}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sh->getStyle("J{$ringkasan}")->getNumberFormat()->setFormatCode('0.00');
            $sh->getStyle("K{$ringkasan}")->getNumberFormat()->setFormatCode('0.##');

            if ($jumlahSoal === 0) {
                continue;
            }

            // Baris jawaban: perataan, kolom kuning, validasi, warna status, dan outline.
            foreach (['D', 'G', 'I', 'J', 'K', 'L', 'M'] as $kolom) {
                $sh->getStyle("{$kolom}{$awal}:{$kolom}{$akhir}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $sh->getStyle("I{$awal}:I{$akhir}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::WARNA_KUNING]],
                'font' => ['bold' => true],
            ]);

            $validasi = new DataValidation();
            $validasi->setType(DataValidation::TYPE_WHOLE)
                ->setOperator(DataValidation::OPERATOR_BETWEEN)
                ->setFormula1('0')->setFormula2('4')
                ->setAllowBlank(true)
                ->setShowErrorMessage(true)
                ->setErrorTitle('Input tidak valid')
                ->setError('Isi bilangan bulat 0 sampai 4.');
            $sh->setDataValidation("I{$awal}:I{$akhir}", $validasi);

            $sh->getStyle("J{$awal}:J{$akhir}")->getNumberFormat()->setFormatCode('0.00');
            $sh->getStyle("K{$awal}:K{$akhir}")->getNumberFormat()->setFormatCode('0.##');

            // Warna status mengikuti isi kolom L, hanya pada baris jawaban.
            $prioritas = $index * 3;
            $belum = self::aturanStatus('$L' . $awal . '="Belum diperiksa"', 'FFF2F2F2', $prioritas + 1);
            $sama = self::aturanStatus('$L' . $awal . '="Sama dengan ASAG"', 'FFE2EFDA', $prioritas + 2);
            $koreksi = self::aturanStatus('$L' . $awal . '="Dikoreksi"', 'FFFCE4D6', $prioritas + 3);
            $sh->setConditionalStyles("L{$awal}:L{$akhir}", [$belum, $sama, $koreksi]);

            // Baris jawaban dikelompokkan: outline level 1 dan tersembunyi
            // sampai tombol [+] pada baris ringkasan diklik.
            for ($r = $awal; $r <= $akhir; $r++) {
                $sh->getRowDimension($r)->setOutlineLevel(1)->setVisible(false);
            }
            $sh->getRowDimension($ringkasan)->setCollapsed(true);
        }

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
