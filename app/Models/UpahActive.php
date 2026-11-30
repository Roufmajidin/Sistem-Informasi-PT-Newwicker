<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UpahActive extends Model
{
    protected $table = 'upah_active';
    protected $fillable = ['nama','is_active','sort_order'];
    protected $casts = ['is_active'=>'boolean','sort_order'=>'integer'];
    public function subs() { return $this->hasMany(SubUpahActive::class, 'upah_active_id')->orderBy('sort_order')->orderBy('id'); }
}
