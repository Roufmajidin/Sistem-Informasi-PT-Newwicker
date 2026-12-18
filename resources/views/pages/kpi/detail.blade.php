@extends('master.master')
@section('btn')
    <span style="font-weight:600;color:#20365b">
        KPI Management / Assessment Detail</span>
@endsection
@section('content')
    <style>
        #kpiPage {
            font-size: 13px;
            color: #203451
        }

        #kpiPage .sheet {
            border-collapse: collapse;
            width: 100%;
            background: white
        }

        #kpiPage .sheet td,
        #kpiPage .sheet th {
            border: 1px solid #c5ccd5;
            padding: 7px;
            vertical-align: middle
        }

        #kpiPage .sheet th {
            background: #20365b;
            color: white;
            white-space: nowrap
        }

        #kpiPage .sheet input {
            width: 100%;
            min-width: 65px;
            border: 1px solid #d4dbe3;
            padding: 5px
        }

        #kpiPage .ev {
            width: 100%;
            text-align: left;
            white-space: normal;
            border: 1px solid #ccd5df;
            background: #f5f7fa;
            padding: 6px;
            color: #20365b
        }

        #kpiPage dialog {
            border: 1px solid #aab6c5;
            border-radius: 4px;
            padding: 0;
            width: min(1200px, 95vw);
            max-height: 90vh;
            color: #203451
        }

        #kpiPage dialog::backdrop {
            background: #0007
        }

        #kpiPage .modalhead {
            background: #20365b;
            color: white;
            padding: 14px;
            display: flex;
            justify-content: space-between
        }

        #kpiPage .modalbody {
            padding: 18px;
            overflow: auto;
            max-height: 72vh
        }

        #kpiPage .late {
            color: #b42318;
            font-weight: bold
        }

        #kpiPage .good {
            color: #16803d;
            font-weight: bold
        }

        #kpiPage .spk-progress {
            color: #2563eb;
            font-weight: 600
        }

        #kpiPage .summary {
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
            margin: 12px 0
        }

        #kpiPage .summary span {
            border: 1px solid #ccd5df;
            padding: 8px 12px;
            background: #f5f7fa
        }

        #kpiPage .remark-cell {
            min-width: 180px;
            width: 190px
        }

        #kpiPage .remark-btn {
            display: block;
            width: 100%;
            text-align: left;
            white-space: normal;
            font-size: 12px;
            padding: 6px 8px;
            border: 1px solid #ccd5df;
            background: #f5f7fa;
            color: #64748b;
            cursor: pointer
        }

        #kpiPage .remark-btn.has-remark {
            color: #20365b;
            font-weight: 600
        }

        #kpiPage .remark-btn:hover {
            background: #eaf0f8;
            border-color: #94a3b8
        }

        #kpiPage .spin {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 2px solid #cbd5e1;
            border-top-color: #2563eb;
            border-radius: 50%;
            animation: kpiSpin .7s linear infinite;
            vertical-align: middle;
            margin-right: 6px
        }

        @keyframes kpiSpin {
            to {
                transform: rotate(360deg)
            }
        }

        #kpiPage .formula {
            background: #f5f7fa;
            border: 1px solid #ccd5df;
            padding: 10px;
            margin: 10px 0;
            line-height: 1.6
        }

        #kpiPage .kpi-zoom {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap
        }

        #kpiPage .kpi-zoom button {
            min-width: 32px;
            height: 32px;
            border: 1px solid #ccd5df;
            background: #fff;
            color: #20365b;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px
        }

        #kpiPage .kpi-zoom button:disabled {
            opacity: .4;
            cursor: default
        }

        #kpiPage .kpi-zoom output {
            min-width: 48px;
            text-align: center;
            font-weight: 600;
            font-variant-numeric: tabular-nums
        }

        #kpiPage .kpi-zoom .zoom-reset {
            font-size: 12px;
            padding: 0 9px
        }

        #kpiPage .score.green,
        #kpiPage #overall.green {
            background: #dcfce7;
            color: #166534;
            border-color: #86efac
        }

        #kpiPage .score.orange,
        #kpiPage #overall.orange {
            background: #ffedd5;
            color: #9a3412;
            border-color: #fdba74
        }

        #kpiPage .score.red,
        #kpiPage #overall.red {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5
        }

        #kpiPage .score.grey {
            background: #f1f5f9;
            color: #64748b
        }

        #kpiPage .score {
            font-weight: 600
        }

        #kpiPage #overall {
            padding: 3px 6px
        }

        #kpiPage #remarkDialog,
        #kpiPage #rulesDialog {
            width: min(760px, 95vw)
        }

        #kpiPage #attachmentList li {
            margin: 6px 0;
            overflow-wrap: anywhere
        }

        #kpiPage .score[data-grade],
        #kpiPage #overall[data-grade] {
            font-weight: 700;
            border-radius: 3px;
            padding: 5px
        }

        #kpiPage [data-grade="green"] {
            background: #dcfce7;
            color: #166534
        }

        #kpiPage [data-grade="orange"] {
            background: #ffedd5;
            color: #9a3412
        }

        #kpiPage [data-grade="red"] {
            background: #fee2e2;
            color: #991b1b
        }

        #kpiPage [data-grade="grey"] {
            background: #f1f5f9;
            color: #64748b
        }

        #kpiPage #remarkDialog {
            width: min(700px, 95vw)
        }

        #kpiPage .rule-panel {
            padding: 12px;
            margin: 12px 0;
            border: 1px solid #ccd5df
        }

        #kpiPage .attachment-list {
            display: grid;
            gap: 6px;
            margin: 10px 0
        }

        #kpiPage [hidden] {
            display: none !important
        }

        #kpiPage #kpiZoomTable tbody tr.kpi-selected>td {
            background: #e8f1ff;
            border-top-color: #7299d0;
            border-bottom-color: #7299d0
        }

        #kpiPage #kpiZoomTable tbody tr.kpi-selected>td:first-child {
            box-shadow: inset 3px 0 #2563eb
        }

        #kpiPage .kpi-tabs {
            display: flex;
            gap: 4px;
            border-bottom: 1px solid #ccd5df;
            margin: 16px 0
        }

        #kpiPage .kpi-tabs button {
            background: transparent;
            border: 0;
            border-bottom: 3px solid transparent;
            padding: 10px 16px;
            color: #64748b
        }

        #kpiPage .kpi-tabs button[aria-selected=true] {
            border-bottom-color: #2563eb;
            color: #20365b;
            font-weight: 700
        }

        #kpiPage .kpi-section {
            background: white;
            border: 1px solid #ccd5df;
            margin: 0 0 16px;
            padding: 12px
        }

        #kpiPage .kpi-section h6 {
            font-weight: 700;
            margin: 0 0 10px
        }

        #kpiPage .kpi-section .sheet th {
            white-space: normal
        }

        #kpiPage .score-wrap {
            position: relative;
            width: 100%;
            min-width: 90px
        }

        #kpiPage .sheet .score-wrap .score {
            box-sizing: border-box;
            width: 100%;
            padding-right: 26px;
            text-align: left;
            appearance: textfield;
            -moz-appearance: textfield
        }

        #kpiPage .score-wrap .score::-webkit-inner-spin-button,
        #kpiPage .score-wrap .score::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0
        }

        #kpiPage .score-unit {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            font-weight: 600;
            color: #64748b
        }

        #kpiPage .score[data-grade="green"]+.score-unit {
            color: #166534
        }

        #kpiPage .score[data-grade="orange"]+.score-unit {
            color: #9a3412
        }

        #kpiPage .score[data-grade="red"]+.score-unit {
            color: #991b1b
        }

        /* Neutral assessment rows with spacing between KPI groups. */
        #kpiPage #kpiZoomTable tbody tr[data-id]:not(.kpi-selected)>td {
            background: #fff;
            box-shadow: none
        }

        #kpiPage #kpiZoomTable tbody tr.kpi-group-gap>td {
            height: 12px;
            padding: 0;
            border-left: 0;
            border-right: 0;
            background: #f1f3f5;
            line-height: 0;
            font-size: 0
        }

        #kpiPage .kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px
        }

        #kpiPage .kpi-top h4 {
            margin: 0 0 4px;
            font-weight: 600
        }

        #kpiPage .kpi-top small {
            color: #64748b
        }

        #kpiPage .kpi-actions {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap
        }

        #kpiPage .kpi-actions .btn {
            border-radius: 5px;
            padding: 7px 12px
        }

        #kpiPage .kpi-list-link {
            border: 1px solid #aebed2;
            background: white;
            color: #20365b;
            font-weight: 600
        }

        #kpiPage #kpiAssessmentHeader {
            border-radius: 7px;
            padding: 14px !important;
            gap: 16px !important;
            align-items: center !important;
            margin: 12px 0 !important
        }

        #kpiPage #kpiAssessmentHeader label {
            margin: 0;
            color: #64748b;
            font-size: 12px
        }

        #kpiPage #kpiAssessmentHeader input {
            margin-top: 4px;
            min-height: 34px
        }

        #kpiPage .kpi-person {
            display: flex;
            gap: 10px;
            align-items: center;
            padding-right: 16px;
            border-right: 1px solid #dbe2ea
        }

        #kpiPage .kpi-avatar {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            background: #e8eef7;
            border-radius: 50%;
            font-size: 18px
        }

        #kpiPage .kpi-meta {
            color: #64748b;
            font-size: 11px
        }

        #kpiPage .kpi-person strong {
            font-size: 15px
        }

        #kpiPage .kpi-overall {
            border-left: 1px solid #dbe2ea;
            padding-left: 16px
        }

        #kpiPage #overall {
            display: inline-block;
            font-size: 20px;
            margin-top: 3px
        }

        #kpiPage .kpi-tabs {
            margin: 12px 0
        }

        #monthlyForm .monthly-result.monthly-green {
            background-color: #dcfce7 !important;
            color: #166534 !important;
            border-color: #86efac !important;
            opacity: 1;
        }

        #monthlyForm .monthly-result.monthly-orange {
            background-color: #ffedd5 !important;
            color: #9a3412 !important;
            border-color: #fdba74 !important;
            opacity: 1;
        }

        #monthlyForm .monthly-result.monthly-red {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            border-color: #fca5a5 !important;
            opacity: 1;
        }

        #kpiPage .kpi-go-detail {
            border: 0;
            background: transparent;
            color: #0875c1;
            padding: 4px 0 0;
            font-size: 11px;
            cursor: pointer;
            text-align: left
        }

        #kpiPage .kpi-go-detail:hover {
            text-decoration: underline
        }

        #kpiPage .kpi-combined-evidence {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }

        #kpiPage .kpi-combined-evidence .remark-btn {
            display: inline-block;
            width: auto;
            flex: 0 1 auto;
            font-size: 11px;
            padding: 4px 7px;
        }

        #kpiPage #kpiZoomTable tr[data-id] {
            scroll-margin-top: 110px
        }

        #kpiWait {
            position: fixed;
            inset: 0;
            z-index: 2147483000;
            background: rgba(248, 250, 252, .76);
            display: grid;
            place-items: center
        }

        #kpiWait[hidden] {
            display: none !important
        }

        #kpiWait .wait-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 24px 38px;
            text-align: center;
            box-shadow: 0 12px 40px #20365b18;
            color: #334155
        }

        #kpiWait .wait-ring {
            width: 34px;
            height: 34px;
            border: 3px solid #e2e8f0;
            border-top-color: #2563eb;
            border-radius: 50%;
            margin: 0 auto 12px;
            animation: kpiWaitSpin .8s linear infinite
        }

        @keyframes kpiWaitSpin {
            to {
                transform: rotate(360deg)
            }
        }

        #kpiPage .kpi-top {
            position: sticky;
            top: var(--kpi-sticky-top, 70px);
            z-index: 30;
            background: #f3f4f6;
            padding: 10px 0;
            box-shadow: 0 1px 0 #dbe2ea
        }

        .kpi-mode {
            font-size: 10px;
            padding: 4px 7px;
            background: #e2e8f0;
            color: #334155;
            border-radius: 4px;
            vertical-align: middle
        }

        #kpiPage tr {
            scroll-margin-top: 150px
        }

        .kpi-save-review:not(:disabled) {
            animation: kpiReviewPulse 1.6s ease-in-out infinite
        }

        @keyframes kpiReviewPulse {

            0%,
            100% {
                box-shadow: 0 0 0 0 #28a74555
            }

            50% {
                box-shadow: 0 0 0 6px #28a74515
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .kpi-save-review {
                animation: none !important
            }
        }
    </style>
    <style>
        #kpiPage .kpi-tabs .kpi-dyno-track {
            display: none;
            flex: 1 1 0;
            min-width: 0;
            align-self: center;
            margin: 0 8px 0 12px;
            height: 42px;
            overflow: hidden
        }

        #kpiPage .kpi-tabs .kpi-dyno-track.is-running {
            display: block
        }

        #kpiPage .kpi-dyno-track canvas {
            display: block;
            width: 100%;
            height: 42px;
            image-rendering: pixelated
        }
    </style>
    <style>
        .kpi-evidence-info {
            max-width: 620px;
            margin: 0 0 12px
        }

        .kpi-evidence-info .sheet {
            width: 100%;
            min-width: 0;
            table-layout: auto
        }

        .kpi-evidence-info .sheet thead th {
            background: #e8edf3 !important;
            color: #334155 !important;
            border-color: #cbd5e1 !important
        }

        .kpi-evidence-info .sheet td {
            background: #f8fafc;
            color: #334155;
            white-space: normal
        }

        .kpi-evidence-info .sheet td:last-child {
            text-align: right;
            font-weight: 600;
            width: 30%
        }

        .kpi-evidence-heading {
            margin: 18px 0 8px;
            color: #1c3254;
            font-weight: 600
        }
    </style>
    <style>
        #kpiPage #evidenceDialog .mom-top {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
            gap: 16px;
            align-items: start;
            margin-bottom: 12px
        }

        #kpiPage #evidenceDialog .mom-top p {
            margin: 0 0 7px
        }

        #kpiPage #evidenceDialog .mom-top .kpi-evidence-info {
            max-width: none;
            margin: 0 0 7px
        }

        #kpiPage #evidenceDialog .mom-top .sheet td,
        #kpiPage #evidenceDialog .mom-top .sheet th {
            padding: 4px 7px;
            font-size: 12px;
            line-height: 1.25;
            white-space: normal
        }

        #kpiPage #evidenceDialog .mom-records .sheet {
            table-layout: fixed;
            width: 100%;
            min-width: 0
        }

        #kpiPage #evidenceDialog .mom-records .sheet th,
        #kpiPage #evidenceDialog .mom-records .sheet td {
            white-space: pre-wrap !important;
            overflow-wrap: anywhere;
            word-break: normal;
            vertical-align: top;
            padding: 6px
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(1) {
            width: 10%
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(2) {
            width: 14%
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(3) {
            width: 15%
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(4) {
            width: 35%
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(5) {
            width: 19%
        }

        #kpiPage #evidenceDialog .mom-records .sheet th:nth-child(6) {
            width: 7%
        }

        #kpiPage #evidenceDialog .mom-records .table-responsive {
            min-width: 0
        }

        @media(max-width:700px) {
            #kpiPage #evidenceDialog .mom-top {
                grid-template-columns: 1fr
            }

            #kpiPage #evidenceDialog .mom-records .sheet td,
            #kpiPage #evidenceDialog .mom-records .sheet th {
                font-size: 11px;
                padding: 4px
            }
        }
    </style>
    <style>
        #kpiPage #evidenceDialog .spk-records th {
            position: sticky;
            top: 0;
            z-index: 1
        }

        #kpiPage #evidenceDialog .ppic-records {
            min-width: 0;
            width: 100%
        }

        #kpiPage #evidenceDialog .ppic-records .sheet {
            table-layout: fixed;
            width: 100%;
            min-width: 0 !important
        }

        #kpiPage #evidenceDialog .ppic-records .sheet th,
        #kpiPage #evidenceDialog .ppic-records .sheet td {
            padding: 5px 4px;
            font-size: 11px;
            line-height: 1.3;
            white-space: nowrap !important;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0
        }

        #kpiPage #evidenceDialog .ppic-records .sheet th {
            white-space: normal !important;
            overflow-wrap: anywhere
        }

        #kpiPage #evidenceDialog .ppic-records td[title] {
            cursor: help
        }

        #kpiPage #evidenceDialog .ppic-records tfoot td {
            background: #e8edf3;
            font-weight: 700;
            white-space: normal !important;
            overflow-wrap: anywhere;
            text-align: right
        }

        #kpiPage #evidenceDialog .ppic-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            align-items: start
        }

        #kpiPage #evidenceDialog .ppic-info .kpi-evidence-info {
            max-width: none;
            margin-bottom: 8px
        }

        #kpiPage #evidenceDialog .ppic-info .sheet td,
        #kpiPage #evidenceDialog .ppic-info .sheet th {
            padding: 4px 7px;
            font-size: 12px;
            line-height: 1.25
        }

        @media(max-width:700px) {
            #kpiPage #evidenceDialog .ppic-info {
                grid-template-columns: 1fr
            }

            #kpiPage #evidenceDialog .ppic-records .sheet td,
            #kpiPage #evidenceDialog .ppic-records .sheet th {
                font-size: 10px;
                padding: 3px 2px
            }
        }

        #kpiPage #evidenceDialog .design-brief-records .sheet td {
            white-space: normal !important;
            overflow-wrap: anywhere;
        }

        #kpiPage #evidenceDialog .design-brief-records .design-answer-row[hidden],
        #kpiPage #evidenceDialog .design-brief-records .design-answer-inner[hidden] {
            display: none !important;
        }

        #kpiPage #evidenceDialog .design-answer-inner {
            background: #f6f8fb;
            padding: 7px 12px;
        }

        #kpiPage #evidenceDialog .design-answer-inner .sheet th:nth-child(2) {
            width: 62%;
        }

        #kpiPage #evidenceDialog .design-answer-inner .sheet th,
        #kpiPage #evidenceDialog .design-answer-inner .sheet td {
            white-space: normal !important;
        }
    </style>
    <div id="kpiPage" class="container-fluid py-3">
        <div class="kpi-top">
            <div>
                <h4>KPI Assessment <span
                        class="kpi-mode">{{ $canEdit || $canEditReview ? 'EDIT MODE' : 'VIEW MODE' }}</span></h4>
                <small>Employee Performance Monitoring</small>
            </div>
            <div class="kpi-actions"><a class="btn btn-sm kpi-list-link" href="{{ request()->url() }}"
                    title="View assessment history"><i class="fa fa-list" aria-hidden="true"></i> Assessment List</a>
                <button type="button" id="showRules" class="btn btn-sm btn-light">KPI Scoring Rules</button> <button
                    <?php if (!$canEdit || $canVerify): ?> hidden <?php endif; ?> id="saveKpi" class="btn btn-sm btn-primary">Save
                    Draft</button> <?php if ($canSubmitReview): ?><?php $allMonthlyVerified = collect(['containers', 'weekly', 'major'])->every(fn($key) => !empty($monthlyData['rows'][$key]['verified'])); ?><button type="button"
                    class="btn btn-sm btn-success kpi-save-review" @disabled(!$allMonthlyVerified)
                    title="{{ $allMonthlyVerified ? 'All monthly results verified' : 'Verify all three monthly results first' }}"
                    onclick="kpiSubmissionAction('submit', null, this)">Save Review</button><?php endif; ?>
            </div>
        </div>
        <form id="kpiAssessmentHeader" hidden method="GET"
            class="border p-3 my-3 bg-white d-flex flex-wrap align-items-end" style="gap:20px">
            <div class="kpi-person"><span class="kpi-avatar"><i class="fa fa-user" aria-hidden="true"></i></span>
                <div><span class="kpi-meta">EMPLOYEE</span><br><strong>{{ $employee->name }}</strong><br><span
                        class="kpi-meta">ID: {{ $employee->id }} ·
                        {{ ucfirst($kpis->pluck('period_type')->unique()->implode(', ')) }}</span></div>
            </div>
            @if (request()->boolean('readonly'))
                <input type="hidden" name="readonly" value="1">
            @endif
            <label>Start Date<br><input class="form-control" type="date" name="start_date" value="{{ $start }}"
                    required></label>
            <label>End Date<br><input class="form-control" type="date" name="end_date" value="{{ $end }}"
                    required></label>
            <button class="btn btn-sm btn-primary">Apply</button>
            <div class="kpi-overall"><span class="kpi-meta">OVERALL SCORE</span><br><strong id="overall"
                    aria-live="polite">Waiting calc…</strong><button type="button" id="showRulesSecondary" hidden>Scoring
                    Rules</button></div>
            <div class="kpi-zoom" role="group" aria-label="Table zoom"><span class="kpi-zoom-hint"
                    style="font-size:11px;color:#64748b;display:inline-flex;align-items:center;gap:5px"
                    title="Hold Ctrl and scroll, or pinch on the table"><i class="fa fa-mouse-pointer"
                        aria-hidden="true"></i> Ctrl + Scroll / Pinch to zoom</span><span>Table Zoom</span><button
                    type="button" id="kpiZoomOut" aria-label="Zoom out" title="Zoom out">−</button><output
                    id="kpiZoomValue" aria-live="polite">100%</output><button type="button" id="kpiZoomIn"
                    aria-label="Zoom in" title="Zoom in">+</button><button type="button" id="kpiZoomReset"
                    class="zoom-reset" title="Reset zoom">Reset</button></div>
        </form>
        <div id="kpiWait" hidden role="status" aria-live="polite">
            <div class="wait-card">
                <div class="wait-ring"></div>Please wait
            </div>
        </div>
        <div id="notice" role="status"></div>
        <nav class="kpi-tabs" aria-label="KPI sections"><button type="button" id="reviewTab" aria-selected="true"
                aria-controls="reviewPanel">Dashboard</button><button type="button" id="assessmentTab"
                aria-selected="false" aria-controls="assessmentPanel">KPI Assessment</button><span class="kpi-dyno-track"
                aria-hidden="true"><canvas></canvas></span></nav>
        <section id="assessmentPanel" hidden>{{-- <div class="kpi-section"><h6>3. KPI Scoring Rules</h6><div class="table-responsive"><table class="sheet"><thead><tr><th>Score</th><th>Meaning</th><th>Percentage</th><th>Payment</th><th>HRGA / OSS Instruction</th></tr></thead><tbody id="inlineRules"></tbody></table></div></div> --}}
            <div class="table-responsive" id="kpiZoomTable">
                <table class="sheet">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Checkpoint</th>
                            <th>Required evidence</th>
                            <th>KPI</th>
                            <th>Measurement</th>
                            <th style="background:#fff200;color:#b00000">Jumlah</th>
                            <th style="background:#fff200;color:#b00000">Evidence</th>
                            <th>Percentage</th>
                            <th>Remark &amp; Evidence</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $checkpointNo = 0;
                            $hasKpiRows = false;
                        @endphp
                        @foreach ($kpis as $kpi)
                            @php $displayKpiName = str_replace(["â€”", "â€“"], ["—", "–"], $kpi->name); @endphp
                            @foreach ($kpi->activeItems as $item)
                                @if ($loop->first && $hasKpiRows)
                                    <tr class="kpi-group-gap" aria-hidden="true">
                                        <td colspan="9"></td>
                                    </tr>
                                @endif
                                @php $hasKpiRows=true; @endphp
                                @php
                                    $result = $results->get($item->id);
                                    $isDesignBrief = ($sources[$item->id] ?? null) === 'design_brief';
                                    $auto =
                                        $isDesignBrief ||
                                        ($item->measurement_type === 'automatic' &&
                                            strtolower(trim($item->name)) !==
                                                'weekly update states issue, action, owner and deadline');
                                    $source = $auto ? $sources[$item->id] ?? 'other' : 'manual';
                                @endphp
                                <tr class="{{ $loop->first ? 'kpi-group-start' : '' }}" data-id="{{ $item->id }}"
                                    data-source="{{ $source }}"
                                    data-override="{{ !$isDesignBrief && !empty($result->evidence['manual_override']) ? 1 : 0 }}"
                                    data-target="{{ $source === 'mom' ? 4 : ($item->target > 0 ? $item->target : 4) }}"
                                    data-group-id="{{ $kpi->id }}" data-kpi="{{ $displayKpiName }}"
                                    data-name="{{ $item->name }}" data-required="{{ $item->required_evidence }}"
                                    data-attachments="{{ json_encode(collect($result->evidence['attachments'] ?? [])->map(fn($a) => ['id' => $a['id'], 'name' => $a['name']])->values()) }}"
                                    data-files="{{ json_encode(collect($result->evidence['attachments'] ?? [])->map(fn($f) => ['id' => $f['id'], 'name' => $f['name']])->values()) }}"
                                    data-remark="{{ $result->evidence['remark'] ?? '' }}"
                                    data-evidence="{{ $result->evidence['description'] ?? '' }}">
                                    <td>{{ ++$checkpointNo }}</td>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->required_evidence }}</td>
                                    <td>{{ $displayKpiName }}</td>
                                    <td>{{ $auto ? 'ERP' : 'Percentage' }}<small
                                            style="display:{{ $auto ? 'block' : 'none' }};font-size:10px;line-height:1.3;color:#64748b;margin-top:2px">{{ $auto ? ['mom' => 'MOM', 'harga' => 'Pengajuan Harga Sub', 'pps' => 'Passcard', 'spk' => 'SPK', 'sm' => 'Sourcing Monitoring Issue', 'design_brief' => 'Questionnaire'][$source] ?? '' : '' }}</small>
                                    </td>
                                    <td class="qty">{{ $auto ? '—' : 'Manual' }}</td>
                                    <td><button type="button"
                                            class="ev">{{ $auto ? 'ERP Evidence' : (trim((string) ($result->evidence['description'] ?? '')) !== '' ? 'View Evidence' : 'Empty Evidence') }}</button>
                                    </td>
                                    <td>
                                        <div class="score-wrap"><input class="score" type="number" min="0"
                                                max="100" step="0.01" value="{{ $result->percentage ?? '' }}"
                                                @if ($isDesignBrief) readonly @endif><span class="score-unit"
                                                aria-hidden="true">%</span></div><?php if ($auto): ?><small
                                            class="erp-score-label" hidden></small>
                                        @if (!$isDesignBrief)
                                            <button type="button" class="erp-reset"
                                                style="font-size:10px;display:none">Reset to ERP</button>
                                        @endif<?php endif; ?>
                                    </td>
                                    <td class="remark-cell"><button type="button"
                                            class="remark-btn {{ trim((string) ($result->evidence['remark'] ?? '')) !== '' ? 'has-remark' : '' }}">{{ trim((string) ($result->evidence['remark'] ?? '')) !== '' ? 'Tap here to view remark' : 'Add a remark if needed' }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section id="reviewPanel">
            <div class="kpi-section">
                <h6>{{ $employee->name }} — Monthly KPI Scorecard</h6>
                <p>Period: {{ $start }} — {{ $end }}</p>
                <h6>Review information</h6>
                <table class="sheet">
                    <tbody>
                        <tr>
                            <td>Employee</td>
                            <td>{{ $employee->name }}</td>
                        </tr>
                        <tr>
                            <td>Month under review</td>
                            <td>{{ $start }} — {{ $end }}</td>
                        </tr>
                        <tr>
                            <td>Review date</td>
                            <td><input form="monthlyForm" name="review_date" type="date" class="form-control"
                                    value="{{ $monthlyData['review_date'] ?? '' }}"></td>
                        </tr>
                        <tr>
                            <td>Prepared by OSS</td>
                            <td><select form="monthlyForm" name="prepared_by" class="form-control">
                                    <option value="">Select</option>
                                    <option value="Shendy tans" @selected(strcasecmp(trim((string) ($monthlyData['prepared_by'] ?? '')), 'Shendy tans') === 0)>Shendy tans</option>
                                </select></td>
                        </tr>
                        <tr>
                            <td>Reviewed with</td>
                            <td><select form="monthlyForm" name="reviewed_with" class="form-control">
                                    <option value="">Select</option>
                                    <option value="HBJ Tans" @selected(strcasecmp(trim((string) ($monthlyData['reviewed_with'] ?? '')), 'HBJ Tans') === 0)>HBJ Tans</option>
                                </select></td>
                        </tr>
                    </tbody>
                </table><button form="monthlyForm" id="saveMonthlyReview" type="submit" hidden
                    class="btn btn-sm btn-primary mt-2">Save Monthly Result &amp; Review</button> <span id="monthlyNotice"
                    role="status"></span>
            </div>
            <div class="kpi-section">
                <h6>1. Monthly result</h6>
                <form id="monthlyForm">
                    <table class="sheet">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Result</th>
                                <th>Status</th>
                                <th>Verified by</th>
                                <th>Comments / evidence reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (['containers' => 'Containers completed, passed QC and released for shipment', 'weekly' => 'Weekly reports submitted on time (number submitted)', 'major' => 'Major issue during the month?'] as $key => $label)
                                <?php $mr = $monthlyData['rows'][$key] ?? []; ?>
                                <tr data-monthly="{{ $key }}">
                                    <td>{{ $label }}</td>
                                    <td><?php if ($key==='major'): ?><select class="form-control monthly-result"
                                            name="monthly_rows[{{ $key }}][result]">
                                            <option value="">Select</option>
                                            <option value="yes"
                                                <?= ($mr['result'] ?? '') === 'yes' ? 'selected' : '' ?>>Yes</option>
                                            <option value="no"
                                                <?= ($mr['result'] ?? '') === 'no' ? 'selected' : '' ?>>No</option>
                                        </select><?php else: ?><input class="form-control monthly-result"
                                            type="number" min="0" max="{{ $key === 'weekly' ? 4 : 100000 }}"
                                            step="1" name="monthly_rows[{{ $key }}][result]"
                                            value="{{ $mr['result'] ?? '' }}"><?php endif; ?></td>
                                    <td class="monthly-status">—</td>
                                    <td>
                                        <div>{{ $mr['verified']['name'] ?? 'Not verified' }}</div>
                                        <small>{{ $mr['verified']['date'] ?? '' }}</small><?php if ($canVerify && empty($mr['verified'])): ?><button
                                            type="button"
                                            class="btn btn-sm btn-primary monthly-verify">Verify</button><?php endif; ?>
                                    </td>
                                    <td>
                                        <details>
                                            <summary>Remark &amp; evidence</summary>
                                            <textarea class="form-control" name="monthly_rows[{{ $key }}][remark]" maxlength="20000" rows="3"
                                                placeholder="Add a remark if needed">{{ $mr['remark'] ?? '' }}</textarea><input type="file" multiple class="form-control"
                                                name="monthly_rows[{{ $key }}][files][]"><small>Max. 3 files, 20
                                                MB each</small>
                                            @foreach ($mr['files'] ?? [] as $file)
                                                <div><a class="kpi-monthly-file"
                                                        href="{{ request()->fullUrlWithQuery(['monthly_item' => $key, 'attachment' => $file['id'], 'start_date' => $start, 'end_date' => $end]) }}">{{ $file['name'] }}</a>
                                                </div>
                                            @endforeach
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </form>
            </div>
            <div class="kpi-section">
                <h6>2. Personal KPI score</h6>
                <div class="table-responsive">
                    <table class="sheet">
                        <thead>
                            <tr>
                                <th>KPI</th>
                                <th>Percentage</th>
                                <th>Score</th>
                                <th>Payment</th>
                                <th>Verified by</th>
                                <th>Justifications / evidence reference</th>
                            </tr>
                        </thead>
                        <tbody id="groupScores"></tbody>
                    </table>
                </div>
            </div>
            <div class="kpi-section">
                <h6>4. Review and acknowledgement</h6>
                <div class="table-responsive">
                    <table class="sheet">
                        <thead>
                            <tr>
                                <th>Role</th>
                                <th>Name</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>CEO</td>
                                <td>HBJ TANS <?php if ($reviews->get('CEO')): ?><span
                                        class="good ml-2">Signed</span><?php elseif ($submission && $submission->status==='submitted' && (int)auth()->id()===($roles['CEO']??0)): ?><button type="button"
                                        class="btn btn-sm btn-primary ml-2"
                                        onclick="kpiSubmissionAction('sign', 'CEO')">Sign</button><?php endif; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <dialog id="releasedPoDialog">
            <div class="modalhead"><strong>Released NWS / NWD PO List</strong><button type="button" id="closeReleasedPo"
                    class="btn btn-sm btn-light">Close</button></div>
            <div class="modalbody" id="releasedPoContent"></div>
        </dialog>
        <dialog id="evidenceDialog">
            <div class="modalhead"><strong id="modalTitle">Evidence Detail</strong><button type="button"
                    id="closeEvidence" class="btn btn-sm btn-light">Close</button></div>
            <div class="modalbody">
                <div id="context"></div>
                <div id="formula" class="formula" hidden></div>
                <div id="erpContent"></div>
                <div id="manualContent"><label for="description">Evidence Description</label>
                    <textarea id="description" class="form-control" rows="7"></textarea><button id="applyEvidence" class="btn btn-primary mt-2">Save
                        Evidence</button>
                </div>
            </div>
        </dialog>
        <dialog id="groupEvidenceDialog">
            <div class="modalhead"><strong>Justifications / Evidence Reference</strong><button type="button"
                    id="closeGroupEvidence" class="btn btn-sm btn-light">Close</button></div>
            <div class="modalbody">
                <p id="groupEvidenceName"></p><label for="groupRemark">Remark / Justification</label>
                <textarea id="groupRemark" class="form-control" rows="5" maxlength="20000"></textarea><label for="groupFiles">Supporting attachments (max. 3 files, 20 MB
                    each)</label><input type="file" id="groupFiles" multiple class="form-control">
                <div id="groupEvidenceItems" class="attachment-list"></div><button type="button"
                    id="applyGroupEvidence" class="btn btn-primary">Apply Remark &amp; Evidence</button><small> Saved with
                    Save Draft.</small>
            </div>
        </dialog>
        <dialog id="remarkDialog">
            <div class="modalhead"><strong>Remark &amp; Evidence</strong><button type="button" id="closeRemark"
                    class="btn btn-sm btn-light">Close</button></div>
            <div class="modalbody">
                <p id="remarkContext"></p>
                <div id="remarkRule" class="rule-panel"></div><label for="remarkText">Remark</label>
                <textarea id="remarkText" class="form-control" rows="5" maxlength="20000"
                    placeholder="Enter additional remarks, if needed..."></textarea><label class="mt-3" for="remarkFiles">Supporting attachments (max. 3 files, 20
                    MB each)</label><input id="remarkFiles" type="file" multiple class="form-control">
                <div id="attachmentList" class="attachment-list"></div><small>Attachments are saved with Save
                    Draft.</small><br><button type="button" id="applyRemark" class="btn btn-primary mt-2">Apply Remark
                    &amp; Evidence</button>
            </div>
        </dialog>
        <dialog id="rulesDialog">
            <div class="modalhead"><strong>KPI Scoring Rules &amp; HRGA / OSS Instruction</strong><button type="button"
                    id="closeRules" class="btn btn-sm btn-light">Close</button></div>
            <div class="modalbody" id="rulesContent"></div>
        </dialog>
    </div>
    <style>
        .kpi-confirm {
            border: 0;
            border-radius: 14px;
            padding: 26px;
            width: min(420px, 92vw);
            text-align: center;
            box-shadow: 0 16px 60px #0003;
            color: #20365b;
            background: white
        }

        .kpi-confirm::backdrop {
            background: #17243b80
        }

        .kpi-confirm h4 {
            margin: 12px 0
        }

        .kpi-confirm p {
            color: #64748b
        }

        .kpi-confirm .actions {
            display: flex;
            justify-content: center;
            gap: 10px
        }

        .kpi-btn-spin {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: kpiBtnSpin .7s linear infinite;
            vertical-align: -2px;
            margin-right: 6px
        }

        @keyframes kpiBtnSpin {
            to {
                transform: rotate(360deg)
            }
        }

        .kpi-file {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            max-width: 100%;
            min-width: 0
        }

        .kpi-file-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 240px
        }

        .kpi-file i {
            font-size: 17px;
            flex-shrink: 0
        }
    </style>
    <dialog id="kpiConfirmDialog" class="kpi-confirm">
        <div style="font-size:36px;color:#d97706">&#9432;</div>
        <h4>Are you sure?</h4>
        <p id="kpiConfirmMessage"></p>
        <form method="dialog" class="actions"><button class="btn btn-light" value="cancel">Cancel</button><button
                id="kpiConfirmYes" class="btn btn-primary" value="yes">Confirm</button></form>
    </dialog>
    <script>
        function kpiConfirm(message, label) {
            const d = document.getElementById('kpiConfirmDialog');
            d.returnValue = 'cancel';
            document.getElementById('kpiConfirmMessage').textContent = message;
            document.getElementById('kpiConfirmYes').textContent = label;
            return new Promise(resolve => {
                d.addEventListener('close', () => resolve(d.returnValue === 'yes'), {
                    once: true
                });
                d.showModal();
            });
        }

        function kpiBusy(b, label) {
            b.disabled = true;
            b.innerHTML = '<span class="kpi-btn-spin" aria-hidden="true"></span>' + label;
        }
    </script>
    <script>
        function kpiFileLabel(el, name) {
            const ext = String(name).split('.').pop().toLowerCase();
            const types = [
                [/^(jpg|jpeg|png|webp|gif|bmp|svg|heic)$/, 'image', '#2563eb'],
                [/^(xls|xlsx|csv|ods)$/, 'excel', '#168447'],
                [/^(doc|docx|odt)$/, 'word', '#2563eb'],
                [/^(pdf)$/, 'pdf', '#dc2626'],
                [/^(ppt|pptx)$/, 'powerpoint', '#ea580c'],
                [/^(zip|rar|7z|gz)$/, 'archive', '#ca8a04'],
                [/^(txt|xml|json)$/, 'text', '#64748b']
            ];
            const t = types.find(x => x[0].test(ext));
            const i = document.createElement('i');
            i.className = 'fa fa-file-' + (t ? t[1] : '') + (t ? '-o' : 'o');
            i.style.color = t ? t[2] : '#64748b';
            i.setAttribute('aria-hidden', 'true');
            const n = document.createElement('span');
            n.className = 'kpi-file-name';
            n.textContent = name;
            el.classList.add('kpi-file');
            el.title = name;
            el.replaceChildren(i, n);
        }
    </script>
    <script>
        document.querySelectorAll('.kpi-monthly-file').forEach(a => kpiFileLabel(a, a.textContent));
    </script>
    <script>
        (function() {
            const track = document.querySelector('#kpiPage .kpi-dyno-track'),
                overall = document.getElementById('overall');
            if (!track || !overall) return;
            const canvas = track.querySelector('canvas'),
                ctx = canvas.getContext('2d');
            if (!ctx) return;
            const sources = {
                "trex": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQgAAAAvAgMAAABiRrxWAAAADFBMVEX///9TU1P39/f///+TS9URAAAAAXRSTlMAQObYZgAAAPpJREFUeF7d0jFKRkEMhdGLMM307itNLALyVmHvJuzTDMjdn72E95PGFEZSmeoU4YMMgxhskvQec8YSVFX1NhGcS5ywtbmC8khcZeKq+ZWJ4F8Sr2+ZCErjkJFEfcjAc/6/BMlfcz6xHdhRthYzIZhIHMcTVY1scUUiAphK8CMSPUbieTBhvD9Lj0vyV4wklEGzHpciKGOJoBp7XDcFs4kWxxM7Ey3iZ8JbzASAvMS7XLOJHTTvEkEZSeQl7DMuwVyCasqK5+XzQRYLUJlMbPXjFcn3m8eKBSjWZMJwvGIOvViAzCbUj1VEDoqFOEQGE3SyInJQLOQMJL4B7enP1UbLXJQAAAAASUVORK5CYII=",
                "obstacle-small": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGYAAAAjCAMAAABRlI+PAAAADFBMVEX////////39/dTU1PhglcSAAAAAXRSTlMAQObYZgAAAPNJREFUeF7tlkEKwzAMBLXr//+5iQhU7gRRQkyhZI+DhwH74jhmO+oIJBVwURljuAXagG5QqkSgBLqg3JnxJ1Cb8SmQ3o6gpO85owGlOB4m2BNKJ11BSd01owGlOHkcIAuHkz6UNpPKgozPM54dADHjJuNhZiJxdQCQgZJeBczgCAAy3yhPJvcnmdC9mZwBIsQMFV5AkzHBNknFgcKM+oyDIFcfCAoy03m+jSMIcmoVZkKqSjr1fghyahRmoKRUHYLiSI1SMlCq5CDgX6BXmKkfn+oQ0KEyyrzoy8GbXJ9xrM/YjhUZgl9nnsyTCe9rgSRdV15CwRcIEu8GGQAAAABJRU5ErkJggg==",
                "cloud": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAC4AAAAOCAQAAAD6HOaKAAAAU0lEQVR4XrWSsQkAQAgD3X9El/ELixQpJHCfdApnUCtXz7o49cgagaGPaq4rIwAP9s/C7R7UX3inJ0BDb6qWDC7ScOR/QWjRlFizuPwLtTLj+qkH6DjD2wLtikUAAAAASUVORK5CYII=",
                "horizon": "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAABLAAAAAMAgMAAAAPCKxBAAAABlBMVEX///9TU1NYzE1OAAAAAXRSTlMAQObYZgAAALJJREFUeF7t1EEKAyEMhtEvMNm7sPfJEVyY+1+ltLgYAsrQCtWhbxEhQvgxIJtSZypxa/WGshgzKdbq/UihMFMlt3o/CspEYoihIMaAb6mCvM6C+BTAeyo+wN4yykV/6pVfkdLpVyI1hh7GJ6QunUoLEQlQglNP2nkQkeF8+ei9cLxMue1qxVRfk1Ej0s6AEGWfVOk0QUtnK5Xo0Lac6wpdtnQqB6VxomPaz+dgF1PaqqmeWJlz1jYUaSIAAAAASUVORK5CYII="
            };
            const imgs = {};
            Object.keys(sources).forEach(k => {
                imgs[k] = new Image();
                imgs[k].src = sources[k];
            });
            let raf = 0,
                last = null,
                elapsed = 0,
                wasBusy = false,
                finishTimer = 0;

            function sprite(k, ...args) {
                const im = imgs[k];
                if (im.complete && im.naturalWidth) ctx.drawImage(im, ...args);
            }

            function draw(t) {
                raf = 0;
                if (!track.classList.contains('is-running') || !canvas.isConnected) return;
                const w = canvas.clientWidth,
                    h = 42,
                    dpr = window.devicePixelRatio || 1;
                if (w > 0) {
                    if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
                        canvas.width = Math.round(w * dpr);
                        canvas.height = Math.round(h * dpr);
                    }
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                    ctx.imageSmoothingEnabled = false;
                    ctx.clearRect(0, 0, w, h);
                    if (last !== null) elapsed += Math.min(t - last, 50);
                    const x = w - (elapsed * .22) % (w + 45),
                        jump = x < 85 && x > 0 ? Math.sin((85 - x) / 85 * Math.PI) * 18 : 0;
                    const frame = jump > 0 ? 0 : (Math.floor(elapsed / 83) % 2 ? 88 : 132);
                    sprite('trex', frame, 0, 44, 47, 15, 18 - jump, 22, 23.5);
                    sprite('obstacle-small', 0, 0, 17, 35, x, 24, 9, 17.5);
                    sprite('cloud', 0, 0, 46, 14, w - (elapsed * .025) % (w + 50), 5, 23, 7);
                    const offset = Math.floor(elapsed * .44) % 600;
                    for (let pos = -offset / 2; pos < w; pos += 300) sprite('horizon', 0, 0, 600, 12, pos, 36, 300, 6);
                    ctx.font = 'bold 12px Arial';
                    ctx.textAlign = 'right';
                    ctx.fillStyle = wasBusy ? '#64748b' : (overall.textContent.includes('ERP error') ? '#b45309' :
                        '#15803d');
                    ctx.fillText(wasBusy ? 'Waiting & Calculate' : (overall.textContent.includes('ERP error') ?
                        'RETRY' : 'FINISH'), w - 8, 13);
                }
                last = t;
                raf = requestAnimationFrame(draw);
            }
            const assessment = document.getElementById('assessmentTab');
            let finishing = false;

            function sync() {
                const busy = overall.getAttribute('aria-busy') === 'true';
                const active = assessment && assessment.getAttribute('aria-selected') === 'true';
                if (busy) {
                    clearTimeout(finishTimer);
                    finishing = false;
                    if (!wasBusy) {
                        elapsed = 0;
                        last = null;
                    }
                    wasBusy = true;
                } else if (wasBusy) {
                    wasBusy = false;
                    finishing = !!active;
                    clearTimeout(finishTimer);
                    if (finishing) finishTimer = setTimeout(() => {
                        finishing = false;
                        sync();
                    }, 1500);
                }
                if (!active) {
                    finishing = false;
                    clearTimeout(finishTimer);
                }
                if (active && (busy || finishing)) {
                    track.classList.add('is-running');
                    if (!raf) {
                        last = null;
                        raf = requestAnimationFrame(draw);
                    }
                } else {
                    track.classList.remove('is-running');
                    if (raf) cancelAnimationFrame(raf);
                    raf = 0;
                    last = null;
                }
            }
            const observer = new MutationObserver(sync);
            observer.observe(overall, {
                attributes: true,
                attributeFilter: ['aria-busy']
            });
            if (assessment) observer.observe(assessment, {
                attributes: true,
                attributeFilter: ['aria-selected']
            });
            sync();
        })();
    </script>
    <script>
        (() => {
            const page = document.getElementById('kpiPage'),
                rows = [...page.querySelectorAll('tr[data-id]')],
                dialog = document.getElementById('evidenceDialog'),
                erp = document.getElementById('erpContent'),
                manual = document.getElementById('manualContent'),
                desc = document.getElementById('description'),
                notice = document.getElementById('notice');
            const zoomTable = page.querySelector('#kpiZoomTable > table'),
                zoomOut = page.querySelector('#kpiZoomOut'),
                zoomIn = page.querySelector('#kpiZoomIn'),
                zoomValue = page.querySelector('#kpiZoomValue');
            let zoom = 100;
            try {
                const saved = Number(localStorage.getItem('kpi.table.zoom'));
                if (saved >= 60 && saved <= 150) zoom = saved;
            } catch (e) {}

            function applyZoom(value) {
                zoom = Math.max(60, Math.min(150, value));
                zoomTable.style.zoom = String(zoom / 100);
                zoomValue.textContent = zoom + '%';
                zoomOut.disabled = zoom <= 60;
                zoomIn.disabled = zoom >= 150;
                try {
                    localStorage.setItem('kpi.table.zoom', String(zoom));
                } catch (e) {}
            }
            zoomOut.onclick = () => applyZoom(zoom - 10);
            zoomIn.onclick = () => applyZoom(zoom + 10);
            page.querySelector('#kpiZoomReset').onclick = () => applyZoom(100);
            applyZoom(zoom);
            // Table-only zoom: Ctrl + mouse wheel / trackpad pinch.
            const zoomSurface = page.querySelector('#kpiZoomTable');
            let wheelDelta = 0,
                lastWheel = 0;
            zoomSurface.addEventListener('wheel', e => {
                if (!e.ctrlKey) return;
                e.preventDefault();
                const now = performance.now();
                if (now - lastWheel > 250) wheelDelta = 0;
                lastWheel = now;
                wheelDelta += e.deltaY * (e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? 300 : 1);
                if (Math.abs(wheelDelta) >= 12) {
                    applyZoom(zoom + (wheelDelta < 0 ? 10 : -10));
                    wheelDelta = 0;
                }
            }, {
                passive: false
            });
            // Two-finger touch pinch; ordinary single-finger scrolling is unchanged.
            let pinchDistance = 0,
                pinchZoom = 100;
            const touchDistance = e => Math.hypot(e.touches[0].clientX - e.touches[1].clientX, e.touches[0].clientY - e
                .touches[1].clientY);
            zoomSurface.addEventListener('touchstart', e => {
                if (e.touches.length === 2) {
                    pinchDistance = touchDistance(e);
                    pinchZoom = zoom;
                }
            }, {
                passive: true
            });
            zoomSurface.addEventListener('touchmove', e => {
                if (e.touches.length !== 2 || !pinchDistance) return;
                if (e.cancelable) e.preventDefault();
                applyZoom(Math.round(pinchZoom * touchDistance(e) / pinchDistance));
            }, {
                passive: false
            });
            ['touchend', 'touchcancel'].forEach(type => zoomSurface.addEventListener(type, () => {
                pinchDistance = 0;
            }, {
                passive: true
            }));

            let generation = 0;
            @php
                $savedErpSnapshotsForJs = [];
                if (!$canEdit) {
                    foreach ($results as $savedResult) {
                        $snapshotItemId = $savedResult->kpi_item_id;
                        if (!isset($sources[$snapshotItemId])) {
                            continue;
                        }
                        $snapshot = $savedResult->source_snapshot;
                        if (is_string($snapshot)) {
                            $snapshot = json_decode($snapshot, true);
                        } elseif ($snapshot instanceof \Illuminate\Support\Collection) {
                            $snapshot = $snapshot->toArray();
                        } elseif (is_object($snapshot)) {
                            $snapshot = json_decode(json_encode($snapshot), true);
                        }
                        if (is_array($snapshot) && !empty($snapshot)) {
                            $savedErpSnapshotsForJs[$snapshotItemId] = $snapshot;
                        }
                    }
                }
            @endphp
            const useSavedEvidence = <?= \Illuminate\Support\Js::from(!$canEdit)->toHtml() ?>;
            const savedErpSnapshots = {{ \Illuminate\Support\Js::from($savedErpSnapshotsForJs) }};
            const range = {
                    start_date: <?= \Illuminate\Support\Js::from($start)->toHtml() ?>,
                    end_date: <?= \Illuminate\Support\Js::from($end)->toHtml() ?>
                },
                urls = {
                    mom: <?= \Illuminate\Support\Js::from(route('kpi.getMom'))->toHtml() ?>,
                    harga: <?= \Illuminate\Support\Js::from(route('kpi.getPengajuanHarga'))->toHtml() ?>,
                    cad: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'cad']))->toHtml() ?>,
                    bom: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'bom']))->toHtml() ?>,
                    pps: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'pps']))->toHtml() ?>,
                    spk: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'spk']))->toHtml() ?>,
                    sm: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'sm']))->toHtml() ?>,
                    design_brief: <?= \Illuminate\Support\Js::from(request()->url())->toHtml() ?>
                },
                cache = new Map();
            let active = null;
            const esc = v => String(v ?? '—').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));

            function grade(v) {
                return v === '' || !Number.isFinite(Number(v)) || Number(v) < 0 || Number(v) > 100 ? 'grey' : Number(
                    v) === 100 ? 'green' : Number(v) >= 50 ? 'orange' : 'red';
            }
            const rules = {
                green: ['100% — Achieved', 'Achieved well and on time; evidence is complete.',
                    'Attach evidence and a short comment.'
                ],
                orange: ['50–99.99% — Partially achieved',
                    'Partly achieved; minor issue occurred, but it was reported early and corrected.',
                    'Write the issue, correction and completion date.'
                ],
                red: ['0–49.99% — Not achieved',
                    'Not achieved; major issue, late reporting, no follow-up, or no evidence.',
                    'Record facts, impact and required corrective action.'
                ],
                grey: ['Not assessed', 'No valid score yet.', 'Complete the assessment first.']
            };

            function ruleHtml(g) {
                return '<div class="rule-panel" data-grade="' + g + '"><strong>' + rules[g][0] + '</strong><p>' + rules[
                    g][1] + '</p><b>HRGA / OSS Instruction</b><div>' + rules[g][2] + '</div></div>';
            }
            const rulesDialog = document.getElementById('rulesDialog');
            document.getElementById('showRules').onclick = () => {
                document.getElementById('rulesContent').innerHTML = Object.keys(rules).map(ruleHtml).join('');
                rulesDialog.showModal();
            };
            document.getElementById('closeRules').onclick = () => rulesDialog.close();
            document.getElementById('showRulesSecondary').onclick = document.getElementById('showRules').onclick;
            const assessmentTab = document.getElementById('assessmentTab'),
                reviewTab = document.getElementById('reviewTab');

            function switchKpiTab(review) {
                assessmentTab.setAttribute('aria-selected', String(!review));
                reviewTab.setAttribute('aria-selected', String(review));
                document.getElementById('assessmentPanel').hidden = review;
                document.getElementById('reviewPanel').hidden = !review;
                document.getElementById('kpiAssessmentHeader').hidden = review;
            }
            const waitBox = document.getElementById('kpiWait');

            function showWait() {
                waitBox.hidden = false;
            }

            function hideWait() {
                waitBox.hidden = true;
            }

            function paintWait() {
                showWait();
                return new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            }

            function tabWait(review) {
                paintWait().then(() => {
                    try {
                        switchKpiTab(review);
                    } finally {
                        hideWait();
                    }
                });
            }
            assessmentTab.onclick = () => tabWait(false);
            reviewTab.onclick = () => tabWait(true);
            switchKpiTab(true);
            window.addEventListener('pageshow', hideWait);
            window.addEventListener('pagehide', hideWait);
            document.getElementById('kpiAssessmentHeader').addEventListener('submit', showWait);
            page.addEventListener('click', e => {
                const a = e.target.closest('a');
                if (a && a.classList.contains('kpi-list-link') && !e.ctrlKey && !e.metaKey && !e.shiftKey && e
                    .button === 0) showWait();
            });
            // Navigate to the selected KPI group without reloading or changing scores.
            document.getElementById('groupScores').addEventListener('click', e => {
                const button = e.target.closest('.kpi-go-detail');
                if (!button) return;
                const row = rows.find(r => r.dataset.groupId === button.dataset.group);
                if (!row) return;
                showWait();
                switchKpiTab(false);
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    selectKpiRow(row);
                    row.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start',
                        inline: 'nearest'
                    });
                    hideWait();
                }));
            });

            function selectKpiRow(row) {
                rows.forEach(r => r.classList.toggle('kpi-selected', r === row));
            }
            rows.forEach(r => {
                r.addEventListener('pointerdown', () => selectKpiRow(r));
                r.addEventListener('focusin', () => selectKpiRow(r));
                r.addEventListener('click', () => selectKpiRow(r));
            });
            if (document.getElementById('inlineRules')) document.getElementById('inlineRules').innerHTML = ['green',
                'orange', 'red'
            ].map((g, i) => '<tr><td data-grade="' + g + '"><b>' + esc(g[0].toUpperCase() + g.slice(1)) +
                '</b></td><td>' + esc(rules[g][1]) + '</td><td>' + ['100%', '50–99.99%', '0–49.99%'][i] +
                '</td><td>—</td><td>' + esc(rules[g][2]) + '</td></tr>').join('');
            const pending = new Map();
            @php
                $groupSavedForJs = collect($groupEvidence ?? [])
                    ->map(
                        fn($g) => [
                            'remark' => $g['remark'] ?? '',
                            'attachments' => collect($g['attachments'] ?? [])
                                ->map(
                                    fn($f) => [
                                        'id' => $f['id'],
                                        'name' => $f['name'],
                                    ],
                                )
                                ->values(),
                        ],
                    )
                    ->all();
            @endphp
            const groupSaved = {{ \Illuminate\Support\Js::from($groupSavedForJs) }};
            const groupDraft = new Map();
            const groupPending = new Map();

            function renderGroupScores() {
                const groups = new Map();
                rows.forEach(r => {
                    const k = r.dataset.groupId;
                    if (!groups.has(k)) groups.set(k, []);
                    groups.get(k).push(r);
                });
                const tbody = document.getElementById('groupScores');
                const entries = [...groups];
                if (!entries.length) {
                    tbody.innerHTML = '<tr><td colspan="6">No KPI assessment available.</td></tr>';
                    return;
                }

                const shortName = name => {
                    const match = String(name || '').match(/^KPI\s*(\d+)\b/i);
                    return match ? 'KPI ' + match[1] : String(name || 'KPI');
                };
                const firstId = entries[0][0];
                const names = entries.map(([, items]) => shortName(items[0].dataset.kpi)).join(', ');
                const fullNames = entries.map(([, items]) => items[0].dataset.kpi).join(' | ');

                // The overall header is the single source of truth for progress, score and colour.
                // Do not average the per-group percentages again (group sizes may differ).
                const overall = document.getElementById('overall');
                const percentage = overall.textContent.trim() || '—';
                const g = ['green', 'orange', 'red', 'grey'].includes(overall.dataset.grade) ?
                    overall.dataset.grade : 'grey';
                const status = g === 'grey' ?
                    (overall.getAttribute('aria-busy') === 'true' ? 'Waiting calc…' :
                        percentage.startsWith('ERP error') ? 'ERP error' : 'Not assessed') :
                    g[0].toUpperCase() + g.slice(1);

                // Keep the original group-level evidence IDs and dialogs, inside one summary cell.
                const evidenceButtons = entries.map(([gid, items]) => {
                    const name = items[0].dataset.kpi;
                    const label = shortName(name);
                    const remarks = groupDraft.get(gid) ?? groupSaved[gid]?.remark ?? '';
                    const count = (groupSaved[gid]?.attachments || []).length +
                        (groupPending.get(gid) || []).length;
                    const hasEvidence = Boolean(remarks || count);
                    return '<button type="button" class="remark-btn group-evidence' +
                        (hasEvidence ? ' has-remark' : '') + '" data-group="' + esc(gid) +
                        '" title="' + esc(name + ' — ' + (hasEvidence ? 'View remark & evidence (' + count +
                            ' files)' : 'Add remark & evidence')) + '">' + esc(label) + ' · ' +
                        (hasEvidence ? 'View (' + count + ')' : 'Add remark') + '</button>';
                }).join('');

                tbody.innerHTML = '<tr class="kpi-combined-score"><td title="' + esc(fullNames) +
                    '"><strong>' + esc(names) +
                    '</strong><br><button type="button" class="kpi-go-detail" data-group="' +
                    esc(firstId) +
                    '"><i class="fa fa-arrow-right" aria-hidden="true"></i> Go to Detail Assessment</button></td>' +
                    '<td><strong>' + esc(percentage) + '</strong></td><td data-grade="' + g + '">' + esc(status) +
                    '</td><td>—</td><td>Not verified</td><td><div class="kpi-combined-evidence">' +
                    evidenceButtons + '</div></td></tr>';
            }

            function average() {
                rows.forEach(r => {
                    const x = r.querySelector('.score');
                    x.dataset.grade = grade(x.value);
                });
                const scores = rows.map(r => r.querySelector('.score').value).filter(v => v !== '' && Number(v) >= 0 &&
                    Number(v) <= 100).map(Number);
                const overall = document.getElementById('overall'),
                    value = scores.length ? (scores.reduce((a, b) => a + b, 0) / scores.length).toFixed(2) : '';
                if (inflight.size) {
                    overall.textContent = 'Waiting calc…';
                    overall.dataset.grade = 'grey';
                    overall.style.fontSize = '13px';
                    overall.setAttribute('aria-busy', 'true');
                } else if (!useSavedEvidence && rows.some(r => urls[r.dataset.source] && !cache.has(r.dataset.id))) {
                    overall.textContent = 'ERP error • Retry';
                    overall.dataset.grade = 'grey';
                    overall.style.fontSize = '13px';
                    overall.removeAttribute('aria-busy');
                } else {
                    overall.style.fontSize = '';
                    overall.removeAttribute('aria-busy');
                    overall.textContent = value === '' ? '—' : value + '%';
                    overall.dataset.grade = grade(value);
                }
                renderGroupScores();
            }
            const inflight = new Map();
            const evidenceRequests = new Map();
            let evidenceQueue = Promise.resolve();

            function load(row) {
                if (useSavedEvidence) return Promise.resolve(applySavedEvidence(row));
                const id = row.dataset.id;
                if (inflight.has(id)) return inflight.get(id);
                const btn = row.querySelector('.ev');
                btn.textContent = 'Waiting…';
                btn.setAttribute('aria-busy', 'true');
                const task = evidenceQueue.then(() => {
                    btn.innerHTML = '<span class="spin" aria-hidden="true"></span>Memuat data…';
                    return fetchEvidence(row);
                }).catch(e => {
                    btn.textContent = 'ERP error • Retry';
                    throw e;
                }).finally(() => {
                    inflight.delete(id);
                    btn.removeAttribute('aria-busy');
                    average();
                });
                inflight.set(id, task);
                evidenceQueue = task.catch(() => {});
                average();
                return task;
            }
            async function fetchEvidence(row) {
                if (useSavedEvidence) return applySavedEvidence(row);
                const seq = generation;
                const source = row.dataset.source;
                if (!urls[source]) return;
                const url = new URL(urls[source], location.origin);
                Object.entries({
                    ...range,
                    target: row.dataset.target
                }).forEach(([k, v]) => url.searchParams.set(k, v));
                if (source === 'design_brief') {
                    url.searchParams.set('questionnaire_evidence', 'design_brief');
                    url.searchParams.set('item_id', row.dataset.id);
                    if (<?= \Illuminate\Support\Js::from(!$canEdit)->toHtml() ?>) url.searchParams.set('readonly',
                        '1');
                }
                const requestKey = url.toString();
                if (!evidenceRequests.has(requestKey)) {
                    const task = fetch(url, {
                        headers: {
                            Accept: 'application/json'
                        }
                    }).then(response => {
                        if (!response.ok) throw Error('HTTP ' + response.status);
                        return response.json();
                    }).finally(() => evidenceRequests.delete(requestKey));
                    evidenceRequests.set(requestKey, task);
                }
                const data = await evidenceRequests.get(requestKey);
                if (seq !== generation) return null;
                cache.set(row.dataset.id, data);
                row.querySelector('.qty').textContent = source === 'mom' ? data.total + ' / ' + (data.target ?? 4) :
                    (['cad', 'bom', 'spk', 'sm'].includes(source) ? data.actual + ' / ' + data.total : data.total);
                if (<?= \Illuminate\Support\Js::from($canEdit)->toHtml() ?> && row.dataset.override !== '1' && !(
                        source === 'design_brief' && data.available === false)) row.querySelector('.score').value =
                    data.percentage ?? '';
                refreshOverride(row);
                row.querySelector('.ev').textContent = source === 'design_brief' && data.available === false ?
                    'Questionnaire unavailable • View evidence' : data.total + ' records • View evidence';
                average();
                return data;
            }

            function table(headers, body) {
                return '<div class="table-responsive"><table class="sheet"><thead><tr>' + headers.map(h => '<th>' + esc(
                        h) + '</th>').join('') + '</tr></thead><tbody>' + (body.length ? body.join('') :
                        '<tr><td colspan="' + headers.length + '">Tidak ada data pada periode ini.</td></tr>') +
                    '</tbody></table></div>';
            }
            const cells = values => '<tr>' + values.map(v => '<td>' + esc(v) + '</td>').join('') + '</tr>';

            function kpiInfoTable(title, rows) {
                return '<div class="kpi-evidence-info"><table class="sheet"><thead><tr><th colspan="2">' + esc(title) +
                    '</th></tr></thead><tbody>' + rows.map(([label, value]) => '<tr><td>' + esc(label) + '</td><td>' +
                        esc(value) + '</td></tr>').join('') + '</tbody></table></div>';
            }

            function render(data, source) {
                const formula = document.getElementById('formula');
                const f = {
                    mom: `MOM count / monthly target × 100% = ${data.total} / ${data.target ?? 4} × 100% (max. 100%)`,
                    harga: `Sum of submission scores / ${data.eligible}. Deadline 2 days. No update = 0%. Invalid dates excluded.`,
                    cad: `${data.actual} / ${data.total} × 100% (checklist CAD / total NWS/NWD released items).`,
                    bom: `${data.actual} / ${data.total} × 100% (checklist BOM / total NWS/NWD released items).`,
                    pps: `Average = ${data.total_points ?? 0} / ${data.total} (Passcard date; no target). Approval required.`,
                    spk: `Weighted incoming / SPK QTY × 100%, score tier (minimum 25% if any incoming). Average = ${data.total_points ?? 0} / ${data.eligible}. Deadline + ${data.tolerance_days ?? 7} days = 100%. Full SPK stops at completion date. On Progress and invalid excluded.`,
                    sm: `Jumlah score issue / ${data.total}. Open/Following dengan komentar Director = 75%, Done dengan komentar = 100%, tanpa komentar = 0%. Draft tidak dihitung.`,
                    design_brief: `Sum of questionnaire results / evaluated submissions = ${data.total_points ?? 0} / ${data.actual ?? 0}. Each respondent/month has equal weight.`
                };
                formula.hidden = false;
                formula.textContent = 'Rumus: ' + (f[source] || '—') + ' | Score: ' + (data.percentage == null ? 'N/A' :
                    data.percentage + '%');
                if (source === 'design_brief') {
                    // Names and questions originate from the questionnaire database; escape all values.
                    const rs = data.rows || [];
                    const pct = v => v == null ? 'N/A' : Number(v).toFixed(2) + '%';
                    const averageScore = pct(data.percentage);
                    const evaluated = data.actual ?? rs.filter(r => r.score != null).length;
                    const answerTable = (r) => table(['No', 'Question', 'Rating (1–5)', 'Score'],
                        (r.answers || []).map((a, j) =>
                            cells([j + 1, a.question, a.rating, pct(a.percentage)])
                        ));
                    const records = '<div class="ppic-records design-brief-records"><table class="sheet">' +
                        '<colgroup><col style="width:6%"><col style="width:28%"><col style="width:28%"><col style="width:23%"><col style="width:15%"></colgroup>' +
                        '<thead><tr>' + ['No', 'User', 'Submission Questionnaire', 'View Answer', 'Result']
                        .map(h => '<th>' + esc(h) + '</th>').join('') + '</tr></thead><tbody>' +
                        (rs.length ? rs.map((r, i) =>
                                '<tr><td>' + (i + 1) + '</td><td>' + esc(r.user) + '</td><td>' + esc(r.submission) +
                                '<br><small>' + esc(r.period) +
                                '</small></td><td><button type="button" class="btn btn-sm btn-outline-primary design-answer-toggle" data-answer-index="' +
                                i + '" aria-expanded="false" aria-controls="design-answer-' + i + '">View answer (' +
                                esc(r.count) + ')</button></td><td data-grade="' + grade(r.score == null ? '' : r
                                .score) + '"><b>' +
                                esc(pct(r.score)) + '</b></td></tr>' +
                                '<tr class="design-answer-row" id="design-answer-' + i + '" hidden><td colspan="5">' +
                                '<div class="design-answer-inner" hidden></div></td></tr>'
                            ).join('') : '<tr><td colspan="5">' + (data.available === false ?
                                'Questionnaire answer table is not available.' : 'No submissions in this KPI period.') +
                            '</td></tr>') +
                        '</tbody><tfoot><tr><td colspan="4">Total Score (SUM): ' + esc(data.total_points ?? 0) +
                        ' / Total Evaluated Submissions: ' + esc(evaluated) + ' = Average Score</td><td><b>' +
                        esc(averageScore) + '</b></td></tr></tfoot></table></div>';

                    erp.innerHTML =
                        '<p><b>Source data by: KPI Questionnaire — Design brief</b><br><small>Assessment range: ' +
                        esc(data.start_date) + ' – ' + esc(data.end_date) + (data.is_snapshot ?
                            ' · Saved assessment snapshot' : '') +
                        '</small></p><div class="ppic-info">' +
                        kpiInfoTable('Scoring Information', [
                            ['Rating 1 — Very Poor', '20%'],
                            ['Rating 2 — Poor', '40%'],
                            ['Rating 3 — Fair', '60%'],
                            ['Rating 4 — Good', '80%'],
                            ['Rating 5 — Excellent', '100%'],
                            ['Result per submission', 'Sum of answer scores / number of answers'],
                            ['Final KPI', 'Sum of submission results / evaluated submissions'],
                            ['No submission', 'Not assessed']
                        ]) + kpiInfoTable('Result Summary', [
                            ['KPI period', String(data.period_start ?? '—').slice(0, 7) + ' – ' + String(data
                                .period_end ?? '—').slice(0, 7)],
                            ['Submitted questionnaires', data.total ?? 0],
                            ['Invalid submissions excluded', data.invalid ?? 0],
                            ['Evaluated submissions', evaluated],
                            ['Total Score (SUM)', data.total_points ?? 0],
                            ['Average Score', averageScore]
                        ]) + '</div><h6 class="kpi-evidence-heading">Questionnaire Evidence Records</h6>' + records;
                    erp.querySelectorAll('.design-answer-toggle').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const i = Number(btn.dataset.answerIndex);
                            const detail = document.getElementById('design-answer-' + i);
                            if (!detail || !rs[i]) return;
                            const opened = btn.getAttribute('aria-expanded') === 'true';
                            const inner = detail.querySelector('.design-answer-inner');
                            if (!opened && !inner.innerHTML) inner.innerHTML = answerTable(rs[i]);
                            detail.hidden = opened;
                            inner.hidden = opened;
                            btn.setAttribute('aria-expanded', String(!opened));
                            btn.textContent = (opened ? 'View answer' : 'Hide answer') + ' (' + rs[i]
                                .count + ')';
                        });
                    });
                    return;
                }
                if (source === 'sm') {
                    const td = v => '<td style="white-space:pre-wrap;overflow-wrap:anywhere">' + esc(v) + '</td>';
                    erp.innerHTML = '<div class="summary">' + [
                            ['Total Issue', data.total],
                            ['Director Follow-up', data.actual],
                            ['Closed', data.closed],
                            ['Score', data.percentage == null ? 'N/A' : data.percentage + '%']
                        ].map(([k, v]) => '<span>' + esc(k) + ': <b>' + esc(v) + '</b></span>').join('') +
                        '<a class="btn btn-sm btn-primary" target="_blank" rel="noopener noreferrer" href="' + esc(data
                            .href) + '">Go to SM</a></div>' + table(['No', 'Date', 'PPIC / Writer', 'Title',
                            'Director Comments', 'Status', 'Score'
                        ], data.rows.map((r, i) => '<tr>' + [i + 1, r.date, r.reporter, r.problem, r
                                .director_comment || 'No director comment'
                            ].map(td).join('') + '<td class="' + (r.status === 'done' ? 'good' : 'spk-progress') +
                            '">' + esc(({
                                done: 'Closed',
                                open: 'Open',
                                following: 'Following'
                            })[r.status]) + '</td><td class="' + (r.score === 100 ? 'good' : r.score === 0 ?
                                'late' : 'spk-progress') + '">' + esc(r.score) + '%</td></tr>'));
                    return;
                }
                if (source === 'spk') {
                    const dateKey = v => {
                        const m = String(v ?? '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
                        return m ? m[3] + m[2] + m[1] : '99999999';
                    };
                    const rs = (data.rows || []).filter(r => r.status !== 'pending').sort((a, b) => dateKey(a.received)
                            .localeCompare(dateKey(b.received)) || Number(a.id) - Number(b.id)),
                        headers = ['No', 'No SPK', 'PO', 'Supplier', 'Kategori', 'Tgl Terima', 'Deadline', 'Qty SPK',
                            'Qty IN', 'Sisa', 'Last IN', 'Status', 'Bobot'
                        ];
                    const widths = [3, 10, 7, 10, 7, 9, 9, 5, 5, 4, 10, 14, 7];
                    const td = (v, c = '') => '<td class="' + c + '" title="' + esc(v) + '">' + esc(v) + '</td>';
                    const pct = v => v == null ? 'N/A' : v + '%';
                    const avg = pct(data.percentage);
                    const lastIn = r => {
                        const date = r.completed_date || r.last_incoming_date || '—';
                        const hint = r.completed_date ? 'Full incoming: ' + r.completed_date :
                            (r.last_incoming_date ? 'Last credited incoming: ' + r.last_incoming_date +
                                ' (not full)' : 'No credited incoming');
                        return '<td title="' + esc(hint) + '">' + esc(date) + '</td>';
                    };
                    formula.hidden = true;
                    const records = '<div class="ppic-records spk-records"><table class="sheet"><colgroup>' + widths
                        .map(w => '<col style="width:' + w + '%">').join('') + '</colgroup><thead><tr>' + headers.map(
                            h => '<th>' + esc(h) + '</th>').join('') + '</tr></thead><tbody>' + (rs.length ? rs.map((r,
                                    i) => '<tr>' + td(i + 1) + '<td title="' + esc(r.no_spk) +
                                '"><a target="_blank" rel="noopener noreferrer" href="' + esc(r.href) + '">' + esc(r
                                    .no_spk) + '</a></td>' + [r.po, r.supplier, r.kategori, r.received, r.deadline, r
                                    .qty, r.qty_in, r.remaining
                                ].map(v => td(v)).join('') + lastIn(r) + td(({
                                        completed: 'On-time',
                                        late: 'Late ' + r.late_days + ' days',
                                        pending: 'On Progress',
                                        invalid: 'Invalid'
                                    })[r.status] ?? r.status, r.status === 'completed' ? 'good' : r.status === 'late' ?
                                    'late' : 'spk-progress') + '<td title="' + esc(r.raw_score == null ? pct(r.score) :
                                    'Weighted incoming before tier: ' + pct(r.raw_score)) + '">' + esc(pct(r.score)) +
                                '</td></tr>').join('') :
                            '<tr><td colspan="13">No SPK in selected period.</td></tr>') +
                        '</tbody><tfoot><tr><td colspan="13">Total Bobot (SUM): ' + esc(data.total_points ?? 0) +
                        ' / Evaluated SPK: ' + esc(data.eligible) + ' = ' + esc(avg) +
                        '</td></tr></tfoot></table></div>';
                    erp.innerHTML =
                        '<p><b>Source data by: SPK &amp; Production Timeline Incoming</b></p><div class="ppic-info">' +
                        kpiInfoTable('Scoring Information', [
                            ['Incoming on-time (by deadline)', '100%'],
                            ['Late 1–7 days (Tolerance)', '100%'],
                            ['Late 8–14 days', '75%'],
                            ['Late 15–21 days', '50%'],
                            ['Late 22 days or more', '25%'],
                            ['Outstanding QTY / No incoming', '0%'],
                            ['On Progress / Invalid Date', 'Excluded'],
                            ['Raw score', 'Weighted Incoming QTY / SPK QTY × 100%'],
                            ['Bobot per SPK', '0 / 25 / 50 / 75 / 100% (min. 25% if any incoming)'],
                            ['Late days', 'Until full incoming; otherwise today'],
                            ['Final KPI', 'Total Bobot / Evaluated SPK']
                        ]) + kpiInfoTable('Result Summary', [
                            ['Incoming as of', data.incoming_as_of ?? '—'],
                            ['Total SPK', data.total],
                            ['On-time', data.actual],
                            ['Late', data.late],
                            ['Invalid Date', data.invalid],
                            ['Evaluated SPK', data.eligible],
                            ['Total Bobot (SUM)', data.total_points ?? 0],
                            ['Average Score', avg]
                        ]) + '</div>' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin:12px 0 8px"><h6 style="margin:0">SPK Evidence Records</h6><a class="btn btn-sm btn-outline-primary" href="{{ url('/spk') }}" target="_blank" rel="noopener noreferrer">Go to SPK ↗</a></div>' +
                        records;
                    return;
                }
                if (['cad', 'bom'].includes(source)) {
                    const td = v => '<td>' + esc(v) + '</td>';
                    const article = r => r.article_code && r.article_code !== '-' ? '<a href="' + esc(r.href) +
                        '" target="_blank" rel="noopener noreferrer">' + esc(r.article_code) + '</a>' : '—';
                    erp.innerHTML = '<p><b>Total NWS/NWD PO Released ' + esc(data.start_date) + ' – ' + esc(data
                            .end_date) +
                        ': <button type="button" id="openReleasedPo" class="btn btn-sm btn-outline-primary">' + esc(data
                            .po_count) + ' PO</button> (' + esc(data.total) + ' items)</b></p><div class="summary">' + [
                            ['Complete', data.actual],
                            ['Incomplete', data.total - data.actual],
                            ['Score', data.percentage == null ? 'Not assessed' : data.percentage + '%']
                        ].map(([k, v]) => '<span>' + esc(k) + ': <b>' + esc(v) + '</b></span>').join('') + '</div>' +
                        table(['Release Date', 'No PO', 'Article Code', 'Product Name', 'Card Date', 'Status'], data
                            .rows.map(r => '<tr>' + td(r.date) + td(r.po) + '<td>' + article(r) + '</td>' + td(r
                                .product_name) + td(r.card_date || '—') + '<td class="' + (r.complete ? 'good' : r
                                .has_card ? 'spk-progress' : 'late') + '">' + (r.complete ? '✓ Complete' : r
                                .has_card ? 'Incomplete' : 'No Pass Card') + '</td></tr>'));
                    document.getElementById('openReleasedPo').onclick = () => {
                        const list = data.po_list || [];
                        document.getElementById('releasedPoContent').innerHTML = '<p><b>Period: ' + esc(data
                                .start_date) + ' – ' + esc(data.end_date) + '</b> | ' + esc(data.po_count) +
                            ' PO | ' + esc(data.total) + ' items</p>' + list.map(p =>
                                '<details open style="margin-bottom:12px;border:1px solid #ccd5df;padding:8px"><summary style="cursor:pointer;font-weight:600">' +
                                esc(p.po) + ' — ' + esc(p.date) + ' (' + esc(p.items.length) + ' items; ' + esc(p
                                    .raw_count) + ' detail rows)</summary>' + table(['No', 'NW Code',
                                    'Article Code', 'Product Name'
                                ], p.items.map((r, i) => cells([i + 1, r.nw_code || '—', r.article_code || '—',
                                    r.product_name || '—'
                                ]))) + '</details>').join('');
                        document.getElementById('releasedPoDialog').showModal();
                    };
                    return;
                }
                if (source === 'pps') {
                    const rs = data.rows || [],
                        headers = ['No', 'Article Code', 'No PO', 'Tanggal', 'Approved', 'Sign Date', 'Comment Mr Ley',
                            'BOM', 'CAD', 'Master Sample', 'Score'
                        ];
                    const td = (v, c = '') => '<td class="' + c + '" title="' + esc(v) + '">' + esc(v) + '</td>';
                    const flag = v => td(v ? '✓ Yes' : '✗ No', v ? 'good' : 'late');
                    const widths = [4, 12, 10, 10, 8, 10, 20, 5, 5, 9, 7];
                    const avg = data.percentage == null ? 'N/A' : data.percentage + '%';
                    const records = '<div class="ppic-records"><table class="sheet"><colgroup>' + widths.map(w =>
                            '<col style="width:' + w + '%">').join('') + '</colgroup><thead><tr>' + headers.map(h =>
                            '<th>' + esc(h) + '</th>').join('') + '</tr></thead><tbody>' + (rs.length ? rs.map((r, i) =>
                                '<tr>' + [i + 1, r.article_code, r.po, r.date].map(v => td(v)).join('') + flag(r
                                    .approved) + td(r.sign_date) + td(r.comment) + flag(r.bom) + flag(r.cad) + flag(r
                                    .master_sample) + td(r.score + '%', r.score === 100 ? 'good' : r.score === 0 ?
                                    'late' : '') + '</tr>').join('') :
                            '<tr><td colspan="11">No Passcard in selected period.</td></tr>') +
                        '</tbody><tfoot><tr><td colspan="11">Total Score (Sum): ' + esc(data.total_points) +
                        ' / Total Rows: ' + esc(data.total) + ' = ' + esc(avg) + '</td></tr></tfoot></table></div>';
                    erp.innerHTML =
                        '<div class="mom-top"><div class="mom-context"></div><div><p><b>Source data by: Passcard</b> · Card date · No target</p>' +
                        kpiInfoTable('Scoring Information', [
                            ['Not approved', '0%'],
                            ['Approved', '25%'],
                            ['BOM (if approved)', '+25%'],
                            ['CAD (if approved)', '+25%'],
                            ['Master Sample (if approved)', '+25%']
                        ]) + kpiInfoTable('Result Summary', [
                            ['Total Passcards', data.total],
                            ['Approved', data.actual],
                            ['Not approved', data.total - data.actual],
                            ['Fully complete', data.complete],
                            ['Total Score', data.total_points],
                            ['Average Score', avg]
                        ]) + '</div></div>' + (data.comment_available === false ?
                            '<p>Comment column not identified in Passcard schema.</p>' : '') +
                        '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0 8px"><h6 class="kpi-evidence-heading" style="margin:0">Passcard Evidence Records</h6><a class="btn btn-sm btn-outline-primary" href="{{ route('pass-card.index') }}" target="_blank" rel="noopener noreferrer">Go to Passcard ↗</a></div>' +
                        records;
                    erp.querySelector('.mom-context').append(document.getElementById('context'), formula);
                    return;
                }
                if (source === 'mom') {
                    erp.innerHTML =
                        '<div class="mom-top"><div class="mom-context"></div><div><p><b>Source data by: Minute of Meeting</b><br><small>' +
                        esc(data.scope || 'MOM with Mr Ley / Stanley / Stanley Tans') + ' · Monthly target: ' + esc(data
                            .target ?? 4) + ' MOM</small></p>' +
                        kpiInfoTable('Scoring Information', [
                            ['4 MOM or more', '100%'],
                            ['3 MOM', '75%'],
                            ['2 MOM', '50%'],
                            ['1 MOM', '25%'],
                            ['0 MOM', '0%'],
                            ['Not listed as target attendee', 'Excluded']
                        ]) + kpiInfoTable('Result Summary', [
                            ['Total MOM', data.total],
                            ['Monthly Target', data.target ?? 4],
                            ['Calculation', data.total + ' / ' + (data.target ?? 4) + ' × 100% (max. 100%)'],
                            ['Final score', data.percentage == null ? 'N/A' : data.percentage + '%']
                        ]) +
                        '</div></div><div class="mom-records"><h6 class="kpi-evidence-heading">MOM Evidence Records</h6>' +
                        table(['Date', 'Subject', 'Attendees', 'Description / Uraian', 'Notes', 'Points*'], data.rows
                            .map(
                                r => cells([r.date, r.subject, r.attendees, (r.discussion || []).map(d => d.description)
                                    .join(' | '), (r.discussion || []).map(d => d.notes).join(' | '), r.score + '%'
                                ]))) +
                        '<small>*25 points per eligible MOM; final score is capped at 100%.</small></div>';
                    const context = document.getElementById('context');
                    erp.querySelector('.mom-context').append(context, formula);
                    return;
                }
                const status = r => ({
                    on_time: 'On-time',
                    late: 'Late ' + r.late_days + ' day(s)',
                    overdue: 'Overdue ' + r.late_days + ' day(s)',
                    pending: 'Pending',
                    invalid: 'Invalid date'
                } [r.status] ?? r.status);
                const ppicRows = data.rows || [];
                const eligibleRows = ppicRows.filter(r => r.status !== 'invalid');
                const sum = eligibleRows.reduce((n, r) => n + Number(r.score || 0), 0);
                const averageScore = eligibleRows.length ? (sum / eligibleRows.length).toFixed(2) + '%' : 'N/A';
                const td = (v, cls = '') => '<td class="' + cls + '" title="' + esc(v) + '">' + esc(v) + '</td>';
                const headers = ['No', 'Date PPIC', 'Deadline', 'Director Date', 'Status', 'PO', 'Article Code',
                    'Jenis pekerjaan', 'Deal', 'Director Remark', 'Score'
                ];
                const widths = [4, 9, 9, 9, 10, 9, 9, 12, 6, 17, 6];
                const records = '<div class="ppic-records"><table class="sheet"><colgroup>' + widths.map(w =>
                        '<col style="width:' + w + '%">').join('') + '</colgroup><thead><tr>' + headers.map(h =>
                        '<th title="' + esc(h) + '">' + esc(h) + '</th>').join('') + '</tr></thead><tbody>' + (ppicRows
                        .length ? ppicRows.map((r, i) => '<tr>' + [i + 1, r.ppic_date, r.deadline, r.directur_date].map(
                            v => td(v)).join('') + td(status(r), r.status === 'on_time' ? 'good' : ['late',
                            'overdue'
                        ].includes(r.status) ? 'late' : '') + [r.po, r.article_code, r.jenis_pekerjaan].map(v => td(
                            v)).join('') + td(r.deal ? '✓ True' : 'False', r.deal ? 'good' : '') + td(r
                            .director_remark) + td(r.score + '%') + '</tr>').join('') :
                        '<tr><td colspan="11">Tidak ada data pada periode ini.</td></tr>') +
                    '</tbody><tfoot><tr><td colspan="11">Total Score (Sum): ' + esc(sum) + ' / Total Rows: ' + esc(
                        eligibleRows.length) + ' = ' + esc(averageScore) + (eligibleRows.length !== ppicRows.length ?
                        ' · ' + esc(ppicRows.length - eligibleRows.length) + ' invalid rows excluded' : '') +
                    '</td></tr></tfoot></table></div>';
                erp.innerHTML =
                    '<p><b>Source data: Pengajuan Harga Subkon (Submission PPIC)</b></p><div class="ppic-info">' +
                    kpiInfoTable('Scoring Information', [
                        ['On-time', '100%'],
                        ['Late 1 day', '75%'],
                        ['Late 2 days', '50%'],
                        ['Late 3 days', '25%'],
                        ['Late 4 days or more', '0%'],
                        ['Not updated', '0%']
                    ]) + kpiInfoTable('Result Summary', [
                        ['Total', data.total],
                        ['On-time', data.on_time],
                        ['Late', data.late],
                        ['Overdue', data.overdue],
                        ['Pending', data.pending],
                        ['Invalid', data.invalid],
                        ['Deal', data.deal],
                        ['Score', data.percentage == null ? 'N/A' : data.percentage + '%']
                    ]) + '</div><h6 class="kpi-evidence-heading">Submission Evidence Records</h6>' + records;
            }

            function savedPercent(value) {
                if (value == null || value === '' || !Number.isFinite(Number(value))) return '—';
                return Number(value).toFixed(2) + '%';
            }

            function applySavedEvidence(row) {
                const snapshot = savedErpSnapshots[row.dataset.id];
                const data = snapshot && typeof snapshot === 'object' && !Array.isArray(snapshot) &&
                    Object.keys(snapshot).length ? snapshot : null;
                const btn = row.querySelector('.ev');
                const qty = row.querySelector('.qty');
                if (data) {
                    cache.set(row.dataset.id, data);
                    const source = row.dataset.source;
                    qty.textContent = data.total == null ? '—' : source === 'mom' ?
                        data.total + ' / ' + (data.target ?? 4) :
                        ['cad', 'bom', 'spk', 'sm'].includes(source) && data.actual != null ?
                        data.actual + ' / ' + data.total : data.total;
                    btn.textContent = data.total == null ? 'View saved evidence' : data.total +
                        ' records • View saved evidence';
                } else {
                    // A legacy assessment without an ERP snapshot can still have a valid saved score.
                    // Never request current ERP data to represent historical evidence.
                    qty.textContent = '—';
                    btn.textContent = 'No saved ERP evidence';
                }
                refreshOverride(row);
                return data;
            }

            function renderLegacySnapshot(data) {
                const ctx = document.getElementById('context');
                const formula = document.getElementById('formula');
                erp.before(ctx, formula);
                const rs = Array.isArray(data.rows) ? data.rows : (Array.isArray(data.data) ? data.data : []);
                const format = value => value != null && typeof value === 'object' ? JSON.stringify(value) : value;
                const labels = [...new Set(rs.flatMap(r => r && typeof r === 'object' ? Object.keys(r) : []))];
                const summary = [
                    ['ERP snapshot result', savedPercent(data.percentage)],
                    ['Total records', data.total ?? rs.length],
                    ['Historical scoring', 'Original saved data; not recalculated']
                ];
                if (data.target != null) summary.push(['Saved target', data.target]);
                if (data.tolerance_days != null) summary.push(['Saved tolerance (days)', data.tolerance_days]);
                erp.innerHTML = kpiInfoTable('Saved ERP Evidence', summary) +
                    '<h6 class="kpi-evidence-heading">Saved evidence records</h6>' +
                    (labels.length ? table(['No', ...labels.map(k => k.replace(/_/g, ' '))],
                            rs.map((r, i) => cells([i + 1, ...labels.map(k => format(r?.[k]))]))) :
                        '<p>No record detail is stored in this snapshot.</p>');
            }

            function renderSavedEvidence(data, source, row) {
                const formula = document.getElementById('formula');
                const saved = row.querySelector('.score').value;
                const manualOverride = row.dataset.override === '1';
                if (!data) {
                    formula.hidden = false;
                    formula.textContent = 'Saved KPI result: ' + savedPercent(saved);
                    erp.textContent =
                        'No ERP evidence snapshot was saved for this assessment. The saved KPI result has not been changed.';
                    return;
                }

                // Older rule versions may not match the current explanatory tables.
                const historicalMom = source === 'mom' && (
                    data.total == null || data.target == null || Number(data.target) !== 4 ||
                    (data.percentage != null && Math.abs(Number(data.percentage) -
                        Math.min(100, Number(data.total) / Number(data.target) * 100)) > 0.011)
                );
                const historicalSpk = source === 'spk' && Number(data.tolerance_days) !== 7;
                try {
                    if (historicalMom || historicalSpk || !Array.isArray(data.rows)) renderLegacySnapshot(data);
                    else render({
                        ...data,
                        is_snapshot: true
                    }, source);
                } catch (e) {
                    renderLegacySnapshot(data);
                }

                // Always identify the persisted final score; manual overrides and legacy
                // differences are not silently rewritten to match the raw ERP score.
                const savedText = savedPercent(saved);
                const erpText = savedPercent(data.percentage);
                const differs = savedText !== erpText;
                const note = document.createElement('div');
                note.className = 'border p-2 mb-2';
                note.textContent = 'Saved assessment snapshot • Final KPI: ' + savedText +
                    (manualOverride ? ' (manual override)' : '') +
                    (differs ? ' • Original ERP snapshot: ' + erpText :
                        ' • No live ERP recalculation');
                erp.prepend(note);
                formula.hidden = false;
                formula.textContent = 'Saved KPI: ' + savedText +
                    (differs ? ' | Original ERP snapshot: ' + erpText : ' | Saved ERP evidence');
            }

            function refreshOverride(row) {
                const label = row.querySelector('.erp-score-label'),
                    reset = row.querySelector('.erp-reset');
                if (!label) return;
                const isManual = row.dataset.override === '1';

                // The score input is the only percentage shown in the assessment table.
                // A different raw ERP value is available in View Evidence, never under the input.
                label.textContent = isManual ? 'Manual override' : '';
                label.hidden = !isManual;
                label.style.display = isManual ? 'block' : 'none';
                if (reset) reset.style.display = !useSavedEvidence && isManual ? 'inline-block' : 'none';
            }
            rows.forEach(row => {
                refreshOverride(row);
                const reset = row.querySelector('.erp-reset');
                if (reset) reset.onclick = () => {
                    row.dataset.override = '0';
                    row.querySelector('.score').value = cache.get(row.dataset.id)?.percentage ?? '';
                    refreshOverride(row);
                    average();
                };
                row.querySelector('.score').addEventListener('input', () => {
                    if (reset) {
                        row.dataset.override = '1';
                        refreshOverride(row);
                    }
                    average();
                });
                if (useSavedEvidence && row.dataset.source !== 'manual') {
                    applySavedEvidence(row);
                } else if (urls[row.dataset.source]) load(row).catch(() => {
                    row.querySelector('.ev').textContent = 'ERP error • Retry';
                    average();
                });
                row.querySelector('.ev').addEventListener('click', async () => {
                    active = row;
                    const contextNode = document.getElementById('context'),
                        formulaNode = document.getElementById('formula');
                    erp.before(contextNode, formulaNode);
                    formulaNode.hidden = true;
                    const source = row.dataset.source;
                    document.getElementById('modalTitle').textContent = source === 'manual' ?
                        'Evidence Detail' : 'ERP Evidence Detail';
                    document.getElementById('context').innerHTML = '<p><b>' + esc(row.dataset.kpi) +
                        '</b><br>' + esc(row.dataset.name) +
                        '</p><p class="border p-2">Required evidence: ' + esc(row.dataset
                            .required) + '</p>';
                    manual.hidden = source !== 'manual';
                    erp.hidden = source === 'manual';
                    desc.value = row.dataset.evidence;
                    erp.innerHTML = '<span class="spin"></span>Memuat data…';
                    dialog.showModal();
                    if (source === 'manual') {
                        const f = document.getElementById('formula');
                        f.hidden = false;
                        f.textContent =
                            'Penilaian manual: isi evidence dan percentage 0–100 berdasarkan evaluasi.';
                        return;
                    }
                    if (useSavedEvidence) {
                        renderSavedEvidence(cache.get(row.dataset.id) ?? null, source, row);
                        return;
                    }
                    if (!urls[source]) {
                        erp.textContent = 'ERP source belum diintegrasikan.';
                        return;
                    }
                    try {
                        const data = cache.get(row.dataset.id) ?? await load(row);
                        if (data && active === row && dialog.open) {
                            render(data, source);
                            if (row.dataset.override === '1') {
                                const notice = document.createElement('div');
                                notice.className = 'border p-2 mb-2';
                                notice.textContent = 'Manual override • Final KPI: ' +
                                    savedPercent(row.querySelector('.score').value) +
                                    ' • ERP reference: ' + savedPercent(data.percentage);
                                erp.prepend(notice);
                            }
                        }
                    } catch (e) {
                        if (active === row && dialog.open) erp.textContent = e.message;
                    }
                });
            });
            average();
            const rd = document.getElementById('remarkDialog'),
                rt = document.getElementById('remarkText'),
                rf = document.getElementById('remarkFiles'),
                al = document.getElementById('attachmentList');
            let remarkRow = null,
                working = [];

            function existing(r) {
                return JSON.parse(r.dataset.files || '[]');
            }

            function refreshRemark(r) {
                const has = Boolean(r.dataset.remark.trim() || existing(r).length || (pending.get(r.dataset.id) || [])
                    .length);
                const btn = r.querySelector('.remark-btn');
                btn.textContent = has ? 'Tap here to view remark & evidence' : 'Add a remark if needed';
                btn.classList.toggle('has-remark', has);
            }
            const gd = document.getElementById('groupEvidenceDialog'),
                gr = document.getElementById('groupRemark'),
                gf = document.getElementById('groupFiles'),
                gl = document.getElementById('groupEvidenceItems');
            let gid = null,
                gw = [];

            function groupList() {
                gl.replaceChildren();
                (groupSaved[gid]?.attachments || []).forEach(f => {
                    const a = document.createElement('a'),
                        u = new URL(location.href);
                    Object.entries({
                        ...range,
                        group: gid,
                        attachment: f.id
                    }).forEach(([k, v]) => u.searchParams.set(k, v));
                    a.href = u.href;
                    kpiFileLabel(a, f.name);
                    a.target = '_blank';
                    a.rel = 'noopener';
                    gl.append(a);
                });
                gw.forEach((f, i) => {
                    const d = document.createElement('div');
                    kpiFileLabel(d, f.name);
                    const x = document.createElement('button');
                    x.type = 'button';
                    x.textContent = 'Remove';
                    x.onclick = () => {
                        gw.splice(i, 1);
                        groupList();
                    };
                    d.append(x);
                    gl.append(d);
                });
            }
            document.getElementById('closeGroupEvidence').onclick = () => gd.close();
            document.getElementById('groupScores').addEventListener('click', e => {
                const btn = e.target.closest('.group-evidence');
                if (!btn) return;
                gid = btn.dataset.group;
                document.getElementById('groupEvidenceName').textContent = rows.find(r => r.dataset.groupId ===
                    gid).dataset.kpi;
                gr.value = groupDraft.get(gid) ?? groupSaved[gid]?.remark ?? '';
                gw = [...(groupPending.get(gid) || [])];
                gf.value = '';
                groupList();
                gd.showModal();
            });
            gf.onchange = () => {
                const fs = [...gf.files];
                if ((groupSaved[gid]?.attachments || []).length + gw.length + fs.length > 3 || fs.some(f => f.size >
                        20971520)) {
                    alert('Maximum 3 files per KPI, 20 MB each.');
                    gf.value = '';
                    return;
                }
                gw.push(...fs);
                gf.value = '';
                groupList();
            };
            document.getElementById('applyGroupEvidence').onclick = () => {
                groupDraft.set(gid, gr.value);
                groupPending.set(gid, [...gw]);
                gd.close();
                renderGroupScores();
            };

            function listFiles() {
                al.replaceChildren();
                existing(remarkRow).forEach(f => {
                    const a = document.createElement('a'),
                        u = new URL(location.href);
                    Object.entries({
                        ...range,
                        item: remarkRow.dataset.id,
                        attachment: f.id
                    }).forEach(([k, v]) => u.searchParams.set(k, v));
                    a.href = u.href;
                    kpiFileLabel(a, f.name);
                    a.target = '_blank';
                    a.rel = 'noopener';
                    al.append(a);
                });
                working.forEach((f, i) => {
                    const line = document.createElement('div');
                    kpiFileLabel(line, f.name);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = 'Remove';
                    btn.onclick = () => {
                        working.splice(i, 1);
                        listFiles();
                    };
                    line.append(btn);
                    al.append(line);
                });
            }
            rows.forEach(r => {
                refreshRemark(r);
                r.querySelector('.remark-btn').onclick = () => {
                    remarkRow = r;
                    rt.value = r.dataset.remark;
                    rf.value = '';
                    working = [...(pending.get(r.dataset.id) || [])];
                    document.getElementById('remarkContext').textContent = r.dataset.name;
                    document.getElementById('remarkRule').innerHTML = ruleHtml(grade(r.querySelector(
                        '.score').value));
                    listFiles();
                    rd.showModal();
                };
            });
            rf.onchange = () => {
                const files = [...rf.files];
                if (existing(remarkRow).length + working.length + files.length > 3 || files.some(f => f.size > 20 *
                        1024 * 1024)) {
                    alert('Maximum 3 files per checkpoint, 20 MB each.');
                    rf.value = '';
                    return;
                }
                working.push(...files);
                rf.value = '';
                listFiles();
            };
            document.getElementById('closeRemark').onclick = () => rd.close();
            document.getElementById('applyRemark').onclick = () => {
                if (remarkRow) {
                    remarkRow.dataset.remark = rt.value;
                    pending.set(remarkRow.dataset.id, [...working]);
                    refreshRemark(remarkRow);
                    renderGroupScores();
                }
                rd.close();
            };
            document.getElementById('closeReleasedPo').onclick = () => document.getElementById('releasedPoDialog')
                .close();
            document.getElementById('closeEvidence').onclick = () => dialog.close();
            document.getElementById('applyEvidence').onclick = () => {
                if (active) {
                    active.dataset.evidence = desc.value;
                    active.querySelector('.ev').textContent = desc.value.trim() ? 'View Evidence' :
                        'Empty Evidence';
                }
                dialog.close();
            };
            const mf = document.getElementById('monthlyForm'),
                mn = document.getElementById('monthlyNotice');
            let monthlyDirty = false;

            function monthlyStatus() {
                mf.querySelectorAll('[data-monthly]').forEach(r => {
                    const input = r.querySelector('.monthly-result'),
                        v = input.value,
                        k = r.dataset.monthly;
                    const status = r.querySelector('.monthly-status');
                    status.textContent = v === '' ? '' : k === 'containers' ? (Number(v) >= 10 ?
                            'Target achieved' : 'Below target') : k === 'weekly' ? v + ' of 4 weeks' : v ===
                        'yes' ? 'See note →' : 'No major issue';
                    const tone = v === '' ? '' : k === 'containers' ? (Number(v) >= 10 ? 'green' : 'orange') :
                        k === 'weekly' ? (Number(v) >= 4 ? 'green' : Number(v) === 3 ? 'orange' : 'red') : v ===
                        'yes' ? 'red' : 'green';
                    input.classList.remove('monthly-green', 'monthly-orange', 'monthly-red');
                    if (tone) input.classList.add('monthly-' + tone);
                });
            }
            monthlyStatus();
            document.querySelectorAll(
                '#monthlyForm input,#monthlyForm textarea,#monthlyForm select,[form="monthlyForm"]').forEach(el =>
                el.addEventListener('input', () => {
                    monthlyDirty = true;
                    monthlyStatus();
                }));
            async function monthlySend(action, item) {
                const f = action === 'save' ? new FormData(mf) : new FormData();
                Object.entries(range).forEach(([k, v]) => f.append(k, v));
                f.append('monthly_action', action);
                if (item) f.append('item', item);
                const res = await fetch(
                    <?= \Illuminate\Support\Js::from(route('kpi.saveDraft', $employee->id))->toHtml() ?>, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': <?= \Illuminate\Support\Js::from(csrf_token())->toHtml() ?>
                        },
                        body: f
                    });
                const data = await res.json();
                if (!res.ok) throw Error(data.message || 'Save failed');
                monthlyDirty = false;
                leaving = true;
                mn.textContent = 'Saved. Reload to view updated verification and attachments.';
                if (action === 'verify' || action === 'save') {
                    if (action === 'save') alert(
                        'Saved. The page will reload. Unsaved KPI checkpoint changes will be lost.');
                    location.reload();
                }
            }
            mf.onsubmit = async e => {
                e.preventDefault();
                if (canEditReview && canEditMonthly) {
                    document.getElementById('saveKpi').click();
                    return;
                }
                if (!confirm('Save monthly results and reload? Unsaved KPI checkpoint changes will be lost.'))
                    return;
                const b = document.getElementById('saveMonthlyReview');
                b.disabled = true;
                await paintWait();
                try {
                    await monthlySend('save');
                } catch (e) {
                    mn.textContent = e.message;
                } finally {
                    b.disabled = false;
                    hideWait();
                }
            };
            mf.querySelectorAll('.monthly-verify').forEach(b => b.onclick = async () => {
                if (monthlyDirty) {
                    alert('Save monthly changes first.');
                    return;
                }
                if (!await kpiConfirm(
                        'Verify this monthly result? The page will reload and unsaved checkpoint changes will be lost.',
                        'Yes, Verify')) return;
                const original = b.innerHTML;
                kpiBusy(b, 'Verifying...');
                try {
                    await monthlySend('verify', b.closest('[data-monthly]').dataset.monthly);
                } catch (e) {
                    mn.textContent = e.message;
                    b.disabled = false;
                    b.innerHTML = original;
                }
            });
            document.getElementById('saveKpi').onclick = async function() {
                if (inflight.size) {
                    notice.textContent = 'Tunggu evidence selesai dimuat.';
                    return;
                }
                if (rows.some(r => !r.querySelector('.score').checkValidity())) {
                    notice.textContent = 'Percentage harus 0–100.';
                    return;
                }
                if (canEditMonthly && !mf.reportValidity()) return;
                this.disabled = true;
                await paintWait();
                try {
                    const form = new FormData();
                    if (canEditMonthly) {
                        for (const [k, v] of new FormData(mf)) form.append(k, v);
                        form.append('save_monthly_with_draft', '1');
                    }
                    Object.entries(range).forEach(([k, v]) => form.append(k, v));
                    rows.forEach((r, i) => {
                        const values = {
                            id: r.dataset.id,
                            percentage: r.querySelector('.score').value,
                            manual_override: r.dataset.override,
                            evidence: r.dataset.evidence,
                            remark: r.dataset.remark
                        };
                        Object.entries(values).forEach(([k, v]) => form.append(`items[${i}][${k}]`, v));
                        (pending.get(r.dataset.id) || []).forEach(f => form.append(
                            `items[${i}][files][]`, f));
                    });
                    let gi = 0;
                    groupDraft.forEach((remark, id) => {
                        form.append(`groups[${gi}][id]`, id);
                        form.append(`groups[${gi}][remark]`, remark);
                        (groupPending.get(id) || []).forEach(f => form.append(`groups[${gi}][files][]`,
                            f));
                        gi++;
                    });
                    const res = await fetch(
                        <?= \Illuminate\Support\Js::from(route('kpi.saveDraft', $employee->id))->toHtml() ?>, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': <?= \Illuminate\Support\Js::from(csrf_token())->toHtml() ?>
                            },
                            body: form
                        });
                    const data = await res.json();
                    if (!res.ok) throw Error(data.message || 'Save failed');
                    notice.textContent = 'Draft tersimpan.';
                    pending.clear();
                    leaving = true;
                    location.reload();
                } catch (e) {
                    notice.textContent = e.message;
                    hideWait();
                    this.disabled = false;
                }
            };
            average();
            window.kpiSubmissionAction = async (action, role, button) => {
                let comment = '';
                if (action === 'sign') {
                    comment = prompt('Comments (optional)', '');
                    if (comment === null) return;
                }
                if (action === 'submit' && (dirty || monthlyDirty)) {
                    alert('Save updated changes before submitting.');
                    return;
                }
                if (action === 'submit') {
                    if (button?.disabled) return;
                    if (!await kpiConfirm('Save this KPI review? All monthly results have been verified.',
                            'Yes, Save Review')) return;
                } else if (!confirm('Are you sure you want to approve this KPI assessment?')) return;
                const original = button?.innerHTML;
                if (button) kpiBusy(button, action === 'submit' ? 'Saving Review...' : 'Submitting...');
                try {
                    await paintWait();
                    const f = new FormData();
                    Object.entries(range).forEach(([k, v]) => f.append(k, v));
                    f.append('submission_action', action);
                    if (role) f.append('role', role);
                    f.append('comment', comment);
                    const res = await fetch(
                        <?= \Illuminate\Support\Js::from(route('kpi.saveDraft', $employee->id))->toHtml() ?>, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': <?= \Illuminate\Support\Js::from(csrf_token())->toHtml() ?>
                            },
                            body: f
                        });
                    const data = await res.json();
                    if (!res.ok) throw Error(data.message || 'Failed');
                    leaving = true;
                    location.reload();
                } catch (e) {
                    hideWait();
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = original;
                    }
                    alert(e.message);
                }
            };
            // Monthly Result follows assessment ownership, independently of checkpoint readonly mode.
            const canEditMonthly = <?= \Illuminate\Support\Js::from($canEditMonthly)->toHtml() ?>;
            if (!<?= \Illuminate\Support\Js::from($canEdit)->toHtml() ?>) {
                document.querySelectorAll('#kpiPage .score,#kpiPage .erp-reset,#kpiPage input[type=file]').forEach(
                    el => {
                        if (!el.closest('#monthlyForm')) el.disabled = true;
                    });
            }
            const canEditReview = <?= \Illuminate\Support\Js::from($canEditReview)->toHtml() ?>;
            const reviewButton = document.getElementById('saveMonthlyReview');
            document.querySelectorAll('#monthlyForm input,#monthlyForm textarea,#monthlyForm select').forEach(el => el
                .disabled = !canEditMonthly);
            document.querySelectorAll('input[form="monthlyForm"],select[form="monthlyForm"]').forEach(el => el
                .disabled = !canEditReview);

            function reviewButtonState() {
                reviewButton.hidden = !canEditReview || !document.querySelector('[name="review_date"]').value;
            }
            document.querySelector('[name="review_date"]').addEventListener('input', reviewButtonState);
            reviewButtonState();
            if (!canEditReview) mf.onsubmit = e => e.preventDefault();
            let dirty = false,
                leaving = false;
            page.addEventListener('input', e => {
                if (e.target.matches(
                        '.score,#monthlyForm input,#monthlyForm textarea,#monthlyForm select,[form="monthlyForm"]'
                    )) dirty = true;
            });
            page.addEventListener('click', e => {
                if (e.target.closest('#applyEvidence,#applyRemark,#applyGroupEvidence,.erp-reset')) dirty =
                    true;
            });
            window.addEventListener('beforeunload', e => {
                if ((dirty || monthlyDirty) && !leaving) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            page.addEventListener('click', e => {
                const a = e.target.closest('a.kpi-list-link');
                if (!a || e.ctrlKey || e.metaKey || !dirty && !monthlyDirty) return;
                e.preventDefault();
                hideWait();
                if (confirm('Save updated changes? OK = Save, Cancel = Stay')) {
                    if (canEditReview && !canEditMonthly) {
                        mf.requestSubmit();
                    } else {
                        document.getElementById('saveKpi').click();
                    }
                }
            });

        })();
    </script>
@endsection
