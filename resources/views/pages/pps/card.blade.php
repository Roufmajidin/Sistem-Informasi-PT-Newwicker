<!doctype html>
<html lang="id">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PPS Card</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap">
<style>
    * {
        box-sizing: border-box
    }

    body {
        font: 14px Arial, sans-serif;
        background: #f0f0f0;
        color: #323232;
        margin: 0;
        padding: 24px
    }

    main {
        max-width: 1100px;
        margin: auto;
        background: white;
        border: 1px solid #323232
    }

    h1 {
        margin: 0;
        background: #323232;
        color: white;
        text-align: center;
        font-size: 24px;
        padding: 12px
    }

    .toolbar {
        max-width: 1100px;
        margin: 0 auto 12px;
        display: flex;
        gap: 8px;
        justify-content: flex-end
    }

    button {
        cursor: pointer;
        border: 1px solid #d5d5d5;
        background: white;
        color: #323232;
        border-radius: 4px;
        padding: 7px 12px;
        font-weight: bold
    }

    button:hover {
        background: #e8e8e8
    }

    .head {
        display: grid;
        grid-template-columns: 1fr 180px;
        border-bottom: 2px solid #323232
    }

    .meta {
        display: grid;
        grid-template-columns: 30% 1fr
    }

    .label {
        background: #e6e6e6;
        font-weight: bold;
        padding: 8px;
        display: flex;
        justify-content: space-between
    }

    .meta input {
        font-weight: bold
    }

    .photo {
        margin: 6px;
        border: 1px solid #bbb;
        display: grid;
        place-items: center;
        min-height: 110px;
        cursor: pointer;
        text-align: center;
        color: #222
    }

    .photo img {
        max-width: 100%;
        max-height: 160px;
        object-fit: contain
    }

    input,
    textarea {
        font: inherit;
        color: inherit;
        border: 0;
        background: transparent;
        width: 100%;
        padding: 7px;
        outline: none
    }

    input:focus,
    textarea:focus {
        box-shadow: inset 0 0 0 1px #757575
    }

    textarea {
        resize: none;
        display: block;
        min-height: 32px;
        overflow: hidden
    }

    .point {
        display: grid;
        grid-template-columns: 29.5% 1fr;
        border-bottom: 1px solid #e5e5e5
    }

    .name {
        background: #e6e6e6;
        display: flex;
        align-items: flex-start
    }

    .name input {
        font-weight: bold;
        text-transform: uppercase
    }

    .name span {
        padding: 8px
    }

    .lines {
        min-width: 0
    }

    .line {
        display: flex;
        align-items: flex-start;
        background: #f7f7f7
    }

    .line:nth-child(even) {
        background: white
    }

    .line button {
        border: 0;
        background: transparent;
        padding: 7px;
        color: #686868;
        font-size: 12px
    }

    .add {
        display: grid;
        grid-template-columns: 29.5% 1fr;
        background: #f7f7f7
    }

    .add button {
        text-align: left;
        border: 0;
        border-radius: 0;
        background: #f3f3f3
    }

    .remove {
        font-size: 12px;
        border: 0;
        background: transparent;
        padding: 7px
    }

    .approval {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        border-top: 1px solid #323232;
        margin-top: 24px
    }

    .approval div {
        text-align: center;
        border-right: 1px solid #d5d5d5;
        font-size: 11px;
        padding: 8px;
        min-height: 85px
    }

    .approval input {
        text-align: center;
        margin-top: 35px
    }

    @media(max-width:600px) {
        body {
            padding: 8px
        }

        h1 {
            font-size: 17px
        }

        .head {
            grid-template-columns: 1fr 100px
        }

        .point,
        .add {
            grid-template-columns: 36% 1fr
        }

        .approval {
            grid-template-columns: repeat(4, 1fr)
        }
    }

    @media print {
        body {
            padding: 0;
            background: white
        }

        main {
            max-width: none
        }

        .toolbar,
        button,
        .add {
            display: none !important
        }

        .point {
            break-inside: avoid
        }

        input,
        textarea {
            box-shadow: none !important
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact
        }

        @page {
            size: A4;
            margin: 10mm
        }
    }

    body {
        padding: 24px;
        font-size: 14px
    }

    main {
        --label: 24%;
        max-width: 1100px;
        border: 1px solid #dddddd;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 18px #1736530b
    }

    h1 {
        text-align: left;
        padding: 24px 28px;
        font-size: 23px
    }

    .head {
        margin: 0 24px;
        border-bottom: 1px solid #d7d7d7;
        grid-template-columns: minmax(0, 1fr) 160px
    }

    .meta {
        display: contents
    }

    .head {
        display: grid;
        grid-template-columns: var(--label) minmax(0, 1fr) 160px;
        grid-template-rows: repeat(4, minmax(48px, auto))
    }

    .meta .label {
        grid-column: 1;
        background: #f4f4f4;
        border-bottom: 1px solid #dedede;
        padding: 14px 12px;
        align-items: center
    }

    .meta input {
        grid-column: 2;
        border-bottom: 1px solid #dedede;
        padding: 12px;
        min-width: 0
    }

    .photo {
        grid-column: 3;
        grid-row: 1/5;
        margin: 8px;
        border: 1px dashed #c7c7c7;
        border-radius: 6px;
        min-width: 0
    }

    .section-title {
        margin: 24px 24px 0;
        background: #efefef;
        border-left: 4px solid #6c6c6c;
        padding: 13px;
        font-weight: bold;
        letter-spacing: .7px;
        font-size: 13px
    }

    #points,
    .add {
        margin: 0 24px
    }

    .point,
    .add {
        grid-template-columns: var(--label) minmax(0, 1fr)
    }

    .point {
        border-bottom: 1px solid #d7d7d7
    }

    .name {
        background: #ededed;
        border-right: 1px solid #dedede;
        gap: 4px;
        padding: 10px 8px 10px 12px;
        align-items: flex-start;
        min-width: 0
    }

    .name input {
        min-width: 0;
        padding: 8px 0;
        line-height: 20px
    }

    .name span {
        padding: 8px 0
    }

    .name button {
        flex: none;
        border: 1px solid #d4d4d4;
        border-radius: 5px;
        padding: 5px 8px;
        background: #f7f7f7;
        margin-top: 2px
    }

    .lines {
        padding: 6px 10px;
        background: white
    }

    .line,
    .line:nth-child(even) {
        background: white;
        gap: 7px;
        padding: 5px 0;
        align-items: flex-start
    }

    .line textarea {
        border: 1px solid #dadada;
        border-radius: 5px;
        padding: 9px 10px;
        min-height: 38px;
        line-height: 18px;
        min-width: 0
    }

    .line button {
        border: 1px solid #d4d4d4;
        background: #f2f2f2;
        border-radius: 5px;
        padding: 8px;
        flex: none
    }

    .line button:last-child {
        background: white;
        color: #595959
    }

    .add {
        border-bottom: 1px solid #dedede;
        background: #f8f8f8
    }

    .add button {
        padding: 12px;
        background: #efefef
    }

    .approval {
        margin: 24px;
        border: 1px solid #d7d7d7;
        border-radius: 6px;
        overflow: hidden
    }

    .approval div {
        background: #f9f9f9
    }

    .approval div:last-child {
        border: 0
    }

    .toolbar {
        flex-wrap: wrap
    }

    .toolbar button:last-of-type {
        background: #5c5c5c;
        color: white
    }

    @media(max-width:600px) {
        body {
            padding: 8px
        }

        main {
            --label: 34%
        }

        h1 {
            padding: 16px;
            font-size: 18px
        }

        .head {
            grid-template-columns: var(--label) minmax(0, 1fr) 75px
        }

        .head,
        #points,
        .add,
        .approval {
            margin-left: 8px;
            margin-right: 8px
        }

        .section-title {
            margin-left: 8px;
            margin-right: 8px
        }

        .name {
            padding: 6px;
            gap: 2px
        }

        .name input {
            font-size: 12px
        }

        .lines {
            padding: 4px
        }

        .line {
            gap: 3px
        }

        .line button {
            padding: 6px
        }

        .meta .label {
            font-size: 11px;
            padding: 8px
        }

        .meta input {
            font-size: 12px;
            padding: 6px
        }
    }

    @media print {
        body {
            padding: 0
        }

        main {
            border: 0;
            box-shadow: none;
            --label: 28%
        }

        .head,
        #points,
        .approval,
        .section-title {
            margin-left: 0;
            margin-right: 0
        }

        .line textarea {
            border: 0;
            padding: 4px
        }

        .name {
            padding: 4px 8px
        }

        .lines {
            padding: 2px 8px
        }

        .line {
            padding: 0
        }

        .photo {
            border: 0
        }

        .approval {
            break-inside: avoid
        }
    }

    .approval div {
        padding: 0;
        display: flex;
        flex-direction: column;
        min-width: 0
    }

    .approval strong {
        padding: 10px 4px;
        background: #efefef;
        border-bottom: 1px solid #d7d7d7
    }

    .approval .sign-space {
        display: block;
        min-height: 70px;
        background: white
    }

    .approval input {
        margin: 0;
        border-top: 1px solid #d7d7d7;
        padding: 10px 3px;
        font-weight: bold;
        font-size: 12px
    }

    .approval {
        margin-top: 0
    }

    @media print {
        .approval .sign-space {
            min-height: 55px
        }

        .approval input {
            font-size: 10px
        }
    }

    .pps-notes {
        margin: 0 24px;
        border: 1px solid #d7d7d7;
        border-top: 0;
        padding: 6px 10px
    }

    .pps-notes .line textarea {
        flex: 1
    }

    .notes-add {
        margin: 0 24px;
        padding: 8px 10px;
        border-bottom: 1px solid #d7d7d7;
        background: #f8f8f8
    }

    @media(max-width:600px) {

        .pps-notes,
        .notes-add {
            margin-left: 8px;
            margin-right: 8px
        }
    }

    @media print {
        .pps-notes {
            margin: 0
        }

        .notes-add {
            display: none
        }

        .pps-notes .line {
            break-inside: avoid
        }
    }

    /* Flat monochrome document theme */
    body {
        background: #f5f5f5;
        color: #222
    }

    main {
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 0;
        box-shadow: none
    }

    h1 {
        background: #fff;
        color: #222;
        border-bottom: 2px solid #333;
        text-align: center
    }

    .section-title {
        background: #eee;
        border-left: 0;
        border-top: 1px solid #aaa;
        border-bottom: 1px solid #aaa;
        letter-spacing: .4px
    }

    .meta .label,
    .name,
    .approval strong {
        background: #f5f5f5
    }

    .approval div,
    .add,
    .notes-add,
    .add button {
        background: #fff
    }

    .head,
    .point,
    .add,
    .pps-notes,
    .notes-add,
    .approval,
    .approval strong,
    .approval input,
    .meta .label,
    .meta input,
    .name {
        border-color: #ccc
    }

    .approval {
        border-radius: 0
    }

    .photo {
        border-color: #aaa;
        border-radius: 0
    }

    button,
    .name button,
    .line button,
    .line textarea {
        border-radius: 0;
        background: #fff;
        color: #333;
        border-color: #ccc
    }

    .line button:last-child {
        color: #333
    }

    .toolbar button:last-of-type {
        background: #333;
        color: #fff
    }

    button:hover,
    .name button:hover,
    .line button:hover,
    .add button:hover {
        background: #eee
    }

    input:focus,
    textarea:focus {
        box-shadow: inset 0 0 0 1px #777
    }

    @media print {
        body {
            background: #fff
        }

        main {
            border: 0
        }

        .line textarea {
            border: 0
        }

        .photo {
            border: 0
        }

        h1 {
            padding: 12px 0
        }

        .section-title {
            background: #eee
        }
    }

    /* Poppins typography */
    body {
        font-family: 'Poppins', Arial, sans-serif;
        font-size: 13px
    }

    button,
    input,
    textarea {
        font-family: inherit
    }

    h1 {
        font-weight: 600;
        letter-spacing: .2px
    }

    .section-title,
    .label,
    .name input,
    .meta input,
    .approval strong {
        font-weight: 600
    }

    .approval input {
        font-weight: 500
    }
</style>
<div class="toolbar"><button id="dbSave" onclick="dbSave()">Save PPS</button><label>Tanggal <input type="date"
            id="ppsDate"></label><button onclick="save()">Save JSON</button><button
        onclick="document.getElementById('load').click()">Open JSON</button><button onclick="print()">Print /
        PDF</button><input hidden type="file" id="load" accept=".json"></div>
<main>
    <h1>PRE PRODUCTION SAMPLE CARD</h1>
    <div class="section-title">01 · PRODUCT SPECIFICATION</div>
    <div class="head">
        <div class="meta">
            <div class="label">PFI <span>:</span></div><input id="pfi">
            <div class="label">PRODUCT NAME <span>:</span></div><input id="product">
            <div class="label">ARTICLE CODE <span>:</span></div><input id="article" placeholder="Isi Article Code">
            <div class="label">OVER ALL SIZE <span>:</span></div><input id="size">
        </div><label class="photo" id="photoLabel"><span>Upload image<br>tap here</span><input hidden type="file"
                id="photo" accept="image/*"></label>
    </div>
    <div class="section-title">02 · MATERIAL &amp; TECHNICAL DETAILS</div>
    <div id="points"></div>
    <div class="add"><button onclick="addPoint('', [''],true)">+ POINT</button>
        <div></div>
    </div>
    <div class="section-title">03 · NOTES PPS</div>
    <div id="notes" class="pps-notes"></div>
    <div class="notes-add"><button onclick="addLine($('notes'),'',true)">+ NOTE</button></div>
    <div class="section-title">04 · APPROVAL</div>
    <div class="approval" id="approval"></div>
</main>
<script>
    const $ = id => document.getElementById(id); let photoData = ''; function resize(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px' } function addLine(parent, value = '', focus = false, after = null) { const row = document.createElement('div'); row.className = 'line'; const t = document.createElement('textarea'); t.rows = 1; t.value = value; t.placeholder = 'Isi keterangan'; t.oninput = () => resize(t); t.onkeydown = e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); addLine(parent, '', true, row) } }; const plus = document.createElement('button'); plus.textContent = '+'; plus.title = 'Tambah baris (Enter)'; plus.onclick = () => addLine(parent, '', true, row); const del = document.createElement('button'); del.textContent = '×'; del.title = 'Hapus baris'; del.onclick = () => { if (parent.id === 'notes' || parent.children.length > 1) row.remove(); else { t.value = ''; resize(t) } }; row.append(t, plus, del); after ? after.after(row) : parent.append(row); resize(t); if (focus) t.focus() }
    function addPoint(name = '', values = [''], focus = false) { const p = document.createElement('section'); p.className = 'point'; const left = document.createElement('div'); left.className = 'name'; const n = document.createElement('input'); n.value = name; n.placeholder = 'NAMA POINT'; const d = document.createElement('button'); d.className = 'remove'; d.textContent = '×'; d.title = 'Hapus point'; d.onclick = () => { if (confirm('Hapus point ini?')) p.remove() }; const colon = document.createElement('span'); colon.textContent = ':'; const a = document.createElement('button'); a.textContent = '+'; a.title = 'Tambah baris keterangan'; a.onclick = () => addLine(right, '', true); left.append(n, a, d, colon); const right = document.createElement('div'); right.className = 'lines'; p.append(left, right); $('points').append(p); (values.length ? values : ['']).forEach(v => addLine(right, v)); if (focus) n.focus() }
    function showPhoto(src) { photoData = src; const label = $('photoLabel'); label.querySelector('span')?.remove(); label.querySelector('img')?.remove(); if (src) { const im = document.createElement('img'); im.src = src; label.prepend(im) } else { const s = document.createElement('span'); s.textContent = 'Upload image tap here'; label.prepend(s) } } $('photo').onchange = e => { const f = e.target.files[0]; if (f) { if (!['image/png', 'image/jpeg', 'image/webp'].includes(f.type) || f.size > 2000000) { alert('Foto PNG/JPEG/WebP maksimal 2 MB'); return; } const r = new FileReader(); r.onload = () => showPhoto(r.result); r.readAsDataURL(f) } }; const approvers = [['R&D', 'Hafizh'], ['Purchasing', 'Bu Vivi'], ['Produksi', 'Pak Didin'], ['QC', 'Pak Bana'], ['QA', 'Pak Mista'], ['Marketing', 'Bu Eka'], ['Direksi', 'Mr. Stanley']]; approvers.forEach(([dept, name]) => { const d = document.createElement('div'); const h = document.createElement('strong'); h.textContent = dept; const space = document.createElement('span'); space.className = 'sign-space'; const input = document.createElement('input'); input.value = name; input.setAttribute('aria-label', 'Nama ' + dept); d.append(h, space, input); $('approval').append(d) }); const defaultPoints = () => [['MATERIAL RANGKA', 2], ['SUPPLIER RANGKA', 1], ['SIZE RANGKA', 1], ['MATERIAL ANYAM', 2], ['SUPPLIER ANYAM', 1], ['MATERIAL CUSHION', 1], ['SUPPLIER CUSHION', 1], ['AKSESORIS', 1]].map(([name, n]) => ({ name, values: Array(n).fill('') })); defaultPoints().forEach(p => addPoint(p.name, p.values)); addLine($('notes')); function save() { const data = { pfi: $('pfi').value, product: $('product').value, article: $('article').value, size: $('size').value, photo: photoData, points: [...$('points').children].map(p => ({ name: p.querySelector('input').value, values: [...p.querySelectorAll('textarea')].map(t => t.value) })), notes: [...$('notes').querySelectorAll('textarea')].map(t => t.value), approval: [...$('approval').querySelectorAll('input')].map(t => t.value) }; const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(data)], { type: 'application/json' })); a.download = 'PPS.json'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000) } $('load').onchange = async e => { try { const d = JSON.parse(await e.target.files[0].text()); if (!Array.isArray(d.points) || !d.points.every(p => typeof p.name === 'string' && Array.isArray(p.values))) throw Error();['pfi', 'product', 'article', 'size'].forEach(k => $(k).value = d[k] || ''); $('points').replaceChildren(); d.points.forEach(p => addPoint(p.name, p.values)); $('notes').replaceChildren(); (Array.isArray(d.notes) ? d.notes : ['']).forEach(v => addLine($('notes'), typeof v === 'string' ? v : '')); showPhoto(typeof d.photo === 'string' && d.photo.startsWith('data:image/') ? d.photo : ''); $('approval').querySelectorAll('input').forEach((t, i) => t.value = d.approval?.[i] || approvers[i][1]) } catch { alert('File JSON tidak valid') } e.target.value = '' }; window.addEventListener('resize', () => document.querySelectorAll('textarea').forEach(resize));

    let current = null, readonly = false, busy = false;
    function initPps(row, mode, date) { current = row?.id ?? null; readonly = mode === 'view'; document.querySelectorAll('input,textarea,button').forEach(e=>{e.disabled=false;if(e.tagName==='BUTTON')e.hidden=false;}); $('photo').value=''; $('load').value=''; const d = row?.data ?? {}; for (const [k, v] of Object.entries({ pfi: row?.pfi_code, product: row?.product_name, article: row?.article_code, size: d.size, ppsDate: row?.pps_date ?? date })) $(k).value = v ?? ''; $('points').replaceChildren(); (row ? (d.points ?? []) : defaultPoints()).forEach(p => addPoint(p.name, p.values)); $('notes').replaceChildren(); (row ? (d.notes ?? []) : ['']).forEach(v => addLine($('notes'), v)); showPhoto(d.photo ?? ''); $('approval').querySelectorAll('input').forEach((t, i) => t.value = row?.signature?.[i]?.name ?? approvers[i][1]); if (readonly) { document.querySelectorAll('input,textarea,button').forEach(e => { if (e.tagName === 'BUTTON') { if (e.textContent !== 'Print / PDF' && e.textContent !== 'Save JSON') e.hidden = true; } else e.disabled = true; }); } document.querySelectorAll('textarea').forEach(resize); }
    async function dbSave() { if (readonly || busy) return; busy = true; $('dbSave').disabled = true; try { await parent.ppsSave(current, { article_code: $('article').value, product_name: $('product').value, pfi_code: $('pfi').value, pps_date: $('ppsDate').value, data: { size: $('size').value, photo: photoData, points: [...$('points').children].map(p => ({ name: p.querySelector('input').value, values: [...p.querySelectorAll('textarea')].map(t => t.value) })), notes: [...$('notes').querySelectorAll('textarea')].map(t => t.value) }, signature: [...$('approval').querySelectorAll('input')].map((t, i) => ({ department: approvers[i][0], name: t.value })) }); } catch (e) { parent.ppsToast(e.message, true); } finally { busy = false; $('dbSave').disabled = false; } }
</script>

</html>