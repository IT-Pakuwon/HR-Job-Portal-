{{-- Photo picker of the Daily Report form: kept photos (removable), new photos, Camera / Gallery buttons. $kept = expression of kept photos, $fresh = array of new photos, $key = item id or null. --}}
<div>
    <div class="flex flex-wrap gap-2">
        <template x-for="p in {{ $kept }}" :key="p.id">
            <div class="relative"><img :src="p.url" class="h-16 w-16 rounded-lg object-cover"><button type="button" @click="f.remove.push(p.id)" class="absolute -right-1 -top-1 flex h-6 w-6 items-center justify-center rounded-full bg-gray-800 text-xs text-white">&times;</button></div>
        </template>
        <template x-for="(p, n) in {{ $fresh }}" :key="p.url">
            <div class="relative"><img :src="p.url" class="h-16 w-16 rounded-lg object-cover"><button type="button" @click="{{ $fresh }}.splice(n, 1)" class="absolute -right-1 -top-1 flex h-6 w-6 items-center justify-center rounded-full bg-gray-800 text-xs text-white">&times;</button></div>
        </template>
        <label class="flex h-16 w-16 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-gray-300 text-[0.625rem] font-semibold text-gray-500 dark:border-white/20">
            <i class="fa-solid fa-camera text-base"></i>Kamera
            <input type="file" accept="image/*" capture="environment" class="hidden" @change="addPhotos({{ $fresh }}, $event)">
        </label>
        <label class="flex h-16 w-16 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-gray-300 text-[0.625rem] font-semibold text-gray-500 dark:border-white/20">
            <i class="fa-solid fa-image text-base"></i>Galeri
            <input type="file" accept="image/*" multiple class="hidden" @change="addPhotos({{ $fresh }}, $event)">
        </label>
    </div>
    <p class="mt-1.5 text-[0.6875rem] text-gray-400">Maks. 5 MB per foto. Ambil dari kamera, atau pilih banyak file dari galeri.</p>
</div>
