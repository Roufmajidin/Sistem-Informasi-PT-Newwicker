
@extends('master.master')

@section('content')

<style>
    .kpi-page {
        font-size: 13px;
        color: #334155;
    }

    .kpi-title {
        font-size: 24px;
        font-weight: 700;
        color: #203b60;
    }

    .kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,.03);
    }

    .kpi-stat {
        padding: 18px;
        border-left: 4px solid #203b60;
        height: 100%;
    }

    .kpi-stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #203b60;
    }

    .kpi-stat-label {
        color: #64748b;
        font-size: 12px;
    }

    .kpi-table th {
        background: #203b60 !important;
        color: white !important;
        white-space: nowrap;
        font-size: 12px;
        vertical-align: middle;
    }

    .kpi-table td {
        vertical-align: middle;
    }

    .kpi-table thead {
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .kpi-btn {
        background: #203b60;
        color: white;
    }

    .kpi-btn:hover {
        background: #162d4c;
        color: white;
    }

    .kpi-page .form-control,
    .kpi-page .form-select {
        font-size: 13px;
    }

    .kpi-page .form-label {
        font-weight: 600;
        margin-bottom: 5px;
    }

    .excel-paste {
        font-family: monospace;
        font-size: 12px !important;
        white-space: pre;
        min-height: 220px;
        background: #f8fafc;
    }

    .excel-column-title {
        background: #203b60;
        color: #fff;
        padding: 8px;
        border-radius: 5px 5px 0 0;
        font-size: 12px;
    }

    .preview-group {
        background: #eaf0f8;
        color: #203b60;
        font-weight: 700;
    }

    .kpi-detail-row {
        background: #f8fafc;
    }

    .kpi-page .modal-header {
        background: #203b60;
        color: #fff;
    }

    .kpi-page .modal-title {
        font-size: 16px;
    }

    .kpi-page .btn-close {
        filter: invert(1);
    }
</style>

<div class="container-fluid py-3 kpi-page">

    {{-- HEADER --}}

    <div class="d-flex flex-wrap
                justify-content-between
                align-items-center gap-2 mb-4">

        <div>
            <div class="kpi-title">
                KPI Management
            </div>

            <div class="text-muted">
                Employee KPI Setup & Plotting
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">

            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                    data-bs-target="#kpiQuestionnaireModal">Master Questionnaire</button>

            <button type="button"
                    class="btn kpi-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#addKpiModal">

                + Add KPI

            </button>

            <button type="button"
                    class="btn btn-success"
                    data-bs-toggle="modal"
                    data-bs-target="#massKpiModal">

                Mass Add KPI

            </button>

        </div>
    </div>

    {{-- ALERT --}}

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- SUMMARY --}}

    <div class="row g-3 mb-4">

        @foreach([
            'users' => 'Employees',
            'kpis' => 'Active KPI',
            'items' => 'Checkpoints',
            'automatic' => 'Automatic ERP'
        ] as $key => $label)

            <div class="col-6 col-lg-3">

                <div class="kpi-card kpi-stat">

                    <div class="kpi-stat-label">
                        {{ $label }}
                    </div>

                    <div class="kpi-stat-number">
                        {{ number_format($summary[$key]) }}
                    </div>

                </div>

            </div>

        @endforeach

    </div>

    {{-- FILTER --}}

    <div class="kpi-card p-3 mb-3">

        <form method="GET"
              action="{{ route('kpi.index_admin') }}">

            <div class="row g-2">

                <div class="col-lg-5">

                    <input type="text"
                           name="search"
                           class="form-control"
                           value="{{ request('search') }}"
                           placeholder="Search employee, KPI, checkpoint...">

                </div>

                <div class="col-lg-3">

                    <select name="user_id"
                            class="form-select">

                        <option value="">
                            All Employees
                        </option>

                        @foreach($users as $user)

                            <option value="{{ $user->id }}"
                                @selected(
                                    request('user_id') == $user->id
                                )>

                                {{ $user->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-lg-2">

                    <select name="status"
                            class="form-select">

                        <option value="">All Status</option>

                        <option value="active"
                            @selected(request('status') === 'active')>
                            Active
                        </option>

                        <option value="inactive"
                            @selected(request('status') === 'inactive')>
                            Inactive
                        </option>

                    </select>

                </div>

                <div class="col-lg-2 d-flex gap-2">

                    <button class="btn kpi-btn w-100">
                        Search
                    </button>

                    <a href="{{ route('kpi.index_admin') }}"
                       class="btn btn-light">
                        Reset
                    </a>

                </div>

            </div>

        </form>

    </div>

    {{-- KPI TABLE --}}

    <div class="kpi-card overflow-hidden">

        <div class="table-responsive">

            <table class="table table-hover
                          kpi-table mb-0">

                <thead>

                    <tr>
                        <th width="45">No</th>
                        <th>Employee</th>
                        <th>KPI Name</th>
                        <th>Period</th>
                        <th>Start Date</th>
                        <th class="text-center">Points</th>
                        <th>Status</th>
                        <th width="180">Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($kpis as $kpi)

                        <tr>

                            <td>
                                {{ $kpis->firstItem() + $loop->index }}
                            </td>

                            <td class="fw-bold">
                                {{ $kpi->user->name ?? '-' }}
                            </td>

                            <td>
                                {{ $kpi->name }}
                            </td>

                            <td>
                                {{ ucfirst($kpi->period_type) }}
                            </td>

                            <td>
                                {{ $kpi->start_date->format('d/m/Y') }}
                            </td>

                            <td class="text-center">

                                <span class="badge bg-light text-dark">

                                    {{ $kpi->active_items_count }}
                                    /
                                    {{ $kpi->items_count }}

                                </span>

                            </td>

                            <td>

                                @if($kpi->is_active)

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                @else

                                    <span class="badge bg-secondary">
                                        Inactive
                                    </span>

                                @endif

                            </td>

                            <td>

                                <div class="d-flex gap-1">

                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#detail{{ $kpi->id }}">

                                        Points

                                    </button>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editKpi{{ $kpi->id }}"
                                            @disabled($kpi->results_count > 0)>

                                        Edit

                                    </button>

                                    <form method="POST"
                                          action="{{ route('kpi.toggle', $kpi) }}">

                                        @csrf
                                        @method('PATCH')

                                        <button class="btn btn-sm btn-outline-warning"
                                                onclick="return confirm('Change KPI status?')">

                                            {{ $kpi->is_active ? 'Off' : 'On' }}

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                        {{-- EXPAND CHECKPOINT --}}

                        <tr class="collapse"
                            id="detail{{ $kpi->id }}">

                            <td colspan="8"
                                class="p-3 kpi-detail-row">

                                <div class="fw-bold mb-2">

                                    {{ $kpi->name }} — Checkpoints

                                </div>

                                <div class="table-responsive">

                                    <table class="table table-sm
                                                  table-bordered bg-white mb-0">

                                        <thead>

                                            <tr>
                                                <th>No</th>
                                                <th>Checkpoint</th>
                                                <th>Required Evidence</th>
                                                <th>Measurement</th>
                                                <th>ERP Source</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>

                                        </thead>

                                        <tbody>

                                            @foreach($kpi->items as $item)

                                                <tr>

                                                    <td>
                                                        {{ $loop->iteration }}
                                                    </td>

                                                    <td>
                                                        {{ $item->name }}
                                                    </td>

                                                    <td>
                                                        {{ $item->required_evidence ?? '-' }}
                                                    </td>

                                                    <td>

                                                        @if($item->measurement_type === 'automatic')

                                                            <span class="badge bg-primary">
                                                                Auto ERP
                                                            </span>

                                                        @else

                                                            <span class="badge bg-secondary">
                                                                Manual
                                                            </span>

                                                        @endif

                                                    </td>

                                                    <td>

                                                        @if($item->measurement_type === 'automatic')

                                                            {{ $erpSources[$item->data_source] ?? 'Not Configured' }}

                                                        @else

                                                            -

                                                        @endif

                                                    </td>

                                                    <td>
                                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                                    </td>

                                                    <td>

                                                        <div class="d-flex gap-1">

                                                            <button type="button"
                                                                    class="btn btn-sm btn-outline-primary"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#editItem{{ $item->id }}"
                                                                    @disabled($kpi->results_count > 0)>

                                                                Edit

                                                            </button>

                                                            <form method="POST"
                                                                  action="{{ route('kpi.item.toggle', $item) }}">

                                                                @csrf
                                                                @method('PATCH')

                                                                <button class="btn btn-sm btn-outline-warning"
                                                                        onclick="return confirm('Change checkpoint status?')">

                                                                    {{ $item->is_active ? 'Off' : 'On' }}

                                                                </button>

                                                            </form>

                                                        </div>

                                                    </td>

                                                </tr>

                                            @endforeach

                                        </tbody>

                                    </table>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8"
                                class="text-center text-muted py-5">

                                No KPI data available.

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="p-3">

            {{ $kpis->links() }}

        </div>

    </div>


    @include('pages.kpi.questionnaires')

    {{-- =====================================================
         MODAL MASS ADD KPI
    ====================================================== --}}

    <div class="modal fade"
         id="massKpiModal"
         tabindex="-1">

        <div class="modal-dialog modal-xl modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Mass Add KPI — Copy Paste Excel
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <form id="massKpiForm">

                        @csrf

                        <div class="row g-3 mb-3">

                            <div class="col-md-6">

                                <label class="form-label">
                                    Employee
                                </label>

                                <select name="user_id"
                                        class="form-select"
                                        required>

                                    <option value="">
                                        Select Employee
                                    </option>

                                    @foreach($users as $user)

                                        <option value="{{ $user->id }}">
                                            {{ $user->name }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            <div class="col-md-3">

                                <label class="form-label">
                                    Assessment Period
                                </label>

                                <select name="period_type"
                                        class="form-select">

                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="yearly">Yearly</option>

                                </select>

                            </div>

                            <div class="col-md-3">

                                <label class="form-label">
                                    Effective Date
                                </label>

                                <input type="date"
                                       name="start_date"
                                       class="form-control"
                                       value="{{ now()->toDateString() }}"
                                       required>

                            </div>

                        </div>

                        <hr>

                        {{-- IMPORT METHOD --}}

                        <label class="form-label">
                            Import Method
                        </label>

                        <div class="d-flex gap-3 mb-3">

                            <div class="form-check">

                                <input type="radio"
                                       name="import_mode"
                                       value="combined"
                                       id="modeCombined"
                                       class="form-check-input"
                                       checked>

                                <label class="form-check-label"
                                       for="modeCombined">

                                    Paste 4 Columns

                                </label>

                            </div>

                            <div class="form-check">

                                <input type="radio"
                                       name="import_mode"
                                       value="separate"
                                       id="modeSeparate"
                                       class="form-check-input">

                                <label class="form-check-label"
                                       for="modeSeparate">

                                    Paste Separately

                                </label>

                            </div>

                        </div>

                        {{-- COMBINED MODE --}}

                        <div id="combinedInput">

                            <div class="alert alert-light border">

                                Copy empat kolom Excel sesuai urutan:
                                <strong>
                                    Checkpoint | Required Evidence |
                                    KPI | Measurement
                                </strong>

                            </div>

                            <div class="row g-1 mb-1">

                                @foreach([
                                    'Checkpoint',
                                    'Required Evidence',
                                    'KPI',
                                    'Measurement'
                                ] as $column)

                                    <div class="col-3">

                                        <div class="excel-column-title">
                                            {{ $column }}
                                        </div>

                                    </div>

                                @endforeach

                            </div>

                            <textarea name="mass_data"
                                      id="massData"
                                      class="form-control excel-paste"
                                      rows="12"
                                      placeholder="Paste data Excel di sini..."></textarea>

                        </div>

                        {{-- SEPARATE MODE --}}

                        <div id="separateInput"
                             class="d-none">

                            <div class="alert alert-light border">

                                Copy setiap kolom secara terpisah.
                                Pastikan jumlah dan urutan baris sama.

                            </div>

                            <div class="row g-3">

                                @foreach([
                                    'checkpoints' => 'Checkpoint',
                                    'evidences' => 'Required Evidence',
                                    'kpi_names' => 'KPI',
                                    'measurements' => 'Measurement'
                                ] as $field => $label)

                                    <div class="col-md-6 col-xl-3">

                                        <div class="excel-column-title">
                                            {{ $label }}
                                        </div>

                                        <textarea name="{{ $field }}"
                                                  class="form-control excel-paste separate-column"
                                                  rows="12"
                                                  placeholder="Paste {{ $label }}..."></textarea>

                                    </div>

                                @endforeach

                            </div>

                        </div>

                        <div class="d-flex gap-2 mt-3">

                            <button type="button"
                                    id="loadExample"
                                    class="btn btn-sm btn-outline-secondary">

                                Load Example

                            </button>

                            <button type="button"
                                    id="clearMass"
                                    class="btn btn-sm btn-outline-danger">

                                Clear

                            </button>

                        </div>

                    </form>

                    {{-- IMPORT ERROR --}}

                    <div id="massError"
                         class="alert alert-danger d-none mt-3">
                    </div>

                    {{-- PREVIEW --}}

                    <div id="previewSection"
                         class="d-none mt-4">

                        <hr>

                        <h6 class="fw-bold">
                            Import Preview
                        </h6>

                        <div class="row g-2 mb-3">

                            @foreach([
                                'previewKpis' => 'KPI Groups',
                                'previewItems' => 'Checkpoints',
                                'previewManual' => 'Manual',
                                'previewAuto' => 'Auto ERP'
                            ] as $id => $label)

                                <div class="col-6 col-md-3">

                                    <div class="kpi-card p-3">

                                        <div class="text-muted">
                                            {{ $label }}
                                        </div>

                                        <div class="kpi-stat-number"
                                             id="{{ $id }}">

                                            0

                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                        <div class="table-responsive">

                            <table class="table table-bordered
                                          table-sm kpi-table">

                                <thead>

                                    <tr>
                                        <th>No</th>
                                        <th>Checkpoint</th>
                                        <th>Required Evidence</th>
                                        <th>Measurement</th>
                                    </tr>

                                </thead>

                                <tbody id="previewBody">
                                </tbody>

                            </table>

                        </div>

                        <div class="alert alert-warning">

                            Checkpoint yang sudah tersedia akan dilewati.
                            Automatic ERP memerlukan konfigurasi sumber data.

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">

                        Cancel

                    </button>

                    <button type="button"
                            id="btnPreview"
                            class="btn kpi-btn">

                        Validate & Preview

                    </button>

                    <button type="button"
                            id="btnSaveMass"
                            class="btn btn-success"
                            disabled>

                        Save All KPI

                    </button>

                </div>

            </div>

        </div>

    </div>


    {{-- =====================================================
         MODAL ADD KPI MANUAL
    ====================================================== --}}

    <div class="modal fade"
         id="addKpiModal"
         tabindex="-1">

        <div class="modal-dialog modal-xl modal-dialog-scrollable">

            <form method="POST"
                  action="{{ route('kpi.store') }}"
                  class="modal-content">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title">
                        Add New KPI
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                Employee
                            </label>

                            <select name="user_id"
                                    class="form-select"
                                    required>

                                <option value="">
                                    Select Employee
                                </option>

                                @foreach($users as $user)

                                    <option value="{{ $user->id }}">
                                        {{ $user->name }}
                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="col-md-3">

                            <label class="form-label">
                                Period
                            </label>

                            <select name="period_type"
                                    class="form-select">

                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="yearly">Yearly</option>

                            </select>

                        </div>

                        <div class="col-md-3">

                            <label class="form-label">
                                Start Date
                            </label>

                            <input type="date"
                                   name="start_date"
                                   value="{{ now()->toDateString() }}"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-md-12">

                            <label class="form-label">
                                KPI Name
                            </label>

                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   placeholder="Example: Team Leadership"
                                   required>

                        </div>

                        <div class="col-md-12">

                            <label class="form-label">
                                Description
                            </label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="2"></textarea>

                        </div>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">

                        <h6 class="fw-bold">
                            KPI Checkpoints
                        </h6>

                        <button type="button"
                                id="addCheckpoint"
                                class="btn btn-sm btn-outline-primary">

                            + Add Checkpoint

                        </button>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered
                                      kpi-table">

                            <thead>

                                <tr>
                                    <th width="40%">Checkpoint</th>
                                    <th width="35%">Required Evidence</th>
                                    <th>Measurement</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody id="manualItems">

                            </tbody>

                        </table>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">

                        Cancel

                    </button>

                    <button type="submit"
                            class="btn kpi-btn">

                        Save KPI

                    </button>

                </div>

            </form>

        </div>

    </div>


    {{-- =====================================================
         MODAL EDIT KPI & CHECKPOINT
    ====================================================== --}}

    @foreach($kpis as $kpi)

        <div class="modal fade"
             id="editKpi{{ $kpi->id }}"
             tabindex="-1">

            <div class="modal-dialog">

                <form method="POST"
                      action="{{ route('kpi.update', $kpi) }}"
                      class="modal-content">

                    @csrf
                    @method('PUT')

                    <div class="modal-header">

                        <h5 class="modal-title">
                            Edit KPI
                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <label class="form-label">
                            Employee
                        </label>

                        <input class="form-control mb-3"
                               value="{{ $kpi->user->name ?? '-' }}"
                               readonly>

                        <label class="form-label">
                            KPI Name
                        </label>

                        <input name="name"
                               class="form-control mb-3"
                               value="{{ $kpi->name }}"
                               required>

                        <label class="form-label">
                            Description
                        </label>

                        <textarea name="description"
                                  class="form-control mb-3"
                                  rows="3">{{ $kpi->description }}</textarea>

                        <label class="form-label">
                            End Date
                        </label>

                        <input type="date"
                               name="end_date"
                               class="form-control"
                               value="{{ $kpi->end_date?->format('Y-m-d') }}">

                    </div>

                    <div class="modal-footer">

                        <button class="btn kpi-btn">
                            Save Changes
                        </button>

                    </div>

                </form>

            </div>

        </div>

        @foreach($kpi->items as $item)

            <div class="modal fade"
                 id="editItem{{ $item->id }}"
                 tabindex="-1">

                <div class="modal-dialog modal-lg">

                    <form method="POST"
                          action="{{ route('kpi.item.update', $item) }}"
                          class="modal-content">

                        @csrf
                        @method('PUT')

                        <div class="modal-header">

                            <h5 class="modal-title">
                                Edit Checkpoint
                            </h5>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal">
                            </button>

                        </div>

                        <div class="modal-body">

                            <label class="form-label">
                                Checkpoint
                            </label>

                            <textarea name="name"
                                      class="form-control mb-3"
                                      rows="2"
                                      required>{{ $item->name }}</textarea>

                            <label class="form-label">
                                Required Evidence
                            </label>

                            <textarea name="required_evidence"
                                      class="form-control mb-3"
                                      rows="3">{{ $item->required_evidence }}</textarea>

                            <label class="form-label">
                                Measurement
                            </label>

                            <select name="measurement_type"
                                    class="form-select mb-3 measurement-select">

                                <option value="manual"
                                    @selected($item->measurement_type === 'manual')>

                                    Manual Percentage

                                </option>

                                <option value="automatic"
                                    @selected($item->measurement_type === 'automatic')>

                                    Automatic by ERP

                                </option>

                            </select>

                            <div class="erp-source-wrapper
                                {{ $item->measurement_type === 'manual' ? 'd-none' : '' }}">

                                <label class="form-label">
                                    ERP Data Source
                                </label>

                                <select name="data_source"
                                        class="form-select">

                                    <option value="">
                                        Select ERP Source
                                    </option>

                                    @foreach($erpSources as $key => $label)

                                        <option value="{{ $key }}"
                                            @selected($item->data_source === $key)>

                                            {{ $label }}

                                        </option>

                                    @endforeach

                                </select>

                                <small class="text-muted">

                                    Configure the source of automatic KPI data.

                                </small>

                            </div>

                        </div>

                        <div class="modal-footer">

                            <button class="btn kpi-btn">

                                Save Checkpoint

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        @endforeach

    @endforeach

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const massForm = document.getElementById('massKpiForm');

    const btnPreview = document.getElementById('btnPreview');

    const btnSave = document.getElementById('btnSaveMass');

    const previewSection =
        document.getElementById('previewSection');

    const previewBody =
        document.getElementById('previewBody');

    const massError =
        document.getElementById('massError');

    let validatedPayload = null;
    let busy = false;

    /*
    |--------------------------------------------------------------------------
    | ESCAPE HTML
    |--------------------------------------------------------------------------
    */

    function escapeHtml(value) {

        const div = document.createElement('div');

        div.textContent = value ?? '';

        return div.innerHTML;
    }

    /*
    |--------------------------------------------------------------------------
    | RESET PREVIEW
    |--------------------------------------------------------------------------
    */

    function resetPreview() {

        validatedPayload = null;

        previewSection.classList.add('d-none');

        btnSave.disabled = true;

        massError.classList.add('d-none');
    }

    massForm.addEventListener('input', resetPreview);

    massForm.addEventListener('change', resetPreview);

    /*
    |--------------------------------------------------------------------------
    | IMPORT MODE
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '[name="import_mode"]'
    ).forEach(radio => {

        radio.addEventListener('change', function () {

            const separate = this.value === 'separate';

            document.getElementById('combinedInput')
                .classList.toggle('d-none', separate);

            document.getElementById('separateInput')
                .classList.toggle('d-none', !separate);

            resetPreview();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | LOAD EXAMPLE
    |--------------------------------------------------------------------------
    */

    document.getElementById('loadExample')
        .addEventListener('click', function () {

        const rows = [
            [
                'Weekly team meeting held',
                'Meeting list, date and attendees',
                'KPI 1 — Team leadership',
                'otomatis by erp'
            ],
            [
                'Clear task list for team',
                'Task list with task, owner and deadline',
                'KPI 1 — Team leadership',
                'Percentage'
            ],
            [
                'Important team members received individual follow-up',
                'Short notes: person, subject, action and next follow-up date',
                'KPI 1 — Team leadership',
                'Percentage'
            ],
            [
                'Open actions followed up',
                'Status list showing completed/open/late actions',
                'KPI 1 — Team leadership',
                'otomatis by erp'
            ],
            [
                'Professional communication',
                'No unsupported negative comments; feedback based on facts and action',
                'KPI 1 — Team leadership',
                'Percentage'
            ],
            [
                'Design brief is clear and available',
                'Approved design brief / request / reference',
                'KPI 2 — Work ready for production',
                'Percentage'
            ],
            [
                'CAD and technical drawings are complete',
                'Drawing file or release record',
                'KPI 2 — Work ready for production',
                'otomatis by erp'
            ],
            [
                'BOM is complete and correct',
                'BOM release / revision record',
                'KPI 2 — Work ready for production',
                'otomatis by erp'
            ],
            [
                'Sample information is approved before production',
                'Sample approval / release record',
                'KPI 2 — Work ready for production',
                'otomatis by erp'
            ],
            [
                'PPS/PPIC status is updated',
                'Current order tracker, owner and deadline',
                'KPI 2 — Work ready for production',
                'otomatis by erp'
            ],
            [
                'No preventable production issue caused by missing or wrong technical information',
                'Production/QC feedback and incident list',
                'KPI 2 — Work ready for production',
                'Percentage'
            ],
            [
                'Critical material plan is available',
                'Material status list by order / material',
                'KPI 3 — Materials and weekly reporting',
                'Percentage'
            ],
            [
                'Incoming quality control completed for critical materials',
                'Incoming QC checklist / release / rejection record',
                'KPI 3 — Materials and weekly reporting',
                'Percentage'
            ],
            [
                'Supplier risks are recorded and followed up',
                'Supplier issue / claim / action list',
                'KPI 3 — Materials and weekly reporting',
                'otomatis by erp'
            ],
            [
                'Material shortage, wrong material or quality risk reported early',
                'Weekly report / escalation record',
                'KPI 3 — Materials and weekly reporting',
                'otomatis by erp'
            ],
            [
                'Weekly written update sent before management meeting',
                'Dated weekly report',
                'KPI 3 — Materials and weekly reporting',
                'Percentage'
            ],
            [
                'Weekly update states issue, action, owner and deadline',
                'Weekly report and action list',
                'KPI 3 — Materials and weekly reporting',
                'otomatis by erp'
            ]
        ];

        document.getElementById('massData').value =
            rows.map(row => row.join('\t')).join('\n');

        const fields = [
            'checkpoints',
            'evidences',
            'kpi_names',
            'measurements'
        ];

        fields.forEach((field, index) => {

            massForm.querySelector(
                `[name="${field}"]`
            ).value = rows.map(
                row => row[index]
            ).join('\n');

        });

        resetPreview();
    });

    /*
    |--------------------------------------------------------------------------
    | CLEAR
    |--------------------------------------------------------------------------
    */

    document.getElementById('clearMass')
        .addEventListener('click', function () {

        massForm.querySelectorAll('textarea')
            .forEach(textarea => textarea.value = '');

        resetPreview();
    });

    /*
    |--------------------------------------------------------------------------
    | AJAX REQUEST
    |--------------------------------------------------------------------------
    */

    async function sendRequest(url, payload) {

        const response = await fetch(url, {

            method: 'POST',

            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },

            body: payload
        });

        let data;

        try {
            data = await response.json();
        } catch (error) {
            throw new Error(
                'Server response invalid. HTTP ' + response.status
            );
        }

        if (!response.ok) {

            if (data.errors) {

                throw new Error(
                    Object.values(data.errors)
                        .flat()
                        .join('\n')
                );
            }

            throw new Error(
                data.message || 'Request failed.'
            );
        }

        return data;
    }

    function showError(message) {

        massError.textContent = message;

        massError.style.whiteSpace = 'pre-line';

        massError.classList.remove('d-none');
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE & PREVIEW
    |--------------------------------------------------------------------------
    */

    btnPreview.addEventListener('click', async function () {

        if (busy || !massForm.reportValidity()) {
            return;
        }

        resetPreview();

        const payload = new FormData(massForm);

        busy = true;

        btnPreview.disabled = true;

        btnPreview.textContent = 'Validating...';

        try {

            const data = await sendRequest(
                @json(route('kpi.mass.preview')),
                payload
            );

            // Abaikan preview jika input berubah selama request.

            const current = new FormData(massForm);

            if (
                JSON.stringify([...current.entries()]) !==
                JSON.stringify([...payload.entries()])
            ) {
                return;
            }

            document.getElementById('previewKpis')
                .textContent = data.summary.kpis;

            document.getElementById('previewItems')
                .textContent = data.summary.items;

            document.getElementById('previewManual')
                .textContent = data.summary.manual;

            document.getElementById('previewAuto')
                .textContent = data.summary.automatic;

            let html = '';

            data.groups.forEach(group => {

                html += `
                    <tr class="preview-group">
                        <td colspan="4">
                            ${escapeHtml(group.name)}
                            (${group.items.length} checkpoints)
                        </td>
                    </tr>
                `;

                group.items.forEach((item, index) => {

                    const measurement =
                        item.measurement_type === 'automatic'
                        ? '<span class="badge bg-primary">Auto ERP</span>'
                        : '<span class="badge bg-secondary">Manual</span>';

                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${escapeHtml(item.checkpoint)}</td>
                            <td>${escapeHtml(item.required_evidence)}</td>
                            <td>${measurement}</td>
                        </tr>
                    `;
                });
            });

            previewBody.innerHTML = html;

            previewSection.classList.remove('d-none');

            validatedPayload = payload;

            btnSave.disabled = false;

        } catch (error) {

            showError(error.message);

        } finally {

            busy = false;

            btnPreview.disabled = false;

            btnPreview.textContent = 'Validate & Preview';
        }
    });

    /*
    |--------------------------------------------------------------------------
    | SAVE MASS KPI
    |--------------------------------------------------------------------------
    */

    btnSave.addEventListener('click', async function () {

        if (busy || !validatedPayload) {
            return;
        }

        if (!confirm('Save all KPI and checkpoints?')) {
            return;
        }

        busy = true;

        btnSave.disabled = true;

        btnPreview.disabled = true;

        btnSave.textContent = 'Saving...';

        const payload = validatedPayload;

        try {

            const data = await sendRequest(
                @json(route('kpi.mass.store')),
                payload
            );

            alert(data.message);

            window.location.reload();

        } catch (error) {

            showError(error.message);

            btnSave.disabled = !validatedPayload;

        } finally {

            busy = false;

            btnPreview.disabled = false;

            btnSave.textContent = 'Save All KPI';
        }
    });

    /*
    |--------------------------------------------------------------------------
    | MANUAL CHECKPOINT ROW
    |--------------------------------------------------------------------------
    */

    let itemIndex = 0;

    function addCheckpoint() {

        const tbody = document.getElementById('manualItems');

        const index = itemIndex++;

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <textarea
                    name="items[${index}][name]"
                    class="form-control"
                    rows="2"
                    required
                    placeholder="Checkpoint"></textarea>
            </td>

            <td>
                <textarea
                    name="items[${index}][required_evidence]"
                    class="form-control"
                    rows="2"
                    placeholder="Required Evidence"></textarea>
            </td>

            <td>
                <select
                    name="items[${index}][measurement_type]"
                    class="form-select">

                    <option value="manual">
                        Manual Percentage
                    </option>

                    <option value="automatic">
                        Automatic ERP
                    </option>

                </select>
            </td>

            <td>
                <button type="button"
                        class="btn btn-sm btn-outline-danger remove-row">
                    Remove
                </button>
            </td>
        `;

        tbody.appendChild(row);
    }

    document.getElementById('addCheckpoint')
        .addEventListener('click', addCheckpoint);

    document.getElementById('manualItems')
        .addEventListener('click', function (event) {

        const button = event.target.closest('.remove-row');

        if (!button) {
            return;
        }

        if (this.querySelectorAll('tr').length <= 1) {
            alert('Minimal satu checkpoint.');
            return;
        }

        button.closest('tr').remove();
    });

    addCheckpoint();

    /*
    |--------------------------------------------------------------------------
    | ERP SOURCE VISIBILITY
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.measurement-select')
        .forEach(select => {

        select.addEventListener('change', function () {

            const wrapper = this.closest('form')
                .querySelector('.erp-source-wrapper');

            wrapper.classList.toggle(
                'd-none',
                this.value !== 'automatic'
            );
        });
    });

});
</script>

@endsection
