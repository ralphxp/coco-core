<?php

namespace Codizium\CocoCore\Services;

use App\Models\User;
use Codizium\CocoCore\Models\Member;

class MemberService
{
    public function create(array $data)
    {

        $member = Member::createOrRestore($data);
        return $member;
    }

    public function create_with_user(array $data)
    {
        $data['password'] = bcrypt($data['password'] ?? 'password');
        $data['username'] = $data['username'] ?? strtolower($data['first_name'] . '.' . $data['last_name']).'1234';
        $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
        $user = User::create($data);
        $this->create([
            ...$data,
            'user_id' => $user->id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email']
        ]);
        $user->load('member');

        return $user;
    }
    public function update($id, array $data)
    {
        $member = Member::findOrFail($id);
        $member->updateOrRestore($data);
        return $member;
    }

    public function delete($id)
    {
        $member = Member::findOrFail($id);
        $member->delete();
        return true;
    }
    public function find($id)
    {
        $member = Member::findOrFail($id);
        return $member;
    }

    public function all()
    {

        $members = Member::all();
        return $members;
    }

    public function paginate($perPage = 15, $pageName = "page", $page = null)
    {
        $members = Member::paginate($perPage, ['*'], $pageName, $page);
        return $members;
    }

    public function search($column, $value, $op = '=')
    {
        $members = Member::where($column, $op, $value)->get();
        return $members;
    }
}
