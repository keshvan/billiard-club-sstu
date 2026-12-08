<div class="page-shell">
    <div class="mb-6">
        <h1 class="page-title">Меню бара</h1>
        <p class="page-description">Закуски и напитки, доступные в клубе.</p>
    </div>

    @if($items->isEmpty())
        <div class="surface-pad text-center text-sm text-[#78827A]">
            Пока в меню ничего нет.
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($items as $item)
                <article class="catalog-card">
                    @if($item->image_path)
                        <img src="{{ Storage::url($item->image_path) }}"
                             alt="{{ $item->name }}"
                             class="mb-4 h-48 w-full rounded-lg object-cover">
                    @else
                        <div class="mb-4 flex h-48 items-center justify-center rounded-lg bg-[#F7F8F5] text-sm text-[#78827A]">
                            Нет фото
                        </div>
                    @endif

                    <h2 class="catalog-title mt-0">{{ $item->name }}</h2>
                    <p class="catalog-copy">{{ $item->description }}</p>

                    <div class="catalog-meta mt-auto">
                        <span class="font-semibold text-[#17211B]">{{ number_format($item->price, 2) }} ₽</span>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $items->links() }}
        </div>
    @endif
</div>