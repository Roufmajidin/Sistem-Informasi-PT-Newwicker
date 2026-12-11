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

#ppsPicker[hidden]{display:none!important} #ppsPicker{position:fixed;inset:0 auto 0 0;width:min(340px,90vw);z-index:1000;background:#fff;border-right:1px solid #ccc;box-shadow:5px 0 20px #0002;display:flex;flex-direction:column;padding:12px;gap:10px} #ppsPickerList{overflow:auto;flex:1;min-height:0} #ppsPickerList button{display:block;width:100%;text-align:left;margin-bottom:6px;overflow-wrap:anywhere} #ppsPickerSearch{border:1px solid #ccc} #ppsPicker small{display:block;color:#666} #ppsPicker header,#ppsPicker footer{display:flex;justify-content:space-between;align-items:center;gap:6px} .meta input[data-picker]{cursor:pointer} @media(min-width:1250px){body.pps-picker-open{padding-left:356px}} @media(max-width:1249px){#ppsPicker{box-shadow:8px 0 30px #0004}} @media screen{.name input{font-size:12px}.name{gap:3px}.name button{padding:5px 6px} main{--label:30%}} @media print{#ppsPicker{display:none!important}body.pps-picker-open{padding-left:0}}

@media screen {
 body { padding: 12px; font-size: 14px; }
 main, .toolbar { max-width: none; }
 main { --label: 32%; }
 #ppsPicker { width: min(320px, 90vw); box-sizing: border-box; }
 #ppsPickerList button { padding: 12px; font-size: 14px; }
 #ppsPickerSearch { font-size: 14px; }
 .name input { font-size: 13px; }
 .name button { padding: 5px 4px; }
 .head, #points, .add, .approval, .section-title, .pps-notes, .notes-add { margin-left: 12px; margin-right: 12px; }
}
@media screen and (min-width: 1050px) {
 body.pps-picker-open { padding-left: 332px; }
}
@media screen and (max-width: 1049px) {
 body.pps-picker-open { padding-left: 12px; }
}

.line textarea{flex:1;min-width:0;width:0}.pps-attach{position:relative;visibility:hidden;flex:none}.line:focus-within .pps-attach,.pps-attach.has-photos{visibility:visible}.pps-count{position:absolute;right:-5px;top:-7px;background:#2563eb;color:white;border-radius:12px;padding:1px 5px;font-size:10px}.pps-print-photos{display:none} #ppsGallery [hidden],#ppsZoom [hidden],.pps-count[hidden]{display:none!important} #ppsGallery,#ppsZoom{border:1px solid #ccc;padding:18px;width:min(900px,90vw);max-height:85vh;overflow:auto} #ppsGallery::backdrop,#ppsZoom::backdrop{background:#0008} #ppsGrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:15px 0} #ppsGrid img{width:100%;height:145px;object-fit:contain;cursor:zoom-in} #ppsZoom img{max-width:100%;max-height:72vh;object-fit:contain;cursor:zoom-out} @media print{#ppsGallery,#ppsZoom,.pps-attach{display:none!important}.pps-print-photos{display:flex;flex-wrap:wrap;gap:8px;flex-basis:100%}.pps-print-photos img{width:120px;height:100px;object-fit:contain}.line{flex-wrap:wrap}.line textarea{width:auto}}
</style>
<aside id="ppsPicker" hidden aria-label="Pilih PO"><header><strong id="ppsPickerTitle"></strong><button type="button" id="ppsPickerClose">×</button></header><input id="ppsPickerSearch" placeholder="Cari..." autocomplete="off"><div id="ppsPickerList" aria-live="polite"></div><footer><button type="button" id="ppsPickerPrev">‹</button><span id="ppsPickerPage"></span><button type="button" id="ppsPickerNext">›</button></footer><button type="button" id="ppsPickerManual">Tulis manual</button></aside>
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
            <div class="label">ARTICLE CODE <span>:</span></div><input id="article" placeholder="Pilih NW Code">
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
<dialog id="ppsGallery"><header style="display:flex;justify-content:space-between"><strong>Attachment Images</strong><button onclick="$('ppsGallery').close()">Tutup ×</button></header><p id="ppsGalleryText"></p><button id="ppsAddPhoto" onclick="$('ppsFiles').click()">+ Tambah foto</button><input hidden id="ppsFiles" type="file" multiple accept="image/png,image/jpeg,image/webp"><div id="ppsGrid"></div></dialog><dialog id="ppsZoom"><button onclick="$('ppsZoom').close()">Tutup ×</button><img id="ppsZoomImage" onclick="$('ppsZoom').close()"></dialog>
<script>
    const $ = id => document.getElementById(id); let photoData = ''; function resize(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px' } function addLine(parent, value = '', focus = false, after = null) { const row = document.createElement('div'); row.className = 'line'; const t = document.createElement('textarea'); t.rows = 1; t.value = value; t.placeholder = 'Isi keterangan'; t.oninput = () => resize(t); t.onkeydown = e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); addLine(parent, '', true, row) } }; const plus = document.createElement('button'); plus.textContent = '+'; plus.title = 'Tambah baris (Enter)'; plus.onclick = () => addLine(parent, '', true, row); const del = document.createElement('button'); del.textContent = '×'; del.title = 'Hapus baris'; del.onclick = () => { if (parent.id === 'notes' || parent.children.length > 1) row.remove(); else { t.value = ''; row._photos=[]; refreshRow(row); resize(t) } }; row.append(t, plus, del); attachRow(row); after ? after.after(row) : parent.append(row); resize(t); if (focus) t.focus() }
    function addPoint(name = '', values = [''], focus = false) { const p = document.createElement('section'); p.className = 'point'; const left = document.createElement('div'); left.className = 'name'; const n = document.createElement('input'); n.value = name; n.placeholder = 'NAMA POINT'; const d = document.createElement('button'); d.className = 'remove'; d.textContent = '×'; d.title = 'Hapus point'; d.onclick = () => { if (confirm('Hapus point ini?')) p.remove() }; const colon = document.createElement('span'); colon.textContent = ':'; const a = document.createElement('button'); a.textContent = '+'; a.title = 'Tambah baris keterangan'; a.onclick = () => addLine(right, '', true); left.append(n, a, d, colon); const right = document.createElement('div'); right.className = 'lines'; p.append(left, right); $('points').append(p); (values.length ? values : ['']).forEach(v => addLine(right, v)); if (focus) n.focus() }
    function showPhoto(src) { photoData = src; const label = $('photoLabel'); label.querySelector('span')?.remove(); label.querySelector('img')?.remove(); if (src) { const im = document.createElement('img'); im.src = src; label.prepend(im) } else { const s = document.createElement('span'); s.textContent = 'Upload image tap here'; label.prepend(s) } } $('photo').onchange = e => { const f = e.target.files[0]; if (f) { if (!['image/png', 'image/jpeg', 'image/webp'].includes(f.type) || f.size > 2000000) { alert('Foto PNG/JPEG/WebP maksimal 2 MB'); return; } const r = new FileReader(); r.onload = () => showPhoto(r.result); r.readAsDataURL(f) } }; const approvers = [['R&D', 'Hafizh'], ['Purchasing', 'Bu Vivi'], ['Produksi', 'Pak Didin'], ['QC', 'Pak Bana'], ['QA', 'Pak Mista'], ['Marketing', 'Bu Eka'], ['Direksi', 'Mr. Stanley']]; approvers.forEach(([dept, name]) => { const d = document.createElement('div'); const h = document.createElement('strong'); h.textContent = dept; const space = document.createElement('span'); space.className = 'sign-space'; const input = document.createElement('input'); input.value = name; input.setAttribute('aria-label', 'Nama ' + dept); d.append(h, space, input); $('approval').append(d) }); const defaultPoints = () => [['MATERIAL RANGKA', 2], ['SUPPLIER RANGKA', 1], ['SIZE RANGKA', 1], ['MATERIAL ANYAM', 2], ['SUPPLIER ANYAM', 1], ['MATERIAL CUSHION', 1], ['SUPPLIER CUSHION', 1], ['AKSESORIS', 1]].map(([name, n]) => ({ name, values: Array(n).fill('') })); defaultPoints().forEach(p => addPoint(p.name, p.values)); addLine($('notes')); async function save() { const data = { row_ids: collectIds(), attachments: [], pfi: $('pfi').value, product: $('product').value, article: $('article').value, size: $('size').value, photo: photoData, points: [...$('points').children].map(p => ({ name: p.querySelector('input').value, values: [...p.querySelectorAll('textarea')].map(t => t.value) })), notes: [...$('notes').querySelectorAll('textarea')].map(t => t.value), approval: [...$('approval').querySelectorAll('input')].map(t => t.value) }; try { data.attachments=await Promise.all(collectPhotos(true).map(async a=>({row_uuid:a.row_uuid,name:a.name,src:a.src.startsWith('data:')?a.src:await blobData(await (await fetch(a.src)).blob())}))); } catch(e){alert('Gagal membaca foto');return;} const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(data)], { type: 'application/json' })); a.download = 'PPS.json'; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000) } $('load').onchange = async e => { try { const d = JSON.parse(await e.target.files[0].text()); if (!Array.isArray(d.points) || !d.points.every(p => typeof p.name === 'string' && Array.isArray(p.values))) throw Error();resetPicker(); ['pfi', 'product', 'article', 'size'].forEach(k => $(k).value = d[k] || ''); $('points').replaceChildren(); d.points.forEach(p => addPoint(p.name, p.values)); $('notes').replaceChildren(); (Array.isArray(d.notes) ? d.notes : ['']).forEach(v => addLine($('notes'), typeof v === 'string' ? v : '')); restorePhotos(d.row_ids,(d.attachments||[]).filter(a=>typeof a.src==='string'&&a.src.startsWith('data:image/')).map(a=>({row_uuid:a.row_uuid,name:a.name,src:a.src}))); showPhoto(typeof d.photo === 'string' && d.photo.startsWith('data:image/') ? d.photo : ''); $('approval').querySelectorAll('input').forEach((t, i) => t.value = d.approval?.[i] || approvers[i][1]) } catch { alert('File JSON tidak valid') } e.target.value = '' }; window.addEventListener('beforeprint',()=>document.querySelectorAll('.pps-print-photos img').forEach(im=>im.loading='eager')); window.addEventListener('resize', () => document.querySelectorAll('textarea').forEach(resize));

    let current = null, readonly = false, busy = false;
    function initPps(row, mode, date) { resetPicker(); current = row?.id ?? null; readonly = mode === 'view'; document.querySelectorAll('input,textarea,button').forEach(e=>{e.disabled=false;if(e.tagName==='BUTTON')e.hidden=false;}); $('photo').value=''; $('load').value=''; const d = row?.data ?? {}; for (const [k, v] of Object.entries({ pfi: row?.pfi_code, product: row?.product_name, article: row?.article_code, size: d.size, ppsDate: row?.pps_date ?? date })) $(k).value = v ?? ''; $('points').replaceChildren(); (row ? (d.points ?? []) : defaultPoints()).forEach(p => addPoint(p.name, p.values)); $('notes').replaceChildren(); (row ? (d.notes ?? []) : ['']).forEach(v => addLine($('notes'), v)); restorePhotos(d.row_ids,row?.attachments); showPhoto(d.photo ?? ''); $('approval').querySelectorAll('input').forEach((t, i) => t.value = row?.signature?.[i]?.name ?? approvers[i][1]); if (readonly) { document.querySelectorAll('input,textarea,button').forEach(e => { if (e.tagName === 'BUTTON') { if (!e.classList.contains('pps-attach') && e.textContent !== 'Print / PDF' && e.textContent !== 'Save JSON') e.hidden = true; } else e.disabled = true; }); allRows().forEach(r=>{refreshRow(r);r.querySelector('.pps-attach').disabled=false;}); $('ppsGallery').querySelectorAll('button').forEach(b=>{b.hidden=false;b.disabled=false;}); $('ppsZoom').querySelectorAll('button').forEach(b=>{b.hidden=false;b.disabled=false;}); } document.querySelectorAll('textarea').forEach(resize); }
    async function dbSave() { if (readonly || busy) return; busy = true; $('dbSave').disabled = true; try { if(JSON.stringify(collectPhotos()).length>6000000)throw Error('Total foto baru terlalu besar (maksimal 6 MB per penyimpanan).'); await parent.ppsSave(current, { article_code: $('article').value, product_name: $('product').value, pfi_code: $('pfi').value, pps_date: $('ppsDate').value, attachments: collectPhotos(), data: { row_ids: collectIds(), size: $('size').value, photo: photoData, points: [...$('points').children].map(p => ({ name: p.querySelector('input').value, values: [...p.querySelectorAll('textarea')].map(t => t.value) })), notes: [...$('notes').querySelectorAll('textarea')].map(t => t.value) }, signature: [...$('approval').querySelectorAll('input')].map((t, i) => ({ department: approvers[i][0], name: t.value })) }); } catch (e) { parent.ppsToast(e.message, true); } finally { busy = false; $('dbSave').disabled = false; } }

function uuid(){return crypto.randomUUID?crypto.randomUUID(): '10000000-1000-4000-8000-100000000000'.replace(/[018]/g,c=>(Number(c)^crypto.getRandomValues(new Uint8Array(1))[0]&15>>Number(c)/4).toString(16));}
function attachRow(row){row.dataset.uuid=uuid();row._photos=[];const b=document.createElement('button');b.type='button';b.className='pps-attach';b.title='Attachment images';b.innerHTML='<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="17" height="16" rx="2"/><path d="m3 17 5-5 4 4 3-3 5 5 M19 1v6 M16 4h6"/><circle cx="8" cy="8" r="1"/></svg><span class="pps-count" hidden></span>';b.onclick=()=>openGallery(row);row.insertBefore(b,row.children[1]);const print=document.createElement('div');print.className='pps-print-photos';row.append(print);}
function refreshRow(row){const b=row.querySelector('.pps-attach'),n=row._photos.length;b.classList.toggle('has-photos',!!n);b.querySelector('.pps-count').hidden=!n;b.querySelector('.pps-count').textContent=n;b.hidden=readonly&&!n;const p=row.querySelector('.pps-print-photos');p.replaceChildren();for(const a of row._photos){const im=document.createElement('img');im.src=a.src;im.loading='lazy';p.append(im);}}
function materialRows(){return [...$('points').children].map(p=>[...p.querySelectorAll('.line')]);}function noteRows(){return [...$('notes').querySelectorAll('.line')];}function allRows(){return [...materialRows().flat(),...noteRows()];}function collectIds(){return {material:materialRows().map(a=>a.map(r=>r.dataset.uuid)),notes:noteRows().map(r=>r.dataset.uuid)};}function collectPhotos(includeSrc=false){return allRows().flatMap(r=>r._photos.map(a=>({row_uuid:r.dataset.uuid,name:a.name,...(a.id&&!includeSrc?{id:a.id}:{src:a.src})})));}
function restorePhotos(ids,photos){materialRows().forEach((a,i)=>a.forEach((r,j)=>{if(ids?.material?.[i]?.[j])r.dataset.uuid=ids.material[i][j];}));noteRows().forEach((r,i)=>{if(ids?.notes?.[i])r.dataset.uuid=ids.notes[i];});for(const r of allRows()){r._photos=(Array.isArray(photos)?photos:[]).filter(a=>a.row_uuid===r.dataset.uuid&&typeof a.src==='string'&&(a.src.startsWith('data:image/')||a.src.startsWith(parent.location.origin+'/')));refreshRow(r);}}
let galleryRow=null;function openGallery(row){galleryRow=row;$('ppsGalleryText').textContent=row.querySelector('textarea').value;$('ppsAddPhoto').hidden=readonly;renderGallery();$('ppsGallery').showModal();}function renderGallery(){const grid=$('ppsGrid');grid.replaceChildren();for(const a of galleryRow._photos){const tile=document.createElement('div'),im=document.createElement('img');im.src=a.src;im.loading='lazy';im.alt=a.name;im.onclick=()=>{$('ppsZoomImage').src=a.src;$('ppsZoom').showModal();};tile.append(im);if(!readonly){const b=document.createElement('button');b.textContent='Hapus';b.onclick=()=>{if(confirm('Hapus foto ini?')){galleryRow._photos=galleryRow._photos.filter(x=>x!==a);refreshRow(galleryRow);renderGallery();}};tile.append(b);}grid.append(tile);}}
function blobData(blob){return new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(blob);});}async function compressPhoto(f){if(!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>15000000)throw Error('Format foto tidak valid atau lebih dari 15 MB');const im=await createImageBitmap(f);const ratio=Math.min(1,1600/Math.max(im.width,im.height));const c=document.createElement('canvas');c.width=Math.max(1,Math.round(im.width*ratio));c.height=Math.max(1,Math.round(im.height*ratio));const ctx=c.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,c.width,c.height);ctx.drawImage(im,0,0,c.width,c.height);im.close();return c.toDataURL('image/jpeg',.78);}
$('ppsFiles').onchange=async e=>{const row=galleryRow;const files=[...e.target.files];e.target.value='';if(readonly)return;for(const f of files){try{if(collectPhotos().length>=60)throw Error('Maksimal 60 foto per PPS');const src=await compressPhoto(f);if(src.length>2600000)throw Error('Foto terlalu besar');row._photos.push({name:f.name,src});}catch(err){alert(err.message);}}refreshRow(row);if(galleryRow===row)renderGallery();};
let pickerField='pfi', pickerPage=1, pickerSeq=0, pickerTimer, pickerAbort, selectedPo=null, selectedDetail=null;
function closePicker(){++pickerSeq;clearTimeout(pickerTimer);pickerAbort?.abort();$('ppsPicker').hidden=true;document.body.classList.remove('pps-picker-open');}
function resetPicker(){closePicker();selectedPo=null;selectedDetail=null;['pfi','product','article'].forEach(k=>$(k).readOnly=true);}
function openPicker(field){if(readonly)return; if(field!=='pfi'&&!selectedPo){if(!$('pfi').value.trim()){alert('Pilih PFI terlebih dahulu');openPicker('pfi');return;} } pickerField=field;pickerPage=1;$('ppsPickerTitle').textContent=field==='pfi'?'Select PFI / PO':field==='product'?'Select Product Name':'Select NW Code';$('ppsPickerManual').textContent=field==='product'?'Product name kosong? Tulis manual':field==='article'?'NW Code kosong? Tulis manual':'PFI tidak ditemukan? Tulis manual';$('ppsPickerSearch').value='';$('ppsPicker').hidden=false;document.body.classList.add('pps-picker-open');$('ppsPickerSearch').focus();loadPicker();}
function choosePo(row){if((selectedPo!==row.id||$('pfi').value!==row.pfi)&&($('product').value||$('article').value)&&!confirm('Ganti PFI dan kosongkan Product Name / Article Code?'))return; if(selectedPo!==row.id||$('pfi').value!==row.pfi){$('product').value='';$('article').value='';selectedDetail=null;}selectedPo=row.id;$('pfi').value=row.pfi;closePicker();}
async function loadPicker(){const seq=++pickerSeq;pickerAbort?.abort();pickerAbort=new AbortController();const list=$('ppsPickerList');list.textContent='Loading...';$('ppsPickerPrev').disabled=true;$('ppsPickerNext').disabled=true;try{const params=new URLSearchParams({q:$('ppsPickerSearch').value,page:pickerPage});if(pickerField!=='pfi'){if(selectedPo)params.set('po_id',selectedPo);else params.set('pfi',$('pfi').value);}const data=await parent.ppsLookup(pickerField==='pfi'?'orders':'items',params,pickerAbort.signal);if(seq!==pickerSeq)return;list.replaceChildren();for(const row of data.data){const b=document.createElement('button');b.type='button';const strong=document.createElement('strong');strong.textContent=pickerField==='pfi'?row.pfi:pickerField==='product'?(row.product||'(Product name kosong)'):(row.article||'(NW Code kosong)');const sub=document.createElement('small');sub.textContent=pickerField==='pfi'?'PO #'+row.id:[row.product,row.article].filter(Boolean).join(' · ');b.append(strong,sub);b.onclick=()=>{if(pickerField==='pfi'){choosePo(row);return;}if(selectedDetail!==row.id&&(($('product').value&&$('product').value!==row.product)||($('article').value&&$('article').value!==row.article))&&!confirm('Ganti pilihan produk dan article code?'))return;selectedDetail=row.id;selectedPo=row.po_id;$('product').value=row.product||'';$('article').value=row.article||'';const field=pickerField;closePicker();if(!$(field).value){$(field).readOnly=false;$(field).focus();}};list.append(b);}if(!data.data.length)list.textContent='Tidak ada hasil. Gunakan Tulis manual jika diperlukan.';$('ppsPickerPage').textContent=data.current_page+' / '+data.last_page;$('ppsPickerPrev').disabled=data.current_page<=1;$('ppsPickerNext').disabled=data.current_page>=data.last_page;}catch(e){if(seq===pickerSeq&&e.name!=='AbortError')list.textContent=e.message;}}
$('ppsPickerClose').onclick=closePicker;$('ppsPickerPrev').onclick=()=>{pickerPage--;loadPicker();};$('ppsPickerNext').onclick=()=>{pickerPage++;loadPicker();};$('ppsPickerSearch').oninput=()=>{clearTimeout(pickerTimer);++pickerSeq;pickerAbort?.abort();pickerPage=1;pickerTimer=setTimeout(loadPicker,300);};$('ppsPickerManual').onclick=()=>{const field=pickerField;closePicker();$(field).readOnly=false;$(field).focus();};
['pfi','product','article'].forEach(k=>{const el=$(k);el.dataset.picker='1';el.readOnly=true;el.addEventListener('click',()=>{if(el.readOnly)openPicker(k);});el.addEventListener('keydown',e=>{if(el.readOnly&&(e.key==='Enter'||e.key===' ')){e.preventDefault();openPicker(k);}});el.addEventListener('blur',()=>el.readOnly=true);});$('pfi').addEventListener('change',()=>{selectedPo=null;selectedDetail=null;$('product').value='';$('article').value='';});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!$('ppsPicker').hidden){e.preventDefault();e.stopPropagation();closePicker();}});
</script>

</html>