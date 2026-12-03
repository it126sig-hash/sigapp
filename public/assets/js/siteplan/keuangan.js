    function ganti_kavling() {
        if ($("#spptb_ttd_file").html() == 'Tidak ada data') {
            return swal('error', 'Kamu harus mengunggah file SPPTB yang sudah ditandatangani')
        }
        Swal.fire({
            title: 'Apakah anda yakin akan memindahkan kavling',
            text: "Setelah menekan tombol 'Ya!', pilih salah satu kavling dipasarkan.",
            // type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya!',
            confirmButtonClass: 'btn btn-primary',
            cancelButtonClass: 'btn btn-danger ml-1',
            buttonsStyling: !1
        }).then(function(t) {
            if (t.isConfirmed) {
                $("#modal-isi_data_konsumen").modal('hide');
                $(".div_menu").hide();

                let div_menu = `
                <div id="menu-ganti_kavling" class="float div_menu">
                    <h5>Tekan tombol jika sudah selesai memilih kavling</h5>
                    <button id="btn-ganti_kavling_ok" type="button" onclick="ganti_kavling_selection(1)"
                        class="my-float btn-icon btn btn-primary btn-round "  style="float:left">
                        Selesai
                    </button>
                    <button id="btn-batal_ganti_kavling" type="button" onclick="ganti_kavling_selection(0)"
                        class="my-float btn-icon btn btn-danger btn-round" style="float:left">
                        Batal
                    </button>
                </div>
                `

                $("#menu_here").append(div_menu)
            }
        })
    }

    function ganti_kavling_selection(e) {
        if (e) {
            let sh = editdtt[0]

            id_mkdt_old = $("#idk-id_mkdt").val()
            id_konsumen_old = $("#idk-id_konsumen").val()
            is_ganti_nama = 'Pindah Kavling'

            $("#btn-print_spptb").prop("href", "#")
            $("#idk-id_konsumen, #idk-id_mkdt").val("")
            $(".id_kavling").val(sh.id.substr(3));

            $("#idk_data_konsumen-tab").click()

            $(".label_alamat").append(`
                <hr>
                <span style='color:red'>Pindah ke Kavling ${sh.data.nama_jalan} No. ${sh.data.no_kavling}</div>
            `)

        } else {

        }

        $("#menu-ganti_kavling").remove()
        $("#modal-isi_data_konsumen").modal('show');
        $("#keuangan_menu").show();
    }

   let id_mkdt_old = null,
  id_konsumen_old = null,
  is_ganti_nama = false;

if ($.fn && typeof $.fn.richText === "function") {
  $("#idk-rincian").richText({
    fonts: false,
    // uploads
    imageUpload: false,
    fileUpload: false,

    // media
    videoEmbed: false,

    // link
    urls: false,
  });
  $("#snk").richText({
    // text formatting
    bold: true,
    italic: true,
    underline: true,

    // text alignment
    leftAlign: true,
    centerAlign: true,
    rightAlign: true,
    justify: true,

    // lists
    ol: true,
    ul: true,

    // title
    heading: true,
  });
  $("#status_keterangan").richText({
    fonts: false,
    // uploads
    imageUpload: false,
    fileUpload: false,

    // media
    videoEmbed: false,

    // link
    urls: false,
  });
}
$("#kopsurat").select2({
  placeholder: "Pilih Kop Surat",
  allowClear: true,
  ajax: {
    url: base_url + "/Home/getKop",
    dataType: "json",
    delay: 250,
    method: "post",
    data: function (params) {
      return {
        [csrfName]: csrfHash,
        search: params.term,
      };
    },
    processResults: function (r) {
      csrfHash = r.token;

      let results = [];
      $.each(r.data, function (k, v) {
        results.push({
          id: v.id,
          text: v.nama + " (" + v.ukuran + ")",
          lokasi: v.lokasi,
          ukuran: v.ukuran,
          mt: v.mt,
          mb: v.mb,
          ml: v.ml,
          mr: v.mr,
        });
      });

      return {
        results: results,
      };
    },
    cache: false,
  },
});

function print_tagihan() {
  $("#pt_id_mkdt").html("");
  $("#pt_id_konsumen").html("");
  $("#pt_id_kavling").html("");
  $("#pt_detail_konsumen").html("");
  $("#pt_detail_kavling").html("");
  $("#list_inv-here").html("");

  $("#cp_telp").html("");
  $("#tb-print-data-tagihan").html("");

  $('.nav-tabs a[href="#form_list_inv"]').tab("show");

  document
    .querySelector("#tanggal_surat_tagihan")
    ._flatpickr.setDate(new Date().toDateInputValue());
  document
    .querySelector("#pt-tanggal_jatuh_tempo")
    ._flatpickr.setDate(new Date().fp_incr(7));

  let role,
    sh = editdtt[0];

  if (editdtt.length == 0) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title: "Terjadi Kesalahan.",
      text: "Tidak ada kavling yang dipilih",
      showConfirmButton: false,
    });
    return;
  } else if (!sh.data.id_mkdt) {
    Swal.fire({
      //position: 'bottom-end',
      icon: "error",
      title:
        "Belum ada data konsumen di kavling" +
        sh.data.nama_jalan +
        ", No." +
        sh.data.no_kavling,
      showConfirmButton: false,
      timer: 1500,
    });
    return;
  }

  let id_kavling = sh.id.substr(3);

  $.ajax({
    url: base_url + "keuangan/get_tagihan/inv",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_keuangan: sh.data.id_keuangan,
      id_kavling: id_kavling,
      id_mkdt: sh.data.id_mkdt,
    },
    dataType: "json",
    success: function (r) {
      let kons = r.detail,
        lt = r.list_tagihan;
      csrfHash = r.token;

      if (!lt.length) {
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: "Tagihan tidak ditemukan",
          text: "Isi tagihan terlebih dahulu",
          showConfirmButton: false,
        });
        return;
      }

      if (r.invoice.length) {
        let tb = "";
        $.each(r.invoice, function (i, v) {
          tb += "<tr>";
          tb +=
            "<td>" +
            v.no_inv +
            "</td> " +
            "<td>" +
            format_date(v.tanggal_invoice) +
            "</td> " +
            "<td>" +
            format_date(v.tanggal_jatuh_tempo) +
            "</td> " +
            "<td>" +
            v.uadd_by +
            " <br>" +
            format_date(v.date_add) +
            "</td> " +
            `<td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-primary waves-effect btn-sm" onclick="print_inv('` +
            v.no_inv +
            `')"><i class="fa fa-print"></i></button>
                                    </div>
                                </td> `;
          tb += "</tr>";
        });

        $("#list_inv-here").append(tb);
      } else {
        $("#list_inv-here").html("<tr><td colspan=5>Tidak ada data</td></tr>");
      }

      //load company profile detail
      // $("#cp_nama_perusahaan").html(r.compro.nama_perusahaan)
      // $("#cp_alamat_perusahaan").html(r.compro.alamat)
      // $("#cp_telp").html(r.compro.telp + " - " + r.compro.telp2)

      //load konsumen detail
      $("#pt_id_mkdt").html(kons.id_mkdt);
      $("#pt_id_konsumen").html(kons.id_konsumen);
      $("#pt_id_kavling").html(kons.id_kavling);
      $("#pt_detail_konsumen").html(
        kons.nama_konsumen +
          " (" +
          kons.hp_konsumen +
          ")" +
          "<br>" +
          kons.alamat_konsumen,
      );
      $("#pt_detail_kavling").html(
        dt_proyek.nama_proyek +
          "<br>" +
          sh.data.nama_jalan +
          " No. " +
          sh.data.no_kavling,
      );
      // $("#pt_hp_konsumen").html(kons.hp_konsumen)

      /************************ load table tagihan ***************************/
      let tr_tg = "",
        no = 1,
        tot_tg = 0,
        sb_button = "",
        chkd = "",
        tg = r.list_tagihan,
        sudah_bayar = r.sudah_bayar ? r.sudah_bayar : 0;

      $.each(tg, function (i, v) {
        chkd = v.sudah_dibayar == 1 ? "checked" : "";
        sb_button =
          `<div class="form-group">
                                    <div class="custom-control custom-switch custom-control-inline">
                                        <input type="checkbox" ` +
          chkd +
          ` onchange="save_sb(` +
          v.id_keuangan +
          `)" class="custom-control-input " disabled id="sb_btn` +
          v.id_keuangan +
          `" name="sb_btn[` +
          v.id_keuangan +
          `]" value="1" />
                                        <label class="custom-control-label" for="sb_btn` +
          v.id_keuangan +
          `"></label>
                                    </div>
                                </div>`;

        tot_tg += parseInt(v.nominal);
        tr_tg +=
          "<tr>" +
          "<td>" +
          no +
          "</td>" +
          "<td>" +
          v.berita_acara +
          "</td>" +
          "<td>" +
          format_date(v.jatuh_tempo_tgl) +
          "</td>" +
          // "<td>" + sb_button + "</td>" +
          "<td style='text-align:right'>" +
          num_format(v.nominal) +
          "</td>" +
          "<tr>";
        no++;
      });

      tr_tg +=
        "<tr>" +
        "<th colspan='3' style='text-align:right'>Total Tagihan</th>" +
        "<th style='text-align:right'>" +
        num_format(tot_tg) +
        "</th>" +
        "<tr>";

      tr_tg +=
        "<tr>" +
        "<th colspan='3' style='text-align:right'>Sudah Bayar</th>" +
        "<th style='text-align:right'>" +
        num_format(sudah_bayar) +
        "</th>" +
        "<tr>";
      tr_tg +=
        "<tr>" +
        "<th colspan='3' style='text-align:right'>Sisa</th>" +
        "<th style='text-align:right'>" +
        num_format(tot_tg - parseInt(sudah_bayar)) +
        "</th>" +
        "<tr>";

      $("#tb-print-data-tagihan").append(tr_tg);

      $("#print_tagihan_modal").modal({
        backdrop: "static",
        keyboard: false,
      });
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi kesalahan saat memuat data",
        showConfirmButton: false,
      });
    },
  });
}

function save_inv() {
  if (!$("#no_sruat").val()) {
    $("#no_sruat").addClass("is-invalid");
    return swal("warning", "Peringatan!", "No Invoice Harus Diisi!!");
  }

  $("#no_sruat").removeClass("is-invalid");
  $.ajax({
    url: base_url + "keuangan/save_inv",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      no_inv: $("#no_sruat").val(),
      id_konsumen: $("#pt_id_konsumen").html(),
      id_mkdt: $("#pt_id_mkdt").html(),
      id_kavling: $("#pt_id_kavling").html(),
      id_kopsurat: $("#kopsurat").val(),
      tanggal_invoice: $("#tanggal_surat_tagihan").val(),
      tanggal_jatuh_tempo: $("#pt-tanggal_jatuh_tempo").val(),
      tagihan: $("#tb-print-data-tagihan").html(),
      terms: $("#snk").val(),
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
      $("#form_add_inv-btn").html("Menyimpan");
      $("#form_add_inv-btn").prop("disabled", true);
    },
    success: function (r) {
      csrfHash = r.token;
      $("#loading").addClass("hidden");
      if (r.success === true) {
        Swal.fire({
          //position: 'bottom-end',
          icon: "success",
          title: r.messages || r.message || "Data berhasil disimpan",
          showConfirmButton: false,
        }).then(function () {
          print_tagihan();
          // $('.nav-tabs a[href="#form_list_inv"]').tab('show');
          $("#form_add_inv-btn").html("Simpan");
          $("#form_add_inv-btn").prop("disabled", false);
        });
      } else {
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: r.messages || r.message || "Terjadi kesalahan",
          showConfirmButton: false,
        }).then(function () {
          $("#form_add_inv-btn").html("Simpan");
          $("#form_add_inv-btn").prop("disabled", false);
        });
      }
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Terjadi kesalahan",
        showConfirmButton: true,
        // timer: 1500
      }).then(function () {
        $("#form_add_inv-btn").html("Simpan");
        $("#form_add_inv-btn").prop("disabled", false);
      });
    },
  });
}

function print_inv(e) {
  var myWindow = window.open(
    base_url + "/keuangan/print_tagihan/?id=" + e,
    "_blank",
    "top=100,left=300,width=700,height=600",
  );
  setTimeout(function () {
    myWindow.focus();
  }, 1000);
}

function doPrint() {
  (async () => {
    const rawResponse = await fetch(base_url + "keuangan/doPrint", {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        [csrfName]: csrfHash,
        konsumen: $("#pt_nama_konsumen").html(),
        alamat: $("#pt_alamat_konsumen").html(),
        no_sruat: $("#no_sruat").val(),
        tanggal_surat_tagihan: $("#tanggal_surat_tagihan").val(),
        table: $("#tb-print-data-tagihan").html(),
      }),
    })
      .then((resp) => resp.blob())
      .then((blob) => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.style.display = "none";
        a.href = url;

        // the filename you want
        a.download =
          "Tagihan " +
          $("#pt_nama_konsumen").html() +
          " " +
          $("#tanggal_surat_tagihan").val() +
          ".pdf";
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
      })
      .catch(() => alert("oh no!"));
  })();
}

//if pelunasan lebih dari sisa tagihan pelunasan diisi sisa tagihan
// $("#bt-bayar_tagihan_um").change(function () {
//     if (parseFloat(removeComma(this.value)) > parseFloat(removeComma($("#bt-sisa_tagihan_um").val())))
//         $("#bt-bayar_tagihan_um").val($("#bt-sisa_tagihan_um").val())
// })

$("#mk-id").select2({
  placeholder: "Pilih Pricelist",
  allowClear: true,
  ajax: {
    url: base_url + "/Hargajual/getAll",
    dataType: "json",
    delay: 250,
    method: "post",
    data: function (params) {
      return {
        [csrfName]: csrfHash,
        search: params.term,
        id_proyek: dt_proyek.id_proyek,
      };
    },
    processResults: function (r) {
      csrfHash = r.token;

      let results = [];
      $.each(r.data, function (k, v) {
        results.push({
          id: v.id,
          text:
            "Rp. " +
            num_format(v.hargajual) +
            " (" +
            v.tipe_rumah +
            ")" +
            ": Per " +
            format_date(v.tgl_harga),
          row: v.row,
          tipe: v.tipe_rumah,
          lb: v.lb,
          lt: v.lt,
          hargajual: v.hargajual,
          kpr: v.kpr,
          uang_muka: v.uang_muka,
          bphtb: v.bphtb,
          biaya_adm: v.biaya_adm,
          biaya_proses: v.biaya_proses,
          id_tipe: v.id_tipe,
          tgl_harga: format_date(v.tgl_harga),
        });
      });

      return {
        results: results,
      };
    },
    cache: false,
  },
});
$("#mk-id").on("select2:selecting", function (e) {
  // if (Object.keys(data_um).length > 0 || Object.keys(data_bb).length > 0) {
  //     Swal.fire({
  //         title: 'Lakukan perubahan?',
  //         text: "data pada tabel tagihan akan terhapus!",
  //         type: 'warning',
  //         showCancelButton: true,
  //         confirmButtonColor: '#3085d6',
  //         cancelButtonColor: '#d33',
  //         confirmButtonText: 'Ya!',
  //         confirmButtonClass: 'btn btn-primary',
  //         cancelButtonClass: 'btn btn-danger ml-1',
  //         buttonsStyling: !1
  //     }).then(function (t) {
  //         if (t.value) {
  //             var i = e.params.args.data
  //             $.each(i, function (k, v) {
  //                 $("#mk-" + k).val(v).change().keyup()
  //             })
  //             sum_mktotal()
  //             data_um = {}
  //             data_bb = {}
  //             $("#list_cicilan_here").html("")
  //             $("#total_cicilan_um").val(0).change().keyup()
  //             $("#total_cicilan_bb").val(0).change().keyup()
  //             $("#id_list_keu").val('');
  //             $("#id_list_keu_bb").val('');
  //         } else
  //             return false
  //     })
  // } else {
  //     var i = e.params.args.data
  //     $.each(i, function (k, v) {
  //         $("#mk-" + k).val(v).change().keyup()
  //     })
  //     sum_mktotal()
  // }
});
$("#mk-id").change(function () {
  if (!this.value) $(".mk-fm").val("");
});
$(
  "#mk-harga_ppn, #mk-harga_penambahan, #mk-harga_penambahan_tanah, #mk-diskon",
).on("focusin", function () {
  $(this).data("val", $(this).val());
});
// $("#mk-harga_ppn, #mk-harga_penambahan, #mk-diskon").change(function () {
//     var prev = $(this).data('val'),
//         current = $(this).val(),
//         th = $(this);

//     if (Object.keys(data_um).length > 0 || Object.keys(data_bb).length > 0) {
//         Swal.fire({
//             title: 'Lakukan perubahan?',
//             text: "data pada tabel tagihan akan terhapus!",
//             type: 'warning',
//             showCancelButton: true,
//             confirmButtonColor: '#3085d6',
//             cancelButtonColor: '#d33',
//             confirmButtonText: 'Ya!',
//             confirmButtonClass: 'btn btn-primary',
//             cancelButtonClass: 'btn btn-danger ml-1',
//             buttonsStyling: !1
//         }).then(function (t) {
//             if (t.isConfirmed) {
//                 sum_mktotal()
//                 data_um = {}
//                 data_bb = {}
//                 $("#list_cicilan_here").html("")
//                 $("#total_cicilan_um").val(0).change().keyup()
//                 $("#total_cicilan_bb").val(0).change().keyup()
//                 $("#id_list_keu").val('');
//                 $("#id_list_keu_bb").val('');
//             } else
//                 th.val(prev)
//         })
//     } else
//         sum_mktotal()
// })

$("#isi_tagihan-modal").on("hidden.bs.modal", function () {
  data_um = {};
  data_bb = {};
});

// $("#mk-keterangan_harga_penambahan").change(function () {
//     // console.log(this.value)
//     if (this.value)
//         $("#berita_acara").append(`<option id='opt-keterangan_harga_penambahan'>${this.value}</option>`)
//     else
//         $("#berita_acara option[id='opt-keterangan_harga_penambahan']").remove()
// })

$("#berita_acara").change(function () {
  let nom = 0;
  switch (this.value) {
    case "Uang Muka":
      nom =
        parseFloat(removeComma($("#mk-uang_muka").val())) -
        parseFloat(removeComma($("#mk-diskon_uang_muka").val()));
      break;
    case "Biaya Administrasi":
      nom = parseFloat(removeComma($("#mk-biaya_adm").val()));
      break;
    case "Turun KPR":
      nom = parseFloat(removeComma($("#mk-harga_penambahan_um").val()));
      break;
    case "Biaya Kavling Strategis":
      nom = parseFloat(removeComma($("#mk-harga_penambahan").val()));
      break;
    case "Biaya Kelebihan Tanah":
      nom = parseFloat(removeComma($("#mk-harga_penambahan_tanah").val()));
      break;
    default:
      nom = 0;
      break;
  }
  changeVal("#nominal", nom);
});
$("#berita_acara_bb").change(function () {
  let nom = 0;
  switch (this.value) {
    case "PPN":
      nom = parseFloat(removeComma($("#mk-ppn").val()));
      break;
    case "BPHTB":
      nom = parseFloat(removeComma($("#mk-bphtb").val()));
      break;
    case "Biaya Proses":
      nom = parseFloat(removeComma($("#mk-biaya_proses").val()));
      break;
    default:
      nom = 0;
      break;
  }
  changeVal("#nominal_bb", nom);
});

// function ganti_kavling(){
//     if ($("#spptb_ttd_file").html() == 'Tidak ada data') {
//         return swal('error', 'Kamu harus mengunggah file SPPTB yang sudah ditandatangani')
//     }
//     Swal.fire({
//         title: 'Pindah kavling?',
//         text: "Apakah anda yakin akan memindahkan kavling?",
//         // type: 'warning',
//         showCancelButton: true,
//         confirmButtonColor: '#3085d6',
//         cancelButtonColor: '#d33',
//         confirmButtonText: 'Ya!',
//         confirmButtonClass: 'btn btn-primary',
//         cancelButtonClass: 'btn btn-danger ml-1',
//         buttonsStyling: !1
//     }).then(function (t) {
//         if (t.isConfirmed) {
//             id_mkdt_old = $("#idk-id_mkdt").val()
//             id_konsumen_old = $("#idk-id_konsumen").val()
//             is_ganti_nama = 'Pindah Kavling'

//             $("#btn-print_spptb").prop("href", "#")
//             $("#idk-id_konsumen, #idk-id_mkdt").val("")
//             $("#idk_data_konsumen-tab").click()
//         }
//     })
// }
//sudah t  idak dipakai
// function isi_tagihan() {
//     var sh = editdtt[0],
//         id_kavling = sh.id.substr(3);

//     if (sh.data2.status_mkdt == 'Batal') {
//         Swal.fire({
//             //position: 'bottom-end',
//             icon: 'error',
//             title: "Status konsumen batal",
//             text: "Silahkan isi kavling dengan konsumen baru terlebih dahulu",
//             // showConfirmButton: false,
//             // timer: 1500
//         })
//         return;
//     }

//     if (!sh.data.id_mkdt) {
//         Swal.fire({
//             //position: 'bottom-end',
//             icon: 'error',
//             title: "Belum ada data konsumen di kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
//             showConfirmButton: false,
//             timer: 1500
//         })
//         return;
//     }

//     data_um = {}
//     data_bb = {}
//     $("#fm-isi_tagihan")[0].reset()
//     $("#list_cicilan_here").html("")
//     $("#total_cicilan_um").val(0).change().keyup()
//     $("#total_cicilan_bb").val(0).change().keyup()
//     $("#id_list_keu").val('');
//     $("#id_list_keu_bb").val('');

//     // $("#cicilan_belong_here").html("");
//     // $("#berita_acara0").val("Uang Muka 1");
//     // $("#nominal0").val(0).keyup();

//     $.ajax({
//         url: base_url + 'keuangan/get_data_by_id',
//         type: 'post',
//         data: {
//             [csrfName]: csrfHash,
//             id_keuangan: sh.data.id_keuangan,
//             id_kavling: id_kavling,
//             id_mkdt: sh.data.id_mkdt
//         },
//         dataType: 'json',
//         beforeSend: function() {
//             $("#loading").removeClass("hidden")
//         },
//         success: function(r) {
//             $("#loading").addClass("hidden")
//             let mkdt = r.mkdt,
//                 hj = r.hj,
//                 tg = r.tagihan

//             $("#mk-id_mkdt").val(sh.data.id_mkdt)

//             $('.select2').val(null).trigger('change');
//             if (hj.id) {
//                 // if (hj.id) {

//                 for (let i in hj) {
//                     $("#fm-isi_tagihan #mk-" + i).val(hj[i]).change().keyup();
//                 }
//                 $("#fm-isi_tagihan #mk-tgl_harga").val(format_date(hj.tgl_harga));
//                 $("#fm-isi_tagihan #mk-tipe").val(hj.tipe_rumah);
//                 $("#mk-id").append(
//                     $("<option selected></option>")
//                     .attr("value", hj.id)
//                     .text("Rp. " + num_format(hj.hargajual) + " (" + hj.tipe_rumah + ")" + ": Per " + hj.tgl_harga)
//                 ).trigger('change');
//                 // } else {
//                 //     $(".mk-fm").val(0)
//                 // }
//             } else {
//                 $("#mk-id").append(
//                     $("<option selected></option>")
//                     .attr("value", mkdt.id_hargajual)
//                     .text("Rp. " + num_format(mkdt.harga_jual) + " (" + mkdt.tipe_rumah + ")" + ": " + mkdt.tgl_harga)
//                 ).trigger('change');

//                 $("#fm-isi_tagihan #mk-tgl_harga").val(format_date(mkdt.tgl_harga));
//                 $("#mk-row").val(mkdt.row).change()
//                 $("#mk-tipe").val(mkdt.tipe_rumah).change()
//                 $("#mk-lb").val(mkdt.hj_lb).change()
//                 $("#mk-lt").val(mkdt.hj_lt).change()

//                 $("#mk-hargajual").val(mkdt.harga_jual).change()
//                 $("#mk-kpr").val(mkdt.harga_kpr).change()
//                 $("#mk-uang_muka").val(mkdt.harga_jual - mkdt.harga_kpr).change()
//                 $("#mk-bphtb").val(mkdt.harga_bphtb).change()
//                 $("#mk-biaya_adm").val(mkdt.harga_administrasi).change()
//                 $("#mk-biaya_proses").val(mkdt.harga_biaya_proses).change()
//             }
//             $("#mk-diskon").val(mkdt.harga_diskon).change().keyup()
//             $("#mk-harga_penambahan").val(mkdt.harga_penambahan).change().keyup()
//             $("#mk-harga_penambahan_tanah").val(mkdt.harga_penambahan_tanah).change().keyup()
//             $("#mk-keterangan_harga_penambahan").val(mkdt.keterangan_penambahan_biaya)

//             $("#mk-harga_ppn").val(mkdt.harga_ppn).change().keyup()
//             $("#mk-harga_kpr_acc").val(mkdt.harga_kpr_acc).change().keyup()

//             let turun_kpr = (mkdt.harga_kpr_acc == 0) ? 0 : mkdt.harga_kpr - mkdt.harga_kpr_acc;
//             $("#mk-harga_penambahan_um").val(turun_kpr).change().keyup()

//             sum_mktotal()

//             //load tagihan
//             if (tg) {
//                 let a = it;
//                 $.each(tg, function(i, v) {
//                     if (v.status == "UM") {
//                         data_um['lk' + a] = ({
//                             id_list_keu: 'lk' + a,
//                             id_keuangan: (v.id_keuangan),
//                             berita_acara: (v.berita_acara),
//                             nominal: num_format(v.nominal),
//                             jatuh_tempo_tgl: (v.jatuh_tempo_tgl),
//                         })
//                     }
//                     if (v.status == "BB") {
//                         data_bb['lk' + a] = ({
//                             id_list_keu_bb: 'lk' + a,
//                             id_keuangan_bb: (v.id_keuangan),
//                             berita_acara_bb: (v.berita_acara),
//                             nominal_bb: num_format(v.nominal),
//                             jatuh_tempo_tgl_bb: (v.jatuh_tempo_tgl),
//                         })
//                     }

//                     a++;
//                 })
//                 tambah_ketagihan()
//                 it = a;
//             }

//             $(".label_alamat").html(dt_proyek.nama_proyek + "<br/>" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "<br/>" + sh.data2.no_tipe_rumah + " (" + sh.data2.tipe_rumah + ")<br/>");
//             $('#isi_tagihan-modal').modal({
//                 backdrop: 'static',
//                 keyboard: false
//             });
//             //load data form
//             // for (let i in mkdt) {
//             //     $("#fm-isi_tagihan #" + i).val(mkdt[i]);
//             // }

//             // if (r.tagihan) {
//             //     it = 0;
//             //     let tg = r.tagihan
//             //     if (tg.length > 0) {
//             //         for (i = 0; i < tg.length; i++) {
//             //             if (i > 0)
//             //                 tambah();

//             //             fp = flatpickr("#fm-isi_tagihan #jatuh_tempo_tgl" + i, {
//             //                 altInput: true,
//             //                 altFormat: 'F j, Y',
//             //                 dateFormat: 'Y-m-d'
//             //             });
//             //             // console.log(tg[i]['id_keuangan']);
//             //             $("#fm-isi_tagihan #id_keuangan" + i).val(tg[i]['id_keuangan']);
//             //             $("#fm-isi_tagihan #nominal" + i).val(tg[i]['nominal']).keyup().change();
//             //             $("#fm-isi_tagihan #berita_acara" + i).val(tg[i]['berita_acara']);
//             //             document.querySelector("#fm-isi_tagihan #jatuh_tempo_tgl" + i)._flatpickr.setDate(tg[i]['jatuh_tempo_tgl']);
//             //         }
//             //     }
//             // }
//             // total('#fm-isi_tagihan');
//         },
//         error: function() {
//             $("#loading").addClass("hidden")
//             Swal.fire({
//                 //position: 'bottom-end',
//                 icon: 'error',
//                 title: "Terjadi kesalahan saat memuat data",
//                 showConfirmButton: false,
//                 timer: 1500
//             })
//             return;
//         }
//     });
// }

// $("#mk-jenis-diskon").change(function () {
//     if (this.value == "Harga Jual") {
//         $("#hjdis").removeClass("hidden")
//         // $("#umdis").addClass("hidden")
//     } else if (this.value == "Uang Muka") {
//         $("#hjdis").addClass("hidden")
//         // $("#umdis").removeClass("hidden")
//     }
//     sum_mktotal()
// })
$(
  "#add-form-isi-tagihan, #btn-ganti_nama, #add-form-btn-idk_keu, #btn-ganti_kavling",
).click(function (e) {
  e.preventDefault();
});

//sudah tidak di pakai
function save_isi_tagihan(e) {
  if (
    parseFloat(removeComma($("#total_cicilan_um").val() || 0)) > 0 ||
    parseFloat(removeComma($("#total_cicilan_bb").val() || 0)) > 0
  ) {
    if (
      $("#total_cicilan_um").val() != $("#mk-total_um").val() ||
      $("#total_cicilan_bb").val() != $("#mk-total_bb").val()
    ) {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "Total Cicilan tidak sesuai dengan total biaya",
        showConfirmButton: false,
        timer: 1500,
      });
      return false;
    }
  }
  let dt = {};
  dt[csrfName] = csrfHash;
  $("form#fm-idk_keu :input").each(function () {
    dt[this.name] = this.value;
  });

  let i = 0;
  for (var k in data_um) {
    if (!data_um.hasOwnProperty(k)) continue;
    var obj = data_um[k];

    for (var d in obj) {
      if (!obj.hasOwnProperty(d)) continue;
      var x = obj[d];
      dt[d + "[" + i + "]"] = x;
    }
    i++;
  }
  i = 0;
  for (var k in data_bb) {
    if (!data_bb.hasOwnProperty(k)) continue;
    var obj = data_bb[k];

    for (var d in obj) {
      if (!obj.hasOwnProperty(d)) continue;
      var x = obj[d];
      dt[d + "[" + i + "]"] = x;
    }
    i++;
  }

  $.ajax({
    url: base_url + "Keuangan/isi_tagihan",
    type: "post",
    data: dt,
    dataType: "json",
    beforeSend: function () {
      $("#add-form-isi-tagihan").html(
        'Menyimpan <i class="fa fa-spinner fa-spin"></i>',
      );
      $("#add-form-isi-tagihan").addClass("disabled");
    },
    success: function (r) {
      csrfHash = r.token;

      if (r.success === true) {
        Swal.fire({
          //position: 'bottom-end',
          icon: "success",
          title: r.messages || r.message || "Data berhasil disimpan",
          showConfirmButton: false,
          timer: 1500,
        }).then(function () {
          // $('.modal').modal('hide');
          load_kavling();
          hapus_seleksi();
          $("#add-form-isi-tagihan").html("Simpan");
          $("#add-form-isi-tagihan").removeClass("disabled");
        });
      } else {
        Swal.fire({
          //position: 'bottom-end',
          icon: "error",
          title: r.messages || r.message || "Terjadi kesalahan",
          showConfirmButton: false,
          // timer: 1500
        }).then(function () {
          $("#add-form-isi-tagihan").html("Simpan");
          $("#add-form-isi-tagihan").removeClass("disabled");
        });
      }
    },
    error: function () {
      Swal.fire({
        //position: 'bottom-end',
        icon: "error",
        title: "terjadi kesalahan",
        showConfirmButton: false,
      }).then(function () {
        // $('.modal').modal('hide');
        $("#add-form-isi-tagihan").html("Simpan");
        $("#add-form-isi-tagihan").removeClass("disabled");
      });
      $("#add-form-isi-tagihan").html("Simpan");
      $("#add-form-isi-tagihan").removeClass("disabled");
    },
  });
}

function badgeStatus(s) {
  return s == 1
    ? '<span class="badge badge-success">Sudah Cair</span>'
    : '<span class="badge badge-secondary">Belum Cair</span>';
}

/* ************************ dana akad ************************ */
let dajamState = {
  idKavling: null,
  idMkdt: null,
  sh: null,
  list: [],
  historyLoaded: false,
};

function syncDanaJaminanToken(response) {
  if (response && response.token) {
    csrfHash = response.token;
    $(`input[name="${csrfName}"]`).val(csrfHash);
  }
}

function dajamMoney(value) {
  return num_format(parseFloat(value || 0));
}

function dajamEscape(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function dajamBadgeStatus(status) {
  return parseInt(status) === 1
    ? '<span class="badge badge-success">Sudah Cair</span>'
    : '<span class="badge badge-secondary">Pengajuan</span>';
}

function dana_akad() {
  if (!editdtt[0]) {
    return swal("error", "Tidak ada kavling yang dipilih");
  }

  const sh = editdtt[0];
  const idKavling = sh.id.substr(3);

  if (!sh.data.id_mkdt) {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Belum ada data konsumen di kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
    );
  }

  if (sh.data2.status_mkdt != "Akad") {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "Belum Akad!",
    );
  }

  dajamState = {
    idKavling: idKavling,
    idMkdt: sh.data.id_mkdt,
    sh: sh,
    list: [],
    historyLoaded: false,
  };

  $("#dana_akad_modal").modal({
    backdrop: "static",
    keyboard: false,
  });
  loadDanaJaminanData();
}

function loadDanaJaminanData() {
  if (!dajamState.idKavling || !dajamState.idMkdt) return;

  $("#fm-dana_akad")[0].reset();
  $("#form-pencairan")[0].reset();
  $("#da-jaminan_here").html("");
  $("#da-pengajuan-item_here").html("");
  $("#tbl-riwayat tbody").html("");

  $.ajax({
    url: base_url + "keuangan/getDanaAkad",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: dajamState.idKavling,
      id_mkdt: dajamState.idMkdt,
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (r) {
      $("#loading").addClass("hidden");
      syncDanaJaminanToken(r);
      if (r.success === false) {
        return swal("error", "Terjadi kesalahan", r.messages || r.message || "Data tidak ditemukan");
      }

      dajamState.list = r.list_dajam || [];
      $("#da-id_mkdt, #dajam-pengajuan-id_mkdt").val(dajamState.idMkdt);
      $("#da-id_kavling, #dajam-pengajuan-id_kavling").val(dajamState.idKavling);
      $("#da-status_mkdt").text(r.mkdt?.status_mkdt || "-");
      $("#da-dajam_selesai").prop("checked", parseInt(r.mkdt?.dajam_selesai || 0) === 1);

      const sh = dajamState.sh;
      $(".label_alamat").html(
        dt_proyek.nama_proyek +
          "<br/>" +
          sh.data.nama_jalan +
          ", No." +
          sh.data.no_kavling +
          "<br/>" +
          sh.data2.no_tipe_rumah +
          " (" +
          sh.data2.tipe_rumah +
          ")<br/>",
      );
      $(".label_konsumen").text(sh.data2.nama_konsumen || sh.data.nama_konsumen || "-");

      $("#da-kpr_acc").val(r.mkdt?.harga_kpr_acc || 0);
      renderDanaJaminanItems(dajamState.list);
      renderPengajuanItems(dajamState.list);
      renderPengajuanTable(r.list_pengajuan || []);
      hitung_dana_akad();
    },
    error: function (a, b, c) {
      $("#loading").addClass("hidden");
      return swal("error", "Terjadi kesalahan", c);
    },
  });
}

function renderDanaJaminanItems(list) {
  if (!list.length) {
    $("#da-jaminan_here").html('<div class="keu-dj-empty">Belum ada master item dana jaminan.</div>');
    return;
  }

  let rows = "";
  $.each(list, function (i, v) {
    const idListDajam = v.id_list_dajam ? v.id_list_dajam : v.id_list_dajam_ori;
    const idDajam = v.id == null ? "n" + i : v.id;
    const isCair = parseInt(v.sudah_cair || 0) === 1;
    const nominalReadonly = isCair ? "readonly" : "";
    const cairDisabled = isCair ? "disabled" : "disabled";
    rows += `
      <tr>
        <td>
          <strong>${dajamEscape(v.nama_jaminan)}</strong>
          <input type="hidden" value="${idListDajam}" name="id_dajam[${idDajam}][id_list_dajam]" />
        </td>
        <td>
          <input type="text" value="${v.nominal ? v.nominal : 0}"
            name="id_dajam[${idDajam}][nominal]"
            class="form-control num daf"
            ${nominalReadonly}
            onchange="hitung_dana_akad()" />
        </td>
        <td class="text-center">
          <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" value="1"
              id="da-cair-${idDajam}"
              name="id_dajam[${idDajam}][sudah_cair]"
              onclick="is_cair(this, '${idDajam}')"
              ${isCair ? "checked disabled" : ""} />
            <label class="custom-control-label" for="da-cair-${idDajam}">${isCair ? "Cair" : "Belum"}</label>
          </div>
        </td>
        <td>
          <input type="text" value="${v.nominal_cair ? v.nominal_cair : 0}"
            name="id_dajam[${idDajam}][nominal_cair]"
            class="form-control num cl${idDajam}"
            ${isCair ? "disabled" : cairDisabled} />
        </td>
        <td>
          <input type="text" value="${v.tgl_cair ? v.tgl_cair : ""}"
            name="id_dajam[${idDajam}][tgl_cair]"
            class="form-control flatpickr-human-friendly fp-dajam cl${idDajam}"
            ${isCair ? "disabled" : cairDisabled} />
        </td>
        <td>
          <textarea rows="2" class="form-control cl${idDajam}"
            name="id_dajam[${idDajam}][keterangan]"
            ${isCair ? "disabled" : cairDisabled}>${dajamEscape(v.keterangan)}</textarea>
        </td>
      </tr>
    `;
  });

  $("#da-jaminan_here").html(`
    <div class="table-responsive">
      <table class="table table-sm table-bordered mb-0">
        <thead>
          <tr>
            <th>Nama Jaminan</th>
            <th width="18%">Nominal</th>
            <th width="12%">Status</th>
            <th width="18%">Nominal Cair</th>
            <th width="15%">Tanggal Cair</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>
    </div>
  `);

  flatpickr(".fp-dajam", {
    altInput: true,
    altFormat: "F j, Y",
    dateFormat: "Y-m-d",
  });
  $("#fm-dana_akad .num").keyup();
}

function renderPengajuanItems(list) {
  const available = list.filter(function (v) {
    return v.id && parseInt(v.sudah_cair || 0) !== 1 && parseFloat(v.nominal || 0) > 0;
  });

  if (!available.length) {
    $("#da-pengajuan-item_here").html('<div class="keu-dj-empty">Tidak ada item yang bisa diajukan. Simpan nominal dulu atau semua item sudah cair.</div>');
    return;
  }

  let rows = "";
  available.forEach(function (v) {
    rows += `
      <label class="d-flex align-items-center justify-content-between border rounded px-1 py-50 mb-50">
        <span>
          <input type="checkbox" name="items[]" value="${v.id}" class="mr-50">
          <strong>${dajamEscape(v.nama_jaminan)}</strong>
        </span>
        <span>Rp ${dajamMoney(v.nominal)}</span>
      </label>
    `;
  });
  $("#da-pengajuan-item_here").html(rows);
}

function renderPengajuanTable(rows) {
  const tb = document.querySelector("#tbl-riwayat tbody");
  tb.innerHTML = "";

  if (!rows.length) {
    tb.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Belum ada pengajuan.</td></tr>';
    return;
  }

  rows.forEach(function (row, i) {
    const details = row.details || [];
    const itemText = details.length
      ? details.map((d) => `${dajamEscape(d.nama_jaminan)} (Rp ${dajamMoney(d.nominal_pengajuan)})`).join("<br>")
      : "-";
    const lampiran = row.access_url
      ? `<a href="${row.access_url}" target="_blank" class="btn btn-link btn-sm">Lihat</a>`
      : "-";
    const action = parseInt(row.status_cair || 0) === 1
      ? '<span class="text-muted">Selesai</span>'
      : `<button type="button" class="btn btn-success btn-sm" onclick="toggleCairPengajuan(${row.id})">Cairkan</button>`;

    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${i + 1}</td>
      <td>${row.tanggal_pengajuan ?? ""}</td>
      <td>${itemText}</td>
      <td>${dajamBadgeStatus(row.status_cair)}</td>
      <td>${lampiran}</td>
      <td>${action}</td>
    `;
    tb.appendChild(tr);

    if (parseInt(row.status_cair || 0) !== 1) {
      const formRow = document.createElement("tr");
      formRow.id = `dajam-cair-row-${row.id}`;
      formRow.className = "d-none";
      formRow.innerHTML = `<td colspan="6">${renderCairForm(row)}</td>`;
      tb.appendChild(formRow);
    }
  });
}

function renderCairForm(row) {
  const today = new Date().toISOString().slice(0, 10);
  const detailRows = (row.details || []).map(function (d) {
    if (parseInt(d.status_cair || 0) === 1) {
      return `
        <tr>
          <td><strong>${dajamEscape(d.nama_jaminan)}</strong></td>
          <td>Rp ${dajamMoney(d.nominal_cair || d.nominal_pengajuan)}</td>
          <td>${d.tanggal_cair || "-"}</td>
          <td>${dajamEscape(d.keterangan_cair || "-")}</td>
        </tr>
      `;
    }

    return `
      <tr>
        <td><strong>${dajamEscape(d.nama_jaminan)}</strong></td>
        <td>
          <input type="text" class="form-control num" name="items[${d.id}][nominal_cair]" value="${d.nominal_pengajuan || 0}">
        </td>
        <td>
          <input type="date" class="form-control" name="items[${d.id}][tanggal_cair]" value="${today}">
        </td>
        <td>
          <textarea class="form-control" rows="2" name="items[${d.id}][keterangan_cair]" placeholder="Keterangan cair"></textarea>
        </td>
      </tr>
    `;
  }).join("");

  return `
    <form id="dajam-cair-form-${row.id}" onsubmit="submitCairPengajuan(${row.id}); return false;">
      <div class="table-responsive">
        <table class="table table-sm table-bordered mb-1">
          <thead>
            <tr>
              <th>Item</th>
              <th width="22%">Nominal Cair</th>
              <th width="18%">Tanggal Cair</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>${detailRows}</tbody>
        </table>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Simpan Pencairan</button>
    </form>
  `;
}

function toggleCairPengajuan(id) {
  $(`#dajam-cair-row-${id}`).toggleClass("d-none");
  $(`#dajam-cair-form-${id} .num`).keyup();
}

function hitung_dana_akad() {
  let total = parseFloat(removeComma($("#da-kpr_acc").val())) || 0;
  let totalDajam = 0;
  $(".daf").each(function () {
    totalDajam += parseFloat(removeComma($(this).val())) || 0;
  });
  const hasilAkad = total - totalDajam;
  $("#da-total_dajam").val(totalDajam);
  $("#da-hasil_akad").val(hasilAkad);
  $("#da-kpr_acc-label").text(dajamMoney(total));
  $("#da-total_dajam-label").text(dajamMoney(totalDajam));
  $("#da-hasil_akad-label").text(dajamMoney(hasilAkad));
}

function is_cair(e, id) {
  const isTrue = $(e).prop("checked");
  $(`.cl${id}`).prop("disabled", !isTrue);
  if (isTrue) {
    const nominal = $(`[name="id_dajam[${id}][nominal]"]`).val();
    const nominalCair = $(`[name="id_dajam[${id}][nominal_cair]"]`);
    if (parseFloat(removeComma(nominalCair.val())) <= 0) {
      nominalCair.val(nominal).keyup();
    }
  }
}

function save_dana_akad() {
  $.ajax({
    url: base_url + "keuangan/saveDanaAkad",
    type: "post",
    data: $("#fm-dana_akad").serialize() + "&" + csrfName + "=" + csrfHash,
    dataType: "json",
    beforeSend: function () {
      simpanBtn("#add-form-btn-dana_akad", true);
    },
    success: function (r) {
      syncDanaJaminanToken(r);
      simpanBtn("#add-form-btn-dana_akad", false);
      if (r.success === true) {
        swal("success", r.messages || r.message || "Data berhasil disimpan");
        loadDanaJaminanData();
        loadDajamHistory(true);
        load_kavling();
      } else {
        swal("error", "Terjadi kesalahan", r.messages || r.message || "Terjadi kesalahan");
      }
    },
    error: function () {
      Swal.fire({
        icon: "error",
        title: "Terjadi kesalahan",
        showConfirmButton: false,
      });
      simpanBtn("#add-form-btn-dana_akad", false);
    },
  });
}

function savePengajuanDajam() {
  if (!$("#form-pencairan input[name='items[]']:checked").length) {
    return swal("error", "Gagal Menyimpan Data", "Pilih minimal satu item yang diajukan");
  }

  const fd = new FormData($("#form-pencairan")[0]);
  fd.append(csrfName, csrfHash);

  $.ajax({
    url: base_url + "pencairan/store",
    type: "post",
    contentType: false,
    processData: false,
    data: fd,
    dataType: "json",
    beforeSend: function () {
      simpanBtn("#btn-saveDanaJaminan", true);
    },
    success: function (r) {
      syncDanaJaminanToken(r);
      simpanBtn("#btn-saveDanaJaminan", false);
      if (r.success === true) {
        swal("success", r.messages || r.message || "Pengajuan berhasil disimpan");
        loadDanaJaminanData();
        loadDajamHistory(true);
      } else {
        swal("error", "Terjadi kesalahan", r.messages || r.message || "Terjadi kesalahan");
      }
    },
    error: function () {
      simpanBtn("#btn-saveDanaJaminan", false);
      swal("error", "Terjadi kesalahan", "Pengajuan gagal disimpan");
    },
  });
}

function submitCairPengajuan(id) {
  const fd = new FormData($(`#dajam-cair-form-${id}`)[0]);
  fd.append("id_mkdt", dajamState.idMkdt);
  fd.append(csrfName, csrfHash);

  $.ajax({
    url: base_url + "pencairan/cairkan/" + id,
    type: "post",
    contentType: false,
    processData: false,
    data: fd,
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (r) {
      $("#loading").addClass("hidden");
      syncDanaJaminanToken(r);
      if (r.success === true) {
        swal("success", r.messages || r.message || "Pencairan berhasil disimpan");
        loadDanaJaminanData();
        loadDajamHistory(true);
        load_kavling();
      } else {
        swal("error", "Terjadi kesalahan", r.messages || r.message || "Terjadi kesalahan");
      }
    },
    error: function () {
      $("#loading").addClass("hidden");
      swal("error", "Terjadi kesalahan", "Pencairan gagal disimpan");
    },
  });
}

function loadDajamHistory(force = false) {
  if (!dajamState.idKavling) return;
  if (dajamState.historyLoaded && !force) return;

  $.ajax({
    url: base_url + "pencairan/history/" + dajamState.idKavling,
    type: "get",
    dataType: "json",
    success: function (r) {
      syncDanaJaminanToken(r);
      dajamState.historyLoaded = true;
      const rows = r.data || [];
      if (!rows.length) {
        $("#da-history_here").html('<div class="keu-dj-empty">Belum ada history dana jaminan.</div>');
        return;
      }

      let html = `
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Aksi</th>
                <th>Deskripsi</th>
                <th>User</th>
              </tr>
            </thead>
            <tbody>
      `;
      rows.forEach(function (row) {
        html += `
          <tr>
            <td>${row.created_at || ""}</td>
            <td><span class="badge badge-light-primary">${dajamEscape(row.aksi)}</span></td>
            <td>${dajamEscape(row.deskripsi)}</td>
            <td>${dajamEscape(row.username || "-")}</td>
          </tr>
        `;
      });
      html += "</tbody></table></div>";
      $("#da-history_here").html(html);
    },
  });
}

/* ************************ pencairan bank kpr ************************ */
let bankKprState = {
  idKavling: null,
  idMkdt: null,
  sh: null,
  rows: [],
  banks: [],
  summary: {},
  mkdt: {},
};

function bankKprMoney(value) {
  return num_format(parseFloat(value || 0));
}

function bankKprEscape(value) {
  return dajamEscape(value);
}

function bankKprBadge(status) {
  if (status === "cair") {
    return '<span class="badge badge-success">Cair</span>';
  }
  if (status === "void") {
    return '<span class="badge badge-light-danger">Void</span>';
  }
  return '<span class="badge badge-secondary">Draft</span>';
}

function pencairan_bank() {
  if (!editdtt[0]) {
    return swal("error", "Tidak ada kavling yang dipilih");
  }

  const sh = editdtt[0];
  const idKavling = sh.id.substr(3);

  if (!sh.data.id_mkdt) {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Belum ada data konsumen di kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
    );
  }

  if (sh.data2.status_mkdt != "Akad") {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "Belum Akad!",
    );
  }

  bankKprState = {
    idKavling: idKavling,
    idMkdt: sh.data.id_mkdt,
    sh: sh,
    rows: [],
    banks: [],
    summary: {},
    mkdt: {},
  };

  loadBankKprData({
    openModal: true,
    warnMissingDajam: true,
  });
}

function loadBankKprData(options = {}) {
  if (!bankKprState.idKavling || !bankKprState.idMkdt) return;

  $("#form-bank-kpr")[0].reset();
  $("#tbl-bank-kpr tbody").html("");
  $("#bank-kpr-current-file").html("");

  $.ajax({
    url: base_url + "keuangan/pencairan-bank/get",
    type: "post",
    data: {
      [csrfName]: csrfHash,
      id_kavling: bankKprState.idKavling,
      id_mkdt: bankKprState.idMkdt,
    },
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
    success: function (r) {
      $("#loading").addClass("hidden");
      syncDanaJaminanToken(r);
      if (r.success === false) {
        return swal("error", "Terjadi kesalahan", r.messages || r.message || "Data tidak ditemukan");
      }

      bankKprState.rows = r.rows || [];
      bankKprState.banks = r.banks || [];
      bankKprState.summary = r.summary || {};
      bankKprState.mkdt = r.mkdt || {};

      if (options.warnMissingDajam && !bankKprState.summary.has_dana_jaminan_nominal) {
        return swal(
          "warning",
          "Dana Jaminan belum diisi",
          "Isi nominal Dana Jaminan dulu sebelum mencatat pencairan bank KPR.",
        );
      }

      if (options.openModal) {
        $("#bank_kpr_modal").modal({
          backdrop: "static",
          keyboard: false,
        });
      }

      renderBankKprHeader();
      renderBankKprOptions();
      renderBankKprSummary();
      renderBankKprRows();
      resetBankKprForm();
    },
    error: function (a, b, c) {
      $("#loading").addClass("hidden");
      return swal("error", "Terjadi kesalahan", c);
    },
  });
}

function renderBankKprHeader() {
  const sh = bankKprState.sh;
  $("#bank-kpr-id-mkdt").val(bankKprState.idMkdt);
  $("#bank-kpr-id-kavling").val(bankKprState.idKavling);
  $("#bank-kpr-label-alamat").html(
    dt_proyek.nama_proyek +
      "<br/>" +
      sh.data.nama_jalan +
      ", No." +
      sh.data.no_kavling +
      "<br/>" +
      sh.data2.no_tipe_rumah +
      " (" +
      sh.data2.tipe_rumah +
      ")<br/>",
  );
  $("#bank-kpr-label-konsumen").text(sh.data2.nama_konsumen || sh.data.nama_konsumen || "-");
  $("#bank-kpr-status-mkdt").text(bankKprState.mkdt.status_mkdt || "-");
  $("#bank-kpr-bank-akad").text(bankKprState.mkdt.bank || bankKprState.sh.data2.bank || "-");
}

function renderBankKprOptions() {
  let options = '<option value="">Pilih Bank</option>';
  bankKprState.banks.forEach(function (bank) {
    options += `<option value="${bank.id}">${bankKprEscape(bank.bank)}${bank.keterangan ? " (" + bankKprEscape(bank.keterangan) + ")" : ""}</option>`;
  });
  $("#bank-kpr-id-bank").html(options);
}

function renderBankKprSummary() {
  const s = bankKprState.summary || {};
  $("#bank-kpr-plafon-label").text(bankKprMoney(s.nominal_plafon));
  $("#bank-kpr-total-cair-label").text(bankKprMoney(s.total_cair));
  $("#bank-kpr-retensi-label").text(bankKprMoney(s.total_retensi));
  $("#bank-kpr-sisa-label").text(bankKprMoney(s.sisa_plafon));
}

function renderBankKprRows() {
  const tb = document.querySelector("#tbl-bank-kpr tbody");
  tb.innerHTML = "";

  if (!bankKprState.rows.length) {
    tb.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Belum ada pencairan bank.</td></tr>';
    return;
  }

  bankKprState.rows.forEach(function (row, i) {
    const lampiran = row.access_url
      ? `<a href="${row.access_url}" target="_blank" class="btn btn-link btn-sm">Lihat</a>`
      : "-";
    const isVoid = row.status === "void";
    const action = isVoid
      ? '<span class="text-muted">Void</span>'
      : `
        <button type="button" class="btn btn-outline-primary btn-sm" title="Edit pencairan" onclick="editBankKprDisbursement(${row.id})">
          <i class="fas fa-edit"></i>
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm ml-25" title="Void pencairan" onclick="voidBankKprDisbursement(${row.id})">
          <i class="fas fa-ban"></i>
        </button>
      `;

    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${i + 1}</td>
      <td>${bankKprBadge(row.status)}</td>
      <td>${bankKprEscape(row.bank || "-")}</td>
      <td>${row.tanggal_cair ? format_date(row.tanggal_cair) : "-"}</td>
      <td class="text-right">Rp ${bankKprMoney(row.nominal_cair)}</td>
      <td class="text-right">Rp ${bankKprMoney(row.nominal_retensi)}</td>
      <td>${lampiran}</td>
      <td>${action}</td>
    `;
    tb.appendChild(tr);
  });
}

function resetBankKprForm() {
  $("#form-bank-kpr")[0].reset();
  $("#bank-kpr-id").val("");
  $("#bank-kpr-id-mkdt").val(bankKprState.idMkdt);
  $("#bank-kpr-id-kavling").val(bankKprState.idKavling);
  $("#bank-kpr-status").val("draft");
  $("#bank-kpr-id-bank").val(bankKprState.mkdt.id_bank || "");
  $("#bank-kpr-nominal-plafon").val(bankKprState.summary.nominal_plafon || bankKprState.mkdt.harga_kpr_acc || 0);
  $("#bank-kpr-nominal-cair").val(0);
  $("#bank-kpr-nominal-retensi").val(bankKprState.summary.total_dana_jaminan || 0);
  $("#bank-kpr-current-file").html("");
  $("#bank_kpr_modal .num").keyup();
}

function findBankKprRow(id) {
  return bankKprState.rows.find(function (row) {
    return parseInt(row.id) === parseInt(id);
  });
}

function editBankKprDisbursement(id) {
  const row = findBankKprRow(id);
  if (!row) return;

  $("#bank-kpr-id").val(row.id);
  $("#bank-kpr-id-mkdt").val(row.id_mkdt);
  $("#bank-kpr-id-kavling").val(row.id_kavling);
  $("#bank-kpr-id-bank").val(row.id_bank || "");
  $("#bank-kpr-nominal-plafon").val(row.nominal_plafon || 0);
  $("#bank-kpr-nominal-cair").val(row.nominal_cair || 0);
  $("#bank-kpr-nominal-retensi").val(row.nominal_retensi || 0);
  $("#bank-kpr-tanggal-cair").val(row.tanggal_cair || "");
  $("#bank-kpr-rekening").val(row.rekening_tujuan || "");
  $("#bank-kpr-referensi").val(row.no_referensi || "");
  $("#bank-kpr-keterangan").val(row.keterangan || "");
  $("#bank-kpr-status").val(row.status === "cair" ? "cair" : "draft");
  $("#bank-kpr-current-file").html(
    row.access_url
      ? `<a href="${row.access_url}" target="_blank" class="btn btn-outline-primary btn-sm">Lihat bukti tersimpan</a>`
      : "",
  );
  $("#bank_kpr_modal .num").keyup();
  $("#bank-kpr-form-tab").tab("show");
}

function saveBankKprDisbursement() {
  const fd = new FormData($("#form-bank-kpr")[0]);
  fd.append(csrfName, csrfHash);

  $.ajax({
    url: base_url + "keuangan/pencairan-bank/save",
    type: "post",
    contentType: false,
    processData: false,
    data: fd,
    dataType: "json",
    beforeSend: function () {
      simpanBtn("#btn-save-bank-kpr", true);
    },
    success: function (r) {
      syncDanaJaminanToken(r);
      simpanBtn("#btn-save-bank-kpr", false);
      if (r.success === true) {
        swal("success", r.messages || r.message || "Pencairan bank berhasil disimpan");
        loadBankKprData();
        load_kavling();
        $("#bank-kpr-history-tab").tab("show");
      } else {
        swal("error", "Terjadi kesalahan", r.messages || r.message || "Terjadi kesalahan");
      }
    },
    error: function () {
      simpanBtn("#btn-save-bank-kpr", false);
      swal("error", "Terjadi kesalahan", "Pencairan bank gagal disimpan");
    },
  });
}

function voidBankKprDisbursement(id) {
  Swal.fire({
    title: "Void pencairan bank?",
    text: "Ledger income terkait akan ikut di-void.",
    type: "warning",
    showCancelButton: true,
    confirmButtonText: "Ya, void",
    cancelButtonText: "Batal",
    confirmButtonClass: "btn btn-danger",
    cancelButtonClass: "btn btn-outline-secondary ml-1",
    buttonsStyling: false,
  }).then(function (result) {
    if (!result.value) return;

    $.ajax({
      url: base_url + "keuangan/pencairan-bank/void/" + id,
      type: "post",
      data: {
        [csrfName]: csrfHash,
      },
      dataType: "json",
      beforeSend: function () {
        $("#loading").removeClass("hidden");
      },
      success: function (r) {
        $("#loading").addClass("hidden");
        syncDanaJaminanToken(r);
        if (r.success === true) {
          swal("success", r.messages || r.message || "Pencairan bank berhasil di-void");
          loadBankKprData();
          load_kavling();
        } else {
          swal("error", "Terjadi kesalahan", r.messages || r.message || "Terjadi kesalahan");
        }
      },
      error: function () {
        $("#loading").addClass("hidden");
        swal("error", "Terjadi kesalahan", "Void pencairan bank gagal");
      },
    });
  });
}

// ################################## Pencairan Akad ##################################
function pencairan_akad() {
  if (!editdtt[0]) {
    return swal("error", "Tidak ada kavling yang dipilih");
  }

  const sh = editdtt[0];
  const idKavling = sh.id.substr(3);

  if (!sh.data.id_mkdt) {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Belum ada data konsumen di kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling,
    );
  }

  if (sh.data2.status_mkdt != "Akad") {
    return swal(
      "error",
      "Terjadi kesalahan",
      "Kavling" + sh.data.nama_jalan + ", No." + sh.data.no_kavling + "Belum Akad!",
    );
  }

  pencairanAkadState = {
    idKavling: idKavling,
    idMkdt: sh.data.id_mkdt,
    sh: sh,
    mkdt: {},
    plan: null,
    items: [],
    listDajam: [],
    pengajuan: [],
  };

  loadPencairanAkadData(true);
}

$(".modal").on("hidden.bs.modal", function () {
  data_um = {};
  data_bb = {};
});

$("#form-pencairan").on("submit", function (e) {
  e.preventDefault();
  savePengajuanDajam();
});

$("#form-bank-kpr").on("submit", function (e) {
  e.preventDefault();
  saveBankKprDisbursement();
});

$("#keu-history-dajam-tab").on("shown.bs.tab", function () {
  loadDajamHistory();
});

/****************************** end of dana akad ****************************************/
/****************************** end of keunagan ****************************************/
/****************************** Cash Out (API V2) ****************************************/
var CASHOUT_MAX_LAMPIRAN_BYTES = 10 * 1024 * 1024;
var CASHOUT_ALLOWED_LAMPIRAN_EXTS = ["pdf", "jpg", "jpeg", "png", "webp"];

var siteplanCashoutState = {
  idKavling: null,
  idProyek: 0,
  kavling: null,
  konsumen: null,
  riwayat: [],
  sumberTersedia: [],
  canManage: true,
  metaCache: {},
  metaReqSeq: 0,
  contextReqSeq: 0,
  selectedFile: null,
  fileObjectUrl: null,
  coaAutoMatched: false,
  nominalAutoFilledFromSumber: false,
  isSubmitting: false,
  isResetting: false,
  eventsBound: false,
};

function cashoutV2Endpoint(path) {
  const root = String(typeof base_url !== "undefined" ? base_url : "/").replace(/\/+$/, "");
  const suffix = String(path || "").replace(/^\/+/, "");
  return root + "/" + suffix;
}

function cashoutEscapeHtml(value) {
  return String(value == null ? "" : value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function cashoutRound2(value) {
  const n = Number(value || 0);
  if (!isFinite(n)) return 0;
  return Math.round(n * 100) / 100;
}

function cashoutToNumericString(value) {
  const val = cashoutRound2(value);
  if (Math.abs(val - Math.round(val)) < 0.0001) {
    return String(Math.round(val));
  }
  return val.toFixed(2);
}

function cashoutBiayaToNumber(value) {
  if (value === null || value === undefined || value === "") return 0;
  return parseFloat(String(value).replace(/,/g, "")) || 0;
}

function cashoutParseAmount(raw) {
  if (typeof raw === "number") {
    return isFinite(raw) ? cashoutRound2(Math.max(0, raw)) : 0;
  }
  if (raw == null) return 0;
  const str = String(raw).trim();
  if (!str) return 0;

  let cleaned = str.replace(/[^\d.,-]/g, "");
  if (!cleaned) return 0;

  const hasComma = cleaned.indexOf(",") !== -1;
  const hasDot = cleaned.indexOf(".") !== -1;

  if (hasComma && hasDot) {
    if (cleaned.lastIndexOf(",") > cleaned.lastIndexOf(".")) {
      cleaned = cleaned.replace(/\./g, "").replace(",", ".");
    } else {
      cleaned = cleaned.replace(/,/g, "");
    }
  } else if (hasComma) {
    const commaParts = cleaned.split(",");
    if (commaParts.length > 2) {
      cleaned = cleaned.replace(/,/g, "");
    } else {
      const afterComma = commaParts[1] || "";
      cleaned = afterComma.length <= 2 ? commaParts[0] + "." + afterComma : cleaned.replace(/,/g, "");
    }
  } else if (hasDot) {
    const dotParts = cleaned.split(".");
    if (dotParts.length > 2) {
      cleaned = cleaned.replace(/\./g, "");
    } else {
      const afterDot = dotParts[1] || "";
      if (afterDot.length === 3 && dotParts[0].length >= 1) {
        cleaned = cleaned.replace(/\./g, "");
      }
    }
  }

  const num = parseFloat(cleaned);
  return isFinite(num) ? cashoutRound2(Math.max(0, num)) : 0;
}

function cashoutFormatRupiah(amount) {
  const num = cashoutRound2(amount);
  const hasFraction = Math.abs(num - Math.round(num)) > 0.004;
  return (
    "Rp " +
    num.toLocaleString("id-ID", {
      minimumFractionDigits: hasFraction ? 2 : 0,
      maximumFractionDigits: hasFraction ? 2 : 0,
    })
  );
}

function cashoutFormatDate(dateStr) {
  if (!dateStr) return "-";
  const raw = String(dateStr).trim();
  const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/);
  if (!match) return raw;
  const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
  const monthIdx = parseInt(match[2], 10) - 1;
  const monthLabel = months[monthIdx] || match[2];
  return match[3] + " " + monthLabel + " " + match[1];
}

function cashoutFormatBytes(bytes) {
  const size = Number(bytes || 0);
  if (size < 1024) return size + " B";
  if (size < 1024 * 1024) return (size / 1024).toFixed(1) + " KB";
  return (size / (1024 * 1024)).toFixed(2) + " MB";
}

function cashoutTodayIso() {
  const now = new Date();
  const mm = String(now.getMonth() + 1).padStart(2, "0");
  const dd = String(now.getDate()).padStart(2, "0");
  return now.getFullYear() + "-" + mm + "-" + dd;
}

function syncCashoutCsrf(res) {
  if (res && res.token && typeof csrfHash !== "undefined") {
    csrfHash = res.token;
    if (typeof csrfName !== "undefined" && csrfName) {
      $('input[name="' + csrfName + '"]').val(csrfHash);
    }
  }
}

function cashoutCsrfHeaders() {
  const headers = {};
  if (typeof csrfHash !== "undefined" && csrfHash) {
    headers["X-CSRF-TOKEN"] = csrfHash;
  }
  return headers;
}

function extractCashoutError(xhr, fallback) {
  let json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
  if (!json && xhr && xhr.responseText) {
    try {
      json = JSON.parse(xhr.responseText);
    } catch (e) {
      json = null;
    }
  }
  if (json) {
    syncCashoutCsrf(json);
    let msg = json.messages || json.message || "";
    if (json.errors && typeof json.errors === "object") {
      const details = [];
      Object.keys(json.errors).forEach(function (key) {
        if (json.errors[key]) {
          details.push(String(json.errors[key]));
        }
      });
      if (details.length > 0 && (!msg || details.join(" ").indexOf(msg) === -1)) {
        msg = msg ? msg + " (" + details.join("; ") + ")" : details.join("; ");
      }
    }
    if (msg) return String(msg);
  }
  return fallback || "Terjadi kesalahan pada server.";
}

function showCashoutAlert(type, message) {
  const $area = $("#co-alert-area");
  if (!$area.length) return;
  const cls = type === "success" ? "alert-success" : type === "warning" ? "alert-warning" : "alert-danger";
  const icon =
    type === "success"
      ? "fas fa-check-circle"
      : type === "warning"
        ? "fas fa-exclamation-triangle"
        : "fas fa-exclamation-circle";
  $area
    .removeClass("d-none alert-danger alert-success alert-warning alert-info")
    .addClass(cls)
    .html('<i class="' + icon + ' mr-50" aria-hidden="true"></i>' + cashoutEscapeHtml(message || ""));
  const $body = $("#modal-cashout-keu .keu-co-body");
  if ($body.length && type !== "success") {
    $body.scrollTop(0);
  }
}

function clearCashoutAlert() {
  const $area = $("#co-alert-area");
  if (!$area.length) return;
  $area
    .addClass("d-none")
    .removeClass("alert-danger alert-success alert-warning alert-info")
    .empty();
}

function renderCashoutBiayaMkdt(biaya = {}) {
  const data = biaya && typeof biaya === "object" && !Array.isArray(biaya) ? biaya : {};
  $("#fm-co-biaya-mkdt [data-cashout-biaya-mkdt]").each(function () {
    const key = $(this).attr("data-cashout-biaya-mkdt");
    $(this).html("Rp. " + num_format(cashoutBiayaToNumber(data[key])));
  });
}

function ensureCashoutDatePicker() {
  const input = document.getElementById("co-tgl_bayar");
  if (!input) return null;
  if (!input._flatpickr && typeof flatpickr === "function") {
    flatpickr(input, {
      altInput: true,
      altFormat: "F j, Y",
      dateFormat: "Y-m-d",
    });
  }
  return input._flatpickr || null;
}

function setCashoutDateValue(dateStr) {
  const iso = dateStr || cashoutTodayIso();
  const fp = ensureCashoutDatePicker();
  if (fp && typeof fp.setDate === "function") {
    fp.setDate(iso, false, "Y-m-d");
  } else {
    $("#co-tgl_bayar").val(iso);
  }
}

function getCashoutDateValue() {
  const input = document.getElementById("co-tgl_bayar");
  if (!input) return "";
  if (input._flatpickr && input._flatpickr.selectedDates && input._flatpickr.selectedDates.length > 0) {
    return input._flatpickr.formatDate(input._flatpickr.selectedDates[0], "Y-m-d");
  }
  return $.trim($(input).val() || "");
}

function setCashoutNominalInputValue(amount) {
  const $el = $("#co-nominal");
  const val = cashoutRound2(amount);
  const el = $el[0];
  if (val <= 0) {
    if (el && el.cleave && typeof el.cleave.setRawValue === "function") {
      el.cleave.setRawValue("");
    } else {
      $el.val("");
    }
    return;
  }
  const formatted = num_format(val);
  $el.val(formatted);
  if (el && el.cleave && typeof el.cleave.setRawValue === "function") {
    el.cleave.setRawValue(cashoutToNumericString(val));
  } else {
    $el.trigger("keyup");
  }
}

function resolveCashoutKavlingId(idKav) {
  if (idKav !== null && idKav !== undefined && String(idKav).trim() !== "") {
    const parsed = parseInt(idKav, 10);
    if (parsed > 0) return parsed;
  }
  const activeEditdtt =
    typeof window.editdtt !== "undefined"
      ? window.editdtt
      : typeof editdtt !== "undefined"
        ? editdtt
        : null;
  if (Array.isArray(activeEditdtt) && activeEditdtt[0]) {
    const sh = activeEditdtt[0];
    if (sh.data && sh.data.id_kavling) {
      const fromData = parseInt(sh.data.id_kavling, 10);
      if (fromData > 0) return fromData;
    }
    if (typeof sh.id === "string" && sh.id.length > 3) {
      const fromShId = parseInt(sh.id.substr(3), 10);
      if (fromShId > 0) return fromShId;
    }
  }
  return 0;
}

function renderCashoutKavlingHero(kavling) {
  const kav = kavling || {};
  const fallbackKav = [kav.nama_jalan, kav.no_kavling ? "No. " + kav.no_kavling : ""]
    .filter(Boolean)
    .join(" ");
  const kavLabel = kav.kavling_label || fallbackKav || ("Kavling #" + (kav.id_kavling || ""));
  const headerParts = [kav.nama_proyek, kav.nama_cluster, kavLabel].filter(function (part) {
    return Boolean(part && String(part).trim() !== "");
  });
  const headerText = headerParts.join(" · ") || "-";

  const tipeName = String(kav.nama_tipe || kav.tipe_rumah || kav.tipe_manual || "").trim();
  const noTipe = String(kav.no_tipe_rumah || "").trim();
  let tipeInfo = "";
  if (tipeName && noTipe) {
    tipeInfo = "Tipe " + tipeName + " (" + noTipe + ")";
  } else if (tipeName || noTipe) {
    tipeInfo = "Tipe " + (tipeName || noTipe);
  }
  if (kav.luas_kavling) {
    tipeInfo = tipeInfo ? tipeInfo + " · LT " + kav.luas_kavling + " m²" : "LT " + kav.luas_kavling + " m²";
  }

  let html =
    '<span class="d-block text-light">' +
    '<i class="fas fa-map-marker-alt mr-50" aria-hidden="true"></i>' +
    cashoutEscapeHtml(headerText) +
    "</span>";
  if (tipeInfo) {
    html +=
      '<small class="d-block text-light mt-25" style="opacity:.88;">' +
      '<i class="fas fa-home mr-50" aria-hidden="true"></i>' +
      cashoutEscapeHtml(tipeInfo) +
      "</small>";
  }
  $("#modal-cashout-keu .label_alamat").html(html);
}

function initCashoutSelect2($el, options) {
  if (!$.fn || typeof $.fn.select2 !== "function" || !$el || !$el.length) {
    return;
  }
  if ($el.hasClass("select2-hidden-accessible")) {
    $el.select2("destroy");
  }
  $el.select2(
    $.extend(
      {
        width: "100%",
        dropdownParent: $("#modal-cashout-keu"),
      },
      options || {},
    ),
  );
}

function buildCashoutGroupedCoaOptionsHtml(coaOptions, emptyLabel) {
  const groups = {};
  const groupOrder = [];

  (coaOptions || []).forEach(function (opt) {
    const groupKey = opt.parent_id ? String(opt.parent_id) : "__root__";
    const groupLabel = opt.parent_no_akun
      ? opt.parent_no_akun + (opt.parent_nama_akun ? " — " + opt.parent_nama_akun : "")
      : "Akun Utama (Tanpa Induk)";

    if (!groups[groupKey]) {
      groups[groupKey] = { label: groupLabel, items: [] };
      groupOrder.push(groupKey);
    }
    groups[groupKey].items.push(opt);
  });

  let html = '<option value="">' + cashoutEscapeHtml(emptyLabel || "-- Pilih Akun COA --") + "</option>";
  groupOrder.forEach(function (key) {
    const grp = groups[key];
    html += '<optgroup label="' + cashoutEscapeHtml(grp.label) + '">';
    grp.items.forEach(function (item) {
      const id = Number(item.id || 0);
      const label = (item.no_akun || "") + " - " + (item.nama_akun || "");
      html += '<option value="' + id + '">' + cashoutEscapeHtml(label) + "</option>";
    });
    html += "</optgroup>";
  });

  return html;
}

function getCashoutActiveMeta() {
  const key = String(siteplanCashoutState.idProyek || 0);
  return (
    siteplanCashoutState.metaCache[key] || {
      list_item_cashout: [],
      item_defaults: [],
      coa_options: [],
      coa_kas_options: [],
    }
  );
}

function updateCashoutCoaHint(mode, itemLabel, coaLabel) {
  const $hint = $("#co-coa-auto-hint");
  if (!$hint.length) return;
  $hint.removeClass("is-auto text-danger");

  if (mode === "empty") {
    $hint
      .addClass("text-danger")
      .text("Proyek ini belum memiliki akun COA Leaf aktif. Tambahkan akun di Master COA terlebih dahulu.");
    return;
  }
  if (mode === "auto") {
    $hint
      .addClass("is-auto")
      .html(
        '<i class="fas fa-magic mr-25" aria-hidden="true"></i>Otomatis terisi dari default item <strong>' +
          cashoutEscapeHtml(itemLabel || "") +
          "</strong> (" +
          cashoutEscapeHtml(coaLabel || "") +
          ").",
      );
    return;
  }
  if (mode === "inactive") {
    $hint.text("COA default item sedang nonaktif. Silakan pilih akun COA biaya aktif secara manual.");
    return;
  }
  if (mode === "manual") {
    $hint.text("Item ini belum dipetakan. Silakan pilih akun COA biaya secara manual.");
    return;
  }
  $hint.text("Akun COA biaya terisi otomatis jika item sudah dipetakan.");
}

function applyCashoutDefaultCoa() {
  const itemId = Number($("#co-untuk_pembayaran").val() || 0);
  const meta = getCashoutActiveMeta();
  const coaOpts = Array.isArray(meta.coa_options) ? meta.coa_options : [];

  if (itemId <= 0) {
    if (siteplanCashoutState.coaAutoMatched) {
      siteplanCashoutState.coaAutoMatched = false;
      $("#co-id_coa").val("").trigger("change.select2");
    }
    updateCashoutCoaHint(coaOpts.length === 0 ? "empty" : "default");
    return;
  }

  const defaults =
    Array.isArray(meta.item_defaults) && meta.item_defaults.length > 0
      ? meta.item_defaults
      : Array.isArray(meta.list_item_cashout)
        ? meta.list_item_cashout
        : [];

  const found = defaults.find(function (it) {
    return Number(it.id_item_cashout || it.id || 0) === itemId;
  });

  if (found && found.id_coa) {
    const coaExists = coaOpts.some(function (c) {
      return Number(c.id) === Number(found.id_coa);
    });
    if (coaExists && Number(found.coa_is_active) !== 0) {
      siteplanCashoutState.coaAutoMatched = true;
      $("#co-id_coa").val(String(found.id_coa)).trigger("change.select2");
      updateCashoutCoaHint(
        "auto",
        found.nama_item || found.item || "",
        (found.no_akun || "") + " - " + (found.nama_akun || ""),
      );
      return;
    }
    siteplanCashoutState.coaAutoMatched = false;
    updateCashoutCoaHint("inactive");
    return;
  }

  if (siteplanCashoutState.coaAutoMatched) {
    siteplanCashoutState.coaAutoMatched = false;
    $("#co-id_coa").val("").trigger("change.select2");
  }
  updateCashoutCoaHint(coaOpts.length === 0 ? "empty" : "manual");
}

function populateCashoutMetaDropdowns(meta) {
  const wasResetting = siteplanCashoutState.isResetting;
  siteplanCashoutState.isResetting = true;
  try {
    const data = meta || {};
    const items = Array.isArray(data.list_item_cashout) ? data.list_item_cashout : [];
    const coaOpts = Array.isArray(data.coa_options) ? data.coa_options : [];
    const coaKasOpts = Array.isArray(data.coa_kas_options) ? data.coa_kas_options : [];

    let itemHtml = '<option value="">-- Pilih Item Cashout --</option>';
    items.forEach(function (item) {
      const id = Number(item.id_item_cashout || item.id || 0);
      if (id <= 0) return;
      const hasDefault = item.id_coa && Number(item.coa_is_active) !== 0;
      const suffix = hasDefault && item.no_akun ? " [" + item.no_akun + "]" : "";
      const label = (item.nama_item || item.item || "Item #" + id) + suffix;
      itemHtml += '<option value="' + id + '">' + cashoutEscapeHtml(label) + "</option>";
    });

    const $item = $("#co-untuk_pembayaran");
    $item.html(itemHtml).val("");
    initCashoutSelect2($item, {
      placeholder: "-- Pilih Item Cashout --",
      allowClear: true,
    });

    const $coa = $("#co-id_coa");
    $coa.html(buildCashoutGroupedCoaOptionsHtml(coaOpts, "-- Pilih Akun COA Biaya --")).val("");
    initCashoutSelect2($coa, {
      placeholder: "-- Pilih Akun COA Biaya --",
      allowClear: true,
    });

    const $coaKas = $("#co-id_coa_kas");
    $coaKas.html(buildCashoutGroupedCoaOptionsHtml(coaKasOpts, "-- Tidak ditentukan --")).val("");
    initCashoutSelect2($coaKas, {
      placeholder: "-- Tidak ditentukan --",
      allowClear: true,
    });

    siteplanCashoutState.coaAutoMatched = false;
    updateCashoutCoaHint(coaOpts.length === 0 ? "empty" : "default");
  } finally {
    siteplanCashoutState.isResetting = wasResetting;
  }
}

function loadCashoutMetaForProyek(idProyek) {
  const pid = Number(idProyek || 0);
  const cacheKey = String(pid);

  if (siteplanCashoutState.metaCache[cacheKey]) {
    populateCashoutMetaDropdowns(siteplanCashoutState.metaCache[cacheKey]);
    return $.Deferred().resolve(siteplanCashoutState.metaCache[cacheKey]).promise();
  }

  const reqSeq = ++siteplanCashoutState.metaReqSeq;
  return $.ajax({
    url: cashoutV2Endpoint("api/keuangan/cashout-v2/meta"),
    type: "GET",
    dataType: "json",
    data: pid > 0 ? { id_proyek: pid } : {},
  })
    .done(function (res) {
      syncCashoutCsrf(res);
      if (reqSeq !== siteplanCashoutState.metaReqSeq) return;
      if (res && res.success && res.data) {
        siteplanCashoutState.metaCache[cacheKey] = res.data;
        populateCashoutMetaDropdowns(res.data);
      }
    })
    .fail(function (xhr) {
      if (reqSeq !== siteplanCashoutState.metaReqSeq) return;
      showCashoutAlert("danger", extractCashoutError(xhr, "Gagal memuat daftar item dan akun COA."));
    });
}

function clearCashoutSelectedFile() {
  if (siteplanCashoutState.fileObjectUrl) {
    try {
      URL.revokeObjectURL(siteplanCashoutState.fileObjectUrl);
    } catch (e) {}
    siteplanCashoutState.fileObjectUrl = null;
  }
  siteplanCashoutState.selectedFile = null;
  $("#co-lampiran").val("");
  $("#co-lampiran-dropzone").removeClass("is-dragging");
  $("#co-lampiran-preview").addClass("d-none").empty();
  $("#co-lampiran-clear").addClass("d-none");
}

function handleCashoutSelectedFile(file) {
  if (!file) return;
  clearCashoutAlert();

  const fileName = String(file.name || "lampiran");
  const ext = fileName.indexOf(".") !== -1 ? fileName.split(".").pop().toLowerCase() : "";
  if (CASHOUT_ALLOWED_LAMPIRAN_EXTS.indexOf(ext) === -1) {
    clearCashoutSelectedFile();
    const errExt = "Format lampiran harus PDF, JPG, JPEG, PNG, atau WEBP.";
    showCashoutAlert("danger", errExt);
    swal("error", "Format File Tidak Valid", errExt);
    return;
  }

  if (file.size > CASHOUT_MAX_LAMPIRAN_BYTES) {
    clearCashoutSelectedFile();
    const errSize = "Ukuran file lampiran maksimal 10 MB.";
    showCashoutAlert("danger", errSize);
    swal("error", "Ukuran File Terlalu Besar", errSize);
    return;
  }

  clearCashoutSelectedFile();
  siteplanCashoutState.selectedFile = file;

  let thumbHtml = '<i class="fas fa-file-pdf text-danger" style="font-size:1.25rem;" aria-hidden="true"></i>';
  if (ext !== "pdf" && typeof URL !== "undefined" && typeof URL.createObjectURL === "function") {
    siteplanCashoutState.fileObjectUrl = URL.createObjectURL(file);
    thumbHtml =
      '<img src="' +
      cashoutEscapeHtml(siteplanCashoutState.fileObjectUrl) +
      '" alt="Pratinjau lampiran" style="width:36px;height:36px;object-fit:cover;border-radius:6px;border:1px solid #bfdbfe;flex-shrink:0;">';
  }

  $("#co-lampiran-preview")
    .html(
      thumbHtml +
        '<div class="min-w-0">' +
        '<div class="text-truncate" style="max-width:340px;">' +
        cashoutEscapeHtml(fileName) +
        "</div>" +
        '<small class="text-muted d-block">' +
        cashoutEscapeHtml(cashoutFormatBytes(file.size)) +
        "</small>" +
        "</div>",
    )
    .removeClass("d-none");
  $("#co-lampiran-clear").removeClass("d-none");
}

function updateCashoutSumberSummary(autoSyncNominal) {
  let checkedCount = 0;
  let totalSisa = 0;

  $("#co-sumber-list .co-sumber-checkbox").each(function () {
    const isChecked = Boolean(this.checked);
    $(this).closest(".sco-sumber-item").toggleClass("is-selected", isChecked);
    if (isChecked) {
      checkedCount += 1;
      totalSisa = cashoutRound2(totalSisa + Number($(this).attr("data-sisa") || 0));
    }
  });

  $("#co-sumber-summary").html(
    "Dipilih: <strong>" +
      checkedCount +
      ' sumber</strong> · Total nominal sumber: <strong class="sco-money">' +
      cashoutEscapeHtml(cashoutFormatRupiah(totalSisa)) +
      "</strong>",
  );

  if (!autoSyncNominal) return;

  const currentNominal = cashoutParseAmount($("#co-nominal").val());
  if (checkedCount > 0) {
    if (currentNominal <= 0 || siteplanCashoutState.nominalAutoFilledFromSumber) {
      setCashoutNominalInputValue(totalSisa);
      siteplanCashoutState.nominalAutoFilledFromSumber = true;
    }
  } else if (siteplanCashoutState.nominalAutoFilledFromSumber) {
    setCashoutNominalInputValue(0);
    siteplanCashoutState.nominalAutoFilledFromSumber = false;
  }
}

function renderCashoutSumberList(sumberList) {
  const rows = Array.isArray(sumberList) ? sumberList : [];
  const $wrapper = $("#co-sumber-wrapper");
  const $list = $("#co-sumber-list");
  const $count = $("#co-sumber-count");

  if (rows.length === 0) {
    $wrapper.addClass("d-none");
    $count.text("0");
    $list.empty();
    updateCashoutSumberSummary(false);
    return;
  }

  $wrapper.removeClass("d-none");
  $count.text(String(rows.length));

  const html = rows
    .map(function (src, idx) {
      const sisa = cashoutRound2(src.nominal_sisa != null ? src.nominal_sisa : src.nominal || 0);
      const nominalAsli = cashoutRound2(src.nominal || sisa);
      const hasPartial = nominalAsli > sisa + 0.005;
      const isMultiKavling = src.can_select_single_kavling === false || Boolean(src.is_multi_kavling);
      const allocs = Array.isArray(src.allocations) ? src.allocations : [];
      const kavCount = Number(src.kavling_count || allocs.length || 0);
      const multiTooltip =
        allocs.length > 0
          ? allocs
              .map(function (a) {
                const lbl = a.kavling_label || "Kavling #" + (a.id_kavling || "");
                return Number(a.nominal_alokasi || 0) > 0
                  ? lbl + " (" + cashoutFormatRupiah(a.nominal_alokasi) + ")"
                  : lbl;
              })
              .join(" | ")
          : src.kavling_label || "";
      const subkonParts = [];
      if (src.nomor_surat) {
        subkonParts.push("SPK: " + src.nomor_surat);
      }
      if (src.nama_subkon || src.penerima) {
        subkonParts.push("Subkon: " + (src.nama_subkon || src.penerima));
      }
      const metaParts = [
        cashoutFormatDate(src.tanggal),
        subkonParts.join(" · "),
        src.keterangan,
      ].filter(function (v) {
        return Boolean(v && String(v).trim() !== "");
      });
      const prefillUrl =
        src.prefill_url ||
        cashoutV2Endpoint(
          "keuangan/cashout?prefill_sources=" +
            encodeURIComponent(String(src.source_type || "") + ":" + Number(src.source_id || 0)) +
            (Number(src.id_proyek || 0) > 0 ? "&id_proyek=" + Number(src.id_proyek) : ""),
        );
      const multiBadgeHtml = isMultiKavling
        ? '<span class="sco-badge sco-badge--multi"' +
          (multiTooltip ? ' title="' + cashoutEscapeHtml(multiTooltip) + '"' : "") +
          '><i class="fas fa-layer-group" aria-hidden="true"></i>Multi-Kavling (' +
          (kavCount > 1 ? kavCount + " unit" : "Multi") +
          ")</span>"
        : "";
      const v2ActionHtml = isMultiKavling
        ? '<div class="mt-25">' +
          '<a href="' +
          cashoutEscapeHtml(prefillUrl) +
          '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm sco-btn-v2-prefill">' +
          '<i class="fas fa-external-link-alt mr-25" aria-hidden="true"></i>Cairkan di Cashout V2</a>' +
          "</div>"
        : "";
      const wrapperTag = isMultiKavling ? "div" : "label";

      return (
        "<" +
        wrapperTag +
        ' class="sco-sumber-item mb-0' +
        (isMultiKavling ? " is-multi-disabled" : "") +
        '" data-index="' +
        idx +
        '">' +
        '<span class="sco-sumber-item-check">' +
        '<input type="checkbox" class="co-sumber-checkbox mt-25" data-index="' +
        idx +
        '" data-source-type="' +
        cashoutEscapeHtml(src.source_type || "") +
        '" data-source-id="' +
        Number(src.source_id || 0) +
        '" data-sisa="' +
        cashoutToNumericString(sisa) +
        '"' +
        (isMultiKavling
          ? ' disabled title="Sumber multi-kavling hanya dapat dicairkan melalui Cashout V2"'
          : "") +
        ">" +
        "<span>" +
        '<span class="d-flex flex-wrap align-items-center" style="gap:.35rem;">' +
        '<span class="sco-badge sco-badge--primary">' +
        cashoutEscapeHtml(src.departemen_label || src.source_type || "Departemen") +
        "</span>" +
        multiBadgeHtml +
        '<strong class="text-dark">' +
        cashoutEscapeHtml(src.item_label || "-") +
        "</strong>" +
        "</span>" +
        '<span class="d-block sco-sumber-item-meta">' +
        cashoutEscapeHtml(metaParts.join(" · ") || "-") +
        "</span>" +
        (isMultiKavling
          ? '<span class="d-block small text-info mt-25">Termin multi-kavling tidak dapat dicentang di modal single-kavling.</span>'
          : "") +
        "</span>" +
        "</span>" +
        '<span class="sco-sumber-item-amount">' +
        '<span class="d-block sco-money text-dark">' +
        cashoutEscapeHtml(cashoutFormatRupiah(sisa)) +
        "</span>" +
        (hasPartial
          ? '<small class="text-muted">dari ' + cashoutEscapeHtml(cashoutFormatRupiah(nominalAsli)) + "</small>"
          : "") +
        v2ActionHtml +
        "</span>" +
        "</" +
        wrapperTag +
        ">"
      );
    })
    .join("");

  $list.html(html);
  updateCashoutSumberSummary(false);
}

function renderCashoutHistoryTable(rows) {
  const list = Array.isArray(rows) ? rows : [];
  const $tbody = $("#cashout-table tbody");

  if (list.length === 0) {
    $tbody.html(
      '<tr><td colspan="6" class="text-center text-muted py-2">Belum ada riwayat transaksi cashout untuk kavling ini.</td></tr>',
    );
    $("#co-total-riwayat").text("Rp 0");
    return;
  }

  let totalAktif = 0;
  const html = list
    .map(function (val) {
      const id = Number(val.id || 0);
      const isVoid = Number(val.is_deleted || 0) === 1 || String(val.status || "") === "void";
      const nominalAlokasi = cashoutRound2(val.nominal || 0);
      const totalHeader = cashoutRound2(val.total_header || val.total || nominalAlokasi);
      const kavlingCount = Number(val.kavling_count || 1);
      const sourcesCount = Number(val.sources_count || 0);

      if (!isVoid) {
        totalAktif = cashoutRound2(totalAktif + nominalAlokasi);
      }

      const voucher = val.no_voucher || "#" + id;
      const col1 =
        '<div class="sco-code">' +
        cashoutEscapeHtml(voucher) +
        "</div>" +
        '<div class="small text-muted">' +
        cashoutEscapeHtml(cashoutFormatDate(val.tanggal_bayar)) +
        "</div>" +
        (val.add_by_name
          ? '<div class="small text-muted">Oleh: ' + cashoutEscapeHtml(val.add_by_name) + "</div>"
          : "");

      let coaBadge = "";
      if (val.coa_no_akun || val.coa_nama_akun) {
        coaBadge =
          '<div class="mt-25"><span class="sco-badge sco-badge--coa">' +
          '<span class="sco-code">' +
          cashoutEscapeHtml(val.coa_no_akun || "") +
          "</span> " +
          cashoutEscapeHtml(val.coa_nama_akun || "") +
          "</span></div>";
      }
      const coaKasText = [val.coa_kas_no_akun, val.coa_kas_nama_akun].filter(Boolean).join(" - ");
      const col2 =
        '<div class="font-weight-bold text-dark">' +
        cashoutEscapeHtml(val.item || "-") +
        "</div>" +
        coaBadge +
        (coaKasText
          ? '<div class="small text-muted mt-25">Kas: ' + cashoutEscapeHtml(coaKasText) + "</div>"
          : "");

      const col3 =
        (val.penerima
          ? '<div class="font-weight-bold text-dark">' + cashoutEscapeHtml(val.penerima) + "</div>"
          : "") +
        '<div class="small text-muted">' +
        cashoutEscapeHtml(val.keterangan || "-") +
        "</div>" +
        (sourcesCount > 0
          ? '<div class="mt-25"><span class="sco-badge sco-badge--primary"><i class="fas fa-link" aria-hidden="true"></i> ' +
            sourcesCount +
            " Sumber</span></div>"
          : "");

      const col4 =
        '<div class="sco-money text-dark">' +
        cashoutEscapeHtml(cashoutFormatRupiah(nominalAlokasi)) +
        "</div>" +
        (kavlingCount > 1
          ? '<div class="mt-25"><span class="sco-badge sco-badge--multi">Multi-Kavling (' +
            kavlingCount +
            " kav)</span></div>" +
            '<div class="small text-muted mt-25">Total Voucher: ' +
            cashoutEscapeHtml(cashoutFormatRupiah(totalHeader)) +
            "</div>"
          : "");

      let col5 = '<span class="text-muted">-</span>';
      if (val.lampiran_access_url) {
        col5 =
          '<div class="btn-group btn-group-sm" role="group" aria-label="Lampiran bukti">' +
          '<a href="' +
          cashoutEscapeHtml(val.lampiran_access_url) +
          '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm co-lampiran-view" title="Lihat lampiran">' +
          '<i class="fas fa-eye" aria-hidden="true"></i></a>' +
          (val.lampiran_download_url
            ? '<a href="' +
              cashoutEscapeHtml(val.lampiran_download_url) +
              '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm co-lampiran-download" title="Unduh lampiran">' +
              '<i class="fas fa-download" aria-hidden="true"></i></a>'
            : "") +
          "</div>";
      } else if (val.has_lampiran) {
        col5 = '<span class="small text-muted" title="Lampiran tersedia untuk Keuangan/Manajemen">Ada</span>';
      }

      let col6 = '<span class="sco-badge sco-badge--void">Void</span>';
      if (!isVoid) {
        col6 =
          siteplanCashoutState.canManage !== false
            ? '<button type="button" class="btn btn-outline-danger btn-sm co-void-btn" data-id="' +
              id +
              '" title="Void transaksi cashout">' +
              '<i class="fas fa-ban mr-25" aria-hidden="true"></i>Void</button>'
            : '<span class="text-muted">-</span>';
      }

      return (
        '<tr class="' +
        (isVoid ? "sco-row-void" : "") +
        '" data-id="' +
        id +
        '">' +
        "<td>" +
        col1 +
        "</td>" +
        "<td>" +
        col2 +
        "</td>" +
        "<td>" +
        col3 +
        "</td>" +
        '<td class="text-right">' +
        col4 +
        "</td>" +
        '<td class="text-center">' +
        col5 +
        "</td>" +
        '<td class="text-center">' +
        col6 +
        "</td>" +
        "</tr>"
      );
    })
    .join("");

  $tbody.html(html);
  $("#co-total-riwayat").text(cashoutFormatRupiah(totalAktif));
}

function notifyCashoutHostUpdated(idKavling, action) {
  if ($.fn && $.fn.DataTable) {
    if ($.fn.DataTable.isDataTable("#cashout-kavling-table")) {
      $("#cashout-kavling-table").DataTable().ajax.reload(null, false);
    }
    if ($.fn.DataTable.isDataTable("#table-cashout-kavling")) {
      $("#table-cashout-kavling").DataTable().ajax.reload(null, false);
    }
  }
  if (typeof window.load_kavling === "function") {
    try {
      window.load_kavling();
    } catch (e) {}
  }
  $(document).trigger("sigapp:cashout-updated", [
    { id_kavling: Number(idKavling || 0), action: action || "updated" },
  ]);
}

function ensureCashoutModalEventsBound() {
  if (siteplanCashoutState.eventsBound) return;
  siteplanCashoutState.eventsBound = true;

  $(document)
    .off("submit.siteplanCashout", "#fm-cashout-keu")
    .on("submit.siteplanCashout", "#fm-cashout-keu", function (e) {
      e.preventDefault();
      save_cashout();
    });

  $(document)
    .off("change.siteplanCashout", "#co-untuk_pembayaran")
    .on("change.siteplanCashout", "#co-untuk_pembayaran", function () {
      if (siteplanCashoutState.isResetting) return;
      $("#modal-cashout-keu").removeData("isConfirmedClose");
      applyCashoutDefaultCoa();
    });

  $(document)
    .off("change.siteplanCashout", "#co-id_coa")
    .on("change.siteplanCashout", "#co-id_coa", function () {
      if (siteplanCashoutState.isResetting) return;
      $("#modal-cashout-keu").removeData("isConfirmedClose");
      siteplanCashoutState.coaAutoMatched = false;
      const meta = getCashoutActiveMeta();
      const hasCoa = Array.isArray(meta.coa_options) && meta.coa_options.length > 0;
      updateCashoutCoaHint(hasCoa ? "default" : "empty");
    });

  $(document)
    .off("input.siteplanCashout", "#co-nominal")
    .on("input.siteplanCashout", "#co-nominal", function () {
      if (siteplanCashoutState.isResetting) return;
      siteplanCashoutState.nominalAutoFilledFromSumber = false;
      $("#modal-cashout-keu").removeData("isConfirmedClose");
    });

  $(document)
    .off("input.siteplanCashout change.siteplanCashout", "#co-id_coa_kas, #co-tgl_bayar, #co-penerima, #co-keterangan")
    .on(
      "input.siteplanCashout change.siteplanCashout",
      "#co-id_coa_kas, #co-tgl_bayar, #co-penerima, #co-keterangan",
      function () {
        if (siteplanCashoutState.isResetting) return;
        $("#modal-cashout-keu").removeData("isConfirmedClose");
      },
    );

  $(document)
    .off("change.siteplanCashout", "#co-sumber-list .co-sumber-checkbox")
    .on("change.siteplanCashout", "#co-sumber-list .co-sumber-checkbox", function () {
      if (siteplanCashoutState.isResetting) return;
      $("#modal-cashout-keu").removeData("isConfirmedClose");
      updateCashoutSumberSummary(true);
    });

  $(document)
    .off("click.siteplanCashout", "#co-lampiran-dropzone")
    .on("click.siteplanCashout", "#co-lampiran-dropzone", function () {
      $("#co-lampiran").trigger("click");
    });

  $(document)
    .off("keydown.siteplanCashout", "#co-lampiran-dropzone")
    .on("keydown.siteplanCashout", "#co-lampiran-dropzone", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        $("#co-lampiran").trigger("click");
      }
    });

  $(document)
    .off("dragenter.siteplanCashout dragover.siteplanCashout", "#co-lampiran-dropzone")
    .on("dragenter.siteplanCashout dragover.siteplanCashout", "#co-lampiran-dropzone", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $(this).addClass("is-dragging");
    });

  $(document)
    .off("dragleave.siteplanCashout dragend.siteplanCashout", "#co-lampiran-dropzone")
    .on("dragleave.siteplanCashout dragend.siteplanCashout", "#co-lampiran-dropzone", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $(this).removeClass("is-dragging");
    });

  $(document)
    .off("drop.siteplanCashout", "#co-lampiran-dropzone")
    .on("drop.siteplanCashout", "#co-lampiran-dropzone", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $(this).removeClass("is-dragging");
      const files =
        e.originalEvent && e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files
          ? e.originalEvent.dataTransfer.files
          : null;
      if (files && files.length > 0) {
        $("#modal-cashout-keu").removeData("isConfirmedClose");
        handleCashoutSelectedFile(files[0]);
      }
    });

  $(document)
    .off("change.siteplanCashout", "#co-lampiran")
    .on("change.siteplanCashout", "#co-lampiran", function () {
      const file = this.files && this.files[0] ? this.files[0] : null;
      if (file) {
        $("#modal-cashout-keu").removeData("isConfirmedClose");
        handleCashoutSelectedFile(file);
      }
    });

  $(document)
    .off("click.siteplanCashout", "#co-lampiran-clear")
    .on("click.siteplanCashout", "#co-lampiran-clear", function () {
      clearCashoutSelectedFile();
    });

  $(document)
    .off("click.siteplanCashout", "#cashout-table tbody .co-void-btn")
    .on("click.siteplanCashout", "#cashout-table tbody .co-void-btn", function () {
      const id = Number($(this).attr("data-id") || 0);
      const row = (siteplanCashoutState.riwayat || []).find(function (item) {
        return Number(item.id) === id;
      });
      void_cashout(
        row
          ? {
              id: Number(row.id),
              no_voucher: row.no_voucher || "",
              kavling_count: Number(row.kavling_count || 1),
              sources_count: Number(row.sources_count || 0),
              total_header: Number(row.total_header || row.total || row.nominal || 0),
            }
          : { id: id },
      );
    });

  $("#modal-cashout-keu")
    .off("hidden.bs.modal.siteplanCashout")
    .on("hidden.bs.modal.siteplanCashout", function () {
      clearCashoutSelectedFile();
      clearCashoutAlert();
    });

  if ($.fn && typeof $.fn.tooltip === "function") {
    $("#co-btn-full-menu").tooltip();
  }
}

function resetCashoutModalForm(options) {
  const opts = options || {};
  const preserveAlert = Boolean(opts.preserveAlert);
  const keepOpen = Boolean(opts.keepOpen);

  siteplanCashoutState.isResetting = true;
  try {
    if (!preserveAlert) {
      clearCashoutAlert();
    }

    const formEl = document.getElementById("fm-cashout-keu");
    if (formEl) {
      formEl.reset();
    }

    siteplanCashoutState.coaAutoMatched = false;
    siteplanCashoutState.nominalAutoFilledFromSumber = false;

    clearCashoutSelectedFile();
    setCashoutNominalInputValue(0);
    $("#co-penerima").val("");
    $("#co-keterangan").val("");
    setCashoutDateValue(cashoutTodayIso());

    if ($("#co-untuk_pembayaran").hasClass("select2-hidden-accessible")) {
      $("#co-untuk_pembayaran").val("").trigger("change.select2");
    } else {
      $("#co-untuk_pembayaran").val("");
    }
    if ($("#co-id_coa").hasClass("select2-hidden-accessible")) {
      $("#co-id_coa").val("").trigger("change.select2");
    } else {
      $("#co-id_coa").val("");
    }
    if ($("#co-id_coa_kas").hasClass("select2-hidden-accessible")) {
      $("#co-id_coa_kas").val("").trigger("change.select2");
    } else {
      $("#co-id_coa_kas").val("");
    }
    updateCashoutCoaHint("default");

    $("#co-sumber-wrapper").addClass("d-none");
    $("#co-sumber-count").text("0");
    $("#co-sumber-list").empty();
    updateCashoutSumberSummary(false);

    $("#cashout-table tbody").html(
      '<tr><td colspan="6" class="text-center text-muted py-2"><i class="fa fa-spinner fa-spin mr-50" aria-hidden="true"></i> Memuat data cashout...</td></tr>',
    );
    $("#co-total-riwayat").text("Rp 0");

    if (!keepOpen) {
      renderCashoutBiayaMkdt({});
      $("#modal-cashout-keu .label_alamat").empty();
      $("#fm-co-label_konsumen").text("Memuat...");
      $("#fm-co-label_tgl").text("-");
      $("#fm-co-label_bookingfee").text("0");
    }
  } finally {
    siteplanCashoutState.isResetting = false;
  }
}

function isi_cashout(id_kav = null, opts = {}) {
  const idKavling = resolveCashoutKavlingId(id_kav);
  if (idKavling <= 0) {
    return swal("error", "Tidak ada kavling yang dipilih");
  }

  ensureCashoutModalEventsBound();

  const options = opts && typeof opts === "object" ? opts : {};
  const keepOpen = Boolean(options.keepOpen);
  const preserveAlert = Boolean(options.preserveAlert);

  siteplanCashoutState.idKavling = idKavling;
  const reqSeq = ++siteplanCashoutState.contextReqSeq;

  resetCashoutModalForm({
    keepOpen: keepOpen,
    preserveAlert: preserveAlert,
  });

  if (!keepOpen) {
    if (typeof window.initModalListener === "function") {
      window.initModalListener("#modal-cashout-keu");
    }
    $("#modal-cashout-keu")
      .removeData("isConfirmedClose")
      .modal({
        backdrop: "static",
        keyboard: false,
        focus: false,
      });
    const modalInstance = $("#modal-cashout-keu").data("bs.modal");
    if (modalInstance) {
      modalInstance._enforceFocus = function () {};
    }
  }

  return $.ajax({
    url: cashoutV2Endpoint("api/keuangan/cashout-v2/kavling/" + idKavling),
    type: "GET",
    dataType: "json",
    beforeSend: function () {
      $("#loading").removeClass("hidden");
    },
  })
    .done(function (res) {
      $("#loading").addClass("hidden");
      syncCashoutCsrf(res);
      if (reqSeq !== siteplanCashoutState.contextReqSeq) return;

      if (!res || !res.success || !res.data || !res.data.kavling) {
        const msg = (res && res.messages) || "Data konteks cashout kavling tidak ditemukan.";
        showCashoutAlert("danger", msg);
        if (!keepOpen) {
          swal("error", "Terjadi kesalahan", msg);
        }
        return;
      }

      const data = res.data;
      const kavling = data.kavling;
      const konsumen = data.konsumen || null;
      const biayaMkdt = data.biaya_mkdt && !Array.isArray(data.biaya_mkdt) ? data.biaya_mkdt : {};
      const riwayat = Array.isArray(data.riwayat_bayar) ? data.riwayat_bayar : [];
      const sumberTersedia = Array.isArray(data.sumber_tersedia) ? data.sumber_tersedia : [];

      siteplanCashoutState.kavling = kavling;
      siteplanCashoutState.konsumen = konsumen;
      siteplanCashoutState.riwayat = riwayat;
      siteplanCashoutState.sumberTersedia = sumberTersedia;
      siteplanCashoutState.idProyek = Number(kavling.id_proyek || 0);
      siteplanCashoutState.canManage = data.can_manage !== false;

      $("#cashout-id_kavling").val(String(kavling.id_kavling || idKavling));
      $("#co-id_proyek").val(siteplanCashoutState.idProyek > 0 ? String(siteplanCashoutState.idProyek) : "");

      renderCashoutKavlingHero(kavling);
      renderCashoutBiayaMkdt(biayaMkdt);

      $("#fm-co-label_konsumen").text(
        konsumen && konsumen.nama_konsumen ? konsumen.nama_konsumen : "Belum ada konsumen",
      );
      $("#fm-co-label_tgl").text(
        konsumen && konsumen.booking_tgl ? cashoutFormatDate(konsumen.booking_tgl) : "-",
      );
      $("#fm-co-label_bookingfee").text(
        num_format(cashoutBiayaToNumber(konsumen ? konsumen.booking_fee : 0)),
      );

      const disableForm = data.can_manage === false;
      $(
        "#co-untuk_pembayaran, #co-id_coa, #co-id_coa_kas, #co-tgl_bayar, #co-nominal, #co-penerima, #co-keterangan, #add-form-btn-cashout",
      ).prop("disabled", disableForm);
      const fp = ensureCashoutDatePicker();
      if (fp && fp.altInput) {
        fp.altInput.disabled = disableForm;
      }

      renderCashoutSumberList(sumberTersedia);
      renderCashoutHistoryTable(riwayat);
      loadCashoutMetaForProyek(siteplanCashoutState.idProyek);
    })
    .fail(function (xhr) {
      $("#loading").addClass("hidden");
      if (reqSeq !== siteplanCashoutState.contextReqSeq) return;
      const errMsg = extractCashoutError(xhr, "Gagal memuat data cashout kavling.");
      showCashoutAlert("danger", errMsg);
      $("#cashout-table tbody").html(
        '<tr><td colspan="6" class="text-center text-danger py-2">' +
          cashoutEscapeHtml(errMsg) +
          "</td></tr>",
      );
      if (!keepOpen) {
        swal("error", "Terjadi kesalahan", errMsg);
      }
    });
}

function save_cashout() {
  if (siteplanCashoutState.isSubmitting) return;
  clearCashoutAlert();

  const idKavling = Number($("#cashout-id_kavling").val() || siteplanCashoutState.idKavling || 0);
  const idProyek = Number($("#co-id_proyek").val() || siteplanCashoutState.idProyek || 0);
  const idItemCashout = Number($("#co-untuk_pembayaran").val() || 0);
  const idCoa = Number($("#co-id_coa").val() || 0);
  const idCoaKas = Number($("#co-id_coa_kas").val() || 0);
  const tanggalBayar = getCashoutDateValue();
  const nominal = cashoutParseAmount($("#co-nominal").val());
  const penerima = $.trim($("#co-penerima").val() || "");
  const keterangan = $.trim($("#co-keterangan").val() || "");

  if (idKavling <= 0) {
    const msgKav = "Kavling tidak valid.";
    showCashoutAlert("danger", msgKav);
    return swal("error", msgKav);
  }
  if (idProyek <= 0) {
    const msgProyek = "Proyek kavling belum terdeteksi. Silakan muat ulang modal.";
    showCashoutAlert("danger", msgProyek);
    return swal("error", msgProyek);
  }
  if (idItemCashout <= 0) {
    const msgItem = "Item cashout wajib dipilih.";
    showCashoutAlert("danger", msgItem);
    return swal("error", msgItem);
  }
  if (idCoa <= 0) {
    const msgCoa = "Akun COA biaya wajib dipilih.";
    showCashoutAlert("danger", msgCoa);
    return swal("error", msgCoa);
  }
  if (!/^\d{4}-\d{2}-\d{2}$/.test(tanggalBayar)) {
    const msgTgl = "Tanggal pembayaran wajib diisi (format YYYY-MM-DD).";
    showCashoutAlert("danger", msgTgl);
    return swal("error", msgTgl);
  }
  if (nominal <= 0) {
    const msgNom = "Nominal pembayaran harus lebih dari Rp 0.";
    showCashoutAlert("danger", msgNom);
    return swal("error", msgNom);
  }
  if (penerima.length > 150) {
    const msgPen = "Nama penerima maksimal 150 karakter.";
    showCashoutAlert("danger", msgPen);
    return swal("error", msgPen);
  }

  const checkedSources = [];
  let totalSumberCovered = 0;
  $("#co-sumber-list .co-sumber-checkbox:checked").each(function () {
    const idx = Number($(this).attr("data-index"));
    const src = siteplanCashoutState.sumberTersedia[idx];
    if (!src || src.can_select_single_kavling === false || src.is_multi_kavling) return;
    const sisa = cashoutRound2(src.nominal_sisa != null ? src.nominal_sisa : src.nominal || 0);
    if (sisa > 0) {
      totalSumberCovered = cashoutRound2(totalSumberCovered + sisa);
      checkedSources.push({
        source_type: src.source_type,
        source_id: Number(src.source_id),
        nominal_covered: Number(cashoutToNumericString(sisa)),
      });
    }
  });

  if (checkedSources.length > 0 && totalSumberCovered > nominal + 0.005) {
    const msgSrc =
      "Total nominal sumber terpilih (" +
      cashoutFormatRupiah(totalSumberCovered) +
      ") melebihi nominal cashout (" +
      cashoutFormatRupiah(nominal) +
      ").";
    showCashoutAlert("danger", msgSrc);
    return swal("error", "Validasi Nominal Sumber", msgSrc);
  }

  const fd = new FormData();
  if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined" && csrfHash) {
    fd.append(csrfName, csrfHash);
  }
  fd.append("target_type", "kavling");
  fd.append("id_proyek", String(idProyek));
  fd.append("allocation_mode", "direct");
  fd.append("kavling_ids[]", String(idKavling));
  fd.append("id_item_cashout", String(idItemCashout));
  fd.append("id_coa", String(idCoa));
  if (idCoaKas > 0) {
    fd.append("id_coa_kas", String(idCoaKas));
  }
  fd.append("tanggal_bayar", tanggalBayar);
  fd.append("total", cashoutToNumericString(nominal));
  fd.append("nominal", cashoutToNumericString(nominal));
  fd.append("penerima", penerima);
  fd.append("keterangan", keterangan);

  if (checkedSources.length > 0) {
    fd.append("sources", JSON.stringify(checkedSources));
  }
  if (siteplanCashoutState.selectedFile) {
    fd.append("lampiran", siteplanCashoutState.selectedFile);
  }

  const sbtn = "#add-form-btn-cashout";
  siteplanCashoutState.isSubmitting = true;

  return $.ajax({
    url: cashoutV2Endpoint("api/keuangan/cashout-v2/save"),
    type: "POST",
    data: fd,
    processData: false,
    contentType: false,
    dataType: "json",
    headers: cashoutCsrfHeaders(),
    beforeSend: function () {
      simpanBtn(sbtn, true);
    },
  })
    .done(function (res) {
      syncCashoutCsrf(res);
      if (!res || res.success !== true) {
        const failMsg = (res && res.messages) || "Gagal menyimpan transaksi cashout.";
        showCashoutAlert("danger", failMsg);
        swal("error", "Terjadi kesalahan", failMsg);
        return;
      }

      const voucher = res.data && res.data.no_voucher ? res.data.no_voucher : "";
      const okMsg =
        (res.messages || "Cashout berhasil disimpan.") + (voucher ? " (" + voucher + ")" : "");

      $("#modal-cashout-keu").data("isConfirmedClose", true);
      showCashoutAlert("success", okMsg);
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "success",
          title: "Cashout Tersimpan",
          text: okMsg,
          timer: 2000,
          showConfirmButton: false,
        });
      }

      notifyCashoutHostUpdated(idKavling, "saved");
      isi_cashout(idKavling, { keepOpen: true, preserveAlert: true });
    })
    .fail(function (xhr) {
      const errMsg = extractCashoutError(xhr, "Gagal menyimpan transaksi cashout.");
      showCashoutAlert("danger", errMsg);
      swal("error", "Terjadi kesalahan", errMsg);
    })
    .always(function () {
      siteplanCashoutState.isSubmitting = false;
      simpanBtn(sbtn, false);
    });
}

function executeVoidCashout(idCashout, reason) {
  const activeKavlingId = Number($("#cashout-id_kavling").val() || siteplanCashoutState.idKavling || 0);
  const postData = { void_reason: reason };
  if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined" && csrfHash) {
    postData[csrfName] = csrfHash;
  }

  return $.ajax({
    url: cashoutV2Endpoint("api/keuangan/cashout-v2/void/" + idCashout),
    type: "POST",
    data: postData,
    dataType: "json",
    headers: cashoutCsrfHeaders(),
    beforeSend: function () {
      $("#loading").removeClass("hidden");
      $("#cashout-table .co-void-btn").prop("disabled", true);
    },
  })
    .done(function (res) {
      $("#loading").addClass("hidden");
      syncCashoutCsrf(res);
      if (!res || res.success !== true) {
        const failMsg = (res && res.messages) || "Gagal membatalkan transaksi cashout.";
        showCashoutAlert("danger", failMsg);
        swal("error", "Gagal Void", failMsg);
        $("#cashout-table .co-void-btn").prop("disabled", false);
        return;
      }

      const okMsg = res.messages || "Transaksi cashout berhasil di-void.";
      showCashoutAlert("success", okMsg);
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "success",
          title: "Cashout Di-void",
          text: okMsg,
          timer: 2000,
          showConfirmButton: false,
        });
      }

      notifyCashoutHostUpdated(activeKavlingId, "voided");
      if (activeKavlingId > 0) {
        isi_cashout(activeKavlingId, { keepOpen: true, preserveAlert: true });
      }
    })
    .fail(function (xhr) {
      $("#loading").addClass("hidden");
      $("#cashout-table .co-void-btn").prop("disabled", false);
      const errMsg = extractCashoutError(xhr, "Gagal membatalkan transaksi cashout.");
      showCashoutAlert("danger", errMsg);
      swal("error", "Gagal Void", errMsg);
    });
}

function void_cashout(metaOrId) {
  let row = null;
  if (metaOrId && typeof metaOrId === "object") {
    row = metaOrId;
  } else {
    const targetId = Number(metaOrId || 0);
    row =
      (siteplanCashoutState.riwayat || []).find(function (item) {
        return Number(item.id) === targetId;
      }) || { id: targetId };
  }

  const idCashout = Number(row && row.id ? row.id : 0);
  if (idCashout <= 0) {
    return swal("error", "Terjadi kesalahan", "ID transaksi cashout tidak valid.");
  }

  const voucherLabel = row.no_voucher ? String(row.no_voucher) : "#" + idCashout;
  const kavlingCount = Number(row.kavling_count || 1);
  const sourcesCount = Number(row.sources_count || 0);
  const totalHeader = Number(row.total_header || row.total || row.nominal || 0);

  if (typeof Swal === "undefined") {
    const promptReason = window.prompt("Masukkan alasan void untuk voucher " + voucherLabel + ":");
    if (promptReason && $.trim(promptReason)) {
      return executeVoidCashout(idCashout, $.trim(promptReason));
    }
    return null;
  }

  let warningHtml =
    "<div>Voucher <strong>" +
    cashoutEscapeHtml(voucherLabel) +
    "</strong> akan dibatalkan (<em>void</em>) dan dikeluarkan dari realisasi biaya.</div>";

  if (kavlingCount > 1 || sourcesCount > 0) {
    warningHtml +=
      '<div class="alert alert-warning text-left mt-1 mb-0 p-75" style="font-size:.85rem;line-height:1.45;">' +
      '<strong><i class="fas fa-exclamation-triangle mr-25" aria-hidden="true"></i>Perhatian Dampak Void:</strong>' +
      '<ul class="mb-0 mt-25 pl-1">';
    if (kavlingCount > 1) {
      warningHtml +=
        "<li>Transaksi ini mencakup <strong>Multi-Kavling (" +
        kavlingCount +
        " kavling)</strong> dengan total voucher <strong>" +
        cashoutEscapeHtml(cashoutFormatRupiah(totalHeader)) +
        "</strong>. Void akan membatalkan seluruh alokasi pada <strong>" +
        kavlingCount +
        " kavling</strong> tersebut.</li>";
    }
    if (sourcesCount > 0) {
      warningHtml +=
        "<li>Transaksi ini terhubung dengan <strong>" +
        sourcesCount +
        " sumber pembayaran departemen</strong>. Tautan akan dilepas sehingga sisa sumber kembali tersedia untuk dicashout ulang.</li>";
    }
    warningHtml += "</ul></div>";
  }

  return Swal.fire({
    icon: "warning",
    title: "Void Transaksi Cashout?",
    html: warningHtml,
    input: "textarea",
    inputLabel: "Alasan Void (Wajib)",
    inputPlaceholder: "Contoh: Salah pilih kavling / nominal revisi / batal bayar...",
    inputAttributes: {
      maxlength: 255,
      "aria-label": "Alasan void cashout",
    },
    showCancelButton: true,
    confirmButtonText: "Ya, Void Cashout",
    cancelButtonText: "Batal",
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#6b7280",
    inputValidator: function (value) {
      if (!value || !$.trim(value)) {
        return "Alasan void wajib diisi!";
      }
      return null;
    },
  }).then(function (result) {
    if (!result || result.dismiss || result.isConfirmed === false) {
      return;
    }
    const reason = $.trim(result.value || "");
    if (reason) {
      executeVoidCashout(idCashout, reason);
    }
  });
}

function hapus_cashout(id) {
  return void_cashout(id);
}

window.isi_cashout = isi_cashout;
window.save_cashout = save_cashout;
window.void_cashout = void_cashout;
window.hapus_cashout = hapus_cashout;

$(function () {
  if ($("#modal-cashout-keu").length) {
    ensureCashoutModalEventsBound();
  }
});

/****************************** End Of Cash Out ****************************************/


/****************************** Catatan Keuangan Kavling (Single & Batch) ****************************************/
(function (window, document, $) {
  "use strict";

  const keuCatatanSelectedMap = new Map();
  let keuCatatanSelect2Initialized = false;
  let keuCatatanHistorySeq = 0;
  let keuCatatanHistoryPage = 1;
  let keuCatatanCurrentKavlingId = 0;
  const KEU_CATATAN_PER_PAGE = 10;

  function keuEscapeHtml(val) {
    if (val === null || val === undefined) return "";
    return String(val).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }

  function keuUpdateCsrf(token) {
    if (!token) return;
    if (typeof csrfHash !== "undefined") {
      csrfHash = token;
    }
    if (typeof csrfName !== "undefined" && csrfName) {
      $('input[name="' + csrfName + '"]').val(token);
    }
  }

  function keuGetProyekId() {
    if (typeof dt_proyek === "object" && dt_proyek && dt_proyek.id_proyek) {
      return Number(dt_proyek.id_proyek) || 0;
    }
    if (typeof activeProyekId === "function") {
      return Number(activeProyekId()) || 0;
    }
    if (window.SIGAPP && window.SIGAPP.activeProyekId) {
      return Number(window.SIGAPP.activeProyekId) || 0;
    }
    return 0;
  }

  function keuNormalizeKavlingItem(item) {
    if (!item) return null;
    if (item.data && item.id) {
      const d = item.data || {};
      const idKav = Number(d.id_kavling || String(item.id).replace(/^kav/i, "")) || 0;
      if (!idKav) return null;
      const kavLabel = (d.nama_jalan ? d.nama_jalan + " " : "") + "No. " + (d.no_kavling || idKav);
      const konsumen = d.nama_konsumen ? String(d.nama_konsumen).trim() : "";
      return {
        id_kavling: idKav,
        label: kavLabel + (konsumen ? " (" + konsumen + ")" : ""),
        kavLabel: kavLabel,
        konsumen: konsumen,
      };
    }
    const idKav = Number(item.id_kavling || item.id || 0);
    if (!idKav) return null;
    const kavLabel = item.kavLabel || ((item.nama_jalan ? item.nama_jalan + " " : "") + "No. " + (item.no_kavling || idKav));
    const konsumen = item.konsumen || (item.nama_konsumen ? String(item.nama_konsumen).trim() : "");
    const label = item.label || item.text || (kavLabel + (konsumen ? " (" + konsumen + ")" : ""));
    return {
      id_kavling: idKav,
      label: label,
      kavLabel: kavLabel,
      konsumen: konsumen,
    };
  }

  function keuRenderSelectionChips() {
    const items = Array.from(keuCatatanSelectedMap.values());
    $("#keu-catatan-selected-count").html('<i class="fas fa-th-large"></i> ' + items.length + " Kavling Dipilih");

    if (items.length === 0) {
      $("#keu-catatan-selected-chips").html('<span class="text-muted small">Belum ada kavling dipilih. Pilih dari siteplan atau cari melalui kolom di bawah.</span>');
    } else {
      $("#keu-catatan-selected-chips").html(items.map(function (it) {
        return (
          '<span class="keu-catatan-chip">' +
            "<span>" + keuEscapeHtml(it.label) + "</span>" +
            '<button type="button" class="keu-catatan-chip-remove" data-id-kavling="' + keuEscapeHtml(it.id_kavling) + '" title="Hapus" aria-label="Hapus kavling">&times;</button>' +
          "</span>"
        );
      }).join(""));
    }

    if (items.length === 1) {
      const single = items[0];
      keuCatatanCurrentKavlingId = single.id_kavling;
      $("#keu-catatan-single-kavling").text(single.kavLabel || single.label);
      $("#keu-catatan-single-konsumen").text(single.konsumen ? "Konsumen: " + single.konsumen : "Belum ada data konsumen");
      $("#keu-catatan-single-info").removeClass("d-none");
      $("#keu-catatan-history-card").removeClass("d-none");
      $("#btn-submit-keu-catatan").html('<i class="fas fa-save mr-50"></i>Simpan Catatan Keuangan');
      loadKeuanganCatatanHistory(single.id_kavling, 1);
    } else {
      keuCatatanCurrentKavlingId = 0;
      keuCatatanHistorySeq++;
      $("#keu-catatan-single-info").addClass("d-none");
      $("#keu-catatan-history-card").addClass("d-none");
      $("#btn-submit-keu-catatan").html(
        items.length > 1
          ? '<i class="fas fa-save mr-50"></i>Simpan Catatan ke ' + items.length + " Kavling"
          : '<i class="fas fa-save mr-50"></i>Simpan Catatan Keuangan'
      );
    }
  }

  function keuSyncSelect2FromMap() {
    const $sel = $("#keu-catatan-kavling-select");
    if (!$sel.length) return;
    const ids = [];
    keuCatatanSelectedMap.forEach(function (entry, id) {
      const key = String(id);
      ids.push(key);
      if ($sel.find('option[value="' + key + '"]').length === 0) {
        $sel.append(new Option(entry.label, key, true, true));
      }
    });
    $sel.val(ids).trigger("change.select2");
  }

  function ensureKeuCatatanSelect2() {
    const $sel = $("#keu-catatan-kavling-select");
    if (!$sel.length || keuCatatanSelect2Initialized || typeof $.fn.select2 !== "function") return;
    keuCatatanSelect2Initialized = true;

    $sel.select2({
      placeholder: "Cari jalan, nomor kavling, atau konsumen...",
      width: "100%",
      dropdownParent: $("#modal_keuangan_catatan"),
      ajax: {
        url: base_url + "api/produksi/getKavling",
        dataType: "json",
        delay: 250,
        method: "post",
        data: function (params) {
          const reqData = {
            search: params.term || "",
            id_proyek: keuGetProyekId(),
          };
          if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined") {
            reqData[csrfName] = csrfHash;
          }
          return reqData;
        },
        processResults: function (response) {
          if (response && response.token) keuUpdateCsrf(response.token);
          const rows = Array.isArray(response && response.data) ? response.data : [];
          return {
            results: rows.map(function (item) {
              const entry = keuNormalizeKavlingItem(item);
              return {
                id: String(entry.id_kavling),
                text: entry.label,
                raw: entry,
              };
            }),
          };
        },
        cache: true,
      },
    }).on("select2:select", function (e) {
      const data = e.params && e.params.data ? e.params.data : null;
      if (data && data.id) {
        const entry = data.raw || keuNormalizeKavlingItem({ id_kavling: data.id, label: data.text });
        if (entry && entry.id_kavling > 0) {
          keuCatatanSelectedMap.set(entry.id_kavling, entry);
          keuRenderSelectionChips();
        }
      }
    }).on("select2:unselect", function (e) {
      const data = e.params && e.params.data ? e.params.data : null;
      if (data && data.id) {
        keuCatatanSelectedMap.delete(Number(data.id));
        keuRenderSelectionChips();
      }
    });
  }

  function renderKeuLatestNoteBox(latestNote) {
    const $box = $("#keu-catatan-latest-box");
    if (!$box.length) return;

    if (!latestNote || typeof latestNote !== "object" || !String(latestNote.catatan || "").trim()) {
      $box.addClass("is-empty").text("Belum ada catatan keuangan.");
      return;
    }

    const timeText = latestNote.created_at_formatted || (typeof format_datetime === "function" && latestNote.created_at ? format_datetime(latestNote.created_at) : (latestNote.created_at || "-"));
    const authorText = latestNote.author_name || latestNote.author_username || "-";
    const batchBadge = latestNote.batch_uuid
      ? '<span class="scn-batch-badge mr-25"><i class="fas fa-layer-group"></i> Batch</span>'
      : "";

    $box.removeClass("is-empty").html(
      '<div class="d-flex flex-wrap align-items-center justify-content-between mb-25" style="gap:.3rem;">' +
        '<span class="font-weight-bold text-success small">Keuangan</span>' +
        '<div>' + batchBadge + '<span class="keu-catatan-history-time">' + keuEscapeHtml(timeText) + "</span></div>" +
      "</div>" +
      '<div class="keu-catatan-history-text">' + keuEscapeHtml(latestNote.catatan) + "</div>" +
      '<div class="keu-catatan-history-meta">Oleh: <strong>' + keuEscapeHtml(authorText) + "</strong></div>"
    );
  }

  function loadKeuanganCatatanHistory(idKavling, page) {
    const targetId = Number(idKavling || keuCatatanCurrentKavlingId || 0);
    if (!targetId) return;

    const targetPage = Math.max(1, Number(page || 1));
    const seq = ++keuCatatanHistorySeq;
    keuCatatanCurrentKavlingId = targetId;
    keuCatatanHistoryPage = targetPage;

    const $list = $("#keu-catatan-history-list");
    const $pagination = $("#keu-catatan-history-pagination");
    $list.html('<div class="text-muted small"><i class="fa fa-spinner fa-spin mr-25"></i>Memuat riwayat catatan...</div>');
    $pagination.prop("hidden", true);
    $("#keu-catatan-latest-box").addClass("is-empty").text("Memuat catatan terakhir...");

    $.ajax({
      url: base_url + "api/catatan-kavling/" + encodeURIComponent(targetId) + "?departemen=keuangan&page=" + encodeURIComponent(targetPage) + "&per_page=" + KEU_CATATAN_PER_PAGE,
      type: "GET",
      dataType: "json",
      success: function (res) {
        if (seq !== keuCatatanHistorySeq || Number(keuCatatanCurrentKavlingId) !== targetId) {
          return;
        }
        if (res && res.token) keuUpdateCsrf(res.token);
        const data = (res && res.data) ? res.data : {};
        const latestMap = data.latest_notes && typeof data.latest_notes === "object" ? data.latest_notes : {};
        renderKeuLatestNoteBox(latestMap.keuangan || null);
        renderKeuanganCatatanHistoryList(data);
      },
      error: function () {
        if (seq !== keuCatatanHistorySeq || Number(keuCatatanCurrentKavlingId) !== targetId) {
          return;
        }
        $("#keu-catatan-latest-box").addClass("is-empty").text("Gagal memuat catatan terakhir.");
        $list.html('<div class="text-danger small">Gagal memuat riwayat catatan keuangan.</div>');
      },
    });
  }

  function renderKeuanganCatatanHistoryList(data) {
    const $list = $("#keu-catatan-history-list");
    const $total = $("#keu-catatan-history-total");
    const $pagination = $("#keu-catatan-history-pagination");
    const $pageInfo = $("#keu-catatan-history-page-info");
    const $prevBtn = $("#keu-catatan-history-prev");
    const $nextBtn = $("#keu-catatan-history-next");

    const items = Array.isArray(data.items) ? data.items : [];
    const meta = data.meta || {};
    const page = Math.max(1, Number(meta.page || 1));
    const total = Math.max(0, Number(meta.total || 0));
    const totalPages = Math.max(0, Number(meta.total_pages || 0));

    keuCatatanHistoryPage = page;
    $total.text(String(total));

    if (items.length === 0) {
      $list.html('<div class="text-muted small">Belum ada riwayat catatan keuangan untuk kavling ini.</div>');
      $pagination.prop("hidden", true);
      return;
    }

    $list.html(items.map(function (item) {
      const timeText = item.created_at_formatted || (typeof format_datetime === "function" && item.created_at ? format_datetime(item.created_at) : (item.created_at || "-"));
      const authorText = item.author_name || item.author_username || "-";
      const batchBadge = item.batch_uuid
        ? '<span class="scn-batch-badge"><i class="fas fa-layer-group"></i> Batch</span>'
        : "";
      const konteksBadge = item.konteks
        ? '<span class="keu-catatan-konteks-pill">' + keuEscapeHtml(item.konteks) + "</span>"
        : "";

      return (
        '<div class="keu-catatan-history-item">' +
          '<div class="d-flex flex-wrap align-items-center justify-content-between mb-25" style="gap:.3rem;">' +
            '<div class="d-flex flex-wrap align-items-center" style="gap:.3rem;">' + batchBadge + konteksBadge + "</div>" +
            '<span class="keu-catatan-history-time">' + keuEscapeHtml(timeText) + "</span>" +
          "</div>" +
          '<div class="keu-catatan-history-text">' + keuEscapeHtml(item.catatan || "") + "</div>" +
          '<div class="keu-catatan-history-meta">Oleh: <strong>' + keuEscapeHtml(authorText) + "</strong></div>" +
        "</div>"
      );
    }).join(""));

    if (totalPages > 1) {
      $pageInfo.text("Hal " + page + " / " + totalPages);
      $prevBtn.prop("disabled", page <= 1);
      $nextBtn.prop("disabled", page >= totalPages);
      $pagination.prop("hidden", false);
    } else {
      $pagination.prop("hidden", true);
    }
  }

  function submitKeuanganCatatan() {
    const ids = Array.from(keuCatatanSelectedMap.keys());
    const catatan = $.trim($("#keu-catatan-input").val() || "");
    const konteks = $.trim($("#keu-catatan-konteks").val() || "umum") || "umum";

    if (ids.length === 0) {
      return Swal.fire({
        icon: "warning",
        title: "Belum ada kavling dipilih",
        text: "Pilih minimal 1 kavling terlebih dahulu.",
      });
    }
    if (!catatan) {
      $("#keu-catatan-input").focus();
      return Swal.fire({
        icon: "warning",
        title: "Catatan masih kosong",
        text: "Silakan isi catatan keuangan sebelum menyimpan.",
      });
    }

    const $btn = $("#btn-submit-keu-catatan");
    $btn.prop("disabled", true).html('<i class="fa fa-spinner fa-spin mr-50"></i>Menyimpan...');

    const payload = {
      departemen: "keuangan",
      id_kavling: ids,
      catatan: catatan,
      konteks: konteks,
    };
    if (typeof csrfName !== "undefined" && csrfName && typeof csrfHash !== "undefined") {
      payload[csrfName] = csrfHash;
    }

    $.ajax({
      url: base_url + "api/catatan-kavling",
      type: "POST",
      contentType: "application/json; charset=utf-8",
      headers: typeof csrfHash !== "undefined" && csrfHash ? { "X-CSRF-TOKEN": csrfHash } : {},
      data: JSON.stringify(payload),
      dataType: "json",
      success: function (res) {
        if (res && res.token) keuUpdateCsrf(res.token);
        $("#keu-catatan-input").val("");
        const count = (res && res.data && res.data.count) ? res.data.count : ids.length;
        const isBatch = Boolean(res && res.data && res.data.batch_uuid);

        if (typeof load_kavling === "function") {
          load_kavling();
        }
        if (window.SiteplanQuickDetail && typeof window.SiteplanQuickDetail.refreshIfOpen === "function") {
          window.SiteplanQuickDetail.refreshIfOpen();
        }

        if (ids.length === 1) {
          loadKeuanganCatatanHistory(ids[0], 1);
          Swal.fire({
            icon: "success",
            title: (res && res.messages) || "Catatan keuangan ditambahkan",
            timer: 1400,
            showConfirmButton: false,
          });
        } else {
          if (typeof hapus_seleksi === "function") {
            hapus_seleksi();
          }
          Swal.fire({
            icon: "success",
            title: "Catatan Keuangan Tersimpan",
            html: "Berhasil mencatat ke <strong>" + keuEscapeHtml(count) + "</strong> kavling"
              + (isBatch ? ' <span class="badge badge-light-primary ml-25">Batch</span>' : "") + ".",
            timer: 1800,
            showConfirmButton: false,
          }).then(function () {
            $("#modal_keuangan_catatan").modal("hide");
          });
        }
      },
      error: function (xhr) {
        const resp = (xhr && xhr.responseJSON) ? xhr.responseJSON : {};
        if (resp.token) keuUpdateCsrf(resp.token);
        Swal.fire({
          icon: "error",
          title: "Gagal Menyimpan Catatan",
          text: resp.messages || "Terjadi kesalahan saat menyimpan catatan keuangan.",
        });
      },
      complete: function () {
        const itemCount = keuCatatanSelectedMap.size;
        $btn.prop("disabled", false).html(
          itemCount > 1
            ? '<i class="fas fa-save mr-50"></i>Simpan Catatan ke ' + itemCount + " Kavling"
            : '<i class="fas fa-save mr-50"></i>Simpan Catatan Keuangan'
        );
      },
    });
  }

  window.open_keuangan_catatan = function (preselectedItems) {
    const $modal = $("#modal_keuangan_catatan");
    if (!$modal.length) {
      return Swal.fire({ icon: "error", title: "Modal catatan keuangan tidak tersedia" });
    }

    keuCatatanSelectedMap.clear();
    const sourceList = Array.isArray(preselectedItems)
      ? preselectedItems
      : (typeof editdtt !== "undefined" && Array.isArray(editdtt) ? editdtt : []);

    sourceList.forEach(function (item) {
      if (item && item.data && item.data.tipe && String(item.data.tipe).toLowerCase() !== "kavling") {
        return;
      }
      const entry = keuNormalizeKavlingItem(item);
      if (entry && entry.id_kavling > 0) {
        keuCatatanSelectedMap.set(entry.id_kavling, entry);
      }
    });

    ensureKeuCatatanSelect2();
    $("#keu-catatan-input").val("");
    $("#keu-catatan-konteks").val("umum");
    keuRenderSelectionChips();
    keuSyncSelect2FromMap();

    $modal.modal({
      backdrop: "static",
      keyboard: false,
    });
  };

  $(function () {
    $(document)
      .off("click.keuCatatanRemoveChip", "#keu-catatan-selected-chips .keu-catatan-chip-remove")
      .on("click.keuCatatanRemoveChip", "#keu-catatan-selected-chips .keu-catatan-chip-remove", function () {
        const idKav = Number($(this).data("id-kavling") || 0);
        if (idKav > 0) {
          keuCatatanSelectedMap.delete(idKav);
          keuRenderSelectionChips();
          keuSyncSelect2FromMap();
        }
      });

    $(document)
      .off("click.keuCatatanRefresh", "#btn-keu-catatan-history-refresh")
      .on("click.keuCatatanRefresh", "#btn-keu-catatan-history-refresh", function () {
        if (keuCatatanCurrentKavlingId > 0) {
          loadKeuanganCatatanHistory(keuCatatanCurrentKavlingId, 1);
        }
      });

    $(document)
      .off("click.keuCatatanPrev", "#keu-catatan-history-prev")
      .on("click.keuCatatanPrev", "#keu-catatan-history-prev", function () {
        if (keuCatatanHistoryPage > 1 && keuCatatanCurrentKavlingId > 0) {
          loadKeuanganCatatanHistory(keuCatatanCurrentKavlingId, keuCatatanHistoryPage - 1);
        }
      });

    $(document)
      .off("click.keuCatatanNext", "#keu-catatan-history-next")
      .on("click.keuCatatanNext", "#keu-catatan-history-next", function () {
        if (keuCatatanCurrentKavlingId > 0) {
          loadKeuanganCatatanHistory(keuCatatanCurrentKavlingId, keuCatatanHistoryPage + 1);
        }
      });

    $(document)
      .off("submit.keuCatatanSubmit", "#fm-keuangan-catatan")
      .on("submit.keuCatatanSubmit", "#fm-keuangan-catatan", function (e) {
        e.preventDefault();
        submitKeuanganCatatan();
      });
  });
})(window, document, jQuery);
