<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    public function __construct(private readonly UserProfileService $profiles)
    {
    }

    public function index(Request $request): View
    {
        $query = $request->string('q')->trim()->toString();

        return view('users.index', [
            'query' => $query,
            'users' => $this->profiles->search($request->user(), $query),
            'recommendedUsers' => $this->profiles->recommended($request->user()),
        ]);
    }

    public function show(Request $request, User $user): View
    {
        $profile = $this->profiles->publicProfile($user, $request->user());

        return view('users.show', [
            'user' => $user,
            'profile' => $profile,
            'messages' => $this->profiles->publicMessages($user),
        ]);
    }
}
