<?php

namespace Codizium\CocoCore\Models;

use App\Models\User;

class Member extends BaseModel
{

    protected $table = "core_members";
    protected $fillable = [
        'user_id',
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

    public function loans()
    {
        return $this->hasMany(\Codizium\LoanModule\Models\Loan::class, 'member_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id', 'id', 'id');
    }
}
