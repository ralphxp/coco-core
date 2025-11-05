<?php

namespace Codizium\CocoCore\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Member extends Model
{
    use HasFactory;

    protected $table = 'members';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'first_name',
        'last_name',
        'email',
        'phone_number',
        'date_of_birth',
        'national_id_number',
        'address',
        'city',
        'state',
        'country',
        'status',
    ];

    protected static function booted()
    {
        static::creating(function ($member) {
            if (empty($member->id)) {
                $member->id = (string) Str::uuid();
            }
        });
    }

    // 🔗 Relations
    public function loans()
    {
        return $this->hasMany(\Codizium\LoanModule\Models\Loan::class, 'member_id');
    }
}
