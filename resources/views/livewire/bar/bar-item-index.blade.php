<div class="page-shell">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title">Меню бара</h1>
            <p class="page-description">Управление позициями: название, цена, описание и фото.</p>
        </div>
        <a href="{{ route('bar.index') }}" class="ui-button-secondary">Публичная страница</a>
    </div>

    @if(session('success'))
        <div class="ui-alert-success mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ui-alert-error mb-4">{{ session('error') }}</div>
    @endif

    <div class="surface-pad mb-4 flex flex-wrap items-end gap-3">
        <div class="flex flex-1 flex-col gap-1.5 min-w-[240px]">
            <label class="ui-label" for="bar-search">Поиск</label>
            <input id="bar-search" type="text" wire:model.live.debounce.400ms="search"
                   class="ui-input" placeholder="Название позиции...">
        </div>
        <button type="button" wire:click="create" class="ui-button-primary ms-auto">Добавить позицию</button>
    </div>

    @if($items->isEmpty())
        <div class="surface-pad text-center text-sm text-[#78827A]">
            @if($search !== '')
                По запросу «{{ $search }}» ничего не найдено.
            @else
                В меню пока нет позиций. Нажмите «Добавить позицию», чтобы начать.
            @endif
        </div>
    @else
        <div class="surface overflow-hidden">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th class="w-16"></th>
                        <th>Название</th>
                        <th>Описание</th>
                        <th class="text-right">Цена</th>
                        <th class="w-48"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr wire:key="bar-item-{{ $item->id }}">
                            <td>
                                @if($item->image_path)
                                    <img src="{{ Storage::url($item->image_path) }}" alt=""
                                         class="h-12 w-12 rounded-lg object-cover">
                                @else
                                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-[#F7F8F5] text-xs text-[#78827A]">
                                        —
                                    </div>
                                @endif
                            </td>
                            <td class="font-medium text-[#17211B]">{{ $item->name }}</td>
                            <td class="max-w-xs truncate">{{ $item->description ?? '—' }}</td>
                            <td class="text-right font-semibold text-[#17211B]">
                                {{ number_format((float) $item->price, 2) }} ₽
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $item->id }})"
                                            class="ui-button-secondary">Изменить</button>
                                    <button type="button" wire:click="confirmDelete({{ $item->id }})"
                                            class="ui-button-danger">Удалить</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $items->links() }}</div>
    @endif

    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             wire:click.self="closeModal">
            <div class="modal-surface w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-[#17211B]">
                    {{ $editingId ? 'Редактировать позицию' : 'Новая позиция' }}
                </h2>

                <form wire:submit="save" class="mt-5 flex flex-col gap-4">
                    <div>
                        <label class="ui-label" for="f-name">Название</label>
                        <input id="f-name" type="text" wire:model="name" class="ui-input w-full">
                        @error('name') <div class="mt-1 text-sm text-[#A33F3F]">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="ui-label" for="f-price">Цена, ₽</label>
                        <input id="f-price" type="number" step="0.01" min="0"
                               wire:model="price" class="ui-input w-full">
                        @error('price') <div class="mt-1 text-sm text-[#A33F3F]">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="ui-label" for="f-desc">Описание</label>
                        <textarea id="f-desc" wire:model="description" rows="3"
                                  class="ui-input w-full"></textarea>
                        @error('description') <div class="mt-1 text-sm text-[#A33F3F]">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="ui-label">Изображение</label>

                        @if($image)
                            <img src="{{ $image->temporaryUrl() }}"
                                 class="mb-2 h-32 w-full rounded-lg object-cover">
                        @elseif($existingImage)
                            <img src="{{ Storage::url($existingImage) }}"
                                 class="mb-2 h-32 w-full rounded-lg object-cover">
                        @endif

                        <input type="file" wire:model="image" accept="image/*"
                               class="block w-full text-sm text-[#526057]">
                        <div wire:loading wire:target="image" class="mt-1 text-xs text-[#78827A]">
                            Загрузка...
                        </div>
                        @error('image') <div class="mt-1 text-sm text-[#A33F3F]">{{ $message }}</div> @enderror

                        @if($existingImage)
                            <button type="button" wire:click="removeImage"
                                    class="mt-2 text-xs font-medium text-[#A33F3F] hover:underline">
                                Удалить текущее изображение
                            </button>
                        @endif
                    </div>

                    <div class="mt-2 flex justify-end gap-2">
                        <button type="button" wire:click="closeModal">Отмена</button>
                        <button type="submit">{{ $editingId ? 'Сохранить' : 'Создать' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             wire:click.self="cancelDelete">
            <div class="modal-surface w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-[#17211B]">Удалить позицию?</h2>
                <p class="mt-2 text-sm text-[#526057]">Действие необратимо.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete">Отмена</button>
                    <button type="button" wire:click="delete" class="ui-button-danger">Удалить</button>
                </div>
            </div>
        </div>
    @endif
</div>