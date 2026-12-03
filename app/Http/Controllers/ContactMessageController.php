<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactMessageRequest;
use App\Services\ContactMessageService;
use App\Validators\ContactMessageValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(
        private readonly ContactMessageService $service
    ) {}

    public function index(Request $request): View
    {
        $submittedId = $request->session()->get('submitted_message_id');
        $submittedMessage = $this->service->findSubmittedMessage(
            (is_int($submittedId) || (is_string($submittedId) && ctype_digit($submittedId)))
                ? (int) $submittedId
                : null
        );

        return view('pages.contact', [
            'allowedDistros' => ContactMessageValidator::ALLOWED_DISTROS,
            'submittedMessage' => $submittedMessage,
            'latestMessages' => $this->service->getLatestMessages(10),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $message = $this->service->storeMessage($request->validated(), $request->ip());

        return redirect()
            ->route('contact.index')
            ->with('submitted_message_id', $message->id)
            ->with('status', 'Повідомлення збережено.');
    }
}
