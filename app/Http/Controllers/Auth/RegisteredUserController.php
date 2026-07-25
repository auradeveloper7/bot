<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreOwnerRegistrationRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the store-owner registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Register a new store owner (no store provisioning in this phase).
     */
    public function store(StoreOwnerRegistrationRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->fullName(),
            'email' => $request->string('email')->lower()->toString(),
            'mobile' => $request->string('mobile')->toString(),
            'password' => $request->string('password')->toString(),
        ]);

        $user->role = Role::StoreOwner;
        $user->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('owner.onboarding', absolute: false));
    }
}
