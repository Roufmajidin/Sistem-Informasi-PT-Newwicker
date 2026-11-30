<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SubUpahActive extends Model
{
    protected $table = 'sub_upah_active';
    protected $fillable = ['upah_active_id', 'nama', 'is_active', 'sort_order'];
    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];
    public function category()
    {
        return $this->belongsTo(UpahActive::class, 'upah_active_id');
    }
    public function packingEntries()
    {
        return $this->hasMany(
            PackingEntry::class,
            'sub_id'
        );
    }
}
