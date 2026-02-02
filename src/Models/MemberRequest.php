<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasStatus;

class MemberRequest extends BaseModel
{
    use HasStatus;
    protected $table = 'core_member_request';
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
        'postal_code',
        'status'
    ];

    /**
     * Summary of user
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, MemberRequest>
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
