<?php

namespace App\Http\Controllers;

use App\Models\FeeStructure;
use App\Models\Programme;
use App\Models\Student;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeStructureController extends Controller
{
    public function index(): View
    {
        return view('fees.structures.index', [
            'structures' => FeeStructure::with('programme')->withCount('items')->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('fees.structures.create', [
            'programmes' => Programme::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Blank rows in the item list are ignored.
        $items = collect($request->input('items', []))
            ->filter(fn ($item) => filled($item['name'] ?? null) || filled($item['amount'] ?? null))
            ->values()
            ->all();

        $request->merge(['items' => $items]);

        $data = $request->validate([
            'programme_id' => ['required', 'integer'],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'year_of_study' => ['required', 'integer', 'between:1,6'],
            'semester' => [
                'required', 'integer', 'between:1,3',
                Rule::unique('fee_structures')
                    ->where('programme_id', $request->input('programme_id'))
                    ->where('academic_year', $request->input('academic_year'))
                    ->where('year_of_study', $request->input('year_of_study')),
            ],
            'name' => ['required', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'items.*.optional' => ['nullable', 'boolean'],
        ], [
            'semester.unique' => 'A fee structure already exists for this programme, year and semester.',
            'items.required' => 'Add at least one fee item.',
        ]);

        // Scoped lookup: a programme from another campus is not found.
        $programme = Programme::findOrFail($data['programme_id']);

        $structure = DB::transaction(function () use ($data, $programme) {
            $structure = FeeStructure::create([
                'campus_id' => $programme->campus_id,
                'programme_id' => $programme->id,
                'academic_year' => $data['academic_year'],
                'year_of_study' => $data['year_of_study'],
                'semester' => $data['semester'],
                'name' => $data['name'],
            ]);

            foreach ($data['items'] as $item) {
                $structure->items()->create([
                    'name' => $item['name'],
                    'amount_cents' => Money::toCents($item['amount']),
                    'is_optional' => (bool) ($item['optional'] ?? false),
                ]);
            }

            return $structure;
        });

        return redirect()
            ->route('fees.structures.show', $structure)
            ->with('status', 'Fee structure added.');
    }

    public function show(FeeStructure $feeStructure): View
    {
        $feeStructure->load(['programme', 'items']);

        return view('fees.structures.show', [
            'structure' => $feeStructure,
            'eligibleStudents' => Student::query()
                ->where('programme_id', $feeStructure->programme_id)
                ->where('year_of_study', $feeStructure->year_of_study)
                ->where('status', 'active')
                ->count(),
            'invoiceCount' => $feeStructure->invoices()->count(),
        ]);
    }
}
