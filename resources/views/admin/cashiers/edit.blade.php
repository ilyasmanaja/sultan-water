@extends('layouts.app')

@section('title', 'Ubah Akun Kasir - Sulthan Air Rebus')
@section('page-title', 'Ubah Akun Kasir')
@section('page-subtitle', 'Perbarui nama, username, kata sandi, atau status aktif kasir')

@section('header-actions')
    <a href="{{ route('admin.cashiers.index') }}"
        class="inline-flex min-h-11 items-center gap-2 px-4 py-2 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition focus:outline-2 focus:outline-blue-600">
        <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <div class="max-w-xl mx-auto">
        @if ($errors->any())
            <div role="alert"
                class="mb-4 rounded-2xl border border-rose-200 border-l-4 border-l-rose-600 bg-white px-4 py-3 text-xs font-semibold text-slate-900">
                Periksa {{ $errors->count() }} kolom yang ditandai di bawah.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.cashiers.update', $cashier->id) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 sm:p-6 space-y-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700">Nama kasir</label>
                    <input id="name" name="name" type="text" required maxlength="100"
                        value="{{ old('name', $cashier->name) }}"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="username" class="block text-xs font-bold text-slate-700">Username login</label>
                    <input id="username" name="username" type="text" required maxlength="100" autocomplete="off"
                        value="{{ old('username', $cashier->username) }}"
                        aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">
                    <p class="mt-1 text-xs text-slate-500">Hanya huruf, angka, tanda hubung (-), dan garis bawah (_).</p>
                    @error('username')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700">Kata sandi baru</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">
                    <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti kata sandi.</p>
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8"
                        autocomplete="new-password"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $cashier->is_active ? '1' : '0') === '1')
                            class="size-5 rounded border-slate-300 text-blue-600 focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
                        Akun aktif
                    </label>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.cashiers.index') }}"
                    class="min-h-11 w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-xs font-bold text-slate-800 hover:bg-slate-50 transition focus:outline-2 focus:outline-blue-600">
                    Batal
                </a>
                <button type="submit"
                    class="min-h-11 w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-blue-600 hover:bg-blue-700 px-5 text-xs font-bold text-white transition cursor-pointer focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
