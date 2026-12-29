<?php
/**
 * BusinessDoctor Perspectives & Blog Directory - Enterprise IT & Digital Services
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// 301 Permanent Redirect legacy URLs (/insights.php, /insights) to canonical /blog
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
if ($reqPath === '/insights.php' || $reqPath === '/insights' || $reqPath === '/insights/') {
    $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header("Location: " . getBlogListingUrl() . $qs, true, 301);
    exit;
}

$selectedCategory = trim((string)($_GET['category'] ?? ''));
$selectedTag = trim((string)($_GET['tag'] ?? ''));
$searchQuery = trim((string)($_GET['search'] ?? ''));

$pageTitle = 'Blog & Technical Perspectives — BusinessDoctor Enterprise IT';
$pageDescription = 'Practical engineering blueprints, Core Web Vitals breakdowns, and conversion optimization strategies from our senior architects and digital strategists.';
$canonicalUrl = getBlogListingUrl();

if ($selectedCategory !== '') {
    $canonicalUrl = getBlogListingUrl() . '?category=' . urlencode($selectedCategory);
    $pageTitle = e($selectedCategory) . ' Articles & Tech Perspectives — BusinessDoctor Blog';
    $pageDescription = 'Explore in-depth engineering breakdowns, architecture guides, and digital growth frameworks for ' . e($selectedCategory) . ' from BusinessDoctor.';
} elseif ($selectedTag !== '') {
    $canonicalUrl = getBlogListingUrl() . '?tag=' . urlencode($selectedTag);
    $pageTitle = e($selectedTag) . ' Tagged Articles — BusinessDoctor Blog';
    $pageDescription = 'Browse published BusinessDoctor articles tagged with ' . e($selectedTag) . '.';
}

// Helper: build /blog filter URL preserving active params (resets pagination)
$buildBlogFilterUrl = static function (array $overrides = []) use ($selectedCategory, $selectedTag, $searchQuery): string {
    $query = [];
    if ($selectedCategory !== '') $query['category'] = $selectedCategory;
    if ($selectedTag !== '') $query['tag'] = $selectedTag;
    if ($searchQuery !== '') $query['search'] = $searchQuery;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($query[$k]);
        } else {
            $query[$k] = $v;
        }
    }
    $base = getBlogListingUrl();
    return empty($query) ? $base : $base . '?' . http_build_query($query);
};

$schemaPageKey = 'insights';

$insights = [];
$featured = null;
try {
    $pdo = Database::getConnection();
    
    $sql = "SELECT * FROM insights WHERE status = 'published' AND is_deleted = 0";
    $params = [];

    if ($selectedCategory !== '') {
        $sql .= " AND category = ?";
        $params[] = $selectedCategory;
    }

    if ($selectedTag !== '') {
        // Parameterized pre-filter (SQLite & MySQL compatible); exact match verified below
        $sql .= " AND LOWER(COALESCE(tags, '')) LIKE ?";
        $params[] = '%' . mb_strtolower($selectedTag) . '%';
    }

    if ($searchQuery !== '') {
        $sql .= " AND (title LIKE ? OR summary LIKE ? OR content LIKE ?)";
        $searchParam = '%' . $searchQuery . '%';
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    $sql .= " ORDER BY published_at DESC, id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $insights = $stmt->fetchAll();

    // Enforce exact case-insensitive tag matching (prevents partial matches)
    if ($selectedTag !== '') {
        $targetTagLower = mb_strtolower($selectedTag);
        $insights = array_values(array_filter($insights, static function (array $row) use ($targetTagLower): bool {
            $rawTags = trim((string)($row['tags'] ?? ''));
            if ($rawTags === '') {
                return false;
            }
            $rowTags = array_filter(array_map('trim', explode(',', $rawTags)), static fn(string $t): bool => $t !== '');
            foreach ($rowTags as $t) {
                if (mb_strtolower($t) === $targetTagLower) {
                    return true;
                }
            }
            return false;
        }));
    }

    if (!empty($insights) && $selectedCategory === '' && $selectedTag === '' && $searchQuery === '') {
        $featured = array_shift($insights);
    }
} catch (Exception $e) {}

$categories = [
    'All' => '',
    'Web & Digital Strategy' => 'Web & Digital Strategy',
    'Web Development' => 'Web Development',
    'UI/UX & Branding' => 'UI/UX & Branding'
];

/**
 * Helper to resolve URL for blog assets with safe percent-encoding
 */
if (!function_exists('getBlogAssetUrl')) {
    function getBlogAssetUrl(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        $segments = explode('/', $cleanPath);
        $encoded = array_map('rawurlencode', $segments);
        return appUrl(implode('/', $encoded));
    }
}

/**
 * Helper to resolve relevant local professional fallback dummy image if missing
 */
if (!function_exists('getBlogImageFallback')) {
    function getBlogImageFallback(array $item): array
    {
        $img = !empty($item['featured_image']) ? trim($item['featured_image']) : '';
        $alt = !empty($item['cover_image_alt']) ? trim($item['cover_image_alt']) : '';

        // Check if existing referenced file exists on disk
        if (empty($img) || !file_exists(ROOT_PATH . '/' . ltrim($img, '/'))) {
            $cat = strtolower((string)($item['category'] ?? ''));
            $slug = strtolower((string)($item['slug'] ?? ''));
            $title = strtolower((string)($item['title'] ?? ''));
            $haystack = $cat . ' ' . $slug . ' ' . $title;

            if (str_contains($haystack, 'ai') || str_contains($haystack, 'auto') || str_contains($haystack, 'agent') || str_contains($haystack, 'llm')) {
                $img = 'assets/img/blog/ai-automation-architecture.svg';
                if (empty($alt)) $alt = 'Agentic Workflow Pipeline & LLM Inference Orchestration Diagram';
            } elseif (str_contains($haystack, 'cloud') || str_contains($haystack, 'edge') || str_contains($haystack, 'infra') || str_contains($haystack, 'serverless')) {
                $img = 'assets/img/blog/cloud-edge-infrastructure.svg';
                if (empty($alt)) $alt = 'Global Distributed Edge Network & Low-Latency Routing Topology';
            } elseif (str_contains($haystack, 'architect') || str_contains($haystack, 'microservice') || str_contains($haystack, 'backend') || str_contains($haystack, 'api')) {
                $img = 'assets/img/blog/software-architecture-microservices.svg';
                if (empty($alt)) $alt = 'Event-Driven Microservices & Resilient Database Topology Schematic';
            } elseif (str_contains($haystack, 'ux') || str_contains($haystack, 'ui') || str_contains($haystack, 'brand') || str_contains($haystack, 'design')) {
                $img = 'assets/img/blog/ui-ux-design-system.svg';
                if (empty($alt)) $alt = 'Design Token Architecture & Component Accessibility Hierarchy';
            } elseif (str_contains($haystack, 'seo') || str_contains($haystack, 'search') || str_contains($haystack, 'rank') || str_contains($haystack, 'marketing')) {
                $img = 'assets/img/blog/seo-growth-analytics.svg';
                if (empty($alt)) $alt = 'Algorithmic Organic Search Crawl Topology & Schema Graph';
            } elseif (str_contains($haystack, 'dev') || str_contains($haystack, 'web') || str_contains($haystack, 'vitals') || str_contains($haystack, 'speed') || str_contains($haystack, 'headless')) {
                $img = 'assets/img/blog/web-development-headless.svg';
                if (empty($alt)) $alt = 'Decoupled Headless Engineering vs. Legacy Monolithic Infrastructure';
            } else {
                $img = 'assets/img/blog/business-strategy-funnel.svg';
                if (empty($alt)) $alt = 'Enterprise LTV-to-CAC Ratio & Conversion Yield Architecture Schematic';
            }
        }

        if (empty($alt)) {
            $alt = $item['title'] ?? 'BusinessDoctor Technical Blog';
        }

        return [$img, $alt];
    }
}
$bodyPage = 'blog';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Header Hero -->
<section class="page-hero blog-page-hero page-hero-split">
  <div class="hero-atmosphere hero-atmosphere-subtle" aria-hidden="true">
    <span class="hero-particles"></span>
    <span class="hero-glow-blue"></span>
    <span class="hero-glow-lavender"></span>
    <span class="hero-wave hero-wave-one"></span>
    <span class="hero-wave hero-wave-two"></span>
  </div>
  <div class="page-hero-copy">
    <div class="section-kicker reveal-up"><span>01</span><span class="kicker-rule"></span><span>Engineering perspectives &amp; blog</span></div>
    <h1 class="page-title split-lines">Technical Blog. <br><em>Strategic Frameworks.</em></h1>
    <p class="page-lede reveal-up">Practical engineering blueprints, Core Web Vitals breakdowns, and conversion optimization strategies from our senior architects and digital strategists.</p>
  </div>
  <div class="page-hero-aside reveal-up">
    <div class="page-hero-photo-card tilt-card">
      <img src="<?= bdImg('social-media-team.jpg') ?>" srcset="<?= bdImg('social-media-team-sm.jpg') ?> 540w, <?= bdImg('social-media-team.jpg') ?> 960w" sizes="(max-width: 900px) 92vw, 46vw" width="960" height="720" fetchpriority="high" decoding="async" alt="BusinessDoctor editorial team discussing growth insights">
      <div class="photo-glass-accent" aria-hidden="true"><span></span><i></i></div>
    </div>
    <span class="page-aside-orb page-aside-orb-blue" aria-hidden="true"></span>
    <span class="page-aside-orb page-aside-orb-lavender" aria-hidden="true"></span>
  </div>
</section>

<!-- Main Editorial Section -->
<section class="section blog-section bg-ambient-glow">

  <?php if ($featured):
    $featUrl = getInsightUrl($featured['slug']);
    [$featImg, $featAlt] = getBlogImageFallback($featured);
  ?>
    <!-- Featured Spotlight Article -->
    <div class="blog-featured reveal-up">
      <a class="blog-image blog-image-feature" href="<?= $featUrl ?>" aria-label="<?= e($featured['title']) ?>">
        <img src="<?= getBlogAssetUrl($featImg) ?>" alt="<?= e($featAlt) ?>" width="1280" height="720" decoding="async">
      </a>
      <div class="blog-feature-copy">
        <div class="article-meta"><span>Featured Article</span><span>&middot;</span><span><?= e($featured['category']) ?></span><span>&middot;</span><span><?= e($featured['reading_time']) ?></span><span>&middot;</span><span><?= formatExecutiveDate($featured['published_at'] ?? 'now') ?></span></div>
        <h2 class="heading-gradient"><a href="<?= $featUrl ?>"><?= e($featured['title']) ?></a></h2>
        <p><?= e($featured['summary']) ?></p>
        <?php if (!empty($featured['tags'])):
          $featTags = array_slice(array_filter(array_map('trim', explode(',', (string)$featured['tags']))), 0, 4);
        ?>
          <div class="bd-tag-row">
            <?php foreach ($featTags as $ft): ?><span>#<?= e($ft) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="bd-author-row">
          <div class="blog-author"><b><?= e(mb_strtoupper(mb_substr((string) $featured['author_name'], 0, 2))) ?></b><span><?= e($featured['author_name']) ?><br><span class="blog-author-role"><?= e($featured['author_title']) ?></span></span></div>
          <a class="bd-cta-btn bd-cta-sm magnetic" href="<?= $featUrl ?>">Read Full Analysis <span class="btn-arrow" aria-hidden="true">&nearr;</span></a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Category Filters -->
  <div class="blog-toolbar reveal-up">
    <nav class="blog-filters" aria-label="Filter blog articles by category">
      <?php foreach ($categories as $catLabel => $catVal):
        $isActive = ($selectedCategory === $catVal);
        $url = $buildBlogFilterUrl(['category' => $catVal]);
      ?>
        <a href="<?= e($url) ?>" class="bd-blog-filter<?= $isActive ? ' is-active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($catLabel) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <?php if ($selectedTag !== ''):
    $removeTagUrl = $buildBlogFilterUrl(['tag' => null]);
  ?>
    <style>
      .bd-active-tag-bar {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        margin: 22px 0 28px;
        width: 100%;
        position: static;
        transform: none;
        box-sizing: border-box;
      }
      .bd-active-tag-pill {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.35rem 0.85rem;
        width: fit-content;
        max-width: 100%;
        padding: 0.42rem 0.95rem;
        border-radius: 999px;
        background: #eef6ff;
        border: 1px solid #c3dcf2;
        color: #1e3a5f;
        font-size: 0.84rem;
        line-height: 1.35;
        box-shadow: none;
        box-sizing: border-box;
      }
      .bd-active-tag-pill__label {
        overflow-wrap: anywhere;
        word-break: break-word;
      }
      .bd-active-tag-pill__label strong {
        color: #0c6f8c;
        font-weight: 700;
      }
      .bd-active-tag-remove {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        padding: 0 0 0 0.75rem;
        border: none;
        border-left: 1px solid #bfd8ee;
        background: transparent;
        box-shadow: none;
        color: #1d4ed8;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.2;
        text-decoration: none;
        white-space: nowrap;
        transition: color 0.16s ease;
      }
      .bd-active-tag-remove:hover,
      .bd-active-tag-remove:focus-visible {
        color: #0c6f8c;
        text-decoration: underline;
        outline: none;
      }
      @media (max-width: 480px) {
        .bd-active-tag-bar {
          margin: 20px 0 24px;
        }
        .bd-active-tag-pill {
          border-radius: 14px;
          gap: 0.35rem 0.65rem;
          padding: 0.45rem 0.85rem;
        }
        .bd-active-tag-remove {
          border-left: none;
          padding-left: 0;
        }
      }
    </style>
    <div class="bd-active-tag-bar" role="status" aria-live="polite">
      <div class="bd-active-tag-pill">
        <span class="bd-active-tag-pill__label">Active Tag: <strong><?= e($selectedTag) ?></strong></span>
        <a href="<?= e($removeTagUrl) ?>" class="bd-active-tag-remove" aria-label="Remove tag filter <?= e($selectedTag) ?>">
          <span aria-hidden="true">&times;</span>
          <span>Remove Filter</span>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Editorial Article Cards Grid -->
  <div class="blog-grid">
    <?php if (!empty($insights)): ?>
      <?php foreach ($insights as $item):
        $itemUrl = getInsightUrl($item['slug']);
        [$itemImg, $itemAlt] = getBlogImageFallback($item);
      ?>
        <article class="blog-card tilt-card reveal-up">
          <a href="<?= $itemUrl ?>" class="blog-card-image" aria-label="<?= e($item['title']) ?>">
            <img src="<?= getBlogAssetUrl($itemImg) ?>" alt="<?= e($itemAlt) ?>" width="1280" height="720" loading="lazy" decoding="async">
            <span class="blog-image-mark"><?= e($item['category']) ?></span>
          </a>
          <div class="article-meta"><span><?= e($item['reading_time']) ?></span><span>&middot;</span><span><?= formatExecutiveDate($item['published_at'] ?? 'now') ?></span></div>
          <h2><a href="<?= $itemUrl ?>"><?= e($item['title']) ?></a></h2>
          <p><?= e(mb_strimwidth($item['summary'], 0, 150, '...')) ?></p>
          <?php if (!empty($item['tags'])):
            $cardTags = array_slice(array_filter(array_map('trim', explode(',', (string)$item['tags']))), 0, 3);
          ?>
            <div class="bd-tag-row">
              <?php foreach ($cardTags as $ct): ?><span>#<?= e($ct) ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="bd-author-row">
            <div class="blog-author"><b><?= e(mb_strtoupper(mb_substr((string) $item['author_name'], 0, 2))) ?></b><span><?= e($item['author_name']) ?><br><span class="blog-author-role"><?= e($item['author_title']) ?></span></span></div>
          </div>
          <div class="blog-card-cta"><a class="bd-cta-btn bd-cta-sm magnetic" href="<?= $itemUrl ?>">Read Article <span class="btn-arrow" aria-hidden="true">&nearr;</span></a></div>
        </article>
      <?php endforeach; ?>
    <?php elseif (!$featured): ?>
      <?php if ($selectedTag !== ''): ?>
        <p class="bd-empty-state">No published articles were found for the tag <strong><?= e($selectedTag) ?></strong>. Clear the filter above to browse all articles.</p>
      <?php else: ?>
        <p class="bd-empty-state">No published articles found matching your criteria.</p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<!-- Executive Newsletter Briefing -->
<section class="contact-banner final-roadmap bd-newsletter-banner" id="newsletter">
  <div class="banner-orb" aria-hidden="true"></div>
  <div class="banner-orb-lavender" aria-hidden="true"></div>
  <div class="section-kicker reveal-up"><span>02</span><span class="kicker-rule"></span><span>Executive digital dispatch</span></div>
  <div class="banner-content reveal-up">
    <div>
      <h2>Bi-Weekly <em>Engineering Blog</em></h2>
      <p>Join technical executives receiving our private breakdowns on infrastructure scalability, Core Web Vitals, and conversion architecture.</p>
    </div>
    <form class="newsletter-form bd-newsletter-form bd-newsletter-lg" action="<?= appUrl('api/newsletter-subscribe.php') ?>" method="POST">
      <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
      <input type="email" name="email" required placeholder="executive@enterprise.com" aria-label="Email address">
      <button type="submit">Subscribe</button>
    </form>
  </div>
</section>

<!-- Closing Consultation CTA -->
<?php
$ctaEyebrow = 'TURN INSIGHTS INTO GROWTH';
$ctaHeading = 'Ready to Put These <em>Strategies Into Action?</em>';
$ctaDescription = 'Partner with our senior engineering and digital marketing specialists to turn architectural insights into measurable revenue and performance gains.';
$ctaPrimaryLabel = 'Book a Free Consultation';
$ctaPrimaryUrl = appUrl('contact');
$ctaSecondaryLabel = 'Explore All Services';
$ctaSecondaryUrl = getServicesOverviewUrl();
require __DIR__ . '/includes/partials/final-cta.php';
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
