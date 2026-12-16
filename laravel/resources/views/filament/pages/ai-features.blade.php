<x-filament-panels::page>
    <div class="lv-page lv-page--960">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.ai_geo.subtitle') }}</p>
        </div>

        <div class="lv-grid-2">
            <div class="lv-card lv-card--compact lv-card--primary-soft">
                <h2 class="lv-h3" style="color:inherit;">{{ __('admin.ai_geo.answer_crawlers_title') }}</h2>
                <p style="margin:0.4rem 0 0;font-size:0.8rem;line-height:1.5;opacity:0.9;">
                    {{ __('admin.ai_geo.answer_crawlers_desc') }}
                </p>
            </div>
            <div class="lv-card lv-card--compact">
                <h2 class="lv-h3">{{ __('admin.ai_geo.training_crawlers_title') }}</h2>
                <p class="lv-xs" style="margin-top:0.4rem;">{{ __('admin.ai_geo.training_crawlers_desc') }}</p>
            </div>
        </div>

        <form wire:submit="save" class="lv-card">
            <h2 class="lv-h2">{{ __('admin.ai_geo.title') }}</h2>

            <div style="margin-top:0.875rem;">
                <label class="lv-check">
                    <input type="checkbox" wire:model="llms_txt_enabled">
                    <span>
                        <code class="lv-mono">/llms.txt</code>
                        (<a href="{{ $llmsTxtUrl }}" target="_blank" class="lv-accent" style="text-decoration:underline;">{{ $llmsTxtUrl }}</a>)
                    </span>
                </label>

                <label class="lv-check">
                    <input type="checkbox" wire:model="author_ai_optout_enabled">
                    <span>Author Studio AI Opt-Out Toggle</span>
                </label>
            </div>

            <div class="lv-divider lv-row-between">
                <span class="lv-xs" style="margin:0;">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary">
                    {{ __('admin.ai_geo.save_btn') }}
                </x-filament::button>
            </div>
        </form>

        <section class="lv-card">
            <h2 class="lv-h2"><code class="lv-mono">public/robots.txt</code></h2>
            <pre class="lv-pre lv-mono">{{ $robotsContent ?: 'robots.txt not found' }}</pre>
        </section>
    </div>
</x-filament-panels::page>
