(function(root, factory) {
    const api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }

    root.SiteplanUntypedOverlay = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function() {
    'use strict';

    const BORDER_COLOR = '#d97706';
    const BORDER_DASH = [5, 4];
    const BORDER_WIDTH = 1.5;
    const BADGE_RADIUS = 7;
    const BADGE_FILL = '#d97706';
    const BADGE_STROKE = '#ffffff';
    const BADGE_STROKE_WIDTH = 1.5;
    const TIKET_OFFSET_DX = 11;
    const TIKET_OFFSET_DY = -11;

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

    function flattenPointsArray(arr) {
        if (arr.length > 0 && Array.isArray(arr[0])) {
            return arr.flat ? arr.flat() : Array.prototype.concat.apply([], arr);
        }
        return arr;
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
     * Compute polygon centroid { x, y } from points.
     *
     * @param {Array|string|null|undefined} points
     * @returns {{ x: number, y: number }}
     */
    function calculateCentroid(points) {
        const parsed = parsePoints(points);
        if (!parsed || parsed.length < 2) {
            return { x: 0, y: 0 };
        }

        let sumX = 0;
        let sumY = 0;
        let count = 0;
        for (let i = 0; i + 1 < parsed.length; i += 2) {
            sumX += parsed[i];
            sumY += parsed[i + 1];
            count++;
        }

        if (count === 0) {
            return { x: 0, y: 0 };
        }

        return {
            x: sumX / count,
            y: sumY / count
        };
    }

    /**
     * Resolve badge position; shifts away from centroid when an active tiket badge
     * occupies the centroid and clamps inside polygon bounds if points are given.
     *
     * @param {{ x: number, y: number }|null|undefined} centroid
     * @param {boolean} hasActiveTiket
     * @param {Array|string|null|undefined} [points]
     * @returns {{ x: number, y: number }}
     */
    function resolveBadgePosition(centroid, hasActiveTiket, points) {
        const parsed = parsePoints(points);
        const base = (centroid && Number.isFinite(Number(centroid.x)) && Number.isFinite(Number(centroid.y)))
            ? { x: Number(centroid.x), y: Number(centroid.y) }
            : calculateCentroid(parsed);

        if (!hasActiveTiket) {
            return { x: base.x, y: base.y };
        }

        const candidateX = base.x + TIKET_OFFSET_DX;
        const candidateY = base.y + TIKET_OFFSET_DY;

        if (parsed.length < 6) {
            return { x: candidateX, y: candidateY };
        }

        let minX = Infinity;
        let maxX = -Infinity;
        let minY = Infinity;
        let maxY = -Infinity;
        for (let i = 0; i + 1 < parsed.length; i += 2) {
            const px = parsed[i];
            const py = parsed[i + 1];
            if (px < minX) minX = px;
            if (px > maxX) maxX = px;
            if (py < minY) minY = py;
            if (py > maxY) maxY = py;
        }

        const marginX = (maxX - minX) >= 24 ? 3 : 0;
        const marginY = (maxY - minY) >= 24 ? 3 : 0;

        return {
            x: Math.max(minX + marginX, Math.min(maxX - marginX, candidateX)),
            y: Math.max(minY + marginY, Math.min(maxY - marginY, candidateY))
        };
    }

    /**
     * Create static dashed amber Konva.Line border for an untyped kavling polygon.
     *
     * @param {Object} Konva
     * @param {Object} [options]
     * @returns {Object|null}
     */
    function createDashBorderShape(Konva, options) {
        if (!Konva || typeof Konva.Line !== 'function') {
            return null;
        }

        options = options || {};
        const idKavling = options.idKavling !== undefined ? options.idKavling : options.id_kavling;
        const targetId = options.targetId || (idKavling !== undefined && idKavling !== null ? 'kav' + idKavling : '');
        const points = parsePoints(options.points);

        const shape = new Konva.Line({
            id: 'untyped-border-' + (targetId || 'unknown'),
            name: 'siteplan-untyped-border-shape',
            points: points,
            closed: true,
            dash: BORDER_DASH.slice(),
            stroke: BORDER_COLOR,
            strokeWidth: BORDER_WIDTH,
            listening: false,
            perfectDrawEnabled: false,
            idKavling: idKavling,
            targetId: targetId
        });

        shape.idKavling = idKavling;
        shape.targetId = targetId;

        return shape;
    }

    /**
     * Create static circular '?' badge Konva.Shape for an untyped kavling.
     *
     * @param {Object} Konva
     * @param {Object} [options]
     * @returns {Object|null}
     */
    function createQuestionBadgeShape(Konva, options) {
        if (!Konva || typeof Konva.Shape !== 'function') {
            return null;
        }

        options = options || {};
        const idKavling = options.idKavling !== undefined ? options.idKavling : options.id_kavling;
        const targetId = options.targetId || (idKavling !== undefined && idKavling !== null ? 'kav' + idKavling : '');
        const points = parsePoints(options.points);
        const centroid = options.centroid || calculateCentroid(points);
        const hasActiveTiket = Boolean(options.hasActiveTiket || options.active_tiket_id || options.active_tiket_prioritas);
        const pos = options.position || resolveBadgePosition(centroid, hasActiveTiket, points);

        const shape = new Konva.Shape({
            id: 'untyped-badge-' + (targetId || 'unknown'),
            name: 'siteplan-untyped-badge-shape',
            x: pos.x,
            y: pos.y,
            listening: false,
            perfectDrawEnabled: false,
            idKavling: idKavling,
            targetId: targetId,
            hasActiveTiket: hasActiveTiket,
            sceneFunc: function(context) {
                context.beginPath();
                context.arc(0, 0, BADGE_RADIUS, 0, Math.PI * 2, false);
                context.closePath();
                context.fillStyle = BADGE_FILL;
                context.fill();
                context.lineWidth = BADGE_STROKE_WIDTH;
                context.strokeStyle = BADGE_STROKE;
                context.stroke();

                context.fillStyle = BADGE_STROKE;
                context.font = 'bold 10px sans-serif';
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillText('?', 0, 0.5);
            }
        });

        shape.idKavling = idKavling;
        shape.targetId = targetId;
        shape.hasActiveTiket = hasActiveTiket;

        return shape;
    }

    /**
     * Destroy all child shapes on the untyped overlay layer and redraw.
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
     * Build and mount static dashed borders and '?' badges for untyped kavling items.
     *
     * @param {Object} Konva
     * @param {Object} layer
     * @param {Array} items
     * @param {Function} [isBaseVisibleCallback]
     * @param {Object} [options]
     * @returns {Array}
     */
    function buildOverlayShapes(Konva, layer, items, isBaseVisibleCallback, options) {
        if (!Konva || !layer) {
            return [];
        }

        clearOverlay(layer);

        const list = Array.isArray(items) ? items : [];
        const untypedItems = list.filter(function(item) {
            if (!item) return false;
            return !item.id_tipe || Number(item.id_tipe) <= 0 || !Number.isFinite(Number(item.id_tipe));
        });

        if (untypedItems.length === 0) {
            return [];
        }

        const createdShapes = [];
        const baseOpts = options && typeof options === 'object' ? options : {};

        for (let i = 0; i < untypedItems.length; i++) {
            const item = untypedItems[i];
            const idKavling = item.id_kavling !== undefined ? item.id_kavling : item.idKavling;
            const targetId = item.targetId || (idKavling !== undefined && idKavling !== null ? 'kav' + idKavling : '');
            const pts = parsePoints(item.points);

            if (pts.length < 6) {
                continue;
            }

            if (typeof isBaseVisibleCallback === 'function' && targetId) {
                if (!isBaseVisibleCallback(targetId, item)) {
                    continue;
                }
            }

            const itemOptions = Object.assign({}, baseOpts, item, {
                idKavling: idKavling,
                targetId: targetId,
                points: pts,
                hasActiveTiket: Boolean(item.hasActiveTiket || item.active_tiket_id || item.active_tiket_prioritas)
            });

            const borderShape = createDashBorderShape(Konva, itemOptions);
            const badgeShape = createQuestionBadgeShape(Konva, itemOptions);

            if (borderShape) {
                if (typeof layer.add === 'function') {
                    layer.add(borderShape);
                }
                createdShapes.push(borderShape);
            }
            if (badgeShape) {
                if (typeof layer.add === 'function') {
                    layer.add(badgeShape);
                }
                createdShapes.push(badgeShape);
            }
        }

        if (createdShapes.length > 0 && typeof layer.batchDraw === 'function') {
            layer.batchDraw();
        }

        return createdShapes;
    }

    return {
        BORDER_COLOR: BORDER_COLOR,
        BORDER_DASH: BORDER_DASH,
        BORDER_WIDTH: BORDER_WIDTH,
        BADGE_RADIUS: BADGE_RADIUS,
        BADGE_FILL: BADGE_FILL,
        BADGE_STROKE: BADGE_STROKE,
        BADGE_STROKE_WIDTH: BADGE_STROKE_WIDTH,
        TIKET_OFFSET_DX: TIKET_OFFSET_DX,
        TIKET_OFFSET_DY: TIKET_OFFSET_DY,
        parsePoints: parsePoints,
        calculateCentroid: calculateCentroid,
        resolveBadgePosition: resolveBadgePosition,
        createDashBorderShape: createDashBorderShape,
        createQuestionBadgeShape: createQuestionBadgeShape,
        clearOverlay: clearOverlay,
        buildOverlayShapes: buildOverlayShapes
    };
});
