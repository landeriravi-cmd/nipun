<?php
require_once dirname(__DIR__) . '/config/app_config.php';

if (empty($_SESSION['saas_csrf_token'])) {
    $_SESSION['saas_csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nipun India — National School ERP &amp; SaaS Platform</title>
    <meta name="description" content="Nipun India is a national-grade school management ERP and SaaS platform for institutions across India — admissions, academics, fees, attendance, compliance-ready workflows, and multi-campus operations on one stack.">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/index.css?v=8">
</head>
<body>
    <div class="gov-strip">
        <div class="container gov-strip-inner">
            <span><i class="fas fa-landmark"></i> National School ERP Initiative</span>
            <span><i class="fas fa-shield-alt"></i> Secure | Compliant | Scalable</span>
            <span><i class="fas fa-headset"></i> Helpdesk: +91-XXXXXXXXXX</span>
        </div>
    </div>

    <!-- Full-width edge-to-edge green ribbon -->
    <div class="green-ribbon">
        <div class="container green-ribbon-inner">
            <button type="button" class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="mainNav">
                <i class="fas fa-bars"></i>
            </button>
            <nav id="mainNav" class="main-nav" aria-label="Primary navigation">
                <a href="#home"><i class="fas fa-home"></i> Home</a>
                <a href="#services"><i class="fas fa-th-large"></i> Services</a>
                <a href="#services">Core Modules</a>
                <a href="#affiliated-centers">Affiliated Centers</a>
                <a href="#gallery">Gallery</a>
                <a href="#why-choose">Why Choose Us</a>
                <a href="#process">Implementation</a>
                <a href="#demo-register">Request Demo</a>
                <a href="#contact">Contact</a>
                <a href="pages/franchise-registration.php" class="register-btn"><i class="fas fa-user-plus" aria-hidden="true"></i> Create an account</a>
                <a href="auth/login.php" class="login-btn"><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Client Login</a>
            </nav>
        </div>
    </div>

    <!-- Brand band below green ribbon (brand placed on the right, professional layout) -->
    <header class="site-header brand-band">
        <div class="container brand-band-inner">
            <div class="brand-tagline">
                <p class="brand-tag-eyebrow"><i class="fas fa-flag"></i> Government-aligned Education Platform</p>
                <p class="brand-tag-line">Unified digital administration for schools, colleges &amp; institutions across India.</p>
            </div>
            <a class="brand brand-right" href="index.php">
                <span class="brand-text-wrap">
                    <span class="brand-name">Nipun India</span>
                    <span class="brand-sub">National School &amp; College ERP</span>
                </span>
                <span class="brand-icon"><i class="fas fa-graduation-cap"></i></span>
            </a>
        </div>
    </header>

    <section class="hero" id="home">
        <div class="container">
            <div class="hero-grid">
                <div class="hero-content">
                    <p class="kicker">Government-ready education platform</p>
                    <h1>Unified Digital Administration for Schools and Institutions</h1>
                    <p>
                        Nipun India provides a centralized, transparent, and auditable ERP framework for admissions,
                        academics, examinations, finance, communication, and governance operations.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#demo-register">Request Official Demo</a>
                        <a class="btn btn-outline" href="#services">View Modules</a>
                        <a class="btn btn-register" href="pages/franchise-registration.php"><i class="fas fa-user-plus" aria-hidden="true"></i> Create an account</a>
                    </div>
                </div>
                <div class="hero-visual">
                    <img src="assets/images/home/sc6.png" alt="Nipun India platform preview" onerror="this.onerror=null;this.src='assets/images/home/sc%206.png';">
                </div>
            </div>
        </div>
    </section>

    <section class="stats-strip" id="overview">
        <div class="container hp-trust-inner">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>250+</h3>
                    <p>Institutions Supported</p>
                </div>
                <div class="stat-card">
                    <h3>99.9%</h3>
                    <p>Service Availability Goal</p>
                </div>
                <div class="stat-card">
                    <h3>40+</h3>
                    <p>Administrative Workflows</p>
                </div>
                <div class="stat-card">
                    <h3>24x7</h3>
                    <p>Monitoring &amp; Support</p>
                </div>
            </div>
        </div>
    </section>

    <section id="services" class="section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Core Modules</p>
                <h2>Primary Administrative Services</h2>
                <p>Standardized modules for institutional operations, academic delivery, and accountability.</p>
            </header>

            <div class="module-grid">
                <article class="module-card">
                    <i class="fas fa-book-open"></i>
                    <h3>Academic Management</h3>
                    <p>Curriculum, classes, sections, timetable, faculty allocation, and lesson planning.</p>
                </article>
                <article class="module-card">
                    <i class="fas fa-user-graduate"></i>
                    <h3>Student Lifecycle</h3>
                    <p>Admissions, enrollment, ID management, profile records, and progression tracking.</p>
                </article>
                <article class="module-card">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h3>Fee &amp; Accounts</h3>
                    <p>Fee schedules, demand generation, receipts, due reports, and reconciliation support.</p>
                </article>
                <article class="module-card">
                    <i class="fas fa-award"></i>
                    <h3>Examination</h3>
                    <p>Exam setup, marks entry, result publishing, and certificate processing workflows.</p>
                </article>
                <article class="module-card">
                    <i class="fas fa-calendar-check"></i>
                    <h3>Attendance</h3>
                    <p>Daily student/staff attendance, absentee reports, and parent notification support.</p>
                </article>
                <article class="module-card">
                    <i class="fas fa-comments"></i>
                    <h3>Communication</h3>
                    <p>Alerts through SMS, email, and app notices for operational and academic updates.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section alt-section">
        <div class="container two-col">
            <div class="image-wrap">
                <img src="assets/images/home/sc7.png" alt="School ERP workflow screen" onerror="this.onerror=null;this.src='assets/images/home/sc%207.png';">
            </div>
            <div>
                <p class="kicker">Operational Note</p>
                <h2>Single-window digital operations</h2>
                <p>
                    Designed for institutions requiring strict process visibility and centralized control, with
                    role-based access and traceable activity records.
                </p>
                <ul class="bullet-list">
                    <li>Role-based access control for admin, staff, and support teams</li>
                    <li>Institution-level data isolation and structured permissions</li>
                    <li>Action history for key updates and operational transparency</li>
                    <li>Scalable architecture for single and multi-campus institutions</li>
                </ul>
            </div>
        </div>
    </section>

    <section id="integrations" class="section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Technology Integrations</p>
                <h2>Commonly used connected services</h2>
            </header>
            <div class="chip-grid">
                <span class="chip"><i class="fas fa-comments"></i> WhatsApp</span>
                <span class="chip"><i class="fas fa-fingerprint"></i> Biometric</span>
                <span class="chip"><i class="fas fa-wallet"></i> Payment Gateway</span>
                <span class="chip"><i class="fas fa-qrcode"></i> Barcode</span>
                <span class="chip"><i class="fas fa-bus"></i> Vehicle Tracking</span>
                <span class="chip"><i class="fas fa-video"></i> Virtual Class</span>
                <span class="chip"><i class="fas fa-file-signature"></i> E-Exam</span>
                <span class="chip"><i class="fas fa-chart-line"></i> Reporting</span>
            </div>
        </div>
    </section>

    <section id="process" class="section alt-section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Implementation Framework</p>
                <h2>Step-by-step rollout model</h2>
            </header>
            <div class="process-grid">
                <div class="process-card"><strong>01</strong><h3>Requirement Collection</h3><p>Institution process mapping and stakeholder inputs.</p></div>
                <div class="process-card"><strong>02</strong><h3>System Configuration</h3><p>Role setup, module configuration, and baseline data mapping.</p></div>
                <div class="process-card"><strong>03</strong><h3>Training &amp; UAT</h3><p>Staff training with guided user acceptance testing.</p></div>
                <div class="process-card"><strong>04</strong><h3>Go-Live &amp; Support</h3><p>Controlled launch with post-go-live monitoring support.</p></div>
            </div>
        </div>
    </section>

    <section id="demo-register" class="section">
        <div class="container narrow">
            <header class="section-head left">
                <p class="kicker">Product Walkthrough</p>
                <h2>Request a guided demo</h2>
                <p>Submit details for an official product presentation and implementation briefing.</p>
            </header>

            <form id="demoForm" class="demo-form" action="#" method="post" novalidate>
                <input type="hidden" name="csrf_token" id="demo-csrf" value="<?php echo htmlspecialchars($_SESSION['saas_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="demo-form-hp" aria-hidden="true">
                    <label for="demo-website">Leave blank</label>
                    <input type="text" id="demo-website" name="website" tabindex="-1" autocomplete="off" value="">
                </div>
                <div class="demo-row">
                    <div class="demo-group">
                        <label for="demo-school">School / trust <span class="req">*</span></label>
                        <input type="text" id="demo-school" name="school_name" required autocomplete="organization" placeholder="School name">
                    </div>
                    <div class="demo-group">
                        <label for="demo-contact">Your name <span class="req">*</span></label>
                        <input type="text" id="demo-contact" name="contact_name" required autocomplete="name" placeholder="Full name">
                    </div>
                </div>
                <div class="demo-row">
                    <div class="demo-group">
                        <label for="demo-email">Email <span class="req">*</span></label>
                        <input type="email" id="demo-email" name="email" required autocomplete="email" placeholder="you@school.edu">
                    </div>
                    <div class="demo-group">
                        <label for="demo-phone">Phone <span class="req">*</span></label>
                        <input type="tel" id="demo-phone" name="phone" required autocomplete="tel" placeholder="+91">
                    </div>
                </div>
                <div class="demo-row">
                    <div class="demo-group">
                        <label for="demo-city">City / State</label>
                        <input type="text" id="demo-city" name="city" placeholder="City, State">
                    </div>
                    <div class="demo-group">
                        <label for="demo-role">Role</label>
                        <select id="demo-role" name="role">
                            <option value="">Select</option>
                            <option value="principal">Principal / Director</option>
                            <option value="admin">School admin</option>
                            <option value="it">IT</option>
                            <option value="trustee">Trust / Management</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="demo-group">
                    <label for="demo-strength">Approx. students</label>
                    <select id="demo-strength" name="student_strength">
                        <option value="">Select</option>
                        <option value="0-300">Up to 300</option>
                        <option value="301-800">301 – 800</option>
                        <option value="801-2000">801 – 2,000</option>
                        <option value="2000+">2,000+</option>
                    </select>
                </div>
                <div class="demo-group">
                    <label for="demo-msg">Notes (optional)</label>
                    <textarea id="demo-msg" name="message" rows="3" placeholder="Modules you want to see..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary demo-submit full">Submit</button>
                <p class="demo-note" id="demoFormNote" role="status" aria-live="polite"></p>
            </form>
        </div>
    </section>

    <section id="affiliated-centers" class="section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Network</p>
                <h2>Our Affiliated Centers</h2>
                <p>Institutions across India running on the Nipun India ERP platform.</p>
            </header>
            <div class="affiliate-grid">
                <div class="affiliate-card"><i class="fas fa-school"></i><h3>250+ Institutions</h3><p>Schools, colleges and integrated campuses onboarded.</p></div>
                <div class="affiliate-card"><i class="fas fa-map-marker-alt"></i><h3>Pan-India Presence</h3><p>Active centers across multiple states &amp; union territories.</p></div>
                <div class="affiliate-card"><i class="fas fa-certificate"></i><h3>Verified &amp; Compliant</h3><p>All centers follow standardised onboarding &amp; audit processes.</p></div>
                <div class="affiliate-card"><i class="fas fa-users"></i><h3>Active Community</h3><p>Continuous training, support and best-practice sharing.</p></div>
            </div>
        </div>
    </section>

    <section id="gallery" class="section alt-section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Product Gallery</p>
                <h2>Platform Screens &amp; Modules</h2>
                <p>A quick visual tour of the Nipun India ERP interface.</p>
            </header>
            <div class="gallery-grid">
                <figure class="gallery-tile"><img src="assets/images/home/sc6.png" alt="Dashboard preview" onerror="this.style.display='none'"><figcaption>Dashboard</figcaption></figure>
                <figure class="gallery-tile"><img src="assets/images/home/sc7.png" alt="Workflow screen" onerror="this.style.display='none'"><figcaption>Workflows</figcaption></figure>
                <figure class="gallery-tile gallery-placeholder"><i class="fas fa-chart-line"></i><figcaption>Reports</figcaption></figure>
                <figure class="gallery-tile gallery-placeholder"><i class="fas fa-mobile-alt"></i><figcaption>Mobile App</figcaption></figure>
            </div>
        </div>
    </section>

    <section id="why-choose" class="section">
        <div class="container">
            <header class="section-head">
                <p class="kicker">Policy-aligned design</p>
                <h2>Why institutions choose Nipun India</h2>
            </header>
            <div class="policy-grid">
                <div class="policy-card"><h3>Security and Governance</h3><p>Structured permissions, protected data access, and controlled workflow approvals.</p></div>
                <div class="policy-card"><h3>Operational Consistency</h3><p>Uniform process templates across branches and departments.</p></div>
                <div class="policy-card"><h3>Implementation Support</h3><p>Guided onboarding, training, and operational adoption assistance.</p></div>
            </div>
        </div>
    </section>

    <footer id="contact" class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="brand footer-brand">
                        <span class="brand-icon"><i class="fas fa-graduation-cap"></i></span>
                        <span class="brand-text">Nipun India</span>
                    </div>
                    <p>National School ERP platform for transparent, secure, and scalable institutional administration.</p>
                </div>

                <div>
                    <h4>Quick Links</h4>
                    <a href="#home">Home</a>
                    <a href="#services">Core Modules</a>
                    <a href="#integrations">Integrations</a>
                    <a href="#demo-register">Request Demo</a>
                </div>

                <div>
                    <h4>Contact</h4>
                    <p>Email: support@nipunindiaedu.com</p>
                    <p>Phone: +91-XXXXXXXXXX</p>
                    <p>Mon-Sat: 9:30 AM - 6:30 PM</p>
                </div>
            </div>
            <div class="copyright">&copy; <?php echo date('Y'); ?> Nipun India Education. All Rights Reserved.</div>
        </div>
    </footer>

    <script>
    (function () {
        var toggle = document.getElementById('menuToggle');
        var nav = document.getElementById('mainNav');
        if (toggle && nav) {
            toggle.addEventListener('click', function () {
                nav.classList.toggle('open');
                toggle.setAttribute('aria-expanded', nav.classList.contains('open') ? 'true' : 'false');
            });
        }
    })();
    </script>
    <script>
    (function () {
        var form = document.getElementById('demoForm');
        var note = document.getElementById('demoFormNote');
        if (!form || !note) return;
        var btn = form.querySelector('.demo-submit');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            note.classList.remove('is-error');
            note.textContent = '';
            if (!form.checkValidity()) { form.reportValidity(); return; }
            var fd = new FormData(form);
            var csrfEl = document.getElementById('demo-csrf');
            var csrfVal = csrfEl ? csrfEl.value : '';
            var payload = {
                csrf_token: csrfVal,
                school_name: fd.get('school_name'),
                contact_name: fd.get('contact_name'),
                email: fd.get('email'),
                phone: fd.get('phone'),
                city: fd.get('city') || '',
                role: fd.get('role') || '',
                student_strength: fd.get('student_strength') || '',
                message: fd.get('message') || '',
                website: fd.get('website') || ''
            };
            if (btn) btn.disabled = true;
            note.textContent = 'Sending…';
            fetch('saas-api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(payload)
            })
                .then(function (r) { return r.text().then(function (t) { var j = null; try { j = t ? JSON.parse(t) : null; } catch (x) { j = null; } return { status: r.status, json: j }; }); })
                .then(function (o) {
                    if (btn) btn.disabled = false;
                    if (o.json && o.json.ok) {
                        note.textContent = o.json.message || 'Thank you! We will contact you soon.';
                        form.reset();
                        if (csrfEl) csrfEl.value = csrfVal;
                        return;
                    }
                    note.classList.add('is-error');
                    var err = (o.json && o.json.error) ? o.json.error : null;
                    if (!err && o.status === 429) err = 'Too many requests. Please wait a bit and try again.';
                    if (!err && o.status >= 500) err = 'Something went wrong on our side. Please try again later.';
                    note.textContent = err || 'Something went wrong.';
                })
                .catch(function () {
                    if (btn) btn.disabled = false;
                    note.classList.add('is-error');
                    note.textContent = 'Network error. Try again.';
                });
        });
    })();
    </script>

</body>
</html>
