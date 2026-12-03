<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public static function rupiah(int|float $amount, bool $withSign = false): string
    {
        $rounded = (int) round($amount);
        $prefix = $rounded < 0 ? '-Rp ' : ($withSign && $rounded > 0 ? '+Rp ' : 'Rp ');

        return $prefix . number_format(abs($rounded), 0, ',', '.');
    }

    public static function monthLabel(string $yearMonth): string
    {
        $months = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $parts = explode('-', $yearMonth);
        if (count($parts) !== 2) {
            return $yearMonth;
        }

        [$year, $month] = $parts;

        return ($months[$month] ?? $month) . ' ' . $year;
    }

    public static function shortMonthLabel(string $yearMonth): string
    {
        $months = [
            '01' => 'Jan',
            '02' => 'Feb',
            '03' => 'Mar',
            '04' => 'Apr',
            '05' => 'Mei',
            '06' => 'Jun',
            '07' => 'Jul',
            '08' => 'Agu',
            '09' => 'Sep',
            '10' => 'Okt',
            '11' => 'Nov',
            '12' => 'Des',
        ];

        $parts = explode('-', $yearMonth);
        if (count($parts) !== 2) {
            return Carbon::parse($yearMonth)->format('M Y');
        }

        [$year, $month] = $parts;

        return ($months[$month] ?? $month) . ' ' . $year;
    }
}
