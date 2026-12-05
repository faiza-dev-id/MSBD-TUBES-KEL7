<section class="card mb-6" aria-labelledby="dashboard-pengumuman">
    <div class="mb-3 flex items-center gap-2 border-b border-line pb-3">
        <x-icon name="bell" size="w-5 h-5" />
        <h2 id="dashboard-pengumuman" class="font-serif text-lg font-bold">Pengumuman aktif</h2>
    </div>
    @forelse ($pengumuman as $item)
        <article class="border-b border-line py-3 last:border-0 last:pb-0">
            <h3 class="font-semibold">{{ $item->judul }}</h3>
            <p class="mt-1 whitespace-pre-line text-sm text-mute">{{ $item->isi }}</p>
        </article>
    @empty
        <p class="text-sm text-mute">Tidak ada pengumuman aktif untuk role ini.</p>
    @endforelse
</section>
