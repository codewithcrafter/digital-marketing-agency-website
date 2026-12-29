<?php
/**
 * BusinessDoctor Global Final CTA Component
 * Full-width premium blue-to-purple gradient CTA section.
 *
 * Configurable variables (with sensible homepage defaults):
 * - $ctaId             (string) Section HTML id (default: 'cta')
 * - $ctaEyebrow        (string) Pill eyebrow label (plain text)
 * - $ctaHeading        (string) Main heading HTML (trusted template markup, supports <em>)
 * - $ctaDescription    (string) Supporting paragraph text
 * - $ctaPrimaryLabel   (string) Primary button text
 * - $ctaPrimaryUrl     (string) Primary button URL
 * - $ctaSecondaryLabel (string) Secondary button text (omit/empty to hide)
 * - $ctaSecondaryUrl   (string) Secondary button URL
 * - $ctaMeta           (array)  Optional short meta strings shown below description
 */

$ctaId = isset($ctaId) && $ctaId !== '' ? (string) $ctaId : 'cta';
$ctaEyebrow = isset($ctaEyebrow) ? (string) $ctaEyebrow : 'ACCELERATE YOUR ROADMAP';
$ctaHeading = isset($ctaHeading) ? (string) $ctaHeading : 'Ready to Move Your Business Beyond Limitations?';
$ctaDescription = isset($ctaDescription) ? (string) $ctaDescription : 'Whether you need a bespoke web application, high-ROI performance marketing campaigns, or comprehensive marketplace management, our senior technical teams are ready to execute.';
$ctaPrimaryLabel = isset($ctaPrimaryLabel) ? (string) $ctaPrimaryLabel : 'Book a Free Consultation';
$ctaPrimaryUrl = isset($ctaPrimaryUrl) && $ctaPrimaryUrl !== '' ? (string) $ctaPrimaryUrl : appUrl('contact');
$ctaSecondaryLabel = isset($ctaSecondaryLabel) ? (string) $ctaSecondaryLabel : '';
$ctaSecondaryUrl = isset($ctaSecondaryUrl) ? (string) $ctaSecondaryUrl : '';
$ctaMeta = (isset($ctaMeta) && is_array($ctaMeta)) ? $ctaMeta : [];
?>
<section class="bd-final-cta" id="<?= e($ctaId) ?>" aria-label="<?= e(strip_tags($ctaHeading)) ?>">
  <!-- Decorative Background Layers -->
  <div class="bd-final-cta__decor" aria-hidden="true">
    <span class="bd-final-cta__orb bd-final-cta__orb--left"></span>
    <span class="bd-final-cta__orb bd-final-cta__orb--center"></span>
    <span class="bd-final-cta__orb bd-final-cta__orb--right"></span>
    <span class="bd-final-cta__ring bd-final-cta__ring--1"></span>
    <span class="bd-final-cta__ring bd-final-cta__ring--2"></span>
    <span class="bd-final-cta__particle bd-final-cta__particle--1"></span>
    <span class="bd-final-cta__particle bd-final-cta__particle--2"></span>
    <span class="bd-final-cta__particle bd-final-cta__particle--3"></span>
    <span class="bd-final-cta__particle bd-final-cta__particle--4"></span>
    <span class="bd-final-cta__particle bd-final-cta__particle--5"></span>
    <svg class="bd-final-cta__curves" viewBox="0 0 1440 420" preserveAspectRatio="none" fill="none">
      <path d="M-80 340 C 260 120, 620 420, 980 180 C 1180 48, 1340 120, 1520 60" stroke="rgba(255,255,255,0.12)" stroke-width="1.5"/>
      <path d="M-60 220 C 310 380, 740 40, 1140 260 C 1300 348, 1410 310, 1520 260" stroke="rgba(255,255,255,0.08)" stroke-width="1.25"/>
      <path d="M120 430 C 420 210, 880 320, 1320 -10" stroke="rgba(167,243,255,0.1)" stroke-width="1"/>
    </svg>
  </div>

  <div class="bd-final-cta__inner">
    <?php if ($ctaEyebrow !== ''): ?>
      <div class="bd-final-cta__eyebrow">
        <span class="bd-final-cta__eyebrow-dot" aria-hidden="true"></span>
        <span><?= e($ctaEyebrow) ?></span>
      </div>
    <?php endif; ?>

    <h2 class="bd-final-cta__heading"><?= $ctaHeading ?></h2>

    <?php if ($ctaDescription !== ''): ?>
      <p class="bd-final-cta__desc"><?= e($ctaDescription) ?></p>
    <?php endif; ?>

    <?php if (!empty($ctaMeta)): ?>
      <div class="bd-final-cta__meta">
        <?php foreach ($ctaMeta as $metaItem): ?>
          <span><?= e((string) $metaItem) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="bd-final-cta__actions">
      <a class="bd-final-cta__btn bd-final-cta__btn--primary" href="<?= e($ctaPrimaryUrl) ?>">
        <span><?= e($ctaPrimaryLabel) ?></span>
        <span class="bd-final-cta__btn-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="5" y1="12" x2="19" y2="12"/>
            <polyline points="12 5 19 12 12 19"/>
          </svg>
        </span>
      </a>

      <?php if ($ctaSecondaryLabel !== '' && $ctaSecondaryUrl !== ''): ?>
        <a class="bd-final-cta__btn bd-final-cta__btn--secondary" href="<?= e($ctaSecondaryUrl) ?>">
          <span><?= e($ctaSecondaryLabel) ?></span>
          <svg class="bd-final-cta__btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="5" y1="12" x2="19" y2="12"/>
            <polyline points="12 5 19 12 12 19"/>
          </svg>
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
// Clear variables so consecutive includes never leak state
unset($ctaId, $ctaEyebrow, $ctaHeading, $ctaDescription, $ctaPrimaryLabel, $ctaPrimaryUrl, $ctaSecondaryLabel, $ctaSecondaryUrl, $ctaMeta);
?>
