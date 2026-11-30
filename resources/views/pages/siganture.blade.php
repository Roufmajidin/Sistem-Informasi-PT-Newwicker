@extends('master.master')
@section('title','Master Signature')
@section('content')
<div class="container-fluid py-3">
<div class="d-flex justify-content-between mb-3"><h5>Master Signature</h5><button class="btn btn-primary btn-sm" onclick="openSignature()">+ Signature</button></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<form class="d-flex mb-3" style="gap:8px;max-width:400px" method="GET"><input name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama user..."><button class="btn btn-primary btn-sm">Cari</button></form>
<div class="table-responsive" style="max-height:65vh;overflow:auto"><table class="table table-bordered table-striped table-sm"><thead style="position:sticky;top:0;background:#2c3e50;color:white"><tr><th>No</th><th>User ID</th><th>Nama User</th><th>Signature</th><th>Updated At</th><th>Action</th></tr></thead><tbody>
@forelse($signatures as $s)
<tr><td>{{ $signatures->firstItem()+$loop->index }}</td><td>{{ $s->user_id }}</td><td>{{ $s->user?->name }}</td><td><img src="{{ route('signature.image',$s) }}" style="width:150px;height:65px;object-fit:contain;background:white" alt="TTD"></td><td>{{ $s->updated_at }}</td><td><button class="btn btn-outline-primary btn-sm" data-url="{{ route('signature.update',$s) }}" data-user="{{ $s->user_id }}" data-image="{{ route('signature.image',$s) }}" onclick="openSignature(this)">Edit</button></td></tr>
@empty<tr><td colspan="6" class="text-center">Belum ada signature.</td></tr>@endforelse
</tbody></table></div>{{ $signatures->links() }}
<dialog id="sig-dialog" style="width:min(480px,95vw);border:1px solid #ccc;padding:20px"><form id="sig-form" method="POST" enctype="multipart/form-data">@csrf<input type="hidden" name="_method" id="sig-method" value="POST"><h5 id="sig-title"></h5><label>User</label><select name="user_id" id="sig-user" class="form-control mb-3" required><option value="">-- Pilih User --</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->id }})</option>@endforeach</select><label>Upload TTD</label><input id="sig-file" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control"><small>PNG transparan disarankan, maks. 4 MB.</small><div class="border p-2 my-3 text-center"><img id="sig-preview" hidden style="max-width:100%;height:110px;object-fit:contain" alt="Preview"></div><button class="btn btn-primary btn-sm">Save</button> <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('sig-dialog').close()">Close</button></form></dialog>
</div>
<script>
let sigUrl=null;
function openSignature(b){const f=document.getElementById('sig-form');f.reset();if(sigUrl){URL.revokeObjectURL(sigUrl);sigUrl=null;}f.action=b?b.dataset.url:@json(route('signature.store'));document.getElementById('sig-method').value=b?'PUT':'POST';document.getElementById('sig-title').textContent=b?'Update Signature':'Create Signature';document.getElementById('sig-user').value=b?b.dataset.user:'';document.getElementById('sig-file').required=!b;const p=document.getElementById('sig-preview');p.hidden=!b;if(b)p.src=b.dataset.image;else p.removeAttribute('src');document.getElementById('sig-dialog').showModal();}
document.getElementById('sig-file').addEventListener('change',function(){if(!this.files[0])return;if(sigUrl)URL.revokeObjectURL(sigUrl);sigUrl=URL.createObjectURL(this.files[0]);const p=document.getElementById('sig-preview');p.src=sigUrl;p.hidden=false;});
</script>
@endsection
