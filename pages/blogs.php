<?php
require_once '../config/app_config.php';
require_once '../config/settings_helper.php';
$page_title = 'Insights — ' . SettingsHelper::getCompanyName() . ' — School ERP';
include '../includes/header.php';
?>

<!-- Hero Section -->
<section class="relative py-32 text-white overflow-hidden" style="background: linear-gradient(135deg, rgba(0,36,67,0.85) 0%, rgba(0,36,67,0.75) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center; background-attachment: fixed;">
    <div class="container mx-auto px-4 relative z-10">
        <div class="max-w-4xl mx-auto text-center animate-slide-up">
            <div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-20 rounded-full text-secondary font-medium text-sm mb-6 backdrop-blur-sm">
                <i class="fas fa-blog mr-2"></i>
                School operations &amp; policy context
            </div>
            <h1 class="font-heading font-bold text-5xl lg:text-7xl leading-tight mb-6">
                Insights for <span class="text-gradient">institutions</span>
            </h1>
            <p class="text-xl lg:text-2xl text-gray-300 leading-relaxed">
                Practical notes on digital school administration, examinations, fees, and governance initiatives relevant to Indian institutions.
            </p>
        </div>
    </div>
</section>

<!-- Articles -->
<section class="py-20 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl mx-auto">
            <div class="premium-card rounded-2xl overflow-hidden hover-lift flex flex-col h-full bg-white">
                <div class="p-8 flex flex-col flex-grow">
                    <div class="text-sm font-bold text-secondary mb-3 uppercase tracking-wide">Policy context</div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4 leading-tight">Schemes, skills funding &amp; institutional alignment</h3>
                    <p class="text-gray-600 mb-6 flex-grow leading-relaxed">
                        How national skill and empowerment programmes relate to institutional reporting — useful background for administrators coordinating learner support.
                    </p>
                    <a href="blog-government-schemes.php" class="inline-flex items-center text-primary font-bold hover:text-secondary transition-colors duration-300">
                        Read article <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </a>
                </div>
            </div>
            <div class="premium-card rounded-2xl overflow-hidden hover-lift flex flex-col h-full bg-white">
                <div class="p-8 flex flex-col flex-grow">
                    <div class="text-sm font-bold text-secondary mb-3 uppercase tracking-wide">Implementation</div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4 leading-tight">Deploy Nipun India at your institution</h3>
                    <p class="text-gray-600 mb-6 flex-grow leading-relaxed">
                        Talk to our team about onboarding, data migration, training for staff, and going live with admissions, fees, and examinations on one platform.
                    </p>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="inline-flex items-center text-primary font-bold hover:text-secondary transition-colors duration-300">
                        Contact us <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-20 premium-gradient text-white relative overflow-hidden">
    <div class="absolute inset-0 hero-pattern"></div>
    <div class="container mx-auto px-4 relative z-10">
        <div class="max-w-4xl mx-auto text-center animate-on-scroll">
            <h2 class="font-heading font-bold text-4xl lg:text-5xl mb-6">
                Run your school on <span class="text-gradient">one national-grade stack</span>
            </h2>
            <p class="text-xl text-gray-300 mb-12 leading-relaxed">
                Admissions, academics, fees, attendance, examinations, and reporting — consistent standards from a single SaaS deployment.
            </p>
            <div class="flex flex-col sm:flex-row gap-6 justify-center">
                <a href="<?= AppConfig::getBaseUrl() ?>auth/login.php" class="premium-button text-white px-8 py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium inline-block">
                    <i class="fas fa-sign-in-alt mr-3"></i>Client login
                </a>
                <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="inline-flex items-center glass-effect text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:bg-opacity-20 transition-all duration-300">
                    <i class="fas fa-envelope mr-3"></i>Contact us
                </a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
