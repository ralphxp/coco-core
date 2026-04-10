<?php
namespace Codizium\Core\Services;
use Codizium\Core\Models\User;

class UserService
{
    protected MemberService $memberService;
    public function __construct(MemberService $memberService)
    {
        $this->memberService = $memberService;
    }
    public function create(array $data, bool $withMmber = false)
    {
        $data['password'] = bcrypt($data['password'] ?? 'password');
        $data['username'] = $data['username'] ?? strtolower($data['first_name'] . '.' . $data['last_name']) . '1234';
        $data['name'] ??= $data['first_name'] . ' ' . $data['last_name'];
        $user = User::create($data);
        if ($withMmber) {
            $this->memberService->create([
                ...$data,
                'user_id' => $user->id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email']
            ]);
            $user->load('member');
        }
        return $user;
    }

    public function update($id, array $data)
    {
        $user = User::findOrFail($id);
        $user->update($data);
        return $user;
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return true;
    }
    public function find($id)
    {
        $user = User::findOrFail($id);
        return $user;
    }

    public function all()
    {
        $users = User::all();
        return $users;
    }

    public function search($column, $value, $op = '=')
    {
        $users = User::where($column, $op, $value)->get();
        return $users;
    }
}