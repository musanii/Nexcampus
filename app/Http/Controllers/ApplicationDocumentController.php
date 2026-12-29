<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationDocumentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $application = $request->user()->application;

        abort_if($application === null, 404);
        abort_unless($application->isDraft(), 403, 'This application has already been submitted.');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ApplicationDocument::TYPES))],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $file = $data['file'];

        $application->documents()->create([
            'type' => $data['type'],
            'original_name' => $file->getClientOriginalName(),
            'path' => $file->store("applications/{$application->id}"),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);

        return back()->with('status', 'Document uploaded.');
    }

    public function destroy(Request $request, ApplicationDocument $document): RedirectResponse
    {
        $application = $request->user()->application;

        abort_if($application === null || $document->application_id !== $application->id, 404);
        abort_unless($application->isDraft(), 403, 'This application has already been submitted.');

        Storage::delete($document->path);
        $document->delete();

        return back()->with('status', 'Document removed.');
    }

    /**
     * Only the applicant and admissions staff at the same campus may open a document.
     */
    public function download(Request $request, ApplicationDocument $document): StreamedResponse
    {
        // The campus filter hides applications from other campuses, so this returns null for them.
        $application = Application::find($document->application_id);

        abort_if($application === null, 404);

        $user = $request->user();
        $isOwner = $application->user_id === $user->id;
        $isStaff = $user->hasAnyRole(['admissions_officer', 'admin', 'super_admin']);

        abort_unless($isOwner || $isStaff, 403);

        return Storage::download($document->path, $document->original_name);
    }
}
