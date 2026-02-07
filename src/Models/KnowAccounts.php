<?php
namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasCuid;
use Illuminate\Database\Eloquent\Model;

class KnowAccounts extends Model
{
    use HasCuid;
    protected $table = "finance_known_accounts";
    protected $fillable = [
        'bank_name',
        'bank_code',
        'bank_long_code',
        'account_name',
        'account_number',
        'status',
        'meta_data',
        'organization_id'
    ];

    protected $casts = [
        'bank_name' => 'string',
        'bank_code' => 'string',
        'bank_long_code' => 'string',
        'account_name' => 'string',
        'account_number' => 'string',
        'status' => 'string',
        'meta_data' => 'array',
        'organization_id' => 'string'
    ];

}