(function (window, document) {
    'use strict';

    const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const CARD_ID = 'siteplan-quick-detail-card';

    const state = {
        isOpen: false,
        idKavling: 0,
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
        const titleMain = k.nama_cluster
            ? k.nama_cluster + ' ' + noKav
            : (k.nama_jalan ? k.nama_jalan + ' • ' + noKav : noKav);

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

        cardEl.innerHTML = `
            ${headerHtml}
            <div class="sqd-body">
                ${metricsHtml}
                ${targetHtml}
                ${masalahHtml}
            </div>
        `;
    }

    function positionCard(shapeNode) {
        const cardEl = getCardEl();
        const parentEl = getStageParentEl();
        if (!cardEl || !parentEl) return;

        if (window.innerWidth < 768) {
            cardEl.style.left = '';
            cardEl.style.top = '';
            return;
        }

        const parentWidth = parentEl.clientWidth;
        const parentHeight = parentEl.clientHeight;
        if (!parentWidth || !parentHeight) return;

        const cardWidth = cardEl.offsetWidth || 344;
        const cardHeight = cardEl.offsetHeight || 300;
        const edgePad = 12;
        const gap = 14;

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

        let targetLeft = edgePad;
        let targetTop = edgePad;

        if (shapeNode && typeof shapeNode.getClientRect === 'function') {
            const shapeRect = shapeNode.getClientRect({ skipShadow: true });
            const holderEl = document.getElementById('konva-holder');
            let offsetX = 0;
            let offsetY = 0;
            if (holderEl) {
                const holderRect = holderEl.getBoundingClientRect();
                offsetX = holderRect.left - parentRect.left;
                offsetY = holderRect.top - parentRect.top;
            }

            const sLeft = shapeRect.x + offsetX;
            const sTop = shapeRect.y + offsetY;
            const sRight = sLeft + shapeRect.width;

            // Prefer right of shape; fallback to left; finally clamp
            if (sRight + gap + cardWidth <= parentWidth - edgePad) {
                targetLeft = sRight + gap;
            } else if (sLeft - gap - cardWidth >= edgePad) {
                targetLeft = sLeft - gap - cardWidth;
            } else {
                targetLeft = sRight + gap;
            }

            targetTop = sTop - 8;
        }

        const maxLeft = Math.max(edgePad, parentWidth - cardWidth - edgePad);
        const maxTop = Math.max(edgePad, parentHeight - cardHeight - bottomClearance);

        const clampedLeft = Math.round(Math.max(edgePad, Math.min(maxLeft, targetLeft)));
        const clampedTop = Math.round(Math.max(edgePad, Math.min(maxTop, targetTop)));

        cardEl.style.left = clampedLeft + 'px';
        cardEl.style.top = clampedTop + 'px';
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
                if (seq !== state.requestSeq || !state.isOpen || state.idKavling !== idKavling) {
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
                if (seq !== state.requestSeq || !state.isOpen || state.idKavling !== idKavling) {
                    return;
                }
                const cardEl = getCardEl();
                if (!cardEl) return;

                const instantData = buildInstantDataFromShape(state.shapeAttrs, idKavling);
                cardEl.innerHTML = renderHeaderHtml(instantData.kavling) + renderErrorBodyHtml('Gagal memuat ringkasan kavling.');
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
                if (state.isOpen && state.idKavling > 0) {
                    const instantData = buildInstantDataFromShape(state.shapeAttrs, state.idKavling);
                    cardEl.innerHTML = renderHeaderHtml(instantData.kavling) + renderSkeletonBodyHtml();
                    fetchQuickDetail(state.idKavling);
                }
                return;
            }

            if (action === 'detail') {
                const shapeAttrs = state.shapeAttrs;
                const kavId = state.idKavling;
                close();
                if (kavId > 0 && typeof window.detail_kavling === 'function') {
                    window.detail_kavling(shapeAttrs, kavId);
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
        state.idKavling = resolvedId;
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

    function close() {
        abortPendingRequest();
        state.requestSeq += 1;
        state.isOpen = false;
        state.idKavling = 0;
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
        if (!state.isOpen || state.idKavling <= 0) return;
        fetchQuickDetail(state.idKavling);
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
        close: close,
        refreshIfOpen: refreshIfOpen,
        isOpen: isOpen,
    };
})(window, document);
