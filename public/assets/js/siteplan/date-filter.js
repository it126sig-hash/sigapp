(function(root, factory) {
    const api = factory();

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    }

    root.SiteplanDateFilter = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function() {
    'use strict';

    const registry = [];
    const registryMap = Object.create(null);

    let activeState = {
        key: '',
        startYm: '',
        endYm: ''
    };

    function normalizeYm(value) {
        if (value === null || value === undefined) {
            return '';
        }

        const raw = String(value).trim();
        if (!raw || raw.toLowerCase() === 'null' || raw.toLowerCase() === 'undefined') {
            return '';
        }

        const match = raw.match(/^(\d{4})-(\d{2})(?:-\d{2})?(?:[T\s].*)?$/);
        if (!match) {
            return '';
        }

        const year = Number(match[1]);
        const month = Number(match[2]);
        if (!Number.isInteger(year) || year < 1900 || !Number.isInteger(month) || month < 1 || month > 12) {
            return '';
        }

        return match[1] + '-' + match[2];
    }

    function extractYm(rawDate) {
        if (rawDate === null || rawDate === undefined) {
            return '';
        }

        const raw = String(rawDate).trim();
        if (!raw || raw.toLowerCase() === 'null' || raw.indexOf('0000-00-00') === 0 || raw.indexOf('0000-') === 0) {
            return '';
        }

        return normalizeYm(raw);
    }

    function register(definition) {
        if (!definition || typeof definition !== 'object') {
            return api;
        }

        const key = String(definition.key || '').trim();
        if (!key || typeof definition.getDates !== 'function') {
            return api;
        }

        const entry = {
            key: key,
            label: String(definition.label || key).trim() || key,
            getDates: definition.getDates
        };

        if (Object.prototype.hasOwnProperty.call(registryMap, key)) {
            const idx = registry.findIndex(function(item) {
                return item.key === key;
            });
            if (idx !== -1) {
                registry[idx] = entry;
            }
        } else {
            registry.push(entry);
        }

        registryMap[key] = entry;
        return api;
    }

    function getTypes() {
        return registry.map(function(item) {
            return {
                key: item.key,
                label: item.label
            };
        });
    }

    function isActive() {
        return Boolean(
            activeState.key
            && Object.prototype.hasOwnProperty.call(registryMap, activeState.key)
            && (activeState.startYm || activeState.endYm)
        );
    }

    function getActive() {
        const def = Object.prototype.hasOwnProperty.call(registryMap, activeState.key)
            ? registryMap[activeState.key]
            : null;

        return {
            key: activeState.key,
            label: def ? def.label : '',
            startYm: activeState.startYm,
            endYm: activeState.endYm,
            active: isActive()
        };
    }

    function setActive(key, startYm, endYm) {
        const normKey = key === null || key === undefined ? '' : String(key).trim();
        let start = normalizeYm(startYm);
        let end = normalizeYm(endYm);

        if (start && end && start > end) {
            const swapped = start;
            start = end;
            end = swapped;
        }

        activeState = {
            key: normKey,
            startYm: start,
            endYm: end
        };

        return getActive();
    }

    function clear() {
        activeState = {
            key: '',
            startYm: '',
            endYm: ''
        };

        return getActive();
    }

    function matches(row) {
        if (!isActive()) {
            return true;
        }

        if (!row || typeof row !== 'object') {
            return false;
        }

        const def = registryMap[activeState.key];
        if (!def) {
            return true;
        }

        const rawDates = def.getDates(row);
        const candidates = Array.isArray(rawDates) ? rawDates : [rawDates];

        for (let i = 0; i < candidates.length; i++) {
            const ym = extractYm(candidates[i]);
            if (!ym) {
                continue;
            }
            if (activeState.startYm && ym < activeState.startYm) {
                continue;
            }
            if (activeState.endYm && ym > activeState.endYm) {
                continue;
            }
            return true;
        }

        return false;
    }

    const api = {
        register: register,
        getTypes: getTypes,
        setActive: setActive,
        clear: clear,
        isActive: isActive,
        getActive: getActive,
        matches: matches
    };

    register({
        key: 'akad',
        label: 'Akad',
        getDates: function(row) {
            return [row.akad_tgl, row.akad_indent_tgl];
        }
    });

    register({
        key: 'booking',
        label: 'Booking',
        getDates: function(row) {
            return [row.booking_tgl];
        }
    });

    register({
        key: 'turun_pembangunan',
        label: 'Turun Pembangunan',
        getDates: function(row) {
            return [row.perintah_bangun_tgl];
        }
    });

    register({
        key: 'pembangunan',
        label: 'Pembangunan',
        getDates: function(row) {
            return [row.tanggal_pembangunan];
        }
    });

    register({
        key: 'selesai_pembangunan',
        label: 'Selesai Pembangunan',
        getDates: function(row) {
            return [row.tanggal_selesai_pembangunan];
        }
    });

    return api;
});
