<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PassCard extends Model
{
    use HasFactory;

    protected $table = 'pass_cards';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'card_date',
        'po_id',
        'detail_po_id',
        'po_no',
        'article_code',
        'pass_mr_ley',
        'sign_date',
        'signed_by',
        'comment_mr_ley',
        'bom',
        'cad',
        'master_sample',
        'created_by',
    ];

    protected $casts = [
        'card_date'     => 'date',
        'sign_date'     => 'date',
        'pass_mr_ley'   => 'boolean',
        'bom'           => 'boolean',
        'cad'           => 'boolean',
        'master_sample' => 'boolean',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function po()
    {
        return $this->belongsTo(Po::class, 'po_id');
    }

    public function detailPo()
    {
        return $this->belongsTo(
            DetailPo::class,
            'detail_po_id'
        );
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function signer()
    {
        return $this->belongsTo(
            User::class,
            'signed_by'
        );
    }
}