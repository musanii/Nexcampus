<?php

namespace App\Http\Controllers;

use App\Models\Programme;
use App\Support\KcseGrade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgrammeController extends Controller
{
    public function index(): View
    {
        return view('programmes.index', [
            'grades' => KcseGrade::ORDER,
            'programmes' => Programme::withCount('students')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $campusId = $request->user()->campus_id;

        abort_if($campusId === null, 403, 'Your account is not linked to a campus.');

        $request->merge(['code' => strtoupper((string) $request->input('code'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:20', 'alpha_dash',
                Rule::unique('programmes')->where('campus_id', $campusId),
            ],
            'years' => ['required', 'integer', 'between:1,6'],
            'min_kcse_grade' => ['nullable', Rule::in(KcseGrade::ORDER)],
        ]);

        Programme::create($data + [
            'campus_id' => $campusId,
            'accepting_applications' => $request->boolean('accepting_applications'),
        ]);

        return redirect()
            ->route('programmes.index')
            ->with('status', 'Programme added.');
    }
}
