// ############################# pajak #################################
(function () {
    let currentPajakCashout = null;

    function escapePajakHtml(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[ch];
        });
    }

    function formatPajakRupiah(value) {
        const num = Number(value || 0);
        if (!Number.isFinite(num)) return 'Rp 0';
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function syncPajakCsrfToken(token) {
        if (!token) return;
        if (typeof csrfHash !== 'undefined') {
            csrfHash = token;
        }
        if (window.KELOLA_PAJAK_CONFIG) {
            window.KELOLA_PAJAK_CONFIG.csrfHash = token;
        }
        if (typeof csrfName !== 'undefined' && csrfName) {
            $('input[name="' + csrfName + '"]').val(token);
        }
    }

    function getPajakTarifList(kind) {
        if (kind === 'pph') {
            if (typeof pph !== 'undefined' && Array.isArray(pph) && pph.length) {
                return pph;
            }
            if (window.KELOLA_PAJAK_CONFIG && Array.isArray(window.KELOLA_PAJAK_CONFIG.tarif_pph) && window.KELOLA_PAJAK_CONFIG.tarif_pph.length) {
                return window.KELOLA_PAJAK_CONFIG.tarif_pph;
            }
            const opts = [];
            $('#pajak-pph42_tarif option').each(function () {
                opts.push({
                    id: $(this).val(),
                    besar: $(this).data('besar'),
                    ket: $(this).data('ket') || ''
                });
            });
            return opts;
        }

        if (typeof ppn !== 'undefined' && Array.isArray(ppn) && ppn.length) {
            return ppn;
        }
        if (window.KELOLA_PAJAK_CONFIG && Array.isArray(window.KELOLA_PAJAK_CONFIG.tarif_ppn) && window.KELOLA_PAJAK_CONFIG.tarif_ppn.length) {
            return window.KELOLA_PAJAK_CONFIG.tarif_ppn;
        }
        const opts = [];
        $('#pajak-ppn_tarif option').each(function () {
            opts.push({
                id: $(this).val(),
                besar: $(this).data('besar')
            });
        });
        return opts;
    }

    function findTarifById(list, idTarif) {
        if (!Array.isArray(list) || idTarif === undefined || idTarif === null || idTarif === '') {
            return null;
        }
        return list.find(function (item) {
            return String(item.id) === String(idTarif);
        }) || null;
    }

    function resetPajakFileLabels() {
        $('#fm-pajak .custom-file-input').each(function () {
            $(this).val('');
            $(this).siblings('.custom-file-label').text('Pilih Berkas');
        });
    }

    function renderPajakCashoutBox(cashoutObj) {
        currentPajakCashout = cashoutObj || null;
        const blocks = [
            {
                key: 'pph42',
                statusEl: '#pajak-cashout-pph42-status',
                vouchersEl: '#pajak-cashout-pph42-vouchers'
            },
            {
                key: 'ppn',
                statusEl: '#pajak-cashout-ppn-status',
                vouchersEl: '#pajak-cashout-ppn-vouchers'
            }
        ];

        blocks.forEach(function (cfgBlock) {
            const block = (cashoutObj && cashoutObj[cfgBlock.key]) ? cashoutObj[cfgBlock.key] : null;
            const $badge = $(cfgBlock.statusEl);
            const $vouchers = $(cfgBlock.vouchersEl);

            if (!block || Number(block.nominal || 0) <= 0) {
                $badge.attr('class', 'pajak-co-badge pajak-co-badge--muted').text('Belum Ada Nominal');
                $vouchers.html('Belum tercatat di CashOut');
                return;
            }

            if (block.status === 'lunas_cashout') {
                $badge.attr('class', 'pajak-co-badge pajak-co-badge--success').text('Lunas CashOut');
            } else if (block.status === 'sebagian') {
                $badge.attr('class', 'pajak-co-badge pajak-co-badge--warning').text('Sebagian CashOut');
            } else {
                $badge.attr('class', 'pajak-co-badge pajak-co-badge--danger').text('Belum CashOut');
            }

            const linked = Array.isArray(block.linked_cashouts) ? block.linked_cashouts : [];
            if (linked.length > 0) {
                const chips = linked.map(function (vc) {
                    const voucher = escapePajakHtml(vc.no_voucher || ('#' + (vc.id_cashout || '')));
                    const nom = escapePajakHtml(formatPajakRupiah(vc.nominal_covered || 0));
                    return '<span class="pajak-co-voucher-chip"><i class="fas fa-receipt"></i> ' + voucher + ' (' + nom + ')</span>';
                });
                if (Number(block.sisa || 0) > 0.004) {
                    chips.push('<span>Sisa: <strong>' + escapePajakHtml(formatPajakRupiah(block.sisa)) + '</strong></span>');
                }
                $vouchers.html(chips.join(''));
            } else {
                $vouchers.html('Belum ada voucher CashOut · Kewajiban: <strong>' + escapePajakHtml(formatPajakRupiah(block.sisa || block.nominal)) + '</strong>');
            }
        });
    }

    function pajakLedgerBadgeHtml(nilai, cashoutBlock) {
        if (cashoutBlock && Number(cashoutBlock.nominal || 0) > 0) {
            if (cashoutBlock.status === 'lunas_cashout') {
                return '<span class="text-success"><i class="fas fa-check-circle"></i> Lunas tercatat di CashOut Keuangan</span>';
            }
            if (cashoutBlock.status === 'sebagian') {
                return '<span class="text-warning"><i class="fas fa-hourglass-half"></i> Sebagian tercatat di CashOut (Sisa ' + escapePajakHtml(formatPajakRupiah(cashoutBlock.sisa)) + ')</span>';
            }
            return '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Belum dicatat ke CashOut Keuangan</span>';
        }
        if (removeComma(nilai) > 0) {
            return '<span class="text-muted"><i class="fas fa-info-circle"></i> Belum tercatat di CashOut Keuangan</span>';
        }
        return '<span class="text-muted">Belum ada nominal pajak</span>';
    }

    window.updatePajakLedgerBadges = function () {
        const pphBlock = currentPajakCashout ? currentPajakCashout.pph42 : null;
        const ppnBlock = currentPajakCashout ? currentPajakCashout.ppn : null;
        $('#pajak-pph42_ledger_badge').html(pajakLedgerBadgeHtml($('#pajak-pph42_nilai').val(), pphBlock));
        $('#pajak-ppn_ledger_badge').html(pajakLedgerBadgeHtml($('#pajak-ppn_nilai').val(), ppnBlock));
    };

    window.pajakEmptyFile = function () {
        return '<div class="pajak-empty-file">Belum ada berkas</div>';
    };

    window.pajakFileTile = function (v, titlePrefix, withPreview) {
        const showPreview = withPreview !== false;
        const href = (v && (v.access_url || v.download_url))
            || (v && v.id && typeof file_url === 'function' ? file_url('file_upload', v.id) : '#');
        const filename = escapePajakHtml((v && (v.default_filename || v.file_name)) || 'Berkas');
        const ket = escapePajakHtml((v && v.keterangan) || '-');
        const uploadedAt = escapePajakHtml((v && v.upload_at && typeof format_datetime === 'function') ? format_datetime(v.upload_at) : '-');
        const uploadedBy = escapePajakHtml((v && v.uupload_by) || '-');
        const safePrefix = escapePajakHtml(titlePrefix || '');
        const safeHref = escapePajakHtml(href);
        const preview = showPreview ? `<embed src="${safeHref}" class="pajak-file-preview">` : '';

        return `
            <a href="${safeHref}" class="pajak-file-tile" target="_blank" rel="noopener">
                <div class="pajak-file-title">${safePrefix} ${filename}</div>
                <div class="pajak-file-meta">${ket}</div>
                <div class="pajak-file-meta">Diunggah ${uploadedAt} (${uploadedBy})</div>
                ${preview}
            </a>
        `;
    };

    $(document).ready(function () {
        $('#pajak-pph42_tarif').off('change.pajakCalc').on('change.pajakCalc', function () {
            const idTarif = $(this).val();
            const hjNet = removeComma($('#pajak-harga_jual_net').val());
            const tarif = findTarifById(getPajakTarifList('pph'), idTarif);
            if (!tarif) return;

            const persen = parseFloat(tarif.besar);
            if (!Number.isFinite(persen)) return;

            const nom = Math.round(hjNet * persen / 100);
            $('#pajak-pph42_nilai').val(nom).keyup();
        });

        $('#pajak-ppn_tarif').off('change.pajakCalc').on('change.pajakCalc', function () {
            const idTarif = $(this).val();
            const hjNet = removeComma($('#pajak-harga_jual_net').val());
            const tarif = findTarifById(getPajakTarifList('ppn'), idTarif);
            if (!tarif) return;

            const persen = parseFloat(tarif.besar);
            if (!Number.isFinite(persen)) return;

            const nom = Math.round(hjNet * persen / 100);
            $('#pajak-ppn_nilai').val(nom).keyup();
        });

        $('#add-form-btn-pajak').off('click.pajakSubmit').on('click.pajakSubmit', function (e) {
            e.preventDefault();
        });

        $('#pajak-pph42_nilai, #pajak-ppn_nilai').off('keyup.pajakBadge change.pajakBadge').on('keyup.pajakBadge change.pajakBadge', function () {
            window.updatePajakLedgerBadges();
        });

        $('#fm-pajak').off('change.pajakFile', '.custom-file-input').on('change.pajakFile', '.custom-file-input', function () {
            const fileName = (this.files && this.files.length > 0) ? this.files[0].name : 'Pilih Berkas';
            $(this).siblings('.custom-file-label').text(fileName);
        });
    });

    window.open_pajak = function (sh, role, id_kavling) {
        if (!sh) {
            if (typeof editdtt === 'undefined' || !Array.isArray(editdtt) || editdtt.length === 0) {
                return swal('error', 'Terjadi Kesalahan', 'Tidak ada kavling yang dipilih');
            }
            if (editdtt.length > 1) {
                swal('error', 'Terjadi Kesalahan', 'Tidak bisa merubah data lebih dari 1 kavling');
                if (typeof hapus_seleksi === 'function') {
                    hapus_seleksi();
                }
                return;
            }
            sh = editdtt[0];
        }

        role = role || 10;
        id_kavling = (id_kavling !== undefined && id_kavling !== null && id_kavling !== '')
            ? id_kavling
            : ((sh.data && sh.data.id_kavling) || (sh.id ? String(sh.id).substr(3) : ''));

        const $form = $('#fm-pajak');
        if ($form.length && $form[0]) {
            $form[0].reset();
        }
        resetPajakFileLabels();
        renderPajakCashoutBox(null);

        if (typeof sv_fm !== 'undefined') {
            sv_fm = $form;
        }

        if (!sh.data || sh.data.tipe !== 'kavling') {
            return swal('error', 'Tidak ada kavling terpilih');
        }
        if (!sh.data.id_mkdt) {
            return swal('error', 'Belum ada data konsumen di kavling ' + (sh.data.nama_jalan || '') + ', No.' + (sh.data.no_kavling || ''));
        }
        if (sh.data.status_mkdt === 'Batal') {
            return swal('error', 'Kavling dengan konsumen batal');
        }

        const getOneUrl = (window.KELOLA_PAJAK_CONFIG && window.KELOLA_PAJAK_CONFIG.urls && window.KELOLA_PAJAK_CONFIG.urls.getOne)
            || (base_url + 'pajak/getOne');

        $.ajax({
            url: getOneUrl,
            type: 'post',
            data: {
                id_mkdt: sh.data.id_mkdt,
                id_kavling: id_kavling,
                [csrfName]: csrfHash
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            dataType: 'json',
            beforeSend: function () {
                $('#loading').removeClass('hidden');
            },
            success: function (r) {
                if (r && r.token) {
                    syncPajakCsrfToken(r.token);
                }
                $('#loading').addClass('hidden');

                const payload = (r && typeof r === 'object' && r.success !== undefined && r.data && typeof r.data === 'object')
                    ? r.data
                    : (r || {});

                $('#fm-pajak #id_mkdt').val(sh.data.id_mkdt);

                $('.id_kavling').val(id_kavling);
                $('#pajak-nama_konsumen').val(payload.nama_konsumen || '');
                $('#pajak-npwp').val(payload.npwp || '');
                $('#pajak-alamat_konsumen').val(payload.alamat_konsumen || '');
                $('#pajak-hp_konsumen').val(payload.hp_konsumen || '');
                $('#pajak-pbb_pecah_nop').val(payload.pbb_pecah_nop || '');
                $('#pajak-harga_jual_net').val(payload.harga_jual_net || 0).keyup();
                $('#pajak-harga_ppn').val(payload.harga_ppn || 0).keyup();
                $('#modal_divisi10 .label_konsumen').text(payload.nama_konsumen || '-');
                $('#modal_divisi10 .pajak-tax-tabs a[href="#fp-pph42"]').tab('show');

                $('#pajak-id_pajak').val(payload.id || '');

                // Load PPh 4(2)
                $('#pajak-pph42_id_billing').val(payload.pph42_id_billing || '');
                $('#pajak-pph42_ntpn').val(payload.pph42_ntpn || '');
                $('#pajak-pph42_keterangan').val(payload.pph42_keterangan || '');

                let dv = '';
                $.each(payload.file || [], function (_i, v) {
                    dv += window.pajakFileTile(v, 'Bukti pembayaran', true);
                });
                $('#file_pph42-here').html(dv || window.pajakEmptyFile());

                setDatePicker(payload.akad_tgl, '#pajak-akad_tgl');
                setDatePicker(payload.pph42_tgl_bayar, '#pajak-pph42_tgl_bayar');

                const pphTarifList = getPajakTarifList('pph');
                const hasPphNilai = payload.pph42_nilai !== null
                    && payload.pph42_nilai !== undefined
                    && payload.pph42_nilai !== ''
                    && Number(payload.pph42_nilai) > 0;

                if (hasPphNilai) {
                    $('#pajak-pph42_nilai').val(payload.pph42_nilai).keyup();
                    if (payload.pph42_tarif) {
                        $('#pajak-pph42_tarif').val(payload.pph42_tarif);
                    }
                } else {
                    const isSubsidi = String(payload.is_subsidi) === '1' ? 'Subsidi' : 'Komersil';
                    const defaultTarif = $('#pajak-pph42_tarif option[data-ket="' + isSubsidi + '"]').val();
                    const selectedTarifId = payload.pph42_tarif || defaultTarif || $('#pajak-pph42_tarif').val();
                    if (selectedTarifId) {
                        $('#pajak-pph42_tarif').val(selectedTarifId);
                    }
                    const pphTarif = findTarifById(pphTarifList, selectedTarifId);
                    const hjNet = Number(payload.harga_jual_net || 0);
                    if (pphTarif && Number.isFinite(parseFloat(pphTarif.besar)) && hjNet > 0) {
                        const nilaiPph = Math.round(hjNet * parseFloat(pphTarif.besar) / 100);
                        $('#pajak-pph42_nilai').val(nilaiPph).keyup();
                    } else {
                        $('#pajak-pph42_nilai').val('');
                    }
                }

                // Load PPN
                $('#pajak-ppn_id_billing').val(payload.ppn_id_billing || '');
                $('#pajak-ppn_ntpn').val(payload.ppn_ntpn || '');
                $('#pajak-ppn_keterangan').val(payload.ppn_keterangan || '');
                $('#pajak-ppn_no_faktur').val(payload.ppn_no_faktur || '');

                setDatePicker(payload.ppn_tgl_bayar, '#pajak-ppn_tgl_bayar');

                const ppnTarifList = getPajakTarifList('ppn');
                const hasPpnNilai = payload.ppn_nilai !== null
                    && payload.ppn_nilai !== undefined
                    && payload.ppn_nilai !== ''
                    && Number(payload.ppn_nilai) > 0;

                if (hasPpnNilai) {
                    $('#pajak-ppn_nilai').val(payload.ppn_nilai).keyup();
                    if (payload.ppn_tarif) {
                        $('#pajak-ppn_tarif').val(payload.ppn_tarif);
                    }
                } else {
                    if (payload.ppn_tarif) {
                        $('#pajak-ppn_tarif').val(payload.ppn_tarif);
                    }
                    const hargaPpn = Number(payload.harga_ppn || 0);
                    const hjNet = Number(payload.harga_jual_net || 0);
                    if (hargaPpn > 0) {
                        $('#pajak-ppn_nilai').val(Math.round(hargaPpn)).keyup();
                    } else {
                        const selectedPpnId = payload.ppn_tarif || $('#pajak-ppn_tarif').val();
                        const ppnTarif = findTarifById(ppnTarifList, selectedPpnId);
                        if (ppnTarif && Number.isFinite(parseFloat(ppnTarif.besar)) && hjNet > 0) {
                            const nilaiPpn = Math.round(hjNet * parseFloat(ppnTarif.besar) / 100);
                            $('#pajak-ppn_nilai').val(nilaiPpn).keyup();
                        } else {
                            $('#pajak-ppn_nilai').val('');
                        }
                    }
                }

                dv = '';
                $.each(payload.file_ppn || [], function (_i, v) {
                    dv += window.pajakFileTile(v, 'Bukti pembayaran', true);
                });
                $('#file_ppn-here').html(dv || window.pajakEmptyFile());

                dv = '';
                $.each(payload.file_ajb || [], function (_i, v) {
                    dv += window.pajakFileTile(v, 'Berkas AJB', false);
                });
                $('#file_ajb-here').html(dv || window.pajakEmptyFile());

                const namaProyek = payload.nama_proyek
                    || (sh.data && sh.data.nama_proyek)
                    || (typeof dt_proyek === 'object' && dt_proyek && dt_proyek.nama_proyek)
                    || (window.SIGAPP && window.SIGAPP.activeProyekName)
                    || '-';
                const namaJalan = (sh.data && sh.data.nama_jalan) || payload.nama_jalan || '-';
                const noKavling = (sh.data && sh.data.no_kavling) || payload.no_kavling || '-';
                const noTipe = (sh.data2 && sh.data2.no_tipe_rumah) || payload.no_tipe_rumah || '';
                const tipeRumah = (sh.data2 && sh.data2.tipe_rumah) || payload.tipe_rumah || '';
                const tipeLabel = (noTipe || tipeRumah)
                    ? (escapePajakHtml(noTipe || '-') + ' (' + escapePajakHtml(tipeRumah || '-') + ')')
                    : '-';

                $('#modal_divisi10 .label_alamat').html(
                    escapePajakHtml(namaProyek) + '<br/>' +
                    escapePajakHtml(namaJalan) + ', No.' + escapePajakHtml(noKavling) + '<br/>' +
                    tipeLabel + '<br/>'
                );

                renderPajakCashoutBox(payload.cashout || null);
                window.updatePajakLedgerBadges();

                if (typeof initModalListener === 'function') {
                    initModalListener('#modal_divisi' + role);
                }
                $('#modal_divisi' + role).modal({
                    backdrop: 'static',
                    keyboard: false
                });
            },
            error: function (xhr) {
                $('#loading').addClass('hidden');
                const resp = xhr.responseJSON || {};
                if (resp.token) {
                    syncPajakCsrfToken(resp.token);
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Oops!! Terjadi Kesalahan',
                    text: resp.messages || 'Gagal memuat data pajak kavling.',
                    showConfirmButton: false
                });
            }
        });
    };

    window.save_pajak = function () {
        Swal.fire({
            title: 'Simpan data?',
            text: 'Pastikan form sudah terisi sesuai?',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya!',
            confirmButtonClass: 'btn btn-primary',
            cancelButtonClass: 'btn btn-danger ml-1',
            buttonsStyling: false
        }).then(function (t) {
            if (!t.value) return;

            const form = $('#fm-pajak')[0];
            const fd = new FormData(form);
            fd.append(csrfName, csrfHash);

            const saveUrl = (window.KELOLA_PAJAK_CONFIG && window.KELOLA_PAJAK_CONFIG.urls && window.KELOLA_PAJAK_CONFIG.urls.save)
                || (base_url + 'pajak/save');

            $.ajax({
                url: saveUrl,
                type: 'post',
                contentType: false,
                processData: false,
                data: fd,
                dataType: 'json',
                beforeSend: function () {
                    simpanBtn('#add-form-btn-pajak', true);
                },
                success: function (r) {
                    if (r && r.token) {
                        syncPajakCsrfToken(r.token);
                    }
                    simpanBtn('#add-form-btn-pajak', false);

                    if (r && r.success === true) {
                        $('#modal_divisi10').data('isConfirmedClose', true).modal('hide');
                        swal('success', r.messages || 'Data pajak berhasil disimpan');

                        if (typeof window.onPajakSaved === 'function') {
                            window.onPajakSaved(r);
                        }
                        if (typeof load_kavling === 'function') {
                            load_kavling();
                        }
                        $(document).trigger('sigapp:pajak-updated', [r]);
                    } else {
                        swal('error', (r && r.messages) || 'Gagal menyimpan data pajak');
                    }

                    if (typeof sv_url !== 'undefined') sv_url = '';
                    if (typeof sv_fm !== 'undefined') sv_fm = '';
                    if (typeof sv_btn !== 'undefined') sv_btn = '';
                    if (typeof sv_par !== 'undefined') sv_par = '';
                },
                error: function (xhr, _st, err) {
                    const resp = xhr.responseJSON || {};
                    if (resp.token) {
                        syncPajakCsrfToken(resp.token);
                    }
                    swal('error', resp.messages || err || 'Terjadi kesalahan saat menyimpan data pajak');
                    simpanBtn('#add-form-btn-pajak', false);

                    if (typeof sv_url !== 'undefined') sv_url = '';
                    if (typeof sv_fm !== 'undefined') sv_fm = '';
                    if (typeof sv_btn !== 'undefined') sv_btn = '';
                    if (typeof sv_par !== 'undefined') sv_par = '';
                }
            });
        });
    };
})();
