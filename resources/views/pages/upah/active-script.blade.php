<script>
$(function () {
    const base = @json(url('/upah/active'));
    const csrf = @json(csrf_token());
    const grid = $('#activeUpahGrid'), form = $('#activeUpahForm'), error = $('#activeUpahError');
    let mode = null, busy = false;
    function fail(xhr) { error.text(xhr.responseJSON?.message || 'Gagal memproses data.').removeClass('au-hidden'); }
    function request(method, path, data) { return $.ajax({url:base+path,type:method,data:data,headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}}); }
    function button(label, cls, fn) { return $('<button>',{type:'button',class:'btn btn-sm '+cls,text:label}).on('click',fn); }
    function edit(path, method, item, title, max, target) {
        if(busy) return;
        mode={path,method}; error.addClass('au-hidden');
        $('#activeUpahFormTitle').text(title);
        $('#activeUpahNama').val(item?.nama || '').attr('maxlength',max);
        $('#activeUpahStatus').prop('checked',item?.is_active ?? true);
        $('#activeUpahOrder').val(item?.sort_order ?? 0);
        form.appendTo(target || $('#activeUpahFormHome')).removeClass('au-hidden'); $('#activeUpahNama').trigger('focus');
    }
    function remove(path, name) {
        if(busy || !window.confirm('Hapus '+name+'?')) return;
        busy=true; error.addClass('au-hidden');
        request('DELETE',path).done(function(){ form.addClass('au-hidden'); mode=null; load(); }).fail(fail).always(function(){busy=false;});
    }
    function inline(item, path, max) {
        const wrap=$('<div>',{class:'au-inline'});
        const input=$('<input>',{type:'text',class:'au-inline-name',maxlength:max,value:item.nama,'aria-label':'Nama pekerjaan',title:'Klik untuk edit; Enter untuk simpan, Esc untuk batal'});
        const check=$('<input>',{type:'checkbox','aria-label':'Aktif'}).prop('checked',!!Number(item.is_active));
        const label=$('<label>',{class:'au-status'}).append(check,$('<span>').text('Aktif'));
        let savedName=item.nama, savedActive=check.prop('checked'), saving=false;
        function paint(){wrap.toggleClass('au-inactive',!check.prop('checked'));}
        function save(){
            if(saving) return;
            const nama=input.val().trim(), active=check.prop('checked');
            if(!nama){input.val(savedName);error.text('Nama wajib diisi.').removeClass('au-hidden');return;}
            if(nama===savedName && active===savedActive)return;
            saving=true; input.prop('readonly',true);check.prop('disabled',true);error.addClass('au-hidden');
            request('PUT',path,{nama:nama,is_active:active?1:0,sort_order:item.sort_order ?? 0})
                .done(function(data){savedName=data.nama; savedActive=!!Number(data.is_active);input.val(savedName);check.prop('checked',savedActive);})
                .fail(function(xhr){input.val(savedName);check.prop('checked',savedActive);fail(xhr);})
                .always(function(){saving=false;input.prop('readonly',false);check.prop('disabled',false);paint();});
        }
        input.on('blur',function(e){if(e.relatedTarget===check[0])return;save();}).on('keydown',function(e){
            if(e.key==='Enter'){e.preventDefault();this.blur();}
            if(e.key==='Escape'){e.preventDefault();e.stopPropagation();input.val(savedName);this.blur();}
        });
        check.on('change',save).on('blur',save);wrap.append(input,label);paint();return wrap;
    }
    function load() {
        form.appendTo('#activeUpahFormHome').addClass('au-hidden');
        grid.empty().append($('<span>').text('Memuat data...'));
        request('GET','').done(function(rows){
            grid.empty();
            rows.forEach(function(cat){
                const path='/category/'+cat.id;
                const card=$('<div>',{class:'au-card'});
                const head=$('<div>',{class:'au-head'});
                head.append(inline(cat,path,100));
                const actions=$('<div>',{class:'au-actions'});
                function icon(label, symbol, fn, extra='') { return $('<button>',{type:'button',class:'au-icon '+extra,title:label,'aria-label':label,text:symbol}).on('click',fn); }
                actions.append(icon('Hapus kategori','×',()=>remove(path,cat.nama),'au-delete'));
                head.append(actions); card.append(head);
                if(!(cat.subs || []).length) card.append($('<div>',{class:'au-empty',text:'Belum ada sub pekerjaan'}));
                (cat.subs || []).forEach(function(sub){
                    const sp='/sub/'+sub.id;
                    const row=$('<div>',{class:'au-row'});
                    row.append(inline(sub,sp,150));
                    const sa=$('<div>',{class:'au-actions'});
                    sa.append(icon('Hapus sub','×',()=>remove(sp,sub.nama),'au-delete'));
                    row.append(sa); card.append(row);
                });
                card.append($('<button>',{type:'button',class:'au-add',text:'+ Tambah sub pekerjaan'}).on('click',()=>edit(path+'/sub','POST',null,'Tambah sub pekerjaan',150,card)));
                grid.append(card);
            });
            grid.append($('<button>',{type:'button',class:'au-new',text:'+ Tambah kategori'}).on('click',()=>edit('','POST',null,'Tambah kategori',100)));
        }).fail(function(xhr){grid.empty();fail(xhr);});
    }
    $('#btnActiveUpah').on('click',function(){ $('#modalActiveUpah').modal('show'); });
    $('#modalActiveUpah').on('show.bs.modal',function(){ error.addClass('au-hidden');form.addClass('au-hidden');mode=null;selectTab('upah');load(); });
    $('#activeUpahCancel').on('click',function(){if(!busy){form.addClass('au-hidden');mode=null;}});
    form.on('submit',function(e){
        e.preventDefault(); if(!mode || busy) return;
        busy=true; error.addClass('au-hidden'); form.find('button').prop('disabled',true);
        request(mode.method,mode.path,{nama:$('#activeUpahNama').val(),is_active:$('#activeUpahStatus').is(':checked')?1:0,sort_order:$('#activeUpahOrder').val()})
            .done(function(){form.addClass('au-hidden');mode=null;load();}).fail(fail).always(function(){busy=false;form.find('button').prop('disabled',false);});
    });
    const workerRows=$('#auWorkerRows'), workerForm=$('#auWorkerForm');
    let categories=[], workerData=[], workerBusy=false, workerLoading=false;
    function selectTab(tab){
        $('#modalActiveUpah .au-tab').each(function(){const selected=$(this).data('au-tab')===tab;$(this).toggleClass('selected',selected).attr('aria-selected',String(selected));});
        $('#auUpahPanel').toggleClass('au-hidden',tab!=='upah');
        $('#auWorkersPanel').toggleClass('au-hidden',tab!=='workers');
        error.addClass('au-hidden');
    }
    $('#modalActiveUpah .au-tab').on('click',function(){const tab=$(this).data('au-tab');selectTab(tab);if(tab==='workers')loadWorkers();});
    function loadWorkers(){
        if(workerLoading || workerBusy)return;
        workerLoading=true;
        $.when(request('GET',''),request('GET','/workers')).done(function(cats,rows){categories=cats[0];workerData=rows[0];fillPositions(workerForm.find('[name=upah_active_id]'));renderWorkers();}).fail(fail).always(function(){workerLoading=false;});
    }
    function fillPositions(select, current){
        select.empty().append($('<option>',{value:'',text:'Pilih posisi'}));
        categories.forEach(c=>select.append($('<option>',{value:c.id,text:c.nama+(Number(c.is_active)?'':' (Nonaktif)')})));
        select.val(current == null ? '' : String(current));
        return select;
    }
    function renderWorkers(){
        const q=String($('#auWorkerSearch').val()||'').toLowerCase();workerRows.empty();
        const rows=workerData.filter(w=>(w.nama+' '+(w.category?.nama ?? '')).toLowerCase().includes(q));
        if(!rows.length){workerRows.append($('<tr>').append($('<td>',{colspan:6,text:'Belum ada data pekerja'})));return;}
        rows.forEach(function(w,i){
            const tr=$('<tr>'), name=$('<input>',{class:'au-inline-name',value:w.nama,maxlength:150,'aria-label':'Nama'}), pos=fillPositions($('<select>',{class:'au-input','aria-label':'Posisi'}),w.upah_active_id), active=$('<input>',{type:'checkbox','aria-label':'Aktif'}).prop('checked',!!Number(w.is_active));
            let saving=false;
            function reset(){name.val(w.nama);pos.val(w.upah_active_id == null ? '' : String(w.upah_active_id));active.prop('checked',!!Number(w.is_active));}
            function save(){
                if(saving)return;
                const data={nama:name.val().trim(),upah_active_id:pos.val(),is_active:active.prop('checked')?1:0};
                if(!data.nama||!data.upah_active_id){reset();error.text('Nama dan posisi wajib diisi.').removeClass('au-hidden');return;}
                if(data.nama===w.nama&&Number(data.upah_active_id)===Number(w.upah_active_id)&&data.is_active===Number(w.is_active))return;
                saving=true;name.add(pos).add(active).prop('disabled',true);error.addClass('au-hidden');
                request('PUT','/workers/'+w.id,data).done(function(row){Object.assign(w,row);reset();}).fail(function(xhr){reset();fail(xhr);}).always(function(){saving=false;name.add(pos).add(active).prop('disabled',false);});
            }
            name.on('blur',function(e){if(e.relatedTarget===active[0])return;save();}).on('keydown',function(e){if(e.key==='Enter'){e.preventDefault();this.blur();}if(e.key==='Escape'){e.preventDefault();e.stopPropagation();reset();this.blur();}});
            pos.on('change',save); active.on('change blur',save);
            const del=$('<button>',{type:'button',class:'au-icon au-delete',text:'×',title:'Hapus pekerja'}).on('click',function(){if(saving||workerBusy||!confirm('Hapus '+w.nama+'?'))return;workerBusy=true;request('DELETE','/workers/'+w.id).done(function(){workerData=workerData.filter(x=>x.id!==w.id);renderWorkers();}).fail(fail).always(function(){workerBusy=false;});});
            tr.append($('<td>').text(i+1),$('<td>').append(name),$('<td>').append(pos),$('<td>').append($('<label>',{class:'au-status'}).append(active,$('<span>').text('Aktif'))),$('<td>').text(w.creator?.name ?? w.added_by ?? '-'),$('<td>').append(del));workerRows.append(tr);
        });
    }
    $('#auWorkerSearch').on('input',renderWorkers);
    $('#auWorkerAdd').on('click',function(){if(workerLoading)return;workerForm[0].reset();fillPositions(workerForm.find('[name=upah_active_id]'));workerForm.removeClass('au-hidden').find('[name=nama]').trigger('focus');});
    $('#auWorkerCancel').on('click',function(){if(!workerBusy)workerForm.addClass('au-hidden');});
    workerForm.on('submit',function(e){e.preventDefault();if(workerBusy)return;workerBusy=true;workerForm.find('button').prop('disabled',true);request('POST','/workers',{nama:workerForm.find('[name=nama]').val().trim(),upah_active_id:workerForm.find('[name=upah_active_id]').val(),is_active:workerForm.find('[name=is_active]').is(':checked')?1:0}).done(function(row){workerData.push(row);renderWorkers();workerForm.addClass('au-hidden');}).fail(fail).always(function(){workerBusy=false;workerForm.find('button').prop('disabled',false);});});
});
</script>
