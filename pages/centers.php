<?php 
require_once '../config/app_config.php';
require_once '../config/database_config.php';
$page_title = "Partner institutions - Nipun India";

// Fetch approved franchises from database
$approvedCenters = [];
$centersByState = [];
$allStates = [];
$selectedState = $_GET['state'] ?? 'all';

try {
    $pdo = getDB();
    if ($pdo) {
        // Build query with optional state filter
        $whereClause = "WHERE status = 'approved'";
        $params = [];
        
        if ($selectedState !== 'all' && !empty($selectedState)) {
            $whereClause .= " AND state = :state";
            $params[':state'] = $selectedState;
        }
        
        // Fetch all approved franchises
        $stmt = $pdo->prepare("
            SELECT 
                id,
                institute_name,
                full_address,
                state,
                district,
                mandal,
                area_locality,
                pin_code,
                business_phone,
                business_email,
                application_number
            FROM franchise_applications 
            {$whereClause}
            ORDER BY state ASC, district ASC, institute_name ASC
        ");
        $stmt->execute($params);
        $approvedCenters = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get all available states for filter dropdown
        $statesStmt = $pdo->query("
            SELECT DISTINCT state 
            FROM franchise_applications 
            WHERE status = 'approved' AND state IS NOT NULL AND state != ''
            ORDER BY state ASC
        ");
        $allStates = $statesStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Group centers by state
        foreach ($approvedCenters as $center) {
            $state = $center['state'] ?? 'Other';
            if (!isset($centersByState[$state])) {
                $centersByState[$state] = [];
            }
            $centersByState[$state][] = $center;
        }
    }
} catch (Exception $e) {
    // Handle error silently, show empty state
    $approvedCenters = [];
    $centersByState = [];
    $allStates = [];
}

include '../includes/header.php'; 
?>

    <!-- Centers Hero Section -->
    <section class="relative flex items-center justify-center text-white overflow-hidden" style="height: 400px; background: linear-gradient(135deg, rgba(0,36,67,0.9) 0%, rgba(0,36,67,0.8) 100%), url('<?= AppConfig::getBaseUrl() . AppConfig::getHeroBackgroundPath() ?>'); background-size: cover; background-position: center;">
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="font-heading font-bold text-4xl lg:text-5xl leading-tight mb-4">
                    Our <span class="text-secondary">partner institutions</span>
                </h1>
                <p class="text-lg text-gray-200 mb-6">
                    Explore approved Nipun India partner schools and institutions on the national network — admissions, academics, and operations on one ERP stack.
                </p>
                <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="premium-button text-white px-8 py-4 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block">
                    <i class="fas fa-handshake mr-2"></i>School / partnership enquiry
                </a>
            </div>
        </div>
    </section>

    <!-- Centers Grid -->
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="max-w-6xl mx-auto">
                
                <!-- Section Header -->
                <div class="text-center mb-12">
                    <h2 class="font-heading font-bold text-3xl lg:text-4xl text-primary mb-4">
                        Pan-India Network
                    </h2>
                    <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                        Our approved partner institutions are listed by state to help parents and schools discover authorised deployments nationwide.
                    </p>
                    <?php if (!empty($approvedCenters)): ?>
                        <p class="text-sm text-gray-500 mt-2">
                            Showing <?= count($approvedCenters) ?> approved partner institution<?= count($approvedCenters) != 1 ? 's' : '' ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- State Filter -->
                <?php if (!empty($allStates)): ?>
                    <div class="mb-12 flex flex-col sm:flex-row items-center justify-center gap-4">
                        <label for="stateFilter" class="text-gray-700 font-semibold text-sm sm:text-base flex items-center gap-2">
                            <i class="fas fa-filter text-primary"></i>
                            Filter by State:
                        </label>
                        <form method="GET" action="" class="w-full sm:w-auto">
                            <select 
                                id="stateFilter" 
                                name="state" 
                                onchange="this.form.submit()"
                                class="w-full sm:w-64 px-4 py-3 rounded-lg border-2 border-gray-300 focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200 bg-white text-gray-800 font-medium cursor-pointer appearance-none"
                                style="background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3e%3cpolyline points=\'6 9 12 15 18 9\'%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.75rem center; background-size: 1.5em 1.5em; padding-right: 2.5rem;"
                            >
                                <option value="all" <?= $selectedState === 'all' ? 'selected' : '' ?>>
                                    All States (<?= count($approvedCenters) ?>)
                                </option>
                                <?php foreach ($allStates as $state): ?>
                                    <?php
                                        $stateCount = isset($centersByState[$state]) ? count($centersByState[$state]) : 0;
                                    ?>
                                    <option value="<?= htmlspecialchars($state) ?>" <?= $selectedState === $state ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($state) ?> (<?= $stateCount ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <noscript>
                                <button type="submit" class="mt-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-opacity-90 transition">
                                    Apply Filter
                                </button>
                            </noscript>
                        </form>
                        <?php if ($selectedState !== 'all'): ?>
                            <a href="centers.php" class="text-primary hover:text-primary/80 text-sm font-medium underline flex items-center gap-1">
                                <i class="fas fa-times"></i>
                                Clear Filter
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($approvedCenters)): ?>
                    <!-- Empty State -->
                    <div class="text-center py-20">
                        <div class="w-24 h-24 mx-auto mb-6 bg-gray-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-building text-4xl text-gray-400"></i>
                        </div>
                        <h3 class="font-heading font-bold text-2xl text-gray-800 mb-3">No approved institutions yet</h3>
                        <p class="text-gray-600 mb-8 max-w-md mx-auto">
                            Partner institutions will be listed here after registration and approval.
                        </p>
                        <a href="<?= AppConfig::getBaseUrl() ?>pages/franchise-enquiry.php" class="premium-button text-white px-6 py-3 rounded-xl font-semibold hover:scale-105 transition-all duration-300 inline-block">
                            <i class="fas fa-handshake mr-2"></i>School / partnership enquiry
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Display Centers by State -->
                    <?php if ($selectedState !== 'all' && count($centersByState) === 1): ?>
                        <!-- Single state selected - no state header needed -->
                        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                            <?php foreach ($approvedCenters as $center): ?>
                                <div class="premium-card p-6 rounded-2xl shadow-premium bg-white hover:shadow-premium-lg transition-all duration-300">
                                    <div class="flex items-center mb-4">
                                        <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center mr-4 flex-shrink-0">
                                            <i class="fas fa-building text-white text-xl"></i>
                                        </div>
                                        <h3 class="font-heading font-bold text-xl text-primary"><?= htmlspecialchars($center['institute_name'] ?? 'Institution') ?></h3>
                                    </div>
                                    <div class="space-y-3">
                                        <?php if (!empty($center['full_address'])): ?>
                                            <div class="flex items-start text-gray-600">
                                                <i class="fas fa-map-marker-alt text-secondary mr-3 mt-1 flex-shrink-0"></i>
                                                <span class="text-sm"><?= htmlspecialchars($center['full_address']) ?><?= !empty($center['pin_code']) ? ' – ' . htmlspecialchars($center['pin_code']) : '' ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($center['district'])): ?>
                                            <div class="flex items-center text-gray-600 text-sm">
                                                <i class="fas fa-city text-secondary mr-3"></i>
                                                <span><?= htmlspecialchars($center['district']) ?><?= !empty($center['mandal']) ? ', ' . htmlspecialchars($center['mandal']) : '' ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($center['business_phone'])): ?>
                                            <div class="flex items-center text-gray-600 text-sm">
                                                <i class="fas fa-phone text-secondary mr-3"></i>
                                                <a href="tel:<?= htmlspecialchars($center['business_phone']) ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars($center['business_phone']) ?></a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Multiple states - show grouped by state -->
                        <?php foreach ($centersByState as $state => $centers): ?>
                            <div class="mb-12">
                                <h3 class="font-heading font-bold text-2xl text-primary mb-6">
                                    <?= htmlspecialchars($state) ?>
                                    <span class="text-sm font-normal text-gray-500 ml-2">(<?= count($centers) ?> institution<?= count($centers) != 1 ? 's' : '' ?>)</span>
                                </h3>
                                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                                    <?php foreach ($centers as $center): ?>
                                        <div class="premium-card p-6 rounded-2xl shadow-premium bg-white hover:shadow-premium-lg transition-all duration-300">
                                            <div class="flex items-center mb-4">
                                                <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center mr-4 flex-shrink-0">
                                                    <i class="fas fa-building text-white text-xl"></i>
                                                </div>
                                                <h3 class="font-heading font-bold text-xl text-primary"><?= htmlspecialchars($center['institute_name'] ?? 'Institution') ?></h3>
                                            </div>
                                            <div class="space-y-3">
                                                <?php if (!empty($center['full_address'])): ?>
                                                    <div class="flex items-start text-gray-600">
                                                        <i class="fas fa-map-marker-alt text-secondary mr-3 mt-1 flex-shrink-0"></i>
                                                        <span class="text-sm"><?= htmlspecialchars($center['full_address']) ?><?= !empty($center['pin_code']) ? ' – ' . htmlspecialchars($center['pin_code']) : '' ?></span>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($center['district'])): ?>
                                                    <div class="flex items-center text-gray-600 text-sm">
                                                        <i class="fas fa-city text-secondary mr-3"></i>
                                                        <span><?= htmlspecialchars($center['district']) ?><?= !empty($center['mandal']) ? ', ' . htmlspecialchars($center['mandal']) : '' ?></span>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($center['business_phone'])): ?>
                                                    <div class="flex items-center text-gray-600 text-sm">
                                                        <i class="fas fa-phone text-secondary mr-3"></i>
                                                        <a href="tel:<?= htmlspecialchars($center['business_phone']) ?>" class="hover:text-primary transition-colors"><?= htmlspecialchars($center['business_phone']) ?></a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>


            </div>
        </div>
    </section>

<?php include '../includes/footer.php'; ?>


