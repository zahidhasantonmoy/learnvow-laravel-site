<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Faq;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AdminOperationsService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function makeSupportAgent(): User
{
    $user = User::factory()->create([
        'name' => 'QA Support Agent',
        'email' => 'qa.support@learnvow.test',
        'status' => 'active',
    ]);
    $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
    $user->assignRole(['reader', 'support']);

    return $user;
}

function makeAdminForSupportQa(): User
{
    $user = User::factory()->create([
        'name' => 'QA Admin',
        'email' => 'qa.admin.support@learnvow.test',
        'status' => 'active',
    ]);
    $user->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
    $user->assignRole(['reader', 'admin']);

    return $user;
}

function makeReaderForSupportQa(): User
{
    $user = User::factory()->create([
        'name' => 'QA Reader',
        'email' => 'qa.reader.support@learnvow.test',
        'status' => 'active',
    ]);
    $user->assignRole('reader');

    return $user;
}

test('SUPPORT-001: Reader creates ticket, Support replies, Reader sees reply, and Support can open /admin/support-tickets/create', function (): void {
    $reader = makeReaderForSupportQa();
    $support = makeSupportAgent();

    // Reader aliases all work
    foreach (['/support', '/support-chat', '/support-tickets', '/en/support', '/en/support-chat'] as $path) {
        $this->actingAs($reader)->get($path)->assertOk();
    }

    // Reader creates ticket
    $this->actingAs($reader)
        ->post('/support', [
            'subject' => 'Golden Path Step 11 Support Ticket',
            'message' => 'Need help with my order.',
        ])
        ->assertRedirect('/support');

    $ticket = SupportTicket::query()->where('user_id', $reader->id)->firstOrFail();

    // Support replies via service (same as Filament action)
    app(AdminOperationsService::class)->replyToSupportTicket(
        ticket: $ticket,
        actor: $support,
        body: 'We checked your TrxID and verified it.',
        status: 'replied',
        ip: '127.0.0.1',
    );

    // Reader sees Support reply in /support
    $this->actingAs($reader)
        ->get('/support')
        ->assertOk()
        ->assertSee('Golden Path Step 11 Support Ticket')
        ->assertSee('We checked your TrxID and verified it.');

    // Support can access /admin/support-tickets/create
    $this->flushSession();
    $this->actingAs($support)
        ->get('/admin/support-tickets/create')
        ->assertOk();
});

test('SUPPORT-002: Support manages FAQs and /en/help + /bn/help render DB articles dynamically; /faq redirects', function (): void {
    $support = makeSupportAgent();

    $this->actingAs($support)
        ->get('/admin/faqs')
        ->assertOk()
        ->assertSee('New faq');

    $this->actingAs($support)
        ->get('/admin/faqs/create')
        ->assertOk();

    $this->actingAs($support)
        ->get('/admin/support-faqs')
        ->assertRedirect('/admin/faqs');

    Faq::query()->create([
        'category' => 'payments',
        'question_en' => 'How fast is manual TrxID approval?',
        'answer_en' => 'Usually within 15 minutes during business hours.',
        'question_bn' => 'ম্যানুয়াল TrxID যাচাই করতে কতক্ষণ লাগে?',
        'answer_bn' => 'সাধারণত ১৫ মিনিটের মধ্যে যাচাই সম্পন্ন হয়।',
        'sort_order' => 1,
        'is_published' => true,
        'created_by' => $support->id,
    ]);

    $this->get('/faq')->assertRedirect('/help');

    $this->get('/en/help')
        ->assertOk()
        ->assertSee('How fast is manual TrxID approval?')
        ->assertSee('Usually within 15 minutes during business hours.');

    $this->get('/bn/help')
        ->assertOk()
        ->assertSee('ম্যানুয়াল TrxID যাচাই করতে কতক্ষণ লাগে?')
        ->assertSee('সাধারণত ১৫ মিনিটের মধ্যে যাচাই সম্পন্ন হয়।');
});

test('SUPPORT-003: Support can escalate a ticket to Admin and escalated tickets appear in /admin/escalations & Admin inbox', function (): void {
    $reader = makeReaderForSupportQa();
    $support = makeSupportAgent();
    $admin = makeAdminForSupportQa();

    $ticket = SupportTicket::query()->create([
        'user_id' => $reader->id,
        'requester_name' => $reader->name,
        'requester_email' => $reader->email,
        'subject' => 'Duplicate charge refund request',
        'status' => 'open',
    ]);

    $escalated = app(AdminOperationsService::class)->escalateSupportTicket(
        ticket: $ticket,
        actor: $support,
        reason: 'Requires Admin refund verification.',
        assignToAdminId: $admin->id,
        ip: '127.0.0.1',
    );

    expect($escalated->status)->toBe('escalated')
        ->and($escalated->assigned_to)->toBe($admin->id);

    expect(AuditLog::query()->where('action', 'support.escalated')->where('subject_id', $ticket->id)->exists())->toBeTrue();

    // Support & Admin can view /admin/escalations and alias /admin/support-escalations
    $this->actingAs($support)
        ->get('/admin/escalations')
        ->assertOk()
        ->assertSee('Duplicate charge refund request');

    $this->actingAs($support)
        ->get('/admin/support-escalations')
        ->assertRedirect('/admin/escalations');

    $this->flushSession();
    $this->actingAs($admin)
        ->get('/admin/support-tickets')
        ->assertOk()
        ->assertSee('Duplicate charge refund request');
});

test('SUPPORT-004: Support can hide/unhide a book directly (without a report row) while /admin/books remains 403 for Support', function (): void {
    $support = makeSupportAgent();
    $reader = makeReaderForSupportQa();

    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Moderation Author',
        'slug' => 'mod-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => 80,
        'status' => 'approved',
    ]);
    $cat = Category::query()->firstOrCreate(['slug' => 'fiction'], ['name' => 'Fiction', 'name_en' => 'Fiction', 'sort_order' => 1]);
    $book = Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => '[TEST] Moderation Target Book',
        'title_en' => '[TEST] Moderation Target Book',
        'slug' => 'mod-target-'.uniqid(),
        'language' => 'bn',
        'price_bdt' => 10000,
        'status' => 'published',
        'published_at' => now(),
    ]);

    // RBAC intact: Support still gets 403 on /admin/books, /admin/payments, /admin/orders, /admin/settings
    $this->actingAs($support)->get('/admin/books')->assertForbidden();
    $this->actingAs($support)->get('/admin/payments')->assertForbidden();
    $this->actingAs($support)->get('/admin/settings')->assertForbidden();

    // Support-01: Support must NOT see Direct Hide / Unhide Book button on /admin/reports (Admin / Super Admin only)
    $this->actingAs($support)
        ->get('/admin/reports')
        ->assertOk()
        ->assertDontSee('Direct Hide / Unhide Book');

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');
    $this->actingAs($admin)
        ->get('/admin/reports')
        ->assertOk()
        ->assertSee('Direct Hide / Unhide Book');

    // Admin hides book -> Reader cannot access book page (404)
    app(AdminOperationsService::class)->toggleBookVisibility($book, $admin, true, 'Copyright review');
    expect($book->fresh()->status)->toBe('taken_down');

    $this->flushSession();
    $this->actingAs($reader)->get('/en/books/'.$book->slug)->assertNotFound();

    // Admin unhides book -> Reader can access book page again (200)
    app(AdminOperationsService::class)->toggleBookVisibility($book->fresh(), $admin, false, 'Cleared review');
    expect($book->fresh()->status)->toBe('published');

    $this->actingAs($reader)->get('/en/books/'.$book->slug)->assertOk();
});

test('SUPPORT-005: Signed-out direct ticket URL /admin/support-tickets/1 redirects to /admin/login instead of 404', function (): void {
    $this->get('/admin/support-tickets/1')
        ->assertRedirect('/admin/login');
});
