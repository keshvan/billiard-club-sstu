<div>
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <select wire:model="selectedTableId" class="border rounded px-2 py-1">
            <option value="">Выберите стол</option>
            @foreach($availableTables as $table)
                <option value="{{ $table['id'] }}">{{ $table['name'] }}</option>
            @endforeach
        </select>

        <button type="button" wire:click="addTableToCanvas" class="btn">Добавить стол</button>
        <button type="button" wire:click="addBarToCanvas" class="btn">Добавить бар</button>
        <button type="button" wire:click="save" class="btn btn-primary">Сохранить планировку</button>
    </div>

    @error('selectedTableId') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
    @error('layout') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror

    <div wire:ignore>
        <div id="hall-canvas-container" style="width: 100%; height: 600px; border: 1px solid #ccc;"></div>
    </div>

    <input type="hidden" id="layout-json" value="{{ json_encode($layout) }}">

    @assets
<script src="https://unpkg.com/konva@10/konva.min.js"></script>
@endassets

    @script
    <script>
        const container = document.getElementById('hall-canvas-container');
        console.log('Konva loaded:', typeof Konva);
        console.log('Container size:', container.clientWidth, 'x', container.clientHeight);

        const stage = new Konva.Stage({
            container: 'hall-canvas-container',
            width:  container.clientWidth  || 800,
            height: container.clientHeight || 600,
        });
        const layer = new Konva.Layer();
        stage.add(layer);

        let transformer = null;

        function renderLayout() {
            layer.destroyChildren();
            transformer = new Konva.Transformer();
            layer.add(transformer);

            const layout = JSON.parse(document.getElementById('layout-json').value || '{"objects":[]}');

            (layout.objects || []).forEach(obj => {
                const isTable = obj.type === 'table';
                const shape = new Konva.Rect({
                    id:          obj.id,
                    x:           obj.x,
                    y:           obj.y,
                    width:       obj.width,
                    height:      obj.height,
                    fill:        isTable ? '#60a5fa' : '#f59e0b',
                    stroke:      isTable ? '#1e40af' : '#b45309',
                    strokeWidth: 2,
                    cornerRadius: isTable ? 4 : 8,
                    rotation:    obj.rotation || 0,
                    draggable:   true,
                });
                layer.add(shape);
            });

            layer.draw();
        }

        renderLayout();

        layer.on('click tap', (e) => {
            if (e.target === stage) { transformer.nodes([]); return; }
            if (e.target.getClassName() === 'Rect') transformer.nodes([e.target]);
        });

        layer.on('dragend transformend', (e) => {
            const node = e.target;
            if (node.getClassName() !== 'Rect') return;
            $wire.updateObject(
                node.id(),
                node.x(),
                node.y(),
                node.width()  * node.scaleX(),
                node.height() * node.scaleY(),
                node.rotation()
            );
        });

        Livewire.on('layout-updated', () => setTimeout(renderLayout, 50));
    </script>
    @endscript
</div>