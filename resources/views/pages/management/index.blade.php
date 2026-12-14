{{-- index --}}
@extends('master.master')

@section('title', 'Production Monitoring')
<style>
    /* =========================================================
   PRODUCTION MONITORING
   CLEAN UI — REPLACE ALL OLD CSS
   ========================================================= */

    .mn-erp-page {
        --primary: #2563eb;
        --primary-hover: #1d4ed8;

        --success: #22a06b;
        --danger: #dc2626;

        --text: #334155;
        --muted: #64748b;

        --border: #e2e8f0;

        /* utama */
        --soft: #f3f4f6;
        --card: #fafafa;

        /* header */
        --header: #334155;

        color: var(--text);
        background: var(--soft);
    }

    .mn-erp-page *,
    .mn-erp-page *::before,
    .mn-erp-page *::after {
        box-sizing: border-box;
    }


    /* =========================================================
   FILTER
   ========================================================= */

    .mn-filter {
        background: #fafafa;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px;
        margin-bottom: 14px !important;
        box-shadow: 0 2px 10px rgba(16, 24, 40, .035);
    }

    .mn-toolbar {
        display: grid;
        grid-template-columns: minmax(280px, 1fr) auto auto auto;
        align-items: end;
        gap: 10px;
    }

    .mn-field-label {
        margin: 0 0 5px 2px;
        color: var(--muted);
        font-size: 10px;
        line-height: 1.2;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .mn-search {
        min-width: 0;
    }

    .mn-search-box {
        height: 42px;
        display: flex;
        align-items: center;
        padding: 0 11px;

        background: #fafafa;
        border: 1px solid #e2e8f0;

        border-radius: 8px;

        transition: .18s ease;
    }

    .mn-search-box:focus-within {
        border-color: #93c5fd;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .07);
    }

    .mn-search-box>i {
        margin-right: 8px;
        color: #98a2b3;
        font-size: 13px;
    }

    .mn-search-box input {
        width: 100%;
        min-width: 0;

        border: 0;
        outline: 0;
        background: transparent;

        color: var(--text);
        font-size: 12px;
    }

    .mn-search-box input::placeholder {
        color: #98a2b3;
    }

    .mn-search-clear {
        width: 27px;
        height: 27px;

        flex: 0 0 27px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border: 0;
        border-radius: 6px;

        background: #eef2f6;
        color: #667085;

        cursor: pointer;
    }

    .mn-search-help {
        margin: 4px 0 0 2px;
        color: #98a2b3;
        font-size: 12px;
    }

    .mn-search-help i {
        margin-right: 3px;
    }


    /* =========================================================
   BRAND FILTER
   ========================================================= */

    .mn-brand-filter,
    .mn-sort,
    .mn-actions {
        flex-shrink: 0;
    }

    .mn-brand-group {
        height: 42px;

        display: inline-flex;
        align-items: center;

        padding: 3px;

        border: 1px solid var(--border);
        border-radius: 8px;

        background: var(--soft);
    }

    .mn-brand-btn {
        height: 34px;
        min-width: 48px;

        padding: 0 11px;

        border: 0;
        border-radius: 6px;

        background: transparent;
        color: #667085;

        font-size: 10px;
        font-weight: 700;

        cursor: pointer;
        user-select: none;

        transition: .15s ease;
    }

    .mn-brand-btn:hover {
        color: #344054;
        background: #fff;
    }

    .mn-brand-btn.active {
        color: var(--primary);
        background: #fff;
        box-shadow: 0 1px 4px rgba(16, 24, 40, .08);
    }


    /* =========================================================
   SORT
   ========================================================= */

    .mn-sort-btn {
        height: 42px;
        min-width: 88px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 6px;
        padding: 0 10px;

        border: 1px solid var(--border);
        border-radius: 8px;

        background: #fff;
        color: #475467;

        font-size: 10px;
        font-weight: 700;

        cursor: pointer;
    }

    .mn-sort-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    .mn-sort-icon {
        width: 24px;
        height: 24px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 6px;

        background: #eff6ff;
        color: var(--primary);

        font-size: 9px;
    }

    .mn-sort-value {
        min-width: 30px;
        text-align: center;
    }


    /* =========================================================
   ACTION BUTTON
   ========================================================= */

    .mn-actions {
        display: flex;
        align-items: end;
        gap: 6px;
    }

    .btn-mn-filter {
        height: 42px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 6px;
        padding: 0 15px;

        border: 0;
        border-radius: 8px;

        background: var(--primary);
        color: #fff;

        font-size: 10px;
        font-weight: 700;

        cursor: pointer;
    }

    .btn-mn-filter:hover {
        background: var(--primary-hover);
    }

    .btn-mn-reset {
        width: 42px;
        height: 42px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border: 1px solid var(--border);
        border-radius: 8px;

        background: #fff;
        color: #667085;

        text-decoration: none;
    }

    .btn-mn-reset:hover {
        background: #f8fafc;
        color: #344054;
    }


    /* =========================================================
   AJAX
   ========================================================= */

    #monitoringResult {
        position: relative;
        min-height: 40px;
        transition: opacity .18s ease;
    }

    #monitoringResult.is-loading {
        opacity: .45;
        pointer-events: none;
    }

    .mn-ajax-loader {
        position: fixed;
        inset: 0;

        z-index: 9999;

        display: flex;
        align-items: center;
        justify-content: center;

        background: rgba(248, 250, 252, .45);
        backdrop-filter: blur(2px);

        pointer-events: none;
    }

    .mn-ajax-loader-card {
        display: inline-flex;
        align-items: center;

        gap: 9px;
        padding: 10px 14px;

        border: 1px solid var(--border);
        border-radius: 9px;

        background: #fff;
        color: #475467;

        box-shadow: 0 10px 35px rgba(16, 24, 40, .1);

        font-size: 11px;
        font-weight: 600;
    }

    .mn-ajax-loader-card .spinner-border {
        width: 17px;
        height: 17px;
        border-width: 2px;
    }

    .mn-filter-error {
        margin-bottom: 14px;
        padding: 11px 13px;

        border: 1px solid #fecaca;
        border-radius: 8px;

        background: #fff7f7;
        color: #b91c1c;

        font-size: 11px;
    }


    /* =========================================================
   PO CARD
   ========================================================= */

    .mn-card {
        overflow: hidden;

        margin-bottom: 14px !important;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #fff;

        box-shadow: 0 2px 10px rgba(16, 24, 40, .035);
    }

    .mn-header {
        min-height: 48px;

        display: flex;
        align-items: center;

        padding: 8px 13px;

        background: #fff !important;
        color: var(--text) !important;

        border-bottom: 1px solid #e8edf2;
    }

    .mn-header h5,
    .mn-header h6 {
        margin: 0;

        font-size: 13px;
        line-height: 1.35;
        font-weight: 750;
    }

    .mn-header h6 span {
        color: var(--muted);
        font-weight: 500;
    }

    .btn-toggle-po {
        width: 29px;
        height: 29px;

        padding: 0;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border: 1px solid #dbe2ea;
        border-radius: 6px;

        background: #fff;
        color: #667085;

        font-size: 9px;
    }

    .btn-toggle-po:hover {
        background: #f8fafc;
        color: var(--primary);
    }


    /* =========================================================
   TABLE WRAPPER
   ========================================================= */

    .table-responsive {
        width: 100%;

        overflow-x: auto;
        overflow-y: hidden;

        -webkit-overflow-scrolling: touch;

        scrollbar-width: thin;
    }


    /* =========================================================
   MAIN MONITORING TABLE
   ========================================================= */

    .mn-table {
        width: 100% !important;

        /*
     * Jangan terlalu kecil.
     * Ini membuat kolom Item punya ruang yang cukup.
     */
        min-width: 1380px;

        margin-bottom: 0;

        table-layout: fixed;

        border-collapse: separate;
        border-spacing: 0;

        font-size: 12px;
    }

    .mn-table th,
    .mn-table td {
        white-space: nowrap;
    }


    /* =========================================================
   HEADER TABLE
   ========================================================= */
    .mn-table thead tr:first-child {
        background: #334155;
        color: #f8fafc;
    }

    .mn-table thead tr:nth-child(2) {
        background: #e8edf2;
        color: #475569;
    }

    .mn-table thead th {
        position: sticky;
        top: 0;

        z-index: 5;

        padding: 8px 6px;

        border-color: #dfe5ec;

        font-size: 10px;
        font-weight: 750;
        line-height: 1.2;

        vertical-align: middle;
        text-align: center;
    }


    /* =========================================================
   BODY TABLE
   ========================================================= */

    .mn-table tbody td {
        padding: 8px 6px;
        border-color: #e8edf2;
        color: #334155;
        background: #fafafa;
        font-size: 12px;
        line-height: 1.3;
        vertical-align: middle;
    }

    .mn-table tbody tr:hover {
        background: #f1f5f9;
    }

    .mn-table tbody tr:hover td {
        background: #f1f5f9;
    }

    /* =========================================================
   COLUMN: IMAGE
   ========================================================= */

    .mn-table th:first-child,
    .mn-table td:first-child {
        width: 82px;
        min-width: 82px;
        max-width: 82px;

        text-align: center;
    }


    /* =========================================================
   COLUMN: QTY
   ========================================================= */

    .mn-table th:nth-child(2),
    .mn-table td:nth-child(2) {
        width: 72px;
        min-width: 72px;
        max-width: 72px;

        text-align: center;
    }


    /* =========================================================
   COLUMN: ITEM / NAME
   ========================================================= */

    /*
 * Ini bagian terpenting untuk masalah screenshot.
 *
 * Item dibuat cukup lebar sehingga:
 *
 * Rattan Thermos/
 * Water Jug
 *
 * bukan:
 *
 * Ratta
 * n
 * Ther
 * mos
 * /
 * Wate
 * r
 * Jug
 */

    .mn-table th:nth-child(3),
    .mn-table td:nth-child(3) {
        width: 190px;
        min-width: 190px;
        max-width: 190px;
    }

    .item-col {
        width: 190px !important;
        min-width: 190px !important;
        max-width: 190px !important;

        text-align: left !important;

        white-space: normal !important;
        word-break: normal !important;
        overflow-wrap: break-word !important;

        vertical-align: middle;
    }

    .item-link,
    .item-name {
        display: block !important;

        width: 100% !important;
        max-width: 100% !important;

        margin: 0;

        overflow: hidden !important;

        text-overflow: ellipsis !important;

        white-space: normal !important;

        /*
     * Jangan pernah gunakan break-all / anywhere.
     */
        word-break: normal !important;
        overflow-wrap: break-word !important;

        line-height: 1.35;
    }

    .item-link {
        color: var(--primary);

        font-size: 12px;
        font-weight: 700;

        text-decoration: none;
    }

    .item-link:hover {
        color: var(--primary-hover);
        text-decoration: underline;
    }

    .item-name {
        color: #344054;

        font-size: 12px;
        font-weight: 600;

        display: -webkit-box !important;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 3;

        overflow: hidden !important;
    }


    /* =========================================================
   IMAGE
   ========================================================= */

    .product-image {
        width: 64px;
        height: 64px;

        padding: 3px;

        object-fit: cover;

        border-radius: 8px;
        border: 1px solid #e4e7ec;

        background: #fff;
    }


    /* =========================================================
   QTY BADGE
   ========================================================= */

    .qty-col {
        width: 72px;
        min-width: 72px;
        max-width: 72px;

        text-align: center;
    }

    .qty-badge {
        min-width: 42px;

        display: inline-block;

        padding: 4px 7px;

        border-radius: 6px;

        background: #eff6ff;
        color: #344054;

        font-size: 11px;
        font-weight: 650;

        text-align: center;
    }


    /* =========================================================
   STATUS COLUMNS
   ========================================================= */

    .status-col {
        width: 72px;
        min-width: 72px;
        max-width: 72px;

        padding-left: 4px !important;
        padding-right: 4px !important;

        text-align: center;
    }

    .pass-box,
    .reject-box {
        font-size: 12px;
        font-weight: 700;
    }

    .pass-box {
        color: #22a06b;
    }

    .reject-box {
        color: var(--danger);
    }


    /* =========================================================
   SPK DETAIL
   Hanya label kecil di bawah nilai monitoring.
   ========================================================= */

    .spk-under-value {
        margin-top: 2px;

        line-height: 1;

        text-align: center;
    }

    .spk-under-value-line {
        display: flex;

        justify-content: center;
        align-items: center;

        white-space: nowrap;

        font-size: 7px;

        color: #98a2b3;
    }

    .spk-hover-target {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        min-height: 18px;
        padding: 1px 5px;
        border-radius: 4px;
        cursor: pointer;
    }

    .spk-hover-target:hover {
        background: #f2f4f7;
    }

    /* =========================================================
   LARGE SPK LIST TOOLTIP
   ========================================================= */
    .spk-list-tooltip {
        display: none !important;
    }

    /* =========================================================
   GLOBAL SPK TOOLTIP
   ========================================================= */
    .spk-global-tooltip {
        position: fixed !important;
        left: -9999px;
        top: -9999px;
        z-index: 2147483647 !important;
        width: min(680px, calc(100vw - 24px));
        max-height: min(430px, calc(100vh - 24px));
        overflow: hidden;
        padding: 12px;
        border: 1px solid #e4e7ec;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 16px 40px rgba(16, 24, 40, .20);
        color: #344054;
        text-align: left;
        opacity: 0;
        visibility: hidden;
        pointer-events: auto;
        transform: none !important;
        transition: opacity .12s ease, visibility .12s ease;
    }

    .spk-global-tooltip.visible {
        opacity: 1;
        visibility: visible;
    }

    .spk-global-tooltip .spk-list-tooltip-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 9px;
    }

    .spk-global-tooltip .spk-list-tooltip-title strong {
        font-size: 11px;
        font-weight: 800;
        color: #101828;
    }

    .spk-global-tooltip .spk-list-tooltip-count {
        padding: 3px 7px;
        border-radius: 999px;
        background: #f2f4f7;
        color: #667085;
        font-size: 8px;
        font-weight: 700;
        white-space: nowrap;
    }

    .spk-global-tooltip .spk-list-tooltip-scroll {
        display: block;
        max-height: 360px;
        overflow: auto;
        border: 1px solid #eaecf0;
        border-radius: 7px;
    }

    .spk-global-tooltip .spk-list-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 9px;
        background: #fff;
    }

    .spk-global-tooltip .spk-list-table th {
        position: sticky;
        top: 0;
        z-index: 2;
        padding: 7px 8px;
        border-bottom: 1px solid #d0d5dd;
        background: #fff9a8;
        color: #344054;
        font-size: 8px;
        font-weight: 800;
        text-align: left;
        white-space: nowrap;
    }

    .spk-global-tooltip .spk-list-table td {
        padding: 7px 8px;
        border-bottom: 1px solid #f0f2f5;
        color: #475467;
        vertical-align: middle;
        white-space: nowrap;
    }

    .spk-global-tooltip .spk-list-table tbody tr:hover td {
        background: #f9fafb;
    }

    .spk-global-tooltip .spk-list-table .col-no {
        width: 28px;
        text-align: center;
    }

    .spk-global-tooltip .spk-list-table .col-spk {
        min-width: 190px;
    }

    .spk-global-tooltip .spk-list-table .col-sub {
        min-width: 120px;
    }

    .spk-global-tooltip .spk-list-table .col-category {
        min-width: 140px;
    }

    .spk-global-tooltip .spk-list-table .col-description {
        min-width: 190px;
        max-width: 280px;
        white-space: normal;
        word-break: break-word;
        line-height: 1.35;
    }


    .spk-global-tooltip.metric-in .spk-list-tooltip-title strong {
        color: #067647;
    }

    .spk-global-tooltip.metric-pass .spk-list-tooltip-title strong {
        color: #175cd3;
    }

    .spk-global-tooltip.metric-in .spk-list-table .col-total {
        width: 70px;
        text-align: right;
        font-weight: 800;
        color: #101828;
    }

    .spk-global-tooltip.metric-pass .spk-list-table .col-total {
        width: 70px;
        text-align: right;
        font-weight: 800;
        color: #175cd3;
    }

    .spk-global-tooltip .spk-list-table .spk-link {
        color: #175cd3;
        font-weight: 700;
        text-decoration: none;
    }

    .spk-global-tooltip .spk-list-table .spk-link:hover {
        text-decoration: underline;
    }

    .spk-global-tooltip .exception-badge {
        display: inline-block;
        margin-left: 4px;
        padding: 2px 4px;
        border-radius: 3px;
        background: #fff3cd;
        color: #946200;
        font-size: 7px;
        font-weight: 800;
    }

    .spk-list-tooltip-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 9px;
    }

    .spk-list-tooltip-title strong {
        font-size: 11px;
        font-weight: 800;
        color: #101828;
    }

    .spk-list-tooltip-count {
        padding: 3px 7px;
        border-radius: 999px;
        background: #f2f4f7;
        color: #667085;
        font-size: 8px;
        font-weight: 700;
        white-space: nowrap;
    }

    .spk-list-tooltip-scroll {
        max-height: 360px;
        overflow: auto;
        border: 1px solid #eaecf0;
        border-radius: 7px;
    }

    .spk-list-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 9px;
        background: #fff;
    }

    .spk-list-table th {
        position: sticky;
        top: 0;
        z-index: 2;
        padding: 7px 8px;
        border-bottom: 1px solid #d0d5dd;
        background: #fff9a8;
        color: #344054;
        font-size: 8px;
        font-weight: 800;
        text-align: left;
        white-space: nowrap;
    }

    .spk-list-table td {
        padding: 7px 8px;
        border-bottom: 1px solid #f0f2f5;
        color: #475467;
        vertical-align: middle;
        white-space: nowrap;
    }

    .spk-list-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .spk-list-table tbody tr:hover td {
        background: #f9fafb;
    }

    .spk-list-table .col-no {
        width: 28px;
        text-align: center;
    }

    .spk-list-table .col-spk {
        min-width: 190px;
    }

    .spk-list-table .col-sub {
        min-width: 120px;
    }

    .spk-list-table .col-category {
        min-width: 100px;
    }

    .spk-list-table .col-total {
        width: 70px;
        text-align: right;
        font-weight: 800;
        color: #101828;
    }

    .spk-list-table .col-pass {
        width: 65px;
        text-align: right;
        font-weight: 800;
        color: #039855;
    }

    .spk-list-table .col-reject {
        width: 65px;
        text-align: right;
        font-weight: 800;
        color: #d92d20;
    }

    .spk-list-table .spk-link {
        color: #175cd3;
        font-weight: 700;
        text-decoration: none;
    }

    .spk-list-table .spk-link:hover {
        text-decoration: underline;
    }

    .spk-list-table .exception-badge {
        display: inline-block;
        margin-left: 4px;
        padding: 2px 4px;
        border-radius: 3px;
        background: #fff3cd;
        color: #946200;
        font-size: 7px;
        font-weight: 800;
    }

    .spk-list-tooltip-empty {
        padding: 14px;
        color: #98a2b3;
        font-size: 9px;
        text-align: center;
    }

    /* =========================================================
   EMPTY STATE
   ========================================================= */

    .mn-empty {
        padding: 40px 20px;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #fff;

        text-align: center;
    }

    .mn-empty h5 {
        margin: 0 0 5px;

        font-size: 14px;
        font-weight: 750;
    }

    .mn-empty .text-muted {
        font-size: 10px;

        color: #98a2b3 !important;
    }


    /* =========================================================
   MODAL
   ========================================================= */

    .modal .modal-content {
        overflow: hidden;

        border: 1px solid var(--border);
        border-radius: 10px;

        box-shadow: 0 18px 60px rgba(15, 23, 42, .16);
    }

    .modal .modal-header {
        min-height: 48px;

        padding: 9px 13px;

        background: #fff !important;
        color: var(--text) !important;

        border-bottom: 1px solid #edf0f4;
    }

    .modal .modal-title {
        margin: 0;

        font-size: 13px;
        font-weight: 750;
    }

    .modal .modal-body {
        padding: 13px;

        background: #fff;
    }

    .modal .modal-footer {
        padding: 9px 13px;

        border-top: 1px solid #edf0f4;

        background: #fff;
    }

    .modal .card {
        overflow: hidden;

        border: 1px solid var(--border) !important;
        border-radius: 8px !important;

        box-shadow: 0 1px 5px rgba(16, 24, 40, .035) !important;
    }

    .modal .card-body {
        padding: 11px !important;
    }

    .modal .table {
        margin-bottom: 0;

        font-size: 11px;
    }

    .modal .table th,
    .modal .table td {
        padding: 6px;

        border-color: #edf0f4;

        vertical-align: middle;
    }

    .modal .form-control,
    .modal .form-select {
        min-height: 35px;
        height: 35px;

        padding: 6px 8px;

        border: 1px solid #dfe3e8;
        border-radius: 6px;

        color: #344054;

        font-size: 11px;
    }

    .modal .btn {
        min-height: 33px;
        height: 33px;

        padding: 0 11px;

        border-radius: 6px;

        font-size: 10px;
        font-weight: 650;
    }


    /* =========================================================
   FOCUS
   ========================================================= */

    .mn-brand-btn:focus-visible,
    .mn-sort-btn:focus-visible,
    .btn-mn-filter:focus-visible,
    .btn-mn-reset:focus-visible,
    .mn-search-clear:focus-visible {
        outline: 2px solid #93c5fd;
        outline-offset: 2px;
    }


    /* =========================================================
   LOADING
   ========================================================= */

    @keyframes mnSpin {
        to {
            transform: rotate(360deg);
        }
    }

    .mn-sort-btn.is-loading,
    .mn-brand-btn.is-loading {
        pointer-events: none;
        opacity: .65;
    }

    .mn-sort-btn.is-loading .mn-sort-icon {
        animation: mnSpin .55s linear infinite;
    }


    /* =========================================================
   RESPONSIVE
   ========================================================= */

    @media (max-width: 1200px) {

        .mn-toolbar {
            grid-template-columns:
                minmax(250px, 1fr) auto auto;
        }

        .mn-search {
            grid-column: 1 / -1;
        }

        .mn-table {
            min-width: 1380px;
        }
    }


    @media (max-width: 900px) {

        .mn-toolbar {
            grid-template-columns: 1fr 1fr;
        }

        .mn-search {
            grid-column: 1 / -1;
        }

        .mn-actions {
            grid-column: 1 / -1;
        }

        .mn-brand-group,
        .mn-sort-btn {
            width: 100%;
        }

        .mn-brand-btn {
            flex: 1;
            min-width: 0;
        }

        .mn-actions {
            width: 100%;
        }

        .btn-mn-filter {
            flex: 1;
        }

        .mn-table {
            min-width: 1350px;
        }

        .mn-table th:nth-child(3),
        .mn-table td:nth-child(3),
        .item-col {
            width: 180px !important;
            min-width: 180px !important;
            max-width: 180px !important;
        }
    }


    @media (max-width: 768px) {

        .mn-erp-page {
            padding: 6px 6px 20px;

            font-size: 12px;
        }

        .mn-toolbar {
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .mn-search,
        .mn-actions {
            grid-column: 1 / -1;
        }

        .mn-brand-group,
        .mn-sort-btn {
            width: 100%;
        }

        .mn-actions {
            width: 100%;
        }

        .btn-mn-filter {
            flex: 1;
        }

        .mn-table {
            min-width: 1300px;
        }

        .mn-table th:nth-child(3),
        .mn-table td:nth-child(3),
        .item-col {
            width: 170px !important;
            min-width: 170px !important;
            max-width: 170px !important;
        }

        .product-image {
            width: 58px;
            height: 58px;
        }
    }


    @media (max-width: 576px) {

        .mn-filter {
            padding: 11px;
        }

        .mn-field-label {
            font-size: 9px;
        }

        .mn-brand-btn,
        .mn-sort-btn,
        .btn-mn-filter {
            font-size: 9px;
        }

        .mn-table thead th {
            font-size: 9px;
        }

        .mn-table tbody td {
            font-size: 11px;
        }

        .mn-table th:nth-child(3),
        .mn-table td:nth-child(3),
        .item-col {
            width: 160px !important;
            min-width: 160px !important;
            max-width: 160px !important;
        }

        .item-link,
        .item-name {
            font-size: 11px;
        }

        .product-image {
            width: 54px;
            height: 54px;
        }
    }

    .mn-erp-page .mn-table>tbody>tr>td.mn-finish-col {
        white-space: normal;
        overflow-wrap: break-word;
        font-size: 12px;
        font-weight: 600;
    }

    .mn-erp-page .mn-table>thead>tr:first-child>th.mn-finish-col {
        width: 150px;
    }

    .mn-erp-page .mn-table>tbody>tr>td.status-col {
        font-size: 14px !important;
        font-weight: 600;
    }

    .mn-erp-page .mn-table>tbody>tr>td.status-col>.spk-hover-target {
        font-size: inherit;
        font-weight: 600;
    }

    .mn-ajax-loader {
        background: #111827;
        backdrop-filter: none;
        z-index: 99999;
    }

    .mn-tetris-ui {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 14px;
        color: #fff;
        font: 600 13px Arial, sans-serif;
    }

    .mn-tetris-ui canvas {
        width: 144px;
        height: 180px;
        border: 1px solid #334155;
        border-radius: 5px;
    }

    .mn-tetris-track {
        width: 144px;
        height: 3px;
        background: #253244;
        overflow: hidden;
        border-radius: 4px;
    }

    .mn-tetris-track i {
        display: block;
        width: 40%;
        height: 100%;
        background: #38bdf8;
        animation: mn-tetris-slide 1.2s linear infinite;
    }

    @keyframes mn-tetris-slide {
        from {
            transform: translateX(-100%)
        }

        to {
            transform: translateX(250%)
        }
    }

    #mnLazyLoader {
        background: #111827;
        border-radius: 8px;
        padding: 16px;
    }

    #mnLazyLoader canvas {
        width: 72px;
        height: 90px;
    }

    @media (prefers-reduced-motion:reduce) {
        .mn-tetris-track i {
            animation: none;
        }
    }
</style>
@section('content')
@section('btn')
    <div>
        <h4 class="mb-0 fw-bold">
            <i class="fas fa-boxes text-primary me-5"></i>
            Production Monitoring
        </h4>
        <small class="text-muted">

        </small>
    </div>
@endsection
<div class="container-fluid mt-4 mn-erp-page">




    <div class="container-fluid py-3">

        <div class="mn-filter mb-4">

            @php
                /*
                    |--------------------------------------------------------------------------
                    | FILTER STATE
                    |--------------------------------------------------------------------------
                    | Semua kontrol membaca state yang sama.
                    | Jadi ketika NW dipilih lalu ASC/DESC diklik,
                    | brand NW tetap ikut terkirim.
                    */

                $currentSort = strtolower(request('sort', 'desc'));
                $currentSort = in_array($currentSort, ['asc', 'desc']) ? $currentSort : 'desc';

                $currentBrand = strtolower(request('brand', 'all'));
                $currentBrand = in_array($currentBrand, ['all', 'nw', 'nws', 'nwr', 'nwd']) ? $currentBrand : 'all';

                $nextSort = $currentSort === 'asc' ? 'desc' : 'asc';
            @endphp

            <form method="GET" action="{{ route('produksi.mn') }}" id="monitoringFilterForm">

                {{-- STATE --}}
                <input type="hidden" name="brand" id="monitoringBrand" value="{{ $currentBrand }}">

                <input type="hidden" name="sort" id="monitoringSort" value="{{ $currentSort }}">

                <div class="mn-toolbar">

                    {{-- SEARCH --}}
                    <div class="mn-search">

                        {{-- <div class="mn-field-label">
                                <span>Pencarian</span>
                            </div> --}}

                        <div class="mn-search-box">

                            <i class="fa fa-search"></i>

                            <input type="text" id="searchMonitoring" name="search_po"
                                value="{{ request('search_po') }}" placeholder="Cari No PO atau Buyer..."
                                autocomplete="off">

                            @if (request('search_po'))
                                <button type="button" class="mn-search-clear" id="clearMonitoringSearch"
                                    title="Hapus pencarian">
                                    <i class="fas fa-times"></i>
                                </button>
                            @endif

                        </div>

                        <div class="mn-search-help">
                            <i class="fas fa-circle-info"></i>
                            Cari, No PO atau nama buyer, hover mouse on qty for see details
                        </div>

                    </div>


                    {{-- COMPANY --}}
                    <div class="mn-brand-filter">

                        <div class="mn-field-label">
                            <span>Company</span>
                        </div>

                        <div class="mn-brand-group" role="group" aria-label="Filter company">

                            <button type="button" class="mn-brand-btn {{ $currentBrand === 'all' ? 'active' : '' }}"
                                data-brand="all" aria-pressed="{{ $currentBrand === 'all' ? 'true' : 'false' }}">
                                All
                            </button>

                            <button type="button" class="mn-brand-btn {{ $currentBrand === 'nw' ? 'active' : '' }}"
                                data-brand="nw" aria-pressed="{{ $currentBrand === 'nw' ? 'true' : 'false' }}">
                                NW
                            </button>

                            <button type="button" class="mn-brand-btn {{ $currentBrand === 'nws' ? 'active' : '' }}"
                                data-brand="nws" aria-pressed="{{ $currentBrand === 'nws' ? 'true' : 'false' }}">
                                NWS
                            </button>

                            <button type="button" class="mn-brand-btn {{ $currentBrand === 'nwr' ? 'active' : '' }}"
                                data-brand="nwr" aria-pressed="{{ $currentBrand === 'nwr' ? 'true' : 'false' }}">
                                NWR
                            </button>

                            <button type="button" class="mn-brand-btn {{ $currentBrand === 'nwd' ? 'active' : '' }}"
                                data-brand="nwd" aria-pressed="{{ $currentBrand === 'nwd' ? 'true' : 'false' }}">
                                NWD
                            </button>

                        </div>

                    </div>


                    {{-- SORT --}}
                    <div class="mn-sort">

                        <div class="mn-field-label">
                            <span>Release</span>
                        </div>

                        <button type="button" id="monitoringSortButton" class="mn-sort-btn"
                            title="{{ $currentSort === 'asc' ? 'Klik untuk menampilkan release terbaru' : 'Klik untuk menampilkan release terlama' }}"
                            aria-label="Ubah urutan release">

                            <span class="mn-sort-icon">
                                <i class="fas {{ $currentSort === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down' }}"></i>
                            </span>

                            <span class="mn-sort-value">
                                {{ $currentSort === 'asc' ? 'ASC' : 'DESC' }}
                            </span>

                        </button>

                    </div>


                    {{-- ACTION --}}
                    <div class="mn-actions">

                        <button type="submit" class="btn-mn-filter" id="monitoringFilterButton">
                            <i class="fas fa-filter"></i>
                            <span>Filter</span>
                        </button>

                        <a href="{{ route('produksi.mn') }}" class="btn-mn-reset" title="Reset Filter">
                            <i class="fa fa-rotate-left"></i>
                        </a>

                    </div>

                </div>

            </form>
        </div>

        {{-- DATA --}}
        <div id="monitoringResult">

            @php
                $monitoringLazyPoJson = $poList
                    ->map(function ($po) {
                        return [
                            'id' => $po->id,
                            'order_no' => $po->order_no,
                            'buyer' => $po->company_name,
                        ];
                    })
                    ->values()
                    ->toJson(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            @endphp

            <script type="application/json" id="monitoringLazyData">
    {!! $monitoringLazyPoJson !!}
</script>

            @if (!empty($datas))
                @foreach ($datas as $poIndex => $po)
                    @include('pages.management.partials.monitoring-po', [
                        'po' => $po,
                        'poIndex' => $poIndex,
                    ])
                @endforeach
            @else
                <div class="mn-empty">
                    <h5 class="mb-2">Data Tidak Ditemukan</h5>
                    <div class="text-muted">Coba cari PO atau batch lain</div>
                </div>
            @endif

            <div id="monitoringLazySentinel" style="height:1px;"></div>

        </div>


        <div class="modal fade" id="pricePasswordModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">
                            Verifikasi Password
                        </h5>
                    </div>

                    <div class="modal-body">

                        <input type="password" id="pricePassword" class="form-control" placeholder="Masukkan Password">

                        <div id="priceError" class="text-danger mt-2" style="display:none;">

                            Password salah

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button class="btn btn-secondary" data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button class="btn btn-primary" id="btnCheckPricePassword">

                            Lihat Harga

                        </button>

                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        /*
                                                    |--------------------------------------------------------------------------
                                                    | MONITORING AJAX FILTER
                                                    |--------------------------------------------------------------------------
                                                    | NW/NWS/NWR/NWD, ASC/DESC dan search berjalan tanpa reload halaman.
                                                    */

        (function() {

            const form = document.getElementById('monitoringFilterForm');
            const brandInput = document.getElementById('monitoringBrand');
            const sortInput = document.getElementById('monitoringSort');
            const sortButton = document.getElementById('monitoringSortButton');
            const searchInput = document.getElementById('searchMonitoring');
            const clearSearch = document.getElementById('clearMonitoringSearch');
            const result = document.getElementById('monitoringResult');

            let lazyPoList = [];
            let loadedPoIndex = 1; // PO pertama sudah dirender server
            let lazyLoading = false;
            let lazyRequestController = null;
            let lazyObserver = null;

            if (!form || !brandInput || !sortInput || !result) {
                return;
            }

            let searchTimer = null;
            let requestController = null;

            function buildUrl() {

                const params = new URLSearchParams();

                const search = searchInput ?
                    searchInput.value.trim() :
                    '';

                const brand = brandInput.value || 'all';
                const sort = sortInput.value || 'desc';

                if (search) {
                    params.set('search_po', search);
                }

                if (brand !== 'all') {
                    params.set('brand', brand);
                }

                params.set('sort', sort);

                return form.action + '?' + params.toString();
            }

            function setLoading(loading) {

                result.classList.toggle('is-loading', loading);

                const filterButton =
                    document.getElementById('monitoringFilterButton');

                if (filterButton) {
                    filterButton.disabled = loading;
                }

                document.querySelectorAll(
                    '.mn-brand-btn, .mn-sort-btn'
                ).forEach(function(button) {
                    button.classList.toggle('is-loading', loading);
                });
            }

            const shapes = [
                [
                    [1, 1],
                    [1, 1]
                ],
                [
                    [1, 0],
                    [1, 0],
                    [1, 1]
                ],
                [
                    [1, 1, 1],
                    [0, 1, 0]
                ],
                [
                    [1, 1, 1, 1]
                ],
                [
                    [0, 1, 1],
                    [1, 1, 0]
                ]
            ];
            const colors = ['#fbbf24', '#a78bfa', '#38bdf8', '#34d399', '#fb7185'];

            function tickTetris(st, t) {
                const b = st.board,
                    g = st.ui.querySelector('canvas').getContext('2d');

                function fits(p, y) {
                    return p.a.every((r, j) => r.every((v, i) => !v || (y + j < 10 && !b[y + j][p.x + i])));
                }

                function spawn() {
                    let k = Math.floor(Math.random() * shapes.length),
                        a = shapes[k],
                        best = -1,
                        choices = [];
                    for (let x = 0; x <= 8 - a[0].length; x++) {
                        let p = {
                                a,
                                x,
                                y: 0,
                                c: colors[k]
                            },
                            y = 0;
                        if (!fits(p, 0)) continue;
                        while (fits(p, y + 1)) y++;
                        if (y > best) {
                            best = y;
                            choices = [p];
                        } else if (y === best) choices.push(p);
                    }
                    if (!choices.length || best < 1) {
                        b.forEach(r => r.fill(null));
                        return {
                            a,
                            x: 0,
                            y: 0,
                            c: colors[k]
                        };
                    }
                    return choices[Math.floor(Math.random() * choices.length)];
                }
                if (!st.piece) st.piece = spawn();
                if (t - st.last > 100) {
                    st.last = t;
                    let p = st.piece;
                    if (fits(p, p.y + 1)) p.y++;
                    else {
                        p.a.forEach((r, j) => r.forEach((v, i) => {
                            if (v) b[p.y + j][p.x + i] = p.c;
                        }));
                        for (let y = 9; y >= 0; y--)
                            if (b[y].every(Boolean)) {
                                b.splice(y, 1);
                                b.unshift(Array(8).fill(null));
                                y++;
                            } st.piece = spawn();
                    }
                }
                g.fillStyle = '#111827';
                g.fillRect(0, 0, 144, 180);

                function cell(x, y, c) {
                    g.fillStyle = c;
                    g.fillRect(x * 18 + 1, y * 18 + 1, 16, 16);
                    g.fillStyle = 'rgba(255,255,255,.24)';
                    g.fillRect(x * 18 + 2, y * 18 + 2, 14, 3);
                }
                for (let y = 0; y < 10; y++)
                    for (let x = 0; x < 8; x++) {
                        g.strokeStyle = '#253044';
                        g.strokeRect(x * 18, y * 18, 18, 18);
                        if (b[y][x]) cell(x, y, b[y][x]);
                    }
                let p = st.piece;
                p.a.forEach((r, j) => r.forEach((v, i) => {
                    if (v) cell(p.x + i, p.y + j, p.c);
                }));
            }

            function mountTetris(loader) {
                loader.innerHTML =
                    '<div class="mn-tetris-ui" role="status"><canvas width="144" height="180" aria-hidden="true"></canvas><strong>Sedang memuat data ...</strong><div class="mn-tetris-track"><i></i></div></div>';
                const st = {
                    ui: loader,
                    board: Array.from({
                        length: 10
                    }, () => Array(8).fill(null)),
                    piece: null,
                    last: 0
                };
                const canvas = loader.querySelector('canvas');
                if (!canvas.getContext('2d')) return;
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function frame(t) {
                    if (!loader.isConnected) return;
                    tickTetris(st, t);
                    if (!reduced) requestAnimationFrame(frame);
                }
                requestAnimationFrame(frame);
            }

            function showLoader() {

                if (document.getElementById('mnAjaxLoader')) {
                    return;
                }

                const loader = document.createElement('div');
                loader.id = 'mnAjaxLoader';
                loader.className = 'mn-ajax-loader';
                mountTetris(loader);
                document.body.appendChild(loader);
            }

            function hideLoader() {
                const loader = document.getElementById('mnAjaxLoader');
                if (loader) loader.remove();
            }

            function readLazyPoList() {

                const meta = document.getElementById('monitoringLazyData');

                if (!meta) {
                    lazyPoList = [];
                    return;
                }

                try {
                    const raw = (meta.textContent || '').trim();

                    if (!raw) {
                        lazyPoList = [];
                        return;
                    }

                    const parsed = JSON.parse(raw);

                    lazyPoList = Array.isArray(parsed) ?
                        parsed.filter(function(po) {
                            return po && po.id;
                        }) : [];

                } catch (error) {
                    console.error('PO list parse error:', error, meta.textContent);
                    lazyPoList = [];
                }
            }

            function getSentinel() {
                return document.getElementById('monitoringLazySentinel');
            }

            function showLazyLoader() {

                if (document.getElementById('mnLazyLoader')) return;

                const loader = document.createElement('div');
                loader.id = 'mnLazyLoader';
                mountTetris(loader);

                const sentinel = getSentinel();
                if (sentinel) {
                    result.insertBefore(loader, sentinel);
                } else {
                    result.appendChild(loader);
                }
            }

            function hideLazyLoader() {
                const loader = document.getElementById('mnLazyLoader');
                if (loader) loader.remove();
            }

            function resetLazyLoader() {

                readLazyPoList();

                // Setelah index selesai dirender, PO pertama sudah ada.
                const cards = result.querySelectorAll('.mn-card');
                loadedPoIndex = cards.length > 0 ? 1 : 0;

                if (lazyObserver) {
                    lazyObserver.disconnect();
                    lazyObserver = null;
                }

                const sentinel = getSentinel();

                if (sentinel && 'IntersectionObserver' in window) {
                    lazyObserver = new IntersectionObserver(function(entries) {
                        if (entries.some(function(entry) {
                                return entry.isIntersecting;
                            })) {
                            loadNextPo();
                        }
                    }, {
                        root: null,
                        rootMargin: '1200px 0px',
                        threshold: 0
                    });

                    lazyObserver.observe(sentinel);
                }

                // Cek langsung. Ini menangani PO pertama yang pendek.
                setTimeout(maybeLoadNextPo, 100);
            }

            function maybeLoadNextPo() {

                if (lazyLoading) return;
                if (loadedPoIndex >= lazyPoList.length) return;

                const sentinel = getSentinel();

                // Fallback utama: hitung posisi terhadap halaman.
                // Tidak bergantung pada IntersectionObserver.
                if (sentinel) {
                    const rect = sentinel.getBoundingClientRect();
                    const nearBottom =
                        rect.top <= (window.innerHeight + 1400);

                    if (nearBottom) {
                        loadNextPo();
                        return;
                    }
                }

                // Fallback tambahan berdasarkan document height.
                const scrollBottom =
                    window.scrollY + window.innerHeight;

                if (scrollBottom >= document.documentElement.scrollHeight - 1400) {
                    loadNextPo();
                }
            }

            async function loadNextPo() {

                if (lazyLoading) return;

                if (loadedPoIndex >= lazyPoList.length) {
                    if (lazyObserver) lazyObserver.disconnect();
                    return;
                }

                const currentIndex = loadedPoIndex;
                const po = lazyPoList[currentIndex];

                if (!po || !po.id) {
                    loadedPoIndex++;
                    setTimeout(maybeLoadNextPo, 0);
                    return;
                }

                lazyLoading = true;
                showLazyLoader();

                if (lazyRequestController) {
                    lazyRequestController.abort();
                }

                lazyRequestController = new AbortController();

                try {

                    const params = new URLSearchParams();
                    params.set('po_id', po.id);
                    params.set('render_index', currentIndex);

                    const search = searchInput ? searchInput.value.trim() : '';
                    const brand = brandInput.value || 'all';
                    const sort = sortInput.value || 'desc';

                    if (search) params.set('search_po', search);
                    if (brand !== 'all') params.set('brand', brand);
                    params.set('sort', sort);

                    const response = await fetch(
                        `{{ route('produksi.mn.data') }}?${params.toString()}`, {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            },
                            signal: lazyRequestController.signal,
                            cache: 'no-store'
                        }
                    );

                    if (response.status === 204) {
                        // PO tidak menghasilkan data. Tetap lanjut PO berikutnya.
                        loadedPoIndex = currentIndex + 1;
                        return;
                    }

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const html = await response.text();

                    if (html.trim() !== '') {
                        const temp = document.createElement('div');
                        temp.innerHTML = html;

                        const sentinel = getSentinel();

                        while (temp.firstElementChild) {
                            if (sentinel) {
                                result.insertBefore(temp.firstElementChild, sentinel);
                            } else {
                                result.appendChild(temp.firstElementChild);
                            }
                        }
                    }

                    // Naikkan index HANYA satu kali setelah request selesai.
                    loadedPoIndex = currentIndex + 1;

                } catch (error) {

                    if (error.name !== 'AbortError') {
                        console.error('Lazy monitoring error:', error);
                    }

                } finally {

                    lazyLoading = false;
                    hideLazyLoader();
                    lazyRequestController = null;

                    // Penting: setelah satu PO masuk, cek lagi.
                    // Jika halaman masih belum penuh, langsung ambil PO berikutnya.
                    setTimeout(maybeLoadNextPo, 80);
                }
            }

            // Tangkap scroll window + document, sehingga tetap bekerja
            // walaupun halaman/master layout memakai container scroll.
            window.addEventListener('scroll', maybeLoadNextPo, {
                passive: true,
                capture: true
            });

            document.addEventListener('scroll', maybeLoadNextPo, {
                passive: true,
                capture: true
            });

            window.addEventListener('resize', maybeLoadNextPo);

            async function loadMonitoring(updateBrowserUrl = true) {

                const url = buildUrl();

                if (requestController) {
                    requestController.abort();
                }

                requestController = new AbortController();
                const activeRequest = requestController;

                setLoading(true);
                showLoader();

                try {

                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html'
                        },
                        signal: activeRequest.signal
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const html = await response.text();

                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newResult =
                        doc.getElementById('monitoringResult');

                    if (!newResult) {
                        throw new Error(
                            'Container monitoringResult tidak ditemukan.'
                        );
                    }

                    if (lazyRequestController) {
                        lazyRequestController.abort();
                        lazyRequestController = null;
                    }

                    result.innerHTML = newResult.innerHTML;

                    // Reset lazy loading setelah filter / search / sort berubah.
                    resetLazyLoader();

                    if (updateBrowserUrl) {
                        window.history.replaceState({
                                monitoring: true
                            },
                            '',
                            url
                        );
                    }

                } catch (error) {

                    if (error.name === 'AbortError') {
                        return;
                    }

                    console.error('Monitoring AJAX error:', error);

                    result.insertAdjacentHTML(
                        'afterbegin',
                        `
                                <div class="mn-filter-error">
                                    <i class="fas fa-circle-exclamation me-1"></i>
                                    Gagal memuat data. Silakan coba lagi.
                                </div>
                                `
                    );

                } finally {

                    if (requestController === activeRequest) {
                        setLoading(false);
                        hideLoader();
                        requestController = null;
                    }

                }
            }

            /*
            | COMPANY
            */

            document.querySelectorAll('.mn-brand-btn')
                .forEach(function(button) {

                    button.addEventListener('click', function() {

                        brandInput.value =
                            this.dataset.brand || 'all';

                        document.querySelectorAll(
                            '.mn-brand-btn'
                        ).forEach(function(btn) {

                            const active =
                                btn.dataset.brand ===
                                brandInput.value;

                            btn.classList.toggle('active', active);

                            btn.setAttribute(
                                'aria-pressed',
                                active ? 'true' : 'false'
                            );

                        });

                        loadMonitoring();

                    });

                });

            /*
            | ASC / DESC
            */

            if (sortButton) {

                sortButton.addEventListener('click', function() {

                    sortInput.value =
                        sortInput.value === 'asc' ?
                        'desc' :
                        'asc';

                    loadMonitoring();

                });

            }

            /*
            | SEARCH REALTIME
            */

            if (searchInput) {

                searchInput.addEventListener('input', function() {

                    clearTimeout(searchTimer);

                    searchTimer = setTimeout(function() {
                        loadMonitoring();
                    }, 450);

                });

                searchInput.addEventListener('keydown', function(event) {

                    if (event.key === 'Enter') {

                        event.preventDefault();

                        clearTimeout(searchTimer);

                        loadMonitoring();

                    }

                });

            }

            /*
            | CLEAR SEARCH
            */

            if (clearSearch) {

                clearSearch.addEventListener('click', function() {

                    if (searchInput) {
                        searchInput.value = '';
                    }

                    loadMonitoring();

                    if (searchInput) {
                        searchInput.focus();
                    }

                });

            }

            /*
            | FILTER BUTTON
            */

            form.addEventListener('submit', function(event) {

                event.preventDefault();

                clearTimeout(searchTimer);

                loadMonitoring();

            });

            /*
            | BACK / FORWARD
            */

            window.addEventListener('popstate', function() {

                const params =
                    new URLSearchParams(
                        window.location.search
                    );

                brandInput.value =
                    params.get('brand') || 'all';

                sortInput.value =
                    params.get('sort') || 'desc';

                if (searchInput) {
                    searchInput.value =
                        params.get('search_po') || '';
                }

                document.querySelectorAll(
                    '.mn-brand-btn'
                ).forEach(function(btn) {

                    const active =
                        btn.dataset.brand ===
                        brandInput.value;

                    btn.classList.toggle('active', active);
                    btn.setAttribute(
                        'aria-pressed',
                        active ? 'true' : 'false'
                    );

                });

                loadMonitoring(false);

            });

            // Initial lazy loader untuk PO pertama + PO berikutnya.
            resetLazyLoader();

        })();


        /*
        |--------------------------------------------------------------------------
        | PRICE PASSWORD
        |--------------------------------------------------------------------------
        */

        let currentPriceContainer = null;

        $(document).on('click', '.show-price', function(e) {

            e.preventDefault();

            currentPriceContainer = $(this).closest('.price-container');

            $('#pricePassword').val('');
            $('#priceError').hide();

            $('#pricePasswordModal').modal('show');

        });


        $('#btnCheckPricePassword').click(function() {

            if ($('#pricePassword').val() !== 'Nwidn@2026') {

                $('#priceError').show();
                return;

            }

            let harga = currentPriceContainer.data('price');

            currentPriceContainer.html(
                '<strong>Rp ' + harga + '</strong>'
            );

            $('#pricePasswordModal').modal('hide');

        });


        /*
        |--------------------------------------------------------------------------
        | COLLAPSE PO
        |--------------------------------------------------------------------------
        */

        $(document).on('click', '.btn-toggle-po', function() {

            let card = $(this).closest('.mn-card');

            card.find('.po-table').slideToggle(200);

            let icon = $(this).find('i');

            if (icon.hasClass('fa-chevron-down')) {

                icon.removeClass('fa-chevron-down')
                    .addClass('fa-chevron-right');

            } else {

                icon.removeClass('fa-chevron-right')
                    .addClass('fa-chevron-down');

            }

        });


        /* =========================================================
           HOVER LIST SPK - GLOBAL TOOLTIP
           =========================================================
           Tooltip sengaja dipindahkan ke <body>.
           Jangan dibiarkan sebagai child dari table/cell karena parent
           bisa memiliki overflow, transform, atau stacking context yang
           membuat position: fixed kadang muncul di kiri atas / posisi salah.
           ========================================================= */
        document.addEventListener('DOMContentLoaded', function() {

            let activeTarget = null;
            let hideTimer = null;
            let tooltipOpen = false;

            const tooltip = document.createElement('div');

            tooltip.className = 'spk-global-tooltip';
            tooltip.setAttribute('role', 'tooltip');
            tooltip.innerHTML = '';

            document.body.appendChild(tooltip);


            /*
            |--------------------------------------------------------------------------
            | HIDE
            |--------------------------------------------------------------------------
            */
            function hideTooltip(immediate = false) {

                clearTimeout(hideTimer);

                const execute = function() {

                    activeTarget = null;
                    tooltipOpen = false;

                    tooltip.classList.remove('visible');
                    tooltip.style.visibility = 'hidden';
                    tooltip.style.opacity = '0';
                    tooltip.style.left = '-9999px';
                    tooltip.style.top = '-9999px';
                };

                if (immediate) {
                    execute();
                    return;
                }

                hideTimer = setTimeout(function() {

                    /*
                    | Jangan tutup jika mouse sudah masuk ke tooltip.
                    */
                    if (tooltip.matches(':hover')) {
                        return;
                    }

                    if (
                        activeTarget &&
                        activeTarget.matches(':hover')
                    ) {
                        return;
                    }

                    execute();

                }, 160);
            }


            /*
            |--------------------------------------------------------------------------
            | POSITION
            |--------------------------------------------------------------------------
            */
            function positionTooltip(target) {

                if (
                    !target ||
                    !tooltip.classList.contains('visible')
                ) {
                    return;
                }

                const rect = target.getBoundingClientRect();

                const padding = 12;
                const gap = 10;

                const maxWidth = Math.min(
                    680,
                    window.innerWidth - (padding * 2)
                );

                tooltip.style.width = maxWidth + 'px';

                const tooltipWidth = tooltip.offsetWidth;
                const tooltipHeight = tooltip.offsetHeight;

                let left =
                    rect.left +
                    (rect.width / 2) -
                    (tooltipWidth / 2);

                let top =
                    rect.top -
                    tooltipHeight -
                    gap;

                tooltip.classList.remove('tooltip-below');

                /*
                | Tidak cukup ruang di atas -> bawah.
                */
                if (top < padding) {

                    top = rect.bottom + gap;

                    tooltip.classList.add('tooltip-below');
                }

                /*
                | Clamp kiri.
                */
                if (left < padding) {
                    left = padding;
                }

                /*
                | Clamp kanan.
                */
                if (
                    left + tooltipWidth >
                    window.innerWidth - padding
                ) {

                    left =
                        window.innerWidth -
                        tooltipWidth -
                        padding;
                }

                /*
                | Kalau bagian bawah masih keluar layar,
                | geser ke posisi paling aman.
                */
                if (
                    top + tooltipHeight >
                    window.innerHeight - padding
                ) {

                    top = Math.max(
                        padding,
                        window.innerHeight -
                        tooltipHeight -
                        padding
                    );
                }

                tooltip.style.left =
                    Math.round(left) + 'px';

                tooltip.style.top =
                    Math.round(top) + 'px';
            }


            /*
            |--------------------------------------------------------------------------
            | SHOW
            |--------------------------------------------------------------------------
            */
            function showTooltip(target) {

                clearTimeout(hideTimer);

                const sourceTooltip =
                    target.querySelector('.spk-list-tooltip');

                if (!sourceTooltip) {
                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | METRIC HARUS MENGIKUTI KOLOM YANG DI-HOVER
                |--------------------------------------------------------------------------
                |
                | IN   -> qty_in
                | PASS -> passed
                |
                | Jadi tooltip tidak pernah menggunakan nilai metric yang salah.
                |--------------------------------------------------------------------------
                */
                const metric =
                    target.dataset.monitorMetric ||
                    (
                        target.dataset.tooltipType === 'pass' ?
                        'passed' :
                        'qty_in'
                    );

                activeTarget = target;
                tooltipOpen = true;

                tooltip.innerHTML =
                    sourceTooltip.innerHTML;

                /*
                | Metric class untuk styling.
                */
                tooltip.classList.remove(
                    'metric-in',
                    'metric-pass'
                );

                if (metric === 'passed') {
                    tooltip.classList.add('metric-pass');
                } else {
                    tooltip.classList.add('metric-in');
                }

                /*
                |--------------------------------------------------------------------------
                | HARD SAFETY:
                | Pastikan judul dan kolom mengikuti metric target.
                |--------------------------------------------------------------------------
                */
                const title =
                    tooltip.querySelector(
                        '.spk-list-tooltip-title strong'
                    );

                const totalHeader =
                    tooltip.querySelector(
                        '.spk-list-table .col-total'
                    );

                if (metric === 'passed') {

                    if (title) {
                        title.textContent =
                            title.textContent
                            .replace(
                                /—\s*(TOTAL IN|TOTAL PASS|PASSED|PASS)/i,
                                '— PASSED'
                            );
                    }

                    if (totalHeader) {
                        totalHeader.textContent =
                            'TOTAL PASSED';
                    }

                    /*
                    | Ambil nilai passed dari baris yang sudah dibuat Blade.
                    | Jika ada data-value-passed, gunakan itu.
                    */
                    tooltip
                        .querySelectorAll(
                            '[data-tooltip-in-value], [data-tooltip-pass-value]'
                        )
                        .forEach(function(element) {

                            const value =
                                element.dataset.tooltipPassValue;

                            if (value !== undefined) {
                                element.textContent = value;
                            }
                        });

                } else {

                    if (title) {
                        title.textContent =
                            title.textContent
                            .replace(
                                /—\s*(TOTAL IN|TOTAL PASS|PASSED|PASS)/i,
                                '— TOTAL IN'
                            );
                    }

                    if (totalHeader) {
                        totalHeader.textContent =
                            'TOTAL IN';
                    }

                    tooltip
                        .querySelectorAll(
                            '[data-tooltip-in-value], [data-tooltip-pass-value]'
                        )
                        .forEach(function(element) {

                            const value =
                                element.dataset.tooltipInValue;

                            if (value !== undefined) {
                                element.textContent = value;
                            }
                        });
                }

                tooltip.classList.remove('visible');
                tooltip.classList.remove('tooltip-below');

                tooltip.style.visibility = 'hidden';
                tooltip.style.opacity = '0';
                tooltip.style.left = '-9999px';
                tooltip.style.top = '-9999px';

                tooltip.style.maxHeight = Math.min(
                    430,
                    window.innerHeight - 24
                ) + 'px';

                void tooltip.offsetHeight;

                tooltip.style.visibility = 'visible';
                tooltip.style.opacity = '1';
                tooltip.classList.add('visible');

                positionTooltip(target);
            }


            /*
            |--------------------------------------------------------------------------
            | TARGET EVENTS
            |--------------------------------------------------------------------------
            */
            function bindTargets() {

                document
                    .querySelectorAll('.spk-hover-target')
                    .forEach(function(target) {

                        if (target.dataset.tooltipBound === '1') {
                            return;
                        }

                        target.dataset.tooltipBound = '1';

                        target.addEventListener(
                            'mouseenter',
                            function() {

                                clearTimeout(hideTimer);

                                /*
                                | Jika pindah ke angka lain,
                                | langsung update tooltip.
                                */
                                showTooltip(target);
                            }
                        );

                        target.addEventListener(
                            'mouseleave',
                            function() {

                                hideTooltip(false);
                            }
                        );
                    });
            }


            bindTargets();


            /*
            |--------------------------------------------------------------------------
            | TOOLTIP EVENTS
            |--------------------------------------------------------------------------
            |
            | Tooltip sekarang INTERACTIVE.
            | Mouse boleh masuk ke sini dan tooltip tetap terbuka.
            |
            */
            tooltip.addEventListener(
                'mouseenter',
                function() {

                    clearTimeout(hideTimer);
                    tooltipOpen = true;
                }
            );


            tooltip.addEventListener(
                'mouseleave',
                function() {

                    hideTooltip(false);
                }
            );


            /*
            |--------------------------------------------------------------------------
            | CLICK NO SPK
            |--------------------------------------------------------------------------
            |
            | Link dibiarkan normal supaya bisa:
            | - klik
            | - Ctrl + klik
            | - middle click
            | - buka tab baru
            |
            | Kita tidak menutup tooltip sebelum browser memproses link.
            |
            */
            tooltip.addEventListener(
                'click',
                function(event) {

                    const link =
                        event.target.closest('.spk-link');

                    if (!link) {
                        return;
                    }

                    /*
                    | Jangan preventDefault.
                    */
                    clearTimeout(hideTimer);
                }
            );


            /*
            |--------------------------------------------------------------------------
            | OUTSIDE CLICK
            |--------------------------------------------------------------------------
            |
            | Klik area lain -> tutup.
            | Klik tooltip -> jangan tutup.
            |
            */
            document.addEventListener(
                'mousedown',
                function(event) {

                    if (!tooltipOpen) {
                        return;
                    }

                    if (
                        tooltip.contains(event.target) ||
                        (
                            activeTarget &&
                            activeTarget.contains(event.target)
                        )
                    ) {
                        return;
                    }

                    hideTooltip(true);
                }
            );


            /*
            |--------------------------------------------------------------------------
            | RESIZE
            |--------------------------------------------------------------------------
            */
            window.addEventListener(
                'resize',
                function() {

                    if (activeTarget) {
                        positionTooltip(activeTarget);
                    }
                }
            );


            /*
            |--------------------------------------------------------------------------
            | SCROLL
            |--------------------------------------------------------------------------
            |
            | Jika scroll terjadi di luar tooltip,
            | posisi dihitung ulang terhadap target.
            |
            */
            window.addEventListener(
                'scroll',
                function() {

                    if (activeTarget) {
                        positionTooltip(activeTarget);
                    }
                },
                true
            );


            /*
            |--------------------------------------------------------------------------
            | AJAX / DOM CHANGE
            |--------------------------------------------------------------------------
            |
            | Blade ini menggunakan AJAX untuk reload monitoring.
            | Setelah tabel diganti, bind ulang target baru.
            |
            */
            const observer = new MutationObserver(
                function() {
                    bindTargets();
                }
            );

            observer.observe(
                document.body, {
                    childList: true,
                    subtree: true,
                }
            );


            window.addEventListener(
                'beforeunload',
                function() {
                    tooltip.remove();
                    observer.disconnect();
                }
            );
        });
    </script>


    {{-- Image preview: independent of monitoring AJAX and existing modal handlers. --}}
    <style>
        .mn-photo-preview {
            position: relative;
            display: inline-flex;
            vertical-align: middle;
            padding: 0;
            border: 0;
            background: transparent;
            border-radius: 8px;
            cursor: zoom-in;
            max-width: 100%;
        }

        .mn-photo-preview .mn-photo-icon {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: rgba(15, 23, 42, .48);
            color: white;
            opacity: 0;
            transition: opacity .15s;
            pointer-events: none;
        }

        .mn-photo-preview:hover .mn-photo-icon,
        .mn-photo-preview:focus-visible .mn-photo-icon {
            opacity: 1;
        }

        #mnPhotoViewer {
            position: fixed;
            inset: 0;
            z-index: 2147483647;
            background: rgba(15, 23, 42, .95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            gap: 12px;
        }

        #mnPhotoViewer[hidden] {
            display: none !important;
        }

        #mnPhotoStage {
            flex: 1;
            min-height: 0;
            width: 100%;
            display: grid;
            place-items: center;
            overflow: auto;
            overscroll-behavior: contain;
        }

        #mnPhotoCanvas {
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        #mnPhotoLarge {
            display: block;
            object-fit: contain;
            max-width: none;
            max-height: none;
        }

        #mnPhotoControls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            color: white;
        }

        #mnPhotoControls button {
            border: 0;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            padding: 9px 14px;
            font-weight: 700;
            cursor: pointer;
        }

        #mnPhotoControls button:disabled {
            opacity: .45;
            cursor: default;
        }
    </style>
    <script>
        (function() {
            function initPhotoPreview() {
                if (document.getElementById('mnPhotoViewer')) return;
                const viewer = document.createElement('div');
                viewer.id = 'mnPhotoViewer';
                viewer.hidden = true;
                viewer.setAttribute('role', 'dialog');
                viewer.setAttribute('aria-modal', 'true');
                viewer.setAttribute('aria-label', 'Preview foto produk');
                viewer.innerHTML =
                    `<div id="mnPhotoStage"><div id="mnPhotoCanvas"><img id="mnPhotoLarge" alt="Foto produk"></div></div>
                <div id="mnPhotoControls"><button type="button" data-zoom="out" aria-label="Zoom out">−</button><span id="mnPhotoPercent">100%</span><button type="button" data-zoom="in" aria-label="Zoom in">+</button><button type="button" data-zoom="reset">Reset</button><button type="button" data-zoom="close">Tutup ×</button></div>`;
                document.body.appendChild(viewer);
                const stage = viewer.querySelector('#mnPhotoStage'),
                    canvas = viewer.querySelector('#mnPhotoCanvas'),
                    img = viewer.querySelector('#mnPhotoLarge');
                let scale = 1,
                    previousFocus = null,
                    previousOverflow = '';

                function decorate() {
                    document.querySelectorAll('.mn-erp-page img.product-image').forEach(photo => {
                        if (photo.closest('.mn-photo-preview')) return;
                        const wrap = document.createElement('span');
                        wrap.className = 'mn-photo-preview';
                        wrap.tabIndex = 0;
                        wrap.setAttribute('role', 'button');
                        wrap.setAttribute('aria-label', 'Perbesar foto produk');
                        photo.before(wrap);
                        wrap.appendChild(photo);
                        const icon = document.createElement('span');
                        icon.className = 'mn-photo-icon';
                        icon.setAttribute('aria-hidden', 'true');
                        icon.innerHTML =
                            '<svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6M7 10h6m-3-3v6"/></svg>';
                        wrap.appendChild(icon);
                    });
                }

                function renderZoom() {
                    if (!img.naturalWidth || viewer.hidden) return;
                    const fit = Math.min(stage.clientWidth / img.naturalWidth, stage.clientHeight / img.naturalHeight);
                    const w = Math.max(1, Math.round(img.naturalWidth * fit * scale)),
                        h = Math.max(1, Math.round(img.naturalHeight * fit * scale));
                    img.style.width = w + 'px';
                    img.style.height = h + 'px';
                    canvas.style.width = Math.max(w, stage.clientWidth) + 'px';
                    canvas.style.height = Math.max(h, stage.clientHeight) + 'px';
                    viewer.querySelector('#mnPhotoPercent').textContent = Math.round(scale * 100) + '%';
                    viewer.querySelector('[data-zoom="out"]').disabled = scale <= .5;
                    viewer.querySelector('[data-zoom="in"]').disabled = scale >= 4;
                }

                function change(delta) {
                    scale = Math.max(.5, Math.min(4, scale + delta));
                    renderZoom();
                }

                function open(wrap) {
                    const photo = wrap.querySelector('img');
                    const url = photo && (photo.currentSrc || photo.src);
                    if (!url) return;
                    previousFocus = wrap;
                    previousOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                    scale = 1;
                    viewer.hidden = false;
                    img.src = url;
                    img.alt = photo.alt || 'Foto produk';
                    renderZoom();
                    stage.scrollTop = stage.scrollLeft = 0;
                    viewer.querySelector('[data-zoom="close"]').focus();
                }

                function close() {
                    if (viewer.hidden) return;
                    viewer.hidden = true;
                    img.removeAttribute('src');
                    document.body.style.overflow = previousOverflow;
                    if (previousFocus && previousFocus.isConnected) previousFocus.focus();
                }
                img.addEventListener('load', renderZoom);
                document.addEventListener('click', e => {
                    const wrap = e.target.closest('.mn-photo-preview');
                    if (wrap) {
                        e.preventDefault();
                        e.stopPropagation();
                        open(wrap);
                    }
                }, true);
                document.addEventListener('keydown', e => {
                    if (!viewer.hidden && e.key === 'Escape') {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        close();
                        return;
                    }
                    if (!viewer.hidden && e.key === 'Tab') {
                        const buttons = Array.from(viewer.querySelectorAll('button:not(:disabled)'));
                        const first = buttons[0],
                            last = buttons[buttons.length - 1];
                        if (e.shiftKey && document.activeElement === first) {
                            e.preventDefault();
                            last.focus();
                        } else if (!e.shiftKey && document.activeElement === last) {
                            e.preventDefault();
                            first.focus();
                        }
                        return;
                    }
                    const wrap = e.target.closest('.mn-photo-preview');
                    if (viewer.hidden && wrap && (e.key === 'Enter' || e.key === ' ')) {
                        e.preventDefault();
                        open(wrap);
                    }
                }, true);
                viewer.addEventListener('click', e => {
                    const btn = e.target.closest('[data-zoom]');
                    if (btn) {
                        switch (btn.dataset.zoom) {
                            case 'in':
                                change(.25);
                                break;
                            case 'out':
                                change(-.25);
                                break;
                            case 'reset':
                                scale = 1;
                                renderZoom();
                                stage.scrollTop = stage.scrollLeft = 0;
                                break;
                            case 'close':
                                close();
                        }
                    } else if (e.target === viewer || e.target === stage || e.target === canvas) close();
                });
                stage.addEventListener('wheel', e => {
                    e.preventDefault();
                    change(e.deltaY < 0 ? .25 : -.25);
                }, {
                    passive: false
                });
                window.addEventListener('resize', renderZoom);
                decorate();
                let pending = false;
                new MutationObserver(() => {
                    if (!pending) {
                        pending = true;
                        requestAnimationFrame(() => {
                            pending = false;
                            decorate();
                        });
                    }
                }).observe(document.querySelector('.mn-erp-page') || document.body, {
                    childList: true,
                    subtree: true
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPhotoPreview);
            else initPhotoPreview();
        })();
    </script>


    <style>
        .mn-erp-page .mn-card {
            overflow: visible;
        }

        .mn-erp-page .mn-filter {
            position: sticky;
            top: var(--mn-top, 0px);
            z-index: 40;
        }

        .mn-erp-page .mn-header {
            position: sticky;
            top: var(--mn-filter-bottom, 0px);
            z-index: 30;
            border-radius: 10px 10px 0 0;
        }

        .mn-erp-page .mn-table tbody>tr>td:first-child {
            position: sticky;
            left: 0;
            z-index: 4;
            background: #fafafa;
            box-shadow: 2px 0 4px #00000012;
        }

        .mn-erp-page .mn-table thead th.mn-image-head {
            position: sticky;
            left: 0;
            z-index: 8;
            background: #334155;
            color: white;
        }

        .mn-erp-page .mn-floating-head {
            position: fixed;
            z-index: 29;
            overflow: hidden;
            pointer-events: none;
            background: #334155;
        }

        .mn-erp-page .mn-floating-head .mn-table {
            margin: 0;
        }

        .mn-erp-page .mn-floating-head th {
            background: #334155;
            color: #fff;
        }

        .mn-erp-page .mn-floating-head th.mn-image-head {
            z-index: 9;
        }

        @media (max-width: 768px) {
            .mn-erp-page.container-fluid {
                padding: 4px 2px 16px !important;
                margin-top: 4px !important;
            }

            .mn-erp-page>.container-fluid {
                padding: 4px 2px !important;
            }

            .mn-erp-page .mn-filter {
                padding: 8px !important;
                margin-bottom: 8px !important;
            }

            .mn-erp-page .mn-toolbar {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                gap: 5px;
            }

            .mn-erp-page .mn-brand-filter {
                grid-column: 1 / -1;
            }

            .mn-erp-page .mn-actions {
                grid-column: auto;
            }

            .mn-erp-page .mn-search-help {
                display: none;
            }

            .mn-erp-page .mn-search-box,
            .mn-erp-page .mn-brand-group,
            .mn-erp-page .mn-sort-btn,
            .mn-erp-page .btn-mn-filter,
            .mn-erp-page .btn-mn-reset {
                height: 34px;
            }

            .mn-erp-page .mn-brand-btn {
                height: 26px;
            }

            .mn-erp-page .mn-header {
                min-height: 38px;
                padding: 5px 8px;
            }
        }
    </style>
    <script>
        (function() {
            function initMonitoringSticky() {
                const page = document.querySelector('.mn-erp-page');
                if (!page) return;
                const filter = page.querySelector('.mn-filter');
                const result = page.querySelector('#monitoringResult');
                if (!filter || !result) return;
                const floating = document.createElement('div');
                floating.className = 'mn-floating-head';
                floating.setAttribute('aria-hidden', 'true');
                floating.hidden = true;
                page.appendChild(floating);
                let active = null,
                    clone = null,
                    pending = false;

                function update() {
                    pending = false;
                    let top = 0;
                    document.querySelectorAll('header, .navbar, #kt_header, #kt_app_header, .app-header, .header')
                        .forEach(el => {
                            if (page.contains(el)) return;
                            const r = el.getBoundingClientRect(),
                                pos = getComputedStyle(el).position;
                            if ((pos === 'fixed' || pos === 'sticky') && r.top <= top + 2 && r.bottom > top && r
                                .width > 100 && r.height < 180) top = r.bottom;
                        });
                    page.style.setProperty('--mn-top', top + 'px');
                    const bottom = Math.max(top, filter.getBoundingClientRect().bottom);
                    page.style.setProperty('--mn-filter-bottom', bottom + 'px');
                    let selected = null;
                    for (const card of result.querySelectorAll('.mn-card')) {
                        const table = card.querySelector('.mn-table'),
                            header = card.querySelector('.mn-header');
                        if (!table || !table.tHead || !header || !table.getClientRects().length) continue;
                        for (const row of table.tHead.rows) {
                            const first = row.cells[0];
                            if (first && /gambar|image|foto/i.test(first.textContent)) first.classList.add(
                                'mn-image-head');
                        }
                        const wrap = table.closest('.table-responsive');
                        if (!wrap) continue;
                        const y = Math.max(bottom, header.getBoundingClientRect().bottom);
                        const h = table.tHead.getBoundingClientRect().height;
                        const tr = table.getBoundingClientRect();
                        if (table.tHead.getBoundingClientRect().top < y - 1 && tr.bottom > y + h && card
                            .getBoundingClientRect().top <= bottom + 2) selected = {
                            table,
                            wrap,
                            y,
                            h
                        };
                    }
                    if (!selected) {
                        floating.hidden = true;
                        active = null;
                        return;
                    }
                    const {
                        table,
                        wrap,
                        y,
                        h
                    } = selected;
                    if (active !== table) {
                        clone = table.cloneNode(false);
                        clone.removeAttribute('id');
                        const cg = table.querySelector('colgroup');
                        if (cg) clone.appendChild(cg.cloneNode(true));
                        clone.appendChild(table.tHead.cloneNode(true));
                        clone.querySelectorAll('[id]').forEach(e => e.removeAttribute('id'));
                        floating.replaceChildren(clone);
                        active = table;
                    }
                    const r = wrap.getBoundingClientRect();
                    floating.style.left = r.left + 'px';
                    floating.style.top = y + 'px';
                    floating.style.width = wrap.clientWidth + 'px';
                    floating.style.height = h + 'px';
                    clone.style.setProperty('width', table.getBoundingClientRect().width + 'px', 'important');
                    clone.style.minWidth = table.getBoundingClientRect().width + 'px';
                    Array.from(table.tHead.rows).forEach((row, i) => Array.from(row.cells).forEach((cell, j) => {
                        const target = clone.tHead.rows[i].cells[j];
                        target.style.width = cell.getBoundingClientRect().width + 'px';
                        target.style.height = cell.getBoundingClientRect().height + 'px';
                        target.style.backgroundColor = getComputedStyle(cell).backgroundColor ===
                            'rgba(0, 0, 0, 0)' ? getComputedStyle(row).backgroundColor : getComputedStyle(
                                cell).backgroundColor;
                        target.style.color = getComputedStyle(cell).color;
                    }));
                    floating.hidden = false;
                    floating.scrollLeft = wrap.scrollLeft;
                }

                function schedule() {
                    if (!pending) {
                        pending = true;
                        requestAnimationFrame(update);
                    }
                }
                window.addEventListener('scroll', schedule, {
                    passive: true,
                    capture: true
                });
                window.addEventListener('resize', schedule, {
                    passive: true
                });
                new MutationObserver(schedule).observe(result, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['class', 'style', 'hidden']
                });
                if (window.ResizeObserver) new ResizeObserver(schedule).observe(filter);
                schedule();
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initMonitoringSticky);
            else initMonitoringSticky();
        })();
    </script>

@endsection
