<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PpdbAccount extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'ppdb_accounts';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'nik',
        'full_name',
        'email',
        'password',
        'phone',
        'is_active',
        'remote_id',
        'sync_status',
        'sync_message',
        'last_synced_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    /** Pendaftaran milik siswa yang sedang login. */
    public static function currentRegistration(): ?PpdbRegistration
    {
        $accountId = session('account_id');
        $email = session('email');

        if (!$accountId && !$email) {
            return null;
        }

        return static::with('registration')
            ->where(fn ($query) => $accountId
                ? $query->where('id', $accountId)->orWhere('remote_id', $accountId)
                : $query->where('email', $email))
            ->first()?->registration;
    }

    public function registration()
    {
        return $this->hasOne(PpdbRegistration::class, 'account_id');
    }
}
