<?php
session_start();

// ── Simple admin auth guard ──────────────────────────
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ── DB Config ────────────────────────────────────────
$host   = 'localhost';
$dbname = 'login_system';
$dbuser = 'root';
$dbpass = '';

// ── Sample data (replace with real DB queries) ───────
$pending_apps = [
    ['id'=>1,'vendor'=>'Maria Santos',    'stall'=>"Maria's Kitchen",      'type'=>'Food',     'size'=>'Medium','event'=>'Summer Pop-Up Market', 'submitted'=>'Feb 14','docs'=>true ],
    ['id'=>2,'vendor'=>'Juan Dela Cruz',  'stall'=>'JDC Crafts',           'type'=>'Crafts',   'size'=>'Small', 'event'=>'Night Market Festival','submitted'=>'Feb 15','docs'=>false],
    ['id'=>3,'vendor'=>'Ana Reyes',       'stall'=>'Ana\'s Fresh Produce',  'type'=>'Produce',  'size'=>'Large', 'event'=>'Spring Bazaar',        'submitted'=>'Feb 15','docs'=>true ],
    ['id'=>4,'vendor'=>'Carlos Mendoza',  'stall'=>'CMendoza Clothing',     'type'=>'Clothing', 'size'=>'Medium','event'=>'Summer Pop-Up Market', 'submitted'=>'Feb 16','docs'=>true ],
    ['id'=>5,'vendor'=>'Liza Gonzales',   'stall'=>'Liza Art Studio',       'type'=>'Arts',     'size'=>'Small', 'event'=>'Night Market Festival','submitted'=>'Feb 16','docs'=>false],
    ['id'=>6,'vendor'=>'Ramon Bautista',  'stall'=>'Ramon\'s Repair Shop',  'type'=>'Services', 'size'=>'Small', 'event'=>'Spring Bazaar',        'submitted'=>'Feb 17','docs'=>true ],
];

$analytics = [
    'events' => [
        ['name'=>'Summer Pop-Up Market', 'applications'=>24,'capacity'=>30,'types'=>['Food'=>40,'Crafts'=>25,'Clothing'=>20,'Arts'=>15]],
        ['name'=>'Night Market Festival','applications'=>18,'capacity'=>25,'types'=>['Food'=>35,'Arts'=>30,'Services'=>20,'Produce'=>15]],
        ['name'=>'Spring Bazaar',        'applications'=>12,'capacity'=>20,'types'=>['Produce'=>45,'Food'=>30,'Crafts'=>25,'Others'=>0]],
    ],
    'product_mix' => ['Food'=>38,'Arts'=>22,'Crafts'=>18,'Clothing'=>12,'Produce'=>7,'Services'=>3],
];

$fee_ledger = [
    ['id'=>1,'vendor'=>'Maria Santos',   'stall'=>"Maria's Kitchen",    'event'=>'Summer Pop-Up Market','amount'=>1500,'paid'=>1500,'status'=>'paid',    'due'=>'Feb 20'],
    ['id'=>2,'vendor'=>'Juan Dela Cruz', 'stall'=>'JDC Crafts',         'event'=>'Night Market Festival','amount'=>1000,'paid'=>0,   'status'=>'unpaid',  'due'=>'Feb 18'],
    ['id'=>3,'vendor'=>'Ana Reyes',      'stall'=>'Ana Fresh Produce',  'event'=>'Spring Bazaar',        'amount'=>1200,'paid'=>600, 'status'=>'partial', 'due'=>'Feb 19'],
    ['id'=>4,'vendor'=>'Carlos Mendoza', 'stall'=>'CMendoza Clothing',  'event'=>'Summer Pop-Up Market','amount'=>1300,'paid'=>1300,'status'=>'paid',    'due'=>'Feb 20'],
    ['id'=>5,'vendor'=>'Liza Gonzales',  'stall'=>'Liza Art Studio',    'event'=>'Night Market Festival','amount'=>1000,'paid'=>0,   'status'=>'overdue', 'due'=>'Feb 15'],
    ['id'=>6,'vendor'=>'Ramon Bautista', 'stall'=>'Ramon Repair Shop',  'event'=>'Spring Bazaar',        'amount'=>1000,'paid'=>1000,'status'=>'paid',    'due'=>'Feb 21'],
];

$total_fees     = array_sum(array_column($fee_ledger,'amount'));
$total_paid     = array_sum(array_column($fee_ledger,'paid'));
$total_unpaid   = $total_fees - $total_paid;
$paid_count     = count(array_filter($fee_ledger, fn($r)=>$r['status']==='paid'));
$overdue_count  = count(array_filter($fee_ledger, fn($r)=>$r['status']==='overdue'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SmartPOP — Admin Command Center</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=JetBrains+Mono:wght@300;400;500;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="scan-line"></div>

<!-- ════════ SIDEBAR ════════ -->
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <div class="brand-mark">
            <span class="brand-icon">⬡</span>
        </div>
        <div class="brand-text">
            <span class="brand-name">SmartPOP</span>
            <span class="brand-role">Admin Panel</span>
        </div>
    </div>

    <nav class="admin-nav">
        <div class="nav-section-label">MODULES</div>
        <a href="#" class="anav-item active" onclick="switchSection('vetting',this);return false;">
            <span class="anav-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <span>Vetting Queue</span>
            <span class="anav-count" id="pendingCount"><?= count($pending_apps) ?></span>
        </a>
        <a href="#" class="anav-item" onclick="switchSection('analytics',this);return false;">
            <span class="anav-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            </span>
            <span>Event Analytics</span>
        </a>
        <a href="#" class="anav-item" onclick="switchSection('comms',this);return false;">
            <span class="anav-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            </span>
            <span>Comm Hub</span>
        </a>
        <a href="#" class="anav-item" onclick="switchSection('revenue',this);return false;">
            <span class="anav-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
            </span>
            <span>Revenue & Fees</span>
            <?php if($overdue_count): ?>
            <span class="anav-alert"><?= $overdue_count ?></span>
            <?php endif; ?>
        </a>
        <a href="#" class="anav-item" onclick="switchSection('formbuilder',this);return false;">
            <span class="anav-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
            </span>
            <span>Form Builder</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-user">
            <div class="admin-avatar">A</div>
            <div class="admin-info">
                <span class="admin-name">Administrator</span>
                <span class="admin-badge">⬡ ROOT ACCESS</span>
            </div>
        </div>
        <a href="?logout=1" class="sidebar-logout" title="Logout">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </a>
    </div>
</aside>

<!-- ════════ MAIN AREA ════════ -->
<div class="admin-main" id="adminMain">

    <!-- Top Bar -->
    <header class="admin-topbar">
        <button class="topbar-toggle" onclick="toggleSidebar()" id="sidebarToggle">
            <span></span><span></span><span></span>
        </button>
        <div class="topbar-title" id="topbarTitle">Vetting Queue</div>
        <div class="topbar-right">
            <div class="topbar-clock" id="adminClock"></div>
            <div class="topbar-status">
                <span class="status-led"></span>
                <span>SYSTEM ONLINE</span>
            </div>
        </div>
    </header>

    <!-- ══ SECTION: VETTING QUEUE ══ -->
    <section class="admin-section active" id="sec-vetting">
        <div class="section-header">
            <div>
                <h1 class="section-title">Applicant Vetting Queue</h1>
                <p class="section-sub"><?= count($pending_apps) ?> applications awaiting review</p>
            </div>
            <div class="section-controls">
                <input type="text" class="search-box" id="vettingSearch" placeholder="Search vendor, stall, event…" oninput="filterVetting(this.value)">
                <select class="filter-select" id="typeFilter" onchange="filterVetting()">
                    <option value="">All Types</option>
                    <option>Food</option><option>Crafts</option><option>Produce</option>
                    <option>Clothing</option><option>Arts</option><option>Services</option>
                </select>
            </div>
        </div>

        <div class="vetting-grid" id="vettingGrid">
            <?php foreach($pending_apps as $i => $app): ?>
            <div class="app-card" data-id="<?= $app['id'] ?>"
                 data-type="<?= $app['type'] ?>"
                 data-vendor="<?= strtolower($app['vendor']) ?>"
                 data-stall="<?= strtolower($app['stall']) ?>"
                 data-event="<?= strtolower($app['event']) ?>"
                 style="animation-delay:<?= $i*0.07 ?>s">
                <div class="app-card-top">
                    <div class="app-type-badge badge-<?= strtolower($app['type']) ?>"><?= $app['type'] ?></div>
                    <div class="app-id">#<?= str_pad($app['id'],4,'0',STR_PAD_LEFT) ?></div>
                </div>
                <h3 class="app-vendor"><?= htmlspecialchars($app['vendor']) ?></h3>
                <p class="app-stall">🏪 <?= htmlspecialchars($app['stall']) ?></p>
                <div class="app-meta">
                    <span>📅 <?= $app['submitted'] ?></span>
                    <span>📐 <?= $app['size'] ?></span>
                    <span>🎪 <?= $app['event'] ?></span>
                </div>
                <div class="app-docs <?= $app['docs'] ? 'docs-ok' : 'docs-missing' ?>">
                    <?php if($app['docs']): ?>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg> Docs complete
                    <?php else: ?>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Docs missing
                    <?php endif; ?>
                </div>
                <div class="app-actions">
                    <button class="act-btn act-approve" onclick="vetAction(<?= $app['id'] ?>,'approve',this)">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Approve
                    </button>
                    <button class="act-btn act-info" onclick="vetAction(<?= $app['id'] ?>,'info',this)">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        More Info
                    </button>
                    <button class="act-btn act-reject" onclick="vetAction(<?= $app['id'] ?>,'reject',this)">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        Reject
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ══ SECTION: ANALYTICS ══ -->
    <section class="admin-section" id="sec-analytics">
        <div class="section-header">
            <div>
                <h1 class="section-title">Event Analytics</h1>
                <p class="section-sub">Stall interest and product diversity across all events</p>
            </div>
        </div>

        <div class="analytics-grid">
            <!-- Product Mix Donut -->
            <div class="analytics-card span-1">
                <div class="ac-header">
                    <h3 class="ac-title">Product Mix</h3>
                    <span class="ac-sub">Overall diversity</span>
                </div>
                <div class="donut-wrap">
                    <canvas id="donutChart" width="200" height="200"></canvas>
                    <div class="donut-center">
                        <div class="donut-total" id="donutTotal">0</div>
                        <div class="donut-label">Total Apps</div>
                    </div>
                </div>
                <div class="donut-legend" id="donutLegend"></div>
            </div>

            <!-- Event Bar Chart -->
            <div class="analytics-card span-2">
                <div class="ac-header">
                    <h3 class="ac-title">Event Capacity vs Applications</h3>
                    <span class="ac-sub">Fill rate per event</span>
                </div>
                <div class="bar-chart-wrap" id="barChartWrap"></div>
            </div>

            <!-- Stats Row -->
            <?php foreach($analytics['events'] as $ev): ?>
            <div class="analytics-card event-breakdown">
                <div class="ac-header">
                    <h3 class="ac-title"><?= htmlspecialchars($ev['name']) ?></h3>
                    <span class="fill-rate"><?= round($ev['applications']/$ev['capacity']*100) ?>% Full</span>
                </div>
                <div class="mini-bars">
                    <?php foreach($ev['types'] as $type => $pct): if($pct===0) continue; ?>
                    <div class="mbar-row">
                        <span class="mbar-label"><?= $type ?></span>
                        <div class="mbar-track">
                            <div class="mbar-fill badge-bg-<?= strtolower($type) ?>" data-val="<?= $pct ?>" style="width:0"></div>
                        </div>
                        <span class="mbar-val"><?= $pct ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ══ SECTION: COMM HUB ══ -->
    <section class="admin-section" id="sec-comms">
        <div class="section-header">
            <div>
                <h1 class="section-title">Communication Hub</h1>
                <p class="section-sub">Broadcast alerts to vendors via SMS or Email</p>
            </div>
        </div>

        <div class="comms-layout">
            <!-- Compose Panel -->
            <div class="comms-compose">
                <div class="compose-card">
                    <h3 class="compose-title">New Broadcast</h3>
                    <div class="compose-form" id="composeForm">

                        <div class="cf-group">
                            <label class="cf-label">Channel</label>
                            <div class="channel-toggle">
                                <button class="ch-btn active" onclick="setChannel('email',this)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                    Email
                                </button>
                                <button class="ch-btn" onclick="setChannel('sms',this)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                                    SMS
                                </button>
                                <button class="ch-btn" onclick="setChannel('both',this)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                    Both
                                </button>
                            </div>
                        </div>

                        <div class="cf-group">
                            <label class="cf-label">Recipients</label>
                            <div class="recipient-chips" id="recipientChips">
                                <div class="chip chip-active" data-group="all" onclick="toggleChip(this)">All Vendors</div>
                                <div class="chip" data-group="approved" onclick="toggleChip(this)">Approved Only</div>
                                <div class="chip" data-group="pending" onclick="toggleChip(this)">Pending Only</div>
                                <div class="chip" data-group="summer" onclick="toggleChip(this)">Summer Pop-Up</div>
                                <div class="chip" data-group="night" onclick="toggleChip(this)">Night Market</div>
                                <div class="chip" data-group="spring" onclick="toggleChip(this)">Spring Bazaar</div>
                            </div>
                        </div>

                        <div class="cf-group" id="subjectGroup">
                            <label class="cf-label">Subject <span class="cf-required">*</span></label>
                            <input type="text" class="cf-input" id="msgSubject" placeholder="e.g. Event starts in 1 hour">
                        </div>

                        <div class="cf-group">
                            <label class="cf-label">
                                Message <span class="cf-required">*</span>
                                <span class="char-counter" id="charCounter">0 / 160</span>
                            </label>
                            <textarea class="cf-textarea" id="msgBody" rows="5"
                                      placeholder="Type your broadcast message…"
                                      oninput="updateCharCount(this)"></textarea>
                        </div>

                        <div class="cf-group">
                            <label class="cf-label">Quick Templates</label>
                            <div class="templates-grid">
                                <button class="tpl-btn" onclick="loadTemplate('event_start')">🚀 Event Start</button>
                                <button class="tpl-btn" onclick="loadTemplate('weather')">⛈ Weather Alert</button>
                                <button class="tpl-btn" onclick="loadTemplate('payment')">💸 Payment Due</button>
                                <button class="tpl-btn" onclick="loadTemplate('reminder')">⏰ Reminder</button>
                            </div>
                        </div>

                        <button class="broadcast-btn" onclick="sendBroadcast()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Send Broadcast
                        </button>
                    </div>
                </div>
            </div>

            <!-- Log Panel -->
            <div class="comms-log">
                <div class="log-card">
                    <h3 class="compose-title">Broadcast Log</h3>
                    <div class="log-list" id="broadcastLog">
                        <div class="log-entry">
                            <div class="log-meta">
                                <span class="log-channel email-tag">EMAIL</span>
                                <span class="log-time">Feb 17 · 09:14</span>
                                <span class="log-recipients">→ All Vendors (6)</span>
                            </div>
                            <div class="log-subject">February market guidelines reminder</div>
                            <div class="log-preview">Please review the updated vendor conduct policy before your next event…</div>
                        </div>
                        <div class="log-entry">
                            <div class="log-meta">
                                <span class="log-channel sms-tag">SMS</span>
                                <span class="log-time">Feb 16 · 14:30</span>
                                <span class="log-recipients">→ Summer Pop-Up (4)</span>
                            </div>
                            <div class="log-subject">Weather Alert</div>
                            <div class="log-preview">⛈ Weather alert: High winds expected. Please secure all tent structures and signage…</div>
                        </div>
                        <div class="log-empty" id="logEmpty" style="display:none">No broadcasts sent yet.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECTION: REVENUE ══ -->
    <section class="admin-section" id="sec-revenue">
        <div class="section-header">
            <div>
                <h1 class="section-title">Revenue & Fee Management</h1>
                <p class="section-sub">Stall rental fee ledger and payment tracking</p>
            </div>
            <button class="export-btn" onclick="exportCSV()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </button>
        </div>

        <!-- Summary Cards -->
        <div class="rev-summary">
            <div class="rev-card">
                <div class="rev-icon">₱</div>
                <div class="rev-data">
                    <div class="rev-val" data-target="<?= $total_fees ?>">₱0</div>
                    <div class="rev-lbl">Total Expected</div>
                </div>
            </div>
            <div class="rev-card success">
                <div class="rev-icon">✓</div>
                <div class="rev-data">
                    <div class="rev-val" data-target="<?= $total_paid ?>">₱0</div>
                    <div class="rev-lbl">Total Collected</div>
                </div>
            </div>
            <div class="rev-card danger">
                <div class="rev-icon">!</div>
                <div class="rev-data">
                    <div class="rev-val" data-target="<?= $total_unpaid ?>">₱0</div>
                    <div class="rev-lbl">Outstanding</div>
                </div>
            </div>
            <div class="rev-card neutral">
                <div class="rev-icon">⚑</div>
                <div class="rev-data">
                    <div class="rev-val"><?= $overdue_count ?></div>
                    <div class="rev-lbl">Overdue Accounts</div>
                </div>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="ledger-wrap">
            <table class="ledger-table" id="ledgerTable">
                <thead>
                    <tr>
                        <th onclick="sortLedger('vendor')">Vendor <span class="sort-icon">↕</span></th>
                        <th>Stall</th>
                        <th onclick="sortLedger('event')">Event <span class="sort-icon">↕</span></th>
                        <th onclick="sortLedger('amount')">Amount <span class="sort-icon">↕</span></th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Due Date</th>
                        <th onclick="sortLedger('status')">Status <span class="sort-icon">↕</span></th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="ledgerBody">
                    <?php foreach($fee_ledger as $row): ?>
                    <tr class="ledger-row" data-id="<?= $row['id'] ?>" data-status="<?= $row['status'] ?>">
                        <td class="td-vendor"><?= htmlspecialchars($row['vendor']) ?></td>
                        <td class="td-stall"><?= htmlspecialchars($row['stall']) ?></td>
                        <td class="td-event"><?= htmlspecialchars($row['event']) ?></td>
                        <td class="td-mono">₱<?= number_format($row['amount']) ?></td>
                        <td class="td-mono td-paid">₱<?= number_format($row['paid']) ?></td>
                        <td class="td-mono <?= $row['amount']-$row['paid']>0 ? 'td-owed' : 'td-zero' ?>">
                            ₱<?= number_format($row['amount']-$row['paid']) ?>
                        </td>
                        <td><?= $row['due'] ?></td>
                        <td><span class="status-pill pill-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
                        <td>
                            <?php if($row['status'] !== 'paid'): ?>
                            <button class="ledger-btn" onclick="markPaid(<?= $row['id'] ?>,this)">Mark Paid</button>
                            <?php else: ?>
                            <span class="paid-check">✓ Cleared</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ══ SECTION: FORM BUILDER ══ -->
    <section class="admin-section" id="sec-formbuilder">
        <div class="section-header">
            <div>
                <h1 class="section-title">Application Form Builder</h1>
                <p class="section-sub">Drag fields to build custom application forms for events</p>
            </div>
            <div class="fb-header-actions">
                <button class="fb-btn-secondary" onclick="clearForm()">Clear All</button>
                <button class="fb-btn-primary" onclick="saveForm()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Save Form
                </button>
            </div>
        </div>

        <div class="fb-layout">
            <!-- Field Palette -->
            <div class="fb-palette">
                <h3 class="fb-palette-title">Field Types</h3>
                <div class="palette-fields">
                    <div class="palette-item" draggable="true" data-type="text" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                        Short Text
                    </div>
                    <div class="palette-item" draggable="true" data-type="textarea" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="7" y1="8" x2="17" y2="8"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="7" y1="16" x2="13" y2="16"/></svg>
                        Long Text
                    </div>
                    <div class="palette-item" draggable="true" data-type="email" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        Email
                    </div>
                    <div class="palette-item" draggable="true" data-type="phone" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18a2 2 0 012-.22h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 8.09a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                        Phone
                    </div>
                    <div class="palette-item" draggable="true" data-type="select" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        Dropdown
                    </div>
                    <div class="palette-item" draggable="true" data-type="radio" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg>
                        Radio Group
                    </div>
                    <div class="palette-item" draggable="true" data-type="checkbox" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                        Checkbox
                    </div>
                    <div class="palette-item" draggable="true" data-type="date" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Date
                    </div>
                    <div class="palette-item" draggable="true" data-type="file" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        File Upload
                    </div>
                    <div class="palette-item" draggable="true" data-type="heading" ondragstart="paletteDrag(event)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Section Heading
                    </div>
                </div>

                <div class="fb-form-meta">
                    <h3 class="fb-palette-title" style="margin-top:20px">Form Settings</h3>
                    <div class="meta-field">
                        <label>Form Title</label>
                        <input type="text" id="fbFormTitle" value="Stall Application Form" class="cf-input">
                    </div>
                    <div class="meta-field">
                        <label>Target Event</label>
                        <select id="fbEventTarget" class="cf-input">
                            <option>Summer Pop-Up Market</option>
                            <option>Night Market Festival</option>
                            <option>Spring Bazaar</option>
                            <option>— New Event —</option>
                        </select>
                    </div>
                    <div class="meta-field">
                        <label>Deadline</label>
                        <input type="date" id="fbDeadline" class="cf-input">
                    </div>
                </div>
            </div>

            <!-- Form Canvas -->
            <div class="fb-canvas-wrap">
                <div class="fb-canvas-title">
                    <span id="fbCanvasTitle">Stall Application Form</span>
                    <span class="fb-field-count" id="fbFieldCount">0 fields</span>
                </div>
                <div class="fb-canvas" id="fbCanvas"
                     ondragover="canvasDragOver(event)"
                     ondrop="canvasDrop(event)"
                     ondragleave="canvasDragLeave(event)">
                    <div class="fb-empty" id="fbEmpty">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M5 12h14"/></svg>
                        <p>Drag fields here to build your form</p>
                    </div>
                </div>
                <div class="fb-canvas-footer">
                    <button class="fb-btn-secondary" onclick="previewForm()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Preview
                    </button>
                    <button class="fb-btn-secondary" onclick="exportFormJSON()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Export JSON
                    </button>
                </div>
            </div>

            <!-- Field Editor -->
            <div class="fb-editor" id="fbEditor">
                <h3 class="fb-palette-title">Field Properties</h3>
                <div class="editor-empty" id="editorEmpty">
                    <p>Select a field to edit its properties</p>
                </div>
                <div class="editor-form" id="editorForm" style="display:none">
                    <div class="meta-field">
                        <label>Label</label>
                        <input type="text" id="ef_label" class="cf-input" oninput="updateSelectedField()">
                    </div>
                    <div class="meta-field">
                        <label>Placeholder</label>
                        <input type="text" id="ef_placeholder" class="cf-input" oninput="updateSelectedField()">
                    </div>
                    <div class="meta-field" id="ef_options_group" style="display:none">
                        <label>Options (one per line)</label>
                        <textarea class="cf-textarea" id="ef_options" rows="4" oninput="updateSelectedField()" placeholder="Option 1&#10;Option 2&#10;Option 3"></textarea>
                    </div>
                    <div class="meta-field">
                        <label class="cf-check-label">
                            <input type="checkbox" id="ef_required" onchange="updateSelectedField()"> Required field
                        </label>
                    </div>
                    <button class="delete-field-btn" onclick="deleteSelectedField()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
                        Remove Field
                    </button>
                </div>
            </div>
        </div>

        <!-- ── Published Forms List ── -->
        <div class="pf-section">
            <div class="pf-section-header">
                <h3>Published Forms</h3>
                <span class="pf-section-sub">Forms currently available for vendors to apply</span>
            </div>
            <div id="publishedFormsList" class="pf-list">
                <div class="pf-empty">Loading…</div>
            </div>
        </div>

        <!-- ── Submissions Panel ── -->
        <div id="submissionsPanel" class="sub-panel" style="display:none">
            <div class="pf-section-header">
                <h3>Submissions</h3>
                <button class="pf-close-btn" onclick="document.getElementById('submissionsPanel').style.display='none'">✕ Close</button>
            </div>
            <div id="submissionsList" class="sub-list"></div>
        </div>

    </section>

</div><!-- /admin-main -->

<!-- ════════ VET ACTION MODAL ════════ -->
<div class="modal-overlay" id="vetModal" onclick="closeVetModal(event)">
    <div class="vet-modal">
        <div class="vm-header">
            <h3 id="vmTitle">Action</h3>
            <button onclick="closeVetModal()" class="vm-close">✕</button>
        </div>
        <div class="vm-body">
            <p id="vmDesc"></p>
            <textarea class="cf-textarea" id="vmNote" rows="3" placeholder="Add a note (optional)…"></textarea>
            <div class="vm-actions">
                <button class="vm-cancel" onclick="closeVetModal()">Cancel</button>
                <button class="vm-confirm" id="vmConfirm">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- ════════ FORM PREVIEW MODAL ════════ -->
<div class="modal-overlay" id="previewModal" onclick="closePreview(event)">
    <div class="preview-modal">
        <div class="vm-header">
            <h3 id="previewTitle">Form Preview</h3>
            <button onclick="closePreview()" class="vm-close">✕</button>
        </div>
        <div class="preview-body" id="previewBody"></div>
    </div>
</div>

<!-- ════════ TOAST ════════ -->
<div class="admin-toast" id="adminToast"></div>

<script>
const ANALYTICS_DATA = <?= json_encode($analytics) ?>;
const LEDGER_DATA    = <?= json_encode($fee_ledger) ?>;
</script>
<script src="admin.js"></script>
</body>
</html>