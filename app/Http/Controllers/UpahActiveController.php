<?php
namespace App\Http\Controllers;
use App\Models\UpahActive;
use App\Models\PekerjaActive;
use App\Models\SubUpahActive;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
class UpahActiveController extends Controller
{
    public function index() { return response()->json(UpahActive::with('subs')->orderBy('sort_order')->orderBy('id')->get()); }
    private function data(Request $request, $rule, int $max) {
        $request->merge(['nama'=>trim((string)$request->input('nama'))]);
        return $request->validate(['nama'=>['required','string','max:'.$max,$rule], 'is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0|max:2147483647']);
    }
    public function store(Request $request) {
        $data=$this->data($request,Rule::unique('upah_active','nama'),100);
        return response()->json(UpahActive::create($data),201);
    }
    public function update(Request $request, UpahActive $category) {
        $category->update($this->data($request,Rule::unique('upah_active','nama')->ignore($category->id),100));
        return response()->json($category);
    }
    public function destroy(UpahActive $category) {
        return DB::transaction(function() use ($category) {
            $row=UpahActive::lockForUpdate()->findOrFail($category->id);
            if (PekerjaActive::where('upah_active_id',$row->id)->exists()) return response()->json(['message'=>'Kategori masih digunakan pekerja.'],422);
            if ($row->subs()->exists()) return response()->json(['message'=>'Hapus sub pekerjaan terlebih dahulu atau nonaktifkan kategori.'],422);
            $row->delete(); return response()->json(['success'=>true]);
        });
    }
    public function storeSub(Request $request, UpahActive $category) {
        $data=$this->data($request,Rule::unique('sub_upah_active','nama')->where('upah_active_id',$category->id),150);
        return response()->json($category->subs()->create($data),201);
    }
    public function updateSub(Request $request, SubUpahActive $sub) {
        $sub->update($this->data($request,Rule::unique('sub_upah_active','nama')->where('upah_active_id',$sub->upah_active_id)->ignore($sub->id),150));
        return response()->json($sub);
    }
    public function destroySub(SubUpahActive $sub) { $sub->delete(); return response()->json(['success'=>true]); }
    public function workers() {
        return response()->json(PekerjaActive::with('creator:id,name','category:id,nama,is_active')->orderBy('nama')->orderBy('id')->get());
    }
    private function workerData(Request $request) {
        return $request->validate(['nama'=>'required|string|max:150','upah_active_id'=>'required|integer|exists:upah_active,id','is_active'=>'required|boolean']);
    }
    public function storeWorker(Request $request) {
        $data = $this->workerData($request);
        $data['added_by'] = $request->user()?->id;
        return response()->json(PekerjaActive::create($data)->load('creator:id,name','category:id,nama,is_active'),201);
    }
    public function updateWorker(Request $request, PekerjaActive $worker) {
        $worker->update($this->workerData($request));
        return response()->json($worker->load('creator:id,name','category:id,nama,is_active'));
    }
    public function destroyWorker(PekerjaActive $worker) {
        $worker->delete();
        return response()->json(['success'=>true]);
    }
}
