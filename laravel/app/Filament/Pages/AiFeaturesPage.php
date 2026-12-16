<?php

namespace App\Filament\Pages;

use App\Models\PlatformSetting;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class AiFeaturesPage extends Page
{
    protected static ?string $slug = 'ai-features';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.ai-features';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.ai_features');
    }

    public function getTitle(): string
    {
        return __('admin.ai_geo.title');
    }

    public bool $author_ai_optout_enabled = false;

    public bool $llms_txt_enabled = true;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $stored = PlatformSetting::query()->whereIn('key', [
            'ai_author_optout_enabled',
            'ai_llms_txt_enabled',
        ])->pluck('value', 'key');

        $this->author_ai_optout_enabled = (bool) ($stored['ai_author_optout_enabled'] ?? false);
        $this->llms_txt_enabled = (bool) ($stored['ai_llms_txt_enabled'] ?? true);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $updates = [
            'ai_author_optout_enabled' => $this->author_ai_optout_enabled ? '1' : '0',
            'ai_llms_txt_enabled' => $this->llms_txt_enabled ? '1' : '0',
        ];

        $before = PlatformSetting::query()->whereIn('key', array_keys($updates))->pluck('value', 'key')->all();

        foreach ($updates as $key => $val) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $val, 'group' => 'ai', 'updated_by' => auth()->id()]
            );
        }

        app(AdminOperationsService::class)->recordAudit(
            action: 'ai_policy.updated',
            subject: null,
            actor: auth()->user(),
            before: $before,
            after: $updates,
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title('AI & GEO settings saved and logged.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $robotsPath = public_path('robots.txt');
        $robotsContent = is_file($robotsPath) ? (string) file_get_contents($robotsPath) : '';

        return [
            'robotsContent' => $robotsContent,
            'llmsTxtUrl' => url('/llms.txt'),
        ];
    }
}
