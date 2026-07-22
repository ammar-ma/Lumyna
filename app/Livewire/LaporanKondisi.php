<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use App\Models\LaporanKondisi as LaporanKondisiModel;
use App\Models\User;
use Livewire\Component;

class LaporanKondisi extends Component
{
    public $search = '';
    public $showModal = false;
    public $editId = null;
    public $fasilitas_id, $petugas_id, $kondisi, $catatan, $tanggal;

    protected $rules = [
        // exists() saja tidak cukup untuk membatasi ke masjid user — divalidasi tambahan
        // secara manual di save() lewat findFasilitasOwnedOrFail()/findPetugasOwnedOrFail().
        'fasilitas_id' => 'required|exists:fasilitas,id',
        'petugas_id' => 'required|exists:users,id',
        'kondisi' => 'required|in:baik,perlu-perawatan,rusak,perlu-dicuci',
        'catatan' => 'nullable|string|max:500',
        'tanggal' => 'required|date',
    ];

    public function resetForm()
    {
        $this->fasilitas_id = '';
        $this->petugas_id = '';
        $this->kondisi = 'baik';
        $this->catatan = '';
        $this->tanggal = now()->format('Y-m-d');
        $this->editId = null;
    }

    public function create()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit($id)
    {
        // findLaporanOrFail otomatis membatasi ke masjid user (kecuali admin-sistem),
        // jadi user tidak bisa buka form edit laporan milik masjid lain lewat manipulasi id.
        $laporan = $this->findLaporanOrFail($id, ['fasilitas', 'petugas']);

        $this->editId = $id;
        $this->fasilitas_id = $laporan->fasilitas_id;
        $this->petugas_id = $laporan->petugas_id;
        $this->kondisi = $laporan->kondisi;
        $this->catatan = $laporan->catatan;
        $this->tanggal = $laporan->tanggal->format('Y-m-d');
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        // Pastikan fasilitas & petugas yang dipilih memang milik masjid user ini
        // (mencegah manipulasi request memilih fasilitas/petugas masjid lain).
        $this->findFasilitasOwnedOrFail($this->fasilitas_id);
        $this->findPetugasOwnedOrFail($this->petugas_id);

        if ($this->editId) {
            $laporan = $this->findLaporanOrFail($this->editId);

            $laporan->update([
                'fasilitas_id' => $this->fasilitas_id,
                'petugas_id' => $this->petugas_id,
                'kondisi' => $this->kondisi,
                'catatan' => $this->catatan,
                'tanggal' => $this->tanggal,
            ]);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Update Laporan Kondisi',
                'tipe' => 'update',
                'detail' => "Memperbarui laporan kondisi ID: {$this->editId}",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        } else {
            LaporanKondisiModel::create([
                'fasilitas_id' => $this->fasilitas_id,
                'petugas_id' => $this->petugas_id,
                'kondisi' => $this->kondisi,
                'catatan' => $this->catatan,
                'tanggal' => $this->tanggal,
            ]);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Tambah Laporan Kondisi',
                'tipe' => 'create',
                'detail' => "Menambahkan laporan kondisi untuk fasilitas ID: {$this->fasilitas_id}",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete($id)
    {
        // Pastikan laporan yang dihapus memang milik masjid user ini.
        $laporan = $this->findLaporanOrFail($id);
        $laporan->delete();

        \App\Models\LogAktivitas::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Hapus Laporan Kondisi',
            'tipe' => 'delete',
            'detail' => "Menghapus laporan kondisi ID: {$id}",
            'tanggal' => now()->format('Y-m-d'),
            'waktu' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Ambil 1 laporan, dibatasi ke masjid user yang login (kecuali admin-sistem),
     * lewat relasi fasilitas->mosque_id.
     */
    protected function findLaporanOrFail($id, array $with = [])
    {
        $user = auth()->user();

        return LaporanKondisiModel::query()
            ->when(count($with) > 0, fn ($q) => $q->with($with))
            ->when($user->role !== 'admin-sistem', function ($q) use ($user) {
                $q->whereHas('fasilitas', fn ($q) => $q->where('mosque_id', $user->mosque_id));
            })
            ->findOrFail($id);
    }

    /**
     * Pastikan fasilitas yang dipilih di form memang milik masjid user (kecuali admin-sistem).
     */
    protected function findFasilitasOwnedOrFail($fasilitasId)
    {
        $user = auth()->user();

        return Fasilitas::query()
            ->when($user->role !== 'admin-sistem', fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->findOrFail($fasilitasId);
    }

    /**
     * Pastikan petugas yang dipilih di form memang bertugas di masjid user (kecuali admin-sistem).
     */
    protected function findPetugasOwnedOrFail($petugasId)
    {
        $user = auth()->user();

        return User::query()
            ->where('role', 'petugas-kebersihan')
            ->when($user->role !== 'admin-sistem', fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->findOrFail($petugasId);
    }

    public function render()
    {
        $user = auth()->user();
        $isAdminSistem = $user->role === 'admin-sistem';

        $laporan = LaporanKondisiModel::with(['fasilitas', 'petugas'])
            ->when($isAdminSistem, fn ($q) => $q->with('fasilitas.mosque'))
            ->when(!$isAdminSistem, function ($q) use ($user) {
                $q->whereHas('fasilitas', fn ($q) => $q->where('mosque_id', $user->mosque_id));
            })
            ->when($this->search, function ($q) {
                $q->whereHas('fasilitas', fn($q) => $q->where('nama', 'like', "%{$this->search}%"))
                    ->orWhereHas('petugas', fn($q) => $q->where('name', 'like', "%{$this->search}%"));
            })
            ->latest('tanggal')
            ->get();

        // Dropdown pilihan di form juga dibatasi ke masjid user, supaya tidak bisa
        // (sengaja atau tidak sengaja) membuat laporan untuk fasilitas/petugas masjid lain.
        $fasilitas = Fasilitas::query()
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->when($isAdminSistem, fn ($q) => $q->with('mosque'))
            ->orderBy('nama')
            ->get();

        $petugas = User::query()
            ->where('role', 'petugas-kebersihan')
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->orderBy('name')
            ->get();

        return view('livewire.laporan-kondisi', [
            'laporan' => $laporan,
            'fasilitas' => $fasilitas,
            'petugas' => $petugas,
            'isAdminSistem' => $isAdminSistem,
        ])->layout('layouts.main');
    }
}