<?php 
require_once '../config/app_config.php';
require_once '../config/database_config.php';
require_once '../config/settings_helper.php';

$page_title = 'Franchise Enquiry Form - Nipun India';

// Handle submission
$submitMessage = '';
$submitType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = trim($_POST['business_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $mobile       = trim($_POST['mobile'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $zip          = trim($_POST['zip'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $state        = trim($_POST['state'] ?? '');
    $district     = trim($_POST['district'] ?? '');
    $language     = trim($_POST['language'] ?? '');
    $messageBody  = trim($_POST['message'] ?? '');

    // Basic validation
    $errors = [];
    if ($businessName === '') { $errors[] = 'Business Name is required.'; }
    if ($contactPerson === '') { $errors[] = 'Contact Person is required.'; }
    if (!preg_match('/^\d{10}$/', $mobile)) { $errors[] = 'Enter a valid 10-digit mobile number.'; }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email address.'; }
    if ($address === '') { $errors[] = 'Full Address is required.'; }
    if ($state === '') { $errors[] = 'Please select a State.'; }
    if ($language === '') { $errors[] = 'Please select Communication Language.'; }

    if (empty($errors)) {
        try {
            $db = Database::getInstance();
            $pdo = $db->getConnection();

            // Create table if it doesn't exist
            $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_enquiries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                business_name VARCHAR(255) NOT NULL,
                contact_person VARCHAR(255) NOT NULL,
                mobile VARCHAR(20) NOT NULL,
                email VARCHAR(255) NULL,
                address TEXT NOT NULL,
                state VARCHAR(100) NOT NULL,
                district VARCHAR(100) NULL,
                zip VARCHAR(10) NULL,
                language VARCHAR(50) NOT NULL,
                message TEXT NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $insertId = $db->insert('franchise_enquiries', [
                'business_name' => $businessName,
                'contact_person' => $contactPerson,
                'mobile' => $mobile,
                'email' => $email,
                'address' => $address,
                'state' => $state,
                'district' => $district,
                'zip' => $zip,
                'language' => $language,
                'message' => $messageBody,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);

            if ($insertId) {
                $submitType = 'success';
                $submitMessage = 'Thank you! Your enquiry has been submitted successfully. Our team will contact you soon.';
                // Clear POST values after success
                $_POST = [];
            } else {
                $submitType = 'error';
                $submitMessage = 'Unable to submit enquiry at the moment. Please try again.';
            }
        } catch (Exception $e) {
            $submitType = 'error';
            $submitMessage = AppConfig::isDevelopment() ? $e->getMessage() : 'An unexpected error occurred. Please try again later.';
        }
    } else {
        $submitType = 'error';
        $submitMessage = implode(' ', $errors);
    }
}

include '../includes/header.php'; 
?>

<!-- Hero Section -->
<section class="relative flex items-center justify-center text-white overflow-hidden" style="height: 320px; background: linear-gradient(135deg, rgba(0,36,67,0.9) 0%, rgba(0,36,67,0.8) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center;">
  <div class="container mx-auto px-4 relative z-10">
    <div class="max-w-3xl mx-auto text-center">
      <h1 class="font-heading font-bold text-4xl lg:text-6xl leading-tight mb-4">Franchise Enquiry Form</h1>
      <p class="text-lg text-gray-200">Share your details and our team will contact you with the next steps.</p>
    </div>
  </div>
  
</section>

<!-- Form Section -->
<section class="py-16 bg-gray-50">
  <div class="container mx-auto px-4">
    <div class="max-w-4xl mx-auto premium-card p-8 rounded-2xl bg-white">
      <?php if (!empty($submitMessage)): ?>
        <div class="mb-6 p-4 rounded-lg <?php echo $submitType === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'; ?>">
          <?= htmlspecialchars($submitMessage) ?>
        </div>
      <?php endif; ?>
      <form method="post" action="#" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Business Name -->
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
          <input type="text" name="business_name" value="<?= htmlspecialchars($_POST['business_name'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Enter business name">
        </div>

        <!-- Contact Person -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
          <input type="text" name="contact_person" value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Full name">
        </div>

        <!-- Mobile Number -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Mobile Number</label>
          <input type="tel" name="mobile" value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>" required pattern="[0-9]{10}" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="10-digit mobile">
        </div>

        <!-- Email -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="example@email.com">
        </div>

        <!-- Zip Code -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Zip Code</label>
          <input type="text" name="zip" value="<?= htmlspecialchars($_POST['zip'] ?? '') ?>" pattern="[0-9]{6}" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="6-digit PIN">
        </div>

        <!-- Full Address -->
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Full Address</label>
          <textarea name="address" rows="3" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="House No, Street, Area, City"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
        </div>

        <!-- State -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
          <select name="state" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent">
            <option value="">Select State</option>
            <option>Andhra Pradesh</option>
            <option>Telangana</option>
            <option>Tamil Nadu</option>
            <option>Karnataka</option>
            <option>Maharashtra</option>
            <option>Gujarat</option>
            <option>Kerala</option>
            <option>Delhi</option>
            <option>Madhya Pradesh</option>
            <option>Uttar Pradesh</option>
            <option>Bihar</option>
            <option>Rajasthan</option>
            <option>Odisha</option>
            <option>West Bengal</option>
            <option>Punjab</option>
            <option>Haryana</option>
            <option>Jharkhand</option>
            <option>Chhattisgarh</option>
            <option>Uttarakhand</option>
            <option>Himachal Pradesh</option>
            <option>Assam</option>
            <option>Jammu & Kashmir</option>
            <option>Others</option>
          </select>
        </div>

        <!-- District -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
          <input type="text" name="district" value="<?= htmlspecialchars($_POST['district'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Enter district">
        </div>

        <!-- Communication Language -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Communication Language</label>
          <select name="language" required class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent">
            <option value="">Select Language</option>
            <option <?= (($_POST['language'] ?? '') === 'ENGLISH') ? 'selected' : '' ?>>ENGLISH</option>
            <option <?= (($_POST['language'] ?? '') === 'HINDI') ? 'selected' : '' ?>>HINDI</option>
            <option <?= (($_POST['language'] ?? '') === 'TELUGU') ? 'selected' : '' ?>>TELUGU</option>
          </select>
        </div>

        <!-- Message -->
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
          <textarea name="message" rows="4" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Share more about your requirements"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
        </div>

        <div class="md:col-span-2 flex gap-4">
          <button type="submit" class="premium-button text-white px-8 py-4 rounded-xl font-semibold hover:scale-105 transition-all duration-300">Submit Enquiry</button>
          <a href="<?= AppConfig::getBaseUrl() ?>pages/contact.php" class="inline-flex items-center bg-gray-100 hover:bg-gray-200 text-primary px-8 py-4 rounded-xl font-semibold transition-all duration-300">Contact sales</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>


