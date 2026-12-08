@extends('layouts.admin_register')

@section('title', "Tambah Peserta")
    
@section('content')
<form action="{{ route('admin.peserta.register', ['step' => "detail"]) }}" class="flex flex-col gap-6" method="POST">
    <div class="p-8 flex flex-col items-center text-center gap-4">
        <div class="w-24 h-24 flex items-center justify-center text-4xl bg-green-600 rounded-full text-white">
            <ion-icon name="checkmark-outline"></ion-icon>
        </div>
        <h2 class="text-3xl text-slate-700 font-medium mt-8">Pendaftaran Berhasil.</h2>
        
        <div class="flex flex-col items-start gap-3 mt-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.peserta') }}" class="p-3 px-5 rounded-lg border border-primary bg-primary transition-colors text-white text-sm flex items-center gap-3">
                    <ion-icon name="arrow-back-outline" class="text-2xl"></ion-icon>
                    Kembali ke Dashboard
                </a>
                <a href="{{ route('admin.peserta.register') }}" class="p-3 px-5 rounded-lg border border-primary hover:bg-primary transition-colors text-primary hover:text-white text-sm flex items-center gap-3">
                    <ion-icon name="add-outline" class="text-2xl"></ion-icon>
                    Tambah Peserta Lainnya
                </a>
            </div>
        </div>
    </div>
</form>
@endsection