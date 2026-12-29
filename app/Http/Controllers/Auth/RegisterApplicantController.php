<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterApplicantController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'campuses' => Campus::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data + ['user_type' => 'applicant', 'status' => 'active']);
        $user->assignRole(Roles::APPLICANT);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('applications.show');
    }
}
