<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Tests\TestCase;

class GradingExportTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Exam $exam;

    /** @var Collection<int, Question> */
    private Collection $questions;

    /** @var array<int, array<int, int>> id jawaban: [siswa][indeks soal] */
    private array $answerIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'name' => 'Guru Penguji',
            'email' => 'guru@example.com',
        ]);
        $this->teacher->forceFill(['role' => 'teacher'])->save();

        $this->exam = Exam::create([
            'teacher_id' => $this->teacher->id,
            'title' => 'UTS Jaringan',
            'is_published' => true,
        ]);

        $bodies = [
            'Jelaskan perbedaan IPv4 dan IPv6.',
            'Apa fungsi subnet mask?',
            'Sebutkan lapisan model TCP/IP.',
            'Apa itu routing statis?',
            'Jelaskan cara kerja DNS.',
        ];

        $this->questions = collect();

        foreach ($bodies as $i => $body) {
            $nomor = $i + 1;

            $this->questions->push(Question::create([
                'exam_id' => $this->exam->id,
                'position' => $nomor,
                'body' => $body,
                'reference_answer' => 'Kunci jawaban ' . $nomor,
                'rubric_0' => 'Rubrik 0 soal ' . $nomor,
                'rubric_1' => 'Rubrik 1 soal ' . $nomor,
                'rubric_2' => 'Rubrik 2 soal ' . $nomor,
                'rubric_3' => 'Rubrik 3 soal ' . $nomor,
                'rubric_4' => 'Rubrik 4 soal ' . $nomor,
            ]));
        }

        $siswa = [
            [
                'name' => 'Alpha Siswa',
                'email' => 'alpha@example.com',
                // Jawaban ke-2 sengaja diawali "=" untuk menguji sanitasi formula.
                'texts' => [
                    'Jawaban Alpha 1',
                    '=HYPERLINK("http://contoh.test","klik")',
                    'Jawaban Alpha 3',
                    'Jawaban Alpha 4',
                    'Jawaban Alpha 5',
                ],
                'scores' => [3, 2, 1, 4, 2],
                'reasons' => ['Alasan 1', '+alasan', 'Alasan 3', 'Alasan 4', 'Alasan 5'],
            ],
            [
                'name' => 'Beta Siswa',
                'email' => 'beta@example.com',
                'texts' => [
                    'Jawaban Beta 1',
                    'Jawaban Beta 2',
                    'Jawaban Beta 3',
                    'Jawaban Beta 4',
                    'Jawaban Beta 5',
                ],
                // Skor terakhir belum dinilai oleh ASAG: harus tetap kosong.
                'scores' => [4, 3, 2, 1, null],
                'reasons' => ['Alasan Beta 1', 'Alasan Beta 2', 'Alasan Beta 3', 'Alasan Beta 4', null],
            ],
        ];

        foreach ($siswa as $index => $data) {
            $student = User::factory()->create([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
            $student->forceFill(['role' => 'student'])->save();

            $submission = Submission::create([
                'exam_id' => $this->exam->id,
                'student_id' => $student->id,
                'submitted_at' => now(),
            ]);

            foreach ($this->questions as $qIndex => $question) {
                $answer = Answer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                    'answer_text' => $data['texts'][$qIndex],
                    'status' => 'graded',
                    'ai_score' => $data['scores'][$qIndex],
                    'ai_reason' => $data['reasons'][$qIndex],
                    'graded_at' => now(),
                ]);

                $this->answerIds[$index][$qIndex] = $answer->id;
            }
        }
    }

    public function test_xlsx_export_contains_three_populated_sheets(): void
    {
        $ss = $this->exportXlsx();

        $this->assertSame(
            ['Periksa', 'Rekap_Nilai', 'Soal_Rubrik'],
            $ss->getSheetNames()
        );

        $periksa = $ss->getSheetByName('Periksa');
        $rekap = $ss->getSheetByName('Rekap_Nilai');
        $rubrik = $ss->getSheetByName('Soal_Rubrik');

        // --- Sheet 1: Periksa ---
        $this->assertStringContainsString('Petunjuk', (string) $periksa->getCell('A1')->getValue());
        $this->assertStringStartsWith('=COUNT(I4:I13)', (string) $periksa->getCell('A2')->getValue());

        $this->assertSame(
            [
                'ID', 'Nama Siswa', 'Email', 'No Soal', 'Pertanyaan', 'Jawaban Siswa',
                'Skor ASAG (0-4)', 'Alasan ASAG', 'Skor Guru (0-4)', 'Nilai Butir (0-100)',
                'Selisih Guru − ASAG', 'Status', 'Urut',
            ],
            $periksa->rangeToArray('A3:M3')[0]
        );

        // Baris pertama: jawaban siswa Alpha untuk soal 1.
        $this->assertSame($this->answerIds[0][0], (int) $periksa->getCell('A4')->getValue());
        $this->assertSame('Alpha Siswa', $periksa->getCell('B4')->getValue());
        $this->assertSame('alpha@example.com', $periksa->getCell('C4')->getValue());
        $this->assertSame(1, (int) $periksa->getCell('D4')->getValue());
        $this->assertSame('Jelaskan perbedaan IPv4 dan IPv6.', $periksa->getCell('E4')->getValue());
        $this->assertSame('Jawaban Alpha 1', $periksa->getCell('F4')->getValue());
        $this->assertSame(3, (int) $periksa->getCell('G4')->getValue());
        $this->assertSame('Alasan 1', $periksa->getCell('H4')->getValue());

        // Kolom I kosong (diisi guru), J/K/L memakai rumus.
        $this->assertNull($periksa->getCell('I4')->getValue());
        $this->assertSame('=IF(I4="","",I4/4*100)', $periksa->getCell('J4')->getValue());
        $this->assertSame('=IF(OR(I4="",G4=""),"",I4-G4)', $periksa->getCell('K4')->getValue());
        $this->assertSame(
            '=IF(I4="","Belum diperiksa",IF(I4=G4,"Sama dengan ASAG","Dikoreksi"))',
            $periksa->getCell('L4')->getValue()
        );

        // Kolom M: nomor urut siswa hanya di baris pertama tiap siswa.
        $this->assertSame(1, (int) $periksa->getCell('M4')->getValue());
        $this->assertNull($periksa->getCell('M5')->getValue());
        $this->assertNull($periksa->getCell('M8')->getValue());
        $this->assertSame(2, (int) $periksa->getCell('M9')->getValue());
        $this->assertNull($periksa->getCell('M10')->getValue());

        // Skor ASAG yang belum ada tetap kosong, bukan 0.
        $this->assertNull($periksa->getCell('G13')->getValue());
        $this->assertNull($periksa->getCell('H13')->getValue());
        $this->assertSame('Beta Siswa', $periksa->getCell('B13')->getValue());
        $this->assertSame(5, (int) $periksa->getCell('D13')->getValue());

        // Tata letak & format.
        $this->assertSame('E4', $periksa->getFreezePane());
        $this->assertSame('A3:M13', $periksa->getAutoFilter()->getRange());
        $this->assertFalse($periksa->getColumnDimension('M')->getVisible());
        $this->assertSame(1, $periksa->getColumnDimension('G')->getOutlineLevel());
        $this->assertSame(1, $periksa->getColumnDimension('H')->getOutlineLevel());
        $this->assertSame('FFFFF2CC', $periksa->getStyle('I4')->getFill()->getStartColor()->getARGB());
        $this->assertTrue($periksa->getStyle('E4')->getAlignment()->getWrapText());
        $this->assertCount(3, $periksa->getConditionalStyles('L4'));

        $validasi = $periksa->getDataValidation('I4');
        $this->assertSame(DataValidation::TYPE_WHOLE, $validasi->getType());
        $this->assertSame('0', $validasi->getFormula1());
        $this->assertSame('4', $validasi->getFormula2());
        $this->assertTrue($validasi->getAllowBlank());

        // --- Sheet 2: Rekap_Nilai ---
        $this->assertSame(
            [
                'No', 'Nama', 'Email', 'Soal 1', 'Soal 2', 'Soal 3', 'Soal 4', 'Soal 5',
                'Total', 'Nilai Akhir', 'Status',
            ],
            $rekap->rangeToArray('A1:K1')[0]
        );

        $this->assertSame(1, (int) $rekap->getCell('A2')->getValue());
        $this->assertSame('Alpha Siswa', $rekap->getCell('B2')->getValue());
        $this->assertSame('alpha@example.com', $rekap->getCell('C2')->getValue());
        $this->assertSame('=IF(Periksa!I4="","",Periksa!I4)', $rekap->getCell('D2')->getValue());
        $this->assertSame('=IF(Periksa!I8="","",Periksa!I8)', $rekap->getCell('H2')->getValue());
        $this->assertSame('=IF(COUNT(D2:H2)<5,"",SUM(D2:H2))', $rekap->getCell('I2')->getValue());
        $this->assertSame('=IF(COUNT(D2:H2)<5,"",SUM(D2:H2)/(5*4)*100)', $rekap->getCell('J2')->getValue());
        $this->assertSame('=IF(COUNT(D2:H2)=5,"Lengkap","Belum lengkap")', $rekap->getCell('K2')->getValue());

        $this->assertSame(2, (int) $rekap->getCell('A3')->getValue());
        $this->assertSame('Beta Siswa', $rekap->getCell('B3')->getValue());
        $this->assertSame('=IF(Periksa!I9="","",Periksa!I9)', $rekap->getCell('D3')->getValue());

        // Rata-rata kelas.
        $this->assertSame('Rata-rata kelas', $rekap->getCell('B4')->getValue());
        $this->assertSame('=IFERROR(AVERAGE(D2:D3),"")', $rekap->getCell('D4')->getValue());
        $this->assertSame('=IFERROR(AVERAGE(I2:I3),"")', $rekap->getCell('I4')->getValue());
        $this->assertSame('=IFERROR(AVERAGE(J2:J3),"")', $rekap->getCell('J4')->getValue());

        // --- Sheet 3: Soal_Rubrik ---
        $this->assertSame(
            ['No Soal', 'Pertanyaan', 'Kunci Jawaban', 'Skor 0', 'Skor 1', 'Skor 2', 'Skor 3', 'Skor 4'],
            $rubrik->rangeToArray('A1:H1')[0]
        );

        foreach ($this->questions as $i => $question) {
            $row = $i + 2;
            $nomor = $i + 1;

            $this->assertSame($nomor, (int) $rubrik->getCell("A{$row}")->getValue());
            $this->assertSame($question->body, $rubrik->getCell("B{$row}")->getValue());
            $this->assertSame($question->reference_answer, $rubrik->getCell("C{$row}")->getValue());

            foreach (range(0, 4) as $skor) {
                $kolom = chr(ord('D') + $skor);
                $this->assertSame(
                    "Rubrik {$skor} soal {$nomor}",
                    $rubrik->getCell("{$kolom}{$row}")->getValue()
                );
            }
        }

        // Sheet rubrik tidak boleh memakai warna kuning.
        foreach (['A2', 'B2', 'D2', 'H6'] as $cell) {
            $this->assertNotSame('FFFFF2CC', $rubrik->getStyle($cell)->getFill()->getStartColor()->getARGB());
        }
        $this->assertSame(Fill::FILL_NONE, $rubrik->getStyle('D2')->getFill()->getFillType());
    }

    public function test_user_text_is_sanitized_against_formula_injection(): void
    {
        $ss = $this->exportXlsx();
        $periksa = $ss->getSheetByName('Periksa');

        $jawaban = $periksa->getCell('F5');
        $this->assertNotSame(DataType::TYPE_FORMULA, $jawaban->getDataType());
        $this->assertStringStartsWith("'=", (string) $jawaban->getValue());

        $alasan = $periksa->getCell('H5');
        $this->assertNotSame(DataType::TYPE_FORMULA, $alasan->getDataType());
        $this->assertStringStartsWith("'+", (string) $alasan->getValue());
    }

    public function test_scores_4_4_4_4_2_give_nilai_akhir_90(): void
    {
        $ss = $this->exportXlsx();
        $periksa = $ss->getSheetByName('Periksa');
        $rekap = $ss->getSheetByName('Rekap_Nilai');
        $calc = Calculation::getInstance($ss);

        // Belum ada skor guru: nilai akhir kosong, bukan 0.
        $calc->clearCalculationCache();
        $this->assertSame('', $rekap->getCell('J2')->getCalculatedValue());
        $this->assertSame('Belum lengkap', $rekap->getCell('K2')->getCalculatedValue());

        foreach ([4, 4, 4, 4, 2] as $offset => $skor) {
            $periksa->setCellValue('I' . (4 + $offset), $skor);
        }

        $calc->clearCalculationCache();

        // Rumus Periksa.
        $this->assertEqualsWithDelta(100.0, $periksa->getCell('J4')->getCalculatedValue(), 0.0001);
        $this->assertEqualsWithDelta(50.0, $periksa->getCell('J8')->getCalculatedValue(), 0.0001);
        $this->assertEquals(1, $periksa->getCell('K4')->getCalculatedValue()); // 4 - 3
        $this->assertEquals(0, $periksa->getCell('K8')->getCalculatedValue()); // 2 - 2
        $this->assertSame('Dikoreksi', $periksa->getCell('L4')->getCalculatedValue());
        $this->assertSame('Sama dengan ASAG', $periksa->getCell('L8')->getCalculatedValue());
        $this->assertSame(
            '5 dari 10 jawaban sudah diperiksa',
            $periksa->getCell('A2')->getCalculatedValue()
        );

        // Rekap siswa Alpha: total 18 dari maksimal 20 -> 90.
        $this->assertEquals(18, $rekap->getCell('I2')->getCalculatedValue());
        $this->assertEqualsWithDelta(90.0, $rekap->getCell('J2')->getCalculatedValue(), 0.0001);
        $this->assertSame('Lengkap', $rekap->getCell('K2')->getCalculatedValue());

        // Siswa Beta belum lengkap -> nilai akhir tetap kosong.
        $this->assertSame('', $rekap->getCell('J3')->getCalculatedValue());
        $this->assertSame('Belum lengkap', $rekap->getCell('K3')->getCalculatedValue());
    }

    public function test_csv_export_is_a_flat_table_without_formulas(): void
    {
        $csv = $this->exportCsv();
        $csv = ltrim($csv, "\xEF\xBB\xBF");

        $lines = preg_split('/\r\n|\n|\r/', trim($csv));
        $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), $lines);

        $this->assertCount(11, $rows); // 1 header + 2 siswa x 5 soal
        $this->assertSame(
            [
                'ID', 'Nama Siswa', 'Email', 'No Soal', 'Pertanyaan', 'Jawaban Siswa',
                'Skor ASAG (0-4)', 'Alasan ASAG', 'Skor Guru (0-4)', 'Nilai Butir (0-100)',
                'Selisih Guru − ASAG', 'Status',
            ],
            $rows[0]
        );

        foreach ($rows as $row) {
            $this->assertCount(12, $row);

            foreach ($row as $field) {
                $this->assertStringStartsNotWith('=', $field, 'CSV tidak boleh berisi rumus.');
            }
        }

        // Baris pertama data: siswa Alpha, soal 1.
        $this->assertSame($this->answerIds[0][0], (int) $rows[1][0]);
        $this->assertSame('Alpha Siswa', $rows[1][1]);
        $this->assertSame('1', $rows[1][3]);
        $this->assertSame('3', $rows[1][6]);
        $this->assertSame('Belum diperiksa', $rows[1][11]);

        // Jawaban berawalan "=" tetap tersimpan sebagai teks, bukan rumus.
        $this->assertStringStartsWith("'=", $rows[2][5]);

        // Skor ASAG yang kosong tetap kosong di CSV.
        $this->assertSame('', $rows[10][6]);
        $this->assertSame('', $rows[10][7]);

        // CSV tidak memuat formula Excel.
        $this->assertStringNotContainsString('IF(', $csv);
    }

    public function test_teacher_cannot_export_another_teachers_exam(): void
    {
        $guruLain = User::factory()->create([
            'name' => 'Guru Lain',
            'email' => 'guru-lain@example.com',
        ]);
        $guruLain->forceFill(['role' => 'teacher'])->save();

        foreach (['xlsx', 'csv'] as $format) {
            $this->actingAs($guruLain)
                ->get(route('teacher.exams.export', ['exam' => $this->exam, 'format' => $format]))
                ->assertForbidden();
        }
    }

    private function exportXlsx(): Spreadsheet
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.export', ['exam' => $this->exam, 'format' => 'xlsx']));

        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'grading-xlsx-');
        file_put_contents($path, $response->streamedContent());

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    private function exportCsv(): string
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('teacher.exams.export', ['exam' => $this->exam, 'format' => 'csv']));

        $response->assertOk();

        return $response->streamedContent();
    }
}
