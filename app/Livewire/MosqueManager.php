<?php

namespace App\Livewire;

use App\Models\LogAktivitas;
use App\Models\Mosque;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;

class MosqueManager extends Component
{
    use WithPagination;

    // ─── Search & Filter ──────────────────────────────────────────────
    public string $search       = '';
    public string $filterStatus = '';

    // ─── Modal State ──────────────────────────────────────────────────
    public bool $showModal       = false;
    public bool $showDeleteModal = false;
    public ?int $editId          = null;
    public ?int $deleteId        = null;

    // ─── Form Fields (Masjid) ───────────────────────────────────────────
    public string $name     = '';
    public string $address  = '';
    public string $region   = '';
    public string $phone    = '';
    public string $email    = '';
    public string $picName  = '';
    public bool   $isActive = true;

    // ─── Form Fields (Buat User Sekaligus) ─────────────────────────────
    public bool   $createUserAccount   = false;
    public string $userName            = '';
    public string $userEmail           = '';
    public string $userPassword        = '';
    public string $userPasswordConfirm = '';
    public string $userRole            = 'admin-masjid'; // admin-masjid | petugas-kebersihan

    // ─── Pengguna yang sudah terhubung ke masjid ini (ditampilkan saat edit) ──
    public $existingUsers = [];

    // ─── Query String ─────────────────────────────────────────────────
    protected $queryString = [
        'search'       => ['except' => ''],
        'filterStatus' => ['except' => ''],
    ];

    // ─── Validation ───────────────────────────────────────────────────
    protected function rules(): array
    {
        $uniqueEmail = $this->editId
            ? "nullable|email|max:255|unique:mosques,email,{$this->editId}"
            : 'nullable|email|max:255|unique:mosques,email';

        $rules = [
            'name'     => 'required|string|max:255',
            'address'  => 'required|string|max:500',
            'region'   => 'required|string|max:255',
            'phone'    => 'nullable|string|max:20',
            'email'    => $uniqueEmail,
            'picName'  => 'nullable|string|max:255',
            'isActive' => 'boolean',
        ];

        // Field akun user hanya divalidasi kalau checkbox "buat akun sekaligus" dicentang.
        if ($this->createUserAccount) {
            $rules['userName']            = 'required|string|max:255';
            $rules['userEmail']           = 'required|email|max:255|unique:users,email';
            $rules['userPassword']        = 'required|string|min:8|same:userPasswordConfirm';
            $rules['userPasswordConfirm'] = 'required|string|min:8';
            $rules['userRole']            = 'required|in:admin-masjid,petugas-kebersihan';
        }

        return $rules;
    }

    protected $validationAttributes = [
        'name'                => 'Nama Masjid',
        'address'             => 'Alamat',
        'region'              => 'Wilayah',
        'phone'               => 'Telepon',
        'email'               => 'Email',
        'picName'             => 'Nama PIC',
        'isActive'            => 'Status',
        'userName'            => 'Nama Pengguna',
        'userEmail'           => 'Email Pengguna',
        'userPassword'        => 'Password',
        'userPasswordConfirm' => 'Konfirmasi Password',
        'userRole'            => 'Peran Pengguna',
    ];

    // ─── Lifecycle Hooks ──────────────────────────────────────────────
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    // ─── CRUD ─────────────────────────────────────────────────────────
    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $mosque = Mosque::findOrFail($id);

        $this->editId   = $mosque->id;
        $this->name     = $mosque->name;
        $this->address  = $mosque->address;
        $this->region   = $mosque->region;
        $this->phone    = $mosque->phone    ?? '';
        $this->email    = $mosque->email    ?? '';
        $this->picName  = $mosque->pic_name ?? '';
        $this->isActive = $mosque->is_active;

        // Reset bagian "buat akun sekaligus" — edit mosque tidak mengubah user yang sudah ada;
        // checkbox ini dipakai kalau admin-sistem mau MENAMBAH staf baru untuk masjid ini.
        $this->createUserAccount   = false;
        $this->userName            = '';
        $this->userEmail           = '';
        $this->userPassword        = '';
        $this->userPasswordConfirm = '';
        $this->userRole            = 'admin-masjid';

        // Tampilkan pengguna yang SUDAH terhubung ke masjid ini, supaya admin-sistem
        // tahu siapa saja yang sudah punya akun sebelum menambah yang baru.
        $this->existingUsers = User::where('mosque_id', $mosque->id)
            ->orderBy('name')
            ->get()
            ->toArray();

        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $payload = [
            'name'      => $this->name,
            'address'   => $this->address,
            'region'    => $this->region,
            'phone'     => $this->phone   ?: null,
            'email'     => $this->email   ?: null,
            'pic_name'  => $this->picName ?: null,
            'is_active' => $this->isActive,
        ];

        if ($this->editId) {
            $mosque = Mosque::findOrFail($this->editId);
            $mosque->update($payload);

            LogAktivitas::create([
                'user_id'   => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Update Masjid',
                'tipe'      => 'update',
                'detail'    => "Memperbarui data masjid: {$this->name}",
                'tanggal'   => now()->format('Y-m-d'),
                'waktu'     => now()->format('H:i:s'),
            ]);
        } else {
            $mosque = Mosque::create($payload);

            LogAktivitas::create([
                'user_id'   => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Tambah Masjid',
                'tipe'      => 'create',
                'detail'    => "Menambahkan masjid: {$this->name} ({$this->region})",
                'tanggal'   => now()->format('Y-m-d'),
                'waktu'     => now()->format('H:i:s'),
            ]);
        }

        // Buat user sekaligus (kalau checkbox dicentang), langsung ditautkan ke masjid ini.
        if ($this->createUserAccount) {
            $user = User::create([
                'name'              => $this->userName,
                'email'             => $this->userEmail,
                'password'          => $this->userPassword, // otomatis di-hash lewat cast 'hashed' di model User
                'role'              => $this->userRole,
                'mosque_id'         => $mosque->id,
                'status'            => 'aktif',
                'tanggal_bergabung' => now()->format('Y-m-d'),
            ]);

            LogAktivitas::create([
                'user_id'   => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Tambah Pengguna',
                'tipe'      => 'create',
                'detail'    => "Membuat akun {$user->role} ({$user->name}) untuk masjid: {$mosque->name}",
                'tanggal'   => now()->format('Y-m-d'),
                'waktu'     => now()->format('H:i:s'),
            ]);
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId      = $id;
        $this->showDeleteModal = true;
    }

    public function cancelDelete(): void
    {
        $this->deleteId      = null;
        $this->showDeleteModal = false;
    }

    public function executeDelete(): void
    {
        if ($this->deleteId) {
            $mosque = Mosque::findOrFail($this->deleteId);
            $nama   = $mosque->name;
            $mosque->delete();

            LogAktivitas::create([
                'user_id'   => auth()->id(),
                'user_name' => auth()->user()->name,
                'aktivitas' => 'Hapus Masjid',
                'tipe'      => 'delete',
                'detail'    => "Menghapus masjid: {$nama}",
                'tanggal'   => now()->format('Y-m-d'),
                'waktu'     => now()->format('H:i:s'),
            ]);
        }

        $this->showDeleteModal = false;
        $this->deleteId        = null;
    }

    public function toggleActive(int $id): void
    {
        $mosque    = Mosque::findOrFail($id);
        $newStatus = $mosque->is_active ? false : true;
        $mosque->update(['is_active' => $newStatus]);

        LogAktivitas::create([
            'user_id'   => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Toggle Status Masjid',
            'tipe'      => 'status',
            'detail'    => "Mengubah status {$mosque->name} menjadi " . ($newStatus ? 'Aktif' : 'Nonaktif'),
            'tanggal'   => now()->format('Y-m-d'),
            'waktu'     => now()->format('H:i:s'),
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────
    public function resetForm(): void
    {
        $this->editId   = null;
        $this->name     = '';
        $this->address  = '';
        $this->region   = '';
        $this->phone    = '';
        $this->email    = '';
        $this->picName  = '';
        $this->isActive = true;

        $this->createUserAccount   = false;
        $this->userName            = '';
        $this->userEmail           = '';
        $this->userPassword        = '';
        $this->userPasswordConfirm = '';
        $this->userRole            = 'admin-masjid';
        $this->existingUsers       = [];

        $this->resetErrorBag();
    }

    /**
     * Aktifkan/nonaktifkan akun user yang terhubung ke masjid ini, langsung dari modal edit.
     */
    public function toggleUserStatus(int $userId): void
    {
        $user = User::where('mosque_id', $this->editId)->findOrFail($userId);
        $newStatus = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->update(['status' => $newStatus]);

        LogAktivitas::create([
            'user_id'   => auth()->id(),
            'user_name' => auth()->user()->name,
            'aktivitas' => 'Toggle Status Pengguna',
            'tipe'      => 'status',
            'detail'    => "Mengubah status akun {$user->name} menjadi {$newStatus}",
            'tanggal'   => now()->format('Y-m-d'),
            'waktu'     => now()->format('H:i:s'),
        ]);

        // Refresh daftar supaya badge status di modal ikut ter-update.
        $this->existingUsers = User::where('mosque_id', $this->editId)
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    // ─── Render ───────────────────────────────────────────────────────
    public function render()
    {
        $mosques = Mosque::query()
            ->when($this->search, function ($q) {
                $q->where(function ($q) {
                    $q->where('name',      'like', "%{$this->search}%")
                      ->orWhere('address', 'like', "%{$this->search}%")
                      ->orWhere('region',  'like', "%{$this->search}%")
                      ->orWhere('pic_name','like', "%{$this->search}%")
                      ->orWhere('email',   'like', "%{$this->search}%");
                });
            })
            ->when($this->filterStatus !== '', function ($q) {
                $q->where('is_active', $this->filterStatus === '1');
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.mosque-manager', compact('mosques'))
            ->layout('layouts.main');
    }
}