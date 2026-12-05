<?php

class SitemapController extends BaseController
{
    public function sitemap()
    {
        header('Content-Type: application/xml; charset=utf-8');

        $urls = [
            ['loc' => absolute_url(''), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => absolute_url('products'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => absolute_url('about'), 'priority' => '0.4', 'changefreq' => 'monthly'],
            ['loc' => absolute_url('contact'), 'priority' => '0.4', 'changefreq' => 'monthly'],
        ];

        try {
            foreach ((new ProductModel())->getSitemapProducts() as $product) {
                $urls[] = [
                    'loc' => absolute_url('truyen/' . rawurlencode((string) $product['slug'])),
                    'lastmod' => !empty($product['updated_at']) ? date('c', strtotime((string) $product['updated_at'])) : null,
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            }
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            echo "  <url>\n";
            echo '    <loc>' . e($url['loc']) . "</loc>\n";
            if (!empty($url['lastmod'])) {
                echo '    <lastmod>' . e($url['lastmod']) . "</lastmod>\n";
            }
            echo '    <changefreq>' . e($url['changefreq']) . "</changefreq>\n";
            echo '    <priority>' . e($url['priority']) . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
        exit;
    }

    public function robots()
    {
        header('Content-Type: text/plain; charset=utf-8');

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /account\n";
        echo "Disallow: /cart\n";
        echo "Disallow: /checkout\n";
        echo "Disallow: /payment\n";
        echo "Disallow: /data\n";
        echo "\n";
        echo 'Sitemap: ' . absolute_url('sitemap.xml') . "\n";
        exit;
    }
}
