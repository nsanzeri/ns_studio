<?php
require_once __DIR__ . '/../studio/_private/_core/bootstrap.php';

$currentPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isLocal = str_contains($currentPath, '/ns_studio/');
$siteBase = $isLocal ? '/ns_studio' : '';
$studioBase = $siteBase . '/studio';
$assetBase = $siteBase . '/assets';
$readySetShowsUrl = $studioBase . '/member/library.php';
$pricingUrl = $studioBase . '/member/pricing.php';
$loginUrl = $studioBase . '/member/login.php?brand=rss';
$shopUrl = $studioBase . '/shop/index.php';
$bookBandUrl = $siteBase . '/booking-request.php';
$artistRegisterUrl = $studioBase . '/member/register.php?account_type=artist&brand=rss';
$screensBase = $assetBase . '/img/readysetshows';
$isLoggedIn = class_exists('Auth') && Auth::isLoggedIn();
$currentUser = ($isLoggedIn && isset($pdo) && $pdo instanceof PDO) ? Auth::currentUser($pdo) : null;
$accountType = $isLoggedIn && $currentUser ? Auth::normalizeAccountType((string)($currentUser['account_type'] ?? 'artist')) : '';
$primaryNavUrl = $isLoggedIn ? $readySetShowsUrl : $pricingUrl;
$primaryNavLabel = $isLoggedIn ? 'Open Ready Set Shows' : 'Pricing';
$signupUrl = $isLoggedIn ? $readySetShowsUrl : $artistRegisterUrl;
$signupLabel = $isLoggedIn ? 'Open Ready Set Shows' : 'Create your free account';

$screens = [
    'availability' => $screensBase . '/calendar-availability.png',
    'bandsintown' => $screensBase . '/bandsintown-export.png',
    'songs' => $screensBase . '/setmaxx-song-catalog.png',
    'setlists' => $screensBase . '/setmaxx-setlist-generator.png',
    'public' => $screensBase . '/setmaxx-public-requests.png',
    'finance' => $screensBase . '/finance-ledger.png',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ready Set Shows | Song Requests, Tips &amp; Gig Tools</title>
    <meta name="description" content="Let your audience request songs and tip from their phones. Start with free song catalog, setlist, calendar, and finance tools. Live requests and payments require Pro.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assetBase . '/css/style.css', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars($assetBase . '/favicons/rss-favicon-32.png', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= htmlspecialchars($assetBase . '/favicons/rss-favicon-16.png', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= htmlspecialchars($assetBase . '/favicons/rss-favicon-180.png', ENT_QUOTES, 'UTF-8') ?>">
    <style>
        :root { --rss-coral:#ff8b70; --rss-muted:#b8bacb; --rss-border:rgba(255,255,255,.14); }
        html { scroll-behavior:smooth; scroll-padding-top:90px; }
        body { background:#0b0c14; color:#f8f4eb; }
        .rss-header { position:sticky; top:0; z-index:20; background:rgba(11,12,20,.98); border-bottom:1px solid var(--rss-border); }
        .rss-header-inner { min-height:76px; display:flex; align-items:center; justify-content:space-between; gap:1rem; }
        .rss-brand { display:flex; align-items:center; gap:.65rem; color:#fff; min-width:0; }
        .rss-brand-mark { width:28px; height:28px; flex-shrink:0; color:var(--rss-coral); }
        .rss-brand-mark svg { width:100%; height:100%; stroke:currentColor; }
        .rss-brand-name { font-size:1rem; font-weight:800; }
        .rss-brand-tagline { display:none; }
        .rss-nav { display:flex; align-items:center; gap:1.15rem; }
        .rss-nav a { font-size:.85rem; font-weight:600; color:var(--rss-muted); }
        .rss-nav a:hover { color:#fff; }
        .rss-nav-login { padding:.55rem .9rem; border:1px solid var(--rss-border); border-radius:8px; }
        .rss-hero { padding:clamp(2.5rem,6vw,5.5rem) 0 3.5rem; background:radial-gradient(ellipse at 90% 30%,rgba(106,86,174,.18),transparent 65%); border-bottom:1px solid var(--rss-border); }
        .rss-hero-grid { display:grid; grid-template-columns:1.08fr 1fr; gap:clamp(2rem,5vw,4.5rem); align-items:center; }
        .rss-hero-content { min-width:0; }
        .rss-eyebrow { display:block; font-size:.77rem; font-weight:700; color:var(--rss-coral); letter-spacing:.09em; text-transform:uppercase; margin-bottom:1rem; }
        .rss-hero h1 { font-family:'Poppins',system-ui,sans-serif; font-size:clamp(2.35rem,4.5vw,4rem); font-weight:700; line-height:1.12; letter-spacing:-.045em; margin:0 0 1.25rem; }
        .rss-hero h1 strong { color:var(--rss-coral); font-weight:inherit; }
        .rss-hero-copy { color:var(--rss-muted); font-size:1.05rem; line-height:1.8; margin:0 0 1.6rem; max-width:550px; }
        .rss-primary { display:inline-flex; align-items:center; justify-content:center; gap:.7rem; min-height:50px; background:var(--rss-coral); color:#171019; border:1px solid var(--rss-coral); border-radius:8px; padding:.8rem 1.3rem; font-weight:700; font-size:.96rem; text-align:center; }
        .rss-primary:hover { color:#171019; background:#ffa28d; }
        .rss-plan-note { color:var(--rss-muted); font-size:.82rem; line-height:1.65; margin:1rem 0 0; max-width:490px; }
        .rss-plan-note a,.rss-text-link { color:#f8f4eb; text-decoration:underline; text-underline-offset:4px; }
        .rss-preview { margin:0; min-width:0; padding:1rem; background:#141622; border:1px solid var(--rss-border); border-radius:16px; box-shadow:0 24px 80px rgba(0,0,0,.28); }
        .rss-preview-label { display:flex; justify-content:space-between; gap:.5rem; margin-bottom:.85rem; font-size:.78rem; color:var(--rss-muted); }
        .rss-preview-label strong { color:#fff; }
        .rss-preview-window { max-height:500px; overflow:auto; border-radius:9px; border:1px solid var(--rss-border); scrollbar-width:thin; }
        .rss-preview-window img { width:100%; height:auto; display:block; }
        .rss-preview figcaption { font-size:.76rem; line-height:1.6; color:var(--rss-muted); margin-top:.8rem; }
        .rss-founder { padding:1.25rem 0; color:var(--rss-muted); text-align:center; font-size:.88rem; border-bottom:1px solid var(--rss-border); }
        .rss-founder p { margin:0; } .rss-founder strong { color:#fff; }
        .rss-section { padding:clamp(3rem,6vw,5rem) 0; }
        .rss-section-head { max-width:680px; margin-bottom:2rem; }
        .rss-section h2,.rss-final-cta h2 { font-family:'Poppins',system-ui,sans-serif; font-size:clamp(1.8rem,3vw,2.6rem); line-height:1.2; letter-spacing:-.025em; margin:0 0 .9rem; }
        .rss-section-head p,.rss-card p,.rss-plan p { color:var(--rss-muted); line-height:1.75; margin:0; }
        .rss-step-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1.25rem; }
        .rss-card,.rss-plan { padding:1.5rem; border:1px solid var(--rss-border); border-radius:12px; background:#141622; }
        .rss-step-number { display:inline-flex; justify-content:center; align-items:center; width:34px; height:34px; border-radius:50%; background:rgba(255,122,89,.13); color:var(--rss-coral); font-weight:700; margin-bottom:1.2rem; }
        .rss-card h3,.rss-plan h3 { color:#fff; font-family:'Poppins',system-ui,sans-serif; font-size:1.08rem; line-height:1.4; margin:0 0 .7rem; }
        .rss-performer-note { color:var(--rss-muted); font-size:.85rem; line-height:1.7; margin:1.25rem 0 0; }
        .rss-pricing { border-block:1px solid var(--rss-border); background:#10111c; }
        .rss-plan-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1.25rem; }
        .rss-plan-pro { border-color:rgba(255,122,89,.6); }
        .rss-price { color:#fff; font-size:2.3rem; font-weight:700; margin-bottom:.5rem; }
        .rss-price span { font-size:.9rem; font-weight:400; color:var(--rss-muted); }
        .rss-plan ul { padding-left:1.15rem; color:var(--rss-muted); line-height:1.8; margin:1.1rem 0; }
        .rss-plan li { padding-bottom:.3rem; } .rss-plan li::marker { color:var(--rss-coral); }
        .rss-pricing-links { display:flex; flex-wrap:wrap; align-items:center; gap:1.2rem; margin-top:1.6rem; }
        .rss-module-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; }
        .rss-module-grid .rss-card { padding:1.25rem; } .rss-module-grid p { font-size:.9rem; }
        .rss-final-cta { padding:3rem 0 4rem; text-align:center; }
        .rss-final-cta p { color:var(--rss-muted); line-height:1.7; margin:0 auto 1.5rem; max-width:600px; }
        .rss-footer { border-top:1px solid var(--rss-border); padding:1.5rem 0; color:var(--rss-muted); font-size:.8rem; }
        .rss-footer-inner,.rss-footer-links { display:flex; justify-content:space-between; flex-wrap:wrap; gap:1rem; }
        a:focus-visible { outline:3px solid #ffd66f; outline-offset:5px; }
        @media(max-width:980px) { .rss-hero-grid { gap:1.5rem; } .rss-module-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:760px) { .rss-hero-grid,.rss-plan-grid,.rss-step-grid { grid-template-columns:1fr; } .rss-hero-grid { gap:2rem; } .rss-nav .rss-hire-link { display:none; } .rss-preview { max-width:580px; width:100%; } .rss-preview-window { max-height:390px; } }
        @media(max-width:420px) { .rss-brand-name { font-size:.83rem; } .rss-brand-mark { width:22px; height:22px; } .rss-brand { gap:.45rem; } .rss-nav { gap:.65rem; } .rss-nav a { font-size:.75rem; } .rss-nav-login { padding:.5rem; } .rss-header-inner { gap:.5rem; min-height:66px; } .rss-hero h1 { font-size:2.2rem; } .rss-module-grid { grid-template-columns:1fr; } .rss-primary { width:100%; } }
        @media(prefers-reduced-motion:reduce) { html { scroll-behavior:auto; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/rss_meta_pixel.php'; rss_render_meta_pixel(); ?>
    <header class="rss-header">
        <div class="container rss-header-inner">
            <a class="rss-brand" href="<?= htmlspecialchars($siteBase . '/index.php', ENT_QUOTES, 'UTF-8') ?>">
                <span class="rss-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-width="2.4" stroke-linecap="round"/>
                        <circle cx="9" cy="7" r="2" fill="currentColor"/>
                        <circle cx="15" cy="12" r="2" fill="currentColor"/>
                        <circle cx="7" cy="17" r="2" fill="currentColor"/>
                    </svg>
                </span>
                <span class="rss-brand-text">
                    <span class="rss-brand-name">Ready Set Shows</span>
                    <span class="rss-brand-tagline">Live requests, setlists, and gig tools</span>
                </span>
            </a>
            <nav class="rss-nav <?= $isLoggedIn ? 'rss-nav-auth' : 'rss-nav-guest' ?>" aria-label="Ready Set Shows navigation">
                <a class="rss-hire-link" href="<?= htmlspecialchars($bookBandUrl, ENT_QUOTES, 'UTF-8') ?>">Hire an Artist</a>
                <?php if (!$isLoggedIn): ?>
                    <a class="rss-nav-login" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Log In</a>
                <?php endif; ?>
                <a class="rss-nav-primary" href="<?= htmlspecialchars($primaryNavUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($primaryNavLabel, ENT_QUOTES, 'UTF-8') ?></a>
            </nav>
        </div>
    </header>

    <main>
        <section class="rss-hero" aria-labelledby="rss-headline">
            <div class="container rss-hero-grid">
                <div class="rss-hero-content">
                    <span class="rss-eyebrow">For solo performers &amp; bands</span>
                    <h1 id="rss-headline">Song requests and tips.<br><strong>Straight from their phones.</strong></h1>
                    <p class="rss-hero-copy">Give your audience a way to browse your songs, send requests, and leave a tip. You keep the music going and manage requests from your own dashboard.</p>
                    <a class="rss-primary" href="<?= htmlspecialchars($signupUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($signupLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">&rarr;</span></a>
                    <p class="rss-plan-note">Free accounts include song catalogs, setlist planning, calendar, and finance tools. <strong>Live requests and payments require Pro ($10/month).</strong> <a href="#plans">See what&rsquo;s included</a>.</p>
                </div>
                <figure class="rss-preview">
                    <div class="rss-preview-label"><strong>Your audience&rsquo;s view</strong><span>Actual product screen</span></div>
                    <div class="rss-preview-window" tabindex="0" role="region" aria-label="Scrollable example of the live request page">
                        <img src="<?= htmlspecialchars($screens['public'], ENT_QUOTES, 'UTF-8') ?>" width="1139" height="1213" fetchpriority="high" alt="Ready Set Shows audience page showing Nick Sanzeri's song catalog, tip options, and request buttons for card and Venmo payments.">
                    </div>
                    <figcaption>Fans choose from your catalog and request from their phones. Live request pages are included with Pro.</figcaption>
                </figure>
            </div>
        </section>
        <div class="rss-founder"><div class="container"><p><strong>Built by a working musician.</strong> Nick Sanzeri created Ready Set Shows for the work that happens before, during, and after a gig.</p></div></div>
        <section class="rss-section" id="how-it-works" aria-labelledby="rss-how-heading">
            <div class="container">
                <div class="rss-section-head"><span class="rss-eyebrow">From your catalog to the crowd</span><h2 id="rss-how-heading">Your songs. Their requests. Your call.</h2><p>Start by building your song catalog for free. Add Pro when you&rsquo;re ready to take requests at a show.</p></div>
                <div class="rss-step-grid">
                    <article class="rss-card"><span class="rss-step-number" aria-hidden="true">1</span><h3>Add your songs</h3><p>Build or import your catalog and plan your setlists. These tools are included in your free account.</p></article>
                    <article class="rss-card"><span class="rss-step-number" aria-hidden="true">2</span><h3>Share your request page</h3><p>With Pro, give the audience your QR code or link. They can browse songs, make requests, and tip from their phones.</p></article>
                    <article class="rss-card"><span class="rss-step-number" aria-hidden="true">3</span><h3>Run the show your way</h3><p>See requests in your dashboard, mark songs played, or decline a request. You decide what fits the room.</p></article>
                </div>
                <p class="rss-performer-note">Pro supports tips and paid requests. Connect your Stripe account for card payments and configure your payment options before your first show.</p>
            </div>
        </section>
        <section class="rss-section rss-pricing" id="plans" aria-labelledby="rss-plan-heading">
            <div class="container">
                <div class="rss-section-head"><span class="rss-eyebrow">Start free. Upgrade when you need it.</span><h2 id="rss-plan-heading">Plan your gigs for free.<br>Take live requests with Pro.</h2><p>Creating an account is free. The live audience and payment tools are part of the paid Pro plan.</p></div>
                <div class="rss-plan-grid">
                    <article class="rss-plan"><h3>Free</h3><div class="rss-price">$0 <span>forever</span></div><p>Get your songs and gig details organized.</p><ul><li>Song catalog and setlist planning</li><li>Calendar availability and print tools</li><li>Finance tracking and gig ledger</li><li>Public artist directory listing</li></ul></article>
                    <article class="rss-plan rss-plan-pro"><h3>Pro</h3><div class="rss-price">$10 <span>/ month</span></div><p>Everything in Free, plus the tools for live shows.</p><ul><li>Public request page and QR link</li><li>Live request dashboard, tips, and paid requests</li><li>Saved setlists and Bandsintown export</li><li>Encore follow-ups, contracts, and invoices</li></ul><p class="rss-performer-note">Ready Set Shows takes no platform fee on tips or paid requests. Stripe processing fees apply to card payments.</p></article>
                </div>
                <div class="rss-pricing-links"><a class="rss-primary" href="<?= htmlspecialchars($signupUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($signupLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">&rarr;</span></a><a class="rss-text-link" href="<?= htmlspecialchars($pricingUrl, ENT_QUOTES, 'UTF-8') ?>">Compare all features</a></div>
            </div>
        </section>
        <section class="rss-section" id="tools" aria-labelledby="rss-tools-heading">
            <div class="container">
                <div class="rss-section-head"><span class="rss-eyebrow">Beyond the request page</span><h2 id="rss-tools-heading">Less admin between shows.</h2><p>Your account brings the rest of your gig tools together, too.</p></div>
                <div class="rss-module-grid">
                    <article class="rss-card"><h3>Calendar</h3><p>Check availability across calendars and send clear answers when someone asks for a date.</p></article>
                    <article class="rss-card"><h3>Setlists</h3><p>Keep your song catalog organized and build a set for the room you&rsquo;re playing.</p></article>
                    <article class="rss-card"><h3>Finance</h3><p>Track gig income, tips, expenses, and mileage in one place.</p></article>
                    <article class="rss-card"><h3>Encore <small>&middot; Pro</small></h3><p>Keep venue contacts, booking conversations, and follow-ups from slipping through the cracks.</p></article>
                </div>
            </div>
        </section>
        <section class="rss-final-cta" aria-labelledby="rss-start-heading"><div class="container"><h2 id="rss-start-heading">Start with your next setlist.</h2><p>Create your free account and add your songs. When you&rsquo;re ready for audience requests and tips, Pro is $10/month.</p><a class="rss-primary" href="<?= htmlspecialchars($signupUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($signupLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">&rarr;</span></a></div></section>
    </main>

    <footer class="rss-footer">
        <div class="container rss-footer-inner"><span>Ready Set Shows &copy; <?= date('Y') ?>. Built for working musicians.</span><div class="rss-footer-links"><a href="<?= htmlspecialchars($bookBandUrl, ENT_QUOTES, 'UTF-8') ?>">Hire an artist</a><a href="<?= htmlspecialchars($pricingUrl, ENT_QUOTES, 'UTF-8') ?>">Pricing</a><a href="<?= htmlspecialchars($siteBase . '/privacy.php', ENT_QUOTES, 'UTF-8') ?>">Privacy</a></div></div>
    </footer>
    <?php include __DIR__ . '/feedback_widget.php'; ?>
</body>
</html>
