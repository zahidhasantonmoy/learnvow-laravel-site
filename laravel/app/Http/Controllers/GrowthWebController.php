<?php

namespace App\Http\Controllers;

use App\Models\Highlight;
use App\Models\QuoteCard;
use App\Services\QuoteCardService;
use App\Services\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GrowthWebController extends Controller
{
    public function __construct(
        private readonly ReferralService $referrals,
        private readonly QuoteCardService $quoteCards,
    ) {}

    public function referrals(Request $request): View
    {
        return view('engagement.referrals', [
            'dashboard' => $this->referrals->dashboardForUser($request->user()),
        ]);
    }

    public function notifications(Request $request): View
    {
        $user = $request->user();

        return view('engagement.notifications', [
            'notifications' => $user->notifications()->latest()->limit(50)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markNotificationRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back();
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function createQuoteCard(Request $request, Highlight $highlight): RedirectResponse
    {
        $card = $this->quoteCards->requestCard($request->user(), $highlight);

        return redirect()
            ->route('quotes.show', ['token' => $card->share_token])
            ->with('status', __('engagement.quotes.queued_flash'));
    }

    public function showQuoteCard(string $token): View
    {
        $card = QuoteCard::query()
            ->where('share_token', $token)
            ->with(['highlight', 'book.author'])
            ->firstOrFail();

        return view('engagement.quote-card', [
            'card' => $card,
        ]);
    }

    public function quoteCardImage(string $token): Response
    {
        $card = QuoteCard::query()->where('share_token', $token)->firstOrFail();
        $contents = $card->imageContents();

        if ($contents === null) {
            $card = $this->quoteCards->renderCardImage($card);
            $contents = (string) $card->imageContents();
        }

        return response($contents, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
