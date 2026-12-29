<?php

namespace App\Http\Controllers;

use App\Support\FeeAccount;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load('campus');

        if ($user->hasRole(Roles::APPLICANT)) {
            return redirect()->route('applications.show');
        }

        $student = $user->student;

        return view('dashboard', [
            'user' => $user,
            'roles' => $user->getRoleNames(),
            'account' => $student ? FeeAccount::for($student) : null,
        ]);
    }
}
