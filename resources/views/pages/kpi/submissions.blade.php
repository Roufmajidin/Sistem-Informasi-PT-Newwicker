@extends('master.master')
@section('content')
<div class="container-fluid py-3"><div class="d-flex justify-content-between align-items-center mb-3"><div><h4>KPI Assessment</h4><p>{{ $employee->name }} — Employee Performance Monitoring</p></div><a href="{{ route('kpi.index_admin') }}" class="btn btn-light">Back</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<form method="GET" action="{{ request()->url() }}" class="d-flex flex-wrap align-items-end mb-3" style="gap:12px"><input type="hidden" name="create" value="1"><label>Start date<input class="form-control" type="date" name="start_date" required></label><label>End date<input class="form-control" type="date" name="end_date" required></label><button class="btn btn-primary">+ Create Assessment</button></form>
<div class="table-responsive"><table class="table table-bordered table-hover bg-white"><thead style="background:#20365b;color:white"><tr><th>No</th><th>Employee</th><th>Period</th><th>Overall Score</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead><tbody>@forelse($submissions as $sub)<tr><td>{{ $loop->iteration }}</td><td>{{ $employee->name }}</td><td>{{ $sub->period_start }} — {{ $sub->period_end }}</td><td>{{ $sub->score===null?'—':$sub->score.'%' }}</td><td>{{ ucfirst($sub->status) }}</td><td>{{ $sub->updated_at }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ request()->url().'?'.http_build_query(['start_date'=>$sub->period_start,'end_date'=>$sub->period_end,'readonly'=>1]) }}">Detail</a> @if((int)$sub->created_by===(int)auth()->id() && $sub->status==='draft')<a class="btn btn-sm btn-primary" href="{{ request()->url().'?'.http_build_query(['start_date'=>$sub->period_start,'end_date'=>$sub->period_end]) }}">Edit</a>@endif
@if((int)$sub->created_by===(int)auth()->id() && in_array($sub->status,['draft','submitted'],true) && !in_array($sub->id,$signedIds))
<form method="POST" action="{{ route('kpi.saveDraft',$employee->id) }}" style="display:inline-block;margin-left:4px" onsubmit="if(!confirm('Are you sure you want to delete this KPI assessment? This action cannot be undone.')) return false; this.querySelector('button').disabled=true;">
@csrf
<input type="hidden" name="submission_action" value="delete">
<input type="hidden" name="submission_id" value="{{ $sub->id }}">
<input type="hidden" name="start_date" value="{{ $sub->period_start }}">
<input type="hidden" name="end_date" value="{{ $sub->period_end }}">
<button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
</form>
@endif</td></tr>@empty<tr><td colspan="7" class="text-center">No submissions yet.</td></tr>@endforelse</tbody></table></div></div>
@endsection
