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
    <title>Privacy Policy - <?= AppConfig::getCompanyName() ?></title>
    <meta name="description" content="Privacy policy for Nipun India's skill development and training services.">
    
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
                <h1 class="font-heading font-bold text-4xl md:text-5xl mb-6">Privacy Policy</h1>
                <p class="text-xl text-gray-200 max-w-3xl mx-auto">
                    Learn how we collect, use, and protect your personal information.
                </p>
            </div>
        </div>
    </section>

    <!-- Privacy Content -->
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
                            At <?= AppConfig::getCompanyName() ?> ("we," "our," or "us"), we are committed to protecting your privacy and ensuring the security of your personal information.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website, use our services, or interact with us in any way.
                        </p>
                    </div>

                    <!-- Information We Collect -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">2. Information We Collect</h2>
                        
                        <h3 class="font-heading font-semibold text-xl text-gray-800 mb-3">2.1 Personal Information</h3>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We may collect the following personal information:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4 mb-6">
                            <li>Name, email address, and phone number</li>
                            <li>Date of birth and gender</li>
                            <li>Educational background and qualifications</li>
                            <li>Address and contact details</li>
                            <li>Payment information (processed securely)</li>
                            <li>Course preferences and enrollment history</li>
                            <li>Franchise application details (if applicable)</li>
                        </ul>

                        <h3 class="font-heading font-semibold text-xl text-gray-800 mb-3">2.2 Automatically Collected Information</h3>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            When you visit our website, we automatically collect:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li>IP address and device information</li>
                            <li>Browser type and version</li>
                            <li>Operating system</li>
                            <li>Pages visited and time spent</li>
                            <li>Referring website</li>
                            <li>Cookies and similar technologies</li>
                        </ul>
                    </div>

                    <!-- How We Use Information -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">3. How We Use Your Information</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We use the collected information for the following purposes:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li>Provide and maintain our services</li>
                            <li>Process enrollments and payments</li>
                            <li>Send important updates and notifications</li>
                            <li>Respond to your inquiries and support requests</li>
                            <li>Improve our website and services</li>
                            <li>Send marketing communications (with your consent)</li>
                            <li>Comply with legal obligations</li>
                            <li>Prevent fraud and ensure security</li>
                        </ul>
                    </div>

                    <!-- Information Sharing -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">4. Information Sharing and Disclosure</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We do not sell, trade, or rent your personal information to third parties. We may share your information in the following circumstances:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li><strong>Service Providers:</strong> With trusted third-party service providers who assist us in operating our website and providing services</li>
                            <li><strong>Legal Requirements:</strong> When required by law or to protect our rights and safety</li>
                            <li><strong>Business Transfers:</strong> In connection with a merger, acquisition, or sale of assets</li>
                            <li><strong>Consent:</strong> With your explicit consent for specific purposes</li>
                        </ul>
                    </div>

                    <!-- Data Security -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">5. Data Security</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            However, no method of transmission over the internet or electronic storage is 100% secure, and we cannot guarantee absolute security.
                        </p>
                    </div>

                    <!-- Cookies and Tracking -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">6. Cookies and Tracking Technologies</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We use cookies and similar tracking technologies to enhance your experience on our website. These technologies help us:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4 mb-4">
                            <li>Remember your preferences and settings</li>
                            <li>Analyze website traffic and usage patterns</li>
                            <li>Provide personalized content and advertisements</li>
                            <li>Improve website functionality and performance</li>
                        </ul>
                        <p class="text-gray-700 leading-relaxed">
                            You can control cookie settings through your browser preferences, though disabling cookies may affect website functionality.
                        </p>
                    </div>

                    <!-- Third-Party Links -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">7. Third-Party Links</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Our website may contain links to third-party websites. We are not responsible for the privacy practices or content of these external sites. We encourage you to review their privacy policies before providing any personal information.
                        </p>
                    </div>

                    <!-- Your Rights -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">8. Your Rights and Choices</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            You have the following rights regarding your personal information:
                        </p>
                        <ul class="list-disc list-inside text-gray-700 space-y-2 ml-4">
                            <li><strong>Access:</strong> Request access to your personal information</li>
                            <li><strong>Correction:</strong> Request correction of inaccurate information</li>
                            <li><strong>Deletion:</strong> Request deletion of your personal information</li>
                            <li><strong>Portability:</strong> Request a copy of your data in a portable format</li>
                            <li><strong>Objection:</strong> Object to processing of your personal information</li>
                            <li><strong>Withdrawal:</strong> Withdraw consent for marketing communications</li>
                        </ul>
                    </div>

                    <!-- Data Retention -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">9. Data Retention</h2>
                        <p class="text-gray-700 leading-relaxed">
                            We retain your personal information for as long as necessary to fulfill the purposes outlined in this Privacy Policy, unless a longer retention period is required or permitted by law. We will delete or anonymize your information when it is no longer needed.
                        </p>
                    </div>

                    <!-- Children's Privacy -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">10. Children's Privacy</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Our services are not intended for children under the age of 13. We do not knowingly collect personal information from children under 13. If you are a parent or guardian and believe your child has provided us with personal information, please contact us immediately.
                        </p>
                    </div>

                    <!-- International Transfers -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">11. International Data Transfers</h2>
                        <p class="text-gray-700 leading-relaxed">
                            Your information may be transferred to and processed in countries other than your own. We ensure that such transfers comply with applicable data protection laws and implement appropriate safeguards to protect your information.
                        </p>
                    </div>

                    <!-- Changes to Privacy Policy -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">12. Changes to This Privacy Policy</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            We may update this Privacy Policy from time to time. We will notify you of any material changes by posting the new Privacy Policy on this page and updating the "Last updated" date.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            We encourage you to review this Privacy Policy periodically to stay informed about how we protect your information.
                        </p>
                    </div>

                    <!-- Contact Information -->
                    <div class="mb-8">
                        <h2 class="font-heading font-bold text-2xl text-primary mb-4">13. Contact Us</h2>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            If you have any questions about this Privacy Policy or our data practices, please contact us:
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
                            By using our services, you acknowledge that you have read and understood this Privacy Policy and consent to the collection and use of your information as described herein.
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