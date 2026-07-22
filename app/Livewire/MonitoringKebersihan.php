<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use Livewire\Component;

class MonitoringKebersihan extends Component
{
    public $search = '';
    public $showModal = false;
    public $editId = null;
    public $status_kebersihan, $status_keharuman;

    protected $rules = [
        'status_kebersihan' => 'required|in:bersih,perlu-dicuci,kotor',
        'status_keharuman' => 'required|in:harum,tidak-harum,netral',
    ];

    public function edit($id)
    {
        // findFasilitasOrFail otomatis membatasi ke masjid user (kecuali admin-sistem),
        // jadi user tidak bisa buka form edit fasilitas milik masjid lain lewat manipulasi id.
        $fasilitas = $this->findFasilitasOrFail($id);

        $this->editId = $id;
        $this->status_kebersihan = $fasilitas->status_kebersihan;
        $this->status_keharuman = $fasilitas->status_keharuman;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        // Validasi ulang kepemilikan saat submit, bukan cuma saat buka form.
        $fasilitas = $this->findFasilitasOrFail($this->editId);
        $nama = $fasilitas->nama;

        $fasilitas->update([
            'status_kebersihan' => $this->status_kebersihan,
            'status_keharuman' => $this->status_keharuman,
            'tanggal_pembaruan' => now()->format('Y-m-d'),
        ]);

        \App\Models\LogAktivitas::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Update Status Kebersihan',
            'tipe' => 'status',
            'detail' => "Memperbarui status kebersihan {$nama}: {$this->status_kebersihan}, keharuman: {$this->status_keharuman}",
            'tanggal' => now()->format('Y-m-d'),
            'waktu' => now()->format('H:i:s'),
        ]);

        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->editId = null;
        $this->status_kebersihan = 'bersih';
        $this->status_keharuman = 'netral';
    }

    /**
     * Ambil 1 fasilitas, dibatasi ke masjid user yang login (kecuali admin-sistem).
     */
    protected function findFasilitasOrFail($id)
    {
        $user = auth()->user();

        return Fasilitas::query()
            ->when($user->role !== 'admin-sistem', fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->findOrFail($id);
    }

    public function render()
    {
        $user = auth()->user();
        $isAdminSistem = $user->role === 'admin-sistem';

        // Query dasar yang sudah dibatasi ke masjid user (kecuali admin-sistem) —
        // dipakai ulang untuk daftar fasilitas maupun untuk hitung statistik,
        // supaya stats juga ikut ter-scope, bukan menghitung data seluruh masjid.
        $baseQuery = Fasilitas::query()
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $user->mosque_id));

        $fasilitas = (clone $baseQuery)
            ->when($isAdminSistem, fn ($q) => $q->with('mosque'))
            ->when($this->search, fn ($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->latest()
            ->get();

        $stats = [
            'bersih' => (clone $baseQuery)->where('status_kebersihan', 'bersih')->count(),
            'perlu_dicuci' => (clone $baseQuery)->where('status_kebersihan', 'perlu-dicuci')->count(),
            'harum' => (clone $baseQuery)->where('status_keharuman', 'harum')->count(),
            'tidak_harum' => (clone $baseQuery)->where('status_keharuman', 'tidak-harum')->count(),
        ];

        return view('livewire.monitoring-kebersihan', [
            'fasilitas' => $fasilitas,
            'stats' => $stats,
            'isAdminSistem' => $isAdminSistem,
        ])->layout('layouts.main');
    }
}