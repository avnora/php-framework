<?php
/** @var $this \core\View */
?>

<section class="hero">
    <div class="hero-grid-bg"></div>
    <div class="container hero-inner">
        <div class="pill-badge">
            <span class="pulse-dot"></span>
            <span>AvnoraPHP v1.0 &middot; PHP <?= e(PHP_VERSION) ?></span>
        </div>

        <h1>Build Fast.<br><span class="accent-word">Scale Limitlessly.</span></h1>

        <p class="hero-sub">
            A zero-bloat PHP framework engineered for speed, clarity, and security.
            Isolated QueryBuilder, cross-DB Schema Builder, unified Web + API Bearer auth, and a 10-layer security core out of the box.
        </p>

        <div class="hero-actions">
            <a href="#showcase" class="btn-primary btn-lg">Explore the Code</a>
            <div class="cmd-chip" onclick="copyCmd('php avnora serve', this)" title="Click to copy">
                <span class="cmd-prompt">$</span>
                <code>php avnora serve</code>
                <span class="cmd-copy">Copy</span>
            </div>
        </div>

        <div class="hero-metrics">
            <div class="metric">
                <span class="metric-val">10/10</span>
                <span class="metric-lbl">Security Layers</span>
            </div>
            <div class="metric-sep"></div>
            <div class="metric">
                <span class="metric-val">3 Drivers</span>
                <span class="metric-lbl">SQLite &middot; MySQL &middot; Postgres</span>
            </div>
            <div class="metric-sep"></div>
            <div class="metric">
                <span class="metric-val">Zero Magic</span>
                <span class="metric-lbl">Strict Types &amp; Auto-Wiring</span>
            </div>
        </div>
    </div>
</section>

<section id="showcase" class="showcase-section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Developer Experience</span>
            <h2>Clean APIs. Zero boilerplate.</h2>
            <p>Everything you expect from a modern PHP framework — without the heavy bootstrap.</p>
        </div>

        <div class="code-shell">
            <div class="code-topbar">
                <div class="code-tabs" role="tablist">
                    <button class="code-tab active" data-tab="routes">routes/web.php</button>
                    <button class="code-tab" data-tab="schema">migrations/posts.php</button>
                    <button class="code-tab" data-tab="auth">Auth &amp; ORM</button>
                    <button class="code-tab" data-tab="cli">php avnora</button>
                </div>
                <span class="lang-tag">PHP 8.4</span>
            </div>

            <div class="code-panels">
<pre class="code-panel active" id="tab-routes"><code><span class="kw">$router</span>-&gt;<span class="fn">group</span>([<span class="str">'prefix'</span> =&gt; <span class="str">'api'</span>, <span class="str">'middleware'</span> =&gt; [<span class="cls">RateLimitMiddleware</span>::<span class="kw">class</span>]], <span class="kw">function</span> (<span class="kw">$router</span>) {
    <span class="kw">$router</span>-&gt;<span class="fn">get</span>(<span class="str">'/users/{id}'</span>, <span class="kw">function</span> (<span class="kw">$req</span>, <span class="kw">$res</span>) {
        <span class="kw">$user</span> = <span class="fn">db</span>()-&gt;<span class="fn">table</span>(<span class="str">'users'</span>)-&gt;<span class="fn">find</span>(<span class="kw">$req</span>-&gt;<span class="fn">getParam</span>(<span class="num">0</span>));
        <span class="kw">return</span> <span class="kw">$res</span>-&gt;<span class="fn">status</span>(<span class="num">200</span>)-&gt;<span class="fn">json</span>([<span class="str">'user'</span> =&gt; <span class="kw">$user</span>]);
    })-&gt;<span class="fn">name</span>(<span class="str">'api.users.show'</span>);
});</code></pre>

<pre class="code-panel" id="tab-schema"><code><span class="cls">Schema</span>::<span class="fn">create</span>(<span class="str">'posts'</span>, <span class="kw">function</span> (<span class="cls">Blueprint</span> <span class="kw">$table</span>) {
    <span class="kw">$table</span>-&gt;<span class="fn">id</span>();
    <span class="kw">$table</span>-&gt;<span class="fn">foreignId</span>(<span class="str">'user_id'</span>)-&gt;<span class="fn">constrained</span>();
    <span class="kw">$table</span>-&gt;<span class="fn">string</span>(<span class="str">'title'</span>);
    <span class="kw">$table</span>-&gt;<span class="fn">text</span>(<span class="str">'body'</span>)-&gt;<span class="fn">nullable</span>();
    <span class="kw">$table</span>-&gt;<span class="fn">boolean</span>(<span class="str">'published'</span>)-&gt;<span class="fn">default</span>(<span class="kw">false</span>);
    <span class="kw">$table</span>-&gt;<span class="fn">timestamps</span>();
});</code></pre>

<pre class="code-panel" id="tab-auth"><code><span class="cm">// Eager-load relationships without N+1 queries</span>
<span class="kw">$users</span> = <span class="cls">User</span>::<span class="fn">with</span>([<span class="str">'posts'</span>, <span class="str">'profile'</span>]);

<span class="cm">// Issue a SHA-256 Bearer token for API &amp; AvnoraCap mobile clients</span>
<span class="kw">$token</span> = <span class="cls">Auth</span>::<span class="fn">createToken</span>(<span class="kw">$user</span>, <span class="str">'mobile-app'</span>);
<span class="kw">$current</span> = <span class="cls">Auth</span>::<span class="fn">user</span>(); <span class="cm">// Resolves Session or Bearer token</span></code></pre>

<pre class="code-panel" id="tab-cli"><code>$ php avnora test
  [PASS] CoreTest::testQueryBuilderIsolation
  [PASS] CoreTest::testNamedRoutesAndRouteHelper
  [PASS] CoreTest::testSchemaCreateHasTableAndDrop
  [PASS] CoreTest::testAutoWiringContainer
Tests: 4 passed, 0 failed

$ php avnora security:audit
Score: 10/10 layers verified.</code></pre>
            </div>
        </div>
    </div>
</section>

<section id="features" class="features-section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Core Architecture</span>
            <h2>Built to compete. Designed to stay fast.</h2>
            <p>Every subsystem lives cleanly inside <code class="inline-code">core/</code> with zero external framework bloat.</p>
        </div>

        <div class="bento-grid">
            <div class="bento-card">
                <div class="bento-icon">01</div>
                <h3>Router &amp; Auto-Wiring DI</h3>
                <p>Named routes, route groups, controller &amp; Express-style middleware pipelines, and <code class="inline-code">ReflectionClass</code> auto-wiring.</p>
            </div>
            <div class="bento-card">
                <div class="bento-icon">02</div>
                <h3>Isolated QueryBuilder</h3>
                <p>Every <code class="inline-code">db()-&gt;table()</code> call returns a fresh QueryBuilder instance so nested queries never collide.</p>
            </div>
            <div class="bento-card">
                <div class="bento-icon">03</div>
                <h3>Cross-DB Schema &amp; ORM</h3>
                <p>Fluent migrations and <code class="inline-code">hasOne</code> / <code class="inline-code">hasMany</code> / <code class="inline-code">belongsTo</code> relations across SQLite, MySQL, and Postgres.</p>
            </div>
            <div class="bento-card">
                <div class="bento-icon">04</div>
                <h3>Unified Web + API Auth</h3>
                <p>Session auth with fixation protection plus Sanctum-style SHA-256 Bearer tokens built directly into <code class="inline-code">Auth</code>.</p>
            </div>
            <div class="bento-card">
                <div class="bento-icon">05</div>
                <h3>10-Layer Security Core</h3>
                <p>Hardened HTTP headers, CSRF, rate limiting, AES-256-GCM encryption, path-traversal guards, and MIME upload checks.</p>
            </div>
            <div class="bento-card">
                <div class="bento-icon">06</div>
                <h3>Built-in CLI &amp; Test Runner</h3>
                <p>Run <code class="inline-code">php avnora serve</code>, <code class="inline-code">migrate</code>, <code class="inline-code">make:*</code>, <code class="inline-code">route:list</code>, <code class="inline-code">security:audit</code>, and <code class="inline-code">test</code>.</p>
            </div>
        </div>
    </div>
</section>

<section id="cli" class="cli-banner-section">
    <div class="container">
        <div class="cli-banner">
            <div>
                <span class="eyebrow">Ready in seconds</span>
                <h2>Start building with AvnoraPHP</h2>
                <p>One CLI for migrations, scaffolding, security audits, and tests.</p>
            </div>
            <div class="cli-commands">
                <div class="cmd-row" onclick="copyCmd('php avnora migrate', this)"><code>php avnora migrate</code><span>Copy</span></div>
                <div class="cmd-row" onclick="copyCmd('php avnora test', this)"><code>php avnora test</code><span>Copy</span></div>
                <div class="cmd-row" onclick="copyCmd('php avnora security:audit', this)"><code>php avnora security:audit</code><span>Copy</span></div>
            </div>
        </div>
    </div>
</section>

<style>
    .hero {
        position: relative;
        padding: 5.5rem 0 4.5rem;
        overflow: hidden;
    }

    .hero-grid-bg {
        position: absolute;
        inset: 0;
        background-image:
            radial-gradient(ellipse 70% 50% at 50% -10%, rgba(151, 100, 225, 0.22), transparent 70%),
            linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 48px 48px, 48px 48px;
        mask-image: linear-gradient(to bottom, black 55%, transparent 100%);
        pointer-events: none;
    }

    .hero-inner {
        position: relative;
        text-align: center;
        max-width: 820px;
    }

    .pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        background: var(--nx-surface);
        border: 1px solid var(--nx-border);
        color: var(--nx-text-muted);
        font-size: 0.82rem;
        font-weight: 500;
        margin-bottom: 1.75rem;
    }

    .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--nx-accent);
        box-shadow: 0 0 0 4px rgba(151, 100, 225, 0.25);
    }

    .hero h1 {
        font-size: var(--nx-display-size);
        line-height: var(--nx-display-line);
        letter-spacing: var(--nx-display-track);
        margin-bottom: 1.25rem;
    }

    .accent-word {
        color: var(--nx-accent);
    }

    .hero-sub {
        font-size: 1.125rem;
        color: var(--nx-text-muted);
        max-width: 640px;
        margin: 0 auto 2.25rem;
    }

    .hero-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.85rem;
        flex-wrap: wrap;
        margin-bottom: 3rem;
    }

    .btn-lg {
        padding: 0.78rem 1.5rem;
        font-size: 0.95rem;
    }

    .cmd-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        background: var(--nx-surface);
        border: 1px solid var(--nx-border);
        border-radius: 8px;
        padding: 0.7rem 1rem;
        cursor: pointer;
        font-family: var(--nx-font-mono);
        font-size: 0.88rem;
        transition: border-color var(--nx-motion-fast);
    }

    .cmd-chip:hover {
        border-color: var(--nx-accent);
    }

    .cmd-prompt {
        color: var(--nx-accent);
        font-weight: 700;
    }

    .cmd-copy {
        font-family: var(--nx-font-sans);
        font-size: 0.75rem;
        color: var(--nx-text-subtle);
        padding: 0.15rem 0.45rem;
        background: var(--nx-surface-sunken);
        border-radius: 4px;
    }

    .hero-metrics {
        display: inline-flex;
        align-items: center;
        gap: 2rem;
        padding: 1rem 2rem;
        background: var(--nx-surface);
        border: 1px solid var(--nx-border);
        border-radius: 12px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .metric {
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .metric-val {
        font-weight: 600;
        font-size: 1rem;
        color: var(--nx-text);
    }

    .metric-lbl {
        font-size: 0.78rem;
        color: var(--nx-text-subtle);
    }

    .metric-sep {
        width: 1px;
        height: 28px;
        background: var(--nx-border);
    }

    .section-head {
        text-align: center;
        max-width: 620px;
        margin: 0 auto 2.75rem;
    }

    .eyebrow {
        display: inline-block;
        font-size: 0.78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--nx-accent);
        margin-bottom: 0.6rem;
    }

    .section-head h2 {
        font-size: var(--nx-h2-size);
        line-height: var(--nx-h2-line);
        letter-spacing: var(--nx-h2-track);
        margin-bottom: 0.6rem;
    }

    .section-head p {
        color: var(--nx-text-muted);
        font-size: 1rem;
    }

    .showcase-section, .features-section {
        padding: 4.5rem 0;
    }

    .code-shell {
        max-width: 900px;
        margin: 0 auto;
        background: var(--nx-surface-sunken);
        border: 1px solid var(--nx-border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.45);
    }

    .code-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: var(--nx-surface);
        border-bottom: 1px solid var(--nx-border);
        padding: 0 1rem;
        overflow-x: auto;
    }

    .code-tabs {
        display: flex;
        gap: 0.25rem;
    }

    .code-tab {
        background: none;
        border: none;
        border-bottom: 2px solid transparent;
        color: var(--nx-text-muted);
        font-family: var(--nx-font-mono);
        font-size: 0.82rem;
        padding: 0.85rem 0.9rem;
        cursor: pointer;
        white-space: nowrap;
        transition: color var(--nx-motion-fast), border-color var(--nx-motion-fast);
    }

    .code-tab:hover {
        color: var(--nx-text);
    }

    .code-tab.active {
        color: var(--nx-text);
        border-bottom-color: var(--nx-accent);
    }

    .lang-tag {
        font-family: var(--nx-font-mono);
        font-size: 0.75rem;
        color: var(--nx-text-subtle);
        padding-left: 1rem;
    }

    .code-panel {
        display: none;
        padding: 1.75rem;
        font-family: var(--nx-font-mono);
        font-size: 0.9rem;
        line-height: 1.65;
        overflow-x: auto;
        color: var(--nx-text);
    }

    .code-panel.active {
        display: block;
    }

    .kw { color: #C9ACFE; }
    .fn { color: #9764E1; }
    .cls { color: #7DD3FC; }
    .str { color: #86EFAC; }
    .num { color: #FDE047; }
    .cm { color: #7E8082; font-style: italic; }

    .bento-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
    }

    .bento-card {
        background: var(--nx-surface);
        border: 1px solid var(--nx-border);
        border-radius: 12px;
        padding: 1.75rem;
        transition: border-color var(--nx-motion-base), transform var(--nx-motion-base);
    }

    .bento-card:hover {
        border-color: var(--nx-accent);
        transform: translateY(-2px);
    }

    .bento-icon {
        font-family: var(--nx-font-mono);
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--nx-accent-hover);
        background: rgba(151, 100, 225, 0.14);
        border: 1px solid rgba(151, 100, 225, 0.30);
        display: inline-block;
        padding: 0.25rem 0.55rem;
        border-radius: 6px;
        margin-bottom: 1rem;
    }

    .bento-card h3 {
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
    }

    .bento-card p {
        font-size: 0.92rem;
        color: var(--nx-text-muted);
        line-height: 1.6;
    }

    .inline-code {
        font-family: var(--nx-font-mono);
        font-size: 0.84em;
        background: var(--nx-surface-sunken);
        padding: 0.15rem 0.35rem;
        border-radius: 4px;
        color: var(--nx-text);
    }

    .cli-banner-section {
        padding: 2rem 0 1rem;
    }

    .cli-banner {
        background: var(--nx-surface);
        border: 1px solid var(--nx-border);
        border-radius: 14px;
        padding: 2.5rem;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        align-items: center;
    }

    .cli-banner h2 {
        font-size: var(--nx-h2-size);
        margin-bottom: 0.5rem;
    }

    .cli-banner p {
        color: var(--nx-text-muted);
    }

    .cli-commands {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }

    .cmd-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--nx-surface-sunken);
        border: 1px solid var(--nx-border);
        border-radius: 8px;
        padding: 0.7rem 1rem;
        font-family: var(--nx-font-mono);
        font-size: 0.86rem;
        cursor: pointer;
        transition: border-color var(--nx-motion-fast);
    }

    .cmd-row:hover {
        border-color: var(--nx-accent);
    }

    .cmd-row span {
        font-family: var(--nx-font-sans);
        font-size: 0.75rem;
        color: var(--nx-text-subtle);
    }

    @media (max-width: 900px) {
        .bento-grid { grid-template-columns: repeat(2, 1fr); }
        .cli-banner { grid-template-columns: 1fr; }
    }

    @media (max-width: 640px) {
        .bento-grid { grid-template-columns: 1fr; }
        .metric-sep { display: none; }
        .hero-metrics { gap: 1.25rem; }
    }
</style>

<script>
    document.querySelectorAll('.code-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.code-tab').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.code-panel').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
        });
    });

    function copyCmd(text, el) {
        navigator.clipboard?.writeText(text);
        const label = el.querySelector('.cmd-copy, span:last-child');
        if (label) {
            const orig = label.textContent;
            label.textContent = 'Copied!';
            setTimeout(() => { label.textContent = orig; }, 1400);
        }
    }
</script>
