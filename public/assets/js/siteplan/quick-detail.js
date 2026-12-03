(function (window, document) {
    'use strict';

    const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const CARD_ID = 'siteplan-quick-detail-card';

    const state = {
        isOpen: false,
        mode: 'kavling',
        idKavling: 0,
        idOthers: 0,
        shapeNode: null,
        shapeAttrs: null,
        abortController: null,
        requestSeq: 0,
        lastPayload: null,
        bound: false,
    };

    function getCardEl() {
        return document.getElementById(CARD_ID);
    }

    function getStageParentEl() {
        return document.getElementById('stage-parent');
    }

    function getBaseUrl() {
        const raw = typeof base_url === 'string' && base_url !== ''
            ? base_url
            : (typeof window.base_url === 'string' && window.base_url !== '' ? window.base_url : '/');
        return raw.replace(/\/+$/, '') + '/';
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function isValidDateString(value) {
        if (value === null || value === undefined) return false;
        const text = String(value).trim();
        if (!text || text === '-' || text.startsWith('0000-00-00') || text.startsWith('1970-01-01')) {
            return false;
        }
        return true;
    }

    function formatIndoDate(value) {
        if (!isValidDateString(value)) return '';
        const text = String(value).trim();
        const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (isoMatch) {
            const year = parseInt(isoMatch[1], 10);
            const monthIdx = parseInt(isoMatch[2], 10) - 1;
            const day = parseInt(isoMatch[3], 10);
            if (monthIdx >= 0 && monthIdx < 12 && day >= 1 && day <= 31) {
                return day + ' ' + MONTHS_ID[monthIdx] + ' ' + year;
            }
        }
        const parsed = new Date(text);
        if (!Number.isNaN(parsed.getTime())) {
            return parsed.getDate() + ' ' + MONTHS_ID[parsed.getMonth()] + ' ' + parsed.getFullYear();
        }
        return text;
    }

    function clampPercent(value) {
        const num = Number(value);
        if (!Number.isFinite(num)) return 0;
        const clamped = Math.max(0, Math.min(100, num));
        return Math.round(clamped * 10) / 10;
    }

    function normalizeTone(tone) {
        const allowed = ['secondary', 'primary', 'info', 'warning', 'success', 'danger'];
        const clean = String(tone || '').trim().toLowerCase();
        return allowed.includes(clean) ? clean : 'secondary';
    }

    function resolvePriorityTone(priority) {
        const p = String(priority || '').trim().toLowerCase();
        if (p === 'urgent' || p === 'tinggi' || p === 'high' || p === 'critical') return 'danger';
        if (p === 'medium' || p === 'sedang') return 'warning';
        if (p === 'low' || p === 'rendah') return 'info';
        return 'secondary';
    }

    function resolveHasilAkadTone(hasilAkad) {
        if (!hasilAkad) return 'secondary';
        const key = String(hasilAkad.status_key || '').trim().toLowerCase();
        if (key === 'lunas' || key === 'cair_penuh' || key === 'selesai') return 'success';
        if (key === 'cair_sebagian' || key === 'parsial') return 'info';
        if (key === 'diajukan' || key === 'proses' || key === 'pengajuan') return 'primary';
        if (key === 'ditolak' || key === 'batal') return 'danger';
        return 'secondary';
    }

    function buildInstantDataFromShape(shapeAttrs, idKavling) {
        const attrs = shapeAttrs || {};
        const d = attrs.data || {};
        const d2 = attrs.data2 || {};

        let tipeDisplay = '';
        if (d2.tipe_manual) {
            tipeDisplay = String(d2.tipe_manual).trim();
        } else if (d2.no_tipe_rumah || d2.tipe_rumah) {
            tipeDisplay = [d2.no_tipe_rumah, d2.tipe_rumah].filter(Boolean).join(' ').trim();
        }

        const isBackfill = Number(d.is_selesai_backfill || 0) === 1;
        const backfillJenis = d.backfill_jenis_akad ? String(d.backfill_jenis_akad).trim() : '';

        let statusLabel = '';
        let statusTone = 'secondary';
        if (Number(d.is_batal || 0) === 1) {
            statusLabel = 'Batal';
            statusTone = 'danger';
        } else if (Number(d.akad || 0) === 1) {
            statusLabel = 'Akad AJB';
            statusTone = 'success';
        } else if (Number(d.akad_indent || 0) === 1) {
            statusLabel = 'Akad Indent';
            statusTone = 'primary';
        } else if (d2.status_mkdt) {
            statusLabel = String(d2.status_mkdt).trim();
            statusTone = 'primary';
        } else if (isBackfill) {
            statusLabel = backfillJenis ? 'Akad ' + backfillJenis + ' (Backfill)' : 'Selesai (Backfill)';
            statusTone = 'success';
        } else if (attrs.kategori) {
            statusLabel = String(attrs.kategori).trim();
            statusTone = 'secondary';
        }

        return {
            kavling: {
                id: idKavling,
                no_kavling: d.no_kavling || '',
                nama_cluster: '',
                nama_jalan: d.nama_jalan || '',
                tipe_display: tipeDisplay,
                lb: '',
                lt: '',
                luas_tanah: d.luas_tanah || '',
                nama_konsumen: d.nama_konsumen || '',
                status_info: statusLabel ? { label: statusLabel, tone: statusTone, date: null } : null,
                is_selesai_backfill: isBackfill,
                backfill_jenis_akad: backfillJenis || null,
            },
        };
    }

    function renderHeaderHtml(kavling) {
        const k = kavling || {};
        const noKav = k.no_kavling ? 'No ' + k.no_kavling : 'Kavling #' + (k.id || state.idKavling || '');
        const titleMain = k.nama_jalan ? k.nama_jalan  + noKav : noKav;

        const statusInfo = k.status_info || null;
        const statusBadgeHtml = statusInfo && statusInfo.label
            ? `<span class="sqd-badge sqd-badge--${normalizeTone(statusInfo.tone)}">${escapeHtml(statusInfo.label)}</span>`
            : '';

        const backfillJenis = k.backfill_jenis_akad ? String(k.backfill_jenis_akad).trim() : '';
        const showExtraBackfill = Boolean(
            k.is_selesai_backfill
            && backfillJenis
            && !(statusInfo && statusInfo.label && String(statusInfo.label).toLowerCase().includes('backfill'))
        );
        const backfillBadgeHtml = showExtraBackfill
            ? `<span class="sqd-badge sqd-badge--success">Backfill ${escapeHtml(backfillJenis)}</span>`
            : '';

        const subtitleParts = [];
        if (k.tipe_display) {
            subtitleParts.push('<strong>' + escapeHtml(k.tipe_display) + '</strong>');
        }
        const luasVal = k.lt || k.luas_tanah || '';
        if (luasVal !== '' && luasVal !== null && luasVal !== undefined) {
            const luasNum = String(luasVal).trim();
            if (luasNum && luasNum !== '-' && luasNum !== '0') {
                subtitleParts.push('(' + escapeHtml(luasNum) + ' m²)');
            }
        }
        if (k.nama_konsumen) {
            subtitleParts.push(escapeHtml(k.nama_konsumen));
        }

        const subtitleHtml = subtitleParts.length > 0
            ? `<p class="sqd-subtitle">${subtitleParts.join(' &middot; ')}</p>`
            : '';

        return `
            <header class="sqd-header">
                <div class="sqd-header-top">
                    <div class="sqd-title-wrap">
                        <span class="sqd-pin-icon" aria-hidden="true"><i class="fas fa-map-marker-alt"></i></span>
                        <div class="sqd-title-group">
                            <div class="sqd-title-line">
                                <h3 class="sqd-title">${escapeHtml(titleMain)}</h3>
                                ${statusBadgeHtml}
                                ${backfillBadgeHtml}
                            </div>
                            ${subtitleHtml}
                        </div>
                    </div>
                    <div class="sqd-actions">
                        <button type="button" class="sqd-icon-btn sqd-icon-btn--primary" data-sqd-action="detail" title="Lihat Detail Lengkap" aria-label="Lihat Detail Lengkap">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="sqd-icon-btn" data-sqd-action="close" title="Tutup" aria-label="Tutup Ringkasan">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </header>
        `;
    }

    function renderSkeletonBodyHtml() {
        return `
            <div class="sqd-body">
                <div class="sqd-skeleton" role="status" aria-label="Memuat ringkasan kavling">
                    <div class="sqd-skeleton-box"></div>
                    <div class="sqd-skeleton-box"></div>
                    <div class="sqd-skeleton-box"></div>
                </div>
            </div>
        `;
    }

    function renderErrorBodyHtml(message) {
        return `
            <div class="sqd-body">
                <div class="sqd-error" role="alert">
                    <span>${escapeHtml(message || 'Gagal memuat ringkasan kavling.')}</span>
                    <button type="button" class="sqd-retry-btn" data-sqd-action="retry">Muat Ulang</button>
                </div>
            </div>
        `;
    }

    function renderBangunanMetricHtml(bangunan) {
        const b = bangunan || {};
        const pct = clampPercent(b.progress_persen);
        const pbDate = formatIndoDate(b.perintah_bangun_tgl);
        let metaText = 'Belum ada perintah bangun';
        if (pbDate) {
            metaText = 'Perintah Bangun &bull; ' + escapeHtml(pbDate);
        } else if (b.perintah_bangun) {
            metaText = 'Perintah Bangun Aktif';
        }

        return `
            <div class="sqd-metric">
                <div class="sqd-metric-top">
                    <div class="sqd-metric-label-wrap">
                        <span class="sqd-metric-label">Bangunan</span>
                    </div>
                    <span class="sqd-metric-pct">${escapeHtml(pct)}%</span>
                </div>
                <progress class="sqd-progress sqd-progress--bangunan" max="100" value="${escapeHtml(pct)}" aria-label="Progress Bangunan ${escapeHtml(pct)}%"></progress>
                <div class="sqd-metric-meta">
                    <span>${metaText}</span>
                </div>
            </div>
        `;
    }

    function renderTagihanMetricHtml(tagihan) {
        const t = tagihan || {};
        const pct = clampPercent(t.persen);
        const isLunas = Boolean(t.is_lunas || t.mkdt_is_lunas);
        const lunasBadge = isLunas
            ? '<span class="sqd-badge sqd-badge--success">&#10003; Lunas</span>'
            : '';

        const jtDate = formatIndoDate(t.jatuh_tempo_terdekat_tgl);
        const isOverdue = Boolean(t.jatuh_tempo_is_overdue) && !isLunas;
        const overdueCount = Number(t.overdue_count || 0);

        let metaContent = '<span>Belum ada jatuh tempo</span>';
        if (jtDate) {
            const overdueHtml = isOverdue
                ? `<span class="sqd-overdue-tag">Overdue${overdueCount > 1 ? ' (' + escapeHtml(overdueCount) + ')' : ''}</span>`
                : '';
            metaContent = `<span>Jatuh tempo: ${escapeHtml(jtDate)}</span>${overdueHtml}`;
        } else if (isLunas) {
            metaContent = '<span>Tagihan lunas</span>';
        }

        return `
            <div class="sqd-metric">
                <div class="sqd-metric-top">
                    <div class="sqd-metric-label-wrap">
                        <span class="sqd-metric-label">Tagihan</span>
                        ${lunasBadge}
                    </div>
                    <span class="sqd-metric-pct">${escapeHtml(pct)}%</span>
                </div>
                <progress class="sqd-progress sqd-progress--tagihan" max="100" value="${escapeHtml(pct)}" aria-label="Progress Tagihan ${escapeHtml(pct)}%"></progress>
                <div class="sqd-metric-meta${isOverdue ? ' is-overdue' : ''}">
                    ${metaContent}
                </div>
            </div>
        `;
    }

    function renderHasilAkadMetricHtml(hasilAkad) {
        const ha = hasilAkad || {};
        const pct = clampPercent(ha.persen);
        const tone = resolveHasilAkadTone(ha);
        const statusBadge = ha.status_label
            ? `<span class="sqd-badge sqd-badge--${tone}">${escapeHtml(ha.status_label)}</span>`
            : '';

        const tglPengajuan = formatIndoDate(ha.tanggal_pengajuan);
        const tglCair = formatIndoDate(ha.tanggal_cair_terakhir);

        let metaText = 'Belum ada pengajuan';
        if (tglPengajuan) {
            metaText = 'Tgl. Pengajuan: ' + escapeHtml(tglPengajuan);
            if (tglCair) {
                metaText += ' &bull; Cair: ' + escapeHtml(tglCair);
            }
        } else if (tglCair) {
            metaText = 'Cair: ' + escapeHtml(tglCair);
        } else if (ha.is_kpr === false) {
            metaText = 'Transaksi non-KPR';
        }

        return `
            <div class="sqd-metric">
                <div class="sqd-metric-top">
                    <div class="sqd-metric-label-wrap">
                        <span class="sqd-metric-label">Hasil Akad</span>
                        ${statusBadge}
                    </div>
                    <span class="sqd-metric-pct">${escapeHtml(pct)}%</span>
                </div>
                <progress class="sqd-progress sqd-progress--akad" max="100" value="${escapeHtml(pct)}" aria-label="Progress Hasil Akad ${escapeHtml(pct)}%"></progress>
                <div class="sqd-metric-meta">
                    <span>${metaText}</span>
                </div>
            </div>
        `;
    }

    function renderTargetKerjaSectionHtml(targetKerja) {
        const tk = targetKerja || {};
        const count = Number(tk.count || 0);
        const items = Array.isArray(tk.items) ? tk.items : [];
        if (count <= 0 || items.length === 0) return '';

        const visibleItems = items.slice(0, 4);
        const itemsHtml = visibleItems.map(function (item) {
            const targetId = parseInt(item && item.id, 10) || 0;
            const name = item && item.nama_target ? item.nama_target : 'Target Kerja #' + targetId;
            const tgl = formatIndoDate(item && item.tanggal_target);
            const urgensi = item && item.urgensi ? String(item.urgensi).trim() : '';
            const urgensiTone = resolvePriorityTone(urgensi);
            const urgensiBadge = urgensi
                ? `<span class="sqd-badge sqd-badge--${urgensiTone}">${escapeHtml(urgensi)}</span>`
                : '';
            const dateHtml = tgl ? `<span class="sqd-item-date">Target: ${escapeHtml(tgl)}</span>` : '';

            return `
                <button type="button" class="sqd-item-btn" data-sqd-action="open-target" data-target-id="${escapeHtml(targetId)}">
                    <div class="sqd-item-row">
                        <span class="sqd-item-name">${escapeHtml(name)}</span>
                        ${urgensiBadge}
                    </div>
                    ${dateHtml}
                </button>
            `;
        }).join('');

        const moreCount = count - visibleItems.length;
        const moreHint = moreCount > 0
            ? `<div class="sqd-more-hint">+${escapeHtml(moreCount)} target lainnya</div>`
            : '';

        return `
            <section class="sqd-section" aria-label="Target Kerja">
                <div class="sqd-section-head">
                    <h4 class="sqd-section-title">
                        <i class="fas fa-tasks" aria-hidden="true"></i>
                        <span>Target Kerja (${escapeHtml(count)})</span>
                    </h4>
                </div>
                <div class="sqd-item-list">
                    ${itemsHtml}
                </div>
                ${moreHint}
            </section>
        `;
    }

    function renderTagMasalahSectionHtml(tagMasalah) {
        const tm = tagMasalah || {};
        const activeCount = Number(tm.active_count || 0);
        if (activeCount <= 0) return '';

        const highestPrio = tm.highest_prioritas ? String(tm.highest_prioritas).trim() : '';
        const highestBadge = highestPrio
            ? `<span class="sqd-badge sqd-badge--${resolvePriorityTone(highestPrio)}">${escapeHtml(highestPrio)}</span>`
            : '';

        const items = Array.isArray(tm.items) ? tm.items : [];
        const visibleItems = items.slice(0, 4);
        const itemsHtml = visibleItems.length > 0
            ? visibleItems.map(function (item) {
                const prio = item && item.prioritas ? String(item.prioritas).trim() : '';
                const status = item && item.status ? String(item.status).trim() : '';
                const tgl = formatIndoDate(item && item.tanggal_masalah);
                const desc = item && item.keterangan_ringkas ? item.keterangan_ringkas : 'Lihat detail tiket masalah';
                const badgeLabel = prio || status;
                const badgeHtml = badgeLabel
                    ? `<span class="sqd-badge sqd-badge--${resolvePriorityTone(prio || status)}">${escapeHtml(badgeLabel)}</span>`
                    : '';
                const metaParts = [];
                if (tgl) metaParts.push(escapeHtml(tgl));
                if (status && prio && status.toLowerCase() !== prio.toLowerCase()) {
                    metaParts.push(escapeHtml(status));
                }

                return `
                    <button type="button" class="sqd-item-btn" data-sqd-action="open-masalah">
                        <div class="sqd-item-row">
                            <span class="sqd-item-name">${escapeHtml(desc)}</span>
                            ${badgeHtml}
                        </div>
                        ${metaParts.length ? `<span class="sqd-item-date">${metaParts.join(' &bull; ')}</span>` : ''}
                    </button>
                `;
            }).join('')
            : `
                <button type="button" class="sqd-item-btn" data-sqd-action="open-masalah">
                    <div class="sqd-item-row">
                        <span class="sqd-item-name">Buka daftar tiket masalah kavling ini</span>
                        ${highestBadge}
                    </div>
                </button>
            `;

        const moreCount = activeCount - visibleItems.length;
        const moreHint = moreCount > 0 && visibleItems.length > 0
            ? `<div class="sqd-more-hint">+${escapeHtml(moreCount)} tiket lainnya</div>`
            : '';

        return `
            <section class="sqd-section sqd-section--masalah" aria-label="Tag Masalah">
                <div class="sqd-section-head">
                    <h4 class="sqd-section-title">
                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                        <span>Tag Masalah (${escapeHtml(activeCount)})</span>
                    </h4>
                    ${highestBadge}
                </div>
                <div class="sqd-item-list">
                    ${itemsHtml}
                </div>
                ${moreHint}
            </section>
        `;
    }

    function resolveCatatanDeptBadgeTone(dept) {
        const key = String(dept || '').trim().toLowerCase();
        if (key === 'produksi') return 'primary';
        if (key === 'keuangan') return 'success';
        if (key === 'mkdt') return 'info';
        if (key === 'legal') return 'warning';
        if (key === 'planning') return 'primary';
        return 'secondary';
    }

    function renderLatestNotesSectionHtml(latestNotes) {
        const deptOrder = ['produksi', 'keuangan', 'mkdt', 'legal', 'planning', 'promosi'];
        const deptFallbackLabels = {
            produksi: 'Produksi',
            keuangan: 'Keuangan',
            mkdt: 'MKDT',
            legal: 'Legal',
            planning: 'Planning',
            promosi: 'Promosi',
        };

        const map = (latestNotes && typeof latestNotes === 'object' && !Array.isArray(latestNotes))
            ? latestNotes
            : {};

        const orderedKeys = deptOrder.slice();
        Object.keys(map).forEach(function (key) {
            const norm = String(key || '').trim().toLowerCase();
            if (norm && !orderedKeys.includes(norm)) {
                orderedKeys.push(norm);
            }
        });

        const entries = [];
        orderedKeys.forEach(function (key) {
            const item = map[key];
            if (item && typeof item === 'object' && String(item.catatan || '').trim() !== '') {
                entries.push({ key: key, item: item });
            }
        });

        let bodyHtml = '';
        if (entries.length === 0) {
            bodyHtml = '<div class="sqd-catatan-empty">Belum ada catatan departemen.</div>';
        } else {
            const itemsHtml = entries.map(function (entry) {
                const key = entry.key;
                const note = entry.item;
                const deptLabel = note.departemen_label || deptFallbackLabels[key] || key.toUpperCase();
                const badgeTone = resolveCatatanDeptBadgeTone(key);
                const timeText = note.created_at_formatted || formatIndoDate(note.created_at) || '';
                const authorText = note.author_name || note.author_username || '';
                const rawText = String(note.catatan || '').trim();
                const snippet = rawText.length > 160 ? rawText.slice(0, 157) + '...' : rawText;

                return `
                    <div class="sqd-catatan-item" data-departemen="${escapeHtml(key)}">
                        <div class="sqd-catatan-top">
                            <span class="sqd-badge sqd-badge--${badgeTone}">${escapeHtml(deptLabel)}</span>
                            ${timeText ? `<span class="sqd-catatan-time">${escapeHtml(timeText)}</span>` : ''}
                        </div>
                        <div class="sqd-catatan-text" title="${escapeHtml(rawText)}">${escapeHtml(snippet)}</div>
                        ${authorText ? `<div class="sqd-catatan-author">Oleh: ${escapeHtml(authorText)}</div>` : ''}
                    </div>
                `;
            }).join('');

            bodyHtml = `<div class="sqd-catatan-list">${itemsHtml}</div>`;
        }

        const countBadge = entries.length > 0
            ? `<span class="sqd-badge sqd-badge--primary">${escapeHtml(entries.length)}</span>`
            : '';

        return `
            <section class="sqd-section sqd-section--catatan" aria-label="Catatan Terakhir Departemen">
                <div class="sqd-section-head">
                    <h4 class="sqd-section-title">
                        <i class="far fa-sticky-note" aria-hidden="true"></i>
                        <span>Catatan Terakhir Departemen</span>
                    </h4>
                    ${countBadge}
                </div>
                ${bodyHtml}
            </section>
        `;
    }

    function renderFullContent(data) {
        const cardEl = getCardEl();
        if (!cardEl) return;

        const headerHtml = renderHeaderHtml(data.kavling);
        const metricsHtml = `
            <div class="sqd-metrics">
                ${renderBangunanMetricHtml(data.bangunan)}
                ${renderTagihanMetricHtml(data.tagihan)}
                ${renderHasilAkadMetricHtml(data.hasil_akad)}
            </div>
        `;
        const targetHtml = renderTargetKerjaSectionHtml(data.target_kerja);
        const masalahHtml = renderTagMasalahSectionHtml(data.tag_masalah);
        const latestNotesHtml = renderLatestNotesSectionHtml(data.latest_notes);

        cardEl.innerHTML = `
            ${headerHtml}
            <div class="sqd-body">
                ${metricsHtml}
                ${targetHtml}
                ${masalahHtml}
                ${latestNotesHtml}
            </div>
        `;
    }

    function resolveRoleId() {
        if (typeof roleid !== 'undefined') return Number(roleid) || 0;
        if (typeof window.roleid !== 'undefined') return Number(window.roleid) || 0;
        return 0;
    }

    function canEditOthersJalan() {
        const rid = resolveRoleId();
        return (rid === 1 || rid === 7) && (typeof window.open_fotherproduksi === 'function' || typeof window.isi_data === 'function');
    }

    function normalizeOthersShapeAttrs(sh, idOthers) {
        const raw = (sh && typeof sh === 'object') ? sh : {};
        const rawData = (raw.data && typeof raw.data === 'object') ? raw.data : {};
        return Object.assign({}, raw, {
            id: raw.id || ('others' + idOthers),
            data: Object.assign({ id: idOthers, tipe: 'jalan' }, rawData),
        });
    }

    function buildInstantOthersData(sh, idOthers) {
        const attrs = sh || {};
        const d = attrs.data || {};
        return {
            id: idOthers,
            nama_jalan: d.nama_jalan || d.nama || ('Jalan #' + idOthers),
            nama_cluster: d.nama_cluster || '',
            progres: d.progres !== undefined && d.progres !== null ? d.progres : 0,
            planning_luas: d.planning_luas || '',
            produksi_luas: d.produksi_luas || '',
            produksi_keterangan: d.produksi_keterangan || '',
            segments: Array.isArray(d.segments) ? d.segments : [],
        };
    }

    function renderOthersHeaderHtml(jalan) {
        const j = jalan || {};
        const pct = clampPercent(j.progres);
        const titleMain = j.nama_jalan ? String(j.nama_jalan) : ('Jalan #' + (j.id || state.idOthers || ''));
        const badgeTone = pct >= 100 ? 'success' : (pct > 0 ? 'warning' : 'secondary');

        const subtitleParts = [];
        if (j.nama_cluster) {
            subtitleParts.push('<strong>' + escapeHtml(j.nama_cluster) + '</strong>');
        }
        if (j.planning_luas) {
            subtitleParts.push('Siteplan: ' + escapeHtml(j.planning_luas) + ' m²');
        }
        if (j.produksi_luas) {
            subtitleParts.push('Lapangan: ' + escapeHtml(j.produksi_luas) + ' m²');
        }
        const subtitleHtml = subtitleParts.length > 0
            ? `<p class="sqd-subtitle">${subtitleParts.join(' &middot; ')}</p>`
            : '';

        return `
            <header class="sqd-header">
                <div class="sqd-header-top">
                    <div class="sqd-title-wrap">
                        <span class="sqd-pin-icon" aria-hidden="true"><i class="fas fa-road"></i></span>
                        <div class="sqd-title-group">
                            <div class="sqd-title-line">
                                <h3 class="sqd-title">${escapeHtml(titleMain)}</h3>
                                <span class="sqd-badge sqd-badge--${badgeTone}">Progres Total: ${escapeHtml(pct)}%</span>
                            </div>
                            ${subtitleHtml}
                        </div>
                    </div>
                    <div class="sqd-actions">
                        <button type="button" class="sqd-icon-btn sqd-icon-btn--primary" data-sqd-action="detail" title="Lihat Detail Lengkap" aria-label="Lihat Detail Lengkap">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="sqd-icon-btn" data-sqd-action="close" title="Tutup" aria-label="Tutup Ringkasan">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </header>
        `;
    }

    function renderOthersBodyHtml(jalan, options) {
        const opts = options || {};
        const j = jalan || {};
        const segments = Array.isArray(j.segments) ? j.segments : [];
        const canEdit = canEditOthersJalan();

        let segmentsHtml = '';
        if (segments.length > 0) {
            const itemsHtml = segments.map(function (seg) {
                const start = Math.max(0, Math.min(100, Math.round(Number(seg.titik_awal) || 0)));
                const end = Math.max(0, Math.min(100, Math.round(Number(seg.titik_akhir) || 0)));
                const prog = clampPercent(seg.progres);
                const stateCls = prog >= 100 ? 'is-done' : (prog > 0 ? 'is-partial' : 'is-zero');
                const progCls = prog >= 100 ? 'sqd-progress--akad' : (prog > 0 ? 'sqd-progress--tagihan' : 'sqd-progress--bangunan');
                const namaSegmen = seg.nama_segmen ? String(seg.nama_segmen) : ('Segmen ' + start + '% - ' + end + '%');
                const jobPill = seg.jenis_pekerjaan
                    ? `<span class="sqd-jalan-job-pill">${escapeHtml(seg.jenis_pekerjaan)}</span>`
                    : '';
                const noteText = seg.keterangan ? String(seg.keterangan).trim() : '';
                const luasText = seg.produksi_luas ? String(seg.produksi_luas).trim() : '';

                return `
                    <div class="sqd-jalan-tahap-item ${stateCls}">
                        <div class="sqd-jalan-tahap-top">
                            <span class="sqd-jalan-tahap-name">${escapeHtml(namaSegmen)}</span>
                            <span class="sqd-jalan-tahap-pct">${escapeHtml(prog)}%</span>
                        </div>
                        <div class="sqd-jalan-tahap-pills">
                            <span class="sqd-jalan-range-pill">${escapeHtml(start)}% &ndash; ${escapeHtml(end)}%</span>
                            ${jobPill}
                        </div>
                        <progress class="sqd-progress ${progCls}" max="100" value="${escapeHtml(prog)}" aria-label="Progres ${escapeHtml(namaSegmen)} ${escapeHtml(prog)}%"></progress>
                        ${luasText ? `<div class="sqd-jalan-tahap-meta">Luas: ${escapeHtml(luasText)}</div>` : ''}
                        ${noteText ? `<div class="sqd-jalan-tahap-note">${escapeHtml(noteText)}</div>` : ''}
                    </div>
                `;
            }).join('');

            segmentsHtml = `<div class="sqd-jalan-tahap-list">${itemsHtml}</div>`;
        } else if (opts.isLoading) {
            segmentsHtml = `
                <div class="sqd-skeleton" role="status" aria-label="Memuat tahap jalan">
                    <div class="sqd-skeleton-box"></div>
                    <div class="sqd-skeleton-box"></div>
                </div>
            `;
        } else {
            const ketJalan = j.produksi_keterangan ? String(j.produksi_keterangan).trim() : '';
            segmentsHtml = `
                <div class="sqd-jalan-empty">
                    <div>Belum ada tahap / segmen progres jalan yang tercatat.</div>
                    ${ketJalan ? `<div class="sqd-jalan-general-note"><strong>Catatan Jalan:</strong> ${escapeHtml(ketJalan)}</div>` : ''}
                </div>
            `;
        }

        const errorBannerHtml = opts.errorMessage
            ? `
                <div class="sqd-error" role="alert">
                    <span>${escapeHtml(opts.errorMessage)}</span>
                    <button type="button" class="sqd-retry-btn" data-sqd-action="retry">Muat Ulang</button>
                </div>
            `
            : '';

        const editBtnHtml = canEdit
            ? `
                <button type="button" class="sqd-footer-btn sqd-footer-btn--primary" data-sqd-action="edit-others">
                    <i class="fas fa-edit" aria-hidden="true"></i>
                    <span>Isi / Ubah Data</span>
                </button>
            `
            : '';

        return `
            <div class="sqd-body">
                ${errorBannerHtml}
                <div class="sqd-jalan-section">
                    <div class="sqd-section-head">
                        <h4 class="sqd-section-title">
                            <i class="fas fa-layer-group" aria-hidden="true"></i>
                            <span>Tahap / Segmen (${escapeHtml(segments.length)})</span>
                        </h4>
                    </div>
                    ${segmentsHtml}
                </div>
                <div class="sqd-jalan-footer">
                    <button type="button" class="sqd-footer-btn sqd-footer-btn--secondary" data-sqd-action="detail">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                        <span>Lihat Detail</span>
                    </button>
                    ${editBtnHtml}
                </div>
            </div>
        `;
    }

    function renderOthersContent(jalan, options) {
        const cardEl = getCardEl();
        if (!cardEl) return;

        cardEl.innerHTML = renderOthersHeaderHtml(jalan) + renderOthersBodyHtml(jalan, options);
    }

    function positionCard() {
        const cardEl = getCardEl();
        const parentEl = getStageParentEl();
        if (!cardEl || !parentEl) return;

        if (window.innerWidth < 768) {
            cardEl.style.left = '';
            cardEl.style.top = '';
            cardEl.style.maxHeight = '';
            return;
        }

        const parentHeight = parentEl.clientHeight;
        const edgePad = 12;

        // Clear bottom dock if stage-parent reaches near viewport bottom
        const parentRect = parentEl.getBoundingClientRect();
        const dockEl = document.getElementById('menu_here');
        let bottomClearance = edgePad;
        if (dockEl && dockEl.offsetHeight > 0) {
            const dockRect = dockEl.getBoundingClientRect();
            const overlap = parentRect.bottom - dockRect.top;
            if (overlap > 0) {
                bottomClearance = Math.max(edgePad, overlap + 10);
            }
        }

        cardEl.style.left = edgePad + 'px';
        cardEl.style.top = edgePad + 'px';
        if (parentHeight > 0) {
            const availableHeight = Math.max(180, parentHeight - edgePad - bottomClearance);
            cardEl.style.maxHeight = Math.min(470, availableHeight) + 'px';
        } else {
            cardEl.style.maxHeight = '';
        }
    }

    function abortPendingRequest() {
        if (state.abortController) {
            try {
                state.abortController.abort();
            } catch (_) {
                // ignore abort errors
            }
            state.abortController = null;
        }
    }

    function fetchQuickDetail(idKavling) {
        abortPendingRequest();

        const seq = ++state.requestSeq;
        const controller = typeof AbortController === 'function' ? new AbortController() : null;
        state.abortController = controller;

        const url = getBaseUrl() + 'api/siteplan/quick-detail/' + encodeURIComponent(idKavling);
        const fetchOptions = {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        };
        if (controller) {
            fetchOptions.signal = controller.signal;
        }

        fetch(url, fetchOptions)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (json) {
                if (seq !== state.requestSeq || !state.isOpen || state.mode !== 'kavling' || state.idKavling !== idKavling) {
                    return;
                }
                if (!json || !json.success || !json.data) {
                    throw new Error((json && json.messages) || 'Data tidak tersedia.');
                }

                state.lastPayload = json.data;
                renderFullContent(json.data);
                positionCard(state.shapeNode);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                if (seq !== state.requestSeq || !state.isOpen || state.mode !== 'kavling' || state.idKavling !== idKavling) {
                    return;
                }
                const cardEl = getCardEl();
                if (!cardEl) return;

                const instantData = buildInstantDataFromShape(state.shapeAttrs, idKavling);
                cardEl.innerHTML = renderHeaderHtml(instantData.kavling) + renderErrorBodyHtml('Gagal memuat ringkasan kavling.');
                positionCard(state.shapeNode);
            });
    }

    function fetchOthersQuickDetail(idOthers) {
        abortPendingRequest();

        const seq = ++state.requestSeq;
        const controller = typeof AbortController === 'function' ? new AbortController() : null;
        state.abortController = controller;

        const bodyParams = new URLSearchParams();
        if (typeof window.csrfName === 'string' && window.csrfName && typeof window.csrfHash === 'string') {
            bodyParams.append(window.csrfName, window.csrfHash);
        }
        bodyParams.append('id_kavling', String(idOthers));
        bodyParams.append('history_limit', '5');
        bodyParams.append('history_offset', '0');

        const url = getBaseUrl() + 'siteplan/get_others';
        const fetchOptions = {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: bodyParams.toString(),
        };
        if (controller) {
            fetchOptions.signal = controller.signal;
        }

        fetch(url, fetchOptions)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (json) {
                if (json && json.token && typeof window.csrfHash !== 'undefined') {
                    window.csrfHash = json.token;
                }
                if (seq !== state.requestSeq || !state.isOpen || state.mode !== 'others' || state.idOthers !== idOthers) {
                    return;
                }
                if (!json || !Array.isArray(json.data) || !json.data[0]) {
                    throw new Error('Data jalan tidak tersedia.');
                }

                const jalan = json.data[0];
                state.lastPayload = jalan;
                renderOthersContent(jalan, { isLoading: false });
                positionCard(state.shapeNode);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                if (seq !== state.requestSeq || !state.isOpen || state.mode !== 'others' || state.idOthers !== idOthers) {
                    return;
                }
                const instantJalan = buildInstantOthersData(state.shapeAttrs, idOthers);
                renderOthersContent(instantJalan, {
                    isLoading: false,
                    errorMessage: 'Gagal memuat detail terbaru jalan.',
                });
                positionCard(state.shapeNode);
            });
    }

    function bindCardEvents() {
        if (state.bound) return;
        const cardEl = getCardEl();
        if (!cardEl) return;

        state.bound = true;

        // Isolate card pointer/wheel events from Konva stage behind/beside it
        ['pointerdown', 'mousedown', 'touchstart', 'wheel'].forEach(function (evtName) {
            cardEl.addEventListener(evtName, function (e) {
                e.stopPropagation();
            }, { passive: evtName !== 'wheel' });
        });

        cardEl.addEventListener('click', function (e) {
            e.stopPropagation();

            const btn = e.target && typeof e.target.closest === 'function'
                ? e.target.closest('[data-sqd-action]')
                : null;
            if (!btn) return;

            const action = btn.getAttribute('data-sqd-action');
            if (action === 'close') {
                close();
                return;
            }

            if (action === 'retry') {
                if (state.isOpen && state.mode === 'others' && state.idOthers > 0) {
                    const instantJalan = buildInstantOthersData(state.shapeAttrs, state.idOthers);
                    renderOthersContent(instantJalan, {
                        isLoading: !Array.isArray(instantJalan.segments) || instantJalan.segments.length === 0,
                    });
                    fetchOthersQuickDetail(state.idOthers);
                } else if (state.isOpen && state.idKavling > 0) {
                    const instantData = buildInstantDataFromShape(state.shapeAttrs, state.idKavling);
                    cardEl.innerHTML = renderHeaderHtml(instantData.kavling) + renderSkeletonBodyHtml();
                    fetchQuickDetail(state.idKavling);
                }
                return;
            }

            if (action === 'detail') {
                const mode = state.mode;
                const shapeAttrs = state.shapeAttrs;
                const kavId = state.idKavling;
                const othersId = state.idOthers;
                close();
                if (mode === 'others') {
                    if (othersId > 0 && typeof window.detail_others === 'function') {
                        window.detail_others(shapeAttrs, othersId);
                    }
                } else if (kavId > 0 && typeof window.detail_kavling === 'function') {
                    window.detail_kavling(shapeAttrs, kavId);
                }
                return;
            }

            if (action === 'edit-others') {
                const shapeAttrs = state.shapeAttrs;
                close();
                if (typeof window.open_fotherproduksi === 'function') {
                    window.open_fotherproduksi(shapeAttrs);
                } else if (typeof window.isi_data === 'function') {
                    window.isi_data();
                }
                return;
            }

            if (action === 'open-target') {
                const targetId = parseInt(btn.getAttribute('data-target-id') || '0', 10);
                close();
                if (window.SIGAPP_TARGET_KERJA && window.SIGAPP_TARGET_KERJA.actions) {
                    if (typeof window.SIGAPP_TARGET_KERJA.actions.openPanel === 'function') {
                        window.SIGAPP_TARGET_KERJA.actions.openPanel();
                    }
                    if (targetId > 0 && typeof window.SIGAPP_TARGET_KERJA.actions.openDetail === 'function') {
                        window.SIGAPP_TARGET_KERJA.actions.openDetail(targetId);
                    }
                }
                return;
            }

            if (action === 'open-masalah') {
                const kavId = state.idKavling;
                close();
                if (kavId > 0 && typeof window.openTiketMasalah === 'function') {
                    window.openTiketMasalah('kavling', kavId);
                }
            }
        });

        window.addEventListener('resize', function () {
            if (state.isOpen) {
                positionCard(state.shapeNode);
            }
        });
    }

    function openForShape(shapeNodeOrAttrs, maybeShapeAttrs, maybeIdKavling) {
        bindCardEvents();

        const cardEl = getCardEl();
        if (!cardEl) return false;

        let shapeNode = null;
        let shapeAttrs = null;
        let rawId = maybeIdKavling;

        if (shapeNodeOrAttrs && typeof shapeNodeOrAttrs.getClientRect === 'function') {
            shapeNode = shapeNodeOrAttrs;
            shapeAttrs = maybeShapeAttrs || shapeNodeOrAttrs.attrs || {};
        } else {
            shapeAttrs = shapeNodeOrAttrs || {};
            rawId = maybeShapeAttrs;
        }

        const resolvedId = parseInt(
            rawId
            || (shapeAttrs.data && shapeAttrs.data.id_kavling)
            || String(shapeAttrs.id || '').replace(/^kav/, ''),
            10
        );

        if (!Number.isFinite(resolvedId) || resolvedId <= 0) {
            close();
            return false;
        }

        state.isOpen = true;
        state.mode = 'kavling';
        state.idKavling = resolvedId;
        state.idOthers = 0;
        state.shapeNode = shapeNode;
        state.shapeAttrs = shapeAttrs;
        state.lastPayload = null;

        const instantData = buildInstantDataFromShape(shapeAttrs, resolvedId);
        cardEl.innerHTML = renderHeaderHtml(instantData.kavling) + renderSkeletonBodyHtml();
        cardEl.hidden = false;

        positionCard(shapeNode);
        fetchQuickDetail(resolvedId);
        return true;
    }

    function openForOthers(sh, idOthers) {
        bindCardEvents();

        const cardEl = getCardEl();
        if (!cardEl) return false;

        const rawId = idOthers
            || (sh && sh.data && sh.data.id)
            || (sh && String(sh.id || '').replace(/^others/, ''));
        const resolvedId = parseInt(rawId, 10);

        if (!Number.isFinite(resolvedId) || resolvedId <= 0) {
            close();
            return false;
        }

        const normalizedAttrs = normalizeOthersShapeAttrs(sh, resolvedId);

        state.isOpen = true;
        state.mode = 'others';
        state.idKavling = 0;
        state.idOthers = resolvedId;
        state.shapeNode = null;
        state.shapeAttrs = normalizedAttrs;
        state.lastPayload = null;

        const instantJalan = buildInstantOthersData(normalizedAttrs, resolvedId);
        renderOthersContent(instantJalan, {
            isLoading: !Array.isArray(instantJalan.segments) || instantJalan.segments.length === 0,
        });
        cardEl.hidden = false;

        positionCard(null);
        fetchOthersQuickDetail(resolvedId);
        return true;
    }

    function close() {
        abortPendingRequest();
        state.requestSeq += 1;
        state.isOpen = false;
        state.mode = 'kavling';
        state.idKavling = 0;
        state.idOthers = 0;
        state.shapeNode = null;
        state.shapeAttrs = null;
        state.lastPayload = null;

        const cardEl = getCardEl();
        if (cardEl) {
            cardEl.hidden = true;
            cardEl.innerHTML = '';
        }
    }

    function refreshIfOpen() {
        if (!state.isOpen) return;
        if (state.mode === 'others' && state.idOthers > 0) {
            fetchOthersQuickDetail(state.idOthers);
            return;
        }
        if (state.idKavling > 0) {
            fetchQuickDetail(state.idKavling);
        }
    }

    function isOpen() {
        return state.isOpen;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindCardEvents);
    } else {
        bindCardEvents();
    }

    window.SiteplanQuickDetail = {
        openForShape: openForShape,
        openForOthers: openForOthers,
        close: close,
        refreshIfOpen: refreshIfOpen,
        isOpen: isOpen,
    };
})(window, document);
