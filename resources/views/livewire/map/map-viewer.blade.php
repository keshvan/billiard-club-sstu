<div class="page-shell">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title">Карта клуба</h1>
            <p class="page-description">Выберите зал и нажмите на стол, чтобы увидеть информацию и забронировать.</p>
        </div>
        @if(auth()->user()?->isAdmin() && $hall)
            <a href="{{ route('admin.halls.map', $hall['id']) }}" class="ui-button-secondary">
                Настроить карту
            </a>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2">
        @foreach($halls as $h)
            <button type="button"
                    wire:click="selectHall({{ $h['id'] }})"
                    class="ui-button {{ $selectedHallId === $h['id'] ? 'ui-button-primary' : 'ui-button-secondary' }}">
                {{ $h['name'] }}
            </button>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="surface overflow-hidden p-4">
            <div class="{{ $hallHasMap ? '' : 'hidden' }}">
                <div wire:ignore>
                    <div id="map-canvas" class="w-full" style="height: 600px;"></div>
                </div>
            </div>

            @if(!$hallHasMap)
                <div class="flex flex-col items-center justify-center py-16 text-center">
                    <div class="catalog-kicker">Карта не найдена</div>
                    <h2 class="catalog-title mt-2">
                        Для зала «{{ $hall['name'] ?? '—' }}» карта ещё не настроена
                    </h2>
                    <p class="catalog-copy mt-2 max-w-md">
                        Пока план зала недоступен — вот список столов, которые в нём есть.
                    </p>

                    @if(empty($hallTables))
                        <p class="mt-6 text-sm text-[#78827A]">В этом зале пока нет столов.</p>
                    @else
                        <div class="mt-6 grid w-full gap-3 sm:grid-cols-2">
                            @foreach($hallTables as $t)
                                <a href="{{ route('booking.form', ['table' => $t['id']]) }}"
                                   class="surface-pad flex items-center justify-between text-left transition hover:border-[#C7D9CE]">
                                    <div>
                                        <div class="text-sm font-semibold text-[#17211B]">{{ $t['name'] }}</div>
                                        <div class="mt-1 text-xs text-[#78827A]">#{{ $t['number'] }} · {{ $t['game_type'] }}</div>
                                    </div>
                                    <span class="text-sm font-medium text-[#176B4D]">Забронировать →</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if(auth()->user()?->isAdmin())
                        <a href="{{ route('admin.halls.map', $hall['id']) }}" class="ui-button-primary mt-6">
                            Настроить карту
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <aside class="surface-pad">
            @if($table)
                <div class="catalog-kicker">Стол #{{ $table['number'] }}</div>
                <h2 class="catalog-title mt-2">{{ $table['name'] }}</h2>
                <div class="mt-2 text-sm text-[#526057]">{{ $table['game_type'] }}</div>
                <p class="catalog-copy mt-3">{{ $table['description'] }}</p>

                <div class="mt-5 flex flex-col gap-2">
                    <a href="{{ route('booking.form', ['table' => $table['id']]) }}" class="ui-button-primary w-full">
                        Забронировать
                    </a>
                    <button type="button" wire:click="clearSelection" class="ui-button-secondary w-full">
                        Закрыть
                    </button>
                </div>
            @else
                <div class="catalog-kicker">Информация</div>
                <h2 class="catalog-title mt-2">Нажмите на стол</h2>
                <p class="catalog-copy mt-2">
                    На карте отображаются столы выбранного зала. Кликните по столу,
                    чтобы открыть карточку с описанием и кнопкой бронирования.
                </p>
                <p class="catalog-copy mt-2">
                    Хотите посмотреть меню бара?
                    <a href="{{ route('bar.index') }}" class="ui-link">Перейти в бар →</a>
                </p>
            @endif
        </aside>
    </div>

    <script type="application/json" id="map-hall-json">@json($hall)</script>
    <script type="application/json" id="map-tables-json">@json($tables)</script>

    @assets
        <script src="https://unpkg.com/konva@10/konva.min.js"></script>
    @endassets

    @script
    <script>
        const PRIMARY    = '#176B4D';
        const PRIMARY_DK = '#10573D';
        const BORDER     = '#E3E8E2';
        const HALL_BG    = '#F7F8F5';
        const TEXT_DARK  = '#17211B';
        const TEXT_MUTED = '#526057';

        const canvasEl = document.getElementById('map-canvas');
        let stage = null, layer = null;

        function readJSON(id, fallback) {
            const el = document.getElementById(id);
            if (!el) return fallback;
            try { return JSON.parse(el.textContent || 'null') ?? fallback; }
            catch { return fallback; }
        }

        function ensureStage() {
            if (!canvasEl || stage) return;
            stage = new Konva.Stage({
                container: 'map-canvas',
                width:  canvasEl.clientWidth  || 900,
                height: canvasEl.clientHeight || 600,
            });
            layer = new Konva.Layer();
            stage.add(layer);
        }

        function drawScene() {
            ensureStage();
            if (!stage || !layer) return;

            stage.width(canvasEl.clientWidth  || 900);
            stage.height(canvasEl.clientHeight || 600);

            layer.destroyChildren();

            const hall   = readJSON('map-hall-json', {}) || {};
            const tables = readJSON('map-tables-json', {}) || {};
            const layout = hall.layout || {};

            const outline = layout.outline || [];
            if (outline.length >= 3) {
                layer.add(new Konva.Line({
                    points: outline.flatMap(p => [p.x, p.y]),
                    closed: true,
                    fill: HALL_BG, stroke: BORDER, strokeWidth: 2,
                    listening: false,
                }));
            }

            (layout.objects || []).forEach(obj => {
                if (obj.type === 'bar') drawBar(obj);
                else if (obj.type === 'table' && tables[obj.table_id]) drawTable(obj, tables[obj.table_id]);
            });

            layer.draw();
            fitStage(layout);
        }

        function fitStage(layout) {
            const outline = layout.outline || [];
            const objects = layout.objects || [];

            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;

            outline.forEach(p => {
                minX = Math.min(minX, p.x); minY = Math.min(minY, p.y);
                maxX = Math.max(maxX, p.x); maxY = Math.max(maxY, p.y);
            });
            objects.forEach(o => {
                minX = Math.min(minX, o.x);              minY = Math.min(minY, o.y);
                maxX = Math.max(maxX, o.x + o.width);    maxY = Math.max(maxY, o.y + o.height);
            });

            if (!isFinite(minX)) return;

            const pad = 40;
            const w   = (maxX - minX) + pad * 2;
            const h   = (maxY - minY) + pad * 2;
            const k   = Math.min(stage.width() / w, stage.height() / h, 1.5);

            stage.scale({ x: k, y: k });
            stage.position({
                x: (stage.width()  - w * k) / 2 - (minX - pad) * k,
                y: (stage.height() - h * k) / 2 - (minY - pad) * k,
            });
            stage.batchDraw();
        }

        function drawBar(obj) {
            const group = new Konva.Group({ x: obj.x, y: obj.y, rotation: obj.rotation || 0 });
            group.add(new Konva.Rect({
                width: obj.width, height: obj.height,
                fill: PRIMARY, stroke: PRIMARY_DK, strokeWidth: 2, cornerRadius: 0,
            }));
            group.add(new Konva.Text({
                x: 0, y: obj.height / 2 - 9, width: obj.width,
                text: 'БАР', align: 'center',
                fontSize: 16, fontStyle: 'bold', fill: '#ffffff', listening: false,
            }));
            group.on('click tap', () => { window.location.href = '{{ route('bar.index') }}'; });
            group.on('mouseenter', () => stage.container().style.cursor = 'pointer');
            group.on('mouseleave', () => stage.container().style.cursor = 'default');
            layer.add(group);
        }

        function drawTable(obj, table) {
            const group = new Konva.Group({ x: obj.x, y: obj.y, rotation: obj.rotation || 0 });
            group.add(new Konva.Rect({
                width: obj.width, height: obj.height,
                fill: '#ffffff', stroke: PRIMARY, strokeWidth: 2, cornerRadius: 0,
            }));
            group.add(new Konva.Text({
                x: 4, y: 6, width: obj.width - 8,
                text: table.name, align: 'center',
                fontSize: 11, fontStyle: 'bold', fill: TEXT_DARK, listening: false,
            }));
            group.add(new Konva.Text({
                x: 4, y: obj.height - 18, width: obj.width - 8,
                text: `#${table.number} · ${table.game_type}`,
                align: 'center', fontSize: 9, fill: TEXT_MUTED, listening: false,
            }));
            group.on('click tap', () => $wire.selectTable(table.id));
            group.on('mouseenter', () => stage.container().style.cursor = 'pointer');
            group.on('mouseleave', () => stage.container().style.cursor = 'default');
            layer.add(group);
        }

        drawScene();
        Livewire.on('map-hall-changed', () => setTimeout(drawScene, 50));

        new ResizeObserver(() => {
            if (!stage) return;
            stage.width(canvasEl.clientWidth  || 900);
            stage.height(canvasEl.clientHeight || 600);
            const layout = (readJSON('map-hall-json', {}) || {}).layout || {};
            fitStage(layout);
        }).observe(canvasEl);
    </script>
    @endscript
</div>