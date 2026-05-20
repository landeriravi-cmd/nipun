<?php
declare(strict_types=1);

/**
 * Deterministic deployment seeding configuration.
 * This file is intentionally separate from legacy seed config/scripts.
 */
final class DeploySeedConfig
{
    public const SCENARIO_CODE = 'PLOT-2602';
    public const TARGET_FRANCHISES = 4;
    public const TARGET_STUDENTS = 8;
    public const TARGET_COURSES = 6;

    public static function anchorDate(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-02-20 10:30:00');
    }

    /**
     * Mixed plot-style identities: human-friendly names with numeric patterning.
     */
    public static function franchiseBlueprints(): array
    {
        return [
            [
                'plot_code' => 'F101',
                'state' => 'Telangana',
                'district' => 'Hyderabad',
                'mandal' => 'Shaikpet',
                'locality' => 'Tolichowki Axis 11',
                'institute_name' => 'Plotline Skills Hub 101',
                'address' => '11-2-101, Plot Corridor, Tolichowki, Hyderabad',
                'post_office' => 'Golconda PO',
                'police_station' => 'Golconda PS',
                'pin' => '500008',
                'director' => 'Ayaan Plotkar 101',
            ],
            [
                'plot_code' => 'F102',
                'state' => 'Andhra Pradesh',
                'district' => 'Vijayawada',
                'mandal' => 'Vijayawada Urban',
                'locality' => 'Benz Grid 22',
                'institute_name' => 'River Plot Career Center 102',
                'address' => '22-4-102, Benz Grid, Vijayawada',
                'post_office' => 'Vijayawada Head PO',
                'police_station' => 'Patamata PS',
                'pin' => '520010',
                'director' => 'Ira Numera 102',
            ],
            [
                'plot_code' => 'F103',
                'state' => 'Karnataka',
                'district' => 'Mysuru',
                'mandal' => 'Mysuru South',
                'locality' => 'Kuvempu Sector 33',
                'institute_name' => 'Skill Narrative Campus 103',
                'address' => '33-7-103, Kuvempu Sector, Mysuru',
                'post_office' => 'Saraswathipuram PO',
                'police_station' => 'Saraswathipuram PS',
                'pin' => '570009',
                'director' => 'Rudra Sequence 103',
            ],
            [
                'plot_code' => 'F104',
                'state' => 'Maharashtra',
                'district' => 'Pune',
                'mandal' => 'Haveli',
                'locality' => 'Kothrud Loop 44',
                'institute_name' => 'Prime Story Skills 104',
                'address' => '44-9-104, Kothrud Loop, Pune',
                'post_office' => 'Kothrud PO',
                'police_station' => 'Kothrud PS',
                'pin' => '411038',
                'director' => 'Neel Arcadia 104',
            ],
        ];
    }

    public static function courseBlueprints(): array
    {
        return [
            ['title' => 'Advanced Web Development', 'category' => 'Technology', 'duration' => '9 Months', 'level' => 'Advanced', 'certificate_fee' => 799, 'subjects' => ['HTML5 & Semantics', 'CSS3 & Responsive UI', 'JavaScript ES6+', 'PHP & MySQL', 'Laravel Fundamentals', 'API Integration', 'Deployment & Security']],
            ['title' => 'Digital Marketing Professional', 'category' => 'Marketing', 'duration' => '6 Months', 'level' => 'Intermediate', 'certificate_fee' => 699, 'subjects' => ['Marketing Fundamentals', 'SEO Strategy', 'Search Ads', 'Social Media Campaigns', 'Content Marketing', 'Email Automation']],
            ['title' => 'Office Productivity & MIS', 'category' => 'Business', 'duration' => '4 Months', 'level' => 'Beginner', 'certificate_fee' => 499, 'subjects' => ['Computer Fundamentals', 'MS Word', 'MS Excel', 'MS PowerPoint', 'Data MIS & Reporting', 'Business Communication']],
            ['title' => 'Graphic Design & Branding', 'category' => 'Creative', 'duration' => '5 Months', 'level' => 'Intermediate', 'certificate_fee' => 649, 'subjects' => ['Design Principles', 'Typography', 'Color Theory', 'Photoshop Basics', 'Illustrator Tools', 'Brand Identity Systems']],
            ['title' => 'Financial Accounting Assistant', 'category' => 'Finance', 'duration' => '6 Months', 'level' => 'Intermediate', 'certificate_fee' => 699, 'subjects' => ['Accounting Basics', 'Journal & Ledger', 'GST Compliance', 'Tally Prime', 'Payroll Processing', 'Financial Statements', 'Audit Readiness']],
            ['title' => 'Healthcare Front Office', 'category' => 'Healthcare', 'duration' => '5 Months', 'level' => 'Beginner', 'certificate_fee' => 599, 'subjects' => ['Healthcare Ecosystem', 'Patient Registration', 'Medical Terminology', 'Hospital Billing', 'Insurance Claims', 'Soft Skills']],
        ];
    }

    public static function studentBlueprints(): array
    {
        return [
            ['name' => 'Aarav Plot 201', 'gender' => 'Male'],
            ['name' => 'Diya Plot 202', 'gender' => 'Female'],
            ['name' => 'Vivaan Plot 203', 'gender' => 'Male'],
            ['name' => 'Ishita Plot 204', 'gender' => 'Female'],
            ['name' => 'Krishna Plot 205', 'gender' => 'Male'],
            ['name' => 'Meera Plot 206', 'gender' => 'Female'],
            ['name' => 'Rudra Plot 207', 'gender' => 'Male'],
            ['name' => 'Tanvi Plot 208', 'gender' => 'Female'],
        ];
    }

    public static function rechargeMatrix(): array
    {
        return [
            ['status' => 'PAID', 'amount' => 24000, 'method' => 'UPI'],
            ['status' => 'FAILED', 'amount' => 12000, 'method' => 'CARD'],
            ['status' => 'PENDING', 'amount' => 15000, 'method' => 'NETBANKING'],
            ['status' => 'PAID', 'amount' => 18000, 'method' => 'UPI'],
        ];
    }

    public static function contactStatusCycle(): array
    {
        return ['new', 'read', 'responded', 'closed'];
    }

    public static function notificationStatusCycle(): array
    {
        return ['queued', 'sent', 'failed', 'sent'];
    }
}

