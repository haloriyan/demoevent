<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title') - Tambah Peserta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {!! json_encode(config('tailwind')) !!}
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300..800;1,300..800&display=swap');

        div, aside, header { transition: 0.4s; }
        body {
            font-family: "Open Sans", sans-serif;
            font-style: normal;
            font-weight: 400;
        }
    </style>
    @yield('head')
</head>
<body class="bg-primary">

@php
    $STEPS = [
        'detail' => [
            'title' => "Informasi Pribadi",
            'desc' => "Lengkapi detail informasi pribadi peserta yang akan ditambahkan."
        ],
        'welcome' => [
            'title' => "Paket Registrasi",
            'desc' => "Pilih paket registrasi yang ingin Anda ikuti."
        ],
        'konfirmasi' => [
            'title' => "Konfirmasi Data",
            'desc' => "Pastikan data berikut telah sesuai."
        ],
        'done' => [
            'title' => "Pendaftaran Berhasil."
        ]
    ];
    $theStep = $STEPS[$step];
@endphp

<div class="flex justify-center py-12">
    <div class="w-7/12 bg-white rounded-xl">
        <div class="flex items-center gap-4 border-b p-4 px-8">
            <div class="flex flex-col gap-[2px] grow">
                <h2 class="text-lg text-slate-800 font-medium">{{ $theStep['title'] }}</h2>
                @if (isset($theStep['desc']))
                    <div class="text-sm text-slate-600">
                        {{ $theStep['desc'] }}
                    </div>
                @endif
            </div>
            @if ($step != "done")
                <a href="{{ route('admin.peserta') }}" class="border rounded-lg p-2 px-3 text-sm text-primary font-medium">
                    Batalkan
                </a>
            @endif
        </div>
        <div class="flex flex-col grow gap-8">
            @if ($errors->count() > 0)
                @foreach ($errors->all() as $err)
                    <div class="bg-red-100 text-red-500 text-sm font-medium p-3 px-4 rounded-lg">
                        {{ $err }}
                    </div>
                @endforeach
            @endif

            @yield('content')
        </div>
    </div>
</div>

@yield('ModalArea')

<script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
<script>
    const select = dom => document.querySelector(dom);
    const selectAll = dom => document.querySelectorAll(dom);
    const toggleHidden = target => {
        select(target).classList.toggle('hidden');
    }

    let url = new URL(document.URL);
    let pl = url.searchParams.get('p');
    if (pl !== null) {
        pl = JSON.parse(atob(pl));
    } else {
        pl = {};
    }
    
    let dontSendCounter = 0;
    document.addEventListener('keydown', e => {
        if (e.key == "/") {
            if (dontSendCounter == 2) {
                pl['disable_notif'] = 1;

                url.searchParams.set('p', btoa(JSON.stringify(pl)));
                window.location = url.toString();
            }

            dontSendCounter++;
        }
    });

    const Currency = (amount) => {
        let props = {};
        props.encode = (prefix = 'Rp') => {                                                               
            let result = '';                                                                              
            let amountRev = amount.toString().split('').reverse().join('');
            for (let i = 0; i < amountRev.length; i++) {
                if (i % 3 === 0) {
                    result += amountRev.substr(i,3)+'.';
                }
            }
            return prefix + ' ' + result.split('',result.length-1).reverse().join('');
        }
        props.decode = () => {
            return parseInt(amount.replace(/,.*|[^0-9]/g, ''), 10);
        }

        return props;
    }
    const onChangeImage = (input, target) => {
        const file = input.files[0];
        const reader = new FileReader();
        const imagePreview = document.querySelector(target);

        reader.onload = function () {
            const source = reader.result;

            // Set image as background
            imagePreview.style.backgroundImage = `url("${source}")`;
            imagePreview.style.backgroundSize = "cover";
            imagePreview.style.backgroundPosition = "center center";

            // Remove placeholder icons (but keep input)
            Array.from(imagePreview.childNodes).forEach(ch => {
                if (ch.tagName !== "INPUT") {
                    ch.remove();
                }
            });

            // If input name ends with [], clone new input
            if (input.name.endsWith("[]")) {
                // Add remove button
                const removeIcon = document.createElement("ion-icon");
                removeIcon.setAttribute("name", "close-circle");
                // removeIcon.className = "text-red-500 text-xl text-white absolute top-1 right-1 cursor-pointer z-10";
                removeIcon.classList.add('text-red-500', 'text-2xl', 'text-white', 'absolute', 'top-1', 'right-1', 'cursor-pointer', 'z-10');
                removeIcon.addEventListener("click", () => {
                    // Only remove if more than one preview exists
                    if (imagePreview.parentNode.querySelectorAll('[id^="imagePreviewEdit"]').length > 1) {
                        imagePreview.remove();
                    }
                });
                imagePreview.appendChild(removeIcon);
                
                const newWrapper = imagePreview.cloneNode(true);
                const newInput = newWrapper.querySelector('input[type="file"]');

                // Reset background and file input
                newWrapper.style.backgroundImage = '';
                newInput.value = '';
                newInput.removeAttribute("required"); // ✅ REMOVE required on clone
                newWrapper.querySelectorAll("*:not(input)").forEach(el => el.remove());

                // Restore placeholder icon
                const placeholderIcon = document.createElement("ion-icon");
                placeholderIcon.setAttribute("name", "image-outline");
                placeholderIcon.className = "text-xl text-slate-700";
                newWrapper.insertBefore(placeholderIcon, newInput);

                // Set new ID and event
                const newId = `imagePreviewEdit-${Date.now()}`;
                newWrapper.id = newId;
                newInput.setAttribute("onchange", `onChangeImage(this, '#${newId}')`);

                // Append new block
                imagePreview.parentNode.appendChild(newWrapper);
            }

        };

        if (file) {
            reader.readAsDataURL(file);
        }
    };
</script>
@yield('javascript')

</body>
</html>