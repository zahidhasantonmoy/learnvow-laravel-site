<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountBlockedException;
use App\Http\Requests\Author\AuthorApplicationRequest;
use App\Services\AuthorApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorApplicationWebController extends Controller
{
    public function __construct(
        private readonly AuthorApplicationService $applications,
    ) {}

    public function show(Request $request): View
    {
        return view('author.apply', [
            'author' => $request->user()->author,
        ]);
    }

    public function store(AuthorApplicationRequest $request): RedirectResponse
    {
        try {
            $this->applications->apply(
                reader: $request->user(),
                data: $request->validated(),
                idDocument: $request->file('id_document'),
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (AccountBlockedException $e) {
            return back()->withErrors(['account' => $e->getMessage()]);
        }

        return redirect()
            ->route('author.apply')
            ->with('status', __('auth.author_application_submitted'));
    }
}
