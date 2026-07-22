<?php

namespace App\Livewire;

use App\Models\Fasilitas;
use App\Models\Mosque;
use Livewire\Component;

class DataFasilitas extends Component
{
    public $search = '';
    public $showModal = false;
    public $editId = null;
    public $nama, $kategori, $jumlah, $kondisi, $lokasi, $status_kebersihan, $status_keharuman, $tanggal_pembaruan;

    // Hanya dipakai/ditampilkan untuk admin-sistem — role lain otomatis pakai mosque_id miliknya sendiri.
    public $mosque_id = null;

    protected function rules()
    {
        $rules = [
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1',
            'kondisi' => 'required|in:baik,perlu-perawatan,rusak,perlu-dicuci',
            'lokasi' => 'required|string|max:255',
            'status_kebersihan' => 'required|in:bersih,perlu-dicuci,kotor',
            'status_keharuman' => 'required|in:harum,tidak-harum,netral',
            'tanggal_pembaruan' => 'required|date',
        ];

        // admin-sistem wajib pilih masjid tujuan karena dia tidak terikat ke masjid manapun.
        if (auth()->user()->role === 'admin-sistem') {
            $rules['mosque_id'] = 'required|exists:mosques,id';
        }

        return $rules;
    }

    public function resetForm()
    {
        $this->nama = '';
        $this->kategori = '';
        $this->jumlah = 1;
        $this->kondisi = 'baik';
        $this->lokasi = '';
        $this->status_kebersihan = 'bersih';
        $this->status_keharuman = 'netral';
        $this->tanggal_pembaruan = now()->format('Y-m-d');
        $this->editId = null;
        $this->mosque_id = null;
    }

    public function create()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit($id)
    {
        $fasilitas = $this->findFasilitasOrFail($id);

        $this->editId = $id;
        $this->nama = $fasilitas->nama;
        $this->kategori = $fasilitas->kategori;
        $this->jumlah = $fasilitas->jumlah;
        $this->kondisi = $fasilitas->kondisi;
        $this->lokasi = $fasilitas->lokasi;
        $this->status_kebersihan = $fasilitas->status_kebersihan;
        $this->status_keharuman = $fasilitas->status_keharuman;
        $this->tanggal_pembaruan = $fasilitas->tanggal_pembaruan->format('Y-m-d');
        $this->mosque_id = $fasilitas->mosque_id;
        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $user = auth()->user();
        // admin-sistem pakai masjid yang dipilih di form; role lain selalu terkunci ke masjidnya sendiri
        // (walaupun ada yang coba kirim mosque_id lain lewat request, tetap dipaksa pakai milik sendiri).
        $mosqueId = $user->role === 'admin-sistem' ? $this->mosque_id : $user->mosque_id;

        if ($this->editId) {
            $fasilitas = $this->findFasilitasOrFail($this->editId);

            $fasilitas->update([
                'mosque_id' => $mosqueId,
                'nama' => $this->nama,
                'kategori' => $this->kategori,
                'jumlah' => $this->jumlah,
                'kondisi' => $this->kondisi,
                'lokasi' => $this->lokasi,
                'status_kebersihan' => $this->status_kebersihan,
                'status_keharuman' => $this->status_keharuman,
                'tanggal_pembaruan' => $this->tanggal_pembaruan,
            ]);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Update Fasilitas',
                'tipe' => 'update',
                'detail' => "Memperbarui data: {$this->nama}",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        } else {
            Fasilitas::create([
                'mosque_id' => $mosqueId,
                'nama' => $this->nama,
                'kategori' => $this->kategori,
                'jumlah' => $this->jumlah,
                'kondisi' => $this->kondisi,
                'lokasi' => $this->lokasi,
                'status_kebersihan' => $this->status_kebersihan,
                'status_keharuman' => $this->status_keharuman,
                'tanggal_pembaruan' => $this->tanggal_pembaruan,
            ]);

            \App\Models\LogAktivitas::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Tambah Fasilitas',
                'tipe' => 'create',
                'detail' => "Menambahkan fasilitas: {$this->nama} ({$this->jumlah} unit)",
                'tanggal' => now()->format('Y-m-d'),
                'waktu' => now()->format('H:i:s'),
            ]);
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete($id)
    {
        $fasilitas = $this->findFasilitasOrFail($id);
        $nama = $fasilitas->nama;
        $fasilitas->delete();

        \App\Models\LogAktivitas::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Hapus Fasilitas',
            'tipe' => 'delete',
            'detail' => "Menghapus fasilitas: {$nama}",
            'tanggal' => now()->format('Y-m-d'),
            'waktu' => now()->format('H:i:s'),
        ]);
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

        $fasilitas = Fasilitas::query()
            ->when(!$isAdminSistem, fn ($q) => $q->where('mosque_id', $user->mosque_id))
            ->when($isAdminSistem, fn ($q) => $q->with('mosque'))
            ->when($this->search, fn ($q) => $q->where('nama', 'like', "%{$this->search}%"))
            ->latest()
            ->get();

        return view('livewire.data-fasilitas', [
            'fasilitas' => $fasilitas,
            'isAdminSistem' => $isAdminSistem,
            // Daftar masjid hanya perlu di-query kalau memang mau ditampilkan (admin-sistem).
            'mosques' => $isAdminSistem ? Mosque::orderBy('name')->get() : [],
        ])->layout('layouts.main');
    }
}