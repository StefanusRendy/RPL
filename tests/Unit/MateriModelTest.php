<?php

namespace Tests\Unit;

use App\Helpers\MateriHelper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MateriModelTest extends TestCase
{
    public function test_format_kode_pertanyaan_mengembalikan_format_yang_benar(): void
    {
        $hasil = MateriHelper::formatKodePertanyaan(1, 2);
        $this->assertSame('UNIT1_2', $hasil);
    }

    public function test_format_kode_pertanyaan_menghapus_spasi_berlebih(): void
    {
        $hasil = MateriHelper::formatKodePertanyaan(' 3 ', ' 4 ');
        $this->assertSame('UNIT3_4', $hasil);
    }

    public function test_format_kode_pertanyaan_melempar_exception_jika_kosong(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MateriHelper::formatKodePertanyaan('', 2);
    }

    public function test_format_nama_pdf_exercise_sesuai_pola(): void
    {
        $namaFile = MateriHelper::formatNamaPdfExercise(2, 5);
        $this->assertSame('Course - UNIT 2 (View Exercise-5).pdf', $namaFile);
    }
}
