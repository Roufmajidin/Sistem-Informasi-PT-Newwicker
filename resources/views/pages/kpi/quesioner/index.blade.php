@extends('master.master')

@section('content')
<style>
#kq-page { --navy:#203b60; --line:#e2e8f0; max-width:1040px; margin:24px auto; padding:0 16px 100px; color:#25354a; font-size:14px; }
#kq-page * { box-sizing:border-box; }
#kq-page [hidden] { display:none!important; }
#kq-page h1 { margin:0 0 6px; color:var(--navy); font-size:26px; font-weight:700; }
#kq-page .kq-muted { color:#64748b; font-size:13px; }
#kq-page .kq-header { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:22px; }
#kq-page .kq-period { padding:8px 13px; border:1px solid var(--line); background:#fff; font-weight:600; border-radius:8px; }
#kq-page .kq-card { background:#fff; border:1px solid var(--line); border-radius:10px; margin-bottom:16px; overflow:hidden; box-shadow:0 2px 8px #203b6008; }
#kq-page .kq-card-head { padding:16px 20px; background:#f5f7fa; border-bottom:1px solid var(--line); }
#kq-page .kq-card-head h2 { font-size:16px; font-weight:700; margin:0 0 4px; color:var(--navy); }
#kq-page .kq-scale { display:flex; justify-content:flex-end; gap:14px; padding:11px 20px; font-size:12px; color:#64748b; flex-wrap:wrap; }
#kq-page .kq-question { display:grid; grid-template-columns:minmax(0,1fr) minmax(230px, 300px); align-items:center; gap:14px; padding:14px 20px; border:0; border-top:1px solid var(--line); min-width:0; margin:0; }
#kq-page .kq-question-text { line-height:1.5; overflow-wrap:anywhere; font-weight:500; }
#kq-page .kq-options { display:grid; grid-template-columns:repeat(5,1fr); gap:6px; }
#kq-page .kq-option { position:relative; margin:0; cursor:pointer; }
#kq-page .kq-option input { position:absolute; opacity:0; top:0; left:0; width:100%; height:100%; cursor:pointer; margin:0; }
#kq-page .kq-option span { display:flex; align-items:center; justify-content:center; border:1px solid #d5dce5; color:#475569; background:#fff; border-radius:8px; height:40px; font-weight:700; transition:background .12s; pointer-events:none; }
#kq-page .kq-option input:checked + span { background:var(--navy); border-color:var(--navy); color:#fff; }
#kq-page .kq-option input:focus-visible + span { outline:3px solid #8bb6ed; outline-offset:2px; }
#kq-page .kq-actions { position:sticky; bottom:12px; z-index:2; display:flex; align-items:center; justify-content:space-between; gap:14px; padding:14px 18px; border:1px solid var(--line); border-radius:10px; box-shadow:0 5px 20px #203b6014; background:white; }
#kq-page .kq-progress { flex:1; max-width:270px; font-size:13px; }
#kq-page progress { display:block; width:100%; height:8px; margin-top:6px; accent-color:var(--navy); }
#kq-page .kq-btn { appearance:none; border:1px solid var(--navy); background:var(--navy); color:#fff; padding:10px 18px; font-weight:600; border-radius:7px; cursor:pointer; white-space:nowrap; }
#kq-page .kq-btn.secondary { background:#fff; border-color:#d5dce5; color:#334155; }
#kq-page .kq-btn.danger { background:#b42318; border-color:#b42318; }
#kq-page .kq-btn:disabled { opacity:.65; cursor:wait; }
#kq-page .kq-state { padding:32px 24px; text-align:center; }
#kq-page .kq-state h2 { color:var(--navy); font-size:20px; margin:8px 0; }
#kq-page .kq-complete-icon { width:48px; height:48px; line-height:48px; margin:auto; font-size:27px; color:#18764a; background:#e8f7ef; border-radius:50%; }
#kq-page dialog { border:0; border-radius:12px; padding:24px; width:min(440px,calc(100vw - 32px)); color:#25354a; box-shadow:0 16px 70px #0f172a30; }
#kq-page dialog::backdrop { background:#0f172a85; }
#kq-page dialog h2 { font-size:19px; font-weight:700; color:var(--navy); margin:0 0 10px; }
#kq-page .kq-dialog-buttons { display:flex; justify-content:flex-end; gap:10px; margin-top:24px; }
#kq-page .kq-toast { position:fixed; z-index:20000; right:20px; bottom:24px; width:min(360px,calc(100vw - 40px)); padding:14px 16px; color:white; border-radius:8px; background:#176844; box-shadow:0 8px 30px #0003; }
#kq-page .kq-toast.error { background:#a62620; }
#kq-page .kq-spinner { display:inline-block; width:15px; height:15px; margin-right:7px; border:2px solid #ffffff66; border-top-color:#fff; border-radius:50%; vertical-align:-2px; animation:kq-spin .7s linear infinite; }
@keyframes kq-spin { to { transform:rotate(360deg); } }
@media(max-width:650px) {
    #kq-page { margin:16px auto; padding:0 10px 80px; }
    #kq-page .kq-question { grid-template-columns:1fr; gap:10px; padding:14px; }
    #kq-page .kq-card-head, #kq-page .kq-scale { padding:12px 14px; }
    #kq-page .kq-scale { justify-content:space-between; gap:6px; }
    #kq-page .kq-actions { flex-wrap:wrap; bottom:8px; padding:12px; }
    #kq-page .kq-progress { max-width:none; min-width:100px; }
}
@media(prefers-reduced-motion:reduce) { #kq-page .kq-spinner { animation:none; } }
</style>

<div id="kq-page">
    <header class="kq-header">
        <div>
            <h1>KPI Questionnaire</h1>
            <div class="kq-muted">Evaluation of <strong>{{ $target->name }}</strong> · Director</div>
        </div>
        <span class="kq-period">{{ $periodLabel }}</span>
    </header>

    <div class="kq-card kq-state" id="kq-completed" @if(!$completed) hidden @endif>
        <div class="kq-complete-icon" aria-hidden="true">✓</div>
        <h2>Questionnaire completed</h2>
        <p class="kq-muted" id="kq-completed-message">
            @if($completed)
                Submitted on {{ $completed->tanggal_isi->format('d/m/Y H:i') }} WIB.
            @else
                Your answers have been saved successfully.
            @endif
        </p>
        <p>You can submit a new questionnaire next month.</p>
    </div>

    @if(!$completed && !$ready)
        <div class="kq-card kq-state">
            <h2>Questionnaire unavailable</h2>
            <p class="kq-muted">There are no complete active questionnaire categories. Please contact the KPI administrator.</p>
        </div>
    @elseif($ready)
        <form method="POST" action="{{ route('quesioner_kpi.store') }}" id="kq-form">
            @csrf
            <input type="hidden" name="periode" value="{{ $period }}">
            <input type="hidden" name="version" value="{{ $version }}">

            <div class="kq-card" style="padding:14px 18px;">
                Select one rating for every question.
                <div class="kq-muted" style="margin-top:5px;">1 = Very poor (20%) · 2 = Poor (40%) · 3 = Fair (60%) · 4 = Good (80%) · 5 = Excellent (100%)</div>
            </div>

            @foreach($categories as $category)
                <section class="kq-card" aria-labelledby="kq-cat-{{ $category->id }}">
                    <div class="kq-card-head">
                        <h2 id="kq-cat-{{ $category->id }}">{{ $category->point_name }}</h2>
                        @if($category->required_evidence)
                            <div class="kq-muted">{{ $category->required_evidence }}</div>
                        @endif
                    </div>
                    <div class="kq-scale"><span>1 · Very poor</span><span>5 · Excellent</span></div>
                    @foreach($category->questions as $question)
                        <div class="kq-question" role="group" aria-labelledby="kq-question-{{ $question->id }}">
                            <div class="kq-question-text" id="kq-question-{{ $question->id }}">{{ $loop->iteration }}. {{ $question->question }}</div>
                            <div class="kq-options">
                                @foreach(range(1,5) as $rating)
                                    <label class="kq-option">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $rating }}" required
                                            aria-label="{{ $rating }} ({{ $rating * 20 }}%)"
                                            @checked((string) old('answers.'.$question->id) === (string) $rating)>
                                        <span>{{ $rating }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach

            <div class="kq-actions">
                <div class="kq-progress">
                    <span id="kq-progress-label" aria-live="polite">0 / {{ $totalQuestions }} answered</span>
                    <progress id="kq-progress" max="{{ $totalQuestions }}" value="0"></progress>
                </div>
                <button class="kq-btn" type="submit" id="kq-submit">
                    <span class="kq-spinner" id="kq-spinner" hidden></span><span id="kq-submit-label">Submit Questionnaire</span>
                </button>
            </div>
        </form>
        <dialog id="kq-dialog" aria-labelledby="kq-dialog-title" aria-describedby="kq-dialog-text">
            <h2 id="kq-dialog-title">Are you sure?</h2>
            <p id="kq-dialog-text"></p>
            <div class="kq-dialog-buttons">
                <button type="button" class="kq-btn secondary" id="kq-cancel" autofocus>Cancel</button>
                <button type="button" class="kq-btn" id="kq-confirm">Yes</button>
            </div>
        </dialog>
    @endif
    <div id="kq-toast" class="kq-toast" role="status" aria-live="polite" hidden></div>
</div>

<script>
(() => {
    const page = document.getElementById('kq-page');
    const form = document.getElementById('kq-form');
    const toast = document.getElementById('kq-toast');
    let toastTimer;
    function notify(message, error = false) {
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.classList.toggle('error', error);
        toast.setAttribute('role', error ? 'alert' : 'status');
        toast.hidden = false;
        toastTimer = setTimeout(() => { toast.hidden = true; }, 6500);
    }
    const flash = @json(session('success'));
    const initialError = @json($errors->first());
    if (flash) notify(flash);
    if (initialError) notify(initialError, true);
    if (!form) return;

    const dialog = document.getElementById('kq-dialog');
    const confirmBtn = document.getElementById('kq-confirm');
    const cancelBtn = document.getElementById('kq-cancel');
    const submitBtn = document.getElementById('kq-submit');
    const spinner = document.getElementById('kq-spinner');
    const progress = document.getElementById('kq-progress');
    const total = Number(progress.max);
    let dirty = false, busy = false, saved = false, action = null;

    function updateProgress() {
        const answered = form.querySelectorAll('input[type=radio]:checked').length;
        progress.value = answered;
        document.getElementById('kq-progress-label').textContent = answered + ' / ' + total + ' answered';
        return answered;
    }
    dirty = updateProgress() > 0;
    form.addEventListener('change', () => { dirty = true; updateProgress(); });

    // Browsers only allow their native unsaved-changes dialog for reload, close,
    // and external/browser-back navigation; custom dialog is for in-app links.
    const unload = event => {
        if (!saved && (dirty || busy)) {
            event.preventDefault();
            event.returnValue = '';
        }
    };
    window.addEventListener('beforeunload', unload);
    window.addEventListener('pageshow', event => {
        // A BFCache restore after submission must not revive a fillable form.
        if (event.persisted && saved) window.location.reload();
    });

    function ask(title, message, yes, danger, callback) {
        if (dialog.open) return;
        if (typeof dialog.showModal !== 'function') {
            if (window.confirm(title + '\n' + message)) callback();
            return;
        }
        document.getElementById('kq-dialog-title').textContent = title;
        document.getElementById('kq-dialog-text').textContent = message;
        confirmBtn.textContent = yes;
        confirmBtn.classList.toggle('danger', danger);
        action = callback;
        dialog.showModal();
    }
    cancelBtn.addEventListener('click', () => { action = null; dialog.close(); });
    dialog.addEventListener('cancel', () => { action = null; });
    confirmBtn.addEventListener('click', () => {
        const callback = action;
        action = null;
        dialog.close();
        if (callback) callback();
    });

    function loading(value) {
        busy = value;
        submitBtn.disabled = value;
        spinner.hidden = !value;
        document.getElementById('kq-submit-label').textContent = value ? 'Please wait...' : 'Submit Questionnaire';
        form.setAttribute('aria-busy', String(value));
        form.querySelectorAll('input[type=radio]').forEach(input => input.disabled = value);
    }

    async function submitAnswers() {
        if (busy || saved) return;
        const payload = new FormData(form);
        loading(true);
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: payload, credentials: 'same-origin',
                headers: {'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest'}
            });
            const data = await response.json().catch(() => null);
            if (!response.ok || !data || response.redirected) {
                const first = data?.errors ? Object.values(data.errors).flat()[0] : null;
                const message = first || data?.message || (response.status === 419
                    ? 'Your session has expired. Please reload and sign in again.'
                    : 'Unable to submit. Please check your connection and try again.');
                notify(message, true);
                return;
            }
            saved = true;
            dirty = false;
            window.removeEventListener('beforeunload', unload);
            form.hidden = true;
            document.getElementById('kq-completed').hidden = false;
            notify(data.message || 'Questionnaire submitted successfully.');
            page.scrollIntoView({behavior:'smooth', block:'start'});
        } catch (error) {
            notify('Unable to confirm submission. Check your connection or reload to verify whether it was saved.', true);
        } finally {
            loading(false);
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (busy || saved) return;
        if (updateProgress() !== total || !form.reportValidity()) {
            notify('Please answer all questions before submitting.', true);
            return;
        }
        ask('Are you sure?', 'Submit your questionnaire? You can only submit once per month.',
            'Yes, submit', false, submitAnswers);
    });

    document.addEventListener('click', event => {
        if ((!dirty && !busy) || saved || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || /^(javascript:|mailto:|tel:)/i.test(href)) return;
        const destination = new URL(link.href, location.href);
        if (!['http:', 'https:'].includes(destination.protocol)) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (busy) { notify('Please wait until the submission finishes.', true); return; }
        ask('Are you sure?', 'Quit the questionnaire before saving? Your unsaved answers will be lost.',
            'Yes, discard', true, () => {
                dirty = false;
                window.removeEventListener('beforeunload', unload);
                location.assign(destination.href);
            });
    }, true);
})();
</script>
@endsection
