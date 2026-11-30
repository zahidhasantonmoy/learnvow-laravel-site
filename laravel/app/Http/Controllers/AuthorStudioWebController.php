<?php

namespace App\Http\Controllers;

use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\Category;
use App\Models\Tag;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuthorStudioWebController extends Controller
{
    public function __construct(
        private readonly AuthorStudioService $studio,
        private readonly AuthorEarningService $earnings,
    ) {}

    public function dashboard(Request $request): View
    {
        $author = $request->user()->author;

        return view('author.dashboard', [
            'data' => $this->studio->getDashboard($author),
            'noIndex' => true,
        ]);
    }

    public function createBook(): View
    {
        return view('author.book-form', [
            'book' => null,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'noIndex' => true,
        ]);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        $validated = $this->validateBookForm($request);
        $book = $this->studio->saveBook($request->user()->author, $validated);

        $flash = $book->status === 'in_review'
            ? __('author.flash.book_submitted')
            : __('author.flash.book_saved');

        return redirect()->route('author.books.edit', $book)->with('status', $flash);
    }

    public function editBook(Request $request, Book $book): View
    {
        abort_unless($book->author_id === $request->user()->author->id, 403);
        $book->load(['tags', 'chapters', 'files']);

        return view('author.book-form', [
            'book' => $book,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'noIndex' => true,
        ]);
    }

    public function updateBook(Request $request, Book $book): RedirectResponse
    {
        $validated = $this->validateBookForm($request);
        $updated = $this->studio->saveBook($request->user()->author, $validated, $book);

        $flash = ! empty($validated['submit_for_review']) && $updated->status === 'in_review'
            ? __('author.flash.book_submitted')
            : __('author.flash.book_saved');

        return redirect()->route('author.books.edit', $updated)->with('status', $flash);
    }

    public function submitBook(Request $request, Book $book): RedirectResponse
    {
        $this->studio->submitForReview($request->user()->author, $book, $request->ip(), $request->userAgent());

        return redirect()->route('author.dashboard')->with('status', __('author.flash.book_submitted'));
    }

    public function earnings(Request $request): View
    {
        $author = $request->user()->author;
        $month = is_string($request->query('month')) && preg_match('/^\d{4}-\d{2}$/', $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');

        return view('author.earnings', [
            'author' => $author,
            'availablePoisha' => $this->earnings->availableBalancePoisha($author),
            'saleLedger' => $this->earnings->getSaleLedger($author),
            'poolLedger' => $this->earnings->getSubscriptionReadLedger($author),
            'poolSummary' => $this->earnings->calculateSubscriptionPoolForAuthor($author, $month),
            'noIndex' => true,
        ]);
    }

    public function payouts(Request $request): View
    {
        $author = $request->user()->author;

        return view('author.payouts', [
            'author' => $author,
            'availablePoisha' => $this->earnings->availableBalancePoisha($author),
            'minPayoutPoisha' => AuthorPayout::MIN_PAYOUT_POISHA,
            'payouts' => AuthorPayout::query()
                ->where('author_id', $author->id)
                ->latest('id')
                ->get(),
            'noIndex' => true,
        ]);
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount_bdt' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amountPoisha = $this->bdtStringToPoisha((string) $validated['amount_bdt']);
        $this->earnings->requestPayout(
            author: $request->user()->author,
            actor: $request->user(),
            amountPoisha: $amountPoisha,
            notes: $validated['notes'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()->route('author.payouts')->with('status', __('author.flash.payout_requested'));
    }

    public function payoutStatement(Request $request, AuthorPayout $payout): Response
    {
        Gate::authorize('view', $payout);

        return $this->earnings->downloadStatementPdf($payout);
    }

    public function promotions(Request $request): View
    {
        $author = $request->user()->author;

        return view('author.promotions', [
            'publishedBooks' => Book::query()
                ->where('author_id', $author->id)
                ->where('status', 'published')
                ->where('is_free', false)
                ->orderBy('title')
                ->get(),
            'promotions' => AuthorPromotion::query()
                ->where('author_id', $author->id)
                ->with('book:id,title,slug,price_bdt')
                ->latest('id')
                ->get(),
            'noIndex' => true,
        ]);
    }

    public function storePromotion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'type' => ['required', 'in:free_days,discount'],
            'discount_percent' => ['nullable', 'integer', 'min:5', 'max:90'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $book = Book::query()->findOrFail((int) $validated['book_id']);
        $this->studio->createPromotion($request->user()->author, $book, $validated);

        return redirect()->route('author.promotions')->with('status', __('author.flash.promotion_created'));
    }

    public function cancelPromotion(Request $request, AuthorPromotion $promotion): RedirectResponse
    {
        $this->studio->cancelPromotion($promotion, $request->user(), $request->ip(), $request->userAgent());

        return redirect()->route('author.promotions')->with('status', __('author.flash.promotion_cancelled'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBookForm(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'sample_excerpt' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'book_type' => ['required', 'in:ebook,audiobook,both'],
            'price_bdt_decimal' => ['nullable', 'numeric', 'min:0'],
            'sample_percent' => ['nullable', 'integer', 'min:5', 'max:100'],
            'page_count' => ['nullable', 'integer', 'min:1'],
            'release_at' => ['nullable', 'date'],
        ]);

        return array_merge($validated, [
            'price_bdt' => $this->bdtStringToPoisha((string) ($validated['price_bdt_decimal'] ?? '0')),
            'is_free' => $request->boolean('is_free'),
            'is_public_domain' => $request->boolean('is_public_domain'),
            'is_subscription_included' => $request->boolean('is_subscription_included'),
            'bd_pod' => $request->boolean('bd_pod'),
            'intl_pod' => $request->boolean('intl_pod'),
            'print_pdf' => $request->boolean('print_pdf'),
            'is_preorder' => $request->boolean('is_preorder'),
            'submit_for_review' => $request->boolean('submit_for_review'),
            'accept_author_contract' => $request->boolean('accept_author_contract'),
        ]);
    }

    private function bdtStringToPoisha(string $raw): int
    {
        $clean = preg_replace('/[^0-9.]/', '', trim($raw)) ?? '0';
        $parts = explode('.', $clean, 2);
        $taka = (int) ($parts[0] ?: 0);
        $poishaStr = isset($parts[1]) ? str_pad(substr($parts[1], 0, 2), 2, '0') : '00';

        return ($taka * 100) + (int) $poishaStr;
    }
}
