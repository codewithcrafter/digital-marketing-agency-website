<?php
/**
 * BusinessDoctor Case Study Detail View - Enterprise IT & Digital Services
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');

$case = null;
$relatedCases = [];
try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT * FROM case_studies WHERE slug = ? AND status = 'published' AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$slug]);
    $case = $stmt->fetch();

    if ($case) {
        $relStmt = $pdo->prepare("SELECT * FROM case_studies WHERE id != ? AND status = 'published' AND is_deleted = 0 ORDER BY id DESC LIMIT 2");
        $relStmt->execute([(int)$case['id']]);
        $relatedCases = $relStmt->fetchAll();
    }
} catch (Exception $e) {}

if (!$case) {
    header("Location: " . appUrl('case-studies'));
    exit;
}

$pageTitle = (!empty($case['seo_title']) ? $case['seo_title'] : $case['title']) . ' — BusinessDoctor Case Study';
$pageDescription = !empty($case['seo_description']) ? $case['seo_description'] : substr($case['challenge'] ?: $case['project_summary'], 0, 150);
$canonicalUrl = getCaseStudyUrl($case['slug']);

$schemaPageKey = 'case-study-detail';
$schemaContextData = $case;

// Case study specific supporting diagram and tech stack configurations
$caseSpecifics = [
    'fintech-saas-funnel-resuscitation' => [
        'supp_src' => 'uploads/cases/fintech-payment-pipeline-diagram.svg',
        'supp_alt' => 'Automated FinTech Onboarding & Payment Architecture (Illustrative Schematic)',
        'supp_caption' => 'Exhibit B — Zero-friction client provisioning flow replacing legacy manual verification gates.',
        'supp_badge' => 'INTEGRATION TOPOLOGY',
        'tech_stack' => ['Next.js 14 App Router', 'Stripe Issuing & Vault API', 'Redis Enterprise Idempotency', 'Cloudflare Edge SSR', 'PostgreSQL Timescale', 'Tailwind CSS Design System', 'Plaid KYC Webhooks'],
        'workflow' => [
            ['step' => '01', 'title' => 'Diagnostic Funnel Telemetry', 'desc' => 'Instrumented full session recordings and micro-latency timers to identify exact user drop-off during payment collection.'],
            ['step' => '02', 'title' => 'Decoupled Micro-Auth Engine', 'desc' => 'Architected asynchronous KYC bureau checks and tokenized Stripe vaulting to reduce user friction from 7 screens to 1.'],
            ['step' => '03', 'title' => 'Edge Canary Deployment', 'desc' => 'Deployed new conversion funnel on Cloudflare Workers edge nodes with automated rollback thresholds and continuous health checks.'],
            ['step' => '04', 'title' => 'Outcome Verification', 'desc' => 'Validated +312% pipeline lift and $908 customer acquisition cost reduction across 90 days of live production traffic.']
        ]
    ],
    'd2c-apparel-vital-infrastructure-overhaul' => [
        'supp_src' => 'uploads/cases/d2c-inventory-routing-topology.svg',
        'supp_alt' => 'D2C Edge Distribution & Multi-Warehouse Routing Topology (Illustrative Schematic)',
        'supp_caption' => 'Exhibit B — Decoupled edge caching and asynchronous inventory routing across regional fulfillment hubs.',
        'supp_badge' => 'EDGE TOPOLOGY',
        'tech_stack' => ['Headless Hydrogen React PWA', 'Shopify Storefront API', 'Cloudflare Workers & KV', 'Redis Order Queue', 'Fastly Image Transcoding', 'Kaviyo Event Webhooks', 'ERP Real-Time Inventory Sync'],
        'workflow' => [
            ['step' => '01', 'title' => 'Stress-Testing & Concurrency Audit', 'desc' => 'Simulated 50,000 concurrent checkout sessions to isolate database locks and slow liquid template compilation.'],
            ['step' => '02', 'title' => 'Headless Composable Re-Platforming', 'desc' => 'Built ultra-fast React PWA with optimistic cart state and sub-second catalog hydration on global CDN edge.'],
            ['step' => '03', 'title' => 'Real-Time Inventory Lock Engine', 'desc' => 'Engineered distributed Redis queuing to synchronize warehouse inventory levels with zero race conditions.'],
            ['step' => '04', 'title' => 'Peak Flash Sale Delivery', 'desc' => 'Achieved 99.98% uptime and processed 18,500 transactions per minute during peak BFCM event without a single dropped cart.']
        ]
    ],
    'multichannel-retail-marketplace-dominance' => [
        'supp_src' => 'uploads/cases/omnichannel-catalog-sync-architecture.svg',
        'supp_alt' => 'Omnichannel Feed Pipeline & Rate-Limiting Architecture (Illustrative Schematic)',
        'supp_caption' => 'Exhibit B — Asynchronous data processing pipeline ensuring continuous catalog integrity across merchant APIs.',
        'supp_badge' => 'PIPELINE SCHEMATIC',
        'tech_stack' => ['Amazon SP-API v2', 'Walmart Marketplace REST', 'eBay Trading API', 'Node.js Event Bus', 'RabbitMQ Distributed Queue', 'Elasticsearch Master Catalog', 'Automated Margin Repricer'],
        'workflow' => [
            ['step' => '01', 'title' => 'Catalog Synchronization Audit', 'desc' => 'Audited multi-platform SKU drift, out-of-sync inventory feeds, and algorithmic pricing margin discrepancies.'],
            ['step' => '02', 'title' => 'Central Master PIM Bus', 'desc' => 'Unified 48,000 SKUs into a canonical master database with automated channel-specific taxonomy formatting.'],
            ['step' => '03', 'title' => 'Dynamic Margin Repricing Engine', 'desc' => 'Built algorithmic repricing bot with margin safety floors to continuously win Buy Box placement against third-party sellers.'],
            ['step' => '04', 'title' => 'Continuous Automation', 'desc' => 'Reduced catalog sync latency from 4 hours to 8 seconds, capturing 84% Buy Box share across top revenue categories.']
        ]
    ]
];

$spec = $caseSpecifics[$case['slug']] ?? [
    'supp_src' => 'uploads/cases/fintech-payment-pipeline-diagram.svg',
    'supp_alt' => 'System Integration Topology (Illustrative Schematic)',
    'supp_caption' => 'Exhibit B — Architectural integration diagram illustrating system data flow and automated logic.',
    'supp_badge' => 'ARCHITECTURE EXHIBIT',
    'tech_stack' => ['Enterprise Web Architecture', 'Custom API Integrations', 'Cloud Edge Infrastructure', 'Automated Telemetry', 'Secure Database Persistence'],
    'workflow' => [
        ['step' => '01', 'title' => 'Comprehensive Architecture Audit', 'desc' => 'Deep technical analysis of existing operational bottlenecks and latency drivers.'],
        ['step' => '02', 'title' => 'Custom Engine Engineering', 'desc' => 'Architecting modular, highly maintainable digital solutions tailored to business requirements.'],
        ['step' => '03', 'title' => 'Production Deployment & Hardening', 'desc' => 'Zero-downtime rollout with strict data validation and monitoring.'],
        ['step' => '04', 'title' => 'Continuous Telemetry Verification', 'desc' => 'Post-deployment verification against agreed performance indicators.']
    ]
];

$caseCover = !empty($case['featured_image']) ? $case['featured_image'] : 'uploads/cases/fintech-saas-funnel-architecture-cover.svg';

$bodyPage = 'case-studies';
$extraStylesheets = ['case-study-detail.css'];

$csServiceOptions = [
    'Web Development & Engineering' => 'Web Development',
    'SEO Services in India' => 'SEO Services in India',
    'PPC Company in India' => 'PPC Company in India',
    'UI/UX & Brand Design' => 'UI/UX & Brand Design',
    'Technical Architecture Audit' => 'Architecture Consultation',
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Header Hero (70% Case Study Info / 30% Enquiry Form) -->
<section class="page-hero bd-article-hero bd-cs-hero">
  <div class="hero-atmosphere hero-atmosphere-subtle" aria-hidden="true">
    <span class="hero-particles"></span>
    <span class="hero-glow-blue"></span>
    <span class="hero-glow-lavender"></span>
  </div>
  <div class="bd-cs-hero__inner">
    <div class="bd-cs-hero__toprow">
      <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= appUrl('case-studies') ?>">&larr; ALL CASE STUDIES</a>
        <span aria-hidden="true">/</span>
        <span class="bd-pill"><?= e($case['industry'] ?: $case['client_industry']) ?></span>
        <span aria-current="page"><?= e($case['service_category'] ?: $case['practice_area']) ?></span>
      </nav>
      <?php if (!empty($case['project_url'])): ?>
        <div class="bd-pill-row">
          <a class="bd-pill" href="<?= e($case['project_url']) ?>" target="_blank" rel="noopener noreferrer">Visit Live Project ↗</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="bd-cs-hero__grid">
      <div class="bd-cs-hero__left">
        <h1 class="page-title bd-article-title"><?= e($case['title']) ?></h1>

        <?php if (!empty($case['outcome_metric'])): ?>
          <div class="bd-metric-hud reveal-up">
            <p class="bd-metric-hud-title"><span class="bd-status-dot" aria-hidden="true"></span> VERIFIED OUTCOME METRIC</p>
            <div class="bd-metric-hud-grid">
              <?php if (!empty($case['baseline_metric'])): ?>
                <div><span>PRE-ENGAGEMENT BASELINE</span><strong class="is-baseline"><?= e($case['baseline_metric']) ?></strong></div>
              <?php endif; ?>
              <div><span>VERIFIED OUTCOME</span><strong><?= e($case['outcome_metric']) ?></strong></div>
              <div><span>PRIMARY KPI</span><strong class="is-kpi"><?= e($case['metric_label'] ?: 'Operational Performance') ?></strong></div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="bd-cs-hero__right">
        <div class="bd-cs-enquiry-card" id="case-study-enquiry-form">
          <div class="bd-cs-enquiry-card__badge">
            <span class="bd-cs-enquiry-card__dot" aria-hidden="true"></span>
            <span>FREE STRATEGY CALL</span>
          </div>
          <h2 class="bd-cs-enquiry-card__title">Talk to an Architect</h2>
          <p class="bd-cs-enquiry-card__desc">Discuss a similar architecture or growth roadmap tailored to your business goals.</p>

          <form id="caseStudyHeroForm" class="bd-cs-enquiry-form" method="POST" action="<?= e(appUrl('api/lead-popup-submit.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
            <input type="hidden" name="source" value="case_study_detail_sidebar">
            <input type="hidden" name="source_url" value="<?= e($canonicalUrl) ?>">
            <div style="display:none;" aria-hidden="true">
              <input type="text" name="bdr_website_hp" tabindex="-1" autocomplete="off">
              <input type="text" name="bdr_company_hp" tabindex="-1" autocomplete="off">
            </div>

            <input type="text" name="full_name" class="bd-cs-enquiry-input" placeholder="Your Full Name *" required>
            <input type="tel" name="phone" class="bd-cs-enquiry-input" placeholder="Phone Number (e.g. 9876543210) *" required>
            <input type="email" name="email" class="bd-cs-enquiry-input" placeholder="Work Email *" required>
            <select name="service_interest" class="bd-cs-enquiry-select">
              <?php foreach ($csServiceOptions as $optVal => $optLabel): ?>
                <option value="<?= e($optVal) ?>"<?= ($optVal === 'Technical Architecture Audit') ? ' selected' : '' ?>><?= e($optLabel) ?></option>
              <?php endforeach; ?>
            </select>

            <button type="submit" class="bd-cs-enquiry-btn" id="csHeroFormBtn">
              <span>Request Strategy Call</span>
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>

            <div id="csHeroFormMsg" class="bd-cs-enquiry-msg"></div>
            <div class="bd-cs-enquiry-privacy">
              <svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <span>100% confidential. No spam ever.</span>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Deep Dive Case Body (70% Content / 30% Sticky TOC) -->
<section class="section bd-article-section bd-cs-content-section">
  <div class="bd-cs-content-grid">
    <article class="bd-detail-main bd-cs-main-col">
      <figure class="bd-cover-figure">
        <div class="bd-cover-frame">
          <img src="<?= getAssetUrl($caseCover) ?>" alt="<?= e($case['cover_image_alt'] ?: $case['title']) ?>" width="1280" height="720">
        </div>
        <figcaption><span><?= e($case['cover_image_alt'] ?: $case['title']) ?></span><span>EXHIBIT A — ENGAGEMENT OVERVIEW</span></figcaption>
      </figure>

      <div class="bd-facts-card">
        <div><span>INDUSTRY DISCIPLINE</span><strong><?= e($case['client_industry'] ?: $case['industry']) ?></strong></div>
        <div><span>PRACTICE AREA</span><strong><?= e($case['practice_area'] ?: $case['service_category']) ?></strong></div>
        <div><span>ENGAGEMENT MODEL</span><strong>Diagnostic &amp; Turnkey Engineering</strong></div>
        <div><span>DEPLOYMENT STATUS</span><strong class="is-live">● 100% Verified in Production</strong></div>
        <?php if (!empty($case['project_url'])): ?>
          <div><span>LIVE REFERENCE</span><strong><a href="<?= e($case['project_url']) ?>" target="_blank" rel="noopener noreferrer">View Live Project ↗</a></strong></div>
        <?php endif; ?>
      </div>

      <div class="case-study-article-body">
        <div class="bd-case-block">
          <p class="section-kicker">01 // THE CHALLENGE &amp; BOTTLENECKS</p>
          <h2>Critical Operational &amp; Revenue Roadblocks</h2>
          <div class="bd-rich-text"><?= renderBlogContent($case['challenge'] ?: $case['project_summary']) ?></div>
        </div>

        <div class="bd-case-block">
          <p class="section-kicker">02 // THE STRATEGY &amp; IMPLEMENTATION</p>
          <h2>Engineering Solution &amp; Execution</h2>
          <div class="bd-rich-text"><?= renderBlogContent($case['solution'] ?: $case['prescription']) ?></div>
        </div>

        <div class="bd-case-block">
          <p class="section-kicker">03 // ARCHITECTURAL BLUEPRINT</p>
          <h2>Deployed System Topology</h2>
          <figure class="bd-cover-figure">
            <div class="bd-cover-frame">
              <img src="<?= getAssetUrl($spec['supp_src']) ?>" alt="<?= e($spec['supp_alt']) ?>" width="1280" height="720" loading="lazy">
            </div>
            <figcaption><span><?= e($spec['supp_caption']) ?></span><span><?= e($spec['supp_badge']) ?></span></figcaption>
          </figure>
        </div>

        <div class="bd-case-block">
          <p class="section-kicker">04 // TECHNICAL STACK</p>
          <h2>Tools &amp; Technologies Deployed</h2>
          <div class="service-tools-wrap bd-tools-left">
            <?php foreach ($spec['tech_stack'] as $t): ?>
              <span class="service-tool-pill"><?= e($t) ?></span>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="bd-case-block">
          <p class="section-kicker">05 // PROJECT WORKFLOW</p>
          <h2>Execution &amp; Delivery Methodology</h2>
          <div class="service-steps-grid bd-grid-2">
            <?php foreach ($spec['workflow'] as $wf): ?>
              <article class="service-box-item">
                <div class="card-badge-row"><span class="service-box-num">STAGE <?= e($wf['step']) ?></span></div>
                <h3><?= e($wf['title']) ?></h3>
                <p><?= e($wf['desc']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!empty($case['implementation'])): ?>
          <div class="bd-case-block">
            <p class="section-kicker">06 // DEPLOYMENT &amp; HARDENING NOTES</p>
            <div class="bd-rich-text bd-note-box"><?= nl2br(e($case['implementation'])) ?></div>
          </div>
        <?php endif; ?>

        <div class="bd-case-block">
          <p class="section-kicker">07 // MEASURED OUTCOMES</p>
          <h2>Long-Term Business &amp; Technical Impact</h2>
          <div class="bd-rich-text"><?= renderBlogContent($case['results'] ?: $case['result_description']) ?></div>
        </div>
      </div>

      <?php if (!empty($case['quote_text'])): ?>
        <blockquote class="bd-quote-card">
          <p>&ldquo;<?= e($case['quote_text']) ?>&rdquo;</p>
          <cite>— <?= e($case['quote_author']) ?><?= !empty($case['quote_title']) ? ', ' . e($case['quote_title']) : '' ?></cite>
        </blockquote>
      <?php endif; ?>
    </article>

    <!-- Sticky Table of Contents Column (aligned with top of featured image) -->
    <aside class="bd-cs-toc-col" aria-label="Case Study Table of Contents">
      <div class="bd-cs-toc-sticky">
        <nav id="page-toc-card" class="page-toc-card" style="display: none;" aria-label="Table of Contents"></nav>
      </div>
    </aside>
  </div>

  <?php if (!empty($relatedCases)): ?>
    <div class="bd-related bd-cs-related-wrap">
      <div class="section-heading-row reveal-up">
        <div><h2 class="display-heading">Related Enterprise Transformations</h2></div>
      </div>
      <div class="case-study-grid bd-grid-2">
        <?php foreach ($relatedCases as $rc):
          $rcImg = !empty($rc['featured_image']) ? $rc['featured_image'] : 'uploads/cases/fintech-saas-funnel-architecture-cover.svg';
        ?>
          <article class="case-study-card tilt-card reveal-up">
            <a class="case-study-visual" href="<?= getCaseStudyUrl($rc['slug']) ?>"><img src="<?= getAssetUrl($rcImg) ?>" alt="<?= e($rc['title']) ?>" width="1280" height="720" loading="lazy"></a>
            <p class="case-category"><?= e($rc['client_industry'] ?: $rc['industry']) ?></p>
            <h3><a href="<?= getCaseStudyUrl($rc['slug']) ?>"><?= e($rc['title']) ?></a></h3>
            <p><?= e(mb_strimwidth($rc['challenge'] ?: $rc['project_summary'], 0, 120, '...')) ?></p>
            <a href="<?= getCaseStudyUrl($rc['slug']) ?>" class="text-link">Examine Case Study &rarr;</a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- Closing Consultation CTA -->
<?php
$ctaEyebrow = 'DIAGNOSTIC CONSULTATION';
$ctaHeading = 'Ready to Eliminate Critical Friction in <em>Your Enterprise?</em>';
$ctaDescription = 'Partner directly with our senior digital strategists and technical architects. We will conduct an end-to-end diagnostic audit of your systems.';
$ctaPrimaryLabel = 'Schedule Discovery Session';
$ctaPrimaryUrl = appUrl('contact');
$ctaSecondaryLabel = 'Explore All Services';
$ctaSecondaryUrl = getServicesOverviewUrl();
require __DIR__ . '/includes/partials/final-cta.php';
?>

<script>
  (function() {
    const form = document.getElementById('caseStudyHeroForm');
    if (!form || form.dataset.bdBound === '1') return;
    form.dataset.bdBound = '1';
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      const btn = document.getElementById('csHeroFormBtn');
      const msg = document.getElementById('csHeroFormMsg');
      const originalBtnText = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span>Sending Request...</span>';
      msg.className = 'bd-cs-enquiry-msg';
      msg.style.display = 'none';
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
        .then(function(res) { return res.json().then(function(data) { return { ok: res.ok, data: data }; }); })
        .then(function(r) {
          if (r.ok && r.data && r.data.success) {
            msg.className = 'bd-cs-enquiry-msg success';
            msg.textContent = r.data.message || 'Thank you! Your consultation request has been submitted.';
            msg.style.display = 'block';
            form.reset();
            btn.innerHTML = '<span>Request Sent ✓</span>';
          } else {
            msg.className = 'bd-cs-enquiry-msg error';
            msg.textContent = (r.data && r.data.message) ? r.data.message : 'Submission failed. Please check your inputs and try again.';
            msg.style.display = 'block';
            btn.disabled = false;
            btn.innerHTML = originalBtnText;
          }
        })
        .catch(function() {
          msg.className = 'bd-cs-enquiry-msg error';
          msg.textContent = 'Connection error. Please try again or reach out via our contact page.';
          msg.style.display = 'block';
          btn.disabled = false;
          btn.innerHTML = originalBtnText;
        });
    });
  })();
</script>
<script src="<?= getAssetUrl('assets/js/toc.js') ?>?v=<?= filemtime(__DIR__ . '/assets/js/toc.js') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
