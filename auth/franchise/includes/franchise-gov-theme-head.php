<?php
/**
 * Shared franchise panel typography — national-grade “government portal” readability (India-wide SaaS school ERP).
 * Include in <head> immediately after:
 *   <script src="https://cdn.tailwindcss.com"></script>
 */
declare(strict_types=1);
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Telugu:wght@400;500;600;700&family=Source+Sans+3:wght@500;600;700&display=swap" rel="stylesheet">
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    primary: '#022248',
                    accent: '#b8872d',
                    surface: '#f4f6fb',
                },
                fontFamily: {
                    sans: ['Inter', 'Noto Sans Telugu', 'Noto Sans', 'Segoe UI', 'system-ui', 'sans-serif'],
                    govheading: ['"Source Sans 3"', 'Inter', 'Noto Sans Telugu', 'system-ui', 'sans-serif'],
                },
            },
        },
    };
</script>
<style>
    :root {
        /* ~0.5px bump over typical 15px utility body copy */
        --fr-body: 15.5px;
        --fr-line: 1.55;
    }
    body.fr-portal {
        font-family: Inter, 'Noto Sans Telugu', 'Noto Sans', system-ui, sans-serif;
        font-size: var(--fr-body);
        line-height: var(--fr-line);
        color: #1f2937;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    body.fr-portal .fr-page-title {
        font-family: "Source Sans 3", Inter, 'Noto Sans Telugu', system-ui, sans-serif;
        font-weight: 600;
        letter-spacing: -0.015em;
    }
    body.fr-portal .fr-lead {
        font-size: 0.9625rem;
        line-height: 1.5;
        color: #4b5563;
    }
    /* Full-width accent “ribbon” header (see includes/franchise-page-ribbon.php). */
    body.fr-portal .school-hero {
        background: linear-gradient(
            135deg,
            color-mix(in srgb, var(--school-accent, #0b7a48) 92%, white) 0%,
            var(--school-accent, #0b7a48) 55%,
            color-mix(in srgb, var(--school-accent, #0b7a48) 75%, black) 100%
        );
    }
</style>
