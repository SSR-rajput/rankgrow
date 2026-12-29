-- =====================================================================
-- RankGrow seed data: categories, plans, blog categories.
-- No fake users, websites, reviews or testimonials are seeded.
-- Create your admin account with: php database/create_admin.php
-- =====================================================================
USE rankgrow;

INSERT INTO categories (name, slug, description, icon, sort_order) VALUES
    ('Technology',          'technology',          'Software, SaaS, IT services and tech products.',        'bi-laptop',          1),
    ('Business & Finance',  'business-finance',    'Business services, finance, accounting and startups.',  'bi-briefcase',       2),
    ('E-commerce',          'e-commerce',          'Online stores, marketplaces and shopping.',             'bi-cart',            3),
    ('Health & Fitness',    'health-fitness',      'Healthcare, wellness, fitness and nutrition.',          'bi-heart-pulse',     4),
    ('Education',           'education',           'Courses, coaching, schools and e-learning.',            'bi-mortarboard',     5),
    ('Digital Marketing',   'digital-marketing',   'SEO, advertising, social media and agencies.',          'bi-megaphone',       6),
    ('Entertainment',       'entertainment',       'Movies, music, games and media.',                       'bi-controller',      7),
    ('Travel & Hospitality','travel-hospitality',  'Travel, hotels, tours and transport.',                  'bi-airplane',        8),
    ('Real Estate',         'real-estate',         'Property, rentals and construction.',                   'bi-buildings',       9),
    ('Food & Restaurants',  'food-restaurants',    'Restaurants, food delivery and recipes.',               'bi-cup-hot',        10),
    ('Lifestyle',           'lifestyle',           'Fashion, beauty, home and personal blogs.',             'bi-stars',          11),
    ('News & Media',        'news-media',          'News portals, magazines and publishing.',               'bi-newspaper',      12)
ON DUPLICATE KEY UPDATE
    name = VALUES(name), description = VALUES(description),
    icon = VALUES(icon), sort_order = VALUES(sort_order);

INSERT INTO plans
    (name, slug, description, price, currency, billing_period, duration_days,
     max_websites, max_keywords, featured_credits, features, is_popular, sort_order)
VALUES
    ('Free', 'free',
     'Get started with a basic directory listing.',
     0, 'INR', 'free', NULL, 1, 3, 0,
     '["1 Website Listing","Basic SEO Audit","Keyword Tracking (3 keywords)","Category Listing","Basic Performance Report"]',
     0, 1),
    ('Pro', 'pro',
     'For growing websites that need deeper SEO insights.',
     299, 'INR', 'month', NULL, 5, 25, 0,
     '["Up to 5 Website Listings","Detailed SEO Audit","Monthly Reports","Keyword Tracking (25 keywords)","Priority Listing Review"]',
     1, 2),
    ('Business', 'business',
     'For businesses and agencies managing multiple websites.',
     699, 'INR', 'month', NULL, 15, 100, 2,
     '["Up to 15 Website Listings","Advanced SEO Reports","Keyword Tracking (100 keywords)","Priority Support","Featured Placement Credits"]',
     0, 3),
    ('Featured Promotion', 'featured-promotion',
     'Promote one listing on the homepage for 7 days.',
     199, 'INR', 'one_time', 7, 1, 0, 1,
     '["Homepage Featured Placement","Featured Badge","Promotional Visibility","Sponsored Label"]',
     0, 4)
ON DUPLICATE KEY UPDATE
    name = VALUES(name), description = VALUES(description),
    price = VALUES(price), billing_period = VALUES(billing_period),
    duration_days = VALUES(duration_days), max_websites = VALUES(max_websites),
    max_keywords = VALUES(max_keywords), featured_credits = VALUES(featured_credits),
    features = VALUES(features), is_popular = VALUES(is_popular),
    sort_order = VALUES(sort_order);

INSERT INTO blog_categories (name, slug, description) VALUES
    ('SEO Guides',       'seo-guides',       'Practical search engine optimisation guides.'),
    ('Growth Strategy',  'growth-strategy',  'Organic growth strategies for websites and businesses.'),
    ('Product Updates',  'product-updates',  'New RankGrow features and improvements.'),
    ('Case Studies',     'case-studies',     'Real growth stories from listed websites.'),
    ('Tools & Resources','tools-resources',  'Helpful tools and resources for website owners.')
ON DUPLICATE KEY UPDATE
    name = VALUES(name), description = VALUES(description);
