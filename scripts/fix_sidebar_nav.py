#!/usr/bin/env python3
"""One-off: flatten sidebar to hub navigation."""
import re
from pathlib import Path

path = Path(__file__).resolve().parent.parent / "auth/franchise/includes/sidebar-franchise.php"
text = path.read_text(encoding="utf-8")

start = text.find("$filteredMenu = erpMenuFilterForSession")
nav_foreach = text.find("foreach ($filteredMenu as $item)", start)
nav_end = text.find("</nav>", nav_foreach)
if nav_end < 0:
    raise SystemExit("</nav> not found")

if start < 0 or nav_foreach < 0:
    raise SystemExit("markers not found")

new_nav = '''$filteredMenu = erpMenuFilterForSession(erpMenuRegistry());

        foreach ($filteredMenu as $item):
            $isActive = erpMenuIsItemActive($item, (string) $current_page);
            $href = erpMenuItemHref($item);
        ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
               class="fr-sidebar-link fr-nav-item group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13px] font-semibold transition <?= $isActive ? 'bg-[#f2b244] text-[#022248] is-active-link' : 'bg-white/5 text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <motion.div class="fr-nav-item-main flex items-center gap-2.5 min-w-0">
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
    '''

new_text = text[: start] + new_nav + text[nav_end:]
new_text = new_text.replace("<motion.div class=\"fr-nav-item-main", "<div class=\"fr-nav-item-main")
path.write_text(new_text, encoding="utf-8", newline="\n")
print("sidebar updated:", path)
