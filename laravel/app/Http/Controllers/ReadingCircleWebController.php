<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ReadingCircle;
use App\Models\ReadingCirclePost;
use App\Services\ReadingCircleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReadingCircleWebController extends Controller
{
    public function __construct(
        private readonly ReadingCircleService $circles,
    ) {}

    public function index(): View
    {
        $circles = ReadingCircle::query()
            ->where('status', 'active')
            ->where('is_public', true)
            ->with(['owner:id,name', 'book:id,title,title_en,slug'])
            ->withCount('members')
            ->latest('id')
            ->paginate(12);

        $books = Book::query()->published()->orderBy('title')->limit(100)->get(['id', 'title', 'title_en']);

        return view('clubs.index', [
            'circles' => $circles,
            'books' => $books,
        ]);
    }

    public function show(Request $request, ?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $circle = ReadingCircle::query()
            ->where('slug', $resolvedSlug)
            ->with(['owner:id,name', 'book.author', 'book.category'])
            ->withCount('members')
            ->firstOrFail();

        $user = $request->user();
        $canModerate = $user !== null && $this->circles->canModerate($circle, $user);

        if ($circle->status !== 'active' && ! $canModerate) {
            abort(404);
        }

        if (! $this->circles->canView($circle, $user)) {
            abort(403, 'This reading circle is private.');
        }

        $isMember = $user !== null && $circle->members()->where('user_id', $user->id)->exists();

        $posts = $circle->posts()
            ->whereNull('parent_id')
            ->when(! $canModerate, fn ($q) => $q->where('status', 'published'))
            ->with(['user:id,name', 'replies' => fn ($q) => $q->when(! $canModerate, fn ($r) => $r->where('status', 'published'))->with('user:id,name')])
            ->latest('id')
            ->get();

        return view('clubs.show', [
            'circle' => $circle,
            'posts' => $posts,
            'isMember' => $isMember,
            'canModerate' => $canModerate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $book = ! empty($validated['book_id']) ? Book::query()->find((int) $validated['book_id']) : null;

        $circle = $this->circles->createCircle(
            owner: $request->user(),
            name: (string) $validated['name'],
            book: $book,
            description: $validated['description'] ?? null,
            isPublic: true,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('clubs.show', ['slug' => $circle->slug])
            ->with('status', __('engagement.clubs.created_flash'));
    }

    public function join(Request $request, string $slug): RedirectResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $this->circles->joinCircle($circle, $request->user());

        return back()->with('status', __('engagement.clubs.joined_flash'));
    }

    public function leave(Request $request, string $slug): RedirectResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $this->circles->leaveCircle($circle, $request->user());

        return back()->with('status', __('engagement.clubs.left_flash'));
    }

    public function storePost(Request $request, string $slug): RedirectResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $this->circles->postMessage(
            circle: $circle,
            user: $request->user(),
            body: (string) $validated['body'],
            parentId: isset($validated['parent_id']) ? (int) $validated['parent_id'] : null,
        );

        return back()->with('status', __('engagement.clubs.post_created_flash'));
    }

    public function moderatePost(Request $request, string $slug, ReadingCirclePost $post): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:published,hidden,removed'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->circles->moderatePost(
            post: $post,
            actor: $request->user(),
            status: (string) $validated['status'],
            reason: $validated['reason'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', __('engagement.clubs.post_moderated_flash'));
    }
}
