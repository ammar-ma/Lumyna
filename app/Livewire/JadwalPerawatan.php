<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use App\Models\JadwalPerawatan as JadwalPerawatanModel;
use App\Models\RiwayatPerawatan as RiwayatPerawatanModel;
use App\Models\User;
use Livewire\Component;

class JadwalPerawatan extends Component
{
    public $search = '';
    public $showModal = false;
    public $editId = null;
    public $fasilitas_id, $petugas_id, $tanggal, $frekuensi, $status, $catatan;

    protected function rules()
    {
        $user = auth()->user();

        return [
            // exists() saja tidak cukup untuk membatasi ke masjid user — divalidasi tambahan
            // secara manual di save() lewat findFasilitasOwnedOrFail()/findPetugasOwnedOrFail().
            'fasilitas_id' => 'required|exists:fasilitas,id',
            'petugas_id' => 'required|exists:users,id',
            'tanggal' => 'required|date',
            'frekuensi' => 'required|in:harian,mingguan,bulanan',
            'status' => 'required|in:belum-dimulai,sedang-berlangsung,selesai',
            'catatan' => 'nullable|string|max:500',
        ];
    }

    public function resetForm()
    {
        $this->fasilitas_id = '';
        $this->petugas_id = '';
        $this->tanggal = now()->format('Y-m-d');
        $this->frekuensi = 'mingguan';
        $this->status = 'belum-dimulai';
        $this->catatan = '';
        $this->editId = null;
    }

    public function create()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit($id)
    {
        // findJadwalOrFail otomatis membatasi ke masjid user (kecuali admin-sistem),
        // jadi user tidak bisa buka form edit jadwal milik masjid lain lewat manipulasi id.
        $jadwal = $this->findJadwalOrFail($id, ['fasilitas', 'petugas']);

        $this->editId = $id;
        $this->fasilitas_id = $jadwal->fasilitas_id;
        $this->petugas_id = $jadwal->petugas_id;
        $this->tanggal = $jadwal->tanggal->format('Y-m-d');
        $this->frekuensi = $jadwal->frekuensi;
        $this->status = $jadwal->status;
        $this->catatan = $jadwal->catatan;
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
            $jadwal = $this->findJadwalOrFail($this->editId);
            $previousStatus = $jadwal->status; // simpan status LAMA sebelum ditimpa

            $jadwal->update([
                'fasilitas_id' => $this->fasilitas_id,
                'petugas_id' => $this->petugas_id,
                'tanggal' => $this->tanggal,
                'frekuensi' => $this->frekuensi,
                'status' => $this->status,
                'catatan' => $this->catatan,
            ]);

            $this->recordCompletionIfNeeded($jadwal->fresh(), $previousStatus);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Update Jadwal Perawatan',
                'tipe' => 'update',
                'detail' => "Memperbarui jadwal perawatan ID: {$this->editId}",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        } else {
            $jadwal = JadwalPerawatanModel::create([
                'fasilitas_id' => $this->fasilitas_id,
                'petugas_id' => $this->petugas_id,
                'tanggal' => $this->tanggal,
                'frekuensi' => $this->frekuensi,
                'status' => $this->status,
                'catatan' => $this->catatan,
            ]);

            // Jarang terjadi (biasanya jadwal baru mulai dari 'belum-dimulai'), tapi kalau
            // memang langsung dibuat dengan status 'selesai', tetap dicatat sebagai riwayat.
            $this->recordCompletionIfNeeded($jadwal, null);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Tambah Jadwal Perawatan',
                'tipe' => 'create',
                'detail' => "Menambahkan jadwal perawatan untuk fasilitas ID: {$this->fasilitas_id}",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete($id)
    {
        // Pastikan jadwal yang dihapus memang milik masjid user ini.
        $jadwal = $this->findJadwalOrFail($id);
        $jadwal->delete();

        \App\Models\LogAktivitas::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Hapus Jadwal Perawatan',
            'tipe' => 'delete',
            'detail' => "Menghapus jadwal perawatan ID: {$id}",
            'tanggal' => now()->format('Y-m-d'),
            'waktu' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Catat riwayat perawatan otomatis TEPAT SAAT status jadwal berubah menjadi 'selesai'.
     * Dipanggil dengan status LAMA (sebelum update) supaya tidak dobel-catat kalau jadwal
     * yang sudah selesai di-edit ulang tanpa mengubah statusnya lagi.
     *
     * Asumsi bisnis: begitu perawatan dinyatakan selesai, kondisi fasilitas otomatis
     * dianggap kembali 'baik'. Kalau asumsi ini tidak sesuai (misal petugas perlu input
     * manual kondisi akhir), beri tahu saya untuk disesuaikan.
     */
    protected function recordCompletionIfNeeded(JadwalPerawatanModel $jadwal, ?string $previousStatus): void
    {
        if ($jadwal->status !== 'selesai' || $previousStatus === 'selesai') {
            return;
        }

        $fasilitas = Fasilitas::find($jadwal->fasilitas_id);
        if (!$fasilitas) {
            return;
        }

        $kondisiSebelum = $fasilitas->kondisi;

        RiwayatPerawatanModel::create([
            'fasilitas_id' => $jadwal->fasilitas_id,
            'petugas_id' => $jadwal->petugas_id,
            'tanggal' => $jadwal->tanggal,
            'aktivitas' => 'Perawatan ' . str_replace('-', ' ', $jadwal->frekuensi) . ': ' . $fasilitas->nama,
            'kondisi_sebelum' => $kondisiSebelum,
            'kondisi_sesudah' => 'baik',
            'catatan' => $jadwal->catatan,
        ]);

        $fasilitas->update([
            'kondisi' => 'baik',
            'tanggal_terakhir_perawatan' => $jadwal->tanggal,
        ]);
    }

    /**
     * Ambil 1 jadwal, dibatasi ke masjid user yang login (kecuali admin-sistem),
     * lewat relasi fasilitas->mosque_id.
     */
    protected function findJadwalOrFail($id, array $with = [])
    {
        $user = auth()->user();

        return JadwalPerawatanModel::query()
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

        $jadwal = JadwalPerawatanModel::with(['fasilitas', 'petugas'])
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
        // (sengaja atau tidak sengaja) menjadwalkan fasilitas/petugas masjid lain.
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

        return view('livewire.jadwal-perawatan', [
            'jadwal' => $jadwal,
            'fasilitas' => $fasilitas,
            'petugas' => $petugas,
            'isAdminSistem' => $isAdminSistem,
        ])->layout('layouts.main');
    }
}