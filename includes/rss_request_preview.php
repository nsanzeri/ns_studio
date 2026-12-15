<?php
// Static audience-page example; no requests or payments are submitted here.
$previewSongs = [
    ['24K Magic', 'Bruno Mars'],
    ['5-1-5-0', 'Dierks Bentley'],
    ['50 Ways To Leave Your Lover', 'Paul Simon'],
    ['Ace Of Spades', 'Motörhead'],
    ['Addicted To Love', 'Robert Palmer'],
    ['Adventure of a Lifetime', 'Coldplay'],
    ['Aeroplane', 'Red Hot Chili Peppers'],
    ['Africa', 'Toto'],
    ['After The Lovin', 'Engelbert Humperdinck'],
    ['Afternoon Delight', 'Starland Vocal Band'],
    ['Ah Leah', 'Donnie Iris'],
    ["Ain't No Sunshine", 'Bill Withers'],
    ['All Night Long', 'Lionel Richie'],
];
?>
<div class="rss-request-demo" role="img" aria-label="Example audience request page for Nick Sanzeri at Moretti's Morton Grove, with song search, alphabetical filters, card and Venmo request options, and a floating toolbar for tips, merch, reviews, mailing list signup, and song suggestions.">
    <div class="rss-demo-card" aria-hidden="true">
        <div class="rss-demo-identity">
            <div class="rss-demo-avatar"><img src="<?= htmlspecialchars($assetBase . '/img/blueprint-hero-nick.jpg', ENT_QUOTES, 'UTF-8') ?>" alt=""></div>
            <div class="rss-demo-badge">Live requests for<br><strong>Nick Sanzeri</strong></div>
        </div>
        <div class="rss-demo-event"><strong>Thr Dec 3</strong> &nbsp;-&nbsp; Moretti&rsquo;s Morton Grove</div>
        <div class="rss-demo-links"><span><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a16 16 0 0 1 0 20M12 2a16 16 0 0 0 0 20"/></svg></span><span><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v5m8-5v5M3 10h18M8 14h1m3 0h1m3 0h1M8 18h1m3 0h1"/></svg></span></div>
        <div class="rss-demo-filter">
            <span class="rss-demo-search">Search 305 songs</span><b>Filter</b>
            <span class="rss-demo-key selected">All</span><span class="rss-demo-key">#</span>
            <?php foreach (range('A', 'Z') as $letter): ?>
                <span class="rss-demo-key <?= in_array($letter, ['Q', 'X', 'Z'], true) ? 'muted' : '' ?>"><?= $letter ?></span>
            <?php endforeach; ?>
            <span class="rss-demo-sort"><b>Sort</b><span class="rss-demo-key selected">Title</span><span class="rss-demo-key">Artist</span></span>
        </div>
        <div class="rss-demo-songs">
            <?php foreach ($previewSongs as $index => [$title, $artist]): ?>
                <div class="rss-demo-song">
                    <div class="rss-demo-song-heading"><div><strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong><div><?= htmlspecialchars($artist, ENT_QUOTES, 'UTF-8') ?></div></div><span><?= $index === 2 ? '&uarr;' : '&darr;' ?></span></div>
                    <?php if ($index === 2): ?>
                        <div class="rss-demo-request">
                            <div class="rss-demo-amounts"><span class="active">$5</span><span>$10</span><span>$20</span><span>Other</span></div>
                            <span class="rss-demo-field">Mike</span><span class="rss-demo-field placeholder">Optional note</span>
                            <span class="rss-demo-payment card">Request with card</span><span class="rss-demo-payment">Request with Venmo</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="rss-demo-actions" aria-hidden="true"><span>Tip &darr;</span><span>Merch</span><span>Leave a review</span><span>Join list &darr;</span><span>Learn this song &darr;</span></div>
</div>
