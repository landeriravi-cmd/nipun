<?php
if (!isset($current_page)) {
    $current_page = '';
}

if (!function_exists('ensureFranchiseContext')) {
    require_once __DIR__ . '/franchise-context.php';
}
if (! function_exists('erpFinanceRoleAllowed') && file_exists(__DIR__ . '/fees-engine.php')) {
    require_once __DIR__ . '/fees-engine.php';
}
require_once __DIR__ . '/erp-menu-registry.php';

$avatarInitial = strtoupper(substr($_SESSION['name'] ?? $_SESSION['username'] ?? 'F', 0, 1));
$userName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Franchise User';
$userEmail = $_SESSION['email'] ?? 'franchise@example.com';

$franchiseId = $_SESSION['franchise_id'] ?? null;

$sidebarAppNumber = '';
$saasSidebar = null;
if (isset($pdo) && $pdo instanceof PDO) {
    require_once __DIR__ . '/school-saas-context.php';
    try {
        $saasSidebar = resolveSchoolSaasContext($pdo);
        if ($saasSidebar) {
            $franchiseId = (int) ($saasSidebar['franchise_id'] ?? 0);
            if ($franchiseId === 0) {
                $franchiseId = $_SESSION['franchise_id'] ?? null;
            }
            $sidebarAppNumber = (string) ($saasSidebar['application_number'] ?? '');
        }
    } catch (Throwable $sidebarEx) {
        // Fail silently in sidebar if lookup fails.
    }
}

if (($franchiseId === null || $franchiseId === '' || (int) $franchiseId === 0) && isset($pdo) && $pdo instanceof PDO) {
    $resolved = ensureFranchiseContext($pdo);
    if ($resolved) {
        $franchiseId = $resolved;
    }
}

$sidebarBrandTitle = 'School Admin';
$sidebarLogoUrl = null;
$saasSidebarSummary = null;
$sidebarFeatureAccess = [];
if ($saasSidebar) {
    $sidebarBrandTitle = ($saasSidebar['display_name'] ?? '') !== ''
        ? (string) $saasSidebar['display_name']
        : 'School Admin';
    $sidebarLogoUrl = $saasSidebar['logo_url'] ?? null;
    $saasSidebarSummary = saasFranchiseTenantSummary($saasSidebar);
    if (isset($pdo) && $pdo instanceof PDO) {
        $sidebarFeatureAccess = [
            'billing' => saas_plan_feature_enabled($pdo, $saasSidebar['saas_subscription']['plan_code'] ?? null, 'billing', true),
            'reports' => saas_plan_feature_enabled($pdo, $saasSidebar['saas_subscription']['plan_code'] ?? null, 'reports', true),
            'api' => saas_plan_feature_enabled($pdo, $saasSidebar['saas_subscription']['plan_code'] ?? null, 'api', true),
        ];
    }
}
?>
<style>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.3); }

/* Desktop should always show full sidebar for clarity. */
.fr-nav-item {
    border: 1px solid rgba(255, 255, 255, 0.06);
    letter-spacing: 0.01em;
    transition: all 180ms ease;
}
.fr-nav-item:hover {
    transform: translateX(2px);
    border-color: rgba(255, 255, 255, 0.14);
    box-shadow: 0 8px 18px rgba(2, 34, 72, 0.28);
}
/* Sub-modules open in work area (erp-section-hub.php), not in sidebar. */
</style>
<aside class="fr-sidebar w-72 shrink-0 bg-[#041c34] text-white flex flex-col h-screen max-h-screen overflow-hidden md:translate-x-0 md:relative fixed inset-y-0 left-0 z-40 transform -translate-x-full transition-transform duration-300 shadow-2xl"
       id="sidebar">
    <div class="fr-sidebar-panel bg-[#041c34] text-white flex flex-col h-screen max-h-screen overflow-hidden shadow-2xl">
    <div class="shrink-0 bg-gradient-to-b from-[#08294d] via-[#052140] to-[#041c34] p-6 border-b border-white/10">
        <div class="fr-brand-row flex items-center justify-between">
            <div class="flex items-center gap-3 min-w-0">
                <?php if (! empty($sidebarLogoUrl)): ?>
                    <img src="<?= htmlspecialchars((string) $sidebarLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-12 w-12 shrink-0 rounded-full object-cover border border-white/20 shadow-inner bg-white/90">
                <?php else: ?>
                    <div class="h-12 w-12 shrink-0 rounded-full bg-white/90 flex items-center justify-center shadow-inner">
                        <i class="fas fa-flag text-[#022248] text-xl"></i>
                    </div>
                <?php endif; ?>
                <div class="fr-brand-copy min-w-0">
                    <p class="text-lg font-bold tracking-tight text-white truncate" title="<?= htmlspecialchars($sidebarBrandTitle, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($sidebarBrandTitle, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-[10px] text-white/50 uppercase tracking-widest">National-grade · School ERP</p>
                    <?php if (is_array($saasSidebarSummary)): ?>
                    <?php
                        $summaryToneClass = match ((string) ($saasSidebarSummary['tone'] ?? 'info')) {
                            'success' => 'text-emerald-300/95',
                            'warning' => 'text-amber-300/95',
                            'danger' => 'text-rose-300/95',
                            default => 'text-sky-300/95',
                        };
                        $statusLabel = trim((string) ($saasSidebarSummary['status_label'] ?? 'Workspace'));
                        $planLabel = trim((string) ($saasSidebarSummary['plan_label'] ?? ''));
                        $trialEnd = isset($saasSidebarSummary['trial_ends_at']) ? trim((string) $saasSidebarSummary['trial_ends_at']) : '';
                    ?>
                    <p class="text-[10px] mt-1 leading-snug font-semibold <?= $summaryToneClass ?>" title="<?= htmlspecialchars((string) (($saasSidebarSummary['org_code'] ?? '') . ' · ' . ($saasSidebarSummary['title'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fas fa-cloud mr-1 opacity-80" aria-hidden="true"></i><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($planLabel !== ''): ?><span class="text-white/60 font-normal"> · <?= htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        <?php if ($trialEnd !== ''): ?><span class="text-white/50 font-normal"> · trial to <?= htmlspecialchars($trialEnd, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </p>
                    <?php if (! empty($saasSidebarSummary['days_left']) || (isset($saasSidebarSummary['days_left']) && (int) $saasSidebarSummary['days_left'] === 0)): ?>
                    <p class="text-[10px] text-white/45 mt-0.5">
                        <?= (int) $saasSidebarSummary['days_left'] <= 0
                            ? 'Trial ends today'
                            : htmlspecialchars((string) $saasSidebarSummary['days_left'], ENT_QUOTES, 'UTF-8') . ' day(s) remaining'; ?>
                    </p>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <button data-sidebar-close class="md:hidden text-white/60 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="fr-expand-block mt-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur px-4 py-5 flex items-start gap-3">
            <div class="h-12 w-12 rounded-full bg-[#f2b244] text-[#022248] font-semibold flex items-center justify-center shadow">
                <?= htmlspecialchars($avatarInitial) ?>
            </div>
            <div>
                <p class="text-sm font-semibold text-white/90"><?= htmlspecialchars($userName) ?></p>
                <p class="text-xs text-white/60 mb-1"><?= htmlspecialchars($userEmail) ?></p>
                <?php if (!empty($sidebarAppNumber)): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-[#f2b244]/90">
                        Institution ref: <?= htmlspecialchars((string)$sidebarAppNumber) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <nav class="flex-1 min-h-0 p-4 space-y-2 overflow-y-auto custom-scrollbar">
        <?php
        $filteredMenu = erpMenuFilterForSession(erpMenuRegistry(), $sidebarFeatureAccess);

        foreach ($filteredMenu as $item):
            $isActive = erpMenuIsItemActive($item, (string) $current_page);
            $href = erpMenuItemHref($item);
        ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
               class="fr-sidebar-link fr-nav-item group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13px] font-semibold transition <?= $isActive ? 'bg-[#f2b244] text-[#022248] is-active-link' : 'bg-white/5 text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <div class="fr-nav-item-main flex items-center gap-2.5 min-w-0">
                    <span class="h-9 w-9 rounded-lg flex items-center justify-center shrink-0 <?= $isActive ? 'bg-white/20 text-[#022248]' : 'bg-white/10 text-white/80 group-hover:bg-white/20' ?>">
                        <i class="fas <?= htmlspecialchars((string) ($item['icon'] ?? 'fa-circle'), ENT_QUOTES, 'UTF-8') ?> text-[14px]"></i>
                    </span>
                    <span class="fr-expand-inline truncate"><?= htmlspecialchars((string) ($item['label'] ?? '')) ?></span>
                </div>
                <?php if (! $isActive): ?>
                    <i class="fr-nav-chevron fas fa-chevron-right text-xs text-white/30 group-hover:text-white/60 shrink-0"></i>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="shrink-0 p-4 border-t border-white/10">
        <a href="../logout.php"
           class="fr-sidebar-link fr-signout w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-red-500/15 text-red-100 text-sm font-semibold hover:bg-red-500/30 transition">
            <i class="fas fa-right-from-bracket"></i>
            <span class="fr-expand-inline">Sign out</span>
        </a>
    </div>
    </div>

    <script>
    (function () {
        var sb = document.getElementById('sidebar');
        var backdrop = document.getElementById('sidebar-backdrop');
        if (!sb) return;

        function openSidebar() {
            sb.classList.remove('-translate-x-full');
            sb.classList.add('translate-x-0');
            if (backdrop) backdrop.classList.remove('hidden');
        }
        function closeSidebar() {
            if (window.matchMedia('(min-width: 768px)').matches) return;
            sb.classList.add('-translate-x-full');
            sb.classList.remove('translate-x-0');
            if (backdrop) backdrop.classList.add('hidden');
        }
        document.querySelectorAll('[data-fr-sidebar-toggle]').forEach(function (btn) {
            btn.addEventListener('click', openSidebar);
        });
        document.querySelectorAll('[data-sidebar-close]').forEach(function (btn) {
            btn.addEventListener('click', closeSidebar);
        });
        if (backdrop) {
            backdrop.addEventListener('click', closeSidebar);
        }
        window.addEventListener('resize', function () {
            if (window.matchMedia('(min-width: 768px)').matches) {
                sb.classList.remove('-translate-x-full');
                sb.classList.remove('translate-x-0');
                if (backdrop) backdrop.classList.add('hidden');
            } else {
                sb.classList.add('-translate-x-full');
                sb.classList.remove('translate-x-0');
            }
        });
    })();
    </script>
    <script>
    function toggleSubMenu(id, btn) {
        const menu = document.getElementById(id);
        const icon = btn.querySelector('.fa-chevron-down');
        
        if (menu.classList.contains('hidden')) {
            menu.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        } else {
            menu.classList.add('hidden');
            icon.style.transform = 'rotate(0deg)';
        }
    }
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarLinks = document.querySelectorAll('a.fr-sidebar-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (!href || href === '#' || href.startsWith('javascript:')) return;

                // Handle clicking the currently active link
                if (this.classList.contains('is-active-link')) {
                    const mainArea = document.querySelector('main');
                    if (mainArea && mainArea.scrollTop > 10) {
                        e.preventDefault(); // Stop reload, just scroll to top
                        mainArea.scrollTo({ top: 0, behavior: 'smooth' });
                        
                        // Close sidebar on mobile after clicking
                        if (window.innerWidth < 768) {
                            const sb = document.getElementById('sidebar');
                            if (sb) {
                                sb.classList.add('-translate-x-full');
                                sb.classList.remove('translate-x-0');
                            }
                        }
                        return;
                    }
                }

                // Show loading overlay for visual feedback to avoid "frozen page" feel
                let loader = document.getElementById('fr-page-loader');
                if (!loader) {
                    loader = document.createElement('div');
                    loader.id = 'fr-page-loader';
                    loader.className = 'fixed inset-0 z-[9999] bg-[#041c34]/40 backdrop-blur-sm flex flex-col items-center justify-center transition-opacity duration-300';
                    loader.innerHTML = `
                        <div class="h-12 w-12 rounded-full border-4 border-white/20 border-t-[#f2b244] animate-spin shadow-lg"></div>
                        <p class="mt-4 text-white font-semibold tracking-wide drop-shadow-md">Loading...</p>
                    `;
                    document.body.appendChild(loader);
                }
                loader.style.opacity = '0';
                loader.style.display = 'flex';
                
                // Force reflow
                void loader.offsetWidth;
                loader.style.opacity = '1';
                
                // Fallback: hide loader if page doesn't navigate (e.g. download link, or network error)
                setTimeout(() => {
                    if (loader && loader.style.display === 'flex') {
                        loader.style.opacity = '0';
                        setTimeout(() => loader.style.display = 'none', 300);
                    }
                }, 5000);
            });
        });
    });
    </script>
</aside>
<div id="sidebar-backdrop" class="md:hidden fixed inset-0 bg-black/40 z-30 hidden"></div>

<?php if (($current_page ?? '') !== 'franchise-dashboard'): ?>
<button type="button" data-fr-sidebar-toggle
        class="md:hidden fixed bottom-5 left-5 z-[45] flex h-14 w-14 items-center justify-center rounded-full bg-[#022248] text-[#f2b244] shadow-xl border border-white/15"
        aria-label="Open navigation menu">
    <i class="fas fa-bars text-xl"></i>
</button>
<?php endif; ?>
