<?php
namespace App\Http\Controllers;
use App\Models\Signature;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class SignatureController extends Controller
{
    private function guardMaster(Request $r)
    {
        // abort_unless(in_array(strtolower(trim((string) $r->user()->role)), ['admin', 'administrator', 'it'], true), 403);
    }
    public function index(Request $r)
    {
        $this->guardMaster($r);
        $q = trim((string) $r->query('q', ''));
        $signatures = Signature::with('user')->when($q !== '', fn($s) => $s->whereHas('user', fn($u) => $u->where('name', 'like', '%' . $q . '%')))->latest('id')->paginate(15)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name']);
        return view('pages.siganture', compact('signatures', 'users', 'q'));
    }
    public function store(Request $r)
    {
        $this->guardMaster($r);
        $d = $r->validate(['user_id' => 'required|exists:users,id|unique:signatures,user_id', 'image' => 'required|image|mimes:png,jpg,jpeg,webp|max:4096']);
        $p = $r->file('image')->store('signatures', 'local');
        try {
            Signature::create(['user_id' => $d['user_id'], 'image' => $p]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($p);
            throw $e;
        }
        return back()->with('success', 'Signature berhasil ditambahkan.');
    }
    public function update(Request $r, Signature $signature)
    {
        $this->guardMaster($r);
        $d = $r->validate(['user_id' => ['required', 'exists:users,id', Rule::unique('signatures', 'user_id')->ignore($signature->id)], 'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096']);
        $p = $r->hasFile('image') ? $r->file('image')->store('signatures', 'local') : null;
        try {
            $signature->update(['user_id' => $d['user_id'], 'image' => $p ?? $signature->image]);
        } catch (\Throwable $e) {
            if ($p)
                Storage::disk('local')->delete($p);
            throw $e;
        }
        return back()->with('success', 'Signature berhasil diperbarui.');
    }
    public function image(Request $r, Signature $signature)
    {
        $this->guardMaster($r);
        abort_unless(Storage::disk('local')->exists($signature->image), 404);
        return Storage::disk('local')->response($signature->image, null, ['Cache-Control' => 'private, no-store']);
    }
}
