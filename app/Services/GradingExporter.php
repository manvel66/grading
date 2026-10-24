<?php

namespace App\Services;

use App\Models\Exam;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GradingExporter
{
    // Ubah di sini jika ingin skala lain. {c} = sel nilai fix guru.
    // Default: 0-4 -> 0-100 (skor/4*100). Contoh skala 1-100: 1+{c}/4*99
    const FORMULA = '=IF({c}="","",{c}/4*100)';

    const HEADERS = ['ID Jawaban', 'Nama Siswa', 'Email', 'No Soal', 'Pertanyaan', 'Jawaban Siswa',
        'Output AI (JSON)', 'Skor AI (0-4)', 'Alasan AI', 'Nilai Fix Guru (0-4)', 'Nilai Akhir (1-100)'];

    public static function download(Exam $exam, string $format)
    {
        $rows = $exam->answers()->with(['submission.student', 'question'])->get()->sortBy([
            fn ($a, $b) => $a->submission->student->name <=> $b->submission->student->name,
            fn ($a, $b) => $a->question->position <=> $b->question->position,
        ]);

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet()->setTitle('Penilaian');
        $sh->fromArray(self::HEADERS, null, 'A1');
        $sh->getStyle('A1:K1')->getFont()->setBold(true);
        $sh->freezePane('A2');

        $r = 2;
        foreach ($rows as $a) {
            $json = json_encode(['score' => $a->ai_score, 'reason' => $a->ai_reason], JSON_UNESCAPED_UNICODE);
            $text = [
                'A' => $a->id, 'B' => $a->submission->student->name, 'C' => $a->submission->student->email,
                'D' => $a->question->position, 'E' => $a->question->body, 'F' => $a->answer_text ?? '',
                'G' => $json, 'H' => $a->ai_score, 'I' => $a->ai_reason ?? '',
            ];
            foreach ($text as $col => $v) {
                is_int($v) ? $sh->setCellValue("$col$r", $v)
                           : $sh->setCellValueExplicit("$col$r", self::safe((string) $v), DataType::TYPE_STRING);
            }
            // J dibiarkan kosong untuk guru; K = rumus otomatis
            $sh->setCellValueExplicit("K$r", str_replace('{c}', "J$r", self::FORMULA), DataType::TYPE_FORMULA);
            $r++;
        }

        $last = max(2, $r - 1);
        foreach (['A' => 10, 'B' => 22, 'C' => 26, 'D' => 8, 'E' => 40, 'F' => 50, 'G' => 40, 'H' => 12, 'I' => 50, 'J' => 18, 'K' => 18] as $c => $w) {
            $sh->getColumnDimension($c)->setWidth($w);
        }
        $sh->getStyle("A2:K$last")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        $v = $sh->getDataValidation("J2:J$last");
        $v->setType(DataValidation::TYPE_WHOLE)->setOperator(DataValidation::OPERATOR_BETWEEN)
          ->setFormula1('0')->setFormula2('4')->setAllowBlank(true)
          ->setShowErrorMessage(true)->setErrorTitle('Input tidak valid')->setError('Isi bilangan bulat 0 sampai 4.');

        if ($format === 'csv') {
            $writer = new Csv($ss);
            $writer->setUseBOM(true);
            $writer->setPreCalculateFormulas(false); // tulis rumus apa adanya
            $mime = 'text/csv';
        } else {
            $writer = new Xlsx($ss);
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        }

        $name = 'penilaian-' . str($exam->title)->slug() . '.' . $format;

        return response()->streamDownload(fn () => $writer->save('php://output'), $name, ['Content-Type' => $mime]);
    }

    /** Cegah formula injection dari jawaban siswa. */
    private static function safe(string $s): string
    {
        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
    }
}
