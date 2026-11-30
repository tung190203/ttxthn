<?php

namespace App\Services;

use andreskrey\Readability\Configuration;
use andreskrey\Readability\ParseException;
use andreskrey\Readability\Readability;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

class ArticleImportService
{
    public function import(string $url): array
    {
        $client = new Client([
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ],
            'timeout' => 20,
            'allow_redirects' => true,
            'verify' => false,
        ]);

        $response = $client->get($url);
        $html = (string) $response->getBody();

        return $this->parseHtml($html, $url, $client);
    }

    public function parseHtml(string $html, string $url, ?Client $client = null): array
    {
        $crawler = new Crawler($html);

        // ---- Title ----
        $title = $crawler->filter('title')->count() ? trim($crawler->filter('title')->text()) : null;

        // ---- Description ----
        $description = null;
        if ($crawler->filterXPath('//meta[@name="description"]')->count()) {
            $description = trim((string) $crawler->filterXPath('//meta[@name="description"]')->attr('content'));
        } elseif ($crawler->filterXPath('//meta[@property="og:description"]')->count()) {
            $description = trim((string) $crawler->filterXPath('//meta[@property="og:description"]')->attr('content'));
        }

        // ---- Keywords ----
        $keywords = null;
        if ($crawler->filterXPath('//meta[@name="keywords"]')->count()) {
            $keywords = trim((string) $crawler->filterXPath('//meta[@name="keywords"]')->attr('content'));
        }

        // ---- Nội dung chính ----
        $content = null;
        $excerpt = null;

        try {
            $config = new Configuration();
            $readability = new Readability($config);
            $readability->parse($html);
            $content = $readability->getContent();
            $excerpt = $readability->getExcerpt();
        } catch (ParseException $e) {
            Log::warning('Readability failed, using DOM fallback for URL: ' . $url . ' - ' . $e->getMessage());
            $content = $this->extractFallbackContent($crawler);
        } catch (\Throwable $e) {
            Log::warning('Readability unexpected error, using DOM fallback for URL: ' . $url . ' - ' . $e->getMessage());
            $content = $this->extractFallbackContent($crawler);
        }

        if (!$content || trim(strip_tags($content, '<img><figure><video><iframe>')) === '') {
            $content = $this->extractFallbackContent($crawler);
        }

        if (!$description && $excerpt) {
            $description = trim($excerpt);
        }

        // ---- Ảnh đại diện (thumbnail) ----
        $image = null;
        if ($crawler->filterXPath('//meta[@property="og:image"]')->count()) {
            $image = trim((string) $crawler->filterXPath('//meta[@property="og:image"]')->attr('content'));
        } elseif ($crawler->filterXPath('//meta[@name="twitter:image"]')->count()) {
            $image = trim((string) $crawler->filterXPath('//meta[@name="twitter:image"]')->attr('content'));
        }

        if ($image) {
            $image = $this->downloadThumbnail($this->makeAbsoluteUrl($url, $image), $client);
        }

        // ---- Fix ảnh trong content ----
        $content = $this->normalizeContentHtml($content, $url);

        return [
            'name.vi' => $title,
            'slug.vi' => $title ? Str::slug($title) : '',
            'description.vi' => $description,
            'content.vi' => $content,
            'meta_title.vi' => $title,
            'meta_keywords.vi' => $keywords,
            'meta_description.vi' => $description,
            'image' => $image,
        ];
    }

    protected function extractFallbackContent(Crawler $crawler): string
    {
        $selectors = [
            '.entry',
            '.detail-content',
            '.c-detail-content',
            '.fck_detail',
            '.article-body',
            '.article-content',
            '.singular-content',
            '.content-detail',
            '.post-content',
            '.entry-content',
            '[itemprop="articleBody"]',
            'article',
            'main',
        ];

        $rawHtml = '';
        foreach ($selectors as $selector) {
            $nodes = $crawler->filter($selector);
            if ($nodes->count() === 0) {
                continue;
            }

            $candidate = $nodes->first();
            $textLen = mb_strlen(trim($candidate->text()));
            $mediaCount = $candidate->filter('img, figure')->count();

            if ($textLen > 50 || $mediaCount > 0) {
                $rawHtml = $candidate->html();
                break;
            }
        }

        if ($rawHtml === '') {
            return '';
        }

        $cleanCrawler = new Crawler('<div id="__fallback_root__">' . $rawHtml . '</div>');
        $removeSelectors = [
            'script',
            'style',
            'noscript',
            '.sc-longform-header',
            '.sc-empty-layer',
            '.c-main-banner',
            '.oneads',
            '.ads',
            '.advertisement',
            '[id^="zone-"]',
        ];

        foreach ($removeSelectors as $removeSelector) {
            $cleanCrawler->filter($removeSelector)->each(function (Crawler $node) {
                $domNode = $node->getNode(0);
                if ($domNode && $domNode->parentNode) {
                    $domNode->parentNode->removeChild($domNode);
                }
            });
        }

        $root = $cleanCrawler->filter('#__fallback_root__');

        return $root->count() ? trim($root->html()) : '';
    }

    protected function normalizeContentHtml(?string $content, string $url): string
    {
        if (!$content || trim($content) === '') {
            return '';
        }

        $contentCrawler = new Crawler('<div id="__import_root__">' . $content . '</div>');
        $contentCrawler->filter('img')->each(function (Crawler $node) use ($url) {
            $img = $node->getNode(0);
            if (!$img instanceof \DOMElement) {
                return;
            }

            $src = trim($img->getAttribute('src'));
            if (!$src || str_starts_with($src, 'data:image')) {
                $newSrc = $node->attr('data-src')
                    ?: $node->attr('data-original')
                    ?: $node->attr('data-lazy')
                    ?: $node->attr('data-lazy-src');
                if ($newSrc) {
                    $img->setAttribute('src', $this->makeAbsoluteUrl($url, trim($newSrc)));
                }
            } else {
                $img->setAttribute('src', $this->makeAbsoluteUrl($url, $src));
            }

            $img->removeAttribute('width');
            $img->removeAttribute('height');
            $img->removeAttribute('style');
            $img->setAttribute('style', 'max-width:100%;height:auto;');
        });

        $root = $contentCrawler->filter('#__import_root__');

        return $root->count() ? trim($root->html()) : '';
    }

    protected function downloadThumbnail(string $imageUrl, ?Client $client = null): string
    {
        try {
            if ($client) {
                $imageContents = (string) $client->get($imageUrl)->getBody();
            } else {
                $imageContents = file_get_contents($imageUrl);
            }

            if ($imageContents === false || $imageContents === '') {
                return $imageUrl;
            }

            $ext = pathinfo((string) parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (!$ext) {
                $ext = 'jpg';
            }

            $fileName = 'imported_' . time() . '_' . uniqid() . '.' . $ext;
            $savePath = public_path('uploads/' . $fileName);

            if (!file_exists(dirname($savePath))) {
                mkdir(dirname($savePath), 0755, true);
            }

            file_put_contents($savePath, $imageContents);

            return '/uploads/' . $fileName;
        } catch (\Throwable $e) {
            Log::error('Import image failed: ' . $e->getMessage());

            return $imageUrl;
        }
    }

    public function makeAbsoluteUrl(string $baseUrl, string $relativeUrl): string
    {
        try {
            return (string) UriResolver::resolve(
                new Uri($baseUrl),
                new Uri($relativeUrl)
            );
        } catch (\Throwable $e) {
            return $relativeUrl;
        }
    }
}
