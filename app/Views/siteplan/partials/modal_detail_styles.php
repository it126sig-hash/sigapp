    #modal_detail .modal-dialog {
        max-width: min(1440px, calc(100vw - 32px));
        margin: 1rem auto;
    }

    #modal_detail .modal-content {
        border: 0;
        border-radius: 10px;
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22);
        overflow: hidden;
    }

    #modal_detail .modal-header {
        align-items: center;
        background: #fff;
        border-bottom: 1px solid #e5e7eb;
        padding: 1rem 1.25rem;
    }

    #modal_detail .modal-title {
        /* color: #111827; */
        font-size: 1.05rem;
        font-weight: 700;
    }

    #modal_detail .modal-body {
        background: #f3f5f7 !important;
        max-height: calc(100vh - 7rem);
        overflow-y: auto;
        padding: 1rem;
    }

    #modal_detail .detail-kavling-layout {
        display: flex;
        flex-wrap: nowrap;
        gap: 1rem;
        margin: 0;
    }

    #modal_detail .detail-kavling-sidebar,
    #modal_detail .detail-kavling-content {
        padding: 0;
    }

    #modal_detail .detail-kavling-sidebar {
        align-self: flex-start;
        flex: 0 0 320px;
        position: sticky;
        top: 0;
        max-width: 320px;
        z-index: 2;
    }

    #modal_detail .detail-kavling-content {
        flex: 1 1 auto;
        max-width: calc(100% - 336px);
        min-width: 0;
    }

    #modal_detail .card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        box-shadow: none;
        margin-bottom: 1rem;
    }

    #modal_detail .card-body {
        padding: 1rem;
    }

    #modal_detail .detail-hero-card {
        background: linear-gradient(145deg, #2056a4 0%, #1f7a8c 100%);
        border: 0;
        color: #fff;
        overflow: hidden;
    }

    #modal_detail .detail-hero-card .card-body {
        background: transparent !important;
    }

    #modal_detail .detail-hero-card .label_alamat {
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.35;
        margin-bottom: .75rem;
    }

    #modal_detail .detail-price-card,
    #modal_detail .detail-meta-card {
        background: rgba(255, 255, 255, 0.94);
        border: 0;
        color: #111827;
        margin-top: .85rem;
    }

    #modal_detail .detail-price-card h5 {
        color: #374151;
        font-size: .85rem;
        margin-bottom: .35rem;
    }

    #modal_detail #label-hargajual h2 {
        font-size: 1.25rem;
        line-height: 1.2;
    }

    #modal_detail .detail-meta-card h6 {
        color: #374151;
        font-size: .78rem;
        line-height: 1.35;
    }

    #modal_detail .detail-consumer-card .card-header,
    #modal_detail .detail-tabs-card .card-body {
        background: #fff;
        border-bottom: 1px solid #edf0f2;
        padding: .85rem 1rem;
    }

    #modal_detail .detail-consumer-card .card-body {
        padding: .85rem 1rem 1rem;
    }

    #modal_detail .detail-consumer-card li {
        border-bottom: 1px solid #edf0f2;
        margin-bottom: 0 !important;
        padding: .55rem 0;
    }

    #modal_detail .detail-consumer-card li:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    #modal_detail .detail-consumer-card b,
    #modal_detail label,
    #modal_detail .info-label {
        color: #6b7280;
        font-size: .78rem;
        font-weight: 700;
        letter-spacing: 0;
    }

    #modal_detail .detail-consumer-card span {
        color: #111827;
        display: block;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-consumer-toggle {
        font-size: .78rem;
        margin-top: .75rem;
        padding: .45rem .65rem;
    }

    #modal_detail .detail-consumer-toggle .hide-label,
    #modal_detail .detail-consumer-toggle[aria-expanded="true"] .show-label {
        display: none;
    }

    #modal_detail .detail-consumer-toggle[aria-expanded="true"] .hide-label {
        display: inline;
    }

    #modal_detail .detail-consumer-toggle i {
        transition: transform .2s ease;
    }

    #modal_detail .detail-consumer-toggle[aria-expanded="true"] i {
        transform: rotate(180deg);
    }

    #modal_detail .detail-price-toggle {
        align-items: center;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
    }

    #modal_detail .detail-price-toggle-icon {
        color: #6b7280;
        flex-shrink: 0;
        margin-left: .5rem;
        transition: transform .2s ease;
    }

    #modal_detail .detail-price-toggle[aria-expanded="true"] .detail-price-toggle-icon {
        transform: rotate(180deg);
    }

    #modal_detail .detail-price-list {
        border-top: 1px solid #edf0f2;
        padding-top: .35rem;
    }

    #modal_detail .detail-note-content {
        color: #111827;
        font-size: .85rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-note-content img {
        max-width: 100%;
        cursor: zoom-in;
    }

    #modal_detail .detail-tabs-card {
        margin-bottom: .75rem;
    }

    #modal_detail .detail-tabs-card .card-body {
        padding: .65rem;
    }

    #modal_detail .nav-pills {
        gap: .4rem;
    }

    #modal_detail .nav-pills .nav-link {
        border-radius: 6px;
        color: #4b5563;
        font-size: .82rem;
        font-weight: 700;
        padding: .55rem .8rem;
        white-space: nowrap;
    }

    #modal_detail .nav-pills .nav-link.active {
        background-color: #2056a4;
        box-shadow: 0 6px 14px rgba(32, 86, 164, .2);
        color: #fff;
    }

    #modal_detail .detail-panel-card {
        margin-bottom: 0;
    }

    #modal_detail .tab-content {
        min-width: 0;
    }

    #modal_detail .tab-pane {
        overflow-x: auto;
    }

    #modal_detail .divider {
        margin: .65rem 0 .85rem;
    }

    #modal_detail .divider-left {
        border-left-color: #2056a4;
        margin-bottom: .85rem;
        padding-left: .75rem;
    }

    #modal_detail .divider .divider-text {
        color: #111827;
        font-size: .86rem;
        font-weight: 700;
    }

    #modal_detail .info-row {
        align-items: flex-start;
        background: #f9fafb;
        border: 1px solid #edf0f2;
        border-radius: 6px;
        margin: 0 0 .45rem;
        padding: .45rem .55rem;
    }

    #modal_detail .info-value {
        color: #111827;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    #modal_detail .form-group {
        margin-bottom: .8rem;
    }

    #modal_detail .form-control {
        background-color: #fff;
        border-color: #d8dde3;
        border-radius: 6px;
        min-height: 36px;
    }

    #modal_detail .form-control:disabled,
    #modal_detail .form-control[readonly] {
        background-color: #f8fafc;
        color: #111827;
        opacity: 1;
    }

    #modal_detail .btn {
        border-radius: 6px;
        white-space: normal;
    }

    #modal_detail table {
        width: 100% !important;
    }

    #modal_detail .detail-dashboard-grid,
    #modal_detail .detail-card-grid {
        display: grid;
        gap: 1rem;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    #modal_detail .detail-dashboard-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #modal_detail .detail-summary-card,
    #modal_detail .detail-metric-card,
    #modal_detail .detail-accordion-card,
    #modal_detail .detail-progress-card,
    #modal_detail .detail-mini-card {
        background: #fff;
        border: 1px solid #cfd6e3;
        border-radius: 8px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .06);
    }

    #modal_detail .detail-summary-card {
        padding: 1rem;
    }

    #modal_detail .detail-summary-card .divider {
        margin-top: 0;
    }

    #modal_detail .detail-card-icon {
        align-items: center;
        background: #205792;
        border-radius: 10px;
        color: #dbeafe;
        display: inline-flex;
        height: 48px;
        justify-content: center;
        width: 48px;
    }

    #modal_detail .detail-metric-card {
        min-height: 250px;
        padding: 1.5rem;
        position: relative;
    }

    #modal_detail .detail-metric-card .detail-percent {
        color: #003b78;
        font-size: 1.25rem;
        font-weight: 700;
        position: absolute;
        right: 1.5rem;
        top: 1.45rem;
    }

    #modal_detail .detail-metric-title {
        color: #344054;
        font-size: .98rem;
        font-weight: 700;
        margin-top: 1.5rem;
    }

    #modal_detail .detail-metric-total {
        color: #020617;
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.2;
        margin: .35rem 0 1.6rem;
    }

    #modal_detail .detail-metric-row {
        align-items: center;
        display: flex;
        gap: 1rem;
        justify-content: space-between;
        margin-bottom: .85rem;
    }

    #modal_detail .detail-metric-label {
        color: #344054;
        font-size: .96rem;
    }

    #modal_detail .detail-metric-value {
        color: #020617;
        font-weight: 800;
        text-align: right;
    }

    #modal_detail .detail-metric-value.is-paid {
        color: #006b35;
    }

    #modal_detail .detail-metric-value.is-due {
        color: #c40000;
    }

    #modal_detail .detail-progress-track {
        background: #e7eefb;
        border-radius: 999px;
        height: 9px;
        overflow: hidden;
        width: 100%;
    }

    #modal_detail .detail-progress-fill {
        background: #4ade80;
        border-radius: inherit;
        height: 100%;
        transition: width .2s ease;
        width: 0%;
    }

    #modal_detail .detail-progress-fill.is-partial {
        background: #2563eb;
    }

    #modal_detail .detail-progress-fill.is-empty {
        background: transparent;
    }

    #modal_detail .detail-tagihan-card {
        background: #fff;
        border: 1px solid #cfd6e3;
        border-radius: 10px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .06);
        padding: 1.25rem 1.5rem;
    }

    #modal_detail .detail-tagihan-grid {
        display: grid;
        gap: 1.5rem;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    }

    #modal_detail .detail-tagihan-col-total {
        align-items: center;
        display: flex;
        gap: 1rem;
    }

    #modal_detail .detail-tagihan-col-status {
        border-left: 1px solid #edf0f2;
        padding-left: 1.5rem;
    }

    #modal_detail .detail-tagihan-label {
        color: #2056a4;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .02em;
        text-transform: uppercase;
    }

    #modal_detail .detail-tagihan-total {
        color: #020617;
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.2;
    }

    #modal_detail .detail-tagihan-side {
        display: flex;
        justify-content: space-between;
        margin-bottom: .85rem;
    }

    #modal_detail .detail-tagihan-side-label {
        color: #6b7280;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .02em;
        margin-bottom: .2rem;
        text-transform: uppercase;
    }

    #modal_detail .detail-tagihan-side-value {
        color: #006b35;
        font-size: 1.1rem;
        font-weight: 800;
    }

    #modal_detail .detail-tagihan-progress-labels {
        color: #6b7280;
        display: flex;
        font-size: .74rem;
        font-weight: 700;
        justify-content: space-between;
        margin-top: .4rem;
    }

    #modal_detail .detail-legacy-hidden {
        display: none !important;
    }

    #modal_detail .detail-accordion {
        display: flex;
        flex-direction: column;
        gap: .75rem;
    }

    #modal_detail .detail-accordion-card {
        overflow: hidden;
    }

    #modal_detail .detail-accordion-toggle {
        align-items: center;
        background: #fff;
        border: 0;
        color: #111827;
        display: flex;
        font-weight: 800;
        justify-content: space-between;
        padding: 1rem 1.1rem;
        text-align: left;
        width: 100%;
    }

    #modal_detail .detail-accordion-toggle i {
        color: #2056a4;
        transition: transform .2s ease;
    }

    #modal_detail .detail-accordion-toggle[aria-expanded="true"] i {
        transform: rotate(180deg);
    }

    #modal_detail .detail-accordion-body {
        border-top: 1px solid #edf0f2;
        padding: 1rem;
    }

    #modal_detail .detail-status-card-header {
        align-items: center;
        display: flex;
        gap: .65rem;
        margin-bottom: 1rem;
    }

    #modal_detail .detail-status-card-title {
        color: #111827;
        font-size: 1rem;
        font-weight: 800;
    }

    #modal_detail .detail-status-card-toggle {
        margin-left: auto;
    }

    #modal_detail .detail-info-row {
        display: flex;
        gap: 1rem;
        justify-content: space-between;
        margin-bottom: .9rem;
    }

    #modal_detail .detail-info-col {
        display: flex;
        flex: 1 1 0;
        flex-direction: column;
        gap: .3rem;
        min-width: 0;
    }

    #modal_detail .detail-info-col.text-right {
        align-items: flex-end;
    }

    #modal_detail #s-co,
    #modal_detail #s-hutang-subkon,
    #modal_detail #s-pa-retensi,
    #modal_detail #s-pa-pengajuan {
        max-height: 220px;
        overflow-y: auto;
        padding-right: .4rem;
    }

    #modal_detail .detail-cashout-timeline {
        display: flex;
        flex-direction: column;
        gap: .9rem;
    }

    #modal_detail .detail-cashout-timeline-item {
        border-left: 3px solid #2056a4;
        padding-left: .9rem;
        position: relative;
    }

    #modal_detail .detail-cashout-timeline-item::before {
        background: #2056a4;
        border: 3px solid #fff;
        border-radius: 999px;
        box-shadow: 0 0 0 2px rgba(32, 86, 164, .18);
        content: "";
        height: 13px;
        left: -8px;
        position: absolute;
        top: .2rem;
        width: 13px;
    }

    #modal_detail .detail-cashout-timeline-item .detail-info-row {
        margin-bottom: 0;
    }

    #modal_detail .detail-info-label {
        color: #6b7280;
        font-size: .76rem;
        font-weight: 700;
    }

    #modal_detail .detail-info-value {
        background-color: transparent !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        color: #111827;
        font-size: .92rem;
        font-weight: 700;
        height: auto !important;
        min-height: 0 !important;
        opacity: 1 !important;
        overflow-wrap: anywhere;
        padding: 0 !important;
        width: 100%;
    }

    #modal_detail select.detail-info-value {
        appearance: none;
        -moz-appearance: none;
        -webkit-appearance: none;
    }

    #modal_detail .detail-info-col.text-right .detail-info-value {
        text-align: right;
        text-align-last: right;
    }

    #modal_detail .detail-text-primary {
        color: #2056a4 !important;
    }

    #modal_detail .detail-text-danger {
        color: #dc2626 !important;
    }

    #modal_detail .detail-text-warning {
        color: #b7791f !important;
    }

    #modal_detail .detail-text-success {
        color: #147a3a !important;
    }

    #modal_detail .detail-info-pair {
        display: grid;
        gap: .6rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-bottom: .9rem;
    }

    #modal_detail .detail-dot {
        border-radius: 50%;
        display: inline-block;
        height: 8px;
        margin-right: 4px;
        width: 8px;
    }

    #modal_detail .detail-dot-success {
        background: #28c76f;
    }

    #modal_detail .detail-dot-danger {
        background: #ea5455;
    }

    #modal_detail .detail-highlight-box {
        background: #eaf2fd;
        border-radius: 8px;
        margin-bottom: .9rem;
        padding: .65rem .9rem;
    }

    #modal_detail .detail-highlight-label {
        color: #2056a4;
        display: block;
        font-size: .76rem;
        font-weight: 700;
        margin-bottom: .15rem;
    }

    #modal_detail .detail-highlight-value {
        background-color: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
        color: #2056a4 !important;
        display: block;
        font-size: 1.2rem;
        font-weight: 800;
        height: auto !important;
        min-height: 0 !important;
        opacity: 1 !important;
        padding: 0 !important;
        width: 100%;
    }

    #modal_detail .detail-section-divider {
        align-items: center;
        border-top: 1px dashed #e5e7eb;
        display: flex;
        justify-content: space-between;
        margin: 1rem 0 .9rem;
        padding-top: .85rem;
    }

    #modal_detail .detail-section-title {
        color: #111827;
        font-size: .86rem;
        font-weight: 800;
    }

    #modal_detail .detail-section-title-dot::before {
        background: #2056a4;
        border-radius: 50%;
        content: "";
        display: inline-block;
        height: 7px;
        margin-right: .45rem;
        width: 7px;
    }

    #modal_detail .detail-status-badge {
        border-radius: 999px;
        display: inline-block;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .03em;
        padding: .15rem .65rem;
        text-transform: uppercase;
    }

    #modal_detail .detail-status-badge.badge-success {
        background: #dcfce7;
        color: #15803d;
    }

    #modal_detail .detail-status-badge.badge-secondary {
        background: #f1f5f9;
        color: #64748b;
    }

    #modal_detail .detail-status-badge.badge-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    #modal_detail .detail-status-badge.badge-warning {
        background: #fef3c7;
        color: #b45309;
    }

    #modal_detail .detail-file-btn {
        align-items: center;
        display: flex;
        font-size: .86rem;
        font-weight: 700;
        justify-content: center;
        margin-top: .25rem;
    }

    #modal_detail .detail-file-btn-success {
        background: #eafaf0;
        border-color: #34d399;
        color: #0f9d58;
    }

    #modal_detail .detail-file-btn-success:hover {
        background: #d6f5e3;
        color: #0f9d58;
    }

    #modal_detail .detail-status-card .custom-switch .custom-control-input:disabled ~ .custom-control-label {
        opacity: 1;
    }

    #modal_detail .detail-status-card .custom-switch .custom-control-input:disabled ~ .custom-control-label::before {
        opacity: .65;
    }

    #modal_detail .detail-status-card .custom-switch .custom-control-input:disabled:checked ~ .custom-control-label::before {
        background-color: #2057a3;
        border-color: #2057a3;
        opacity: 1;
    }

    #modal_detail .detail-summary-dashboard {
        align-items: stretch;
        gap: 1rem;
    }

    #modal_detail .detail-summary-dashboard > .detail-summary-card {
        border-color: #dfe4ea;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .05);
        min-width: 0;
        padding: 1.15rem 1.2rem;
    }

    #modal_detail .detail-summary-card-header {
        border-bottom: 1px solid #edf0f2;
        margin-bottom: 1rem;
        padding-bottom: .85rem;
    }

    #modal_detail .detail-summary-card-icon {
        border-radius: 8px;
        flex: 0 0 34px;
        font-size: .9rem;
        height: 34px;
        width: 34px;
    }

    #modal_detail .detail-summary-card-icon-status {
        background: #edf4ff;
        color: #2057a3;
    }

    #modal_detail .detail-summary-card-icon-building {
        background: #f0efff;
        color: #6558d9;
    }

    #modal_detail .detail-summary-card-icon-finance {
        background: #e9faf3;
        color: #039b68;
    }

    #modal_detail .detail-summary-card-icon-retention {
        background: #e9faf8;
        color: #00a69a;
    }

    #modal_detail .detail-summary-highlight-row {
        align-items: center;
        background: #f8fafc;
        border: 1px solid #edf0f2;
        border-radius: 8px;
        margin-bottom: 1rem;
        padding: .8rem .9rem;
    }

    #modal_detail .detail-summary-highlight-row .detail-status-badge {
        align-self: flex-start;
    }

    #modal_detail .detail-summary-meta-row,
    #modal_detail .detail-summary-referral-row {
        margin-bottom: .85rem;
    }

    #modal_detail .detail-summary-meta-row .detail-info-col,
    #modal_detail .detail-summary-referral-row .detail-info-col {
        align-items: flex-start;
        text-align: left;
    }

    #modal_detail #s-referred_by_kode {
        color: #2057a3;
        cursor: pointer;
        text-decoration: underline;
    }

    #modal_detail .detail-summary-dashboard .detail-section-divider {
        border-top-style: solid;
        margin: .9rem 0 .75rem;
        padding-top: .75rem;
    }

    #modal_detail .detail-summary-dashboard .detail-section-divider-compact {
        margin-top: .85rem;
    }

    #modal_detail .detail-summary-dashboard .detail-section-title {
        font-size: .78rem;
        line-height: 1.35;
        text-transform: none;
    }

    #modal_detail .detail-sp3k-grid {
        margin-bottom: 0;
    }

    #modal_detail .detail-sp3k-grid .detail-mini-card {
        background: #f8fafc;
        border-color: #e5eaf0;
        box-shadow: none;
        padding: .75rem .8rem;
    }

    #modal_detail .detail-sp3k-grid .detail-mini-card-warning {
        background: #fffbf2;
        border-color: #f5d889;
    }

    #modal_detail .detail-sp3k-grid .detail-mini-card-warning .detail-mini-label,
    #modal_detail .detail-sp3k-grid .detail-mini-card-warning .detail-mini-value {
        color: #a85b12;
    }

    #modal_detail .detail-summary-progress-block {
        margin-bottom: 1rem;
    }

    #modal_detail .detail-progress-value {
        color: #2057a3;
        flex: 0 0 auto;
        font-size: 1rem;
        width: auto;
    }

    #modal_detail .detail-building-dates {
        background: #f8fafc;
        border: 1px solid #e5eaf0;
        border-radius: 8px;
        padding: .75rem .85rem;
    }

    #modal_detail .detail-building-dates-grid {
        display: grid;
        gap: 1rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #modal_detail .detail-building-finish-row {
        align-items: center;
        border-top: 1px solid #e5eaf0;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
        margin-top: .7rem;
        padding-top: .65rem;
    }

    #modal_detail .detail-building-finish-row .detail-info-value {
        text-align: right;
        width: auto;
    }

    #modal_detail .detail-building-check {
        color: #2057a3;
        font-size: .7rem;
        margin-right: .2rem;
    }

    #modal_detail .detail-amenities-grid {
        display: grid;
        gap: .5rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #modal_detail .detail-amenity-item {
        align-items: center;
        background: #f8fafc;
        border: 1px solid #edf0f2;
        border-radius: 8px;
        display: flex;
        gap: .5rem;
        justify-content: space-between;
        min-width: 0;
        padding: .55rem .65rem;
    }

    #modal_detail .detail-amenity-item-wide {
        grid-column: 1 / -1;
    }

    #modal_detail .detail-amenity-item .detail-status-badge {
        flex: 0 0 auto;
        font-size: .65rem;
        padding: .18rem .5rem;
    }

    #modal_detail .detail-chart-summary {
        align-items: center;
        display: grid;
        gap: 1.25rem;
        grid-template-columns: minmax(145px, .85fr) minmax(165px, 1.15fr);
        min-height: 155px;
    }

    #modal_detail .detail-chart-wrap {
        height: 150px;
        margin: 0 auto;
        max-width: 170px;
        position: relative;
        width: 100%;
    }

    #modal_detail .detail-chart-wrap canvas {
        max-height: 150px;
        max-width: 170px;
    }

    #modal_detail .detail-chart-empty {
        color: #98a2b3;
        display: none;
        font-size: .75rem;
        left: 50%;
        line-height: 1.35;
        position: absolute;
        text-align: center;
        top: 50%;
        transform: translate(-50%, -50%);
        width: 100%;
    }

    #modal_detail .detail-chart-metrics {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    #modal_detail .detail-chart-metric {
        border-bottom: 1px solid #edf0f2;
        display: flex;
        flex-direction: column;
        gap: .3rem;
        padding: .7rem 0;
    }

    #modal_detail .detail-chart-metric:last-child {
        border-bottom: 0;
    }

    #modal_detail .detail-chart-metric .detail-info-value {
        font-size: 1rem;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-summary-dashboard .detail-cashout-timeline {
        gap: .55rem;
    }

    #modal_detail .detail-summary-dashboard .detail-cashout-timeline-item,
    #modal_detail .detail-summary-list-item {
        background: #f8fafc;
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: .65rem .75rem;
    }

    #modal_detail .detail-summary-dashboard .detail-cashout-timeline-item {
        border-left: 1px solid #edf0f2;
    }

    #modal_detail .detail-summary-dashboard .detail-cashout-timeline-item::before {
        display: none;
    }

    #modal_detail .detail-summary-dashboard .detail-cashout-timeline-item .detail-info-row,
    #modal_detail .detail-summary-list-item .detail-info-row {
        margin-bottom: 0;
    }

    #modal_detail .detail-summary-list {
        display: flex;
        flex-direction: column;
        gap: .55rem;
    }

    #modal_detail .detail-summary-item-note {
        color: #98a2b3;
        font-size: .72rem;
        line-height: 1.35;
        margin-top: .25rem;
    }

    #modal_detail .detail-summary-empty {
        align-items: center;
        background: #fbfcfe;
        border: 1px dashed #d8e0ea;
        border-radius: 8px;
        color: #98a2b3;
        display: flex;
        flex-direction: column;
        font-size: .8rem;
        gap: .45rem;
        justify-content: center;
        min-height: 92px;
        padding: 1rem;
        text-align: center;
    }

    #modal_detail .detail-summary-empty i {
        color: #c3cfdd;
        font-size: 1.25rem;
    }

    #modal_detail .detail-price-comparison > .row > [class*="col-md-"] {
        background: #fff;
        border: 1px solid #cfd6e3;
        border-radius: 8px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .05);
        margin-bottom: 1rem;
        padding: 0 1rem 1rem;
    }

    #modal_detail .detail-price-comparison > .row > [class*="col-md-"] > .divider:first-child {
        background: #f8fafc;
        border: 1px solid #edf0f2;
        border-radius: 8px 8px 0 0;
        margin: 0 -1rem 1rem;
        padding: .75rem 1rem;
    }

    #modal_detail .detail-finance-label {
        min-width: 140px;
        white-space: normal;
    }

    #modal_detail .detail-finance-label-main {
        color: #1f2937;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-finance-breakdown {
        border-top: 1px solid #edf0f2;
        display: grid;
        gap: .2rem;
        margin-top: .35rem;
        padding-top: .3rem;
    }

    #modal_detail .detail-finance-breakdown-item {
        align-items: baseline;
        color: #6b7280;
        display: flex;
        flex-wrap: wrap;
        font-size: .72rem;
        gap: .25rem;
        line-height: 1.35;
    }

    #modal_detail .detail-finance-breakdown-amount {
        color: #2057a3;
        font-weight: 600;
        white-space: nowrap;
    }

    #modal_detail .detail-production-dashboard {
        display: grid;
        gap: 1rem;
        grid-template-columns: minmax(220px, 1.4fr) repeat(4, minmax(120px, 1fr));
        margin-bottom: 1rem;
    }

    #modal_detail .detail-progress-card,
    #modal_detail .detail-mini-card {
        padding: 1rem;
    }

    #modal_detail .detail-progress-number {
        color: #003b78;
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
    }

    #modal_detail .detail-mini-label {
        color: #6b7280;
        font-size: .78rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    #modal_detail .detail-mini-value {
        color: #111827;
        font-size: 1rem;
        font-weight: 800;
        margin-top: .35rem;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-spec-vertical-list {
        display: flex;
        flex-direction: column;
        gap: .65rem;
    }

    #modal_detail .detail-spec-vertical-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: .65rem .85rem;
        transition: all .2s ease;
    }

    #modal_detail .detail-spec-vertical-item:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }

    #modal_detail .detail-spec-vertical-item .detail-mini-label {
        align-items: center;
        color: #64748b;
        display: flex;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .03em;
        margin-bottom: 0;
        text-transform: uppercase;
    }

    #modal_detail .detail-spec-vertical-item .detail-mini-value {
        color: #1e293b;
        font-size: .92rem;
        font-weight: 700;
        line-height: 1.35;
        margin-top: .2rem;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-spec-images-list {
        display: flex;
        flex-direction: column;
        gap: .85rem;
    }

    #modal_detail .detail-spec-file-tile {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    #modal_detail .detail-spec-file-tile:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, .06);
    }

    #modal_detail .detail-spec-file-preview {
        align-items: center;
        background: #f8fafc;
        display: flex;
        justify-content: center;
        height: 175px;
        min-height: 175px;
        overflow: hidden;
    }

    #modal_detail .detail-spec-file-preview img {
        display: block;
        height: 100%;
        max-height: 175px;
        object-fit: contain;
        transition: transform .25s ease;
        width: 100%;
    }

    #modal_detail .detail-spec-file-preview:hover img {
        transform: scale(1.02);
    }

    #modal_detail .detail-spec-file-empty {
        color: #6b7280;
        font-weight: 700;
        padding: 2rem 1rem;
        text-align: center;
    }

    #modal_detail .detail-spec-file-body {
        align-items: center;
        background: #fff;
        border-top: 1px solid #edf0f2;
        display: flex;
        justify-content: space-between;
        padding: .65rem .85rem;
    }

    #modal_detail .detail-spec-file-body .detail-mini-label {
        margin-bottom: 0;
    }

    #modal_detail .foto-container {
        min-height: 0;
    }

    #modal_detail [id^="dt-list_"],
    #modal_detail #list_rab_dokumen,
    #modal_detail #dt-file_pph42-here,
    #modal_detail #dt-file_ppn-here {
        display: grid !important;
        gap: .85rem;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    }

    #modal_detail .input-foto-container,
    #modal_detail .detail-file-tile {
        background: #fff;
        border: 1px solid #d7deea;
        border-radius: 8px;
        box-shadow: 0 8px 18px rgba(15, 23, 42, .05);
        display: flex;
        flex-direction: column;
        height: auto;
        min-height: 0;
        overflow: hidden;
        position: relative;
        width: 100%;
    }

    #modal_detail .input-foto,
    #modal_detail .detail-file-preview {
        background: #f3f6fb;
        border-bottom: 1px solid #e5eaf2;
        display: block;
        min-height: 128px;
        position: relative;
        width: 100%;
    }

    #modal_detail .input-foto img,
    #modal_detail .detail-file-preview img,
    #modal_detail .detail-file-preview embed {
        display: block;
        height: 128px;
        object-fit: cover;
        width: 100%;
    }

    #modal_detail .detail-file-icon {
        align-items: center;
        color: #2056a4;
        display: flex;
        font-size: 2rem;
        height: 128px;
        justify-content: center;
        width: 100%;
    }

    #modal_detail .detail-file-body,
    #modal_detail .input-foto-container .detail-file-body {
        padding: .75rem;
    }

    #modal_detail .detail-file-title {
        color: #111827;
        font-size: .9rem;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: .35rem;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-file-meta {
        color: #667085;
        font-size: .78rem;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    #modal_detail .detail-file-action {
        align-items: center;
        display: flex;
        gap: .45rem;
        justify-content: space-between;
        margin-top: .75rem;
    }

    #modal_detail .detail-file-action .btn,
    #modal_detail .input-foto-container .btn {
        border-radius: 6px;
        font-size: .78rem;
        padding: .35rem .65rem;
    }

    #modal_detail .detail-price-item {
        border-bottom: 1px solid #edf0f2;
        padding: .5rem 0;
    }

    #modal_detail .detail-price-item:last-child {
        border-bottom: 0;
    }

    #modal_detail .detail-price-item.is-highlight {
        background: #eef4fb;
        border-radius: 6px;
        margin: 0 -.6rem;
        padding: .5rem .6rem;
    }

    #modal_detail .detail-price-label {
        color: #6b7280;
        display: block;
        font-size: .76rem;
        font-weight: 700;
    }

    #modal_detail .detail-price-value {
        background-color: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
        color: #111827;
        display: block;
        font-size: .95rem;
        font-weight: 700;
        height: auto !important;
        min-height: 0 !important;
        opacity: 1 !important;
        padding: 0 !important;
        text-align: right;
        width: 100%;
    }

    #modal_detail .detail-document-list {
        display: flex;
        flex-direction: column;
        gap: .6rem;
    }

    #modal_detail .detail-document-item {
        align-items: center;
        background: #f9fafb;
        border: 1px solid #edf0f2;
        border-radius: 8px;
        display: flex;
        gap: .75rem;
        padding: .6rem .75rem;
        text-decoration: none;
    }

    #modal_detail .detail-document-item:hover {
        background: #eef2f7;
    }

    #modal_detail .detail-document-icon.detail-card-icon {
        flex-shrink: 0;
        font-size: 1.05rem;
        height: 40px;
        width: 40px;
    }

    #modal_detail .detail-document-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    #modal_detail .detail-document-arrow {
        color: #9aa5b1;
    }

    .dark-layout #modal_detail .modal-header,
    .dark-layout #modal_detail .detail-consumer-card .card-header,
    .dark-layout #modal_detail .detail-tabs-card .card-body,
    .dark-layout #modal_detail .card,
    .dark-layout #modal_detail .detail-summary-card,
    .dark-layout #modal_detail .detail-metric-card,
    .dark-layout #modal_detail .detail-tagihan-card,
    .dark-layout #modal_detail .detail-accordion-card,
    .dark-layout #modal_detail .detail-progress-card,
    .dark-layout #modal_detail .detail-mini-card,
    .dark-layout #modal_detail .detail-accordion-toggle,
    .dark-layout #modal_detail .input-foto-container,
    .dark-layout #modal_detail .detail-file-tile {
        background: #283046;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .modal-title,
    .dark-layout #modal_detail .detail-consumer-card span,
    .dark-layout #modal_detail .info-value,
    .dark-layout #modal_detail .divider .divider-text,
    .dark-layout #modal_detail .detail-metric-total,
    .dark-layout #modal_detail .detail-metric-value,
    .dark-layout #modal_detail .detail-tagihan-total,
    .dark-layout #modal_detail .detail-accordion-toggle,
    .dark-layout #modal_detail .detail-mini-value,
    .dark-layout #modal_detail .detail-file-title,
    .dark-layout #modal_detail .detail-info-value,
    .dark-layout #modal_detail .detail-status-card-title,
    .dark-layout #modal_detail .detail-section-title,
    .dark-layout #modal_detail .detail-price-value,
    .dark-layout #modal_detail .detail-note-content {
        color: #f8fafc;
    }

    .dark-layout #modal_detail .detail-finance-label-main {
        color: #f8fafc;
    }

    .dark-layout #modal_detail .detail-finance-breakdown {
        border-top-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-finance-breakdown-item {
        color: #b4bfd1;
    }

    .dark-layout #modal_detail .detail-finance-breakdown-amount {
        color: #7db0f2;
    }

    .dark-layout #modal_detail .detail-highlight-box {
        background: rgba(32, 86, 164, .25);
    }

    .dark-layout #modal_detail .detail-price-item {
        border-bottom-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-price-item.is-highlight {
        background: rgba(32, 86, 164, .2);
    }

    .dark-layout #modal_detail .detail-document-item {
        background: #1f2937;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-document-item:hover {
        background: #283046;
    }

    .dark-layout #modal_detail .detail-summary-card-header,
    .dark-layout #modal_detail .detail-chart-metric,
    .dark-layout #modal_detail .detail-building-finish-row {
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-summary-highlight-row,
    .dark-layout #modal_detail .detail-building-dates,
    .dark-layout #modal_detail .detail-amenity-item,
    .dark-layout #modal_detail .detail-summary-dashboard .detail-cashout-timeline-item,
    .dark-layout #modal_detail .detail-summary-list-item,
    .dark-layout #modal_detail .detail-summary-empty,
    .dark-layout #modal_detail .detail-sp3k-grid .detail-mini-card {
        background: #242b3d;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-sp3k-grid .detail-mini-card-warning {
        background: rgba(180, 83, 9, .16);
        border-color: rgba(245, 216, 137, .35);
    }

    .dark-layout #modal_detail .detail-summary-card-icon-status,
    .dark-layout #modal_detail .detail-summary-card-icon-building,
    .dark-layout #modal_detail .detail-summary-card-icon-finance,
    .dark-layout #modal_detail .detail-summary-card-icon-retention {
        background: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-section-divider {
        border-top-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-cashout-timeline-item::before {
        border-color: #283046;
    }

    .dark-layout #modal_detail .modal-body,
    .dark-layout #modal_detail .info-row,
    .dark-layout #modal_detail .form-control:disabled,
    .dark-layout #modal_detail .form-control[readonly] {
        background: #1f2937 !important;
    }

    .dark-layout #modal_detail .detail-hero-card {
        background: linear-gradient(145deg, #2056a4 0%, #1f7a8c 100%);
    }

    .dark-layout #modal_detail .detail-price-card,
    .dark-layout #modal_detail .detail-meta-card {
        background: rgba(255, 255, 255, 0.94);
        color: #111827;
    }

    .dark-layout #modal_detail .detail-price-card h5,
    .dark-layout #modal_detail .detail-meta-card h6 {
        color: #374151;
    }

    .produksi-jalan-history-card {
        border: 1px solid #edf0f2;
        border-radius: 8px;
        padding: 1rem;
    }

    .produksi-jalan-timeline {
        display: flex;
        flex-direction: column;
        gap: .9rem;
        margin: 0;
        padding: 0;
    }

    .produksi-jalan-timeline-item {
        border-left: 3px solid #2056a4;
        padding-left: .9rem;
        position: relative;
    }

    .produksi-jalan-timeline-item::before {
        background: #2056a4;
        border: 3px solid #fff;
        border-radius: 999px;
        box-shadow: 0 0 0 2px rgba(32, 86, 164, .18);
        content: "";
        height: 13px;
        left: -8px;
        position: absolute;
        top: .2rem;
        width: 13px;
    }

    .produksi-jalan-timeline-title {
        color: #003b78;
        font-weight: 800;
    }

    .produksi-jalan-timeline-meta {
        color: #6b7280;
        font-size: .78rem;
    }

    .produksi-jalan-timeline-photo {
        height: 72px;
        object-fit: cover;
        width: 96px;
    }

    .dark-layout .produksi-jalan-history-card {
        background: #283046;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout .produksi-jalan-timeline-title {
        color: #f8fafc;
    }

    @media (max-width: 767.98px) {
        #modal_detail .detail-kavling-layout {
            flex-direction: column;
        }

        #modal_detail .detail-kavling-sidebar {
            flex: 1 1 auto;
            width: 100%;
            max-width: 100%;
            position: static;
        }

        #modal_detail .detail-kavling-content {
            max-width: 100%;
        }

        #modal_detail .detail-dashboard-grid,
        #modal_detail .detail-card-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 575.98px) {
        #modal_detail .detail-summary-dashboard > .detail-summary-card {
            padding: 1rem;
        }

        #modal_detail .detail-chart-summary {
            gap: .5rem;
            grid-template-columns: 1fr;
        }

        #modal_detail .detail-chart-wrap {
            height: 140px;
            max-width: 160px;
        }

        #modal_detail .detail-chart-wrap canvas {
            max-height: 140px;
            max-width: 160px;
        }

        #modal_detail .detail-chart-metrics {
            display: grid;
            gap: .65rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #modal_detail .detail-chart-metric {
            border-bottom: 0;
            padding: .5rem 0;
        }
    }

    @media (max-width: 419.98px) {
        #modal_detail .detail-building-dates-grid,
        #modal_detail .detail-info-pair,
        #modal_detail .detail-chart-metrics {
            grid-template-columns: 1fr;
        }

        #modal_detail .detail-building-finish-row {
            align-items: flex-start;
            flex-direction: column;
            gap: .25rem;
        }

        #modal_detail .detail-building-finish-row .detail-info-value {
            text-align: left;
        }
    }

    /* Riwayat Perubahan Kavling */
    #modal_detail .detail-kavling-history-wrap {
        max-height: calc(100vh - 22rem);
        min-height: 200px;
        overflow-y: auto;
        padding-right: .35rem;
    }

    #modal_detail .detail-kavling-history-item {
        border-left: 4px solid #2057a3;
        margin-bottom: .85rem;
        padding: .75rem 1rem;
        background: #f8fafc;
        border-radius: 0 .5rem .5rem 0;
        box-shadow: 0 1px 3px rgba(0,0,0,.05);
        transition: transform .15s ease, box-shadow .15s ease;
    }

    #modal_detail .detail-kavling-history-item:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 6px rgba(0,0,0,.08);
    }

    #modal_detail .detail-kavling-history-item.module-mkdt {
        border-left-color: #2057a3;
    }

    #modal_detail .detail-kavling-history-item.module-produksi {
        border-left-color: #f59e0b;
    }

    #modal_detail .detail-kavling-history-item.module-dana_jaminan,
    #modal_detail .detail-kavling-history-item.module-pencairan_akad {
        border-left-color: #10b981;
    }

    #modal_detail .detail-kavling-history-item.module-cashout_subkon {
        border-left-color: #06b6d4;
    }

    #modal_detail .detail-kavling-history-title {
        color: #1e293b;
        font-size: .95rem;
        font-weight: 700;
    }

    #modal_detail .detail-kavling-history-meta {
        color: #64748b;
        font-size: .8rem;
    }

    #modal_detail .detail-kavling-history-summary {
        color: #334155;
        font-size: .875rem;
        line-height: 1.5;
        white-space: pre-wrap;
    }

    #modal_detail .badge-module-mkdt {
        background-color: #e0e7ff;
        color: #3730a3;
    }

    #modal_detail .badge-module-produksi {
        background-color: #fef3c7;
        color: #92400e;
    }

    #modal_detail .badge-module-dana_jaminan,
    #modal_detail .badge-module-pencairan_akad {
        background-color: #d1fae5;
        color: #065f46;
    }

    #modal_detail .badge-module-cashout_subkon {
        background-color: #cffafe;
        color: #155e75;
    }

    #modal_detail .detail-kavling-json-view {
        max-height: 200px;
        overflow-y: auto;
        font-size: .75rem;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: .5rem;
        color: #0f172a;
    }

    .dark-layout #modal_detail .detail-kavling-history-item {
        background: #1e293b;
        box-shadow: 0 1px 3px rgba(0,0,0,.3);
    }

    .dark-layout #modal_detail .detail-kavling-history-title {
        color: #e2e8f0;
    }

    .dark-layout #modal_detail .detail-kavling-history-meta {
        color: #94a3b8;
    }

    .dark-layout #modal_detail .detail-kavling-history-summary {
        color: #cbd5e1;
    }

    .dark-layout #modal_detail .detail-kavling-json-view {
        background: #0f172a;
        border-color: #334155;
        color: #e2e8f0;
    }

    /* =========================================================
       REDESIGN TAB RINGKASAN: WARNING, STATUS BAR, & TIMELINE
       ========================================================= */

    /* Warning Banner (Perlu Perhatian) */
    #modal_detail .detail-warning-banner {
        background-color: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 10px;
        padding: 0.85rem 1rem;
    }

    #modal_detail .detail-warning-title {
        color: #b45309;
        font-size: 0.88rem;
        letter-spacing: 0.5px;
    }

    #modal_detail .detail-warning-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 0.75rem;
    }

    #modal_detail .detail-warning-card {
        background: #ffffff;
        border: 1px solid #fef08a;
        border-radius: 8px;
        padding: 0.75rem 0.85rem;
        display: flex;
        align-items: center;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        cursor: pointer;
    }

    #modal_detail .detail-warning-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.12);
        border-color: #f59e0b;
    }

    #modal_detail .detail-warning-icon {
        font-size: 1.25rem;
        margin-right: 0.75rem;
        flex-shrink: 0;
    }

    #modal_detail .detail-warning-item-title {
        font-size: 0.84rem;
        color: #1e293b;
        line-height: 1.25;
    }

    #modal_detail .detail-warning-item-sub {
        font-size: 0.75rem;
        line-height: 1.25;
        margin-top: 2px;
    }

    #modal_detail .detail-warning-arrow {
        font-size: 0.8rem;
        flex-shrink: 0;
    }

    /* Top Card: Status Konsumen Bar */
    #modal_detail .detail-summary-status-bar {
        border-radius: 8px;
        background: #fff;
    }

    #modal_detail .detail-summary-bar-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: #edf4ff;
        color: #2056a4;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    #modal_detail .detail-summary-bar-cols {
        gap: 0.75rem 1.5rem;
    }

    #modal_detail .detail-summary-bar-col {
        display: flex;
        flex-direction: column;
        min-width: 120px;
    }

    #modal_detail #s-status_konsumen_badge {
        display: inline-block;
        padding: 0.35rem 1.35rem;
        border-radius: 20px;
        font-size: 0.82rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        min-width: 110px;
        text-align: center;
        white-space: nowrap;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    #modal_detail #s-status_konsumen_badge.badge-primary {
        background-color: #2056a4;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_badge.badge-success {
        background-color: #28c76f;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_badge.badge-warning {
        background-color: #ff9f43;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_badge.badge-danger {
        background-color: #ea5455;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_badge.badge-info {
        background-color: #00cfe8;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_badge.badge-secondary {
        background-color: #82868b;
        color: #fff;
    }

    #modal_detail #s-status_konsumen_tgl {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 0.25rem;
        font-weight: 500;
    }

    #modal_detail .detail-summary-section-card {
        border-radius: 8px;
        background: #fff;
    }

    #modal_detail #s-pa_sisa_bar,
    #modal_detail .progress-bar.bg-transparent {
        background: transparent !important;
        background-color: transparent !important;
        background-image: none !important;
        box-shadow: none !important;
    }

    #modal_detail .detail-dot.bg-secondary {
        background: var(--sigapp-secondary, #64748b) !important;
        background-color: var(--sigapp-secondary, #64748b) !important;
        background-image: none !important;
    }

    #modal_detail .detail-card-icon-pill {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
    }

    #modal_detail .detail-see-more {
        transition: color 0.15s ease;
    }

    #modal_detail .detail-see-more:hover {
        color: #1a4482 !important;
        text-decoration: underline;
    }

    #modal_detail .amenity-item {
        flex: 1;
        padding: 0 0.25rem;
    }

    #modal_detail .amenity-item i.fa-check {
        font-family: 'Font Awesome 5 Free' !important;
        font-weight: 900 !important;
        font-style: normal !important;
        font-size: 0.95rem;
        color: #28c76f !important;
        display: inline-block;
    }

    /* Horizontal Stepper Timeline with Connecting Line */
    #modal_detail .kavling-timeline-wrapper {
        overflow-x: auto;
        padding: 0.5rem 0.25rem;
    }

    #modal_detail .kavling-timeline {
        display: flex;
        position: relative;
        justify-content: space-between;
        align-items: flex-start;
        min-width: 600px;
        padding: 0.5rem 0;
    }

    #modal_detail .kavling-timeline-item {
        flex: 1;
        position: relative;
        text-align: center;
        padding: 0 0.5rem;
    }

    /* Connecting horizontal line */
    #modal_detail .kavling-timeline-item::after {
        content: '';
        position: absolute;
        top: 17px;
        left: 50%;
        width: 100%;
        height: 3px;
        background-color: #e2e8f0;
        z-index: 1;
    }

    #modal_detail .kavling-timeline-item:last-child::after {
        display: none;
    }

    #modal_detail .kavling-timeline-item.is-completed::after {
        background-color: #2056a4;
    }

    #modal_detail .kavling-timeline-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        margin: 0 auto 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 2;
        background: #fff;
        border: 2px solid #cbd5e1;
        color: #94a3b8;
        font-size: 0.85rem;
        transition: all 0.2s ease;
    }

    #modal_detail .kavling-timeline-item.is-completed .kavling-timeline-circle {
        background: #2056a4;
        border-color: #2056a4;
        color: #fff;
    }

    #modal_detail .kavling-timeline-item.is-active .kavling-timeline-circle {
        background: #fff;
        border-color: #2056a4;
        color: #2056a4;
        box-shadow: 0 0 0 4px rgba(32, 86, 164, 0.2);
    }

    #modal_detail .kavling-timeline-item.is-batal .kavling-timeline-circle {
        background: #ea5455;
        border-color: #ea5455;
        color: #fff;
    }

    #modal_detail .kavling-timeline-title {
        font-weight: 700;
        font-size: 0.84rem;
        color: #1e293b;
        margin-bottom: 0.15rem;
    }

    #modal_detail .kavling-timeline-date {
        font-size: 0.76rem;
        color: #64748b;
        margin-bottom: 0.15rem;
        font-weight: 500;
    }

    #modal_detail .kavling-timeline-desc {
        font-size: 0.72rem;
        color: #94a3b8;
    }

    /* Dark Mode Support */
    .dark-layout #modal_detail .detail-warning-banner {
        background-color: rgba(245, 158, 11, 0.12);
        border-color: rgba(245, 158, 11, 0.35);
    }

    .dark-layout #modal_detail .detail-warning-title {
        color: #fbbf24;
    }

    .dark-layout #modal_detail .detail-warning-card {
        background: #1e293b;
        border-color: rgba(245, 158, 11, 0.25);
    }

    .dark-layout #modal_detail .detail-warning-item-title {
        color: #f1f5f9;
    }

    .dark-layout #modal_detail .detail-warning-item-sub {
        color: #94a3b8;
    }

    .dark-layout #modal_detail .detail-summary-status-bar,
    .dark-layout #modal_detail .detail-summary-section-card {
        background: #242b3d;
        border-color: rgba(255, 255, 255, 0.08);
    }

    .dark-layout #modal_detail #s-pa_sisa_bar,
    .dark-layout #modal_detail .progress-bar.bg-transparent {
        background: transparent !important;
        background-color: transparent !important;
        background-image: none !important;
        box-shadow: none !important;
    }

    .dark-layout #modal_detail .detail-dot.bg-secondary {
        background: #94a3b8 !important;
        background-color: #94a3b8 !important;
        background-image: none !important;
    }

    .dark-layout #modal_detail #s-pa_sisa_pct.text-secondary {
        color: #94a3b8 !important;
    }

    .dark-layout #modal_detail .detail-summary-bar-icon {
        background: rgba(32, 86, 164, 0.2);
        color: #60a5fa;
    }

    .dark-layout #modal_detail .kavling-timeline-item::after {
        background-color: #334155;
    }

    .dark-layout #modal_detail .kavling-timeline-item.is-completed::after {
        background-color: #3b82f6;
    }

    .dark-layout #modal_detail .kavling-timeline-circle {
        background: #1e293b;
        border-color: #475569;
        color: #64748b;
    }

    .dark-layout #modal_detail .kavling-timeline-item.is-completed .kavling-timeline-circle {
        background: #3b82f6;
        border-color: #3b82f6;
        color: #fff;
    }

    .dark-layout #modal_detail .kavling-timeline-item.is-active .kavling-timeline-circle {
        background: #1e293b;
        border-color: #60a5fa;
        color: #60a5fa;
        box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.25);
    }

    .dark-layout #modal_detail .kavling-timeline-title {
        color: #f1f5f9;
    }

    .dark-layout #modal_detail .kavling-timeline-date {
        color: #94a3b8;
    }

    /* Detail modal reference layout: finance cards, grouped tabs, and status timeline. */
    #modal_detail .detail-finance-layout {
        display: grid;
        gap: .75rem;
        grid-template-columns: minmax(0, 1.1fr) minmax(280px, .9fr);
    }

    #modal_detail .detail-finance-overview {
        display: grid;
        gap: .65rem;
        grid-template-columns: minmax(0, 1.35fr) repeat(2, minmax(0, 1fr));
        margin-bottom: .75rem;
    }

    #modal_detail .detail-finance-overview .detail-mini-card,
    #modal_detail .detail-finance-overview .detail-tagihan-card {
        height: 100%;
        margin: 0;
        padding: .8rem;
    }

    #modal_detail .detail-finance-overview .detail-tagihan-card {
        border-color: #e5e7eb;
        box-shadow: none;
    }

    #modal_detail .detail-finance-overview .detail-tagihan-grid {
        align-items: center;
        gap: .5rem;
        grid-template-columns: minmax(0, 1fr);
    }

    #modal_detail .detail-finance-overview .detail-tagihan-col-status {
        border: 0;
        padding: 0;
    }

    #modal_detail .detail-finance-overview .detail-tagihan-side {
        align-items: center;
        margin: 0 0 .4rem;
    }

    #modal_detail .detail-finance-overview .detail-tagihan-total {
        font-size: 1.15rem;
    }

    #modal_detail .detail-finance-overview .detail-tagihan-label,
    #modal_detail .detail-finance-overview .detail-tagihan-side-label {
        font-size: .68rem;
    }

    #modal_detail .detail-finance-transactions {
        display: grid;
        gap: .75rem;
        grid-template-columns: minmax(0, 1fr);
    }

    #modal_detail .detail-finance-table-card {
        margin-bottom: 0;
        min-width: 0;
        padding: .75rem;
    }

    #modal_detail .detail-finance-table-card .divider {
        margin-bottom: .35rem;
        margin-top: 0;
    }

    #modal_detail .detail-finance-table-card table {
        min-width: 360px;
    }

    #modal_detail .detail-finance-table-card th {
        color: #6b7280;
        font-size: .72rem;
        font-weight: 700;
        white-space: nowrap;
    }

    #modal_detail .detail-finance-table-card td {
        border-top-color: #e5e7eb;
        font-size: .78rem;
        vertical-align: middle;
    }

    #modal_detail .detail-finance-pricing {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        min-width: 0;
        padding: .75rem;
    }

    #modal_detail .detail-finance-pricing > .divider {
        margin-top: 0;
    }

    #modal_detail .detail-finance-pricing-content > .row > [class*="col-"] {
        flex: 0 0 100%;
        max-width: 100%;
    }

    #modal_detail .detail-finance-pricing-content .card {
        margin-bottom: .65rem;
    }

    #modal_detail .detail-subtabs {
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #dfe5ed;
        border-radius: 9px;
        flex-wrap: nowrap;
        gap: .2rem;
        max-width: 100%;
        overflow-x: auto;
        padding: .2rem;
        scrollbar-width: thin;
        white-space: nowrap;
    }

    #modal_detail .detail-subtabs .nav-item {
        flex: 0 0 auto;
    }

    #modal_detail .detail-subtabs .nav-link {
        border: 1px solid transparent;
        border-radius: 7px;
        color: #526783;
        font-size: .78rem;
        padding: .42rem .65rem;
        white-space: nowrap;
    }

    #modal_detail .detail-subtabs .nav-link.active {
        background: #fff;
        border-color: #dce4ef;
        color: #2057a3;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
    }

    #modal_detail .detail-subtabs-content {
        padding-top: .75rem;
    }

    #modal_detail #dt-stdetail .detail-status-timeline {
        display: flex;
        flex-direction: column;
        gap: .75rem;
        padding-left: 2rem;
        position: relative;
    }

    #modal_detail #dt-stdetail .detail-status-timeline::before {
        background: #dbe3ef;
        bottom: 1.25rem;
        content: "";
        left: .68rem;
        position: absolute;
        top: 1.25rem;
        width: 2px;
    }

    #modal_detail #dt-stdetail .detail-status-step-card {
        margin: 0;
        min-width: 0;
        padding: .9rem 1rem;
        position: relative;
    }

    #modal_detail #dt-stdetail .detail-status-marker {
        align-items: center;
        background: #eef2f7;
        border: 3px solid #fff;
        border-radius: 50%;
        color: #64748b;
        display: flex;
        font-size: .7rem;
        font-weight: 700;
        height: 1.45rem;
        justify-content: center;
        left: -2rem;
        position: absolute;
        top: 1rem;
        width: 1.45rem;
        z-index: 1;
    }

    #modal_detail #dt-stdetail .detail-status-step-card.is-completed .detail-status-marker {
        background: #0f8665;
        color: #fff;
    }

    #modal_detail #dt-stdetail .detail-status-step-card.is-active .detail-status-marker {
        background: #a26100;
        color: #fff;
    }

    #modal_detail #dt-stdetail .detail-status-step-card.is-batal .detail-status-marker {
        background: #dc2626;
        color: #fff;
    }

    #modal_detail #dt-stdetail .detail-status-step-content {
        min-width: 0;
    }

    #modal_detail #dt-stdetail .detail-status-step-header {
        margin-bottom: .55rem;
    }

    #modal_detail #dt-stdetail .detail-status-step-body > :last-child,
    #modal_detail #dt-stdetail .detail-status-step-header > :last-child {
        margin-bottom: 0;
    }

    #modal_detail #dt-stdetail .detail-status-step-header .detail-section-divider {
        margin: 0 0 .55rem;
    }

    #modal_detail #dt-stdetail .detail-status-step-card .detail-info-row {
        align-items: flex-start;
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: .5rem;
        padding-bottom: .5rem;
    }

    #modal_detail #dt-stdetail .detail-status-step-card .detail-info-row:last-child {
        border-bottom: 0;
        margin-bottom: .5rem;
        padding-bottom: 0;
    }

    #modal_detail #dt-stdetail .detail-status-step-card .detail-highlight-box {
        margin-bottom: .55rem;
    }

    #modal_detail .detail-production-dashboard {
        display: grid;
        gap: .75rem;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    }

    #modal_detail .detail-production-dashboard .detail-progress-card,
    #modal_detail .detail-production-dashboard .detail-production-utilities {
        margin: 0;
        padding: 1rem;
    }

    #modal_detail .detail-production-dates,
    #modal_detail .detail-production-utility-row {
        align-items: center;
        color: #6b7280;
        display: flex;
        font-size: .76rem;
        justify-content: space-between;
        gap: .5rem;
    }

    #modal_detail .detail-production-dates {
        flex-wrap: wrap;
        margin-top: .65rem;
    }

    #modal_detail .detail-production-dates strong,
    #modal_detail .detail-production-utility-row strong {
        color: #111827;
        font-size: .82rem;
    }

    #modal_detail .detail-production-utility-row {
        border-top: 1px solid #e5e7eb;
        padding-top: .45rem;
    }

    #modal_detail .detail-production-utility-row + .detail-production-utility-row {
        margin-top: .45rem;
    }

    .dark-layout #modal_detail .detail-finance-pricing,
    .dark-layout #modal_detail .detail-finance-table-card,
    .dark-layout #modal_detail .detail-subtabs,
    .dark-layout #modal_detail .detail-production-dashboard .detail-progress-card,
    .dark-layout #modal_detail .detail-production-dashboard .detail-production-utilities {
        background: #283046;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-finance-overview .detail-tagihan-card,
    .dark-layout #modal_detail .detail-finance-overview .detail-mini-card {
        background: #283046;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-finance-table-card td,
    .dark-layout #modal_detail .detail-production-utility-row {
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail .detail-subtabs .nav-link.active {
        background: #343d55;
        border-color: rgba(255, 255, 255, .1);
        color: #9fc5ff;
    }

    .dark-layout #modal_detail .detail-production-dates strong,
    .dark-layout #modal_detail .detail-production-utility-row strong {
        color: #f1f5f9;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-timeline::before {
        background: #475569;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-marker {
        background: #374151;
        border-color: #283046;
        color: #cbd5e1;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-step-card.is-completed .detail-status-marker {
        background: #0f8665;
        color: #fff;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-step-card.is-active .detail-status-marker {
        background: #a26100;
        color: #fff;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-step-card.is-batal .detail-status-marker {
        background: #dc2626;
        color: #fff;
    }

    /* Tab Keuangan: icon + divider biru & tombol expand */
    #modal_detail .detail-mini-card-head {
        align-items: center;
        display: flex;
        gap: .5rem;
        margin-bottom: .35rem;
    }

    #modal_detail .detail-mini-card-head .detail-card-icon {
        height: 26px;
        width: 26px;
        font-size: .78rem;
        border-radius: 6px;
    }

    #modal_detail .detail-finance-section-head {
        align-items: center;
        display: flex;
        gap: .55rem;
        margin-bottom: .45rem;
    }

    #modal_detail .detail-finance-section-head .detail-card-icon {
        flex: 0 0 auto;
        height: 28px;
        width: 28px;
        font-size: .82rem;
        border-radius: 7px;
    }

    #modal_detail .detail-finance-section-head .divider {
        margin: 0;
    }

    #modal_detail .detail-finance-section-head .divider .divider-text {
        color: #2057a3;
        font-size: .88rem;
        font-weight: 700;
        padding-left: 0;
    }

    #modal_detail .detail-finance-section-head .divider.divider-left::after {
        border-top-color: #2057a3;
        opacity: .35;
    }

    #modal_detail .detail-finance-expand-btn {
        border-style: dashed;
        border-color: #cbd5e1;
        color: #2057a3;
        font-weight: 600;
        font-size: .78rem;
        padding: .45rem .75rem;
    }

    #modal_detail .detail-finance-expand-btn:hover {
        background: #eaf2ff;
        border-color: #2057a3;
        color: #163f78;
    }

    /* Tab Status & Akad: grid field di dalam stepper card */
    #modal_detail #dt-stdetail .detail-step-grid {
        display: grid;
        gap: .5rem .85rem;
    }

    #modal_detail #dt-stdetail .detail-step-grid-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #modal_detail #dt-stdetail .detail-step-grid-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    #modal_detail #dt-stdetail .detail-step-grid .detail-info-row {
        margin-bottom: 0;
        padding-bottom: .35rem;
    }

    #modal_detail #dt-stdetail .detail-status-pill-select {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        border-radius: 999px;
        color: #166534;
        font-size: .74rem;
        font-weight: 700;
        padding: .18rem .65rem;
        width: auto;
        min-height: 0;
        height: auto;
    }

    #modal_detail #dt-stdetail .detail-step-file-btn {
        border-radius: 7px;
        font-size: .78rem;
        font-weight: 600;
        padding: .35rem .85rem;
    }

    /* Tab Spesifikasi Teknis: horizontal key-value list */
    #modal_detail #dt-spesifikasi .detail-spec-kv-list {
        display: flex;
        flex-direction: column;
    }

    #modal_detail #dt-spesifikasi .detail-spec-kv-row {
        align-items: baseline;
        border-bottom: 1px solid #edf0f2;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
        padding: .48rem 0;
    }

    #modal_detail #dt-spesifikasi .detail-spec-kv-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    #modal_detail #dt-spesifikasi .detail-spec-kv-label {
        color: #6b7280;
        flex: 0 0 auto;
        font-size: .8rem;
        font-weight: 500;
    }

    #modal_detail #dt-spesifikasi .detail-spec-kv-value {
        color: #111827;
        font-size: .84rem;
        font-weight: 700;
        overflow-wrap: anywhere;
        text-align: right;
    }

    /* Tab Bangunan: checklist pekerjaan selesai */
    #modal_detail #dt-produksi .detail-prod-checklist {
        display: flex;
        flex-direction: column;
        gap: .4rem;
    }

    #modal_detail #dt-produksi .detail-prod-check-item {
        background: #f8fafc;
        border: 1px solid #edf0f2;
        border-radius: 7px;
        padding: .42rem .65rem;
    }

    #modal_detail #dt-produksi .detail-prod-check-item .custom-control-label {
        color: #1e293b;
        font-size: .82rem;
        font-weight: 500;
    }

    /* Tab Riwayat: pengelompokan tanggal */
    #modal_detail .detail-riwayat-heading {
        color: #111827;
        font-size: .95rem;
    }

    #modal_detail .detail-kavling-history-date-group + .detail-kavling-history-date-group {
        margin-top: .85rem;
    }

    #modal_detail .detail-kavling-history-date-header {
        color: #6b7280;
        font-size: .76rem;
        font-weight: 700;
        margin-bottom: .45rem;
    }

    #modal_detail .detail-kavling-history-item {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-left: 3px solid #2057a3;
        border-radius: 8px;
        box-shadow: none;
        margin-bottom: .45rem;
        padding: .65rem .9rem;
    }

    #modal_detail .detail-kavling-history-item.module-catatan {
        border-left-color: #6366f1;
    }

    #modal_detail .detail-kavling-history-time {
        color: #6b7280;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: .75rem;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Dark Mode tambahan untuk komponen 6 tab */
    .dark-layout #modal_detail .detail-finance-section-head .divider .divider-text {
        color: #9fc5ff;
    }

    .dark-layout #modal_detail .detail-finance-section-head .divider.divider-left::after {
        border-top-color: #9fc5ff;
    }

    .dark-layout #modal_detail .detail-finance-expand-btn {
        border-color: rgba(255, 255, 255, .18);
        color: #9fc5ff;
    }

    .dark-layout #modal_detail .detail-finance-expand-btn:hover {
        background: rgba(32, 87, 163, .22);
        border-color: #60a5fa;
    }

    .dark-layout #modal_detail #dt-stdetail .detail-status-pill-select {
        background: rgba(22, 163, 74, .2);
        border-color: rgba(74, 222, 128, .35);
        color: #86efac;
    }

    .dark-layout #modal_detail #dt-spesifikasi .detail-spec-kv-row {
        border-bottom-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail #dt-spesifikasi .detail-spec-kv-label,
    .dark-layout #modal_detail .detail-kavling-history-date-header,
    .dark-layout #modal_detail .detail-kavling-history-time {
        color: #94a3b8;
    }

    .dark-layout #modal_detail #dt-spesifikasi .detail-spec-kv-value,
    .dark-layout #modal_detail .detail-riwayat-heading {
        color: #f1f5f9;
    }

    .dark-layout #modal_detail #dt-produksi .detail-prod-check-item {
        background: #242b3d;
        border-color: rgba(255, 255, 255, .08);
    }

    .dark-layout #modal_detail #dt-produksi .detail-prod-check-item .custom-control-label {
        color: #e2e8f0;
    }

    .dark-layout #modal_detail .detail-kavling-history-item {
        background: #242b3d;
        border-color: rgba(255, 255, 255, .08);
    }

    /* Responsivitas Global #modal_detail (single source of truth) */
    @media (max-width: 1199.98px) {
        #modal_detail .detail-kavling-layout {
            flex-wrap: wrap;
        }

        #modal_detail .detail-kavling-sidebar,
        #modal_detail .detail-kavling-content {
            flex: 0 0 100%;
            max-width: 100%;
        }

        #modal_detail .detail-kavling-sidebar {
            position: static;
        }
    }

    @media (max-width: 991.98px) {
        #modal_detail .detail-finance-layout {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 767.98px) {
        #modal_detail .modal-dialog {
            max-width: calc(100vw - 12px);
            margin: .5rem auto;
        }

        #modal_detail .modal-body {
            max-height: calc(100vh - 5.5rem);
            padding: .75rem;
        }

        #modal_detail .nav-pills {
            flex-direction: row !important;
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: .25rem;
        }

        #modal_detail .nav-pills .nav-link {
            white-space: nowrap;
        }

        #modal_detail .detail-dashboard-grid,
        #modal_detail .detail-card-grid,
        #modal_detail .detail-production-dashboard,
        #modal_detail .detail-tagihan-grid,
        #modal_detail .detail-finance-overview,
        #modal_detail #dt-stdetail .detail-step-grid-2,
        #modal_detail #dt-stdetail .detail-step-grid-3 {
            grid-template-columns: minmax(0, 1fr);
        }

        #modal_detail .detail-tagihan-col-status {
            border-left: 0;
            border-top: 1px solid #edf0f2;
            padding-left: 0;
            padding-top: 1rem;
        }

        #modal_detail .card-body {
            padding: .85rem;
        }

        #modal_detail .detail-subtabs {
            -webkit-overflow-scrolling: touch;
        }
    }
