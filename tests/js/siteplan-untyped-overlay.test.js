const SiteplanUntypedOverlay = require('../../public/assets/js/siteplan/untyped-overlay.js');

class MockNode {
    constructor(attrs) {
        this.attrs = Object.assign({}, attrs);
        this.children = [];
    }

    add(...children) {
        this.children.push(...children);
        return this;
    }

    destroy() {
        this.destroyed = true;
    }
}

class MockLine extends MockNode {}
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

const mockAnimationSpy = jest.fn();

const Konva = {
    Line: MockLine,
    Shape: MockShape,
    Layer: MockLayer,
    Animation: mockAnimationSpy
};

describe('SiteplanUntypedOverlay', () => {
    beforeEach(() => {
        mockAnimationSpy.mockClear();
    });

    describe('Constants & UMD Export', () => {
        test('mengekspor konstanta visual default dan terdaftar di globalThis', () => {
            expect(SiteplanUntypedOverlay.BORDER_COLOR).toBe('#d97706');
            expect(SiteplanUntypedOverlay.BORDER_DASH).toEqual([5, 4]);
            expect(SiteplanUntypedOverlay.BORDER_WIDTH).toBe(1.5);
            expect(SiteplanUntypedOverlay.BADGE_RADIUS).toBe(7);
            expect(SiteplanUntypedOverlay.BADGE_FILL).toBe('#d97706');
            expect(SiteplanUntypedOverlay.BADGE_STROKE).toBe('#ffffff');
            expect(SiteplanUntypedOverlay.BADGE_STROKE_WIDTH).toBe(1.5);
            expect(globalThis.SiteplanUntypedOverlay).toBe(SiteplanUntypedOverlay);
        });
    });

    describe('parsePoints', () => {
        test('menormalisasi array flat, nested, CSV, dan JSON string', () => {
            expect(SiteplanUntypedOverlay.parsePoints([0, 0, 20, 0, 20, 20])).toEqual([0, 0, 20, 0, 20, 20]);
            expect(SiteplanUntypedOverlay.parsePoints([[0, 0], [20, 0], [20, 20], [0, 20]])).toEqual([0, 0, 20, 0, 20, 20, 0, 20]);
            expect(SiteplanUntypedOverlay.parsePoints('10,20,30,20,30,40')).toEqual([10, 20, 30, 20, 30, 40]);
            expect(SiteplanUntypedOverlay.parsePoints('[10, 20, 30, 20, 30, 40]')).toEqual([10, 20, 30, 20, 30, 40]);
        });

        test('membuang elemen ganjil terakhir dan mengembalikan [] untuk input invalid', () => {
            expect(SiteplanUntypedOverlay.parsePoints([1, 2, 3, 4, 5])).toEqual([1, 2, 3, 4]);
            expect(SiteplanUntypedOverlay.parsePoints('')).toEqual([]);
            expect(SiteplanUntypedOverlay.parsePoints('abc')).toEqual([]);
            expect(SiteplanUntypedOverlay.parsePoints(null)).toEqual([]);
            expect(SiteplanUntypedOverlay.parsePoints(undefined)).toEqual([]);
        });
    });

    describe('calculateCentroid', () => {
        test('menghitung centroid poligon dari array atau string', () => {
            expect(SiteplanUntypedOverlay.calculateCentroid([0, 0, 20, 0, 20, 20, 0, 20])).toEqual({ x: 10, y: 10 });
            expect(SiteplanUntypedOverlay.calculateCentroid('10,20,30,20,30,40,10,40')).toEqual({ x: 20, y: 30 });
        });

        test('mengembalikan { x: 0, y: 0 } untuk input kosong atau invalid', () => {
            expect(SiteplanUntypedOverlay.calculateCentroid([])).toEqual({ x: 0, y: 0 });
            expect(SiteplanUntypedOverlay.calculateCentroid(null)).toEqual({ x: 0, y: 0 });
            expect(SiteplanUntypedOverlay.calculateCentroid('invalid')).toEqual({ x: 0, y: 0 });
        });
    });

    describe('resolveBadgePosition', () => {
        test('menggunakan centroid tepat saat hasActiveTiket false', () => {
            const pos = SiteplanUntypedOverlay.resolveBadgePosition({ x: 50, y: 60 }, false, [0, 0, 100, 0, 100, 120, 0, 120]);
            expect(pos).toEqual({ x: 50, y: 60 });
        });

        test('menggeser badge menjauhi centroid saat hasActiveTiket true agar tidak menumpuk badge !', () => {
            const largePolygon = [0, 0, 100, 0, 100, 100, 0, 100];
            const pos = SiteplanUntypedOverlay.resolveBadgePosition({ x: 50, y: 50 }, true, largePolygon);
            expect(pos).toEqual({ x: 61, y: 39 });
        });

        test('melakukan clamp agar badge tetap berada di dalam bounding box poligon kecil', () => {
            const smallPolygon = [0, 0, 20, 0, 20, 20, 0, 20];
            const pos = SiteplanUntypedOverlay.resolveBadgePosition({ x: 10, y: 10 }, true, smallPolygon);
            expect(pos.x).toBeGreaterThan(10);
            expect(pos.x).toBeLessThanOrEqual(20);
            expect(pos.y).toBeGreaterThanOrEqual(0);
            expect(pos.y).toBeLessThan(10);
        });

        test('tetap menggeser dengan offset default bila points tidak tersedia', () => {
            expect(SiteplanUntypedOverlay.resolveBadgePosition({ x: 20, y: 30 }, true)).toEqual({ x: 31, y: 19 });
        });
    });

    describe('createDashBorderShape', () => {
        test('membuat Konva.Line border putus-putus amber statis non-listening', () => {
            const border = SiteplanUntypedOverlay.createDashBorderShape(Konva, {
                id_kavling: 42,
                points: '0,0,30,0,30,40,0,40'
            });

            expect(border.attrs.id).toBe('untyped-border-kav42');
            expect(border.attrs.name).toBe('siteplan-untyped-border-shape');
            expect(border.attrs.points).toEqual([0, 0, 30, 0, 30, 40, 0, 40]);
            expect(border.attrs.closed).toBe(true);
            expect(border.attrs.dash).toEqual([5, 4]);
            expect(border.attrs.stroke).toBe('#d97706');
            expect(border.attrs.strokeWidth).toBe(1.5);
            expect(border.attrs.listening).toBe(false);
            expect(border.attrs.perfectDrawEnabled).toBe(false);
            expect(border.targetId).toBe('kav42');
        });

        test('mengembalikan null bila Konva tidak valid', () => {
            expect(SiteplanUntypedOverlay.createDashBorderShape(null, {})).toBeNull();
        });
    });

    describe('createQuestionBadgeShape', () => {
        test('membuat Konva.Shape badge ? statis di centroid saat tidak ada tiket aktif', () => {
            const badge = SiteplanUntypedOverlay.createQuestionBadgeShape(Konva, {
                idKavling: 55,
                points: [0, 0, 40, 0, 40, 40, 0, 40],
                hasActiveTiket: false
            });

            expect(badge.attrs.id).toBe('untyped-badge-kav55');
            expect(badge.attrs.name).toBe('siteplan-untyped-badge-shape');
            expect(badge.attrs.x).toBe(20);
            expect(badge.attrs.y).toBe(20);
            expect(badge.attrs.listening).toBe(false);
            expect(badge.attrs.perfectDrawEnabled).toBe(false);
            expect(typeof badge.attrs.sceneFunc).toBe('function');

            const mockCtx = {
                beginPath: jest.fn(),
                arc: jest.fn(),
                closePath: jest.fn(),
                fill: jest.fn(),
                stroke: jest.fn(),
                fillText: jest.fn()
            };
            badge.attrs.sceneFunc(mockCtx, badge);

            expect(mockCtx.arc).toHaveBeenCalledWith(0, 0, 7, 0, Math.PI * 2, false);
            expect(mockCtx.fill).toHaveBeenCalledTimes(1);
            expect(mockCtx.stroke).toHaveBeenCalledTimes(1);
            expect(mockCtx.fillText).toHaveBeenCalledWith('?', 0, 0.5);
        });

        test('menggeser koordinat badge ? ketika kavling memiliki tiket aktif', () => {
            const badge = SiteplanUntypedOverlay.createQuestionBadgeShape(Konva, {
                id_kavling: 77,
                points: [0, 0, 100, 0, 100, 100, 0, 100],
                active_tiket_id: 99
            });

            expect(badge.attrs.x).toBe(61);
            expect(badge.attrs.y).toBe(39);
            expect(badge.hasActiveTiket).toBe(true);
        });
    });

    describe('clearOverlay', () => {
        test('menghancurkan children dan memanggil batchDraw pada layer serta aman bila layer null', () => {
            const layer = new MockLayer();
            const child = new MockShape({ id: 'old' });
            layer.add(child);

            SiteplanUntypedOverlay.clearOverlay(layer);

            expect(child.destroyed).toBe(true);
            expect(layer.children).toHaveLength(0);
            expect(layer.destroyChildrenCalls).toBe(1);
            expect(layer.batchDrawCalls).toBe(1);
            expect(() => SiteplanUntypedOverlay.clearOverlay(null)).not.toThrow();
        });
    });

    describe('buildOverlayShapes', () => {
        test('hanya membangun overlay statis untuk kavling tanpa id_tipe yang visible tanpa Konva.Animation', () => {
            const layer = new MockLayer();
            const stale = new MockShape({ id: 'stale' });
            layer.add(stale);

            const items = [
                { id_kavling: 101, id_tipe: null, points: [0, 0, 40, 0, 40, 40, 0, 40], hasActiveTiket: false },
                { id_kavling: 102, id_tipe: 0, points: [50, 0, 90, 0, 90, 40, 50, 40], hasActiveTiket: true },
                { id_kavling: 103, id_tipe: '5', points: [100, 0, 140, 0, 140, 40, 100, 40] }, // sudah bertipe -> skip
                { id_kavling: 104, id_tipe: '', points: [150, 0, 190, 0, 190, 40, 150, 40] }, // hidden by filter -> skip
                { id_kavling: 105, id_tipe: null, points: [0, 0, 10, 10] } // < 6 coords -> skip
            ];

            const visibleMap = {
                kav101: true,
                kav102: true,
                kav104: false
            };
            const isVisibleCb = jest.fn((targetId) => Boolean(visibleMap[targetId]));

            const shapes = SiteplanUntypedOverlay.buildOverlayShapes(Konva, layer, items, isVisibleCb);

            expect(stale.destroyed).toBe(true);
            // kav101 & kav102 -> masing-masing 1 border + 1 badge = 4 shapes
            expect(shapes).toHaveLength(4);
            expect(layer.children).toHaveLength(4);
            expect(mockAnimationSpy).not.toHaveBeenCalled();

            expect(isVisibleCb).toHaveBeenCalledWith('kav101', expect.objectContaining({ id_kavling: 101 }));
            expect(isVisibleCb).toHaveBeenCalledWith('kav102', expect.objectContaining({ id_kavling: 102 }));
            expect(isVisibleCb).toHaveBeenCalledWith('kav104', expect.objectContaining({ id_kavling: 104 }));

            expect(shapes[0].attrs.id).toBe('untyped-border-kav101');
            expect(shapes[1].attrs.id).toBe('untyped-badge-kav101');
            expect(shapes[1].attrs.x).toBe(20);
            expect(shapes[1].attrs.y).toBe(20);

            expect(shapes[2].attrs.id).toBe('untyped-border-kav102');
            expect(shapes[3].attrs.id).toBe('untyped-badge-kav102');
            // centroid (70, 20) shifted (+11, -11) -> (81, 9)
            expect(shapes[3].attrs.x).toBe(81);
            expect(shapes[3].attrs.y).toBe(9);
            expect(layer.batchDrawCalls).toBe(2); // clearOverlay + buildOverlayShapes
        });

        test('membersihkan layer dan mengembalikan [] bila tidak ada kavling untyped atau Konva/layer null', () => {
            const layer = new MockLayer();
            layer.add(new MockShape({ id: 'prev' }));

            const res = SiteplanUntypedOverlay.buildOverlayShapes(Konva, layer, [
                { id_kavling: 1, id_tipe: 12, points: [0, 0, 20, 0, 20, 20, 0, 20] }
            ]);

            expect(res).toEqual([]);
            expect(layer.children).toHaveLength(0);
            expect(SiteplanUntypedOverlay.buildOverlayShapes(null, layer, [])).toEqual([]);
            expect(SiteplanUntypedOverlay.buildOverlayShapes(Konva, null, [])).toEqual([]);
        });
    });
});
