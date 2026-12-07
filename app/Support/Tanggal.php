<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Tanggal
{
    /** "7 Oktober 2026" (kosong kalau tanggal tidak valid). */
    public static function panjang($tgl): string
    {
        $c = self::baca($tgl);

        return $c ? $c->locale('id')->translatedFormat('j F Y') : '';
    }

    /** "8 - 9 Oktober 2026" / "30 Oktober - 2 November 2026" / "8 Oktober 2026". */
    public static function rentang($mulai, $selesai = null): string
    {
        $a = self::baca($mulai);
        $b = self::baca($selesai);
        if (!$a) {
            return '';
        }
        $a = $a->copy()->locale('id');
        if (!$b || $b->isSameDay($a)) {
            return $a->translatedFormat('j F Y');
        }
        $b = $b->copy()->locale('id');
        if ($a->format('Y-m') === $b->format('Y-m')) {
            return $a->format('j') . ' - ' . $b->translatedFormat('j F Y');
        }
        if ($a->year === $b->year) {
            return $a->translatedFormat('j F') . ' - ' . $b->translatedFormat('j F Y');
        }

        return $a->translatedFormat('j F Y') . ' - ' . $b->translatedFormat('j F Y');
    }

    private static function baca($v): ?Carbon
    {
        if (!$v) {
            return null;
        }
        try {
            return $v instanceof Carbon ? $v : Carbon::parse($v);
        } catch (\Throwable) {
            return null;
        }
    }
}
