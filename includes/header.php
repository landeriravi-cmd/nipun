<?php 
// Determine the correct path to config based on current directory
$config_path = file_exists('config/app_config.php') ? 'config/app_config.php' : '../config/app_config.php';
require_once $config_path;
$settings_path = file_exists('config/settings_helper.php') ? 'config/settings_helper.php' : '../config/settings_helper.php';
require_once $settings_path;
$base_url = AppConfig::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : SettingsHelper::getCompanyName(); ?></title>
    <link rel="icon" type="image/png" href="<?= AppConfig::getFaviconPath() ?>">
    <meta name="google-site-verification" content="MtwXvCaMDGtwxSbHovc6-Bf7Dr5J9inVGCYFtMQMR34" />
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a',
                        accent: '#f4c842',
                        'dark-blue': '#001a33',
                        'light-gold': '#f4c842'
                    },
                    fontFamily: {
                        'heading': ['Poppins', 'system-ui', 'sans-serif'],
                        'sans': ['Inter', 'system-ui', 'sans-serif']
                    },
                    boxShadow: {
                        'premium': '0 20px 25px -5px rgba(0, 36, 67, 0.1), 0 10px 10px -5px rgba(0, 36, 67, 0.04)',
                        'premium-lg': '0 25px 50px -12px rgba(0, 36, 67, 0.25)',
                        'glow': '0 0 20px rgba(234, 173, 58, 0.3)'
                    }
                }
            }
        }
    </script>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-6508859464368822" crossorigin="anonymous"></script>
     
    <style type="text/tailwindcss">
        @layer utilities {
            .glass-effect {
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
            }
            
            .premium-gradient {
                background: linear-gradient(135deg, #002443 0%, #001a33 100%);
            }
            
            . marquee {
    display: block;
    white-space: nowrap;
    overflow: hidden;
}
            
            .gold-gradient {
                background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%);
            }
            
            .text-gradient {
                background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
            
            .hover-lift {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .hover-lift:hover {
                transform: translateY(-8px);
                box-shadow: 0 25px 50px -12px rgba(0, 36, 67, 0.25);
            }
            
            .premium-card {
                background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
                border: 1px solid rgba(0, 36, 67, 0.1);
                box-shadow: 0 10px 25px -5px rgba(0, 36, 67, 0.1);
            }
            
            .premium-button {
                background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%);
                box-shadow: 0 4px 15px rgba(234, 173, 58, 0.3);
                transition: all 0.3s ease;
            }
            
            .premium-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(234, 173, 58, 0.4);
            }
            
            .nav-link {
                position: relative;
                transition: all 0.3s ease;
            }
            
            .nav-link::after {
                content: '';
                position: absolute;
                width: 0;
                height: 2px;
                bottom: -5px;
                left: 50%;
                background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%);
                transition: all 0.3s ease;
                transform: translateX(-50%);
            }
            
            .nav-link:hover::after,
            .nav-link.active::after {
                width: 100%;
            }
            
            .hero-pattern {
                background-image: 
                    radial-gradient(circle at 25% 25%, rgba(234, 173, 58, 0.1) 0%, transparent 50%),
                    radial-gradient(circle at 75% 75%, rgba(234, 173, 58, 0.1) 0%, transparent 50%);
            }
        }
    </style>
    <style>
        @media (min-width: 1024px) {
            .lg\:text-6xl {
                font-size: 3.75rem;
                line-height: 1.3;
            }
        }
    </style>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body class="font-sans bg-gray-50">
    <!-- Scrolling Announcement Ticker -->
    <div style="background: linear-gradient(90deg, #020024, #004e92, #0072ff);
                padding: 8px 14px;
                border-radius: 0;
                box-shadow: 0 2px 8px rgba(0,0,0,0.25);
                font-family: 'Segoe UI', Arial, sans-serif;
                font-size: 14px;
                font-weight: 500;
                color: #f5f7fa;
                position: sticky;
                top: 0;
                z-index: 60;
                overflow: hidden;
                width: 100%;"
         class="announcement-ticker">
        <style>
            @media (max-width: 768px) {
                .announcement-ticker {
                    font-size: 12px !important;
                    padding: 6px 10px !important;
                }
                .announcement-ticker marquee {
                    scrollamount: 4 !important;
                }
            }
        </style>
        <marquee 
behavior="scroll" 
direction="left" 
scrollamount="5" 
loop="infinite"
onmouseover="this.stop();" 
onmouseout="this.start();">
            🔹 Welcome to NIPUN INDIA Skill Development and Training Pvt. Ltd. – An ISO 9001:2015 Certified Skill Training Organization |
            🔹 Corporate Identification Number (CIN), Ministry of Corporate Affairs: <strong>U85490TS2025PTC194629</strong> |
            🔹 Startup India – DPIIT (Department for Promotion of Industry and Internal Trade) – DIPP ID: <strong>DIPP04274</strong> |
            🔹 ISO Certification – Quality Management System: <strong>ISO 9001:2015</strong> |
            🔹 MSME Registration (Udyam): <strong>UDYAM-TS-12-0026878</strong> |
            🔹 NGO Darpan Registration, NITI Aayog: <strong>TS/2025/0538233</strong> |
            🔹 NAPS (National Apprenticeship Promotion Scheme) Establishment ID: <strong>E03253600001</strong> |
            🔹 NCS (National Career Service) Registration ID: <strong>S20C56-1711396313889</strong> |
            🔹 TAN: <strong>HYDN14911B</strong>
        </marquee>
    </div>

    <!-- Header -->
    <header class="bg-white shadow-premium sticky z-40 border-b border-gray-100" style="top: 34px;" id="main-header">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <div class="flex items-center space-x-3 group">
                    <div class="relative">
                        <img src="<?= AppConfig::getBaseUrl() . SettingsHelper::getCompanyLogo() ?>" alt="<?= SettingsHelper::getCompanyName() ?>" class="h-12 w-12 rounded-xl group-hover:shadow-glow transition-all duration-300">
                    </div>
                    <div>
                        <div class="font-heading font-bold text-primary text-2xl tracking-tight">Nipun India</div>
                        <div class="text-xs text-primary font-medium tracking-wide">Development & Training</div>
                    </div>
                </div>

                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex space-x-8">
                    <a href="<?= AppConfig::getBaseUrl() ?>" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active text-primary' : ''; ?>">
                        Home
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/about.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'about.php') ? 'active text-primary' : ''; ?>">
                        About Us
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/services.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'services.php') ? 'active text-primary' : ''; ?>">
                        Services
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'schemes.php') ? 'active text-primary' : ''; ?>">
                        Schemes
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/courses.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'courses.php') ? 'active text-primary' : ''; ?>">
                        Courses
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/centers.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'centers.php') ? 'active text-primary' : ''; ?>">Institutions</a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/blogs.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'blogs.php' || strpos(basename($_SERVER['PHP_SELF']), 'blog-') === 0) ? 'active text-primary' : ''; ?>">Blogs</a>
                    <div class="relative group">
                        <button class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 inline-flex items-center">
                            Partner / School <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute left-0 mt-2 w-64 bg-white rounded-xl shadow-premium border border-gray-100 opacity-0 pointer-events-none group-hover:opacity-100 group-hover:pointer-events-auto transition-all duration-200">
                            <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="block px-4 py-3 hover:bg-gray-50 text-gray-700">Partnership enquiry</a>
                            <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="block px-4 py-3 hover:bg-gray-50 text-gray-700">Contact sales</a>
                        </div>
                    </div>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/student-zone.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'student-zone.php') ? 'active text-primary' : ''; ?>">
                        Student Zone
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="nav-link text-gray-700 hover:text-primary font-medium transition-all duration-300 <?php echo (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active text-primary' : ''; ?>">
                        Contact
                    </a>
                </nav>

                <!-- Login Button & Mobile Menu -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="hidden sm:inline-flex premium-button text-white px-4 sm:px-5 py-3 rounded-xl font-semibold text-sm hover:scale-105 transition-all duration-300 shadow-lg items-center">
                        <i class="fas fa-user-plus mr-2"></i>Enquiry
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>auth/login.php" class="premium-button text-white px-4 sm:px-5 py-3 rounded-xl font-semibold text-sm hover:scale-105 transition-all duration-300 shadow-lg items-center">
                        <i class="fas fa-sign-in-alt mr-1 sm:mr-2"></i>Login
                    </a>
                    <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100 transition-colors duration-200" id="mobile-menu-button">
                        <i class="fas fa-bars text-gray-700 text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="lg:hidden fixed inset-0 z-50 hidden" id="mobile-menu">
            <div class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm" id="mobile-menu-overlay"></div>
            <div class="fixed top-0 right-0 h-full w-80 bg-white shadow-premium-lg transform translate-x-full transition-transform duration-300 ease-in-out" id="mobile-menu-panel">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-8">
            <div class="flex items-center space-x-3">
                <img src="<?= AppConfig::getBaseUrl() . SettingsHelper::getCompanyLogo() ?>" alt="<?= SettingsHelper::getCompanyName() ?>" class="h-12 w-12">
                <div>
                    <div class="font-bold text-xl text-primary"><?= SettingsHelper::getCompanyName() ?></div>
                    <div class="text-xs text-primary"><?= SettingsHelper::get('business_type', 'Skill Development & Training') ?></div>
                </div>
            </div>
                        <button class="p-2 rounded-lg hover:bg-gray-100 transition-colors duration-200" id="mobile-menu-close">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <nav class="space-y-6">
                        <a href="<?= AppConfig::getBaseUrl() ?>" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-home mr-3 text-secondary"></i>Home
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/about.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-info-circle mr-3 text-secondary"></i>About Us
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/services.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-cogs mr-3 text-secondary"></i>Services
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-flag mr-3 text-secondary"></i>Schemes
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/courses.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-book mr-3 text-secondary"></i>Courses
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/centers.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-building mr-3 text-secondary"></i>Institutions
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/blogs.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-blog mr-3 text-secondary"></i>Blogs
                        </a>
                        <div class="py-2 border-b border-gray-100">
                            <div class="text-xs uppercase text-gray-400 px-1 mb-2">Partner / School</div>
                            <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2">
                                <i class="fas fa-file-alt mr-3 text-secondary"></i>Partnership enquiry
                            </a>
                            <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2">
                                <i class="fas fa-envelope mr-3 text-secondary"></i>Contact sales
                            </a>
                        </div>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/student-zone.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-user-graduate mr-3 text-secondary"></i>Student Zone
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="block text-gray-700 hover:text-primary font-medium transition-colors duration-200 py-2 border-b border-gray-100">
                            <i class="fas fa-envelope mr-3 text-secondary"></i>Contact
                        </a>
                    </nav>
                    <div class="mt-8 space-y-3">
                        <a href="<?= AppConfig::getBaseUrl() ?>auth/login.php" class="w-full premium-button text-white px-6 py-4 rounded-xl font-semibold transition-all duration-300 block text-center">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login to Dashboard
                        </a>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="w-full premium-button text-white px-6 py-4 rounded-xl font-semibold transition-all duration-300 block text-center">
                            <i class="fas fa-user-plus mr-2"></i>Partnership enquiry
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Menu JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileMenuClose = document.getElementById('mobile-menu-close');
            const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');
            const mobileMenuPanel = document.getElementById('mobile-menu-panel');
            const mainHeader = document.getElementById('main-header');
            const ticker = document.querySelector('.announcement-ticker');

            // Adjust header position based on ticker height
            function adjustHeaderPosition() {
                if (ticker && mainHeader) {
                    const tickerHeight = ticker.offsetHeight;
                    mainHeader.style.top = tickerHeight + 'px';
                }
            }

            // Adjust on load and resize
            adjustHeaderPosition();
            window.addEventListener('resize', adjustHeaderPosition);

            // Open mobile menu
            mobileMenuButton.addEventListener('click', function() {
                mobileMenu.classList.remove('hidden');
                setTimeout(() => {
                    mobileMenuPanel.classList.remove('translate-x-full');
                }, 10);
                document.body.style.overflow = 'hidden';
            });

            // Close mobile menu
            function closeMobileMenu() {
                mobileMenuPanel.classList.add('translate-x-full');
                setTimeout(() => {
                    mobileMenu.classList.add('hidden');
                }, 300);
                document.body.style.overflow = '';
            }

            mobileMenuClose.addEventListener('click', closeMobileMenu);
            mobileMenuOverlay.addEventListener('click', closeMobileMenu);

            // Close menu on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !mobileMenu.classList.contains('hidden')) {
                    closeMobileMenu();
                }
            });
        });
    </script>

