<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Database;
use App\Models\Plan;
use App\Models\Website;

final class HomeController
{
    public function index(): void
    {
        render('pages/home', [
            'title' => 'RankGrow — Get Discovered. Grow Organically.',
            'meta_description' => 'RankGrow is a website directory and SEO growth platform. Submit your website, get listed in relevant categories, audit your SEO and track your growth.',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'RankGrow',
                'url' => app_url('/'),
                'description' => 'Website directory and SEO growth platform.',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => app_url('/explore') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            'dbAvailable' => Database::isAvailable(),
            'categories' => Category::popular(8),
            'featured' => Website::featured(6),
            'recent' => Website::recent(6),
            'popular' => Website::popular(6),
            'plans' => Plan::active(),
            'posts' => BlogPost::latestPublished(3),
            'stats' => [
                'websites' => Website::countByStatus('approved'),
                'categories' => Database::count('categories'),
                'users' => Database::count('users'),
            ],
        ]);
    }
}
