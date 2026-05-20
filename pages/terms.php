<?php
// Determine the correct path to config based on current directory
$config_path = file_exists('config/app_config.php') ? 'config/app_config.php' : '../config/app_config.php';
require_once $config_path;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - <?= AppConfig::getCompanyName() ?></title>
    <meta name="description" content="Terms and conditions for using Nipun India's skill development and training services.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#f59e0b',
                        accent: '#10b981'
                    },
                    fontFamily: {
                        'heading': ['Poppins', 'sans-serif'],
                        'body': ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        .premium-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .gold-gradient {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .text-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .premium-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .shadow-premium-lg {
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
    </style>
</head>
<body class="font-body bg-gray-50">
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="premium-gradient text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-0 left-0 w-96 h-96 bg-secondary rounded-full filter blur-3xl transform -translate-x-1/2 -translate-y-1/2"></div>
            <div class="absolute bottom-0 right-0 w-96 h-96 bg-secondary rounded-full filter blur-3xl transform translate-x-1/2 translate-y-1/2"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-4 py-16">
            <div class="text-center">
                <h1 class="font-heading font-bold text-4xl md:text-5xl mb-6">Terms & Conditions</h1>
                <p class="text-xl text-gray-200 max-w-3xl mx-auto">
                    Please read these terms and conditions carefully before using our services.
                </p>
            </div>
        </div>
    </section>

    <!-- Terms Content -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                <div class="premium-card p-8 rounded-2xl shadow-premium-lg">
                    
                    <!-- Last Updated -->
                    <div class="text-center mb-8">
                        <p class="text-gray-600">Last updated: <?= date('F j, Y') ?></p>
                    </div>

                    <!-- Introduction -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">1. Introduction</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            Welcome to <?= AppConfig::getCompanyName() ?> ("we," "our," or "us"). These Terms and Conditions govern your use of our website, services, and any related applications (collectively, the "Service").
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            By accessing or using our Service, you agree to be bound by these Terms. If you disagree with any part of these terms, then you may not access the Service.
                        </p>
                    </div>

                    <!-- Services -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">2. Services</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            <?= AppConfig::getCompanyName() ?> provides skill development and training services including but not limited to:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li>Vocational training programs</li>
                            <li>IT and programming courses</li>
                            <li>Digital marketing training</li>
                            <li>Beauty and wellness courses</li>
                            <li>Technical skills development</li>
                            <li>Healthcare training programs</li>
                            <li>Certificate programs</li>
                            <li>Franchise opportunities</li>
                        </ul>
                    </div>

                    <!-- User Accounts -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">3. User Accounts</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            When you create an account with us, you must provide accurate, complete, and current information. You are responsible for safeguarding the password and for all activities that occur under your account.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            You agree not to disclose your password to any third party and to take sole responsibility for any activities or actions under your account.
                        </p>
                    </div>

                    <!-- Payment Terms -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">4. Payment Terms</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            All fees for our services are payable in advance. Payment can be made through our authorized payment gateways. Prices are subject to change with prior notice.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            Refunds are subject to our refund policy, which may vary depending on the course or service purchased.
                        </p>
                    </div>

                    <!-- Intellectual Property -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">5. Intellectual Property</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            The Service and its original content, features, and functionality are and will remain the exclusive property of <?= AppConfig::getCompanyName() ?> and its licensors.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            You may not reproduce, distribute, modify, create derivative works of, publicly display, publicly perform, republish, download, store, or transmit any of the material on our Service.
                        </p>
                    </div>

                    <!-- User Conduct -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">6. User Conduct</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            You agree not to use the Service to:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li>Violate any applicable laws or regulations</li>
                            <li>Infringe upon the rights of others</li>
                            <li>Transmit harmful, offensive, or inappropriate content</li>
                            <li>Attempt to gain unauthorized access to our systems</li>
                            <li>Interfere with the proper functioning of the Service</li>
                            <li>Use the Service for commercial purposes without authorization</li>
                        </ul>
                    </div>

                    <!-- Privacy -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">7. Privacy</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Your privacy is important to us. Please review our <a href="<?= AppConfig::getPrivacyPolicyUrl() ?>" class="text-primary hover:text-secondary transition-colors">Privacy Policy</a>, which also governs your use of the Service.
                        </p>
                    </div>

                    <!-- Disclaimers -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">8. Disclaimers</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            The information on our Service is provided on an "as is" basis. <?= AppConfig::getCompanyName() ?> makes no warranties, expressed or implied, and hereby disclaims all warranties.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            We do not guarantee that the Service will be uninterrupted, secure, or error-free.
                        </p>
                    </div>

                    <!-- Limitation of Liability -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">9. Limitation of Liability</h2>
                        <p class="text-gray-700 leading-relaxed">
                            In no event shall <?= AppConfig::getCompanyName() ?> be liable for any indirect, incidental, special, consequential, or punitive damages arising out of or relating to your use of the Service.
                        </p>
                    </div>

                    <!-- Termination -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">10. Termination</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We may terminate or suspend your account and bar access to the Service immediately, without prior notice or liability, under our sole discretion, for any reason whatsoever.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            Upon termination, your right to use the Service will cease immediately.
                        </p>
                    </div>

                    <!-- Governing Law -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">11. Governing Law</h2>
                        <p class="text-gray-700 leading-relaxed">
                            These Terms shall be interpreted and governed by the laws of India, without regard to its conflict of law provisions.
                        </p>
                    </div>

                    <!-- Changes to Terms -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">12. Changes to Terms</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We reserve the right to modify or replace these Terms at any time. If a revision is material, we will provide at least 30 days notice prior to any new terms taking effect.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            What constitutes a material change will be determined at our sole discretion.
                        </p>
                    </div>

                    <!-- Contact Information -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">13. Contact Information</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            If you have any questions about these Terms and Conditions, please contact us:
                        </p>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-gray-700"><strong>Email:</strong> <?= AppConfig::getPrimaryEmail() ?></p>
                            <p class="text-gray-700"><strong>Phone:</strong> <?= AppConfig::getPrimaryPhone() ?></p>
                            <p class="text-gray-700"><strong>Address:</strong> <?= AppConfig::getFullAddress() ?></p>
                        </div>
                    </div>

                    <!-- Acceptance -->
                    <div class="text-center pt-8 border-t border-gray-200">
                        <p class="text-gray-600">
                            By using our Service, you acknowledge that you have read and understood these Terms and Conditions and agree to be bound by them.
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>
</body>
</html> 