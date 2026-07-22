<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use App\Models\JadwalPerawatan;
use App\Models\Mosque;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $isAdminSistem = $user->role === 'admin-sistem';

        $fasilitasQuery = Fasilitas::query();
        $jadwalQuery = JadwalPerawatan::query();

        // admin-sistem melihat data SEMUA masjid.
        // admin-masjid & petugas-kebersihan hanya melihat data masjid tempat mereka bertugas.
        if (!$isAdminSistem) {
            // Kalau user belum ditugaskan ke masjid manapun (mosque_id masih null),
            // jangan tampilkan data siapa pun — pakai kondisi yang pasti false.
            if ($user->mosque_id === null) {
                $fasilitasQuery->whereRaw('1 = 0');
                $jadwalQuery->whereRaw('1 = 0');
            } else {
                $fasilitasQuery->where('mosque_id', $user->mosque_id);
                $jadwalQuery->whereHas('fasilitas', function ($q) use ($user) {
                    $q->where('mosque_id', $user->mosque_id);
                });
            }
        }

        $totalFasilitas = (clone $fasilitasQuery)->count();
        $kondisiBaik = (clone $fasilitasQuery)->where('kondisi', 'baik')->count();
        $perluPerawatan = (clone $fasilitasQuery)->where('kondisi', 'perlu-perawatan')->count();
        $perluDicuci = (clone $fasilitasQuery)->where('kondisi', 'perlu-dicuci')->count();
        $rusak = (clone $fasilitasQuery)->where('kondisi', 'rusak')->count();

        $jadwalHariIni = (clone $jadwalQuery)->whereDate('tanggal', now())->count();
        $jadwalMingguIni = (clone $jadwalQuery)->whereBetween('tanggal', [now(), now()->addDays(7)])->count();

        $kondisiData = [
            'labels' => ['Baik', 'Perlu Perawatan', 'Perlu Dicuci', 'Rusak'],
            'data' => [$kondisiBaik, $perluPerawatan, $perluDicuci, $rusak],
            'colors' => ['#10b981', '#f59e0b', '#eab308', '#ef4444'],
        ];

        $fasilitasTerbaru = (clone $fasilitasQuery)->latest()->take(5)->get();

        $jadwalMendatang = (clone $jadwalQuery)
            ->with(['fasilitas', 'petugas'])
            ->where('tanggal', '>=', now()->format('Y-m-d'))
            ->orderBy('tanggal')
            ->take(5)
            ->get();

        // Data khusus admin-sistem: ringkasan lintas-masjid, tidak relevan untuk role lain.
        $totalMasjid = null;
        $masjidAktif = null;
        $ringkasanPerMasjid = collect();

        if ($isAdminSistem) {
            $totalMasjid = Mosque::count();
            $masjidAktif = Mosque::where('is_active', 1)->count();

            // Per masjid: jumlah fasilitas & berapa yang butuh perhatian (perlu-perawatan/rusak/perlu-dicuci).
            $ringkasanPerMasjid = Mosque::withCount([
                'fasilitas as total_fasilitas',
                'fasilitas as perlu_perhatian_count' => function ($q) {
                    $q->whereIn('kondisi', ['perlu-perawatan', 'rusak', 'perlu-dicuci']);
                },
            ])
                ->orderByDesc('perlu_perhatian_count')
                ->get();
        }

        return view('livewire.dashboard', [
            'isAdminSistem' => $isAdminSistem,
            'totalFasilitas' => $totalFasilitas,
            'kondisiBaik' => $kondisiBaik,
            'perluPerawatan' => $perluPerawatan,
            'perluDicuci' => $perluDicuci,
            'rusak' => $rusak,
            'jadwalHariIni' => $jadwalHariIni,
            'jadwalMingguIni' => $jadwalMingguIni,
            'kondisiData' => $kondisiData,
            'fasilitasTerbaru' => $fasilitasTerbaru,
            'jadwalMendatang' => $jadwalMendatang,
            // Hanya terisi untuk admin-sistem; null/kosong untuk role lain.
            'totalMasjid' => $totalMasjid,
            'masjidAktif' => $masjidAktif,
            'ringkasanPerMasjid' => $ringkasanPerMasjid,
        ])->layout('layouts.main');
    }
}