<?php
namespace Codizium\Core\Traits;

use Codizium\Core\Models\Authentable;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasAuthenticalKeys
{

    public function authKey(): MorphOne
    {
        return $this->morphOne(Authentable::class, 'model');
    }

    public function saveKey(array $data)
    {
        return $this->authKey()->create($data);
    }

    public function removeKey()
    {
        return $this->authKey()->delete();
    }
}