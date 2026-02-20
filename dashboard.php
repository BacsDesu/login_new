<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$user_name  = $_SESSION['user_name']  ?? 'Vendor';
$user_email = $_SESSION['user_email'] ?? '';
$user_id    = (int)($_SESSION['user_id'] ?? 0);

// ── Load full profile from DB ──────────────────────────
$stall_name  = '';
$avatar_path = '';
$bio         = '';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=login_system;charset=utf8mb4", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->prepare("SELECT full_name, stall_name, avatar_path, bio FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($profile) {
        $user_name   = $profile['full_name']   ?: $user_name;
        $stall_name  = $profile['stall_name']  ?? '';
        $avatar_path = $profile['avatar_path'] ?? '';
        $bio         = $profile['bio']         ?? '';
        $_SESSION['user_name'] = $user_name;
    }
} catch (Exception $e) {
    // DB unavailable — use session values
}

$upcoming_events = [
    ['title' => 'Summer Pop-Up Market',  'date' => 'Feb 22, 2026', 'location' => 'Main Plaza',  'color' => 'rose'],
    ['title' => 'Night Market Festival', 'date' => 'Mar 1, 2026',  'location' => 'South Wing',  'color' => 'gold'],
    ['title' => 'Spring Bazaar Opening', 'date' => 'Mar 15, 2026', 'location' => 'East Court',  'color' => 'teal'],
];

$announcements = [
    ['icon' => '📢', 'title' => 'New Stall Slots Available',      'body' => 'Additional slots for the March market have been opened. Apply before they fill up!', 'time' => '2h ago'],
    ['icon' => '✅', 'title' => 'Application Guidelines Updated',  'body' => 'Please review the updated vendor conduct policy before your next event.',           'time' => '1d ago'],
    ['icon' => '🎉', 'title' => 'Congratulations to Top Vendors!', 'body' => "February's highest-rated vendors announced. Check the leaderboard.",               'time' => '2d ago'],
];

$schedule = [
    ['event' => 'Summer Pop-Up Market',  'start' => 'Feb 22', 'end' => 'Feb 23', 'status' => 'Upcoming', 'stall' => 'A-12'],
    ['event' => 'Night Market Festival', 'start' => 'Mar 1',  'end' => 'Mar 3',  'status' => 'Pending',  'stall' => 'B-05'],
];

$revenue_data = [1200, 1850, 1400, 2200, 1900, 2800, 3100, 2700, 3400, 2950, 3800, 4200];
$months       = ['Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb'];

$peer_ratings = [
    ['label' => 'Product Quality',    'value' => 92],
    ['label' => 'Customer Service',   'value' => 87],
    ['label' => 'Stall Presentation', 'value' => 78],
    ['label' => 'Punctuality',        'value' => 95],
];

$first_name  = explode(' ', $user_name)[0];
$hour        = (int)date('H');
$greeting    = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
$raw         = explode(' ', $user_name);
$initials    = strtoupper(substr($raw[0], 0, 1) . (isset($raw[1]) ? substr($raw[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartPOP — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="profile_edit.css">
</head>
<body>

<div class="ambient-bg">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grain"></div>
</div>

<div class="shell" id="shell">

    <!-- ════════ LEFT SIDEBAR ════════ -->
    <aside class="sidebar" id="sidebar">

        <div class="profile-card" id="profileCard">
            <div class="avatar-ring">
                <div class="avatar" id="sidebarAvatar">
                    <?php if ($avatar_path && file_exists(__DIR__ . '/' . $avatar_path)): ?>
                        <img src="<?php echo htmlspecialchars($avatar_path); ?>?v=<?php echo time(); ?>" alt="Avatar" class="avatar-img">
                    <?php else: ?>
                        <?php echo htmlspecialchars($initials); ?>
                    <?php endif; ?>
                </div>
                <div class="status-dot"></div>
            </div>
            <div class="profile-info">
                <span class="profile-name" id="sidebarName"><?php echo htmlspecialchars($user_name); ?></span>
                <?php if ($stall_name): ?>
                    <span class="profile-stall" id="sidebarStall">🏪 <?php echo htmlspecialchars($stall_name); ?></span>
                <?php else: ?>
                    <span class="profile-email" id="sidebarStall"><?php echo htmlspecialchars($user_email); ?></span>
                <?php endif; ?>
            </div>
            <button class="profile-chevron" id="profileToggle">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="profile-dropdown" id="profileDropdown">
                <a href="#" class="dd-item" id="openProfileModal" onclick="openProfileEdit(); return false;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Edit Profile
                </a>
                <a href="#" class="dd-item">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93A10 10 0 1 0 21 12"/></svg>
                    Settings
                </a>
                <a href="#" class="dd-item">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    Notifications
                </a>
                <div class="dd-sep"></div>
                <a href="?logout=1" class="dd-item dd-danger">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Log Out
                </a>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">MENU</div>
            <a href="#" class="nav-item active" onclick="setTab(this,'overview'); return false;">
                <span class="nav-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg></span>
                <span>Dashboard</span>
                <span class="nav-glow"></span>
            </a>
            <a href="#" class="nav-item" onclick="setTab(this,'application'); return false;">
                <span class="nav-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
                <span>My Application</span>
                <span class="nav-badge">2</span>
                <span class="nav-glow"></span>
            </a>
            <a href="#" class="nav-item" onclick="setTab(this,'schedule'); return false;">
                <span class="nav-icon"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
                <span>Schedule</span>
                <span class="nav-glow"></span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-rule"></div>
            <a href="?logout=1" class="logout-btn">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Log Out</span>
            </a>
        </div>
    </aside>

    <!-- ════════ CENTER CONTENT ════════ -->
    <main class="main-content" id="mainContent">

        <header class="topbar">
            <button class="hamburger" id="hamburger" onclick="toggleSidebar()">
                <span></span><span></span><span></span>
            </button>
            <div class="topbar-brand">NISU&nbsp;<strong>SmartPOP</strong></div>
            <div class="topbar-right">
                <button class="icon-btn" id="notifBtn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="notif-pip"></span>
                </button>
                <span class="topbar-date"><?php echo date('D, M j'); ?></span>
            </div>
        </header>

        <div class="greeting-row">
            <div>
                <p class="greeting-sub"><?php echo $greeting; ?>,</p>
                <h1 class="greeting-name"><?php echo htmlspecialchars($first_name); ?> <span class="wave">👋</span></h1>
            </div>
            <div class="greeting-chips">
                <div class="chip"><span class="chip-val">3</span><span class="chip-lbl">Events</span></div>
                <div class="chip-div"></div>
                <div class="chip"><span class="chip-val">₱4.2K</span><span class="chip-lbl">Revenue</span></div>
                <div class="chip-div"></div>
                <div class="chip"><span class="chip-val">4.8★</span><span class="chip-lbl">Rating</span></div>
            </div>
        </div>

        <!-- ─ OVERVIEW ─ -->
        <div class="tab-pane active" id="tab-overview">

            <section class="sec">
                <div class="sec-head">
                    <h2 class="sec-title">Upcoming Events</h2>
                    <a href="#" class="sec-more">View all →</a>
                </div>
                <div class="events-grid">
                    <?php foreach ($upcoming_events as $i => $ev): ?>
                    <div class="event-card ev-<?php echo $ev['color']; ?>" style="animation-delay:<?php echo $i*0.08; ?>s">
                        <div class="ev-dot"></div>
                        <div class="ev-meta">
                            <span class="ev-date"><?php echo htmlspecialchars($ev['date']); ?></span>
                            <span class="ev-loc">📍 <?php echo htmlspecialchars($ev['location']); ?></span>
                        </div>
                        <h3 class="ev-title"><?php echo htmlspecialchars($ev['title']); ?></h3>
                        <button class="ev-btn">Details</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="sec">
                <div class="sec-head">
                    <h2 class="sec-title">Announcements</h2>
                    <span class="badge-new">NEW</span>
                </div>
                <div class="announce-list">
                    <?php foreach ($announcements as $i => $a): ?>
                    <div class="ann-item" style="animation-delay:<?php echo 0.25+$i*0.08; ?>s">
                        <div class="ann-ico"><?php echo $a['icon']; ?></div>
                        <div class="ann-body">
                            <div class="ann-title"><?php echo htmlspecialchars($a['title']); ?></div>
                            <div class="ann-text"><?php echo htmlspecialchars($a['body']); ?></div>
                        </div>
                        <span class="ann-time"><?php echo $a['time']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="sec">
                <div class="sec-head">
                    <h2 class="sec-title">Schedule Reminder</h2>
                </div>
                <?php foreach ($schedule as $s): ?>
                <div class="sched-row">
                    <div class="sched-pip s-<?php echo strtolower($s['status']); ?>"></div>
                    <div class="sched-info">
                        <div class="sched-name"><?php echo htmlspecialchars($s['event']); ?></div>
                        <div class="sched-sub">📅 <?php echo $s['start']; ?> – <?php echo $s['end']; ?> &nbsp;·&nbsp; 🏪 Stall <?php echo $s['stall']; ?></div>
                    </div>
                    <span class="sched-tag s-tag-<?php echo strtolower($s['status']); ?>"><?php echo $s['status']; ?></span>
                </div>
                <?php endforeach; ?>
            </section>

        </div><!-- /tab-overview -->

        <!-- ─ APPLICATION ─ -->
        <div class="tab-pane" id="tab-application">
            <section class="sec">
                <div class="sec-head">
                    <h2 class="sec-title">My Applications</h2>
                    <button class="btn-sm-primary">+ New Application</button>
                </div>
                <div class="app-list">

                    <div class="app-card">
                        <div class="app-stripe stripe-submitted"></div>
                        <div class="app-body">
                            <div class="app-row">
                                <h3 class="app-name">Summer Pop-Up Market</h3>
                                <span class="app-tag tag-submitted">Submitted</span>
                            </div>
                            <p class="app-sub">Food Stall · Small (3m×3m) · Feb 22–23</p>
                            <div class="progress-steps">
                                <div class="step done"><div class="step-dot"></div><span>Applied</span></div>
                                <div class="step-line done"></div>
                                <div class="step done"><div class="step-dot"></div><span>Review</span></div>
                                <div class="step-line"></div>
                                <div class="step active"><div class="step-dot"></div><span>Approval</span></div>
                                <div class="step-line"></div>
                                <div class="step"><div class="step-dot"></div><span>Payment</span></div>
                                <div class="step-line"></div>
                                <div class="step"><div class="step-dot"></div><span>Confirmed</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="app-card">
                        <div class="app-stripe stripe-pending"></div>
                        <div class="app-body">
                            <div class="app-row">
                                <h3 class="app-name">Night Market Festival</h3>
                                <span class="app-tag tag-pending">Pending</span>
                            </div>
                            <p class="app-sub">Crafts Stall · Medium (4m×4m) · Mar 1–3</p>
                            <div class="progress-steps">
                                <div class="step done"><div class="step-dot"></div><span>Applied</span></div>
                                <div class="step-line"></div>
                                <div class="step active"><div class="step-dot"></div><span>Review</span></div>
                                <div class="step-line"></div>
                                <div class="step"><div class="step-dot"></div><span>Approval</span></div>
                                <div class="step-line"></div>
                                <div class="step"><div class="step-dot"></div><span>Payment</span></div>
                                <div class="step-line"></div>
                                <div class="step"><div class="step-dot"></div><span>Confirmed</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ─ APPLICATIONS ─ -->
        <div class="tab-pane" id="tab-applications">
            <section class="sec">
                <div class="sec-head">
                    <h2>Available Applications</h2>
                    <p>Apply for upcoming market events</p>
                </div>
                <div class="applications-grid" id="applicationsGrid">
                    <div class="loading-apps">Loading available forms...</div>
                </div>
            </section>
        </div>

        <!-- ─ SCHEDULE ─ -->
        <div class="tab-pane" id="tab-schedule">
            <section class="sec">
                <div class="sec-head">
                    <h2 class="sec-title">My Schedule</h2>
                </div>
                <div class="cal-week">
                    <?php
                    $dow = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
                    $today_num = (int)date('j');
                    for ($d = 17; $d <= 23; $d++):
                        $cls = '';
                        if ($d == $today_num) $cls .= ' cal-today';
                        if ($d == 22)         $cls .= ' cal-has-event';
                    ?>
                    <div class="cal-cell<?php echo $cls; ?>">
                        <span class="cal-wd"><?php echo $dow[($d+5)%7]; ?></span>
                        <span class="cal-dd"><?php echo $d; ?></span>
                        <?php if (strpos($cls,'cal-has-event') !== false): ?><div class="cal-pip"></div><?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
                <?php foreach ($schedule as $s): ?>
                <div class="sched-row large">
                    <div class="sched-pip s-<?php echo strtolower($s['status']); ?>"></div>
                    <div class="sched-info">
                        <div class="sched-name"><?php echo htmlspecialchars($s['event']); ?></div>
                        <div class="sched-sub">📅 <?php echo $s['start']; ?> – <?php echo $s['end']; ?> &nbsp;·&nbsp; 🏪 Stall <?php echo $s['stall']; ?></div>
                        <div class="sched-reminder">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
                            Reminder set · 1 day before
                        </div>
                    </div>
                    <span class="sched-tag s-tag-<?php echo strtolower($s['status']); ?>"><?php echo $s['status']; ?></span>
                </div>
                <?php endforeach; ?>
            </section>
        </div>

    </main>

    <!-- ════════ RIGHT PANEL ════════ -->
    <aside class="right-panel" id="rightPanel">

        <div class="widget rev-widget">
            <div class="w-head">
                <div>
                    <div class="w-label">Total Revenue</div>
                    <div class="w-val" id="totalRevenue">₱0</div>
                </div>
                <div class="trend-up">▲ 10.5%</div>
            </div>
            <canvas id="revenueChart" height="150"></canvas>
            <div class="chart-labels" id="chartLabels"></div>
        </div>

        <div class="widget rate-widget">
            <div class="w-head">
                <div>
                    <div class="w-label">Peer Rating</div>
                    <div class="w-val">4.8 <span class="stars">★★★★★</span></div>
                </div>
                <div class="donut-wrap">
                    <svg width="54" height="54" viewBox="0 0 54 54">
                        <circle cx="27" cy="27" r="23" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="5"/>
                        <circle cx="27" cy="27" r="23" fill="none" stroke="#d4a574" stroke-width="5"
                                stroke-dasharray="127 145" stroke-dashoffset="36"
                                stroke-linecap="round" transform="rotate(-90 27 27)" class="donut-arc"/>
                    </svg>
                    <span class="donut-pct">88%</span>
                </div>
            </div>
            <div class="rbars">
                <?php foreach ($peer_ratings as $r): ?>
                <div class="rbar">
                    <span class="rbar-lbl"><?php echo htmlspecialchars($r['label']); ?></span>
                    <div class="rbar-track"><div class="rbar-fill" data-val="<?php echo $r['value']; ?>"></div></div>
                    <span class="rbar-num"><?php echo $r['value']; ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="widget qs-widget">
            <div class="w-label">Quick Stats</div>
            <div class="qs-grid">
                <div class="qs-item"><div class="qs-ico">🏪</div><div class="qs-num">2</div><div class="qs-lbl">Applications</div></div>
                <div class="qs-item"><div class="qs-ico">📦</div><div class="qs-num">14</div><div class="qs-lbl">Items</div></div>
                <div class="qs-item"><div class="qs-ico">🧾</div><div class="qs-num">38</div><div class="qs-lbl">Sales</div></div>
                <div class="qs-item"><div class="qs-ico">🏆</div><div class="qs-num">#3</div><div class="qs-lbl">Rank</div></div>
            </div>
        </div>

    </aside>

</div>

<!-- ════════ PROFILE EDIT MODAL ════════ -->
<div class="modal-backdrop" id="profileModalBackdrop" onclick="closeProfileEdit()"></div>

<div class="profile-modal" id="profileModal" role="dialog" aria-modal="true" aria-label="Edit Profile">
    <div class="pm-header">
        <h2 class="pm-title">Edit Profile</h2>
        <button class="pm-close" onclick="closeProfileEdit()" aria-label="Close">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
    </div>

    <div class="pm-body">
        <!-- Avatar Section -->
        <div class="pm-avatar-section">
            <div class="pm-avatar-wrap" id="pmAvatarWrap">
                <div class="pm-avatar" id="pmAvatarDisplay">
                    <?php if ($avatar_path && file_exists(__DIR__ . '/' . $avatar_path)): ?>
                        <img src="<?php echo htmlspecialchars($avatar_path); ?>?v=<?php echo time(); ?>" alt="Avatar" id="pmAvatarImg" class="pm-avatar-img">
                    <?php else: ?>
                        <span id="pmAvatarInitials"><?php echo htmlspecialchars($initials); ?></span>
                        <img src="" alt="" id="pmAvatarImg" class="pm-avatar-img" style="display:none">
                    <?php endif; ?>
                </div>
                <label class="pm-avatar-overlay" for="avatarInput" title="Change photo">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span>Change</span>
                </label>
                <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none">
            </div>
            <div class="pm-avatar-hints">
                <p class="pm-hint-title">Profile Photo</p>
                <p class="pm-hint-sub">JPG, PNG or WebP · Max 3MB</p>
                <button type="button" class="pm-remove-avatar" id="pmRemoveAvatar" onclick="removeAvatarPreview()" <?php echo (!$avatar_path) ? 'style="display:none"' : ''; ?>>Remove photo</button>
            </div>
        </div>

        <!-- Form Fields -->
        <form id="profileForm" enctype="multipart/form-data">
            <div class="pm-fields">

                <div class="pm-field-group">
                    <label class="pm-label" for="pm_full_name">Full Name <span class="pm-required">*</span></label>
                    <div class="pm-input-wrap">
                        <svg class="pm-input-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="pm_full_name" name="full_name"
                               value="<?php echo htmlspecialchars($user_name); ?>"
                               placeholder="Your full name" maxlength="100" required>
                    </div>
                </div>

                <div class="pm-field-group">
                    <label class="pm-label" for="pm_stall_name">Stall Name</label>
                    <div class="pm-input-wrap">
                        <svg class="pm-input-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        <input type="text" id="pm_stall_name" name="stall_name"
                               value="<?php echo htmlspecialchars($stall_name); ?>"
                               placeholder="e.g. Maria's Kitchen" maxlength="100">
                    </div>
                </div>

                <div class="pm-field-group">
                    <label class="pm-label" for="pm_email">Email Address</label>
                    <div class="pm-input-wrap pm-input-readonly">
                        <svg class="pm-input-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <input type="email" id="pm_email" value="<?php echo htmlspecialchars($user_email); ?>" readonly tabindex="-1">
                    </div>
                    <span class="pm-field-note">Email cannot be changed here.</span>
                </div>

                <div class="pm-field-group">
                    <label class="pm-label" for="pm_bio">
                        Bio <span class="pm-char-count" id="bioCharCount"><?php echo strlen($bio); ?>/500</span>
                    </label>
                    <div class="pm-input-wrap pm-textarea-wrap">
                        <textarea id="pm_bio" name="bio" rows="3"
                                  placeholder="Tell customers about yourself or your stall…"
                                  maxlength="500"><?php echo htmlspecialchars($bio); ?></textarea>
                    </div>
                </div>

            </div>

            <div class="pm-footer">
                <div class="pm-feedback" id="pmFeedback"></div>
                <div class="pm-actions">
                    <button type="button" class="pm-btn-cancel" onclick="closeProfileEdit()">Cancel</button>
                    <button type="submit" class="pm-btn-save" id="pmSaveBtn">
                        <span class="pm-btn-text">Save Changes</span>
                        <span class="pm-btn-spinner" style="display:none">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                        </span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
const PROFILE_DATA = {
    full_name:   <?php echo json_encode($user_name); ?>,
    stall_name:  <?php echo json_encode($stall_name); ?>,
    bio:         <?php echo json_encode($bio); ?>,
    avatar_path: <?php echo json_encode($avatar_path ?: ''); ?>,
    initials:    <?php echo json_encode($initials); ?>,
    email:       <?php echo json_encode($user_email); ?>,
};
</script>
<script>
const REVENUE_DATA   = <?php echo json_encode($revenue_data); ?>;
const REVENUE_MONTHS = <?php echo json_encode($months); ?>;
</script>
<script src="dashboard.js"></script>
<script src="profile_edit.js"></script>
</body>
</html>