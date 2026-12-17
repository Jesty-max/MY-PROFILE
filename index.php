<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/contact-handler.php';

send_security_headers();

$profile = require __DIR__ . '/config/profile.php';
$contactState = handle_contact_submission($dbConfig, $appConfig);
$csrfToken = get_csrf_token();

// Support progressive-enhancement AJAX form submission
if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && (
        ($_GET['ajax'] ?? '') === '1'
        || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    )
) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => $contactState['success'],
        'message' => $contactState['message'],
        'errors' => $contactState['errors'],
        'csrf_token' => $csrfToken,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$identity = $profile['identity'];
$capabilities = $profile['capabilities'] ?? [];
$skills = $profile['skills'];
$projects = $profile['projects'];
$experience = $profile['experience'];
$deliveryProcess = $profile['delivery_process'] ?? [];
$contact = $profile['contact'];
$portraitPath = (string) ($identity['portrait'] ?? '');
$portraitFullPath = $portraitPath !== '' ? __DIR__ . '/' . ltrim($portraitPath, '/') : '';
$hasPortrait = $portraitFullPath !== '' && is_file($portraitFullPath);
$portraitVersion = $hasPortrait ? (@filemtime($portraitFullPath) ?: '1') : '1';
$portraitUrl = $hasPortrait ? ($portraitPath . '?v=' . $portraitVersion) : '';
$portraitAlt = (string) ($identity['portrait_alt'] ?? ('Portrait of ' . $identity['name']));
?>
<!DOCTYPE html>
<html lang="<?= escape_html($profile['meta']['language']) ?>" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape_html($profile['meta']['site_title']) ?></title>
    <meta name="description" content="<?= escape_html($profile['meta']['description']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= escape_html($profile['meta']['site_title']) ?>">
    <meta property="og:description" content="<?= escape_html($profile['meta']['description']) ?>">
    <?php if ($hasPortrait): ?>
        <meta property="og:image" content="<?= escape_html($portraitPath) ?>">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="<?= escape_html($portraitPath) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('profile-theme');
                if (savedTheme === 'light' || savedTheme === 'dark') {
                    document.documentElement.setAttribute('data-theme', savedTheme);
                }
            } catch (e) {}
        })();
    </script>
</head>

<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <!-- Cinematic Atmospheric Layers -->
    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>
    <div class="ambient-stage" aria-hidden="true">
        <canvas class="ambient-canvas" id="ambient-canvas"></canvas>
        <div class="aurora aurora-primary"></div>
        <div class="aurora aurora-secondary"></div>
        <div class="cyber-grid"></div>
        <div class="cursor-spotlight" id="cursor-spotlight"></div>
        <div class="film-grain"></div>
    </div>

    <header class="site-header" id="top">
        <div class="container nav-inner">
            <a class="brand" href="#top" aria-label="<?= escape_html($identity['name']) ?> home">
                <span class="brand-mark" aria-hidden="true">
                    <span><?= escape_html($identity['initials']) ?></span>
                </span>
                <span class="brand-group">
                    <span class="brand-text"><?= escape_html($identity['short_name']) ?></span>
                    <span class="brand-telemetry">SYS.DEV // NBO</span>
                </span>
            </a>

            <nav class="site-nav" id="site-nav" aria-label="Primary navigation">
                <a href="#about" data-nav="about">About</a>
                <a href="#skills" data-nav="skills">Skills</a>
                <a href="#projects" data-nav="projects">Projects</a>
                <a href="#experience" data-nav="experience">Process</a>
                <a href="#contact" class="nav-cta" data-nav="contact">
                    <span>Start a Project</span>
                </a>
            </nav>

            <div class="nav-actions">
                <button
                    type="button"
                    class="theme-toggle"
                    id="theme-toggle"
                    aria-label="Toggle color theme"
                    title="Toggle light/dark theme">
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                    </svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"></path>
                    </svg>
                </button>

                <button
                    type="button"
                    class="menu-toggle"
                    id="menu-toggle"
                    aria-expanded="false"
                    aria-controls="site-nav"
                    aria-label="Toggle navigation menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content">
        <!-- Hero Section -->
        <section class="hero section">
            <div class="container hero-grid">
                <div class="hero-content">
                    <div class="status-pill">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span class="status-code">ONLINE</span>
                        <span class="sep" aria-hidden="true">/</span>
                        <span><?= escape_html($identity['location']) ?></span>
                        <span class="sep" aria-hidden="true">•</span>
                        <span><?= escape_html($identity['title']) ?></span>
                    </div>

                    <h1 class="hero-title">
                        <span class="title-line"><?= escape_html($identity['name']) ?></span>
                        <span class="title-kicker">
                            Architecting
                            <span
                                class="kinetic-role"
                                id="kinetic-role"
                                data-roles="Offline-First Systems|Full-Stack Web Apps|Native Tauri Software|Data &amp; M&amp;E Dashboards">Offline-First Systems</span>
                        </span>
                    </h1>

                    <p class="hero-lead"><?= escape_html($identity['tagline']) ?></p>
                    <p class="hero-sub">
                        Turning complex operational workflows—offline-first architecture, inventory &amp; POS logic, and data-driven dashboards—into fast, reliable, maintainable software.
                    </p>

                    <div class="hero-actions">
                        <a href="#projects" class="btn btn-primary btn-glow">
                            <span>Explore Featured Work</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14M13 5l7 7-7 7"></path>
                            </svg>
                        </a>
                        <a href="#contact" class="btn btn-secondary">
                            <span>Start a Project</span>
                        </a>
                    </div>

                    <?php if (!empty($capabilities)): ?>
                        <div class="hero-metrics" aria-label="Core engineering capabilities">
                            <?php foreach ($capabilities as $cap): ?>
                                <div class="metric-chip">
                                    <strong><?= escape_html($cap['value']) ?></strong>
                                    <span><?= escape_html($cap['label']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Futuristic Interactive Architecture HUD -->
                <aside class="hero-card glow-card" aria-label="Systems architecture console">
                    <div class="hud-corner hud-tl" aria-hidden="true"></div>
                    <div class="hud-corner hud-tr" aria-hidden="true"></div>
                    <div class="hud-corner hud-bl" aria-hidden="true"></div>
                    <div class="hud-corner hud-br" aria-hidden="true"></div>
                    <div class="scan-beam" aria-hidden="true"></div>

                    <div class="card-chrome">
                        <div class="chrome-dots" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <span class="chrome-label">telemetry://systems.arch</span>
                        <span class="chrome-live"><i aria-hidden="true"></i>READY</span>
                    </div>

                    <?php if ($hasPortrait): ?>
                        <div class="hud-operator">
                            <a href="#about" class="hud-operator-avatar" aria-label="View developer profile in About section">
                                <img
                                    src="<?= escape_html($portraitUrl) ?>"
                                    alt="<?= escape_html($portraitAlt) ?>"
                                    width="912"
                                    height="1136"
                                    decoding="async">
                                <span class="avatar-online-dot" aria-hidden="true"></span>
                            </a>
                            <div class="hud-operator-meta">
                                <span class="hud-operator-role">LEAD ARCHITECT // <?= escape_html($identity['short_name']) ?></span>
                                <span class="hud-operator-sub"><?= escape_html($identity['title']) ?> · <?= escape_html($identity['location']) ?></span>
                            </div>
                            <a href="#about" class="hud-operator-link">Profile &darr;</a>
                        </div>
                    <?php endif; ?>

                    <div class="hud-tabs" role="tablist" aria-label="System blueprint views">
                        <button type="button" class="hud-tab is-active" data-hud-tab="arch" role="tab" aria-selected="true">Architecture</button>
                        <button type="button" class="hud-tab" data-hud-tab="security" role="tab" aria-selected="false">Resilience</button>
                        <button type="button" class="hud-tab" data-hud-tab="stack" role="tab" aria-selected="false">Runtime</button>
                    </div>

                    <div class="card-body">
                        <div class="hud-panel is-active" data-hud-panel="arch">
                            <div class="spec-grid">
                                <div class="spec-cell">
                                    <span class="spec-key">BASE_COORDS</span>
                                    <span class="spec-val">1.29°S, 36.82°E</span>
                                </div>
                                <div class="spec-cell">
                                    <span class="spec-key">EXECUTION</span>
                                    <span class="spec-val">UI → Encrypted DB</span>
                                </div>
                            </div>
                            <div class="spec-divider"></div>
                            <div class="architecture-flow">
                                <div class="flow-node">
                                    <span class="flow-badge">01 // UI</span>
                                    <div class="flow-copy">
                                        <strong>Web &amp; Desktop Interfaces</strong>
                                        <small>React, Next.js, TypeScript, Tailwind CSS</small>
                                    </div>
                                    <span class="flow-pulse" aria-hidden="true"></span>
                                </div>
                                <div class="flow-connector" aria-hidden="true"><span></span></div>
                                <div class="flow-node">
                                    <span class="flow-badge">02 // CORE</span>
                                    <div class="flow-copy">
                                        <strong>Business &amp; Compliance Engine</strong>
                                        <small>PHP, REST APIs, Rust &amp; Tauri</small>
                                    </div>
                                    <span class="flow-pulse" aria-hidden="true"></span>
                                </div>
                                <div class="flow-connector" aria-hidden="true"><span></span></div>
                                <div class="flow-node">
                                    <span class="flow-badge">03 // DATA</span>
                                    <div class="flow-copy">
                                        <strong>Encrypted Local &amp; Cloud Sync</strong>
                                        <small>SQLite / SQLCipher, Supabase</small>
                                    </div>
                                    <span class="flow-pulse" aria-hidden="true"></span>
                                </div>
                            </div>
                        </div>

                        <div class="hud-panel" data-hud-panel="security" hidden>
                            <div class="spec-grid">
                                <div class="spec-cell">
                                    <span class="spec-key">AVAILABILITY</span>
                                    <span class="spec-val">Offline-First Core</span>
                                </div>
                                <div class="spec-cell">
                                    <span class="spec-key">PERSISTENCE</span>
                                    <span class="spec-val">SQLCipher AES</span>
                                </div>
                            </div>
                            <div class="spec-divider"></div>
                            <ul class="hud-checklist">
                                <li>
                                    <span class="check-tag">PASS</span>
                                    <div>
                                        <strong>Zero-Connectivity Operation</strong>
                                        <small>Local deterministic business rules continue running when internet drops.</small>
                                    </div>
                                </li>
                                <li>
                                    <span class="check-tag">PASS</span>
                                    <div>
                                        <strong>Audit-Ready M&amp;E Trails</strong>
                                        <small>Structured batch, expiry, and transaction logging built for oversight.</small>
                                    </div>
                                </li>
                                <li>
                                    <span class="check-tag">PASS</span>
                                    <div>
                                        <strong>Conflict-Safe Cloud Sync</strong>
                                        <small>Clean synchronization pipelines to Supabase and centralized REST APIs.</small>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div class="hud-panel" data-hud-panel="stack" hidden>
                            <div class="spec-grid">
                                <div class="spec-cell">
                                    <span class="spec-key">FRONTEND</span>
                                    <span class="spec-val">TypeScript / React</span>
                                </div>
                                <div class="spec-cell">
                                    <span class="spec-key">SYSTEMS</span>
                                    <span class="spec-val">Rust / Tauri / PHP</span>
                                </div>
                            </div>
                            <div class="spec-divider"></div>
                            <div class="terminal-readout" aria-label="Runtime summary">
                                <code><span class="t-prompt">$</span> stack.inspect --target=production</code>
                                <code><span class="t-ok">✓</span> web: Next.js, React, PHP 8+, Tailwind</code>
                                <code><span class="t-ok">✓</span> desktop: Tauri + Rust native binary</code>
                                <code><span class="t-ok">✓</span> storage: SQLite / SQLCipher + Supabase</code>
                                <code><span class="t-ok">✓</span> status: <?= escape_html($identity['availability']) ?></code>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <!-- Futuristic Capability Ticker -->
        <div class="marquee-strip" aria-hidden="true">
            <div class="marquee-track">
                <span>OFFLINE-FIRST SYSTEMS</span><span class="m-sep">◆</span>
                <span>TAURI + RUST DESKTOP</span><span class="m-sep">◆</span>
                <span>TYPESCRIPT &amp; REACT</span><span class="m-sep">◆</span>
                <span>SQLCIPHER ENCRYPTION</span><span class="m-sep">◆</span>
                <span>PHP &amp; REST APIS</span><span class="m-sep">◆</span>
                <span>POS &amp; INVENTORY LOGIC</span><span class="m-sep">◆</span>
                <span>SUPABASE CLOUD SYNC</span><span class="m-sep">◆</span>
                <span>M&amp;E DATA DASHBOARDS</span><span class="m-sep">◆</span>
                <span>OFFLINE-FIRST SYSTEMS</span><span class="m-sep">◆</span>
                <span>TAURI + RUST DESKTOP</span><span class="m-sep">◆</span>
                <span>TYPESCRIPT &amp; REACT</span><span class="m-sep">◆</span>
                <span>SQLCIPHER ENCRYPTION</span><span class="m-sep">◆</span>
                <span>PHP &amp; REST APIS</span><span class="m-sep">◆</span>
                <span>POS &amp; INVENTORY LOGIC</span><span class="m-sep">◆</span>
                <span>SUPABASE CLOUD SYNC</span><span class="m-sep">◆</span>
                <span>M&amp;E DATA DASHBOARDS</span><span class="m-sep">◆</span>
            </div>
        </div>

        <!-- About Section -->
        <section class="section section-alt" id="about">
            <div class="container">
                <div class="section-header" data-reveal>
                    <span class="eyebrow">01 // Engineering Philosophy</span>
                    <h2>Built for high-reliability operations, from UI to encrypted database</h2>
                </div>

                <div class="about-layout">
                    <div class="<?= $hasPortrait ? 'about-hero-split' : '' ?>">
                        <div class="about-prose" data-reveal>
                            <p class="lead-paragraph"><?= escape_html($identity['bio']) ?></p>
                            <div class="about-actions-row">
                                <p class="availability-note">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <?= escape_html($identity['availability']) ?>
                                </p>
                                <a href="#contact" class="about-direct-link">Book a discovery chat &rarr;</a>
                            </div>
                        </div>

                        <?php if ($hasPortrait): ?>
                            <figure class="developer-portrait-card glow-card" data-reveal data-reveal-delay="90">
                                <div class="hud-corner hud-tl" aria-hidden="true"></div>
                                <div class="hud-corner hud-tr" aria-hidden="true"></div>
                                <div class="hud-corner hud-bl" aria-hidden="true"></div>
                                <div class="hud-corner hud-br" aria-hidden="true"></div>
                                <div class="scan-beam" aria-hidden="true"></div>

                                <div class="portrait-status-badge">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>VERIFIED BUILDER // NBO</span>
                                </div>

                                <div class="portrait-media">
                                    <img
                                        src="<?= escape_html($portraitUrl) ?>"
                                        alt="<?= escape_html($portraitAlt) ?>"
                                        width="912"
                                        height="1136"
                                        loading="lazy"
                                        decoding="async">
                                    <div class="portrait-vignette" aria-hidden="true"></div>
                                </div>

                                <figcaption class="portrait-caption">
                                    <span class="portrait-eyebrow">OPERATOR // 01</span>
                                    <strong><?= escape_html($identity['name']) ?></strong>
                                    <span><?= escape_html($identity['title']) ?> · Web, Desktop &amp; Offline-First</span>
                                </figcaption>
                            </figure>
                        <?php endif; ?>
                    </div>

                    <div class="pillars-grid">
                        <?php foreach ($profile['pillars'] as $index => $pillar): ?>
                            <article class="pillar-card glow-card" data-reveal data-reveal-delay="<?= $index * 90 ?>">
                                <div class="pillar-top">
                                    <span class="pillar-index">NODE // 0<?= $index + 1 ?></span>
                                    <span class="pillar-signal" aria-hidden="true"></span>
                                </div>
                                <h3><?= escape_html($pillar['title']) ?></h3>
                                <p><?= escape_html($pillar['description']) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Skills Section -->
        <section class="section" id="skills">
            <div class="container">
                <div class="section-header section-header-row" data-reveal>
                    <div>
                        <span class="eyebrow">02 // Technical Arsenal</span>
                        <h2>Skills &amp; Production Stack</h2>
                    </div>
                    <div class="filter-pills" role="tablist" aria-label="Filter skills by category">
                        <button type="button" class="filter-btn is-active" data-filter="all" role="tab" aria-selected="true">All Systems</button>
                        <?php foreach ($skills as $key => $group): ?>
                            <button type="button" class="filter-btn" data-filter="<?= escape_html($key) ?>" role="tab" aria-selected="false">
                                <?= escape_html($group['label']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="skills-grid">
                    <?php $skillIdx = 0;
                    foreach ($skills as $key => $group): ?>
                        <article class="skill-card glow-card" data-category="<?= escape_html($key) ?>" data-reveal data-reveal-delay="<?= $skillIdx * 90 ?>">
                            <div class="skill-card-head">
                                <h3><?= escape_html($group['label']) ?></h3>
                                <span class="skill-count"><?= count($group['items']) ?> modules</span>
                            </div>
                            <p class="skill-summary"><?= escape_html($group['summary']) ?></p>
                            <ul class="tag-list">
                                <?php foreach ($group['items'] as $item): ?>
                                    <li class="tech-tag"><?= escape_html($item) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </article>
                    <?php $skillIdx++;
                    endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Projects Section -->
        <section class="section section-alt" id="projects">
            <div class="container">
                <div class="section-header section-header-row" data-reveal>
                    <div>
                        <span class="eyebrow">03 // Flagship Case Studies</span>
                        <h2>Systems Engineered for Real-World Impact</h2>
                    </div>
                    <a href="#contact" class="section-link">Request a Technical Walkthrough &rarr;</a>
                </div>

                <div class="projects-grid">
                    <?php foreach ($projects as $pIndex => $project): ?>
                        <?php $isFeatured = !empty($project['featured']); ?>
                        <article class="project-card glow-card <?= $isFeatured ? 'project-featured' : '' ?>" data-reveal data-reveal-delay="<?= $pIndex * 100 ?>">
                            <div class="<?= $isFeatured ? 'project-featured-layout' : '' ?>">
                                <div class="project-main">
                                    <div class="project-meta">
                                        <span class="project-category"><?= escape_html($project['category']) ?></span>
                                        <?php if ($isFeatured): ?>
                                            <span class="featured-badge">
                                                <i aria-hidden="true"></i>
                                                Flagship System
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <h3><?= escape_html($project['title']) ?></h3>
                                    <p class="project-subtitle"><?= escape_html($project['subtitle']) ?></p>
                                    <p class="project-description"><?= escape_html($project['description']) ?></p>

                                    <?php if (!empty($project['highlights'])): ?>
                                        <ul class="project-highlights">
                                            <?php foreach ($project['highlights'] as $highlight): ?>
                                                <li><?= escape_html($highlight) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>

                                    <div class="project-footer">
                                        <ul class="tag-list project-stack" aria-label="Technologies used">
                                            <?php foreach ($project['stack'] as $tech): ?>
                                                <li class="tech-tag tech-tag-subtle"><?= escape_html($tech) ?></li>
                                            <?php endforeach; ?>
                                        </ul>

                                        <a
                                            href="#contact"
                                            class="project-cta"
                                            data-inquiry-topic="<?= escape_html($project['title'] . ' — Similar System Inquiry') ?>">
                                            <span>Discuss a similar build</span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="M5 12h14M13 5l7 7-7 7"></path>
                                            </svg>
                                        </a>
                                    </div>
                                </div>

                                <?php if ($isFeatured): ?>
                                    <div class="project-schematic" aria-hidden="true">
                                        <div class="schematic-head">
                                            <span>SYSTEM SCHEMATIC</span>
                                            <span class="schematic-status">OFFLINE-FIRST</span>
                                        </div>
                                        <div class="schematic-node">
                                            <span class="sch-tag">POS + COMPLIANCE</span>
                                            <strong>Batch &amp; Expiry Rule Engine</strong>
                                            <small>Tauri + Rust deterministic validation</small>
                                        </div>
                                        <div class="schematic-link"><span>SYNC PIPELINE</span></div>
                                        <div class="schematic-node">
                                            <span class="sch-tag">LOCAL VAULT</span>
                                            <strong>SQLite / SQLCipher Storage</strong>
                                            <small>Zero-downtime encrypted persistence</small>
                                        </div>
                                        <div class="schematic-link"><span>CLOUD MIRROR</span></div>
                                        <div class="schematic-node">
                                            <span class="sch-tag">TELEMETRY</span>
                                            <strong>Supabase Cloud Synchronization</strong>
                                            <small>Multi-terminal state &amp; audit trail</small>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Experience & Client Delivery Blueprint -->
        <section class="section" id="experience">
            <div class="container">
                <div class="section-header" data-reveal>
                    <span class="eyebrow">04 // Execution &amp; Delivery</span>
                    <h2>How Ideas Become Production Software</h2>
                </div>

                <?php if (!empty($deliveryProcess)): ?>
                    <div class="process-grid">
                        <?php foreach ($deliveryProcess as $stepIdx => $phase): ?>
                            <article class="process-card glow-card" data-reveal data-reveal-delay="<?= $stepIdx * 90 ?>">
                                <div class="process-step">STEP <?= escape_html($phase['step']) ?></div>
                                <h3><?= escape_html($phase['title']) ?></h3>
                                <p><?= escape_html($phase['description']) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="experience-grid">
                    <?php foreach ($experience as $eIdx => $item): ?>
                        <article class="experience-card glow-card" data-reveal data-reveal-delay="<?= $eIdx * 100 ?>">
                            <span class="experience-focus"><?= escape_html($item['focus']) ?></span>
                            <h3><?= escape_html($item['role']) ?></h3>
                            <p><?= escape_html($item['description']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section class="section section-alt" id="contact">
            <div class="container">
                <div class="contact-layout">
                    <div class="contact-info" data-reveal>
                        <span class="eyebrow">05 // Initiate Transmission</span>
                        <h2><?= escape_html($contact['headline']) ?></h2>
                        <p class="contact-intro"><?= escape_html($contact['intro']) ?></p>

                        <?php if (!empty($contact['topics'])): ?>
                            <div class="scope-selector" aria-label="Quick project scope selector">
                                <span class="scope-label">Quick-select project scope:</span>
                                <div class="scope-chips">
                                    <?php foreach ($contact['topics'] as $topic): ?>
                                        <button type="button" class="scope-chip" data-inquiry-topic="<?= escape_html($topic) ?>">
                                            <?= escape_html($topic) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="contact-details">
                            <div class="contact-item glow-card">
                                <span class="contact-label">Base of Operations</span>
                                <strong><?= escape_html($identity['location']) ?> · Remote Worldwide</strong>
                            </div>
                            <div class="contact-item glow-card contact-item-copy">
                                <div>
                                    <span class="contact-label">Direct Email</span>
                                    <a href="mailto:<?= escape_html($contact['email']) ?>" id="contact-email-link">
                                        <?= escape_html($contact['email']) ?>
                                    </a>
                                </div>
                                <button
                                    type="button"
                                    class="copy-btn"
                                    id="copy-email-btn"
                                    data-copy="<?= escape_html($contact['email']) ?>"
                                    aria-label="Copy email address">
                                    Copy
                                </button>
                            </div>
                            <?php foreach ($contact['links'] as $link): ?>
                                <div class="contact-item glow-card">
                                    <span class="contact-label">
                                        <?= escape_html($link['label']) ?>
                                        <?php if (!empty($link['is_placeholder'])): ?>
                                            <span class="placeholder-hint">(editable)</span>
                                        <?php endif; ?>
                                    </span>
                                    <a href="<?= escape_html($link['url']) ?>" target="_blank" rel="noopener noreferrer">
                                        <?= escape_html($link['value']) ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="contact-form-card glow-card" data-reveal data-reveal-delay="120">
                        <div class="form-card-header">
                            <span class="form-card-title">Project Brief Console</span>
                            <span class="form-card-badge">Encrypted Form</span>
                        </div>

                        <?php if ($hasPortrait): ?>
                            <div class="contact-architect-bar">
                                <img
                                    src="<?= escape_html($portraitUrl) ?>"
                                    alt="<?= escape_html($portraitAlt) ?>"
                                    width="912"
                                    height="1136"
                                    loading="lazy"
                                    decoding="async">
                                <div>
                                    <strong>Direct line to <?= escape_html($identity['short_name']) ?></strong>
                                    <span>Engineer-to-client consultation · Typically replies within 24 hours</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div
                            id="form-alert"
                            class="form-alert <?= $contactState['submitted'] ? ($contactState['success'] ? 'is-success' : 'is-error') : 'is-hidden' ?>"
                            role="status"
                            aria-live="polite">
                            <?php if ($contactState['submitted']): ?>
                                <?= escape_html($contactState['errors']['form'] ?? $contactState['message']) ?>
                            <?php endif; ?>
                        </div>

                        <form id="contact-form" method="post" action="#contact" novalidate>
                            <input type="hidden" name="csrf_token" id="csrf_token" value="<?= escape_html($csrfToken) ?>">
                            <div class="hp-field" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name">Your Name</label>
                                    <input
                                        type="text"
                                        id="name"
                                        name="name"
                                        required
                                        maxlength="100"
                                        placeholder="Jane Doe"
                                        value="<?= escape_html($contactState['old']['name']) ?>">
                                    <span class="field-error" data-error-for="name">
                                        <?= escape_html($contactState['errors']['name'] ?? '') ?>
                                    </span>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        required
                                        maxlength="160"
                                        placeholder="jane@example.com"
                                        value="<?= escape_html($contactState['old']['email']) ?>">
                                    <span class="field-error" data-error-for="email">
                                        <?= escape_html($contactState['errors']['email'] ?? '') ?>
                                    </span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="subject">Subject / Project Scope</label>
                                <input
                                    type="text"
                                    id="subject"
                                    name="subject"
                                    required
                                    maxlength="140"
                                    placeholder="Project inquiry or collaboration"
                                    value="<?= escape_html($contactState['old']['subject']) ?>">
                                <span class="field-error" data-error-for="subject">
                                    <?= escape_html($contactState['errors']['subject'] ?? '') ?>
                                </span>
                            </div>

                            <div class="form-group">
                                <label for="message">Project Details</label>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows="5"
                                    required
                                    maxlength="3000"
                                    placeholder="Tell me about your goals, timeline, and the workflow or system you want to build..."><?= escape_html($contactState['old']['message']) ?></textarea>
                                <span class="field-error" data-error-for="message">
                                    <?= escape_html($contactState['errors']['message'] ?? '') ?>
                                </span>
                            </div>

                            <button type="submit" class="btn btn-primary btn-glow btn-full" id="submit-btn">
                                <span>Send Project Inquiry</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"></path>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>&copy; <?= date('Y') ?> <?= escape_html($identity['name']) ?>. Engineered with PHP, HTML5, CSS3 &amp; JavaScript.</p>
            <div class="footer-right">
                <span class="footer-status"><i aria-hidden="true"></i>Nairobi, KE</span>
                <a href="#top" class="back-to-top">Back to top &uarr;</a>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/assets/js/main.js') ?: '1' ?>" defer></script>
</body>

</html>