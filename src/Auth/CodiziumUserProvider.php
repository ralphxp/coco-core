<?php
namespace Codizium\CocoCore\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Str;

class CodiziumUserProvider extends EloquentUserProvider
{
    /**
     * Summary of retrieveById
     * @param mixed $id
     * @return \Illuminate\Database\Eloquent\Collection<int, \Illuminate\Database\Eloquent\Model>|\Illuminate\Database\Eloquent\Model|null
     */
    public function retrieveById($id)
    {
        $model = $this->createModel();
        $model->setConnection('multi_tenancy');
        return $model->newQuery()->find($id);
    }

    /**
     * Summary of retrieveByCredentials
     * @param array $credentials
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function retrieveByCredentials(array $credentials)   
    {
        $model = $this->createModel();
        $model->setConnection('multi_tenancy');

        $query = $model->newQuery();
        foreach($credentials as $key => $value)
        {
            if(!Str::contains($key,'password'))
            {
                $query->where($key, $value);
            }
        }

        return $query->first();
    }

    // public function validateCredentials(Authenticatable $user, array $credentials)
    // {
    //     $plain = $credentials['password'];
    //     return $this->hasher->check($plain, $user->getAuthPassword());
    // }


}