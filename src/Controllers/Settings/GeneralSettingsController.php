<?php

namespace Codizium\CocoCore\Controllers\Settings;

use App\Models\User;
use Illimi\AcademicManager\Models\Profile;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Interfaces\ResourceController;
use Illuminate\Http\Request;

class GeneralSettingsController extends BaseController
{
    public function __construct()
    {
        $this->middleware("auth");
    }
    /**
     * Summary of profile
     * @return \Illuminate\Contracts\View\View
     */
    public function profile()
    {
        $user = $this->getCurrentUser();
        if (!$user->profile) {
            $nameParts = explode(' ', $user->name, 2);
            $user->profile()->create([
                "first_name" => $nameParts[0] ?? '',
                "last_name" => $nameParts[1] ?? '',
                "email" => $user->email
            ]);
        }

        $attachment = $user->getAttachment('avatar')?->file_url;

        return view("illimi-core::settings.general.profile.update", ["user" => $user, "avatar_path" => $attachment]);
    }

    public function updateProfile(Request $request, $id)
    {
        $profile = Profile::findOrFail($id);

        if ($request->hasFile("avatar")) {
            $profile->user->attach($request->file("avatar"), label: 'avatar', path: 'attachments/avatars');
        }

        $profile->user->update([
            "name" => $request->input("first_name") . ' ' . $request->input('last_name'),
        ]);

        $profile->update([...$request->all()]);

        return redirect()->back()->with('success', 'Profile updated');
    }
    public function security()
    {
        $user = $this->getCurrentUser();
        return view('illimi-core::settings.general.security.index', ['user' => $user]);
    }
}
