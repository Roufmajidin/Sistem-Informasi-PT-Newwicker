<style>
#modalActiveUpah .modal-dialog{width:95vw!important;max-width:95vw!important;margin:2vh auto!important;}
#modalActiveUpah .modal-content{border:1px solid #dce3ed!important;border-radius:10px!important;overflow:hidden;box-shadow:0 12px 40px #14233b26;}
#modalActiveUpah .modal-header,#modalActiveUpah .modal-footer{padding:14px 20px!important;background:#fff;}
#modalActiveUpah .modal-body{padding:20px!important;background:#f5f7fa;height:76vh;min-height:0;max-height:76vh;overflow:auto;}
#modalActiveUpah .au-grid{display:flex;align-items:flex-start;gap:14px;overflow-x:auto;padding:2px 2px 14px;}
#modalActiveUpah .au-card{flex:0 0 260px;min-width:260px;background:#fff;border:1px solid #dce3ed;border-radius:8px!important;overflow:hidden;}
#modalActiveUpah .au-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px;background:#eaf0f8;border-bottom:1px solid #dce3ed;color:#23364e;}
#modalActiveUpah .au-name{min-width:0;overflow-wrap:anywhere;font-size:13px;}
#modalActiveUpah .au-actions{display:flex;gap:4px;flex-shrink:0;}
#modalActiveUpah .au-icon{border:1px solid #dce3ed;background:white;color:#52657b;border-radius:5px!important;width:28px;height:28px;padding:0;cursor:pointer;line-height:26px;font-size:15px;}
#modalActiveUpah .au-delete:hover{color:#c03939;background:#fff0f0;}
#modalActiveUpah .au-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-bottom:1px solid #edf0f4;}
#modalActiveUpah .au-add{display:block;width:100%;padding:10px;border:0;background:#fff;color:#2563ad;font-size:12px;cursor:pointer;border-radius:0!important;}
#modalActiveUpah .au-new{flex:0 0 160px;border:1px dashed #a9b9cd;background:#fff;border-radius:8px!important;padding:14px;color:#2563ad;cursor:pointer;}
#modalActiveUpah .au-form{padding:12px;background:#fff;border:1px solid #dce3ed;border-radius:6px!important;margin-bottom:12px;}
#modalActiveUpah .au-card .au-form{margin:8px;border:1px solid #dce3ed;}
#modalActiveUpah .au-fields{display:flex;flex-wrap:wrap;gap:8px;align-items:center;}
#modalActiveUpah .au-input{width:100%;min-width:0;height:34px;border:1px solid #ccd6e2;border-radius:5px!important;padding:6px 9px;background:#fff;}
#modalActiveUpah .au-small{width:64px;}
#modalActiveUpah .au-hidden{display:none!important;}
#modalActiveUpah .au-empty{padding:14px;color:#8290a3;font-size:12px;}
#modalActiveUpah .au-inline{display:flex;flex:1;min-width:0;align-items:center;gap:5px;}
#modalActiveUpah .au-inline-name{flex:1;width:0;min-width:0;height:29px;padding:3px 4px;border:1px solid transparent;border-radius:4px!important;background:transparent;color:inherit;font-size:12px;text-overflow:ellipsis;}
#modalActiveUpah .au-head .au-inline-name{font-weight:600;}
#modalActiveUpah .au-inline-name:hover,#modalActiveUpah .au-inline-name:focus{border-color:#a9bdd7;background:#fff;outline:none;}
#modalActiveUpah .au-status{display:flex;align-items:center;gap:3px;margin:0;white-space:nowrap;font-size:10px;color:#52657b;}
#modalActiveUpah .au-status input{position:static!important;opacity:1!important;width:13px;height:13px;margin:0;appearance:auto;accent-color:#2563ad;}
#modalActiveUpah .au-inactive .au-inline-name{color:#8994a4;}
#modalActiveUpah .au-tabs{display:flex;gap:8px;padding:0 20px;background:white;border-bottom:1px solid #dce3ed;}
#modalActiveUpah .au-tab{border:0;border-bottom:3px solid transparent;background:white;padding:12px 16px;color:#52657b;font-weight:600;cursor:pointer;border-radius:0!important;}
#modalActiveUpah .au-tab.selected{color:#2563ad;border-bottom-color:#2563ad;}
#modalActiveUpah .au-worker-table{width:100%;border-collapse:collapse;background:white;font-size:13px;}
#modalActiveUpah .au-worker-table th,#modalActiveUpah .au-worker-table td{padding:9px 12px;border-bottom:1px solid #dce3ed;text-align:left;}
#modalActiveUpah .au-worker-table th{background:#eaf0f8;}
#modalActiveUpah .au-worker-table .au-inline-name{width:100%;}
#modalActiveUpah .au-worker-toolbar{display:flex;gap:10px;align-items:center;margin-bottom:12px;flex-wrap:wrap;}
</style>
<div class="modal fade" id="modalActiveUpah" tabindex="-1" role="dialog" aria-labelledby="activeUpahTitle">
 <div class="modal-dialog modal-xl" role="document"><div class="modal-content">
  <div class="modal-header"><div><h5 class="modal-title" id="activeUpahTitle">Active Upah</h5><small class="text-muted">Kelola kategori dan sub pekerjaan borongan</small></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="au-tabs" role="tablist"><button type="button" class="au-tab selected" data-au-tab="upah" role="tab" aria-selected="true">Upah Aktif</button><button type="button" class="au-tab" data-au-tab="workers" role="tab" aria-selected="false">Pekerja Aktif</button></div>
  <div class="modal-body"><div id="activeUpahError" class="alert alert-danger au-hidden" role="alert"></div>
   <div id="auUpahPanel"><div id="activeUpahFormHome"><form id="activeUpahForm" class="au-form au-hidden">
    <label id="activeUpahFormTitle" for="activeUpahNama" style="font-weight:600;font-size:12px"></label>
    <div class="au-fields"><input id="activeUpahNama" class="au-input" placeholder="Nama pekerjaan" required maxlength="150">
     <label style="margin:0;font-size:12px"><input type="checkbox" id="activeUpahStatus" checked> Aktif</label>
     <label for="activeUpahOrder" style="margin:0;font-size:12px">Urutan</label><input type="number" id="activeUpahOrder" min="0" max="2147483647" value="0" class="au-input au-small" required>
     <button class="btn btn-primary btn-sm" type="submit">Simpan</button><button class="btn btn-light btn-sm" type="button" id="activeUpahCancel">Batal</button></div>
   </form></div><div id="activeUpahGrid" class="au-grid"></div></div>
   <div id="auWorkersPanel" class="au-hidden">
    <div class="au-worker-toolbar"><input id="auWorkerSearch" class="au-input" style="max-width:340px" placeholder="Cari nama / posisi"><button type="button" id="auWorkerAdd" class="btn btn-primary btn-sm">+ Tambah pekerja</button></div>
    <form id="auWorkerForm" class="au-form au-hidden"><div class="au-fields"><input name="nama" class="au-input" style="max-width:280px" placeholder="Nama pekerja" required maxlength="150"><select name="upah_active_id" class="au-input" style="max-width:280px" required><option value="">Pilih posisi</option></select><label class="au-status"><input name="is_active" type="checkbox" checked> Aktif</label><button class="btn btn-primary btn-sm">Simpan</button><button type="button" id="auWorkerCancel" class="btn btn-light btn-sm">Batal</button></div></form>
    <div style="overflow:auto"><table class="au-worker-table"><thead><tr><th>No</th><th>Nama</th><th>Posisi</th><th>Aktif</th><th>Added by</th><th>Action</th></tr></thead><tbody id="auWorkerRows"></tbody></table></div>
   </div>
  </div><div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Tutup</button></div>
 </div></div>
</div>
