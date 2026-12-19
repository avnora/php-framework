<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e(env('APP_NAME', 'AvnoraPHP')) ?> — Engineering What's Next.</title>
    <link rel="icon" href="/assets/favicon/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/assets/favicon/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/assets/favicon/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/brand/tokens.css">
    <style>
        @font-face {
            font-family: "Inter";
            src: url("/assets/fonts/Inter.woff2") format("woff2");
            font-weight: 100 900;
            font-display: swap;
        }
        @font-face {
            font-family: "JetBrains Mono";
            src: url("/assets/fonts/JetBrainsMono-Regular.woff2") format("woff2");
            font-weight: 400;
            font-display: swap;
        }
        @font-face {
            font-family: "JetBrains Mono";
            src: url("/assets/fonts/JetBrainsMono-Bold.woff2") format("woff2");
            font-weight: 700;
            font-display: swap;
        }

        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        html:root[data-theme="dark"],
        html:root[data-theme="light"] {
            --nx-accent: #9764E1;
            --nx-accent-hover: #C9ACFE;
            --nx-accent-text: #C9ACFE;
            --nx-on-accent: #101214;
        }

        body {
            font-family: var(--nx-font-sans);
            background-color: var(--nx-bg);
            color: var(--nx-text);
            line-height: 1.6;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        body.menu-open {
            overflow: hidden;
        }

        h1, h2, h3, h4 {
            font-family: var(--nx-font-sans);
            font-weight: 600;
            letter-spacing: -0.025em;
        }

        .nx-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(11, 13, 14, 0.82);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--nx-border);
        }

        .container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        nav {
            height: 68px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        .logo img {
            height: 30px;
            width: auto;
            display: block;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .nav-links a {
            color: var(--nx-text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color var(--nx-motion-fast) var(--nx-motion-ease);
        }

        .nav-links a:hover {
            color: var(--nx-text);
        }

        .btn-primary {
            background: var(--nx-accent);
            color: var(--nx-on-accent) !important;
            padding: 0.6rem 1.25rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background var(--nx-motion-fast) var(--nx-motion-ease), transform var(--nx-motion-fast) var(--nx-motion-ease);
        }

        .btn-primary:hover {
            background: var(--nx-accent-hover);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--nx-surface);
            color: var(--nx-text) !important;
            padding: 0.6rem 1.25rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid var(--nx-border);
            cursor: pointer;
            transition: background var(--nx-motion-fast) var(--nx-motion-ease), border-color var(--nx-motion-fast) var(--nx-motion-ease);
        }

        .btn-secondary:hover {
            background: var(--nx-surface-sunken);
            border-color: var(--nx-border-strong);
        }

        .sidebar {
            position: fixed;
            top: 0;
            right: -100%;
            width: 280px;
            height: 100%;
            background: var(--nx-surface);
            z-index: 1000;
            padding: 5.5rem 1.75rem 2rem;
            transition: right 0.3s var(--nx-motion-ease);
            border-left: 1px solid var(--nx-border);
        }

        .sidebar.active {
            right: 0;
        }

        .sidebar-links {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .sidebar-links a {
            color: var(--nx-text);
            text-decoration: none;
            font-size: 1.05rem;
            font-weight: 600;
        }

        .overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            z-index: 999;
            display: none;
        }

        .overlay.active {
            display: block;
        }

        .menu-btn {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            padding: 8px;
        }

        .menu-btn span {
            width: 22px;
            height: 2px;
            background: var(--nx-text);
            transition: 0.25s;
        }

        .menu-btn.active span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
        .menu-btn.active span:nth-child(2) { opacity: 0; }
        .menu-btn.active span:nth-child(3) { transform: rotate(-45deg) translate(5px, -5px); }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .menu-btn { display: flex; }
        }

        .nx-footer {
            margin-top: 6rem;
            padding: 2.5rem 0;
            border-top: 1px solid var(--nx-border);
            color: var(--nx-text-subtle);
            font-size: 0.875rem;
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .footer-links {
            display: flex;
            gap: 1.5rem;
        }

        .footer-links a {
            color: var(--nx-text-muted);
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--nx-text);
        }
    </style>
</head>
<body>
    <div class="overlay" id="overlay"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-links">
            <a href="#features" onclick="toggleMenu()">Core</a>
            <a href="#showcase" onclick="toggleMenu()">Code</a>
            <a href="#cli" onclick="toggleMenu()">CLI</a>
            <a href="#showcase" class="btn-primary" onclick="toggleMenu()">Get Started</a>
        </div>
    </div>

    <header class="nx-header">
        <div class="container">
            <nav>
                <a href="/" class="logo">
                    <img src="/assets/brand/logo-dark.svg" alt="AvnoraPHP">
                </a>
                <div class="nav-links">
                    <a href="#features">Core</a>
                    <a href="#showcase">Code</a>
                    <a href="#cli">CLI</a>
                    <a href="#showcase" class="btn-primary">Get Started</a>
                </div>
                <div class="menu-btn" id="menuBtn" onclick="toggleMenu()">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </nav>
        </div>
    </header>

    <main>
        {{content}}
    </main>

    <footer class="nx-footer">
        <div class="container footer-inner">
            <div>&copy; <?= date('Y') ?> <strong>AVNORA</strong> — Engineering What's Next. Open-source frameworks and developer tools.</div>
            <div class="footer-links">
                <a href="#features">Core</a>
                <a href="#showcase">Code</a>
                <a href="#cli">CLI</a>
            </div>
        </div>
    </footer>

    <script>
        function toggleMenu() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
            document.getElementById('menuBtn').classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }
        document.getElementById('overlay').onclick = toggleMenu;
    </script>
</body>
</html>
