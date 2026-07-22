<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use App\Models\JadwalPerawatan;
use App\Models\LaporanKondisi;
use App\Models\RiwayatPerawatan;
use App\Models\User;
use Livewire\Component;

class LaporanRekap extends Component
{
    public $filterTanggalMulai = '';
    public $filterTanggalSelesai = '';

    public function applyDateRange($query)
    {
        return $query
            ->when($this->filterTanggalMulai, fn($q) => $q->where('tanggal', '>=', $this->filterTanggalMulai))
            ->when($this->filterTanggalSelesai, fn($q) => $q->where('tanggal', '<=', $this->filterTanggalSelesai));
    }

    /**
     * true kalau user login admin-sistem (lintas-masjid, tidak perlu di-scope).
     */
    protected function isAdminSistem(): bool
    {
        return auth()->user()->role === 'admin-sistem';
    }

    protected function mosqueId()
    {
        return auth()->user()->mosque_id;
    }

    /**
     * Batasi query Fasilitas ke masjid user (kecuali admin-sistem).
     */
    protected function scopeFasilitas($query)
    {
        return $query->when(!$this->isAdminSistem(), fn ($q) => $q->where('mosque_id', $this->mosqueId()));
    }

    /**
     * Batasi query model yang punya relasi ke Fasilitas (JadwalPerawatan, LaporanKondisi,
     * RiwayatPerawatan) lewat fasilitas->mosque_id, kecuali admin-sistem.
     */
    protected function scopeViaFasilitas($query)
    {
        return $query->when(!$this->isAdminSistem(), function ($q) {
            $q->whereHas('fasilitas', fn ($q) => $q->where('mosque_id', $this->mosqueId()));
        });
    }

    public function getFasilitasStatsProperty()
    {
        $query = $this->scopeFasilitas(Fasilitas::query());

        return [
            'total' => (clone $query)->count(),
            'kondisi_baik' => (clone $query)->where('kondisi', 'baik')->count(),
            'kondisi_perlu_perawatan' => (clone $query)->where('kondisi', 'perlu-perawatan')->count(),
            'kondisi_rusak' => (clone $query)->where('kondisi', 'rusak')->count(),
            'kondisi_perlu_dicuci' => (clone $query)->where('kondisi', 'perlu-dicuci')->count(),
            'kebersihan_bersih' => (clone $query)->where('status_kebersihan', 'bersih')->count(),
            'kebersihan_perlu_dicuci' => (clone $query)->where('status_kebersihan', 'perlu-dicuci')->count(),
            'kebersihan_kotor' => (clone $query)->where('status_kebersihan', 'kotor')->count(),
            'keharuman_harum' => (clone $query)->where('status_keharuman', 'harum')->count(),
            'keharuman_tidak_harum' => (clone $query)->where('status_keharuman', 'tidak-harum')->count(),
            'keharuman_netral' => (clone $query)->where('status_keharuman', 'netral')->count(),
        ];
    }

    public function getLaporanStatsProperty()
    {
        $query = $this->scopeViaFasilitas($this->applyDateRange(LaporanKondisi::query()));

        return [
            'total' => (clone $query)->count(),
            'kondisi_baik' => (clone $query)->where('kondisi', 'baik')->count(),
            'kondisi_perlu_perawatan' => (clone $query)->where('kondisi', 'perlu-perawatan')->count(),
            'kondisi_rusak' => (clone $query)->where('kondisi', 'rusak')->count(),
            'kondisi_perlu_dicuci' => (clone $query)->where('kondisi', 'perlu-dicuci')->count(),
        ];
    }

    public function getJadwalStatsProperty()
    {
        $query = $this->scopeViaFasilitas($this->applyDateRange(JadwalPerawatan::query()));

        return [
            'total' => (clone $query)->count(),
            'belum_dimulai' => (clone $query)->where('status', 'belum-dimulai')->count(),
            'sedang_berlangsung' => (clone $query)->where('status', 'sedang-berlangsung')->count(),
            'selesai' => (clone $query)->where('status', 'selesai')->count(),
            'harian' => (clone $query)->where('frekuensi', 'harian')->count(),
            'mingguan' => (clone $query)->where('frekuensi', 'mingguan')->count(),
            'bulanan' => (clone $query)->where('frekuensi', 'bulanan')->count(),
        ];
    }

    public function getRiwayatStatsProperty()
    {
        $query = $this->scopeViaFasilitas($this->applyDateRange(RiwayatPerawatan::query()));

        return [
            'total' => (clone $query)->count(),
            'kondisi_sesudah_baik' => (clone $query)->where('kondisi_sesudah', 'baik')->count(),
        ];
    }

    public function getPerformanceMetricsProperty()
    {
        $isAdminSistem = $this->isAdminSistem();
        $mosqueId = $this->mosqueId();

        $totalFasilitas = $this->scopeFasilitas(Fasilitas::query())->count();
        $kondisiBaik = $this->scopeFasilitas(Fasilitas::query())->where('kondisi', 'baik')->count();
        $jadwalSelesai = $this->scopeViaFasilitas(JadwalPerawatan::query())->where('status', 'selesai')->count();
        $jadwalTotal = $this->scopeViaFasilitas(JadwalPerawatan::query())->count();

        // Petugas & pengguna dihitung per masjid (kecuali admin-sistem, yang melihat seluruh sistem).
        $totalPetugas = User::where('role', 'petugas-kebersihan')
            ->where('status', 'aktif')
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->count();

        $totalPengguna = User::query()
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->count();

        return [
            'persentase_kondisi_baik' => $totalFasilitas > 0 ? round(($kondisiBaik / $totalFasilitas) * 100, 1) : 0,
            'persentase_jadwal_selesai' => $jadwalTotal > 0 ? round(($jadwalSelesai / $jadwalTotal) * 100, 1) : 0,
            'total_petugas' => $totalPetugas,
            'total_pengguna' => $totalPengguna,
        ];
    }

    public function getDonutDataProperty()
    {
        $stats = $this->fasilitasStats;
        return [
            'labels' => ['Baik', 'Perlu Perawatan', 'Rusak', 'Perlu Dicuci'],
            'data' => [
                $stats['kondisi_baik'],
                $stats['kondisi_perlu_perawatan'],
                $stats['kondisi_rusak'],
                $stats['kondisi_perlu_dicuci'],
            ],
            'colors' => ['#10b981', '#f59e0b', '#ef4444', '#eab308'],
        ];
    }

    public function getBarDataProperty()
    {
        $query = $this->scopeViaFasilitas(RiwayatPerawatan::query());
        $query = $this->applyDateRange($query);

        $items = $query->get()->groupBy(fn($item) => $item->tanggal->format('Y-m'))->sortKeys();

        if ($items->isEmpty()) {
            return ['labels' => [], 'data' => []];
        }

        return [
            'labels' => $items->keys()->map(fn($b) => \Carbon\Carbon::createFromFormat('Y-m', $b)->translatedFormat('M Y'))->values(),
            'data' => $items->map->count()->values(),
        ];
    }

    public function resetFilters()
    {
        $this->filterTanggalMulai = '';
        $this->filterTanggalSelesai = '';
    }

    public function render()
    {
        return view('livewire.laporan-rekap', [
            'isAdminSistem' => $this->isAdminSistem(),
        ])->layout('layouts.main');
    }
}