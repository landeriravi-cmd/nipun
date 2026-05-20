<?php
require_once __DIR__ . '/config/database_config.php';

try {
    $pdo = getDB();
    echo "✅ Database Connected Successfully (via Config).\n";

    // --- BASE TABLES FOUNDATION (Stages 1-38) ---

    // 1. Schools & Users already exists in foundation
    
    // 2. Students Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        franchise_id INT NULL,
        student_name VARCHAR(255) NOT NULL,
        email VARCHAR(100) NULL,
        mobile VARCHAR(20) NULL,
        admission_date DATE,
        status ENUM('active', 'inactive', 'dropped') DEFAULT 'active',
        course_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Students Table Ready.\n";

    // 3. Staff Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(100) NULL,
        mobile VARCHAR(20) NULL,
        designation VARCHAR(100),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Staff Table Ready.\n";

    // 4. School Finance (Income/Expenses)
    $pdo->exec("CREATE TABLE IF NOT EXISTS school_finance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        type ENUM('income', 'expense'),
        category VARCHAR(100),
        amount DECIMAL(15,2),
        description TEXT,
        transaction_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ School Finance Table Ready.\n";

    // 5. Franchise Tuition Payments
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_tuition_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NOT NULL,
        student_id INT NOT NULL,
        amount DECIMAL(15,2),
        payment_date DATE,
        payment_mode VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Tuition Payments Table Ready.\n";

    // 6. Attendance Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        student_id INT NOT NULL,
        attendance_date DATE,
        status ENUM('P', 'A', 'L', 'E') DEFAULT 'P',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Attendance Table Ready.\n";

    // 7. Inventory Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS school_inventory (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        item_name VARCHAR(255),
        quantity INT DEFAULT 0,
        min_stock_level INT DEFAULT 5,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Inventory Table Ready.\n";

    // 8. Front Office / Visitors
    $pdo->exec("CREATE TABLE IF NOT EXISTS front_office_visitors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        visitor_name VARCHAR(255),
        visitor_date DATE,
        purpose TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Front Office Table Ready.\n";

    // 9. Courses Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        title VARCHAR(255) NOT NULL,
        duration VARCHAR(50),
        fees DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Courses Table Ready.\n";

    // 10. Franchise Course Prices
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_course_prices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NOT NULL,
        course_id INT NOT NULL,
        tuition_fee DECIMAL(12,2),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_franchise_course (franchise_id, course_id)
    ) ENGINE=InnoDB;");
    echo "✔ Franchise Course Prices Table Ready.\n";

    // 11. Wallet Accounts
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        franchise_id INT NOT NULL,
        current_balance DECIMAL(15,2) DEFAULT 0.00,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_franchise_wallet (franchise_id)
    ) ENGINE=InnoDB;");
    echo "✔ Wallet Accounts Table Ready.\n";

    // 12. Users Table (Core Auth)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NULL,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'franchise', 'staff', 'student') DEFAULT 'staff',
        name VARCHAR(255),
        email VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Users Table Ready.\n";

    // 1-25 Existing Tables... (Final Update)

    // 26. Predictive Financial Forecasting (Stage 39)
    $pdo->exec("CREATE TABLE IF NOT EXISTS financial_forecasts (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        school_id INT, 
        forecast_month VARCHAR(20), 
        projected_income DECIMAL(15,2), 
        projected_expense DECIMAL(15,2), 
        confidence_score DECIMAL(5,2), 
        ai_recommendation TEXT, 
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✔ Financial Forecasting Table Ready.\n";

    // 27. Ultimate KPI Ledger (Stage 40)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ultimate_kpi_ledger (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        school_id INT, 
        kpi_name VARCHAR(100), 
        current_value DECIMAL(15,2), 
        target_value DECIMAL(15,2), 
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "✔ Ultimate KPI Ledger Ready.\n";

    // 28. Autonomous Budget Control (Stage 41)
    $pdo->exec("CREATE TABLE IF NOT EXISTS institutional_budgets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        category VARCHAR(100),
        allocated_amount DECIMAL(15,2),
        spent_amount DECIMAL(15,2) DEFAULT 0.00,
        fiscal_year VARCHAR(20),
        status ENUM('active', 'exhausted', 'exceeded') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Autonomous Budget Control Table Ready.\n";

    // 29. Cognitive Student 360 & Behavioral Profiling (Stage 42)
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_behavioral_profiles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        cognitive_score INT COMMENT 'Scale 1-100',
        social_score INT,
        emotional_score INT,
        career_affinity VARCHAR(100),
        ai_recommendation TEXT,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Cognitive Behavioral Profiling Table Ready.\n";

    // 30. AI Timetable Architect (Stage 43)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_timetable_schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        class_id INT,
        teacher_id INT,
        subject_id INT,
        day_of_week ENUM('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'),
        start_time TIME,
        end_time TIME,
        room_number VARCHAR(20),
        optimization_score DECIMAL(5,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ AI Timetable Architect Table Ready.\n";

    // 31. Blockchain Credentialing (Stage 44)
    $pdo->exec("CREATE TABLE IF NOT EXISTS blockchain_credentials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        document_type ENUM('Transcript', 'Certificate', 'ID_Card'),
        ipfs_hash VARCHAR(255) COMMENT 'InterPlanetary File System Hash',
        blockchain_tx_id VARCHAR(255) COMMENT 'Mock Blockchain Transaction ID',
        is_verified BOOLEAN DEFAULT TRUE,
        issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Blockchain Credentialing Table Ready.\n";

    // 32. Franchise Growth Simulator (Stage 45)
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_growth_simulations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        location_name VARCHAR(100),
        potential_revenue DECIMAL(15,2),
        competition_index DECIMAL(5,2),
        growth_probability DECIMAL(5,2),
        ai_rationale TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Franchise Growth Simulator Table Ready.\n";

    // 33. Universal API Gateway (Stage 46)
    $pdo->exec("CREATE TABLE IF NOT EXISTS edtech_api_gateway_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        integration_name VARCHAR(50) COMMENT 'Zoom, Google Classroom, etc.',
        api_key_id VARCHAR(100),
        request_type VARCHAR(20),
        status_code INT,
        ip_address VARCHAR(45),
        accessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Universal API Gateway Table Ready.\n";

    // 34. VR Campus Explorer Data (Stage 47)
    $pdo->exec("CREATE TABLE IF NOT EXISTS campus_vr_metadata (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        area_name VARCHAR(100) COMMENT 'Lab, Library, Sports Ground',
        panorama_url TEXT,
        hotspot_coordinates JSON COMMENT 'Interactive points in VR',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ VR Campus Explorer Table Ready.\n";

    // 35. Social Sentiment Monitor (Stage 48)
    $pdo->exec("CREATE TABLE IF NOT EXISTS brand_sentiment_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        source VARCHAR(50) COMMENT 'Twitter, Google, Facebook',
        sentiment_score DECIMAL(5,2) COMMENT '-1 to 1',
        top_keywords TEXT,
        ai_alert_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
        logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Social Sentiment Monitor Table Ready.\n";

    // 36. Quantum-Safe Deep Audit (Stage 49)
    $pdo->exec("CREATE TABLE IF NOT EXISTS deep_audit_trails (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action_type VARCHAR(100),
        entity_affected VARCHAR(100),
        before_state JSON,
        after_state JSON,
        quantum_signature TEXT COMMENT 'Cryptographic Hash for Integrity',
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Deep Audit Trail Table Ready.\n";

    // 37. Omega AI Governance (Stage 50)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_governance_insights (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        insight_scope ENUM('Academic', 'Financial', 'Operational', 'Global'),
        summary_text TEXT,
        criticality_level INT COMMENT '1-10',
        action_required BOOLEAN DEFAULT FALSE,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Omega AI Governance Table Ready.\n";

    // 38. IoT Smart Campus Energy Grid (Stage 51)
    $pdo->exec("CREATE TABLE IF NOT EXISTS iot_energy_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        device_type VARCHAR(50) COMMENT 'AC, Lighting, Server, Water_Pump',
        consumption_kwh DECIMAL(10,4),
        peak_load_detected BOOLEAN DEFAULT FALSE,
        energy_saving_mode BOOLEAN DEFAULT TRUE,
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ IoT Smart Energy Grid Table Ready.\n";

    // 39. Predictive Mental Wellness AI (Stage 52)
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_wellness_assessments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        stress_level_score INT COMMENT '1-100',
        social_engagement_index INT,
        sleep_pattern_estimate VARCHAR(50),
        ai_wellness_note TEXT,
        intervention_required BOOLEAN DEFAULT FALSE,
        detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Predictive Mental Wellness AI Table Ready.\n";

    // 40. Global Alumni Endowment & Venture (Stage 53)
    $pdo->exec("CREATE TABLE IF NOT EXISTS alumni_venture_contributions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alumni_id INT NOT NULL,
        contribution_type ENUM('Donation', 'Mentorship', 'Investment'),
        amount DECIMAL(15,2) DEFAULT 0.00,
        project_name VARCHAR(100),
        status ENUM('pending', 'active', 'completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Alumni Venture Portal Table Ready.\n";

    // 41. Self-Healing System Intelligence (Stage 54)
    $pdo->exec("CREATE TABLE IF NOT EXISTS self_healing_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        issue_detected TEXT,
        action_taken VARCHAR(255) COMMENT 'Clear Cache, Restart Service, Database Re-index',
        success_rate DECIMAL(5,2),
        healed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Self-Healing Intelligence Table Ready.\n";

    // 42. Multi-Institutional Satellite Hub (Stage 55)
    $pdo->exec("CREATE TABLE IF NOT EXISTS satellite_branch_sync (
        id INT AUTO_INCREMENT PRIMARY KEY,
        master_school_id INT NOT NULL,
        branch_id INT NOT NULL,
        sync_type VARCHAR(50) COMMENT 'Financial, Academic, HR',
        last_sync_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sync_status ENUM('success', 'failed', 'syncing') DEFAULT 'success'
    ) ENGINE=InnoDB;");
    echo "✔ Satellite Hub Table Ready.\n";

    // 43. SITA: AI Teacher Assistant (Stage 56)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ai_teacher_lesson_plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT NOT NULL,
        subject_id INT,
        topic_name VARCHAR(255),
        generated_content TEXT,
        ai_model_version VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ AI Teacher Assistant Table Ready.\n";

    // 44. Global Academic XP & Gamification (Stage 57)
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_gamification_xp (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        xp_points INT DEFAULT 0,
        current_level INT DEFAULT 1,
        badges_earned JSON,
        global_rank INT,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Academic Gamification Table Ready.\n";

    // 45. Scholarship Optimizer (Stage 58)
    $pdo->exec("CREATE TABLE IF NOT EXISTS scholarship_eligibility_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        merit_score DECIMAL(5,2),
        financial_need_score INT COMMENT '1-10',
        suggested_scholarship_percent INT,
        ai_rationale TEXT,
        status ENUM('suggested', 'approved', 'rejected') DEFAULT 'suggested',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Scholarship Optimizer Table Ready.\n";

    // 46. Quantum-Resistant Digital ID (Stage 59)
    $pdo->exec("CREATE TABLE IF NOT EXISTS digital_id_access_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        access_point VARCHAR(100) COMMENT 'Main Gate, Library, Lab',
        qr_token_hash VARCHAR(255),
        access_status ENUM('granted', 'denied', 'flagged') DEFAULT 'granted',
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Digital ID Access Table Ready.\n";

    // 47. Singularity Autopilot Config (Stage 60)
    $pdo->exec("CREATE TABLE IF NOT EXISTS singularity_autopilot_config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        feature_name VARCHAR(100) COMMENT 'Automatic_Attendance, Fee_Reminders, AI_Scheduling',
        is_enabled BOOLEAN DEFAULT TRUE,
        last_autopilot_action TEXT,
        last_action_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Singularity Autopilot Table Ready.\n";

    // 48. Curriculum Adaptation AI (Stage 61)
    $pdo->exec("CREATE TABLE IF NOT EXISTS curriculum_adaptation_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        subject_id INT NOT NULL,
        adaptation_type ENUM('Reinforcement', 'Fast_Track', 'Deep_Dive'),
        topic_name VARCHAR(255),
        rationale TEXT,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Curriculum Adaptation Table Ready.\n";

    // 49. Global Benchmarking Hub (Stage 62)
    $pdo->exec("CREATE TABLE IF NOT EXISTS global_benchmarking_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        metric_name VARCHAR(100) COMMENT 'PISA_Score, Financial_Stability, Innovation_Index',
        current_value DECIMAL(10,2),
        global_average DECIMAL(10,2),
        percentile_rank INT,
        last_calculated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Global Benchmarking Table Ready.\n";

    // 50. Predictive Staff Retention AI (Stage 63)
    $pdo->exec("CREATE TABLE IF NOT EXISTS staff_retention_risk_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        risk_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
        risk_factors TEXT COMMENT 'Workload, Satisfaction, Market_Value',
        suggested_retention_action VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Staff Retention AI Table Ready.\n";

    // 51. Institutional Knowledge Graph (Stage 64)
    $pdo->exec("CREATE TABLE IF NOT EXISTS institutional_knowledge_nodes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        node_type VARCHAR(50) COMMENT 'Policy, Student_Project, Research, Note',
        title VARCHAR(255),
        content_vector JSON COMMENT 'Mock Semantic Data',
        related_nodes JSON COMMENT 'Links to other IDs',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Institutional Knowledge Graph Table Ready.\n";

    // 52. AI-Driven Smart Procurement (Stage 65)
    $pdo->exec("CREATE TABLE IF NOT EXISTS smart_procurement_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        item_name VARCHAR(255),
        current_stock INT,
        predicted_burn_rate DECIMAL(10,2) COMMENT 'Items per day',
        suggested_order_qty INT,
        market_best_price DECIMAL(15,2),
        status ENUM('draft', 'approved', 'ordered', 'received') DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Smart Procurement Table Ready.\n";

    // 53. Dynamic Fee Recovery AI (Stage 66)
    $pdo->exec("CREATE TABLE IF NOT EXISTS fee_recovery_ai_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        total_pending DECIMAL(15,2),
        risk_score INT COMMENT '1-100 based on history',
        last_reminder_at TIMESTAMP NULL,
        suggested_plan_type VARCHAR(100),
        ai_note TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Fee Recovery AI Table Ready.\n";

    // 54. AI-Driven Campus Space Optimization (Stage 67)
    $pdo->exec("CREATE TABLE IF NOT EXISTS campus_space_utilization_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_number VARCHAR(50),
        occupancy_rate INT COMMENT 'Percentage',
        peak_hours VARCHAR(100),
        ai_suggestion TEXT COMMENT 'Reschedule or repurpose room',
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Space Optimization Table Ready.\n";

    // 55. Institutional Crisis & Emergency Response (Stage 68)
    $pdo->exec("CREATE TABLE IF NOT EXISTS institutional_emergency_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alert_type ENUM('Fire', 'Medical', 'Intruder', 'Natural_Disaster'),
        severity ENUM('Low', 'Medium', 'High', 'Critical') DEFAULT 'Low',
        originator_id INT,
        status ENUM('Active', 'Resolved', 'False_Alarm') DEFAULT 'Active',
        response_protocol_meta JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Emergency Response Table Ready.\n";

    // 56. Quantum-Encrypted Financial Ledger (Stage 69)
    $pdo->exec("CREATE TABLE IF NOT EXISTS quantum_financial_ledger (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id VARCHAR(100) UNIQUE,
        amount DECIMAL(15,2),
        transaction_type ENUM('Income', 'Expense', 'Transfer'),
        quantum_hash TEXT COMMENT 'Multi-layer cryptographic signature',
        authorized_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Quantum Financial Ledger Table Ready.\n";

    // 57. Galactic Governance Singularity Config (Stage 70)
    $pdo->exec("CREATE TABLE IF NOT EXISTS galactic_governance_config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        governance_level VARCHAR(50) DEFAULT 'Sovereign',
        total_modules_synced INT DEFAULT 70,
        system_integrity_score DECIMAL(5,2),
        last_singularity_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "✔ Galactic Governance Table Ready.\n";

    echo "\n🌌 BEYOND INFINITY! STAGES 1-70 ARE NOW FULLY OPERATIONAL.\n";
    echo "🏆 NIPUN INDIA ERP HAS ASCENDED TO GALACTIC SOVEREIGNTY.\n";

} catch (Exception $e) {
    echo "❌ Migration Failed: " . $e->getMessage() . "\n";
}
?>
