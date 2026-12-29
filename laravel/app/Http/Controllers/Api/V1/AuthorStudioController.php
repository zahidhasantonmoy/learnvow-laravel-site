<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Services\PresignedUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AuthorStudioController extends Controller
{
    public function __construct(
        private readonly AuthorStudioService $studio,
        private readonly AuthorEarningService $earnings,
        private readonly PresignedUploadService $uploads,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $author = $request->user()->author;

        return response()->json($this->studio->getDashboard($author));
    }

    public function listBooks(Request $request): JsonResponse
    {
        $author = $request->user()->author;

        return response()->json([
            'data' => Book::query()
                ->where('author_id', $author->id)
                ->with(['category:id,name,name_en,slug', 'tags:id,name,name_en,slug', 'promotions'])
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function storeBook(Request $request): JsonResponse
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
            'book_type' => ['nullable', 'in:ebook,audiobook,both'],
            'price_bdt' => ['nullable', 'integer', 'min:0'],
            'is_free' => ['nullable', 'boolean'],
            'is_public_domain' => ['nullable', 'boolean'],
            'is_subscription_included' => ['nullable', 'boolean'],
            'sample_percent' => ['nullable', 'integer', 'min:5', 'max:100'],
            'page_count' => ['nullable', 'integer', 'min:1'],
            'bd_pod' => ['nullable', 'boolean'],
            'intl_pod' => ['nullable', 'boolean'],
            'print_pdf' => ['nullable', 'boolean'],
            'is_preorder' => ['nullable', 'boolean'],
            'release_at' => ['nullable', 'date'],
            'submit_for_review' => ['nullable', 'boolean'],
            'accept_author_contract' => ['nullable', 'boolean'],
        ]);

        $book = $this->studio->saveBook($request->user()->author, $validated);

        return response()->json(['data' => $book], 201);
    }

    public function updateBook(Request $request, Book $book): JsonResponse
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
            'book_type' => ['nullable', 'in:ebook,audiobook,both'],
            'price_bdt' => ['nullable', 'integer', 'min:0'],
            'is_free' => ['nullable', 'boolean'],
            'is_public_domain' => ['nullable', 'boolean'],
            'is_subscription_included' => ['nullable', 'boolean'],
            'sample_percent' => ['nullable', 'integer', 'min:5', 'max:100'],
            'page_count' => ['nullable', 'integer', 'min:1'],
            'bd_pod' => ['nullable', 'boolean'],
            'intl_pod' => ['nullable', 'boolean'],
            'print_pdf' => ['nullable', 'boolean'],
            'is_preorder' => ['nullable', 'boolean'],
            'release_at' => ['nullable', 'date'],
            'submit_for_review' => ['nullable', 'boolean'],
            'accept_author_contract' => ['nullable', 'boolean'],
        ]);

        $updated = $this->studio->saveBook($request->user()->author, $validated, $book);

        return response()->json(['data' => $updated]);
    }

    public function submitBookForReview(Request $request, Book $book): JsonResponse
    {
        $updated = $this->studio->submitForReview(
            author: $request->user()->author,
            book: $book,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
            contractAccepted: $request->has('accept_author_contract') ? $request->boolean('accept_author_contract') : null,
        );

        return response()->json(['data' => $updated]);
    }

    public function presignUpload(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'asset_type' => ['required', 'in:epub,pdf,cover,audio'],
            'filename' => ['required', 'string', 'max:255'],
            'mime_type' => ['required', 'string', 'max:120'],
            'size_bytes' => ['required', 'integer', 'min:1'],
            'chapter_number' => ['nullable', 'integer', 'min:1', 'max:500'],
            'chapter_title' => ['nullable', 'string', 'max:191'],
            'duration_seconds' => ['nullable', 'integer', 'min:1'],
        ]);

        $payload = $this->uploads->issuePresignedPut($request->user()->author, $book, $validated);

        return response()->json($payload);
    }

    public function confirmUpload(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'upload_token' => ['required', 'string', 'max:100'],
        ]);

        $result = $this->uploads->confirmUploadedAsset(
            author: $request->user()->author,
            book: $book,
            uploadToken: (string) $validated['upload_token'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json($result);
    }

    public function earnings(Request $request): JsonResponse
    {
        $author = $request->user()->author;

        return response()->json([
            'revenue_share_pct' => $author->revenue_share_pct,
            'available_balance_poisha' => $this->earnings->availableBalancePoisha($author),
            'sale_ledger' => $this->earnings->getSaleLedger($author),
            'subscription_read_ledger' => $this->earnings->getSubscriptionReadLedger($author),
        ]);
    }

    public function readingShares(Request $request): JsonResponse
    {
        $author = $request->user()->author;
        $periodMonth = is_string($request->query('month')) && preg_match('/^\d{4}-\d{2}$/', $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');

        return response()->json([
            'pool' => $this->earnings->calculateSubscriptionPoolForAuthor($author, $periodMonth),
            'ledger' => $this->earnings->getSubscriptionReadLedger($author),
        ]);
    }

    public function payouts(Request $request): JsonResponse
    {
        $author = $request->user()->author;

        return response()->json([
            'available_balance_poisha' => $this->earnings->availableBalancePoisha($author),
            'min_payout_poisha' => (int) (app(\App\Services\AdminOperationsService::class)->currentSettings()['min_payout_poisha'] ?? AuthorPayout::MIN_PAYOUT_POISHA),
            'data' => AuthorPayout::query()
                ->where('author_id', $author->id)
                ->latest('id')
                ->get(),
        ]);
    }

    public function requestPayout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount_poisha' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->earnings->requestPayout(
            author: $request->user()->author,
            actor: $request->user(),
            amountPoisha: isset($validated['amount_poisha']) ? (int) $validated['amount_poisha'] : null,
            notes: $validated['notes'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['data' => $payout], 201);
    }

    public function payoutStatement(Request $request, AuthorPayout $payout): Response
    {
        Gate::authorize('view', $payout);

        return $this->earnings->downloadStatementPdf($payout);
    }

    public function listPromotions(Request $request): JsonResponse
    {
        $author = $request->user()->author;

        return response()->json([
            'data' => AuthorPromotion::query()
                ->where('author_id', $author->id)
                ->with('book:id,title,slug,price_bdt')
                ->latest('id')
                ->get(),
        ]);
    }

    public function createPromotion(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:free_days,discount'],
            'discount_percent' => ['nullable', 'integer', 'min:5', 'max:90'],
            'promo_price_poisha' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $promo = $this->studio->createPromotion($request->user()->author, $book, $validated);

        return response()->json(['data' => $promo], 201);
    }

    public function cancelPromotion(Request $request, AuthorPromotion $promotion): JsonResponse
    {
        $updated = $this->studio->cancelPromotion($promotion, $request->user(), $request->ip(), $request->userAgent());

        return response()->json(['data' => $updated]);
    }
}
