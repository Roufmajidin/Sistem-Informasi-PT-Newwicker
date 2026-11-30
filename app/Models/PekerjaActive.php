<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PekerjaActive extends Model
{
    protected $table = 'pekerja_active';
    protected $fillable = ['nama', 'upah_active_id', 'is_active', 'added_by'];
    protected $casts = ['is_active' => 'boolean'];
    public function category()
    {
        return $this->belongsTo(UpahActive::class, 'upah_active_id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
    public function packingEntries()
    {
        return $this->hasMany(
            PackingEntry::class,
            'worker_id'
        );
    }
}
