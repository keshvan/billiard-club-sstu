<div class="page-shell">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title">Настройка карты зала</h1>
            <p class="page-description">{{ $hall->name }}</p>
        </div>
        <a href="{{ route('map') }}" class="ui-button-secondary">К карте</a>
    </div>

    <div class="surface-pad mb-4 flex flex-wrap items-end gap-3">
        <div class="flex flex-col gap-1.5">
            <label class="ui-label" for="table-select">Стол</label>
            <select id="table-select" wire:model="selectedTableId" class="ui-input min-w-[200px]">
                <option value="">Выберите стол</option>
                @foreach($availableTables as $table)
                    <option value="{{ $table['id'] }}">{{ $table['name'] }}</option>
                @endforeach
            </select>
        </div>

        <button type="button" wire:click="addTableToCanvas" class="ui-button-primary">Добавить стол</button>
        <button type="button" wire:click="addBarToCanvas"   class="ui-button-secondary">Добавить бар</button>

        <span class="mx-2 h-6 w-px bg-[#E3E8E2]"></span>

        <button type="button" id="delete-selected" class="ui-button-danger" disabled>Удалить выделенное</button>
        <button type="button" wire:click="resetOutline" class="ui-button-secondary">Сбросить форму</button>
        <button type="button" wire:click="clearLayout"
                wire:confirm="Удалить всю карту — контур и все объекты?"
                class="ui-button-danger">Очистить всё</button>

        <button type="button" wire:click="save" class="ui-button-primary ms-auto">Сохранить</button>
    </div>

    <div class="surface-pad mb-4 text-sm text-[#526057]">
        <strong class="text-[#17211B]">Как редактировать форму зала:</strong>
        клик по залу — добавить точку в ближайшее ребро · перетаскивание точки — двигать ·
        правый клик по точке — удалить (минимум 3).
        <br>
        <strong class="text-[#17211B]">Объекты:</strong>
        клик — выделить · таскать — двигать · тянуть за маркеры — менять размер ·
        <kbd class="rounded border border-[#E3E8E2] bg-white px-1.5 py-0.5 text-xs">Delete</kbd> — удалить.
    </div>

    @if($errors->any())
        <div class="ui-alert-error mb-4">{{ $errors->first() }}</div>
    @endif

    @if(session('success'))
        <div class="ui-alert-success mb-4">{{ session('success') }}</div>
    @endif

    <div class="surface overflow-hidden p-4">
        <div wire:ignore>
            <div id="hall-canvas-container" class="w-full" style="height: 640px;"></div>
        </div>
    </div>

    <script type="application/json" id="layout-json">@json($layout)</script>
    <script type="application/json" id="available-tables-json">@json($availableTables)</script>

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

        const canvasEl = document.getElementById('hall-canvas-container');
        const availableTables = readJSON('available-tables-json', []);
        const deleteBtn = document.getElementById('delete-selected');

        const stage = new Konva.Stage({
            container: 'hall-canvas-container',
            width:  canvasEl.clientWidth  || 900,
            height: canvasEl.clientHeight || 640,
        });
        const layer = new Konva.Layer();
        stage.add(layer);

        let transformer = null;
        let selectedId  = null;

        function readJSON(id, fallback) {
            const el = document.getElementById(id);
            if (!el) return fallback;
            try { return JSON.parse(el.textContent || 'null') ?? fallback; }
            catch { return fallback; }
        }

        function setSelection(id) {
            selectedId = id;
            if (deleteBtn) deleteBtn.disabled = !id;
        }

        function renderLayout() {
            const layout = readJSON('layout-json', { outline: [], objects: [] });
            layer.destroyChildren();
            setSelection(null);

            drawOutline(layout.outline || []);

            (layout.objects || []).forEach(obj => {
                if (obj.type === 'table') drawTable(obj);
                else if (obj.type === 'bar') drawBar(obj);
            });

            transformer = new Konva.Transformer({
                borderStroke: PRIMARY,
                anchorStroke: PRIMARY,
                anchorFill:   '#ffffff',
                anchorSize:   8,
                rotateEnabled: true,
                boundBoxFunc: (oldBox, newBox) => {
                    if (newBox.width < 30 || newBox.height < 20) return oldBox;
                    return newBox;
                },
            });
            layer.add(transformer);
            transformer.moveToTop();

            layer.draw();
        }

        function drawOutline(outline) {
            if (outline.length < 3) return;

            const line = new Konva.Line({
                points: outline.flatMap(p => [p.x, p.y]),
                closed: true,
                fill: HALL_BG,
                stroke: BORDER,
                strokeWidth: 2,
                listening: true,
            });
            layer.add(line);

            line.on('click tap', (e) => {
                if (transformer) transformer.nodes([]);
                setSelection(null);

                const pos = stage.getRelativePointerPosition();
                const { edgeIdx, point } = closestEdge(pos, outline);
                if (edgeIdx < 0) return;
                $wire.addOutlineVertex(edgeIdx, point.x, point.y);
            });

            outline.forEach((pt, i) => {
                const handle = new Konva.Circle({
                    x: pt.x, y: pt.y, radius: 8,
                    fill: '#ffffff', stroke: PRIMARY, strokeWidth: 2,
                    draggable: true,
                    name: 'vertex',
                });
                layer.add(handle);

                handle.on('mouseenter', () => stage.container().style.cursor = 'grab');
                handle.on('mouseleave', () => stage.container().style.cursor = 'default');
                handle.on('dragend', () => $wire.updateOutlineVertex(i, handle.x(), handle.y()));

                handle.on('contextmenu', (e) => {
                    e.evt.preventDefault();
                    $wire.removeOutlineVertex(i);
                });
            });
        }

        function closestEdge(point, outline) {
            let minDist = Infinity, edgeIdx = -1, best = null;
            for (let i = 0; i < outline.length; i++) {
                const a = outline[i];
                const b = outline[(i + 1) % outline.length];
                const res = pointToSegment(point, a, b);
                if (res.dist < minDist) { minDist = res.dist; edgeIdx = i; best = res.point; }
            }
            return { edgeIdx, point: best };
        }

        function pointToSegment(p, a, b) {
            const dx = b.x - a.x, dy = b.y - a.y;
            const len2 = dx * dx + dy * dy;
            if (len2 === 0) return { dist: Math.hypot(p.x - a.x, p.y - a.y), point: { x: a.x, y: a.y } };
            let t = ((p.x - a.x) * dx + (p.y - a.y) * dy) / len2;
            t = Math.max(0, Math.min(1, t));
            const px = a.x + t * dx, py = a.y + t * dy;
            return { dist: Math.hypot(p.x - px, p.y - py), point: { x: px, y: py } };
        }

        function drawBar(obj) {
            const group = new Konva.Group({
                id: obj.id, x: obj.x, y: obj.y,
                rotation: obj.rotation || 0, draggable: true,
            });
            const rect = new Konva.Rect({
                width: obj.width, height: obj.height,
                fill: PRIMARY, stroke: PRIMARY_DK, strokeWidth: 2,
                cornerRadius: 0,
            });
            group.add(rect);
            group.add(new Konva.Text({
                x: 0, y: obj.height / 2 - 9, width: obj.width,
                text: 'БАР', align: 'center',
                fontSize: 16, fontStyle: 'bold', fill: '#ffffff',
                listening: false,
            }));
            bindGroup(group, rect);
            layer.add(group);
        }

        function drawTable(obj) {
            const table = availableTables.find(t => Number(t.id) === Number(obj.table_id))
                || { name: '—', id: obj.table_id };
            const group = new Konva.Group({
                id: obj.id, x: obj.x, y: obj.y,
                rotation: obj.rotation || 0, draggable: true,
            });
            const rect = new Konva.Rect({
                width: obj.width, height: obj.height,
                fill: '#ffffff', stroke: PRIMARY, strokeWidth: 2,
                cornerRadius: 0,
            });
            group.add(rect);
            group.add(new Konva.Text({
                x: 4, y: 6, width: obj.width - 8,
                text: table.name, align: 'center',
                fontSize: 11, fontStyle: 'bold', fill: TEXT_DARK,
                listening: false,
            }));
            group.add(new Konva.Text({
                x: 4, y: obj.height - 18, width: obj.width - 8,
                text: `#${table.id}`, align: 'center',
                fontSize: 9, fill: TEXT_MUTED, listening: false,
            }));
            bindGroup(group, rect);
            layer.add(group);
        }

        function bindGroup(group, rect) {
            group.on('click tap', (e) => {
                e.cancelBubble = true;
                setSelection(group.id());
                transformer.nodes([group]);
                layer.draw();
            });

            group.on('dragend transformend', () => {
                const newW = Math.max(30, rect.width()  * group.scaleX());
                const newH = Math.max(20, rect.height() * group.scaleY());
                rect.width(newW);
                rect.height(newH);
                group.scaleX(1);
                group.scaleY(1);

                $wire.updateObject(
                    group.id(),
                    group.x(), group.y(),
                    newW, newH,
                    group.rotation()
                );
            });
        }

        stage.on('click tap', (e) => {
            if (e.target === stage) {
                if (transformer) transformer.nodes([]);
                setSelection(null);
            }
        });

        window.addEventListener('keydown', (e) => {
            if ((e.key === 'Delete' || e.key === 'Backspace') && selectedId) {
                e.preventDefault();
                $wire.removeObject(selectedId);
                setSelection(null);
            }
        });

        deleteBtn?.addEventListener('click', () => {
            if (selectedId) {
                $wire.removeObject(selectedId);
                setSelection(null);
            }
        });

        renderLayout();

        Livewire.on('layout-updated', () => setTimeout(renderLayout, 50));
    </script>
    @endscript
</div>