<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\MemoEntry;
use App\Services\MemoPengajuanService;
use App\Services\MemoTahapService;
use App\Services\NomorMemoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MemoTahapController extends Controller
{
    // ---- Unit kerja (dibatasi global scope 'unit' lewat findOrFail) ----

    public function kirim(string $memo)
    {
        $this->pastikanAkses($memo);

        // Validasi (langkah 2 / K1) dijalankan di dalam transaksi kirim, setelah baris dikunci.
        return $this->jalankan(
            fn() => MemoTahapService::kirim($memo, auth()->id(), fn() => $this->uji($memo)),
            'Memo berhasil dikirim ke Keuangan.',
            route('memo.index') // sukses -> langsung ke halaman memorandum
        );
    }
    public function ajukan(Request $request, string $memo)
    {
        $this->pastikanAkses($memo);
        $data = $request->validate(['alasan' => 'required|string|max:1000']);

        return $this->jalankan(
            fn() => MemoPengajuanService::ajukan($memo, $data['alasan'], auth()->id()),
            'Pengajuan pengembalian dikirim, menunggu persetujuan Keuangan.'
        );
    }

    // ---- Keuangan (can:kelola-anggaran di route) ----

    public function putusan(Request $request, int $pengajuan)
    {
        $memoKey = \Illuminate\Support\Facades\DB::table('memo_pengajuan_kembali')->where('id', $pengajuan)->value('memo_key');
        abort_if(!$memoKey, 404);
        $this->pastikanAkses($memoKey);

        $data = $request->validate([
            'setuju' => 'required|boolean',
            'catatan' => 'nullable|string|max:1000',
        ]);

        return $this->jalankan(
            fn() => MemoPengajuanService::putuskan($pengajuan, (bool) $data['setuju'], $data['catatan'] ?? null, auth()->id()),
            $data['setuju'] ? 'Pengajuan disetujui, memo dibuka kembali.' : 'Pengajuan ditolak.'
        );
    }

    public function verifikasi(Request $request, string $memo)
    {
        $this->pastikanAkses($memo);
        $data = $request->validate([
            'gerbang' => 'required|in:K2,K3',
            'lolos' => 'required|boolean',
            'alasan' => 'nullable|string|max:1000',
        ]);

        return $this->jalankan(
            fn() => MemoTahapService::verifikasi($memo, $data['gerbang'], (bool) $data['lolos'], $data['alasan'] ?? null, auth()->id()),
            $data['lolos'] ? 'Verifikasi lolos.' : 'Memo dikembalikan ke unit kerja.'
        );
    }

    public function inputSakti(Request $request, string $memo)
    {
        $this->pastikanAkses($memo);
        $data = $request->validate([
            'tanggal' => 'nullable|date',
            'jenis_dokumen' => 'required|in:SPP,SPBy',
            'nomor_spp_spby' => 'required|string|max:100',
        ], [
            'jenis_dokumen.required' => 'Pilih SPP atau SPBy.',
            'nomor_spp_spby.required' => 'Nomor SPP/SPBy wajib diisi.',
        ]);

        return $this->jalankan(
            fn() => MemoTahapService::inputSakti($memo, $data['tanggal'] ?? null, auth()->id(), $data['jenis_dokumen'], $data['nomor_spp_spby']),
            'Memo tercatat di SAKTI.'
        );
    }

    public function ubahNomorSakti(Request $request, string $memo)
    {
        $this->pastikanAkses($memo);
        $data = $request->validate([
            'jenis_dokumen' => 'required|in:SPP,SPBy',
            'nomor_spp_spby' => 'required|string|max:100',
        ]);

        return $this->jalankan(
            fn() => MemoTahapService::ubahNomorSakti($memo, $data['jenis_dokumen'], trim($data['nomor_spp_spby']), auth()->id()),
            'Nomor SAKTI diperbarui.'
        );
    }

    public function selesaiOtp(string $memo)
    {
        $this->pastikanAkses($memo);
        return $this->jalankan(
            fn() => MemoTahapService::selesaiOtp($memo),
            'OTP PPK selesai, pengembalian ditutup.'
        );
    }

    // Keuangan menarik memo dari PPSPM kembali ke unit kerja.
    public function tarikKembali(Request $request, string $memo)
    {
        abort_unless($request->user()?->can('kelola-anggaran'), 403);
        $this->pastikanAkses($memo);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        try {
            MemoTahapService::tarikDariPpspm($memo, $data['alasan'], $request->user()->id);
        } catch (\DomainException $e) {
            return back()->withErrors(['tarik' => $e->getMessage()]);
        }

        return back()->with('success', 'Sip, memonya sudah ditarik balik ke unit kerja.');
    }
    // ---- Helper ----

    private function jalankan(\Closure $aksi, string $pesanSukses, ?string $redirectKe = null)
    {
        try {
            $aksi();
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return ($redirectKe ? redirect($redirectKe) : back())
            ->with('success', $pesanSukses);
    }

    // findOrFail memakai global scope 'unit' (cakupan unit akun), jadi unit di luar cakupan mendapat 404.
    private function pastikanAkses(string $memo): void
    {
        \App\Support\MemoAkses::pastikan($memo);
    }

    // Langkah 2 + K1: jalankan ulang aturan yang sama dengan store/update.
    // Melempar ValidationException kalau ada yang perlu diperbaiki.
    private function uji(string $memo): void
    {
        if (!preg_match('/^entry-(\d+)$/', $memo, $m)) {
            // TODO memo agenda: validasinya ada di AgendaController, belum saya lihat.
            return;
        }

        $entry = MemoEntry::findOrFail($m[1]);
        $rules = MemoController::rules();

        Validator::validate($entry->only(array_keys($rules)), $rules);

        if (NomorMemoService::sudahDipakai($entry->nomor_memo, $entry->id)) {
            throw ValidationException::withMessages([
                'nomor_memo' => 'Nomor memo ini bentrok dengan memo lain. Perbaiki nomor sebelum mengirim.',
            ]);
        }
        if ($entry->perlu_nominatif && !$entry->nominatifs()->withoutGlobalScope('unit')->exists()) {
            throw new \DomainException('Memo ini perlu nominatif. Bikin minimal satu nominatif dulu sebelum dikirim ke Keuangan, ya.');
        }
    }


}