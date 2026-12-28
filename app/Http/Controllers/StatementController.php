<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\FeeAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatementController extends Controller
{
    /**
     * A statement for any student at the signed-in staff member's campus.
     */
    public function show(Student $student): View
    {
        return $this->statement($student);
    }

    /**
     * A student's own statement.
     */
    public function mine(Request $request): View
    {
        $student = $request->user()->student;

        abort_if($student === null, 404);

        return $this->statement($student);
    }

    private function statement(Student $student): View
    {
        $student->load(['user', 'programme']);

        return view('fees.statement', [
            'student' => $student,
            'account' => FeeAccount::for($student),
            'invoices' => $student->invoices()->latest('id')->get(),
            'payments' => $student->payments()->latest('id')->get(),
        ]);
    }
}
