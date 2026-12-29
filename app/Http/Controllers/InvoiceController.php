<?php

namespace App\Http\Controllers;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Support\InvoiceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        return view('fees.invoices.index', [
            'invoices' => Invoice::with('student.user')->latest('id')->simplePaginate(25),
        ]);
    }

    public function store(FeeStructure $feeStructure, InvoiceGenerator $generator): RedirectResponse
    {
        if ($feeStructure->mandatoryTotalCents() === 0) {
            return back()->withErrors(['invoices' => 'This structure has no compulsory charges to invoice.']);
        }

        $result = $generator->generate($feeStructure);

        return redirect()
            ->route('fees.structures.show', $feeStructure)
            ->with('status', "{$result['created']} invoices issued, {$result['skipped']} students already had one.");
    }
}
