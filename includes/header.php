<?php
/**
 * Shared Portal Header, Sidebar Navigation & Top Bar
 * Expected vars (optional): $pageTitle, $activeNav, $pdo, $activeStudent, $allStudents
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/helpers.php';
    $pdo = getDB();
}
if (!isset($allStudents)) {
    $allStudents = get_all_students($pdo);
}
if (!isset($activeStudentId)) {
    $activeStudentId = get_active_student_id($pdo);
}
if (!isset($activeStudent) && $activeStudentId) {
    $activeStudent = get_student_details($pdo, $activeStudentId);
}

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? 'home';
$csrf = csrf_token();
$loggedIn = is_logged_in();

$navItems = [
    [
        'key'   => 'home',
        'label' => 'Home / Dashboard',
        'href'  => 'index.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>',
    ],
    [
        'key'   => 'admission',
        'label' => 'Admission',
        'href'  => 'admission.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6"/><path d="M12 12v6"/></svg>',
    ],
    [
        'key'   => 'fees',
        'label' => 'Fee Payment',
        'href'  => 'fees.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>',
    ],
    [
        'key'   => 'leave',
        'label' => 'Leave Application',
        'href'  => 'leave.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>',
    ],
    [
        'key'   => 'profile',
        'label' => 'Student Profile',
        'href'  => 'profile.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>',
    ],
    [
        'key'   => 'status',
        'label' => 'Application Status',
        'href'  => 'status.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
    ],
];

$authNavItem = $loggedIn
    ? [
        'key'   => 'auth',
        'label' => 'Logout',
        'href'  => 'logout.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    ]
    : [
        'key'   => 'auth',
        'label' => 'Login',
        'href'  => 'login.php',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>',
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <title><?= e($pageTitle) ?> — <?= e(COLLEGE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        window.PORTAL_CONFIG = {
            csrfToken: <?= json_encode($csrf) ?>,
            activeStudentId: <?= json_encode($activeStudentId) ?>,
            collegeName: <?= json_encode(COLLEGE_NAME) ?>
        };
    </script>
</head>
<body>
<div class="app-shell">
    <!-- Sidebar Backdrop (Mobile) -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Left Navigation Sidebar -->
    <aside class="sidebar" id="portalSidebar" aria-label="Portal Navigation">
        <div class="brand-box">
            <div class="brand-logo" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none">
                    <rect width="40" height="40" rx="10" fill="url(#aitGrad)"/>
                    <path d="M20 9L7 15.5L20 22L33 15.5L20 9Z" fill="#fff"/>
                    <path d="M12 19.5V26.5C12 28.5 15.6 31 20 31C24.4 31 28 28.5 28 26.5V19.5L20 23.5L12 19.5Z" fill="#c7d2fe"/>
                    <path d="M31.5 16.5V25" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                    <defs>
                        <linearGradient id="aitGrad" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#4f46e5"/>
                            <stop offset="1" stop-color="#0ea5e9"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <div class="brand-text">
                <strong><?= e(COLLEGE_SHORT) ?> Portal</strong>
                <span>Student Services</span>
            </div>
            <button type="button" class="sidebar-close" id="sidebarCloseBtn" aria-label="Close Menu">&times;</button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">MAIN MENU</div>
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['href']) ?>"
                   class="nav-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
                    <span class="nav-icon"><?= $item['icon'] ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="nav-label" style="margin-top:18px;">ACCOUNT</div>
            <a href="<?= e($authNavItem['href']) ?>"
               class="nav-link <?= $activeNav === $authNavItem['key'] ? 'active' : '' ?> <?= $loggedIn ? 'logout-link' : '' ?>">
                <span class="nav-icon"><?= $authNavItem['icon'] ?></span>
                <span><?= e($authNavItem['label']) ?></span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="college-meta">
                <strong><?= e(COLLEGE_NAME) ?></strong>
                <span>Academic Year <?= e(CURRENT_ACADEMIC_YEAR) ?></span>
            </div>
        </div>
    </aside>

    <!-- Main Workspace Area -->
    <div class="main-area">
        <!-- Top Header Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggleBtn" aria-label="Open Navigation Menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M3 6h18M3 12h18M3 18h18"/>
                    </svg>
                </button>
                <div class="topbar-title-block">
                    <h1><?= e($pageTitle) ?></h1>
                    <p class="topbar-subtitle">Welcome to <?= e(COLLEGE_NAME) ?> &middot; <?= e(COLLEGE_TAGLINE) ?></p>
                </div>
            </div>

            <div class="topbar-right">
                <?php if ($loggedIn && !empty($activeStudent)): ?>
                    <a href="profile.php" class="avatar-chip" title="<?= e($activeStudent['full_name']) ?>">
                        <span class="avatar-circle">
                            <?= e(strtoupper(substr($activeStudent['full_name'], 0, 1))) ?>
                        </span>
                        <span class="avatar-meta">
                            <strong><?= e($activeStudent['full_name']) ?></strong>
                            <small><?= e($activeStudent['register_no']) ?></small>
                        </span>
                    </a>
                    <a href="logout.php" class="btn btn-sm btn-secondary logout-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-primary">Student Login</a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Page Content -->
        <main class="page-content">
