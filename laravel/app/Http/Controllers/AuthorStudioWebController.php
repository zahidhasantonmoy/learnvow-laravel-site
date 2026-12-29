<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\Category;
use App\Models\Follow;
use App\Models\PrintOrder;
use App\Models\Review;
use App\Models\Tag;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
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

    public function books(Request $request): View
    {
        $author = $request->user()->author;
        $statusFilter = is_string($request->query('status')) ? trim($request->query('status')) : '';

        $books = Book::query()
            ->where('author_id', $author->id)
            ->withCount('chapters')
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest('updated_at')
            ->get();

        return view('author.books', [
            'author' => $author,
            'books' => $books,
            'statusFilter' => $statusFilter,
            'noIndex' => true,
        ]);
    }

    public function analytics(Request $request): View
    {
        $author = $request->user()->author;
        $books = Book::query()->where('author_id', $author->id)->orderByDesc('reads_count')->get();
        $bookIds = $books->pluck('id')->all();

        $netByBook = AuthorEarning::query()
            ->where('author_id', $author->id)
            ->where('status', '!=', 'reversed')
            ->selectRaw('book_id, SUM(net_poisha) as total_net')
            ->groupBy('book_id')
            ->pluck('total_net', 'book_id');

        $bookStats = $books->map(fn (Book $book): array => [
            'book' => $book,
            'net_poisha' => (int) ($netByBook[$book->id] ?? 0),
        ]);

        return view('author.analytics', [
            'author' => $author,
            'bookStats' => $bookStats,
            'totals' => [
                'reads' => (int) $books->sum('reads_count'),
                'net_poisha' => (int) $netByBook->sum(),
                'reviews' => $bookIds !== [] ? Review::query()->whereIn('book_id', $bookIds)->count() : 0,
                'followers' => Follow::query()->where('author_id', $author->id)->count(),
            ],
            'noIndex' => true,
        ]);
    }

    public function reviews(Request $request): View
    {
        $author = $request->user()->author;
        $bookIds = Book::query()->where('author_id', $author->id)->pluck('id')->all();

        $reviews = $bookIds !== []
            ? Review::query()
                ->whereIn('book_id', $bookIds)
                ->with(['book:id,title,slug', 'user:id,name'])
                ->latest('id')
                ->limit(50)
                ->get()
            : collect();

        return view('author.reviews', [
            'author' => $author,
            'reviews' => $reviews,
            'noIndex' => true,
        ]);
    }

    public function pool(Request $request): View
    {
        $author = $request->user()->author;
        $month = is_string($request->query('month')) && preg_match('/^\d{4}-\d{2}$/', $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');

        return view('author.pool', [
            'author' => $author,
            'month' => $month,
            'poolSummary' => $this->earnings->calculateSubscriptionPoolForAuthor($author, $month),
            'poolLedger' => $this->earnings->getSubscriptionReadLedger($author),
            'noIndex' => true,
        ]);
    }

    public function audio(Request $request): View
    {
        $author = $request->user()->author;

        $audioBooks = Book::query()
            ->where('author_id', $author->id)
            ->whereIn('book_type', ['audiobook', 'both'])
            ->with(['chapters' => fn ($q) => $q->orderBy('chapter_number')])
            ->latest('updated_at')
            ->get();

        return view('author.audio', [
            'author' => $author,
            'audioBooks' => $audioBooks,
            'noIndex' => true,
        ]);
    }

    public function printCopies(Request $request): View
    {
        $author = $request->user()->author;
        $books = Book::query()->where('author_id', $author->id)->orderBy('title')->get();
        $bookIds = $books->pluck('id')->all();

        $printOrders = $bookIds !== []
            ? PrintOrder::query()
                ->whereIn('book_id', $bookIds)
                // Selected column by column, because a print order also carries the buyer's name,
                // phone and full shipping address, and an author may not see a reader's personal
                // data (roles doc). This screen needs the book, the count, the state and the date;
                // the address belongs to Admin and the print partner, so it is never loaded here.
                ->select(['id', 'book_id', 'quantity', 'status', 'created_at'])
                ->with('book:id,title')
                ->latest('id')
                ->limit(50)
                ->get()
            : collect();

        return view('author.print-copies', [
            'author' => $author,
            'books' => $books,
            'printOrders' => $printOrders,
            'noIndex' => true,
        ]);
    }

    public function settings(Request $request): View
    {
        return view('author.settings', [
            'author' => $request->user()->author,
            'noIndex' => true,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pen_name' => ['required', 'string', 'max:120'],
            'pen_name_en' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:3000'],
        ]);

        $author = $request->user()->author;
        $author->update([
            'pen_name' => trim((string) $validated['pen_name']),
            'pen_name_en' => isset($validated['pen_name_en']) && trim((string) $validated['pen_name_en']) !== ''
                ? trim((string) $validated['pen_name_en'])
                : null,
            'bio' => $validated['bio'] ?? null,
        ]);

        return redirect()->route('author.settings')->with('status', __('author.flash.settings_updated'));
    }

    public function updateBkash(Request $request): RedirectResponse
    {
        $rawBkash = (string) $request->input('bkash_number', '');
        $rawConfirm = (string) $request->input('bkash_number_confirmation', '');

        $normalizeToLocalBd = static function (string $value): string {
            try {
                $e164 = PhoneNormalizer::normalize($value);
                if (str_starts_with($e164, '+8801')) {
                    return '0'.substr($e164, 4);
                }

                return $e164;
            } catch (ValidationException) {
                return trim($value);
            }
        };

        $request->merge([
            'bkash_number' => $normalizeToLocalBd($rawBkash),
            'bkash_number_confirmation' => $normalizeToLocalBd($rawConfirm),
        ]);

        $validated = $request->validate([
            'bkash_number' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', 'confirmed'],
            'confirm_bkash_change' => ['accepted'],
        ], [
            'bkash_number.regex' => __('author.errors.invalid_bkash_number'),
        ]);

        $author = $request->user()->author;
        $oldLast3 = strlen((string) $author->bkash_number) >= 3 ? substr((string) $author->bkash_number, -3) : '';
        $newBkash = trim((string) $validated['bkash_number']);

        $author->forceFill(['bkash_number' => $newBkash])->save();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'author.bkash_updated',
            'subject_type' => get_class($author),
            'subject_id' => $author->id,
            'before' => ['bkash_last3' => $oldLast3],
            'after' => ['bkash_last3' => substr($newBkash, -3)],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('status', __('author.flash.bkash_updated'));
    }

    public function taxKyc(Request $request): View
    {
        return view('author.tax-kyc', [
            'author' => $request->user()->author,
            'noIndex' => true,
        ]);
    }

    public function createBook(): View
    {
        $maxSample = (int) (app(AdminOperationsService::class)->currentSettings()['max_sample_percent'] ?? 50);

        return view('author.book-form', [
            'book' => null,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
            'maxSamplePercent' => $maxSample,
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
            'minPayoutPoisha' => (int) (app(AdminOperationsService::class)->currentSettings()['min_payout_poisha'] ?? AuthorPayout::MIN_PAYOUT_POISHA),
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
            'ends_at' => ['required', 'date', 'after:starts_at'],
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
        $maxSample = (int) (app(AdminOperationsService::class)->currentSettings()['max_sample_percent'] ?? 50);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'sample_excerpt' => ['nullable', 'string', 'max:10000'],
            'language' => ['nullable', 'in:bn,en'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'book_type' => ['required', 'in:ebook,audiobook,both'],
            'price_bdt_decimal' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'sample_percent' => ['nullable', 'integer', 'min:5', 'max:'.$maxSample],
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
