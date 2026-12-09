<?php

namespace Tests\Unit;

use App\Imports\DailyRevenueImport;
use App\Support\Format;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormatAndImportTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'ribuan format Indonesia' => ['350.000', 350000],
            'ribuan satu titik' => ['1.500', 1500],
            'jutaan' => ['337.889.965', 337889965],
            'dengan Rp dan spasi' => ['Rp 65.000.000', 65000000],
            'desimal koma' => ['1.250.000,50', 1250000.5],
            'angka mesin desimal' => ['500000.00', 500000],
            'polos' => ['65000000', 65000000],
            'integer' => [700000, 700000],
            'kosong' => ['', 0],
        ];
    }

    #[DataProvider('numbers')]
    public function test_parse_number_format_indonesia(mixed $input, float $expected): void
    {
        $this->assertSame($expected, Format::parseNumber($input));
    }

    public static function dates(): array
    {
        return [
            'ISO' => ['2026-12-06', '2026-12-06'],
            'hari/bulan/tahun' => ['06/12/2026', '2026-12-06'],
            'hari-bulan-tahun' => ['06-12-2026', '2026-12-06'],
            'tanpa nol' => ['6/12/2026', '2026-12-06'],
            'serial Excel' => [46362, '2026-12-06'],
            'dengan jam' => ['2026-12-06 00:00:00', '2026-12-06'],
        ];
    }

    #[DataProvider('dates')]
    public function test_import_date_memakai_format_hari_dulu(mixed $input, string $expected): void
    {
        $this->assertSame($expected, DailyRevenueImport::parseDate($input));
    }

    public function test_tanggal_tidak_valid_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DailyRevenueImport::parseDate('31/02/2026');
    }
}
