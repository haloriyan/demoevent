@extends('layouts.admin_register')

@section('title', "Tambah Peserta")

@php
    use Carbon\Carbon;
    $ticketName = $payload['ticket']['name'];
@endphp
    
@section('content')
<form action="{{ route('admin.peserta.register', ['step' => "konfirmasi"]) }}" class="flex flex-col gap-6" method="POST">
    @csrf
    <input type="hidden" name="p" value="{{ $request->p }}">

    <div class="flex flex-col gap-6 p-8">
        <div>
            <div class="text-xs text-slate-500 mb-2">Peserta</div>
            <div class="flex items-center gap-4 bg-slate-200 rounded-lg">
                <input type="text" class="w-full h-14 rounded-lg bg-slate-200 text-slate-700 text-sm px-4" value="{{ $payload['name'] }}" readonly>
                <div class="bg-primary text-xs text-white font-medium p-2 px-3 rounded-full me-4">
                    {{ $payload['category'] }}
                </div>
            </div>
        </div>
        <div>
            <div class="text-xs text-slate-500 mb-2">Nomor Induk Kependudukan</div>
            <input type="text" class="w-full h-14 rounded-lg bg-slate-200 text-slate-700 text-sm px-4" value="{{ $payload['nik'] }}" readonly>
        </div>
        <div>
            <div class="text-xs text-slate-500 mb-2">Email</div>
            <input type="text" class="w-full h-14 rounded-lg bg-slate-200 text-slate-700 text-sm px-4" value="{{ $payload['email'] }}" readonly>
        </div>
        <div>
            <div class="text-xs text-slate-500 mb-2">No. WhatsApp</div>
            <input type="text" class="w-full h-14 rounded-lg bg-slate-200 text-slate-700 text-sm px-4" value="+62{{ $payload['whatsapp'] }}" readonly>
        </div>
        <div>
            <div class="text-xs text-slate-500 mb-2">Asal Rumah Sakit / Instansi</div>
            <input type="text" class="w-full h-14 rounded-lg bg-slate-200 text-slate-700 text-sm px-4" value="{{ $payload['instansi'] }}" readonly>
        </div>

        <div class="border border-primary rounded-lg p-4 mt-4 flex items-center gap-4">
            <div class="flex flex-col gap-2 basis-32 grow">
                <h3 class="text-slate-600 font-medium">{{ $payload['ticket']['name'] }}</h3>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <ion-icon name="calendar-outline" class="text-lg"></ion-icon>
                    @if (preg_match('/\d/', $ticketName) && strpos($ticketName, 'WS') >= 0)
                        8 - 10 Oktober 2026
                    @else
                        9 - 10 Oktober 2026
                    @endif
                </div>
                @if ($payload['workshops'])
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <ion-icon name="clipboard-outline" class="text-lg"></ion-icon>
                        @foreach ($payload['workshops'] as $ws)
                            <div class="p-1 px-3 rounded-full border-[0.5px] border-primary text-primary">
                                {{ $ws['title'] }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="flex flex-col gap-1">
                <div class="text-xs text-slate-500">Total Pembayaran :</div>
                <div class="text-lg text-primary font-medium">
                    {{ currency_encode($payload['ticket']['price']) }}
                </div>
            </div>
        </div>
    </div>

    <div class="border-t flex items-center p-4 px-8">
        <div class="w-4/12">
            <button class="bg-slate-200 text-slate-800 text-sm font-medium rounded-lg p-3 px-4">
                Ada yang Salah. Ulangi dari Awal
            </button>
        </div>
        <div class="flex items-center justify-center gap-3 grow">
            <div class="h-[12px] aspect-square rounded-full border border-slate-300"></div>
            <div class="h-[12px] aspect-square rounded-full border border-slate-300"></div>
            <div class="h-[12px] aspect-square rounded-full border border-primary"></div>
        </div>
        <div class="w-4/12 flex items-center justify-end gap-4">
            <button class="bg-primary text-white text-sm font-medium rounded-lg p-3 px-4">
                Benar. Konfirmasi Pendaftaran
            </button>
        </div>
    </div>
</form>
@endsection