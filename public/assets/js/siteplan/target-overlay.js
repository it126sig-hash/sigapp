(function(root, factory) {
    const api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }

    root.SiteplanTargetOverlay = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function() {
    'use strict';

    const DEFAULT_STROKE_COLOR = '#000000';
    const DEFAULT_BORDER_WIDTH = 2.5;
    const DEFAULT_GAP_BRIDGE = 2;
    const MIN_GAP_BRIDGE = 0;
    const MAX_GAP_BRIDGE = 12;
    const DEFAULT_SHAPE_ID = 'siteplan-target-border-overlay';
    const DEFAULT_SHAPE_NAME = 'siteplan-target-border-shape';
    const DEFAULT_MULTI_SHAPE_NAME = 'siteplan-target-kerja-border-shape';
    const DEFAULT_TARGET_KERJA_BORDER_WIDTH = 3;

    const TARGET_KERJA_URGENSI_META = {
        rendah: {
            configName: 'Target Kerja Rendah',
            fallbackColor: '#10b981',
            priorityOrder: 1
        },
        normal: {
            configName: 'Target Kerja Normal',
            fallbackColor: '#2563eb',
            priorityOrder: 2
        },
        tinggi: {
            configName: 'Target Kerja Tinggi',
            fallbackColor: '#f97316',
            priorityOrder: 3
        },
        urgent: {
            configName: 'Target Kerja Urgent',
            fallbackColor: '#ea5455',
            priorityOrder: 4
        }
    };

    /**
     * Parse input value into a finite number, or null when invalid/non-numeric.
     *
     * @param {*} value
     * @returns {number|null}
     */
    function toFiniteNumber(value) {
        if (value === null || value === undefined || typeof value === 'boolean') {
            return null;
        }
        if (typeof value === 'string' && value.trim() === '') {
            return null;
        }
        if (typeof value !== 'number' && typeof value !== 'string') {
            return null;
        }
        const num = Number(value);
        if (!Number.isFinite(num)) {
            return null;
        }
        return num === 0 ? 0 : num;
    }

    /**
     * Flatten a 2D coordinate pair array [[x, y], ...] into a 1D array.
     *
     * @param {Array} arr
     * @returns {Array}
     */
    function flattenPointsArray(arr) {
        if (arr.length > 0 && Array.isArray(arr[0])) {
            return arr.flat ? arr.flat() : Array.prototype.concat.apply([], arr);
        }
        return arr;
    }

    /**
     * Normalize gap-bridge radius in pixels: fallback to DEFAULT_GAP_BRIDGE if
     * non-finite, clamp to [MIN_GAP_BRIDGE, MAX_GAP_BRIDGE], and round to 1 decimal.
     *
     * @param {*} value
     * @returns {number}
     */
    function normalizeGapBridge(value) {
        const num = toFiniteNumber(value);
        if (num === null) {
            return DEFAULT_GAP_BRIDGE;
        }
        const clamped = Math.max(MIN_GAP_BRIDGE, Math.min(MAX_GAP_BRIDGE, num));
        const rounded = Math.round(clamped * 10) / 10;
        return rounded === 0 ? 0 : rounded;
    }

    /**
     * Normalize flat array, nested [[x, y], ...] array, or CSV/JSON string into
     * an even-length flat array of finite numbers [x1, y1, ...].
     *
     * @param {Array|string|null|undefined} points
     * @returns {number[]}
     */
    function parsePoints(points) {
        let raw = null;

        if (Array.isArray(points)) {
            raw = flattenPointsArray(points);
        } else if (typeof points === 'string') {
            const trimmed = points.trim();
            if (!trimmed) {
                return [];
            }
            try {
                const jsonStr = trimmed.startsWith('[') ? trimmed : '[' + trimmed + ']';
                const parsed = JSON.parse(jsonStr);
                if (Array.isArray(parsed)) {
                    raw = flattenPointsArray(parsed);
                }
            } catch (_) {
                raw = trimmed.replace(/[\[\]]/g, '').split(',');
            }
        }

        if (!Array.isArray(raw)) {
            return [];
        }

        const normalized = [];
        for (let i = 0; i < raw.length; i++) {
            const num = toFiniteNumber(raw[i]);
            if (num !== null) {
                normalized.push(num);
            }
        }

        if (normalized.length % 2 !== 0) {
            normalized.pop();
        }

        return normalized;
    }

    /**
     * Compute combined bounding box { x, y, width, height } across all valid polygons
     * (flat length >= 6), expanded on all sides by non-negative padding.
     *
     * @param {Array} polygons
     * @param {number} [padding=0]
     * @returns {{ x: number, y: number, width: number, height: number }}
     */
    function computeBounds(polygons, padding) {
        const parsedPad = toFiniteNumber(padding);
        const pad = parsedPad !== null && parsedPad > 0 ? parsedPad : 0;

        if (!Array.isArray(polygons) || polygons.length === 0) {
            return { x: 0, y: 0, width: 0, height: 0 };
        }

        let minX = Infinity;
        let minY = Infinity;
        let maxX = -Infinity;
        let maxY = -Infinity;
        let hasValid = false;

        for (let i = 0; i < polygons.length; i++) {
            const pts = parsePoints(polygons[i]);
            if (pts.length < 6) {
                continue;
            }
            hasValid = true;
            for (let j = 0; j < pts.length; j += 2) {
                const x = pts[j];
                const y = pts[j + 1];
                if (x < minX) minX = x;
                if (x > maxX) maxX = x;
                if (y < minY) minY = y;
                if (y > maxY) maxY = y;
            }
        }

        if (!hasValid) {
            return { x: 0, y: 0, width: 0, height: 0 };
        }

        return {
            x: minX - pad,
            y: minY - pad,
            width: (maxX - minX) + (pad * 2),
            height: (maxY - minY) + (pad * 2)
        };
    }

    /**
     * Trace a closed polygon path onto a 2D canvas context from flat coordinates.
     *
     * @param {CanvasRenderingContext2D} nativeContext
     * @param {number[]} flatPoints
     */
    function tracePolygonPath(nativeContext, flatPoints) {
        if (!nativeContext || !Array.isArray(flatPoints) || flatPoints.length < 6) {
            return;
        }
        nativeContext.beginPath();
        nativeContext.moveTo(flatPoints[0], flatPoints[1]);
        for (let i = 2; i + 1 < flatPoints.length; i += 2) {
            nativeContext.lineTo(flatPoints[i], flatPoints[i + 1]);
        }
        nativeContext.closePath();
    }

    /**
     * Resolve Target Kerja overlay color, strokeWidth, configName, and priorityOrder
     * for a given urgensi level against the global `config_shape` map (`conf`).
     *
     * @param {string} urgensi
     * @param {Object|null|undefined} conf
     * @returns {{ urgensi: string, configName: string, color: string, strokeColor: string, strokeWidth: number, borderWidth: number, priorityOrder: number }}
     */
    function resolveTargetKerjaUrgensiStyle(urgensi, conf) {
        const rawKey = String(urgensi == null ? '' : urgensi).toLowerCase().trim();
        const normalizedKey = Object.prototype.hasOwnProperty.call(TARGET_KERJA_URGENSI_META, rawKey)
            ? rawKey
            : 'normal';
        const meta = TARGET_KERJA_URGENSI_META[normalizedKey];
        const confEntry = (conf && typeof conf === 'object' && conf[meta.configName] && typeof conf[meta.configName] === 'object')
            ? conf[meta.configName]
            : null;

        let strokeColor = meta.fallbackColor;
        if (confEntry) {
            if (typeof confEntry.fill === 'string' && confEntry.fill.trim() !== '') {
                strokeColor = confEntry.fill.trim();
            } else if (typeof confEntry.stroke === 'string' && confEntry.stroke.trim() !== '') {
                strokeColor = confEntry.stroke.trim();
            }
        }

        const parsedWidth = confEntry ? toFiniteNumber(confEntry.strokeWidth) : null;
        const borderWidth = (parsedWidth !== null && parsedWidth > 0)
            ? parsedWidth
            : DEFAULT_TARGET_KERJA_BORDER_WIDTH;

        return {
            urgensi: normalizedKey,
            configName: meta.configName,
            color: strokeColor,
            strokeColor: strokeColor,
            strokeWidth: borderWidth,
            borderWidth: borderWidth,
            priorityOrder: meta.priorityOrder
        };
    }

    /**
     * Render the 2-pass morphological outer-perimeter silhouette onto a 2D context.
     *
     * @param {CanvasRenderingContext2D} ctx
     * @param {number[][]} validPolygons
     * @param {string} strokeColor
     * @param {number} outerLineWidth
     * @param {number} innerEraseLineWidth
     */
    function drawTwoPassSilhouette(ctx, validPolygons, strokeColor, outerLineWidth, innerEraseLineWidth) {
        // Pass 1 (source-over): dilate combined silhouette by borderWidth + gapBridge
        ctx.globalCompositeOperation = 'source-over';
        ctx.fillStyle = strokeColor;
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = outerLineWidth;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';

        for (let i = 0; i < validPolygons.length; i++) {
            tracePolygonPath(ctx, validPolygons[i]);
            ctx.fill();
            ctx.stroke();
        }

        // Pass 2 (destination-out): erase interior and gap bridges by gapBridge
        ctx.globalCompositeOperation = 'destination-out';
        ctx.fillStyle = '#000000';
        ctx.strokeStyle = '#000000';
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        if (innerEraseLineWidth > 0) {
            ctx.lineWidth = innerEraseLineWidth;
        }

        for (let i = 0; i < validPolygons.length; i++) {
            tracePolygonPath(ctx, validPolygons[i]);
            ctx.fill();
            if (innerEraseLineWidth > 0) {
                ctx.stroke();
            }
        }
    }

    /**
     * Create an offscreen HTMLCanvasElement + 2D rendering context safely.
     * Returns null in non-DOM environments or when 2D context is unavailable.
     *
     * @param {number} width
     * @param {number} height
     * @returns {{ canvas: HTMLCanvasElement, ctx: CanvasRenderingContext2D }|null}
     */
    function createOffscreenSurface(width, height) {
        if (typeof document === 'undefined' || !document || typeof document.createElement !== 'function') {
            return null;
        }
        try {
            const canvas = document.createElement('canvas');
            if (!canvas || typeof canvas.getContext !== 'function') {
                return null;
            }
            canvas.width = Math.max(1, Math.ceil(width));
            canvas.height = Math.max(1, Math.ceil(height));
            const ctx = canvas.getContext('2d');
            if (!ctx || typeof ctx.translate !== 'function' || typeof ctx.fill !== 'function') {
                return null;
            }
            return { canvas: canvas, ctx: ctx };
        } catch (_) {
            return null;
        }
    }

    /**
     * Filter items by visibility callback and parse valid polygon coordinate arrays.
     *
     * @param {Array} items
     * @param {Function} [isBaseVisibleCallback]
     * @returns {number[][]}
     */
    function collectVisiblePolygons(items, isBaseVisibleCallback) {
        const list = Array.isArray(items) ? items : [];
        const validPolygons = [];

        for (let i = 0; i < list.length; i++) {
            const item = list[i];
            if (!item) {
                continue;
            }
            const idKavling = item.id_kavling !== undefined ? item.id_kavling : item.idKavling;
            if (typeof isBaseVisibleCallback === 'function' && idKavling !== undefined && idKavling !== null) {
                if (!isBaseVisibleCallback('kav' + idKavling)) {
                    continue;
                }
            }
            const pts = parsePoints(item.points);
            if (pts.length >= 6) {
                validPolygons.push(pts);
            }
        }

        return validPolygons;
    }

    /**
     * Create a composite Konva.Shape that renders only the outer perimeter silhouette
     * of unioned target polygons using a 2-pass morphological dilation/erosion technique.
     *
     * @param {Object} Konva
     * @param {Array} polygons
     * @param {Object} [options]
     * @returns {Object|null}
     */
    function createOverlayShape(Konva, polygons, options) {
        if (!Konva || typeof Konva.Shape !== 'function') {
            return null;
        }

        options = options || {};
        const shapeId = (typeof options.shapeId === 'string' && options.shapeId.trim() !== '')
            ? options.shapeId.trim()
            : DEFAULT_SHAPE_ID;
        const shapeName = (typeof options.shapeName === 'string' && options.shapeName.trim() !== '')
            ? options.shapeName.trim()
            : DEFAULT_SHAPE_NAME;
        const isolateComposite = Boolean(options.isolateComposite);

        const strokeColor = (typeof options.strokeColor === 'string' && options.strokeColor.trim() !== '')
            ? options.strokeColor.trim()
            : DEFAULT_STROKE_COLOR;
        const parsedBorderWidth = toFiniteNumber(options.borderWidth);
        const borderWidth = (parsedBorderWidth !== null && parsedBorderWidth > 0)
            ? parsedBorderWidth
            : DEFAULT_BORDER_WIDTH;
        const gapBridge = normalizeGapBridge(options.gapBridge);
        const outerLineWidth = 2 * (borderWidth + gapBridge);
        const innerEraseLineWidth = 2 * gapBridge;

        const rawPolygons = Array.isArray(polygons) ? polygons : [];
        const validPolygons = [];
        for (let i = 0; i < rawPolygons.length; i++) {
            const pts = parsePoints(rawPolygons[i]);
            if (pts.length >= 6) {
                validPolygons.push(pts);
            }
        }

        const cachedBounds = computeBounds(validPolygons, borderWidth + gapBridge);
        let cachedOffscreenCanvas = null;

        const shape = new Konva.Shape({
            id: shapeId,
            name: shapeName,
            listening: false,
            perfectDrawEnabled: false,
            sceneFunc: function(context) {
                const nativeContext = context && context._context ? context._context : context;
                if (!nativeContext || validPolygons.length === 0) {
                    return;
                }

                if (isolateComposite && cachedBounds.width > 0 && cachedBounds.height > 0
                    && typeof nativeContext.drawImage === 'function') {
                    if (!cachedOffscreenCanvas) {
                        const surface = createOffscreenSurface(cachedBounds.width, cachedBounds.height);
                        if (surface) {
                            surface.ctx.save();
                            surface.ctx.translate(-cachedBounds.x, -cachedBounds.y);
                            drawTwoPassSilhouette(
                                surface.ctx,
                                validPolygons,
                                strokeColor,
                                outerLineWidth,
                                innerEraseLineWidth
                            );
                            surface.ctx.restore();
                            cachedOffscreenCanvas = surface.canvas;
                        }
                    }

                    if (cachedOffscreenCanvas) {
                        nativeContext.save();
                        nativeContext.globalCompositeOperation = 'source-over';
                        nativeContext.drawImage(cachedOffscreenCanvas, cachedBounds.x, cachedBounds.y);
                        nativeContext.restore();
                        return;
                    }
                }

                nativeContext.save();
                drawTwoPassSilhouette(
                    nativeContext,
                    validPolygons,
                    strokeColor,
                    outerLineWidth,
                    innerEraseLineWidth
                );
                nativeContext.restore();
            }
        });

        shape.getSelfRect = function() {
            return {
                x: cachedBounds.x,
                y: cachedBounds.y,
                width: cachedBounds.width,
                height: cachedBounds.height
            };
        };

        return shape;
    }

    /**
     * Destroy all child shapes on the target overlay layer and trigger redraw.
     *
     * @param {Object|null|undefined} layer
     */
    function clearOverlay(layer) {
        if (layer && typeof layer.destroyChildren === 'function') {
            layer.destroyChildren();
        }
        if (layer && typeof layer.batchDraw === 'function') {
            layer.batchDraw();
        }
    }

    /**
     * Build and mount the outer-perimeter target overlay shape onto the given layer
     * for all items currently marked visible by isBaseVisibleCallback.
     *
     * @param {Object} Konva
     * @param {Object} layer
     * @param {Array} items
     * @param {Function} [isBaseVisibleCallback]
     * @param {Object} [options]
     * @returns {Object|null}
     */
    function buildOverlayShapes(Konva, layer, items, isBaseVisibleCallback, options) {
        if (!Konva || !layer) {
            return null;
        }

        clearOverlay(layer);

        const validPolygons = collectVisiblePolygons(items, isBaseVisibleCallback);
        if (validPolygons.length === 0) {
            return null;
        }

        const shape = createOverlayShape(Konva, validPolygons, options);
        if (!shape) {
            return null;
        }

        if (typeof layer.add === 'function') {
            layer.add(shape);
        }
        if (typeof layer.batchDraw === 'function') {
            layer.batchDraw();
        }

        return shape;
    }

    /**
     * Build and mount multiple isolated outer-perimeter overlay shapes onto a layer
     * (e.g. concurrent Target Kerja overlays), ordered by ascending priorityOrder so
     * higher-urgency groups render cleanly on top without erasing lower groups.
     *
     * @param {Object} Konva
     * @param {Object} layer
     * @param {Array} groups
     * @param {Function} [isBaseVisibleCallback]
     * @param {Object} [defaultOptions]
     * @returns {Array}
     */
    function buildMultiOverlayShapes(Konva, layer, groups, isBaseVisibleCallback, defaultOptions) {
        if (!Konva || !layer) {
            return [];
        }

        clearOverlay(layer);

        const list = Array.isArray(groups) ? groups : [];
        if (list.length === 0) {
            return [];
        }

        const defaults = (defaultOptions && typeof defaultOptions === 'object') ? defaultOptions : {};
        const ordered = list
            .map(function(group, index) {
                const prio = group ? toFiniteNumber(group.priorityOrder) : null;
                return {
                    group: group,
                    index: index,
                    priorityOrder: prio !== null ? prio : 0
                };
            })
            .sort(function(a, b) {
                if (a.priorityOrder !== b.priorityOrder) {
                    return a.priorityOrder - b.priorityOrder;
                }
                return a.index - b.index;
            });

        const shapes = [];
        for (let i = 0; i < ordered.length; i++) {
            const entry = ordered[i];
            const group = entry.group;
            if (!group || typeof group !== 'object') {
                continue;
            }

            const validPolygons = collectVisiblePolygons(group.items, isBaseVisibleCallback);
            if (validPolygons.length === 0) {
                continue;
            }

            const groupIdSuffix = (group.id !== undefined && group.id !== null && String(group.id).trim() !== '')
                ? String(group.id).trim()
                : String(entry.index);
            const shapeOptions = {
                shapeId: (typeof group.shapeId === 'string' && group.shapeId.trim() !== '')
                    ? group.shapeId.trim()
                    : ('siteplan-target-kerja-overlay-' + groupIdSuffix),
                shapeName: (typeof group.shapeName === 'string' && group.shapeName.trim() !== '')
                    ? group.shapeName.trim()
                    : ((typeof defaults.shapeName === 'string' && defaults.shapeName.trim() !== '')
                        ? defaults.shapeName.trim()
                        : DEFAULT_MULTI_SHAPE_NAME),
                strokeColor: group.strokeColor !== undefined ? group.strokeColor : defaults.strokeColor,
                borderWidth: group.borderWidth !== undefined ? group.borderWidth : defaults.borderWidth,
                gapBridge: group.gapBridge !== undefined ? group.gapBridge : defaults.gapBridge,
                isolateComposite: true
            };

            const shape = createOverlayShape(Konva, validPolygons, shapeOptions);
            if (!shape) {
                continue;
            }

            if (typeof layer.add === 'function') {
                layer.add(shape);
            }
            shapes.push(shape);
        }

        if (shapes.length > 0 && typeof layer.batchDraw === 'function') {
            layer.batchDraw();
        }

        return shapes;
    }

    return {
        DEFAULT_STROKE_COLOR: DEFAULT_STROKE_COLOR,
        DEFAULT_BORDER_WIDTH: DEFAULT_BORDER_WIDTH,
        DEFAULT_GAP_BRIDGE: DEFAULT_GAP_BRIDGE,
        MIN_GAP_BRIDGE: MIN_GAP_BRIDGE,
        MAX_GAP_BRIDGE: MAX_GAP_BRIDGE,
        DEFAULT_TARGET_KERJA_BORDER_WIDTH: DEFAULT_TARGET_KERJA_BORDER_WIDTH,
        TARGET_KERJA_URGENSI_META: TARGET_KERJA_URGENSI_META,
        normalizeGapBridge: normalizeGapBridge,
        parsePoints: parsePoints,
        computeBounds: computeBounds,
        tracePolygonPath: tracePolygonPath,
        resolveTargetKerjaUrgensiStyle: resolveTargetKerjaUrgensiStyle,
        createOverlayShape: createOverlayShape,
        clearOverlay: clearOverlay,
        buildOverlayShapes: buildOverlayShapes,
        buildMultiOverlayShapes: buildMultiOverlayShapes
    };
});
