<?php 
require_once '../config/app_config.php';

$page_title = "Our Courses - Nipun India - Premium Skill Development Platform";

$courses = [
  [
    'title' => 'Advanced Java Programming & Software Development',
    'slug' => 'advanced-java-programming-software-development',
    'category' => 'IT & Software Development',
    'short_description' => 'Comprehensive training in Core Java, OOP concepts, database connectivity, and real-world software development projects.',
    'duration' => '60 Days',
    'certificate_fee' => 3999.00,
    'badge_label' => 'Tech Career',
    'badge_variant' => 'blue',
    'image_class' => 'bg-gradient-to-br from-indigo-600 via-blue-600 to-cyan-500',
    'icon_class' => 'fas fa-laptop-code',
    'highlights' => [
        'Core Java & OOP Concepts',
        'Hands-on Coding Practice',
        'Project Based Learning',
        'Digital Certificate with Verification',
        
        'Career Guidance & Job Assistance'
    ],
    'rating' => 4.9,
    'students_enrolled' => 2100,
    'cta_label' => 'Start Learning',
    'cta_route' => 'pages/centers.php'
],
  [
    'title' => 'Professional Tailoring & Fashion Design',
    'slug' => 'professional-tailoring-fashion-design',
    'category' => 'Fashion & Design',
    'short_description' => 'Comprehensive training in garment cutting, stitching techniques, pattern making, and boutique fashion design skills.',
    'duration' => '60 Days',
    'certificate_fee' => 3999.00,
    'badge_label' => 'Skill Career',
    'badge_variant' => 'pink',
    'image_class' => 'bg-gradient-to-br from-rose-500 via-pink-500 to-purple-500',
    'icon_class' => 'fas fa-tshirt',
    'highlights' => [
        'Garment Cutting & Pattern Making',
        'Hands-on Stitching Practice',
        'Boutique Fashion Design Skills',
        'Digital Certificate with Verification',
        'Self Employment Career Support'
    ],
    'rating' => 4.9,
    'students_enrolled' => 2100,
    'cta_label' => 'Start Learning',
    'cta_route' => 'pages/centers.php'
],
    [
    'title' => 'Digital Marketing & Online Business Development',
    'slug' => 'digital-marketing-online-business-development',
    'category' => 'IT & Software Development',
    'short_description' => 'Professional training in SEO, social media marketing, Google Ads, and online business strategies for career growth.',
    'duration' => '60 Days',
    'certificate_fee' => 3999.00,
    'badge_label' => 'Tech Career',
    'badge_variant' => 'blue',
    'image_class' => 'bg-gradient-to-br from-emerald-500 via-green-500 to-teal-500',
    'icon_class' => 'fas fa-bullhorn',
    'highlights' => [
        'SEO & Google Ranking Techniques',
        'Social Media Marketing Strategies',
        'Google Ads & Online Advertising',
        'Digital Certificate with Verification',
        'Career Guidance & Job Assistance'
    ],
    'rating' => 4.8,
    'students_enrolled' => 2300,
    'cta_label' => 'Start Learning',
    'cta_route' => 'pages/centers.php'
],
    [
        'title' => 'Beauty & Wellness',
        'slug' => 'beauty-and-wellness',
        'category' => 'Beauty & Wellness',
        'short_description' => 'Training in facial, spa, hair care, and personal grooming services.',
        'duration' => '45 Days',
        'certificate_fee' => 3100.00,
        'badge_label' => 'New',
        'badge_variant' => 'purple',
        'image_class' => 'bg-gradient-to-br from-fuchsia-500 to-purple-600',
        'icon_class' => 'fas fa-leaf',
        'highlights' => ['Hands-on Training', 'Industry Certification', 'Placement Assistance'],
        'rating' => 4.7,
        'students_enrolled' => 1250,
        'cta_label' => 'View Details',
        'cta_route' => 'pages/centers.php'
    ],
    [
        'title' => 'Web Development',
        'slug' => 'web-development',
        'category' => 'Technology',
        'short_description' => 'Full-stack development with HTML, CSS, JavaScript, React, and Node.js.',
        'duration' => '6 Months',
        'certificate_fee' => 6500.00,
        'badge_label' => 'Hot',
        'badge_variant' => 'red',
        'image_class' => 'bg-gradient-to-br from-slate-900 to-sky-700',
        'icon_class' => 'fas fa-laptop-code',
        'highlights' => ['Government Rigistered', 'Hands-on Projects', 'Placement Assistance'],
        'rating' => 4.9,
        'students_enrolled' => 3120,
        'cta_label' => 'Enroll Now',
        'cta_route' => 'pages/contact.php'
    ],
    [
        'title' => 'Basic Healthcare Assistant',
        'slug' => 'basic-healthcare-assistant',
        'category' => 'Healthcare',
        'short_description' => 'Support training for hospitals and elder care centres with clinical simulations.',
        'duration' => '75 Days',
        'certificate_fee' => 4300.00,
        'badge_label' => 'Certified',
        'badge_variant' => 'green',
        'image_class' => 'bg-gradient-to-br from-teal-500 to-cyan-500',
        'icon_class' => 'fas fa-briefcase-medical',
        'highlights' => ['Government Recognized', 'Hands-on Training', 'Industry Certification'],
        'rating' => 4.7,
        'students_enrolled' => 1120,
        'cta_label' => 'View Details',
        'cta_route' => 'pages/centers.php'
    ],
    [
        'title' => 'Data Science',
        'slug' => 'data-science',
        'category' => 'IT & Programming',
        'short_description' => 'Comprehensive data science program with Python, machine learning, and analytics for decision making.',
        'duration' => '8 months',
        'certificate_fee' => 7500.00,
        'badge_label' => 'Advanced',
        'badge_variant' => 'blue',
        'image_class' => 'bg-gradient-to-br from-blue-700 to-cyan-500',
        'icon_class' => 'fas fa-chart-line',
        'highlights' => ['Government Recognized', 'Hands-on Training', 'Industry Certification', 'Placement Assistance'],
        'rating' => 4.8,
        'students_enrolled' => 1560,
        'cta_label' => 'Enroll Now',
        'cta_route' => 'pages/contact.php'
    ],
];

$categoryCounts = [];
foreach ($courses as $course) {
    $category = $course['category'] ?: 'General';
    $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;
}
ksort($categoryCounts);
$totalCourses = count($courses);

function formatCategoryLabel(string $category): string
{
    return ucwords(str_replace(['-', '_'], ' ', $category));
}

function badgeVariantClass(?string $variant): string
{
    return match ($variant) {
        'blue' => 'bg-blue-500 text-white',
        'green' => 'bg-green-500 text-white',
        'pink' => 'bg-pink-500 text-white',
        'purple' => 'bg-purple-500 text-white',
        'red' => 'bg-red-500 text-white',
        default => 'bg-secondary text-white',
    };
}

include '../includes/header.php'; 
?>

    <!-- Hero Section -->
    <section class="relative py-32 text-white overflow-hidden" style="background: linear-gradient(135deg, rgba(0,36,67,0.85) 0%, rgba(0,36,67,0.75) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center; background-attachment: fixed;">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center animate-slide-up">
                <div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-20 rounded-full text-secondary font-medium text-sm mb-6 backdrop-blur-sm">
                    <i class="fas fa-graduation-cap mr-2"></i>
                    Our Courses
                </div>
                <h1 class="font-heading font-bold text-5xl lg:text-7xl leading-tight mb-6">
                    Skill Development Courses
                </h1>
                <p class="text-xl lg:text-2xl text-gray-300 leading-relaxed">
                    Our organization is registered under DPIIT, Government of India. All courses offered are private skill development programs with digital verification.
                </p>
            </div>
        </div>
    </section>

    <!-- Course Filters -->
    <section class="py-12 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="flex flex-col lg:flex-row gap-6 items-center justify-between">
                <!-- Search -->
                <div class="relative flex-1 max-w-md">
                    <input type="search" placeholder="Search courses..." 
                           class="course-search w-full pl-12 pr-4 py-4 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white shadow-sm">
                    <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
                
                <!-- Filter Buttons -->
                <div class="flex flex-wrap gap-3">
                    <button class="filter-btn active px-6 py-3 rounded-xl font-semibold transition-all duration-300 premium-button text-white" data-filter="all">
                        All (<?= $totalCourses ?>)
                    </button>
                    <?php foreach ($categoryCounts as $category => $count): ?>
                        <button class="filter-btn px-6 py-3 rounded-xl font-semibold transition-all duration-300 bg-white text-gray-700 hover:bg-gray-100 border border-gray-200" data-filter="<?= htmlspecialchars($category) ?>">
                            <?= htmlspecialchars(formatCategoryLabel($category)) ?> (<?= $count ?>)
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Courses Grid -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16 animate-on-scroll">
                <h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    All <span class="text-gradient">Courses</span>
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto leading-relaxed">
                    Choose from our comprehensive range of industry-relevant courses designed to enhance your skills and career prospects.
                </p>
            </div>

            <?php if (empty($courses)): ?>
                <div class="bg-gray-50 border border-dashed border-gray-200 rounded-3xl p-12 text-center text-gray-500">
                    <i class="fas fa-box-open text-4xl mb-4"></i>
                    <p class="text-lg font-medium">Courses will appear here once they are published.</p>
                </div>
            <?php else: ?>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $highlights = [];
                            if (!empty($course['highlights'])) {
                                if (is_array($course['highlights'])) {
                                    $highlights = $course['highlights'];
                                } else {
                                    $decoded = json_decode($course['highlights'], true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        $highlights = $decoded;
                                    }
                                }
                            }
                            $categoryLabel = formatCategoryLabel($course['category'] ?? 'General');
                            $badgeLabel = $course['badge_label'] ?? null;
                            $badgeClass = badgeVariantClass($course['badge_variant'] ?? null);
                            $imageClass = $course['image_class'] ?? 'premium-gradient';
                            $iconClass = $course['icon_class'] ?? 'fas fa-graduation-cap';
                            $ctaRoute = $course['cta_route'] ?? 'pages/contact.php';
                            $ctaLabel = $course['cta_label'] ?? 'View Details';
                            $rating = $course['rating'] ?? null;
                            $students = $course['students_enrolled'] ?? null;
                        ?>
                        <div class="course-card premium-card rounded-2xl overflow-hidden hover-lift group searchable" data-category="<?= htmlspecialchars($course['category'] ?? 'general') ?>">
                            <div class="relative">
                                <div class="h-48 <?= htmlspecialchars($imageClass) ?> flex items-center justify-center">
                                    <i class="<?= htmlspecialchars($iconClass) ?> text-white text-6xl group-hover:scale-110 transition-transform duration-300"></i>
                                </div>
                                <div class="absolute top-4 left-4 bg-white/80 text-primary px-3 py-1 rounded-full text-sm font-semibold">
                                    <?= htmlspecialchars($categoryLabel) ?>
                                </div>
                                <?php if ($badgeLabel): ?>
                                    <div class="absolute top-4 right-4 <?= htmlspecialchars($badgeClass) ?> px-3 py-1 rounded-full text-sm font-semibold">
                                        <?= htmlspecialchars($badgeLabel) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="p-8">
                                <?php if ($rating !== null || $students !== null): ?>
                                    <div class="flex items-center justify-between mb-3 text-sm text-gray-500">
                                        <span class="inline-flex items-center gap-1 text-amber-500 font-semibold">
                                            <i class="fas fa-star"></i>
                                            <?= number_format((float)$rating, 1) ?>
                                        </span>
                                        <?php if ($students !== null): ?>
                                            <span><?= number_format((int)$students) ?> students</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="mb-4 text-sm text-gray-500 font-medium">
                                    <?= htmlspecialchars($course['duration'] ?? 'Flexible') ?>
                                </div>
                                <h3 class="font-heading font-bold text-2xl text-primary mb-3"><?= htmlspecialchars($course['title']) ?></h3>
                                <p class="text-gray-600 mb-6 leading-relaxed">
                                    <?= htmlspecialchars($course['short_description'] ?? 'Industry-aligned certificate course.') ?>
                                </p>
                                <?php if (!empty($highlights)): ?>
                                    <div class="flex flex-wrap gap-2 mb-6">
                                        <?php foreach ($highlights as $highlight): ?>
                                            <span class="bg-primary/10 text-primary px-3 py-1 rounded-full text-xs font-medium">
                                                <?= htmlspecialchars($highlight) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <a href="<?= AppConfig::getBaseUrl() . ltrim($ctaRoute, '/') ?>" class="w-full premium-button text-white py-4 rounded-xl font-semibold hover:scale-105 transition-all duration-300 text-lg inline-block text-center">
                                    <i class="fas <?= $ctaLabel === 'Enroll Now' ? 'fa-rocket' : 'fa-info-circle' ?> mr-2"></i><?= htmlspecialchars($ctaLabel) ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Why Choose Our Courses -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16 animate-on-scroll">
                <div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-10 rounded-full text-secondary font-medium text-sm mb-6">
                    <i class="fas fa-star mr-2"></i>
                    Why Choose Our Courses?
                </div>
                <h2 class="font-heading font-bold text-4xl lg:text-5xl text-primary mb-6">
                    Comprehensive Learning <span class="text-gradient">Experience</span>
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto leading-relaxed">
                    We provide comprehensive learning experiences that prepare you for real-world challenges and career success.
                </p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-shield-alt text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Government Recognized</h3>
                    <p class="text-gray-600 leading-relaxed">Our organization is registered under DPIIT, Government of India. All courses offered are private skill development programs with digital verification.</p>
                </div>

                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-chalkboard-teacher text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Expert Instructors</h3>
                    <p class="text-gray-600 leading-relaxed">Learn from qualified trainers with practical, real-world industry experience.</p>
                </div>

                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-laptop text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Online & Offline</h3>
                    <p class="text-gray-600 leading-relaxed">Flexible learning options with both classroom training and digital LMS access.</p>
                </div>

                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-handshake text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Job Assistance</h3>
                    <p class="text-gray-600 leading-relaxed">Support for resume building, interview preparation, and skill-based career guidance.</p>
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
                    Ready to Start Learning?
                </div>
                <h2 class="font-heading font-bold text-4xl lg:text-5xl mb-6">
                    Transform Your <span class="text-gradient">Career Today</span>
                </h2>
                <p class="text-xl text-gray-300 mb-12 leading-relaxed">
                    Join thousands of successful students and transform your career with our industry-recognized courses.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-6 justify-center">
                    <a href="#" class="premium-button text-white px-8 py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium">
                        <i class="fas fa-graduation-cap mr-3"></i>Browse All Courses
                    </a>
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="glass-effect text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:bg-opacity-20 transition-all duration-300">
                        <i class="fas fa-phone mr-3"></i>Get Counseling
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php include '../includes/footer.php'; ?>

