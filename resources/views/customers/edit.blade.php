@extends('layouts.app')

@section('title', 'Ubah Data Pelanggan - Sulthan Air Rebus')
@section('page-title', 'Ubah Data Pelanggan')
@section('page-subtitle', 'Perbarui nama, nomor WhatsApp, atau alamat pengantaran pelanggan')

@section('header-actions')
    <a href="{{ route('customers.show', $customer->id) }}"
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

        <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 sm:p-6 space-y-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700">Nama pelanggan</label>
                    <input id="name" name="name" type="text" required maxlength="255"
                        value="{{ old('name', $customer->name) }}"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="whatsapp_number" class="block text-xs font-bold text-slate-700">Nomor WhatsApp</label>
                    <input id="whatsapp_number" name="whatsapp_number" type="text" required maxlength="20"
                        value="{{ old('whatsapp_number', $customer->whatsapp_number) }}"
                        placeholder="Contoh: 081234567890 atau 6281234567890"
                        aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}"
                        class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">
                    <p class="mt-1 text-xs text-slate-500">Awalan 08 otomatis diseragamkan menjadi 628 saat disimpan.</p>
                    @error('whatsapp_number')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="address" class="block text-xs font-bold text-slate-700">Alamat pengantaran</label>
                    <textarea id="address" name="address" rows="3" maxlength="500"
                        placeholder="Alamat lengkap pelanggan (opsional)"
                        aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white p-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-2 focus:outline-blue-600 aria-[invalid=true]:border-rose-600">{{ old('address', $customer->address) }}</textarea>
                    @error('address')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('customers.show', $customer->id) }}"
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
