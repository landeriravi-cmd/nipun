<?php 
require_once '../config/app_config.php';
$page_title = "Services - Nipun India - Premium Skill Development Platform";
include '../includes/header.php'; 
?>

    <!-- Services Hero Section -->
    <section class="relative flex items-center justify-center text-white overflow-hidden" style="height: 400px; background: linear-gradient(135deg, rgba(0,36,67,0.9) 0%, rgba(0,36,67,0.8) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center;">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="font-heading font-bold text-4xl lg:text-6xl leading-tight mb-6">
                    Our <span class="text-secondary">Services</span>
                </h1>
                <p class="text-lg lg:text-xl text-gray-200 mb-8 leading-relaxed">
                    Explore the wide range of services offered by NIPUN INDIA SKILL DEVELOPMENT &amp; TRAINING PVT. LTD. – a trusted implementation agency in the field of skill development and CSR training projects.
                </p>
            </div>
        </div>
    </section>

    <!-- Services Grid -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                
                <!-- Training & Certification -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 premium-gradient rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-graduation-cap text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Training &amp; Certification</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">We offer 30+ certified skill development courses across IT, Non-IT, and Vocational sectors.</p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Government-aligned modules</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Practical + Theory based sessions</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Online &amp; Offline training</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Auto-generated certificates with QR verification</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> NSDC/CSC Skill Academy aligned content</li>
                    </ul>
                </div>

                <!-- CSR Project Implementation -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 gold-gradient rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-handshake text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">CSR Project Implementation</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">We serve as an implementation partner for various CSR (Corporate Social Responsibility) initiatives.</p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Customized training modules for CSR partners</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Complete execution from mobilization to certification</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Real-time impact reports &amp; documentation</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Women empowerment, youth livelihood, and rural development programs</li>
                    </ul>
                </div>

                <!-- Job Placement Assistance -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-green-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-briefcase text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Job Placement Assistance</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">Dedicated support for post-training placement to ensure career growth.</p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Resume building &amp; interview preparation</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Tie-ups with local industries &amp; MSMEs</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> On-campus job fairs and drives</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Placement tracking and reporting</li>
                    </ul>
                </div>

                <!-- School / College Seminars -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-purple-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-chalkboard-teacher text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">School / College Seminars</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">Awareness seminars and workshops to educate students on future career paths.</p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Targeted at 8th class to Degree students</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Visual presentations &amp; industry exposure</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Guest lectures &amp; motivational talks</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Free participation certificates</li>
                    </ul>
                </div>

                <!-- Summer Camps -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-blue-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-sun text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Summer Camps</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">Specially designed short-term skill camps during school vacations.</p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Courses in basic computers, drawing, spoken English, robotics</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Activity-based, fun learning model</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Ideal for school-going children</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Certification at the end of camp</li>
                    </ul>
                </div>

                <!-- Implementation Agency for Various Sectors -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-red-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-industry text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Implementation Agency for Various Sectors</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">We act as a ground-level implementation partner for government and private projects.</p>
                    <div class="grid sm:grid-cols-2 gap-2 text-gray-700 mb-4">
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> IT &amp; ITES</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Retail &amp; Hospitality</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Electronics</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Apparel</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Agriculture</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Logistics</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Beauty &amp; Wellness</div>
                        <div class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Automobile</div>
                        <div class="flex items-center sm:col-span-2"><i class="fas fa-check text-green-500 mr-2"></i> PM Vishwakarma and PMKVY/PMKK initiatives</div>
                    </div>
                    <p class="text-gray-600">End-to-end support including mobilization, training delivery, assessments, certification, and real-time reporting</p>
                </div>

            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 premium-gradient text-white">
        <div class="container mx-auto px-4 text-center">
            <h2 class="font-heading font-bold text-4xl lg:text-5xl mb-6">
                Ready to Get Started?
            </h2>
            <p class="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                Choose the service that best fits your needs and take the first step towards skill development success.
            </p>
            <div class="flex flex-col sm:flex-row gap-6 justify-center">
                <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="premium-button text-white px-8 py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium inline-block">
                    <i class="fas fa-phone mr-3"></i>Contact Us
                </a>
                <a href="#" class="glass-effect text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:bg-opacity-20 transition-all duration-300 border border-white/30 inline-block">
                    <i class="fas fa-info-circle mr-3"></i>Learn More
                </a>
            </div>
        </div>
    </section>

<?php include '../includes/footer.php'; ?>

