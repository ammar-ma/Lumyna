<div x-data="{ modal: @entangle('showModal') }">

    {{-- ── Flash ──────────────────────────────────────────────────────────────────── --}}
    @if (session()->has('success'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 3500)"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3"
        >
            <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-medium text-emerald-700">{{ session('success') }}</p>
        </div>
    @endif

    {{-- ── Header ──────────────────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Data Masjid</h2>
            <p class="text-slate-500">Kelola data masjid dan mushola</p>
        </div>
        <button
            wire:click="create"
            class="bg-gradient-to-r from-primary-600 to-primary-700 text-white px-5 py-2.5 rounded-xl shadow-lg shadow-primary-500/25 font-medium text-sm hover:shadow-primary-500/40 transition-shadow flex items-center gap-2 self-start"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Masjid
        </button>
    </div>

    {{-- ── Card ───────────────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200">

        {{-- Toolbar --}}
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                wire:model.live.debounce.350ms="search"
                placeholder="Cari nama, wilayah, atau PIC…"
                class="w-full sm:w-72 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm"
            />
            <select
                wire:model.live="filterStatus"
                class="w-full sm:w-44 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm text-slate-600"
            >
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>

        {{-- ══ MOBILE CARDS ══════════════════════════════════════════════════════════ --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($mosques as $mosque)
                <div class="p-4 hover:bg-slate-50 transition-colors">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-3 min-w-0">
                            {{-- Icon --}}
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-100 to-primary-50 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-4h16l1 4M3 9h18M3 9v11h18V9M9 20v-5h6v5"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-slate-800 truncate">{{ $mosque->name }}</h3>
                                <p class="text-xs text-slate-500 truncate">{{ $mosque->region }}{{ $mosque->pic_name ? ' · ' . $mosque->pic_name : '' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 ml-2">
                            <button wire:click="edit({{ $mosque->id }})" class="p-2 rounded-xl bg-primary-50 text-primary-600 hover:bg-primary-100 hover:scale-110 transition-all duration-150" title="Edit">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button
                                wire:click="confirmDelete({{ $mosque->id }})"
                                class="p-2 rounded-xl bg-red-50 text-red-500 hover:bg-red-100 hover:scale-110 transition-all duration-150"
                                title="Hapus"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <span class="text-slate-400 text-xs">Telepon</span>
                            <p class="font-medium text-slate-700">{{ $mosque->phone ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-xs">Status</span>
                            <div class="mt-0.5">
                                <button
                                    wire:click="toggleActive({{ $mosque->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors {{ $mosque->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}"
                                >
                                    @if ($mosque->is_active)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Aktif
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                                        Nonaktif
                                    @endif
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-4h16l1 4M3 9h18M3 9v11h18V9M9 20v-5h6v5"/></svg>
                    </div>
                    <p class="text-slate-500 text-sm">Tidak ada data masjid</p>
                </div>
            @endforelse
        </div>

        {{-- ══ DESKTOP TABLE ═════════════════════════════════════════════════════════ --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-primary-50 to-primary-50/50">
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9l1-4h16l1 4M3 9h18M3 9v11h18V9M9 20v-5h6v5"/></svg>
                                Nama Masjid
                            </span>
                        </th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Wilayah
                            </span>
                        </th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                PIC
                            </span>
                        </th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                Kontak
                            </span>
                        </th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Status
                            </span>
                        </th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold text-primary-700 uppercase tracking-wider">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                                Aksi
                            </span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($mosques as $mosque)
                        <tr class="hover:bg-slate-50 transition-colors group">

                            {{-- Nama --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-primary-100 to-primary-50 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-4h16l1 4M3 9h18M3 9v11h18V9M9 20v-5h6v5"/></svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $mosque->name }}</p>
                                        @if ($mosque->email)
                                            <p class="text-xs text-slate-400 truncate max-w-[180px]">{{ $mosque->email }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Wilayah --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $mosque->region }}
                                </span>
                            </td>

                            {{-- PIC --}}
                            <td class="px-5 py-4 text-sm text-slate-600">
                                {{ $mosque->pic_name ?: '—' }}
                            </td>

                            {{-- Kontak --}}
                            <td class="px-5 py-4 text-sm text-slate-600">
                                {{ $mosque->phone ?: '—' }}
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                <button
                                    wire:click="toggleActive({{ $mosque->id }})"
                                    title="{{ $mosque->is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan' }}"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors
                                        {{ $mosque->is_active
                                            ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'
                                            : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}"
                                >
                                    @if ($mosque->is_active)
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Aktif
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Nonaktif
                                    @endif
                                </button>
                            </td>

                            {{-- Aksi --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        wire:click="edit({{ $mosque->id }})"
                                        class="p-2 rounded-xl bg-primary-50 text-primary-600 hover:bg-primary-100 hover:scale-110 active:scale-95 transition-all duration-150 shadow-sm"
                                        title="Edit"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button
                                        wire:click="confirmDelete({{ $mosque->id }})"
                                        class="p-2 rounded-xl bg-red-50 text-red-500 hover:bg-red-100 hover:scale-110 active:scale-95 transition-all duration-150 shadow-sm"
                                        title="Hapus"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-4h16l1 4M3 9h18M3 9v11h18V9M9 20v-5h6v5"/></svg>
                                </div>
                                <p class="text-slate-500 font-medium">Tidak ada data masjid</p>
                                @if ($search || $filterStatus !== '')
                                    <button wire:click="$set('search', ''); $set('filterStatus', '')" class="mt-2 text-sm text-primary-600 hover:underline">
                                        Hapus filter
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($mosques->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $mosques->links() }}
            </div>
        @endif
    </div>


    {{-- ══ DELETE MODAL ══════════════════════════════════════════════════════════════ --}}
    @if ($showDeleteModal)
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 px-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm">
            <div class="p-6 text-center">
                <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-red-100 flex items-center justify-center">
                    <svg class="w-7 h-7 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-800 mb-1">Hapus Data Masjid</h3>
                <p class="text-sm text-slate-500 mb-6">Tindakan ini tidak dapat dibatalkan. Data akan dihapus secara permanen.</p>
                <div class="flex gap-3">
                    <button
                        wire:click="cancelDelete"
                        class="flex-1 px-4 py-2.5 text-sm font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        wire:click="executeDelete"
                        class="flex-1 px-4 py-2.5 text-sm font-medium text-white bg-red-600 rounded-xl hover:bg-red-700 transition-colors"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif


    {{-- ══ FORM MODAL ════════════════════════════════════════════════════════════════ --}}
    <div
        x-show="modal"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 px-4"
        x-cloak
    >
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">

            {{-- Modal Header --}}
            <div class="p-5 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white z-10">
                <h3 class="text-lg font-semibold text-slate-800">
                    {{ $editId ? 'Edit Masjid' : 'Tambah Masjid' }}
                </h3>
                <button
                    @click="modal = false; $wire.resetForm()"
                    class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Modal Form --}}
            <form wire:submit="save" class="p-5 space-y-4">

                {{-- Nama Masjid --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Nama Masjid <span class="text-red-400">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="cth. Masjid Al-Ikhlas"
                        class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                    />
                    @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Alamat --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">
                        Alamat <span class="text-red-400">*</span>
                    </label>
                    <textarea
                        wire:model="address"
                        rows="3"
                        placeholder="Jl. ..."
                        class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm resize-none {{ $errors->has('address') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                    ></textarea>
                    @error('address') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                {{-- Wilayah + Telepon --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">
                            Wilayah <span class="text-red-400">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="region"
                            placeholder="cth. Jakarta Selatan"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('region') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                        />
                        @error('region') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Telepon</label>
                        <input
                            type="text"
                            wire:model="phone"
                            placeholder="021-1234567"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm"
                        />
                    </div>
                </div>

                {{-- Email + PIC --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                        <input
                            type="email"
                            wire:model="email"
                            placeholder="info@masjid.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                        />
                        @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama PIC</label>
                        <input
                            type="text"
                            wire:model="picName"
                            placeholder="Nama penanggung jawab"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm"
                        />
                    </div>
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status</label>
                    <select
                        wire:model.number="isActive"
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm"
                    >
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                {{-- ══ PENGGUNA YANG SUDAH TERHUBUNG (khusus mode edit) ══════════════ --}}
                @if ($editId && count($existingUsers) > 0)
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                        <span class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4a4 4 0 10-8 0 4 4 0 008 0zm6 4a4 4 0 10-8 0 4 4 0 008 0z"/>
                            </svg>
                            Pengguna Terhubung ({{ count($existingUsers) }})
                        </span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($existingUsers as $u)
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800 truncate">{{ $u['name'] }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $u['email'] }}</p>
                                <span class="inline-flex mt-1 items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600">
                                    {{ $u['role'] === 'admin-masjid' ? 'Admin Masjid' : 'Petugas Kebersihan' }}
                                </span>
                            </div>
                            <button
                                type="button"
                                wire:click="toggleUserStatus({{ $u['id'] }})"
                                class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition-colors {{ $u['status'] === 'aktif' ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}"
                            >
                                {{ $u['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- ══ BUAT AKUN PENGGUNA SEKALIGUS ═══════════════════════════════════ --}}
                <div class="rounded-xl border border-slate-200 overflow-hidden" x-data="{ addUser: @entangle('createUserAccount') }">
                    <label class="flex items-center justify-between gap-3 px-4 py-3 bg-slate-50 cursor-pointer select-none">
                        <span class="flex items-center gap-2 text-sm font-medium text-slate-700">
                            <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            {{ $editId && count($existingUsers) > 0 ? 'Tambah pengguna baru' : 'Buat akun pengguna sekaligus' }}
                        </span>
                        <input type="checkbox" x-model="addUser" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500/50">
                    </label>

                    <div x-show="addUser" x-cloak class="p-4 space-y-4 border-t border-slate-200">
                        <p class="text-xs text-slate-500">
                            {{ $editId ? 'Akun baru ini akan ditambahkan sebagai staf untuk masjid ini.' : 'Akun ini otomatis tertaut ke masjid yang baru dibuat.' }}
                        </p>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Nama Pengguna <span class="text-red-400">*</span>
                            </label>
                            <input
                                type="text"
                                wire:model="userName"
                                placeholder="Nama lengkap"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('userName') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                            />
                            @error('userName') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Email Login <span class="text-red-400">*</span>
                            </label>
                            <input
                                type="email"
                                wire:model="userEmail"
                                placeholder="user@contoh.com"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('userEmail') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                            />
                            @error('userEmail') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Peran <span class="text-red-400">*</span>
                            </label>
                            <select
                                wire:model="userRole"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm"
                            >
                                <option value="admin-masjid">Admin Masjid</option>
                                <option value="petugas-kebersihan">Petugas Kebersihan</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Password <span class="text-red-400">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="userPassword"
                                    placeholder="Minimal 8 karakter"
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('userPassword') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                                />
                                @error('userPassword') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Konfirmasi Password <span class="text-red-400">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="userPasswordConfirm"
                                    placeholder="Ulangi password"
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border rounded-xl focus:ring-2 focus:ring-primary-500/50 focus:border-primary-500 text-sm {{ $errors->has('userPasswordConfirm') ? 'border-red-400 bg-red-50' : 'border-slate-200' }}"
                                />
                                @error('userPasswordConfirm') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="modal = false; $wire.resetForm()"
                        class="px-4 py-2.5 text-sm font-medium text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-primary-600 to-primary-700 rounded-xl shadow-lg shadow-primary-500/25 hover:shadow-primary-500/40 transition-shadow"
                    >
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>