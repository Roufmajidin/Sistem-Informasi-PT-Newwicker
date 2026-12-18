{{-- Master questionnaire: opened on demand, isolated from the existing KPI forms. --}}
<style>
    #kpiQuestionnaireModal .qm-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
    #kpiQuestionnaireModal .qm-table { margin-bottom:0; }
    #kpiQuestionnaireModal .qm-table th { font-size:11px; }
    #kpiQuestionnaireModal .qm-table td { font-size:12px; vertical-align:middle; white-space:normal; }
    #kpiQuestionnaireModal .qm-point { color:#203b60; font-weight:600; min-width:180px; }
    #kpiQuestionnaireModal .qm-scale { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:6px; margin:8px 0 15px; }
    #kpiQuestionnaireModal .qm-scale > div { padding:9px 3px; border-radius:5px; text-align:center; font-size:11px; border:1px solid rgba(0,0,0,.06); }
    #kpiQuestionnaireModal .qm-scale strong { display:block; font-size:14px; }
    #kpiQuestionnaireModal .qm-scale > div:nth-child(1) { background:#fee2e2; color:#991b1b; }
    #kpiQuestionnaireModal .qm-scale > div:nth-child(2) { background:#ffedd5; color:#9a3412; }
    #kpiQuestionnaireModal .qm-scale > div:nth-child(3) { background:#fef3c7; color:#92400e; }
    #kpiQuestionnaireModal .qm-scale > div:nth-child(4) { background:#dcfce7; color:#166534; }
    #kpiQuestionnaireModal .qm-scale > div:nth-child(5) { background:#d1fae5; color:#047857; }
    #kpiQuestionnaireModal .qm-question { display:grid; grid-template-columns:28px minmax(0,1fr) 42px; align-items:center; gap:10px; padding:8px 0; border-bottom:1px solid #e2e8f0; }
    #kpiQuestionnaireModal .qm-question textarea { resize:vertical; min-height:54px; }
    #kpiQuestionnaireModal .qm-ratings { grid-column:2 / 3; display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:6px; }
    #kpiQuestionnaireModal .qm-rating { position:relative; margin:0; cursor:pointer; min-width:0; }
    #kpiQuestionnaireModal .qm-rating input { position:absolute; opacity:0; width:1px; height:1px; }
    #kpiQuestionnaireModal .qm-rating span { display:block; border:1px solid #cbd5e1; border-radius:6px; text-align:center; background:#fff; padding:6px 2px; color:#334155; font-size:11px; }
    #kpiQuestionnaireModal .qm-rating strong { display:block; font-size:14px; }
    #kpiQuestionnaireModal .qm-rating input:checked + span { border-color:#203b60; background:#203b60; color:white; }
    #kpiQuestionnaireModal .qm-rating input:focus-visible + span { outline:2px solid #2684ff; outline-offset:2px; }
    #kpiQuestionnaireModal .qm-rating input:disabled + span { opacity:.65; cursor:not-allowed; }
    #kpiQuestionnaireModal [hidden] { display:none !important; }
    #kpiQuestionnaireModal .qm-spinner { display:inline-block; width:15px; height:15px; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation:qm-spin .65s linear infinite; vertical-align:middle; margin-right:5px; }
    @keyframes qm-spin { to { transform:rotate(360deg); } }
    @media(max-width:575px) { #kpiQuestionnaireModal .qm-scale > div { font-size:10px; } #kpiQuestionnaireModal .qm-question { grid-template-columns:22px minmax(0,1fr) 32px; gap:6px; } }
</style>

<div class="modal fade" id="kpiQuestionnaireModal" tabindex="-1" aria-labelledby="qmTitle" aria-hidden="true"
     data-index-url="{{ route('kpi.questionnaires.index') }}" data-store-url="{{ route('kpi.questionnaires.store') }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="qmTitle">Master Questionnaire</h5>
                    <small>Director · Head of Production &amp; Sample Designer</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger mb-3" id="qmError" role="alert" hidden></div>
                <div class="alert alert-success mb-3" id="qmSuccess" role="status" hidden></div>
                <div id="qmList">
                    <div class="qm-toolbar">
                        <div>
                            <h6 class="mb-1" style="color:#203b60">Categories</h6>
                            <small class="text-muted" id="qmCount">—</small>
                        </div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <input type="search" id="qmSearch" class="form-control" style="max-width:230px" placeholder="Search category..." aria-label="Search questionnaire">
                            <button class="btn btn-outline-secondary" type="button" id="qmRefresh">Refresh</button>
                            <button class="btn kpi-btn" type="button" id="qmAdd" disabled>+ Add Category</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered kpi-table qm-table">
                            <thead><tr>
                                <th>No.</th><th>Category / KPI Point</th>
                                <th>Questions</th><th>Scale</th><th>Status</th><th>Action</th>
                            </tr></thead>
                            <tbody id="qmRows"><tr><td colspan="6" class="text-center text-muted p-4">Open to load questionnaires.</td></tr></tbody>
                        </table>
                    </div>
                </div>

                <form id="qmForm" hidden autocomplete="off">
                    @csrf
                    <div class="qm-toolbar">
                        <h6 class="mb-0" id="qmFormTitle" style="color:#203b60">Add Category</h6>
                        <button type="button" id="qmBack" class="btn btn-sm btn-outline-secondary">← Back to Master List</button>
                    </div>
                    <fieldset id="qmFields">
                        <div class="mb-3">
                            <label class="form-label" for="qmPoint">Category Title <span class="text-danger">*</span></label>
                            <input type="text" id="qmPoint" class="form-control" required maxlength="255" placeholder="e.g. Clear task list for team">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="qmEvidence">Required Evidence <small class="text-muted">(optional)</small></label>
                            <textarea id="qmEvidence" class="form-control" maxlength="10000" rows="2" placeholder="Task list, follow-up notes, design brief..."></textarea>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h6 class="mb-0" style="color:#203b60">Questions / Points</h6>
                            <strong id="qmPreview" aria-live="polite">Preview score: —</strong>
                        </div>
                        <div class="qm-question text-muted" style="font-size:12px;font-weight:600">
                            <span>No.</span><span>Question / Point</span><span></span>
                        </div>
                        <div id="qmQuestions"></div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="qmAddQuestion">+ Add Point</button>
                            <small class="text-muted">Radio buttons are a preview only. Category score = average of all ratings × 20%.</small>
                        </div>
                    </fieldset>
                    <div class="d-flex justify-content-end mt-3 gap-2">
                        <button type="button" class="btn btn-outline-secondary" id="qmCancel">Cancel</button>
                        <button type="submit" class="btn kpi-btn" id="qmSave">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('kpiQuestionnaireModal');
    if (!modal) return;
    const byId = id => document.getElementById(id);
    const list = byId('qmList'), form = byId('qmForm'), tbody = byId('qmRows');
    const errorBox = byId('qmError'), successBox = byId('qmSuccess');
    const add = byId('qmAdd'), refresh = byId('qmRefresh'), save = byId('qmSave');
    const point = byId('qmPoint'), evidence = byId('qmEvidence'), search = byId('qmSearch');
    const qRows = byId('qmQuestions'), qAdd = byId('qmAddQuestion'), previewLabel = byId('qmPreview');
    let serial = 0;
    const baseUrl = modal.dataset.indexUrl.replace(/\/$/, '');
    const csrf = form.querySelector('[name="_token"]').value;
    let records = [];
    let editId = null, busy = false, loaded = false, original = '';

    function feedback(type, text) {
        const box = type === 'error' ? errorBox : successBox;
        const other = type === 'error' ? successBox : errorBox;
        other.hidden = true;
        box.textContent = text || '';
        box.hidden = !text;
    }
    function clearFeedback() { errorBox.hidden = true; successBox.hidden = true; }
    function setBusy(value) {
        busy = value;
        modal.setAttribute('aria-busy', String(value));
        add.disabled = value || !loaded;
        refresh.disabled = value;
        refresh.innerHTML = value ? '<span class="qm-spinner" aria-hidden="true"></span>Please wait...' : 'Refresh';
        byId('qmFields').disabled = value;
        byId('qmBack').disabled = value;
        byId('qmCancel').disabled = value;
        save.disabled = value;
        save.innerHTML = value ? '<span class="qm-spinner" aria-hidden="true"></span>Please wait...' : 'Save Category';
        tbody.querySelectorAll('button').forEach(btn => btn.disabled = value);
        refreshPreview();
    }
    async function api(url, method = 'GET', data = null) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const opts = { method, headers, credentials: 'same-origin', cache: 'no-store' };
        if (data !== null) { headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(data); }
        const response = await fetch(url, opts);
        let body = {};
        try { body = await response.json(); } catch (_) { /* Handle HTML or expired sessions below. */ }
        if (!response.ok || (method === 'GET' ? !Array.isArray(body.questionnaires) : typeof body.message !== 'string')) {
            const errors = body.errors ? Object.values(body.errors).flat().join(' • ') : '';
            throw new Error(errors || body.message || (response.status === 419 ? 'Session expired. Reload the page.' : 'Request failed. Check your connection or permissions.'));
        }
        return body;
    }
    function placeholder(message) {
        tbody.replaceChildren();
        const row = tbody.insertRow(), cell = row.insertCell();
        cell.colSpan = 6;
        cell.className = 'text-center text-muted p-4';
        cell.textContent = message;
    }
    function td(row, text, cls = '') {
        const cell = row.insertCell();
        cell.className = cls;
        cell.textContent = text ?? '—';
        return cell;
    }
    function newButton(label, cls, handler) {
        const btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'btn btn-sm ' + cls; btn.textContent = label;
        btn.disabled = busy;
        btn.addEventListener('click', handler);
        return btn;
    }
    function render() {
        const keyword = search.value.trim().toLowerCase();
        const rows = records.filter(item => [
            item.point_name, item.required_evidence
        ].some(v => String(v ?? '').toLowerCase().includes(keyword)));
        byId('qmCount').textContent = records.length + ' categories · ' + records.filter(r => r.is_active).length + ' active';
        if (!rows.length) { placeholder('No master questionnaire found.'); return; }
        tbody.replaceChildren();
        rows.forEach((item, index) => {
            const row = tbody.insertRow();
            td(row, index + 1);
            const pointCell = td(row, item.point_name, 'qm-point');
            if (item.required_evidence) {
                const detail = document.createElement('small');
                detail.className = 'd-block text-muted';
                detail.textContent = item.required_evidence;
                pointCell.append(detail);
            }
            td(row, (item.questions || []).length, 'text-center');
            td(row, '1–5', 'text-center');
            const state = row.insertCell(), badge = document.createElement('span');
            badge.className = 'badge ' + (item.is_active ? 'bg-success text-white' : 'bg-secondary text-white');
            badge.textContent = item.is_active ? 'Active' : 'Inactive'; state.append(badge);
            const action = row.insertCell();
            const actions = document.createElement('div');
            actions.className = 'd-flex flex-wrap gap-1';
            actions.append(newButton('Edit', 'btn-outline-primary', () => openEditor(item)));
            actions.append(newButton(item.is_active ? 'Off' : 'On', item.is_active ? 'btn-outline-warning' : 'btn-outline-success', () => toggle(item)));
            action.append(actions);
        });
    }
    async function load(keepFeedback = false) {
        if (!keepFeedback) clearFeedback();
        setBusy(true);
        if (!loaded) placeholder('Loading questionnaires…');
        try {
            const data = await api(modal.dataset.indexUrl);
            records = data.questionnaires;
            loaded = true;
            render();
        } catch (err) {
            if (!loaded) placeholder('Unable to load master questionnaires.');
            feedback('error', err.message);
        } finally { setBusy(false); }
    }
    function questionRows() { return Array.from(qRows.querySelectorAll('.qm-question')); }
    function refreshPreview() {
        const rows = questionRows();
        const selected = [];
        rows.forEach((row, i) => {
            row.querySelector('.qm-number').textContent = String(i + 1) + '.';
            const checked = row.querySelector('input[type="radio"]:checked');
            if (checked) selected.push(Number(checked.value));
            row.querySelector('.qm-remove').disabled = busy || rows.length <= 1;
        });
        const complete = rows.length > 0 && selected.length === rows.length;
        const score = complete ? (selected.reduce((sum, rating) => sum + rating, 0) / rows.length * 20).toFixed(2).replace(/\.00$/, '') + '%' : '—';
        previewLabel.textContent = 'Preview score: ' + score + ' (' + selected.length + '/' + rows.length + ')';
        previewLabel.className = complete ? 'text-success' : 'text-muted';
        qAdd.disabled = busy || rows.length >= 255;
        save.disabled = busy || rows.length < 1;
    }
    function addQuestion(question = '') {
        if (questionRows().length >= 255) return;
        const row = document.createElement('div');
        row.className = 'qm-question';
        const number = document.createElement('span'); number.className = 'qm-number';
        const input = document.createElement('textarea');
        input.id = 'qmQuestion_' + (++serial); input.className = 'form-control qm-input-question';
        input.rows = 2; input.maxLength = 1000; input.required = true;
        input.setAttribute('aria-label', 'Question / point'); input.placeholder = 'Enter question / point'; input.value = question;
        const remove = newButton('×', 'btn-outline-danger qm-remove', () => {
            if (busy || questionRows().length <= 1) return;
            row.remove(); refreshPreview();
        });
        remove.setAttribute('aria-label', 'Remove question');
        const ratings = document.createElement('div');
        ratings.className = 'qm-ratings';
        ratings.setAttribute('role', 'radiogroup');
        ratings.setAttribute('aria-label', 'Preview rating for question');
        for (let n = 1; n <= 5; n++) {
            const label = document.createElement('label'); label.className = 'qm-rating';
            const radio = document.createElement('input');
            radio.type = 'radio'; radio.name = 'qmPreview_' + serial; radio.value = String(n);
            radio.setAttribute('aria-label', n + ' (' + (n * 20) + '%)');
            radio.addEventListener('change', refreshPreview);
            const content = document.createElement('span');
            const score = document.createElement('strong'); score.textContent = String(n);
            content.append(score, document.createTextNode((n * 20) + '%'));
            label.append(radio, content); ratings.append(label);
        }
        row.append(number, input, remove, ratings);
        qRows.append(row); refreshPreview();
    }
    function payload() {
        return {
            point_name: point.value.trim(), required_evidence: evidence.value.trim() || null,
            questions: questionRows().map(row => ({
                question: row.querySelector('.qm-input-question').value.trim()
            }))
        };
    }
    function openEditor(item = null) {
        if (!loaded || busy) return;
        clearFeedback();
        editId = item?.id ?? null;
        point.value = item?.point_name || '';
        evidence.value = item?.required_evidence || '';
        qRows.replaceChildren();
        const questions = item?.questions || [];
        if (questions.length) {
            questions.forEach(q => addQuestion(q.question));
        } else {
            for (let i = 0; i < 5; i++) addQuestion('');
        }
        byId('qmFormTitle').textContent = item ? 'Edit Category' : 'Add Category';
        list.hidden = true; form.hidden = false;
        original = JSON.stringify(payload());
        refreshPreview();
        point.focus();
    }
    function isDirty() { return !form.hidden && original !== JSON.stringify(payload()); }
    function returnToList(force = false) {
        if (busy && !force) return;
        if (!force && isDirty() && !window.confirm('Discard unsaved questionnaire changes?')) return;
        form.hidden = true; list.hidden = false; clearFeedback();
    }
    qAdd.addEventListener('click', () => {
        if (!busy) {
            addQuestion('');
            qRows.lastElementChild?.querySelector('textarea')?.focus();
        }
    });
    add.addEventListener('click', () => openEditor());
    refresh.addEventListener('click', () => { if (!busy) load(); });
    search.addEventListener('input', () => { if (loaded) render(); });
    byId('qmBack').addEventListener('click', () => returnToList());
    byId('qmCancel').addEventListener('click', () => returnToList());
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !form.reportValidity()) return;
        const data = payload();
        if (!data.point_name || data.questions.some(q => !q.question)) {
            feedback('error', 'Complete the category title and every question.'); return;
        }
        if (new Set(data.questions.map(q => q.question.toLowerCase())).size !== data.questions.length) {
            feedback('error', 'Questions must be different.'); return;
        }
        clearFeedback();
        setBusy(true);
        try {
            const result = await api(editId === null ? modal.dataset.storeUrl : baseUrl + '/' + editId, editId === null ? 'POST' : 'PUT', data);
            returnToList(true);
            feedback('success', result.message || 'Questionnaire saved.');
            await load(true);
        } catch (err) { feedback('error', err.message); }
        finally { setBusy(false); }
    });
    async function toggle(item) {
        if (busy) return;
        const action = item.is_active ? 'Deactivate' : 'Activate';
        if (!window.confirm(action + ' "' + item.point_name + '"?')) return;
        clearFeedback();
        setBusy(true);
        try {
            const result = await api(baseUrl + '/' + item.id + '/status', 'PATCH', { is_active: !item.is_active });
            feedback('success', result.message);
            await load(true);
        } catch (err) { feedback('error', err.message); }
        finally { setBusy(false); }
    }
    modal.addEventListener('show.bs.modal', () => {
        form.hidden = true; list.hidden = false; search.value = '';
        if (!busy) load();
    });
    modal.addEventListener('hide.bs.modal', event => {
        if (busy || (isDirty() && !window.confirm('Discard unsaved questionnaire changes?'))) event.preventDefault();
    });
});
</script>
