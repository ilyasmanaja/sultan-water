@extends('layouts.app')

@section('title', 'Manajemen Akun Kasir - Sulthan Air Rebus')
@section('page-title', 'Akun Kasir')
@section('page-subtitle', 'Kelola akun karyawan kasir, ubah kata sandi, dan atur status aktif')

@section('page-badge')
    <span
        class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
        Khusus Pemilik
    </span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.cashiers.create') }}"
        class="inline-flex min-h-11 items-center gap-2 px-4 py-2 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
        <span>Tambah Kasir</span>
    </a>
@endsection

@section('body-attributes')
    x-data="{ confirmModal: null }"
    @keydown.escape.window="confirmModal = null"
@endsection

@section('content')
    <div class="max-w-5xl mx-auto space-y-5">

        @if (session('status'))
            <div role="status" x-data="{ show: true }" x-show="show"
                class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </div>
                    <p class="font-bold text-emerald-950">{{ session('status') }}</p>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                    class="min-w-11 min-h-11 flex items-center justify-center text-emerald-700 hover:text-emerald-950 cursor-pointer rounded-xl focus:outline-2 focus:outline-emerald-700">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
        @endif

        @if ($cashiers->isEmpty())
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 text-center">
                <div
                    class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-solid fa-user-gear text-lg" aria-hidden="true"></i>
                </div>
                <h2 class="text-base font-black text-slate-900">Belum ada akun kasir</h2>
                <p class="mt-1 text-xs text-slate-600">Tambahkan akun kasir agar karyawan bisa masuk ke POS dan antrean kurir.</p>
                <div class="mt-4">
                    <a href="{{ route('admin.cashiers.create') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Tambah Kasir</span>
                    </a>
                </div>
            </div>
        @else
            {{-- Tampilan Kartu Mobile (< lg) --}}
            <div class="space-y-3 lg:hidden">
                @foreach ($cashiers as $cashier)
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate text-sm font-black text-slate-900">{{ $cashier->name }}</h2>
                                <p class="truncate text-xs font-medium text-slate-600 mt-0.5">{{ '@' . $cashier->username }}</p>
                            </div>
                            @if ($cashier->is_active)
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold whitespace-nowrap text-emerald-900">
                                    <span class="size-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                    Aktif
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-[11px] font-bold whitespace-nowrap text-slate-700">
                                    <span class="size-1.5 rounded-full bg-slate-500" aria-hidden="true"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('admin.cashiers.edit', $cashier->id) }}"
                                class="flex-1 min-h-11 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 hover:bg-slate-50 transition focus:outline-2 focus:outline-blue-600">
                                Ubah
                            </a>

                            <form id="toggle-mobile-{{ $cashier->id }}" method="POST"
                                action="{{ route('admin.cashiers.toggle-status', $cashier->id) }}" class="hidden">
                                @csrf
                                @method('PATCH')
                            </form>

                            <button type="button"
                                @click.stop="confirmModal = {{ \Illuminate\Support\Js::from([
                                    'formId' => 'toggle-mobile-' . $cashier->id,
                                    'title' => ($cashier->is_active ? 'Nonaktifkan ' : 'Aktifkan ') . $cashier->name . '?',
                                    'message' => $cashier->is_active
                                        ? 'Kasir tidak akan bisa masuk ke sistem dan sesi aktifnya akan dihentikan.'
                                        : 'Kasir dapat masuk kembali menggunakan username dan kata sandinya.',
                                    'confirmLabel' => $cashier->is_active ? 'Nonaktifkan' : 'Aktifkan',
                                    'danger' => $cashier->is_active,
                                ]) }}"
                                class="flex-1 min-h-11 inline-flex items-center justify-center rounded-xl border px-3 text-xs font-bold transition cursor-pointer focus:outline-2 {{ $cashier->is_active ? 'border-rose-300 bg-white text-rose-700 hover:bg-rose-50 focus:outline-rose-600' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50 focus:outline-blue-600' }}">
                                {{ $cashier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Tampilan Tabel Desktop (lg+) --}}
            <div class="hidden lg:block bg-white rounded-3xl border border-slate-200/80 overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-black text-slate-900">Daftar Akun Kasir</h2>
                        <p class="text-xs text-slate-500 font-medium">Karyawan yang memiliki akses ke POS transaksi dan antrean kurir</p>
                    </div>
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl">
                        {{ $cashiers->total() }} Akun
                    </span>
                </div>

                <div class="overflow-x-auto touch-scroll">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-black uppercase tracking-wider text-slate-500">
                                <th scope="col" class="py-3 px-4">Nama</th>
                                <th scope="col" class="py-3 px-4">Username</th>
                                <th scope="col" class="py-3 px-4">Status</th>
                                <th scope="col" class="py-3 px-4">Dibuat</th>
                                <th scope="col" class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach ($cashiers as $cashier)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-4 font-bold text-slate-900 text-sm">{{ $cashier->name }}</td>
                                    <td class="py-3.5 px-4 font-medium text-slate-700">{{ $cashier->username }}</td>
                                    <td class="py-3.5 px-4">
                                        @if ($cashier->is_active)
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold whitespace-nowrap text-emerald-900">
                                                <span class="size-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-[11px] font-bold whitespace-nowrap text-slate-700">
                                                <span class="size-1.5 rounded-full bg-slate-500" aria-hidden="true"></span>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-xs tabular-nums text-slate-600">
                                        {{ $cashier->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                    </td>
                                    <td class="py-3.5 px-5">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('admin.cashiers.edit', $cashier->id) }}"
                                                class="min-h-11 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-bold text-slate-800 hover:bg-slate-50 transition focus:outline-2 focus:outline-blue-600">
                                                Ubah
                                            </a>

                                            <form id="toggle-desktop-{{ $cashier->id }}" method="POST"
                                                action="{{ route('admin.cashiers.toggle-status', $cashier->id) }}"
                                                class="hidden">
                                                @csrf
                                                @method('PATCH')
                                            </form>

                                            <button type="button"
                                                @click.stop="confirmModal = {{ \Illuminate\Support\Js::from([
                                                    'formId' => 'toggle-desktop-' . $cashier->id,
                                                    'title' => ($cashier->is_active ? 'Nonaktifkan ' : 'Aktifkan ') . $cashier->name . '?',
                                                    'message' => $cashier->is_active
                                                        ? 'Kasir tidak akan bisa masuk ke sistem dan sesi aktifnya akan dihentikan.'
                                                        : 'Kasir dapat masuk kembali menggunakan username dan kata sandinya.',
                                                    'confirmLabel' => $cashier->is_active ? 'Nonaktifkan' : 'Aktifkan',
                                                    'danger' => $cashier->is_active,
                                                ]) }}"
                                                class="min-h-11 inline-flex items-center justify-center rounded-xl border px-3.5 text-xs font-bold transition cursor-pointer focus:outline-2 {{ $cashier->is_active ? 'border-rose-300 bg-white text-rose-700 hover:bg-rose-50 focus:outline-rose-600' : 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50 focus:outline-blue-600' }}">
                                                {{ $cashier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($cashiers->hasPages())
                <div class="mt-4">
                    {{ $cashiers->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

@section('modals')
    <template x-if="confirmModal">
        <div role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title"
            @click.self="confirmModal = null"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="w-full max-w-md rounded-3xl bg-white border border-slate-200 p-6 shadow-xl">
                <h2 id="confirm-modal-title" class="text-base font-black text-slate-900" x-text="confirmModal.title"></h2>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed" x-text="confirmModal.message"></p>

                <div class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" @click="confirmModal = null"
                        class="min-h-11 w-full sm:w-auto px-4 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 hover:bg-slate-50 transition cursor-pointer focus:outline-2 focus:outline-blue-600">
                        Batal
                    </button>
                    <button type="button"
                        @click="document.getElementById(confirmModal.formId).submit()"
                        :class="confirmModal.danger ? 'bg-rose-600 hover:bg-rose-700 focus:outline-rose-600' : 'bg-blue-600 hover:bg-blue-700 focus:outline-blue-600'"
                        class="min-h-11 w-full sm:w-auto px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer focus:outline-2 focus:outline-offset-2"
                        x-text="confirmModal.confirmLabel">
                    </button>
                </div>
            </div>
        </div>
    </template>
@endsection
