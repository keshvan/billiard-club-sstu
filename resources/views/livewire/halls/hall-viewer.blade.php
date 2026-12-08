<div>
    <h1 class="text-2xl font-bold mb-4">{{ $hall->name }}</h1>
    <div wire:ignore>
        <div id="viewer-canvas-container" style="width: 100%; height: 600px; border: 1px solid #e5e7eb; border-radius: 8px;"></div>
    </div>

    <script src="https://unpkg.com/konva@10/konva.min.js"></script>
    <script>
        document.addEventListener('livewire:init', () => {
            const container = document.getElementById('viewer-canvas-container');
            const stage = new Konva.Stage({
                container: 'viewer-canvas-container',
                width: container.clientWidth,
                height: container.clientHeight,
            });
            const layer = new Konva.Layer();
            stage.add(layer);

            const layout = @json($layout);
            const tablesData = @json($tablesData);

            layout.objects.forEach(obj => {
                let shape;
                if (obj.type === 'table') {
                    const table = tablesData[obj.table_id];
                    if (!table) return;

                    shape = new Konva.Rect({
                        x: obj.x,
                        y: obj.y,
                        width: obj.width,
                        height: obj.height,
                        fill: '#93c5fd',
                        stroke: '#2563eb',
                        strokeWidth: 2,
                        cornerRadius: 4,
                        rotation: obj.rotation,
                    });
                    shape.on('click tap', () => {
                        @this.call('selectTable', obj.table_id);
                    });
                } else if (obj.type === 'bar') {
                    shape = new Konva.Rect({
                        x: obj.x,
                        y: obj.y,
                        width: obj.width,
                        height: obj.height,
                        fill: '#fcd34d',
                        stroke: '#d97706',
                        strokeWidth: 2,
                        cornerRadius: 8,
                        rotation: obj.rotation,
                    });
                    shape.on('click tap', () => {
                        window.location.href = '{{ route("bar.index") }}';
                    });
                }
                if (shape) {
                    layer.add(shape);
                }
            });
            layer.draw();
        });
    </script>
</div>