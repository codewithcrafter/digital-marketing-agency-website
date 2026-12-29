<?php
/**
 * BusinessDoctor Executive Admin — Edit Service Discipline
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = Database::getConnection();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    setFlashMessage('error', 'Service record not found.');
    header("Location: services.php");
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token expired. Please reload and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $shortTitle = trim($_POST['short_title'] ?? '');
        $number = trim($_POST['number'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $tagline = trim($_POST['tagline'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $seoTitle = trim($_POST['seo_title'] ?? '');
        $seoDescription = trim($_POST['seo_description'] ?? '');
        $featuredImage = trim($_POST['featured_image'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $rawDeliverables = trim($_POST['deliverables'] ?? '');
        $deliverablesArray = array_values(array_filter(array_map('trim', explode("\n", $rawDeliverables))));

        $rawKpis = trim($_POST['kpis'] ?? '');
        $kpisArray = array_values(array_filter(array_map('trim', explode("\n", $rawKpis))));

        $rawFaqs = trim($_POST['faqs'] ?? '');
        $faqsArray = [];
        if ($rawFaqs !== '') {
            $lines = explode("\n", $rawFaqs);
            foreach ($lines as $line) {
                $line = trim($line);
                if (str_contains($line, '|')) {
                    [$q, $a] = explode('|', $line, 2);
                    $faqsArray[] = ['q' => trim($q), 'a' => trim($a)];
                } elseif ($line !== '') {
                    $faqsArray[] = ['q' => $line, 'a' => ''];
                }
            }
        }

        if ($name === '') $errors[] = 'Service name cannot be empty.';
        if ($summary === '') $errors[] = 'Service summary cannot be empty.';
        if ($slug === '') $errors[] = 'Service slug cannot be empty.';

        if (empty($errors)) {
            // Update primary PDO connection
            $upd = $pdo->prepare("
                UPDATE services 
                SET number = ?, name = ?, short_title = ?, slug = ?, tagline = ?, summary = ?, description = ?, 
                    deliverables = ?, kpis = ?, icon = ?, seo_title = ?, seo_description = ?, faqs = ?, 
                    featured_image = ?, sort_order = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $upd->execute([
                $number,
                $name,
                $shortTitle,
                $slug,
                $tagline,
                $summary,
                $description,
                json_encode($deliverablesArray),
                json_encode($kpisArray),
                $icon,
                $seoTitle,
                $seoDescription,
                json_encode($faqsArray),
                $featuredImage,
                $sortOrder,
                $isActive,
                $id
            ]);

            // Also synchronize SQLite if primary was MySQL, or vice-versa
            try {
                $sqlitePath = ROOT_PATH . '/database/businessdoctor.sqlite';
                if (file_exists($sqlitePath)) {
                    $sqlitePdo = new PDO('sqlite:' . $sqlitePath);
                    $sqlitePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $sqliteUpd = $sqlitePdo->prepare("
                        UPDATE services 
                        SET number = ?, name = ?, short_title = ?, slug = ?, tagline = ?, summary = ?, description = ?, 
                            deliverables = ?, kpis = ?, icon = ?, seo_title = ?, seo_description = ?, faqs = ?, 
                            featured_image = ?, sort_order = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
                        WHERE slug = ? OR id = ?
                    ");
                    $sqliteUpd->execute([
                        $number, $name, $shortTitle, $slug, $tagline, $summary, $description,
                        json_encode($deliverablesArray), json_encode($kpisArray), $icon,
                        $seoTitle, $seoDescription, json_encode($faqsArray), $featuredImage,
                        $sortOrder, $isActive, $slug, $id
                    ]);
                }
            } catch (Throwable $t) {}

            setFlashMessage('success', "Service '{$name}' updated successfully.");
            require_once __DIR__ . '/../includes/seo-sync.php';
            SeoSyncEngine::syncAll("Service updated: {$name}");
            header("Location: services.php");
            exit;
        }
    }
}

$currentDeliverables = json_decode($service['deliverables'] ?? '[]', true) ?: [];
$deliverablesText = implode("\n", $currentDeliverables);

$currentKpis = json_decode($service['kpis'] ?? '[]', true) ?: [];
$kpisText = implode("\n", $currentKpis);

$currentFaqs = json_decode($service['faqs'] ?? '[]', true) ?: [];
$faqsText = '';
foreach ($currentFaqs as $faq) {
    $faqsText .= ($faq['q'] ?? '') . ' | ' . ($faq['a'] ?? '') . "\n";
}
$faqsText = trim($faqsText);

$pageTitle = 'Edit Service: ' . ($service['name'] ?? '');
require_once __DIR__ . '/includes/header.php';

$serviceLiveUrl = getServiceUrl($service['slug']);
$featuredImgVal = trim((string)($service['featured_image'] ?? ''));
$featuredImgPreview = '';
if ($featuredImgVal !== '') {
    $featuredImgPreview = str_starts_with($featuredImgVal, 'http') ? $featuredImgVal : appUrl(ltrim($featuredImgVal, '/'));
}
?>

<style>
  /* Scoped strictly to admin/service-edit.php */
  .svc-edit-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1.25rem;
    flex-wrap: wrap;
    margin-bottom: 1.5rem;
    padding: 1.35rem 1.5rem;
    background: var(--adm-surface);
    border: 1px solid var(--adm-border);
    border-radius: var(--adm-radius-lg);
  }
  .svc-edit-header-info {
    min-width: 0;
    flex: 1;
  }
  .svc-edit-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.22rem 0.65rem;
    margin-bottom: 0.55rem;
    border-radius: 9999px;
    background: var(--adm-teal-dim);
    border: 1px solid rgba(6, 181, 249, 0.3);
    color: var(--adm-teal);
    font-family: var(--adm-font-mono);
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.06em;
  }
  .svc-edit-title {
    margin: 0 0 0.35rem;
    font-family: var(--adm-font-display);
    font-size: clamp(1.25rem, 2.2vw, 1.65rem);
    font-weight: 800;
    line-height: 1.25;
    color: #ffffff;
    overflow-wrap: break-word;
  }
  .svc-edit-subtitle {
    margin: 0;
    font-size: 0.86rem;
    color: var(--adm-text-muted);
    max-width: 68ch;
  }
  .svc-edit-header-actions {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
    flex-shrink: 0;
  }
  .svc-edit-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.85fr) minmax(280px, 1fr);
    gap: 1.5rem;
    align-items: start;
    width: 100%;
    box-sizing: border-box;
  }
  .svc-edit-col {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    min-width: 0;
  }
  .svc-edit-col .admin-card {
    margin-bottom: 0;
    width: 100%;
    min-width: 0;
  }
  .svc-edit-row-3 {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.7fr) minmax(0, 1.2fr);
    gap: 1rem;
  }
  .svc-edit-row-2 {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 1.25rem;
  }
  .svc-edit-field {
    min-width: 0;
    margin-bottom: 1.15rem;
  }
  .svc-edit-field:last-child {
    margin-bottom: 0;
  }
  .svc-edit-toggle {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.75rem 0.9rem;
    margin-bottom: 1.15rem;
    border-radius: var(--adm-radius);
    background: var(--adm-surface);
    border: 1px solid var(--adm-border);
    cursor: pointer;
    color: #ffffff;
    font-size: 0.9rem;
    font-weight: 500;
  }
  .svc-edit-toggle input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: var(--adm-teal);
    flex-shrink: 0;
  }
  .svc-edit-img-preview {
    margin-top: 0.75rem;
    border-radius: var(--adm-radius);
    border: 1px solid var(--adm-border);
    background: #040e1b;
    padding: 0.5rem;
    overflow: hidden;
  }
  .svc-edit-img-preview img {
    display: block;
    width: 100%;
    max-height: 180px;
    object-fit: contain;
    border-radius: 6px;
  }
  .svc-edit-meta-list {
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
    font-family: var(--adm-font-mono);
    font-size: 0.78rem;
    color: var(--adm-text-muted);
  }
  .svc-edit-meta-item {
    display: flex;
    flex-direction: column;
    gap: 0.12rem;
    padding: 0.5rem 0.65rem;
    border-radius: 6px;
    background: var(--adm-surface);
    border: 1px solid var(--adm-border-subtle);
    overflow-wrap: anywhere;
    word-break: break-word;
  }
  .svc-edit-meta-key {
    font-size: 0.68rem;
    letter-spacing: 0.06em;
    color: var(--adm-teal);
    text-transform: uppercase;
  }
  .svc-edit-meta-val {
    color: #f5f7fa;
  }
  .svc-edit-footer-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--adm-border-subtle);
  }
  .svc-edit-error-box {
    margin-bottom: 1.5rem;
    padding: 1rem 1.25rem;
    border-radius: var(--adm-radius);
    background: var(--adm-danger-dim);
    border: 1px solid rgba(248, 113, 113, 0.5);
    color: #fecaca;
    font-size: 0.88rem;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
  }
  @media (max-width: 1080px) {
    .svc-edit-grid {
      grid-template-columns: 1fr;
    }
    .svc-edit-row-3 {
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    }
  }
  @media (max-width: 680px) {
    .svc-edit-header {
      padding: 1.1rem 1rem;
    }
    .svc-edit-header-actions {
      width: 100%;
    }
    .svc-edit-header-actions .btn-adm {
      flex: 1;
      justify-content: center;
    }
    .svc-edit-row-3,
    .svc-edit-row-2 {
      grid-template-columns: 1fr;
    }
    .svc-edit-footer-actions {
      flex-direction: column-reverse;
      align-items: stretch;
    }
    .svc-edit-footer-actions .btn-adm {
      width: 100%;
      justify-content: center;
    }
  }
</style>

<div class="svc-edit-header">
  <div class="svc-edit-header-info">
    <div class="svc-edit-badge">DISCIPLINE // <?= e($service['number']) ?></div>
    <h2 class="svc-edit-title">Edit Service: <?= e($service['name']) ?></h2>
    <p class="svc-edit-subtitle">Persistent multi-database storage. Changes immediately update public templates, navigation menus, and Markdown mirrors.</p>
  </div>
  <div class="svc-edit-header-actions">
    <a href="services.php" class="btn-adm btn-adm-secondary">Back to Services</a>
    <a href="<?= e($serviceLiveUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-adm btn-adm-secondary">View Live Page ↗</a>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="svc-edit-error-box" role="alert">
    <?php foreach ($errors as $err): ?>
      <div>● <?= e($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="POST" action="service-edit.php?id=<?= $id ?>">
  <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

  <div class="svc-edit-grid">
    <!-- Primary Editing Column -->
    <div class="svc-edit-col">
      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Core Service Information</h3>
        </div>

        <div class="svc-edit-field">
          <label class="adm-label" for="name">Service Full Name <span class="required">*</span></label>
          <input type="text" id="name" name="name" class="adm-input" value="<?= e($service['name']) ?>" required>
        </div>

        <div class="svc-edit-row-3">
          <div class="svc-edit-field">
            <label class="adm-label" for="short_title">Short Title (Nav &amp; Badges) <span class="required">*</span></label>
            <input type="text" id="short_title" name="short_title" class="adm-input" value="<?= e($service['short_title']) ?>" required>
          </div>
          <div class="svc-edit-field">
            <label class="adm-label" for="number">Discipline No. <span class="required">*</span></label>
            <input type="text" id="number" name="number" class="adm-input" value="<?= e($service['number']) ?>" placeholder="01" required>
          </div>
          <div class="svc-edit-field">
            <label class="adm-label" for="slug">Clean URL Slug <span class="required">*</span></label>
            <input type="text" id="slug" name="slug" class="adm-input" value="<?= e($service['slug']) ?>" required>
          </div>
        </div>

        <div class="svc-edit-field">
          <label class="adm-label" for="tagline">Service Tagline / Subtitle</label>
          <input type="text" id="tagline" name="tagline" class="adm-input" value="<?= e($service['tagline']) ?>">
        </div>

        <div class="svc-edit-field">
          <label class="adm-label" for="summary">Executive Summary (Cards &amp; Mega Menu) <span class="required">*</span></label>
          <textarea id="summary" name="summary" class="adm-textarea" rows="3" required><?= e($service['summary']) ?></textarea>
        </div>

        <div class="svc-edit-field">
          <label class="adm-label" for="description">Full Service Description (Hero Section)</label>
          <textarea id="description" name="description" class="adm-textarea" rows="5"><?= e($service['description']) ?></textarea>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Deliverables &amp; Performance Benchmarks</h3>
        </div>
        <div class="svc-edit-row-2">
          <div class="svc-edit-field">
            <label class="adm-label" for="deliverables">Deliverables (One item per line)</label>
            <textarea id="deliverables" name="deliverables" class="adm-textarea" rows="6"><?= e($deliverablesText) ?></textarea>
            <div class="adm-hint">Each non-empty line becomes a deliverable item.</div>
          </div>
          <div class="svc-edit-field">
            <label class="adm-label" for="kpis">Target KPIs (One item per line)</label>
            <textarea id="kpis" name="kpis" class="adm-textarea" rows="6"><?= e($kpisText) ?></textarea>
            <div class="adm-hint">Each non-empty line becomes a performance KPI.</div>
          </div>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">SEO &amp; Search Optimization</h3>
        </div>
        <div class="svc-edit-field">
          <label class="adm-label" for="seo_title">Custom SEO Meta Title</label>
          <input type="text" id="seo_title" name="seo_title" class="adm-input" value="<?= e($service['seo_title'] ?? '') ?>" placeholder="Defaults to: Service Name — BusinessDoctor">
        </div>
        <div class="svc-edit-field">
          <label class="adm-label" for="seo_description">Custom SEO Meta Description</label>
          <textarea id="seo_description" name="seo_description" class="adm-textarea" rows="3" placeholder="Defaults to Executive Summary"><?= e($service['seo_description'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Frequently Asked Questions (FAQs)</h3>
        </div>
        <div class="svc-edit-field">
          <label class="adm-label" for="faqs">FAQ Entries</label>
          <textarea id="faqs" name="faqs" class="adm-textarea" rows="6" placeholder="What is the turnaround time? | Typically 2 to 3 weeks from kickoff."><?= e($faqsText) ?></textarea>
          <div class="adm-hint">Enter one FAQ per line using format: <code>Question | Answer</code></div>
        </div>
      </div>
    </div>

    <!-- Sidebar Settings Column -->
    <div class="svc-edit-col">
      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Publication Status</h3>
        </div>

        <label class="svc-edit-toggle">
          <input type="checkbox" name="is_active" value="1" <?= $service['is_active'] ? 'checked' : '' ?>>
          <span>Service Active &amp; Discoverable</span>
        </label>

        <div class="svc-edit-field">
          <label class="adm-label" for="sort_order">Sort Order Priority</label>
          <input type="number" id="sort_order" name="sort_order" class="adm-input" value="<?= (int)$service['sort_order'] ?>">
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.6rem; margin-top: 1.25rem;">
          <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; justify-content: center; padding: 0.75rem;">
            <span>Save Changes to Database</span>
          </button>
          <a href="services.php" class="btn-adm btn-adm-secondary" style="width: 100%; justify-content: center; padding: 0.65rem;">
            <span>Cancel</span>
          </a>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Visual Branding &amp; Icon</h3>
        </div>
        <div class="svc-edit-field">
          <label class="adm-label" for="featured_image">Featured Image URL</label>
          <input type="text" id="featured_image" name="featured_image" class="adm-input" value="<?= e($service['featured_image'] ?? '') ?>" placeholder="assets/img/services/...">
          <?php if ($featuredImgPreview !== ''): ?>
            <div class="svc-edit-img-preview" id="svcImgPreviewWrap">
              <img src="<?= e($featuredImgPreview) ?>" alt="<?= e($service['name']) ?> preview" id="svcImgPreview">
            </div>
          <?php endif; ?>
        </div>
        <div class="svc-edit-field">
          <label class="adm-label" for="icon">Lucide SVG Code</label>
          <textarea id="icon" name="icon" class="adm-textarea" rows="5" style="font-family: var(--adm-font-mono); font-size: 0.78rem;"><?= e($service['icon'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-card-header">
          <h3 class="admin-card-title">Database Metadata</h3>
        </div>
        <div class="svc-edit-meta-list">
          <div class="svc-edit-meta-item">
            <span class="svc-edit-meta-key">Record ID</span>
            <span class="svc-edit-meta-val"><?= (int)$service['id'] ?></span>
          </div>
          <div class="svc-edit-meta-item">
            <span class="svc-edit-meta-key">Discipline</span>
            <span class="svc-edit-meta-val"><?= e($service['number']) ?></span>
          </div>
          <div class="svc-edit-meta-item">
            <span class="svc-edit-meta-key">Resolved URL</span>
            <span class="svc-edit-meta-val"><?= e($serviceLiveUrl) ?></span>
          </div>
          <div class="svc-edit-meta-item">
            <span class="svc-edit-meta-key">Created</span>
            <span class="svc-edit-meta-val"><?= e($service['created_at']) ?></span>
          </div>
          <div class="svc-edit-meta-item">
            <span class="svc-edit-meta-key">Updated</span>
            <span class="svc-edit-meta-val"><?= e($service['updated_at'] ?: 'N/A') ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="svc-edit-footer-actions">
    <a href="services.php" class="btn-adm btn-adm-secondary">Cancel</a>
    <button type="submit" class="btn-adm btn-adm-primary">Save Changes to Database</button>
  </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
