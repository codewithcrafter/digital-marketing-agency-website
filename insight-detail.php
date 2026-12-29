<?php
/**
 * BusinessDoctor Tech Insight Deep-Dive View - Enterprise IT & Digital Services
 * Executive Editorial Perspective & Architectural Briefing
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');

// 301 Permanent Redirect legacy URLs (/insights/{slug}, /insight-detail.php?slug=...) to canonical /blog/{slug}
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
if (str_starts_with($reqPath, '/insights/') || str_contains($reqPath, 'insight-detail.php')) {
    if ($slug !== '') {
        header("Location: " . getBlogUrl($slug), true, 301);
        exit;
    } else {
        header("Location: " . getBlogListingUrl(), true, 301);
        exit;
    }
}

$insight = null;
$relatedInsights = [];
try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT * FROM insights WHERE slug = ? AND status = 'published' AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$slug]);
    $insight = $stmt->fetch();

    if ($insight) {
        $relStmt = $pdo->prepare("SELECT * FROM insights WHERE id != ? AND status = 'published' AND is_deleted = 0 ORDER BY id DESC LIMIT 3");
        $relStmt->execute([(int)$insight['id']]);
        $relatedInsights = $relStmt->fetchAll();
    }
} catch (Exception $e) {}

if (!$insight) {
    header("Location: " . getBlogListingUrl(), true, 301);
    exit;
}

$pageTitle = (!empty($insight['seo_title']) ? $insight['seo_title'] : $insight['title']) . ' — BusinessDoctor Blog';
$pageDescription = !empty($insight['seo_description']) ? $insight['seo_description'] : (!empty($insight['excerpt']) ? $insight['excerpt'] : $insight['summary']);
$canonicalUrl = getBlogUrl($insight['slug']);
$cleanMdUrl = appUrl('blog/' . $insight['slug'] . '.md');

$schemaPageKey = 'insight-detail';
$schemaContextData = $insight;

/**
 * Helper to resolve relevant local professional fallback dummy image if missing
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

[$coverImg, $coverAlt] = getBlogImageFallback($insight);

// Parse actual blog tags strictly from database (trimmed, non-empty, deduplicated case-insensitively)
$rawTags = trim((string)($insight['tags'] ?? ''));
$articleTags = [];
$seenTagKeys = [];
if ($rawTags !== '') {
    foreach (explode(',', $rawTags) as $candidateTag) {
        $cleanTag = trim($candidateTag);
        if ($cleanTag === '') continue;
        $tagKey = mb_strtolower($cleanTag);
        if (isset($seenTagKeys[$tagKey])) continue;
        $seenTagKeys[$tagKey] = true;
        $articleTags[] = $cleanTag;
    }
}

// Dynamic Open Graph article metadata (no fabricated fallback author or tags)
$ogType = 'article';
$ogArticleAuthor = trim((string)($insight['author'] ?? ''));
if ($ogArticleAuthor === '') {
    $ogArticleAuthor = trim((string)($insight['author_name'] ?? ''));
}
$ogArticleTags = $articleTags;

// Dynamically calculate reading time from article plain-text word count at 200 WPM (min 1 min)
$plainArticleText = trim(html_entity_decode(strip_tags((string)($insight['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$articleWordCount = $plainArticleText !== '' ? str_word_count($plainArticleText) : 0;
$computedReadingMinutes = max(1, (int)ceil($articleWordCount / 200));
$displayReadingTime = $computedReadingMinutes . ' min read';

// Format actual published date from database (never substitute current date)
$rawPublishedAt = trim((string)($insight['published_at'] ?? ''));
$displayPublishedDate = '';
if ($rawPublishedAt !== '') {
    $pubTimestamp = strtotime($rawPublishedAt);
    if ($pubTimestamp !== false) {
        $displayPublishedDate = 'Published on ' . date('F j, Y', $pubTimestamp);
    }
}

$authorName = $insight['author'] ?: ($insight['author_name'] ?: 'BusinessDoctor Editorial Team');
$authorTitle = $insight['author_title'] ?: 'Principal Technology Architect & Growth Strategist';
$authorBio = !empty($insight['author_bio']) ? $insight['author_bio'] : 'Leads digital modernization, Core Web Vitals optimization, and high-performance revenue architecture at BusinessDoctor.';
$authorInitials = strtoupper(substr($authorName, 0, 2));

$bodyPage = 'blog';
$extraStylesheets = ['blog-detail.css'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Toast Notification for Copy Link -->
<div id="copy-toast" class="bd-toast" role="status" aria-live="polite">
  <span class="bd-toast-check">✓</span>
  <span>Article link copied to clipboard</span>
</div>

<!-- A. Blog Hero Section (Light Blue Tint, 70% Info / 30% Enquiry Form Card) -->
<section class="bd-blog-hero">
  <div class="bd-blog-hero__top-bar">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= appUrl('') ?>">Home</a>
      <span aria-hidden="true">›</span>
      <a href="<?= getBlogListingUrl() ?>">Blog</a>
      <span aria-hidden="true">›</span>
      <span aria-current="page"><?= e($insight['category']) ?></span>
    </nav>
    <a href="<?= getBlogListingUrl() ?>" class="bd-back-to-blog">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      <span>Back to Blog</span>
    </a>
  </div>

  <div class="bd-blog-hero__container">
    <div class="bd-blog-hero__left">
      <div class="bd-blog-meta-row">
        <span class="bd-blog-cat-badge"><?= e($insight['category']) ?></span>
        <?php if ($displayPublishedDate !== ''): ?>
          <span class="bd-blog-meta-sep" aria-hidden="true">&bull;</span>
          <span><?= e($displayPublishedDate) ?></span>
        <?php endif; ?>
        <span class="bd-blog-meta-sep" aria-hidden="true">&bull;</span>
        <span class="bd-blog-meta-rt"><?= e($displayReadingTime) ?></span>
      </div>

      <?php if (!empty($articleTags)): ?>
        <div class="bd-blog-tags" aria-label="Article tags">
          <?php foreach ($articleTags as $tag): ?>
            <a class="bd-blog-tag" href="<?= e(getBlogListingUrl() . '?tag=' . urlencode($tag)) ?>" title="Filter articles tagged <?= e($tag) ?>"><?= e($tag) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <h1 class="bd-blog-hero__title"><?= e($insight['title']) ?></h1>

      <?php $heroExcerpt = !empty($insight['excerpt']) ? $insight['excerpt'] : ($insight['summary'] ?? ''); ?>
      <?php if ($heroExcerpt !== ''): ?>
        <p class="bd-blog-hero__excerpt"><?= e($heroExcerpt) ?></p>
      <?php endif; ?>
    </div>

    <div class="bd-blog-hero__right">
      <div class="bd-blog-enquiry-card" id="blog-enquiry-form">
        <h2 class="bd-blog-enquiry-card__title">Send Your Project Enquiry</h2>
        <p class="bd-blog-enquiry-card__desc">Share your goals and our senior team will get back to you within 24 hours.</p>

        <form class="bd-blog-enquiry-form" id="bdBlogHeroForm" method="POST" action="<?= e(appUrl('api/lead-popup-submit.php')) ?>" novalidate>
          <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
          <input type="hidden" name="source" value="blog_hero_enquiry">
          <input type="hidden" name="source_url" value="<?= e($canonicalUrl) ?>">
          <input type="hidden" name="service_interest" value="<?= e($insight['category'] ?? 'Blog Consultation') ?>">
          <div style="display:none;" aria-hidden="true">
            <input type="text" name="bdr_website_hp" tabindex="-1" autocomplete="off">
            <input type="text" name="bdr_company_hp" tabindex="-1" autocomplete="off">
          </div>

          <label class="bd-blog-enquiry-field" for="bdBlogEnqName">
            <span class="bd-blog-enquiry-label">Full Name <span>*</span></span>
            <input class="bd-blog-enquiry-input" type="text" id="bdBlogEnqName" name="full_name" placeholder="e.g. Rahul Sharma" autocomplete="name" required>
          </label>

          <label class="bd-blog-enquiry-field" for="bdBlogEnqEmail">
            <span class="bd-blog-enquiry-label">Email Address <span>*</span></span>
            <input class="bd-blog-enquiry-input" type="email" id="bdBlogEnqEmail" name="email" placeholder="you@company.com" autocomplete="email" required>
          </label>

          <label class="bd-blog-enquiry-field" for="bdBlogEnqPhone">
            <span class="bd-blog-enquiry-label">Phone Number <span>*</span></span>
            <input class="bd-blog-enquiry-input" type="tel" id="bdBlogEnqPhone" name="phone" placeholder="+91 98765 43210" autocomplete="tel" maxlength="15" required>
          </label>

          <button type="submit" class="bd-blog-enquiry-btn">
            <span class="bd-blog-enquiry-btn-text">Send Your Enquiry</span>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </button>

          <p class="bd-blog-enquiry-status" role="status" aria-live="polite"></p>
          <p class="bd-blog-enquiry-privacy">
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <span>100% confidential. No spam ever.</span>
          </p>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- B. Main Blog Article Section (70% Featured Image + White Content Card / 30% Sticky TOC) -->
<section class="bd-blog-content-section">
  <div class="bd-blog-content-grid">
    <article class="bd-blog-article-col">
      <figure class="bd-blog-featured-figure">
        <div class="bd-blog-featured-frame">
          <img src="<?= getBlogAssetUrl($coverImg) ?>" alt="<?= e($coverAlt) ?>" width="1280" height="720" loading="eager">
        </div>
      </figure>

      <div class="bd-blog-article-card">
        <div class="article-editorial-body bd-rich-text">
          <?= preg_replace('/<(\/?)h1\b/i', '<$1h2', renderBlogContent($insight['content'] ?? '')) ?>
        </div>
      </div>

      <div class="bd-author-card">
        <div class="bd-author-avatar"><?= e($authorInitials) ?></div>
        <div class="bd-author-info">
          <strong><?= e($authorName) ?></strong>
          <span><?= e($authorTitle) ?></span>
          <p><?= e($authorBio) ?></p>
        </div>
        <a href="<?= appUrl('contact') ?>" class="bd-cta-secondary bd-cta-sm magnetic">Consult Author <span class="btn-arrow" aria-hidden="true">&rarr;</span></a>
      </div>

      <div class="bd-share-bar">
        <div class="bd-share-links">
          <span>SHARE BRIEFING:</span>
          <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonicalUrl) ?>" target="_blank" rel="noopener noreferrer" class="bd-share-btn" title="Share on LinkedIn" aria-label="Share on LinkedIn">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.46 10.9h2.8v8.37h-2.8v-8.37M7.86 6.81a1.63 1.63 0 0 0-1.63 1.63c0 .9.73 1.63 1.63 1.63.9 0 1.63-.73 1.63-1.63 0-.9-.73-1.63-1.63-1.63z"/></svg>
          </a>
          <a href="https://twitter.com/intent/tweet?url=<?= urlencode($canonicalUrl) ?>&text=<?= urlencode($insight['title']) ?>" target="_blank" rel="noopener noreferrer" class="bd-share-btn" title="Share on X (Twitter)" aria-label="Share on X">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
          </a>
          <button type="button" class="bd-share-btn" id="bottomCopyLinkBtn" title="Copy Article URL" aria-label="Copy Article Link">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
          </button>
        </div>
        <a href="<?= $cleanMdUrl ?>" target="_blank" class="bd-pill" title="Machine-readable Markdown for AI agents">LLM Markdown ↗</a>
      </div>
    </article>

    <!-- C. Sticky Table of Contents Column (scoped strictly to article grid) -->
    <aside class="bd-blog-toc-col" aria-label="Article Table of Contents">
      <div class="bd-blog-toc-sticky">
        <nav id="page-toc-card" class="page-toc-card" style="display: none;" aria-label="Table of Contents"></nav>
      </div>
    </aside>
  </div>
</section>

<!-- D. Full-Width Bottom Strategy Audit / Enquiry Section (Reference Screenshot 2) -->
<section class="bd-blog-bottom-enquiry" id="blog-bottom-enquiry">
  <div class="bd-blog-bottom-enquiry__inner">
    <div class="bd-section-pill">REQUEST A STRATEGY AUDIT</div>
    <h2 class="bd-blog-bottom-enquiry__heading">Need Help Implementing This Strategy?</h2>
    <p class="bd-blog-bottom-enquiry__desc">Share your website and project goals below — our team responds personally with tailored recommendations.</p>

    <div class="bd-blog-bottom-enquiry__card">
      <form class="bd-blog-enquiry-form" id="bdBlogBottomForm" method="POST" action="<?= e(appUrl('api/lead-popup-submit.php')) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
        <input type="hidden" name="source" value="blog_bottom_enquiry">
        <input type="hidden" name="source_url" value="<?= e($canonicalUrl) ?>">
        <div style="display:none;" aria-hidden="true">
          <input type="text" name="bdr_website_hp" tabindex="-1" autocomplete="off">
          <input type="text" name="bdr_company_hp" tabindex="-1" autocomplete="off">
        </div>

        <label class="bd-blog-enquiry-field" for="bdBottomName">
          <span class="bd-blog-enquiry-label">Full Name <span>*</span></span>
          <input class="bd-blog-enquiry-input" type="text" id="bdBottomName" name="full_name" placeholder="Enter your full name" autocomplete="name" required>
        </label>

        <div class="bd-blog-enquiry-row-2">
          <label class="bd-blog-enquiry-field" for="bdBottomPhone">
            <span class="bd-blog-enquiry-label">Phone Number <span>*</span></span>
            <input class="bd-blog-enquiry-input" type="tel" id="bdBottomPhone" name="phone" placeholder="+91 98765 43210" autocomplete="tel" maxlength="15" required>
          </label>
          <label class="bd-blog-enquiry-field" for="bdBottomEmail">
            <span class="bd-blog-enquiry-label">Email Address <span>*</span></span>
            <input class="bd-blog-enquiry-input" type="email" id="bdBottomEmail" name="email" placeholder="you@company.com" autocomplete="email" required>
          </label>
        </div>

        <label class="bd-blog-enquiry-field" for="bdBottomService">
          <span class="bd-blog-enquiry-label">Project Enquiry / Service Selection <span>*</span></span>
          <select class="bd-blog-enquiry-select" id="bdBottomService" name="service_interest">
            <option value="Website Development">Website Development</option>
            <option value="SEO Services">SEO Services</option>
            <option value="PPC & Paid Ads">PPC &amp; Paid Ads</option>
            <option value="Social Media Marketing">Social Media Marketing</option>
            <option value="E-Commerce Management">E-Commerce Management</option>
            <option value="UI/UX & Graphic Design">UI/UX &amp; Graphic Design</option>
            <option value="<?= e($insight['category'] ?? 'General Consultation') ?>" selected><?= e($insight['category'] ?? 'General Consultation') ?></option>
          </select>
        </label>

        <label class="bd-blog-enquiry-field" for="bdBottomMessage">
          <span class="bd-blog-enquiry-label">Project Requirements</span>
          <textarea class="bd-blog-enquiry-textarea" id="bdBottomMessage" name="message" rows="3" placeholder="Tell us about your website, challenges, or goals..."></textarea>
        </label>

        <button type="submit" class="bd-blog-enquiry-btn">
          <span class="bd-blog-enquiry-btn-text">Submit Enquiry</span>
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
        </button>
        <p class="bd-blog-enquiry-status" role="status" aria-live="polite"></p>
      </form>
    </div>
  </div>
</section>

<!-- E. Related Articles Section (3-Column Grid, Reference Screenshot 2) -->
<?php if (!empty($relatedInsights)): ?>
<section class="bd-blog-related-section" aria-label="Related Articles">
  <div class="bd-blog-related-inner">
    <div class="bd-blog-related-head">
      <div class="bd-section-pill">KEEP READING</div>
      <h2 class="bd-blog-related-title">Related Articles</h2>
      <p class="bd-blog-related-subtitle">Explore more practical Business Doctor playbooks across web engineering, search, paid acquisition, and studio creative.</p>
    </div>

    <div class="bd-blog-related-grid">
      <?php foreach ($relatedInsights as $ri):
        [$riImg, $riAlt] = getBlogImageFallback($ri);
        $riPlain = trim(html_entity_decode(strip_tags((string)($ri['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $riRt = max(1, (int)ceil(($riPlain !== '' ? str_word_count($riPlain) : 0) / 200)) . ' min read';
      ?>
        <article class="bd-rel-card">
          <a href="<?= getInsightUrl($ri['slug']) ?>" class="bd-rel-card__media" aria-label="<?= e($ri['title']) ?>">
            <img src="<?= getBlogAssetUrl($riImg) ?>" alt="<?= e($riAlt) ?>" width="640" height="400" loading="lazy" decoding="async">
          </a>
          <div class="bd-rel-card__body">
            <div class="bd-rel-card__meta"><?= e($ri['category']) ?> &bull; <?= e($riRt) ?></div>
            <h3 class="bd-rel-card__title"><a href="<?= getInsightUrl($ri['slug']) ?>"><?= e($ri['title']) ?></a></h3>
            <p class="bd-rel-card__excerpt"><?= e(mb_strimwidth($ri['summary'] ?: ($ri['excerpt'] ?? ''), 0, 125, '...')) ?></p>
            <a href="<?= getInsightUrl($ri['slug']) ?>" class="bd-rel-card__link">Read Article &rarr;</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Closing Consultation CTA -->
<?php
$ctaEyebrow = 'ARCHITECTURAL ADVISORY';
$ctaHeading = 'Need Guidance Modernizing Your <em>Digital Architecture?</em>';
$ctaDescription = 'Connect directly with our senior technology architects to evaluate your existing codebase, audit digital speed, and plan scalable optimizations.';
$ctaPrimaryLabel = 'Consult Our Practice Leads';
$ctaPrimaryUrl = appUrl('contact');
$ctaSecondaryLabel = 'Explore All Services';
$ctaSecondaryUrl = getServicesOverviewUrl();
require __DIR__ . '/includes/partials/final-cta.php';
?>

<script>
  (function () {
    ['bdBlogHeroForm', 'bdBlogBottomForm'].forEach(function (formId) {
      var form = document.getElementById(formId);
      if (!form || form.dataset.bdBound === '1') return;
      form.dataset.bdBound = '1';
      var status = form.querySelector('.bd-blog-enquiry-status');
      var btn = form.querySelector('.bd-blog-enquiry-btn');
      var btnText = btn.querySelector('.bd-blog-enquiry-btn-text');
      var original = btnText.textContent;

      var setStatus = function (type, text) {
        status.className = 'bd-blog-enquiry-status' + (type ? ' is-' + type : '');
        status.textContent = text;
      };

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var name = form.full_name.value.trim();
        var email = form.email.value.trim();
        var phone = form.phone.value.replace(/[\s-]/g, '');
        if (name.length < 2) { setStatus('error', 'Please enter your full name (at least 2 characters).'); form.full_name.focus(); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { setStatus('error', 'Please enter a valid email address.'); form.email.focus(); return; }
        if (phone.replace(/\D/g, '').length < 10) { setStatus('error', 'Please enter a valid phone number (at least 10 digits).'); form.phone.focus(); return; }

        btn.disabled = true;
        btnText.textContent = 'Submitting...';
        setStatus('', '');

        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
          .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
          .then(function (r) {
            if (r.ok && r.data && r.data.success) {
              setStatus('success', r.data.message || 'Thank you! Your enquiry has been submitted. We will connect with you shortly.');
              form.reset();
            } else {
              var msg = (r.data && r.data.message) ? r.data.message : 'Submission failed. Please check your inputs and try again.';
              if (r.data && r.data.errors) { msg = Object.values(r.data.errors)[0] || msg; }
              setStatus('error', msg);
            }
          })
          .catch(function () { setStatus('error', 'Connection error. Please try again or reach out via our contact page.'); })
          .finally(function () { btn.disabled = false; btnText.textContent = original; });
      });
    });
  })();
</script>

<script>
  (function() {
    const toast = document.getElementById('copy-toast');
    function triggerCopy(text) {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function() {
          if (toast) {
            toast.classList.add('is-visible');
            setTimeout(function() { toast.classList.remove('is-visible'); }, 3000);
          }
        }).catch(function() {
          prompt('Copy link:', text);
        });
      } else {
        prompt('Copy link:', text);
      }
    }
    ['copyLinkBtn', 'bottomCopyLinkBtn'].forEach(function (id) {
      const btn = document.getElementById(id);
      if (btn) btn.addEventListener('click', function() { triggerCopy(window.location.href); });
    });
  })();
</script>

<script src="<?= getAssetUrl('assets/js/toc.js') ?>?v=<?= filemtime(__DIR__ . '/assets/js/toc.js') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
