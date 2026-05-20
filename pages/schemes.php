<?php 
require_once '../config/app_config.php';
$page_title = "Schemes - Nipun India - Premium Skill Development Platform";
include '../includes/header.php'; 
?>

<!-- Schemes Hero Section -->
<section class="relative flex items-center justify-center text-white overflow-hidden" style="height: 400px; background: linear-gradient(135deg, rgba(0,36,67,0.9) 0%, rgba(0,36,67,0.8) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center;">
<div class="container mx-auto px-4 relative z-10">
<div class="max-w-4xl mx-auto text-center">
<h1 class="font-heading font-bold text-4xl lg:text-6xl leading-tight mb-6">
                    Skill Development <span class="text-secondary">Schemes</span>
</h1>
<p class="text-lg lg:text-xl text-gray-200 mb-8 leading-relaxed">
                    Welcome to the Schemes section of NIPUN INDIA. As a nationally recognized and ISO certified implementation agency, we proudly collaborate with Central and State Governments, CSR Partners, and Sector Skill Councils to execute skill development and livelihood enhancement initiatives. Our aim is to empower youth, women, and marginalized groups through structured training and placement programs across India.
</p>
</div>
</div>
</section>
<section class="py-20 bg-slate-50">
<div class="container mx-auto px-4 max-w-7xl">

<div class="text-center mb-16">
<h2 class="font-heading font-bold text-3xl md:text-4xl text-primary mb-4">Skill Development Schemes & Projects</h2>
<div class="w-24 h-1 bg-primary mx-auto rounded-full"></div>
<p class="text-gray-500 mt-4 max-w-2xl mx-auto text-lg">Empowering youth through nationally recognized and state-supported training initiatives.</p>
</div>
<!-- Schemes Content -->
<section class="py-20 bg-gray-50">
<div class="container mx-auto px-4">
<div class="grid md:grid-cols-2 gap-8">
<!-- PMKVY -->
<div class="premium-card p-8 rounded-2xl bg-white">
<div class="flex items-center mb-4">
<div class="w-14 h-14 premium-gradient rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-landmark text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">Pradhan Mantri Kaushal Vikas Yojana (PMKVY)</h3>
</div>
<p class="text-gray-700 mb-4">PMKVY is the flagship scheme of the Ministry of Skill Development &amp; Entrepreneurship (MSDE). It enables youth to take industry-relevant skill training to secure a better livelihood.</p>
<h4 class="font-semibold text-primary mb-2">Key Highlights:</h4>
<ul class="space-y-2 text-gray-700">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Short-term training programs (STT)</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Approved training partners &amp; centers</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>NSDC-certified courses</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Free training with government-recognized certificates</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Focused on job roles in IT, Retail, Apparel, Electronics, Logistics</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Beneficiaries: Unemployed youth aged 18–35 years</li>
</ul>
</div>

<!-- DDU-GKY -->
<div class="premium-card p-8 rounded-2xl bg-white">
<div class="flex items-center mb-4">
<div class="w-14 h-14 gold-gradient rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-users text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">Deen Dayal Upadhyaya Grameen Kaushalya Yojana (DDU-GKY)</h3>
</div>
<p class="text-gray-700 mb-4">A rural skills initiative under the Ministry of Rural Development, designed specifically for rural poor youth.</p>
<h4 class="font-semibold text-primary mb-2">Key Highlights:</h4>
<ul class="space-y-2 text-gray-700">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Residential &amp; non-residential training</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Free boarding, lodging, and placement assistance</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Training in job roles like BPO, Hospitality, Driving, Sales, etc.</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Targeting youth from BPL families</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Sectors Covered: Tourism, IT/ITES, Retail, Construction, Healthcare</li>
</ul>
</div>

<!-- NULM -->
<div class="premium-card p-8 rounded-2xl bg-white">
<div class="flex items-center mb-4">
<div class="w-14 h-14 bg-blue-500 rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-city text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">National Urban Livelihood Mission (NULM)</h3>
</div>
<p class="text-gray-700 mb-4">Implemented under the Ministry of Housing &amp; Urban Affairs (MoHUA), this scheme provides employment and skill training for the urban poor.</p>
<h4 class="font-semibold text-primary mb-2">Key Highlights:</h4>
<ul class="space-y-2 text-gray-700">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Urban-centric training</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Free courses with certification</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Placement support in local and regional industries</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Focus on women, differently-abled &amp; SC/ST groups</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Popular Courses: Beauty &amp; Wellness, Tailoring, Mobile Repairing</li>
</ul>
</div>

<!-- PM Vishwakarma -->
<div class="premium-card p-8 rounded-2xl bg-white">
<div class="flex items-center mb-4">
<div class="w-14 h-14 bg-purple-600 rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-hammer text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">PM Vishwakarma Yojana (PMVY)</h3>
</div>
<p class="text-gray-700 mb-4">Launched to support traditional artisans and craftsmen by modernizing their skill sets and providing market access.</p>
<h4 class="font-semibold text-primary mb-2">Key Highlights:</h4>
<ul class="space-y-2 text-gray-700">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Recognition as ‘Vishwakarma’ by government</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Skill enhancement training</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Toolkits and financial assistance</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Digital literacy &amp; UPI onboarding</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Branding &amp; marketing support</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Eligible Professions: Blacksmiths, Potters, Carpenters</li>
</ul>
</div>

<!-- Special Projects -->
<div class="premium-card p-8 rounded-2xl bg-white">
<div class="flex items-center mb-4">
<div class="w-14 h-14 bg-indigo-600 rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-project-diagram text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">Special Projects (Custom State/Govt/NGO Initiatives)</h3>
</div>
<p class="text-gray-700 mb-4">We implement unique projects in collaboration with State Governments, Skill Missions, and NGOs under flexible guidelines.</p>
<h4 class="font-semibold text-primary mb-2">Examples Include:</h4>
<ul class="space-y-2 text-gray-700 mb-4">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Tribal skill development programs</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Women-centric entrepreneurship modules</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Minority skill education projects</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Cluster-based upskilling for semi-urban zones</li>
</ul>
<p class="text-gray-700">Execution Includes: Mobilization → Training → Assessment → Certification → Placement</p>
</div>

<!-- CSR Projects -->
<div class="premium-card p-8 rounded-2xl bg-white md:col-span-2">
<div class="flex items-center mb-4">
<div class="w-14 h-14 bg-teal-600 rounded-xl flex items-center justify-center mr-4">
<i class="fas fa-hand-holding-heart text-white text-xl"></i>
</div>
<h3 class="font-heading font-bold text-2xl text-primary">CSR Skill Development Projects</h3>
</div>
<p class="text-gray-700 mb-4">We collaborate with leading corporate houses and foundations to implement CSR-based livelihood enhancement and skill training programs.</p>
<h4 class="font-semibold text-primary mb-2">Key Components:</h4>
<ul class="space-y-2 text-gray-700 mb-4">
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Women Empowerment programs</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>School/College-based summer skill camps</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Inclusive training for persons with disabilities (PWD)</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Training for school dropouts</li>
<li class="flex"><i class="fas fa-check text-green-600 mt-1 mr-2"></i>Industry-aligned certification with placement linkages</li>
</ul>
<p class="text-gray-700">Current CSR Collaborations: Available on request (with NDA)</p>
</div>
</div>
</div>
</section>
<div class="relative z-10 flex flex-col md:flex-row md:items-center gap-8">
<div class="flex-1">
<div class="flex items-center gap-4 mb-5">
<div class="w-16 h-16 bg-gradient-to-r from-emerald-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg">
<i class="fas fa-university text-white text-2xl"></i>
</div>
<h3 class="font-heading font-extrabold text-2xl md:text-3xl text-gray-900 leading-tight">
                                    Telangana State Minority & SC Corporation Initiatives
</h3>
</div>
<p class="text-gray-700 text-base md:text-lg mb-6 leading-relaxed">
                                In proud collaboration with <span class="font-semibold text-green-700">TSMFC</span> and <span class="font-semibold text-green-700">TSSCDC</span>, we implement massive government-supported skill development and self-employment programs aimed at the absolute socio-economic upliftment of minority and SC communities across Telangana.
</p>

<div class="grid sm:grid-cols-2 gap-4">
<ul class="space-y-3 text-sm text-gray-800 font-medium">
<li class="flex items-start"><i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-base"></i>Free Skill & Vocational Training</li>
<li class="flex items-start"><i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-base"></i>Subsidy-based Entrepreneurship Schemes</li>
<li class="flex items-start"><i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-base"></i>Special focus on Women Empowerment</li>
</ul>
<ul class="space-y-3 text-sm text-gray-800 font-medium">
<li class="flex items-start"><i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-base"></i>Job-oriented Training & Placements</li>
<li class="flex items-start"><i class="fas fa-check-circle text-green-600 mt-1 mr-3 text-base"></i>Financial Assistance for Beneficiaries</li>
</ul>
</div>
</div>

<div class="hidden md:flex md:w-1/3 flex-col justify-center items-center bg-white p-6 rounded-2xl border border-gray-100 shadow-sm text-center">
<i class="fas fa-route text-4xl text-green-500 mb-3"></i>
<h4 class="font-bold text-gray-900 mb-2">Implementation Model</h4>
<p class="text-xs text-gray-600 font-medium leading-relaxed">
                                Mobilization <i class="fas fa-arrow-right mx-1 text-gray-400"></i> Training <i class="fas fa-arrow-right mx-1 text-gray-400"></i> Assessment <i class="fas fa-arrow-right mx-1 text-gray-400"></i> Certification <i class="fas fa-arrow-right mx-1 text-gray-400"></i> Placement & Support
</p>
</div>
</div>

</div>
</div>

</div>
</div>
</section>

<!-- Benefits Section -->
<section class="py-20 bg-white">
<div class="container mx-auto px-4">
<div class="text-center mb-16">
<h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    Scheme Benefits
</h2>
<p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Government schemes provide comprehensive support for skill development and employment generation.
</p>
</div>

<div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
<div class="text-center">
<div class="w-20 h-20 premium-gradient rounded-full flex items-center justify-center mx-auto mb-4">
<i class="fas fa-rupee-sign text-white text-2xl"></i>
</div>
<h3 class="font-bold text-xl text-primary mb-2">Financial Support</h3>
<p class="text-gray-600">Monetary assistance and rewards for successful completion.</p>
</div>

<div class="text-center">
<div class="w-20 h-20 gold-gradient rounded-full flex items-center justify-center mx-auto mb-4">
<i class="fas fa-certificate text-white text-2xl"></i>
</div>
<h3 class="font-bold text-xl text-primary mb-2">Government Recognition</h3>
<p class="text-gray-600">Nationally recognized certificates with industry acceptance.</p>
</div>

<div class="text-center">
<div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
<i class="fas fa-briefcase text-white text-2xl"></i>
</div>
<h3 class="font-bold text-xl text-primary mb-2">Employment Assistance</h3>
<p class="text-gray-600">Job placement support and career guidance services.</p>
</div>

<div class="text-center">
<div class="w-20 h-20 bg-purple-500 rounded-full flex items-center justify-center mx-auto mb-4">
<i class="fas fa-graduation-cap text-white text-2xl"></i>
</div>
<h3 class="font-bold text-xl text-primary mb-2">Quality Training</h3>
<p class="text-gray-600">Industry-standard training with modern equipment and methods.</p>
</div>
</div>
</div>
</section>

<?php include '../includes/footer.php'; ?>

