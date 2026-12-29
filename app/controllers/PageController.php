<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Database;
use App\Models\Plan;
use App\Models\Website;
use App\Services\RateLimiter;

final class PageController
{
    public function explore(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'featured'));
        if (!in_array($sort, ['featured', 'newest', 'popular', 'name'], true)) {
            $sort = 'featured';
        }
        $pagination = paginate(Website::searchCount($query ?: null, $category ?: null), 24);
        render('pages/explore', [
            'title' => 'Explore Websites — RankGrow Directory',
            'meta_description' => 'Browse and search websites listed on RankGrow by name, keyword and category.',
            'query' => $query,
            'selectedCategory' => $category,
            'selectedSort' => $sort,
            'categories' => Category::allWithCounts(),
            'websites' => Website::search(
                $query ?: null,
                $category ?: null,
                $pagination['per_page'],
                $sort,
                $pagination['offset']
            ),
            'pagination' => $pagination,
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Explore Websites', null]],
        ]);
    }

    public function websiteDetails(string $slug): void
    {
        $website = Website::findApprovedBySlug($slug);
        if (!$website) {
            abort(404, 'This website listing could not be found.');
        }
        Website::incrementViews((int) $website['id']);
        render('pages/website-details', [
            'title' => $website['name'] . ' — RankGrow',
            'meta_description' => mb_substr($website['short_description'] ?? '', 0, 160),
            'website' => $website,
            'related' => Website::related(
                (int) $website['id'],
                isset($website['category_id']) ? (int) $website['category_id'] : null
            ),
            'breadcrumbs' => [
                ['Home', '/'], ['Explore Websites', '/explore'],
                [$website['name'], null],
            ],
        ]);
    }

    public function categories(): void
    {
        render('pages/categories', [
            'title' => 'Website Categories — RankGrow',
            'meta_description' => 'Browse RankGrow website categories and discover quality websites in your niche.',
            'categories' => Category::allWithCounts(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Categories', null]],
        ]);
    }

    public function seoTools(): void
    {
        render('pages/seo-tools', [
            'title' => 'SEO Tools — RankGrow',
            'meta_description' => 'Audit your website SEO, check performance with PageSpeed Insights and track keyword rankings with RankGrow.',
            'breadcrumbs' => [['Home', '/'], ['SEO Tools', null]],
        ]);
    }

    public function pricing(): void
    {
        render('pages/pricing', [
            'title' => 'Pricing Plans — RankGrow',
            'meta_description' => 'Simple RankGrow pricing: start free, upgrade to Pro or Business, or promote your listing with Featured placement.',
            'plans' => Plan::active(),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Pricing', null]],
        ]);
    }

    public function blog(): void
    {
        render('pages/blog', [
            'title' => 'Blog — RankGrow',
            'meta_description' => 'SEO guides, growth strategies and product updates from the RankGrow team.',
            'posts' => BlogPost::latestPublished(12),
            'dbAvailable' => Database::isAvailable(),
            'breadcrumbs' => [['Home', '/'], ['Blog', null]],
        ]);
    }

    public function blogPost(string $slug): void
    {
        $post = BlogPost::findPublishedBySlug($slug);
        if (!$post) {
            abort(404, 'This article could not be found.');
        }
        BlogPost::incrementViews((int) $post['id']);
        render('pages/blog-post', [
            'title' => ($post['seo_title'] ?: $post['title']) . ' — RankGrow Blog',
            'meta_description' => $post['meta_description']
                ?: mb_substr($post['excerpt'] ?? $post['title'], 0, 160),
            'og_type' => 'article',
            'og_image' => !empty($post['featured_image']) ? app_url($post['featured_image']) : null,
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $post['title'],
                'description' => $post['meta_description'] ?? $post['excerpt'] ?? '',
                'datePublished' => $post['published_at']
                    ? date('c', strtotime($post['published_at'])) : null,
                'author' => [
                    '@type' => 'Person',
                    'name' => $post['author_name'] ?? 'RankGrow Team',
                ],
            ],
            'post' => $post,
            'breadcrumbs' => [['Home', '/'], ['Blog', '/blog'], [$post['title'], null]],
        ]);
    }

    public function about(): void
    {
        render('pages/about', [
            'title' => 'About Us — RankGrow',
            'meta_description' => 'RankGrow helps websites get discovered and grow organically through a quality directory and practical SEO tools.',
            'breadcrumbs' => [['Home', '/'], ['About Us', null]],
        ]);
    }

    public function contact(): void
    {
        render('pages/contact', [
            'title' => 'Contact Us — RankGrow',
            'meta_description' => 'Contact the RankGrow team for support, partnerships and general enquiries.',
            'breadcrumbs' => [['Home', '/'], ['Contact Us', null]],
        ]);
    }

    public function sendContact(): void
    {
        if (!csrf_verify()) {
            flash('danger', 'Your session expired. Please try again.');
            redirect('/contact');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        set_old(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);

        if (RateLimiter::tooMany('contact', 5, 3600)) {
            flash('danger', 'You have sent several messages recently. Please try again after one hour.');
            redirect('/contact');
        }
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 190) {
            $errors[] = 'Please enter a subject (3–190 characters).';
        }
        if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            $errors[] = 'Please enter a message of at least 10 characters.';
        }
        if ($errors) {
            foreach ($errors as $error) {
                flash('danger', $error);
            }
            redirect('/contact');
        }
        if (!Database::isAvailable() || !ContactMessage::create($name, $email, $subject, $message)) {
            flash('danger', 'We could not send your message right now. Please try again later.');
            redirect('/contact');
        }
        RateLimiter::hit('contact');
        clear_old();
        flash('success', 'Thank you. Your message has been received and our team will get back to you soon.');
        redirect('/contact');
    }

    public function privacy(): void
    {
        render('pages/privacy-policy', [
            'title' => 'Privacy Policy — RankGrow',
            'meta_description' => 'How RankGrow collects, uses and protects your personal data.',
            'breadcrumbs' => [['Home', '/'], ['Privacy Policy', null]],
        ]);
    }

    public function terms(): void
    {
        render('pages/terms', [
            'title' => 'Terms and Conditions — RankGrow',
            'meta_description' => 'The terms governing your use of the RankGrow platform.',
            'breadcrumbs' => [['Home', '/'], ['Terms and Conditions', null]],
        ]);
    }
}
