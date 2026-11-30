<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $book->title }} — Licensed Print-Ready Edition</title>
    <style>
        @page {
            margin: 24mm 18mm 26mm 18mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #14304A;
            font-size: 11pt;
            line-height: 1.65;
        }
        .running-footer {
            position: fixed;
            bottom: -16mm;
            left: 0;
            right: 0;
            border-top: 1px solid #D9CEB8;
            padding-top: 4pt;
            font-size: 8pt;
            color: #4B5563;
            text-align: center;
        }
        .page-number:before {
            content: "Page " counter(page);
        }
        .license-box {
            border: 1.5pt solid #1B5E3B;
            background: #FDF8EE;
            padding: 16pt;
            margin-bottom: 18pt;
            page-break-after: always;
        }
        .brand {
            font-size: 14pt;
            font-weight: bold;
            color: #0D3A26;
        }
        .title {
            font-size: 20pt;
            font-weight: bold;
            color: #0D3A26;
            margin: 12pt 0 6pt 0;
        }
        .meta {
            font-size: 10pt;
            color: #374151;
            margin-bottom: 10pt;
        }
        .chapter {
            page-break-before: always;
        }
        .chapter-first {
            page-break-before: auto;
        }
        h2 {
            color: #0D3A26;
            font-size: 15pt;
            border-bottom: 1px solid #E5DEC9;
            padding-bottom: 4pt;
        }
    </style>
</head>
<body>
    {{-- Running watermark + page number stamped onto EVERY page --}}
    <div class="running-footer">
        Personal use only — Licensed to {{ $buyerName }} (Order #{{ $orderNumber }}) · LearnVow Print-Ready PDF · Redistribution prohibited · <span class="page-number"></span>
    </div>

    <div class="license-box">
        <div class="brand">LearnVow — Licensed Print-Ready Edition</div>
        <div class="title">{{ $book->title_en ?: $book->title }}</div>
        <div class="meta">Author: {{ $authorName }} · Order #{{ $orderNumber }} · Token: {{ $watermarkToken }}</div>
        <p><strong>PERSONAL USE ONLY LICENSE</strong></p>
        <p>
            This print-ready PDF edition is individually watermarked and licensed exclusively to
            <strong>{{ $buyerName }}</strong> (Order <strong>#{{ $orderNumber }}</strong>) for personal printing and reading only.
            Commercial reproduction, file sharing, public distribution, or resale is strictly prohibited.
        </p>
        <p style="font-size: 9pt; color: #6B7280;">Issued at: {{ $issuedAt }} · LearnVow Bangladesh</p>
    </div>

    @forelse ($chapters as $idx => $chapter)
        <section class="{{ $idx === 0 ? 'chapter-first' : 'chapter' }}">
            <h2>{{ $chapter['title'] }}</h2>
            <div>{!! $chapter['clean_text'] !!}</div>
        </section>
    @empty
        <section class="chapter-first">
            <h2>{{ $book->title_en ?: $book->title }}</h2>
            <p>{{ $book->sample_excerpt ?: $book->description ?: 'Licensed Print-Ready Edition' }}</p>
        </section>
    @endforelse
</body>
</html>
