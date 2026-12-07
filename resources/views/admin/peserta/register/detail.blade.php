@extends('layouts.admin_register')

@section('title', "Tambah Peserta")

@php
    $categories = ["Peserta Umum", "Undangan", "Panitia", "Guest List"];
@endphp
    
@section('content')
<form action="{{ route('admin.peserta.register', ['step' => "detail"]) }}" class="flex flex-col gap-6" method="POST">
    @csrf
    <input type="hidden" name="p" id="payload" value="{{ $request->p }}">
    <input type="hidden" name="ticket_id" id="ticket_id">
    <input type="hidden" name="workshops" id="workshops">
    <input type="hidden" name="category" id="category">

    <div class="flex flex-col gap-6 p-8">
        <div class="flex items-center justify-center gap-4">
            @foreach ($categories as $category)
                <div class="category-item cursor-pointer p-2 px-5 rounded-full text-xs border" data-category="{{ $category }}" onclick="ChooseCategory(this)">
                    {{ $category }}
                </div>
            @endforeach
        </div>
        <div>
            <div class="group border focus-within:border-primary rounded-lg p-1 relative">
                <label class="text-slate-500 group-focus-within:text-primary text-xs absolute top-2 left-2">Nama</label>
                <input type="text" name="name" id="name" class="w-full h-12 px-1 mt-3 outline-none bg-transparent text-sm text-slate-700" value="{{ $payload['name'] ?? '' }}" required />
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Nama lengkap tanpa gelar
            </div>
        </div>

        <div>
            <div class="group border focus-within:border-primary rounded-lg p-1 relative">
                <label class="text-slate-500 group-focus-within:text-primary text-xs absolute top-2 left-2">Nomor Induk Kependudukan</label>
                <input type="text" name="nik" id="nik" class="w-full h-12 px-1 mt-3 outline-none bg-transparent text-sm text-slate-700" value="{{ $payload['nik'] ?? '' }}" required />
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                NIK diperlukan sebagai syarat untuk SKP KEMENKES. Pastikan NIK sesuai dengan data di SATU SEHAT.
            </div>
        </div>

        <div>
            <div class="group border focus-within:border-primary rounded-lg p-1 relative">
                <label class="text-slate-500 group-focus-within:text-primary text-xs absolute top-2 left-2">Email</label>
                <input type="email" name="email" id="email" class="w-full h-12 px-1 mt-3 outline-none bg-transparent text-sm text-slate-700" value="{{ $payload['email'] ?? '' }}" required />
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Pastikan email sesuai di Plataran Sehat
            </div>
        </div>

        <div>
            <div class="group border focus-within:border-primary rounded-lg p-1 relative">
                <label class="text-slate-500 group-focus-within:text-primary text-xs absolute top-2 left-2">No. Whatsapp</label>
                <div class="flex items-center mt-4">
                    <div class="text-sm text-slate-600">+62</div>
                    <input type="text" name="whatsapp" id="whatsapp" class="w-full h-12 outline-none bg-transparent text-sm text-slate-700" value="{{ $payload['whatsapp'] ?? '' }}" placeholder="8XXXXXXXXXX" required />
                </div>
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Pastikan nomor terdaftar di aplikasi WhatsApp. Untuk pengiriman pemberitahuan.
            </div>
        </div>

        <div>
            <div class="group border focus-within:border-primary rounded-lg p-1 relative">
                <label class="text-slate-500 group-focus-within:text-primary text-xs absolute top-2 left-2">Asal Rumah Sakit / Instansi</label>
                <input type="text" name="instansi" id="instansi" class="w-full h-12 px-1 mt-3 outline-none bg-transparent text-sm text-slate-700" value="{{ $payload['email'] ?? '' }}" required />
            </div>
            <div class="text-[11px] text-slate-400 mt-2 hidden">
                Pastikan email sesuai di Plataran Sehat
            </div>
        </div>
    </div>

    <div class="border-t flex items-center p-4 px-8">
        <div class="w-3/12">
            {{--  --}}
        </div>
        <div class="flex items-center justify-center gap-3 grow">
            <div class="h-[12px] aspect-square rounded-full border border-primary"></div>
            <div class="h-[12px] aspect-square rounded-full border border-slate-300"></div>
            <div class="h-[12px] aspect-square rounded-full border border-slate-300"></div>
        </div>
        <div class="w-3/12 flex items-center justify-end gap-4">
            <button class="bg-primary text-white text-sm font-medium rounded-lg p-2 px-4">
                Berikutnya
            </button>
        </div>
    </div>
</form>
@endsection

@section('javascript')
<script>
    const ChooseCategory = (btn) => {
        selectAll(".category-item").forEach(item => {
            item.classList.remove('border-primary', 'text-primary');
        });
        btn.classList.add('border-primary', 'text-primary');

        let cat = btn.dataset.category;
        select("#category").value = cat;
        
    }

    selectAll(".category-item")[0].click();
</script>
@endsection