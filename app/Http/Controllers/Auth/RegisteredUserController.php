<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->string('name')->trim(),
            'username' => $request->string('username')->lower(),
            'email' => $request->string('email')->lower(),
            'password' => $request->input('password'),
        ]);

        event(new Registered($user));

        $defaultRoleName = config('permission.defaults.role', 'staff');

        $defaultRole = Role::where('name', $defaultRoleName)->where('guard_name', config('permission.defaults.guard', 'web'))->first();

        if ($defaultRole) {
            $user->assignRole($defaultRole);
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
