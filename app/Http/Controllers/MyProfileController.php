<?php

namespace App\Http\Controllers;

use App\Services\UserProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MyProfileController extends Controller
{
    public function __construct(private readonly UserProfileService $profiles)
    {
    }

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('users.my-profile', [
            'user' => $user,
            'profile' => $this->profiles->publicProfile($user, $request->user()),
            'messages' => $this->profiles->publicMessages($user),
        ]);
    }
}
