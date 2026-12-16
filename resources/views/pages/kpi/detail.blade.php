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
    </style>
    <div id="kpiPage" class="container-fluid py-3">
        <div class="kpi-top">
            <div>
                <h4>KPI Assessment</h4><small>Employee Performance Monitoring</small>
            </div>
            <div class="kpi-actions"><a class="btn btn-sm kpi-list-link" href="{{ request()->url() }}"
                    title="View assessment history"><i class="fa fa-list" aria-hidden="true"></i> Assessment List</a>
                <button type="button" id="showRules" class="btn btn-sm btn-light">KPI Scoring Rules</button> <button
                    <?php if (!$canEdit): ?> hidden <?php endif; ?> id="saveKpi" class="btn btn-sm btn-primary">Save
                    Draft</button> <?php if ($submission && $canEdit): ?><button type="button" class="btn btn-sm btn-success"
                    onclick="kpiSubmissionAction('submit')">Submit for Review</button><?php endif; ?></div>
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
            <div class="kpi-overall"><span class="kpi-meta">OVERALL SCORE</span><br><strong id="overall">—</strong><button
                    type="button" id="showRulesSecondary" hidden>Scoring Rules</button></div>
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
                aria-selected="false" aria-controls="assessmentPanel">KPI Assessment</button></nav>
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
                                    $auto =
                                        $item->measurement_type === 'automatic' &&
                                        strtolower(trim($item->name)) !==
                                            'weekly update states issue, action, owner and deadline';
                                    $source = $auto ? $sources[$item->id] ?? 'other' : 'manual';
                                @endphp
                                <tr class="{{ $loop->first ? 'kpi-group-start' : '' }}" data-id="{{ $item->id }}"
                                    data-source="{{ $source }}"
                                    data-override="{{ !empty($result->evidence['manual_override']) ? 1 : 0 }}"
                                    data-target="{{ $item->target > 0 ? $item->target : 4 }}"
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
                                    <td>{{ $auto ? 'Otomatis by ERP' : 'Percentage' }}</td>
                                    <td class="qty">{{ $auto ? '—' : 'Manual' }}</td>
                                    <td><button type="button"
                                            class="ev">{{ $auto ? 'ERP Evidence' : (trim((string) ($result->evidence['description'] ?? '')) !== '' ? 'View Evidence' : 'Empty Evidence') }}</button>
                                    </td>
                                    <td>
                                        <div class="score-wrap"><input class="score" type="number" min="0"
                                                max="100" step="0.01"
                                                value="{{ $result->percentage ?? '' }}"><span class="score-unit"
                                                aria-hidden="true">%</span></div><?php if ($auto): ?><small
                                            class="erp-score-label"></small><button type="button" class="erp-reset"
                                            style="font-size:10px;display:none">Reset to ERP</button><?php endif; ?>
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
                </table>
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
                                            <option value="yes" <?= ($mr[
        'result'
    ] ??
        '') ===
'yes'
        ? 'selected'
        : '' ?>>Yes</option>
                                            <option value="no" <?= ($mr['result'] ?? '') === 'no'
        ? 'selected'
        : '' ?>>No</option>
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
                                                name="monthly_rows[{{ $key }}][files][]"
                                                accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv"><small>Max.
                                                3 files, 5 MB each</small>
                                            @foreach ($mr['files'] ?? [] as $file)
                                                <div><a
                                                        href="{{ request()->fullUrlWithQuery(['monthly_item' => $key, 'attachment' => $file['id'], 'start_date' => $start, 'end_date' => $end]) }}">{{ $file['name'] }}</a>
                                                </div>
                                            @endforeach
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table><button type="submit" class="btn btn-sm btn-primary mt-2">Save Monthly Result &amp;
                        Review</button> <span id="monthlyNotice" role="status"></span>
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
                <textarea id="groupRemark" class="form-control" rows="5" maxlength="20000"></textarea><label for="groupFiles">Supporting attachments (max. 3 files, 5 MB
                    each)</label><input type="file" id="groupFiles" multiple
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.txt,.csv" class="form-control">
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
                    placeholder="Enter additional remarks, if needed..."></textarea><label class="mt-3" for="remarkFiles">Supporting attachments (max. 3 files, 5
                    MB each)</label><input id="remarkFiles" type="file" multiple
                    accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.csv" class="form-control">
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
                    sm: <?= \Illuminate\Support\Js::from(route('kpi.getWorkReady', ['source' => 'sm']))->toHtml() ?>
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
                document.getElementById('groupScores').innerHTML = [...groups].map(([gid, items]) => {
                    const name = items[0].dataset.kpi;
                    const vals = items.map(r => r.querySelector('.score').value).filter(v => v !== '' && Number(
                        v) >= 0 && Number(v) <= 100).map(Number);
                    const value = vals.length ? vals.reduce((a, b) => a + b, 0) / vals.length : null;
                    const g = grade(value === null ? '' : String(value));
                    const remarks = groupDraft.get(gid) ?? groupSaved[gid]?.remark ?? '';
                    const count = (groupSaved[gid]?.attachments || []).length + (groupPending.get(gid) || [])
                        .length;
                    return '<tr><td>' + esc(name) +
                        '<br><button type="button" class="kpi-go-detail" data-group="' + esc(gid) +
                        '"><i class="fa fa-arrow-right" aria-hidden="true"></i> Go to Detail Assessment</button></td><td>' +
                        (value === null ? '—' : value.toFixed(2) + '%') + ' (' + vals.length + '/' + items
                        .length + ')</td><td data-grade="' + g + '">' + esc(g === 'grey' ? 'Not assessed' : g[0]
                            .toUpperCase() + g.slice(1)) +
                        '</td><td>—</td><td>Not verified</td><td><button type="button" class="remark-btn group-evidence" data-group="' +
                        esc(gid) + '">' + (remarks || count ? 'View remark &amp; evidence (' + count +
                            ' files)' : 'Add remark &amp; evidence') + '</button></td></tr>';
                }).join('');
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
                overall.textContent = value === '' ? '—' : value + '%';
                overall.dataset.grade = grade(value);
                renderGroupScores();
            }
            const inflight = new Map();
            const evidenceRequests = new Map();

            function load(row) {
                const id = row.dataset.id;
                if (inflight.has(id)) return inflight.get(id);
                const btn = row.querySelector('.ev');
                btn.innerHTML = '<span class="spin" aria-hidden="true"></span>Memuat data…';
                btn.setAttribute('aria-busy', 'true');
                average();
                const task = fetchEvidence(row).catch(e => {
                    btn.textContent = 'ERP error • Retry';
                    throw e;
                }).finally(() => {
                    inflight.delete(id);
                    btn.removeAttribute('aria-busy');
                });
                inflight.set(id, task);
                return task;
            }
            async function fetchEvidence(row) {
                const seq = generation;
                const source = row.dataset.source;
                if (!urls[source]) return;
                const url = new URL(urls[source], location.origin);
                Object.entries({
                    ...range,
                    target: row.dataset.target
                }).forEach(([k, v]) => url.searchParams.set(k, v));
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
                row.querySelector('.qty').textContent = ['cad', 'bom', 'spk', 'sm'].includes(source) ? data.actual +
                    ' / ' + data.total : data.total;
                if (<?= \Illuminate\Support\Js::from(
        $canEdit,
    )->toHtml() ?> && row.dataset.override !== '1') row.querySelector('.score').value = data.percentage ?? '';
                refreshOverride(row);
                row.querySelector('.ev').textContent = data.total + ' records • View evidence';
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

            function render(data, source) {
                const formula = document.getElementById('formula');
                const f = {
                    mom: `Min(100%, ${data.total} / ${data.target} × 100%)`,
                    harga: `${data.on_time} / (${data.on_time} + ${data.late} + ${data.overdue}) × 100%. Pending dan invalid tidak dihitung. Deadline 2 hari. Deal bukan pembagi.`,
                    cad: `${data.actual} / ${data.total} × 100% (checklist CAD / total NWS/NWD released items).`,
                    bom: `${data.actual} / ${data.total} × 100% (checklist BOM / total NWS/NWD released items).`,
                    pps: `Min(100%, ${data.total} / ${data.target} × 100%). PPS Date dalam periode; bukan verifikasi approval.`,
                    spk: `${data.actual} / (${data.actual} + ${data.late}) × 100%. On Progress, invalid dan finishing dikecualikan dari pembagi.`,
                    sm: `Jumlah score issue / ${data.total}. Open/Following dengan komentar Director = 75%, Done dengan komentar = 100%, tanpa komentar = 0%. Draft tidak dihitung.`
                };
                formula.hidden = false;
                formula.textContent = 'Rumus: ' + (f[source] || '—') + ' | Score: ' + (data.percentage == null ? 'N/A' :
                    data.percentage + '%');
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
                    const td = v => '<td>' + esc(v) + '</td>';
                    erp.innerHTML = '<div class="summary">' + [
                            ['Total SPK', data.total],
                            ['Completed', data.actual],
                            ['Late', data.late],
                            ['On Progress', data.pending],
                            ['Invalid', data.invalid],
                            ['Score', data.percentage == null ? 'N/A' : data.percentage + '%']
                        ].map(([k, v]) => '<span>' + esc(k) + ': <b>' + esc(v) + '</b></span>').join('') + '</div>' +
                        table(['No SPK', 'PO', 'Supplier', 'Kategori', 'Tgl Terima', 'Deadline', 'Qty SPK', 'Qty IN',
                            'Sisa', 'Status'
                        ], data.rows.map(r => '<tr><td><a target="_blank" rel="noopener noreferrer" href="' + esc(r
                            .href) + '">' + esc(r.no_spk) + '</a></td>' + [r.po, r.supplier, r.kategori, r
                            .received, r.deadline, r.qty, r.qty_in, r.remaining
                        ].map(td).join('') + '<td class="' + (r.status === 'completed' ? 'good' : r.status ===
                            'late' ? 'late' : r.status === 'pending' ? 'spk-progress' : '') + '">' + esc(({
                            completed: 'Completed',
                            late: 'Late ' + r.late_days + ' days',
                            pending: 'On Progress',
                            invalid: 'Invalid data'
                        })[r.status]) + '</td></tr>'));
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
                    const article = r => '<a href="' + esc(r.href) + '" target="_blank" rel="noopener noreferrer">' +
                        esc(r.article_code) + '</a>';
                    const td = v => '<td>' + esc(v) + '</td>';
                    const summary = source === 'pps' ? 'Total PPS: ' + esc(data.total) + ' / Target: ' + esc(data
                        .target) : 'Complete: ' + esc(data.actual) + ' / ' + esc(data.total);
                    erp.innerHTML = '<p>' + summary + ' | Score: ' + esc(data.percentage == null ? 'N/A' : data
                        .percentage + '%') + '</p>' + table(source === 'pps' ? ['PPS Date', 'PFI', 'Article Code',
                        'Product Name'
                    ] : ['Card Date', 'No PO', 'Article Code', 'Status'], data.rows.map(r => '<tr>' + td(r
                        .date) + td(r.po) + '<td>' + article(r) + '</td>' + (source === 'pps' ? td(r
                            .product_name) : '<td class="' + (r.complete ? 'good' : 'late') + '">' + (r
                            .complete ? '✓ Complete' : 'Not complete') + '</td>') + '</tr>'));
                    return;
                }
                if (source === 'mom') {
                    erp.innerHTML = '<p>Total MOM: ' + esc(data.total) + ' / ' + esc(data.target) + '</p>' + table([
                        'Date', 'Subject', 'Attendees'
                    ], data.rows.map(r => cells([r.date, r.subject, r.attendees])));
                    return;
                }
                const status = r => ({
                    on_time: 'Tepat waktu',
                    late: 'Late ' + r.late_days + ' day(s)',
                    overdue: 'Overdue ' + r.late_days + ' day(s)',
                    pending: 'Pending',
                    invalid: 'Invalid date'
                } [r.status] ?? r.status);
                erp.innerHTML = '<div class="summary">' + [
                    ['Total', data.total],
                    ['Tepat waktu', data.on_time],
                    ['Late', data.late],
                    ['Overdue', data.overdue],
                    ['Pending', data.pending],
                    ['Invalid', data.invalid],
                    ['Deal', data.deal],
                    ['Score', data.percentage == null ? 'N/A' : data.percentage + '%']
                ].map(([k, v]) => '<span>' + esc(k) + ': <b>' + esc(v) + '</b></span>').join('') + '</div>' + table(
                    ['Date PPIC', 'Deadline', 'Director Date', 'Status', 'PO', 'Article Code', 'Jenis pekerjaan',
                        'Deal', 'Director Remark'
                    ], data.rows.map(r => '<tr>' + [r.ppic_date, r.deadline, r.directur_date].map(v => '<td>' + esc(
                            v) + '</td>').join('') + '<td class="' + (r.status === 'on_time' ? 'good' : ['late',
                            'overdue'
                        ].includes(r.status) ? 'late' : '') + '">' + esc(status(r)) + '</td>' + [r.po, r
                            .article_code, r.jenis_pekerjaan
                        ].map(v => '<td>' + esc(v) + '</td>').join('') + '<td class="' + (r.deal ? 'good' : '') +
                        '">' + (r.deal ? '✓ True' : 'False') + '</td><td>' + esc(r.director_remark) + '</td></tr>'));
            }

            function refreshOverride(row) {
                const label = row.querySelector('.erp-score-label'),
                    reset = row.querySelector('.erp-reset');
                if (!label) return;
                const data = cache.get(row.dataset.id);
                label.textContent = (row.dataset.override === '1' ? 'Manual • ' : '') + 'ERP: ' + (data?.percentage ==
                    null ? '—' : data.percentage + '%');
                reset.style.display = row.dataset.override === '1' ? 'inline-block' : 'none';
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
                if (urls[row.dataset.source]) load(row).catch(() => {
                    row.querySelector('.ev').textContent = 'ERP error • Retry';
                    average();
                });
                row.querySelector('.ev').addEventListener('click', async () => {
                    active = row;
                    document.getElementById('formula').hidden = true;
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
                    if (!urls[source]) {
                        erp.textContent = 'ERP source belum diintegrasikan.';
                        return;
                    }
                    try {
                        const data = cache.get(row.dataset.id) ?? await load(row);
                        if (data && active === row && dialog.open) render(data, source);
                    } catch (e) {
                        if (active === row && dialog.open) erp.textContent = e.message;
                    }
                });
            });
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
                    a.textContent = f.name;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    gl.append(a);
                });
                gw.forEach((f, i) => {
                    const d = document.createElement('div');
                    d.textContent = f.name + ' ';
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
                        5242880)) {
                    alert('Maximum 3 files per KPI, 5 MB each.');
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
                    a.textContent = f.name;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    al.append(a);
                });
                working.forEach((f, i) => {
                    const line = document.createElement('div');
                    line.textContent = f.name + ' ';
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
                if (existing(remarkRow).length + working.length + files.length > 3 || files.some(f => f.size > 5 *
                        1024 * 1024)) {
                    alert('Maximum 3 files per checkpoint, 5 MB each.');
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
                mn.textContent = 'Saved. Reload to view updated verification and attachments.';
                if (action === 'verify' || action === 'save') {
                    alert('Saved. The page will reload. Unsaved KPI checkpoint changes will be lost.');
                    location.reload();
                }
            }
            mf.onsubmit = async e => {
                e.preventDefault();
                if (!confirm('Save monthly results and reload? Unsaved KPI checkpoint changes will be lost.'))
                    return;
                const b = mf.querySelector('[type=submit]');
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
                if (!confirm(
                        'Are you sure? Verify this monthly result and reload? Unsaved KPI checkpoint changes will be lost.'
                        )) return;
                b.disabled = true;
                await paintWait();
                try {
                    await monthlySend('verify', b.closest('[data-monthly]').dataset.monthly);
                } catch (e) {
                    mn.textContent = e.message;
                } finally {
                    b.disabled = false;
                    hideWait();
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
                    const res = await fetch(<?= \Illuminate\Support\Js::from(
        route('kpi.saveDraft', $employee->id),
    )->toHtml() ?>, {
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
                    location.reload();
                } catch (e) {
                    notice.textContent = e.message;
                    hideWait();
                    this.disabled = false;
                }
            };
            average();
            window.kpiSubmissionAction = async (action, role) => {
                let comment = '';
                if (action === 'sign') {
                    comment = prompt('Comments (optional)', '');
                    if (comment === null) return;
                }
                if (!confirm(action === 'sign' ? 'Are you sure you want to approve this KPI assessment?' :
                        'Are you sure? Save all changes before continuing.')) return;
                await paintWait();
                try {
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
                    location.reload();
                } catch (e) {
                    hideWait();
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
            document.querySelectorAll(
                '#monthlyForm input,#monthlyForm textarea,#monthlyForm select,#monthlyForm [type=submit],[form="monthlyForm"]'
                ).forEach(el => el.disabled = !canEditMonthly);
            if (!canEditMonthly) {
                mf.querySelector('[type=submit]').hidden = true;
                mf.onsubmit = e => e.preventDefault();
            }
        })();
    </script>
@endsection
