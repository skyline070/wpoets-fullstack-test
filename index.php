<?php
/**
 * WPoets Full Stack Test — DelphianLogic in Action
 * Single-file PHP application with MySQL CRUD + responsive UI
 */

// ── Database Configuration ──────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'wpoets_test');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ── Database Connection (PDO) ────────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

// ── Bootstrap: create tables & seed if empty ───────────────────────────────
function bootstrap(): void {
    $pdo = getDB();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name        VARCHAR(100) NOT NULL,
            icon_file   VARCHAR(100) NOT NULL,
            sort_order  TINYINT UNSIGNED DEFAULT 0,
            created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS slides (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id  INT UNSIGNED NOT NULL,
            eyebrow      VARCHAR(150) DEFAULT '',
            title        TEXT NOT NULL,
            image_file   VARCHAR(150) NOT NULL,
            sort_order   TINYINT UNSIGNED DEFAULT 0,
            created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed only if empty
    $count = (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("
            INSERT INTO categories (name, icon_file, sort_order) VALUES
            ('Learning',      'DL-learning.svg',      1),
            ('Technology',    'DL-technology.svg',    2),
            ('Communication', 'DL-communication.svg', 3);
        ");

        $pdo->exec("
            INSERT INTO slides (category_id, eyebrow, title, image_file, sort_order) VALUES
            (1, 'Digital Learning Infrastructure', 'Usability enhancement and Training for Transaction Portal for Customers', 'DL-Learning-1.jpg', 1),
            (1, 'Digital Learning Infrastructure', 'Gamified Onboarding Platform for New Enterprise Users', 'DL-Learning-1.jpg', 2),
            (1, 'Digital Learning Infrastructure', 'LMS Integration with Custom Analytics Dashboard', 'DL-Learning-1.jpg', 3),
            (2, 'Technology Solutions', 'Cloud Migration Strategy for Legacy Financial Systems', 'DL-Technology.jpg', 1),
            (2, 'Technology Solutions', 'API Gateway Redesign to Reduce Latency by 40%', 'DL-Technology.jpg', 2),
            (2, 'Technology Solutions', 'DevOps Pipeline Automation for Continuous Delivery', 'DL-Technology.jpg', 3),
            (3, 'Communication Strategy', 'Omnichannel Messaging Platform for Customer Retention', 'DL-Communication.jpg', 1),
            (3, 'Communication Strategy', 'Internal Knowledge-Base Redesign to Cut Support Tickets', 'DL-Communication.jpg', 2),
            (3, 'Communication Strategy', 'Real-Time Notification System for Field Service Teams', 'DL-Communication.jpg', 3);
        ");
    }
}

// ── CRUD helpers ────────────────────────────────────────────────────────────
function allCategories(): array {
    return getDB()->query("SELECT * FROM categories ORDER BY sort_order, id")->fetchAll();
}

function slidesForCategory(int $categoryId): array {
    $stmt = getDB()->prepare("SELECT * FROM slides WHERE category_id = ? ORDER BY sort_order, id");
    $stmt->execute([$categoryId]);
    return $stmt->fetchAll();
}

function allSlides(): array {
    return getDB()
        ->query("SELECT s.*, c.name AS category_name FROM slides s JOIN categories c ON c.id = s.category_id ORDER BY s.category_id, s.sort_order")
        ->fetchAll();
}

function getCategory(int $id): ?array {
    $stmt = getDB()->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getSlide(int $id): ?array {
    $stmt = getDB()->prepare("SELECT * FROM slides WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function createCategory(string $name, string $icon, int $order): void {
    $stmt = getDB()->prepare("INSERT INTO categories (name, icon_file, sort_order) VALUES (?, ?, ?)");
    $stmt->execute([trim($name), trim($icon), $order]);
}

function updateCategory(int $id, string $name, string $icon, int $order): void {
    $stmt = getDB()->prepare("UPDATE categories SET name=?, icon_file=?, sort_order=? WHERE id=?");
    $stmt->execute([trim($name), trim($icon), $order, $id]);
}

function deleteCategory(int $id): void {
    $stmt = getDB()->prepare("DELETE FROM categories WHERE id=?");
    $stmt->execute([$id]);
}

function createSlide(int $catId, string $eyebrow, string $title, string $image, int $order): void {
    $stmt = getDB()->prepare("INSERT INTO slides (category_id, eyebrow, title, image_file, sort_order) VALUES (?,?,?,?,?)");
    $stmt->execute([$catId, trim($eyebrow), trim($title), trim($image), $order]);
}

function updateSlide(int $id, int $catId, string $eyebrow, string $title, string $image, int $order): void {
    $stmt = getDB()->prepare("UPDATE slides SET category_id=?, eyebrow=?, title=?, image_file=?, sort_order=? WHERE id=?");
    $stmt->execute([$catId, trim($eyebrow), trim($title), trim($image), $order, $id]);
}

function deleteSlide(int $id): void {
    $stmt = getDB()->prepare("DELETE FROM slides WHERE id=?");
    $stmt->execute([$id]);
}

// ── Route / handle POST actions ──────────────────────────────────────────────
$dbError = null;
try {
    bootstrap();
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}

$action  = $_GET['action']  ?? 'home';
$message = '';

if (!$dbError && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = $_POST;
    try {
        switch ($p['_action'] ?? '') {
            case 'create_category':
                createCategory($p['name'], $p['icon_file'], (int)$p['sort_order']);
                $message = 'Category created.';
                $action = 'admin';
                break;
            case 'update_category':
                updateCategory((int)$p['id'], $p['name'], $p['icon_file'], (int)$p['sort_order']);
                $message = 'Category updated.';
                $action = 'admin';
                break;
            case 'delete_category':
                deleteCategory((int)$p['id']);
                $message = 'Category deleted.';
                $action = 'admin';
                break;
            case 'create_slide':
                createSlide((int)$p['category_id'], $p['eyebrow'], $p['title'], $p['image_file'], (int)$p['sort_order']);
                $message = 'Slide created.';
                $action = 'admin';
                break;
            case 'update_slide':
                updateSlide((int)$p['id'], (int)$p['category_id'], $p['eyebrow'], $p['title'], $p['image_file'], (int)$p['sort_order']);
                $message = 'Slide updated.';
                $action = 'admin';
                break;
            case 'delete_slide':
                deleteSlide((int)$p['id']);
                $message = 'Slide deleted.';
                $action = 'admin';
                break;
        }
    } catch (PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}

// ── Fetch data for views ─────────────────────────────────────────────────────
$categories   = $dbError ? [] : allCategories();
$editCategory = (!$dbError && $action === 'edit_category' && isset($_GET['id'])) ? getCategory((int)$_GET['id']) : null;
$editSlide    = (!$dbError && $action === 'edit_slide'    && isset($_GET['id'])) ? getSlide((int)$_GET['id'])    : null;

// Build structured data for front-end section
$frontendData = [];
if (!$dbError) {
    foreach ($categories as $cat) {
        $frontendData[] = [
            'category' => $cat,
            'slides'   => slidesForCategory((int)$cat['id']),
        ];
    }
}

// Inline SVGs
$svgLearning      = file_get_contents(__DIR__ . '/images/DL-learning.svg');
$svgTechnology    = file_get_contents(__DIR__ . '/images/DL-technology.svg');
$svgCommunication = file_get_contents(__DIR__ . '/images/DL-communication.svg');
$svgArrow         = file_get_contents(__DIR__ . '/images/arrow-right.svg');
$svgMinus         = file_get_contents(__DIR__ . '/images/minus-01.svg');
$svgPlus          = file_get_contents(__DIR__ . '/images/plus-01.svg');

$iconMap = [
    'DL-learning.svg'      => $svgLearning,
    'DL-technology.svg'    => $svgTechnology,
    'DL-communication.svg' => $svgCommunication,
];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DelphianLogic in Action — WPoets Test</title>

<!-- Bootstrap 4 -->
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<!-- Google Fonts: Raleway (display) + Open Sans (body) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

<style>
/* ═══════════════════════════════════════════════════════
   TOKENS
═══════════════════════════════════════════════════════ */
:root {
  --navy:      #11324D;
  --teal:      #3BB0C9;
  --white:     #FFFFFF;
  --light-bg:  #F2F2F2;
  --red:       #BA351E;
  --grey-text: #696969;
  --tab-bg:    #EFEFEF;
  --tab-active:#FFFFFF;
  --slide-bg:  #3BB0C9;
  --slide-h:   400px;
  --font-d:    'Raleway', sans-serif;
  --font-b:    'Open Sans', sans-serif;
}

/* ═══════════════════════════════════════════════════════
   BASE
═══════════════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; }
body {
  font-family: var(--font-b);
  background: #fff;
  color: var(--navy);
  margin: 0;
}
a { color: var(--navy); }
a:hover { color: var(--teal); text-decoration: none; }

/* ═══════════════════════════════════════════════════════
   NAV
═══════════════════════════════════════════════════════ */
.site-nav {
  background: var(--navy);
  padding: 10px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.site-nav a {
  color: rgba(255,255,255,.8);
  font-family: var(--font-d);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: .5px;
  margin-left: 20px;
  text-transform: uppercase;
}
.site-nav a:hover { color: var(--teal); }
.site-nav .brand {
  color: #fff;
  font-size: 15px;
  font-weight: 700;
  letter-spacing: 1px;
  margin-left: 0;
}

/* ═══════════════════════════════════════════════════════
   HERO HEADER
═══════════════════════════════════════════════════════ */
.hero-header {
  background: var(--navy);
  text-align: center;
  padding: 52px 20px 44px;
  color: #fff;
}
.hero-header h1 {
  font-family: var(--font-d);
  font-size: clamp(26px, 4vw, 42px);
  font-weight: 300;
  letter-spacing: 1px;
  margin-bottom: 14px;
}
.hero-header p {
  font-size: 15px;
  color: rgba(255,255,255,.7);
  max-width: 560px;
  margin: 0 auto;
  line-height: 1.65;
}

/* ═══════════════════════════════════════════════════════
   SECTION WRAPPER
═══════════════════════════════════════════════════════ */
.dl-section {
  background: var(--navy);
  padding-bottom: 60px;
}
.dl-panel {
  display: flex;
  max-width: 1200px;
  margin: 0 auto;
  height: var(--slide-h);
  overflow: hidden;
}

/* ── Column 1: Tabs ── */
.dl-tabs-col {
  width: 28%;
  min-width: 220px;
  background: var(--tab-bg);
  flex-shrink: 0;
  overflow-y: auto;
}
.dl-tab {
  display: flex;
  align-items: center;
  padding: 28px 20px;
  cursor: pointer;
  border-left: 4px solid transparent;
  transition: background .2s, border-color .2s;
  background: var(--tab-bg);
  position: relative;
}
.dl-tab:hover {
  background: #e6e6e6;
}
.dl-tab.active {
  background: var(--tab-active);
  border-left-color: var(--teal);
}
/* Arrow indicator */
.dl-tab.active::after {
  content: '';
  position: absolute;
  right: -14px;
  top: 50%;
  transform: translateY(-50%);
  width: 0; height: 0;
  border-top: 14px solid transparent;
  border-bottom: 14px solid transparent;
  border-left: 14px solid var(--tab-active);
  z-index: 2;
}
.dl-tab-icon {
  width: 54px;
  height: 54px;
  flex-shrink: 0;
  margin-right: 16px;
}
.dl-tab-icon svg {
  width: 100%;
  height: 100%;
}
.dl-tab-label {
  font-family: var(--font-d);
  font-size: 17px;
  font-weight: 600;
  color: var(--navy);
}

/* ── Column 2: Slider ── */
.dl-slider-col {
  flex: 1;
  background: var(--slide-bg);
  position: relative;
  overflow: hidden;
}
.dl-slider {
  display: none;
  height: 100%;
}
.dl-slider.active {
  display: block;
}
.dl-slide {
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 40px 48px;
  opacity: 0;
  transition: opacity .4s ease;
  pointer-events: none;
}
.dl-slide.active {
  opacity: 1;
  pointer-events: auto;
}
.dl-eyebrow {
  display: inline-block;
  background: rgba(255,255,255,.15);
  color: #fff;
  font-family: var(--font-d);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  padding: 5px 12px;
  margin-bottom: 20px;
  align-self: flex-start;
}
.dl-slide-title {
  font-family: var(--font-d);
  font-size: clamp(18px, 2.2vw, 26px);
  font-weight: 700;
  color: #fff;
  line-height: 1.35;
  margin-bottom: 28px;
  max-width: 380px;
}
.dl-learn-more {
  display: inline-flex;
  align-items: center;
  font-family: var(--font-d);
  font-size: 14px;
  font-weight: 700;
  color: #fff;
  gap: 8px;
  cursor: pointer;
  border: none;
  background: none;
  padding: 0;
}
.dl-learn-more svg { fill: #fff; width: 18px; height: 18px; }
.dl-learn-more:hover { opacity: .8; color: #fff; }

/* Dots */
.dl-dots {
  position: absolute;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 8px;
}
.dl-dot {
  width: 11px; height: 11px;
  border-radius: 50%;
  background: rgba(255,255,255,.45);
  cursor: pointer;
  border: none;
  padding: 0;
  transition: background .2s;
}
.dl-dot.active { background: #fff; }

/* Prev / Next arrows (hidden but keyboard accessible) */
.dl-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(0,0,0,.2);
  color: #fff;
  border: none;
  width: 32px; height: 32px;
  border-radius: 50%;
  font-size: 18px;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  z-index: 5;
  transition: background .2s;
}
.dl-arrow:hover { background: rgba(0,0,0,.4); }
.dl-arrow.prev { left: 10px; }
.dl-arrow.next { right: 10px; }

/* ── Column 3: Image ── */
.dl-image-col {
  width: 32%;
  flex-shrink: 0;
  overflow: hidden;
  position: relative;
}
.dl-image-col img {
  position: absolute;
  top: 0; left: 0;
  width: 100%; height: 100%;
  object-fit: cover;
  object-position: center;
  opacity: 0;
  transition: opacity .4s ease;
}
.dl-image-col img.active { opacity: 1; }

/* ═══════════════════════════════════════════════════════
   MOBILE: Accordion
═══════════════════════════════════════════════════════ */
.dl-accordion { display: none; }

@media (max-width: 767px) {
  .dl-panel      { display: none; }
  .dl-accordion  { display: block; }
  .hero-header   { padding: 36px 20px 30px; }

  .acc-item {
    background: var(--tab-bg);
    margin-bottom: 0;
    border-bottom: 1px solid #ddd;
  }
  .acc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px;
    cursor: pointer;
    background: #fff;
  }
  .acc-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
  }
  .acc-icon {
    width: 46px; height: 46px; flex-shrink: 0;
  }
  .acc-icon svg { width: 100%; height: 100%; }
  .acc-label {
    font-family: var(--font-d);
    font-size: 16px;
    font-weight: 600;
    color: var(--navy);
  }
  .acc-toggle { width: 24px; height: 24px; flex-shrink: 0; }
  .acc-toggle svg { width: 100%; height: 100%; }

  .acc-body {
    display: none;
    background: var(--slide-bg);
    position: relative;
  }
  .acc-body.open { display: block; }

  /* Arrow pointer from header into body */
  .acc-header.open::after {
    content: '';
    display: block;
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    width: 0; height: 0;
    border-left: 14px solid transparent;
    border-right: 14px solid transparent;
    border-top: 12px solid var(--teal);
    margin-top: 0;
  }

  /* Mobile slider uses background images */
  .acc-slide {
    min-height: 340px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 40px 28px 56px;
    background-size: cover;
    background-position: center;
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    opacity: 0;
    transition: opacity .4s;
    pointer-events: none;
  }
  .acc-slide.active {
    opacity: 1;
    pointer-events: auto;
  }
  .acc-slides-wrap {
    position: relative;
    min-height: 340px;
  }
  .acc-dots {
    position: absolute;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 3;
  }
  .acc-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    background: rgba(255,255,255,.45);
    border: none; padding: 0; cursor: pointer;
    transition: background .2s;
  }
  .acc-dot.active { background: #fff; }
}

/* ═══════════════════════════════════════════════════════
   ADMIN PANEL
═══════════════════════════════════════════════════════ */
.admin-wrap {
  max-width: 960px;
  margin: 0 auto;
  padding: 32px 20px 60px;
}
.admin-wrap h2 {
  font-family: var(--font-d);
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 6px;
}
.admin-wrap .lead {
  color: var(--grey-text);
  margin-bottom: 28px;
}
.admin-section { margin-bottom: 44px; }
.admin-section h3 {
  font-family: var(--font-d);
  font-size: 18px;
  font-weight: 700;
  color: var(--navy);
  border-bottom: 2px solid var(--teal);
  padding-bottom: 6px;
  margin-bottom: 16px;
}
.table th {
  background: var(--navy);
  color: #fff;
  font-family: var(--font-d);
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: .5px;
}
.btn-navy {
  background: var(--navy);
  color: #fff;
  border: none;
  font-family: var(--font-d);
  font-weight: 600;
  font-size: 13px;
  padding: 8px 18px;
  border-radius: 3px;
  transition: background .2s;
}
.btn-navy:hover { background: #1a4a6e; color: #fff; }
.btn-teal {
  background: var(--teal);
  color: #fff;
  border: none;
  font-family: var(--font-d);
  font-weight: 600;
  font-size: 13px;
  padding: 6px 14px;
  border-radius: 3px;
}
.btn-teal:hover { background: #2a9ab0; color: #fff; }
.btn-red {
  background: var(--red);
  color: #fff;
  border: none;
  font-family: var(--font-d);
  font-weight: 600;
  font-size: 13px;
  padding: 6px 14px;
  border-radius: 3px;
}
.btn-red:hover { background: #9a2b16; color: #fff; }
.form-card {
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  padding: 24px 28px;
  margin-bottom: 28px;
}
.form-card h4 {
  font-family: var(--font-d);
  font-size: 16px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 16px;
}
.form-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--navy);
  margin-bottom: 4px;
  display: block;
}
.alert-success {
  background: #d4edda; border: 1px solid #c3e6cb;
  color: #155724; padding: 10px 16px; border-radius: 4px;
  margin-bottom: 20px; font-size: 14px;
}
.alert-danger {
  background: #f8d7da; border: 1px solid #f5c6cb;
  color: #721c24; padding: 10px 16px; border-radius: 4px;
  margin-bottom: 20px; font-size: 14px;
}
</style>
</head>
<body>

<!-- ── Navigation ── -->
<nav class="site-nav">
  <a href="index.php" class="brand">WPoets / DL</a>
  <div>
    <a href="index.php">Frontend</a>
    <a href="index.php?action=admin">Admin CRUD</a>
  </div>
</nav>

<?php if ($action === 'admin' || $action === 'edit_category' || $action === 'edit_slide'): ?>
<!-- ══════════════════════════════════════════════════════
     ADMIN VIEW
═══════════════════════════════════════════════════════ -->
<div class="admin-wrap">
  <h2>Admin — CRUD Panel</h2>
  <p class="lead">Create, read, update and delete categories and slides. Changes are reflected on the frontend immediately.</p>

  <?php if ($message): ?>
    <div class="<?= str_starts_with($message, 'Error') ? 'alert-danger' : 'alert-success' ?>"><?= h($message) ?></div>
  <?php endif; ?>
  <?php if ($dbError): ?>
    <div class="alert-danger"><strong>Database error:</strong> <?= h($dbError) ?></div>
  <?php endif; ?>

  <!-- ── CATEGORIES ── -->
  <div class="admin-section">
    <h3>Categories</h3>

    <?php if ($editCategory): ?>
    <div class="form-card">
      <h4>Edit Category #<?= $editCategory['id'] ?></h4>
      <form method="POST" action="index.php?action=admin">
        <input type="hidden" name="_action" value="update_category">
        <input type="hidden" name="id" value="<?= $editCategory['id'] ?>">
        <div class="form-row">
          <div class="form-group col-md-5">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control form-control-sm" value="<?= h($editCategory['name']) ?>" required>
          </div>
          <div class="form-group col-md-5">
            <label class="form-label">Icon file</label>
            <select name="icon_file" class="form-control form-control-sm">
              <?php foreach (['DL-learning.svg','DL-technology.svg','DL-communication.svg'] as $ico): ?>
                <option value="<?= $ico ?>" <?= $editCategory['icon_file'] === $ico ? 'selected' : '' ?>><?= $ico ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-2">
            <label class="form-label">Order</label>
            <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int)$editCategory['sort_order'] ?>" min="0">
          </div>
        </div>
        <button type="submit" class="btn-navy">Save Changes</button>
        <a href="index.php?action=admin" class="btn btn-sm btn-secondary ml-2">Cancel</a>
      </form>
    </div>
    <?php endif; ?>

    <!-- New category form -->
    <div class="form-card">
      <h4>Add New Category</h4>
      <form method="POST" action="index.php?action=admin">
        <input type="hidden" name="_action" value="create_category">
        <div class="form-row">
          <div class="form-group col-md-5">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Innovation" required>
          </div>
          <div class="form-group col-md-5">
            <label class="form-label">Icon file</label>
            <select name="icon_file" class="form-control form-control-sm">
              <option value="DL-learning.svg">DL-learning.svg</option>
              <option value="DL-technology.svg">DL-technology.svg</option>
              <option value="DL-communication.svg">DL-communication.svg</option>
            </select>
          </div>
          <div class="form-group col-md-2">
            <label class="form-label">Order</label>
            <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= count($categories)+1 ?>" min="0">
          </div>
        </div>
        <button type="submit" class="btn-navy">Add Category</button>
      </form>
    </div>

    <!-- Category list table -->
    <table class="table table-sm table-bordered table-hover">
      <thead>
        <tr><th>#</th><th>Name</th><th>Icon</th><th>Order</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
        <tr>
          <td><?= $cat['id'] ?></td>
          <td><?= h($cat['name']) ?></td>
          <td><?= h($cat['icon_file']) ?></td>
          <td><?= $cat['sort_order'] ?></td>
          <td>
            <a href="index.php?action=edit_category&id=<?= $cat['id'] ?>" class="btn-teal" style="text-decoration:none">Edit</a>
            <form method="POST" action="index.php?action=admin" style="display:inline" onsubmit="return confirm('Delete category and all its slides?')">
              <input type="hidden" name="_action" value="delete_category">
              <input type="hidden" name="id" value="<?= $cat['id'] ?>">
              <button type="submit" class="btn-red">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($categories)): ?>
          <tr><td colspan="5" class="text-center text-muted">No categories yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- ── SLIDES ── -->
  <div class="admin-section">
    <h3>Slides</h3>

    <?php if ($editSlide): ?>
    <div class="form-card">
      <h4>Edit Slide #<?= $editSlide['id'] ?></h4>
      <form method="POST" action="index.php?action=admin">
        <input type="hidden" name="_action" value="update_slide">
        <input type="hidden" name="id" value="<?= $editSlide['id'] ?>">
        <div class="form-row">
          <div class="form-group col-md-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control form-control-sm">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (int)$editSlide['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-4">
            <label class="form-label">Eyebrow text</label>
            <input type="text" name="eyebrow" class="form-control form-control-sm" value="<?= h($editSlide['eyebrow']) ?>">
          </div>
          <div class="form-group col-md-3">
            <label class="form-label">Image file</label>
            <select name="image_file" class="form-control form-control-sm">
              <?php foreach (['DL-Learning-1.jpg','DL-Technology.jpg','DL-Communication.jpg'] as $img): ?>
                <option value="<?= $img ?>" <?= $editSlide['image_file'] === $img ? 'selected' : '' ?>><?= $img ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-2">
            <label class="form-label">Order</label>
            <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int)$editSlide['sort_order'] ?>" min="0">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Title</label>
          <input type="text" name="title" class="form-control form-control-sm" value="<?= h($editSlide['title']) ?>" required>
        </div>
        <button type="submit" class="btn-navy">Save Changes</button>
        <a href="index.php?action=admin" class="btn btn-sm btn-secondary ml-2">Cancel</a>
      </form>
    </div>
    <?php endif; ?>

    <!-- New slide form -->
    <div class="form-card">
      <h4>Add New Slide</h4>
      <form method="POST" action="index.php?action=admin">
        <input type="hidden" name="_action" value="create_slide">
        <div class="form-row">
          <div class="form-group col-md-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control form-control-sm">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= h($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-4">
            <label class="form-label">Eyebrow</label>
            <input type="text" name="eyebrow" class="form-control form-control-sm" placeholder="e.g. Digital Learning Infrastructure">
          </div>
          <div class="form-group col-md-3">
            <label class="form-label">Image file</label>
            <select name="image_file" class="form-control form-control-sm">
              <option value="DL-Learning-1.jpg">DL-Learning-1.jpg</option>
              <option value="DL-Technology.jpg">DL-Technology.jpg</option>
              <option value="DL-Communication.jpg">DL-Communication.jpg</option>
            </select>
          </div>
          <div class="form-group col-md-2">
            <label class="form-label">Order</label>
            <input type="number" name="sort_order" class="form-control form-control-sm" value="1" min="0">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Title</label>
          <input type="text" name="title" class="form-control form-control-sm" placeholder="Slide headline…" required>
        </div>
        <button type="submit" class="btn-navy">Add Slide</button>
      </form>
    </div>

    <!-- Slides table -->
    <table class="table table-sm table-bordered table-hover">
      <thead>
        <tr><th>#</th><th>Category</th><th>Eyebrow</th><th>Title</th><th>Image</th><th>Order</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach (allSlides() as $sl): ?>
        <tr>
          <td><?= $sl['id'] ?></td>
          <td><?= h($sl['category_name']) ?></td>
          <td><?= h($sl['eyebrow']) ?></td>
          <td><?= h(mb_strimwidth($sl['title'], 0, 50, '…')) ?></td>
          <td><?= h($sl['image_file']) ?></td>
          <td><?= $sl['sort_order'] ?></td>
          <td>
            <a href="index.php?action=edit_slide&id=<?= $sl['id'] ?>" class="btn-teal" style="text-decoration:none">Edit</a>
            <form method="POST" action="index.php?action=admin" style="display:inline" onsubmit="return confirm('Delete this slide?')">
              <input type="hidden" name="_action" value="delete_slide">
              <input type="hidden" name="id" value="<?= $sl['id'] ?>">
              <button type="submit" class="btn-red">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty(allSlides())): ?>
          <tr><td colspan="7" class="text-center text-muted">No slides yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <a href="index.php" class="btn-navy" style="text-decoration:none">← View Frontend</a>
</div>

<?php else: ?>
<!-- ══════════════════════════════════════════════════════
     FRONTEND VIEW
═══════════════════════════════════════════════════════ -->

<header class="hero-header">
  <h1>DelphianLogic in Action</h1>
  <p>Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor aenean massa.</p>
</header>

<section class="dl-section">

  <!-- ════════════ DESKTOP: 3-column panel ════════════ -->
  <div class="dl-panel">

    <!-- Column 1: Tabs -->
    <div class="dl-tabs-col">
      <?php foreach ($frontendData as $i => $group): ?>
      <div class="dl-tab <?= $i === 0 ? 'active' : '' ?>" data-cat="<?= $i ?>">
        <div class="dl-tab-icon">
          <?= $iconMap[$group['category']['icon_file']] ?? '' ?>
        </div>
        <span class="dl-tab-label"><?= h($group['category']['name']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Column 2: Sliders -->
    <div class="dl-slider-col">
      <?php foreach ($frontendData as $i => $group): ?>
      <div class="dl-slider <?= $i === 0 ? 'active' : '' ?>" data-cat="<?= $i ?>">

        <?php foreach ($group['slides'] as $j => $slide): ?>
        <div class="dl-slide <?= $j === 0 ? 'active' : '' ?>" data-slide="<?= $j ?>">
          <?php if ($slide['eyebrow']): ?>
            <span class="dl-eyebrow"><?= h($slide['eyebrow']) ?></span>
          <?php endif; ?>
          <h3 class="dl-slide-title"><?= h($slide['title']) ?></h3>
          <button class="dl-learn-more" type="button">
            Learn More <?= $svgArrow ?>
          </button>
        </div>
        <?php endforeach; ?>

        <!-- Dots -->
        <div class="dl-dots">
          <?php foreach ($group['slides'] as $j => $slide): ?>
            <button class="dl-dot <?= $j === 0 ? 'active' : '' ?>" data-cat="<?= $i ?>" data-slide="<?= $j ?>" aria-label="Slide <?= $j+1 ?>"></button>
          <?php endforeach; ?>
        </div>

        <!-- Arrows -->
        <button class="dl-arrow prev" data-cat="<?= $i ?>" aria-label="Previous">&#8249;</button>
        <button class="dl-arrow next" data-cat="<?= $i ?>" aria-label="Next">&#8250;</button>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Column 3: 1:1 Image -->
    <div class="dl-image-col">
      <?php
      // Collect all images in order (cat, slide)
      foreach ($frontendData as $i => $group):
        foreach ($group['slides'] as $j => $slide):
      ?>
      <img
        src="images/<?= h($slide['image_file']) ?>"
        alt="<?= h($slide['title']) ?>"
        class="<?= ($i === 0 && $j === 0) ? 'active' : '' ?>"
        data-cat="<?= $i ?>"
        data-slide="<?= $j ?>"
      >
      <?php endforeach; endforeach; ?>
    </div>

  </div><!-- /.dl-panel -->


  <!-- ════════════ MOBILE: Accordion ════════════ -->
  <div class="dl-accordion">
    <?php foreach ($frontendData as $i => $group): ?>
    <div class="acc-item" data-acc="<?= $i ?>">

      <div class="acc-header <?= $i === 0 ? 'open' : '' ?>" data-acc="<?= $i ?>">
        <div class="acc-header-left">
          <div class="acc-icon"><?= $iconMap[$group['category']['icon_file']] ?? '' ?></div>
          <span class="acc-label"><?= h($group['category']['name']) ?></span>
        </div>
        <span class="acc-toggle">
          <span class="icon-plus"><?= $svgPlus ?></span>
          <span class="icon-minus" style="display:none"><?= $svgMinus ?></span>
        </span>
      </div>

      <div class="acc-body <?= $i === 0 ? 'open' : '' ?>">
        <div class="acc-slides-wrap">
          <?php foreach ($group['slides'] as $j => $slide): ?>
          <div
            class="acc-slide <?= $j === 0 ? 'active' : '' ?>"
            data-acc="<?= $i ?>"
            data-slide="<?= $j ?>"
            style="background-image: linear-gradient(rgba(59,176,201,.7), rgba(17,50,77,.6)), url('images/<?= h($slide['image_file']) ?>')"
          >
            <?php if ($slide['eyebrow']): ?>
              <span class="dl-eyebrow"><?= h($slide['eyebrow']) ?></span>
            <?php endif; ?>
            <h3 class="dl-slide-title"><?= h($slide['title']) ?></h3>
            <button class="dl-learn-more" type="button">Learn More <?= $svgArrow ?></button>
          </div>
          <?php endforeach; ?>

          <div class="acc-dots">
            <?php foreach ($group['slides'] as $j => $slide): ?>
              <button class="acc-dot <?= $j === 0 ? 'active' : '' ?>" data-acc="<?= $i ?>" data-slide="<?= $j ?>"></button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div><!-- /.dl-accordion -->

</section>

<?php endif; ?>

<!-- jQuery + Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

<script>
// ══════════════════════════════════════════════════════
//  Frontend interactions
// ══════════════════════════════════════════════════════
(function($) {

  // ── Helpers ───────────────────────────────────────────
  function goToSlide(catIdx, slideIdx) {
    var $slider = $('.dl-slider[data-cat="' + catIdx + '"]');
    var total   = $slider.find('.dl-slide').length;
    if (total === 0) return;
    slideIdx = ((slideIdx % total) + total) % total; // wrap

    // Slides in col2
    $slider.find('.dl-slide').removeClass('active');
    $slider.find('.dl-slide[data-slide="' + slideIdx + '"]').addClass('active');

    // Dots
    $slider.find('.dl-dot').removeClass('active');
    $slider.find('.dl-dot[data-slide="' + slideIdx + '"]').addClass('active');

    // Col3 image
    $('.dl-image-col img').removeClass('active');
    $('.dl-image-col img[data-cat="' + catIdx + '"][data-slide="' + slideIdx + '"]').addClass('active');
  }

  function activateTab(catIdx) {
    // Tabs
    $('.dl-tab').removeClass('active');
    $('.dl-tab[data-cat="' + catIdx + '"]').addClass('active');

    // Sliders
    $('.dl-slider').removeClass('active');
    $('.dl-slider[data-cat="' + catIdx + '"]').addClass('active');

    // Go to first slide in new tab
    goToSlide(catIdx, 0);
  }

  // ── Tab clicks ────────────────────────────────────────
  $(document).on('click', '.dl-tab', function() {
    activateTab($(this).data('cat'));
  });

  // ── Dot clicks ────────────────────────────────────────
  $(document).on('click', '.dl-dot', function() {
    goToSlide($(this).data('cat'), $(this).data('slide'));
  });

  // ── Arrow clicks ─────────────────────────────────────
  $(document).on('click', '.dl-arrow.next', function() {
    var catIdx   = $(this).data('cat');
    var $current = $('.dl-slider[data-cat="' + catIdx + '"] .dl-slide.active');
    var current  = parseInt($current.data('slide'));
    goToSlide(catIdx, current + 1);
  });

  $(document).on('click', '.dl-arrow.prev', function() {
    var catIdx   = $(this).data('cat');
    var $current = $('.dl-slider[data-cat="' + catIdx + '"] .dl-slide.active');
    var current  = parseInt($current.data('slide'));
    goToSlide(catIdx, current - 1);
  });

  // ── Mobile accordion ─────────────────────────────────
  function goToAccSlide(accIdx, slideIdx) {
    var $body = $('.acc-body[data-acc="' + accIdx + '"], .acc-item[data-acc="' + accIdx + '"] .acc-body');
    var total = $body.find('.acc-slide').length;
    if (total === 0) return;
    slideIdx = ((slideIdx % total) + total) % total;

    $body.find('.acc-slide').removeClass('active');
    $body.find('.acc-slide[data-slide="' + slideIdx + '"]').addClass('active');
    $body.find('.acc-dot').removeClass('active');
    $body.find('.acc-dot[data-slide="' + slideIdx + '"]').addClass('active');
  }

  $(document).on('click', '.acc-header', function() {
    var accIdx = $(this).data('acc');
    var $item  = $('.acc-item[data-acc="' + accIdx + '"]');
    var isOpen = $item.find('.acc-body').hasClass('open');

    // Close all
    $('.acc-header').removeClass('open');
    $('.acc-body').removeClass('open');
    $('.acc-header .icon-plus').show();
    $('.acc-header .icon-minus').hide();

    if (!isOpen) {
      $(this).addClass('open');
      $item.find('.acc-body').addClass('open');
      $(this).find('.icon-plus').hide();
      $(this).find('.icon-minus').show();
      goToAccSlide(accIdx, 0);
    }
  });

  $(document).on('click', '.acc-dot', function() {
    goToAccSlide($(this).data('acc'), $(this).data('slide'));
  });

  // Init first tab on page load
  activateTab(0);

  // Init first accordion item
  if ($('.acc-item').length) {
    var firstAcc = parseInt($('.acc-item:first').data('acc'));
    goToAccSlide(firstAcc, 0);
    // Show minus icon for first item
    $('.acc-item:first .acc-header .icon-plus').hide();
    $('.acc-item:first .acc-header .icon-minus').show();
  }

})(jQuery);
</script>
</body>
</html>
