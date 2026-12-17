@extends('layouts.page')

@section('title', "Home")

@php
    use Carbon\Carbon;
    $logos = config('logos');
@endphp

@section('head')
<style>
    .CustomRadius {
        border-top-right-radius: 64px !important;
        border-bottom-left-radius: 64px !important;
    }
    @media (max-width: 480px) {
        .CustomRadius {
            border-radius: 12px !important;
        }
    }
</style>
@endsection
    
@section('content')
<div class="w-full h-[100vh] relative bg-[url(/images/frontpage.jpg)] mobile:bg-[url(/images/hero-mobile.jpg)] bg-cover bg-center">
    {{-- <div class="absolute top-0 left-0 right-0 bottom-0 flex items-center p-20 mobile:p-8 bg-gradient-to-b from-coklat-muda-transparent via-coklat-muda to-coklat-muda-gradient text-slate-800"> --}}
        <div class="absolute top-0 left-0 right-0 bottom-0 flex items-center p-20 mobile:p-8 text-white">
        <div class="flex flex-col gap-4 w-7/12 mobile:w-full">
            <h1 class="text-[12vh] mobile:text-[4vh] font-bold">{{ env('EVENT_NAME') }}</h1>
            <div class="text-[3vh] font-medium">
                {{ env('EVENT_LONG_NAME') }}
            </div>
            <div class="flex items-center gap-4 mt-14">
                @if (env('REGISTER') == 1)
                    <a href="{{ route('register') }}" class="p-3 px-6 rounded-full text-sm font-medium bg-secondary text-white">
                        Daftar Sekarang
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<section class="p-14 bg-white mobile:p-8 px-20 mobile:px-8 flex gap-8 mobile:gap-8">
    <div class="flex flex-col items-center gap-8 grow">
        <div class="text-xs text-slate-500 text-center">Diselenggarakan oleh</div>
        <div class="flex items-center">
            <img src="/images/penyelenggara.png" alt="Sponsor" class="h-36 mobile:h-auto mobile:w-full">
        </div>
    </div>
    {{-- <div class="flex flex-col gap-4 grow">
        <div class="text-xs text-slate-500">Berkolaborasi dengan</div>
        <div class="flex items-center">
            <img src="/images/kolaborator.png" alt="Sponsor" class="h-56 mobile:h-auto">
        </div>
    </div> --}}
</section>
<section class="p-14 bg-white mobile:p-8 px-20 mobile:px-8 flex gap-8 mobile:gap-8">
    <div class="flex flex-col items-center gap-8 grow">
        <div class="text-xs text-slate-500 text-center">Event Organizer</div>
        <div class="flex items-center">
            <img src="/images/logo-scd.png" alt="EO" class="h-36 mobile:h-auto mobile:w-full">
        </div>
    </div>
</section>

<section class="p-20 mobile:p-8 flex mobile:flex-col gap-10" id="about">
    <div class="w-5/12 mobile:w-full flex flex-col gap-4 items-center text-center">
        <img src="/images/dr_niko.png" alt="dr. Niko Azhari Hidayat" class="w-7/12 mobile:w-10/12 rounded-lg" style="border-top-right-radius: 80px;border-bottom-left-radius: 80px;">
        <h3 class="text-3xl text-slate-700 font-bold mt-4">Dr. dr. Niko Azhari Hidayat, Sp.BTKV., Subsp.VE(K)., FIATCVS</h3>
        <div class="text-slate-600">Ketua Panitia</div>
    </div>
    <div class="flex flex-col gap-4 basis-32 grow">
        <h3 class="text-2xl text-slate-800 font-bold flex items-center gap-4">
            <span class="text-[#145B9D] tracking-[4px]">FOREWORD</span>
            <div></div><div></div>
            <div class="flex grow h-[2px] bg-[#ED1C24]"></div>
        </h3>
        
        <div class="text-slate-600 mobile:text-sm leading-8 mt-4">
            At VICE 2027, we are a team supported by dedicated vascular health experts based in Indonesia with over 13 years of experience. Our passion lies in delivering creative, strategic & integrative vascular healthcare & services that prioritizing sociohumanity & education
        </div>

        <div class="h-8"></div>

        <div class="grid grid-cols-3 gap-10">
            <div class="flex flex-col gap-4">
                <div class="text-4xl text-primary font-bold">350+</div>
                <div class="text-sm text-slate-600">Joining VICE 2027</div>
            </div>
            <div class="flex flex-col gap-4">
                <div class="text-4xl text-primary font-bold">75</div>
                <div class="text-sm text-slate-600">Trusted by Stakeholders</div>
            </div>
        </div>
    </div>
</section>

<section id="spakers" class="bg-primary-dark p-20 mobile:p-8 flex flex-col gap-8">
    <div class="flex items-center gap-10 text-white">
        <h3 class="text-4xl font-bold"><span class="text-coklat-muda underline">PEMBICARA</span> - INSTRUKTUR - MODERATOR</h3>
    </div>

    <div class="grid grid-cols-4 mobile:grid-cols-2 gap-8 mobile:gap-4" id="speakersGrid">
        @foreach ($speakers as $speaker)
            <div class="bg-white p-10 mobile:p-4 rounded-xl flex flex-col gap-2 CustomRadius speaker-item">
                <img src="/storage/speaker_photos/{{ $speaker['photo'] }}" alt="{{ $speaker['name'] }}" class="w-full aspect-square object-cover rounded-xl CustomRadius">
                <h4 class="mt-4 text-xl text-slate-700 font-medium">{{ $speaker['name'] }}</h4>
                <div class="text-xs text-slate-600">
                    {{ $speaker['credential'] }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex items-center justify-center gap-4 mt-8">
        <button id="prevBtn" class="p-3 px-6 rounded-full text-sm font-medium bg-white text-primary disabled:opacity-50" disabled>
            <ion-icon name="arrow-back-outline"></ion-icon>
        </button>
        <div id="pageInfo" class="text-white text-sm">Page 1</div>
        <button id="nextBtn" class="p-3 px-6 rounded-full text-sm font-medium bg-white text-primary disabled:opacity-50">
            <ion-icon name="arrow-forward-outline"></ion-icon>
        </button>
    </div>
</section>

<section class="p-20 mobile:p-8 flex flex-col gap-10">
    <div class="flex flex-wrap justify-center items-center gap-10">
        @foreach ($logos['sponsors'] as $logo)
            <div class="basis-[9%] flex items-center justify-center ">
                <img src="/images/sponsor/{{ $logo }}" alt="{{ $logo }}" class="">
            </div>
        @endforeach
    </div>
    <div></div>
    <div class="flex flex-wrap justify-center items-center gap-10">
        @foreach ($logos['umkm'] as $logo)
            <div class="basis-[9%] flex items-center justify-center ">
                <img src="/images/umkm/{{ $logo }}" alt="{{ $logo }}" class="">
            </div>
        @endforeach
    </div>
    
</section>

<section id="schedules" class="p-20 mobile:p-8 flex flex-col gap-8 items-center">
    <h3 class="text-4xl font-bold"><span class="text-primary-soft underline">Programs</span></h3>
    <div class="grid grid-cols-3 mobile:grid-cols-1 gap-10 w-full">
        @foreach ($schedules as $schedule)
            <div class="rounded-lg border">
                <div class="p-4 bg-primary-soft rounded-t-lg text-white font-medium">
                    <div>{{ Carbon::parse($schedule->date)->isoFormat('dddd, DD MMMM YYYY') }}</div>
                    <div class="text-xs">{{ $schedule->description }}</div>
                </div>
                <div class="p-4 flex flex-col gap-8">
                    @foreach ($schedule->rundowns as $rundown)
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center gap-8">
                                <div class="flex flex-col gap-1 grow">
                                    <div class="text-sm text-slate-600">{{ $rundown->title }}</div>
                                    <div class="text-xs text-slate-500">
                                        @if ($rundown->end_time != null)
                                            {{ Carbon::parse($rundown->start_time)->format('H:i') }} -
                                            {{ Carbon::parse($rundown->end_time)->format('H:i') }}
                                        @else
                                            {{ Carbon::parse($rundown->start_time)->format('H:i') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="text-xs text-slate-500 hidden">
                                    @if ($rundown->end_time != null)
                                        {{ Carbon::parse($rundown->start_time)->diffInMinutes(
                                            Carbon::parse($rundown->end_time)
                                        ) }} menit
                                    @else
                                        
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($rundown->speakers->count() > 0)
                                    <div class="flex flex-col gap-2 list-disc ps-4">
                                        @foreach ($rundown->speakers as $speak)
                                            <li class="text-xs text-primary font-medium">{{ $speak->name }}</li>
                                        @endforeach
                                    </div>
                                    {{-- <div class="flex items-center w-full relative cursor-pointer" onclick="ManageSpeaker(event, '{{ $rundown }}')">
                                        <img src="{{ asset('storage/speaker_photos/' . $rundown->speakers[0]->photo) }}" class="w-10 h-10 border-2 border-white rounded-full" />
                                        @isset($rundown->speakers[1])
                                            <img src="{{ asset('storage/speaker_photos/' . $rundown->speakers[1]->photo) }}" class="w-10 h-10 border-2 border-white rounded-full absolute left-6" />
                                        @endisset
                                        @isset($rundown->speakers[2])
                                            <img src="{{ asset('storage/speaker_photos/' . $rundown->speakers[2]->photo) }}" class="w-10 h-10 border-2 border-white rounded-full absolute left-12" />
                                        @endisset

                                        <div class="flex grow"></div>
                                        <div class="text-xs text-slate-500">
                                            {{ $rundown->speakers->count() }} speakers
                                        </div>
                                    </div> --}}
                                @endif
                            </div>

                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="p-20 mobile:p-8 py-8">
    <div class="flex items-center gap-8">
        <h3 class="flex grow text-4xl text-slate-700 font-bold">Unduh Panduan Acara</h3>
        <div class="cursor-pointer p-4 px-5 rounded-full text-sm font-medium text-white bg-secondary flex items-center gap-3" onclick="toggleHidden('#GuidelineDownload')">
            <ion-icon name="book-outline" class="text-lg"></ion-icon>
            Unduh Panduan
        </div>
    </div>
</section>

<section class="p-20 mobile:p-8">
    <div class="rounded-xl text-white bg-primary w-full flex flex-col gap-4 p-20 mobile:p-8">
        <div class="flex mobile:flex-col items-center gap-8">
            <div class="flex flex-col gap-4 grow">
                <h3 class="text-4xl mobile:text-xl font-bold">Ikutilah Kompetisi E-Poster</h3>
            </div>
            <a href="{{ route('eposter') }}" class="bg-secondary text-white rounded-full p-3 px-8 font-medium text-sm">
                SUBMIT ABSTRAK
            </a>
        </div>
        <div class="font-medium mobile:text-xs">
            Terbuka bagi seluruh peserta dengan hadiah menarik berupa :
            <table class="mt-4">
                <tr>
                    <td>Juara I </td>
                    <td> : Rp 5.000.000</td>
                </tr>
                <tr>
                    <td>Juara II </td>
                    <td> : Rp 3.000.000</td>
                </tr>
                <tr>
                    <td>Juara III </td>
                    <td> : Rp 2.000.000</td>
                </tr>
            </table>
        </div>
    </div>
</section>

<section class="bg-[url(/images/hotel_banner.jpeg)] bg-top bg-center relative desktop:aspect-[5/2]">
    <div class="desktop:absolute top-0 left-0 right-0 bottom-0 p-20 bg-black/20 mobile:p-8 flex flex-col items-center justify-center">
        <div class="p-20 mobile:p-8 rounded-xl bg-white/15 backdrop-blur-md border border-[#ccc] text-white text-center flex flex-col items-center gap-6">
            <div class="bg-white p-4 px-10 rounded-xl">
                <img src="/images/shangri-la.png" alt="Shangri-La Jakarta" class="h-16">
            </div>
            <h3 class="text-4xl mobile:text-lg font-bold">Penawaran Eksklusif Hotel Shangri-La Jakarta untuk Peserta {{ env('EVENT_NAME') }}</h3>
            <div class="text-sm mb-2">
                Dapatkan penginapan di Shangri-La Jakarta dengan harga dan penawaran khusus untuk Peserta {{ env('EVENT_NAME') }}
            </div>
            <a href="{{ env('HOTEL_LINK') }}" class="p-4 px-8 rounded-full bg-secondary text-white text-sm font-bold" target="_blank">
                Cek Ketersediaan
            </a>
        </div>
    </div>
</section>

@include('partials.footer')
@endsection

@section('ModalArea')
<div class="fixed top-0 left-0 right-0 bottom-0 bg-black bg-opacity-75 flex items-center justify-center hidden z-30" id="GuidelineDownload">
    <form method="GET" class="bg-white shadow-lg rounded-lg p-10 w-4/12 mobile:w-10/12 flex flex-col gap-4 mt-4">
        <div class="flex items-center gap-4 mb-4">
            <h3 class="text-lg text-slate-700 font-medium flex grow">Unduh Guideline Acara</h3>
            <ion-icon name="close-outline" class="cursor-pointer text-3xl" onclick="toggleHidden('#GuidelineDownload')"></ion-icon>
        </div>

        <a href="/1st_Announcement.pdf" class="flex items-center gap-4 border rounded-lg text-sm p-4 px-5 border-primary text-primary hover:bg-primary hover:text-white">
            <ion-icon name="download-outline" class="text-lg"></ion-icon>
            First Announcement
        </a>
        <a href="#" class="flex items-center gap-4 border rounded-lg text-sm p-4 px-5 border-primary text-primary hover:bg-primary hover:text-white">
            <ion-icon name="download-outline" class="text-lg"></ion-icon>
            Final Announcement
        </a>
    </form>
</div>
@endsection

@section('javascript')
<script>
    const toggleDate = theDate => {
        alert(theDate)
    }
    const selengkapnya = e => {
        e.preventDefault();
        select("section#about").scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        })
    }

    // Speaker pagination
    const itemsPerPage = 8;
    let currentPage = 0;
    const speakerItems = document.querySelectorAll('.speaker-item');
    const totalPages = Math.ceil(speakerItems.length / itemsPerPage);
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const pageInfo = document.getElementById('pageInfo');

    function showPage(page) {
        speakerItems.forEach((item, index) => {
            item.style.display = (index >= page * itemsPerPage && index < (page + 1) * itemsPerPage) ? 'block' : 'none';
        });
        pageInfo.textContent = `${page + 1} dari ${totalPages}`;
        prevBtn.disabled = page === 0;
        nextBtn.disabled = page === totalPages - 1;
    }

    prevBtn.addEventListener('click', () => {
        if (currentPage > 0) {
            currentPage--;
            showPage(currentPage);
        }
    });

    nextBtn.addEventListener('click', () => {
        if (currentPage < totalPages - 1) {
            currentPage++;
            showPage(currentPage);
        }
    });

    // Initialize
    showPage(0);
</script>
@endsection
