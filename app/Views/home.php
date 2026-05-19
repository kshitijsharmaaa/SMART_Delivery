<style>
.home-hero {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
    min-height: calc(100vh - 72px);
    align-items: stretch;
}

/* Left panel */
.home-left {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 5rem 4rem 5rem 5rem;
    background: linear-gradient(145deg, #251508 0%, #1e1008 60%, #1a0f07 100%);
    position: relative;
    overflow: hidden;
}
.home-left::before {
    content: '';
    position: absolute;
    width: 500px; height: 500px;
    top: -120px; left: -120px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(240,180,41,0.10), transparent 65%);
    pointer-events: none;
}
.home-left::after {
    content: '';
    position: absolute;
    width: 340px; height: 340px;
    bottom: -80px; right: -60px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(45,212,191,0.06), transparent 65%);
    pointer-events: none;
}

.home-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.42rem 1rem;
    border-radius: 999px;
    background: rgba(240,180,41,0.10);
    border: 1px solid rgba(240,180,41,0.28);
    color: var(--accent);
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.13em;
    text-transform: uppercase;
    width: fit-content;
    margin-bottom: 1.6rem;
    animation: fadeUp 0.5s ease both;
}

.home-heading {
    margin: 0 0 0.8rem;
    font-family: var(--font-display);
    font-size: clamp(2.8rem, 4.5vw, 5rem);
    font-weight: 900;
    line-height: 1.0;
    letter-spacing: 0.01em;
    color: var(--text);
    animation: fadeUp 0.52s ease 0.07s both;
}
.home-heading .accent {
    color: var(--accent);
    display: block;
}

.home-sub {
    color: var(--text-dim);
    font-size: 1.05rem;
    max-width: 400px;
    line-height: 1.7;
    margin: 0 0 2.8rem;
    animation: fadeUp 0.54s ease 0.14s both;
}

.home-features {
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
    animation: fadeUp 0.56s ease 0.22s both;
}
.home-feature {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.92rem;
    color: var(--text-dim);
}
.home-feature-dot {
    width: 32px; height: 32px;
    border-radius: 10px;
    background: rgba(240,180,41,0.10);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    color: var(--accent);
}

/* Right panel */
.home-right {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4rem 3rem;
    background: var(--bg-card);
    border-left: 1px solid var(--line-strong);
}

.home-signin-card {
    width: 100%;
    max-width: 420px;
    animation: fadeUp 0.5s ease 0.1s both;
}
.home-signin-card h2 {
    font-family: var(--font-display);
    font-size: 2.2rem;
    font-weight: 900;
    letter-spacing: 0.02em;
    margin: 0 0 0.45rem;
    color: var(--text);
}
.home-signin-sub {
    color: var(--text-dim);
    font-size: 0.95rem;
    margin: 0 0 2.2rem;
    line-height: 1.55;
}

.home-signin-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 1.1rem 1.4rem;
    border-radius: 12px;
    background: var(--accent);
    color: #1a0f07;
    text-decoration: none;
    font-weight: 700;
    font-size: 1rem;
    transition: transform 0.2s cubic-bezier(0.34,1.56,0.64,1), box-shadow 0.2s ease;
    box-shadow: 0 8px 28px rgba(240,180,41,0.30);
    margin-bottom: 1rem;
    box-sizing: border-box;
}
.home-signin-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 36px rgba(240,180,41,0.42);
    color: #1a0f07;
}
.home-signin-btn-inner {
    display: flex;
    align-items: center;
    gap: 0.9rem;
}
.home-signin-avatar {
    width: 42px; height: 42px;
    border-radius: 10px;
    background: rgba(26,15,7,0.20);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.home-signin-label { display: flex; flex-direction: column; text-align: left; }
.home-signin-label span { font-size: 0.73rem; opacity: 0.75; letter-spacing: 0.07em; text-transform: uppercase; }
.home-signin-label strong { font-size: 1.05rem; }

.home-divider {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    margin: 1.4rem 0;
    color: var(--muted);
    font-size: 0.82rem;
}
.home-divider::before, .home-divider::after {
    content: ''; flex: 1; height: 1px; background: var(--line-strong);
}

.home-register-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 0.95rem 1.4rem;
    border-radius: 12px;
    border: 1.5px solid var(--line-strong);
    background: var(--bg-card2);
    color: var(--text);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.96rem;
    gap: 0.6rem;
    transition: border-color 0.18s, background 0.18s, transform 0.2s cubic-bezier(0.34,1.56,0.64,1);
    box-sizing: border-box;
}
.home-register-btn:hover {
    border-color: rgba(240,180,41,0.5);
    background: rgba(240,180,41,0.06);
    transform: translateY(-2px);
    color: var(--text);
}

.home-trust {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 2rem;
    font-size: 0.8rem;
    color: var(--muted);
}
.home-trust svg { color: var(--accent); }

@media (max-width: 860px) {
    .home-hero { grid-template-columns: 1fr; min-height: unset; }
    .home-left { padding: 3rem 1.5rem 2.5rem; }
    .home-left::before, .home-left::after { display: none; }
    .home-right { padding: 2.5rem 1.5rem 3rem; border-left: none; border-top: 1px solid var(--line-strong); }
}
</style>

<?php $customerLogin = route_url('login') . '&role=customer'; ?>

<div class="home-hero">

    <!-- Left: branding -->
    <div class="home-left">
        <div class="home-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            Real-Time Tracking
        </div>

        <h1 class="home-heading">
            Smart Goods
            <span class="accent">Delivery Tracking</span>
        </h1>
        <p class="home-sub">Shop groceries, place orders, and watch your delivery arrive in real time — all from one dashboard.</p>

        <div class="home-features">
            <div class="home-feature">
                <div class="home-feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                Browse &amp; order from our full product catalog
            </div>
            <div class="home-feature">
                <div class="home-feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                Live order status &amp; delivery location updates
            </div>
            <div class="home-feature">
                <div class="home-feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.5 2 2 0 0 1 3.6 1.36h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 9a16 16 0 0 0 6 6l.94-.94a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16z"/></svg>
                </div>
                Support tickets answered directly by our team
            </div>
        </div>
    </div>

    <!-- Right: sign-in -->
    <div class="home-right">
        <div class="home-signin-card">
            <h2>Welcome back</h2>
            <p class="home-signin-sub">Sign in to your account to start shopping and track your deliveries.</p>

            <a class="home-signin-btn" href="<?= e($customerLogin) ?>">
                <div class="home-signin-btn-inner">
                    <div class="home-signin-avatar">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                    <div class="home-signin-label">
                        <span>Continue as</span>
                        <strong>Customer</strong>
                    </div>
                </div>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>

            <div class="home-divider">or</div>

            <a class="home-register-btn" href="<?= e(route_url('register')) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                Create a new account
            </a>

            <div class="home-trust">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Your data is safe and never shared
            </div>
        </div>
    </div>

</div>
