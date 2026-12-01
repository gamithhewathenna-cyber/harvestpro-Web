<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/maintenance-gate.php';

$features    = get_features();
$latestNewsPosts = get_news_posts(['published_only' => true, 'limit' => 3]);
$brandName   = setting('brand_name', 'Harvest');
$brandLogo   = setting('brand_logo', '');
$brandLogoUrl= $brandLogo ? image_url('brand_logo') : '';
$faviconUrl  = image_url('favicon');
$brandLogoWhite   = setting('brand_logo_white', '');
// Navbar sits on the dark hero background — prefer the white logo there, falling back to the regular logo.
$brandLogoNavUrl  = $brandLogoWhite ? image_url('brand_logo_white') : $brandLogoUrl;

$themePrimary = setting('theme_primary_color', '');
$themeAccent  = setting('theme_accent_color', '');

$seoTitle       = setting('home_seo_title', '');
$seoDescription = setting('home_seo_description', '');
$seoKeywords    = setting('home_seo_keywords', '');

// Ticker items
$tickerItems = array_filter(array_map('trim', explode('|', setting('ticker_items'))));

// "Live Estate Activity" demo card (left side of the Why section) — a
// deterministic, Sri-Lanka-time-driven simulation. All the actual number
// crunching happens client-side in assets/js/live-feed.js (it needs to
// keep ticking without a page reload); PHP only renders the static row
// skeleton, the config the script runs on, and every translatable string.
$liveFeedRows = [
    ['key' => 'greenleaf',  'icon' => 'leaf',    'activity' => t('Green Leaf Recorded'),      'start' => '2:00 PM'],
    ['key' => 'attendance', 'icon' => 'people',  'activity' => t('Attendance Completed'),     'start' => '8:00 AM'],
    ['key' => 'payroll',    'icon' => 'coins',   'activity' => t('Payroll Processed'),        'start' => '4:30 PM'],
    ['key' => 'expenses',   'icon' => 'receipt', 'activity' => t('Field Expenses Recorded'),  'start' => t('Morning')],
    ['key' => 'factory',    'icon' => 'factory', 'activity' => t('Factory Collection Recorded'), 'start' => '8:00 PM'],
];
$liveFeedIcons = [
    'leaf'    => '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 16c0-7 4-11 11-12 1 7-3 11-11 12Z"/><path d="M6 14c2-3 4-5 8-7"/></svg>',
    'people'  => '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="7" cy="6.5" r="2.3"/><path d="M2.5 16c0-3 2-5 4.5-5s4.5 2 4.5 5"/><circle cx="14" cy="7.5" r="1.9"/><path d="M11.8 11c2-.3 3.7 1.1 4.2 3.4"/></svg>',
    'coins'   => '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="10" cy="5.5" rx="6" ry="2.3"/><path d="M4 5.5v4c0 1.3 2.7 2.3 6 2.3s6-1 6-2.3v-4"/><path d="M4 9.5v4c0 1.3 2.7 2.3 6 2.3s6-1 6-2.3v-4"/></svg>',
    'receipt' => '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 2.5h10v15l-2-1.3-1.5 1.3-1.5-1.3-1.5 1.3-1.5-1.3-2 1.3v-15Z"/><line x1="7.3" y1="6.5" x2="12.7" y2="6.5"/><line x1="7.3" y1="9.5" x2="12.7" y2="9.5"/><line x1="7.3" y1="12.5" x2="11" y2="12.5"/></svg>',
    'factory' => '<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 17V9l4 2.5V9l4 2.5V7l6 2v8H2.5Z"/><path d="M15 9V6"/></svg>',
];

// "People viewing now" follows the shape of the day — quiet in the early
// morning, busiest in the evening — rather than a flat random number.
// [minute-of-day, visitor count] anchor points; both PHP (for the initial
// server-rendered number) and live-feed.js (which keeps it live afterwards)
// interpolate between these same points, so neither can drift out of sync.
$visitorKeyframes = [
    [0, 12], [360, 10], [540, 35], [720, 55], [900, 70], [1080, 90], [1200, 100], [1320, 75], [1440, 12],
];
$slNow = new DateTime('now', new DateTimeZone('Asia/Colombo'));
$slMin = ((int) $slNow->format('H')) * 60 + (int) $slNow->format('i');
$liveVisitorCount = $visitorKeyframes[count($visitorKeyframes) - 1][1];
for ($i = 0; $i < count($visitorKeyframes) - 1; $i++) {
    [$m1, $v1] = $visitorKeyframes[$i];
    [$m2, $v2] = $visitorKeyframes[$i + 1];
    if ($slMin >= $m1 && $slMin <= $m2) {
        $frac = $m2 > $m1 ? ($slMin - $m1) / ($m2 - $m1) : 0;
        $liveVisitorCount = (int) round($v1 + ($v2 - $v1) * $frac);
        break;
    }
}

// Sri Lanka public holidays — on these dates the estate is mostly not
// working, so the live feed shows a skeleton-crew's worth of activity
// instead of a normal full day. Only fixed-date holidays are listed here;
// Poya (full-moon) days and other lunar-calendar holidays shift every year
// and aren't included since they'd need confirming against each year's
// official almanac — add them to this array (YYYY-MM-DD) if you want them
// reflected too.
$estateHolidays = [];
foreach ([(int) date('Y'), (int) date('Y') + 1] as $yr) {
    $estateHolidays[] = "{$yr}-01-01"; // New Year's Day
    $estateHolidays[] = "{$yr}-02-04"; // Independence Day
    $estateHolidays[] = "{$yr}-04-13"; // Sinhala & Tamil New Year Eve
    $estateHolidays[] = "{$yr}-04-14"; // Sinhala & Tamil New Year Day
    $estateHolidays[] = "{$yr}-05-01"; // May Day
    $estateHolidays[] = "{$yr}-12-25"; // Christmas Day
}

// Simulation config consumed by live-feed.js. Times are minutes-since-
// midnight in Sri Lanka time (Asia/Colombo, fixed UTC+5:30, no DST).
$liveFeedConfig = [
    'labourRatePerKg' => 50,
    'factoryRateMin'  => 168,
    'factoryRateMax'  => 230,
    'holidays'  => $estateHolidays,
    'visitors'  => ['keyframes' => $visitorKeyframes],
    'metrics'   => [
        'greenleaf'  => ['startMin' => 14 * 60,       'endMin' => 23 * 60,       'startVal' => 0,     'targetBase' => 8000,    'targetVariance' => 400,    'unit' => 'kg'],
        'attendance' => ['startMin' => 8 * 60,        'endMin' => 10 * 60,       'startVal' => 1,     'targetBase' => 223,     'targetVariance' => 0,      'unit' => 'workers'],
        'payroll'    => ['startMin' => 16 * 60 + 30,  'endMin' => 20 * 60,       'startVal' => 18450, 'targetBase' => 1500000, 'targetVariance' => 100000, 'unit' => 'currency'],
        'factory'    => ['startMin' => 20 * 60,       'endMin' => 23 * 60,       'startVal' => 100,   'targetBase' => 7500,    'targetVariance' => 300,    'unit' => 'kg'],
    ],
    'expenses'  => [
        'startMin'    => 6 * 60,
        'endMin'      => 20 * 60,
        'categories'  => ['fertilizer', 'transport', 'fuel', 'fieldMaintenance', 'clearing', 'equipment'],
        'categoryLabels' => [
            'fertilizer'       => t('Fertilizer'),
            'transport'        => t('Transport'),
            'fuel'             => t('Fuel'),
            'fieldMaintenance' => t('Field Maintenance'),
            'clearing'         => t('Clearing'),
            'equipment'        => t('Equipment'),
            'casualLabour'     => t('Casual Labour'),
        ],
    ],
    'i18n' => [
        'workers'   => t('workers'),
        'noEntries' => t('No entries yet'),
        'rate'      => t('Rate'),
        'startsAt'  => t('Starts at %s'),
    ],
];

// How-it-helps tags
$howTags = array_filter(array_map('trim', explode('|', setting('how_tags'))));

// Pricing section (fixed set of 2 plan tiers, with a Monthly / Annually toggle)
$pricingDefaults = [
    1 => [
        'label' => 'Basic Tier', 'name' => 'Harvest Pro Base Estate Management Plan', 'price' => '1,999',
        'included' => '', 'badge' => '',
        'features' => "Dashboard & Estate Overview\nEmployee & User Management\nService & Daily Assignment\nExpense Tracking\nReminders & Calendar\nReports (Excel & PDF)\nMulti-language Support",
        'btn_text' => 'Purchase Basic System', 'btn_link' => '#contact',
    ],
    2 => [
        'label' => 'Professional Tier', 'name' => 'Harvest Pro Factory, Payroll & Operations Suite', 'price' => '5,000',
        'included' => 'Everything in Basic Tier, plus:', 'badge' => 'Recommended',
        'features' => "Tea Factory:\nTea Factory Operations\nLeaf Intake & Weighing\nProcessing & Quality Grading\nFactory Inventory & Stock\nBuyer & Sales Management\nFactory Reports & Analytics\nPayroll:\nAutomated Payroll Processing\nWorker & Plantation Payroll Views\nDaily Payroll Summary\nPayment Tracking & History\nBulk Payment Actions\nEPF / ETF contributions, Form C & R4\nEmployee loan recoveries",
        'btn_text' => 'Get Factory & Payroll', 'btn_link' => '#contact',
    ],
];
// Annual price = 12 months minus the discount, worked out from the monthly
// price so the admin only ever maintains one number per plan.
$pricingDiscount = max(0, min(100, (float) setting('pricing_annual_discount', '10')));
$pricingNoteMonthly = setting('pricing_note_monthly', 'Price is per estate, per month. Extra estates are billed at this same rate.');
$pricingNoteAnnual  = setting('pricing_note_annual', 'Price is per estate, per year (billed annually). Extra estates are billed at this same rate.');
$pricingTiers = [];
foreach ($pricingDefaults as $n => $def) {
    $monthly = setting("pricing{$n}_price", $def['price']);
    $monthlyNum = (float) preg_replace('/[^0-9.]/', '', $monthly);
    $annual = $monthlyNum > 0 ? number_format(round($monthlyNum * 12 * (1 - $pricingDiscount / 100))) : $monthly;
    $pricingTiers[] = [
        'label'    => setting("pricing{$n}_label", $def['label']),
        'name'     => setting("pricing{$n}_name", $def['name']),
        'price'    => $monthly,
        'annual'   => $annual,
        'badge'    => $def['badge'] !== '' ? setting("pricing{$n}_badge", $def['badge']) : '',
        'included' => $def['included'] !== '' ? setting("pricing{$n}_included_label", $def['included']) : '',
        'features' => array_filter(array_map('trim', explode("\n", setting("pricing{$n}_features", $def['features'])))),
        'btn_text' => setting("pricing{$n}_btn_text", $def['btn_text']),
        'btn_link' => setting("pricing{$n}_btn_link", $def['btn_link']),
        'featured' => $n === 2,
    ];
}
$pricingBtnText = setting('pricing_btn_text', 'Request a Demo – 14-Day Free Trial');
$pricingBtnLink = setting('pricing_btn_link', '#contact');

// Trust section (fixed set of 4 icon cards)
$trustDefaults = [
    1 => ['shield',               'Secure by Design',       'Your estate data is protected with modern security practices.'],
    2 => ['public',                'Always Within Reach',     'Access your plantation operations securely, wherever you are.'],
    3 => ['cloud_done',            'Backed Up & Protected',   'Regular backups help keep your important records safe.'],
    4 => ['admin_panel_settings',  'Access You Control',      'Give the right people access to the right information.'],
];
$trustItems = [];
foreach ($trustDefaults as $n => [$defIcon, $defTitle, $defDesc]) {
    $icon = setting("trust{$n}_icon", $defIcon);
    $ttl  = setting("trust{$n}_title", $defTitle);
    if ($icon === '' && $ttl === '') {
        continue;
    }
    $trustItems[] = [
        'icon'  => $icon,
        'title' => $ttl,
        'desc'  => setting("trust{$n}_desc", $defDesc),
    ];
}

// Hero slider
$heroSlides = get_hero_slides();
if (!$heroSlides) {
    $heroSlides = [[
        'headline'  => t('Smarter Plantation Management. Better Productivity.'),
        'subtext'   => t('A modern platform built for the unique demands of tea estates and plantations — from worker management to real-time production tracking, all from one unified system.'),
        'btn1_text' => t('Request a Demo'), 'btn1_link' => '#contact',
        'btn2_text' => t('Explore Features'), 'btn2_link' => '#features',
        'image'     => '',
    ]];
}

$ctaBg         = image_url('cta_bg_image', 'assets/images/cta-bg.jpg');

$pageTitle = $seoTitle !== '' ? $seoTitle : $brandName . ' Pro — Smarter Plantation Management';
$pageDesc  = $seoDescription !== '' ? $seoDescription : ($heroSlides[0]['subtext'] ?? '');
$pageImg   = absolute_url(resolve_image_url($heroSlides[0]['image'] ?? '', 'assets/images/hero-bg.jpg'));
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if ($faviconUrl !== ''): ?><link rel="icon" href="<?= e($faviconUrl) ?>"><?php endif; ?>
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<?php if ($seoKeywords !== ''): ?>
<meta name="keywords" content="<?= e($seoKeywords) ?>">
<?php endif; ?>
<?php seo_meta_tags('/', $pageTitle, $pageDesc, $pageImg, $brandName . ' Pro'); ?>
<?php sinhala_font_tags(); ?>
<?php if ($trustItems): ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
<?php endif; ?>
<link rel="stylesheet" href="assets/css/style.css?v=6.4">
<?php if ($themePrimary !== '' || $themeAccent !== ''): ?>
<style>
:root {
<?php if ($themePrimary !== ''): ?>
  --green-900: color-mix(in srgb, <?= e($themePrimary) ?> 65%, black);
  --green-800: color-mix(in srgb, <?= e($themePrimary) ?> 80%, black);
  --green-700: color-mix(in srgb, <?= e($themePrimary) ?> 92%, black);
  --green-600: <?= e($themePrimary) ?>;
  --green-500: color-mix(in srgb, <?= e($themePrimary) ?> 82%, white);
  --green-050: color-mix(in srgb, <?= e($themePrimary) ?> 8%, white);
<?php endif; ?>
<?php if ($themeAccent !== ''): ?>
  --gold: <?= e($themeAccent) ?>;
  --gold-soft: color-mix(in srgb, <?= e($themeAccent) ?> 85%, white);
<?php endif; ?>
}
</style>
<?php endif; ?>
</head>
<body>

<?php $activeNav = 'home'; require __DIR__ . '/includes/site-nav.php'; ?>

<!-- ============================= HEADER / HERO ============================= -->
<header class="hero" id="home">
  <div class="hero-slider" id="heroSlider">
    <?php foreach ($heroSlides as $i => $slide):
        $slideBg = resolve_image_url($slide['image'] ?? '', 'assets/images/hero-bg.jpg');
    ?>
      <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>" style="background-image:linear-gradient(rgba(10,30,15,.4),rgba(10,30,15,.55)),url('<?= e($slideBg) ?>');">
        <div class="hero-inner">
          <div class="hero-content">
            <h1 class="hero-title"><?= e($slide['headline'] ?? '') ?></h1>
            <?php if (!empty($slide['subtext'])): ?><p class="hero-sub"><?= e($slide['subtext']) ?></p><?php endif; ?>
            <div class="hero-btns">
              <?php if (!empty($slide['btn1_text'])): ?>
                <a href="<?= e($slide['btn1_link'] ?: '#') ?>" class="btn btn-primary"><?= e($slide['btn1_text']) ?></a>
              <?php endif; ?>
              <?php if (!empty($slide['btn2_text'])): ?>
                <a href="<?= e($slide['btn2_link'] ?: '#') ?>" class="btn btn-text"><?= e($slide['btn2_text']) ?> <span>&rarr;</span></a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (count($heroSlides) > 1): ?>
    <button class="hero-arrow prev" id="heroPrev" aria-label="Previous slide">
      <svg viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="12,4 6,10 12,16"/></svg>
    </button>
    <button class="hero-arrow next" id="heroNext" aria-label="Next slide">
      <svg viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="8,4 14,10 8,16"/></svg>
    </button>
    <div class="hero-dots">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <button class="hero-dot<?= $i === 0 ? ' active' : '' ?>" data-slide="<?= $i ?>" aria-label="Go to slide <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</header>

<!-- ============================= TICKER STRIP ============================= -->
<div class="ticker">
  <div class="ticker-track">
    <?php for ($i = 0; $i < 2; $i++): ?>
      <?php foreach ($tickerItems as $item): ?>
        <span class="ticker-item"><span class="diamond">&#9670;</span> <?= e($item) ?></span>
      <?php endforeach; ?>
    <?php endfor; ?>
  </div>
</div>

<!-- ============================= WHY HARVEST PRO ============================= -->
<section class="why section" id="about">
  <div class="container">
    <span class="pill"><span class="pill-arrow">&rarr;</span> <?= e(setting('why_badge')) ?></span>

    <div class="why-grid">
      <div class="why-media">
        <div class="live-feed">
          <div class="live-feed-header">
            <div class="live-feed-status">
              <span class="live-dot"></span>
              <strong><?= e(t('Live')) ?></strong>
              <span class="live-feed-sep"></span>
              <span class="live-feed-sub"><?= e(t('Estate activity now')) ?></span>
            </div>
            <span class="live-feed-badge live-visitors">
              <span class="live-visitors-dot"></span>
              <span id="liveVisitorCount"><?= (int)$liveVisitorCount ?></span> <?= e(t('people viewing now')) ?>
            </span>
          </div>

          <div class="live-feed-cards" id="liveFeedCards">
            <?php foreach ($liveFeedRows as $row): ?>
              <div class="live-feed-card" data-key="<?= e($row['key']) ?>" data-start="<?= e($row['start']) ?>">
                <span class="live-feed-icon"><?= $liveFeedIcons[$row['icon']] ?? '' ?></span>
                <div class="live-feed-card-body">
                  <div class="live-feed-progress" data-progress="<?= e($row['key']) ?>">&hellip;</div>
                  <div class="live-feed-card-label"><?= e($row['activity']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <script type="application/json" id="liveFeedConfig"><?= json_encode($liveFeedConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
      <script src="assets/js/live-feed.js?v=1.8" defer></script>

      <div class="why-text">
        <h2 class="why-heading">
          <?= e(setting('why_title_1')) ?>
          <span class="accent"><?= e(setting('why_title_2')) ?></span>
        </h2>
        <p><?= e(setting('why_para_1')) ?></p>
        <p><?= e(setting('why_para_2')) ?></p>
        <a href="<?= e(setting('why_btn_link')) ?>" class="btn btn-outline"><?= e(setting('why_btn_text')) ?> <span>&mdash;</span></a>
      </div>
    </div>
  </div>
</section>

<!-- ============================= KEY FEATURES ============================= -->
<section class="features section" id="features">
  <div class="container">
    <div class="features-card">
      <div class="features-left">
        <span class="pill pill-dark"><span class="pill-arrow yellow">&rarr;</span> <?= e(setting('features_badge')) ?></span>
        <p class="features-kicker"><?= e(setting('features_title_1')) ?></p>
        <h2 class="features-title"><?= e(setting('features_title_2')) ?></h2>
        <div class="features-watermark"><?= e($brandName) ?></div>
      </div>

      <div class="features-right">
        <?php foreach ($features as $f): ?>
          <div class="feature-item">
            <h3><?= e($f['title']) ?></h3>
            <p><?= e($f['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============================= PRICING ============================= -->
<section class="pricing section">
  <div class="container">
    <p class="pricing-kicker"><?= e(setting('pricing_kicker', 'Simple, Transparent Plans')) ?></p>
    <h2 class="pricing-title"><?= e(setting('pricing_title', 'Choose Your Plan')) ?></h2>
    <p class="pricing-subtitle"><?= e(setting('pricing_subtitle', 'Scale from basic estate management to payroll and complete tea factory operations.')) ?></p>

    <div class="pricing-toggle" id="pricingToggle" role="group" aria-label="<?= e(t('Billing period')) ?>">
      <button type="button" class="pricing-toggle-btn active" data-period="monthly" aria-pressed="true"><?= e(t('Monthly')) ?></button>
      <button type="button" class="pricing-toggle-btn" data-period="annual" aria-pressed="false">
        <?= e(t('Annually')) ?>
        <?php if ($pricingDiscount > 0): ?><span class="pricing-save"><?= e(t('SAVE')) ?> <?= e(rtrim(rtrim(number_format($pricingDiscount, 1), '0'), '.')) ?>%</span><?php endif; ?>
      </button>
    </div>

    <div class="pricing-grid" id="pricingGrid">
      <?php foreach ($pricingTiers as $tier): ?>
        <div class="pricing-card<?= $tier['featured'] ? ' featured' : '' ?>">
          <div class="pricing-head">
            <span class="pricing-label"><?= e($tier['label']) ?></span>
            <?php if ($tier['badge'] !== ''): ?><span class="pricing-badge"><?= e($tier['badge']) ?></span><?php endif; ?>
          </div>
          <p class="pricing-name"><?= e($tier['name']) ?></p>
          <div class="pricing-price">
            <span class="pricing-currency">LKR</span>
            <span class="pricing-amount" data-monthly="<?= e($tier['price']) ?>" data-annual="<?= e($tier['annual']) ?>"><?= e($tier['price']) ?></span>
            <span class="pricing-period" data-monthly="<?= e(t('per estate / month')) ?>" data-annual="<?= e(t('per estate / year')) ?>"><?= e(t('per estate / month')) ?></span>
          </div>
          <p class="pricing-note" data-monthly="<?= e($pricingNoteMonthly) ?>" data-annual="<?= e($pricingNoteAnnual) ?>"><?= e($pricingNoteMonthly) ?></p>
          <div class="pricing-divider"></div>
          <?php if ($tier['included'] !== ''): ?><p class="pricing-included"><?= e($tier['included']) ?></p><?php endif; ?>
          <ul class="pricing-features">
            <?php foreach ($tier['features'] as $feat): ?>
              <?php if (substr($feat, -1) === ':'): /* a line ending in ":" is a group heading */ ?>
              <li class="pricing-group"><?= e(rtrim($feat, ':')) ?></li>
              <?php continue; endif; ?>
              <li>
                <svg class="pricing-tick" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="4.5,10.5 8.5,14.5 15.5,6"/></svg>
                <span><?= e($feat) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php if ($tier['btn_text'] !== ''): ?>
            <a href="<?= e($tier['btn_link']) ?>" class="pricing-btn<?= $tier['featured'] ? ' solid' : '' ?>"><?= e($tier['btn_text']) ?></a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="pricing-cta">
      <a href="<?= e($pricingBtnLink) ?>" class="btn btn-primary"><?= e($pricingBtnText) ?></a>
    </div>
  </div>
</section>

<!-- ============================= HOW IT HELPS ============================= -->
<section class="how section">
  <div class="container">
    <span class="pill"><span class="pill-arrow">&rarr;</span> <?= e(setting('how_badge')) ?></span>
    <div class="how-grid">
      <div class="how-left">
        <h2 class="how-title"><?= e(setting('how_title')) ?></h2>
      </div>
      <div class="how-right">
        <p><?= e(setting('how_para_1')) ?></p>
        <p><?= e(setting('how_para_2')) ?></p>
        <div class="how-tags">
          <?php foreach ($howTags as $tag): ?>
            <span class="tag"><?= e($tag) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($trustItems): ?>
<!-- ============================= TRUST ============================= -->
<section class="trust section">
  <div class="container">
    <p class="trust-kicker"><?= e(setting('trust_kicker', 'Your Estate. Your Data. Protected.')) ?></p>
    <h2 class="trust-title"><?= e(setting('trust_title', 'Trusted to Keep Your Estate Moving')) ?></h2>
    <div class="trust-grid">
      <?php foreach ($trustItems as $item): ?>
        <div class="trust-card">
          <?php if ($item['icon'] !== ''): ?>
            <span class="trust-icon material-symbols-outlined" aria-hidden="true"><?= e($item['icon']) ?></span>
          <?php endif; ?>
          <h3><?= e($item['title']) ?></h3>
          <p><?= e($item['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($latestNewsPosts): ?>
<!-- ============================= LATEST NEWS ============================= -->
<section class="section" style="padding-bottom:20px;">
  <div class="container">
    <div class="news-home-head">
      <div>
        <h2 class="news-home-title"><?= e(t('Latest News & Updates')) ?></h2>
        <p class="news-home-sub"><?= e(t('Product announcements, feature releases and tips from the Harvest Pro team.')) ?></p>
      </div>
      <a href="/news" class="btn btn-outline"><?= e(t('View All Posts')) ?></a>
    </div>
    <div class="news-grid">
      <?php foreach ($latestNewsPosts as $p):
        $npImg = $p['featured_image'] ? resolve_image_url($p['featured_image']) : '';
        $npDate = $p['published_at'] ? date('j M Y', strtotime($p['published_at'])) : '';
      ?>
        <a href="/news/<?= e($p['slug']) ?>" class="news-card">
          <div class="news-card-media"<?= $npImg ? " style=\"background-image:url('" . e($npImg) . "')\"" : '' ?>>
            <?php if (!$npImg): ?><span class="news-card-media-fallback"><?= e($brandName) ?></span><?php endif; ?>
          </div>
          <div class="news-card-body">
            <?php if ($p['category_name']): ?><span class="news-card-cat"><?= e($p['category_name']) ?></span><?php endif; ?>
            <h3><?= e($p['title']) ?></h3>
            <p><?= e(news_excerpt($p['content'])) ?></p>
            <?php if ($npDate): ?><span class="news-card-date"><?= e($npDate) ?></span><?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============================= CTA ============================= -->
<section class="cta" id="contact" data-bg="linear-gradient(rgba(15,30,18,.72),rgba(15,30,18,.55)),url('<?= e($ctaBg) ?>')">
  <div class="container">
    <div class="cta-inner">
      <p class="cta-kicker"><?= e(setting('cta_kicker')) ?></p>
      <h2 class="cta-title"><?= e(setting('cta_title')) ?></h2>
      <p class="cta-para"><?= e(setting('cta_para')) ?></p>
      <div class="cta-btns">
        <a href="<?= e(setting('cta_btn1_link', '/contact')) ?>" class="btn btn-primary"><?= e(setting('cta_btn1_text')) ?></a>
        <a href="<?= e(setting('cta_btn2_link', '/contact')) ?>" class="btn btn-text light"><?= e(setting('cta_btn2_text')) ?> <span>&rarr;</span></a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
