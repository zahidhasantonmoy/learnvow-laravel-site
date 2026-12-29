<?php

namespace App\Http\Controllers;

use App\Services\BookService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(
        private readonly BookService $books,
    ) {}

    public function index(): Response
    {
        $entities = $this->books->getSitemapEntities();

        return response()
            ->view('sitemap', $entities)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
