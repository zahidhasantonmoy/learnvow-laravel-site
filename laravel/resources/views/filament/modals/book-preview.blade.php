@php
    use App\Support\BnNumeral;
@endphp
<div class="lv-page" style="gap:0.875rem;font-size:0.875rem;">
    <div class="lv-grid-2">
        <div class="lv-card lv-card--compact">
            <p class="lv-kpi-label">{{ __('admin.book_preview.metadata') }}</p>
            <dl style="margin:0.65rem 0 0;display:flex;flex-direction:column;gap:0.35rem;">
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.title_bn') }}:</dt> <dd style="display:inline;">{{ $book->title }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.title_en') }}:</dt> <dd style="display:inline;">{{ $book->title_en ?: '—' }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.slug_label') }}:</dt> <dd class="lv-mono" style="display:inline;font-size:0.75rem;">{{ $book->slug }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.payouts.author') }}:</dt> <dd style="display:inline;">{{ $book->author?->pen_name ?? '—' }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.nav.categories') }}:</dt> <dd style="display:inline;">{{ $book->category?->name ?? '—' }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.format') }}:</dt> <dd style="display:inline;">{{ __('admin.books.types.'.$book->book_type) === 'admin.books.types.'.$book->book_type ? $book->book_type : __('admin.books.types.'.$book->book_type) }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.price') }}:</dt> <dd class="lv-accent" style="display:inline;">{{ BnNumeral::formatBookPrice((int) $book->price_bdt, (bool) $book->is_free) }}</dd></div>
                <div><dt style="display:inline;font-weight:600;">{{ __('admin.book_preview.sample') }}:</dt> <dd style="display:inline;">{{ BnNumeral::convert((int) $book->sample_percent) }}%</dd></div>
            </dl>
        </div>

        <div class="lv-card lv-card--compact">
            <p class="lv-kpi-label">{{ __('admin.book_preview.files_heading') }}</p>
            @if($files->isEmpty())
                <p class="lv-xs" style="color:var(--lv-warn-text);margin-top:0.65rem;">{{ __('admin.book_preview.no_files') }}</p>
            @else
                <ul style="margin:0.65rem 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:0.4rem;">
                    @foreach($files as $file)
                        <li class="lv-row-between" style="padding:0.4rem 0.65rem;border-radius:8px;background:var(--lv-canvas);border:1px solid var(--lv-border);">
                            <span style="font-weight:700;text-transform:uppercase;font-size:0.75rem;">{{ $file->type }}</span>
                            <span class="lv-xs" style="margin:0;">{{ $file->mime_type ?: __('admin.book_preview.unknown_mime') }} · {{ __('admin.book_preview.kb_unit', ['size' => BnNumeral::convert(number_format(($file->size_bytes ?? 0) / 1024, 1))]) }}</span>
                            <span class="lv-pill {{ $file->is_active ? 'lv-pill--teal' : '' }}">{{ $file->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="lv-xs" style="margin-top:0.75rem;">
                {{ __('admin.book_preview.chapters') }}: <strong>{{ BnNumeral::convert((int) $chapterCount) }}</strong>
            </div>
        </div>
    </div>

    <div class="lv-card lv-card--compact">
        <p class="lv-kpi-label">{{ __('admin.book_preview.description_heading') }}</p>
        <p style="margin:0.5rem 0 0;white-space:pre-line;line-height:1.55;">{{ \Illuminate\Support\Str::limit((string) ($book->description ?: '—'), 600) }}</p>
        @if($book->sample_excerpt)
            <div class="lv-divider">
                <p class="lv-kpi-label">{{ __('admin.book_preview.excerpt') }}</p>
                <p style="margin:0.4rem 0 0;white-space:pre-line;line-height:1.55;">{{ \Illuminate\Support\Str::limit($book->sample_excerpt, 500) }}</p>
            </div>
        @endif
    </div>
</div>
