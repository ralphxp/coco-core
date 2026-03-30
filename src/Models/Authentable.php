<?php
namespace Codizium\Core\Models;

use Codizium\Core\Traits\HasCuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Authentable extends Model
{
    use HasCuid, HasFactory, SoftDeletes;

    protected $table = 'core_has_auth';

    protected $fillable = [
        'type',
        'channel',
        'key_dry',
        'key_salt'
    ];

    public function model():MorphTo
    {
        return $this->morphTo();
    }
}