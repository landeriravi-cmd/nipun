<?php 
require_once '../config/app_config.php';
require_once '../config/database_config.php';
require_once '../config/settings_helper.php';

// Initialize variables
$success_message = '';
$error_message = '';
$form_data = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate form data
    $form_data = [
        'fullName' => trim($_POST['fullName'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'inquiryType' => trim($_POST['inquiryType'] ?? ''),
        'subject' => trim($_POST['subject'] ?? ''),
        'message' => trim($_POST['message'] ?? '')
    ];
    
    // Validation
    $errors = [];
    
    if (empty($form_data['fullName'])) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($form_data['email'])) {
        $errors[] = 'Email address is required';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($form_data['inquiryType'])) {
        $errors[] = 'Please select an inquiry type';
    }
    
    if (empty($form_data['subject'])) {
        $errors[] = 'Subject is required';
    }
    
    if (empty($form_data['message'])) {
        $errors[] = 'Message is required';
    }
    
    // If no errors, process the form
    if (empty($errors)) {
        try {
            // Connect to database
            $pdo = getDB();
            
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO contact_inquiries (full_name, email, phone, inquiry_type, subject, message, ip_address, email_sent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $email_sent = false;
            
            // Try to send email (optional, won't fail if email doesn't work)
            $to = SettingsHelper::getCompanyEmail();
            $subject = "New Contact Form Submission: " . $form_data['subject'];
            
            $email_content = "
New contact form submission from " . SettingsHelper::getCompanyName() . " website:

Name: " . $form_data['fullName'] . "
Email: " . $form_data['email'] . "
Phone: " . ($form_data['phone'] ?: 'Not provided') . "
Inquiry Type: " . $form_data['inquiryType'] . "
Subject: " . $form_data['subject'] . "

Message:
" . $form_data['message'] . "

Submitted on: " . date('Y-m-d H:i:s') . "
IP Address: " . $_SERVER['REMOTE_ADDR'] . "
            ";
            
            $headers = "From: " . $form_data['email'] . "\r\n";
            $headers .= "Reply-To: " . $form_data['email'] . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            // Attempt to send email (fail gracefully)
            if (@mail($to, $subject, $email_content, $headers)) {
                $email_sent = true;
            }
            
            // Store in database (this always succeeds)
            $stmt->execute([
                $form_data['fullName'],
                $form_data['email'],
                $form_data['phone'],
                $form_data['inquiryType'],
                $form_data['subject'],
                $form_data['message'],
                $_SERVER['REMOTE_ADDR'],
                $email_sent
            ]);
            
            $success_message = "Thank you for your message! Your inquiry has been received and saved. We'll get back to you within 24 hours.";
            $form_data = []; // Clear form data
            
        } catch (PDOException $e) {
            $error_message = "Sorry, there was an error saving your message. Please try again or contact us directly at " . SettingsHelper::getCompanyEmail();
            error_log("Contact form error: " . $e->getMessage());
        } catch (Exception $e) {
            $error_message = "Sorry, there was an error processing your request. Please try again.";
            error_log("Contact form error: " . $e->getMessage());
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

$page_title = "Contact Us - " . SettingsHelper::getCompanyName() . " - Premium Skill Development Platform";
include '../includes/header.php'; 
?>

    <!-- Hero Section -->
    <section class="relative py-32 text-white overflow-hidden" style="background: linear-gradient(135deg, rgba(0,36,67,0.85) 0%, rgba(0,36,67,0.75) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center; background-attachment: fixed;">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center animate-slide-up">
                <div class="inline-flex items-center px-4 py-2 bg-secondary bg-opacity-20 rounded-full text-secondary font-medium text-sm mb-6 backdrop-blur-sm">
                    <i class="fas fa-envelope mr-2"></i>
                    Contact Us
                </div>
                <h1 class="font-heading font-bold text-5xl lg:text-7xl leading-tight mb-6">
                    Get in Touch with 
                    <span class="text-gradient">Our Team</span>
                </h1>
                <p class="text-xl lg:text-2xl text-gray-300 leading-relaxed">
                    Have questions about our courses or services? Our expert team is here to help you make the right choice for your career.
                </p>
            </div>
        </div>
    </section>

    <!-- Contact Information Cards -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8 mb-16">
                <!-- Head Office -->
                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-map-marker-alt text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Head Office Address</h3>
                    <div class="space-y-2 text-gray-600">
                        <p><?= AppConfig::getFullAddress() ?></p>
                    </div>
                </div>

                <!-- Phone Numbers -->
                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-phone text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Phone Numbers</h3>
                    <div class="space-y-2 text-gray-600">
                        <p><?= AppConfig::getPrimaryPhone() ?></p>
                    </div>
                </div>

                <!-- Email Addresses -->
                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 premium-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-envelope text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Email Addresses</h3>
                    <div class="space-y-2 text-gray-600">
                        <p><?= AppConfig::getPrimaryEmail() ?></p>
                        <p><?= AppConfig::getSupportEmail() ?></p>
                    </div>
                </div>

                <!-- Working Hours -->
                <div class="text-center group">
                    <div class="w-20 h-20 mx-auto mb-6 gold-gradient rounded-3xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300 shadow-premium">
                        <i class="fas fa-clock text-white text-3xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-xl text-primary mb-4">Working Hours</h3>
                    <div class="space-y-2 text-gray-600">
                        <p><?= AppConfig::getWeekdayHours() ?></p>
                        <p><?= AppConfig::getSaturdayHours() ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Form & Offices -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="grid lg:grid-cols-2 gap-16">
                <!-- Contact Form -->
                <div class="animate-on-scroll">
                    <div class="premium-card p-8 lg:p-12 rounded-3xl shadow-premium-lg">
                        <div class="text-center mb-8">
                            <h2 class="font-heading font-bold text-3xl text-primary mb-4">Send us a Message</h2>
                            <p class="text-gray-600 leading-relaxed">Fill out the form below and we'll get back to you as soon as possible.</p>
                        </div>

                        <?php if ($success_message): ?>
                            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                    <p class="text-green-700"><?= htmlspecialchars($success_message) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_message): ?>
                            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                                    <p class="text-red-700"><?= htmlspecialchars($error_message) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form class="space-y-6" id="contact-form" method="POST" action="">
                            <div class="grid md:grid-cols-2 gap-6">
                                <div class="relative">
                                    <input type="text" id="fullName" name="fullName" required 
                                           value="<?= htmlspecialchars($form_data['fullName'] ?? '') ?>"
                                           class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300 peer placeholder-transparent">
                                    <label for="fullName" class="absolute left-4 -top-2.5 bg-white px-2 text-sm text-gray-600 transition-all duration-300 peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:-top-2.5 peer-focus:text-sm peer-focus:text-secondary">
                                        Full Name *
                                    </label>
                                </div>
                                
                                <div class="relative">
                                    <input type="email" id="email" name="email" required 
                                           value="<?= htmlspecialchars($form_data['email'] ?? '') ?>"
                                           class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300 peer placeholder-transparent">
                                    <label for="email" class="absolute left-4 -top-2.5 bg-white px-2 text-sm text-gray-600 transition-all duration-300 peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:-top-2.5 peer-focus:text-sm peer-focus:text-secondary">
                                        Email Address *
                                    </label>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-6">
                                <div class="relative">
                                    <input type="tel" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($form_data['phone'] ?? '') ?>"
                                           class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300 peer placeholder-transparent">
                                    <label for="phone" class="absolute left-4 -top-2.5 bg-white px-2 text-sm text-gray-600 transition-all duration-300 peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:-top-2.5 peer-focus:text-sm peer-focus:text-secondary">
                                        Phone Number
                                    </label>
                                </div>
                                
                                <div class="relative">
                                    <select id="inquiryType" name="inquiryType" required 
                                            class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300">
                                        <option value="">Select Inquiry Type</option>
                                        <option value="course" <?= ($form_data['inquiryType'] ?? '') === 'course' ? 'selected' : '' ?>>Course Information</option>
                                        <option value="admission" <?= ($form_data['inquiryType'] ?? '') === 'admission' ? 'selected' : '' ?>>Admission Process</option>
                                        <option value="franchise" <?= ($form_data['inquiryType'] ?? '') === 'franchise' ? 'selected' : '' ?>>Franchise Opportunity</option>
                                        <option value="placement" <?= ($form_data['inquiryType'] ?? '') === 'placement' ? 'selected' : '' ?>>Placement Assistance</option>
                                        <option value="certificate" <?= ($form_data['inquiryType'] ?? '') === 'certificate' ? 'selected' : '' ?>>Certificate Verification</option>
                                        <option value="other" <?= ($form_data['inquiryType'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                            </div>

                            <div class="relative">
                                <input type="text" id="subject" name="subject" required 
                                       value="<?= htmlspecialchars($form_data['subject'] ?? '') ?>"
                                       class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300 peer placeholder-transparent">
                                <label for="subject" class="absolute left-4 -top-2.5 bg-white px-2 text-sm text-gray-600 transition-all duration-300 peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:-top-2.5 peer-focus:text-sm peer-focus:text-secondary">
                                    Subject *
                                </label>
                            </div>

                            <div class="relative">
                                <textarea id="message" name="message" rows="5" required 
                                          class="w-full px-4 py-4 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent bg-white transition-all duration-300 peer placeholder-transparent resize-none"><?= htmlspecialchars($form_data['message'] ?? '') ?></textarea>
                                <label for="message" class="absolute left-4 -top-2.5 bg-white px-2 text-sm text-gray-600 transition-all duration-300 peer-placeholder-shown:text-base peer-placeholder-shown:text-gray-400 peer-placeholder-shown:top-4 peer-focus:-top-2.5 peer-focus:text-sm peer-focus:text-secondary">
                                    Message *
                                </label>
                            </div>

                            <button type="submit" class="w-full premium-button text-white py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium">
                                <i class="fas fa-paper-plane mr-3"></i>Send Message
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Our Offices -->
                <div class="animate-on-scroll" style="animation-delay: 0.3s;">
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-3xl text-primary mb-4">Our Offices</h2>
                        <p class="text-gray-600 leading-relaxed">Visit us at any of our office locations across India.</p>
                    </div>

                    <div class="space-y-6">
                        <!-- Telangana Head Office -->
                        <div class="premium-card p-6 rounded-2xl hover-lift">
                            <div class="flex items-start space-x-4">
                                <div class="w-12 h-12 premium-gradient rounded-xl flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-building text-white"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-bold text-lg text-primary">Telangana</h3>
                                        <span class="bg-secondary bg-opacity-10 text-secondary px-3 py-1 rounded-full text-sm font-medium">Head Office</span>
                                    </div>
                                    <p class="text-gray-600 mb-3"><?= AppConfig::getFullAddress() ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Mumbai Office -->
                        <div class="premium-card p-6 rounded-2xl hover-lift">
                            <div class="flex items-start space-x-4">
                                <div class="w-12 h-12 gold-gradient rounded-xl flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-building text-white"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-bold text-lg text-primary">Mumbai</h3>
                                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium">Regional Office</span>
                                    </div>
                                    <p class="text-gray-600 mb-3">Andheri West, Mumbai - 400058</p>
                                </div>
                            </div>
                        </div>

                        <!-- Bangalore Office -->
                        <div class="premium-card p-6 rounded-2xl hover-lift">
                            <div class="flex items-start space-x-4">
                                <div class="w-12 h-12 premium-gradient rounded-xl flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-building text-white"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-bold text-lg text-primary">Bangalore</h3>
                                        <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">Regional Office</span>
                                    </div>
                                    <p class="text-gray-600 mb-3">Electronic City, Bangalore - 560100</p>
                                </div>
                            </div>
                        </div>

                        <!-- Chennai Office -->
                        <div class="premium-card p-6 rounded-2xl hover-lift">
                            <div class="flex items-start space-x-4">
                                <div class="w-12 h-12 gold-gradient rounded-xl flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-building text-white"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-bold text-lg text-primary">Chennai</h3>
                                        <span class="bg-purple-100 text-purple-800 px-3 py-1 rounded-full text-sm font-medium">Regional Office</span>
                                    </div>
                                    <p class="text-gray-600 mb-3">T. Nagar, Chennai - 600017</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Social Media -->
                    <div class="mt-8 p-6 premium-card rounded-2xl">
                        <h3 class="font-bold text-lg text-primary mb-4">Follow Us</h3>
                        <div class="flex space-x-4">
                            <a href="#" class="w-12 h-12 premium-gradient rounded-xl flex items-center justify-center text-white hover:scale-110 transition-transform duration-300">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="w-12 h-12 gold-gradient rounded-xl flex items-center justify-center text-white hover:scale-110 transition-transform duration-300">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="w-12 h-12 premium-gradient rounded-xl flex items-center justify-center text-white hover:scale-110 transition-transform duration-300">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" class="w-12 h-12 gold-gradient rounded-xl flex items-center justify-center text-white hover:scale-110 transition-transform duration-300">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="#" class="w-12 h-12 premium-gradient rounded-xl flex items-center justify-center text-white hover:scale-110 transition-transform duration-300">
                                <i class="fab fa-youtube"></i>
                            </a>
                        </div>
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
                    Ready to Get Started?
                </div>
                <h2 class="font-heading font-bold text-4xl lg:text-5xl mb-6">
                    Have Questions About Our <span class="text-gradient">Courses?</span>
                </h2>
                <p class="text-xl text-gray-300 mb-12 leading-relaxed">
                    Our team is here to help you make the right choice for your career. Get in touch with us today!
                </p>
                
                <div class="flex flex-col sm:flex-row gap-6 justify-center">
                    <a href="<?= AppConfig::getBaseUrl() ?>pages/courses.php" class="inline-flex items-center premium-button text-white px-8 py-4 rounded-xl font-semibold text-lg hover:scale-105 transition-all duration-300 shadow-premium">
                        <i class="fas fa-book mr-3"></i>Browse Courses
                    </a>
                    <button class="glass-effect text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:bg-opacity-20 transition-all duration-300">
                        <i class="fas fa-phone mr-3"></i>Schedule a Call
                    </button>
                </div>
            </div>
        </div>
    </section>

<?php include '../includes/footer.php'; ?>

