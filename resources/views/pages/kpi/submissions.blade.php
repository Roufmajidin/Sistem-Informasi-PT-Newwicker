@extends('master.master')
@section('content')
    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4>KPI Assessment</h4>
                <p>{{ $employee->name }} — Employee Performance Monitoring</p>
            </div><a href="{{ route('kpi.index_admin') }}" class="btn btn-light">Back</a>
        </div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @unless ($isInfo)
            <form method="GET" action="{{ request()->url() }}" class="d-flex flex-wrap align-items-end mb-3" style="gap:12px">
                <input type="hidden" name="create" value="1"><label>Start date<input class="form-control" type="date"
                        name="start_date" required></label><label>End date<input class="form-control" type="date"
                        name="end_date" required></label><button class="btn btn-primary">+ Create Assessment</button></form>
        @endunless
        <div class="table-responsive">
            <table class="table table-bordered table-hover bg-white">
                <thead style="background:#20365b;color:white">
                    <tr>
                        <th>No</th>
                        <th>Employee</th>
                        <th>Period</th>
                        {{-- <th>Overall Score</th> --}}
                        <th>Status</th>
                        <th>Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $sub)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $employee->name }}</td>
                            <td>{{ $sub->period_start }} — {{ $sub->period_end }}</td>
                            {{-- <td>{{ $sub->score === null ? '—' : $sub->score . '%' }}</td> --}}
                            <td>{{ ucfirst($sub->status) }}</td>
                            <td>{{ $sub->updated_at }}</td>
                            <td>@php($ownDraft = !$isInfo && (int) $sub->created_by === (int) auth()->id() && $sub->status === 'draft')
                                <a class="btn btn-sm btn-outline-primary"
                                    href="{{ request()->url() . '?' . http_build_query(['start_date' => $sub->period_start, 'end_date' => $sub->period_end, 'readonly' => $isInfo && $sub->status === 'published' ? 0 : 1]) }}">{{ $isInfo && $sub->status === 'published' ? 'Review' : 'Detail' }}</a>
                                @if ($ownDraft)
                                    <a class="btn btn-sm btn-primary"
                                        href="{{ request()->url() . '?' . http_build_query(['start_date' => $sub->period_start, 'end_date' => $sub->period_end]) }}">Edit</a>
                                    <form method="POST" action="{{ route('kpi.saveDraft', $employee->id) }}"
                                        style="display:inline-block" class="kpi-publish-form">@csrf
                                        <input type="hidden" name="submission_action" value="publish"><input type="hidden"
                                            name="start_date" value="{{ $sub->period_start }}"><input type="hidden"
                                            name="end_date" value="{{ $sub->period_end }}"><button
                                            class="btn btn-sm btn-success">Publish</button>
                                    </form>
                                @endif
                                @if (
                                    ($ownDraft || ($isInfo && in_array($sub->status, ['published', 'submitted'], true))) &&
                                        !in_array($sub->id, $signedIds))
                                    <form method="POST" action="{{ route('kpi.saveDraft', $employee->id) }}"
                                        style="display:inline-block;margin-left:4px"
                                        onsubmit="if(!confirm('Are you sure you want to delete this KPI assessment? This action cannot be undone.')) return false; this.querySelector('button').disabled=true;">
                                        @csrf
                                        <input type="hidden" name="submission_action" value="delete">
                                        <input type="hidden" name="submission_id" value="{{ $sub->id }}">
                                        <input type="hidden" name="start_date" value="{{ $sub->period_start }}">
                                        <input type="hidden" name="end_date" value="{{ $sub->period_end }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endif
                            </td>
                    </tr>@empty<tr>
                            <td colspan="7" class="text-center">No submissions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <style>
        #kpiListWait {
            position: fixed;
            inset: 0;
            z-index: 2147483000;
            background: #f8fafcc9;
            display: grid;
            place-items: center
        }

        #kpiListWait[hidden] {
            display: none !important
        }

        #kpiListWait>div {
            background: white;
            padding: 25px 38px;
            border-radius: 14px;
            box-shadow: 0 12px 40px #20365b18;
            text-align: center
        }

        #kpiListWait i {
            display: block;
            width: 34px;
            height: 34px;
            border: 3px solid #e2e8f0;
            border-top-color: #2563eb;
            border-radius: 50%;
            margin: 0 auto 12px;
            animation: kpiListSpin .8s linear infinite
        }

        @keyframes kpiListSpin {
            to {
                transform: rotate(360deg)
            }
        }
    </style>
    <div id="kpiListWait" hidden role="status">
        <div><i></i>Please wait</div>
    </div>
    <script>
        (() => {
            const w = document.getElementById('kpiListWait');
            const show = () => w.hidden = false;
            window.addEventListener('pageshow', () => w.hidden = true);
            document.querySelectorAll('a[href*="/kpi/"]').forEach(a => a.addEventListener('click', e => {
                if (!e.defaultPrevented && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0)
            show();
            }));
            document.querySelectorAll('form').forEach(f => {
                if (f.querySelector('[name="create"],[name="submission_action"]')) f.addEventListener('submit',
                    e => {
                        if (!e.defaultPrevented && !f.classList.contains('kpi-publish-form')) show();
                    });
            });
        })();
    </script>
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
        document.querySelectorAll('.kpi-publish-form').forEach(f => {
            f.addEventListener('submit', async e => {
                e.preventDefault();
                const b = f.querySelector('button');
                if (b.disabled) return;
                if (!await kpiConfirm('Publish this assessment? Editing will be locked.',
                        'Yes, Publish')) return;
                kpiBusy(b, 'Publishing...');
                requestAnimationFrame(() => requestAnimationFrame(() => HTMLFormElement.prototype.submit
                    .call(f)));
            });
        });
        window.addEventListener('pageshow', () => document.querySelectorAll('.kpi-publish-form button').forEach(b => {
            b.disabled = false;
            b.textContent = 'Publish';
        }));
    </script>
@endsection
