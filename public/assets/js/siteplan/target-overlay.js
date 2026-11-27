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
    const DEFAULT_TARGET_KERJA_DASH = [10, 7];
    const DEFAULT_HALO_WIDTH = 1.8;
    const DEFAULT_TARGET_KERJA_MIN_SCREEN_BORDER_WIDTH = 3.5;
    const TARGET_KERJA_ANIM_FPS = 24;
    const TARGET_KERJA_ANIM_FRAME_INTERVAL_MS = 1000 / TARGET_KERJA_ANIM_FPS;
    const DEFAULT_TARGET_KERJA_ANIM_SPEED = 24;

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
     * Parse a dash pattern from an array or string (e.g. "10,7", "12 8", [10, 7])
     * into an array of positive finite numbers, or return fallback when invalid.
     *
     * @param {Array|string|null|undefined} value
     * @param {number[]|null} [fallback=null]
     * @returns {number[]|null}
     */
    function parseDashPattern(value, fallback) {
        const defaultResult = Array.isArray(fallback) ? fallback.slice() : null;
        if (value === null || value === undefined || value === false) {
            return defaultResult;
        }

        let tokens = null;
        if (Array.isArray(value)) {
            tokens = value;
        } else if (typeof value === 'string') {
            const trimmed = value.trim();
            if (!trimmed) {
                return defaultResult;
            }
            tokens = trimmed.replace(/[\[\]]/g, '').split(/[\s,]+/);
        } else {
            return defaultResult;
        }

        const parsed = [];
        for (let i = 0; i < tokens.length; i++) {
            const num = toFiniteNumber(tokens[i]);
            if (num !== null && num > 0) {
                parsed.push(num);
            }
        }

        if (parsed.length === 0) {
            return defaultResult;
        }
        if (parsed.length === 1) {
            return [parsed[0], parsed[0]];
        }
        return parsed;
    }

    /**
     * Resolve Target Kerja overlay color, strokeWidth, dash, configName, and priorityOrder
     * for a given urgensi level against the global `config_shape` map (`conf`).
     *
     * @param {string} urgensi
     * @param {Object|null|undefined} conf
     * @returns {{ urgensi: string, configName: string, color: string, strokeColor: string, strokeWidth: number, borderWidth: number, dash: number[], priorityOrder: number }}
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

        const dash = parseDashPattern(
            confEntry ? confEntry.dashed : null,
            DEFAULT_TARGET_KERJA_DASH
        );

        return {
            urgensi: normalizedKey,
            configName: meta.configName,
            color: strokeColor,
            strokeColor: strokeColor,
            strokeWidth: borderWidth,
            borderWidth: borderWidth,
            dash: dash,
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
     * Render the 2-pass dashed outer-perimeter silhouette onto a 2D context:
     * Pass 1 draws dashed stroke ONLY (no fill); Pass 2 resets lineDash to solid
     * and erases all interiors + shared internal borders via destination-out.
     *
     * @param {CanvasRenderingContext2D} ctx
     * @param {number[][]} validPolygons
     * @param {string} strokeColor
     * @param {number} outerLineWidth
     * @param {number} innerEraseLineWidth
     * @param {number[]} dashPattern
     * @param {number} dashOffset
     */
    function drawDashedPerimeter(ctx, validPolygons, strokeColor, outerLineWidth, innerEraseLineWidth, dashPattern, dashOffset) {
        // Pass 1 (source-over): dashed stroke only (do NOT fill)
        ctx.globalCompositeOperation = 'source-over';
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = outerLineWidth;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'butt';
        if (typeof ctx.setLineDash === 'function') {
            ctx.setLineDash(dashPattern);
        }
        ctx.lineDashOffset = dashOffset;

        for (let i = 0; i < validPolygons.length; i++) {
            tracePolygonPath(ctx, validPolygons[i]);
            ctx.stroke();
        }

        // Pass 2 (destination-out): solid fill + stroke to erase interiors & shared gaps
        ctx.globalCompositeOperation = 'destination-out';
        if (typeof ctx.setLineDash === 'function') {
            ctx.setLineDash([]);
        }
        ctx.lineDashOffset = 0;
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
     * Read the current zoom scale from the shape's Konva.Stage (fallback 1).
     *
     * @param {Object|null|undefined} shape
     * @returns {number}
     */
    function resolveShapeStageScale(shape) {
        if (shape && typeof shape.getStage === 'function') {
            const stage = shape.getStage();
            if (stage && typeof stage.scaleX === 'function') {
                const sx = toFiniteNumber(stage.scaleX());
                if (sx !== null && sx > 0) {
                    return Math.max(0.05, sx);
                }
            }
        }
        return 1;
    }

    /**
     * Read current dash animation offset from shape attr or _tkDashOffset.
     *
     * @param {Object|null|undefined} shape
     * @returns {number}
     */
    function readShapeDashOffset(shape) {
        if (!shape) {
            return 0;
        }
        if (typeof shape.getAttr === 'function') {
            const attrVal = toFiniteNumber(shape.getAttr('dashOffset'));
            if (attrVal !== null) {
                return attrVal;
            }
        }
        const propVal = toFiniteNumber(shape._tkDashOffset);
        if (propVal !== null) {
            return propVal;
        }
        if (shape.attrs) {
            const rawAttr = toFiniteNumber(shape.attrs.dashOffset);
            if (rawAttr !== null) {
                return rawAttr;
            }
        }
        return 0;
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

        const whiteHalo = Boolean(options.whiteHalo);
        const parsedHaloWidth = toFiniteNumber(options.haloWidth);
        const haloWidth = (parsedHaloWidth !== null && parsedHaloWidth > 0)
            ? parsedHaloWidth
            : DEFAULT_HALO_WIDTH;
        const dash = parseDashPattern(options.dash, null);
        const animated = Boolean(options.animated);
        const parsedMinScreenBorderWidth = toFiniteNumber(options.minScreenBorderWidth);
        const minScreenBorderWidth = (parsedMinScreenBorderWidth !== null && parsedMinScreenBorderWidth > 0)
            ? parsedMinScreenBorderWidth
            : 0;

        const isEnhancedMode = whiteHalo || Boolean(dash) || minScreenBorderWidth > 0;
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

        const maxBorderPad = minScreenBorderWidth > 0 ? (borderWidth * 3.5) : borderWidth;
        const maxHaloPad = whiteHalo ? (minScreenBorderWidth > 0 ? (haloWidth * 3.5) : haloWidth) : 0;
        const cachedBounds = computeBounds(
            validPolygons,
            isEnhancedMode ? (maxBorderPad + maxHaloPad + gapBridge) : (borderWidth + gapBridge)
        );
        let cachedOffscreenCanvas = null;
        let cachedHaloEntry = null;
        let cachedSolidEntry = null;
        let dashedSurface = null;

        const shape = new Konva.Shape({
            id: shapeId,
            name: shapeName,
            listening: false,
            perfectDrawEnabled: false,
            sceneFunc: function(context, shapeArg) {
                const nativeContext = context && context._context ? context._context : context;
                if (!nativeContext || validPolygons.length === 0) {
                    return;
                }

                // Default / Target Penjualan legacy path (100% backward-compatible)
                if (!isEnhancedMode) {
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
                    return;
                }

                // Enhanced mode: zoom-adaptive width + optional white halo casing + optional animated dashed perimeter
                const activeShape = shapeArg || shape;
                const safeScale = minScreenBorderWidth > 0 ? resolveShapeStageScale(activeShape) : 1;
                const effectiveBorderWidth = minScreenBorderWidth > 0
                    ? Math.min(borderWidth * 3.5, Math.max(borderWidth, minScreenBorderWidth / safeScale))
                    : borderWidth;
                const effectiveHalo = whiteHalo
                    ? (minScreenBorderWidth > 0
                        ? Math.min(haloWidth * 3.5, Math.max(haloWidth, DEFAULT_HALO_WIDTH / safeScale))
                        : haloWidth)
                    : 0;
                const dashScale = minScreenBorderWidth > 0
                    ? Math.max(0.35, Math.min(3.5, 1 / safeScale))
                    : 1;
                const effectiveDash = dash
                    ? dash.map(function(seg) { return seg * dashScale; })
                    : null;
                const rawDashOffset = animated ? readShapeDashOffset(activeShape) : 0;
                const effectiveDashOffset = -(rawDashOffset * dashScale);

                const renderPad = Math.ceil(effectiveBorderWidth + effectiveHalo + gapBridge);
                const renderBounds = computeBounds(validPolygons, renderPad);
                const colorOuterLineWidth = 2 * (effectiveBorderWidth + gapBridge);
                const colorInnerEraseWidth = 2 * gapBridge;

                if (renderBounds.width > 0 && renderBounds.height > 0
                    && typeof nativeContext.drawImage === 'function') {
                    let haloCanvasReady = !whiteHalo;
                    let colorCanvasReady = false;

                    // Lapis 1: Casing Putih Perimeter Luar Menyatu (di-cache per skala zoom)
                    if (whiteHalo) {
                        const needsHaloRebuild = !cachedHaloEntry
                            || Math.abs(cachedHaloEntry.borderWidth - effectiveBorderWidth) > 0.1
                            || Math.abs(cachedHaloEntry.haloWidth - effectiveHalo) > 0.08;
                        if (needsHaloRebuild) {
                            const haloSurface = createOffscreenSurface(renderBounds.width, renderBounds.height);
                            if (haloSurface) {
                                const whiteOuterLineWidth = 2 * (effectiveBorderWidth + effectiveHalo + gapBridge);
                                const innerWhiteErase = Math.max(0, gapBridge - effectiveHalo * 0.35);
                                haloSurface.ctx.save();
                                haloSurface.ctx.translate(-renderBounds.x, -renderBounds.y);
                                drawTwoPassSilhouette(
                                    haloSurface.ctx,
                                    validPolygons,
                                    '#ffffff',
                                    whiteOuterLineWidth,
                                    2 * innerWhiteErase
                                );
                                haloSurface.ctx.restore();
                                cachedHaloEntry = {
                                    canvas: haloSurface.canvas,
                                    borderWidth: effectiveBorderWidth,
                                    haloWidth: effectiveHalo,
                                    bounds: renderBounds
                                };
                            } else {
                                cachedHaloEntry = null;
                            }
                        }
                        haloCanvasReady = Boolean(cachedHaloEntry && cachedHaloEntry.canvas);
                    }

                    // Lapis 2: Garis Putus-Putus / Solid Warna Urgensi (perimeter luar menyatu)
                    if (effectiveDash) {
                        const reqW = Math.max(1, Math.ceil(renderBounds.width));
                        const reqH = Math.max(1, Math.ceil(renderBounds.height));
                        if (!dashedSurface) {
                            dashedSurface = createOffscreenSurface(reqW, reqH);
                        } else if (dashedSurface.canvas.width !== reqW || dashedSurface.canvas.height !== reqH) {
                            dashedSurface.canvas.width = reqW;
                            dashedSurface.canvas.height = reqH;
                        }

                        if (dashedSurface) {
                            const dctx = dashedSurface.ctx;
                            if (typeof dctx.clearRect === 'function') {
                                dctx.clearRect(0, 0, dashedSurface.canvas.width, dashedSurface.canvas.height);
                            }
                            dctx.save();
                            dctx.translate(-renderBounds.x, -renderBounds.y);
                            drawDashedPerimeter(
                                dctx,
                                validPolygons,
                                strokeColor,
                                colorOuterLineWidth,
                                colorInnerEraseWidth,
                                effectiveDash,
                                effectiveDashOffset
                            );
                            dctx.restore();
                            colorCanvasReady = true;
                        }
                    } else {
                        const needsSolidRebuild = !cachedSolidEntry
                            || Math.abs(cachedSolidEntry.borderWidth - effectiveBorderWidth) > 0.1;
                        if (needsSolidRebuild) {
                            const solidSurface = createOffscreenSurface(renderBounds.width, renderBounds.height);
                            if (solidSurface) {
                                solidSurface.ctx.save();
                                solidSurface.ctx.translate(-renderBounds.x, -renderBounds.y);
                                drawTwoPassSilhouette(
                                    solidSurface.ctx,
                                    validPolygons,
                                    strokeColor,
                                    colorOuterLineWidth,
                                    colorInnerEraseWidth
                                );
                                solidSurface.ctx.restore();
                                cachedSolidEntry = {
                                    canvas: solidSurface.canvas,
                                    borderWidth: effectiveBorderWidth,
                                    bounds: renderBounds
                                };
                            } else {
                                cachedSolidEntry = null;
                            }
                        }
                        colorCanvasReady = Boolean(cachedSolidEntry && cachedSolidEntry.canvas);
                    }

                    // Komposit kedua lapis ke nativeContext via source-over (isolasi antar Target Kerja)
                    if (haloCanvasReady && colorCanvasReady) {
                        nativeContext.save();
                        nativeContext.globalCompositeOperation = 'source-over';
                        if (whiteHalo && cachedHaloEntry && cachedHaloEntry.canvas) {
                            nativeContext.drawImage(
                                cachedHaloEntry.canvas,
                                cachedHaloEntry.bounds.x,
                                cachedHaloEntry.bounds.y
                            );
                        }
                        if (effectiveDash && dashedSurface && dashedSurface.canvas) {
                            nativeContext.drawImage(
                                dashedSurface.canvas,
                                renderBounds.x,
                                renderBounds.y
                            );
                        } else if (cachedSolidEntry && cachedSolidEntry.canvas) {
                            nativeContext.drawImage(
                                cachedSolidEntry.canvas,
                                cachedSolidEntry.bounds.x,
                                cachedSolidEntry.bounds.y
                            );
                        }
                        nativeContext.restore();
                        return;
                    }
                }

                // Fallback aman untuk non-DOM / mock test tanpa offscreen 2D canvas
                nativeContext.save();
                if (effectiveDash) {
                    drawDashedPerimeter(
                        nativeContext,
                        validPolygons,
                        strokeColor,
                        colorOuterLineWidth,
                        colorInnerEraseWidth,
                        effectiveDash,
                        effectiveDashOffset
                    );
                } else {
                    drawTwoPassSilhouette(
                        nativeContext,
                        validPolygons,
                        strokeColor,
                        colorOuterLineWidth,
                        colorInnerEraseWidth
                    );
                }
                nativeContext.restore();
            }
        });

        if (animated) {
            shape._tkAnimated = true;
            shape._tkDashOffset = 0;
        }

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
            const groupWhiteHalo = group.whiteHalo !== undefined
                ? Boolean(group.whiteHalo)
                : (defaults.whiteHalo !== undefined ? Boolean(defaults.whiteHalo) : true);
            const groupHaloWidth = group.haloWidth !== undefined
                ? group.haloWidth
                : (defaults.haloWidth !== undefined ? defaults.haloWidth : DEFAULT_HALO_WIDTH);
            const groupMinScreenBorderWidth = group.minScreenBorderWidth !== undefined
                ? group.minScreenBorderWidth
                : (defaults.minScreenBorderWidth !== undefined
                    ? defaults.minScreenBorderWidth
                    : DEFAULT_TARGET_KERJA_MIN_SCREEN_BORDER_WIDTH);
            const groupDash = group.dash !== undefined
                ? group.dash
                : (defaults.dash !== undefined ? defaults.dash : DEFAULT_TARGET_KERJA_DASH);
            const groupAnimated = group.animated !== undefined
                ? Boolean(group.animated)
                : (defaults.animated !== undefined ? Boolean(defaults.animated) : true);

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
                isolateComposite: true,
                whiteHalo: groupWhiteHalo,
                haloWidth: groupHaloWidth,
                minScreenBorderWidth: groupMinScreenBorderWidth,
                dash: groupDash,
                animated: groupAnimated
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

    /**
     * Create a throttled (~24 FPS) Konva.Animation controller that smoothly advances
     * dashOffset on all animated Target Kerja overlay shapes on the given layer,
     * and auto-stops when the layer has no active animated shapes (0 CPU idle cost).
     *
     * @param {Object} Konva
     * @param {Object} layer
     * @param {Object} [options]
     * @returns {{ start: Function, stop: Function, isRunning: Function, _anim?: Object }}
     */
    function createTargetKerjaAnimation(Konva, layer, options) {
        if (!Konva || typeof Konva.Animation !== 'function' || !layer) {
            return {
                start: function() {},
                stop: function() {},
                isRunning: function() { return false; }
            };
        }

        options = options || {};
        const parsedFps = toFiniteNumber(options.fps);
        const fps = (parsedFps !== null && parsedFps > 0) ? parsedFps : TARGET_KERJA_ANIM_FPS;
        const frameIntervalMs = 1000 / fps;
        const parsedSpeed = toFiniteNumber(options.speedPxPerSec);
        const speedPxPerSec = (parsedSpeed !== null && parsedSpeed > 0)
            ? parsedSpeed
            : DEFAULT_TARGET_KERJA_ANIM_SPEED;

        let lastFrameTime = -Infinity;
        let running = false;

        const anim = new Konva.Animation(function(frame) {
            const rawChildren = typeof layer.getChildren === 'function'
                ? layer.getChildren()
                : (Array.isArray(layer.children) ? layer.children : []);

            const animatedShapes = [];
            if (rawChildren && typeof rawChildren.length === 'number') {
                for (let i = 0; i < rawChildren.length; i++) {
                    const child = rawChildren[i];
                    if (child && child._tkAnimated === true) {
                        animatedShapes.push(child);
                    }
                }
            }

            if (animatedShapes.length === 0) {
                if (anim && typeof anim.stop === 'function') {
                    anim.stop();
                }
                running = false;
                return false;
            }

            const timeMs = (frame && typeof frame.time === 'number')
                ? frame.time
                : (typeof performance !== 'undefined' && typeof performance.now === 'function'
                    ? performance.now()
                    : Date.now());

            if (timeMs - lastFrameTime < frameIntervalMs) {
                return false;
            }
            lastFrameTime = timeMs;

            const offset = (timeMs / 1000) * speedPxPerSec;
            for (let i = 0; i < animatedShapes.length; i++) {
                const shape = animatedShapes[i];
                shape._tkDashOffset = offset;
                if (typeof shape.setAttr === 'function') {
                    shape.setAttr('dashOffset', offset);
                } else if (shape.attrs) {
                    shape.attrs.dashOffset = offset;
                }
            }
        }, layer);

        return {
            start: function() {
                if (anim && typeof anim.start === 'function') {
                    lastFrameTime = -Infinity;
                    anim.start();
                    running = true;
                }
            },
            stop: function() {
                if (anim && typeof anim.stop === 'function') {
                    anim.stop();
                }
                running = false;
            },
            isRunning: function() {
                if (anim && typeof anim.isRunning === 'function') {
                    return Boolean(anim.isRunning());
                }
                return running;
            },
            _anim: anim
        };
    }

    return {
        DEFAULT_STROKE_COLOR: DEFAULT_STROKE_COLOR,
        DEFAULT_BORDER_WIDTH: DEFAULT_BORDER_WIDTH,
        DEFAULT_GAP_BRIDGE: DEFAULT_GAP_BRIDGE,
        MIN_GAP_BRIDGE: MIN_GAP_BRIDGE,
        MAX_GAP_BRIDGE: MAX_GAP_BRIDGE,
        DEFAULT_TARGET_KERJA_BORDER_WIDTH: DEFAULT_TARGET_KERJA_BORDER_WIDTH,
        DEFAULT_TARGET_KERJA_DASH: DEFAULT_TARGET_KERJA_DASH,
        DEFAULT_HALO_WIDTH: DEFAULT_HALO_WIDTH,
        DEFAULT_TARGET_KERJA_MIN_SCREEN_BORDER_WIDTH: DEFAULT_TARGET_KERJA_MIN_SCREEN_BORDER_WIDTH,
        TARGET_KERJA_ANIM_FPS: TARGET_KERJA_ANIM_FPS,
        TARGET_KERJA_ANIM_FRAME_INTERVAL_MS: TARGET_KERJA_ANIM_FRAME_INTERVAL_MS,
        DEFAULT_TARGET_KERJA_ANIM_SPEED: DEFAULT_TARGET_KERJA_ANIM_SPEED,
        TARGET_KERJA_URGENSI_META: TARGET_KERJA_URGENSI_META,
        normalizeGapBridge: normalizeGapBridge,
        parsePoints: parsePoints,
        parseDashPattern: parseDashPattern,
        computeBounds: computeBounds,
        tracePolygonPath: tracePolygonPath,
        resolveTargetKerjaUrgensiStyle: resolveTargetKerjaUrgensiStyle,
        createOverlayShape: createOverlayShape,
        clearOverlay: clearOverlay,
        buildOverlayShapes: buildOverlayShapes,
        buildMultiOverlayShapes: buildMultiOverlayShapes,
        createTargetKerjaAnimation: createTargetKerjaAnimation
    };
});
