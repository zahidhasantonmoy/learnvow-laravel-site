<?php

use App\Filament\Pages\SmsBroadcastPage;
use App\Filament\Resources\SupportTicketResource\Pages\ViewSupportTicket;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Report;
use App\Models\Review;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Services\AdminOperationsService;
use App\Services\SmsBroadcastService;
use App\Services\SupportService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function c2SupMakeUser(string $role, array $attrs = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
    ], $attrs));
    $user->assignRole($role === 'reader' ? ['reader'] : ['reader', $role]);

    return $user;
}

function c2SupMakeBook(string $status = 'published'): Book
{
    $authorUser = c2SupMakeUser('author');
    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'C2 Support Author',
        'slug' => 'c2-sup-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => 80,
        'status' => 'approved',
    ]);
    $cat = Category::query()->firstOrCreate(
        ['slug' => 'fiction'],
        ['name' => 'Fiction', 'name_en' => 'Fiction', 'sort_order' => 1]
    );

    return Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => '[TEST] C2 Support Book',
        'title_en' => '[TEST] C2 Support Book',
        'slug' => 'c2-sup-book-'.uniqid(),
        'language' => 'bn',
        'price_bdt' => 15000,
        'status' => $status,
        'published_at' => $status === 'published' ? now() : null,
    ]);
}

test('C2-SUP-001 & C2-SUP-002: ViewSupportTicket Reply action works and supports in_progress status', function (): void {
    Notification::fake();

    $reader = c2SupMakeUser('reader');
    $support = c2SupMakeUser('support');

    $ticket = SupportTicket::query()->create([
        'user_id' => $reader->id,
        'requester_name' => $reader->name,
        'requester_email' => $reader->email,
        'subject' => 'Order verification help',
        'status' => 'open',
    ]);

    $this->actingAs($support);

    Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getRouteKey()])
        ->callAction('reply', data: [
            'body' => 'We are investigating your TrxID right now.',
            'status' => 'in_progress',
        ])
        ->assertHasNoActionErrors();

    expect($ticket->fresh()->status)->toBe('in_progress');

    $msg = SupportMessage::query()->where('support_ticket_id', $ticket->id)->first();
    expect($msg)->not->toBeNull()
        ->and($msg->body)->toBe('We are investigating your TrxID right now.')
        ->and($msg->is_internal)->toBeFalse();

    // Reader page renders 'in_progress' status label cleanly in both EN and BN
    $this->actingAs($reader)->get('/en/support')->assertOk()->assertSee('In Progress');
    $this->actingAs($reader)->get('/bn/support')->assertOk()->assertSee('চলমান');

    // Reader receives reply notification
    Notification::assertSentTo($reader, LearnVowNotification::class, function (LearnVowNotification $n): bool {
        return $n->event === 'support.ticket_replied';
    });
});

test('C2-SUP-003 & C2-SUP-004: escalation reason stays internal, admins are notified, and resolution notifies reader', function (): void {
    Notification::fake();

    $reader = c2SupMakeUser('reader');
    $support = c2SupMakeUser('support');
    $admin = c2SupMakeUser('admin');

    $ticket = app(SupportService::class)->createTicket($reader, 'Refund issue', 'Charged twice.');

    app(AdminOperationsService::class)->escalateSupportTicket(
        ticket: $ticket,
        actor: $support,
        reason: 'SECRET_INTERNAL_FRAUD_NOTE',
        assignToAdminId: $admin->id,
    );

    $internalMsg = SupportMessage::query()
        ->where('support_ticket_id', $ticket->id)
        ->where('is_internal', true)
        ->first();
    expect($internalMsg)->not->toBeNull()
        ->and($internalMsg->body)->toContain('SECRET_INTERNAL_FRAUD_NOTE');

    // Admin is notified on escalation; reader is NOT notified of internal escalation
    Notification::assertSentTo($admin, LearnVowNotification::class, fn (LearnVowNotification $n): bool => $n->event === 'support.ticket_escalated');
    Notification::assertNotSentTo($reader, LearnVowNotification::class, fn (LearnVowNotification $n): bool => $n->event === 'support.ticket_escalated');

    // Reader web & API never see the internal escalation note (not even in last_message_preview)
    $this->actingAs($reader)
        ->get('/support')
        ->assertOk()
        ->assertSee('Charged twice.')
        ->assertDontSee('SECRET_INTERNAL_FRAUD_NOTE');

    $this->actingAs($reader)
        ->getJson('/api/v1/support/tickets')
        ->assertOk()
        ->assertDontSee('SECRET_INTERNAL_FRAUD_NOTE');

    $this->actingAs($reader)
        ->getJson('/api/v1/support/tickets/'.$ticket->id)
        ->assertOk()
        ->assertSee('Charged twice.')
        ->assertDontSee('SECRET_INTERNAL_FRAUD_NOTE');

    // Staff view sees the internal note with the Internal Note badge
    $staffThread = $ticket->fresh(['messages.sender']);
    $rendered = view('filament.modals.support-thread', [
        'ticket' => $staffThread,
        'messages' => $staffThread->messages,
    ])->render();
    expect($rendered)->toContain('SECRET_INTERNAL_FRAUD_NOTE')
        ->and($rendered)->toContain('Internal Note');

    // Admin resolves ticket -> Reader receives resolution notification
    app(AdminOperationsService::class)->replyToSupportTicket(
        ticket: $ticket->fresh(),
        actor: $admin,
        body: 'Refund processed to your bKash.',
        status: 'resolved',
    );

    Notification::assertSentTo($reader, LearnVowNotification::class, fn (LearnVowNotification $n): bool => $n->event === 'support.ticket_resolved');
});

test('C2-SUP-005: support role is forbidden from /admin/sms-broadcast', function (): void {
    $support = c2SupMakeUser('support');
    $admin = c2SupMakeUser('admin');

    $this->actingAs($support);
    expect(SmsBroadcastPage::canAccess())->toBeFalse();
    $this->get('/admin/sms-broadcast')->assertForbidden();

    $this->actingAs($admin);
    expect(SmsBroadcastPage::canAccess())->toBeTrue();
});

test('C2-SUP-006: closed tickets reject reader replies on both web and API with 422', function (): void {
    $reader = c2SupMakeUser('reader');
    $ticket = SupportTicket::query()->create([
        'user_id' => $reader->id,
        'requester_name' => $reader->name,
        'requester_email' => $reader->email,
        'subject' => 'Already closed',
        'status' => 'closed',
    ]);

    expect(fn () => app(SupportService::class)->addReaderReply($ticket, $reader, 'Trying to reopen'))
        ->toThrow(ValidationException::class);

    $this->actingAs($reader)
        ->postJson('/api/v1/support/tickets/'.$ticket->id.'/reply', ['body' => 'Trying to reopen'])
        ->assertUnprocessable();

    $this->actingAs($reader)
        ->post('/support/'.$ticket->id.'/reply', ['body' => 'Trying to reopen'])
        ->assertSessionHasErrors('body');

    expect($ticket->fresh()->status)->toBe('closed');
});

test('C2-SUP-007: GET /reports handles polymorphic Book & Review reports and rejects unpublished book reports', function (): void {
    $reader = c2SupMakeUser('reader');
    $publishedBook = c2SupMakeBook('published');
    $draftBook = c2SupMakeBook('draft');

    $review = Review::query()->create([
        'user_id' => $reader->id,
        'book_id' => $publishedBook->id,
        'rating' => 2,
        'title' => 'Spammy review',
        'body' => 'This is a review body being reported.',
        'status' => 'published',
    ]);

    Report::query()->create([
        'reporter_id' => $reader->id,
        'reporter_name' => $reader->name,
        'reporter_email' => $reader->email,
        'reportable_type' => Book::class,
        'reportable_id' => $publishedBook->id,
        'reason' => 'typo',
        'details' => 'Found a formatting typo on chapter one.',
        'status' => 'open',
        'sla_due_at' => now()->addHours(48),
    ]);

    Report::query()->create([
        'reporter_id' => $reader->id,
        'reporter_name' => $reader->name,
        'reporter_email' => $reader->email,
        'reportable_type' => Review::class,
        'reportable_id' => $review->id,
        'reason' => 'abuse',
        'details' => 'This review contains abusive language.',
        'status' => 'open',
        'sla_due_at' => now()->addHours(48),
    ]);

    $this->actingAs($reader)
        ->get('/reports')
        ->assertOk()
        ->assertSee($publishedBook->title)
        ->assertSee('Review #'.$review->id);

    // Unpublished book report must be rejected
    $this->actingAs($reader)
        ->post('/reports', [
            'book_id' => $draftBook->id,
            'reason' => 'copyright',
            'details' => 'Trying to report a draft unpublished book here.',
        ])
        ->assertSessionHasErrors('book_id');
});

test('C2-SUP-008: public /contact form persists a SupportTicket and message even if mail fails', function (): void {
    Mail::shouldReceive('raw')->andThrow(new RuntimeException('SMTP down'));

    $this->post('/contact', [
        'name' => 'Test Visitor',
        'email' => 'visitor@example.com',
        'subject' => 'Bulk order question',
        'message' => 'Hello, I want to ask about printing 50 copies.',
    ])->assertRedirect();

    $ticket = SupportTicket::query()->where('subject', '[Contact] Bulk order question')->first();
    expect($ticket)->not->toBeNull()
        ->and($ticket->requester_name)->toBe('Test Visitor')
        ->and($ticket->requester_email)->toBe('visitor@example.com')
        ->and($ticket->status)->toBe('open');

    $msg = SupportMessage::query()->where('support_ticket_id', $ticket->id)->first();
    expect($msg)->not->toBeNull()
        ->and($msg->sender_role)->toBe('guest')
        ->and($msg->is_internal)->toBeFalse()
        ->and($msg->body)->toBe('Hello, I want to ask about printing 50 copies.');
});

test('C2-SUP-009: Switch Account shows actual localized role label and Support flashes are localized', function (): void {
    $support = c2SupMakeUser('support', ['locale' => 'bn']);

    $this->actingAs($support)
        ->get('/print-partner/login')
        ->assertForbidden()
        ->assertSee('সাপোর্ট')
        ->assertDontSee('(Reader)');

    $supportEn = c2SupMakeUser('support', ['locale' => 'en']);
    $this->actingAs($supportEn)
        ->get('/print-partner/login')
        ->assertForbidden()
        ->assertSee('(Support)')
        ->assertDontSee('(Reader)');

    $reader = c2SupMakeUser('reader', ['locale' => 'bn']);
    $this->actingAs($reader)
        ->post('/support', [
            'subject' => 'বাংলা টিকিট',
            'message' => 'আমার সাহায্য দরকার।',
        ])
        ->assertRedirect('/support')
        ->assertSessionHas('status', fn (string $msg): bool => str_contains($msg, 'সাপোর্ট টিকিট'));
});

test('C2-SUP-010: SmsBroadcastService::countAudience uses SQL aggregates without hydrating full user models', function (): void {
    User::factory()->count(5)->create([
        'status' => 'active',
        'phone' => null,
    ]);
    User::factory()->create([
        'status' => 'active',
        'phone' => '+8801711112222',
        'phone_verified_at' => now(),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $counts = app(SmsBroadcastService::class)->countAudience('all_with_phone', null, false);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($counts['sms'])->toBeGreaterThanOrEqual(1);
    $sqlBlob = implode(' | ', array_column($queries, 'query'));
    expect(strtolower($sqlBlob))->toContain('count(')
        ->and(strtolower($sqlBlob))->not->toContain('select "id", "name", "phone", "email"');
});
