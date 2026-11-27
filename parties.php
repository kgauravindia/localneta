<?php
// parties.php - Political Parties Directory (Powered by `political_party` + `op_sdb`, English UI, Tiranga Palette)
define('APP_INIT', true);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db_connection();

function clean_party_text(?string $text): string {
    if ($text === null) {
        return '';
    }
    $text = str_replace("\xC2\xA0", ' ', $text);
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}

function clean_party_name(?string $name): string {
    $clean = clean_party_text($name);
    return trim(preg_replace('/^\d+\.\s*/u', '', $clean) ?? $clean);
}

$filterType = trim($_GET['type'] ?? '');
if (!in_array($filterType, ['', 'National', 'State', 'Registered'], true)) {
    $filterType = '';
}
$filterStatus = strtoupper(trim($_GET['status'] ?? ''));
if (!in_array($filterStatus, ['', 'ACTIVE', 'INACTIVE', 'DELISTED'], true)) {
    $filterStatus = '';
}
$filterState = trim($_GET['state_code'] ?? '');
$filterSymbol = trim($_GET['has_symbol'] ?? '') === '1' ? '1' : '';
$filterQuery = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$tableExists = (bool)$pdo->query("SHOW TABLES LIKE 'political_party'")->fetch();

$summary = [
    'total_rows' => 0,
    'national_count' => 0,
    'state_count' => 0,
    'registered_count' => 0,
    'registered_active_count' => 0,
    'symbol_count' => 0,
    'active_count' => 0,
    'delisted_count' => 0,
    'inactive_count' => 0,
];
$stateOptions = [];
$rows = [];
$filteredTotal = 0;
$totalPages = 1;
$offset = 0;

if ($tableExists) {
    $summary = $pdo->query("
        SELECT
            COUNT(*) AS total_rows,
            SUM(TRIM(type) = 'National') AS national_count,
            SUM(TRIM(type) = 'State') AS state_count,
            SUM(TRIM(type) = 'Registered') AS registered_count,
            SUM(TRIM(type) = 'Registered' AND UPPER(TRIM(status)) = 'ACTIVE') AS registered_active_count,
            SUM(symbol IS NOT NULL AND TRIM(symbol) <> '') AS symbol_count,
            SUM(UPPER(TRIM(status)) = 'ACTIVE') AS active_count,
            SUM(UPPER(TRIM(status)) = 'DELISTED') AS delisted_count,
            SUM(UPPER(TRIM(status)) = 'INACTIVE') AS inactive_count
        FROM political_party
    ")->fetch() ?: $summary;

    $stateOptions = $pdo->query("
        SELECT pp.state_code,
               COALESCE(s.state, pp.state) AS display_name,
               COUNT(*) AS party_count
        FROM political_party pp
        LEFT JOIN (SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE') s
               ON pp.state_code = s.state_code
        GROUP BY pp.state_code, COALESCE(s.state, pp.state)
        ORDER BY display_name ASC
    ")->fetchAll();

    $where = " WHERE 1=1";
    $params = [];

    if ($filterType !== '') {
        $where .= " AND TRIM(pp.type) = ?";
        $params[] = $filterType;
    }
    if ($filterStatus !== '') {
        $where .= " AND UPPER(TRIM(pp.status)) = ?";
        $params[] = $filterStatus;
    }
    if ($filterState !== '' && $filterType !== 'National') {
        $where .= " AND pp.state_code = ?";
        $params[] = $filterState;
    }
    if ($filterSymbol === '1') {
        $where .= " AND pp.symbol IS NOT NULL AND TRIM(pp.symbol) <> ''";
    }
    if ($filterQuery !== '') {
        $where .= " AND (pp.name LIKE ? OR COALESCE(pp.name_hi, '') LIKE ? OR pp.symbol LIKE ? OR pp.address LIKE ? OR COALESCE(pp.address_hi, '') LIKE ? OR pp.state LIKE ? OR s.state LIKE ? OR COALESCE(pp.mobile, '') LIKE ? OR COALESCE(pp.misscall, '') LIKE ? OR COALESCE(pp.whatsapp, '') LIKE ? OR COALESCE(pp.email, '') LIKE ?)";
        $wild = '%' . $filterQuery . '%';
        array_push($params, $wild, $wild, $wild, $wild, $wild, $wild, $wild, $wild, $wild, $wild, $wild);
    }

    $cntSql = "
        SELECT COUNT(*)
        FROM political_party pp
        LEFT JOIN (SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE') s
               ON pp.state_code = s.state_code
        " . $where;
    $cntStmt = $pdo->prepare($cntSql);
    $cntStmt->execute($params);
    $filteredTotal = (int)$cntStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($filteredTotal / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $dataSql = "
        SELECT pp.*,
               COALESCE(s.state, pp.state) AS state_display
        FROM political_party pp
        LEFT JOIN (SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE') s
               ON pp.state_code = s.state_code
        " . $where . "
        ORDER BY CASE TRIM(pp.type)
                    WHEN 'National' THEN 1
                    WHEN 'State' THEN 2
                    ELSE 3
                 END ASC,
                 CASE UPPER(TRIM(pp.status))
                    WHEN 'ACTIVE' THEN 1
                    WHEN 'INACTIVE' THEN 2
                    WHEN 'DELISTED' THEN 3
                    ELSE 4
                 END ASC,
                 state_display ASC,
                 pp.id ASC
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

$pageTitle = "Political Parties Directory";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-wrapper">

    <!-- Page Banner -->
    <div class="tiranga-banner" style="margin-bottom:24px;">
        <div>
            <h2><i class="fas fa-flag" style="color:var(--saffron-main);"></i> Political Parties Directory</h2>
            <p>Browse National Parties (26-03-2024), State Parties (23-03-2024) with reserved election symbols, and Registered Unrecognized Political Parties (RUPPs) from ECI Notifications 27-03-2024 &amp; S.O. 57(E) dated 10-10-2025 in English &amp; Hindi.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="#eci-party-registration" class="btn-primary-tiranga" style="padding:8px 16px; font-size:0.85rem; background:var(--saffron-main); border-color:var(--saffron-main); color:#FFFFFF;">
                <i class="fas fa-file-signature"></i> ECI Registration (Sec 29A)
            </a>
            <a href="https://www.eci.gov.in/political-party-registration" target="_blank" rel="noopener noreferrer" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid var(--border-color); background:#FFFFFF; color:var(--navy-main);">
                <i class="fas fa-external-link-alt"></i> ECI Registration Portal
            </a>
            <a href="<?= get_site_url('source#source-eci') ?>" class="btn-green-tiranga" style="padding:8px 16px; font-size:0.85rem;">
                <i class="fas fa-database"></i> ECI Data Sources
            </a>
            <a href="<?= get_site_url('elections#mp-directory') ?>" class="btn-primary-tiranga" style="padding:8px 16px; font-size:0.85rem;">
                <i class="fas fa-landmark"></i> MP Directory
            </a>
        </div>
    </div>

    <!-- Summary Strip -->
    <section style="display:grid; grid-template-columns:repeat(auto-fit, minmax(145px, 1fr)); gap:12px; margin-bottom:20px;">
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid var(--navy-main); box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">Total Records</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-main);"><?= number_format((int)($summary['total_rows'] ?? 0)) ?></div>
        </div>
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid var(--green-main); box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">Active Parties</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--green-main);"><?= number_format((int)($summary['active_count'] ?? 0)) ?></div>
        </div>
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid var(--saffron-main); box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">National Parties</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--saffron-main);"><?= number_format((int)($summary['national_count'] ?? 0)) ?></div>
        </div>
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid var(--navy-accent); box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">State Recognized</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-accent);"><?= number_format((int)($summary['state_count'] ?? 0)) ?></div>
        </div>
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid #D97706; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">Inactive (2024)</div>
            <div style="font-size:1.35rem; font-weight:800; color:#92400E;"><?= number_format((int)($summary['inactive_count'] ?? 0)) ?></div>
        </div>
        <div style="background:#FFFFFF; padding:12px 16px; border-radius:var(--radius-md); border:1px solid var(--border-color); border-top:3px solid #DC2626; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">Delisted RUPPs</div>
            <div style="font-size:1.35rem; font-weight:800; color:#DC2626;"><?= number_format((int)($summary['delisted_count'] ?? 0)) ?></div>
        </div>
    </section>

    <!-- Directory Card -->
    <section style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--green-main); padding:22px; margin-bottom:30px; box-shadow:var(--shadow-sm);">

        <!-- Quick Category & Status Tabs -->
        <div style="display:flex; gap:8px; overflow-x:auto; padding-bottom:12px; margin-bottom:16px; border-bottom:1px solid var(--border-light);">
            <?php
            $typeTabs = [
                'all' => ['label' => 'All (' . number_format((int)$summary['total_rows']) . ')', 'type' => '', 'status' => '', 'symbol' => '', 'keep_state' => true],
                'active' => ['label' => 'Active (' . number_format((int)$summary['active_count']) . ')', 'type' => '', 'status' => 'ACTIVE', 'symbol' => '', 'keep_state' => true],
                'national' => ['label' => 'National (' . (int)$summary['national_count'] . ')', 'type' => 'National', 'status' => '', 'symbol' => '', 'keep_state' => false],
                'state' => ['label' => 'State Recognized (' . (int)$summary['state_count'] . ')', 'type' => 'State', 'status' => '', 'symbol' => '', 'keep_state' => true],
                'reg_active' => ['label' => 'Active RUPPs (' . number_format((int)$summary['registered_active_count']) . ')', 'type' => 'Registered', 'status' => 'ACTIVE', 'symbol' => '', 'keep_state' => true],
                'inactive' => ['label' => 'Inactive (' . number_format((int)$summary['inactive_count']) . ')', 'type' => '', 'status' => 'INACTIVE', 'symbol' => '', 'keep_state' => true],
                'delisted' => ['label' => 'Delisted (' . number_format((int)$summary['delisted_count']) . ')', 'type' => '', 'status' => 'DELISTED', 'symbol' => '', 'keep_state' => true],
                'symbols' => ['label' => 'With Symbol (' . (int)$summary['symbol_count'] . ')', 'type' => '', 'status' => '', 'symbol' => '1', 'keep_state' => true],
            ];
            foreach ($typeTabs as $tKey => $tab):
                $isActiveTab = ($filterType === $tab['type'] && $filterStatus === $tab['status'] && $filterSymbol === $tab['symbol']);
                $tabParams = array_filter([
                    'type' => $tab['type'],
                    'status' => $tab['status'],
                    'state_code' => $tab['keep_state'] ? $filterState : '',
                    'has_symbol' => $tab['symbol'],
                    'q' => $filterQuery,
                ], fn($v) => $v !== '');
            ?>
                <a href="<?= get_site_url('parties' . (!empty($tabParams) ? '?' . http_build_query($tabParams) : '')) ?>"
                   style="padding:6px 14px; border-radius:var(--radius-full); font-size:0.84rem; font-weight:700; white-space:nowrap; border:1px solid <?= $isActiveTab ? 'var(--saffron-main)' : 'var(--border-color)' ?>; background:<?= $isActiveTab ? 'var(--saffron-main)' : '#FFFFFF' ?>; color:<?= $isActiveTab ? '#FFFFFF' : 'var(--text-secondary)' ?>;">
                    <?= e($tab['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Filter Form -->
        <form action="<?= get_site_url('parties') ?>" method="GET" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; align-items:flex-end; margin-bottom:18px; background:var(--white-surface); padding:14px; border-radius:var(--radius-md); border:1px solid var(--border-light);">
            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Recognition Type</label>
                <select name="type" class="form-control" style="padding:7px 10px; font-size:0.85rem;">
                    <option value="">All Types</option>
                    <option value="National" <?= $filterType === 'National' ? 'selected' : '' ?>>National Party</option>
                    <option value="State" <?= $filterType === 'State' ? 'selected' : '' ?>>State Party</option>
                    <option value="Registered" <?= $filterType === 'Registered' ? 'selected' : '' ?>>Registered Party</option>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">ECI Status</label>
                <select name="status" class="form-control" style="padding:7px 10px; font-size:0.85rem;">
                    <option value="">All Statuses</option>
                    <option value="ACTIVE" <?= $filterStatus === 'ACTIVE' ? 'selected' : '' ?>>Active Only</option>
                    <option value="INACTIVE" <?= $filterStatus === 'INACTIVE' ? 'selected' : '' ?>>Inactive (Table 1(C), Mar 2024)</option>
                    <option value="DELISTED" <?= $filterStatus === 'DELISTED' ? 'selected' : '' ?>>Delisted (2024 &amp; 2025)</option>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">State / UT</label>
                <select name="state_code" class="form-control" style="padding:7px 10px; font-size:0.85rem;">
                    <option value="">All States &amp; UTs</option>
                    <?php foreach ($stateOptions as $st): ?>
                        <option value="<?= e((string)$st['state_code']) ?>" <?= $filterState === (string)$st['state_code'] ? 'selected' : '' ?>>
                            <?= e(clean_party_text($st['display_name'])) ?> (<?= (int)$st['party_count'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Election Symbol</label>
                <select name="has_symbol" class="form-control" style="padding:7px 10px; font-size:0.85rem;">
                    <option value="">All (With &amp; Without)</option>
                    <option value="1" <?= $filterSymbol === '1' ? 'selected' : '' ?>>Reserved Symbol Only</option>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Search EN / हिंदी / HQ</label>
                <input type="text" name="q" value="<?= e($filterQuery) ?>" placeholder="e.g. Bharatiya, आदर्श, Patna..." class="form-control" style="padding:7px 10px; font-size:0.85rem;">
            </div>

            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn-primary-tiranga" style="padding:8px 14px; font-size:0.85rem; flex:1;">
                    <i class="fas fa-search"></i> Filter
                </button>
                <?php if ($filterType !== '' || $filterStatus !== '' || $filterState !== '' || $filterSymbol !== '' || $filterQuery !== ''): ?>
                    <a href="<?= get_site_url('parties') ?>" class="btn-profile-view" style="padding:8px 10px; font-size:0.82rem; flex:unset;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($filterState !== '' && $filterType === ''): ?>
            <div style="margin-bottom:14px; padding:10px 14px; border-radius:var(--radius-md); background:#FFFBF5; border:1px solid rgba(255, 103, 31, 0.25); font-size:0.82rem; color:var(--text-secondary); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span><i class="fas fa-info-circle" style="color:var(--saffron-main);"></i> Showing State &amp; Registered parties registered in your selected State/UT. All <?= (int)$summary['national_count'] ?> National parties also contest nationwide.</span>
                <a href="<?= get_site_url('parties?type=National') ?>" style="font-weight:700; color:var(--saffron-main); text-decoration:none;">
                    View <?= (int)$summary['national_count'] ?> National Parties <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($filterStatus === 'DELISTED'): ?>
            <div style="margin-bottom:14px; padding:10px 14px; border-radius:var(--radius-md); background:#FEF2F2; border:1px solid #FECACA; font-size:0.82rem; color:#991B1B; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span><i class="fas fa-triangle-exclamation"></i> Showing <?= number_format((int)$summary['delisted_count']) ?> RUPPs delisted by the Election Commission of India across the 27-03-2024 (Table I(B)) and 10-10-2025 (Table I(B) &amp; I(C)) notifications.</span>
                <a href="<?= get_site_url('parties?status=ACTIVE') ?>" style="font-weight:700; color:#991B1B; text-decoration:none;">
                    View Active Parties <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        <?php elseif ($filterStatus === 'INACTIVE'): ?>
            <div style="margin-bottom:14px; padding:10px 14px; border-radius:var(--radius-md); background:#FFFBEB; border:1px solid #FDE68A; font-size:0.82rem; color:#92400E; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span><i class="fas fa-pause-circle"></i> Showing <?= number_format((int)$summary['inactive_count']) ?> inactive RUPPs listed under Table I(C) of the main ECI Notification dated 27-03-2024.</span>
                <a href="<?= get_site_url('parties?status=ACTIVE') ?>" style="font-weight:700; color:#92400E; text-decoration:none;">
                    View Active Parties <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        <?php endif; ?>

        <!-- Results Meta -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px; font-size:0.82rem; color:var(--text-muted);">
            <span>Showing <strong><?= count($rows) ?></strong> of <strong><?= number_format($filteredTotal) ?></strong> matching political parties (Page <?= $page ?> of <?= $totalPages ?>)</span>
        </div>

        <!-- Parties Table -->
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:0.86rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:2px solid var(--border-color); background:var(--white-surface); color:var(--navy-main);">
                        <th style="padding:10px;">#</th>
                        <th style="padding:10px;">Political Party (EN / हिंदी)</th>
                        <th style="padding:10px;">Type</th>
                        <th style="padding:10px;">Election Symbol</th>
                        <th style="padding:10px;">State / Scope</th>
                        <th style="padding:10px;">Headquarters Address (EN / हिंदी)</th>
                        <th style="padding:10px;">Status</th>
                        <th style="padding:10px;">MPs / Links</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="8" style="padding:28px; text-align:center; color:var(--text-muted);">
                                No political parties matched your filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $idx => $party):
                            $rowNo = $offset + $idx + 1;
                            $rawType = clean_party_text($party['type']);
                            $partyName = clean_party_name($party['name']);
                            $partyNameHi = clean_party_text($party['name_hi'] ?? '');
                            $symbolText = clean_party_text($party['symbol']);
                            $addressText = clean_party_text($party['address']);
                            $addressHi = clean_party_text($party['address_hi'] ?? '');
                            $stateDisplay = clean_party_text($party['state_display']);
                            $isNational = strcasecmp($rawType, 'National') === 0;
                            $isState = strcasecmp($rawType, 'State') === 0;
                            $typePillCls = $isNational ? 'bg-indigo' : ($isState ? 'bg-emerald' : 'bg-blue');
                            $scopeLabel = $isNational ? ('All India (HQ: ' . $stateDisplay . ')') : $stateDisplay;
                            $partyUrl = trim((string)($party['url'] ?? ''));
                            $validUrl = $partyUrl !== '' && preg_match('#^https?://#i', $partyUrl);
                            $statusVal = strtoupper(clean_party_text($party['status']) ?: 'ACTIVE');
                            $statusCls = $statusVal === 'ACTIVE'
                                ? 'status-success'
                                : ($statusVal === 'DELISTED'
                                    ? 'status-danger'
                                    : ($statusVal === 'INACTIVE' ? 'status-warning' : 'status-muted'));
                            $lastUpdate = format_eci_date($party['last_update']);
                            $singlePartyUrl = get_party_page_url((string)($party['slug'] ?? ''), (int)$party['id']);
                            $symbolInfo = get_party_symbol_image($party['symbol'] ?? '');
                        ?>
                            <tr style="border-bottom:1px solid var(--border-light); vertical-align:top;">
                                <td style="padding:10px; color:var(--text-muted); font-weight:600;"><?= $rowNo ?></td>
                                <td style="padding:10px; min-width:230px;">
                                    <a href="<?= e($singlePartyUrl) ?>" style="font-weight:700; color:var(--navy-main); line-height:1.35; text-decoration:none; display:inline-block;">
                                        <?= e($partyName) ?>
                                    </a>
                                    <?php if ($partyNameHi !== ''): ?>
                                        <div style="font-family:var(--font-hi); font-size:0.86rem; font-weight:600; color:var(--green-dark); line-height:1.35; margin-top:2px;" lang="hi"><?= e($partyNameHi) ?></div>
                                    <?php endif; ?>
                                    <?php if ($lastUpdate !== ''): ?>
                                        <div style="font-size:0.72rem; color:var(--text-muted); margin-top:3px;">Updated: <?= e($lastUpdate) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:10px; white-space:nowrap;">
                                    <span class="cat-pill <?= $typePillCls ?>"><?= e($rawType) ?></span>
                                </td>
                                <td style="padding:10px; min-width:155px;">
                                    <?php if ($symbolInfo): ?>
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <?php if (!empty($symbolInfo['url'])): ?>
                                                <img src="<?= e($symbolInfo['url']) ?>" alt="<?= e($symbolInfo['label']) ?>" loading="lazy"
                                                     style="width:34px; height:34px; object-fit:contain; background:#FFFFFF; border:1px solid var(--border-color); border-radius:6px; padding:3px; flex-shrink:0;">
                                            <?php endif; ?>
                                            <span class="badge-tag badge-elected" title="<?= e($symbolInfo['raw']) ?>">
                                                <?php if (empty($symbolInfo['url'])): ?><i class="fas fa-certificate"></i> <?php endif; ?>
                                                <?= e($symbolInfo['label']) ?>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size:0.78rem; color:var(--text-muted);">Unreserved</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:10px; color:var(--text-secondary); white-space:nowrap;">
                                    <?= e($scopeLabel) ?>
                                </td>
                                <td style="padding:10px; font-size:0.8rem; color:var(--text-secondary); min-width:240px; max-width:380px; line-height:1.4;">
                                    <div><?= e($addressText ?: 'Not listed') ?></div>
                                    <?php if ($addressHi !== ''): ?>
                                        <div style="font-family:var(--font-hi); font-size:0.79rem; color:var(--text-muted); margin-top:4px; padding-top:4px; border-top:1px dashed var(--border-light); line-height:1.4;" lang="hi"><?= e($addressHi) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:10px; white-space:nowrap;">
                                    <span class="status-chip <?= $statusCls ?>"><span class="status-dot"></span> <?= e($statusVal) ?></span>
                                </td>
                                <td style="padding:10px; white-space:nowrap;">
                                    <div style="display:flex; gap:8px; align-items:center;">
                                        <a href="<?= e($singlePartyUrl) ?>"
                                           style="font-size:0.78rem; font-weight:700; color:var(--navy-main); text-decoration:none;">
                                            Party Page <i class="fas fa-arrow-right" style="font-size:0.65rem;"></i>
                                        </a>
                                        <?php if ($isNational || $isState): ?>
                                            <a href="<?= get_site_url('elections?' . http_build_query(['mp_q' => $partyName]) . '#mp-directory') ?>"
                                               style="font-size:0.78rem; font-weight:700; color:var(--saffron-main); text-decoration:none;">
                                                MPs
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($validUrl): ?>
                                            <a href="<?= e($partyUrl) ?>" target="_blank" rel="noopener"
                                               style="font-size:0.78rem; font-weight:700; color:var(--green-main); text-decoration:none;">
                                                Site <i class="fas fa-external-link-alt" style="font-size:0.65rem;"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php
                                    $rowFb = normalize_party_social_url($party['facebook'] ?? '', 'facebook');
                                    $rowIg = normalize_party_social_url($party['instagram'] ?? '', 'instagram');
                                    $rowX = normalize_party_social_url($party['x'] ?? '', 'x');
                                    $rowYt = normalize_party_social_url($party['youtube'] ?? '', 'youtube');
                                    $rowLi = normalize_party_social_url($party['linkedin'] ?? '', 'linkedin');
                                    $rowWa = build_whatsapp_action_url($party['whatsapp'] ?? '');
                                    $rowMob = clean_party_text($party['mobile'] ?? '');
                                    $rowMobTel = preg_replace('/[^0-9+]/', '', $rowMob) ?? '';
                                    $rowMc = clean_party_text($party['misscall'] ?? '');
                                    $rowMcTel = preg_replace('/[^0-9+]/', '', $rowMc) ?? '';
                                    $rowEmailRaw = strtolower(clean_party_text($party['email'] ?? ''));
                                    $rowEmail = $rowEmailRaw !== '' && filter_var($rowEmailRaw, FILTER_VALIDATE_EMAIL) ? $rowEmailRaw : '';
                                    if ($rowFb !== '' || $rowIg !== '' || $rowX !== '' || $rowYt !== '' || $rowLi !== '' || $rowWa !== '' || $rowMobTel !== '' || $rowMcTel !== '' || $rowEmail !== ''):
                                    ?>
                                        <div style="display:flex; gap:7px; align-items:center; flex-wrap:wrap; margin-top:5px; font-size:0.76rem;">
                                            <?php if ($rowMobTel !== ''): ?><a href="tel:<?= e($rowMobTel) ?>" title="Helpline: <?= e($rowMob) ?>" style="color:var(--navy-accent);"><i class="fas fa-phone"></i></a><?php endif; ?>
                                            <?php if ($rowMcTel !== ''): ?><a href="tel:<?= e($rowMcTel) ?>" title="Missed Call: <?= e($rowMc) ?>" style="color:var(--saffron-main);"><i class="fas fa-phone-volume"></i></a><?php endif; ?>
                                            <?php if ($rowWa !== ''): ?><a href="<?= e($rowWa) ?>" target="_blank" rel="noopener" title="WhatsApp" style="color:#16A34A;"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
                                            <?php if ($rowEmail !== ''): ?><a href="mailto:<?= e($rowEmail) ?>" title="Email: <?= e($rowEmail) ?>" style="color:#DC2626;"><i class="fas fa-envelope"></i></a><?php endif; ?>
                                            <?php if ($rowFb !== ''): ?><a href="<?= e($rowFb) ?>" target="_blank" rel="noopener" title="Facebook" style="color:#1877F2;"><i class="fab fa-facebook"></i></a><?php endif; ?>
                                            <?php if ($rowIg !== ''): ?><a href="<?= e($rowIg) ?>" target="_blank" rel="noopener" title="Instagram" style="color:#E1306C;"><i class="fab fa-instagram"></i></a><?php endif; ?>
                                            <?php if ($rowX !== ''): ?><a href="<?= e($rowX) ?>" target="_blank" rel="noopener" title="X (Twitter)" style="color:#0F172A;"><i class="fab fa-x-twitter"></i></a><?php endif; ?>
                                            <?php if ($rowYt !== ''): ?><a href="<?= e($rowYt) ?>" target="_blank" rel="noopener" title="YouTube" style="color:#DC2626;"><i class="fab fa-youtube"></i></a><?php endif; ?>
                                            <?php if ($rowLi !== ''): ?><a href="<?= e($rowLi) ?>" target="_blank" rel="noopener" title="LinkedIn" style="color:#0A66C2;"><i class="fab fa-linkedin"></i></a><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display:flex; justify-content:center; align-items:center; gap:8px; flex-wrap:wrap; margin-top:18px;">
                <?php
                $baseParams = array_filter([
                    'type' => $filterType,
                    'status' => $filterStatus,
                    'state_code' => $filterState,
                    'has_symbol' => $filterSymbol,
                    'q' => $filterQuery,
                ], fn($v) => $v !== '');
                if ($page > 1):
                    $prevUrl = get_site_url('parties?' . http_build_query($baseParams + ['page' => $page - 1]));
                ?>
                    <a href="<?= $prevUrl ?>" class="btn-profile-view" style="flex:unset; padding:6px 14px; font-size:0.82rem;">
                        <i class="fas fa-chevron-left"></i> Prev
                    </a>
                <?php endif; ?>

                <span style="font-size:0.84rem; font-weight:700; color:var(--navy-main); padding:0 8px;">
                    Page <?= $page ?> / <?= number_format($totalPages) ?>
                </span>

                <?php if ($page < $totalPages):
                    $nextUrl = get_site_url('parties?' . http_build_query($baseParams + ['page' => $page + 1]));
                ?>
                    <a href="<?= $nextUrl ?>" class="btn-profile-view" style="flex:unset; padding:6px 14px; font-size:0.82rem;">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ECI Political Party Registration Guide & Statutory Framework (Section 29A, RPA 1951) -->
    <section id="eci-party-registration" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); padding:24px; margin-bottom:30px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:16px;">
            <div>
                <h2 class="section-title" style="font-size:1.35rem; color:var(--navy-main);">
                    <i class="fas fa-file-contract" style="color:var(--saffron-main);"></i> ECI Political Party Registration &amp; Statutory Guidelines
                </h2>
                <p style="font-size:0.86rem; color:var(--text-muted); margin-top:3px;">
                    Statutory registration procedure under <strong>Section 29A of the Representation of the People Act, 1951</strong>, Election Symbols Order 1968, and the ECI Political Party Registration Tracking Management System (PPMS).
                </p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <a href="<?= get_site_url('assets/docs/the-representation-of-the-people-act-1951.pdf') ?>" target="_blank" download class="btn-profile-view" style="padding:7px 14px; font-size:0.82rem; border:1px solid #FECACA; background:#FEF2F2; color:#991B1B;">
                    <i class="fas fa-file-pdf" style="color:#DC2626;"></i> RPA 1951 Act (PDF)
                </a>
                <a href="https://www.eci.gov.in/political-party-registration" target="_blank" rel="noopener noreferrer" class="btn-primary-tiranga" style="padding:7px 14px; font-size:0.82rem; background:var(--saffron-main); border-color:var(--saffron-main); color:#FFFFFF;">
                    <i class="fas fa-external-link-alt"></i> Official ECI Registration Portal
                </a>
                <a href="https://ppms.eci.gov.in/" target="_blank" rel="noopener noreferrer" class="btn-profile-view" style="padding:7px 14px; font-size:0.82rem; border:1px solid var(--border-color); background:#FFFFFF; color:var(--navy-main);">
                    <i class="fas fa-satellite-dish"></i> PPMS Tracking System
                </a>
            </div>
        </div>

        <!-- Statutory Highlights Strip -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; margin-bottom:20px;">
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid var(--navy-accent); border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:var(--navy-accent); letter-spacing:0.04em;">Statutory Mandate</div>
                <div style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-top:3px;">Section 29A, RPA 1951</div>
                <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">Governs registration of associations and citizen bodies seeking recognition as political parties in India.</div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid #D97706; border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:#D97706; letter-spacing:0.04em;">Mandatory Timeline</div>
                <div style="font-size:1.05rem; font-weight:800; color:#92400E; margin-top:3px;">Within 30 Days of Formation</div>
                <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">Application must be delivered to ECI within 30 days of the party's formal creation resolution (Section 29A(2)(b)).</div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid var(--green-main); border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:var(--green-main); letter-spacing:0.04em;">Processing Fee</div>
                <div style="font-size:1.05rem; font-weight:800; color:var(--green-dark); margin-top:3px;">₹10,000 Non-Refundable</div>
                <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">Payable via Demand Draft drawn in favor of Under Secretary, Election Commission of India, New Delhi or online Bharatkosh.</div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid #7C3AED; border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:#7C3AED; letter-spacing:0.04em;">Founding Membership</div>
                <div style="font-size:1.05rem; font-weight:800; color:#5B21B6; margin-top:3px;">100 Registered Electors</div>
                <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">Sworn individual voter affidavits with certified voter list extracts confirming no membership in any other party.</div>
            </div>
        </div>

        <!-- Mandatory Constitutional Clause Box -->
        <div style="background:#FFFBEB; border:1px solid #FDE68A; border-left:4px solid #F59E0B; border-radius:var(--radius-md); padding:16px 18px; margin-bottom:20px;">
            <div style="font-size:0.82rem; font-weight:800; color:#92400E; text-transform:uppercase; letter-spacing:0.03em; margin-bottom:6px;">
                <i class="fas fa-shield-halved" style="color:#D97706;"></i> Mandatory Clause under Section 29A(5) of the Representation of the People Act, 1951
            </div>
            <div style="font-size:0.88rem; font-style:italic; color:#78350F; line-height:1.55; background:#FFFFFF; border:1px dashed #FCD34D; border-radius:var(--radius-sm); padding:10px 14px;">
                &ldquo;The memorandum or rules and regulations of the party must contain a specific provision that the party shall bear true faith and allegiance to the Constitution of India as by law established, and to the principles of socialism, secularism and democracy and would uphold the sovereignty, unity and integrity of India.&rdquo;
            </div>
            <div style="font-size:0.78rem; color:#92400E; margin-top:6px;">
                <strong>Statutory Note:</strong> This exact clause must be incorporated verbatim in the party's registered Constitution. Applications lacking this verbatim declaration are summarily rejected by the Commission.
            </div>
        </div>

        <!-- Step-by-Step Registration Procedure (6 Steps) -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-list-check" style="color:var(--green-main);"></i> Official 6-Step Registration Workflow
        </h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:12px; margin-bottom:24px;">
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--saffron-main);">STEP 1</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">Party Formation &amp; Constitution</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    Adoption of party name, organizational structure, membership rules, and registered constitution containing the mandatory Section 29A(5) allegiance clause.
                </p>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--saffron-main);">STEP 2</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">100 Elector Affidavits &amp; Fee</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    Obtain sworn affidavits &amp; electoral roll extracts from at least 100 registered voters, along with ₹10,000 non-refundable processing fee Demand Draft / Bharatkosh receipt.
                </p>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--saffron-main);">STEP 3</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">30-Day Strict Filing Window</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    Submit formal application to the Secretary, Election Commission of India, Nirvachan Sadan, New Delhi within 30 calendar days of formation. Applications can also be submitted/tracked via the PPMS online portal.
                </p>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--green-main);">STEP 4</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">ECI Scrutiny &amp; Verification</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    Commission scrutinizes completeness of application, bank details, PAN, affidavits, and ensures proposed party name does not conflict with existing recognized or registered parties.
                </p>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--green-main);">STEP 5</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">Public Notice &amp; 30-Day Objections</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    Applicant party must publish public notices in 2 national daily newspapers and 2 local daily newspapers in the State/UT of party HQ. General public has 30 days to lodge objections with ECI.
                </p>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; position:relative;">
                <div style="font-size:0.76rem; font-weight:800; color:var(--green-main);">STEP 6</div>
                <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy-main); margin:4px 0 6px;">Registration Order &amp; RUPP Status</h4>
                <p style="font-size:0.82rem; color:var(--text-secondary); line-height:1.45; margin:0;">
                    On satisfactory disposal of objections, ECI issues a formal registration order under Section 29A. The party is gazetted as a Registered Unrecognized Political Party (RUPP).
                </p>
            </div>
        </div>

        <!-- Party Classification: National, State & RUPP (Symbols Order 1968) -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-layer-group" style="color:var(--navy-accent);"></i> ECI Political Party Recognition Criteria (Election Symbols Order, 1968)
        </h3>
        <div style="overflow-x:auto; margin-bottom:22px;">
            <table style="width:100%; border-collapse:collapse; font-size:0.84rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:2px solid var(--border-color); background:var(--white-surface); color:var(--navy-main);">
                        <th style="padding:10px;">Classification Tier</th>
                        <th style="padding:10px;">Governing Provision</th>
                        <th style="padding:10px;">Key Eligibility Thresholds</th>
                        <th style="padding:10px;">Symbol Entitlement &amp; Privileges</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">
                            <span class="cat-pill bg-indigo">National Party</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); font-weight:600;">Para 6B, Symbols Order 1968</td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Recognized as State Party in &ge; 4 States; <strong>OR</strong> wins &ge; 2% LS seats (11 seats) from &ge; 3 States; <strong>OR</strong> polls &ge; 6% votes in 4+ States in LS/Assembly election plus wins &ge; 4 LS seats.
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Exclusive reserved symbol nationwide; free broadcast time on AIR/Doordarshan; 40 star campaigners; subsidized electoral roll copies.
                        </td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">
                            <span class="cat-pill bg-emerald">State Party</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); font-weight:600;">Para 6A, Symbols Order 1968</td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Polls &ge; 6% valid votes and wins &ge; 2 Assembly seats; <strong>OR</strong> 6% votes + 1 LS seat in that State; <strong>OR</strong> wins &ge; 3% total Assembly seats (or 3 seats); <strong>OR</strong> wins 1 LS seat per 25 seats; <strong>OR</strong> polls &ge; 8% total valid votes in the State.
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Exclusive reserved symbol within that State; broadcast time on state AIR/Doordarshan; 40 star campaigners during elections.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">
                            <span class="cat-pill bg-blue">Registered Unrecognized (RUPP)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); font-weight:600;">Section 29A, RPA 1951</td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Newly registered parties or registered parties that have not yet fulfilled the vote share or seat thresholds under Para 6A/6B.
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.45;">
                            Candidates choose from free symbols list; eligible to apply for common symbol allotment across constituencies under Para 10B on contesting requisite seats; 20 star campaigners.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Post-Registration Ongoing Compliance Matrix -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-clipboard-check" style="color:var(--green-main);"></i> Post-Registration Statutory Compliances for All Political Parties
        </h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px;">
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid var(--green-main); border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.84rem; font-weight:800; color:var(--navy-main);"><i class="fas fa-file-invoice-dollar" style="color:var(--green-main);"></i> Contribution Reports (Form 24A)</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    Under <strong>Section 29C, RPA 1951</strong>, submit annual report of donations exceeding ₹20,000 to ECI before filing income tax return to avail 100% tax exemption under Section 13A of Income Tax Act.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid var(--navy-accent); border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.84rem; font-weight:800; color:var(--navy-main);"><i class="fas fa-calculator" style="color:var(--navy-accent);"></i> Annual Audited Accounts</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    Parties must submit annual accounts audited and certified by an independent Chartered Accountant to ECI by October 31 each year.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid var(--saffron-main); border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.84rem; font-weight:800; color:var(--navy-main);"><i class="fas fa-users-gear" style="color:var(--saffron-main);"></i> Internal Organizational Elections</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    Democratic periodic internal elections for party leadership and office bearers must be conducted as prescribed in the party's registered constitution and reported to ECI.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #DC2626; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.84rem; font-weight:800; color:var(--navy-main);"><i class="fas fa-receipt" style="color:#DC2626;"></i> Election Expenditure Statements</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    Parties contesting general elections must file comprehensive statements of election expenditure within 75 days (Assembly) or 90 days (Lok Sabha) of poll completion.
                </div>
            </div>
        </div>

        <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--border-light); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; font-size:0.8rem; color:var(--text-muted);">
            <div>
                <i class="fas fa-landmark" style="color:var(--navy-accent); margin-right:4px;"></i>
                Election Commission of India, Nirvachan Sadan, Ashoka Road, New Delhi - 110001
            </div>
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <a href="<?= get_site_url('assets/docs/the-representation-of-the-people-act-1951.pdf') ?>" target="_blank" download style="color:#DC2626; font-weight:700; text-decoration:none;">
                    <i class="fas fa-file-pdf"></i> RPA 1951 Act (PDF)
                </a>
                <span style="color:var(--border-color);">•</span>
                <a href="https://www.eci.gov.in/political-party-registration" target="_blank" rel="noopener noreferrer" style="color:var(--saffron-main); font-weight:700; text-decoration:none;">
                    Official Guidelines &amp; Forms at eci.gov.in <i class="fas fa-external-link-alt" style="font-size:0.7rem;"></i>
                </a>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

