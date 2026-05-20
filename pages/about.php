
	<?php 
require_once '../config/app_config.php';
require_once '../config/settings_helper.php';
$page_title = "About Us - " . SettingsHelper::getCompanyName() . " - Premium Skill Development Platform";
include '../includes/header.php'; 
?>

<!-- Hero Section -->
<section class="relative py-32 text-white overflow-hidden" style="background: linear-gradient(135deg, rgba(0,36,67,0.85) 0%, rgba(0,36,67,0.75) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center; background-attachment: fixed;">
<div class="container mx-auto px-4 relative z-10">
<div class="max-w-4xl mx-auto text-center animate-slide-up">
<div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-20 rounded-full text-secondary font-medium text-sm mb-6 backdrop-blur-sm">
<i class="fas fa-info-circle mr-2"></i>
                    About Nipun India
</div>
<h1 class="font-heading font-bold text-5xl lg:text-7xl leading-tight mb-6">
                    Empowering India through 
<span class="text-gradient">Skill Development</span>
</h1>
<p class="text-xl lg:text-2xl text-gray-300 leading-relaxed">
                    Government authorized platform transforming lives through professional training and industry-relevant skill development programs across India.
</p>
</div>
</div>
</section>

<!-- Organization Overview -->
<section class="py-20 bg-gray-50">
<div class="container mx-auto px-4">
<div class="max-w-4xl mx-auto bg-white p-8 md:p-12 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.06)] border border-gray-100">

<h2 class="font-heading font-extrabold text-3xl md:text-4xl text-primary mb-8 border-b-2 border-gray-50 pb-5">
                Organization Overview
</h2>

<div class="space-y-6 mb-10">

<div class="flex items-start gap-4">
<div class="mt-1 bg-blue-50 p-3 rounded-xl text-primary">
<i class="fas fa-building text-lg"></i>
</div>
<div>
<p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Company Name</p>
<p class="text-lg font-medium text-gray-800">Nipun India Skill Development and Training Pvt. Ltd.</p>
</div>
</div>

<div class="flex items-start gap-4">
<div class="mt-1 bg-blue-50 p-3 rounded-xl text-primary">
<i class="fas fa-bullseye text-lg"></i>
</div>
<div>
<p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Purpose</p>
<p class="text-lg text-gray-700">To empower youth through skill-based education and job-ready training.</p>
</div>
</div>

<div class="flex items-start gap-4">
<div class="mt-1 bg-blue-50 p-3 rounded-xl text-primary">
<i class="fas fa-handshake text-lg"></i>
</div>
<div>
<p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Work</p>
<p class="text-lg text-gray-700">Collaborating with schools, colleges, CSR partners, and franchise centers to spread skill training across India.</p>
</div>
</div>

</div>

<div class="relative bg-gradient-to-r from-blue-50 to-white p-6 md:p-8 rounded-2xl border-l-4 border-primary">
<i class="fas fa-quote-left absolute top-6 left-6 text-3xl text-primary opacity-10"></i>
<blockquote class="relative z-10 text-gray-700 text-lg italic leading-relaxed font-medium pl-8">
                    "NIPUN INDIA is a national-level skill development institution dedicated to providing high-quality training programs across multiple sectors to bridge the gap between education and employment."
</blockquote>
</div>

</div>
</div>
</section>

<!-- Statistics Section -->
<section class="py-20 bg-white relative">
<div class="container mx-auto px-4">
<div class="grid grid-cols-2 md:grid-cols-4 gap-8">
<div class="text-center group">
<div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
<i class="fas fa-users text-white text-3xl"></i>
</div>
<div class="counter text-5xl lg:text-6xl font-bold text-primary mb-3" data-count="550">550</div>
<div class="text-gray-600 font-semibold text-lg">Students Trained</div>
</div>

<div class="text-center group">
<div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
<i class="fas fa-book text-white text-3xl"></i>
</div>
<div class="counter text-5xl lg:text-6xl font-bold text-primary mb-3" data-count="26">26</div>
<div class="text-gray-600 font-semibold text-lg">Courses Available</div>
</div>

<div class="text-center group">
<div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
<i class="fas fa-building text-white text-3xl"></i>
</div>
<div class="counter text-5xl lg:text-6xl font-bold text-primary mb-3" data-count="12">12</div>
<div class="text-gray-600 font-semibold text-lg">Partner institutions</div>
</div>

<div class="text-center group">
<div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
<i class="fas fa-trophy text-white text-3xl"></i>
</div>
<div class="counter text-5xl lg:text-6xl font-bold text-primary mb-3" data-count="100">100%</div>
<div class="text-gray-600 font-semibold text-lg">Success Rate</div>
</div>
</div>
</div>
</section>

<!-- Vision & Mission Section -->
<section class="py-20 bg-gray-50">
<div class="container mx-auto px-4">
<div class="grid lg:grid-cols-2 gap-16 items-start">
<!-- Vision -->
<div class="premium-card p-8 rounded-2xl animate-on-scroll">
<div class="w-20 h-20 gold-gradient rounded-3xl flex items-center justify-center mb-6 shadow-premium">
<i class="fas fa-eye text-white text-3xl"></i>
</div>
<h2 class="font-heading font-bold text-4xl text-primary mb-4">Vision</h2>
<p class="text-xl text-gray-700 leading-relaxed italic">
                        “To become India’s most trusted skill development brand, empowering every youth with the skills needed for a better future.”
</p>
</div>

<!-- Mission -->
<div class="premium-card p-8 rounded-2xl animate-on-scroll" style="animation-delay: 0.2s;">
<div class="w-20 h-20 premium-gradient rounded-3xl flex items-center justify-center mb-6 shadow-premium">
<i class="fas fa-bullseye text-white text-3xl"></i>
</div>
<h2 class="font-heading font-bold text-4xl text-primary mb-4">Mission</h2>
<ul class="space-y-4 text-gray-700 text-lg">
<li class="flex"><i class="fas fa-check text-secondary mt-1 mr-3"></i>To provide industry-relevant training to rural and urban youth.</li>
<li class="flex"><i class="fas fa-check text-secondary mt-1 mr-3"></i>To promote entrepreneurship through skill-based certification.</li>
<li class="flex"><i class="fas fa-check text-secondary mt-1 mr-3"></i>To collaborate with CSR, Government schemes, and private sectors.</li>
</ul>
</div>
</div>
</div>
</section>

<!-- Leadership Team -->
<section class="py-20 bg-white">
<div class="container mx-auto px-4">
<h2 class="font-heading font-bold text-3xl lg:text-4xl text-primary mb-10 text-center">Leadership Team</h2>
<div class="max-w-3xl mx-auto">
<div class="premium-card p-8 rounded-2xl flex items-center gap-6">
<div class="w-20 h-20 rounded-full bg-primary text-white flex items-center justify-center text-2xl font-bold">RK</div>
<div>
<h3 class="font-heading font-bold text-2xl text-primary">Mr. Ravi Kumar</h3>
<p class="text-gray-600">Founder &amp; Managing Director</p>
</div>
</div>
</div>
</div>
</section>

<!-- Certifications & Approvals -->
<section class="py-20 bg-gray-50">
<div class="container mx-auto px-4">
<h2 class="font-heading font-bold text-3xl lg:text-4xl text-primary mb-10 text-center">Certifications &amp; Approvals</h2>
<div class="max-w-4xl mx-auto grid md:grid-cols-2 gap-6">

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">Registered Private Limited Company</h4>
<p class="text-sm text-gray-600 mt-1">Ministry of Corporate Affairs (CIN: U85490TS2025PTC194629)</p>
</div>
</div>

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">State Govt. Authorized Partner</h4>
<p class="text-sm text-gray-600 mt-1">Official MoU with Telangana State Minority Finance Corporation & SC Corpoartion.</p>
</div>
</div>

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">Startup India Recognized</h4>
<p class="text-sm text-gray-600 mt-1">Recognized by DPIIT, Govt. of India (DIPP ID: DIPP04274)</p>
</div>
</div>

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">Certificate Verification System</h4>
<p class="text-sm text-gray-600 mt-1">100% Genuine & Globally Verifiable Online Certification</p>
</div>
</div>

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">ISO 9001:2015 Certified</h4>
<p class="text-sm text-gray-600 mt-1">Certified for Quality Management System in Skill Training.</p>
</div>
</div>

<div class="premium-card p-6 rounded-2xl flex items-start">
<i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-xl"></i>
<div>
<h4 class="font-bold text-gray-800 text-lg">Govt. of India Registered</h4>
<p class="text-sm text-gray-600 mt-1">Registered under MSME (Udyam), NITI Aayog (NGO Darpan), NAPS & NCS.</p>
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
<div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-20 rounded-full text-secondary font-medium text-sm mb-6 backdrop-blur-sm">
<i class="fas fa-rocket mr-2"></i>
                    Ready to Transform Your Career?
</div>
<h2 class="font-heading font-bold text-4xl lg:text-5xl mb-6">
                    Join Our <span class="text-gradient">Success Story</span>
</h2>
<p class="text-xl text-gray-300 mb-12 leading-relaxed">
                    Join thousands of successful students who have built rewarding careers with our government-certified training programs.
</p>

<div class="flex flex-col sm:flex-row gap-6 justify-center">
<a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="premium-button text-white px-8 py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium inline-block">
<i class="fas fa-comments mr-3"></i>School / partnership enquiry
</a>
<a href="<?= AppConfig::getBaseUrl() ?>pages/courses.php" class="inline-flex items-center glass-effect text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:bg-opacity-20 transition-all duration-300">
<i class="fas fa-book mr-3"></i>Browse Courses
</a>
</div>
</div>
</div>
</section>

<?php include '../includes/footer.php'; ?>

