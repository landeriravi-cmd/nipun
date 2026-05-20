<?php 
require_once '../config/app_config.php';
$page_title = "Student Zone - Nipun India - Premium Skill Development Platform";
include '../includes/header.php'; 
?>

    <!-- Student Zone Hero Section -->
    <section class="relative flex items-center justify-center text-white overflow-hidden" style="height: 400px; background: linear-gradient(135deg, rgba(0,36,67,0.9) 0%, rgba(0,36,67,0.8) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center;">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="font-heading font-bold text-4xl lg:text-6xl leading-tight mb-6">
                    Student <span class="text-secondary">Zone</span>
                </h1>
                <p class="text-lg lg:text-xl text-gray-200 mb-8 leading-relaxed">
                    Your one-stop destination for all student resources, support, and services.
                </p>
            </div>
        </div>
    </section>

    <!-- Quick Access Section -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    Quick Access
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Access all your student services and resources in one place.
                </p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                
                <!-- Certificate Verification -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white text-center">
                    <div class="w-16 h-16 premium-gradient rounded-xl flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-certificate text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Verify Certificate</h3>
                    <p class="text-gray-600 mb-6">
                        Verify your Nipun India certificates online instantly.
                    </p>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/certificate-verify.php" class="premium-button text-white px-6 py-3 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block text-center">
                        Verify Now
                    </a>
                </div>

                <!-- Student Portal -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white text-center">
                    <div class="w-16 h-16 gold-gradient rounded-xl flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-user-graduate text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Student Portal</h3>
                    <p class="text-gray-600 mb-6">
                        Access your courses, progress, and academic records.
                    </p>
                    <a href="<?= AppConfig::getBaseUrl() ?>auth/login.php" class="premium-button text-white px-6 py-3 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block text-center">
                        Login
                    </a>
                </div>

                <!-- Download Materials -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white text-center">
                    <div class="w-16 h-16 bg-green-500 rounded-xl flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-download text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Study Materials</h3>
                    <p class="text-gray-600 mb-6">
                        Download course materials, notes, and resources.
                    </p>
                    <a href="<?= AppConfig::getBaseUrl() ?>auth/login.php" class="premium-button text-white px-6 py-3 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block text-center">
                        Download
                    </a>
                </div>

                <!-- Support Center -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white text-center">
                    <div class="w-16 h-16 bg-purple-500 rounded-xl flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-headset text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Support Center</h3>
                    <p class="text-gray-600 mb-6">
                        Get help and support for your queries and issues.
                    </p>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="premium-button text-white px-6 py-3 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block text-center">
                        Get Help
                    </a>
                </div>

            </div>
        </div>
    </section>

    <!-- Student Resources -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    Student Resources
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Everything you need to succeed in your learning journey.
                </p>
            </div>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                
                <!-- Online Learning -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-blue-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-laptop text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Online Learning</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Access interactive online courses and virtual classrooms from anywhere.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> 24/7 Access</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Interactive Content</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Progress Tracking</li>
                    </ul>
                </div>

                <!-- Career Guidance -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-orange-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-compass text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Career Guidance</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Professional career counseling and guidance for your future success.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Career Counseling</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Industry Insights</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Job Market Trends</li>
                    </ul>
                </div>

                <!-- Skill Assessment -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-teal-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-chart-line text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Skill Assessment</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Evaluate your skills and identify areas for improvement and growth.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Skill Evaluation</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Performance Reports</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Improvement Plans</li>
                    </ul>
                </div>

                <!-- Placement Support -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-indigo-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-briefcase text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Placement Support</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Comprehensive placement assistance to help you land your dream job.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Job Opportunities</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Interview Preparation</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Resume Building</li>
                    </ul>
                </div>

                <!-- Alumni Network -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-pink-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-users text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Alumni Network</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Connect with successful alumni and expand your professional network.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Networking Events</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Mentorship Programs</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Success Stories</li>
                    </ul>
                </div>

                <!-- Digital Library -->
                <div class="premium-card p-8 rounded-2xl shadow-premium hover:shadow-premium-lg transition-all duration-300 bg-white">
                    <div class="w-16 h-16 bg-yellow-500 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-book text-white text-2xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-2xl text-primary mb-4">Digital Library</h3>
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        Access vast collection of digital books, journals, and research materials.
                    </p>
                    <ul class="space-y-2 text-gray-600">
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> E-books & Journals</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Research Papers</li>
                        <li class="flex items-center"><i class="fas fa-check text-green-500 mr-2"></i> Video Tutorials</li>
                    </ul>
                </div>

            </div>
        </div>
    </section>

    <!-- Student Success Stories -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    Student Success Stories
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Read inspiring stories from our successful students who transformed their careers.
                </p>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="premium-card p-8 rounded-2xl shadow-premium bg-white text-center">
                    <div class="w-20 h-20 bg-gray-300 rounded-full mx-auto mb-6 flex items-center justify-center">
                        <span class="text-2xl font-bold text-gray-600">RS</span>
                    </div>
                    <h3 class="font-bold text-xl text-primary mb-2">Rajesh Sharma</h3>
                    <p class="text-gray-600 mb-4">IT Professional</p>
                    <p class="text-gray-600 italic">"Nipun India helped me transition from a non-tech background to a successful IT career."</p>
                </div>
                
                <div class="premium-card p-8 rounded-2xl shadow-premium bg-white text-center">
                    <div class="w-20 h-20 bg-gray-300 rounded-full mx-auto mb-6 flex items-center justify-center">
                        <span class="text-2xl font-bold text-gray-600">PK</span>
                    </div>
                    <h3 class="font-bold text-xl text-primary mb-2">Priya Kumari</h3>
                    <p class="text-gray-600 mb-4">Beauty Entrepreneur</p>
                    <p class="text-gray-600 italic">"The beauty and wellness course gave me the skills to start my own successful salon."</p>
                </div>
                
                <div class="premium-card p-8 rounded-2xl shadow-premium bg-white text-center">
                    <div class="w-20 h-20 bg-gray-300 rounded-full mx-auto mb-6 flex items-center justify-center">
                        <span class="text-2xl font-bold text-gray-600">AV</span>
                    </div>
                    <h3 class="font-bold text-xl text-primary mb-2">Amit Verma</h3>
                    <p class="text-gray-600 mb-4">Digital Marketer</p>
                    <p class="text-gray-600 italic">"The digital marketing certification opened doors to amazing career opportunities."</p>
                </div>
            </div>
        </div>
    </section>

<?php include '../includes/footer.php'; ?>

