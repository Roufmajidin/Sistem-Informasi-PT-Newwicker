<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Signature extends Model {
 protected $table='signatures';
 protected $fillable=['user_id','image'];
 public function user(){return $this->belongsTo(User::class);}
}
