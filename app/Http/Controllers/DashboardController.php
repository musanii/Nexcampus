<?php

namespace App\Http\Controllers;

use App\Support\FeeAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('campus');

        $student = $user->student;

        return view('dashboard', [
            'user' => $user,
            'roles' => $user->getRoleNames(),
            'account' => $student ? FeeAccount::for($student) : null,
        ]);
    }
}
