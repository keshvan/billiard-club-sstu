<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Меню бара</h1>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        @foreach($items as $item)
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                @if($item->image_path)
                    <img src="{{ Storage::url($item->image_path) }}" alt="{{ $item->name }}" class="w-full h-48 object-cover">
                @else
                    <div class="w-full h-48 bg-gray-200 flex items-center justify-center text-gray-500">Нет фото</div>
                @endif
                <div class="p-4">
                    <h2 class="text-lg font-semibold">{{ $item->name }}</h2>
                    <p class="text-gray-600 text-sm mt-1">{{ Str::limit($item->description, 100) }}</p>
                    <p class="text-xl font-bold mt-2">{{ number_format($item->price, 2) }} ₽</p>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-6">
        {{ $items->links() }}
    </div>
</div>