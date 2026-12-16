<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Services\EventDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(): View
    {
        return view('admin.content.faqs', ['faqs' => Faq::forParty($this->event->party())->sorted()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Faq::create($this->values($request));

        return back()->with('status', 'Question added.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->values($request, $faq));

        return back()->with('status', 'Question saved.');
    }

    public function move(Request $request, Faq $faq): RedirectResponse
    {
        $faq->move($request->boolean('earlier'));

        return back();
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('status', 'Question deleted.');
    }

    /** @return array<string, mixed> */
    private function values(Request $request, ?Faq $faq = null): array
    {
        return [
            ...$request->validate([
                'question' => ['required', 'string', 'max:255', Rule::unique('faqs')->where('event', $this->event->party()->value)->ignore($faq)],
                'answer' => ['required', 'string', 'max:2000'],
            ]),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
