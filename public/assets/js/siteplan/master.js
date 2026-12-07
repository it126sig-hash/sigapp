let sv_url,
    sv_fm,
    sv_btn,
    sv_par,
    wr_pembangunan = [],
    list_jatuhtempo = [],
    filter = {
        id_cluster: [],
        id_jalan: ''
    },
    filterwarna = {
        Filter: null,
        Status: null,
        Subsidi: null,
        Komersil: null,
        Legal: null,
        Pajak: null,
        Target: null,
        MKDT: null,
        Produksi: null,
        Keuangan: null,
        'Lain-lain': null
    };

const not_found = "/images/not_found.png"

let c_date = new Date();
let c_date_m = (c_date.getMonth() + 1 > 10) ? c_date.getMonth() + 1 : "0" + (c_date.getMonth() + 1);
let today_date = c_date.getFullYear() + '-' + c_date_m + '-' + c_date.getDate();

//convert date to num
function treatAsUTC(date) {
    let result = new Date(date);
    result.setMinutes(result.getMinutes() - result.getTimezoneOffset());
    return result;
}

//cari selisih hari
function daysBetween(startDate, endDate) {
    let millisecondsPerDay = 24 * 60 * 60 * 1000;
    return (treatAsUTC(endDate) - treatAsUTC(startDate)) / millisecondsPerDay;
}

Date.prototype.toDateInputValue = (function() {
    var local = new Date(this);
    local.setMinutes(this.getMinutes() - this.getTimezoneOffset());
    return local.toJSON().slice(0, 10);
});
    let data_um = [],
        data_bb = []


    //sewwtalert2 fix error cant type after open modal
    $.fn.modal.Constructor.prototype._enforceFocus = function() {};

    const state = {
        id_kavling: null,
        id_hargajual: null,
        id_mkdt: null,
        data_um: {},
        data_bb: {},
        sisa_cicilan: 0,
        sudah_bayar: 0,
        total_cicilan: 0,
        status: {
            tab: {
                isClosed: false
            }
        }

    };


    //carousel
    $('.carousel').carousel('pause')

    //datepicker
    var fp = flatpickr(".flatpickr-human-friendly", {
            altInput: true,
            altFormat: 'F j, Y',
            dateFormat: 'Y-m-d'
        }),
        sp,
        dtt = [], //data point from selection
        batchdtt = [], // multiple data point from selection
        kav, //kavling poly
        imageInfo,
        bml_old = 0, //batch mask old
        batchMask = [], //for multiple selection
        dtt_first = [], //for multiple selection
        sceneWidth = screen.width,
        sceneHeight = Math.min(window.innerHeight, window.innerHeight * 0.7);
    //declare stage
    var stage = new Konva.Stage({
        height: sceneHeight,
        width: sceneWidth,
        container: "konva-holder",
        draggable: true
    });

    //declare layer
    var siteplan = new Konva.Layer(), //siteplan layer
        masked = new Konva.Layer(), //selection layer
        jalanOverlayLayer = new Konva.Layer({ listening: false }), // overlay segmen progres jalan layer
        targetOverlayLayer = new Konva.Layer({ listening: false }), // overlay border luar target layer
        targetKerjaOverlayLayer = new Konva.Layer({ listening: false }), // overlay multi-border target kerja layer
        untypedOverlayLayer = new Konva.Layer({ listening: false }), // overlay kavling belum bertipe layer
        tiketOverlayLayer = new Konva.Layer({ listening: false }), // overlay tiket masalah layer
        // datal = new Konva.Layer(), //kavling shape layer
        group = new Konva.Group({ //group for tooltip
            visible: false,
        }),
        shape_ket = new Konva.Image({
            x: 10,
            y: 10,
            draggable: true,
            stroke: 'red',
            scaleX: 2,
            scaleY: 2,
        }),

        manual_selection = new Konva.Group(),

        maskedGroup = new Konva.Group(), //group for selection line and number
        tooltip = new Konva.Text({ //tooltip text on hovering at kavling
            text: '',
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 12,
            lineHeight: 1.45,
            padding: 10,
            fill: '#111827',
        }),
        tooltipbg = new Konva.Rect({ //tooltip bg on hovering at kavling
            width: 260,
            height: 54,
            fill: '#ffffff',
            stroke: '#d8dde3',
            strokeWidth: 1,
            cornerRadius: 8,
            shadowColor: 'rgba(15, 23, 42, 0.16)',
            shadowBlur: 12,
            shadowOffset: { x: 0, y: 4 },
            shadowOpacity: 1,
        })

    Konva.hitOnDragEnabled = true; //for zoom on touchscreen

    group.add(tooltipbg, tooltip) //grouping tooltip bg & text
    siteplan.add(group);
    masked.add(shape_ket);
    masked.add(group);

    var hoverHighlight = SiteplanInteractionHighlight.createHoverHighlight(Konva);
    masked.add(hoverHighlight);

    var siteplanImageReady = false,
        siteplanStageReady = false,
        siteplanCanvasInitialized = false,
        siteplanFitDone = false,
        siteplanFilterReady = false,
        siteplanInitialDataRequested = false;
    var siteplanKavlingRequest = null,
        siteplanOthersRequest = null,
        siteplanLoadSequence = 0;
    let siteplanProblemItems = { kavling: [], others: [] };
    let siteplanTargetItems = [];
    let siteplanTargetKerjaGroups = [];
    let siteplanUntypedItems = [];
    let siteplanJalanItems = [];

    function targetGapBridgeStorageKey() {
        const proyekId = (typeof dt_proyek !== 'undefined' && dt_proyek && dt_proyek.id_proyek)
            ? dt_proyek.id_proyek
            : 'default';
        return 'sigapp_siteplan_target_gap_bridge_' + proyekId;
    }

    function getSavedTargetGapBridge() {
        const fallback = (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.DEFAULT_GAP_BRIDGE === 'number')
            ? SiteplanTargetOverlay.DEFAULT_GAP_BRIDGE
            : 2;
        try {
            const storage = getSiteplanStorage();
            if (!storage) return fallback;
            const raw = storage.getItem(targetGapBridgeStorageKey());
            if (raw === null || raw === '') return fallback;
            if (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.normalizeGapBridge === 'function') {
                return SiteplanTargetOverlay.normalizeGapBridge(raw);
            }
            const num = Number(raw);
            return Number.isFinite(num) ? Math.max(0, Math.min(12, Math.round(num * 10) / 10)) : fallback;
        } catch (error) {
            return fallback;
        }
    }

    function getTargetGapBridge() {
        const $input = $('#input-target-gap-bridge');
        const rawVal = $input.length ? $input.val() : undefined;
        if (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.normalizeGapBridge === 'function') {
            return SiteplanTargetOverlay.normalizeGapBridge(rawVal);
        }
        const num = Number(rawVal);
        if (rawVal === undefined || rawVal === null || rawVal === '' || !Number.isFinite(num)) {
            return 2;
        }
        return Math.max(0, Math.min(12, Math.round(num * 10) / 10));
    }

    function applyTargetGapBridgeUI(value, persist) {
        const normalized = (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.normalizeGapBridge === 'function')
            ? SiteplanTargetOverlay.normalizeGapBridge(value)
            : (Number.isFinite(Number(value)) && String(value).trim() !== '' ? Math.max(0, Math.min(12, Math.round(Number(value) * 10) / 10)) : 2);
        $('#input-target-gap-bridge-range').val(normalized);
        $('#input-target-gap-bridge').val(normalized);
        $('#target-gap-bridge-value').text(normalized + ' px');
        if (persist === true) {
            try {
                const storage = getSiteplanStorage();
                if (storage) {
                    storage.setItem(targetGapBridgeStorageKey(), String(normalized));
                }
            } catch (error) {
                // ignore storage errors
            }
        }
        return normalized;
    }

    function getCurrentTargetGapBridge() {
        return getTargetGapBridge();
    }

    function clearSiteplanTargetOverlay() {
        if (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.clearOverlay === 'function') {
            SiteplanTargetOverlay.clearOverlay(targetOverlayLayer);
        } else if (typeof targetOverlayLayer !== 'undefined' && targetOverlayLayer) {
            targetOverlayLayer.destroyChildren();
            targetOverlayLayer.batchDraw();
        }
    }

    function syncSiteplanTargetOverlay() {
        if (typeof SiteplanTargetOverlay === 'undefined' || !targetOverlayLayer) return;
        if (!isTargetFilterActive() || siteplanTargetItems.length === 0) {
            clearSiteplanTargetOverlay();
            return;
        }
        const isBaseVisible = function(targetId) {
            const baseNode = siteplan.findOne('#' + targetId);
            if (!baseNode) return false;
            return typeof baseNode.visible === 'function' ? baseNode.visible() : true;
        };
        SiteplanTargetOverlay.buildOverlayShapes(Konva, targetOverlayLayer, siteplanTargetItems, isBaseVisible, {
            strokeColor: '#000000',
            borderWidth: 2.5,
            gapBridge: getTargetGapBridge()
        });
    }

    window.targetKerjaCanvasPickMode = Boolean(window.targetKerjaCanvasPickMode);

    window.isTargetKerjaCanvasPickActive = function() {
        return Boolean(window.targetKerjaCanvasPickMode);
    };

    let targetKerjaOverlayAnim = null;

    function ensureTargetKerjaOverlayAnim() {
        if (!targetKerjaOverlayAnim
            && typeof SiteplanTargetOverlay !== 'undefined'
            && typeof SiteplanTargetOverlay.createTargetKerjaAnimation === 'function'
            && typeof targetKerjaOverlayLayer !== 'undefined'
            && targetKerjaOverlayLayer) {
            targetKerjaOverlayAnim = SiteplanTargetOverlay.createTargetKerjaAnimation(Konva, targetKerjaOverlayLayer);
        }
        return targetKerjaOverlayAnim;
    }

    function clearSiteplanTargetKerjaOverlay() {
        if (targetKerjaOverlayAnim && typeof targetKerjaOverlayAnim.stop === 'function') {
            targetKerjaOverlayAnim.stop();
        }
        if (typeof SiteplanTargetOverlay !== 'undefined' && typeof SiteplanTargetOverlay.clearOverlay === 'function') {
            SiteplanTargetOverlay.clearOverlay(targetKerjaOverlayLayer);
        } else if (typeof targetKerjaOverlayLayer !== 'undefined' && targetKerjaOverlayLayer) {
            targetKerjaOverlayLayer.destroyChildren();
            targetKerjaOverlayLayer.batchDraw();
        }
    }

    function syncSiteplanTargetKerjaOverlay() {
        if (typeof SiteplanTargetOverlay === 'undefined' || !targetKerjaOverlayLayer) return [];
        if (!Array.isArray(siteplanTargetKerjaGroups) || siteplanTargetKerjaGroups.length === 0) {
            clearSiteplanTargetKerjaOverlay();
            if (typeof window.onSiteplanTargetKerjaCanvasSynced === 'function') {
                window.onSiteplanTargetKerjaCanvasSynced();
            }
            return [];
        }

        const isBaseVisible = function(targetId) {
            const baseNode = siteplan.findOne('#' + targetId);
            if (!baseNode) return false;
            return typeof baseNode.visible === 'function' ? baseNode.visible() : true;
        };

        const shapeConf = typeof conf !== 'undefined' ? conf : null;
        const defaultGapBridge = getCurrentTargetGapBridge();
        const normalizedGroups = siteplanTargetKerjaGroups.map(function(group) {
            if (!group || typeof group !== 'object') return null;
            const resolvedStyle = (group.urgensi && typeof SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle === 'function')
                ? SiteplanTargetOverlay.resolveTargetKerjaUrgensiStyle(group.urgensi, shapeConf)
                : null;
            const rawItems = Array.isArray(group.items) ? group.items : [];
            const hydratedItems = rawItems.map(function(item) {
                if (!item || typeof item !== 'object') return item;
                if (item.points !== undefined && item.points !== null && String(item.points).trim() !== '') {
                    return item;
                }
                const idKavling = item.id_kavling !== undefined ? item.id_kavling : item.idKavling;
                if (idKavling === undefined || idKavling === null) return item;
                const baseNode = siteplan.findOne('#kav' + idKavling);
                if (!baseNode) return item;
                const nodePoints = typeof baseNode.getAttr === 'function'
                    ? baseNode.getAttr('points')
                    : (baseNode.attrs ? baseNode.attrs.points : null);
                if (!nodePoints) return item;
                return Object.assign({}, item, { points: nodePoints });
            });

            return Object.assign({}, group, {
                items: hydratedItems,
                strokeColor: group.strokeColor || (resolvedStyle ? resolvedStyle.strokeColor : undefined),
                borderWidth: group.borderWidth !== undefined ? group.borderWidth : (resolvedStyle ? resolvedStyle.borderWidth : undefined),
                dash: group.dash !== undefined ? group.dash : (resolvedStyle ? resolvedStyle.dash : undefined),
                priorityOrder: group.priorityOrder !== undefined ? group.priorityOrder : (resolvedStyle ? resolvedStyle.priorityOrder : undefined),
                gapBridge: group.gapBridge !== undefined ? group.gapBridge : defaultGapBridge
            });
        }).filter(Boolean);

        const shapes = SiteplanTargetOverlay.buildMultiOverlayShapes(
            Konva,
            targetKerjaOverlayLayer,
            normalizedGroups,
            isBaseVisible,
            { gapBridge: defaultGapBridge }
        );

        const anim = ensureTargetKerjaOverlayAnim();
        if (anim) {
            if (shapes.length > 0) {
                anim.start();
            } else {
                anim.stop();
            }
        }

        if (typeof window.onSiteplanTargetKerjaCanvasSynced === 'function') {
            window.onSiteplanTargetKerjaCanvasSynced();
        }
        return shapes;
    }

    window.syncSiteplanTargetKerjaOverlay = syncSiteplanTargetKerjaOverlay;

    window.setSiteplanTargetKerjaOverlays = function(groups) {
        siteplanTargetKerjaGroups = Array.isArray(groups) ? groups.slice() : [];
        return syncSiteplanTargetKerjaOverlay();
    };

    window.getSiteplanVisibleKavlingIds = function() {
        const visibleIds = [];
        const seen = new Set();
        if (typeof siteplan === 'undefined' || !siteplan || typeof siteplan.find !== 'function') {
            return visibleIds;
        }
        siteplan.find('.siteplan-kavling').forEach(function(node) {
            if (!node) return;
            const isVisible = typeof node.visible === 'function' ? node.visible() : true;
            if (!isVisible) return;
            const rawId = typeof node.id === 'function' ? node.id() : (node.attrs && node.attrs.id ? node.attrs.id : '');
            if (typeof rawId === 'string' && rawId.indexOf('kav') === 0) {
                const kavId = rawId.slice(3);
                if (kavId && !seen.has(kavId)) {
                    seen.add(kavId);
                    visibleIds.push(kavId);
                }
            }
        });
        return visibleIds;
    };

    window.focusSiteplanKavlingIds = function(kavlingIds) {
        const rawList = kavlingIds instanceof Set
            ? Array.from(kavlingIds)
            : (Array.isArray(kavlingIds) ? kavlingIds : (kavlingIds !== undefined && kavlingIds !== null ? [kavlingIds] : []));
        if (rawList.length === 0 || typeof siteplan === 'undefined' || !siteplan) {
            return false;
        }

        const nodes = [];
        const seen = new Set();
        rawList.forEach(function(rawId) {
            const cleanId = String(rawId == null ? '' : rawId).trim().replace(/^kav/i, '');
            if (!cleanId || seen.has(cleanId)) return;
            seen.add(cleanId);
            const node = siteplan.findOne('#kav' + cleanId);
            if (!node) return;
            const isVisible = typeof node.visible === 'function' ? node.visible() : true;
            if (isVisible) {
                nodes.push(node);
            }
        });

        if (nodes.length === 0) {
            return false;
        }
        if (nodes.length === 1) {
            return focusSiteplanLocation(nodes[0]);
        }

        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        let hasValidBounds = false;
        nodes.forEach(function(node) {
            if (typeof node.getClientRect !== 'function') return;
            const rect = node.getClientRect({
                relativeTo: siteplan,
                skipShadow: true
            });
            if (!rect || rect.width <= 0 || rect.height <= 0) return;
            hasValidBounds = true;
            if (rect.x < minX) minX = rect.x;
            if (rect.y < minY) minY = rect.y;
            if (rect.x + rect.width > maxX) maxX = rect.x + rect.width;
            if (rect.y + rect.height > maxY) maxY = rect.y + rect.height;
        });

        if (!hasValidBounds) {
            return false;
        }

        const boundsWidth = maxX - minX;
        const boundsHeight = maxY - minY;
        if (boundsWidth <= 0 || boundsHeight <= 0) {
            return false;
        }

        const viewportWidth = stage.width();
        const viewportHeight = stage.height();
        const paddingFactor = 1.35;
        const fitScaleX = viewportWidth / Math.max(boundsWidth * paddingFactor, 1);
        const fitScaleY = viewportHeight / Math.max(boundsHeight * paddingFactor, 1);
        const minScale = (imageObj && imageObj.width && imageObj.height)
            ? Math.min(viewportWidth / imageObj.width, viewportHeight / imageObj.height) * 0.8
            : 0.1;
        const targetScale = Math.max(minScale, Math.min(fitScaleX, fitScaleY, 1.5));
        const centerX = minX + (boundsWidth / 2);
        const centerY = minY + (boundsHeight / 2);

        group.scale({
            x: 1 / targetScale,
            y: 1 / targetScale
        });

        new Konva.Tween({
            node: stage,
            duration: 0.45,
            scaleX: targetScale,
            scaleY: targetScale,
            x: (viewportWidth / 2) - (centerX * targetScale),
            y: (viewportHeight / 2) - (centerY * targetScale),
            easing: Konva.Easings.EaseInOut
        }).play();

        return true;
    }

    function clearSiteplanUntypedOverlay() {
        if (typeof SiteplanUntypedOverlay !== 'undefined' && typeof SiteplanUntypedOverlay.clearOverlay === 'function') {
            SiteplanUntypedOverlay.clearOverlay(untypedOverlayLayer);
        } else if (typeof untypedOverlayLayer !== 'undefined' && untypedOverlayLayer) {
            untypedOverlayLayer.destroyChildren();
            untypedOverlayLayer.batchDraw();
        }
    }

    function syncSiteplanUntypedOverlay() {
        if (typeof SiteplanUntypedOverlay === 'undefined' || !untypedOverlayLayer) return;
        if (siteplanUntypedItems.length === 0) {
            clearSiteplanUntypedOverlay();
            return;
        }
        const isBaseVisible = function(targetId) {
            const baseNode = siteplan.findOne('#' + targetId);
            if (!baseNode) return false;
            return typeof baseNode.visible === 'function' ? baseNode.visible() : true;
        };
        SiteplanUntypedOverlay.buildOverlayShapes(Konva, untypedOverlayLayer, siteplanUntypedItems, isBaseVisible);
    }

    function syncSiteplanTiketOverlay() {
        if (typeof SiteplanTiketOverlay === 'undefined' || !tiketOverlayLayer) return;
        const allProblemItems = [].concat(siteplanProblemItems.kavling || [], siteplanProblemItems.others || []);
        const isBaseVisible = function(targetId) {
            const baseNode = siteplan.findOne('#' + targetId);
            if (!baseNode) return false;
            return typeof baseNode.visible === 'function' ? baseNode.visible() : true;
        };
        SiteplanTiketOverlay.buildOverlayShapes(Konva, tiketOverlayLayer, allProblemItems, conf, isBaseVisible);
    }

    function parseJalanCoordsList(raw) {
        if (Array.isArray(raw)) {
            const nums = raw.map(Number).filter(Number.isFinite);
            const pts = [];
            for (let i = 0; i + 1 < nums.length; i += 2) {
                pts.push({ x: nums[i], y: nums[i + 1] });
            }
            return pts;
        }
        if (typeof raw === 'string' && raw.trim() !== '') {
            const nums = raw.replace(/[\[\]]/g, '').split(',').map(function(v) {
                return Number(String(v).trim());
            }).filter(Number.isFinite);
            const pts = [];
            for (let i = 0; i + 1 < nums.length; i += 2) {
                pts.push({ x: nums[i], y: nums[i + 1] });
            }
            return pts;
        }
        return [];
    }

    function computeJalanAxisMetrics(flatPoints) {
        const nums = Array.isArray(flatPoints) ? flatPoints.map(Number).filter(Number.isFinite) : [];
        if (nums.length < 6) {
            return { axis: [], width: 8 };
        }

        if (typeof PolygonClip !== 'undefined' && typeof PolygonClip.computeMABR === 'function') {
            const mabr = PolygonClip.computeMABR(nums);
            if (mabr && Array.isArray(mabr.points) && mabr.points.length >= 8) {
                const p0 = { x: mabr.points[0], y: mabr.points[1] };
                const p1 = { x: mabr.points[2], y: mabr.points[3] };
                const p2 = { x: mabr.points[4], y: mabr.points[5] };
                const p3 = { x: mabr.points[6], y: mabr.points[7] };

                const len01 = Math.hypot(p1.x - p0.x, p1.y - p0.y);
                const len12 = Math.hypot(p2.x - p1.x, p2.y - p1.y);
                const shortSide = Math.min(len01, len12);

                let startPt;
                let endPt;
                if (len01 >= len12) {
                    startPt = { x: (p0.x + p3.x) / 2, y: (p0.y + p3.y) / 2 };
                    endPt = { x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2 };
                } else {
                    startPt = { x: (p0.x + p1.x) / 2, y: (p0.y + p1.y) / 2 };
                    endPt = { x: (p3.x + p2.x) / 2, y: (p3.y + p2.y) / 2 };
                }

                if (startPt.y > endPt.y + 1 || (Math.abs(startPt.y - endPt.y) <= 1 && startPt.x > endPt.x)) {
                    const tmp = startPt;
                    startPt = endPt;
                    endPt = tmp;
                }

                return {
                    axis: [startPt, endPt],
                    width: Math.max(4, shortSide)
                };
            }
        }

        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        for (let i = 0; i + 1 < nums.length; i += 2) {
            if (nums[i] < minX) minX = nums[i];
            if (nums[i] > maxX) maxX = nums[i];
            if (nums[i + 1] < minY) minY = nums[i + 1];
            if (nums[i + 1] > maxY) maxY = nums[i + 1];
        }

        const w = maxX - minX;
        const h = maxY - minY;
        const shortSide = Math.min(w, h);
        const axis = w >= h
            ? [{ x: minX, y: (minY + maxY) / 2 }, { x: maxX, y: (minY + maxY) / 2 }]
            : [{ x: (minX + maxX) / 2, y: minY }, { x: (minX + maxX) / 2, y: maxY }];

        return {
            axis: axis,
            width: Math.max(4, shortSide)
        };
    }

    function resolveJalanCenterlineAndWidth(arahPoints, flatPolyPoints) {
        const metrics = computeJalanAxisMetrics(flatPolyPoints);
        const arahList = parseJalanCoordsList(arahPoints);
        return {
            line: arahList.length >= 2 ? arahList : metrics.axis,
            strokeWidth: metrics.width
        };
    }

    function getJalanPolylineMetrics(pointsList) {
        if (!Array.isArray(pointsList) || pointsList.length === 0) {
            return { cum: [0], totalLen: 0 };
        }
        const cum = [0];
        let totalLen = 0;
        for (let i = 1; i < pointsList.length; i++) {
            const dx = (Number(pointsList[i].x) || 0) - (Number(pointsList[i - 1].x) || 0);
            const dy = (Number(pointsList[i].y) || 0) - (Number(pointsList[i - 1].y) || 0);
            totalLen += Math.hypot(dx, dy);
            cum.push(totalLen);
        }
        return { cum: cum, totalLen: totalLen };
    }

    function pointAlongJalanPolyline(pointsList, cum, totalLen, targetDist) {
        if (!Array.isArray(pointsList) || pointsList.length === 0) {
            return null;
        }
        if (pointsList.length === 1 || totalLen <= 0.001) {
            return { x: Number(pointsList[0].x) || 0, y: Number(pointsList[0].y) || 0 };
        }
        const clamped = Math.max(0, Math.min(totalLen, targetDist));
        for (let i = 1; i < cum.length; i++) {
            if (clamped <= cum[i] || i === cum.length - 1) {
                const segLen = cum[i] - cum[i - 1];
                const t = segLen > 0 ? (clamped - cum[i - 1]) / segLen : 0;
                const ax = Number(pointsList[i - 1].x) || 0;
                const ay = Number(pointsList[i - 1].y) || 0;
                const bx = Number(pointsList[i].x) || 0;
                const by = Number(pointsList[i].y) || 0;
                return {
                    x: ax + t * (bx - ax),
                    y: ay + t * (by - ay)
                };
            }
        }
        const last = pointsList[pointsList.length - 1];
        return { x: Number(last.x) || 0, y: Number(last.y) || 0 };
    }

    function interpolatePointAtPercent(centerline, percent) {
        if (!Array.isArray(centerline) || centerline.length === 0) {
            return null;
        }
        const pct = Math.max(0, Math.min(100, Number(percent) || 0));
        const metrics = getJalanPolylineMetrics(centerline);
        const targetDist = (pct / 100) * metrics.totalLen;
        return pointAlongJalanPolyline(centerline, metrics.cum, metrics.totalLen, targetDist);
    }

    function projectPointToPolyline(point, centerline) {
        if (!point || !Number.isFinite(Number(point.x)) || !Number.isFinite(Number(point.y))) {
            return null;
        }
        if (!Array.isArray(centerline) || centerline.length < 2) {
            return null;
        }

        const px = Number(point.x);
        const py = Number(point.y);
        const metrics = getJalanPolylineMetrics(centerline);
        const cum = metrics.cum;
        const totalLen = metrics.totalLen;

        if (totalLen <= 0.001) {
            const p0 = { x: Number(centerline[0].x) || 0, y: Number(centerline[0].y) || 0 };
            return {
                percent: 0,
                snappedPoint: p0,
                distance: Math.hypot(px - p0.x, py - p0.y),
                distAlong: 0,
                totalLen: 0
            };
        }

        let bestDist = Infinity;
        let bestPt = { x: Number(centerline[0].x) || 0, y: Number(centerline[0].y) || 0 };
        let bestDistAlong = 0;

        for (let i = 1; i < centerline.length; i++) {
            const ax = Number(centerline[i - 1].x) || 0;
            const ay = Number(centerline[i - 1].y) || 0;
            const bx = Number(centerline[i].x) || 0;
            const by = Number(centerline[i].y) || 0;
            const dx = bx - ax;
            const dy = by - ay;
            const segLenSq = (dx * dx) + (dy * dy);

            let t = 0;
            if (segLenSq > 0) {
                t = ((px - ax) * dx + (py - ay) * dy) / segLenSq;
                t = Math.max(0, Math.min(1, t));
            }

            const projX = ax + t * dx;
            const projY = ay + t * dy;
            const dist = Math.hypot(px - projX, py - projY);

            if (dist < bestDist) {
                bestDist = dist;
                bestPt = { x: projX, y: projY };
                bestDistAlong = cum[i - 1] + (t * Math.sqrt(segLenSq));
            }
        }

        const rawPct = (bestDistAlong / totalLen) * 100;
        const percent = Math.max(0, Math.min(100, Math.round(rawPct)));

        return {
            percent: percent,
            snappedPoint: bestPt,
            distance: bestDist,
            distAlong: bestDistAlong,
            totalLen: totalLen
        };
    }

    function angleAlongJalanPolyline(pointsList, cum, totalLen, targetDist) {
        if (!Array.isArray(pointsList) || pointsList.length < 2 || totalLen <= 0.001) {
            return 0;
        }
        const clamped = Math.max(0, Math.min(totalLen, targetDist));
        let fallbackAngle = 0;
        for (let i = 1; i < cum.length; i++) {
            const ax = Number(pointsList[i - 1].x) || 0;
            const ay = Number(pointsList[i - 1].y) || 0;
            const bx = Number(pointsList[i].x) || 0;
            const by = Number(pointsList[i].y) || 0;
            const dx = bx - ax;
            const dy = by - ay;
            if (Math.hypot(dx, dy) > 0.0001) {
                let angleDeg = Math.atan2(dy, dx) * 180 / Math.PI;
                if (angleDeg > 90) {
                    angleDeg -= 180;
                } else if (angleDeg < -90) {
                    angleDeg += 180;
                }
                fallbackAngle = angleDeg;
                if (clamped <= cum[i] || i === cum.length - 1) {
                    return angleDeg;
                }
            }
        }
        return fallbackAngle;
    }

    function sliceJalanPolyline(pointsList, startPct, endPct) {
        if (!Array.isArray(pointsList) || pointsList.length < 2) {
            return { points: [], mid: null, midAngle: 0, start: null, end: null };
        }

        const a = Math.max(0, Math.min(100, Number(startPct) || 0));
        const b = Math.max(0, Math.min(100, Number(endPct) || 0));
        if (b <= a) {
            return { points: [], mid: null, midAngle: 0, start: null, end: null };
        }

        const metrics = getJalanPolylineMetrics(pointsList);
        const cum = metrics.cum;
        const totalLen = metrics.totalLen;

        if (totalLen <= 0.001) {
            return { points: [], mid: null, midAngle: 0, start: null, end: null };
        }

        const distStart = (a / 100) * totalLen;
        const distEnd = (b / 100) * totalLen;
        const distMid = (distStart + distEnd) / 2;

        const startPt = pointAlongJalanPolyline(pointsList, cum, totalLen, distStart);
        const endPt = pointAlongJalanPolyline(pointsList, cum, totalLen, distEnd);
        const midPt = pointAlongJalanPolyline(pointsList, cum, totalLen, distMid);
        const midAngle = angleAlongJalanPolyline(pointsList, cum, totalLen, distMid);

        const flat = [startPt.x, startPt.y];
        for (let i = 1; i < pointsList.length - 1; i++) {
            if (cum[i] > distStart && cum[i] < distEnd) {
                flat.push(pointsList[i].x, pointsList[i].y);
            }
        }
        flat.push(endPt.x, endPt.y);

        return { points: flat, mid: midPt, midAngle: midAngle, start: startPt, end: endPt };
    }

    window.SiteplanJalanHelper = {
        parseCoords: parseJalanCoordsList,
        resolveCenterlineAndWidth: resolveJalanCenterlineAndWidth,
        slicePolyline: sliceJalanPolyline,
        interpolatePointAtPercent: interpolatePointAtPercent,
        projectPointToPolyline: projectPointToPolyline
    };

    function getJalanSegmentColor(progres) {
        const val = Number(progres) || 0;
        if (val >= 100) return '#6c757d';
        return '#ff9f43';
    }

    function createPolygonClipFunc(flatPoly) {
        if (!Array.isArray(flatPoly) || flatPoly.length < 6) {
            return null;
        }
        return function(ctx) {
            ctx.beginPath();
            ctx.moveTo(Number(flatPoly[0]) || 0, Number(flatPoly[1]) || 0);
            for (let i = 2; i + 1 < flatPoly.length; i += 2) {
                ctx.lineTo(Number(flatPoly[i]) || 0, Number(flatPoly[i + 1]) || 0);
            }
            ctx.closePath();
        };
    }

    function isPointInJalanPolygon(pt, polyPts) {
        if (!pt || !Array.isArray(polyPts) || polyPts.length < 3) {
            return false;
        }
        const px = Number(pt.x);
        const py = Number(pt.y);
        if (!Number.isFinite(px) || !Number.isFinite(py)) {
            return false;
        }
        let inside = false;
        for (let i = 0, j = polyPts.length - 1; i < polyPts.length; j = i++) {
            const xi = Number(polyPts[i].x) || 0;
            const yi = Number(polyPts[i].y) || 0;
            const xj = Number(polyPts[j].x) || 0;
            const yj = Number(polyPts[j].y) || 0;
            const intersect = ((yi > py) !== (yj > py)) &&
                (px < ((xj - xi) * (py - yi)) / (yj - yi) + xi);
            if (intersect) {
                inside = !inside;
            }
        }
        return inside;
    }

    function rayDistanceToJalanPolygon(origin, dirX, dirY, polyPts, maxDist) {
        const limit = Number.isFinite(Number(maxDist)) && Number(maxDist) > 0 ? Number(maxDist) : 0;
        if (!origin || !Array.isArray(polyPts) || polyPts.length < 3 || limit <= 0) {
            return limit;
        }
        const ox = Number(origin.x);
        const oy = Number(origin.y);
        const dirLen = Math.hypot(Number(dirX) || 0, Number(dirY) || 0);
        if (!Number.isFinite(ox) || !Number.isFinite(oy) || dirLen <= 1e-9) {
            return limit;
        }
        const dx = Number(dirX) / dirLen;
        const dy = Number(dirY) / dirLen;
        let minT = limit;

        for (let i = 0, j = polyPts.length - 1; i < polyPts.length; j = i++) {
            const ax = Number(polyPts[j].x) || 0;
            const ay = Number(polyPts[j].y) || 0;
            const bx = Number(polyPts[i].x) || 0;
            const by = Number(polyPts[i].y) || 0;
            const ex = bx - ax;
            const ey = by - ay;
            const denom = (dx * ey) - (dy * ex);
            if (Math.abs(denom) < 1e-9) {
                continue;
            }
            const wx = ax - ox;
            const wy = ay - oy;
            const t = ((wx * ey) - (wy * ex)) / denom;
            const u = ((wx * dy) - (wy * dx)) / denom;
            if (t > 1e-4 && t < minT && u >= -1e-6 && u <= 1 + 1e-6) {
                minT = t;
            }
        }
        return minT;
    }

    function getRotatedTextCorners(x, y, width, height, offsetX, offsetY, angleDeg) {
        const rad = (Number(angleDeg) || 0) * Math.PI / 180;
        const cos = Math.cos(rad);
        const sin = Math.sin(rad);
        const ox = Number(offsetX) || 0;
        const oy = Number(offsetY) || 0;
        const w = Number(width) || 0;
        const h = Number(height) || 0;
        const px = Number(x) || 0;
        const py = Number(y) || 0;
        const localCorners = [
            { lx: 0, ly: 0 },
            { lx: w, ly: 0 },
            { lx: w, ly: h },
            { lx: 0, ly: h }
        ];
        return localCorners.map(function(c) {
            const dx = c.lx - ox;
            const dy = c.ly - oy;
            return {
                x: px + (dx * cos) - (dy * sin),
                y: py + (dx * sin) + (dy * cos)
            };
        });
    }

    function getJalanDirectionAtPercent(centerline, percent) {
        if (!Array.isArray(centerline) || centerline.length < 2) {
            return { ux: 1, uy: 0, angleDeg: 0 };
        }
        const metrics = getJalanPolylineMetrics(centerline);
        const cum = metrics.cum;
        const totalLen = metrics.totalLen;
        if (totalLen <= 0.001) {
            return { ux: 1, uy: 0, angleDeg: 0 };
        }
        const pct = Math.max(0, Math.min(100, Number(percent) || 0));
        const clamped = Math.max(0, Math.min(totalLen, (pct / 100) * totalLen));
        let fallback = { ux: 1, uy: 0, angleDeg: 0 };

        for (let i = 1; i < cum.length; i++) {
            const ax = Number(centerline[i - 1].x) || 0;
            const ay = Number(centerline[i - 1].y) || 0;
            const bx = Number(centerline[i].x) || 0;
            const by = Number(centerline[i].y) || 0;
            const dx = bx - ax;
            const dy = by - ay;
            const segLen = Math.hypot(dx, dy);
            if (segLen > 0.0001) {
                let angleDeg = Math.atan2(dy, dx) * 180 / Math.PI;
                if (angleDeg > 90) {
                    angleDeg -= 180;
                } else if (angleDeg < -90) {
                    angleDeg += 180;
                }
                fallback = {
                    ux: dx / segLen,
                    uy: dy / segLen,
                    angleDeg: angleDeg
                };
                if (clamped <= cum[i] || i === cum.length - 1) {
                    return fallback;
                }
            }
        }
        return fallback;
    }

    function addJalanStartCornerText(labelsGroup, centerline, pctStart, textStr, roadStrokeWidth, polyPts) {
        if (!labelsGroup || !Array.isArray(centerline) || centerline.length < 2 || !textStr) {
            return;
        }
        const startPt = interpolatePointAtPercent(centerline, pctStart);
        if (!startPt) {
            return;
        }

        const dir = getJalanDirectionAtPercent(centerline, pctStart);
        const angleDeg = dir.angleDeg;
        const ux = dir.ux;
        const uy = dir.uy;

        const rad = angleDeg * Math.PI / 180;
        const tx = Math.cos(rad);
        const ty = Math.sin(rad);
        const nx = Math.sin(rad);
        const ny = -Math.cos(rad);
        const dot = (ux * tx) + (uy * ty);

        const hasPoly = Array.isArray(polyPts) && polyPts.length >= 3;
        let anchorPt = { x: startPt.x, y: startPt.y };
        let anchorBase = { x: startPt.x + (ux * 4), y: startPt.y + (uy * 4) };
        let dTop = roadStrokeWidth / 2;
        let dBot = roadStrokeWidth / 2;

        if (hasPoly) {
            if (!isPointInJalanPolygon(anchorPt, polyPts)) {
                const snapSteps = [4, 8, 14, 20, 28, 36];
                for (let s = 0; s < snapSteps.length; s++) {
                    const candidatePt = {
                        x: startPt.x + (ux * snapSteps[s]),
                        y: startPt.y + (uy * snapSteps[s])
                    };
                    if (isPointInJalanPolygon(candidatePt, polyPts)) {
                        anchorPt = candidatePt;
                        break;
                    }
                }
            }
            anchorBase = {
                x: anchorPt.x + (ux * 4),
                y: anchorPt.y + (uy * 4)
            };
            if (!isPointInJalanPolygon(anchorBase, polyPts)) {
                anchorBase = { x: anchorPt.x, y: anchorPt.y };
            }
            dTop = rayDistanceToJalanPolygon(anchorBase, nx, ny, polyPts, roadStrokeWidth);
            dBot = rayDistanceToJalanPolygon(anchorBase, -nx, -ny, polyPts, roadStrokeWidth);
        }

        const localWidth = Math.max(8, dTop + dBot);
        const labelFontSize = Math.max(6.5, Math.min(9, Math.round(localWidth * 0.17)));

        const textNode = new Konva.Text({
            x: anchorBase.x,
            y: anchorBase.y,
            text: String(textStr),
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: labelFontSize,
            fontStyle: 'bold',
            lineHeight: 1.1,
            align: dot >= 0 ? 'left' : 'right',
            fill: '#ffffff',
            stroke: 'rgba(15, 23, 42, 0.85)',
            strokeWidth: 2,
            fillAfterStrokeEnabled: true,
            rotation: angleDeg,
            listening: false
        });
        const textW = textNode.width();
        const textH = textNode.height();
        const offsetX = dot >= 0 ? 0 : textW;

        let chosenX = anchorBase.x + (nx * Math.max(0, (roadStrokeWidth / 2) - 3));
        let chosenY = anchorBase.y + (ny * Math.max(0, (roadStrokeWidth / 2) - 3));
        let chosenOffsetY = 0;

        if (hasPoly) {
            const inwardSteps = [4, 10, 18];
            let bestFit = null;
            let foundAll = false;

            for (let candIdx = 0; candIdx < 3 && !foundAll; candIdx++) {
                for (let iIdx = 0; iIdx < inwardSteps.length; iIdx++) {
                    const inw = inwardSteps[iIdx];
                    const testOrigin = {
                        x: anchorPt.x + (ux * inw),
                        y: anchorPt.y + (uy * inw)
                    };
                    if (inw > 4 && !isPointInJalanPolygon(testOrigin, polyPts)) {
                        continue;
                    }

                    const cTop = rayDistanceToJalanPolygon(testOrigin, nx, ny, polyPts, roadStrokeWidth);
                    const cBot = rayDistanceToJalanPolygon(testOrigin, -nx, -ny, polyPts, roadStrokeWidth);

                    let edgeInset;
                    let candOffsetY;
                    if (candIdx === 0) {
                        edgeInset = Math.max(0, cTop - 2.5);
                        candOffsetY = 0;
                    } else if (candIdx === 1) {
                        edgeInset = Math.max(0, cTop * 0.45);
                        candOffsetY = 0;
                    } else {
                        edgeInset = (cTop - cBot) / 2;
                        candOffsetY = textH / 2;
                    }

                    const cx = testOrigin.x + (nx * edgeInset);
                    const cy = testOrigin.y + (ny * edgeInset);
                    const corners = getRotatedTextCorners(cx, cy, textW, textH, offsetX, candOffsetY, angleDeg);
                    let insideCount = 0;
                    for (let c = 0; c < corners.length; c++) {
                        if (isPointInJalanPolygon(corners[c], polyPts)) {
                            insideCount++;
                        }
                    }

                    if (insideCount === 4) {
                        bestFit = { x: cx, y: cy, offsetY: candOffsetY, insideCount: 4, candIdx: candIdx };
                        foundAll = true;
                        break;
                    }

                    if (!bestFit ||
                        insideCount > bestFit.insideCount ||
                        (insideCount === bestFit.insideCount && candIdx === 2 && bestFit.candIdx !== 2)) {
                        bestFit = { x: cx, y: cy, offsetY: candOffsetY, insideCount: insideCount, candIdx: candIdx };
                    }
                }
            }

            if (bestFit) {
                chosenX = bestFit.x;
                chosenY = bestFit.y;
                chosenOffsetY = bestFit.offsetY;
            } else {
                const centerInset = (dTop - dBot) / 2;
                chosenX = anchorBase.x + (nx * centerInset);
                chosenY = anchorBase.y + (ny * centerInset);
                chosenOffsetY = textH / 2;
            }
        }

        textNode.x(chosenX);
        textNode.y(chosenY);
        textNode.offsetX(offsetX);
        textNode.offsetY(chosenOffsetY);
        labelsGroup.add(textNode);
    }

    function clearSiteplanJalanOverlay() {
        if (typeof siteplan !== 'undefined' && siteplan) {
            const existingBars = siteplan.find('#siteplan-jalan-bars-group');
            if (existingBars && existingBars.length) {
                existingBars.forEach(function(node) { node.destroy(); });
            }
            siteplan.batchDraw();
        }
        if (typeof jalanOverlayLayer !== 'undefined' && jalanOverlayLayer) {
            jalanOverlayLayer.destroyChildren();
            jalanOverlayLayer.batchDraw();
        }
    }

    function syncSiteplanJalanOverlay() {
        if (typeof jalanOverlayLayer === 'undefined' || !jalanOverlayLayer) return;
        jalanOverlayLayer.destroyChildren();

        if (typeof siteplan !== 'undefined' && siteplan) {
            const existingBars = siteplan.find('#siteplan-jalan-bars-group');
            if (existingBars && existingBars.length) {
                existingBars.forEach(function(node) { node.destroy(); });
            }
        }

        if (!Array.isArray(siteplanJalanItems) || siteplanJalanItems.length === 0) {
            if (typeof siteplan !== 'undefined' && siteplan) {
                siteplan.batchDraw();
            }
            jalanOverlayLayer.batchDraw();
            return;
        }

        const barsContainer = new Konva.Group({
            id: 'siteplan-jalan-bars-group',
            name: 'siteplan-jalan-bars',
            listening: false
        });
        if (typeof siteplan !== 'undefined' && siteplan) {
            siteplan.add(barsContainer);
        }

        const labelsGroup = new Konva.Group({ listening: false });

        siteplanJalanItems.forEach(function(item) {
            const baseNode = (typeof siteplan !== 'undefined' && siteplan)
                ? siteplan.findOne('#others' + item.id)
                : null;
            if (baseNode && typeof baseNode.visible === 'function' && !baseNode.visible()) {
                return;
            }
            const segments = Array.isArray(item.segments) ? item.segments : [];

            const polyPoints = parseJalanCoordsList(item.points);
            let flatPoly = [];
            polyPoints.forEach(function(pt) { flatPoly.push(pt.x, pt.y); });
            if (flatPoly.length < 6 && baseNode && typeof baseNode.points === 'function') {
                flatPoly = baseNode.points() || [];
            }
            const resolvedPolyPoints = polyPoints.length >= 3
                ? polyPoints
                : (function() {
                    const pts = [];
                    for (let i = 0; i + 1 < flatPoly.length; i += 2) {
                        pts.push({ x: Number(flatPoly[i]) || 0, y: Number(flatPoly[i + 1]) || 0 });
                    }
                    return pts;
                })();

            const resolved = resolveJalanCenterlineAndWidth(item.arah_points, flatPoly);
            const roadStrokeWidth = Math.max(4, (resolved.strokeWidth || 8) * 1.15);

            if (!segments.length) {
                if (baseNode) {
                    baseNode.fill('#e2e8f0');
                    baseNode.globalCompositeOperation('multiply');
                }
                if (resolved.line.length >= 2) {
                    addJalanStartCornerText(labelsGroup, resolved.line, 0, '0%', roadStrokeWidth, resolvedPolyPoints);
                }
                return;
            }

            if (!resolved.line.length) return;

            if (baseNode) {
                baseNode.fill('#ffffff');
                baseNode.globalCompositeOperation('multiply');
            }

            const clipFn = createPolygonClipFunc(flatPoly);
            const barGroup = clipFn
                ? new Konva.Group({ listening: false, clipFunc: clipFn })
                : new Konva.Group({ listening: false });

            const coveredIntervals = segments
                .map(function(seg) {
                    const a = Math.max(0, Math.min(100, Number(seg.titik_awal) || 0));
                    const b = Math.max(0, Math.min(100, Number(seg.titik_akhir) || 0));
                    return b > a ? [a, b] : null;
                })
                .filter(Boolean)
                .sort(function(x, y) { return x[0] - y[0]; });

            const mergedIntervals = [];
            coveredIntervals.forEach(function(iv) {
                if (!mergedIntervals.length || iv[0] > mergedIntervals[mergedIntervals.length - 1][1]) {
                    mergedIntervals.push([iv[0], iv[1]]);
                } else {
                    mergedIntervals[mergedIntervals.length - 1][1] = Math.max(
                        mergedIntervals[mergedIntervals.length - 1][1],
                        iv[1]
                    );
                }
            });

            const gapIntervals = [];
            let cursor = 0;
            mergedIntervals.forEach(function(iv) {
                if (iv[0] - cursor > 0.01) {
                    gapIntervals.push([cursor, iv[0]]);
                }
                cursor = Math.max(cursor, iv[1]);
            });
            if (100 - cursor > 0.01) {
                gapIntervals.push([cursor, 100]);
            }

            gapIntervals.forEach(function(gap) {
                const gapSliced = sliceJalanPolyline(resolved.line, gap[0], gap[1]);
                if (gapSliced.points.length < 4) return;
                barGroup.add(new Konva.Line({
                    points: gapSliced.points,
                    stroke: '#e2e8f0',
                    strokeWidth: roadStrokeWidth,
                    globalCompositeOperation: 'multiply',
                    opacity: 0.92,
                    lineCap: 'butt',
                    lineJoin: 'round',
                    listening: false
                }));
            });

            segments.forEach(function(seg) {
                const sliced = sliceJalanPolyline(resolved.line, seg.titik_awal, seg.titik_akhir);
                if (sliced.points.length < 4) return;

                const prog = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
                const color = getJalanSegmentColor(prog);

                barGroup.add(new Konva.Line({
                    points: sliced.points,
                    stroke: color,
                    strokeWidth: roadStrokeWidth,
                    globalCompositeOperation: 'multiply',
                    opacity: 0.92,
                    lineCap: 'butt',
                    lineJoin: 'round',
                    listening: false
                }));

                const pctStart = Math.max(0, Math.min(100, Number(seg.titik_awal) || 0));
                let labelStr = '100%';
                if (prog < 100) {
                    const segName = (seg.nama_segmen && String(seg.nama_segmen).trim() !== '')
                        ? String(seg.nama_segmen).trim()
                        : '';
                    const jobName = (seg.jenis_pekerjaan && String(seg.jenis_pekerjaan).trim() !== '')
                        ? String(seg.jenis_pekerjaan).trim()
                        : '';
                    const titleParts = [];
                    if (segName) {
                        titleParts.push(segName);
                    }
                    if (jobName && jobName.toLowerCase() !== segName.toLowerCase()) {
                        titleParts.push(jobName);
                    }
                    labelStr = titleParts.length
                        ? (titleParts.join(' • ') + ' ' + prog + '%')
                        : (prog + '%');
                }
                addJalanStartCornerText(labelsGroup, resolved.line, pctStart, labelStr, roadStrokeWidth, resolvedPolyPoints);
            });

            barsContainer.add(barGroup);
        });

        if (typeof siteplan !== 'undefined' && siteplan) {
            siteplan.batchDraw();
        }
        jalanOverlayLayer.add(labelsGroup);
        jalanOverlayLayer.batchDraw();
    }

    window.syncSiteplanJalanOverlay = syncSiteplanJalanOverlay;

    window.clearProduksiJalanSegmentPreview = function() {
        if (typeof masked === 'undefined' || !masked) return;
        const existing = masked.find('#prod-jalan-segment-preview-group');
        if (existing && existing.length) {
            existing.forEach(function(node) { node.destroy(); });
        }
        masked.batchDraw();
    };

    function resolveSiteplanJalanGeometry(idOthers) {
        const cleanId = Number(idOthers) || 0;
        if (cleanId <= 0 || typeof siteplan === 'undefined' || !siteplan) return null;

        const node = siteplan.findOne('#others' + cleanId);
        let polyPoints = node && typeof node.points === 'function' ? node.points() : null;
        let arahPoints = node && typeof node.getAttr === 'function' && node.getAttr('data')
            ? node.getAttr('data').arah_points
            : '';

        if (!polyPoints || polyPoints.length < 6) {
            const cached = siteplanJalanItems.find(function(it) { return Number(it.id) === cleanId; });
            if (!cached) return null;
            const parsed = parseJalanCoordsList(cached.points);
            polyPoints = [];
            parsed.forEach(function(pt) { polyPoints.push(pt.x, pt.y); });
            arahPoints = cached.arah_points || '';
        }

        const resolved = resolveJalanCenterlineAndWidth(arahPoints, polyPoints);
        return {
            line: resolved.line,
            strokeWidth: resolved.strokeWidth,
            polyPoints: Array.isArray(polyPoints) ? polyPoints : []
        };
    }

    window.previewProduksiJalanSegment = function(idOthers, titikAwal, titikAkhir) {
        if (typeof window.clearProduksiJalanSegmentPreview === 'function') {
            window.clearProduksiJalanSegmentPreview();
        }
        if (typeof masked === 'undefined' || !masked || typeof siteplan === 'undefined' || !siteplan) return;

        const resolved = resolveSiteplanJalanGeometry(idOthers);
        if (!resolved || !resolved.line || resolved.line.length < 2) return;
        const sliced = sliceJalanPolyline(resolved.line, titikAwal, titikAkhir);
        if (sliced.points.length < 4) return;

        const roadStrokeWidth = Math.max(4, (resolved.strokeWidth || 8) * 1.15);
        const clipFn = createPolygonClipFunc(resolved.polyPoints);

        const previewGroup = new Konva.Group({
            id: 'prod-jalan-segment-preview-group',
            listening: false
        });

        const stripGroup = clipFn
            ? new Konva.Group({ listening: false, clipFunc: clipFn })
            : new Konva.Group({ listening: false });

        stripGroup.add(new Konva.Line({
            points: sliced.points,
            stroke: '#ffffff',
            strokeWidth: roadStrokeWidth + 3,
            opacity: 0.92,
            lineCap: 'butt',
            lineJoin: 'round'
        }));

        stripGroup.add(new Konva.Line({
            points: sliced.points,
            stroke: '#2057a3',
            strokeWidth: roadStrokeWidth,
            opacity: 0.95,
            lineCap: 'butt',
            lineJoin: 'round'
        }));

        previewGroup.add(stripGroup);

        if (sliced.start) {
            previewGroup.add(new Konva.Circle({
                x: sliced.start.x,
                y: sliced.start.y,
                radius: 5,
                fill: '#2a9d8f',
                stroke: '#ffffff',
                strokeWidth: 1.5
            }));
            const lblA = new Konva.Label({ x: sliced.start.x, y: sliced.start.y - 8, listening: false });
            lblA.add(new Konva.Tag({ fill: '#15803d', stroke: '#fff', strokeWidth: 1, cornerRadius: 4, pointerDirection: 'down', pointerWidth: 6, pointerHeight: 4 }));
            lblA.add(new Konva.Text({ text: 'A: ' + Math.round(Number(titikAwal) || 0) + '%', fontFamily: "'Plus Jakarta Sans', sans-serif", fontSize: 10, fontStyle: 'bold', padding: 3, fill: '#ffffff' }));
            previewGroup.add(lblA);
        }

        if (sliced.end) {
            previewGroup.add(new Konva.Circle({
                x: sliced.end.x,
                y: sliced.end.y,
                radius: 5,
                fill: '#2057a3',
                stroke: '#ffffff',
                strokeWidth: 1.5
            }));
            const lblB = new Konva.Label({ x: sliced.end.x, y: sliced.end.y + 8, listening: false });
            lblB.add(new Konva.Tag({ fill: '#2057a3', stroke: '#fff', strokeWidth: 1, cornerRadius: 4, pointerDirection: 'up', pointerWidth: 6, pointerHeight: 4 }));
            lblB.add(new Konva.Text({ text: 'B: ' + Math.round(Number(titikAkhir) || 0) + '%', fontFamily: "'Plus Jakarta Sans', sans-serif", fontSize: 10, fontStyle: 'bold', padding: 3, fill: '#ffffff' }));
            previewGroup.add(lblB);
        }

        masked.add(previewGroup);
        previewGroup.moveToTop();
        masked.batchDraw();
    };

    window.clearProduksiSegmentPickOverlay = function() {
        if (typeof masked === 'undefined' || !masked) return;
        const existing = masked.find('#prod-seg-pick-overlay-group');
        if (existing && existing.length) {
            existing.forEach(function(node) { node.destroy(); });
        }
        masked.batchDraw();
    };

    function createPickOverlayLabel(x, y, text, fill, pointerDirection) {
        const lbl = new Konva.Label({ x: x, y: y, listening: false });
        lbl.add(new Konva.Tag({
            fill: fill,
            stroke: '#ffffff',
            strokeWidth: 1,
            cornerRadius: 4,
            pointerDirection: pointerDirection || 'down',
            pointerWidth: 6,
            pointerHeight: 4,
            shadowColor: 'rgba(15, 23, 42, 0.25)',
            shadowBlur: 3,
            shadowOffset: { x: 0, y: 1 }
        }));
        lbl.add(new Konva.Text({
            text: text,
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 10,
            fontStyle: 'bold',
            padding: 3,
            fill: '#ffffff'
        }));
        return lbl;
    }

    window.renderProduksiSegmentPickOverlay = function(idOthers, pickState) {
        if (typeof window.clearProduksiSegmentPickOverlay === 'function') {
            window.clearProduksiSegmentPickOverlay();
        }
        if (typeof masked === 'undefined' || !masked || typeof Konva === 'undefined') return;

        const state = pickState || {};
        const resolved = resolveSiteplanJalanGeometry(idOthers);
        const centerline = (Array.isArray(state.centerline) && state.centerline.length >= 2)
            ? state.centerline
            : (resolved ? resolved.line : []);
        const strokeWidth = resolved && resolved.strokeWidth ? resolved.strokeWidth : 8;
        const roadStrokeWidth = Math.max(4, strokeWidth * 1.15);
        const polyPoints = resolved && Array.isArray(resolved.polyPoints) ? resolved.polyPoints : [];
        const clipFn = createPolygonClipFunc(polyPoints);

        if (!Array.isArray(centerline) || centerline.length < 2) {
            return;
        }

        const overlayGroup = new Konva.Group({
            id: 'prod-seg-pick-overlay-group',
            listening: false
        });

        const flatCenterline = [];
        centerline.forEach(function(pt) {
            flatCenterline.push(Number(pt.x) || 0, Number(pt.y) || 0);
        });

        // 1. Centerline guide (tetap tipis agar bar progres dan badan jalan terbaca jelas)
        overlayGroup.add(new Konva.Line({
            points: flatCenterline,
            stroke: '#ffffff',
            strokeWidth: Math.min(8, Math.max(3, strokeWidth * 0.28)),
            opacity: 0.85,
            lineCap: 'round',
            lineJoin: 'round'
        }));
        overlayGroup.add(new Konva.Line({
            points: flatCenterline,
            stroke: '#2057a3',
            strokeWidth: Math.min(5, Math.max(2, strokeWidth * 0.16)),
            dash: [6, 4],
            opacity: 0.82,
            lineCap: 'round',
            lineJoin: 'round'
        }));

        // 2. Preview strip from pointA -> hoverPct when pointA is chosen (full lebar jalan + clipFunc poligon)
        const hasPointA = state.pointA !== null && state.pointA !== undefined && Number.isFinite(Number(state.pointA));
        const hasHover = state.hoverPct !== null && state.hoverPct !== undefined && Number.isFinite(Number(state.hoverPct));
        const hasConflict = Boolean(state.conflictSegment);
        const pointAPct = hasPointA ? Math.max(0, Math.min(100, Math.round(Number(state.pointA)))) : null;
        const hoverPct = hasHover ? Math.max(0, Math.min(100, Math.round(Number(state.hoverPct)))) : null;
        const hasSnap = state.hoverSnapTarget !== null && state.hoverSnapTarget !== undefined && Number.isFinite(Number(state.hoverSnapTarget));
        const snapTargetPct = hasSnap ? Math.max(0, Math.min(100, Math.round(Number(state.hoverSnapTarget)))) : null;

        if (hasPointA && hasHover) {
            const lo = Math.min(pointAPct, hoverPct);
            const hi = Math.max(pointAPct, hoverPct);
            if (hi > lo) {
                const sliced = sliceJalanPolyline(centerline, lo, hi);
                if (sliced.points.length >= 4) {
                    const stripColor = hasConflict ? '#ea5455' : '#2057a3';
                    const stripGroup = clipFn
                        ? new Konva.Group({ listening: false, clipFunc: clipFn })
                        : new Konva.Group({ listening: false });

                    stripGroup.add(new Konva.Line({
                        points: sliced.points,
                        stroke: '#ffffff',
                        strokeWidth: roadStrokeWidth + 3,
                        opacity: 0.9,
                        lineCap: 'butt',
                        lineJoin: 'round'
                    }));
                    stripGroup.add(new Konva.Line({
                        points: sliced.points,
                        stroke: stripColor,
                        strokeWidth: roadStrokeWidth,
                        opacity: 0.92,
                        lineCap: 'butt',
                        lineJoin: 'round'
                    }));
                    overlayGroup.add(stripGroup);
                }
            }
        }

        // 3. Anchor 0% (Awal) & 100% (Akhir)
        const ptStart = interpolatePointAtPercent(centerline, 0);
        const ptEnd = interpolatePointAtPercent(centerline, 100);
        if (ptStart) {
            overlayGroup.add(new Konva.Circle({
                x: ptStart.x,
                y: ptStart.y,
                radius: snapTargetPct === 0 ? 7 : 5.5,
                fill: '#2a9d8f',
                stroke: '#ffffff',
                strokeWidth: 1.8
            }));
            overlayGroup.add(createPickOverlayLabel(ptStart.x, ptStart.y - 9, '0% Awal', '#15803d', 'down'));
        }
        if (ptEnd) {
            overlayGroup.add(new Konva.Circle({
                x: ptEnd.x,
                y: ptEnd.y,
                radius: snapTargetPct === 100 ? 7 : 5.5,
                fill: '#1f7a8c',
                stroke: '#ffffff',
                strokeWidth: 1.8
            }));
            overlayGroup.add(createPickOverlayLabel(ptEnd.x, ptEnd.y - 9, '100% Akhir', '#1f7a8c', 'down'));
        }

        // 4. Snap boundary markers from existing segments (excluding editingSegmentId)
        const editingId = Number(state.editingSegmentId || 0);
        const boundarySet = {};
        (Array.isArray(state.segments) ? state.segments : []).forEach(function(seg) {
            if (editingId > 0 && Number(seg.id || 0) === editingId) return;
            [seg.titik_awal, seg.titik_akhir].forEach(function(rawPct) {
                const p = Math.max(0, Math.min(100, Math.round(Number(rawPct) || 0)));
                if (p > 0 && p < 100) {
                    boundarySet[p] = true;
                }
            });
        });

        Object.keys(boundarySet).forEach(function(pctStr) {
            const pct = Number(pctStr);
            const pt = interpolatePointAtPercent(centerline, pct);
            if (!pt) return;
            const isActiveSnap = snapTargetPct === pct;
            overlayGroup.add(new Konva.Circle({
                x: pt.x,
                y: pt.y,
                radius: isActiveSnap ? 6.5 : 4.2,
                fill: isActiveSnap ? '#ff9f43' : '#ffffff',
                stroke: isActiveSnap ? '#ffffff' : '#2057a3',
                strokeWidth: 2
            }));
        });

        // 5. Marker pin A when pointA is set
        if (hasPointA) {
            const ptA = interpolatePointAtPercent(centerline, pointAPct);
            if (ptA) {
                overlayGroup.add(new Konva.Circle({
                    x: ptA.x,
                    y: ptA.y,
                    radius: 6.5,
                    fill: '#2a9d8f',
                    stroke: '#ffffff',
                    strokeWidth: 2
                }));
                overlayGroup.add(createPickOverlayLabel(ptA.x, ptA.y - 10, 'A (' + pointAPct + '%)', '#15803d', 'down'));
            }
        }

        // 6. Live hover marker + % / Snap badge
        if (hasHover) {
            const ptHover = interpolatePointAtPercent(centerline, hoverPct);
            if (ptHover) {
                const hoverColor = hasConflict ? '#ea5455' : (hasSnap ? '#15803d' : '#2057a3');
                overlayGroup.add(new Konva.Circle({
                    x: ptHover.x,
                    y: ptHover.y,
                    radius: hasSnap ? 7 : 5.5,
                    fill: hoverColor,
                    stroke: '#ffffff',
                    strokeWidth: 2
                }));

                const prefix = hasPointA ? 'B: ' : 'A: ';
                const snapTxt = hasSnap ? (' (Snap ' + snapTargetPct + '%)') : '';
                const conflictTxt = hasConflict ? ' • Bentrok!' : '';
                const badgeText = prefix + hoverPct + '%' + snapTxt + conflictTxt;
                overlayGroup.add(createPickOverlayLabel(ptHover.x, ptHover.y + 12, badgeText, hoverColor, 'up'));
            }
        }

        masked.add(overlayGroup);
        overlayGroup.moveToTop();
        masked.batchDraw();
    };

    function updateSiteplanRenderStats() {
        const kavlingNodes = Array.from(siteplan.find('.siteplan-kavling'));
        const stats = {
            kavlingNodes: kavlingNodes.length,
            compositeNodes: kavlingNodes.filter((node) => node.getClassName() === 'Shape').length,
            legacyLineNodes: kavlingNodes.filter((node) => node.getClassName() === 'Line').length,
            subShapeNodes: siteplan.find('.subShape').length,
            dataShapeNodes: siteplan.find('.siteplan-data-shape').length
        };

        const holder = document.getElementById('konva-holder');
        if (holder) {
            holder.dataset.renderStats = JSON.stringify(stats);
        }

        return stats;
    }

    window.getSiteplanRenderStats = function() {
        return updateSiteplanRenderStats();
    };

    function syncSiteplanMainHeight(konva_h) {
        const $card = $('.siteplan-main-card');
        const $cardBody = $card.children('.card-body').first();
        const fallbackHeight = Math.ceil(Number(konva_h) || sceneHeight || 0);

        if (!$card.length) {
            return fallbackHeight;
        }

        const paddingY = (parseFloat($cardBody.css('padding-top')) || 0) +
            (parseFloat($cardBody.css('padding-bottom')) || 0);

        if ($(window).width() < 768) {
            document.documentElement.style.setProperty('--siteplan-bottom-dock-height', '0px');
            const mobileNav = document.getElementById('sigapp-mobile-bottom-nav');
            const mobileNavRect = mobileNav ? mobileNav.getBoundingClientRect() : null;
            const mobileNavStyle = mobileNav ? getComputedStyle(mobileNav) : null;
            const mobileNavVisible = mobileNavRect && mobileNavStyle &&
                mobileNavStyle.display !== 'none' && mobileNavRect.height > 0;
            const bottomGap = mobileNavVisible
                ? Math.max(12, window.innerHeight - mobileNavRect.top + 12)
                : 88;
            const cardRect = $card[0].getBoundingClientRect();
            const availableCardHeight = Math.max(0, window.innerHeight - cardRect.top - bottomGap);
            const availableContentHeight = Math.max(0, availableCardHeight - paddingY);
            const contentHeight = Math.ceil(Math.max(fallbackHeight, availableContentHeight));

            $card.css({
                '--siteplan-main-card-height': Math.ceil(contentHeight + paddingY) + 'px',
                '--siteplan-main-content-height': contentHeight + 'px'
            });
            $('#filter-side').css('height', 'auto');
            if (typeof stage !== 'undefined' && stage && typeof stage.height === 'function') {
                stage.height(contentHeight);
            }
            return contentHeight;
        }

        const menuHereEl = document.getElementById('menu_here');
        let dockFootprint = 0;
        if (menuHereEl) {
            const menuStyle = getComputedStyle(menuHereEl);
            const menuRect = menuHereEl.getBoundingClientRect();
            if (menuStyle.display !== 'none' && menuStyle.visibility !== 'hidden' && menuRect.height > 0) {
                dockFootprint = Math.ceil(Math.max(menuRect.height, window.innerHeight - menuRect.top));
            }
        }
        document.documentElement.style.setProperty('--siteplan-bottom-dock-height', dockFootprint + 'px');
        syncSiteplanDockScrollHints(menuHereEl);

        const cardRect = $card[0].getBoundingClientRect();
        const viewportGap = dockFootprint > 0 ? (dockFootprint + 12) : 16;
        const availableCardHeight = Math.max(0, window.innerHeight - cardRect.top - viewportGap);
        const availableContentHeight = Math.max(0, availableCardHeight - paddingY);
        const contentHeight = Math.ceil(Math.max(fallbackHeight, availableContentHeight));

        $card.css({
            '--siteplan-main-card-height': Math.ceil(contentHeight + paddingY) + 'px',
            '--siteplan-main-content-height': contentHeight + 'px'
        });
        $('#filter-side').css('height', '');
        if (typeof stage !== 'undefined' && stage && typeof stage.height === 'function') {
            stage.height(contentHeight);
        }

        return contentHeight;
    }
    window.syncSiteplanMainHeight = syncSiteplanMainHeight;

    function updateSiteplanDockScrollHints(el) {
        if (!el) return;
        const canScroll = el.scrollWidth > el.clientWidth + 1;
        if (!canScroll) {
            el.classList.remove('is-scroll-start', 'is-scroll-end');
            return;
        }
        el.classList.toggle('is-scroll-start', el.scrollLeft > 2);
        el.classList.toggle('is-scroll-end', el.scrollLeft + el.clientWidth < el.scrollWidth - 2);
    }

    function syncSiteplanDockScrollHints(menuHereEl) {
        if (typeof CSS !== 'undefined' && typeof CSS.supports === 'function' && CSS.supports('animation-timeline', 'scroll()')) {
            return;
        }
        const host = menuHereEl || document.getElementById('menu_here');
        if (!host) return;
        const menus = host.querySelectorAll('.div_menu');
        menus.forEach(function(el) {
            if (!el.classList.contains('hidden')) {
                updateSiteplanDockScrollHints(el);
            }
        });
    }

    function initSiteplanDockScroll(menuHereEl) {
        const host = menuHereEl || document.getElementById('menu_here');
        if (!host) return;

        const supportsScrollTimeline = typeof CSS !== 'undefined' &&
            typeof CSS.supports === 'function' &&
            CSS.supports('animation-timeline', 'scroll()');

        const menus = host.querySelectorAll('.div_menu');
        menus.forEach(function(el) {
            if (el.dataset.dockScrollBound !== '1') {
                el.dataset.dockScrollBound = '1';
                el.addEventListener('wheel', function(e) {
                    if (e.ctrlKey) return;
                    if (e.target && typeof e.target.closest === 'function' && e.target.closest('#planningCollapse')) return;
                    if (el.scrollWidth <= el.clientWidth + 1) return;
                    if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                        el.scrollLeft += e.deltaY;
                        e.preventDefault();
                    }
                }, { passive: false });

                if (!supportsScrollTimeline) {
                    el.addEventListener('scroll', function() {
                        updateSiteplanDockScrollHints(el);
                    }, { passive: true });
                }
            }

            if (!supportsScrollTimeline && !el.classList.contains('hidden')) {
                updateSiteplanDockScrollHints(el);
            }
        });

        if (!supportsScrollTimeline && !window._siteplanDockScrollResizeBound) {
            window._siteplanDockScrollResizeBound = true;
            window.addEventListener('resize', function() {
                syncSiteplanDockScrollHints();
            }, { passive: true });
        }
    }

    function tryInitSiteplanCanvas() {
        if (!siteplanImageReady || !siteplanStageReady || siteplanCanvasInitialized) {
            return;
        }

        siteplanCanvasInitialized = true;
        initSiteplanCanvas();
    }

    function allAvailableClusterIds() {
        return (siteplanClusterOptions || []).map(function(item) {
            return String(item.id_cluster);
        });
    }

    function selectedClusterIds() {
        const rawVal = $('#filter-id_cluster').val();
        const rawArray = Array.isArray(rawVal) ? rawVal : (rawVal == null || rawVal === '' ? [] : [rawVal]);
        if (rawArray.includes('all')) {
            return allAvailableClusterIds();
        }

        if (typeof SiteplanFilterState === 'undefined') {
            return Array.isArray(filter.id_cluster) ? filter.id_cluster : [];
        }

        return SiteplanFilterState.normalizeIds(rawVal);
    }

    function setSiteplanClusterHint(show, message) {
        const $hint = $('#siteplan-cluster-hint');
        if (!$hint.length) return;

        if (message) $hint.text(message);
        $hint.toggle(Boolean(show));
        $hint.toggleClass('text-primary', Boolean(show));
    }

    function showSiteplanClusterRequiredAlert() {
        if (typeof Swal === 'undefined') return;
        if (typeof Swal.isVisible === 'function' && Swal.isVisible()) return;

        Swal.fire({
            icon: 'warning',
            title: 'Cluster belum dipilih',
            text: 'Silakan pilih minimal satu cluster terlebih dahulu.',
            confirmButtonText: 'Pilih Cluster'
        }).then(function(result) {
            if (!result || !result.isConfirmed) return;

            const focusClusterSelect = function() {
                const select = document.getElementById('filter-id_cluster');
                if (!select) return;

                const selection = select.nextElementSibling
                    ? select.nextElementSibling.querySelector('.select2-selection')
                    : null;
                const target = selection
                    ? (selection.querySelector('.select2-search__field') || selection)
                    : select;

                target.focus({ preventScroll: true });
                if (window.matchMedia('(max-width: 767.98px)').matches) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            };

            if (window.matchMedia('(max-width: 767.98px)').matches) {
                if (window.SIGAPPMobileBottomNav &&
                    typeof window.SIGAPPMobileBottomNav.open === 'function') {
                    window.SIGAPPMobileBottomNav.open('filter');
                } else {
                    $('#sigapp-mobile-bottom-nav [data-sigapp-mobile-nav="filter"]').trigger('click');
                }

                window.setTimeout(focusClusterSelect, 100);
                return;
            }

            focusClusterSelect();
        });
    }

    function clearSiteplanDataShapes() {
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }
        clearShapeFilterSelection();
        siteplan.find('.siteplan-data-shape').forEach(shape => shape.destroy());
        siteplanProblemItems = { kavling: [], others: [] };
        siteplanTargetItems = [];
        siteplanUntypedItems = [];
        siteplanJalanItems = [];
        clearSiteplanJalanOverlay();
        if (typeof window.clearProduksiJalanSegmentPreview === 'function') {
            window.clearProduksiJalanSegmentPreview();
        }
        clearSiteplanTargetOverlay();
        clearSiteplanTargetKerjaOverlay();
        clearSiteplanUntypedOverlay();
        if (typeof SiteplanTiketOverlay !== 'undefined' && typeof SiteplanTiketOverlay.clearOverlay === 'function') {
            SiteplanTiketOverlay.clearOverlay(tiketOverlayLayer);
        } else if (typeof tiketOverlayLayer !== 'undefined' && tiketOverlayLayer) {
            tiketOverlayLayer.destroyChildren();
            if (tiketOverlayLayer._tiketAnimation && typeof tiketOverlayLayer._tiketAnimation.stop === 'function') {
                tiketOverlayLayer._tiketAnimation.stop();
                tiketOverlayLayer._tiketAnimation = null;
            }
            tiketOverlayLayer.batchDraw();
        }
        if (typeof hoverHighlight !== 'undefined' && hoverHighlight) {
            hoverHighlight.hide();
        }
        filterwarnahitung = {};
        $('#keterangan-warna-here').empty();
        updateSiteplanRenderStats();
        updateSiteplanFilteredCountSummary();
        siteplan.batchDraw();
        masked.batchDraw();
    }

    function tryLoadInitialSiteplanData() {
        if (!siteplanCanvasInitialized || !siteplanFilterReady || siteplanInitialDataRequested) {
            return;
        }

        siteplanInitialDataRequested = true;
        filter.id_cluster = selectedClusterIds();
        if (filter.id_cluster.length === 0) {
            clearSiteplanDataShapes();
            setSiteplanClusterHint(true, 'Pilih minimal satu cluster untuk menampilkan data siteplan.');
            showSiteplanClusterRequiredAlert();
            return;
        }

        setSiteplanClusterHint(false);
        load_kavling(roleid == 1 || roleid == 7);
    }

    // siteplan img object :
    var imageObj = new Image();
    imageObj.onload = function() {

        sp = new Konva.Image({
            x: 0,
            y: 0,
            image: imageObj,
            width: imageObj.width,
            height: imageObj.height,
            globalCompositeOperation: 'overlay'
        });

        // add image to the layer
        siteplan.add(sp);
        siteplanImageReady = true;
        tryInitSiteplanCanvas();
    };


    //siteplan src
    imageObj.src = dt_proyek.siteplan_access_url || file_url('proyek_siteplan', dt_proyek.id_proyek);

    //deklarasi kanvas untuk kavling
    function initSiteplanCanvas() {
        colorThreshold = 15;
        blurRadius = 1;
        simplifyTolerant = 0;
        simplifyCount = 30;
        hatchLength = 4;
        hatchOffset = 0;

        imageInfo = null;
        cacheInd = null;
        mask = null;
        oldMask = null;
        downPoint = null;
        allowDraw = false;
        addMode = false;
        currentThreshold = colorThreshold;

        // showThreshold();

        //imginfo
        var img = imageObj;
        var cvs = masked;
        cvs.width = img.width;
        cvs.height = img.height;
        imageInfo = {
            width: img.width,
            height: img.height,
            context: cvs.getContext("2d", {
                willReadFrequently: true
            })._context
        };
        mask = null;

        var tempCtx = document.createElement("canvas").getContext("2d", {
            willReadFrequently: true
        });
        tempCtx.canvas.width = imageInfo.width;
        tempCtx.canvas.height = imageInfo.height;
        tempCtx.drawImage(img, 0, 0);
        imageInfo.data = tempCtx.getImageData(0, 0, imageInfo.width, imageInfo.height);

        // Data baru dimuat setelah riwayat cluster selesai dipulihkan.
        tryLoadInitialSiteplanData();

        // $("#pilih-divisi").select2("val", roleid)
        // change_div();
        load_menu();
        loadSiteplanMenuItems(); // load dynamic context menu items


        // scaling layer to fit stage
        let konva_w = parseFloat($("#konva-holder").width())
        let konva_h = parseFloat($("#konva-holder").height())
        let l
        if (konva_w > konva_h)
            l = parseFloat($("#konva-holder").width()) / imageObj.width;
        else
            l = parseFloat($("#konva-holder").height()) / imageObj.height;

        new Konva.Tween({
            node: stage,
            duration: 0.5,
            scaleX: l,
            scaleY: l,
            x: 0,
            y: 0,
            easing: Konva.Easings.EaseInOut,
        }).play();

        // stage.scale({
        //     x: l,
        //     y: l
        // });

        group.scale({
            x: 1 / l,
            y: 1 / l
        })

        stage.height(syncSiteplanMainHeight(konva_h));

    }

    var line_ms = new Konva.Line({
        points: [0, 0],
        stroke: "red",
        strokeWidth: 2,
        dash: [5, 5],
        opacity: 1,
        closed: !0,
        id: "line_sel"
    });

    window.targetInteractiveMode = Boolean(window.targetInteractiveMode);

    window.isTargetSetModeActive = function() {
        return Boolean(window.targetInteractiveMode);
    };

    let targetCanvasRefreshTimer = null;
    window.scheduleTargetCanvasRefresh = function(delayMs) {
        const wait = typeof delayMs === 'number' && delayMs >= 0 ? delayMs : 450;
        if (targetCanvasRefreshTimer) {
            clearTimeout(targetCanvasRefreshTimer);
        }
        targetCanvasRefreshTimer = setTimeout(function() {
            targetCanvasRefreshTimer = null;
            if (typeof load_kavling === 'function') {
                load_kavling();
            }
        }, wait);
    };

    function isTargetFilterActive() {
        return $('#toggle-tampilkan-target').prop('checked') === true;
    }

    function selectedTargetYear() {
        return String($('#filter-tahun-target').val() || '').trim();
    }

    function selectedTargetOtherMode() {
        return String($('#filter-target-other-mode').val() || 'default').trim() || 'default';
    }

    function selectedTargetKavlingMode() {
        return String($('#filter-target-kavling-mode').val() || 'default').trim() || 'default';
    }

    let targetTipeColorMap = {};
    const targetTipePalette = [
        '#2563eb', '#059669', '#d97706', '#9333ea',
        '#e11d48', '#0891b2', '#65a30d', '#c026d3',
        '#ea580c', '#4f46e5', '#0d9488', '#db2777'
    ];

    function resolveTargetTipeColor(tipeName) {
        const key = String(tipeName || '').trim() || 'Tanpa Tipe';
        if (conf[key] && conf[key].fill) {
            return conf[key].fill;
        }
        if (key === 'Tanpa Tipe') {
            return '#64748b';
        }
        if (targetTipeColorMap[key]) {
            return targetTipeColorMap[key];
        }

        let hash = 0;
        for (let i = 0; i < key.length; i++) {
            hash = ((hash << 5) - hash) + key.charCodeAt(i);
            hash |= 0;
        }
        const startIdx = Math.abs(hash) % targetTipePalette.length;
        const usedColors = new Set(Object.values(targetTipeColorMap));
        let chosen = targetTipePalette[startIdx];
        for (let offset = 0; offset < targetTipePalette.length; offset++) {
            const candidate = targetTipePalette[(startIdx + offset) % targetTipePalette.length];
            if (!usedColors.has(candidate)) {
                chosen = candidate;
                break;
            }
        }
        targetTipeColorMap[key] = chosen;
        return chosen;
    }

    function hasValidTargetDate(val) {
        if (typeof val !== 'string') return false;
        const trimmed = val.trim();
        return /^\d{4}-\d{2}-\d{2}$/.test(trimmed)
            && trimmed !== '0000-00-00'
            && !isNaN(new Date(trimmed).getTime());
    }

    const SITEPLAN_ADMIN_DOCK_LABELS = {
        '6': 'Planning',
        '4': 'MKDT',
        '3': 'Keuangan',
        '7': 'Produksi',
        '5': 'Legal',
        '8': 'Sales',
        '9': 'Direksi',
        '10': 'Pajak',
        '11': 'Target Penjualan',
        '0': 'Others'
    };
    const SITEPLAN_ADMIN_DOCK_PRIORITY = ['6', '4', '3', '7', '5', '8', '9', '10', '11', '0'];
    let siteplanAdminActiveDockRole = null;

    function isSiteplanAdminUser() {
        return typeof roleid !== 'undefined' && Number(roleid) === 1;
    }

    function getAdminDockStorageKey() {
        const uid = typeof siteplanCurrentUserId !== 'undefined' && siteplanCurrentUserId !== null
            ? String(siteplanCurrentUserId)
            : '0';
        return 'sigapp:siteplan:admin_dock:v1:' + uid;
    }

    function getSavedAdminDock() {
        const storage = getSiteplanStorage();
        if (!storage) return null;
        try {
            const val = storage.getItem(getAdminDockStorageKey());
            return val !== null && val !== '' ? String(val) : null;
        } catch (error) {
            return null;
        }
    }

    function saveAdminDock(roleId) {
        const storage = getSiteplanStorage();
        if (!storage) return;
        try {
            storage.setItem(getAdminDockStorageKey(), String(roleId));
        } catch (error) {
            // Abaikan error penyimpanan
        }
    }

    function hasRealAdminDockActions($menu) {
        if (!$menu || !$menu.length) return false;
        const $actions = $menu.find('button, a, .btn, .custom-control, input, select').filter(function() {
            const $el = $(this);
            if ($el.is('#btn_pilih_seleksi, #btn_batal_seleksi, input.d-none, #produksi_add_jalan_hint, .menu-group-label')) {
                return false;
            }
            if ($el.hasClass('d-none') || $el.hasClass('menu-group-label')) {
                return false;
            }
            if ($el.closest('.menu-group-label, .d-none, #planningCollapse').length) {
                return false;
            }
            return true;
        });
        return $actions.length > 0;
    }

    function buildAdminDockOptions() {
        const availableByRole = {};
        $('#menu_here .div_menu[data-siteplan-role]').each(function() {
            const $menu = $(this);
            const rId = String($menu.attr('data-siteplan-role') || '').trim();
            if (rId === '' || !hasRealAdminDockActions($menu)) {
                return;
            }
            if (!availableByRole[rId]) {
                availableByRole[rId] = {
                    roleId: rId,
                    label: SITEPLAN_ADMIN_DOCK_LABELS[rId] || ('Role ' + rId)
                };
            }
        });

        const options = [];
        const added = {};
        SITEPLAN_ADMIN_DOCK_PRIORITY.forEach(function(rId) {
            if (availableByRole[rId]) {
                options.push(availableByRole[rId]);
                added[rId] = true;
            }
        });
        Object.keys(availableByRole).forEach(function(rId) {
            if (!added[rId]) {
                options.push(availableByRole[rId]);
            }
        });
        return options;
    }

    function clearActiveDockModes() {
        const hadPlanningSelectionUi = !$('#btn_pilih_seleksi').hasClass('d-none') || !$('#btn_batal_seleksi').hasClass('d-none');
        const hadProduksiSelectionUi = $('#produksi_menu').hasClass('produksi-jalan-selecting');

        $('#tambah_jalan').prop('checked', false);
        $('#produksi_tambah_jalan').prop('checked', false);
        $('#produksi_menu').removeClass('produksi-jalan-selecting');

        if (hadProduksiSelectionUi) {
            $('#produksi_menu > button, #produksi_menu > .btn-icon')
                .not('#produksi_add_jalan_ok, #produksi_add_jalan_undo, #produksi_add_jalan_batal')
                .removeClass('d-none');
            $('#produksi_add_jalan_ok, #produksi_add_jalan_undo, #produksi_add_jalan_batal, #produksi_add_jalan_hint').addClass('d-none');
        }

        if (hadPlanningSelectionUi) {
            $('#container_tambah_jalan, #planning_undo_manual_selection').addClass('d-none');
            $('#add_kavling, #edit_kavling_batch, #planning_toggle_btn').show();
        }
        $('#btn_pilih_seleksi, #btn_batal_seleksi').addClass('d-none');

        const $planningCollapse = $('#planningCollapse');
        if ($planningCollapse.length && $planningCollapse.hasClass('show') && typeof $planningCollapse.collapse === 'function') {
            $planningCollapse.collapse('hide');
        }
        if (typeof window.exitTargetSetMode === 'function') {
            window.exitTargetSetMode();
        }
        if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()
            && typeof window.cancelPlanningArahPick === 'function') {
            window.cancelPlanningArahPick(true);
        }
        if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()
            && typeof window.cancelProduksiSegmentPick === 'function') {
            window.cancelProduksiSegmentPick(true);
        }
        if (typeof window.cancelTiketMasalahCanvasPick === 'function') {
            window.cancelTiketMasalahCanvasPick();
        }
        if (typeof window.cancelProduksiOthersMove === 'function') {
            window.cancelProduksiOthersMove(true);
        }
        if ($('#tm_container_manual_seleksi').length || $('#tm_tambah_jalan').prop('checked')) {
            $('#tm_tambah_jalan').prop('checked', false);
            $('#tm_container_manual_seleksi').remove();
            $('#menu_here').css('display', '');
            if (typeof window.syncSiteplanMainHeight === 'function') {
                window.syncSiteplanMainHeight();
            }
        }
        if (typeof hapus_seleksi === 'function') {
            hapus_seleksi();
        }
    }

    function getValidAdminDockRoles() {
        const roles = [];
        $('#siteplan-admin-dock-select option').each(function() {
            const val = String($(this).val() || '');
            if (val !== '' && val !== 'none') {
                roles.push(val);
            }
        });
        return roles;
    }

    function resolveDefaultAdminDockRole(validRoles) {
        if (!Array.isArray(validRoles) || validRoles.length === 0) {
            return 'none';
        }
        if (validRoles.includes('6')) {
            return '6';
        }
        return validRoles[0];
    }

    function setActiveAdminDock(roleId, options) {
        if (!isSiteplanAdminUser()) return 'none';

        const opts = Object.assign({ persist: true, clearModes: true }, options || {});
        if (opts.clearModes !== false) {
            clearActiveDockModes();
        }

        const $menuHere = $('#menu_here');
        $menuHere.find('.div_menu').addClass('hidden');

        const $select = $('#siteplan-admin-dock-select');
        const hasSwitcher = $select.length > 0;
        const validRoles = hasSwitcher
            ? getValidAdminDockRoles()
            : buildAdminDockOptions().map(function(item) { return item.roleId; });

        let resolvedRole = roleId == null ? '' : String(roleId).trim();
        if (resolvedRole !== 'none') {
            if (!validRoles.includes(resolvedRole)) {
                resolvedRole = validRoles.includes('0') ? '0' : resolveDefaultAdminDockRole(validRoles);
            }
            if (resolvedRole !== 'none') {
                $menuHere.find('.div_menu[data-siteplan-role]').filter(function() {
                    return String($(this).attr('data-siteplan-role')) === resolvedRole;
                }).removeClass('hidden');
            }
        }

        siteplanAdminActiveDockRole = resolvedRole;
        $menuHere.toggleClass('is-dock-actions-hidden', resolvedRole === 'none');
        if (hasSwitcher) {
            $select.val(resolvedRole);
            if (opts.persist !== false) {
                saveAdminDock(resolvedRole);
            }
        }

        initSiteplanDockScroll(document.getElementById('menu_here'));
        syncSiteplanMainHeight();

        return resolvedRole;
    }

    function initAdminDockSwitcher() {
        const $menuHere = $('#menu_here');
        if (!$menuHere.length) return;

        if (!isSiteplanAdminUser()) {
            $menuHere.removeClass('siteplan-admin-dock-host');
            $menuHere.find('#siteplan-admin-dock-switcher').remove();
            siteplanAdminActiveDockRole = null;
            return;
        }

        $menuHere.addClass('siteplan-admin-dock-host');
        $menuHere.find('#siteplan-admin-dock-switcher').remove();

        const dockOptions = buildAdminDockOptions();
        const $switcher = $(
            '<div id="siteplan-admin-dock-switcher" class="siteplan-admin-dock-switcher">' +
                '<label for="siteplan-admin-dock-select" class="siteplan-admin-dock-label mb-0">' +
                    '<i class="fas fa-layer-group" aria-hidden="true"></i>' +
                    '<span>Dock</span>' +
                '</label>' +
                '<select id="siteplan-admin-dock-select" class="siteplan-admin-dock-select" aria-label="Pilih Menu Dock"></select>' +
            '</div>'
        );

        const $select = $switcher.find('#siteplan-admin-dock-select');
        dockOptions.forEach(function(opt) {
            $('<option></option>').val(opt.roleId).text(opt.label).appendTo($select);
        });
        $('<option></option>').val('none').text('Sembunyikan Dock').appendTo($select);

        $menuHere.prepend($switcher);

        const validRoles = dockOptions.map(function(opt) { return opt.roleId; });
        const validValues = validRoles.concat(['none']);
        const saved = getSavedAdminDock();
        const initialRole = (saved && validValues.includes(saved))
            ? saved
            : resolveDefaultAdminDockRole(validRoles);

        setActiveAdminDock(initialRole, { persist: false, clearModes: false });

        $select.off('change.adminDock').on('change.adminDock', function() {
            setActiveAdminDock($(this).val(), { persist: true, clearModes: true });
        });

        $switcher.off('click.adminDock mousedown.adminDock').on('click.adminDock mousedown.adminDock', function(e) {
            e.stopPropagation();
        });
    }

    function syncTargetMenuVisibility() {
        if (!isSiteplanAdminUser()) return;
        const $select = $('#siteplan-admin-dock-select');
        if (!$select.length) return;

        const va = String($('#pilih-divisi option:selected').val() || '0');
        const validRoles = getValidAdminDockRoles();

        if (isTargetFilterActive()) {
            if (va === '0' && validRoles.includes('11')) {
                setActiveAdminDock('11', { persist: false, clearModes: false });
            }
            return;
        }

        const currentDock = siteplanAdminActiveDockRole !== null
            ? siteplanAdminActiveDockRole
            : String($select.val() || '');
        if (currentDock === '11' || !$('#target_menu').hasClass('hidden')) {
            const saved = getSavedAdminDock();
            const validWithNone = validRoles.concat(['none']);
            const targetRole = (saved && saved !== '11' && validWithNone.includes(saved))
                ? saved
                : resolveDefaultAdminDockRole(validRoles);
            setActiveAdminDock(targetRole, { persist: false, clearModes: false });
        }
    }
    window.syncTargetMenuVisibility = syncTargetMenuVisibility;

    function syncTargetYearDropdown(targetYears, preferredYear) {
        const $select = $('#filter-tahun-target');
        if (!$select.length) return;

        const nowYear = new Date().getFullYear();
        const minPresetYear = nowYear - 1;
        const maxPresetYear = nowYear + 3;
        const previousVal = selectedTargetYear();
        const prefVal = preferredYear ? String(preferredYear).trim() : '';
        const barYearVal = String($('#target-bar-year').val() || '').trim();
        const isTargetInteractive = window.isTargetSetModeActive() || isTargetFilterActive();

        const yearSet = new Set();
        (Array.isArray(targetYears) ? targetYears : []).forEach(function(y) {
            const num = parseInt(String(y || '').trim(), 10);
            if (num >= 2000 && num <= 2100) {
                yearSet.add(String(num));
            }
        });

        [prefVal, barYearVal, previousVal].forEach(function(candidate) {
            const num = parseInt(candidate || '', 10);
            if (num >= 2000 && num <= 2100) {
                const inPresetRange = num >= minPresetYear && num <= maxPresetYear;
                if (inPresetRange || isTargetInteractive || candidate === prefVal) {
                    yearSet.add(String(num));
                }
            }
        });

        const years = Array.from(yearSet).sort(function(a, b) {
            return Number(b) - Number(a);
        });

        $select.empty();

        if (years.length === 0) {
            $select.append('<option value="">Belum ada target penjualan</option>');
            $select.prop('disabled', true);
            return;
        }

        $select.prop('disabled', false);
        years.forEach(function(year) {
            $select.append($('<option>', { value: year, text: year }));
        });

        const currentYear = String(nowYear);
        if (prefVal && years.includes(prefVal)) {
            $select.val(prefVal);
        } else if (window.isTargetSetModeActive() && barYearVal && years.includes(barYearVal)) {
            $select.val(barYearVal);
        } else if (previousVal && years.includes(previousVal)) {
            $select.val(previousVal);
        } else if (years.includes(currentYear)) {
            $select.val(currentYear);
        } else {
            $select.val(years[0]);
        }
    }
    window.syncTargetYearDropdown = syncTargetYearDropdown;

    function resolveTargetCanvasHit(row, rawHargaAkhir, targetInfo, defaultHit) {
        const activeYear = selectedTargetYear();
        const isTargetKavling = Boolean(targetInfo && (!activeYear || String(targetInfo.tahun_target) === activeYear));
        const isBatal = (row.is_batal == 1 || row.status_mkdt === 'Batal');
        const hasSubValue = function(val) {
            return val !== null && val !== undefined && val !== '';
        };
        const rawSub = hasSubValue(row.is_subsidi)
            ? row.is_subsidi
            : (hasSubValue(row.mkdt_is_subsidi)
                ? row.mkdt_is_subsidi
                : (targetInfo && hasSubValue(targetInfo.target_is_subsidi) ? targetInfo.target_is_subsidi : null));
        const targetSubsidi = (String(rawSub) === '1') ? 'Subsidi' : 'Komersil';

        const isAkad = !isBatal && (
            row.akad == 1
            || hasValidTargetDate(row.akad_tgl)
            || row.akad_indent == 1
            || hasValidTargetDate(row.akad_indent_tgl)
        );
        const isBooking = !isBatal && !isAkad && (
            row.status_mkdt === 'Booking'
            || row.status_mkdt === 'Akad'
            || row.sp3k == 1
            || hasValidTargetDate(row.sp3k_tgl)
            || row.wawancara == 1
            || hasValidTargetDate(row.wawancara_tgl)
            || hasValidTargetDate(row.booking_tgl)
        );
        const hasConsumer = isAkad || isBooking;
        const otherMode = selectedTargetOtherMode();
        const targetMode = selectedTargetKavlingMode();

        // 1. Kavling dengan konsumen aktif (Akad / Booking) — berlaku untuk target maupun selain target
        if (hasConsumer) {
            if (otherMode === 'default') {
                return {
                    hit: defaultHit,
                    preserveDefaultVisual: true,
                    isTargetKavling: isTargetKavling,
                    targetStroke: undefined,
                    targetStrokeWidth: 0
                };
            }

            if (otherMode === 'split_4') {
                const statusLabel = (isAkad ? 'Akad ' : 'Booking ') + targetSubsidi;
                if (conf[statusLabel]) {
                    set_fill2(statusLabel);
                }
                return {
                    hit: {
                        fill: statusLabel,
                        tipe: 'Target'
                    },
                    preserveDefaultVisual: false,
                    isTargetKavling: isTargetKavling,
                    targetStroke: undefined,
                    targetStrokeWidth: 0
                };
            }

            if (otherMode === 'merge_2') {
                return {
                    hit: {
                        fill: isAkad ? 'Sudah Akad' : 'Booking',
                        tipe: 'Target'
                    },
                    preserveDefaultVisual: false,
                    isTargetKavling: isTargetKavling,
                    targetStroke: undefined,
                    targetStrokeWidth: 0
                };
            }

            return {
                hit: {
                    fill: 'Sudah Memiliki Konsumen',
                    tipe: 'Target'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        // 2. Kavling Selain Target & belum berkonsumen (atau batal)
        if (!isTargetKavling) {
            if (otherMode === 'default') {
                return {
                    hit: defaultHit,
                    preserveDefaultVisual: true,
                    isTargetKavling: isTargetKavling,
                    targetStroke: undefined,
                    targetStrokeWidth: 0
                };
            }

            set_fill('#e2e8f0', '#000000', '0', null);
            return {
                hit: {
                    fill: 'Bukan Target',
                    tipe: 'Target'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        // 3. Kavling Target & belum berkonsumen (atau target yang batal)
        if (targetMode === 'single_color') {
            return {
                hit: {
                    fill: 'Kavling Target',
                    tipe: 'Target'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        if (targetMode === 'by_tipe') {
            const rawTipe = (targetInfo && (targetInfo.target_tipe_rumah || targetInfo.tipe_manual || targetInfo.tipe_label))
                || row.tipe_rumah
                || 'Tanpa Tipe';
            const tipeName = String(rawTipe).trim() || 'Tanpa Tipe';
            return {
                hit: {
                    fill: tipeName,
                    color_fill: 'Tipe Target:' + tipeName,
                    tipe: 'Tipe Target'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        // targetMode === 'default'
        if (otherMode === 'default') {
            return {
                hit: defaultHit,
                preserveDefaultVisual: true,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        if ((rawHargaAkhir && String(rawHargaAkhir) !== '0') || (parseFloat(row.hargajual || 0) > 0)) {
            return {
                hit: {
                    fill: set_fill2(row.tipe_rumah || 'Def'),
                    tipe: row.tipe_rumah ? targetSubsidi : 'Lain-lain'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        if (!conf['Def']) {
            set_fill('#fcffd9', '#000000', '0', null);
            return {
                hit: {
                    fill: 'Def',
                    tipe: 'Target'
                },
                preserveDefaultVisual: false,
                isTargetKavling: isTargetKavling,
                targetStroke: undefined,
                targetStrokeWidth: 0
            };
        }

        return {
            hit: {
                fill: set_fill2('Def'),
                tipe: 'Target'
            },
            preserveDefaultVisual: false,
            isTargetKavling: isTargetKavling,
            targetStroke: undefined,
            targetStrokeWidth: 0
        };
    }

    //refresh kavling setelah ganti divisi
    $("#pilih-divisi").change(function() {
        change_div()
    });

    $("#toggle-tampilkan-target").on("change", function() {
        if (this.checked) {
            $("#filter-target-tahun-container").stop(true, true).slideDown(200);
        } else {
            $("#filter-target-tahun-container").stop(true, true).slideUp(200);
        }
        syncTargetMenuVisibility();
        if (typeof window.apply_server_filter === "function") {
            window.apply_server_filter();
        }
    });

    $("#filter-tahun-target").on("change", function() {
        if (isTargetFilterActive() && typeof window.apply_server_filter === "function") {
            window.apply_server_filter();
        }
    });

    $("#filter-target-other-mode, #filter-target-kavling-mode").on("change", function() {
        if (isTargetFilterActive() && typeof window.apply_server_filter === "function") {
            window.apply_server_filter();
        }
    });

    $(document).on('click', '#btn-toggle-target-border-settings', function() {
        const $btn = $(this);
        const $panel = $('#target-border-settings-panel');
        if (!$panel.length) return;
        const willOpen = !$panel.is(':visible');
        $btn.toggleClass('is-active', willOpen);
        $btn.attr('aria-expanded', willOpen ? 'true' : 'false');
        $panel.stop(true, true).slideToggle(180, function() {
            const isOpen = $panel.is(':visible');
            $btn.toggleClass('is-active', isOpen);
            $btn.attr('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    $(document).on('input change', '#input-target-gap-bridge-range', function() {
        applyTargetGapBridgeUI(this.value, true);
        if (isTargetFilterActive()) {
            syncSiteplanTargetOverlay();
        }
        if (siteplanTargetKerjaGroups.length > 0) {
            syncSiteplanTargetKerjaOverlay();
        }
    });

    $(document).on('input change', '#input-target-gap-bridge', function() {
        if (this.value === '') return;
        applyTargetGapBridgeUI(this.value, true);
        if (isTargetFilterActive()) {
            syncSiteplanTargetOverlay();
        }
        if (siteplanTargetKerjaGroups.length > 0) {
            syncSiteplanTargetKerjaOverlay();
        }
    });

    $(document).on('blur', '#input-target-gap-bridge', function() {
        applyTargetGapBridgeUI(this.value, true);
        if (isTargetFilterActive()) {
            syncSiteplanTargetOverlay();
        }
        if (siteplanTargetKerjaGroups.length > 0) {
            syncSiteplanTargetKerjaOverlay();
        }
    });

    function isManualSelectionActive() {
        return $("#tambah_jalan").prop("checked")
            || (typeof window.isProduksiOthersMoveActive === 'function' && window.isProduksiOthersMoveActive());
    }

    function change_div() {
        if (isSiteplanAdminUser()) {
            const va = String($("#pilih-divisi option:selected").val() || '0');
            const $matchingMenu = $('#menu_here .div_menu[data-siteplan-role]').filter(function() {
                return String($(this).attr('data-siteplan-role')) === va;
            });

            if (va !== '0' && $matchingMenu.length) {
                setActiveAdminDock(va, { persist: true, clearModes: true });
            } else {
                clearActiveDockModes();
            }
        } else {
            clearActiveDockModes();
        }

        syncTargetMenuVisibility();

        //load ulang kavling
        load_kavling();
    }

    function load_menu() {
        // let va = $("#pilih-divisi option:selected").val();
        $.ajax({
            url: base_url + 'home/getMenuBtn',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                // id_role: roleid
            },
            dataType: 'json',
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(r) {
                $("#loading").addClass("hidden");
                const menu = r.menu;
                $("#menu_here").html(menu);
                if ($("#produksi_menu").length && $("#btn-dock-catatan-produksi").length === 0) {
                    $("#produksi_menu").append(
                        '<button id="btn-dock-catatan-produksi" type="button" class="btn-icon btn btn-primary btn-round btn-sm my-float btn-prod" onclick="open_catatan_produksi_batch()">' +
                        '<i class="far fa-sticky-note"></i> Catatan Multi-Kavling</button>'
                    );
                }
                if ($("#keuangan_menu").length && $("#btn-dock-catatan-keuangan").length === 0) {
                    $("#keuangan_menu").append(
                        '<button id="btn-dock-catatan-keuangan" type="button" class="btn-icon btn btn-primary btn-round btn-sm my-float" onclick="open_keuangan_catatan()">' +
                        '<i class="far fa-sticky-note"></i> Catatan Keuangan</button>'
                    );
                }
                initAdminDockSwitcher();
                syncTargetMenuVisibility();
                if (roleid == 7 && has_akses.proyek == false) {
                    $(".btn-prod").hide()
                    swal('warning', 'Peringatan!', "Kamu tidak bisa melakukan perubahan untuk proyek ini")
                } else {
                    $(".btn-prod").show()
                }
                if (roleid == 5 && has_akses.legal == false) {
                    $("#edit_kavling_batch").hide()
                    swal('warning', 'Peringatan!', "Kamu tidak bisa melakukan perubahan untuk proyek ini")
                } else {
                    $("#edit_kavling_batch").show()
                }
                initSiteplanDockScroll(document.getElementById('menu_here'));
                syncSiteplanMainHeight();
            },
            error: function() {
                $("#loading").addClass("hidden");

            }
        })
    }

    function registerMobileBottomNav(config) {
        window.SIGAPPMobileBottomNavQueue = window.SIGAPPMobileBottomNavQueue || [];
        if (window.SIGAPPMobileBottomNav && typeof window.SIGAPPMobileBottomNav.register === 'function') {
            window.SIGAPPMobileBottomNav.register(config);
        } else {
            window.SIGAPPMobileBottomNavQueue.push(config);
        }
    }

    function registerSiteplanMobileBottomNav() {
        registerMobileBottomNav({
            filter: {
                sourceSelector: '#filter-side'
            },
            actions: [
                { type: 'dom', sourceSelector: '#btn-export-siteplan' },
                { type: 'dom', sourceSelector: '#btn-open-request-kavling' },
                { type: 'dom', sourceSelector: '#btn-open-daftar-nup' },
                { type: 'divider' },
                { type: 'dom', sourceSelector: '#menu_here' }
            ],
            showMenu: true
        });
    }

    registerSiteplanMobileBottomNav();

    function buat_nominatif() {

    }

    var stroke, fill, strokeWidth, dashed;
    let filterwarnahitung = {};
    const selectedShapeLegendKeys = new Set();

    function set_fill2(e) { //test set fill dengan config dari db
        if (!conf[e]) {
            e = "Warna Tidak Ditemukan";
        }
        
        if (conf[e]) {
            set_fill(conf[e].fill, conf[e].stroke, conf[e].strokeWidth, conf[e].dashed);
        } else {
            set_fill('#d1d5db', '#000000', '0', null); // default
        }
        return e;
    }

    const legalStatusOrder = [
        'Belum Isi Data',
        'Data Legal Masuk',
        'Sertipikat Induk Ada',
        'Split Sertipikat Diproses',
        'Sertipikat Split Terbit',
        'PBB Pecah / NOP Terbit',
        'PBG/IMB Terbit',
        'PPJB Dibuat',
        'PPH Dibayar / Validasi',
        'BPHTB Dibayar / Validasi',
        'AJB Dibuat',
        'Balik Nama Sertipikat',
        'Balik Nama PBB',
        'Selesai Legal'
    ];

    const pajakStatusOrder = [
        'Belum Input Pajak',
        'PPh4(2) Belum Bayar',
        'PPh4(2) Dibayar',
        'PPN Belum Bayar',
        'PPN Dibayar',
        'Faktur Pajak Terbit',
        'Selesai Pajak'
    ];

    function get_kategori_color(kategori) {
        if (conf[kategori]) return conf[kategori].fill;
        if (kategori === 'Bukan Target') return '#e2e8f0';
        if (kategori === 'Def' && !conf['Def']) return '#fcffd9';
        if (kategori === 'Sudah Akad') return (conf['Akad'] && conf['Akad'].fill) || '#16a34a';
        if (kategori === 'Booking') return '#ff00b7';
        if (kategori === 'Sudah Memiliki Konsumen') return '#0ea5e9';
        if (kategori === 'Kavling Target') return '#f59e0b';
        if (kategori === 'Akad Subsidi') return '#16a34a';
        if (kategori === 'Akad Komersil') return '#15803d';
        if (kategori === 'Booking Subsidi') return '#ec4899';
        if (kategori === 'Booking Komersil') return '#a855f7';
        if (String(kategori).indexOf('Tipe Target:') === 0) {
            return resolveTargetTipeColor(String(kategori).slice('Tipe Target:'.length).trim());
        }
        if (kategori == 'Belum Target') return '#f8fafc';

        if (String(kategori).indexOf('Target ') === 0) {
            const colors = ['#f59e0b', '#14b8a6', '#3b82f6', '#a855f7', '#ef4444', '#22c55e'];
            const year = parseInt(String(kategori).replace('Target ', ''), 10);
            return colors[Math.abs(year || 0) % colors.length];
        }
        return '#d1d5db';
    }

    function get_kategori_stroke_width(kategori) {
        const configured = conf[kategori] ? Number(conf[kategori].strokeWidth) : 0;
        return Number.isFinite(configured) ? Math.max(0, configured) : 0;
    }

    function legalHasValue(value) {
        return value !== null &&
            value !== undefined &&
            value !== '' &&
            value !== 'null' &&
            value !== '0000-00-00';
    }

    function legalIsYes(value) {
        return value === 1 || value === '1' || value === true || value === 'Ya' || value === 'Iya' || value === 'Sudah';
    }

    function getLegalStatus(row) {
        if (!row.id_legal) {
            return {
                fill: 'Belum Isi Data',
                tipe: 'Legal'
            };
        }

        const sertifikatBalikNama = legalIsYes(row.sertifikat_is_balik_nama);
        const pbbBalikNama = legalIsYes(row.pbb_is_balik_nama);
        const sertifikatDikirim = legalHasValue(row.sertifikat_balik_nama_tgl_pengiriman) || legalHasValue(row.sertifikat_balik_nama_ke);
        const pbbDikirim = legalHasValue(row.pbb_balik_nama_tgl_pengiriman) || legalHasValue(row.pbb_balik_nama_ke);

        let status = 'Data Legal Masuk';

        if (legalHasValue(row.sertifikat_split_no_hgb_induk)) {
            status = 'Sertipikat Induk Ada';
        }

        if (legalIsYes(row.sertifikat_is_split) && !legalHasValue(row.sertifikat_split_no_hgb)) {
            status = 'Split Sertipikat Diproses';
        }

        if (legalHasValue(row.sertifikat_split_no_hgb) || legalHasValue(row.sertifikat_split_nib) || legalHasValue(row.sertifikat_split_tanggal_terbit)) {
            status = 'Sertipikat Split Terbit';
        }

        if (legalHasValue(row.pbb_pecah_nop)) {
            status = 'PBB Pecah / NOP Terbit';
        }

        if (row.pbg_status === 'Selesai' || legalHasValue(row.pbg_no) || legalHasValue(row.pbg_tanggal_terbit)) {
            status = 'PBG/IMB Terbit';
        }

        if (legalHasValue(row.ppjb_no) || legalHasValue(row.ppjb_tanggal)) {
            status = 'PPJB Dibuat';
        }

        if (legalHasValue(row.pph_tgl_bayar) || legalHasValue(row.pph_ntpn) || legalHasValue(row.pph_tanggal_validasi) || legalHasValue(row.pph_tgl_selesai) || legalHasValue(row.pph_no_sket)) {
            status = 'PPH Dibayar / Validasi';
        }

        if (legalHasValue(row.bphtb_tanggal_pembayaran) || legalHasValue(row.bphtb_tanggal_validasi)) {
            status = 'BPHTB Dibayar / Validasi';
        }

        if (legalHasValue(row.ajb_no) || legalHasValue(row.ajb_tanggal)) {
            status = 'AJB Dibuat';
        }

        if (sertifikatBalikNama) {
            status = 'Balik Nama Sertipikat';
        }

        if (pbbBalikNama) {
            status = 'Balik Nama PBB';
        }

        if (sertifikatBalikNama && pbbBalikNama && (sertifikatDikirim || pbbDikirim)) {
            status = 'Selesai Legal';
        }

        return {
            fill: status,
            tipe: 'Legal'
        };
    }

    function pajakNumber(value) {
        if (!legalHasValue(value)) return 0;

        const parsed = parseFloat(String(value).replace(/[^\d.-]/g, ''));
        return Number.isNaN(parsed) ? 0 : parsed;
    }

    function getPajakStatus(row) {
        if (row.status_mkdt == 'Batal' || row.is_batal == 1) {
            return {
                fill: 'Batal',
                tipe: 'Status'
            };
        }

        if (!row.id_pajak) {
            return {
                fill: 'Belum Input Pajak',
                tipe: 'Pajak'
            };
        }

        const pphComplete = legalHasValue(row.pph42_tgl_bayar) || legalHasValue(row.pph42_ntpn);
        if (!pphComplete) {
            return {
                fill: 'PPh4(2) Belum Bayar',
                tipe: 'Pajak'
            };
        }

        if (!legalHasValue(row.ppn_nilai)) {
            return {
                fill: 'PPh4(2) Dibayar',
                tipe: 'Pajak'
            };
        }

        const ppnRequired = pajakNumber(row.ppn_nilai) > 0;
        if (!ppnRequired) {
            return {
                fill: 'Selesai Pajak',
                tipe: 'Pajak'
            };
        }

        const ppnComplete = legalHasValue(row.ppn_tgl_bayar) || legalHasValue(row.ppn_ntpn);
        const fakturTerbit = legalHasValue(row.ppn_no_faktur);

        if (fakturTerbit && !ppnComplete) {
            return {
                fill: 'Faktur Pajak Terbit',
                tipe: 'Pajak'
            };
        }

        if (!ppnComplete) {
            return {
                fill: 'PPN Belum Bayar',
                tipe: 'Pajak'
            };
        }

        if (!fakturTerbit) {
            return {
                fill: 'PPN Dibayar',
                tipe: 'Pajak'
            };
        }

        return {
            fill: 'Selesai Pajak',
            tipe: 'Pajak'
        };
    }

    function hitung_kavling(fill) {
        const groupName = fill.tipe || 'Status';
        const countKey = groupName + ':' + fill.fill;
        const count = filterwarnahitung[countKey] || 0;
        filterwarnahitung[countKey] = count + 1;

    }

    function createLegendEntry(groupName, configName, item, kind) {
        const colorConfigName = item.color_config_name || configName;
        const background = typeof SiteplanCompositeShape !== 'undefined'
            && typeof SiteplanCompositeShape.legendBackground === 'function'
            ? SiteplanCompositeShape.legendBackground(item, get_kategori_color)
            : get_kategori_color(colorConfigName);

        return {
            key: SiteplanShapeFilter.key(groupName, configName),
            background: background,
            kind: kind,
            strokeWidth: kind === 'marker' ? get_kategori_stroke_width(colorConfigName) : 0
        };
    }

    function registerLegendItem(groupName, item, kind, counted) {
        const configName = item.config_name || 'Def';
        filterwarna[groupName][configName] = createLegendEntry(groupName, configName, item, kind);

        const countKey = groupName + ':' + configName;
        if (!counted[countKey]) {
            filterwarnahitung[countKey] = (filterwarnahitung[countKey] || 0) + 1;
            counted[countKey] = true;
        }
    }

    function registerCompositeLegend(rows) {
        const counted = {};

        (rows || []).forEach(function(row) {
            const groupName = row.label || row.key || 'Status';
            filterwarna[groupName] = filterwarna[groupName] || {};

            (row.segments || []).forEach(function(item) {
                registerLegendItem(groupName, item, 'fill', counted);
            });
            (row.markers || []).forEach(function(item) {
                registerLegendItem(groupName, item, 'marker', counted);
            });
        });
    }

    function collectLegendCountKeys(useComposite, legendRows, hit) {
        if (!useComposite) {
            const groupName = (hit && hit.tipe) ? hit.tipe : 'Status';
            const configName = (hit && hit.fill) ? hit.fill : 'Def';
            return [groupName + ':' + configName];
        }

        const seen = {};
        const keys = [];
        (legendRows || []).forEach(function(row) {
            const groupName = row.label || row.key || 'Status';
            const items = (Array.isArray(row.segments) ? row.segments : [])
                .concat(Array.isArray(row.markers) ? row.markers : []);

            items.forEach(function(item) {
                const configName = (item && item.config_name) ? item.config_name : 'Def';
                const countKey = groupName + ':' + configName;
                if (!seen[countKey]) {
                    seen[countKey] = true;
                    keys.push(countKey);
                }
            });
        });
        return keys;
    }

    function parseShapeFilterKeyToCountKey(shapeKey) {
        if (typeof shapeKey !== 'string' || !shapeKey) return null;
        try {
            const parsed = JSON.parse(shapeKey);
            if (Array.isArray(parsed) && parsed.length >= 2) {
                return String(parsed[0]) + ':' + String(parsed[1]);
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function addNodeLegendCounts(node) {
        if (!node || typeof node.getAttr !== 'function') return;
        let countKeys = node.getAttr('legendCountKeys');
        if (!Array.isArray(countKeys)) {
            const rawKeys = node.getAttr('legendKeys');
            countKeys = Array.isArray(rawKeys)
                ? rawKeys.map(parseShapeFilterKeyToCountKey).filter(Boolean)
                : [];
        }
        const seen = {};
        countKeys.forEach(function(countKey) {
            if (!countKey || seen[countKey]) return;
            seen[countKey] = true;
            filterwarnahitung[countKey] = (filterwarnahitung[countKey] || 0) + 1;
        });
    }

    function recalculateSiteplanLegendCounts() {
        filterwarnahitung = {};
        const dateFilterActive = typeof SiteplanDateFilter !== 'undefined' && SiteplanDateFilter.isActive();

        siteplan.find('.siteplan-kavling').forEach(function(node) {
            const rowData = typeof node.getAttr === 'function' ? node.getAttr('data') : null;
            if (dateFilterActive && !SiteplanDateFilter.matches(rowData)) {
                return;
            }
            addNodeLegendCounts(node);
        });

        siteplan.find('.siteplan-other').forEach(function(node) {
            addNodeLegendCounts(node);
        });

        set_keterangan_warna();
    }

    function setSiteplanTooltip(attrs) {
        if (!attrs || !attrs.data) {
            return false;
        }

        if (attrs.data.tipe === 'jalan') {
            const namaJalan = (attrs.data.nama_jalan && String(attrs.data.nama_jalan).trim() !== '')
                ? String(attrs.data.nama_jalan).trim()
                : ('Jalan #' + (attrs.data.id || '-'));
            const progresTotal = Math.max(0, Math.min(100, Math.round(Number(attrs.data.progres) || 0)));
            const segments = Array.isArray(attrs.data.segments) ? attrs.data.segments : [];
            const lines = [
                'Jalan: ' + namaJalan,
                'Progres Total : ' + progresTotal + '%'
            ];

            if (segments.length > 0) {
                const maxShow = 6;
                segments.slice(0, maxShow).forEach(function(seg) {
                    const segName = (seg.nama_segmen && String(seg.nama_segmen).trim() !== '')
                        ? String(seg.nama_segmen).trim()
                        : ('Segmen ' + (seg.titik_awal ?? 0) + '%–' + (seg.titik_akhir ?? 0) + '%');
                    const segProg = Math.max(0, Math.min(100, Math.round(Number(seg.progres) || 0)));
                    const segJob = seg.jenis_pekerjaan ? (' • ' + seg.jenis_pekerjaan) : '';
                    lines.push('• ' + segName + ' (' + (seg.titik_awal ?? 0) + '%–' + (seg.titik_akhir ?? 0) + '%): ' + segProg + '%' + segJob);
                });
                if (segments.length > maxShow) {
                    lines.push('+' + (segments.length - maxShow) + ' segmen lainnya');
                }
            } else {
                lines.push('Belum ada segmen progres');
            }

            tooltip.width('auto');
            tooltip.text(lines.join('\n'));
            const stageW = (typeof stage !== 'undefined' && stage && typeof stage.width === 'function') ? stage.width() : 800;
            const maxTooltipWidth = Math.min(380, Math.max(200, stageW - 24));
            const measuredWidth = Math.ceil(tooltip.width());
            if (measuredWidth > maxTooltipWidth) {
                tooltip.width(maxTooltipWidth);
            }
            tooltipbg.width(Math.max(200, Math.ceil(tooltip.width())));
            tooltipbg.height(Math.max(48, Math.ceil(tooltip.height())));
            return true;
        }

        if (!attrs.data.nama_jalan || !attrs.data.no_kavling) {
            return false;
        }

        const data2 = attrs.data2 || {};
        const hargaAkhir = (data2.harga_akhir !== null && data2.harga_akhir !== undefined && String(data2.harga_akhir).trim() !== '') ? String(data2.harga_akhir).trim() : '-';
        const hasMasterTipe = Boolean((data2.id_tipe && Number(data2.id_tipe) > 0) || (data2.tipe_rumah && String(data2.tipe_rumah).trim() !== ''));

        let tipeDisplay = 'Belum ditetapkan';
        if (hasMasterTipe) {
            const rawTipe = String(data2.tipe_rumah || data2.no_tipe_rumah || '').trim();
            tipeDisplay = rawTipe || '-';
        } else if (data2.tipe_manual && String(data2.tipe_manual).trim() !== '') {
            tipeDisplay = 'Rencana: ' + String(data2.tipe_manual).trim();
        }

        const lines = [
            attrs.data.nama_jalan + ' No. ' + attrs.data.no_kavling + ' (' + tipeDisplay + ')',
            'Harga Jual : ' + (hargaAkhir !== '-' ? ('Rp ' + hargaAkhir) : '-')
        ];

        tooltip.width('auto');
        tooltip.text(lines.join('\n'));
        const stageW = (typeof stage !== 'undefined' && stage && typeof stage.width === 'function') ? stage.width() : 800;
        const maxTooltipWidth = Math.min(360, Math.max(180, stageW - 24));
        const measuredWidth = Math.ceil(tooltip.width());
        if (measuredWidth > maxTooltipWidth) {
            tooltip.width(maxTooltipWidth);
        }
        tooltipbg.width(Math.max(180, Math.ceil(tooltip.width())));
        tooltipbg.height(Math.max(48, Math.ceil(tooltip.height())));
        return true;
    }

    function positionSiteplanTooltip() {
        if (typeof stage === 'undefined' || !stage || typeof group === 'undefined' || !group) {
            return;
        }

        const pointer = typeof stage.getPointerPosition === 'function' ? stage.getPointerPosition() : null;
        if (!pointer) {
            const relPos = typeof stage.getRelativePointerPosition === 'function' ? stage.getRelativePointerPosition() : null;
            if (relPos) {
                group.position({ x: relPos.x + 20, y: relPos.y + 5 });
            }
            return;
        }

        const scaleX = (typeof stage.scaleX === 'function' && Number.isFinite(stage.scaleX()) && stage.scaleX() > 0) ? stage.scaleX() : 1;
        const scaleY = (typeof stage.scaleY === 'function' && Number.isFinite(stage.scaleY()) && stage.scaleY() > 0) ? stage.scaleY() : 1;
        group.scale({ x: 1 / scaleX, y: 1 / scaleY });

        const boxWidth = Math.max(Number(tooltipbg.width()) || 0, Number(tooltip.width()) || 0);
        const boxHeight = Math.max(Number(tooltipbg.height()) || 0, Number(tooltip.height()) || 0);
        const stageW = stage.width();
        const stageH = stage.height();
        const pad = 8;
        const offsetX = 16;
        const offsetY = 8;

        let screenX = pointer.x + offsetX;
        let screenY = pointer.y + offsetY;

        if (screenX + boxWidth > stageW - 12) {
            screenX = pointer.x - boxWidth - offsetX;
        }
        if (screenY + boxHeight > stageH - pad) {
            screenY = pointer.y - boxHeight - offsetY;
        }

        screenX = Math.max(pad, Math.min(screenX, Math.max(pad, stageW - boxWidth - pad)));
        screenY = Math.max(pad, Math.min(screenY, Math.max(pad, stageH - boxHeight - pad)));

        group.position({
            x: (screenX - stage.x()) / scaleX,
            y: (screenY - stage.y()) / scaleY
        });
    }

    function set_keterangan_warna() {
        const $legend = $("#keterangan-warna-here").empty();

        //filter
        $("#filter-kategori option").remove()
        $("#filter-kategori").append(`<option value="">Semua</option>`);
        const legendGroupDisplayMap = {
            'Target': 'Target Penjualan',
            'Tipe Target': 'Tipe Target Penjualan'
        };
        $.each(filterwarna, function(i, v) {
            if (v) {
                const groupLabel = legendGroupDisplayMap[i] || (i + (i == 'Subsidi' || i == 'Komersil' ? ' Dipasarkan' : ''));
                const $divider = $('<div>', { class: 'divider divider-left' })
                    .append($('<div>', { class: 'divider-text' }).text(groupLabel));
                $legend.append($divider);

                const statusOrder = i === 'Legal' ? legalStatusOrder : (i === 'Pajak' ? pajakStatusOrder : null);
                const sortedKeys = statusOrder ?
                    statusOrder.filter(key => Object.prototype.hasOwnProperty.call(v, key)).concat(Object.keys(v).filter(key => !statusOrder.includes(key)).sort()) :
                    Object.keys(v).sort();

                // Step 2: Create a new object with sorted keys
                const sortedObj = {};
                sortedKeys.forEach(key => {
                    sortedObj[key] = v[key];
                });

                $.each(sortedObj, function(x, rawEntry) {
                    //untuk tambah option di filter
                    $("#filter-kategori").append($('<option>').val(x).text(x));

                    const entry = typeof rawEntry === 'string' ? {
                        key: SiteplanShapeFilter.key(i, x),
                        background: rawEntry,
                        kind: 'fill',
                        strokeWidth: 0
                    } : rawEntry;
                    const label = (x == "Def") ? "Data yang bisa diolah" : x;
                    const count = filterwarnahitung[i + ':' + x] ?? filterwarnahitung[x] ?? 0;
                    const $item = $('<label>', { class: 'siteplan-legend-item' });
                    const $checkbox = $('<input>', {
                        type: 'checkbox',
                        class: 'siteplan-shape-filter-checkbox',
                        'aria-label': 'Filter shape ' + groupLabel + ' ' + label
                    }).prop('checked', selectedShapeLegendKeys.has(entry.key));
                    $checkbox.data('shapeKey', entry.key);

                    const $swatch = $('<span>', { class: 'siteplan-legend-swatch' });
                    if (entry.kind === 'marker') {
                        const markerWidth = Math.min(6, Math.max(2, Number(entry.strokeWidth) || 3));
                        $swatch.addClass('siteplan-legend-swatch-marker').append(
                            $('<span>', { class: 'siteplan-legend-marker-line' }).css({
                                background: entry.background,
                                height: markerWidth + 'px'
                            })
                        );
                    } else {
                        $swatch.css('background', entry.background);
                    }

                    $item.append(
                        $checkbox,
                        $swatch,
                        $('<span>', { class: 'siteplan-legend-label' }).text(label + ' (' + count + ')')
                    );
                    $legend.append($item);
                })
            }
        })
    }

    function clearShapeFilterSelection() {
        selectedShapeLegendKeys.clear();
        $('#keterangan-warna-here .siteplan-shape-filter-checkbox').prop('checked', false);
    }

    function updateSiteplanFilteredCountSummary() {
        const $summary = $('#siteplan-kavling-count-summary');
        if (!$summary.length) {
            return;
        }

        const kavlingNodes = (typeof siteplan !== 'undefined' && siteplan && typeof siteplan.find === 'function')
            ? siteplan.find('.siteplan-kavling')
            : [];
        const totalCount = kavlingNodes.length;
        let visibleCount = 0;

        kavlingNodes.forEach(function(node) {
            if (typeof node.visible === 'function' ? node.visible() : true) {
                visibleCount += 1;
            }
        });

        const $text = $summary.find('.siteplan-filtered-count-text');
        if ($text.length) {
            $text.empty()
                .append('Menampilkan ')
                .append($('<strong>').text(visibleCount))
                .append(' dari ')
                .append($('<strong>').text(totalCount))
                .append(' kavling');
        } else {
            $summary.text('Menampilkan ' + visibleCount + ' dari ' + totalCount + ' kavling');
        }
    }

    function applyShapeVisibilityFilter() {
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }
        hapus_seleksi();
        hideKavlingHover();
        group.hide();

        const dateFilterActive = typeof SiteplanDateFilter !== 'undefined' && SiteplanDateFilter.isActive();

        siteplan.find('.siteplan-data-shape').forEach(function(node) {
            const filterable = typeof node.hasName === 'function' && node.hasName('siteplan-kavling');
            const legendKeys = typeof node.getAttr === 'function' ? node.getAttr('legendKeys') : [];
            const nodeData = typeof node.getAttr === 'function' ? node.getAttr('data') : null;
            const shapeVisible = SiteplanShapeFilter.shouldShow(filterable, legendKeys, selectedShapeLegendKeys);
            const dateVisible = !filterable || !dateFilterActive || SiteplanDateFilter.matches(nodeData);
            node.visible(shapeVisible && dateVisible);
        });

        syncSiteplanTiketOverlay();
        syncSiteplanJalanOverlay();
        syncSiteplanTargetOverlay();
        syncSiteplanTargetKerjaOverlay();
        syncSiteplanUntypedOverlay();
        updateSiteplanFilteredCountSummary();
        siteplan.batchDraw();
        masked.batchDraw();
    }

    function syncSiteplanDateFilterClearButton() {
        const hasValue = Boolean($('#filter-tanggal-mulai').val() || $('#filter-tanggal-selesai').val());
        $('#btn-clear-filter-tanggal').prop('hidden', !hasValue);
    }

    function initSiteplanDateFilterUI() {
        if (typeof SiteplanDateFilter === 'undefined') return;
        const $select = $('#filter-tanggal-jenis');
        if (!$select.length) return;

        const currentVal = $select.val();
        const types = SiteplanDateFilter.getTypes();
        $select.empty();
        types.forEach(function(item) {
            $select.append($('<option>').val(item.key).text(item.label));
        });

        if (currentVal && types.some(function(item) { return item.key === currentVal; })) {
            $select.val(currentVal);
        }
        syncSiteplanDateFilterClearButton();
    }

    function applyClientDateFilter() {
        if (typeof SiteplanDateFilter === 'undefined') return;

        const jenis = $('#filter-tanggal-jenis').val() || '';
        const startYm = $('#filter-tanggal-mulai').val() || '';
        const endYm = $('#filter-tanggal-selesai').val() || '';

        if (!startYm && !endYm) {
            SiteplanDateFilter.clear();
        } else {
            const active = SiteplanDateFilter.setActive(jenis, startYm, endYm);
            if (active.startYm !== startYm) {
                $('#filter-tanggal-mulai').val(active.startYm);
            }
            if (active.endYm !== endYm) {
                $('#filter-tanggal-selesai').val(active.endYm);
            }
        }

        syncSiteplanDateFilterClearButton();
        recalculateSiteplanLegendCounts();
        applyShapeVisibilityFilter();
        renderActiveFilterTags();
    }

    $(document).on('change', '#filter-tanggal-jenis, #filter-tanggal-mulai, #filter-tanggal-selesai', function() {
        applyClientDateFilter();
    });

    $(document).on('click', '#btn-clear-filter-tanggal', function() {
        $('#filter-tanggal-mulai').val('');
        $('#filter-tanggal-selesai').val('');
        applyClientDateFilter();
    });

    $(document).on('change', '#keterangan-warna-here .siteplan-shape-filter-checkbox', function() {
        const shapeKey = $(this).data('shapeKey');
        if (this.checked) {
            selectedShapeLegendKeys.add(shapeKey);
        } else {
            selectedShapeLegendKeys.delete(shapeKey);
        }

        applyShapeVisibilityFilter();
    });
    function getHitForFilter(filterKey, row, subsidi) {
        if (filterKey === 'Masalah') {
            const prio = row.prioritas_masalah ? row.prioritas_masalah.toLowerCase() : 'normal';
            if (prio === 'urgent') return { fill: 'Masalah Urgent', tipe: 'Filter' };
            if (prio === 'medium') return { fill: 'Masalah Medium', tipe: 'Filter' };
            if (prio === 'low') return { fill: 'Masalah Low', tipe: 'Filter' };
            return { fill: 'Masalah Normal', tipe: 'Filter' };
        }

        const hitMap = {
            'Sudah Akad':       { fill: 'Akad ' + subsidi, tipe: 'Filter' },
            'Akad Komersil':    { fill: 'Akad Komersil', tipe: 'Filter' },
            'Akad Subsidi':     { fill: 'Akad Subsidi', tipe: 'Filter' },
            'Booking':          { fill: 'Booking', tipe: 'Filter' },
            'Batal':            { fill: 'Batal', tipe: 'Filter' },
            'SP3K':             { fill: 'SP3K', tipe: 'Filter' },
            'Masalah':          { fill: 'Status Masalah', tipe: 'Filter' },
            'Turun Pembangunan':{ fill: 'Perintah Bangun', tipe: 'Filter' },
            'Bangunan Selesai': { fill: 'Bangunan 100%', tipe: 'Filter' },
            'Jatuh Tempo':      { fill: 'Jatuh Tempo', tipe: 'Filter' },
            'Hasil Akad Belum Cair': { fill: 'Hasil Akad Belum Cair', tipe: 'Filter' },
            'Pengajuan Pencairan Hasil Akad': { fill: 'Pengajuan Pencairan Hasil Akad', tipe: 'Filter' },
            'Pencairan Hasil Akad': { fill: 'Lunas', tipe: 'Filter' }, // Note: assuming Lunas/Dajam Belum Cair, or let's use 'Lunas' as that exists
        };
        return hitMap[filterKey] || null;
    }

    function checkKavlingMatchesFilter(row, filterKey) {
        switch (filterKey) {
            case 'Sudah Akad':
                return row.status_mkdt === 'Akad';
            case 'Akad Komersil':
                return row.status_mkdt === 'Akad' && row.is_subsidi == 0;
            case 'Akad Subsidi':
                return row.status_mkdt === 'Akad' && row.is_subsidi == 1;
            case 'Booking':
                return row.status_mkdt === 'Booking';
            case 'Batal':
                return row.is_batal == 1 || row.status_mkdt === 'Batal';
            case 'SP3K':
                return row.sp3k_tgl != null && row.sp3k_tgl !== '0000-00-00';
            case 'Masalah':
                return Boolean(row.active_tiket_id);
            case 'Turun Pembangunan':
                return row.perintah_bangun == 1;
            case 'Bangunan Selesai':
                return parseInt(row.progres_bangunan) === 100;
            case 'Jatuh Tempo':
                if (!row.jatuh_tempo_tgl) return false;
                const today = new Date();
                const sevenDaysLater = new Date();
                sevenDaysLater.setDate(today.getDate() + 7);
                const jt = new Date(row.jatuh_tempo_tgl);
                return jt <= today && jt <= sevenDaysLater;
            case 'Hasil Akad Belum Cair':
                return row.status_mkdt == 'Akad' && row.is_kpr == 1 && row.is_lunas == 1 && (row.pa_plan_id == null || row.pa_pengajuan_count == null || row.pa_pengajuan_count == 0);
            case 'Pengajuan Pencairan Hasil Akad':
                if (row.status_mkdt != 'Akad' || row.is_kpr != 1 || row.is_lunas != 1) return false;
                const hasilAkad = parseFloat(row.pa_total_hasil_akad || 0);
                const totalCair = parseFloat(row.pa_total_cair_sum || 0);
                return row.pa_plan_id != null && (hasilAkad - totalCair > 0.01);
            case 'Pencairan Hasil Akad':
                if (row.status_mkdt != 'Akad' || row.is_kpr != 1 || row.is_lunas != 1) return false;
                const hAkad = parseFloat(row.pa_total_hasil_akad || 0);
                const tCair = parseFloat(row.pa_total_cair_sum || 0);
                return row.pa_plan_id != null && (hAkad - tCair <= 0.01);
            default:
                return false;
        }
    }

    function getFilterColorOverride(row, subsidi) {
        const serverData = getServerFilterData();
        const activeKategori = serverData.kategori;
        if (!activeKategori || activeKategori.length === 0) return null;

        // Jika hanya 1 filter, backend sudah pasti mengembalikan row yang match.
        if (activeKategori.length === 1) {
            return getHitForFilter(activeKategori[0], row, subsidi);
        }

        for (const kat of activeKategori) {
            if (checkKavlingMatchesFilter(row, kat)) {
                return getHitForFilter(kat, row, subsidi);
            }
        }
        
        // Fallback untuk multi-select (misal: Akad + Masalah)
        // Karena Masalah dicek dari tiket_masalah di backend (yang tidak ada datanya di frontend),
        // checkKavlingMatchesFilter untuk Masalah akan gagal.
        // Jika row ini dikembalikan backend tapi tidak match filter lain, kita asumsikan ini row Masalah.
        if (activeKategori.includes('Masalah')) {
            return getHitForFilter('Masalah', row, subsidi);
        }

        return null;
    }

    //load shape kavling
    function load_kavling(refresh = false) {
        const loadSequence = ++siteplanLoadSequence;
        clearShapeFilterSelection();
        filter.id_cluster = selectedClusterIds();

        if (siteplanKavlingRequest && siteplanKavlingRequest.readyState !== 4) {
            siteplanKavlingRequest.abort();
        }
        if (siteplanOthersRequest && siteplanOthersRequest.readyState !== 4) {
            siteplanOthersRequest.abort();
        }

        if (filter.id_cluster.length === 0) {
            filter.id_jalan = '';
            $('#filter-id_jalan').val(null).trigger('change.select2').prop('disabled', true);
            clearSiteplanDataShapes();
            setSiteplanClusterHint(true, 'Pilih minimal satu cluster untuk menampilkan data siteplan.');
            showSiteplanClusterRequiredAlert();
            $('#loading').addClass('hidden');
            return;
        }

        setSiteplanClusterHint(false);

        hapus_seleksi();
        filterwarna = {
            Filter: null,
            Status: null,
            Subsidi: null,
            Komersil: null,
            Legal: null,
            Pajak: null,
            Target: null,
            MKDT: null,
            Produksi: null,
            Keuangan: null,
            'Lain-lain': null
        };
        filterwarnahitung = {};

        const fields = [ //untuk pengecekan status kavling yang sudah done
            'nama_jalan',
            'no_kavling',
            'status_mkdt',
            'is_lunas',
            'progres_bangunan',
            'sertifikat_split_no_hgb_induk',
            'sertifikat_split_no_hgb',
            'sertifikat_is_balik_nama',
            'pbb_pecah_nop',
            'pbb_is_balik_nama',
            'pbg_no',
            'ajb_no',
            'pph_tgl_bayar',
            'bphtb_tanggal_pembayaran'
        ];
        const isValidDate = (val) => {
            return typeof val === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(val) && !isNaN(new Date(val).getTime()) && val !== "0000-00-00";
        };

        siteplan.find('.siteplan-data-shape').forEach(shape => shape.destroy());
        siteplanProblemItems = { kavling: [], others: [] };
        siteplanTargetItems = [];
        siteplanUntypedItems = [];
        siteplanJalanItems = [];
        clearSiteplanJalanOverlay();
        if (typeof window.clearProduksiJalanSegmentPreview === 'function') {
            window.clearProduksiJalanSegmentPreview();
        }
        clearSiteplanTargetOverlay();
        clearSiteplanTargetKerjaOverlay();
        clearSiteplanUntypedOverlay();
        if (typeof SiteplanTiketOverlay !== 'undefined' && typeof SiteplanTiketOverlay.clearOverlay === 'function') {
            SiteplanTiketOverlay.clearOverlay(tiketOverlayLayer);
        } else if (typeof tiketOverlayLayer !== 'undefined' && tiketOverlayLayer) {
            tiketOverlayLayer.destroyChildren();
            if (tiketOverlayLayer._tiketAnimation && typeof tiketOverlayLayer._tiketAnimation.stop === 'function') {
                tiketOverlayLayer._tiketAnimation.stop();
                tiketOverlayLayer._tiketAnimation = null;
            }
            tiketOverlayLayer.batchDraw();
        }

        let va = $("#pilih-divisi option:selected").val();
        wr_pembangunan = [];
        list_jatuhtempo = [];
        siteplanKavlingRequest = $.ajax({
            url: base_url + 'siteplan/get/all',
            type: 'post',
            data: Object.assign({
                [csrfName]: csrfHash,
                id_proyek: dt_proyek.id_proyek,
                id_cluster: filter.id_cluster,
                id_jalan: filter.id_jalan,
                id_role: va
            }, getServerFilterData()),
            dataType: 'json',
            beforeSend: () => $("#loading").removeClass("hidden"),
            success: function(result) {
                if (loadSequence !== siteplanLoadSequence) {
                    return;
                }

                $("#loading").addClass("hidden");
                csrfHash = result.token;
                stroke = fill = strokeWidth = dashed = "";

                let r = result['data'],
                targetKavling = result.target_kavling || {},
                targetYears = result.target_years || [],
                    data2,
                    hit,
                    tp_rumah,
                    subsidi;

                siteplanTargetItems = [];
                siteplanUntypedItems = [];
                targetTipeColorMap = {};
                filterwarna['Tipe Target'] = null;
                syncTargetYearDropdown(targetYears);
                if (isTargetFilterActive()) {
                    renderActiveFilterTags();
                }



                for (var p = 0; p < r.length; p++) {
                    const rawHargaAkhir = r[p].harga_akhir;
                    tp_rumah = r[p].tipe_rumah
                    no_tp_rumah = r[p].no_tipe_rumah

                    subsidi = (r[p].is_subsidi == "1") ? "Subsidi" : "Komersil"

                    //set default shape color
                    // set_fill("#fff67a", "#000000", 0, null)
                    hit = {
                        fill: set_fill2("Def"),
                        tipe: 'Lain-lain'
                    }

                    //add list to belum selesai bangun
                    if (r[p].tanggal_rencana_selesai_pembangunan != null) {
                        if (r[p].tanggal_selesai_pembangunan == null) {
                            if (daysBetween(today_date, r[p].tanggal_rencana_selesai_pembangunan) < 3) {
                                wr_pembangunan.push({
                                    id_kavling: r[p].id_kavling,
                                    id_produksi: r[p].id_produksi,
                                    id_mkdt: r[p].id_mkdt,
                                    id_keuangan: r[p].id_keuangan,
                                    id_tipe: r[p].id_tipe,
                                    id_gambar_kerja: r[p].id_gambar_kerja,
                                    progres: r[p].progres_bangunan ? r[p].progres_bangunan : 0,
                                    nama_jalan: r[p].nama_jalan,
                                    no_kavling: r[p].no_kavling,
                                    no_tipe_rumah: r[p].no_tipe_rumah,
                                    tipe: r[p].tipe_rumah,
                                    keterangan: r[p].keterangan_produksi,
                                    tanggal_pembangunan: r[p].tanggal_pembangunan,
                                    tanggal_rencana_selesai_pembangunan: r[p].tanggal_rencana_selesai_pembangunan,
                                    tanggal_selesai_pembangunan: r[p].tanggal_selesai_pembangunan
                                })
                            }
                        }
                    }

                    //add to list jatuh tempo
                    const today = new Date();
                    const sevenDaysLater = new Date();
                    sevenDaysLater.setDate(today.getDate() + 7);


                    if (r[p].jatuh_tempo_tgl) {
                        const jatuhTempo = new Date(r[p].jatuh_tempo_tgl);

                        if (jatuhTempo <= today && jatuhTempo <= sevenDaysLater) {
                            list_jatuhtempo.push(r[p].id_kavling)
                        }
                    }


                    // if (r[p].tanggal_selesai_pembangunan != '0000-00-00' || r[p].tanggal_selesai_pembangunan != '' || r[p].tanggal_selesai_pembangunan != null) {

                    // }

                    if (r[p].harga_akhir) {
                        tp_rumah = r[p].tipe_rumah
                        no_tp_rumah = r[p].no_tipe_rumah
                        hit = set_fill2(r[p].tipe_rumah || 'Def')
                        hit = {
                            fill: hit,
                            tipe: r[p].tipe_rumah ? subsidi : 'Lain-lain'
                        }
                        // if (r[p].is_subsidi == 1)
                        //     hit = set_fill2("Subsidi")
                        // else
                        //     hit = set_fill2("Non-Subsidi")
                    }


                    if (r[p].status_mkdt) {
                        hit = set_fill2(r[p].status_mkdt)
                        if (hit == "Akad" || hit == "Booking") {
                            hit = hit + " " + subsidi
                        }
                    } else {
                        if (r[p].progres_bangunan == "100") {
                            // jika sudah selesai
                            hit = set_fill2("Ready Stock")
                        }
                    }


                    if (va == 3) { //keuangan
                        if (r[p].is_lunas == 0 || r[p].is_lunas == null || r[p].is_lunas == "undefined") {
                            if (r[p].jatuh_tempo_tgl != null && r[p].jatuh_tempo_tgl != "0000-00-00") {
                                if (daysBetween(today_date, r[p].jatuh_tempo_tgl) < 7)
                                    hit = set_fill2('Jatuh Tempo')
                            }

                            if (r[p].is_sudah_isi_tagihan != 1) {
                                hit = set_fill2('SPPTB Belum Lengkap')
                            }
                        } else if (r[p].is_lunas == 1) {
                            if (r[p].is_kpr != 1) {
                                hit = set_fill2('Akad ' + subsidi);
                            } else {
                                hit = set_fill2('Lunas')
                                if (r[p].status_mkdt == 'Akad') {
                                    if (r[p].pa_plan_id == null || r[p].pa_pengajuan_count == null || r[p].pa_pengajuan_count == 0) {
                                        hit = set_fill2('Hasil Akad Belum Cair')
                                    } else {
                                        const hasilAkad = parseFloat(r[p].pa_total_hasil_akad || 0);
                                        const totalCair = parseFloat(r[p].pa_total_cair_sum || 0);
                                        if (hasilAkad - totalCair > 0.01)
                                            hit = set_fill2('Pengajuan Pencairan Hasil Akad')
                                        else if (hasilAkad > 0) {
                                            const marketColor = 'Akad ' + subsidi;
                                            set_fill2(marketColor);
                                            hit = {
                                                fill: 'Pencairan Hasil Akad 100%',
                                                color_fill: marketColor,
                                                tipe: 'Status'
                                            };
                                        } else
                                            hit = set_fill2('Akad ' + subsidi)
                                    }
                                }
                            }
                        }

                        if (r[p].is_batal == 1)
                            hit = set_fill2("Batal")
                    } else if (va == 4) { //mkdt
                        if (r[p].perintah_bangun == 1)
                            hit = set_fill2("Perintah Bangun")

                        //status kavling
                        if (r[p].status_mkdt == "Batal") { //jika batal
                            if (r[p].is_batal == 1)
                                hit = set_fill2("Batal")
                            else
                                hit = set_fill2(r[p].status_mkdt)
                        } else if (r[p].status_mkdt == "Akad") { //jika akad
                            hit = set_fill2('Akad')
                            if (r[p].is_sudah_isi_tagihan != 1) {
                                hit = set_fill2('SPPTB Belum Lengkap')
                            }
                        } else if (r[p].status_mkdt == "Booking") {
                            //jika booking
                            if (r[p].booking_tgl != null && r[p].booking_tgl != "0000-00-00") {
                                // if (r[p].is_kpr == 1)
                                //     hit = set_fill2('KPR')
                                // else if (r[p].is_kpr == 0)
                                //     hit = set_fill2('Tunai')
                                // if (r[p].mkdt_is_subsidi == 1) {
                                //     hit = set_fill2('Subsidi')
                                // } else if (r[p].mkdt_is_subsidi == 0) {
                                //     hit = set_fill2('Non-Subsidi')
                                // }
                            }
                            //jika turun sp3k
                            if (r[p].sp3k_tgl != null && r[p].sp3k_tgl != "0000-00-00") {
                                hit = set_fill2('SP3K')
                            }
                            if (r[p].is_sudah_isi_tagihan != 1) {
                                hit = set_fill2('SPPTB Belum Lengkap')
                            }
                        }
                    } else if (va == 5) { //legal
                        hit = getLegalStatus(r[p]);

                        // if (
                        //     r[p].sertifikat_tgl != null && r[p].sertifikat_tgl != "0000-00-00" &&
                        //     r[p].sertifikat_masa_berlaku != null && r[p].sertifikat_masa_berlaku != "0000-00-00" &&
                        //     r[p].bphtb_masa_berlaku != null && r[p].bphtb_masa_berlaku != "0000-00-00" &&
                        //     r[p].imb_tgl != null && r[p].imb_tgl != "0000-00-00" &&
                        //     r[p].bphtb_tgl != null && r[p].bphtb_tgl != "0000-00-00" &&
                        //     r[p].sertifikat_no_hgb != null &&
                        //     r[p].sertifikat_no_split != null &&
                        //     r[p].imb_no_induk != null &&
                        //     r[p].imb_no_split != null &&
                        //     r[p].nop_pbb != null &&
                        //     r[p].pph != null
                        // )
                        //     hit = set_fill2("Sudah Diisi")
                        // else {
                        //     if (
                        //         r[p].sertifikat_tgl != null && r[p].sertifikat_tgl != "0000-00-00" ||
                        //         r[p].sertifikat_masa_berlaku != null && r[p].sertifikat_masa_berlaku != "0000-00-00" ||
                        //         r[p].bphtb_masa_berlaku != null && r[p].bphtb_masa_berlaku != "0000-00-00" ||
                        //         r[p].imb_tgl != null && r[p].imb_tgl != "0000-00-00" ||
                        //         r[p].bphtb_tgl != null && r[p].bphtb_tgl != "0000-00-00" ||
                        //         r[p].sertifikat_no_hgb != null ||
                        //         r[p].sertifikat_no_split != null ||
                        //         r[p].imb_no_induk != null ||
                        //         r[p].imb_no_split != null ||
                        //         r[p].nop_pbb != null ||
                        //         r[p].pph != null
                        //     )
                        //         hit = set_fill2("Sebagian Diisi")
                        // }
                        // if (r[p].sertifikat_masa_berlaku != null && r[p].sertifikat_masa_berlaku != "0000-00-00") {
                        //     if (daysBetween(today_date, r[p].sertifikat_masa_berlaku) < 30)
                        //         hit = set_fill2("h-30 Kadaluarsa") //warna merah
                        //     else if (daysBetween(today_date, r[p].sertifikat_masa_berlaku) < 60)
                        //         hit = set_fill2("h-60 Kadaluarsa") // warna orange
                        // }

                        // if (r[p].bphtb_masa_berlaku != null && r[p].bphtb_masa_berlaku != "0000-00-00") {
                        //     if (daysBetween(today_date, r[p].bphtb_masa_berlaku) < 30)
                        //         hit = set_fill2("h-30 Kadaluarsa") //warna merah
                        //     else if (daysBetween(today_date, r[p].bphtb_masa_berlaku) < 60)
                        //         hit = set_fill2("h-60 Kadaluarsa") // warna orange
                        // }

                    } else if (va == 7) { //produksi
                        // if (r[p].status_mkdt)
                        //     hit = set_fill2(r[p].status_mkdt)
                        if (r[p].status_mkdt == "Akad") {
                            hit = set_fill2("Akad " + subsidi)
                            if (r[p].progres_bangunan == null)
                                hit = set_fill2("Pembangunan") // warna merah

                            // if (r[p].perintah_bangun == 1)
                            //     hit = set_fill2("Perintah Bangun")
                            // if (parseInt(r[p].progres_bangunan) > 0 && parseInt(r[p].progres_bangunan) < 100) {
                            //     hit = set_fill2("Pembangunan") // warna merah
                            // }else if (parseInt(r[p].progres_bangunan) == 100) {
                            //     // jika sudah selesai
                            //     hit = set_fill2("Akad "+ subsidi)
                            // }
                        } else if (r[p].status_mkdt == "Booking") {
                            hit = set_fill2("Booking " + subsidi)

                            if (r[p].perintah_bangun == 1)
                                hit = set_fill2("Perintah Bangun")

                            // if (r[p].perintah_bangun == 1)
                            //     hit = set_fill2("Perintah Bangun")

                            if (parseInt(r[p].progres_bangunan) > 0 && parseInt(r[p].progres_bangunan) < 100) {
                                hit = set_fill2("Pembangunan") // warna merah
                            } else if (parseInt(r[p].progres_bangunan) == 100) {
                                // jika sudah selesai
                                hit = set_fill2("Bangunan 100%")
                            }
                        } else {
                            if (r[p].perintah_bangun == 1)
                                hit = set_fill2("Perintah Bangun")
                            if (parseInt(r[p].progres_bangunan) > 0 && parseInt(r[p].progres_bangunan) < 100) {
                                hit = set_fill2("Pembangunan") // warna merah
                            } else if (parseInt(r[p].progres_bangunan) == 100) {
                                // jika sudah selesai
                                hit = set_fill2("Ready Stock") // warna merah
                            }
                        }

                        if (
                            parseFloat(r[p].progres_bangunan || 0) >= 100
                            && (r[p].is_subsidi == 0 || r[p].is_subsidi == 1)
                        ) {
                            const marketColor = 'Akad ' + subsidi;
                            set_fill2(marketColor);
                            hit = {
                                fill: 'Bangunan 100%',
                                color_fill: marketColor,
                                tipe: 'Status'
                            };
                        }

                    } else if (va == 8) { //sales
                        //jika bangunan sudah 100%
                        if (r[p].progres_bangunan == "100") {
                            hit = set_fill2("Pembangunan Selesai") // warna biru
                            if (r[p].id_mkdt == null)
                                hit = set_fill2("Ready Stock") // warna biru
                        }

                        //jika sudah akad
                        if (r[p].status_mkdt == "Akad")
                            hit = set_fill2("Akad") //warna ungu

                    } else if (va == 9) {
                        if (r[p].harga_akhir) {
                        tp_rumah = r[p].tipe_rumah
                        no_tp_rumah = r[p].no_tipe_rumah
                            hit = set_fill2(r[p].tipe_rumah || 'Def')

                            //ubah var hit ke object
                            hit = {
                                fill: hit,
                                tipe: r[p].tipe_rumah ? subsidi : 'Lain-lain'
                            }

                        }
                    } else if (va == 10) { //pajak
                        hit = getPajakStatus(r[p]);
                    }

                    // Override solid color pada Filter Divisi (Keuangan=3, MKDT=4, Legal=5, Produksi=7) untuk kavling backfill selesai
                    if ([3, 4, 5, 7].includes(Number(va)) && Number(r[p].is_selesai_backfill || 0) === 1) {
                        const bfAkad = String(r[p].backfill_jenis_akad || '').trim().toLowerCase();
                        const bfLabel = bfAkad === 'subsidi'
                            ? 'Akad Subsidi'
                            : (bfAkad === 'komersil' ? 'Akad Komersil' : ('Akad ' + subsidi));
                        hit = set_fill2(bfLabel);
                    }


                    // }



                    const isTargetMode = isTargetFilterActive();
                    const targetInfo = targetKavling[r[p].id_kavling] || null;
                    const targetPlan = isTargetMode
                        ? resolveTargetCanvasHit(r[p], rawHargaAkhir, targetInfo, hit)
                        : null;
                    if (targetPlan) {
                        hit = targetPlan.hit;
                    }
                    const preserveTargetDefault = Boolean(targetPlan && targetPlan.preserveDefaultVisual);
                    const fieldChecks = {
                        'sertifikat_is_balik_nama': (val) => val === 'Sudah',
                        'pbb_is_balik_nama':        (val) => val === 'Sudah',
                        'progres_bangunan':         (val) => parseInt(val) === 100,
                        'is_lunas':                 (val) => val == 1,
                    };
                    const isComplete = fields.every(field => {
                        const val = r[p][field];

                        if (fieldChecks[field]) {
                            return fieldChecks[field](val);
                        }

                        if (field.includes('tgl') || field.includes('tanggal')) {
                            return isValidDate(val);
                        }

                        return val !== null && val !== '';
                    });

                    // if (va != 11 && va != 5 && va != 10 && isComplete) {
                    //     hit = set_fill2("Selesai");
                    // }


                    //harga jual
                    let id_hargajual = rawHargaAkhir;
                    r[p].harga_akhir = (r[p].hargajual) ? num_format(r[p].hargajual) + " (Per " + format_date(r[p].tgl_harga) + ")" : '-';



                    if (typeof hit !== 'object') {
                        hit = {
                            fill: hit,
                            tipe: 'Status'
                        }
                    }

                    const visualRows = Array.isArray(r[p].visual_rows) ? r[p].visual_rows : [];
                    const visualFill = r[p].visual_fill && r[p].visual_fill.config_name ? r[p].visual_fill : null;
                    const useUnifiedFill = (!isTargetMode || preserveTargetDefault) && String(va) === '0' && visualFill !== null;

                    if (useUnifiedFill) {
                        hit = {
                            fill: visualFill.config_name,
                            tipe: visualFill.tipe || 'Status'
                        };
                    }

                    // Override warna jika filter kategori aktif
                    const filterOverride = isTargetMode ? null : getFilterColorOverride(r[p], subsidi);
                    if (filterOverride) {
                        set_fill2(filterOverride.fill); // memastikan config warna diset
                        hit = filterOverride;
                    }

                    const useCompositeShape = (!isTargetMode || preserveTargetDefault) && String(va) === '0'
                        && !filterOverride
                        && visualRows.length > 0
                        && typeof SiteplanCompositeShape !== 'undefined';
                    const hitColorConfig = hit.color_fill || hit.fill;

                    const paintRows = useUnifiedFill ? [{
                        key: hit.tipe ? hit.tipe.toLowerCase() : 'status',
                        label: hit.tipe || 'Status',
                        segments: [{
                            config_name: hit.fill,
                            color_config_name: hitColorConfig,
                            ratio: 1
                        }],
                        markers: []
                    }] : visualRows;

                    const legendRows = (useUnifiedFill && hit.tipe === 'Tipe') ? paintRows : visualRows;
                    const legendKeys = useCompositeShape
                        ? (useUnifiedFill
                            ? (hit.tipe === 'Tipe'
                                ? SiteplanShapeFilter.keysFromRows(paintRows)
                                : SiteplanShapeFilter.keysFromRows(visualRows).concat(SiteplanShapeFilter.keysFromRows(paintRows)))
                            : SiteplanShapeFilter.keysFromRows(visualRows))
                        : [SiteplanShapeFilter.key(hit.tipe, hit.fill)];

                    const tooltipRows = (useUnifiedFill && hit.tipe === 'Tipe') ? paintRows : visualRows;

                    const legendCountKeys = collectLegendCountKeys(useCompositeShape, legendRows, hit);

                    if (useCompositeShape) {
                        registerCompositeLegend(legendRows);
                    } else {
                        //set untuk filter warna
                        filterwarna[hit.tipe] = {
                            ...filterwarna[hit.tipe],
                            [hit.fill]: createLegendEntry(hit.tipe, hit.fill, {
                                config_name: hit.fill,
                                color_config_name: hitColorConfig
                            }, 'fill')
                        }

                        hitung_kavling(hit)
                    }
                    
                    const dataObj = {
                        id_kavling: r[p].id_kavling,
                        nama_jalan: r[p].nama_jalan,
                        no_kavling: r[p].no_kavling,
                        id_produksi: r[p].id_produksi,
                        id_legal: r[p].id_legal,
                        id_keuangan: r[p].id_keuangan,
                        id_sales: r[p].id_sales,
                        id_planning: r[p].id_planning,
                        id_mkdt: r[p].id_mkdt,
                        id_umum: r[p].id_umum,
                        id_direksi: r[p].id_direksi,
                        tipe: 'kavling',
                        status_tanah: r[p].status_tanah,
                        rotation: r[p].rotation,
                        luas_tanah: r[p].luas_tanah,
                        is_batal: r[p].is_batal,
                        akad: r[p].akad,
                        akad_tgl: r[p].akad_tgl,
                        akad_indent: r[p].akad_indent,
                        akad_indent_tgl: r[p].akad_indent_tgl,
                        booking_tgl: r[p].booking_tgl || null,
                        perintah_bangun_tgl: r[p].perintah_bangun_tgl || null,
                        tanggal_pembangunan: r[p].tanggal_pembangunan || null,
                        tanggal_selesai_pembangunan: r[p].tanggal_selesai_pembangunan || null,
                        nama_konsumen: r[p].nama_konsumen || null,
                        is_selesai_backfill: Number(r[p].is_selesai_backfill || 0),
                        backfill_jenis_akad: r[p].backfill_jenis_akad || null,
                        backfill_tahun: r[p].backfill_tahun || null,
                        backfill_catatan: r[p].backfill_catatan || null,
                    };
                    const data2Obj = {
                        id_hargajual: id_hargajual,
                        status_mkdt: r[p].status_mkdt,
                        id_tipe: r[p].id_tipe,
                        tipe_manual: r[p].tipe_manual || null,
                        tipe_rumah: tp_rumah,
                        no_tipe_rumah: no_tp_rumah,
                        id_gambar_kerja: r[p].id_gambar_kerja,
                        harga_akhir: r[p].harga_akhir,
                        harga_akhir_tgl: r[p].harga_akhir_tgl,
                        harga_akhir_oleh: r[p].harga_akhir_oleh_username,
                        target: targetInfo,
                    };

                    const pointsArr = JSON.parse("[" + r[p].points + "]");
                    if (!r[p].id_tipe || Number(r[p].id_tipe) <= 0) {
                        siteplanUntypedItems.push({
                            id_kavling: r[p].id_kavling,
                            id_tipe: r[p].id_tipe || null,
                            points: pointsArr,
                            hasActiveTiket: Boolean(r[p].active_tiket_id),
                            tipe_manual: r[p].tipe_manual || null
                        });
                    }
                    if (isTargetMode && targetPlan && targetPlan.isTargetKavling) {
                        siteplanTargetItems.push({
                            id_kavling: r[p].id_kavling,
                            points: pointsArr
                        });
                    }

                    if (useCompositeShape) {
                        kav = SiteplanCompositeShape.createKonvaShape(Konva, {
                            id: 'kav' + r[p].id_kavling,
                            kategori: hit.fill,
                            data: dataObj,
                            data2: data2Obj,
                            points: pointsArr,
                            facadeRotation: r[p].rotation,
                            visualRows: paintRows,
                            tooltipRows: tooltipRows,
                            legendKeys: legendKeys,
                            legendCountKeys: legendCountKeys,
                            strokeWidthResolver: get_kategori_stroke_width,
                            stroke: undefined,
                            strokeWidth: 0,
                            opacity: 1,
                            globalCompositeOperation: 'source-over'
                        }, get_kategori_color);
                    } else {
                        // Rendering standar
                        kav = new Konva.Line({
                            points: pointsArr,
                            fill: get_kategori_color(hitColorConfig),
                            stroke: undefined,
                            strokeWidth: 0,
                            lineJoin: 'round',
                            lineCap: 'round',
                            strokeScaleEnabled: true,
                            dash: dashed,
                            opacity: 1,
                            closed: true,
                            globalCompositeOperation: 'multiply',
                            kategori: hit.fill,
                            data: dataObj,
                            data2: data2Obj,
                            visualRows: visualRows,
                            legendKeys: legendKeys,
                            legendCountKeys: legendCountKeys,
                            id: 'kav' + r[p].id_kavling,
                            name: 'siteplan-kavling siteplan-data-shape'
                        });
                    }
                    
                    siteplan.add(kav);
                }
                updateSiteplanRenderStats();
                const problemKavlings = [];
                for (let p = 0; p < r.length; p++) {
                    if (r[p] && r[p].active_tiket_id) {
                        r[p].refType = 'kavling';
                        problemKavlings.push(r[p]);
                    }
                }
                siteplanProblemItems.kavling = problemKavlings;
                syncSiteplanTargetOverlay();
                syncSiteplanTargetKerjaOverlay();
                syncSiteplanUntypedOverlay();
                syncSiteplanTiketOverlay();
                if (window.isTargetSetModeActive() && typeof window.renderTargetStagedCanvasHighlights === 'function') {
                    window.renderTargetStagedCanvasHighlights();
                }
                if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()
                    && typeof window.renderRequestKavlingCanvasHighlights === 'function') {
                    window.renderRequestKavlingCanvasHighlights();
                }
                if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()
                    && typeof window.renderTargetKerjaCanvasHighlights === 'function') {
                    window.renderTargetKerjaCanvasHighlights();
                }
                if (typeof SiteplanDateFilter !== 'undefined' && SiteplanDateFilter.isActive()) {
                    recalculateSiteplanLegendCounts();
                    applyShapeVisibilityFilter();
                } else {
                    set_keterangan_warna();
                    updateSiteplanFilteredCountSummary();
                }
                cek_tanggal_pembangunan(refresh)
                handlePendingSiteplanUrgentAction()
                handlePendingSiteplanTiketAction()
                if (typeof handlePendingNotificationDeepLink === 'function') handlePendingNotificationDeepLink();
                if (typeof handlePendingTargetKerjaDeepLink === 'function') handlePendingTargetKerjaDeepLink();
                scheduleSiteplanUrgentPanelLoad();
            },
            error: function(xhr, st, err) {
                if (st === 'abort' || loadSequence !== siteplanLoadSequence) {
                    return;
                }

                $("#loading").addClass("hidden")
                return swal("error", err);
            },
            complete: function() {
                if (loadSequence === siteplanLoadSequence) {
                    siteplanKavlingRequest = null;
                }
            }
        });

        siteplanOthersRequest = $.ajax({
            url: base_url + 'siteplan/get_others',
            type: 'post',
            data: Object.assign({
                [csrfName]: csrfHash,
                id_proyek: dt_proyek.id_proyek,
                id_cluster: filter.id_cluster,
                id_role: va
            }, getServerFilterData()),
            dataType: 'json',
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(result) {
                if (loadSequence !== siteplanLoadSequence) {
                    return;
                }

                stroke = ""
                fill = ""
                strokeWidth = ""
                dashed = ""

                var r = result.data
                let activeKategori = $('#pilih-divisi').val() || [];

                for (var p = 0; p < r.length; p++) {
                    if (r[p].tipe == "jalan")
                        set_fill("#e2e8f0", "#000", "0", null) // warna abu sangat muda multiply
                    else if (r[p].tipe == "fasos")
                        set_fill("#9000ff", "#000", "0", null) // warna ungu
                    else if (r[p].tipe == "rth")
                        set_fill("#0f0", "#000", "0", null) // warna merah
                    else if (r[p].tipe == "ruko")
                        set_fill("#2057a3", "#000", "0", null) // warna biru utama SIGAPP

                    let otherLegendKeys = [];
                    let otherLegendCountKeys = [];
                    if (activeKategori.includes('Masalah')) {
                        const prio = r[p].prioritas_masalah ? r[p].prioritas_masalah.toLowerCase() : 'normal';
                        let hitFill = 'Masalah Normal';
                        if (prio === 'urgent') hitFill = 'Masalah Urgent';
                        else if (prio === 'medium') hitFill = 'Masalah Medium';
                        else if (prio === 'low') hitFill = 'Masalah Low';

                        set_fill2(hitFill);
                        filterwarna['Filter'] = filterwarna['Filter'] || {};
                        filterwarna['Filter'][hitFill] = createLegendEntry('Filter', hitFill, {
                            config_name: hitFill
                        }, 'fill');
                        hitung_kavling({fill: hitFill, tipe: 'Filter'});
                        otherLegendKeys = [SiteplanShapeFilter.key('Filter', hitFill)];
                        otherLegendCountKeys = ['Filter:' + hitFill];
                    }

                    kav = new Konva.Line({
                        points: JSON.parse("[" + r[p].points + "]"),
                        fill: fill,
                        dash: dashed,
                        opacity: 1,
                        closed: true,
                        globalCompositeOperation: 'multiply',
                        data: {
                            id: r[p].id,
                            tipe: r[p].tipe,
                            nama_jalan: r[p].nama_jalan,
                            arah_points: r[p].arah_points || '',
                            progres: r[p].progres || 0,
                            nama: r[p].nama || '',
                            segments: Array.isArray(r[p].segments) ? r[p].segments : [],
                        },
                        data2: {},
                        legendKeys: otherLegendKeys,
                        legendCountKeys: otherLegendCountKeys,
                        id: 'others' + r[p].id,
                        name: 'siteplan-other siteplan-data-shape'
                    });
                    siteplan.add(kav);

                    if (r[p].tipe === 'jalan') {
                        siteplanJalanItems.push({
                            id: r[p].id,
                            nama_jalan: r[p].nama_jalan || '',
                            points: r[p].points || '',
                            arah_points: r[p].arah_points || '',
                            progres: r[p].progres || 0,
                            segments: Array.isArray(r[p].segments) ? r[p].segments : []
                        });
                    }
                }

                syncSiteplanJalanOverlay();
                updateSiteplanRenderStats();

                const problemOthers = [];
                for (let p = 0; p < r.length; p++) {
                    if (r[p] && r[p].active_tiket_id) {
                        r[p].refType = 'others';
                        problemOthers.push(r[p]);
                    }
                }
                siteplanProblemItems.others = problemOthers;
                syncSiteplanTiketOverlay();
                if (window.isTargetSetModeActive() && typeof window.renderTargetStagedCanvasHighlights === 'function') {
                    window.renderTargetStagedCanvasHighlights();
                }
                if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()
                    && typeof window.renderRequestKavlingCanvasHighlights === 'function') {
                    window.renderRequestKavlingCanvasHighlights();
                }
                
                if (activeKategori.includes('Masalah')) {
                    if (typeof SiteplanDateFilter !== 'undefined' && SiteplanDateFilter.isActive()) {
                        recalculateSiteplanLegendCounts();
                        applyShapeVisibilityFilter();
                    } else {
                        set_keterangan_warna();
                    }
                }
                handlePendingSiteplanTiketAction();
            },
            error: function(xhr, st) {
                if (st === 'abort' || loadSequence !== siteplanLoadSequence) {
                    return;
                }

                Swal.fire({

                    icon: 'error',
                    title: "Terjadi kesalahan",
                    showConfirmButton: false,
                    //timer: 1500
                })
                return;
            },
            complete: function() {
                if (loadSequence === siteplanLoadSequence) {
                    siteplanOthersRequest = null;
                }
            }
        });
        group.hide();
    }

    //zoom
    var scaleBy = 1.1;
    stage.on('wheel', (e) => {
        // stop default scrolling
        menuNode.style.display = 'none';
        e.evt.preventDefault();

        var oldScale = stage.scaleX();
        var pointer = stage.getPointerPosition();
        if (!pointer) return;

        var mousePointTo = {
            x: (pointer.x - stage.x()) / oldScale,
            y: (pointer.y - stage.y()) / oldScale,
        };

        var newScale = e.evt.ctrlKey
            ? oldScale * Math.pow(0.99, e.evt.deltaY)
            : (e.evt.deltaY > 0 ? oldScale / scaleBy : oldScale * scaleBy);

        stage.scale({
            x: newScale,
            y: newScale
        });

        group.scale({
            x: 1 / newScale,
            y: 1 / newScale
        });
        stage.position({
            x: pointer.x - mousePointTo.x * newScale,
            y: pointer.y - mousePointTo.y * newScale,
        });
    });

    //clear selction
    var idss, idsb, idst, idstb, ajal, seljal;

    function hapus_seleksi() {
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }
        line_ms.points([0, 0])

        bml_old = 0;
        dtt_first = [];

        idss = stage.find('#sel')[0]; //find selection line
        idst = stage.find('#tsel')[0]; //find selection text


        // ajal = stage.find('#ajal')[0];
        // if(ajal) ajal.destroy();

        //remove point select jalan
        seljal = stage.find('#seljal');
        for (let p = 0; p <= seljal.length; p++) {
            if (seljal[p])
                seljal[p].destroy();
        }
        dtt = [];



        if (idss)
            idss.destroy(); //destroy shape
        if (idst)
            idst.destroy(); //destroy shape

        hapus_seleksi_batch() //destroy multiple selection
    }
    //destroy multiple selection
    function hapus_seleksi_batch() {
        stage.find('#siteplan-selection').forEach(function(selectionHighlight) {
            selectionHighlight.destroy();
        });

        idsb = stage.find('#sel'); //find selection line
        idstb = stage.find('#tsel'); //find selection text

        for (let p = 0; p <= idsb.length; p++) {
            if (idsb[p])
                idsb[p].destroy();

            if (idstb[p])
                idstb[p].destroy();
        }

        batchMask = [];
        batchdtt = [];
        editdtt = [];
        siteplan.draw();
    }

    var editdtt = [];

    function getSiteplanKavlingNode(target) {
        if (!target || typeof target.hasName !== 'function') return null;
        if (target.hasName('siteplan-kavling')) return target;
        if (target.hasName('subShape') && target.parent && target.parent.hasName('siteplan-kavling')) {
            return target.parent;
        }

        return null;
    }

    function isSelectedKavling(node) {
        const nodeId = node && typeof node.id === 'function' ? node.id() : '';
        return editdtt.some(function(selected) {
            return selected && selected.id === nodeId;
        });
    }

    function getSiteplanKavlingPoints(node) {
        if (node && typeof node.points === 'function') return node.points();
        return node && typeof node.getAttr === 'function' ? (node.getAttr('points') || []) : [];
    }

    function hideKavlingHover() {
        if (!hoverHighlight.isVisible()) return;
        hoverHighlight.hide();
        masked.batchDraw();
    }

    //event klik kavling (dblclick dihapus agar ditangani stage)

    //hide tooltip on tap at siteplan
    siteplan.on('tap', function() {
        group.hide();
    })

    //panggil tooltip saat di tap di ponsel
    siteplan.on('tap', function(e) {
        var k = e.target;
        if (k && typeof k.hasName === 'function' && k.hasName('subShape') && k.parent) {
            k = k.parent;
        }
        var data = k ? k.attrs : null;

        //text tooltip terlebih dahulu agar dimensi tooltip aktual diketahui sebelum clamping posisi
        if (setSiteplanTooltip(data)) {
            positionSiteplanTooltip();
            group.moveToTop();
            group.show(); //show tooltip
        }
    })

    siteplan.on('click tap', function(e) {
        if (typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive()) return;
        if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()) return;
        if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()) return;
        if (typeof isFacadeArrowActive !== 'undefined' && isFacadeArrowActive) return;

        var k = e.target; //get shape
        // Jika shape adalah bagian dari Konva.Group (multi-color mode), gunakan group-nya
        if (k.hasName('subShape') && k.parent) {
            k = k.parent;
        }

        var sh = k.attrs, //get attribut shape
            role = $('#pilih-divisi option:selected').val(),
            id_kavling = ''

        if (!sh.id) return false;
        const rawShapeId = String(sh.id);
        const isOthersShape = rawShapeId.startsWith('others');
        id_kavling = isOthersShape
            ? String((sh.data && sh.data.id) ? sh.data.id : rawShapeId.replace(/^others/, ''))
            : (rawShapeId.startsWith('kav') ? rawShapeId.replace(/^kav/, '') : rawShapeId.substr(3));

        if (typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive()) {
            return;
        }
        if (typeof window.isTargetSetModeActive === 'function' && window.isTargetSetModeActive()) {
            if (typeof window.handleTargetCanvasClick === 'function') {
                window.handleTargetCanvasClick(sh, id_kavling);
            }
            return;
        }
        if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()) {
            if (typeof window.handleRequestKavlingCanvasClick === 'function') {
                window.handleRequestKavlingCanvasClick(sh, id_kavling);
            }
            return;
        }
        if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()) {
            if (typeof window.handleTargetKerjaCanvasClick === 'function') {
                window.handleTargetKerjaCanvasClick(sh, id_kavling);
            }
            return;
        }
        if (typeof window.isTiketMasalahCanvasPickActive === 'function' && window.isTiketMasalahCanvasPickActive()) {
            if (typeof window.handleTiketMasalahCanvasClick === 'function') {
                window.handleTiketMasalahCanvasClick(sh, id_kavling);
            }
            return;
        }

        if (!isManualSelectionActive()) {
            const evt = e && e.evt ? e.evt : {};
            const isPrimaryPointer = e.type === 'tap' || typeof evt.button !== 'number' || evt.button === 0;
            const hasModifierKey = Boolean(evt.ctrlKey || evt.metaKey || evt.shiftKey);
            addMode = Boolean(evt.ctrlKey);

            //jika hak akses = planning dan pilihan data yang ditampilkan = planning
            //admin, pro
            if ([1, 3, 4, 6, 7, 11].includes(roleid)) {
                if (addMode) {
                    if (sh.data.tipe != "kavling") {
                        return swal('error', 'Terjadi kesalahan', 'Multiple Selection hanya untuk data kavling ')
                    }

                    editdtt.push(sh)
                    drawBorderEdit(sh)
                } else {
                    hapus_seleksi();
                    editdtt.push(sh)
                    drawBorderEdit(sh)
                }
            } else {
                hapus_seleksi();
                editdtt.push(sh)
                drawBorderEdit(sh)
            }

            hideKavlingHover();

            const isKavlingShape = rawShapeId.startsWith('kav') && sh.data && sh.data.tipe === 'kavling';
            const isJalanShape = isOthersShape && sh.data && sh.data.tipe === 'jalan';
            if (editdtt.length === 1 && !hasModifierKey && isPrimaryPointer && isKavlingShape) {
                if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.openForShape === 'function') {
                    const opened = window.SiteplanQuickDetail.openForShape(k, sh, id_kavling);
                    if (opened && e.type === 'tap') {
                        group.hide();
                        masked.batchDraw();
                    }
                }
            } else if (editdtt.length === 1 && !hasModifierKey && isPrimaryPointer && isJalanShape) {
                const idOthers = Number((sh.data && sh.data.id) ? sh.data.id : rawShapeId.replace(/^others/, '')) || 0;
                if (idOthers > 0 && window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.openForOthers === 'function') {
                    const opened = window.SiteplanQuickDetail.openForOthers(sh, idOthers);
                    if (opened && e.type === 'tap') {
                        group.hide();
                        masked.batchDraw();
                    }
                } else if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
                    window.SiteplanQuickDetail.close();
                }
            } else if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
                window.SiteplanQuickDetail.close();
            }
        }
    })

    function refresh_manual_selection_points() {
        dtt = [];
        var sj = stage.find("#seljal");

        for (let u = 0; u < sj.length; u++) {
            dtt.push(Math.trunc(sj[u].attrs.x), Math.trunc(sj[u].attrs.y))
        }

        line_ms.points(dtt)
        masked.batchDraw()
        return dtt;
    }

    function undo_manual_selection() {
        var sj = stage.find("#seljal");

        if (!sj.length) {
            return swal('error', 'Terjadi kesalahan', 'Belum ada titik seleksi manual')
        }

        sj[sj.length - 1].destroy();
        refresh_manual_selection_points();
    }

    $(document).on('keydown', function(e) {
        var tagName = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';

        if (!isManualSelectionActive() || ['input', 'textarea', 'select'].includes(tagName)) {
            return;
        }

        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            e.preventDefault();
            undo_manual_selection();
        }
    });

    stage.on('click tap', function(e) {
        if (typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive()) return;
        if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()) return;
        if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()) return;
        if (typeof isFacadeArrowActive !== 'undefined' && isFacadeArrowActive) return;
        if (isManualSelectionActive()) {
            var pos = this.getRelativePointerPosition();

            var dot = new Konva.Circle({
                x: pos.x,
                y: pos.y,
                fill: 'red',
                radius: 5,
                id: "seljal",
                draggable: true
            })
            manual_selection.add(dot);
            refresh_manual_selection_points();
            return;
        }
        if (e.target === stage && window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }
    })
    stage.on('dragstart', function() {
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }
    });
    masked.add(line_ms)
    masked.add(manual_selection)

    manual_selection.on('dragend', function(e) {
        refresh_manual_selection_points();
    })

    //even mouse move data kavling
    var data, mousePos, persentase;
    siteplan.on('mousemove', function(e) {
        if ((typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive())
            || (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive())) {
            group.hide();
            return;
        }
        var k = e.target;
        if (k.hasName('subShape') && k.parent) k = k.parent;
        data = k.attrs;
        // console.log(data);

        //text tooltip terlebih dahulu agar dimensi tooltip aktual diketahui sebelum clamping posisi
        if (setSiteplanTooltip(data)) {
            positionSiteplanTooltip();
            group.moveToTop();
            group.show(); //show tooltip

        } else {
            group.hide();
        }

    })
    //highlight kavling tanpa menggambar ulang seluruh layer siteplan
    siteplan.on('mouseover', function(e) {
        var node = getSiteplanKavlingNode(e.target);
        if ((typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive())
            || (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive())
            || !node || isManualSelectionActive() || isSelectedKavling(node)) {
            hideKavlingHover();
            return;
        }

        hoverHighlight.setHighlightPoints(getSiteplanKavlingPoints(node));
        hoverHighlight.show();
        hoverHighlight.moveToTop();
        stage.container().style.cursor = 'pointer';
        masked.batchDraw();
    })

    //hide tooltip
    siteplan.on('mouseout', function(e) {
        if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()) {
            hideKavlingHover();
            return;
        }
        if (getSiteplanKavlingNode(e.target)) {
            hideKavlingHover();
            stage.container().style.cursor = 'default';
        }
        group.hide();
    })

    function getDistance(p1, p2) {
        return Math.sqrt(Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2));
    }

    function getCenter(p1, p2) {
        return {
            x: (p1.x + p2.x) / 2,
            y: (p1.y + p2.y) / 2,
        };
    }

    var lastCenter = null;
    var lastDist = 0;
    var dragStopped = false;
    stage.on('touchmove', function(e) {
        e.evt.preventDefault();
        var touch1 = e.evt.touches[0];
        var touch2 = e.evt.touches[1];

        // restore single-finger drag when second finger is lifted
        if (touch1 && !touch2 && !stage.isDragging() && dragStopped) {
            stage.startDrag();
            dragStopped = false;
        }

        if (touch1 && touch2) {
            // Konva registers a "ready" drag on touchstart before dragDistance (3px) is crossed;
            // stage.isDragging() is still false then, so always stopDrag() to clear _dragElements
            stage.stopDrag();
            dragStopped = true;

            var rect = stage.container().getBoundingClientRect();
            var p1 = { x: touch1.clientX - rect.left, y: touch1.clientY - rect.top };
            var p2 = { x: touch2.clientX - rect.left, y: touch2.clientY - rect.top };

            var newCenter = getCenter(p1, p2);
            var dist = getDistance(p1, p2);

            if (!lastCenter || !lastDist) {
                lastCenter = newCenter;
                lastDist = dist;
                return;
            }

            // local coordinates of previous pinch center point
            var pointTo = {
                x: (lastCenter.x - stage.x()) / stage.scaleX(),
                y: (lastCenter.y - stage.y()) / stage.scaleX(),
            };

            var scale = stage.scaleX() * (dist / lastDist);

            stage.scale({ x: scale, y: scale });
            group.scale({ x: 1 / scale, y: 1 / scale });

            stage.position({
                x: newCenter.x - pointTo.x * scale,
                y: newCenter.y - pointTo.y * scale,
            });

            lastDist = dist;
            lastCenter = newCenter;
        }
    });

    stage.on('touchend touchcancel', function(e) {
        lastDist = 0;
        lastCenter = null;
        if (!e.evt.touches || e.evt.touches.length === 0) {
            dragStopped = false;
        }
    });

    $("#fm-mkdt .num").change(function() {
        // total()
    })
    //tidak dipakai
    function total(id_form = "") {
        var harga_jual = removeComma(($(id_form + " #harga_jual").val() == '') ? 0 : $(id_form + " #harga_jual").val()),
            harga_diskon = removeComma(($(id_form + " #harga_diskon").val() == '') ? 0 : $(id_form + " #harga_diskon").val()),
            harga_penambahan = removeComma(($(id_form + " #harga_penambahan").val() == '') ? 0 : $(id_form + " #harga_penambahan").val()),
            harga_administrasi = removeComma(($(id_form + " #harga_administrasi").val() == '') ? 0 : $(id_form + " #harga_administrasi").val()),
            harga_ppn = removeComma(($(id_form + " #harga_ppn").val() == '') ? 0 : $(id_form + " #harga_ppn").val()),
            harga_bphtb = removeComma(($(id_form + " #harga_bphtb").val() == '') ? 0 : $(id_form + " #harga_bphtb").val()),
            harga_biaya_proses = removeComma(($(id_form + " #harga_biaya_proses").val() == '') ? 0 : $(id_form + " #harga_biaya_proses").val()),
            harga_kpr = removeComma(($(id_form + " #harga_kpr").val() == '') ? 0 : $(id_form + " #harga_kpr").val()),
            total_biaya = 0;

        total_biaya = (harga_jual - harga_kpr) - harga_diskon + harga_penambahan + harga_ppn + harga_bphtb + harga_biaya_proses;

        $(id_form + " #total_biaya").val(total_biaya).keyup();

        // console.log(total_biaya)

        $("#total_biaya2").val(total_biaya).keyup();

    }

    $("#pilih-divisi").select2()
    function fetch_kategori_options() {
        if (!dt_proyek || !dt_proyek.id_proyek) return;
        $.ajax({
            url: base_url + 'siteplan/getKategoriOptions',
            type: 'POST',
            data: {
                [csrfName]: csrfHash,
                id_proyek: dt_proyek.id_proyek
            },
            dataType: 'json',
            success: function(res) {
                if (res.token) csrfHash = res.token;
                if (res.success && res.data) {
                    let html = '';
                    let currentCat = '';
                    res.data.forEach(opt => {
                        if (opt.cat !== currentCat) {
                            if (currentCat !== '') {
                                html += `</optgroup>`;
                            }
                            currentCat = opt.cat;
                            html += `<optgroup label="${currentCat}">`;
                        }
                        let countText = opt.count !== undefined ? ` (${opt.count})` : '';
                        let hasPeriode = opt.has_periode ? 'true' : 'false';
                        html += `<option value="${opt.key}" data-has-periode="${hasPeriode}" data-is-kategori="true">${opt.label}${countText}</option>`;
                    });
                    if (currentCat !== '') {
                        html += `</optgroup>`;
                    }
                    
                    $('#pilih-divisi').append(html);
                    const pendingTiketAction = getPendingSiteplanTiketAction();
                    if (pendingTiketAction && $('#pilih-divisi option[value="Masalah"]').length) {
                        $('#pilih-divisi').val('Masalah');
                    }
                    $('#pilih-divisi').trigger('change.select2');
                    checkMasalahOptions();
                    checkPeriodeOptions();

                    // Jika siteplan telanjur memuat sebelum opsi dinamis selesai,
                    // muat ulang agar deep-link tiket memakai filter Masalah.
                    if (pendingTiketAction && siteplanInitialDataRequested && siteplanCanvasInitialized) {
                        load_kavling();
                    }
                    
                    $('#pilih-divisi').on('change', function() {
                        checkMasalahOptions();
                        checkPeriodeOptions();
                    });
                }
            }
        });
    }

    function checkPeriodeOptions() {
        let showPeriode = false;
        let selectedOption = $('#pilih-divisi option:selected');
        if (selectedOption.data('has-periode') === true || selectedOption.data('has-periode') === 'true') {
            showPeriode = true;
        }
        if (showPeriode) {
            $('#filter-periode-container').stop(true, true).slideDown(300);
        } else {
            $('#filter-periode-container').stop(true, true).slideUp(300);
        }
    }

    function checkMasalahOptions() {
        let hasMasalah = false;
        let selectedValue = $('#pilih-divisi').val();
        if (selectedValue === 'Masalah') {
            hasMasalah = true;
        }
        if (hasMasalah) {
            $('.filter-masalah-options').stop(true, true).slideDown(300);
        } else {
            $('.filter-masalah-options').stop(true, true).slideUp(300);
        }
    }

    window.apply_server_filter = function() {
        const rawClusterVal = $('#filter-id_cluster').val();
        const rawClusterArray = Array.isArray(rawClusterVal) ? rawClusterVal : (rawClusterVal == null || rawClusterVal === '' ? [] : [rawClusterVal]);
        filter.id_cluster = selectedClusterIds();
        filter.id_jalan = $("#filter-id_jalan").val();
        const saveSelection = rawClusterArray.includes('all') ? ['all'] : filter.id_cluster;
        SiteplanFilterState.save(getSiteplanStorage(), siteplanCurrentUserId, dt_proyek.id_proyek, saveSelection);
        load_kavling();
        renderActiveFilterTags();
    }

    window.reset_server_filter = function() {
        const rawClusterVal = $('#filter-id_cluster').val();
        const preservedClusters = selectedClusterIds();
        $('#form-filter-kategori')[0].reset();
        applyTargetGapBridgeUI(getSavedTargetGapBridge(), false);
        $('#filter-id_cluster').val(rawClusterVal).trigger('change.select2');
        $('#filter-id_jalan').val(null).trigger('change.select2');
        $('#pilih-divisi').val('0').trigger('change.select2');
        $('#filter-id_jalan').prop('disabled', preservedClusters.length === 0);
        filter.id_cluster = preservedClusters;
        filter.id_jalan = '';
        $('#toggle-tampilkan-target').prop('checked', false);
        $('#filter-target-other-mode').val('default');
        $('#filter-target-kavling-mode').val('default');
        $('#filter-target-tahun-container').stop(true, true).slideUp(200);
        $('#filter-tanggal-mulai').val('');
        $('#filter-tanggal-selesai').val('');
        if (typeof SiteplanDateFilter !== 'undefined') {
            SiteplanDateFilter.clear();
            const dateTypes = SiteplanDateFilter.getTypes();
            if (dateTypes.length > 0) {
                $('#filter-tanggal-jenis').val(dateTypes[0].key);
            }
        }
        syncSiteplanDateFilterClearButton();
        syncTargetMenuVisibility();
        checkMasalahOptions();
        checkPeriodeOptions();
        siteplanUntypedItems = [];
        clearSiteplanUntypedOverlay();
        load_kavling();
        renderActiveFilterTags();
    }

    $(document).ready(function() {
        applyTargetGapBridgeUI(getSavedTargetGapBridge(), false);
        initSiteplanDateFilterUI();
        fetch_kategori_options();
    });

    function getServerFilterData() {
        let data = {
            kategori: [],
            periode_mulai: $('#filter-periode-mulai').val() || '',
            periode_selesai: $('#filter-periode-selesai').val() || '',
            status_masalah: $('#filter-status-masalah').val() || '',
            periode_masalah_jenis: $('#filter-periode-masalah-jenis').val() || '',
            tahun_target: isTargetFilterActive() ? selectedTargetYear() : ''
        };
        let selectedOption = $('#pilih-divisi option:selected');
        if (selectedOption.data('is-kategori')) {
            data.kategori.push(selectedOption.val());
        }
        return data;
    }

    function getSiteplanStorage() {
        try {
            return window.localStorage;
        } catch (error) {
            return null;
        }
    }

    function escapeSiteplanHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function renderActiveFilterTags() {
        let html = '';
        const rawClusterVal = $('#filter-id_cluster').val();
        const rawClusterArray = Array.isArray(rawClusterVal) ? rawClusterVal : (rawClusterVal == null || rawClusterVal === '' ? [] : [rawClusterVal]);
        if (rawClusterArray.includes('all')) {
            html += `<span class="badge badge-light-primary mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('cluster', 'all')">Cluster: Semua Cluster &times;</span>`;
        } else {
            const selectedClusters = new Set(selectedClusterIds());
            $('#filter-id_cluster option:selected').each(function() {
                const clusterId = String($(this).val());
                if (!selectedClusters.has(clusterId)) return;

                const clusterText = escapeSiteplanHtml($(this).text());
                html += `<span class="badge badge-light-primary mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('cluster', '${clusterId}')">Cluster: ${clusterText} &times;</span>`;
            });
        }
        
        if (filter.id_jalan) {
            const jalanText = escapeSiteplanHtml($("#filter-id_jalan option:selected").text());
            html += `<span class="badge badge-light-primary mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('jalan')">Blok: ${jalanText} &times;</span>`;
        }
        
        let selectedOption = $('#pilih-divisi option:selected');
        if (selectedOption.data('is-kategori')) {
            const text = selectedOption.text().replace(/\s\(\d+\)$/, '');
            html += `<span class="badge badge-light-info mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('kategori')">${text} &times;</span>`;
        }

        if ($('#filter-periode-mulai').val() || $('#filter-periode-selesai').val()) {
            const start = $('#filter-periode-mulai').val() || '...';
            const end = $('#filter-periode-selesai').val() || '...';
            html += `<span class="badge badge-light-warning mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('periode')">${start} - ${end} &times;</span>`;
        }

        if (isTargetFilterActive()) {
            const targetYear = selectedTargetYear();
            const otherMode = selectedTargetOtherMode();
            const targetMode = selectedTargetKavlingMode();
            const otherModeLabels = {
                split_4: 'Selain: Akad/Booking (4)',
                merge_2: 'Selain: Akad/Booking (2)',
                single_1: 'Selain: Konsumen (1)'
            };
            const targetModeLabels = {
                single_color: 'Target Penjualan: 1 Warna',
                by_tipe: 'Target Penjualan: Per Tipe'
            };
            const modeNotes = [];
            if (otherModeLabels[otherMode]) {
                modeNotes.push(otherModeLabels[otherMode]);
            }
            if (targetModeLabels[targetMode]) {
                modeNotes.push(targetModeLabels[targetMode]);
            }
            const baseLabel = targetYear ? ('Target Penjualan: ' + escapeSiteplanHtml(targetYear)) : 'Target Penjualan: Aktif';
            const targetLabel = modeNotes.length > 0 ? (baseLabel + ' (' + modeNotes.join(', ') + ')') : baseLabel;
            html += `<span class="badge badge-light-primary siteplan-target-active-badge mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('target')">${targetLabel} &times;</span>`;
        }

        if (typeof SiteplanDateFilter !== 'undefined' && SiteplanDateFilter.isActive()) {
            const dateState = SiteplanDateFilter.getActive();
            const dateRangeText = dateState.startYm && dateState.endYm
                ? (dateState.startYm === dateState.endYm ? dateState.startYm : (dateState.startYm + ' s/d ' + dateState.endYm))
                : (dateState.startYm ? ('>= ' + dateState.startYm) : ('<= ' + dateState.endYm));
            const dateLabel = escapeSiteplanHtml(dateState.label + ': ' + dateRangeText);
            html += `<span class="badge badge-light-primary siteplan-date-filter-active-badge mr-50 mb-50" style="cursor:pointer;" onclick="removeFilterTag('date_month')">${dateLabel} &times;</span>`;
        }

        $('#active-filter-tags').html(html);
    }

    window.removeFilterTag = function(type, val = null) {
        if (type === 'date_month') {
            $('#filter-tanggal-mulai').val('');
            $('#filter-tanggal-selesai').val('');
            if (typeof SiteplanDateFilter !== 'undefined') {
                SiteplanDateFilter.clear();
            }
            syncSiteplanDateFilterClearButton();
            recalculateSiteplanLegendCounts();
            applyShapeVisibilityFilter();
            renderActiveFilterTags();
            return;
        }
        if (type === 'cluster') {
            if (val === 'all') {
                $('#filter-id_cluster').val([]).trigger('change.select2');
                filter.id_cluster = [];
                $('#filter-id_jalan').val(null).trigger('change.select2');
                filter.id_jalan = '';
                $('#filter-id_jalan').prop('disabled', true);
            } else {
                const remaining = selectedClusterIds().filter(function(id) {
                    return id !== String(val);
                });
                $('#filter-id_cluster').val(remaining).trigger('change.select2');
                filter.id_cluster = remaining;
                $('#filter-id_jalan').val(null).trigger('change.select2');
                filter.id_jalan = '';
                $('#filter-id_jalan').prop('disabled', remaining.length === 0);
            }
        } else if (type === 'jalan') {
            $('#filter-id_jalan').val(null).trigger('change');
            filter.id_jalan = '';
        } else if (type === 'kategori') {
            $('#pilih-divisi').val('0').trigger('change.select2');
        } else if (type === 'periode') {
            $('#filter-periode-mulai').val('');
            $('#filter-periode-selesai').val('');
        } else if (type === 'target') {
            $('#toggle-tampilkan-target').prop('checked', false);
            $('#filter-target-other-mode').val('default');
            $('#filter-target-kavling-mode').val('default');
            $('#filter-target-tahun-container').stop(true, true).slideUp(200);
            syncTargetMenuVisibility();
        }
        checkMasalahOptions();
        checkPeriodeOptions();
        
        // Auto-apply immediately (user feedback)
        window.apply_server_filter();
    }
    // stage.add(siteplan, masked, datal);
    stage.add(siteplan, jalanOverlayLayer, targetOverlayLayer, targetKerjaOverlayLayer, untypedOverlayLayer, tiketOverlayLayer, masked);
    stage.draw();
    siteplanStageReady = true;
    tryInitSiteplanCanvas();

    function downloadURI(uri, name, callback) {
        var link = document.createElement('a');
        link.download = name;
        link.href = uri;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        delete link;

        callback()
    }

    const siteplanExportState = {
        area: 'full',
        format: 'png',
        quality: 'hd',
        paper: 'a3',
        orientation: 'auto',
        customCrop: null,
        draftCrop: null,
        cropModeActive: false,
        cropGroup: null,
        cropSyncScale: null
    };

    window.isExportCropModeActive = function() {
        return Boolean(siteplanExportState.cropModeActive);
    };

    function getSiteplanImageSize() {
        const w = (imageObj && imageObj.width) ? Number(imageObj.width) : 0;
        const h = (imageObj && imageObj.height) ? Number(imageObj.height) : 0;
        return { width: w, height: h };
    }

    function computeFilteredKavlingCropRect(imgW, imgH) {
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        let found = 0;

        siteplan.find('.siteplan-kavling').forEach(function(node) {
            if (typeof node.isVisible === 'function' ? !node.isVisible() : (typeof node.visible === 'function' && !node.visible())) {
                return;
            }
            const rect = node.getClientRect({ relativeTo: siteplan, skipShadow: true });
            if (!rect || rect.width <= 0 || rect.height <= 0) return;
            minX = Math.min(minX, rect.x);
            minY = Math.min(minY, rect.y);
            maxX = Math.max(maxX, rect.x + rect.width);
            maxY = Math.max(maxY, rect.y + rect.height);
            found++;
        });

        if (!found || !Number.isFinite(minX)) {
            return { rect: { x: 0, y: 0, width: imgW, height: imgH }, fallbackFull: true };
        }

        const spanW = maxX - minX;
        const spanH = maxY - minY;
        const pad = Math.max(60, Math.round(Math.max(spanW, spanH) * 0.06));
        return {
            rect: SiteplanExportHelper.clampCropRect({
                x: minX - pad,
                y: minY - pad,
                width: spanW + pad * 2,
                height: spanH + pad * 2
            }, imgW, imgH, 60),
            fallbackFull: false
        };
    }

    function computeViewportCropRect(imgW, imgH) {
        const scale = stage.scaleX() || 1;
        const viewW = stage.width() || 0;
        const viewH = stage.height() || 0;
        if (!viewW || !viewH) {
            return { x: 0, y: 0, width: imgW, height: imgH };
        }

        return SiteplanExportHelper.clampCropRect({
            x: (-stage.x()) / scale,
            y: (-stage.y()) / scale,
            width: viewW / scale,
            height: viewH / scale
        }, imgW, imgH, 60);
    }

    function resolveExportCropInfo(areaMode) {
        const size = getSiteplanImageSize();
        const imgW = size.width;
        const imgH = size.height;
        if (!imgW || !imgH) {
            return { rect: { x: 0, y: 0, width: 1, height: 1 }, fallbackFull: false };
        }

        if (areaMode === 'viewport') {
            return { rect: computeViewportCropRect(imgW, imgH), fallbackFull: false };
        }
        if (areaMode === 'filtered') {
            return computeFilteredKavlingCropRect(imgW, imgH);
        }
        if (areaMode === 'custom') {
            if (siteplanExportState.customCrop) {
                return {
                    rect: SiteplanExportHelper.clampCropRect(siteplanExportState.customCrop, imgW, imgH, 60),
                    fallbackFull: false
                };
            }
            const vp = computeViewportCropRect(imgW, imgH);
            const insetX = Math.round(vp.width * 0.1);
            const insetY = Math.round(vp.height * 0.1);
            return {
                rect: SiteplanExportHelper.clampCropRect({
                    x: vp.x + insetX,
                    y: vp.y + insetY,
                    width: Math.max(80, vp.width - insetX * 2),
                    height: Math.max(80, vp.height - insetY * 2)
                }, imgW, imgH, 60),
                fallbackFull: false
            };
        }

        return { rect: { x: 0, y: 0, width: imgW, height: imgH }, fallbackFull: false };
    }

    function renderSiteplanExportCanvas(cropRect, pixelRatio) {
        const savedScale = { x: stage.scaleX(), y: stage.scaleY() };
        const savedPos = { x: stage.x(), y: stage.y() };
        const wasGroupVisible = group.visible();
        const wasHoverVisible = hoverHighlight.visible();
        const wasMaskedGroupVisible = maskedGroup.visible();
        const wasManualVisible = manual_selection.visible();
        const wasLineMsVisible = line_ms.visible();
        const wasCropVisible = siteplanExportState.cropGroup ? siteplanExportState.cropGroup.visible() : false;

        try {
            group.hide();
            hoverHighlight.hide();
            maskedGroup.hide();
            manual_selection.hide();
            line_ms.hide();
            if (siteplanExportState.cropGroup) {
                siteplanExportState.cropGroup.hide();
            }

            stage.scale({ x: 1, y: 1 });
            stage.position({ x: 0, y: 0 });

            const rawCanvas = stage.toCanvas({
                x: cropRect.x,
                y: cropRect.y,
                width: cropRect.width,
                height: cropRect.height,
                pixelRatio: pixelRatio
            });

            const outCanvas = document.createElement('canvas');
            outCanvas.width = Math.max(1, rawCanvas.width);
            outCanvas.height = Math.max(1, rawCanvas.height);
            const outCtx = outCanvas.getContext('2d');
            outCtx.fillStyle = '#ffffff';
            outCtx.fillRect(0, 0, outCanvas.width, outCanvas.height);
            outCtx.imageSmoothingEnabled = true;
            outCtx.imageSmoothingQuality = 'high';
            outCtx.drawImage(rawCanvas, 0, 0);
            return outCanvas;
        } finally {
            stage.scale(savedScale);
            stage.position(savedPos);
            if (wasGroupVisible) group.show();
            if (wasHoverVisible) hoverHighlight.show();
            if (wasMaskedGroupVisible) maskedGroup.show();
            if (wasManualVisible) manual_selection.show();
            if (wasLineMsVisible) line_ms.show();
            if (siteplanExportState.cropGroup && wasCropVisible) {
                siteplanExportState.cropGroup.show();
            }
            stage.batchDraw();
        }
    }

    function syncExportModalUI() {
        const $modal = $('#modal-export-siteplan');
        if (!$modal.length) return;

        $('#export-area-options .export-option-card').each(function() {
            const val = $(this).data('export-area');
            const active = val === siteplanExportState.area;
            $(this).toggleClass('is-selected', active);
            $(this).find('input[type="radio"]').prop('checked', active);
        });

        $('#export-format-options .export-option-card').each(function() {
            const val = $(this).data('export-format');
            const active = val === siteplanExportState.format;
            $(this).toggleClass('is-selected', active);
            $(this).find('input[type="radio"]').prop('checked', active);
        });

        $('#export-quality-select').val(siteplanExportState.quality);
        $('#export-pdf-paper').val(siteplanExportState.paper);
        $('#export-pdf-orientation').val(siteplanExportState.orientation);

        const isCustom = siteplanExportState.area === 'custom';
        $('#export-custom-crop-box').prop('hidden', !isCustom);
        if (isCustom) {
            if (siteplanExportState.customCrop) {
                const c = siteplanExportState.customCrop;
                $('#export-custom-crop-status').text('Area manual: ' + c.width + ' × ' + c.height + ' px (posisi ' + c.x + ', ' + c.y + ')');
            } else {
                $('#export-custom-crop-status').text('Belum memilih area khusus — gunakan tombol di kanan untuk tarik kotak di kanvas');
            }
        }

        const isPdf = siteplanExportState.format === 'pdf';
        $('#export-pdf-options').prop('hidden', !isPdf);

        refreshExportPreview();
    }

    function refreshExportPreview() {
        const size = getSiteplanImageSize();
        if (!size.width || !size.height) return;

        const cropInfo = resolveExportCropInfo(siteplanExportState.area);
        const cropRect = cropInfo.rect;
        const metrics = SiteplanExportHelper.computeEffectivePixelRatio(
            cropRect.width,
            cropRect.height,
            siteplanExportState.quality
        );

        $('#export-meta-source').text(cropRect.width + ' × ' + cropRect.height + ' px');
        $('#export-meta-output').text(metrics.outputWidth + ' × ' + metrics.outputHeight + ' px (' + metrics.pixelRatio + 'x)');

        if (siteplanExportState.format === 'pdf') {
            const pdfLayout = SiteplanExportHelper.computePdfPageLayout(
                metrics.outputWidth,
                metrics.outputHeight,
                siteplanExportState.paper,
                siteplanExportState.orientation
            );
            const paperLabel = pdfLayout.paperSize === 'fit' ? 'Sesuai Area' : pdfLayout.paperSize.toUpperCase();
            const orientLabel = pdfLayout.orientation === 'landscape' ? 'Landscape' : 'Portrait';
            $('#export-meta-note').text(
                'Output PDF ' + paperLabel + ' (' + orientLabel + '). ' +
                (cropInfo.fallbackFull ? 'Tidak ada kavling terfilter aktif, menggunakan seluruh siteplan.' : 'Shape & nomor kavling dirender pada resolusi vektor tinggi.')
            );
        } else if (cropInfo.fallbackFull) {
            $('#export-meta-note').text('Tidak ada kavling terfilter yang tampil di kanvas, area otomatis menggunakan seluruh siteplan.');
        } else if (metrics.capped) {
            $('#export-meta-note').text('Skala disesuaikan otomatis ke batas aman memori browser (' + metrics.pixelRatio + 'x) agar hasil tajam dan bebas gagal render.');
        } else {
            $('#export-meta-note').text('Shape kavling & nomor kavling dirender ulang sebagai vektor ' + metrics.pixelRatio + 'x agar tetap tajam saat diperbesar.');
        }

        const previewScale = Math.min(1, 560 / Math.max(cropRect.width, cropRect.height));
        try {
            const previewCanvas = renderSiteplanExportCanvas(cropRect, previewScale);
            const previewUrl = previewCanvas.toDataURL('image/jpeg', 0.85);
            $('#export-preview-empty').prop('hidden', true);
            $('#export-preview-img').attr('src', previewUrl).prop('hidden', false);
        } catch (err) {
            $('#export-preview-img').prop('hidden', true);
            $('#export-preview-empty').text('Pratinjau tidak tersedia').prop('hidden', false);
        }
    }

    function destroyExportCropOverlay() {
        stage.off('.exportCrop');
        stage.draggable(true);
        stage.container().style.cursor = 'default';
        if (siteplanExportState.cropGroup) {
            siteplanExportState.cropGroup.destroy();
            siteplanExportState.cropGroup = null;
        }
        siteplanExportState.cropSyncScale = null;
        siteplanExportState.cropModeActive = false;
        $('#siteplan-export-crop-bar').prop('hidden', true);
        masked.batchDraw();
    }

    function startExportCropSelection() {
        const size = getSiteplanImageSize();
        if (!size.width || !size.height) return;

        destroyExportCropOverlay();
        hideKavlingHover();
        group.hide();

        const initialInfo = resolveExportCropInfo('custom');
        const rect = Object.assign({}, initialInfo.rect);
        siteplanExportState.draftCrop = rect;
        siteplanExportState.cropModeActive = true;

        const cropGroup = new Konva.Group({ id: 'siteplan-export-crop-group' });
        const maskFill = 'rgba(15, 23, 42, 0.45)';
        const maskTop = new Konva.Rect({ fill: maskFill, listening: false });
        const maskBottom = new Konva.Rect({ fill: maskFill, listening: false });
        const maskLeft = new Konva.Rect({ fill: maskFill, listening: false });
        const maskRight = new Konva.Rect({ fill: maskFill, listening: false });

        const cropBox = new Konva.Rect({
            x: rect.x,
            y: rect.y,
            width: rect.width,
            height: rect.height,
            stroke: '#2057a3',
            strokeWidth: 3,
            strokeScaleEnabled: false,
            dash: [10, 5],
            fill: 'rgba(32, 87, 163, 0.06)',
            draggable: true
        });

        cropGroup.add(maskTop, maskBottom, maskLeft, maskRight, cropBox);

        const MIN_CROP_SIZE = 60;
        const handleDefs = [
            { id: 'nw', cursor: 'nwse-resize', getPos: (r) => ({ x: r.x, y: r.y }), resize: (r, p) => {
                const right = r.x + r.width, bottom = r.y + r.height;
                const nx = Math.max(0, Math.min(p.x, right - MIN_CROP_SIZE));
                const ny = Math.max(0, Math.min(p.y, bottom - MIN_CROP_SIZE));
                return { x: nx, y: ny, width: right - nx, height: bottom - ny };
            }},
            { id: 'n', cursor: 'ns-resize', getPos: (r) => ({ x: r.x + r.width / 2, y: r.y }), resize: (r, p) => {
                const bottom = r.y + r.height;
                const ny = Math.max(0, Math.min(p.y, bottom - MIN_CROP_SIZE));
                return { x: r.x, y: ny, width: r.width, height: bottom - ny };
            }},
            { id: 'ne', cursor: 'nesw-resize', getPos: (r) => ({ x: r.x + r.width, y: r.y }), resize: (r, p) => {
                const bottom = r.y + r.height;
                const nw = Math.max(MIN_CROP_SIZE, Math.min(p.x - r.x, size.width - r.x));
                const ny = Math.max(0, Math.min(p.y, bottom - MIN_CROP_SIZE));
                return { x: r.x, y: ny, width: nw, height: bottom - ny };
            }},
            { id: 'e', cursor: 'ew-resize', getPos: (r) => ({ x: r.x + r.width, y: r.y + r.height / 2 }), resize: (r, p) => {
                const nw = Math.max(MIN_CROP_SIZE, Math.min(p.x - r.x, size.width - r.x));
                return { x: r.x, y: r.y, width: nw, height: r.height };
            }},
            { id: 'se', cursor: 'nwse-resize', getPos: (r) => ({ x: r.x + r.width, y: r.y + r.height }), resize: (r, p) => {
                const nw = Math.max(MIN_CROP_SIZE, Math.min(p.x - r.x, size.width - r.x));
                const nh = Math.max(MIN_CROP_SIZE, Math.min(p.y - r.y, size.height - r.y));
                return { x: r.x, y: r.y, width: nw, height: nh };
            }},
            { id: 's', cursor: 'ns-resize', getPos: (r) => ({ x: r.x + r.width / 2, y: r.y + r.height }), resize: (r, p) => {
                const nh = Math.max(MIN_CROP_SIZE, Math.min(p.y - r.y, size.height - r.y));
                return { x: r.x, y: r.y, width: r.width, height: nh };
            }},
            { id: 'sw', cursor: 'nesw-resize', getPos: (r) => ({ x: r.x, y: r.y + r.height }), resize: (r, p) => {
                const right = r.x + r.width;
                const nx = Math.max(0, Math.min(p.x, right - MIN_CROP_SIZE));
                const nh = Math.max(MIN_CROP_SIZE, Math.min(p.y - r.y, size.height - r.y));
                return { x: nx, y: r.y, width: right - nx, height: nh };
            }},
            { id: 'w', cursor: 'ew-resize', getPos: (r) => ({ x: r.x, y: r.y + r.height / 2 }), resize: (r, p) => {
                const right = r.x + r.width;
                const nx = Math.max(0, Math.min(p.x, right - MIN_CROP_SIZE));
                return { x: nx, y: r.y, width: right - nx, height: r.height };
            }}
        ];

        const handles = [];
        function syncCropVisuals() {
            const r = siteplanExportState.draftCrop;
            cropBox.setAttrs({ x: r.x, y: r.y, width: r.width, height: r.height });

            maskTop.setAttrs({ x: 0, y: 0, width: size.width, height: r.y });
            maskBottom.setAttrs({ x: 0, y: r.y + r.height, width: size.width, height: Math.max(0, size.height - (r.y + r.height)) });
            maskLeft.setAttrs({ x: 0, y: r.y, width: r.x, height: r.height });
            maskRight.setAttrs({ x: r.x + r.width, y: r.y, width: Math.max(0, size.width - (r.x + r.width)), height: r.height });

            const invScale = 1 / (stage.scaleX() || 1);
            handles.forEach(function(item) {
                const pt = item.def.getPos(r);
                item.node.setAttrs({ x: pt.x, y: pt.y, scaleX: invScale, scaleY: invScale });
            });

            $('#export-crop-bar-size').text(Math.round(r.width) + ' × ' + Math.round(r.height) + ' px');
            masked.batchDraw();
        }

        cropBox.on('mouseenter', function() {
            stage.container().style.cursor = 'move';
        });
        cropBox.on('mouseleave', function() {
            stage.container().style.cursor = 'default';
        });
        cropBox.on('mousedown touchstart', function() {
            stage.draggable(false);
        });
        cropBox.on('dragmove', function() {
            const r = siteplanExportState.draftCrop;
            const nx = Math.max(0, Math.min(cropBox.x(), size.width - r.width));
            const ny = Math.max(0, Math.min(cropBox.y(), size.height - r.height));
            siteplanExportState.draftCrop = {
                x: Math.round(nx),
                y: Math.round(ny),
                width: Math.round(r.width),
                height: Math.round(r.height)
            };
            syncCropVisuals();
        });
        cropBox.on('dragend mouseup touchend', function() {
            stage.draggable(true);
        });

        handleDefs.forEach(function(def) {
            const handle = new Konva.Circle({
                radius: 7,
                fill: '#ffffff',
                stroke: '#2057a3',
                strokeWidth: 2.5,
                draggable: true
            });
            handle.on('mouseenter', function() {
                stage.container().style.cursor = def.cursor;
            });
            handle.on('mouseleave', function() {
                stage.container().style.cursor = 'default';
            });
            handle.on('mousedown touchstart', function(ev) {
                ev.cancelBubble = true;
                stage.draggable(false);
            });
            handle.on('dragmove', function(ev) {
                ev.cancelBubble = true;
                const next = def.resize(siteplanExportState.draftCrop, { x: handle.x(), y: handle.y() });
                siteplanExportState.draftCrop = SiteplanExportHelper.clampCropRect(next, size.width, size.height, MIN_CROP_SIZE);
                syncCropVisuals();
            });
            handle.on('dragend mouseup touchend', function(ev) {
                ev.cancelBubble = true;
                stage.draggable(true);
            });
            cropGroup.add(handle);
            handles.push({ def: def, node: handle });
        });

        siteplanExportState.cropGroup = cropGroup;
        siteplanExportState.cropSyncScale = syncCropVisuals;
        masked.add(cropGroup);
        cropGroup.moveToTop();
        syncCropVisuals();

        stage.on('wheel.exportCrop touchmove.exportCrop', function() {
            if (siteplanExportState.cropSyncScale) {
                siteplanExportState.cropSyncScale();
            }
        });

        $('#modal-export-siteplan').modal('hide');
        $('#siteplan-export-crop-bar').prop('hidden', false);
    }

    function applyExportCropSelection() {
        if (!siteplanExportState.cropModeActive) return;
        const size = getSiteplanImageSize();
        siteplanExportState.customCrop = SiteplanExportHelper.clampCropRect(
            siteplanExportState.draftCrop,
            size.width,
            size.height,
            60
        );
        siteplanExportState.area = 'custom';
        destroyExportCropOverlay();
        syncExportModalUI();
        $('#modal-export-siteplan').modal('show');
    }

    function cancelExportCropSelection() {
        if (!siteplanExportState.cropModeActive) return;
        destroyExportCropOverlay();
        syncExportModalUI();
        $('#modal-export-siteplan').modal('show');
    }

    function triggerBlobDownload(blob, filename, done) {
        const url = URL.createObjectURL(blob);
        downloadURI(url, filename, function() {
            setTimeout(function() {
                URL.revokeObjectURL(url);
            }, 4000);
            if (typeof done === 'function') done();
        });
    }

    function canvasToBlobPromise(canvas, mimeType, quality) {
        return new Promise(function(resolve, reject) {
            if (typeof canvas.toBlob === 'function') {
                canvas.toBlob(function(blob) {
                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error('Gagal mengonversi kanvas menjadi file.'));
                    }
                }, mimeType, quality);
                return;
            }
            const dataUrl = canvas.toDataURL(mimeType, quality);
            const bytes = SiteplanExportHelper.dataUrlToUint8Array(dataUrl);
            resolve(new Blob([bytes], { type: mimeType }));
        });
    }

    function export_siteplan() {
        const size = getSiteplanImageSize();
        if (!siteplanImageReady || !size.width || !size.height) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Siteplan belum siap',
                    text: 'Tunggu hingga gambar siteplan selesai dimuat sebelum melakukan export.'
                });
            }
            return;
        }

        if (siteplanExportState.cropModeActive) {
            destroyExportCropOverlay();
        }

        syncExportModalUI();
        $('#modal-export-siteplan').modal('show');
    }

    function executeSiteplanExport() {
        const size = getSiteplanImageSize();
        if (!siteplanImageReady || !size.width || !size.height) return;

        const $confirmBtn = $('#btn-confirm-export-siteplan');
        const originalHtml = $confirmBtn.html();
        $confirmBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-25"></i>Memproses...');

        const cropInfo = resolveExportCropInfo(siteplanExportState.area);
        const cropRect = cropInfo.rect;
        const metrics = SiteplanExportHelper.computeEffectivePixelRatio(
            cropRect.width,
            cropRect.height,
            siteplanExportState.quality
        );

        const areaSuffixMap = {
            full: '',
            viewport: ' (Area Layar)',
            filtered: ' (Area Filter)',
            custom: ' (Area Pilihan)'
        };
        const projectName = SiteplanExportHelper.sanitizeFilenamePart(dt_proyek && dt_proyek.nama_proyek);
        const datePart = SiteplanExportHelper.sanitizeFilenamePart(format_date(today_date));
        const areaSuffix = areaSuffixMap[siteplanExportState.area] || '';
        const ext = siteplanExportState.format === 'jpeg' ? 'jpg' : siteplanExportState.format;
        const filename = 'Siteplan ' + projectName + areaSuffix + ' Per ' + datePart + '.' + ext;

        setTimeout(function() {
            Promise.resolve().then(function() {
                const exportCanvas = renderSiteplanExportCanvas(cropRect, metrics.pixelRatio);

                if (siteplanExportState.format === 'png') {
                    return canvasToBlobPromise(exportCanvas, 'image/png').then(function(blob) {
                        return new Promise(function(resolve) {
                            triggerBlobDownload(blob, filename, resolve);
                        });
                    });
                }

                if (siteplanExportState.format === 'jpeg') {
                    return canvasToBlobPromise(exportCanvas, 'image/jpeg', metrics.jpegQuality).then(function(blob) {
                        return new Promise(function(resolve) {
                            triggerBlobDownload(blob, filename, resolve);
                        });
                    });
                }

                // PDF export via high-res JPEG stream embedded into PDF 1.4
                const jpegDataUrl = exportCanvas.toDataURL('image/jpeg', metrics.jpegQuality);
                const jpegBytes = SiteplanExportHelper.dataUrlToUint8Array(jpegDataUrl);
                const pdfLayout = SiteplanExportHelper.computePdfPageLayout(
                    exportCanvas.width,
                    exportCanvas.height,
                    siteplanExportState.paper,
                    siteplanExportState.orientation
                );
                const pdfBytes = SiteplanExportHelper.buildPdfFromJpegBytes(
                    jpegBytes,
                    exportCanvas.width,
                    exportCanvas.height,
                    pdfLayout
                );
                const pdfBlob = new Blob([pdfBytes], { type: 'application/pdf' });
                return new Promise(function(resolve) {
                    triggerBlobDownload(pdfBlob, filename, resolve);
                });
            }).then(function() {
                $('#modal-export-siteplan').modal('hide');
            }).catch(function(err) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Export gagal',
                        text: (err && err.message) ? err.message : 'Terjadi kesalahan saat merender file export.'
                    });
                }
            }).finally(function() {
                $confirmBtn.prop('disabled', false).html(originalHtml);
            });
        }, 30);
    }

    $(document).on('change', '#export-area-options input[name="export_area"]', function() {
        siteplanExportState.area = String($(this).val() || 'full');
        syncExportModalUI();
    });

    $(document).on('change', '#export-format-options input[name="export_format"]', function() {
        siteplanExportState.format = String($(this).val() || 'png');
        syncExportModalUI();
    });

    $(document).on('change', '#export-quality-select', function() {
        siteplanExportState.quality = String($(this).val() || 'hd');
        syncExportModalUI();
    });

    $(document).on('change', '#export-pdf-paper', function() {
        siteplanExportState.paper = String($(this).val() || 'a3');
        syncExportModalUI();
    });

    $(document).on('change', '#export-pdf-orientation', function() {
        siteplanExportState.orientation = String($(this).val() || 'auto');
        syncExportModalUI();
    });

    $(document).on('click', '#btn-open-export-crop', function() {
        startExportCropSelection();
    });

    $(document).on('click', '#btn-export-crop-apply', function() {
        applyExportCropSelection();
    });

    $(document).on('click', '#btn-export-crop-cancel', function() {
        cancelExportCropSelection();
    });

    $(document).on('click', '#btn-export-crop-reset', function() {
        siteplanExportState.customCrop = null;
        startExportCropSelection();
    });

    $(document).on('click', '#btn-confirm-export-siteplan', function() {
        executeSiteplanExport();
    });

    //context menu


    //autofit
    function fitStageIntoParentContainer() {
        var container = document.querySelector('#stage-parent');
        if (!container || !container.offsetWidth) {
            return;
        }

        // now we need to fit stage into parent container
        var containerWidth = container.offsetWidth;

        // but we also make the full scene visible
        // so we need to scale all objects on canvas
        var scale = containerWidth / sceneWidth;



        stage.width(sceneWidth * scale);
        stage.height(syncSiteplanMainHeight(sceneHeight));

        // ponytail: zoom-to-fit only on the very first fit; later calls (resize, etc.)
        // just resync canvas dimensions so a user's manual zoom/pan isn't wiped out.
        if (!siteplanFitDone) {
            siteplanFitDone = true;
            new Konva.Tween({
                node: stage,
                duration: 0.5,
                scaleX: scale,
                scaleY: scale,
                easing: Konva.Easings.EaseInOut,
            }).play();
        }
        // stage.scale({
        //     x: scale,
        //     y: scale
        // });
    }

    fitStageIntoParentContainer();

    let siteplanResizeTimer = null;
    $(window).on('resize', function() {
        clearTimeout(siteplanResizeTimer);
        siteplanResizeTimer = setTimeout(function() {
            fitStageIntoParentContainer();
        }, 150);
    });

    if (typeof MutationObserver !== 'undefined' && document.body) {
        let lastBodyMenuCollapsed = document.body.classList.contains('menu-collapsed');
        let menuCollapsedSyncTimer = null;
        const bodyMenuObserver = new MutationObserver(function() {
            const isCollapsed = document.body.classList.contains('menu-collapsed');
            if (isCollapsed === lastBodyMenuCollapsed) {
                return;
            }
            lastBodyMenuCollapsed = isCollapsed;
            syncSiteplanMainHeight();
            clearTimeout(menuCollapsedSyncTimer);
            menuCollapsedSyncTimer = setTimeout(function() {
                fitStageIntoParentContainer();
                syncSiteplanDockScrollHints();
            }, 320);
        });
        bodyMenuObserver.observe(document.body, {
            attributes: true,
            attributeFilter: ['class']
        });
    }

    function open_setting() {
        // $("#modal-setting-filter").modal()
        $("#modalEwe").modal()
    }

    function filter_option() {
        filter.id_cluster = selectedClusterIds()
        filter.id_jalan = $("#filter-id_jalan").val()
        load_kavling()
    }

    function hapus_filter_option() {
        $('#filter-id_jalan').val(null).trigger('change.select2');
        filter.id_jalan = '';
        load_kavling()
    }

    //select2 cluster
    const siteplanClusterSelectData = (siteplanClusterOptions || []).map(function(item) {
        return {
            id: String(item.id_cluster),
            text: item.nama_cluster
        };
    });

    $("#filter-id_cluster").select2({
        placeholder: "Pilih Cluster",
        allowClear: true,
        closeOnSelect: false,
        data: siteplanClusterSelectData,
        width: '100%'
    })
    let previousClusterValues = [];
    // on select cluster
    $("#filter-id_cluster").on("change", function(e) {
        const rawVal = $(this).val();
        let currentVal = Array.isArray(rawVal) ? rawVal : (rawVal == null || rawVal === '' ? [] : [rawVal]);

        const hadAll = previousClusterValues.includes('all');
        const hasAll = currentVal.includes('all');

        if (!hadAll && hasAll) {
            // User baru saja klik "Semua Cluster" -> deselect cluster individual
            currentVal = ['all'];
            previousClusterValues = currentVal.slice();
            $(this).val(currentVal).trigger('change');
            return;
        } else if (hadAll && hasAll && currentVal.length > 1) {
            // User sebelumnya memilih "Semua Cluster" lalu memilih cluster tertentu -> lepas "Semua Cluster"
            currentVal = currentVal.filter(function(v) { return v !== 'all'; });
            previousClusterValues = currentVal.slice();
            $(this).val(currentVal).trigger('change');
            return;
        }

        previousClusterValues = currentVal.slice();
        const clusterIds = selectedClusterIds();
        $('#filter-id_jalan').val(null).trigger('change.select2');
        filter.id_jalan = '';
        $("#filter-id_jalan").prop("disabled", clusterIds.length === 0);
        setSiteplanClusterHint(true, clusterIds.length === 0
            ? 'Pilih minimal satu cluster untuk menampilkan data siteplan.'
            : 'Klik Terapkan untuk memuat cluster terpilih.');
        if (clusterIds.length === 0) {
            showSiteplanClusterRequiredAlert();
        }
    });
    $("#filter-id_jalan").select2({
        placeholder: "Pilih Blok",
        allowClear: true,
        ajax: {
            url: base_url + "/jalan/getAll",
            dataType: 'json',
            delay: 250,
            method: 'post',
            data: function(params) {
                return {
                    [csrfName]: csrfHash,
                    search: params.term,
                    id_cluster: selectedClusterIds(),
                    id_proyek: dt_proyek.id_proyek
                };
            },
            processResults: function(r) {
                csrfHash = r.token

                let results = [];
                $.each(r.data, function(index, item) {
                    results.push({
                        id: item[0],
                        text: item[2] + ' â€” ' + item[3]
                    });
                });

                return {
                    results: results
                };
            },
            cache: true
        },
    })

    const availableClusterIds = siteplanClusterSelectData.map(function(item) { return item.id; });
    const restoredClusterIds = SiteplanFilterState.restore(
        getSiteplanStorage(),
        siteplanCurrentUserId,
        dt_proyek.id_proyek,
        availableClusterIds
    );
    const pendingTiketAction = getPendingSiteplanTiketAction();
    const targetClusterIds = SiteplanFilterState.normalizeIds(
        pendingTiketAction ? pendingTiketAction.targetClusterId : null
    ).filter(function(id) {
        return availableClusterIds.includes(id);
    });

    let initialClusterSelection = [];
    if (targetClusterIds.length > 0) {
        initialClusterSelection = targetClusterIds;
    } else if (restoredClusterIds.includes('all')) {
        initialClusterSelection = ['all'];
    } else {
        initialClusterSelection = SiteplanFilterState.normalizeIds(restoredClusterIds);
    }

    previousClusterValues = initialClusterSelection.slice();
    $('#filter-id_cluster').val(initialClusterSelection).trigger('change.select2');
    const initialClusterIds = selectedClusterIds();
    $('#filter-id_jalan').prop('disabled', initialClusterIds.length === 0);
    filter.id_cluster = initialClusterIds;
    filter.id_jalan = '';
    siteplanFilterReady = true;
    renderActiveFilterTags();
    tryLoadInitialSiteplanData();

    //remove bug arrow select2
    $(".select2-selection__arrow").css("pointer-events", "none")


    //context menu
    let currentShape;

    // â”€â”€ Dynamic context menu dari home/getMenuItemsJson â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    function loadSiteplanMenuItems() {
        return $.ajax({
            url: base_url + 'home/getMenuItemsJson',
            type: 'post',
            data: { [csrfName]: csrfHash },
            dataType: 'json'
        }).done(function(response) {
            csrfHash = response.token;
            window.siteplanMenuItems = response.items || [];
        }).fail(function() {
            window.siteplanMenuItems = [];
        });
    }

    function buildContextMenuItems(sh) {
        const container = document.getElementById('menu-dynamic-items');
        if (!container) return;
        container.innerHTML = '';

        const items = window.siteplanMenuItems || [];
        if (items.length === 0) return;

        // Divider antara tombol "Detail" dan dynamic items
        const divider = document.createElement('div');
        divider.className = 'ctx-menu-divider';
        container.appendChild(divider);

        let lastGroup = null;

        items.forEach(function(item) {
            // Group header hanya untuk admin (role 1)
            if (parseInt(roleid, 10) === 1 && item.group_label && item.group_label !== lastGroup) {
                lastGroup = item.group_label;
                const header = document.createElement('div');
                header.className = 'ctx-menu-header';
                header.textContent = item.group_label;
                container.appendChild(header);
            }

            const btn = document.createElement('button');
            if (item.icon) {
                const icon = document.createElement('i');
                icon.className = item.icon;
                icon.style.marginRight = '6px';
                btn.appendChild(icon);
            }
            btn.appendChild(document.createTextNode(item.label || ''));

            btn.addEventListener('click', function() {
                menuNode.style.display = 'none';
                runSiteplanMenuActionFromCanvas(item.onclick, sh, item);
            });

            container.appendChild(btn);
        });

        const curRoleId = parseInt(roleid, 10);
        const hasCatatanBatchMenu = items.some(function(it) {
            return String(it && it.onclick ? it.onclick : '').indexOf('open_catatan_produksi_batch') !== -1;
        });
        if ((curRoleId === 7 || curRoleId === 1) && !hasCatatanBatchMenu && typeof window.open_catatan_produksi_batch === 'function') {
            const batchBtn = document.createElement('button');
            const batchIcon = document.createElement('i');
            batchIcon.className = 'far fa-sticky-note';
            batchIcon.style.marginRight = '6px';
            batchBtn.appendChild(batchIcon);
            batchBtn.appendChild(document.createTextNode('Catatan Produksi (Batch)'));
            batchBtn.addEventListener('click', function() {
                menuNode.style.display = 'none';
                runSiteplanMenuActionFromCanvas('open_catatan_produksi_batch()', sh, { item_key: 'produksi_catatan_batch' });
            });
            container.appendChild(batchBtn);
        }

        const hasKeuCatatanMenu = items.some(function(it) {
            return String(it && it.onclick ? it.onclick : '').indexOf('open_keuangan_catatan') !== -1;
        });
        if ((curRoleId === 3 || curRoleId === 1) && !hasKeuCatatanMenu && typeof window.open_keuangan_catatan === 'function') {
            const keuBtn = document.createElement('button');
            const keuIcon = document.createElement('i');
            keuIcon.className = 'far fa-sticky-note';
            keuIcon.style.marginRight = '6px';
            keuBtn.appendChild(keuIcon);
            keuBtn.appendChild(document.createTextNode('Catatan Keuangan'));
            keuBtn.addEventListener('click', function() {
                menuNode.style.display = 'none';
                runSiteplanMenuActionFromCanvas('open_keuangan_catatan()', sh, { item_key: 'keuangan_catatan' });
            });
            container.appendChild(keuBtn);
        }
    }

    function runSiteplanMenuActionFromCanvas(onclick, sh, menuItem) {
        if (!onclick || !sh) return;

        const targetOnclick = String(onclick).trim();
        const isMultiSelectAction = Boolean(menuItem && (
            menuItem.item_key === 'mkdt_backfill_selesai'
            || menuItem.item_key === 'produksi_catatan_batch'
            || menuItem.item_key === 'keuangan_catatan'
        ))
            || targetOnclick.indexOf('open_backfill_selesai') !== -1
            || targetOnclick.indexOf('open_catatan_produksi_batch') !== -1
            || targetOnclick.indexOf('open_keuangan_catatan') !== -1;
        const shId = sh && sh.id ? sh.id : '';
        const hasMultiSelection = Array.isArray(editdtt) && editdtt.length > 1 && editdtt.some(function(selected) {
            return selected && selected.id === shId;
        });

        // Pertahankan multi-select editdtt untuk aksi batch/multi-select, dan reset ke [sh] untuk single-kavling biasa
        if (isMultiSelectAction) {
            if (!Array.isArray(editdtt) || editdtt.length === 0) {
                editdtt = [sh];
            }
        } else if (!hasMultiSelection) {
            editdtt = [sh];
        }

        try {
            const fn = new Function(targetOnclick);
            fn.call(window);
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Aksi gagal',
                text: error.message || 'Fungsi tidak tersedia di halaman ini.'
            });
        }
    }
    // â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    document.getElementById('menu-btn-lihat_detail').addEventListener('click', () => {
        if ((typeof editdtt !== 'undefined' && Array.isArray(editdtt) && editdtt.length > 0)
            || (currentShape && currentShape.target && currentShape.target.attrs && currentShape.target.attrs.id)) {
            //open detail modal
            lihat_detail();
        }
    });
    var menuNode = document.getElementById('menu');
    window.addEventListener('click', (e) => {
        // hide menu
        menuNode.style.display = 'none';
    });
    window.addEventListener('touchstart', (e) => {
        // hide menu on mobile tap outside
        if (!menuNode.contains(e.target)) {
            menuNode.style.display = 'none';
        }
    });
    stage.on('contextmenu dblclick dbltap', function(e) {
        // prevent default behavior
        e.evt.preventDefault();
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
            window.SiteplanQuickDetail.close();
        }

        if (typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive()) {
            return;
        }
        if (typeof window.isTargetSetModeActive === 'function' && window.isTargetSetModeActive()) {
            return;
        }
        if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()) {
            return;
        }
        if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()) {
            return;
        }
        if (typeof window.isTiketMasalahCanvasPickActive === 'function' && window.isTiketMasalahCanvasPickActive()) {
            return;
        }
        if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()) {
            return;
        }
        if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()) {
            return;
        }

        if (e.target === stage) {
            // if we are on empty place of the stage we will do nothing
            return;
        }

        // Resolve parent node untuk composite shape (subShape -> Konva.Group kav*)
        let targetNode = e.target;
        if (targetNode && typeof targetNode.hasName === 'function' && targetNode.hasName('subShape') && targetNode.parent) {
            targetNode = targetNode.parent;
        }

        // Resolve target attributes. If clicking on selection border/text, use editdtt[0]
        let targetAttrs = targetNode ? targetNode.attrs : null;
        const shapeId = targetAttrs ? targetAttrs.id : '';
        const isSelectionOverlay = shapeId === 'sel'
            || shapeId === 'selhalo'
            || shapeId === 'tsel'
            || shapeId === 'tselbg'
            || shapeId === 'siteplan-selection'
            || shapeId === 'line_ms'
            || (shapeId && shapeId.startsWith('border'));

        if (isSelectionOverlay) {
            if (typeof editdtt !== 'undefined' && editdtt.length > 0) {
                targetAttrs = editdtt[0];
            } else {
                return;
            }
        } else if (!shapeId || !shapeId.startsWith('kav')) {
            // Hanya tampilkan menu untuk kavling (bukan jalan/fasos/dll)
            return;
        }

        currentShape = e;

        // Pertahankan multi-select editdtt jika klik kanan pada kavling yang sudah dipilih atau border seleksinya
        const isAlreadySelected = Array.isArray(editdtt) && editdtt.length > 0 && (
            isSelectionOverlay || editdtt.some(function(selected) {
                return selected && selected.id === shapeId;
            })
        );
        if (!isAlreadySelected) {
            editdtt = [targetAttrs];
        }

        // Render dynamic menu items dengan data shape saat ini
        buildContextMenuItems(targetAttrs);

        // show menu
        menuNode.style.display = 'initial';
        menuNode.style.top = stage.getPointerPosition().y + 4 + 'px';
        menuNode.style.left = stage.getPointerPosition().x + 20 + 'px';
    });

    function renderText() {

        $("#btn-renderText").prop("disabled", true);
        $("#btn-renderText").html('Tampilkan Keterangan Warna Di Siteplan <i class="fa fa-spinner fa-spin"></i>');
        // convert DOM into image
        html2canvas(document.querySelector("#keterangan-warna-here"))
            .then((canvas) => {
                // show it inside Konva.Image
                shape_ket.image(canvas);
                $("#btn-renderText").prop("disabled", false);
                $("#btn-renderText").html('Tampilkan Keterangan Warna Di Siteplan');
            });
    }
    $("#btn-simpan_batal_mkdt").click(function(e) {
        e.preventDefault()
    })

    function setBatalPerluRefund(value) {
        const normalized = String(value ?? "0") === "1" ? "1" : "0";
        $(`#modal-batal input[name="batal-perlu_refund"][value="${normalized}"]`).prop("checked", true);
    }

    function simpan_batal() {
        let btn = "#btn-simpan_batal_mkdt"

        if (!palid("batal-keterangan_batal", "", "Keterangan Batal harus diisi"))
            return;


        var form = $('#fm-batal_booking')[0];
        var fd = new FormData(form);
        fd.append(csrfName, csrfHash);

        $.ajax({
            url: base_url + 'mkdt/simpan_batal',
            type: 'post',
            contentType: false,
            processData: false,
            data: fd,
            dataType: 'json',
            beforeSend: function() {
                $(btn).prop("disabled", true);
                $(btn).html('Menyimpan <i class="fa fa-spinner fa-spin"></i>');
            },
            success: function(r) {
                csrfHash = r.token;

                if (r.success === true) {
                    Swal.fire({
                        //
                        icon: 'success',
                        title: r.messages,
                        showConfirmButton: false,
                        //timer: 1500
                    }).then(function() {
                        $('.modal').modal('hide');
                        $(btn).html('Simpan');
                        $(btn).prop("disabled", false);
                    })
                } else {
                    Swal.fire({
                        //
                        icon: 'error',
                        title: r.messages,
                        showConfirmButton: false,
                        //timer: 1500
                    }).then(function() {
                        $(btn).html('Simpan');
                        $(btn).prop("disabled", false);
                    })
                }
                load_kavling();
                hapus_seleksi();
            },
            error: function() {
                Swal.fire({

                    icon: 'error',
                    title: "Terjadi kesalahan",
                    showConfirmButton: false,
                    //timer: 1500
                })
                $(btn).html('Simpan');
                $(btn).prop("disabled", false);
                return;
            }
        });
    }

    function ajukan_batal() {
        let sh = editdtt[0],
            id_kavling = sh.id.substr(3);
        if (sh.data.tipe != "kavling") {
            Swal.fire({
                //
                icon: 'error',
                title: "Tidak ada kavling terpilih ",
                showConfirmButton: true,
                // //timer: 1500
            })
            return;
        }
        if (!sh.data.id_mkdt) {
            Swal.fire({
                //
                icon: 'error',
                title: "Belum ada data konsumen di kavling: <br>" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
                showConfirmButton: false,
                //timer: 1500
            })
            return;
        }
        $("#fm-batal_booking")[0].reset();
        setBatalPerluRefund(0);
        $("#last_update-batal_mkdt").html("Dibatalkan oleh: -  Pada: -")

        $("#batal-id_kavling").val(id_kavling);
        $("#batal-id_mkdt").val(sh.data.id_mkdt);

        const batalData2 = sh.data2 || {};
        const batalNoTipe = batalData2.no_tipe_rumah ? String(batalData2.no_tipe_rumah).trim() : '';
        const batalTipeRumah = batalData2.tipe_rumah ? String(batalData2.tipe_rumah).trim() : '';
        const batalTipeManual = batalData2.tipe_manual ? String(batalData2.tipe_manual).trim() : '';
        const batalTipeLabel = (batalNoTipe || batalTipeRumah)
            ? ((batalNoTipe || '-') + " (" + (batalTipeRumah || '-') + ")")
            : ("Tipe: Belum ditetapkan" + (batalTipeManual ? " — Rencana: " + $('<div>').text(batalTipeManual).html() : ""));
        $(".label_alamat").html(dt_proyek.nama_proyek + "<br/>" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "<br/>" + batalTipeLabel + "<br/>");

        $.ajax({
            url: base_url + 'mkdt/batal_mkdt',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                id_mkdt: sh.data.id_mkdt,
                id_hargajual: sh.data2.id_hargajual,
                id_kavling: id_kavling
            },
            dataType: 'json',
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(x) {
                let mkdt = x.data,
                    sb = x.sudah_bayar,
                    tb = x.total_biaya
                $.each(mkdt, function(k, v) {
                    $("#batal-" + k).val(v).change().keyup()
                })
                setBatalPerluRefund(mkdt.perlu_refund);

                let src = not_found
                //load ktp npwp
                if (mkdt.surat_batal_access_url != null) {
                    src = mkdt.surat_batal_access_url
                }

                $("#list-file_surat_batal").prop("href", resolveFileHref(src))

                $("#last_update-batal_mkdt").html("Dibatalkan oleh: " + mkdt.mkdt_batal_oleh_u + " Pada: " + format_datetime(mkdt.mkdt_batal_tgl))

                $("#batal-total_biaya_um").val(tb.uang_muka).keyup()
                $("#batal-total_biaya_bb").val(tb.biaya_biaya).keyup()

                $("#batal-sudah_bayar_um").val(sb.uang_muka).keyup()
                $("#batal-sudah_bayar_bb").val(sb.biaya_biaya).keyup()

                $("#batal-sisa_tagihan_um").val(tb.uang_muka - sb.biaya_biaya).keyup()
                $("#batal-sisa_tagihan_bb").val(tb.biaya_biaya - sb.biaya_biaya).keyup()

                // $("#batal-persentase_bayar_tagihan_bb").val(tb.biaya_biaya - sb.biaya_biaya).keyup()
                // $("#batal-persentase_bayar_tagihan_um").val(tb.biaya_biaya - sb.biaya_biaya).keyup()


                $('#modal-batal').modal({
                    backdrop: 'static',
                    keyboard: false
                });
                $("#loading").addClass("hidden");
            },
            error: function(e) {
                Swal.fire({
                    //
                    icon: 'error',
                    title: "Token tidak valid, muat ulang halaman",
                    showConfirmButton: true,
                    // //timer: 1500
                }).then(function() {
                    location.reload();
                })
            }
        });
    }

    function rumahBelumSelesaiEscape(value) {
        return String(value ?? '-')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function rumahBelumSelesaiDate(value) {
        if (!value || value === '0000-00-00') {
            return '-';
        }

        return format_date(value) || '-';
    }

    function rumahBelumSelesaiProgress(value) {
        const progress = parseFloat(value);
        if (!Number.isFinite(progress)) {
            return 0;
        }

        return Math.max(0, Math.min(100, Math.round(progress)));
    }

    function rumahBelumSelesaiShape(item) {
        return {
            id: 'kav' + item.id_kavling,
            data: {
                id_produksi: item.id_produksi || null,
                id_mkdt: item.id_mkdt || null,
                id_keuangan: item.id_keuangan || null,
                nama_proyek: dt_proyek.nama_proyek,
                nama_jalan: item.nama_jalan || '-',
                no_kavling: item.no_kavling || '-',
                tipe: 'kavling'
            },
            data2: {
                id_tipe: item.id_tipe || '-',
                no_tipe_rumah: item.no_tipe_rumah || '-',
                tipe_rumah: item.tipe || '-',
                id_gambar_kerja: item.id_gambar_kerja || null
            }
        };
    }

    function openRumahBelumSelesaiProgress(idKavling) {
        const item = wr_pembangunan.find((row) => String(row.id_kavling) === String(idKavling));
        const sh = findSiteplanKavlingAttrs(idKavling) || (item ? rumahBelumSelesaiShape(item) : null);

        if (!sh || typeof open_fproduksi !== 'function') {
            return swal('error', 'Terjadi Kesalahan', 'Data kavling produksi tidak ditemukan');
        }

        if (typeof editdtt !== 'undefined') {
            editdtt = [sh];
        }

        const openProgressModal = function() {
            open_fproduksi(sh, 7, idKavling);
            if (typeof focusProduksiProgressForm === 'function') {
                setTimeout(focusProduksiProgressForm, 250);
            }
        };

        const $modal = $("#modal-list-rumah-belum-selesai");
        if ($modal.hasClass('show')) {
            $modal.one('hidden.bs.modal', openProgressModal);
            $modal.modal('hide');
        } else {
            openProgressModal();
        }
    }

    function cek_tanggal_pembangunan(x = false) {
        let arr = `<tr><td colspan="7" class="rumah-belum-empty">Tidak ada Data</td></tr>`;
        if (wr_pembangunan.length > 0) {
            let n = 1;
            arr = ''
            wr_pembangunan.forEach(i => {
                const progress = rumahBelumSelesaiProgress(i.progres);
                const daysLeft = Math.round(daysBetween(today_date, i.tanggal_rencana_selesai_pembangunan));
                const isOverdue = daysLeft < 0;
                const kavlingTitle = `${i.nama_jalan || '-'} No. ${i.no_kavling || '-'}`;
                const tipeLabel = `${i.no_tipe_rumah || '-'} / ${i.tipe || '-'}`;
                const keterangan = i.keterangan || '-';
                const progressClass = progress >= 75 ? 'is-high' : '';
                const badgeClass = progress >= 75 ? 'is-blue' : '';

                arr += `
                    <tr>
                        <td class="rumah-belum-no">${n++}</td>
                        <td class="rumah-belum-kavling">
                            <div class="rumah-belum-kavling-title">${rumahBelumSelesaiEscape(kavlingTitle)}</div>
                            <div class="rumah-belum-kavling-meta">Area: ${rumahBelumSelesaiEscape(tipeLabel)}</div>
                        </td>
                        <td class="rumah-belum-progress-cell">
                            <div class="rumah-belum-progress-wrap">
                                <div class="rumah-belum-progress-track">
                                    <div class="rumah-belum-progress-fill ${progressClass}" style="width:${progress}%"></div>
                                </div>
                                <span class="rumah-belum-progress-value">${progress}%</span>
                            </div>
                        </td>
                        <td><span class="rumah-belum-date">${rumahBelumSelesaiEscape(rumahBelumSelesaiDate(i.tanggal_pembangunan))}</span></td>
                        <td>
                            <span class="rumah-belum-date">${rumahBelumSelesaiEscape(rumahBelumSelesaiDate(i.tanggal_rencana_selesai_pembangunan))}</span>
                            <span class="rumah-belum-days ${isOverdue ? 'is-overdue' : ''}">${daysLeft} hari</span>
                        </td>
                        <td><span class="rumah-belum-badge ${badgeClass}">${rumahBelumSelesaiEscape(keterangan)}</span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary rumah-belum-action" onclick="openRumahBelumSelesaiProgress('${rumahBelumSelesaiEscape(i.id_kavling)}')" title="Ubah data progress">
                                <i class="fas fa-pencil-alt"></i>
                            </button>
                        </td>
                    </tr>
                `
            });
        }
        $("#list-rumah-belum-selesai-here").html(arr)
        if (x == true)
            $("#modal-list-rumah-belum-selesai").modal();
    }

    function formatNomorHP(nomor) {
        // Hapus semua karakter non-digit
        let cleaned = nomor.replace(/\D/g, '');

        // Jika sudah diawali dengan 62, tambahkan tanda +
        if (cleaned.startsWith('+')) {
            return '' + cleaned.slice(1);
        }

        // Jika diawali 0, ubah jadi +62
        if (cleaned.startsWith('0')) {
            return '62' + cleaned.slice(1);
        }

        // Jika sudah diawali dengan 8, asumsikan masih nomor lokal
        if (cleaned.startsWith('8')) {
            return '62' + cleaned;
        }

        // Jika sudah diawali +62 dan hanya simbol + yang dihapus
        return cleaned;
    }

    let siteplanUrgentItems = {};
    let siteplanUrgentLoaded = false;
    let siteplanUrgentLoadQueued = false;
    let siteplanUrgentRequest = null;
    let pendingSiteplanUrgentActionConsumed = false;
    const siteplanUrgentSectionOrder = [
        'tagihan_overdue',
        'tagihan_due',
        'cashout_subkon',
        'sp3k_expire',
        'rencana_akad',
        'pembangunan_telat',
        'perubahan_kavling'
    ];

    function siteplanUrgentEscape(value) {
        return $('<div>').text(value === null || value === undefined || value === '' ? '-' : value).html();
    }

    function toggleSiteplanUrgentPanel(force) {
        const panel = $("#siteplan-urgent-panel");
        if (force !== false && !siteplanUrgentLoaded && !siteplanUrgentRequest) {
            loadSiteplanUrgentPanel({
                autoOpen: true
            });
        }

        if (force === true) {
            panel.removeClass("hidden");
            return;
        }
        if (force === false) {
            panel.addClass("hidden");
            return;
        }
        panel.toggleClass("hidden");
    }

    function scheduleSiteplanUrgentPanelLoad(options = {}) {
        if (siteplanUrgentLoaded || siteplanUrgentLoadQueued || siteplanUrgentRequest) {
            return;
        }

        siteplanUrgentLoadQueued = true;
        const run = function() {
            siteplanUrgentLoadQueued = false;
            if (!siteplanUrgentLoaded && !siteplanUrgentRequest) {
                loadSiteplanUrgentPanel(options);
            }
        };

        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(run, {
                timeout: 2000
            });
        } else {
            window.setTimeout(run, 700);
        }
    }

    function loadSiteplanUrgentPanel(options = {}) {
        if (!dt_proyek || !dt_proyek.id_proyek) {
            return;
        }

        if (siteplanUrgentRequest && siteplanUrgentRequest.readyState !== 4) {
            return;
        }

        siteplanUrgentRequest = $.ajax({
            type: "post",
            url: base_url + "siteplan/urgent/summary",
            data: {
                [csrfName]: csrfHash,
                id_proyek: dt_proyek.id_proyek
            },
            dataType: "json",
            beforeSend: function() {
                $("#siteplan-urgent-toggle").removeClass("hidden");
                $("#siteplan-urgent-body").html('<div class="siteplan-urgent-empty">Memuat hal urgent...</div>');
            },
            success: function(r) {
                if (r.token) {
                    csrfHash = r.token;
                    $('input[name="' + csrfName + '"]').val(csrfHash);
                }

                if (!r.success) {
                    $("#siteplan-urgent-body").html('<div class="siteplan-urgent-empty">Gagal memuat hal urgent.</div>');
                    return;
                }

                siteplanUrgentLoaded = true;
                renderSiteplanUrgentPanel(r.summary || {}, options);
            },
            error: function(xhr, st) {
                if (st === 'abort') {
                    return;
                }

                $("#siteplan-urgent-toggle").removeClass("hidden");
                $("#siteplan-urgent-body").html('<div class="siteplan-urgent-empty">Gagal memuat hal urgent.</div>');
            },
            complete: function() {
                siteplanUrgentRequest = null;
            }
        });
    }

    function renderSiteplanUrgentPanel(summary, options = {}) {
        const sections = summary.sections || {};
        const total = parseInt(summary.total || 0, 10);
        let html = '';
        siteplanUrgentItems = {};

        $("#siteplan-urgent-badge").text(total);
        $("#siteplan-urgent-toggle").removeClass("hidden");

        if (total <= 0) {
            $("#siteplan-urgent-body").html('<div class="siteplan-urgent-empty">Belum ada hal urgent untuk proyek ini.</div>');
            if (options.force) {
                toggleSiteplanUrgentPanel(true);
            }
            return;
        }

        $.each(siteplanUrgentSectionOrder, function(_, sectionKey) {
            const section = sections[sectionKey] || {};
            const items = section.items || [];
            if (!items.length) {
                return;
            }

            html += `
                <div class="siteplan-urgent-section">
                    <div class="siteplan-urgent-section-title">
                        <span>${siteplanUrgentEscape(section.label || sectionKey)}</span>
                        <span class="badge badge-light-primary">${items.length}</span>
                    </div>
            `;

            $.each(items, function(i, item) {
                const key = sectionKey + '-' + i;
                const severity = ['danger', 'warning', 'info', 'primary'].includes(item.severity) ? item.severity : 'primary';
                siteplanUrgentItems[key] = item;
                html += `
                    <div class="siteplan-urgent-item is-${severity}" onclick="openSiteplanUrgentItem('${key}')">
                        <div class="siteplan-urgent-item-title">${siteplanUrgentEscape(item.title)}</div>
                        <div class="siteplan-urgent-item-desc">${siteplanUrgentEscape(item.description)}</div>
                        <div class="siteplan-urgent-item-meta">${siteplanUrgentEscape(item.meta)}</div>
                    </div>
                `;
            });

            html += '</div>';
        });

        $("#siteplan-urgent-body").html(html);
        if (options.autoOpen) {
            toggleSiteplanUrgentPanel(true);
        }
    }

    function findSiteplanKavlingAttrs(id_kavling) {
        const node = findSiteplanLocationNode('kavling', id_kavling);
        return node && node.attrs ? node.attrs : null;
    }

    function findSiteplanLocationNode(refType, refId) {
        if (!refId || typeof siteplan === 'undefined') {
            return null;
        }

        const nodeId = refType === 'others' ? '#others' + refId : '#kav' + refId;
        try {
            return typeof siteplan.findOne === 'function' ?
                siteplan.findOne(nodeId) :
                (siteplan.find(nodeId)[0] || null);
        } catch (error) {
            return null;
        }
    }

    function focusSiteplanLocation(node) {
        if (!node || typeof node.getClientRect !== 'function') {
            return false;
        }

        const bounds = node.getClientRect({
            relativeTo: siteplan,
            skipShadow: true
        });
        if (!bounds || bounds.width <= 0 || bounds.height <= 0) {
            return false;
        }

        const viewportWidth = stage.width();
        const viewportHeight = stage.height();
        const currentScale = Math.min(stage.scaleX() || 1, 1.5);
        const targetScale = Math.max(currentScale, Math.min(
            viewportWidth / Math.max(bounds.width * 6, 1),
            viewportHeight / Math.max(bounds.height * 6, 1),
            1.5
        ));
        const centerX = bounds.x + (bounds.width / 2);
        const centerY = bounds.y + (bounds.height / 2);

        group.scale({
            x: 1 / targetScale,
            y: 1 / targetScale
        });

        new Konva.Tween({
            node: stage,
            duration: 0.45,
            scaleX: targetScale,
            scaleY: targetScale,
            x: (viewportWidth / 2) - (centerX * targetScale),
            y: (viewportHeight / 2) - (centerY * targetScale),
            easing: Konva.Easings.EaseInOut
        }).play();

        return true;
    }

    window.findSiteplanLocationNode = findSiteplanLocationNode;
    window.focusSiteplanLocation = focusSiteplanLocation;
    window.selectSiteplanLocation = function(refType, refId, opts) {
        const options = opts || {};
        const node = findSiteplanLocationNode(refType, refId);
        const sh = node && node.attrs ? node.attrs : null;
        if (!node || !sh) {
            return null;
        }
        if (!sh.points && typeof getSiteplanKavlingPoints === 'function') {
            const pts = getSiteplanKavlingPoints(node);
            if (Array.isArray(pts) && pts.length > 0) {
                sh.points = pts;
            }
        }
        if (typeof hapus_seleksi === 'function') {
            hapus_seleksi();
        }
        editdtt.push(sh);
        if (typeof drawBorderEdit === 'function' && Array.isArray(sh.points) && sh.points.length >= 4) {
            drawBorderEdit(sh);
        }
        if (options.focus !== false) {
            focusSiteplanLocation(node);
        }
        return node;
    };
    window.clearSiteplanSelection = function() {
        if (typeof hapus_seleksi === 'function') {
            hapus_seleksi();
        }
    };
    window.reloadSiteplanCanvas = function(refresh) {
        if (typeof load_kavling === 'function') {
            load_kavling(Boolean(refresh));
        }
    };

    function findFirstJalanGapMidpointPercent(segments) {
        if (!Array.isArray(segments) || segments.length === 0) {
            return 50;
        }
        const intervals = segments
            .map(function(seg) {
                const a = Math.max(0, Math.min(100, Number(seg.titik_awal) || 0));
                const b = Math.max(0, Math.min(100, Number(seg.titik_akhir) || 0));
                return a < b ? [a, b] : (b < a ? [b, a] : null);
            })
            .filter(Boolean)
            .sort(function(x, y) { return x[0] - y[0]; });

        if (!intervals.length) {
            return 50;
        }

        const merged = [intervals[0].slice()];
        for (let i = 1; i < intervals.length; i++) {
            const last = merged[merged.length - 1];
            if (intervals[i][0] <= last[1]) {
                last[1] = Math.max(last[1], intervals[i][1]);
            } else {
                merged.push(intervals[i].slice());
            }
        }

        let cursor = 0;
        for (let i = 0; i < merged.length; i++) {
            if (merged[i][0] - cursor >= 1) {
                return (cursor + merged[i][0]) / 2;
            }
            cursor = Math.max(cursor, merged[i][1]);
        }
        if (100 - cursor >= 1) {
            return (cursor + 100) / 2;
        }
        return 50;
    }

    window.focusSiteplanRoadForDrawer = function(idOthers, options) {
        const cleanId = Number(idOthers) || 0;
        if (cleanId <= 0 || typeof siteplan === 'undefined' || !siteplan || typeof stage === 'undefined' || !stage) {
            return false;
        }

        const node = siteplan.findOne('#others' + cleanId);
        if (!node || typeof node.getClientRect !== 'function') {
            return false;
        }

        const bounds = node.getClientRect({
            relativeTo: siteplan,
            skipShadow: true
        });
        if (!bounds || bounds.width <= 0 || bounds.height <= 0) {
            return false;
        }

        const viewportWidth = stage.width();
        const viewportHeight = stage.height();
        const opts = options || {};
        const isDesktop = typeof window !== 'undefined' ? window.innerWidth >= 768 : true;
        const $drawer = typeof $ !== 'undefined' ? $('#modal_fothersproduksi') : null;
        const isDrawerOpen = Boolean(opts.assumeDrawerOpen || ($drawer && $drawer.length && $drawer.hasClass('show')));

        let drawerOverlap = 0;
        if (isDesktop && isDrawerOpen) {
            const $dialog = $drawer && $drawer.length ? $drawer.find('.modal-dialog') : null;
            const drawerWidth = ($dialog && $dialog.length && $dialog.outerWidth()) ? $dialog.outerWidth() : 480;
            const container = typeof stage.container === 'function' ? stage.container() : null;
            if (container && typeof container.getBoundingClientRect === 'function') {
                const rect = container.getBoundingClientRect();
                const drawerLeft = window.innerWidth - drawerWidth;
                drawerOverlap = Math.max(0, Math.min(viewportWidth * 0.65, rect.right - drawerLeft));
            }
            if (drawerOverlap <= 0) {
                drawerOverlap = Math.min(viewportWidth * 0.55, drawerWidth);
            }
        }

        const visibleWidth = Math.max(220, viewportWidth - drawerOverlap);
        const fitScale = Math.min(
            Math.max(40, visibleWidth - 72) / Math.max(bounds.width, 1),
            Math.max(40, viewportHeight - 72) / Math.max(bounds.height, 1),
            2.2
        );
        const currentScale = (typeof stage.scaleX === 'function' && Number.isFinite(stage.scaleX()) && stage.scaleX() > 0)
            ? stage.scaleX()
            : 1;
        const targetScale = fitScale >= 1.25
            ? Math.min(2.2, fitScale)
            : Math.min(2.2, Math.max(currentScale >= 1.25 ? currentScale : 1.35, 1.35));

        let centerX = bounds.x + (bounds.width / 2);
        let centerY = bounds.y + (bounds.height / 2);

        const hasExplicitFocus = opts.focusPercent !== undefined && opts.focusPercent !== null && Number.isFinite(Number(opts.focusPercent));
        if (hasExplicitFocus || fitScale < 1.25) {
            const resolved = resolveSiteplanJalanGeometry(cleanId);
            if (resolved && Array.isArray(resolved.line) && resolved.line.length >= 2) {
                let focusPct = hasExplicitFocus
                    ? Math.max(0, Math.min(100, Number(opts.focusPercent)))
                    : null;

                if (focusPct === null) {
                    const nodeData = typeof node.getAttr === 'function' ? node.getAttr('data') : null;
                    const cachedItem = Array.isArray(siteplanJalanItems)
                        ? siteplanJalanItems.find(function(it) { return Number(it.id) === cleanId; })
                        : null;
                    const segments = Array.isArray(opts.segments)
                        ? opts.segments
                        : ((nodeData && Array.isArray(nodeData.segments) && nodeData.segments.length)
                            ? nodeData.segments
                            : (cachedItem && Array.isArray(cachedItem.segments) ? cachedItem.segments : []));
                    focusPct = findFirstJalanGapMidpointPercent(segments);
                }

                const focusPt = interpolatePointAtPercent(resolved.line, focusPct);
                if (focusPt && Number.isFinite(focusPt.x) && Number.isFinite(focusPt.y)) {
                    centerX = focusPt.x;
                    centerY = focusPt.y;
                }
            }
        }

        if (typeof group !== 'undefined' && group) {
            group.scale({
                x: 1 / targetScale,
                y: 1 / targetScale
            });
        }

        new Konva.Tween({
            node: stage,
            duration: 0.4,
            scaleX: targetScale,
            scaleY: targetScale,
            x: (visibleWidth / 2) - (centerX * targetScale),
            y: (viewportHeight / 2) - (centerY * targetScale),
            easing: Konva.Easings.EaseInOut
        }).play();

        return true;
    };

    function buildMinimalSiteplanShape(item) {
        return {
            id: 'kav' + item.id_kavling,
            data: {
                id_mkdt: item.id_mkdt || null,
                id_keuangan: item.id_keuangan || null,
                nama_proyek: item.nama_proyek || dt_proyek.nama_proyek,
                nama_jalan: item.nama_jalan || '-',
                no_kavling: item.no_kavling || '-'
            },
            data2: {
                id_tipe: item.id_tipe || '-',
                no_tipe_rumah: item.id_tipe || '-',
                tipe_rumah: item.id_tipe || '-'
            }
        };
    }

    function openSiteplanUrgentItem(key) {
        const item = siteplanUrgentItems[key];
        if (!item) {
            return;
        }

        toggleSiteplanUrgentPanel(false);

        if (item.type === 'tagihan') {
            return openSiteplanKeuanganFromUrgent(item);
        }

        if (item.type === 'cashout_subkon') {
            return openSiteplanCashoutSubkonFromUrgent(item);
        }

        if (item.id_notif && typeof handleNotificationClick === 'function') {
            return handleNotificationClick(item.id_notif, item.id_kavling, item.type);
        }

        return openSiteplanKavlingFromNotification(item.id_kavling);
    }

    function openSiteplanKeuanganFromUrgent(item) {
        const sh = findSiteplanKavlingAttrs(item.id_kavling) || buildMinimalSiteplanShape(item);
        if (!sh.data || !sh.data.id_mkdt) {
            return openSiteplanKavlingFromNotification(item.id_kavling);
        }

        if (typeof open_keuangan === 'function') {
            return open_keuangan(sh, 3, item.id_kavling);
        }

        return openSiteplanKavlingFromNotification(item.id_kavling);
    }

    function openSiteplanCashoutSubkonFromUrgent(item) {
        if (typeof openCOSubkon !== 'function') {
            return openSiteplanKavlingFromNotification(item.id_kavling);
        }

        return openCOSubkon({
            id_proyek: dt_proyek.id_proyek,
            id_cashout_subkon: item.id_cashout_subkon,
            id_cashout_subkon_detail: item.id_cashout_subkon_detail,
            id_kavlings: [String(item.id_kavling)],
            selected_kavlings: [{
                id_kavling: item.id_kavling,
                nama_jalan: item.nama_jalan || '-',
                no_kavling: item.no_kavling || '-'
            }]
        });
    }

    function openSiteplanKavlingFromNotification(id_kavling) {
        const sh = findSiteplanKavlingAttrs(id_kavling);
        if (sh && typeof detail_kavling === 'function') {
            hapus_seleksi();
            editdtt.push(sh);
            drawBorderEdit(sh);
            return detail_kavling(sh, id_kavling);
        }

        return swal('warning', 'Data kavling belum siap', 'Silakan buka detail kavling langsung dari siteplan.');
    }

    function getPendingSiteplanUrgentAction() {
        const params = new URLSearchParams(window.location.search || '');
        const target = params.get('urgent_action');
        if (!target) {
            return null;
        }

        return {
            type: target,
            action_target: target,
            id_proyek: parseInt(params.get('id_proyek') || dt_proyek.id_proyek || 0, 10),
            id_kavling: parseInt(params.get('id_kavling') || 0, 10),
            id_mkdt: parseInt(params.get('id_mkdt') || 0, 10),
            id_keuangan: parseInt(params.get('id_keuangan') || 0, 10),
            id_cashout_subkon: parseInt(params.get('id_cashout_subkon') || 0, 10),
            id_cashout_subkon_detail: parseInt(params.get('id_cashout_subkon_detail') || 0, 10),
            nama_proyek: dt_proyek.nama_proyek
        };
    }

    function handlePendingSiteplanUrgentAction() {
        if (pendingSiteplanUrgentActionConsumed) {
            return;
        }

        const item = getPendingSiteplanUrgentAction();
        if (!item) {
            return;
        }

        pendingSiteplanUrgentActionConsumed = true;
        setTimeout(function() {
            if (item.action_target === 'tagihan' || item.type === 'tagihan') {
                openSiteplanKeuanganFromUrgent(item);
                return;
            }

            if (item.action_target === 'cashout_subkon' || item.type === 'cashout_subkon') {
                openSiteplanCashoutSubkonFromUrgent(item);
                return;
            }

            openSiteplanKavlingFromNotification(item.id_kavling);
        }, 300);
    }

    function getPendingSiteplanTiketAction() {
        const params = new URLSearchParams(window.location.search || '');
        const idTiket = params.get('show_tiket');
        const refType = params.get('ref_type');
        const refId = params.get('ref_id');

        if (!idTiket || !['kavling', 'others'].includes(refType) || !refId) {
            return null;
        }

        return {
            idTiket: idTiket,
            refType: refType,
            refId: refId,
            targetClusterId: params.get('target_cluster_id')
        };
    }

    let pendingSiteplanTiketActionConsumed = false;
    function handlePendingSiteplanTiketAction() {
        if (pendingSiteplanTiketActionConsumed) {
            return;
        }

        const action = getPendingSiteplanTiketAction();
        if (!action) {
            return;
        }

        setTimeout(function() {
            if (pendingSiteplanTiketActionConsumed) {
                return;
            }

            const node = findSiteplanLocationNode(action.refType, action.refId);
            const sh = node && node.attrs ? node.attrs : null;
            if (!sh) {
                return;
            }

            pendingSiteplanTiketActionConsumed = true;
            if (sh) {
                if (typeof hapus_seleksi === 'function') hapus_seleksi();
                editdtt.push(sh);
                if (typeof drawBorderEdit === 'function') drawBorderEdit(sh);
                focusSiteplanLocation(node);
            }

        }, 600);
    }

    function openSiteplanKeuanganFromNotification(id_kavling) {
        const sh = findSiteplanKavlingAttrs(id_kavling);
        if (sh && sh.data && sh.data.id_mkdt && typeof open_keuangan === 'function') {
            hapus_seleksi();
            editdtt.push(sh);
            drawBorderEdit(sh);
            return open_keuangan(sh, 3, id_kavling);
        }

        return openSiteplanKavlingFromNotification(id_kavling);
    }

    function cek_jatuh_tempo(x = false) {
        let arr = `<tr><td colspan='6'> Tidak ada Data</td></tr>`;

        $.ajax({
            type: "post",
            url: base_url + 'tagihan/jatuhtempo',
            data: {
                [csrfName]: csrfHash,
                id_proyek: dt_proyek.id_proyek
            },
            dataType: "json",
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(r) {
                $("#loading").addClass("hidden");
                if (r.length > 0) {
                    arr = ''
                    let n = 1
                    var groupedData = {};

                    $.each(r, function(i, v) {
                        if (!groupedData[v.id_mkdt]) {
                            // Jika id_mkdt belum ada, buat objek baru
                            groupedData[v.id_mkdt] = {
                                nama_konsumen: v.nama_konsumen,
                                no_kavling: v.no_kavling,
                                nama_cluster: v.nama_cluster,
                                nama_jalan: v.nama_jalan,
                                nama_proyek: v.nama_proyek,
                                id_tipe: v.id_tipe,
                                status_mkdt: v.status_mkdt,
                                is_lunas: v.is_lunas,
                                tagihan_list: [] // Tempat menampung banyak tagihan
                            };
                        }
                        // Masukkan tagihan ke dalam list
                        groupedData[v.id_mkdt].tagihan_list.push({
                            berita: v.berita_acara,
                            nominal: v.nominal,
                            tgl: v.jatuh_tempo_tgl
                        });
                    });
                    var html = "";
                    var no = 1;

                    $.each(groupedData, function(id, item) {
                        var tagihanHtml = "";

                        // Build tampilan list tagihan di dalam satu kolom
                        $.each(item.tagihan_list, function(idx, tg) {
                            // Format nominal ke rupiah sederhana
                            let formattedNominal = new Intl.NumberFormat('id-ID').format(tg.nominal);

                            tagihanHtml += `
                                <div style="border-bottom: 1px solid #eee; margin-bottom: 5px; padding-bottom: 5px;">
                                    <strong>${tg.berita}</strong>: Rp ${formattedNominal} <br>
                                    <small class="text-muted">Tempo: ${tg.tgl}</small>
                                </div>`;
                        });
                        let sh = {
                            data: {
                                id_mkdt: id,
                                nama_proyek: item.nama_proyek,
                                nama_jalan: item.nama_jalan,
                                no_kavling: item.no_kavling
                            },
                            data2: {
                                no_tipe_rumah: item.id_tipe,
                                tipe_rumah: item.id_tipe
                            }
                        };
                        let shString = JSON.stringify(sh).replace(/"/g, '&quot;');
                        var btn = `<button class="btn btn-outline-primary btn-sm"
                                    onclick="if(confirm('Apakah Anda yakin ingin melakukan pembayaran?')) { $('.modal').modal('hide'); open_keuangan(${shString}, 3, 0); }">
                                    <i class="fas fa-receipt"></i> Bayar
                                </button>`

                        html += `
                            <tr>
                                <td class="text-center">${no++}</td>
                                <td>
                                    <strong>${item.nama_konsumen}</strong>
                                    ${item.status_mkdt == 'Batal' ? '<span class="badge badge-danger">Batal</span>' : ''}
                                    ${item.is_lunas == '1' ? '<span class="badge badge-success">Lunas</span>' : ''}
                                    <br>
                                    <small>${item.nama_jalan} No. ${item.no_kavling}: Tipe ${item.id_tipe}</small>
                                </td>
                                <td>${tagihanHtml}</td>
                                <td>${btn}</td>
                            </tr>`;
                    });

                    // 3. Masukkan ke dalam tbody
                    $("#list-jatuh-tempo-here").html(html);
                }
                // $("#list-jatuh-tempo-here").html(arr)
                $("#modal-list-jatuh-tempo").modal();

            },
            error: function() {
                $("#loading").addClass("hidden");

            }
        });

    }

    function terima_batal() {

        let sh = editdtt[0],
            id_kavling = sh.id.substr(3);
        if (sh.data.tipe != "kavling") {
            Swal.fire({
                //
                icon: 'error',
                title: "Tidak ada kavling terpilih ",
                showConfirmButton: true,
                // //timer: 1500
            })
            return;
        }
        if (!sh.data.id_mkdt) {
            Swal.fire({
                //
                icon: 'error',
                title: "Belum ada data konsumen di kavling: <br>" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
                showConfirmButton: false,
                // ////timer: 1500
            })
            return;
        }
        // if (sh.data.is_batal == '0') {
        //     Swal.fire({
        //         //
        //         icon: 'error',
        //         title: "Belum ada data surat batal dari MKDT",
        //         showConfirmButton: false,
        //         // //timer: 1500
        //     })
        //     return;
        // }
        $("#fm-batal_booking")[0].reset();
        setBatalPerluRefund(0);
        $("#last_update-batal_mkdt").html("Dibatalkan oleh: -  Pada: -")

        $("#batal-id_kavling").val(id_kavling);
        $("#batal-id_mkdt").val(sh.data.id_mkdt);

        const batalData2 = sh.data2 || {};
        const batalNoTipe = batalData2.no_tipe_rumah ? String(batalData2.no_tipe_rumah).trim() : '';
        const batalTipeRumah = batalData2.tipe_rumah ? String(batalData2.tipe_rumah).trim() : '';
        const batalTipeManual = batalData2.tipe_manual ? String(batalData2.tipe_manual).trim() : '';
        const batalTipeLabel = (batalNoTipe || batalTipeRumah)
            ? ((batalNoTipe || '-') + " (" + (batalTipeRumah || '-') + ")")
            : ("Tipe: Belum ditetapkan" + (batalTipeManual ? " — Rencana: " + $('<div>').text(batalTipeManual).html() : ""));
        $(".label_alamat").html(dt_proyek.nama_proyek + "<br/>" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "<br/>" + batalTipeLabel + "<br/>");

        $.ajax({
            url: base_url + 'mkdt/batal_mkdt',
            type: 'post',
            data: {
                [csrfName]: csrfHash,
                id_mkdt: sh.data.id_mkdt,
                id_hargajual: sh.data2.id_hargajual,
                id_kavling: id_kavling
            },
            dataType: 'json',
            beforeSend: function() {
                $("#loading").removeClass("hidden");
            },
            success: function(x) {
                let mkdt = x.data,
                    sb = x.sudah_bayar,
                    tb = x.total_biaya
                $.each(mkdt, function(k, v) {
                    $("#batal-" + k).val(v).change().keyup()
                })
                setBatalPerluRefund(mkdt.perlu_refund);

                let src = not_found
                //load ktp npwp
                if (mkdt.surat_batal_access_url != null) {
                    src = mkdt.surat_batal_access_url
                }

                $("#list-file_surat_batal").prop("href", resolveFileHref(src))

                $("#last_update-batal_mkdt").html("Dibatalkan oleh: " + mkdt.mkdt_batal_oleh_u + " Pada: " + format_datetime(mkdt.mkdt_batal_tgl))

                $("#batal-total_biaya_um").val(tb.uang_muka).keyup()
                $("#batal-total_biaya_bb").val(tb.biaya_biaya).keyup()

                $("#batal-sudah_bayar_um").val(sb.uang_muka).keyup()
                $("#batal-sudah_bayar_bb").val(sb.biaya_biaya).keyup()

                $("#batal-sisa_tagihan_um").val(tb.uang_muka - sb.biaya_biaya).keyup()
                $("#batal-sisa_tagihan_bb").val(tb.biaya_biaya - sb.biaya_biaya).keyup()

                // $("#batal-persentase_bayar_tagihan_bb").val(tb.biaya_biaya - sb.biaya_biaya).keyup()
                // $("#batal-persentase_bayar_tagihan_um").val(tb.biaya_biaya - sb.biaya_biaya).keyup()


                $('#modal-batal').modal({
                    backdrop: 'static',
                    keyboard: false
                });
                $("#loading").addClass("hidden");
            },
            error: function(e) {
                Swal.fire({
                    //
                    icon: 'error',
                    title: "Token tidak valid, muat ulang halaman",
                    showConfirmButton: true,
                    // //timer: 1500
                }).then(function() {
                    location.reload();
                })
            }
        });
    }



    /*************************** cashout subkon ***************************/




    /*************************** End of cashout subkon ***************************/

    $(document).keydown(function(event) {
        if (event.key === 'Escape') {
            if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.close === 'function') {
                window.SiteplanQuickDetail.close();
            }
            if (typeof window.isExportCropModeActive === 'function' && window.isExportCropModeActive()) {
                cancelExportCropSelection();
                return;
            }
            if (typeof window.isRequestKavlingCanvasPickActive === 'function' && window.isRequestKavlingCanvasPickActive()
                && typeof window.cancelRequestKavlingCanvasPick === 'function') {
                window.cancelRequestKavlingCanvasPick();
                return;
            }
            if (typeof window.isTargetKerjaCanvasPickActive === 'function' && window.isTargetKerjaCanvasPickActive()) {
                if (typeof window.cancelTargetKerjaCanvasPick === 'function') {
                    window.cancelTargetKerjaCanvasPick();
                }
                return;
            }
            if (typeof window.isPlanningArahPickActive === 'function' && window.isPlanningArahPickActive()) {
                if (typeof window.cancelPlanningArahPick === 'function') {
                    window.cancelPlanningArahPick();
                }
                return;
            }
            if (typeof window.isProduksiSegmentPickActive === 'function' && window.isProduksiSegmentPickActive()) {
                if (typeof window.cancelProduksiSegmentPick === 'function') {
                    window.cancelProduksiSegmentPick(false);
                }
                return;
            }
            hapus_seleksi()
        }
    });


    $("#dt-listrik_jenis").change(function() {
        if (this.value == "PLN") {
            $("#dt-listrik-pln-input-form").removeClass("hidden");
            $("#dt-listrik_disediakan").addClass("hidden");
        } else {
            $("#dt-listrik-pln-input-form").addClass("hidden");
            $("#dt-listrik_disediakan").removeClass("hidden");
        }
    });
    $("#dt-air_jenis").change(function() {
        if (this.value == "Air Tanah") {
            $("#dt-air_tanah-input_form").removeClass("hidden");
            $("#dt-air_komunal-input_form").addClass("hidden");
            $("#dt-air_pdam-input_form").addClass("hidden");
        } else if (this.value == "Komunal Warga") {
            $("#dt-air_tanah-input_form").addClass("hidden");
            $("#dt-air_komunal-input_form").removeClass("hidden");
            $("#dt-air_pdam-input_form").addClass("hidden");
        } else {
            $("#dt-air_tanah-input_form").addClass("hidden");
            $("#dt-air_komunal-input_form").addClass("hidden");
            $("#dt-air_pdam-input_form").removeClass("hidden");
        }
    });

    let pendingNotificationDeepLinkConsumed = false;
    window.handlePendingNotificationDeepLink = function() {
        if (pendingNotificationDeepLinkConsumed) return;
        pendingNotificationDeepLinkConsumed = true;
        
        const params = new URLSearchParams(window.location.search);
        const id_kavling = params.get('id_kavling');
        const tab = params.get('tab');
        
        if (id_kavling) {
            setTimeout(function() {
                const sh = findSiteplanKavlingAttrs(id_kavling);
                if (sh && typeof detail_kavling === 'function') {
                    hapus_seleksi();
                    editdtt.push(sh);
                    drawBorderEdit(sh);

                    const $modalDetail = $('#modal_detail');
                    $modalDetail.off('shown.bs.modal.notifDeepLink');

                    if (tab) {
                        $modalDetail.one('shown.bs.modal.notifDeepLink', function() {
                            if (typeof dr === 'undefined' || !dr) return;

                            const normalizedTab = tab === 'pajak' ? 'legal' : tab;
                            const hasFinanceRedesign = $('#detailFinanceAccordion').length > 0
                                || $('#dt-tagihan-tab').closest('.nav-item').hasClass('detail-legacy-hidden');
                            let tabTarget = $();

                            if (hasFinanceRedesign && (tab === 'tagihan' || tab === 'keuangan' || tab === 'cashout')) {
                                tabTarget = $modalDetail.find(
                                    '.nav-tabs a[href="#dtt-hj"], .nav-pills a[href="#dtt-hj"]'
                                ).first();
                            } else {
                                tabTarget = $modalDetail.find(
                                    '.nav-tabs a[href="#dt-' + normalizedTab + '"], .nav-pills a[href="#dt-' + normalizedTab + '"]'
                                ).first();
                                if (!tabTarget.length) {
                                    tabTarget = $modalDetail.find(
                                        '.nav-tabs a[href="#detail-panel-' + normalizedTab + '"], .nav-pills a[href="#detail-panel-' + normalizedTab + '"]'
                                    ).first();
                                }
                            }

                            const openDeepLinkAccordion = function() {
                                if ((tab === 'pajak' || tab === 'legal') && $('#detail-legal-pajak').length) {
                                    $('#detail-legal-pajak').collapse('show');
                                } else if ((tab === 'tagihan' || tab === 'keuangan') && $('#detail-finance-tagihan').length) {
                                    $('#detail-finance-tagihan').collapse('show');
                                } else if (tab === 'cashout' && $('#detail-finance-flow').length) {
                                    $('#detail-finance-flow').collapse('show');
                                }
                            };

                            if (tabTarget.length) {
                                const $navList = tabTarget.closest('.nav-tabs, .nav-pills');
                                $navList.find('.nav-link').not(tabTarget).attr('aria-selected', 'false');

                                if (tabTarget.hasClass('active')) {
                                    tabTarget.attr('aria-selected', 'true');
                                    openDeepLinkAccordion();
                                } else {
                                    tabTarget.off('shown.bs.tab.notifDeepLink').one('shown.bs.tab.notifDeepLink', function() {
                                        $navList.find('.nav-link').not(tabTarget).removeClass('active').attr('aria-selected', 'false');
                                        tabTarget.attr('aria-selected', 'true');
                                        openDeepLinkAccordion();
                                    });
                                    tabTarget.tab('show');
                                }
                            } else {
                                openDeepLinkAccordion();
                            }
                        });
                    }

                    detail_kavling(sh, id_kavling);
                }
            }, 300);
        }
    };

    let pendingTargetKerjaDeepLinkConsumed = false;
    window.handlePendingTargetKerjaDeepLink = function() {
        if (pendingTargetKerjaDeepLinkConsumed) return;

        const params = new URLSearchParams(window.location.search);
        const targetKerjaId = params.get('target_kerja');
        if (!targetKerjaId) {
            pendingTargetKerjaDeepLinkConsumed = true;
            return;
        }

        if (typeof window.openTargetKerjaFromDeepLink === 'function') {
            pendingTargetKerjaDeepLinkConsumed = true;
            setTimeout(function() {
                window.openTargetKerjaFromDeepLink(targetKerjaId);
            }, 250);
        }
    };
