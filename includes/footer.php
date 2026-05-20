    <!-- Footer -->
<?php 
// Determine the correct path to config based on current directory
$config_path = file_exists('config/app_config.php') ? 'config/app_config.php' : '../config/app_config.php';
require_once $config_path; 
$settings_path = file_exists('config/settings_helper.php') ? 'config/settings_helper.php' : '../config/settings_helper.php';
require_once $settings_path;
?>
    <footer class="bg-white text-gray-800 relative overflow-hidden border-t border-gray-200">
        <div class="relative z-10">
            <!-- Main Footer Content -->
            <div class="container mx-auto px-4 py-16">
                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-12">
                    <!-- Company Info -->
                    <div class="lg:col-span-1">
                        <div class="flex items-center space-x-3 mb-6">
                            <div class="w-12 h-12 gold-gradient rounded-xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-graduation-cap text-white text-xl"></i>
                            </div>
                            <div>
                                <div class="font-heading font-bold text-xl text-primary">Nipun India</div>
                                <div class="text-xs text-gray-600 font-medium"><?= SettingsHelper::get('business_type', 'National-grade school & skill ERP') ?></div>
                            </div>
                        </div>
                        <p class="text-gray-600 mb-6 leading-relaxed">
                            <?= SettingsHelper::getDescription() ?>. National-grade digital backbone for schools and institutions across India — consistent standards, audit-ready records, and scalable multi-campus operations.
                        </p>
                        <div class="space-y-3 text-sm">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-secondary bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-phone text-secondary text-sm"></i>
                                </div>
                                <span class="text-gray-700"><?= SettingsHelper::getCompanyPhone() ?></span>
                            </div>
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-secondary bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-envelope text-secondary text-sm"></i>
                                </div>
                                <span class="text-gray-700"><?= SettingsHelper::getCompanyEmail() ?></span>
                            </div>
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-secondary bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-map-marker-alt text-secondary text-sm"></i>
                                </div>
                                <span class="text-gray-700"><?= SettingsHelper::getCompanyAddress() ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div>
                        <h3 class="font-heading font-bold text-lg mb-6 text-gradient">Quick Links</h3>
                        <ul class="space-y-3">
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/about.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                About Us
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/courses.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Courses
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Partnership enquiry
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/certificate-verify.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Certificate Verification
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/student-zone.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Student Zone
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/centers.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Partner institutions
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/blogs.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Blogs
                            </a></li>
                        </ul>
                    </div>

                    <!-- Our Services -->
                    <div>
                        <h3 class="font-heading font-bold text-lg mb-6 text-gradient">Our Services</h3>
                        <ul class="space-y-3">
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Our Services
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#it-programming" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                IT & Programming
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#vocational-training" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Vocational Training
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#digital-marketing" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Digital Marketing
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#beauty-wellness" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Beauty & Wellness
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#technical-skills" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Technical Skills
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/services.php#healthcare-training" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Healthcare Training
                            </a></li>
                        </ul>
                    </div>

                    <!-- Government Schemes -->
                    <div>
                        <h3 class="font-heading font-bold text-lg mb-6 text-gradient">Government Schemes</h3>
                        <ul class="space-y-3">
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                PMKVY Scheme
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                NSDC Certification
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Skill India Digital
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Women Empowerment
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Youth Development
                            </a></li>
                            <li><a href="<?= AppConfig::getBaseUrl() ?>pages/schemes.php" class="text-gray-700 hover:text-secondary transition-colors duration-200 flex items-center group">
                                <i class="fas fa-chevron-right text-secondary text-xs mr-2 group-hover:translate-x-1 transition-transform duration-200"></i>
                                Rural Training
                            </a></li>
                        </ul>
                    </div>
                </div>


            </div>

            <!-- Bottom Footer -->
            <div class="border-t border-gray-300 bg-gray-50">
                <div class="container mx-auto px-4 py-8">
                    <div class="flex flex-col lg:flex-row justify-between items-center space-y-4 lg:space-y-0">
                        <div class="text-gray-700 text-sm">© 2025 Nipun India. | Designed with ❤️ by EasyQuickWeb.
                        </div>
                        
                        <div class="flex flex-col items-center lg:items-start">
                            <h4 class="font-heading font-bold text-lg text-gray-800 mb-4">Follow Us</h4>
                            <div class="flex space-x-3">
                                <a href="https://www.facebook.com/profile.php?id=61576402118551" target="_blank" rel="noopener noreferrer" class="w-12 h-12 bg-primary rounded-lg flex items-center justify-center text-white hover:opacity-80 transition-all duration-300 hover:scale-110 shadow-md">
                                    <i class="fab fa-facebook-f text-lg"></i>
                                </a>
                                <a href="https://x.com/Nipunindia_x" target="_blank" rel="noopener noreferrer" class="w-12 h-12 rounded-lg flex items-center justify-center text-white hover:opacity-80 transition-all duration-300 hover:scale-110 shadow-md" style="background-color: #EAAD3A;">
                                    <i class="fab fa-x-twitter text-lg"></i>
                                </a>
                                <a href="https://www.instagram.com/nipun_india?igsh=OG43ZzY4M2Rnam54" target="_blank" rel="noopener noreferrer" class="w-12 h-12 bg-primary rounded-lg flex items-center justify-center text-white hover:opacity-80 transition-all duration-300 hover:scale-110 shadow-md">
                                    <i class="fab fa-instagram text-lg"></i>
                                </a>
                                <a href="https://www.linkedin.com/in/nipun-india-skill-develepment-and-training-a263a0372" target="_blank" rel="noopener noreferrer" class="w-12 h-12 rounded-lg flex items-center justify-center text-white hover:opacity-80 transition-all duration-300 hover:scale-110 shadow-md" style="background-color: #EAAD3A;">
                                    <i class="fab fa-linkedin-in text-lg"></i>
                                </a>
                                <a href="https://www.youtube.com/@NipunIndiaSkills" target="_blank" rel="noopener noreferrer" class="w-12 h-12 bg-primary rounded-lg flex items-center justify-center text-white hover:opacity-80 transition-all duration-300 hover:scale-110 shadow-md">
                                    <i class="fab fa-youtube text-lg"></i>
                                </a>
                            </div>
                        </div>

                        <div class="text-gray-700 text-sm space-x-6">
                            <a href="<?= AppConfig::getTermsOfServiceUrl() ?>" class="hover:text-secondary transition-colors duration-200">Terms & Conditions</a>
                            <a href="<?= AppConfig::getPrivacyPolicyUrl() ?>" class="hover:text-secondary transition-colors duration-200">Privacy Policy</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating Action Buttons -->
    <style>
        .floating-buttons {
            position: fixed !important;
            bottom: 2rem !important;
            right: 1rem !important;
            z-index: 9999 !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 1rem !important;
        }
        .floating-button {
            width: 3.5rem !important;
            height: 3.5rem !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        }
        .floating-button:hover {
            transform: scale(1.1) !important;
        }
        .floating-button.whatsapp {
            background-color: #25D366 !important;
            color: white !important;
        }
        .floating-button.whatsapp:hover {
            background-color: #128C7E !important;
        }
        .floating-button.call {
            background-color: #007bff !important;
            color: white !important;
        }
        .floating-button.call:hover {
            background-color: #0056b3 !important;
        }
        .floating-tooltip {
            position: absolute !important;
            right: 4rem !important;
            background-color: #333 !important;
            color: white !important;
            padding: 0.5rem 0.75rem !important;
            border-radius: 0.375rem !important;
            font-size: 0.75rem !important;
            white-space: nowrap !important;
            opacity: 0 !important;
            transition: opacity 0.3s ease !important;
            pointer-events: none !important;
        }
        .floating-button:hover .floating-tooltip {
            opacity: 1 !important;
        }
    </style>
    <div class="floating-buttons">
        <!-- WhatsApp Button -->
        <a href="https://wa.me/<?= str_replace(['+', '-', ' '], '', SettingsHelper::getCompanyPhone()) ?>?text=Hi! I'm interested in <?= SettingsHelper::getCompanyName() ?>'s skill development programs. Can you provide more information?" 
           target="_blank" 
           class="floating-button whatsapp">
            <i class="fab fa-whatsapp text-xl"></i>
            <span class="floating-tooltip">
                Chat on WhatsApp
            </span>
        </a>
        
        <!-- Call Button -->
        <a href="tel:<?= SettingsHelper::getCompanyPhone() ?>" 
           class="floating-button call">
            <i class="fas fa-phone text-xl"></i>
            <span class="floating-tooltip">
                Call Now
            </span>
        </a>
    </div>

    <!-- Floating Action Buttons -->
    <style>
        .floating-buttons {
            position: fixed !important;
            bottom: 2rem !important;
            right: 1rem !important;
            display: flex !important;
            z-index: 999 !important;
            flex-direction: column !important;
            gap: 1rem !important;
        }
        .floating-button {
            width: 3.5rem !important;
            height: 3.5rem !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            position: relative !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        }
        .floating-button:hover {
            transform: scale(1.1) !important;
        }
        .floating-button.whatsapp {
            background-color: #25D366 !important;
            color: white !important;
        }
        .floating-button.whatsapp:hover {
            background-color: #128C7E !important;
        }
        .floating-button.call {
            background-color: #007bff !important;
            color: white !important;
        }
        .floating-button.call:hover {
            background-color: #0056b3 !important;
        }
        .floating-tooltip {
            position: absolute !important;
            right: 100% !important;
            margin-right: 0.75rem !important;
            background: rgba(0, 0, 0, 0.8) !important;
            color: white !important;
            padding: 0.5rem 1rem !important;
            border-radius: 0.5rem !important;
            white-space: nowrap !important;
            opacity: 0 !important;
            transition: opacity 0.3s ease !important;
            pointer-events: none !important;
        }
        .floating-button:hover .floating-tooltip {
            opacity: 1 !important;
        }
    </style>
    <div class="floating-buttons">
        <!-- WhatsApp Button -->
        <a href="https://wa.me/<?= str_replace(['+', '-', ' '], '', SettingsHelper::getCompanyPhone()) ?>?text=Hi! I'm interested in <?= SettingsHelper::getCompanyName() ?>'s skill development programs. Can you provide more information?" 
           target="_blank" 
           class="floating-button whatsapp">
            <i class="fab fa-whatsapp text-xl"></i>
            <span class="floating-tooltip">
                Chat on WhatsApp
            </span>
        </a>
        
        <!-- Call Button -->
        <a href="tel:<?= SettingsHelper::getCompanyPhone() ?>" 
           class="floating-button call">
            <i class="fas fa-phone text-xl"></i>
            <span class="floating-tooltip">
                Call Now
            </span>
        </a>
    </div>

    <!-- Scroll to Top Button -->
    <button id="scroll-to-top" class="fixed bottom-8 right-8 w-14 h-14 premium-button rounded-full shadow-premium-lg opacity-0 pointer-events-none transition-all duration-300 z-40 hover:scale-110">
        <i class="fas fa-chevron-up text-white text-lg"></i>
    </button>

    <!-- Enhanced JavaScript -->
    <?php
        $scriptPath = dirname(__DIR__) . '/premium-script.js';
        $scriptVersion = file_exists($scriptPath) ? filemtime($scriptPath) : time();
    ?>
    <script src="<?= AppConfig::getBaseUrl() ?>premium-script.js?v=<?= $scriptVersion ?>"></script>
</body>
</html>

