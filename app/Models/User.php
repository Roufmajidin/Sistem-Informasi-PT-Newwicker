<?php
namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasApiTokens, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'karyawan_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function approvalMessages()
    {
        return $this->hasMany(ApprovalMessage::class);
    }
    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function absens()
    {
        return $this->hasMany(Absen::class, 'user_id', 'id'); // user_id di table absens mengacu ke id user
    }

    public function lemburs()
    {
        return $this->hasMany(Lembur::class);
    }
    public function hasAccess($moduleName)
    {
        return $this->accessModules()
            ->where('name', $moduleName)
            ->exists();
    }

    public function userAccess()
    {
        return $this->hasMany(UserAccess::class, 'user_id', 'id');
    }

    public function accessModules()
    {
        return $this->belongsToMany(
            AccessModule::class,
            'user_access',
            'user_id',
            'id_access_module'
        )->withTimestamps();
    }

    public function kpis()
    {
        return $this->hasMany(\App\Models\Kpi::class);
    }

    public function kpiResults()
    {
        return $this->hasMany(\App\Models\KpiResult::class);
    }
}
