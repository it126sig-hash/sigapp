const SiteplanTargetOverlay = require('../../public/assets/js/siteplan/target-overlay.js');

class MockNode {
    constructor(attrs) {
        this.attrs = Object.assign({}, attrs);
        this.children = [];
        this._stage = null;
    }

    add(...children) {
        this.children.push(...children);
        return this;
    }

    getChildren() {
        return this.children;
    }

    getAttr(key) {
        return this.attrs[key];
    }

    setAttr(key, value) {
        this.attrs[key] = value;
        return this;
    }

    getStage() {
        return this._stage;
    }

    destroy() {
        this.destroyed = true;
    }
}

class MockShape extends MockNode {}

class MockLayer extends MockNode {
    constructor(attrs) {
        super(attrs);
        this.destroyChildrenCalls = 0;
        this.batchDrawCalls = 0;
    }

    destroyChildren() {
        this.destroyChildrenCalls += 1;
        this.children.forEach((child) => child.destroy());
        this.children = [];
    }

    batchDraw() {
        this.batchDrawCalls += 1;
        this.drawn = true;
    }
}

class MockAnimation {
    constructor(func, layer) {
        this.func = func;
        this.layer = layer;
        this._running = false;
        this.startCalls = 0;
        this.stopCalls = 0;
    }

    start() {
        this._running = true;
        this.startCalls += 1;
        return this;
    }

    stop() {
        this._running = false;
        this.stopCalls += 1;
        return this;
    }

    isRunning() {
        return this._running;
    }
}

const Konva = {
    Shape: MockShape,
    Layer: MockLayer,
    Animation: MockAnimation
};

function createRecordingCanvasContext() {
    const operations = [];
    let currentDash = [];
    const ctx = {
        globalCompositeOperation: 'source-over',
        fillStyle: '',
        strokeStyle: '',
        lineWidth: 1,
        lineJoin: 'miter',
        lineCap: 'butt',
        lineDashOffset: 0,
        save: jest.fn(() => {
            operations.push({ op: 'save' });
        }),
        restore: jest.fn(() => {
            operations.push({ op: 'restore' });
        }),
        clearRect: jest.fn((x, y, w, h) => {
            operations.push({ op: 'clearRect', x, y, w, h });
        }),
        setLineDash: jest.fn((segments) => {
            currentDash = Array.isArray(segments) ? segments.slice() : [];
            operations.push({ op: 'setLineDash', segments: currentDash.slice() });
        }),
        getLineDash: jest.fn(() => currentDash.slice()),
        translate: jest.fn((x, y) => {
            operations.push({ op: 'translate', x, y });
        }),
        drawImage: jest.fn((image, x, y) => {
            operations.push({
                op: 'drawImage',
                image,
                x,
                y,
                globalCompositeOperation: ctx.globalCompositeOperation
            });
        }),
        beginPath: jest.fn(() => {
            operations.push({ op: 'beginPath' });
        }),
        moveTo: jest.fn((x, y) => {
            operations.push({ op: 'moveTo', x, y });
        }),
        lineTo: jest.fn((x, y) => {
            operations.push({ op: 'lineTo', x, y });
        }),
        closePath: jest.fn(() => {
            operations.push({ op: 'closePath' });
        }),
        fill: jest.fn(() => {
            operations.push({
                op: 'fill',
                globalCompositeOperation: ctx.globalCompositeOperation,
                fillStyle: ctx.fillStyle,
                lineWidth: ctx.lineWidth,
                lineJoin: ctx.lineJoin,
                lineCap: ctx.lineCap,
                lineDash: currentDash.slice(),
                lineDashOffset: ctx.lineDashOffset
            });
        }),
        stroke: jest.fn(() => {
            operations.push({
                op: 'stroke',
                globalCompositeOperation: ctx.globalCompositeOperation,
                strokeStyle: ctx.strokeStyle,
                lineWidth: ctx.lineWidth,
                lineJoin: ctx.lineJoin,
                lineCap: ctx.lineCap,
                lineDash: currentDash.slice(),
                lineDashOffset: ctx.lineDashOffset
            });
        })
    };

    return { ctx, operations };
}

describe('SiteplanTargetOverlay', () => {
    describe('Constants & UMD Export', () => {
        test('mengekspor konstanta default sesuai spesifikasi dan terdaftar di globalThis', () => {
            expect(SiteplanTargetOverlay.DEFAULT_STROKE_COLOR).toBe('#000000');
            expect(SiteplanTargetOverlay.DEFAULT_BORDER_WIDTH).toBe(2.5);
            expect(SiteplanTargetOverlay.DEFAULT_GAP_BRIDGE).toBe(2);
            expect(SiteplanTargetOverlay.MIN_GAP_BRIDGE).toBe(0);
            expect(SiteplanTargetOverlay.MAX_GAP_BRIDGE).toBe(12);
            expect(globalThis.SiteplanTargetOverlay).toBe(SiteplanTargetOverlay);
        });
    });

    describe('normalizeGapBridge', () => {
        test('mengembalikan DEFAULT_GAP_BRIDGE saat undefined, null, NaN, atau string invalid', () => {
            expect(SiteplanTargetOverlay.normalizeGapBridge(undefined)).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge(null)).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge(NaN)).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge(Infinity)).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge(-Infinity)).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge('abc')).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge('')).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge('   ')).toBe(2);
            expect(SiteplanTargetOverlay.normalizeGapBridge(true)).toBe(2);
        });

        test('melakukan clamp ke rentang [0, 12]', () => {
            expect(SiteplanTargetOverlay.normalizeGapBridge(-5)).toBe(0);
            expect(SiteplanTargetOverlay.normalizeGapBridge(-0)).toBe(0);
            expect(SiteplanTargetOverlay.normalizeGapBridge(0)).toBe(0);
            expect(SiteplanTargetOverlay.normalizeGapBridge('0')).toBe(0);
            expect(SiteplanTargetOverlay.normalizeGapBridge(12)).toBe(12);
            expect(SiteplanTargetOverlay.normalizeGapBridge(15.4)).toBe(12);
            expect(SiteplanTargetOverlay.normalizeGapBridge('99')).toBe(12);
        });

        test('membulatkan nilai ke 1 angka desimal', () => {
            expect(SiteplanTargetOverlay.normalizeGapBridge(2.34)).toBe(2.3);
            expect(SiteplanTargetOverlay.normalizeGapBridge(2.35)).toBe(2.4);
            expect(SiteplanTargetOverlay.normalizeGapBridge('4.67')).toBe(4.7);
        });
    });

    describe('parsePoints', () => {
        test('menormalisasi array flat dan nested [[x, y], ...]', () => {
            expect(SiteplanTargetOverlay.parsePoints([0, 0, 10, 0, 10, 10])).toEqual([0, 0, 10, 0, 10, 10]);
            expect(SiteplanTargetOverlay.parsePoints([[0, 0], [10, 0], [10, 10], [0, 10]])).toEqual([0, 0, 10, 0, 10, 10, 0, 10]);
            expect(SiteplanTargetOverlay.parsePoints([['1', '2'], ['3', '4'], ['5', '6']])).toEqual([1, 2, 3, 4, 5, 6]);
        });

        test('menormalisasi string CSV dan string JSON', () => {
            expect(SiteplanTargetOverlay.parsePoints('10,20,30,20,30,40')).toEqual([10, 20, 30, 20, 30, 40]);
            expect(SiteplanTargetOverlay.parsePoints('[10, 20, 30, 20, 30, 40]')).toEqual([10, 20, 30, 20, 30, 40]);
            expect(SiteplanTargetOverlay.parsePoints('[[0,0],[20,0],[20,20]]')).toEqual([0, 0, 20, 0, 20, 20]);
            expect(SiteplanTargetOverlay.parsePoints('10, 20, 30, 40, 50, 60,')).toEqual([10, 20, 30, 40, 50, 60]);
        });

        test('mengabaikan elemen koordinat ganjil terakhir dan mengembalikan [] untuk input kosong/invalid', () => {
            expect(SiteplanTargetOverlay.parsePoints([1, 2, 3, 4, 5])).toEqual([1, 2, 3, 4]);
            expect(SiteplanTargetOverlay.parsePoints('10,20,30')).toEqual([10, 20]);
            expect(SiteplanTargetOverlay.parsePoints('')).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints('   ')).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints('abc')).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints('abc,def')).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints(null)).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints(undefined)).toEqual([]);
            expect(SiteplanTargetOverlay.parsePoints({})).toEqual([]);
        });
    });

    describe('computeBounds & getSelfRect', () => {
        test('menghitung bounding box gabungan dan memperluas dengan padding di semua sisi', () => {
            const polygons = [
                [10, 20, 30, 20, 30, 40, 10, 40],
                [50, 10, 80, 10, 80, 60, 50, 60],
                [0, 0, 5, 5] // < 6 titik, diabaikan
            ];

            expect(SiteplanTargetOverlay.computeBounds(polygons)).toEqual({
                x: 10,
                y: 10,
                width: 70,
                height: 50
            });

            expect(SiteplanTargetOverlay.computeBounds(polygons, 4.5)).toEqual({
                x: 5.5,
                y: 5.5,
                width: 79,
                height: 59
            });

            expect(SiteplanTargetOverlay.computeBounds(polygons, -5)).toEqual({
                x: 10,
                y: 10,
                width: 70,
                height: 50
            });
        });

        test('mengembalikan bounding box nol untuk array kosong atau tidak ada poligon valid', () => {
            expect(SiteplanTargetOverlay.computeBounds([])).toEqual({ x: 0, y: 0, width: 0, height: 0 });
            expect(SiteplanTargetOverlay.computeBounds(null, 5)).toEqual({ x: 0, y: 0, width: 0, height: 0 });
            expect(SiteplanTargetOverlay.computeBounds([[0, 0, 10, 10]], 5)).toEqual({ x: 0, y: 0, width: 0, height: 0 });
        });

        test('shape.getSelfRect() menggunakan padding borderWidth + gapBridge', () => {
            const shape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[10, 20, 30, 20, 30, 50, 10, 50]],
                { borderWidth: 3, gapBridge: 4 }
            );

            // padding = 3 + 4 = 7 -> x: 10-7=3, y: 20-7=13, width: 20+14=34, height: 30+14=44
            expect(shape.getSelfRect()).toEqual({
                x: 3,
                y: 13,
                width: 34,
                height: 44
            });
        });
    });

    describe('tracePolygonPath', () => {
        test('memanggil beginPath, moveTo, lineTo, dan closePath untuk poligon valid', () => {
            const { ctx, operations } = createRecordingCanvasContext();
            SiteplanTargetOverlay.tracePolygonPath(ctx, [0, 0, 20, 0, 20, 10, 0, 10]);

            expect(operations).toEqual([
                { op: 'beginPath' },
                { op: 'moveTo', x: 0, y: 0 },
                { op: 'lineTo', x: 20, y: 0 },
                { op: 'lineTo', x: 20, y: 10 },
                { op: 'lineTo', x: 0, y: 10 },
                { op: 'closePath' }
            ]);
        });

        test('aman terhadap context null atau koordinat kurang dari 6', () => {
            const { ctx } = createRecordingCanvasContext();
            expect(() => SiteplanTargetOverlay.tracePolygonPath(null, [0, 0, 10, 0, 10, 10])).not.toThrow();
            SiteplanTargetOverlay.tracePolygonPath(ctx, [0, 0, 10, 10]);
            expect(ctx.beginPath).not.toHaveBeenCalled();
        });
    });

    describe('createOverlayShape', () => {
        test('membuat Konva.Shape dengan atribut standar dan menjalankan sceneFunc 2-pass saat gapBridge > 0', () => {
            const polygons = [
                [0, 0, 20, 0, 20, 20, 0, 20],
                [22, 0, 42, 0, 42, 20, 22, 20]
            ];

            const shape = SiteplanTargetOverlay.createOverlayShape(Konva, polygons, {
                strokeColor: '#123456',
                borderWidth: 3,
                gapBridge: 2.5
            });

            expect(shape.attrs.id).toBe('siteplan-target-border-overlay');
            expect(shape.attrs.name).toBe('siteplan-target-border-shape');
            expect(shape.attrs.listening).toBe(false);
            expect(shape.attrs.perfectDrawEnabled).toBe(false);
            expect(typeof shape.attrs.sceneFunc).toBe('function');

            const { ctx, operations } = createRecordingCanvasContext();
            // Simulasikan wrapper Konva.SceneContext yang memiliki _context
            shape.attrs.sceneFunc({ _context: ctx });

            expect(ctx.save).toHaveBeenCalledTimes(1);
            expect(ctx.restore).toHaveBeenCalledTimes(1);
            expect(operations[0]).toEqual({ op: 'save' });
            expect(operations[operations.length - 1]).toEqual({ op: 'restore' });

            const pass1Fills = operations.filter((item) => item.op === 'fill' && item.globalCompositeOperation === 'source-over');
            const pass1Strokes = operations.filter((item) => item.op === 'stroke' && item.globalCompositeOperation === 'source-over');
            expect(pass1Fills).toHaveLength(2);
            expect(pass1Strokes).toHaveLength(2);
            pass1Strokes.forEach((entry) => {
                expect(entry.strokeStyle).toBe('#123456');
                expect(entry.lineWidth).toBe(11); // 2 * (3 + 2.5)
                expect(entry.lineJoin).toBe('round');
                expect(entry.lineCap).toBe('round');
            });

            const pass2Fills = operations.filter((item) => item.op === 'fill' && item.globalCompositeOperation === 'destination-out');
            const pass2Strokes = operations.filter((item) => item.op === 'stroke' && item.globalCompositeOperation === 'destination-out');
            expect(pass2Fills).toHaveLength(2);
            expect(pass2Strokes).toHaveLength(2);
            pass2Strokes.forEach((entry) => {
                expect(entry.strokeStyle).toBe('#000000');
                expect(entry.lineWidth).toBe(5); // 2 * 2.5
                expect(entry.lineJoin).toBe('round');
                expect(entry.lineCap).toBe('round');
            });
        });

        test('pada Pass 2 saat gapBridge === 0 hanya memanggil fill tanpa stroke', () => {
            const polygons = [
                [0, 0, 20, 0, 20, 20, 0, 20],
                [30, 0, 50, 0, 50, 20, 30, 20]
            ];

            const shape = SiteplanTargetOverlay.createOverlayShape(Konva, polygons, {
                borderWidth: 2.5,
                gapBridge: 0
            });

            const { ctx, operations } = createRecordingCanvasContext();
            shape.attrs.sceneFunc(ctx);

            expect(ctx.save).toHaveBeenCalledTimes(1);
            expect(ctx.restore).toHaveBeenCalledTimes(1);

            const pass1Fills = operations.filter((item) => item.op === 'fill' && item.globalCompositeOperation === 'source-over');
            const pass1Strokes = operations.filter((item) => item.op === 'stroke' && item.globalCompositeOperation === 'source-over');
            expect(pass1Fills).toHaveLength(2);
            expect(pass1Strokes).toHaveLength(2);
            expect(pass1Strokes[0].lineWidth).toBe(5); // 2 * (2.5 + 0)

            const pass2Fills = operations.filter((item) => item.op === 'fill' && item.globalCompositeOperation === 'destination-out');
            const pass2Strokes = operations.filter((item) => item.op === 'stroke' && item.globalCompositeOperation === 'destination-out');
            expect(pass2Fills).toHaveLength(2);
            expect(pass2Strokes).toHaveLength(0);
        });

        test('tidak memanggil save/restore ketika tidak ada poligon valid', () => {
            const shape = SiteplanTargetOverlay.createOverlayShape(Konva, [[0, 0, 10, 10]]);
            const { ctx } = createRecordingCanvasContext();
            shape.attrs.sceneFunc({ _context: ctx });

            expect(ctx.save).not.toHaveBeenCalled();
            expect(ctx.restore).not.toHaveBeenCalled();
            expect(shape.getSelfRect()).toEqual({ x: 0, y: 0, width: 0, height: 0 });
        });
    });

    describe('buildOverlayShapes', () => {
        test('memfilter item dengan isBaseVisibleCallback dan membangun 1 shape gabungan pada layer', () => {
            const layer = new MockLayer();
            const existing = new MockShape({ id: 'stale' });
            layer.add(existing);

            const items = [
                { id_kavling: 101, points: [0, 0, 20, 0, 20, 20, 0, 20] },
                { idKavling: 102, points: '25,0,45,0,45,20,25,20' },
                { id_kavling: 103, points: [50, 0, 70, 0, 70, 20, 50, 20] },
                { id_kavling: 104, points: [0, 0, 10, 10] } // < 6 titik
            ];

            const visibleMap = {
                kav101: true,
                kav102: false,
                kav103: true,
                kav104: true
            };
            const isVisibleCb = jest.fn((targetId) => Boolean(visibleMap[targetId]));

            const shape = SiteplanTargetOverlay.buildOverlayShapes(
                Konva,
                layer,
                items,
                isVisibleCb,
                { borderWidth: 3, gapBridge: 2 }
            );

            expect(existing.destroyed).toBe(true);
            expect(shape).not.toBeNull();
            expect(layer.children).toHaveLength(1);
            expect(layer.children[0]).toBe(shape);
            expect(layer.batchDrawCalls).toBe(2); // clearOverlay + buildOverlayShapes
            expect(isVisibleCb).toHaveBeenCalledWith('kav101');
            expect(isVisibleCb).toHaveBeenCalledWith('kav102');
            expect(isVisibleCb).toHaveBeenCalledWith('kav103');

            // Bounds hanya dari kav101 (0..20) dan kav103 (50..70) dengan padding 3 + 2 = 5
            expect(shape.getSelfRect()).toEqual({
                x: -5,
                y: -5,
                width: 80,
                height: 30
            });
        });

        test('membersihkan layer dan mengembalikan null saat item kosong atau semua ter-hide', () => {
            const layer = new MockLayer();
            const items = [
                { id_kavling: 101, points: [0, 0, 20, 0, 20, 20, 0, 20] }
            ];

            SiteplanTargetOverlay.buildOverlayShapes(Konva, layer, items, () => true);
            expect(layer.children).toHaveLength(1);

            const hiddenResult = SiteplanTargetOverlay.buildOverlayShapes(Konva, layer, items, () => false);
            expect(hiddenResult).toBeNull();
            expect(layer.children).toHaveLength(0);
            expect(layer.drawn).toBe(true);

            SiteplanTargetOverlay.buildOverlayShapes(Konva, layer, items);
            expect(layer.children).toHaveLength(1);

            const emptyResult = SiteplanTargetOverlay.buildOverlayShapes(Konva, layer, []);
            expect(emptyResult).toBeNull();
            expect(layer.children).toHaveLength(0);
        });

        test('mengembalikan null jika Konva atau layer tidak tersedia', () => {
            expect(SiteplanTargetOverlay.buildOverlayShapes(null, new MockLayer(), [])).toBeNull();
            expect(SiteplanTargetOverlay.buildOverlayShapes(Konva, null, [])).toBeNull();
        });
    });

    describe('clearOverlay', () => {
        test('memanggil destroyChildren dan batchDraw pada layer dan aman saat layer null', () => {
            const layer = new MockLayer();
            const child = new MockShape({ id: 'test' });
            layer.add(child);

            SiteplanTargetOverlay.clearOverlay(layer);

            expect(child.destroyed).toBe(true);
            expect(layer.children).toHaveLength(0);
            expect(layer.destroyChildrenCalls).toBe(1);
            expect(layer.batchDrawCalls).toBe(1);
            expect(() => SiteplanTargetOverlay.clearOverlay(null)).not.toThrow();
        });
    });

    describe('resolveTargetKerjaUrgensiStyle', () => {
        test('mengembalikan warna fallback, configName, strokeWidth default 3, dash default [10, 7], dan priorityOrder sesuai urgensi', () => {
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('rendah')).toEqual({
                urgensi: 'rendah',
                configName: 'Target Kerja Rendah',
                color: '#10b981',
                strokeColor: '#10b981',
                strokeWidth: 3,
                borderWidth: 3,
                dash: [10, 7],
                priorityOrder: 1
            });
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('normal')).toEqual({
                urgensi: 'normal',
                configName: 'Target Kerja Normal',
                color: '#2563eb',
                strokeColor: '#2563eb',
                strokeWidth: 3,
                borderWidth: 3,
                dash: [10, 7],
                priorityOrder: 2
            });
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('  TINGGI  ')).toEqual({
                urgensi: 'tinggi',
                configName: 'Target Kerja Tinggi',
                color: '#f97316',
                strokeColor: '#f97316',
                strokeWidth: 3,
                borderWidth: 3,
                dash: [10, 7],
                priorityOrder: 3
            });
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('Urgent')).toEqual({
                urgensi: 'urgent',
                configName: 'Target Kerja Urgent',
                color: '#ea5455',
                strokeColor: '#ea5455',
                strokeWidth: 3,
                borderWidth: 3,
                dash: [10, 7],
                priorityOrder: 4
            });
            // Fallback unknown/null ke normal
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('tidak-dikenal').urgensi).toBe('normal');
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle(null).urgensi).toBe('normal');
        });

        test('membaca custom fill/stroke dan strokeWidth positif dari conf (config_shape)', () => {
            const conf = {
                'Target Kerja Urgent': { fill: '#b91c1c', strokeWidth: '4.5' },
                'Target Kerja Tinggi': { fill: '', stroke: '#c2410c', strokeWidth: 0 },
                'Target Kerja Rendah': { fill: '#047857', strokeWidth: -2 }
            };

            const urgent = SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('urgent', conf);
            expect(urgent.strokeColor).toBe('#b91c1c');
            expect(urgent.color).toBe('#b91c1c');
            expect(urgent.strokeWidth).toBe(4.5);
            expect(urgent.borderWidth).toBe(4.5);
            expect(urgent.priorityOrder).toBe(4);

            const tinggi = SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('tinggi', conf);
            expect(tinggi.strokeColor).toBe('#c2410c');
            expect(tinggi.strokeWidth).toBe(3); // strokeWidth 0 -> fallback 3

            const rendah = SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('rendah', conf);
            expect(rendah.strokeColor).toBe('#047857');
            expect(rendah.strokeWidth).toBe(3); // strokeWidth negatif -> fallback 3
        });

        test('memparsing custom dashed dari conf (CSV/spasi/array) dan fallback ke [10, 7] jika kosong/invalid', () => {
            const conf = {
                'Target Kerja Urgent': { fill: '#ea5455', dashed: '14,6' },
                'Target Kerja Tinggi': { fill: '#f97316', dashed: '12 8' },
                'Target Kerja Normal': { fill: '#2563eb', dashed: [8, 4] },
                'Target Kerja Rendah': { fill: '#10b981', dashed: 'invalid,-3,0' }
            };

            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('urgent', conf).dash).toEqual([14, 6]);
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('tinggi', conf).dash).toEqual([12, 8]);
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('normal', conf).dash).toEqual([8, 4]);
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('rendah', conf).dash).toEqual([10, 7]);
            expect(SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle('urgent', { 'Target Kerja Urgent': { dashed: '' } }).dash).toEqual([10, 7]);
        });
    });

    describe('createOverlayShape (custom id/name & isolateComposite)', () => {
        afterEach(() => {
            jest.restoreAllMocks();
        });

        test('menerima opsi shapeId dan shapeName kustom', () => {
            const shape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[0, 0, 20, 0, 20, 20, 0, 20]],
                {
                    shapeId: 'target-kerja-custom-1',
                    shapeName: 'target-kerja-shape'
                }
            );

            expect(shape.attrs.id).toBe('target-kerja-custom-1');
            expect(shape.attrs.name).toBe('target-kerja-shape');
        });

        test('isolateComposite: true merender Pass 1 & Pass 2 pada offscreen canvas lalu drawImage source-over tanpa destination-out di context utama', () => {
            const offscreenCreated = [];
            const originalCreateElement = document.createElement.bind(document);
            jest.spyOn(document, 'createElement').mockImplementation((tagName) => {
                if (String(tagName).toLowerCase() === 'canvas') {
                    const recorder = createRecordingCanvasContext();
                    const mockCanvas = {
                        width: 0,
                        height: 0,
                        getContext: jest.fn((type) => (type === '2d' ? recorder.ctx : null)),
                        _recorder: recorder
                    };
                    offscreenCreated.push(mockCanvas);
                    return mockCanvas;
                }
                return originalCreateElement(tagName);
            });

            const polygons = [
                [10, 20, 30, 20, 30, 40, 10, 40],
                [32, 20, 52, 20, 52, 40, 32, 40]
            ];

            const shape = SiteplanTargetOverlay.createOverlayShape(Konva, polygons, {
                shapeId: 'tk-iso-1',
                shapeName: 'siteplan-target-kerja-border-shape',
                strokeColor: '#ea5455',
                borderWidth: 3,
                gapBridge: 2,
                isolateComposite: true
            });

            // Bounds: minX=10, minY=20, maxX=52, maxY=40, pad=5 -> { x: 5, y: 15, width: 52, height: 30 }
            const mainRecorder = createRecordingCanvasContext();
            shape.attrs.sceneFunc({ _context: mainRecorder.ctx });

            expect(offscreenCreated).toHaveLength(1);
            const offCanvas = offscreenCreated[0];
            expect(offCanvas.width).toBe(52);
            expect(offCanvas.height).toBe(30);

            const offOps = offCanvas._recorder.operations;
            expect(offOps.some((op) => op.op === 'translate' && op.x === -5 && op.y === -15)).toBe(true);
            expect(offOps.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'source-over')).toHaveLength(2);
            expect(offOps.filter((op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over')).toHaveLength(2);
            expect(offOps.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'destination-out')).toHaveLength(2);
            expect(offOps.filter((op) => op.op === 'stroke' && op.globalCompositeOperation === 'destination-out')).toHaveLength(2);

            // Context layer utama HANYA menerima drawImage dengan source-over, TANPA destination-out!
            const mainDestOut = mainRecorder.operations.filter((op) => op.globalCompositeOperation === 'destination-out');
            expect(mainDestOut).toHaveLength(0);
            expect(mainRecorder.ctx.drawImage).toHaveBeenCalledTimes(1);
            expect(mainRecorder.ctx.drawImage).toHaveBeenCalledWith(offCanvas, 5, 15);
            const drawOp = mainRecorder.operations.find((op) => op.op === 'drawImage');
            expect(drawOp.globalCompositeOperation).toBe('source-over');

            // Pemanggilan kedua menggunakan offscreen canvas yang sudah di-cache tanpa membuat canvas baru
            shape.attrs.sceneFunc({ _context: mainRecorder.ctx });
            expect(offscreenCreated).toHaveLength(1);
            expect(mainRecorder.ctx.drawImage).toHaveBeenCalledTimes(2);
        });

        test('isolateComposite: true fallback aman ke nativeContext ketika offscreen canvas 2d tidak tersedia', () => {
            const originalCreateElement = document.createElement.bind(document);
            jest.spyOn(document, 'createElement').mockImplementation((tagName) => {
                if (String(tagName).toLowerCase() === 'canvas') {
                    return { width: 0, height: 0, getContext: jest.fn(() => null) };
                }
                return originalCreateElement(tagName);
            });

            const shape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[0, 0, 20, 0, 20, 20, 0, 20]],
                { strokeColor: '#2563eb', borderWidth: 3, gapBridge: 2, isolateComposite: true }
            );

            const mainRecorder = createRecordingCanvasContext();
            expect(() => shape.attrs.sceneFunc({ _context: mainRecorder.ctx })).not.toThrow();
            expect(mainRecorder.ctx.drawImage).not.toHaveBeenCalled();
            expect(mainRecorder.operations.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'source-over')).toHaveLength(1);
            expect(mainRecorder.operations.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'destination-out')).toHaveLength(1);
        });
    });

    describe('buildMultiOverlayShapes', () => {
        afterEach(() => {
            jest.restoreAllMocks();
        });

        test('membangun 3 overlay terisolasi terurut dari prioritas rendah ke urgent dengan filter visibility', () => {
            const offscreenCreated = [];
            const originalCreateElement = document.createElement.bind(document);
            jest.spyOn(document, 'createElement').mockImplementation((tagName) => {
                if (String(tagName).toLowerCase() === 'canvas') {
                    const recorder = createRecordingCanvasContext();
                    const mockCanvas = {
                        width: 0,
                        height: 0,
                        getContext: jest.fn((type) => (type === '2d' ? recorder.ctx : null)),
                        _recorder: recorder
                    };
                    offscreenCreated.push(mockCanvas);
                    return mockCanvas;
                }
                return originalCreateElement(tagName);
            });

            const layer = new MockLayer();
            const stale = new MockShape({ id: 'old-tk' });
            layer.add(stale);

            const visibleMap = {
                kav1: true,
                kav2: false,
                kav3: true,
                kav4: true,
                kav5: true
            };
            const isVisibleCb = jest.fn((targetId) => Boolean(visibleMap[targetId]));

            // Sengaja dikirim tidak urut untuk menguji sorting berdasarkan priorityOrder
            const groups = [
                {
                    id: 30,
                    priorityOrder: 4, // urgent -> paling atas (index terakhir)
                    strokeColor: '#ea5455',
                    borderWidth: 4,
                    items: [
                        { id_kavling: 4, points: [20, 0, 40, 0, 40, 20, 20, 20] }
                    ]
                },
                {
                    id: 10,
                    priorityOrder: 1, // rendah -> paling bawah (index 0)
                    strokeColor: '#10b981',
                    borderWidth: 3,
                    items: [
                        { id_kavling: 1, points: [0, 0, 20, 0, 20, 20, 0, 20] },
                        { id_kavling: 2, points: [100, 0, 120, 0, 120, 20, 100, 20] } // hidden!
                    ]
                },
                {
                    id: 20,
                    priorityOrder: 3, // tinggi -> tengah (index 1)
                    strokeColor: '#f97316',
                    borderWidth: 3.5,
                    items: [
                        { id_kavling: 3, points: [10, 10, 30, 10, 30, 30, 10, 30] },
                        { id_kavling: 5, points: [30, 10, 50, 10, 50, 30, 30, 30] }
                    ]
                },
                {
                    id: 99,
                    priorityOrder: 2,
                    strokeColor: '#2563eb',
                    borderWidth: 3,
                    items: [
                        { id_kavling: 2, points: [100, 0, 120, 0, 120, 20, 100, 20] } // semua hidden -> diskip
                    ]
                }
            ];

            const shapes = SiteplanTargetOverlay.buildMultiOverlayShapes(
                Konva,
                layer,
                groups,
                isVisibleCb,
                { gapBridge: 2 }
            );

            expect(stale.destroyed).toBe(true);
            expect(shapes).toHaveLength(3);
            expect(layer.children).toHaveLength(3);
            expect(layer.children.map((s) => s.attrs.id)).toEqual([
                'siteplan-target-kerja-overlay-10',
                'siteplan-target-kerja-overlay-20',
                'siteplan-target-kerja-overlay-30'
            ]);
            expect(layer.batchDrawCalls).toBe(2); // clearOverlay + buildMultiOverlayShapes

            // Render ketiga shape secara berurutan pada layer context utama yang sama
            const sharedLayerRecorder = createRecordingCanvasContext();
            layer.children.forEach((shape) => {
                shape.attrs.sceneFunc({ _context: sharedLayerRecorder.ctx });
            });

            // Masing-masing group merender 2 lapis offscreen (white halo + dashed color), dan layer utama TIDAK pernah menjalankan destination-out
            expect(offscreenCreated).toHaveLength(6);
            expect(sharedLayerRecorder.ctx.drawImage).toHaveBeenCalledTimes(6);
            expect(sharedLayerRecorder.operations.filter((op) => op.globalCompositeOperation === 'destination-out')).toHaveLength(0);

            // Verifikasi lapis 1 (casing putih) dan lapis 2 (garis putus-putus warna urgensi) sesuai urutan prioritas rendah -> tinggi -> urgent
            const haloColors = [offscreenCreated[0], offscreenCreated[2], offscreenCreated[4]].map((c) => {
                const fillOp = c._recorder.operations.find((op) => op.op === 'fill' && op.globalCompositeOperation === 'source-over');
                return fillOp ? fillOp.fillStyle : null;
            });
            expect(haloColors).toEqual(['#ffffff', '#ffffff', '#ffffff']);

            const dashedColors = [offscreenCreated[1], offscreenCreated[3], offscreenCreated[5]].map((c) => {
                const strokeOp = c._recorder.operations.find((op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over');
                return strokeOp ? strokeOp.strokeStyle : null;
            });
            expect(dashedColors).toEqual(['#10b981', '#f97316', '#ea5455']);
            expect(layer.children.every((s) => s._tkAnimated === true)).toBe(true);
        });

        test('mengembalikan [] dan membersihkan layer saat groups kosong atau Konva/layer null', () => {
            const layer = new MockLayer();
            layer.add(new MockShape({ id: 'existing' }));

            expect(SiteplanTargetOverlay.buildMultiOverlayShapes(Konva, layer, [])).toEqual([]);
            expect(layer.children).toHaveLength(0);
            expect(SiteplanTargetOverlay.buildMultiOverlayShapes(null, layer, [])).toEqual([]);
            expect(SiteplanTargetOverlay.buildMultiOverlayShapes(Konva, null, [])).toEqual([]);
        });
    });

    describe('createOverlayShape (Opsi 1: whiteHalo + animated dashed + zoom-adaptive)', () => {
        afterEach(() => {
            jest.restoreAllMocks();
        });

        function mockOffscreenCanvasFactory() {
            const created = [];
            const originalCreateElement = document.createElement.bind(document);
            jest.spyOn(document, 'createElement').mockImplementation((tagName) => {
                if (String(tagName).toLowerCase() === 'canvas') {
                    const recorder = createRecordingCanvasContext();
                    const mockCanvas = {
                        width: 0,
                        height: 0,
                        getContext: jest.fn((type) => (type === '2d' ? recorder.ctx : null)),
                        _recorder: recorder
                    };
                    created.push(mockCanvas);
                    return mockCanvas;
                }
                return originalCreateElement(tagName);
            });
            return created;
        }

        test('merender 2 lapis offscreen (casing putih + garis putus-putus bergerak), Pass 2 reset dash solid, dan komposit source-over tanpa destination-out di layer utama', () => {
            const offscreenCreated = mockOffscreenCanvasFactory();
            const polygons = [
                [10, 20, 30, 20, 30, 40, 10, 40],
                [32, 20, 52, 20, 52, 40, 32, 40]
            ];

            const shape = SiteplanTargetOverlay.createOverlayShape(Konva, polygons, {
                shapeId: 'tk-opt1',
                shapeName: 'siteplan-target-kerja-border-shape',
                strokeColor: '#ea5455',
                borderWidth: 3,
                gapBridge: 2,
                isolateComposite: true,
                whiteHalo: true,
                haloWidth: 1.8,
                dash: [10, 7],
                animated: true,
                minScreenBorderWidth: 3.5
            });

            expect(shape._tkAnimated).toBe(true);
            shape.setAttr('dashOffset', 12);

            const mainRecorder = createRecordingCanvasContext();
            shape.attrs.sceneFunc({ _context: mainRecorder.ctx }, shape);

            // 2 offscreen canvas: [0] white halo, [1] dashed color
            expect(offscreenCreated).toHaveLength(2);
            const haloCanvas = offscreenCreated[0];
            const dashCanvas = offscreenCreated[1];

            // Lapis 1: casing putih perimeter luar menyatu
            const haloPass1Fills = haloCanvas._recorder.operations.filter(
                (op) => op.op === 'fill' && op.globalCompositeOperation === 'source-over'
            );
            const haloPass1Strokes = haloCanvas._recorder.operations.filter(
                (op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over'
            );
            const haloPass2DestOut = haloCanvas._recorder.operations.filter(
                (op) => op.globalCompositeOperation === 'destination-out'
            );
            expect(haloPass1Fills).toHaveLength(2);
            expect(haloPass1Strokes).toHaveLength(2);
            expect(haloPass1Fills[0].fillStyle).toBe('#ffffff');
            // effectiveBorderWidth = max(3, 3.5/1) = 3.5, effectiveHalo = 1.8, gapBridge = 2 -> 2 * (3.5 + 1.8 + 2) = 14.6
            expect(haloPass1Strokes[0].lineWidth).toBeCloseTo(14.6, 5);
            expect(haloPass2DestOut.length).toBeGreaterThan(0);

            // Lapis 2: garis putus-putus warna urgensi (Pass 1 stroke ONLY, Pass 2 reset setLineDash([]))
            const dashOps = dashCanvas._recorder.operations;
            const dashPass1Fills = dashOps.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'source-over');
            const dashPass1Strokes = dashOps.filter((op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over');
            const dashPass2Fills = dashOps.filter((op) => op.op === 'fill' && op.globalCompositeOperation === 'destination-out');
            const dashPass2Strokes = dashOps.filter((op) => op.op === 'stroke' && op.globalCompositeOperation === 'destination-out');

            expect(dashPass1Fills).toHaveLength(0); // JANGAN ctx.fill() pada Pass 1 dashed!
            expect(dashPass1Strokes).toHaveLength(2);
            expect(dashPass1Strokes[0].strokeStyle).toBe('#ea5455');
            expect(dashPass1Strokes[0].lineCap).toBe('butt');
            expect(dashPass1Strokes[0].lineDash).toEqual([10, 7]);
            expect(dashPass1Strokes[0].lineDashOffset).toBe(-12);

            expect(dashPass2Fills).toHaveLength(2);
            expect(dashPass2Strokes).toHaveLength(2);
            expect(dashPass2Fills[0].lineDash).toEqual([]); // Pass 2 wajib solid!
            expect(dashPass2Strokes[0].lineDash).toEqual([]);
            expect(dashCanvas._recorder.ctx.setLineDash).toHaveBeenCalledWith([10, 7]);
            expect(dashCanvas._recorder.ctx.setLineDash).toHaveBeenCalledWith([]);

            // Main layer context: drawImage 2x (halo dulu, lalu dash), keduanya source-over, 0 destination-out
            expect(mainRecorder.operations.filter((op) => op.globalCompositeOperation === 'destination-out')).toHaveLength(0);
            expect(mainRecorder.ctx.drawImage).toHaveBeenCalledTimes(2);
            const drawOps = mainRecorder.operations.filter((op) => op.op === 'drawImage');
            expect(drawOps[0].image).toBe(haloCanvas);
            expect(drawOps[0].globalCompositeOperation).toBe('source-over');
            expect(drawOps[1].image).toBe(dashCanvas);
            expect(drawOps[1].globalCompositeOperation).toBe('source-over');

            // Frame animasi berikutnya: white halo di-cache (tidak createElement baru), dash canvas di-reuse via clearRect + offset baru
            shape.setAttr('dashOffset', 25);
            shape.attrs.sceneFunc({ _context: mainRecorder.ctx }, shape);
            expect(offscreenCreated).toHaveLength(2);
            expect(dashCanvas._recorder.ctx.clearRect).toHaveBeenCalledTimes(2);
            const latestDashStroke = dashCanvas._recorder.operations
                .filter((op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over')
                .pop();
            expect(latestDashStroke.lineDashOffset).toBe(-25);
        });

        test('menyesuaikan ketebalan border, halo, dan pola dash secara adaptif terhadap skala zoom stage', () => {
            const offscreenCreated = mockOffscreenCanvasFactory();
            const shape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[0, 0, 40, 0, 40, 40, 0, 40]],
                {
                    strokeColor: '#2563eb',
                    borderWidth: 3,
                    gapBridge: 2,
                    whiteHalo: true,
                    haloWidth: 1.8,
                    dash: [10, 7],
                    animated: true,
                    minScreenBorderWidth: 3.5
                }
            );

            // Simulasikan zoom-out 0.5x
            shape._stage = { scaleX: () => 0.5 };
            shape.setAttr('dashOffset', 6);
            const mainRecorder = createRecordingCanvasContext();
            shape.attrs.sceneFunc({ _context: mainRecorder.ctx }, shape);

            const dashCanvas = offscreenCreated[1];
            const dashStroke = dashCanvas._recorder.operations.find(
                (op) => op.op === 'stroke' && op.globalCompositeOperation === 'source-over'
            );
            // effectiveBorderWidth = min(10.5, max(3, 3.5/0.5)) = 7 -> outerLineWidth = 2 * (7 + 2) = 18
            expect(dashStroke.lineWidth).toBeCloseTo(18, 5);
            // dashScale = 1 / 0.5 = 2 -> dash = [20, 14], lineDashOffset = -(6 * 2) = -12
            expect(dashStroke.lineDash).toEqual([20, 14]);
            expect(dashStroke.lineDashOffset).toBe(-12);
        });

        test('fallback aman tanpa throw ketika offscreen canvas 2d tidak tersedia pada mode whiteHalo + dash', () => {
            const originalCreateElement = document.createElement.bind(document);
            jest.spyOn(document, 'createElement').mockImplementation((tagName) => {
                if (String(tagName).toLowerCase() === 'canvas') {
                    return { width: 0, height: 0, getContext: jest.fn(() => null) };
                }
                return originalCreateElement(tagName);
            });

            const shape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[0, 0, 20, 0, 20, 20, 0, 20]],
                {
                    strokeColor: '#f97316',
                    borderWidth: 3,
                    gapBridge: 2,
                    whiteHalo: true,
                    dash: [10, 7],
                    animated: true,
                    minScreenBorderWidth: 3.5
                }
            );

            const mainRecorder = createRecordingCanvasContext();
            expect(() => shape.attrs.sceneFunc({ _context: mainRecorder.ctx }, shape)).not.toThrow();
            expect(mainRecorder.ctx.drawImage).not.toHaveBeenCalled();
            expect(mainRecorder.ctx.setLineDash).toHaveBeenCalledWith([10, 7]);
            expect(mainRecorder.ctx.setLineDash).toHaveBeenCalledWith([]);
        });
    });

    describe('createTargetKerjaAnimation', () => {
        test('mengelola start/stop, throttle 24 FPS, memperbarui dashOffset pada shape animasi, dan auto-stop saat layer kosong', () => {
            const layer = new MockLayer();
            const animShape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[0, 0, 20, 0, 20, 20, 0, 20]],
                { strokeColor: '#ea5455', dash: [10, 7], animated: true, whiteHalo: true }
            );
            const staticShape = SiteplanTargetOverlay.createOverlayShape(
                Konva,
                [[30, 0, 50, 0, 50, 20, 30, 20]],
                { strokeColor: '#000000', animated: false }
            );
            layer.add(animShape, staticShape);

            const controller = SiteplanTargetOverlay.createTargetKerjaAnimation(Konva, layer, {
                fps: 24,
                speedPxPerSec: 24
            });

            expect(controller.isRunning()).toBe(false);
            controller.start();
            expect(controller.isRunning()).toBe(true);

            // Frame 1 di t = 1000ms -> offset = 24
            const res1 = controller._anim.func({ time: 1000 });
            expect(res1).not.toBe(false);
            expect(animShape._tkDashOffset).toBeCloseTo(24, 5);
            expect(animShape.getAttr('dashOffset')).toBeCloseTo(24, 5);
            expect(staticShape._tkDashOffset).toBeUndefined();

            // Frame terlalu cepat (selisih 10ms < 41.67ms) -> di-throttle (return false)
            const resThrottled = controller._anim.func({ time: 1010 });
            expect(resThrottled).toBe(false);
            expect(animShape._tkDashOffset).toBeCloseTo(24, 5);

            // Frame berikutnya (selisih 50ms >= 41.67ms) -> offset = (1050 / 1000) * 24 = 25.2
            const res2 = controller._anim.func({ time: 1050 });
            expect(res2).not.toBe(false);
            expect(animShape._tkDashOffset).toBeCloseTo(25.2, 5);
            expect(animShape.getAttr('dashOffset')).toBeCloseTo(25.2, 5);

            // Kosongkan layer -> auto-stop saat frame berikutnya dipanggil (0 CPU idle)
            layer.destroyChildren();
            const resEmpty = controller._anim.func({ time: 1100 });
            expect(resEmpty).toBe(false);
            expect(controller.isRunning()).toBe(false);

            // stop() manual aman
            controller.start();
            expect(controller.isRunning()).toBe(true);
            controller.stop();
            expect(controller.isRunning()).toBe(false);
        });

        test('mengembalikan controller no-op yang aman ketika Konva.Animation atau layer tidak tersedia', () => {
            const noop1 = SiteplanTargetOverlay.createTargetKerjaAnimation(null, new MockLayer());
            const noop2 = SiteplanTargetOverlay.createTargetKerjaAnimation(Konva, null);
            expect(() => noop1.start()).not.toThrow();
            expect(() => noop1.stop()).not.toThrow();
            expect(noop1.isRunning()).toBe(false);
            expect(noop2.isRunning()).toBe(false);
        });
    });
});
