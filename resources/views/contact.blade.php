@extends('layouts.page')

@section('title', "Hubungi Kami")
    
@section('content')
<section class="p-20 mobile:p-8 bg-primary text-white">
    <div class="h-36 mobile:h-24"></div>
    <div class="grid grid-cols-2 mobile:grid-cols-1 gap-14">
        <div class="flex flex-col gap-4">
            <div class="h-8"></div>
            <h2 class="text-[48px] font-bold">Get in Touch</h2>
            <div class="text-lg mobile:text-sm leading-8">
                with our dedicated team of Vascular Indonesia Conferenceducation & Exhibition 2027
            </div>

            <div class="h-4"></div>

            <a href="https://wa.me/{{ formatPhoneNumber(env('PHONE'), '62') }}" class="flex mt-6">
                <div class="flex items-center gap-8">
                    <ion-icon name="logo-whatsapp" class="text-[48px] mobile:text-[32px]"></ion-icon>
                    <div class="flex flex-col gap-1">
                        <div class="text-xs">WhatsApp</div>
                        <div class="text-xl mobile:text-lg">
                            {{ formatPhoneNumber(env('PHONE')) }}
                        </div>
                    </div>
                </div>
            </a>
            <a href="mailto:{{ env('EMAIL') }}" class="flex mt-6 mobile:mt-2">
                <div class="flex items-center gap-8">
                    <ion-icon name="mail-outline" class="text-[48px] mobile:text-[32px]"></ion-icon>
                    <div class="flex flex-col gap-1">
                        <div class="text-xs">Email</div>
                        <div class="text-xl mobile:text-lg">
                            {{ env('EMAIL') }}
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="flex flex-col gap-4">
            <div class="bg-white rounded-2xl p-8 text-slate-800 flex flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <div class="text-xs text-slate-500">Full Name</div>
                    <input type="text" name="name" class="w-full h-12 border rounded-lg px-4 text-sm outline-none" placeholder="Enter your full name" required>
                </div>
                <div class="flex flex-col gap-2">
                    <div class="text-xs text-slate-500">Email Address</div>
                    <input type="text" name="email" class="w-full h-12 border rounded-lg px-4 text-sm outline-none" placeholder="An email where we can reach you out." required>
                </div>
                <div class="flex flex-col gap-2">
                    <div class="text-xs text-slate-500">Message</div>
                    <textarea name="message" id="message" rows="6" class="w-full border rounded-lg p-4 text-sm outline-none" ></textarea>
                </div>

                <div class="flex justify-end mt-2">
                    <button class="bg-secondary p-3 px-6 rounded-full text-sm text-white font-medium">
                        Submit
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="relative">
    <div id="venue_frame" class="MapFrame hidden">
        <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.459437481973!2d106.8159448751066!3d-6.202963393784698!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f41defc50881%3A0x8220ffb74a693deb!2sShangri-La%20Jakarta!5e0!3m2!1sen!2sid!4v1797185266791!5m2!1sen!2sid" 
            height="480"  width="100%"
            style="border:0;" 
            allowfullscreen="true" 
            loading="lazy" 
            referrerpolicy="strict-origin-when-cross-origin"
        ></iframe>
    </div>
    <div id="hq_frame" class="MapFrame hidden">
        <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3957.817457122941!2d112.73556657511632!3d-7.26160499274524!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd7f98117c79f6d%3A0xeda6c0cfad4979ed!2sMedical%20Tourism%20Indonesia%20-%20PT.%20Cipta%20Wisata%20Medika!5e0!3m2!1sen!2sid!4v1797196106108!5m2!1sen!2sid"
            height="480"  width="100%"
            style="border:0;" 
            allowfullscreen="true" 
            loading="lazy" 
            referrerpolicy="strict-origin-when-cross-origin"
        ></iframe>
    </div>

    <div class="absolute desktop:top-8 mobile:top-10 right-20 mobile:right-8 bg-white/10 rounded-full p-1 text-slate-800 backdrop-blur-sm backdrop-saturate-[180%] backdrop-contrast-[110%] border shadow flex items-center">
        <div class="LocationItem cursor-pointer p-3 px-4 rounded-full text-sm mobile:text-xs" id="Location_venue" onclick="ToggleLocation('venue', this)">
            Venue Location
        </div>
        <div class="LocationItem cursor-pointer p-3 px-4 rounded-full text-sm mobile:text-xs" id="Location_hq" onclick="ToggleLocation('hq', this)">
            Head Quarter Office
        </div>
    </div>
</section>

@include('partials.footer')
@endsection

@section('javascript')
<script>
    const ToggleLocation = (type, btn) => {
        let ActiveClass = [
            "text-primary", "bg-white", "backdrop-blur-lg", "font-medium"
        ];
        selectAll(".LocationItem").forEach(item => {
            item.classList.remove(...ActiveClass);
        });
        selectAll(".MapFrame").forEach(fr => fr.classList.add('hidden'));
        select(`#${type}_frame`).classList.remove('hidden');
        btn.classList.add(...ActiveClass);
    }
    selectAll(".LocationItem")[0].click();
</script>
@endsection