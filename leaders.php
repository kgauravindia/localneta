<?php
// leaders.php - Know Your Leaders Directory (Powered by op_sdb, English UI with Tiranga Palette)
define('APP_INIT', true);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/user_auth.php';
require_once __DIR__ . '/includes/pincode_helper.php';

$pdo = get_db_connection();
$viewer = get_current_user_account($pdo);
$unlockedTodayMap = $viewer ? get_user_revealed_entity_keys_today($pdo, (int)$viewer['id']) : [];

$rawCategory = trim($_GET['cat'] ?? 'all');
$selectedCategory = ($rawCategory === '' || strtolower($rawCategory) === 'all')
    ? 'all'
    : normalize_leader_category_slug($rawCategory);
$selectedState = trim((string)($_GET['state_code'] ?? ''));
$selectedDistrict = trim((string)($_GET['district_code'] ?? ''));
$selectedBlock = trim((string)($_GET['block_code'] ?? ''));
$searchQuery = trim($_GET['q'] ?? '');
$pincodeInput = normalize_pincode_digits($_GET['pincode'] ?? '');

$activePincode = '';
$resolvedPinSummary = null;
if ($pincodeInput !== '' && is_valid_indian_pincode($pincodeInput)) {
    $activePincode = $pincodeInput;
} elseif ($searchQuery !== '' && is_valid_indian_pincode($searchQuery) && $pincodeInput === '') {
    $activePincode = $searchQuery;
    $searchQuery = '';
}
if ($activePincode !== '') {
    $resolvedPinSummary = get_pincode_area_summary($pdo, $activePincode);
    if ($resolvedPinSummary !== null && $selectedState === '' && $selectedDistrict === '' && $selectedBlock === '') {
        $priPin = $resolvedPinSummary['primary'];
        $selectedState = (string)($priPin['state_code'] ?? '');
        $selectedDistrict = (string)($priPin['district_code'] ?? '');
        if (!empty($priPin['lgd_matched'])) {
            $selectedBlock = (string)($priPin['block_code'] ?? '');
        }
    }
}

// Load canonical 25-type leader taxonomy (sorted alphabetically inside Group 1 & Group 2 for discovery)
$leaderTypeGroups = get_leader_types($pdo, true, 'alpha');
$groupDisplayNames = [
    1 => 'Person',
    2 => 'Place',
];
$leaderTypeMap = [];
foreach (get_leader_types($pdo) as $ltItem) {
    $leaderTypeMap[$ltItem['slug']] = $ltItem;
}

if ($selectedCategory !== 'all' && $selectedCategory !== 'mp' && !isset($leaderTypeMap[$selectedCategory])) {
    $selectedCategory = 'all';
}

$selectedTypeMeta = $selectedCategory !== 'all'
    ? get_leader_type_meta($selectedCategory, $pdo)
    : null;

$isMpView = in_array($selectedCategory, ['all', 'mp', 'mp-lok-sabha', 'mp-rajya-sabha'], true);
$isPartyOfficeOnlyView = ($selectedCategory === 'political-party-office');
$isLegislatorView = in_array($selectedCategory, ['all', 'mla'], true);
$isMlcView = in_array($selectedCategory, ['all', 'mlc'], true);
$showLeadersGrid = !$isPartyOfficeOnlyView;

// Fetch States, Districts, Blocks from op_sdb first so real names are resolved cleanly
$states = $pdo->query("SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE' ORDER BY state ASC")->fetchAll();
$stateNameMap = [];
foreach ($states as $stRow) {
    $stateNameMap[(string)$stRow['state_code']] = $stRow['state'];
}
$selectedStateName = $selectedState === '' ? 'All India' : ($stateNameMap[$selectedState] ?? 'All India');

$districts = [];
$districtNameMap = [];
if ($selectedState !== '') {
    $distStmt = $pdo->prepare("SELECT DISTINCT district_code, district FROM op_sdb WHERE state_code = ? AND status = 'ACTIVE' ORDER BY district ASC");
    $distStmt->execute([$selectedState]);
    $districts = $distStmt->fetchAll();
    foreach ($districts as $dtRow) {
        $districtNameMap[(string)$dtRow['district_code']] = $dtRow['district'];
    }
}
if ($selectedDistrict !== '' && !isset($districtNameMap[$selectedDistrict])) {
    $selectedDistrict = '';
}
$selectedDistrictName = $districtNameMap[$selectedDistrict] ?? '';

$blocks = [];
$blockNameMap = [];
if ($selectedDistrict !== '') {
    $blkStmt = $pdo->prepare("SELECT block_code, block FROM op_sdb WHERE district_code = ? AND status = 'ACTIVE' ORDER BY block ASC");
    $blkStmt->execute([$selectedDistrict]);
    $blocks = $blkStmt->fetchAll();
    foreach ($blocks as $bRow) {
        $blockNameMap[(string)$bRow['block_code']] = $bRow['block'];
    }
}
if ($selectedBlock !== '' && !isset($blockNameMap[$selectedBlock])) {
    $selectedBlock = '';
}
$selectedBlockName = $blockNameMap[$selectedBlock] ?? '';

// Base query on `leaders` table with real aggregated ratings & works counts
$leaders = [];
if ($showLeadersGrid && $selectedCategory !== 'mukhiya' && (int)$pdo->query("SELECT COUNT(*) FROM leaders")->fetchColumn() > 0) {
    $higherSlugsSql = implode(', ', array_map(fn($s) => $pdo->quote($s), get_district_and_higher_leader_slugs()));
    $leaderOrderSql = get_leader_category_order_sql('l.category');

    $sql = "
        SELECT l.*,
               lt.name as leader_type_name,
               p.name_en as panchayat_name,
               sdb.block as block_name,
               COALESCE(sdb.district, dist.district) as district_name,
               COALESCE(sdb.state, dist.state) as state_name,
               COALESCE(rt.review_count, 0) as review_count,
               rt.avg_rating,
               COALESCE(wk.works_count, 0) as works_count
        FROM leaders l
        LEFT JOIN leader_types lt ON l.category = lt.slug
        LEFT JOIN panchayats p ON l.panchayat_id = p.id
        LEFT JOIN op_sdb sdb ON l.block_code = sdb.block_code
        LEFT JOIN (SELECT DISTINCT district_code, district, state_code, state FROM op_sdb) dist ON l.district_code = dist.district_code
        LEFT JOIN (
            SELECT leader_id,
                   COUNT(*) AS review_count,
                   ROUND(AVG((road_drainage + sanitation + drinking_water + accessibility + grievance_redressal) / 5.0), 1) AS avg_rating
            FROM public_ratings
            GROUP BY leader_id
        ) rt ON l.id = rt.leader_id
        LEFT JOIN (
            SELECT leader_id, COUNT(*) AS works_count
            FROM development_works
            GROUP BY leader_id
        ) wk ON l.id = wk.leader_id
        WHERE l.category <> 'mukhiya'
    ";
    $params = [];

    if ($selectedCategory === 'mp') {
        $sql .= " AND l.category IN ('mp-lok-sabha', 'mp-rajya-sabha', 'mp')";
    } elseif ($selectedCategory !== 'all') {
        $sql .= " AND l.category = ?";
        $params[] = $selectedCategory;
    }

    if (!empty($selectedState)) {
        $sql .= " AND l.state_code = ?";
        $params[] = $selectedState;
    }

    if (!empty($selectedDistrict)) {
        $sql .= " AND l.district_code = ?";
        $params[] = $selectedDistrict;
    }

    if (!empty($selectedBlock)) {
        $sql .= " AND (l.block_code = ? OR l.category IN ({$higherSlugsSql}))";
        $params[] = $selectedBlock;
    }

    if (!empty($searchQuery)) {
        $sql .= " AND (l.full_name_en LIKE ? OR l.designation_hi LIKE ? OR COALESCE(lt.name, '') LIKE ? OR p.name_en LIKE ? OR sdb.block LIKE ? OR dist.district LIKE ?)";
        $searchWild = '%' . $searchQuery . '%';
        array_push($params, $searchWild, $searchWild, $searchWild, $searchWild, $searchWild, $searchWild);
    }

    $sql .= " ORDER BY {$leaderOrderSql}, l.views_count DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $leaders = $stmt->fetchAll();
}

// Fetch Registered Verified Politicians (`users` table with account_type = 'politician')
$registeredPoliticians = [];
if ($showLeadersGrid && $pdo->query("SHOW TABLES LIKE 'users'")->fetch()) {
    $regWhere = ["u.account_type = 'politician'", "u.status = 'active'", "u.profile_visibility = 'public'", "u.is_mobile_verified = 1"];
    $regParams = [];
    if ($selectedCategory === 'mp') {
        $regWhere[] = "u.leader_category IN ('mp-lok-sabha', 'mp-rajya-sabha', 'mp')";
    } elseif ($selectedCategory !== 'all') {
        $regWhere[] = "u.leader_category = ?";
        $regParams[] = $selectedCategory;
    }
    if ($selectedState !== '') {
        $regWhere[] = "u.state_code = ?";
        $regParams[] = $selectedState;
    }
    if ($selectedDistrict !== '') {
        $regWhere[] = "u.district_code = ?";
        $regParams[] = $selectedDistrict;
    }
    if ($selectedBlock !== '' && $activePincode !== '') {
        $regWhere[] = "(u.block_code = ? OR u.pincode = ?)";
        $regParams[] = $selectedBlock;
        $regParams[] = $activePincode;
    } elseif ($selectedBlock !== '') {
        $regWhere[] = "u.block_code = ?";
        $regParams[] = $selectedBlock;
    } elseif ($activePincode !== '') {
        $regWhere[] = "u.pincode = ?";
        $regParams[] = $activePincode;
    }
    if ($searchQuery !== '') {
        $regWhere[] = "(u.name LIKE ? OR COALESCE(u.full_name, '') LIKE ? OR COALESCE(u.constituency, '') LIKE ? OR COALESCE(u.party_name, '') LIKE ? OR COALESCE(u.designation, '') LIKE ?)";
        $wild = '%' . $searchQuery . '%';
        array_push($regParams, $wild, $wild, $wild, $wild, $wild);
    }
    $regOrderPinSql = $activePincode !== '' ? "(u.pincode = ?) DESC, " : '';
    if ($activePincode !== '') {
        $regParams[] = $activePincode;
    }
    $regStmt = $pdo->prepare("
        SELECT u.*, lt.name AS leader_type_name
        FROM users u
        LEFT JOIN leader_types lt ON u.leader_category = lt.slug
        WHERE " . implode(' AND ', $regWhere) . "
        ORDER BY {$regOrderPinSql}u.id DESC
        LIMIT 24
    ");
    $regStmt->execute($regParams);
    $registeredPoliticians = $regStmt->fetchAll();
}

// Fetch Real MLAs (`politician` table — active non-vacant records)
$hasPoliticianTable = (bool)$pdo->query("SHOW TABLES LIKE 'politician'")->fetch();
$legislators = [];
if ($isLegislatorView && $hasPoliticianTable && ($selectedState === '10' || $selectedState === '')) {
    $polWhere = ["LOWER(TRIM(name)) NOT IN ('', 'vacant')", "c_type = 'MLA'"];
    $polParams = [];
    if ($selectedDistrict !== '' && $selectedDistrictName !== '') {
        [$dCondSql, $dCondParams] = get_district_politician_where($pdo, $selectedDistrict, $selectedDistrictName);
        $polWhere[] = $dCondSql;
        $polParams = array_merge($polParams, $dCondParams);
    }
    if ($searchQuery !== '') {
        $polWhere[] = "(name LIKE ? OR c_name LIKE ? OR political_party LIKE ?)";
        $wild = '%' . $searchQuery . '%';
        array_push($polParams, $wild, $wild, $wild);
    }
    $polWhereSql = implode(' AND ', $polWhere);
    $polLimit = $selectedCategory === 'mla' ? 100 : 12;
    $polStmt = $pdo->prepare("SELECT * FROM politician WHERE {$polWhereSql} ORDER BY CAST(c_number AS UNSIGNED) ASC, name ASC LIMIT {$polLimit}");
    $polStmt->execute($polParams);
    $legislators = $polStmt->fetchAll();
}

// Fetch Real MLCs (`mlc` table — UP, Bihar & AP Legislative Councils via neva.gov.in)
$hasMlcTable = (bool)$pdo->query("SHOW TABLES LIKE 'mlc'")->fetch();
$councilMlcs = [];
if ($isMlcView && $hasMlcTable) {
    $mlcWhere = ["status = 'ACTIVE'"];
    $mlcParams = [];
    if ($selectedState !== '') {
        $mlcWhere[] = "state_code = ?";
        $mlcParams[] = $selectedState;
    }
    if ($searchQuery !== '') {
        $mlcWhere[] = "(member_name LIKE ? OR constituency LIKE ? OR COALESCE(constituency_area, '') LIKE ? OR constituency_type LIKE ? OR party_name LIKE ? OR COALESCE(role_designation, '') LIKE ? OR state LIKE ?)";
        $wild = '%' . $searchQuery . '%';
        array_push($mlcParams, $wild, $wild, $wild, $wild, $wild, $wild, $wild);
    }
    $mlcWhereSql = implode(' AND ', $mlcWhere);
    $mlcLimit = $selectedCategory === 'mlc' ? 150 : 12;
    $mlcDistOrder = $selectedDistrictName !== '' ? ('%' . $selectedDistrictName . '%') : '__no_match__';
    $mlcStmt = $pdo->prepare("
        SELECT * FROM mlc
        WHERE {$mlcWhereSql}
        ORDER BY CASE WHEN (constituency LIKE ? OR COALESCE(constituency_area, '') LIKE ?) THEN 0 ELSE 1 END ASC,
                 (role_designation IS NOT NULL AND role_designation <> '') DESC,
                 FIELD(state_code, '10', '9', '28'),
                 seat_no IS NULL ASC,
                 seat_no ASC,
                 member_name ASC
        LIMIT {$mlcLimit}
    ");
    $mlcStmt->execute(array_merge($mlcParams, [$mlcDistOrder, $mlcDistOrder]));
    $councilMlcs = $mlcStmt->fetchAll();
}

// Fetch Lok Sabha (LS-18) & Rajya Sabha MPs from `mp` table (source: https://sansad.in/)
$mpHouseFilter = trim($_GET['mp_type'] ?? '');
if ($selectedCategory === 'mp-lok-sabha') {
    $mpHouseFilter = 'ls';
} elseif ($selectedCategory === 'mp-rajya-sabha') {
    $mpHouseFilter = 'rs';
} elseif (!in_array($mpHouseFilter, ['', 'ls', 'rs'], true)) {
    $mpHouseFilter = '';
}

$parliamentMps = [];
if ($isMpView) {
    $mpSql = "SELECT * FROM mp WHERE 1=1";
    $mpParams = [];
    if ($mpHouseFilter !== '') {
        $mpSql .= " AND type = ?";
        $mpParams[] = $mpHouseFilter;
    }
    if (!empty($selectedState)) {
        $mpSql .= " AND state_code = ?";
        $mpParams[] = $selectedState;
    }
    if (!empty($searchQuery)) {
        $mpSql .= " AND (member_name LIKE ? OR constituency LIKE ? OR party_name LIKE ?)";
        $wild = '%' . $searchQuery . '%';
        array_push($mpParams, $wild, $wild, $wild);
    }
    $mpSql .= " ORDER BY type = 'ls' DESC, constituency ASC, member_name ASC LIMIT 150";
    $mpStmt = $pdo->prepare($mpSql);
    $mpStmt->execute($mpParams);
    $parliamentMps = $mpStmt->fetchAll();
}

// Fetch Political Party Offices (`Place` -> `political-party-office`) from `political_party`
$partyOffices = [];
$partyOfficesTotal = 0;
$hasPoliticalPartyTable = (bool)$pdo->query("SHOW TABLES LIKE 'political_party'")->fetch();
if ($hasPoliticalPartyTable && ($selectedCategory === 'political-party-office' || $selectedCategory === 'all')) {
    $poWhere = ["UPPER(TRIM(pp.status)) = 'ACTIVE'"];
    $poParams = [];
    if (!empty($selectedState)) {
        $poWhere[] = "(TRIM(pp.type) = 'National' OR pp.state_code = ?)";
        $poParams[] = $selectedState;
    }
    if (!empty($searchQuery)) {
        $poWhere[] = "(pp.name LIKE ? OR COALESCE(pp.name_hi, '') LIKE ? OR pp.address LIKE ? OR COALESCE(pp.address_hi, '') LIKE ? OR pp.symbol LIKE ?)";
        $poWild = '%' . $searchQuery . '%';
        array_push($poParams, $poWild, $poWild, $poWild, $poWild, $poWild);
    }
    $poWhereSql = implode(' AND ', $poWhere);

    $poCntStmt = $pdo->prepare("SELECT COUNT(*) FROM political_party pp WHERE {$poWhereSql}");
    $poCntStmt->execute($poParams);
    $partyOfficesTotal = (int)$poCntStmt->fetchColumn();

    $poLimit = $selectedCategory === 'political-party-office' ? 60 : 6;
    $poSql = "
        SELECT pp.*, COALESCE(s.state, pp.state) AS state_display
        FROM political_party pp
        LEFT JOIN (SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE') s
               ON pp.state_code = s.state_code
        WHERE {$poWhereSql}
        ORDER BY CASE TRIM(pp.type) WHEN 'National' THEN 1 WHEN 'State' THEN 2 ELSE 3 END ASC,
                 CASE WHEN (? <> '' AND pp.state_code = ?) THEN 0 ELSE 1 END ASC,
                 pp.name ASC
        LIMIT {$poLimit}
    ";
    $poStmt = $pdo->prepare($poSql);
    $poStmt->execute(array_merge($poParams, [$selectedState, $selectedState]));
    $partyOffices = $poStmt->fetchAll();
}

// Compute live category badge counts across tables for pills (Mukhiya removed until next phase)
$typeCounts = [];
foreach ($pdo->query("SELECT category, COUNT(*) AS cnt FROM leaders GROUP BY category") as $row) {
    $norm = normalize_leader_category_slug($row['category']);
    if ($norm === 'mukhiya') continue;
    $typeCounts[$norm] = ($typeCounts[$norm] ?? 0) + (int)$row['cnt'];
}
if ($hasPoliticianTable && ($selectedState === '10' || $selectedState === '')) {
    if ($selectedDistrict !== '' && $selectedDistrictName !== '') {
        [$pCondSql, $pCondParams] = get_district_politician_where($pdo, $selectedDistrict, $selectedDistrictName);
        $polCntStmt = $pdo->prepare("SELECT COUNT(*) FROM politician WHERE LOWER(TRIM(name)) NOT IN ('', 'vacant') AND c_type = 'MLA' AND {$pCondSql}");
        $polCntStmt->execute($pCondParams);
    } else {
        $polCntStmt = $pdo->query("SELECT COUNT(*) FROM politician WHERE LOWER(TRIM(name)) NOT IN ('', 'vacant') AND c_type = 'MLA'");
    }
    $typeCounts['mla'] = ($typeCounts['mla'] ?? 0) + (int)$polCntStmt->fetchColumn();
}
if ($hasMlcTable) {
    $mlcCntStmt = $pdo->prepare("SELECT COUNT(*) FROM mlc WHERE status = 'ACTIVE' AND (? = '' OR state_code = ?)");
    $mlcCntStmt->execute([$selectedState, $selectedState]);
    $typeCounts['mlc'] = ($typeCounts['mlc'] ?? 0) + (int)$mlcCntStmt->fetchColumn();
}
$mpCntStmt = $pdo->prepare("SELECT type, COUNT(*) AS cnt FROM mp WHERE (? = '' OR state_code = ?) GROUP BY type");
$mpCntStmt->execute([$selectedState, $selectedState]);
foreach ($mpCntStmt as $row) {
    if ($row['type'] === 'ls') {
        $typeCounts['mp-lok-sabha'] = ($typeCounts['mp-lok-sabha'] ?? 0) + (int)$row['cnt'];
    } elseif ($row['type'] === 'rs') {
        $typeCounts['mp-rajya-sabha'] = ($typeCounts['mp-rajya-sabha'] ?? 0) + (int)$row['cnt'];
    }
}
if ($hasPoliticalPartyTable) {
    $poStatStmt = $pdo->prepare("SELECT COUNT(*) FROM political_party WHERE UPPER(TRIM(status)) = 'ACTIVE' AND (? = '' OR TRIM(type) = 'National' OR state_code = ?)");
    $poStatStmt->execute([$selectedState, $selectedState]);
    $typeCounts['political-party-office'] = ($typeCounts['political-party-office'] ?? 0) + (int)$poStatStmt->fetchColumn();
}

$pageTitle = $selectedTypeMeta ? ($selectedTypeMeta['name'] . " — Leaders Directory") : "Know Your Leaders Directory";
require_once __DIR__ . '/includes/header.php';
?>

<main class="main-wrapper">

    <!-- Page Header -->
    <div style="margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
            <div>
                <h1 style="font-size:1.6rem; font-weight:800; color:var(--navy-main); margin:0;">
                    <i class="fas fa-user-tie" style="color:var(--saffron-main);"></i> Know Your Elected Representatives &amp; Political Offices
                </h1>
                <p style="color:var(--text-secondary); font-size:0.92rem; margin-top:6px;">
                    Verified civic directory covering all <strong>25 Leader &amp; Establishment Types</strong> across Gram Panchayats, Blocks, Urban Wards, Jila Parishads, State Legislatures, Parliament (LS &amp; RS), and ECI Political Party Offices powered by India LGD mapping.
                </p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <a href="#leader-types-guide" class="btn-primary-tiranga" style="padding:8px 14px; font-size:0.84rem; background:var(--saffron-main); border-color:var(--saffron-main); color:#FFFFFF;">
                    <i class="fas fa-book-open"></i> 25 Leader Roles &amp; Functions
                </a>
                <a href="#party-leaders-guide" class="btn-green-tiranga" style="padding:8px 14px; font-size:0.84rem;">
                    <i class="fas fa-sitemap"></i> Party Leadership &amp; Wings (BJP / Congress)
                </a>
                <a href="<?= get_site_url('parties') ?>" class="btn-profile-view" style="flex:unset; padding:8px 14px; font-size:0.84rem;">
                    <i class="fas fa-flag"></i> Parties Directory
                </a>
            </div>
        </div>
    </div>

    <!-- Representative Lookup Tool (State -> District -> Block + Type of Leader) -->
    <div style="background:#FFFFFF; border:2px solid var(--border-color); border-top:4px solid var(--green-main); border-radius:var(--radius-lg); padding:18px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
            <div style="width:32px; height:32px; border-radius:50%; background:var(--green-light); color:var(--green-main); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-sitemap"></i>
            </div>
            <div>
                <h3 style="font-size:1.05rem; font-weight:700; color:var(--navy-main);">Representative Hierarchy Lookup</h3>
                <p style="font-size:0.8rem; color:var(--text-muted);">Select Type of Leader, State, District, and Block to discover your local governance hierarchy.</p>
            </div>
        </div>

        <form action="<?= get_site_url('leaders') ?>" method="GET" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(165px, 1fr)); gap:10px; align-items:flex-end;">
            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Type of Leader</label>
                <select name="cat" class="form-control" style="padding:8px 12px; font-size:0.88rem;">
                    <option value="all" <?= $selectedCategory === 'all' ? 'selected' : '' ?>>All 25 Leader Types</option>
                    <?php foreach ($leaderTypeGroups as $group): ?>
                        <optgroup label="<?= (int)$group['group_no'] ?>. <?= e($groupDisplayNames[(int)$group['group_no']] ?? $group['group_name']) ?>">
                            <?php foreach ($group['items'] as $lt): ?>
                                <option value="<?= e($lt['slug']) ?>" <?= $selectedCategory === $lt['slug'] ? 'selected' : '' ?>>
                                    <?= e($lt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">State / UT</label>
                <select name="state_code" id="filterState" class="form-control" style="padding:8px 12px; font-size:0.88rem;" onchange="loadFilterDistricts(this.value)">
                    <option value="">All States &amp; UTs</option>
                    <?php foreach ($states as $st): ?>
                        <option value="<?= e($st['state_code']) ?>" <?= $selectedState === (string)$st['state_code'] ? 'selected' : '' ?>>
                            <?= e($st['state']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">District</label>
                <select name="district_code" id="filterDistrict" class="form-control" style="padding:8px 12px; font-size:0.88rem;" onchange="loadFilterBlocks(this.value)">
                    <option value="">All Districts</option>
                    <?php foreach ($districts as $dt): ?>
                        <option value="<?= e($dt['district_code']) ?>" <?= $selectedDistrict === (string)$dt['district_code'] ? 'selected' : '' ?>>
                            <?= e($dt['district']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Block (Prakhand)</label>
                <select name="block_code" id="filterBlock" class="form-control" style="padding:8px 12px; font-size:0.88rem;">
                    <option value="">All Blocks</option>
                    <?php foreach ($blocks as $blk): ?>
                        <option value="<?= e($blk['block_code']) ?>" <?= $selectedBlock === (string)$blk['block_code'] ? 'selected' : '' ?>>
                            <?= e($blk['block']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">Search by Name / Office</label>
                <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="e.g. Rudy, Gupta, Rekha, BJP..." class="form-control" style="padding:8px 12px; font-size:0.88rem;">
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:0.78rem;">PIN Code</label>
                <input type="text" name="pincode" value="<?= e($activePincode ?: $pincodeInput) ?>" maxlength="6" inputmode="numeric" placeholder="e.g. 841301" class="form-control" style="padding:8px 12px; font-size:0.88rem;">
            </div>

            <button type="submit" class="btn-primary-tiranga" style="padding:9px 16px; font-size:0.88rem; width:100%;">
                <i class="fas fa-filter"></i> Apply
            </button>
        </form>
        <?php if ($activePincode !== ''): ?>
            <div style="margin-top:12px; padding:10px 14px; border-radius:var(--radius-md); background:<?= $resolvedPinSummary ? '#ECFDF5' : '#FEF2F2' ?>; border:1px solid <?= $resolvedPinSummary ? '#A7F3D0' : '#FECACA' ?>; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; font-size:0.84rem;">
                <?php if ($resolvedPinSummary):
                    $priPin = $resolvedPinSummary['primary'];
                ?>
                    <div style="color:#065F46;">
                        <i class="fas fa-map-pin" style="color:var(--saffron-main);"></i>
                        <strong>PIN <?= e($activePincode) ?> Resolved:</strong>
                        <?= e($priPin['block_name']) ?> Block • <?= e($priPin['district_name']) ?> • <?= e($priPin['state_name']) ?>
                        (<strong><?= number_format($resolvedPinSummary['village_count']) ?></strong> Villages)
                    </div>
                    <a href="<?= e(get_pincode_page_url($activePincode)) ?>" class="btn-green-tiranga" style="padding:6px 14px; font-size:0.78rem;">
                        <i class="fas fa-house-chimney"></i> Browse <?= number_format($resolvedPinSummary['village_count']) ?> Villages
                    </a>
                <?php else: ?>
                    <div style="color:#991B1B;">
                        <i class="fas fa-circle-exclamation"></i>
                        No villages matched PIN Code <strong><?= e($activePincode) ?></strong>.
                    </div>
                    <a href="<?= get_site_url('pincode') ?>" class="btn-profile-view" style="flex:unset; padding:6px 12px; font-size:0.78rem;">
                        PIN Code Finder
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Type of Leaders Grouped Filter Directory (25 Canonical Types) -->
    <div style="background:#FFFFFF; border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:16px; margin-bottom:22px; box-shadow:var(--shadow-sm);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <div style="font-size:0.95rem; font-weight:800; color:var(--navy-main);">
                <i class="fas fa-layer-group" style="color:var(--saffron-main);"></i> Type of Leaders Taxonomy
            </div>
            <?php
            $allUrlParams = http_build_query(array_filter([
                'cat' => 'all',
                'state_code' => $selectedState,
                'district_code' => $selectedDistrict,
                'block_code' => $selectedBlock,
                'q' => $searchQuery,
            ], fn($v) => $v !== '' && $v !== null));
            ?>
            <a href="<?= get_site_url('leaders?' . $allUrlParams) ?>"
               style="padding:5px 14px; border-radius:var(--radius-full); font-size:0.82rem; font-weight:700; text-decoration:none; border:1px solid <?= $selectedCategory === 'all' ? 'var(--saffron-main)' : 'var(--border-color)' ?>; background:<?= $selectedCategory === 'all' ? 'var(--saffron-main)' : '#FFFFFF' ?>; color:<?= $selectedCategory === 'all' ? '#FFFFFF' : 'var(--navy-main)' ?>;">
                <i class="fas fa-border-all"></i> All Categories (25)
            </a>
        </div>

        <?php foreach ($leaderTypeGroups as $group): ?>
            <div style="<?= (int)$group['group_no'] > 1 ? 'margin-top:12px; padding-top:12px; border-top:1px dashed var(--border-color);' : '' ?>">
                <div style="font-size:0.78rem; font-weight:800; color:<?= (int)$group['group_no'] === 2 ? 'var(--green-main)' : 'var(--text-secondary)' ?>; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;">
                    <?= (int)$group['group_no'] ?>. <?= e($groupDisplayNames[(int)$group['group_no']] ?? $group['group_name']) ?>
                </div>
                <div style="display:flex; gap:7px; flex-wrap:wrap;">
                    <?php foreach ($group['items'] as $lt):
                        $slug = $lt['slug'];
                        $isActive = ($selectedCategory === $slug) || ($selectedCategory === 'mp' && in_array($slug, ['mp-lok-sabha', 'mp-rajya-sabha'], true));
                        $cnt = $typeCounts[$slug] ?? 0;
                        $pillParams = http_build_query(array_filter([
                            'cat' => $slug,
                            'state_code' => $selectedState,
                            'district_code' => $selectedDistrict,
                            'block_code' => $selectedBlock,
                            'q' => $searchQuery,
                        ], fn($v) => $v !== '' && $v !== null));
                    ?>
                        <a href="<?= get_site_url('leaders?' . $pillParams) ?>"
                           style="display:inline-flex; align-items:center; gap:5px; padding:5px 11px; border-radius:var(--radius-full); font-size:0.8rem; font-weight:700; text-decoration:none; border:1px solid <?= $isActive ? 'var(--saffron-main)' : 'var(--border-color)' ?>; background:<?= $isActive ? 'var(--saffron-main)' : 'var(--white-surface)' ?>; color:<?= $isActive ? '#FFFFFF' : 'var(--text-secondary)' ?>; transition:all 0.15s;">
                            <i class="fas <?= e($lt['icon_class']) ?>" style="font-size:0.74rem; opacity:0.88;"></i>
                            <span><?= e($lt['name']) ?></span>
                            <?php if ($cnt > 0): ?>
                                <span style="padding:1px 6px; border-radius:var(--radius-full); font-size:0.7rem; background:<?= $isActive ? 'rgba(255,255,255,0.25)' : '#E2E8F0' ?>; color:<?= $isActive ? '#FFFFFF' : 'var(--navy-main)' ?>;">
                                    <?= number_format($cnt) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php
    $hasAnyOtherRealSection = !empty($legislators) || !empty($councilMlcs) || !empty($parliamentMps) || !empty($partyOffices) || !empty($registeredPoliticians);
    if ($showLeadersGrid && (!empty($leaders) || (!$isMpView && !$isLegislatorView && !$isMlcView && !$isPartyOfficeOnlyView && !$hasAnyOtherRealSection))): ?>
    <!-- Custom Registered Profiles (`leaders` table) -->
    <div class="section-header" style="flex-wrap:wrap; gap:8px;">
        <h2 class="section-title">
            <i class="fas <?= e($selectedTypeMeta['icon_class'] ?? 'fa-users') ?>"></i>
            <?= $selectedTypeMeta ? e($selectedTypeMeta['name']) . ' Directory' : 'Verified Custom Representative Profiles' ?>
        </h2>
        <span class="badge-tag badge-verified"><?= count($leaders) ?> Profile<?= count($leaders) === 1 ? '' : 's' ?></span>
    </div>

    <div class="cards-grid">
        <?php if (empty($leaders)): ?>
            <div style="grid-column: 1 / -1; background:#FFFFFF; padding:40px 20px; border-radius:var(--radius-lg); text-align:center; border:1px dashed var(--border-color);">
                <i class="fas fa-user-slash" style="font-size:2.5rem; color:var(--text-muted); margin-bottom:12px;"></i>
                <h3 style="font-size:1.1rem; color:var(--navy-main);">
                    <?php if ($selectedCategory === 'mukhiya'): ?>
                        Mukhiya directory will be updated in the next phase
                    <?php else: ?>
                        No <?= $selectedTypeMeta ? e($selectedTypeMeta['name']) : 'representative' ?> profiles found for this filter yet
                    <?php endif; ?>
                </h3>
                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:4px;">
                    <?= $selectedCategory === 'mukhiya' ? 'Pan-India Mukhiya records are scheduled for the next update. Meanwhile explore MLAs, MPs, and Political Parties.' : 'Try switching State/District/Block filters or browsing all 25 representative categories.' ?>
                </p>
                <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:14px;">
                    <a href="<?= get_site_url('leaders') ?>" class="btn-primary-tiranga" style="padding:6px 16px; font-size:0.85rem;">
                        Show All Categories
                    </a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($leaders as $leader): ?>
                <div class="leader-card">
                    <div class="leader-card-cover">
                        <div style="position:absolute; top:10px; right:10px; z-index:2;">
                            <?= get_category_badge($leader['category'], $pdo) ?>
                        </div>
                    </div>
                    <div class="leader-card-body">
                        <div class="leader-avatar-wrapper">
                            <?php if (!empty($leader['avatar_url'])): ?>
                                <img src="<?= e($leader['avatar_url']) ?>" alt="<?= e($leader['full_name_en']) ?>">
                            <?php else: ?>
                                <span style="display:flex; width:100%; height:100%; align-items:center; justify-content:center; background:var(--navy-light); color:var(--navy-main); font-size:1.3rem;">
                                    <i class="fas fa-user-tie"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="leader-header-info">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:4px;">
                                <h3 class="leader-name"><?= e($leader['full_name_en']) ?></h3>
                                <?= get_verification_badge_html($leader['verification_badge'], (bool)$leader['is_verified']) ?>
                            </div>
                            <div class="leader-designation"><?= e($leader['designation_hi']) ?></div>
                        </div>

                        <div class="leader-panchayat">
                            <i class="fas fa-building" style="color:var(--saffron-main);"></i>
                            <?= e($leader['constituency_name_hi'] ?: ($leader['panchayat_name'] ? 'Gram Panchayat ' . $leader['panchayat_name'] : ($leader['district_name'] . ' District'))) ?>
                        </div>

                        <div style="font-size:0.82rem; color:var(--text-muted); margin-top:4px;">
                            <i class="fas fa-map-pin" style="color:var(--navy-accent);"></i>
                            <?= e(($leader['block_name'] ? $leader['block_name'] . ', ' : '') . ($leader['district_name'] ?? '') . ', ' . ($leader['state_name'] ?? '')) ?>
                        </div>

                        <div style="font-size:0.82rem; color:var(--text-muted); margin-top:2px;">
                            <i class="fas fa-flag" style="color:var(--green-main);"></i> Party: <?= e($leader['party_name_hi']) ?>
                        </div>

                        <!-- Real Metrics Strip -->
                        <div class="leader-metrics-strip">
                            <div class="metric-item">
                                <div class="metric-value"><?= (int)$leader['review_count'] > 0 ? e((string)$leader['avg_rating']) . ' <i class="fas fa-star" style="color:#F59E0B; font-size:0.75rem;"></i>' : '—' ?></div>
                                <div class="metric-label">Public Rating</div>
                            </div>
                            <div class="metric-item">
                                <div class="metric-value"><?= (int)$leader['works_count'] ?></div>
                                <div class="metric-label">Documented Works</div>
                            </div>
                            <div class="metric-item">
                                <div class="metric-value"><?= number_format((int)$leader['views_count']) ?></div>
                                <div class="metric-label">Views</div>
                            </div>
                        </div>

                        <div class="leader-card-footer">
                            <a href="<?= get_site_url('profile?id=' . (int)$leader['id']) ?>" class="btn-profile-view">
                                Full Profile &amp; Works <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i>
                            </a>
                            <?php
                            $ldrId = (int)$leader['id'];
                            $ldrMaskedWa = mask_phone_number((string)($leader['whatsapp'] ?? $leader['phone'] ?? ''));
                            if ($ldrMaskedWa !== ''):
                                echo render_contact_reveal_trigger('leader', $ldrId, 'mobile', $ldrMaskedWa, (string)$leader['full_name_en'], [
                                    'variant' => 'pill',
                                    'icon' => 'fab fa-whatsapp',
                                    'unlocked_today' => !empty($unlockedTodayMap['leader:' . $ldrId]),
                                ]);
                            endif;
                            ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($isLegislatorView && (!empty($legislators) || $selectedCategory === 'mla')): ?>
        <section style="margin-bottom:34px;">
            <div class="section-header" style="flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 class="section-title">
                        <i class="fas fa-building-columns"></i>
                        MLA Directory<?= $selectedDistrictName !== '' && $selectedState === '10' ? ' — ' . e($selectedDistrictName) : '' ?>
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:2px;">
                        Showing <strong><?= count($legislators) ?></strong> state assembly representatives from <code>politician</code>
                    </p>
                </div>
                <a href="<?= get_site_url('source#source-neva') ?>" class="badge-tag badge-verified" style="text-decoration:none;">
                    <i class="fas fa-database"></i> Source: neva.gov.in
                </a>
            </div>
            <?php if (empty($legislators)): ?>
                <div style="background:#FFFFFF; padding:30px 20px; border-radius:var(--radius-lg); text-align:center; border:1px dashed var(--border-color);">
                    <p style="color:var(--text-muted); font-size:0.9rem;">No MLAs matched your filter in <?= e($selectedStateName) ?>.</p>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($legislators as $pol):
                        $polType = strtoupper(trim((string)$pol['c_type']));
                        $polName = format_civic_title($pol['name']);
                        $polSeat = format_civic_title($pol['c_name']);
                        $polNum = trim((string)($pol['c_number'] ?? ''));
                        $polPartyMeta = resolve_party_card_meta($pdo, $pol['political_party'] ?? '');
                        $polMaskedPhone = mask_phone_number((string)($pol['mobile'] ?? $pol['tel'] ?? ''));
                    ?>
                        <div class="leader-card">
                            <div class="leader-card-cover" style="height:56px;">
                                <div style="position:absolute; top:10px; right:10px;">
                                    <span class="cat-pill bg-indigo"><?= e($polType) ?><?= $polNum !== '' ? ' #' . e($polNum) : '' ?></span>
                                </div>
                            </div>
                            <div class="leader-card-body">
                                <div class="leader-avatar-wrapper" style="display:flex; align-items:center; justify-content:center; background:var(--navy-accent); color:#FFFFFF; font-size:1.2rem;">
                                    <i class="fas fa-building-columns"></i>
                                </div>
                                <div class="leader-header-info">
                                    <h3 class="leader-name" style="margin:0;"><?= e($polName) ?></h3>
                                    <div class="leader-designation">Member of Legislative Assembly</div>
                                </div>
                                <div class="leader-panchayat">
                                    <i class="fas fa-map-pin" style="color:var(--saffron-main);"></i>
                                    <strong><?= $polNum !== '' ? e($polNum) . ' — ' : '' ?><?= e($polSeat) ?></strong>, <?= e($selectedStateName) ?>
                                </div>
                                <?php if ($polPartyMeta): ?>
                                    <div style="margin-top:8px;"><?= render_party_chip_html($polPartyMeta) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($pol['tenure'])): ?>
                                    <div style="font-size:0.78rem; color:var(--text-muted); margin-top:6px;">Tenure: <strong><?= e($pol['tenure']) ?></strong></div>
                                <?php endif; ?>
                                <div class="leader-card-footer" style="margin-top:auto; padding-top:12px;">
                                    <?php if ($polMaskedPhone !== ''):
                                        $polRowId = (int)$pol['id'];
                                        echo render_contact_reveal_trigger('politician', $polRowId, 'mobile', $polMaskedPhone, $polName, [
                                            'variant' => 'pill',
                                            'icon' => 'fas fa-shield-halved',
                                            'unlocked_today' => !empty($unlockedTodayMap['politician:' . $polRowId]),
                                        ]);
                                    endif; ?>
                                    <a href="<?= get_site_url('studio?politician_id=' . (int)$pol['id']) ?>" class="btn-profile-view" style="flex:unset; padding:8px 12px;"><i class="fas fa-paint-brush" style="color:var(--saffron-main);"></i> Poster</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($isMlcView && (!empty($councilMlcs) || $selectedCategory === 'mlc')): ?>
        <section style="margin-bottom:34px;">
            <div class="section-header" style="flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 class="section-title">
                        <i class="fas fa-scroll"></i> MLC Directory — Vidhan Parishad (UP, Bihar &amp; AP)
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:2px;">
                        Showing <strong><?= count($councilMlcs) ?></strong> verified Members of Legislative Council for <?= e($selectedStateName) ?>
                    </p>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a href="<?= get_site_url('source#source-neva') ?>" class="badge-tag badge-verified" style="text-decoration:none;">
                        <i class="fas fa-database"></i> Source: neva.gov.in
                    </a>
                    <a href="<?= get_site_url('elections#mlc-directory') ?>" class="section-link">
                        Full 231 MLC Directory <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php if (empty($councilMlcs)): ?>
                <div style="background:#FFFFFF; padding:30px 20px; border-radius:var(--radius-lg); text-align:center; border:1px dashed var(--border-color);">
                    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:12px;">No Legislative Council (MLC) records indexed for <?= e($selectedStateName) ?> yet. Currently indexed: Uttar Pradesh (99), Bihar (75), Andhra Pradesh (57).</p>
                    <a href="<?= get_site_url('elections#mlc-directory') ?>" class="btn-primary-tiranga" style="padding:7px 16px; font-size:0.84rem;">Browse All 231 MLCs</a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($councilMlcs as $mlcItem):
                        $mlcUrl = get_mlc_page_url((string)($mlcItem['slug'] ?? ''), (int)$mlcItem['id']);
                        $mlcPartyMeta = resolve_party_card_meta($pdo, $mlcItem['party_name'] ?? '');
                        $mlcBadge = strtoupper(get_mlc_state_slug_prefix((string)$mlcItem['state_code'], (string)$mlcItem['state'])) . ' MLC';
                    ?>
                        <div class="leader-card">
                            <div class="leader-card-cover" style="height:56px; background:linear-gradient(135deg, #5B21B6, #0A192F);">
                                <div style="position:absolute; top:10px; right:10px;">
                                    <span class="cat-pill bg-purple"><?= e($mlcBadge) ?></span>
                                </div>
                            </div>
                            <div class="leader-card-body">
                                <div class="leader-avatar-wrapper" style="display:flex; align-items:center; justify-content:center; background:var(--navy-light); color:var(--navy-main);">
                                    <?php if (!empty($mlcItem['photo_url'])): ?>
                                        <img src="<?= e($mlcItem['photo_url']) ?>" alt="<?= e($mlcItem['member_name']) ?>" loading="lazy"
                                             onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                        <span style="display:none; width:100%; height:100%; align-items:center; justify-content:center; font-size:1.2rem; color:var(--navy-main);">
                                            <i class="fas fa-scroll"></i>
                                        </span>
                                    <?php else: ?>
                                        <span style="display:flex; width:100%; height:100%; align-items:center; justify-content:center; font-size:1.2rem; color:var(--navy-main);">
                                            <i class="fas fa-scroll"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="leader-header-info">
                                    <h3 class="leader-name" style="margin:0;">
                                        <a href="<?= e($mlcUrl) ?>" style="color:inherit; text-decoration:none;"><?= e($mlcItem['member_name']) ?></a>
                                    </h3>
                                    <div class="leader-designation"><?= e($mlcItem['role_designation'] ?: 'Member of Legislative Council') ?></div>
                                </div>
                                <div class="leader-panchayat">
                                    <i class="fas fa-map-pin" style="color:var(--saffron-main);"></i>
                                    <strong><?= e($mlcItem['constituency']) ?></strong>, <?= e($mlcItem['state']) ?>
                                </div>
                                <?php if ($mlcPartyMeta): ?>
                                    <div style="margin-top:8px;"><?= render_party_chip_html($mlcPartyMeta) ?></div>
                                <?php endif; ?>
                                <div class="leader-card-footer" style="margin-top:auto; padding-top:12px;">
                                    <a href="<?= e($mlcUrl) ?>" class="btn-profile-view">
                                        View MLC Profile <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i>
                                    </a>
                                    <a href="<?= get_site_url('studio?mlc_id=' . (int)$mlcItem['id']) ?>" class="btn-profile-view" style="flex:unset; padding:8px 12px;"><i class="fas fa-paint-brush" style="color:var(--saffron-main);"></i> Poster</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($isMpView && (!empty($parliamentMps) || in_array($selectedCategory, ['mp', 'mp-lok-sabha', 'mp-rajya-sabha'], true))): ?>
        <section style="margin-top:<?= empty($leaders) ? '0' : '34px' ?>;">
            <div class="section-header" style="flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 class="section-title">
                        <i class="fas fa-landmark"></i>
                        <?php if ($selectedCategory === 'mp-lok-sabha'): ?>
                            MP (Lok Sabha) — 18th Lok Sabha
                        <?php elseif ($selectedCategory === 'mp-rajya-sabha'): ?>
                            MP (Rajya Sabha) — Upper House
                        <?php else: ?>
                            Members of Parliament (Lok Sabha &amp; Rajya Sabha)
                        <?php endif; ?>
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:2px;">
                        Parliamentary Representatives (<code>LS-18</code> &amp; Rajya Sabha) for <?= e($selectedStateName) ?> • Showing <strong><?= count($parliamentMps) ?></strong> MPs
                    </p>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a href="https://sansad.in/" target="_blank" rel="noopener" class="badge-tag badge-verified" style="text-decoration:none;">
                        <i class="fas fa-link"></i> sansad.in
                    </a>
                    <a href="<?= get_site_url('source#source-sansad') ?>" class="badge-tag badge-unverified" style="text-decoration:none;">
                        <i class="fas fa-database"></i> View All Sources
                    </a>
                    <a href="<?= get_site_url('elections?' . http_build_query(array_filter(['mp_type' => $mpHouseFilter, 'mp_state' => $selectedState, 'mp_q' => $searchQuery], fn($v) => $v !== '')) . '#mp-directory') ?>" class="section-link">
                        Full 789 MP Directory <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- House Toggle Pills -->
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                <?php
                $houseTabs = [
                    ['cat' => 'mp', 'mp_type' => '', 'label' => 'All Houses (LS + RS)'],
                    ['cat' => 'mp-lok-sabha', 'mp_type' => 'ls', 'label' => 'MP (Lok Sabha)'],
                    ['cat' => 'mp-rajya-sabha', 'mp_type' => 'rs', 'label' => 'MP (Rajya Sabha)'],
                ];
                foreach ($houseTabs as $hTab):
                    $hActive = ($hTab['mp_type'] === '' && $mpHouseFilter === '') || ($hTab['mp_type'] !== '' && $mpHouseFilter === $hTab['mp_type']);
                    $hCatTarget = ($selectedCategory === 'all') ? 'all' : $hTab['cat'];
                    $hParams = http_build_query(array_filter([
                        'cat' => $hCatTarget,
                        'mp_type' => $hTab['mp_type'],
                        'state_code' => $selectedState,
                        'district_code' => $selectedDistrict,
                        'block_code' => $selectedBlock,
                        'q' => $searchQuery
                    ], fn($v) => $v !== '' && $v !== null));
                ?>
                    <a href="<?= get_site_url('leaders?' . $hParams) ?>"
                       style="padding:5px 12px; border-radius:var(--radius-full); font-size:0.8rem; font-weight:700; border:1px solid <?= $hActive ? 'var(--green-main)' : 'var(--border-color)' ?>; background:<?= $hActive ? 'var(--green-main)' : '#FFFFFF' ?>; color:<?= $hActive ? '#FFFFFF' : 'var(--text-secondary)' ?>;">
                        <?= e($hTab['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($parliamentMps)): ?>
                <div style="background:#FFFFFF; padding:32px 20px; border-radius:var(--radius-lg); text-align:center; border:1px dashed var(--border-color);">
                    <i class="fas fa-landmark" style="font-size:2.2rem; color:var(--text-muted); margin-bottom:10px;"></i>
                    <h3 style="font-size:1.05rem; color:var(--navy-main);">No MPs matched for the selected State / House filter</h3>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:4px;">Some Union Territories do not have Rajya Sabha seats, and Nominated RS members sit nationally.</p>
                    <a href="<?= get_site_url('elections#mp-directory') ?>" class="btn-primary-tiranga" style="margin-top:12px; padding:7px 16px; font-size:0.84rem;">
                        Browse All 789 MPs (Including Nominated)
                    </a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($parliamentMps as $mp):
                        $isRs = $mp['type'] === 'rs';
                        $isNominated = $isRs && empty($mp['election']);
                        $houseBadge = !$isRs
                            ? strtoupper($mp['election'] ?: 'LS-18')
                            : ($mp['election'] ?: 'RS Nominated');
                        $mpUrl = get_mp_page_url((string)($mp['slug'] ?? ''), (int)$mp['id']);
                    ?>
                        <div class="leader-card">
                            <div class="leader-card-cover" style="height:64px; background:<?= $isRs ? 'linear-gradient(135deg, #046A38, #0A192F)' : 'var(--navy-gradient)' ?>;"></div>
                            <div class="leader-card-body">
                                <div class="leader-avatar-wrapper" style="display:flex; align-items:center; justify-content:center; background:var(--navy-light); color:var(--navy-main);">
                                    <?php if (!empty($mp['photo_url'])): ?>
                                        <img src="<?= e($mp['photo_url']) ?>" alt="<?= e($mp['member_name']) ?>" loading="lazy"
                                             onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                        <span style="display:none; width:100%; height:100%; align-items:center; justify-content:center; font-size:1.3rem; color:var(--navy-main);">
                                            <i class="fas fa-landmark"></i>
                                        </span>
                                    <?php else: ?>
                                        <span style="display:flex; width:100%; height:100%; align-items:center; justify-content:center; font-size:1.3rem; color:var(--navy-main);">
                                            <i class="fas fa-landmark"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="leader-header-info">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:6px;">
                                        <h3 class="leader-name" style="margin:0;">
                                            <a href="<?= e($mpUrl) ?>" style="color:inherit; text-decoration:none;"><?= e($mp['member_name']) ?></a>
                                        </h3>
                                        <span class="badge-tag <?= $mp['membership_status'] === 'Sitting' ? 'badge-elected' : 'badge-unverified' ?>" style="flex-shrink:0;">
                                            <?= e($mp['membership_status']) ?>
                                        </span>
                                    </div>
                                    <div class="leader-designation" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-top:3px;">
                                        <span class="cat-pill <?= $isRs ? ($isNominated ? 'bg-purple' : 'bg-emerald') : 'bg-rose' ?>"><?= e($houseBadge) ?></span>
                                        <span><?= $isRs ? 'MP (Rajya Sabha)' : 'MP (Lok Sabha)' ?></span>
                                    </div>
                                </div>

                                <div class="leader-panchayat">
                                    <i class="fas fa-map-pin" style="color:var(--saffron-main);"></i>
                                    <?= e($mp['constituency']) ?><?= !$isRs ? ', ' . e($mp['state']) : '' ?>
                                </div>
                                <div style="font-size:0.82rem; color:var(--text-muted); margin-top:4px;">
                                    <i class="fas fa-flag" style="color:var(--green-main);"></i> <?= e($mp['party_name']) ?>
                                </div>
                                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px; display:flex; gap:10px; flex-wrap:wrap;">
                                    <?php if ($isRs): ?>
                                        <span><i class="fas fa-calendar-alt" style="color:var(--navy-accent);"></i> Term: <strong><?= e($mp['term_period'] ?: 'Rajya Sabha') ?></strong></span>
                                        <?php if ($mp['total_terms'] !== null): ?>
                                            <span>• Terms: <strong><?= (int)$mp['total_terms'] ?></strong></span>
                                        <?php endif; ?>
                                        <?php if ($mp['age'] !== null): ?>
                                            <span>• Age: <strong><?= (int)$mp['age'] ?></strong></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span><i class="fas fa-history" style="color:var(--navy-accent);"></i> Lok Sabha Terms: <strong><?= e($mp['lok_sabha_terms']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                                <div class="leader-card-footer" style="margin-top:auto; padding-top:12px;">
                                    <a href="<?= e($mpUrl) ?>" class="btn-profile-view">
                                        View MP Profile <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i>
                                    </a>
                                    <a href="<?= get_site_url('studio?mp_id=' . (int)$mp['id']) ?>" class="btn-profile-view" style="flex:unset; padding:8px 12px;" title="Create Greeting Poster">
                                        <i class="fas fa-paint-brush" style="color:var(--saffron-main);"></i> Poster
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (!empty($registeredPoliticians)): ?>
        <!-- Registered Politicians & Public Community Leaders (`users` table) -->
        <section style="margin-bottom:34px;">
            <div class="section-header" style="flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 class="section-title">
                        <i class="fas fa-user-check"></i> Registered Politicians &amp; Public Representatives
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:2px;">
                        OTP-verified member cards with privacy-masked mobile numbers and email IDs
                    </p>
                </div>
                <a href="<?= get_site_url('register?type=politician') ?>" class="btn-green-tiranga" style="padding:7px 14px; font-size:0.8rem;">
                    <i class="fas fa-user-plus"></i> Register as Politician
                </a>
            </div>
            <div class="cards-grid">
                <?php foreach ($registeredPoliticians as $rp):
                    $rpId = (int)$rp['id'];
                    $rpName = (string)($rp['full_name'] ?: $rp['name']);
                    $rpUrl = get_user_profile_url((string)($rp['username_handle'] ?? ''), $rpId);
                    $rpLoc = implode(', ', array_filter([trim((string)($rp['block_name'] ?? '')), trim((string)($rp['district'] ?? '')), trim((string)($rp['state_name'] ?? ''))]));
                    $rpMaskedMob = (($rp['mobile_visibility'] ?? 'masked') !== 'private') ? mask_phone_number((string)($rp['mobile'] ?? '')) : '';
                    $rpMaskedEmail = (($rp['email_visibility'] ?? 'masked') !== 'private' && !empty($rp['email']) && filter_var($rp['email'], FILTER_VALIDATE_EMAIL)) ? mask_email_address((string)$rp['email']) : '';
                    $rpUnlocked = !empty($unlockedTodayMap['user:' . $rpId]);
                ?>
                    <div class="leader-card">
                        <div class="leader-card-cover" style="height:56px;">
                            <div style="position:absolute; top:10px; right:10px;">
                                <span class="cat-pill bg-amber"><?= e($rp['leader_type_name'] ?: 'Politician') ?></span>
                            </div>
                        </div>
                        <div class="leader-card-body">
                            <div class="leader-avatar-wrapper">
                                <img src="<?= e(get_user_avatar_url($rp['profile_photo'] ?? null)) ?>" alt="<?= e($rpName) ?>" loading="lazy">
                            </div>
                            <div class="leader-header-info">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:6px;">
                                    <h3 class="leader-name" style="margin:0;">
                                        <a href="<?= e($rpUrl) ?>" style="color:inherit; text-decoration:none;"><?= e($rpName) ?></a>
                                    </h3>
                                    <span class="badge-tag badge-elected"><i class="fas fa-check-circle"></i> Verified</span>
                                </div>
                                <div class="leader-designation"><?= e($rp['designation'] ?: ($rp['leader_type_name'] ?: 'Public Representative')) ?></div>
                            </div>
                            <?php if ($rpLoc !== '' || !empty($rp['constituency'])): ?>
                                <div class="leader-panchayat">
                                    <i class="fas fa-map-pin" style="color:var(--saffron-main);"></i>
                                    <span><strong><?= e($rp['constituency'] ?: $rpLoc) ?></strong><?= !empty($rp['constituency']) && $rpLoc !== '' ? ' • ' . e($rpLoc) : '' ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($rp['party_name'])): ?>
                                <div style="font-size:0.8rem; color:var(--text-muted); margin-top:4px;">
                                    <i class="fas fa-flag" style="color:var(--green-main);"></i> <?= e($rp['party_name']) ?>
                                </div>
                            <?php endif; ?>
                            <div style="display:flex; flex-direction:column; gap:6px; margin-top:10px;">
                                <?php if ($rpMaskedMob !== ''):
                                    echo render_contact_reveal_trigger('user', $rpId, 'mobile', $rpMaskedMob, $rpName, [
                                        'variant' => 'pill',
                                        'icon' => 'fas fa-mobile-screen-button',
                                        'unlocked_today' => $rpUnlocked,
                                    ]);
                                endif; ?>
                                <?php if ($rpMaskedEmail !== ''):
                                    echo render_contact_reveal_trigger('user', $rpId, 'email', $rpMaskedEmail, $rpName, [
                                        'variant' => 'pill',
                                        'icon' => 'fas fa-envelope',
                                        'unlocked_today' => $rpUnlocked,
                                    ]);
                                endif; ?>
                            </div>
                            <div class="leader-card-footer" style="margin-top:auto; padding-top:12px;">
                                <a href="<?= e($rpUrl) ?>" class="btn-profile-view">
                                    View Profile Card <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($selectedCategory === 'political-party-office' || ($selectedCategory === 'all' && !empty($partyOffices))): ?>
        <!-- Group 2: Place -> Political Party Offices (`political_party`) -->
        <section style="margin-top:<?= ($isPartyOfficeOnlyView ? '0' : '34px') ?>;">
            <div class="section-header" style="flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 class="section-title">
                        <i class="fas fa-flag"></i> Political Party Offices (Place)
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:2px;">
                        Verified active ECI National, State &amp; Registered Party HQ Offices for All India &amp; <?= e($selectedStateName) ?> • Showing <strong><?= count($partyOffices) ?></strong> of <strong><?= number_format($partyOfficesTotal) ?></strong> active offices
                    </p>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <span class="cat-pill bg-amber">Place</span>
                    <a href="<?= get_site_url('source#source-eci') ?>" class="badge-tag badge-verified" style="text-decoration:none;">
                        <i class="fas fa-database"></i> Source: eci.gov.in
                    </a>
                    <a href="<?= get_site_url('parties?' . http_build_query(array_filter(['state_code' => $selectedState, 'q' => $searchQuery], fn($v) => $v !== ''))) ?>" class="section-link">
                        Full 3,445 ECI Party Directory <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($partyOffices)): ?>
                <div style="background:#FFFFFF; padding:32px 20px; border-radius:var(--radius-lg); text-align:center; border:1px dashed var(--border-color);">
                    <i class="fas fa-flag" style="font-size:2.2rem; color:var(--text-muted); margin-bottom:10px;"></i>
                    <h3 style="font-size:1.05rem; color:var(--navy-main);">No active Political Party Offices matched your search</h3>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin-top:4px;">Browse Inactive or Delisted ECI RUPP parties or clear your keyword search in the Parties Directory.</p>
                    <a href="<?= get_site_url('parties') ?>" class="btn-primary-tiranga" style="margin-top:12px; padding:7px 16px; font-size:0.84rem;">
                        Open Full Parties Directory
                    </a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($partyOffices as $po):
                        $poType = trim((string)($po['type'] ?? 'Registered'));
                        $poPillClass = match (strtolower($poType)) {
                            'national' => 'bg-rose',
                            'state' => 'bg-indigo',
                            default => 'bg-amber',
                        };
                        $poName = clean_party_display_name($po['name']);
                        $poNameHi = clean_party_display_text($po['name_hi'] ?? '');
                        $poAddr = clean_party_display_text($po['address'] ?? '');
                        $poAddrHi = clean_party_display_text($po['address_hi'] ?? '');
                        $poSym = get_party_symbol_image($po['symbol'] ?? '');
                        $poPartyUrl = get_party_page_url((string)($po['slug'] ?? ''), (int)$po['id']);
                    ?>
                        <div class="leader-card">
                            <div class="leader-card-cover" style="height:56px;">
                                <div style="position:absolute; top:10px; right:10px; display:flex; gap:6px;">
                                    <span class="cat-pill <?= $poPillClass ?>"><?= e($poType) ?> Party</span>
                                </div>
                            </div>
                            <div class="leader-card-body" style="padding-top:14px;">
                                <div style="display:flex; gap:10px; align-items:flex-start;">
                                    <?php if ($poSym && !empty($poSym['url'])): ?>
                                        <img src="<?= e($poSym['url']) ?>" alt="<?= e($poSym['label']) ?>" loading="lazy"
                                             style="width:42px; height:42px; object-fit:contain; border:1px solid var(--border-color); border-radius:8px; background:#FFFFFF; padding:4px; flex-shrink:0;">
                                    <?php endif; ?>
                                    <div style="flex:1; min-width:0;">
                                        <h3 class="leader-name" style="margin:0; font-size:1rem;">
                                            <a href="<?= e($poPartyUrl) ?>" style="color:var(--navy-main); text-decoration:none;"><?= e($poName) ?></a>
                                        </h3>
                                        <?php if ($poNameHi !== ''): ?>
                                            <div style="font-size:0.84rem; color:var(--green-main); font-weight:700; margin-top:2px; font-family:'Hind', sans-serif;">
                                                <?= e($poNameHi) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div style="font-size:0.8rem; color:var(--text-muted); margin-top:8px; display:flex; gap:10px; flex-wrap:wrap;">
                                    <span><i class="fas fa-map-pin" style="color:var(--saffron-main);"></i> <?= strcasecmp($poType, 'National') === 0 ? 'All India HQ' : e($po['state_display']) ?></span>
                                    <?php if ($poSym): ?>
                                        <span><i class="fas fa-stamp" style="color:var(--navy-accent);"></i> Symbol: <strong><?= e($poSym['label']) ?></strong></span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($poAddr !== ''): ?>
                                    <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:8px; line-height:1.4;">
                                        <i class="fas fa-location-dot" style="color:var(--navy-main);"></i> <?= e($poAddr) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($poAddrHi !== ''): ?>
                                    <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px; line-height:1.4; font-family:'Hind', sans-serif;">
                                        <?= e($poAddrHi) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="leader-card-footer" style="margin-top:auto; padding-top:12px;">
                                    <a href="<?= e($poPartyUrl) ?>" class="btn-profile-view">
                                        Open Party Page <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Section: 25 Canonical Representative Taxonomy Types — Roles, Works & Statutory Functions -->
    <section id="leader-types-guide" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); padding:24px; margin-bottom:28px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <div>
                <h2 class="section-title" style="font-size:1.35rem; color:var(--navy-main);">
                    <i class="fas fa-book-open" style="color:var(--saffron-main);"></i> 25 Representative Taxonomy Types — Roles, Works &amp; Statutory Functions
                </h2>
                <p style="font-size:0.86rem; color:var(--text-muted); margin-top:3px;">
                    Comprehensive constitutional and statutory definition of all 25 representative types in India across Union Parliament, State Legislature, Panchayati Raj 3-Tier System, Gram Kachehri, and Urban Local Bodies.
                </p>
            </div>
            <a href="#party-leaders-guide" class="btn-green-tiranga" style="padding:7px 14px; font-size:0.82rem;">
                <i class="fas fa-arrow-down"></i> Political Party Leadership &amp; Wings
            </a>
        </div>

        <?php
        $taxonomyClusters = [
            [
                'cluster_title' => 'Parliament of India & Union Government',
                'cluster_title_hi' => 'भारतीय संसद एवं संघीय सरकार',
                'cluster_badge' => 'Union Tier',
                'cluster_color' => 'var(--saffron-main)',
                'types' => [
                    [
                        'slug' => 'minister-central',
                        'name' => 'Minister (Central)',
                        'name_hi' => 'केन्द्रीय मंत्री (संघीय मंत्रिमंडल)',
                        'icon' => 'fa-crown',
                        'tier' => 'Parliament & Union Executive',
                        'authority' => 'Articles 74 & 75, Constitution of India',
                        'work' => 'Formulating national policies, administering union ministries (Railways, Defense, Finance, Education, Health, Rural Development), steering central infrastructure schemes across all States & UTs.',
                        'functions' => 'Executive head of Union Ministry, piloting government legislation in Lok Sabha & Rajya Sabha, answering parliamentary questions, collective cabinet decision-making, inter-state governance coordination.',
                    ],
                    [
                        'slug' => 'mp-lok-sabha',
                        'name' => 'MP (Lok Sabha)',
                        'name_hi' => 'सांसद (लोकसभा - प्रत्यक्ष निर्वाचित)',
                        'icon' => 'fa-landmark',
                        'tier' => 'Union Legislature (House of the People)',
                        'authority' => 'Article 81, Constitution of India',
                        'work' => 'Enacting union legislation, approving national budget, addressing constituent grievances, allocating MPLADS funds (₹5 Crore/year), chairing District Development Coordination & Monitoring Committee (DISHA).',
                        'functions' => 'Voting on national bills, Question Hour & Zero Hour scrutiny, monitoring central schemes (PMGSY, Jal Jeevan Mission, MGNREGA), participating in Parliamentary Standing Committees.',
                    ],
                    [
                        'slug' => 'mp-rajya-sabha',
                        'name' => 'MP (Rajya Sabha)',
                        'name_hi' => 'सांसद (राज्यसभा - राज्यों की परिषद)',
                        'icon' => 'fa-landmark',
                        'tier' => 'Union Legislature (Council of States)',
                        'authority' => 'Article 80, Constitution of India',
                        'work' => 'Scrutinizing legislation from state and federal perspectives, reviewing constitutional amendments, allocating MPLADS funds across any district in home state.',
                        'functions' => 'Permanent house legislative duties, voting on constitutional amendment and non-financial bills, standing committee inquiries, presidential/vice-presidential elections voting.',
                    ],
                ],
            ],
            [
                'cluster_title' => 'State Legislature & State Executive',
                'cluster_title_hi' => 'राज्य विधायिका एवं राज्य कार्यपालिका',
                'cluster_badge' => 'State Tier',
                'cluster_color' => 'var(--navy-accent)',
                'types' => [
                    [
                        'slug' => 'minister-state',
                        'name' => 'Minister (State)',
                        'name_hi' => 'राज्य सरकार के मंत्री (राज्य मंत्रिमंडल)',
                        'icon' => 'fa-award',
                        'tier' => 'State Executive (Council of Ministers)',
                        'authority' => 'Articles 163 & 164, Constitution of India',
                        'work' => 'Formulating state policies, departmental administration (Home, Revenue, Agriculture, Health, Road Construction, Panchayati Raj), rolling out state-sponsored welfare programs.',
                        'functions' => 'Answering questions in Vidhan Sabha & Vidhan Parishad, departmental approvals, Cabinet decision-making, issuing state Government Orders (GOs).',
                    ],
                    [
                        'slug' => 'mla',
                        'name' => 'MLA',
                        'name_hi' => 'विधायक (विधानसभा सदस्य)',
                        'icon' => 'fa-building-columns',
                        'tier' => 'State Legislative Assembly (Vidhan Sabha)',
                        'authority' => 'Articles 168 & 170, Constitution of India',
                        'work' => 'Enacting state laws, approving state annual budget, raising constituency public issues (zero hour/calling attention), allocating MLALADS development funds (₹3 to ₹4 Crore/year).',
                        'functions' => 'Voting on state legislation, legislative committee inquiries (PAC, Estimates, Petitions), citizen grievance redressal, administrative oversight.',
                    ],
                    [
                        'slug' => 'mlc',
                        'name' => 'MLC',
                        'name_hi' => 'विधान पार्षद (विधान परिषद सदस्य)',
                        'icon' => 'fa-scroll',
                        'tier' => 'State Legislative Council (Vidhan Parishad)',
                        'authority' => 'Article 171, Constitution of India (in 6 States: UP, BR, AP, MH, KA, TG)',
                        'work' => 'Reviewing and refining state legislation passed by Assembly, representing functional electorates (Teachers, Graduates, Local Authorities), allocating MLALADS development funds.',
                        'functions' => 'Legislative review, delaying and suggesting amendments to non-money bills, council committee oversight on executive policies.',
                    ],
                ],
            ],
            [
                'cluster_title' => 'Panchayati Raj 3-Tier Rural Local Governance',
                'cluster_title_hi' => 'त्रिस्तरीय पंचायती राज व्यवस्था (73वां संविधान संशोधन)',
                'cluster_badge' => 'Rural Governance Tier',
                'cluster_color' => 'var(--green-main)',
                'types' => [
                    [
                        'slug' => 'jila-parishad-adhyaksh',
                        'name' => 'Jila Parishad Adhyaksh',
                        'name_hi' => 'जिला परिषद अध्यक्ष (जिला पंचायत प्रधान)',
                        'icon' => 'fa-landmark-flag',
                        'tier' => 'District Tier (Panchayati Raj 3rd Tier)',
                        'authority' => 'Article 243C & State Panchayati Raj Acts',
                        'work' => 'Apex district rural development planning, inter-block road and bridge connectivity, supervising secondary schools and rural hospitals, presiding over Zila Parishad General Body.',
                        'functions' => 'Executive head of Zila Parishad, sanctioning multi-crore infrastructure projects (15th Finance Commission & SFC grants), coordinating with District Magistrate (DM) and DDC.',
                    ],
                    [
                        'slug' => 'jila-parishad-upadhyaksh',
                        'name' => 'Jila Parishad Upadhyaksh',
                        'name_hi' => 'जिला परिषद उपाध्यक्ष',
                        'icon' => 'fa-user-shield',
                        'tier' => 'District Tier (Zila Parishad)',
                        'authority' => 'State Panchayati Raj Acts',
                        'work' => 'Assisting Chairperson, presiding over district parishad sessions in absence of Adhyaksh, supervising standing committees on social justice and agriculture.',
                        'functions' => 'Officiating as Chairperson during vacancies/leave, inspecting district rural schemes across blocks, heading designated standing committees.',
                    ],
                    [
                        'slug' => 'jila-parishad-member',
                        'name' => 'Jila Parishad Member',
                        'name_hi' => 'जिला परिषद सदस्य (जिला पार्षद)',
                        'icon' => 'fa-people-group',
                        'tier' => 'District Tier (Territorial Ward ~50,000 population)',
                        'authority' => 'Article 243C, Constitution of India',
                        'work' => 'Proposing ward rural development works, inspecting ongoing civil works, approving annual district parishad budget, raising rural healthcare and water supply issues.',
                        'functions' => 'Electing Adhyaksh & Upadhyaksh, voting on resolutions in Zila Parishad general body, membership in standing committees, ward fund recommendation.',
                    ],
                    [
                        'slug' => 'pramukh',
                        'name' => 'Pramukh',
                        'name_hi' => 'प्रखंड प्रमुख (पंचायत समिति प्रधान)',
                        'icon' => 'fa-sitemap',
                        'tier' => 'Intermediate Block Tier (Panchayati Raj 2nd Tier)',
                        'authority' => 'Article 243C & State Panchayati Raj Acts',
                        'work' => 'Coordinating inter-panchayat schemes, block-level healthcare and irrigation works, supervising MGNREGA and PMAY-G schemes at block level.',
                        'functions' => 'Presiding over Panchayat Samiti meetings, liaison with Block Development Officer (BDO), approving block annual plan, allocating Samiti scheme grants.',
                    ],
                    [
                        'slug' => 'up-pramukh',
                        'name' => 'Up Pramukh',
                        'name_hi' => 'उप प्रमुख (पंचायत समिति उप प्रधान)',
                        'icon' => 'fa-user-plus',
                        'tier' => 'Intermediate Block Tier',
                        'authority' => 'State Panchayati Raj Acts',
                        'work' => 'Assisting Pramukh in block development governance, supervising social audit and education committees.',
                        'functions' => 'Officiating as Pramukh during absence, reviewing block development works, member of Standing Committees.',
                    ],
                    [
                        'slug' => 'panchayat-samiti-member',
                        'name' => 'Panchayat Samiti Member',
                        'name_hi' => 'पंचायत समिति सदस्य (BDC Member)',
                        'icon' => 'fa-users-gear',
                        'tier' => 'Intermediate Block Tier (Territorial Ward ~5,000 population)',
                        'authority' => 'Article 243C, Constitution of India',
                        'work' => 'Representing constituency interests at the block level, proposing rural road, drainage, and irrigation works, voting on block budgetary distributions.',
                        'functions' => 'Electing Pramukh and Up-Pramukh, voting on resolutions in Panchayat Samiti general meetings, inspecting block public works.',
                    ],
                    [
                        'slug' => 'mukhiya',
                        'name' => 'Mukhiya',
                        'name_hi' => 'ग्राम पंचायत मुखिया (प्रधान / सरपंच)',
                        'icon' => 'fa-user-check',
                        'tier' => 'Grassroots Village Tier (Panchayati Raj 1st Tier)',
                        'authority' => 'Article 243G, Constitution of India',
                        'work' => 'Comprehensive village development (rural roads, drainage, drinking water pipelines, street lighting, sanitation), implementing PMAY housing, pensions, and MGNREGA.',
                        'functions' => 'Executive head of Gram Panchayat, convening Gram Sabha and Gram Panchayat meetings, co-signing public expenditure with Panchayat Secretary, managing 15th FC and SFC public funds.',
                    ],
                    [
                        'slug' => 'up-mukhiya',
                        'name' => 'Up Mukhiya',
                        'name_hi' => 'उप मुखिया (ग्राम पंचायत उप प्रधान)',
                        'icon' => 'fa-user-plus',
                        'tier' => 'Grassroots Village Tier',
                        'authority' => 'State Panchayati Raj Acts',
                        'work' => 'Assisting Mukhiya, presiding over meetings in Mukhiya\'s absence, supervising village committee works.',
                        'functions' => 'Elected by and from amongst Ward Members, officiating as Mukhiya during absence or vacancy, inspecting village schemes.',
                    ],
                    [
                        'slug' => 'ward-member',
                        'name' => 'Ward Member',
                        'name_hi' => 'वार्ड सदस्य (ग्राम पंचायत वार्ड प्रतिनिधि)',
                        'icon' => 'fa-house-user',
                        'tier' => 'Grassroots Village Tier (Ward level ~500 population)',
                        'authority' => 'Article 243C & Ward Implementation & Management Rules',
                        'work' => 'Chairing Ward Implementation & Management Committee (WIMC), supervising drinking water pipelines, lane/drain paving (गली-नाली पक्कीकरण), identifying PMAY and ration card beneficiaries.',
                        'functions' => 'Voting member in Gram Panchayat meetings, signing off on ward completion certificates, convening Ward Sabha meetings.',
                    ],
                ],
            ],
            [
                'cluster_title' => 'Gram Kachehri — Grassroots Village Judiciary',
                'cluster_title_hi' => 'ग्राम कचहरी — ग्रामीण न्यायिक संस्था',
                'cluster_badge' => 'Judicial Tier',
                'cluster_color' => '#7C3AED',
                'types' => [
                    [
                        'slug' => 'sarpanch',
                        'name' => 'Sarpanch',
                        'name_hi' => 'सरपंच (ग्राम कचहरी मुख्य न्यायिक अधिकारी)',
                        'icon' => 'fa-gavel',
                        'tier' => 'Village Judicial Institution (Gram Kachehri)',
                        'authority' => 'State Panchayati Raj Acts (Section 90–120)',
                        'work' => 'Amicable dispute resolution, mediation in civil property disputes, petty criminal offences, boundary and livestock disputes without expensive court litigation.',
                        'functions' => 'Presiding judicial officer of Gram Kachehri, issuing summons, conducting conciliatory hearings with Panches, exercising summary civil and criminal dispute jurisdiction.',
                    ],
                    [
                        'slug' => 'up-sarpanch',
                        'name' => 'Up Sarpanch',
                        'name_hi' => 'उप सरपंच (ग्राम कचहरी उप न्यायाधीश)',
                        'icon' => 'fa-scale-unbalanced',
                        'tier' => 'Village Judicial Institution',
                        'authority' => 'State Panchayati Raj Acts',
                        'work' => 'Assisting Sarpanch in arbitration, record-keeping, case hearings, and mediation.',
                        'functions' => 'Elected by Panches, presiding over Gram Kachehri bench in the absence of Sarpanch.',
                    ],
                    [
                        'slug' => 'panch',
                        'name' => 'Panch',
                        'name_hi' => 'पंच (ग्राम कचहरी वार्ड पंच / मध्यस्थ)',
                        'icon' => 'fa-scale-balanced',
                        'tier' => 'Village Judicial Institution (Ward level)',
                        'authority' => 'State Panchayati Raj Acts',
                        'work' => 'Hearing local disputes, providing neutral testimony, facilitating peaceful community settlements.',
                        'functions' => 'Sitting on 5-member Kachehri benches, voting on arbitration awards, signing judicial compromise decrees.',
                    ],
                ],
            ],
            [
                'cluster_title' => 'Urban Local Bodies, Civic Leaders & Establishments',
                'cluster_title_hi' => 'शहरी स्थानीय निकाय, पूर्व प्रतिनिधि एवं दल कार्यालय (74वां संशोधन)',
                'cluster_badge' => 'Urban & Civic Tier',
                'cluster_color' => '#D97706',
                'types' => [
                    [
                        'slug' => 'chairman',
                        'name' => 'Chairman',
                        'name_hi' => 'मुख्य पार्षद / नगर निकाय अध्यक्ष (Mayor / Chairperson)',
                        'icon' => 'fa-user-tie',
                        'tier' => 'Urban Local Body (Nagar Parishad / Nagar Panchayat)',
                        'authority' => '74th Constitutional Amendment & State Municipal Acts',
                        'work' => 'Urban civic amenities, city road and drainage planning, street lighting, drinking water supply, building permissions, property tax administration.',
                        'functions' => 'Political head of municipal body, presiding over Board meetings, sanctioning municipal contracts, working alongside Executive Officer (EO) / Municipal Commissioner.',
                    ],
                    [
                        'slug' => 'vice-chairman',
                        'name' => 'Vice Chairman',
                        'name_hi' => 'उप मुख्य पार्षद / नगर निकाय उपाध्यक्ष',
                        'icon' => 'fa-user-tie',
                        'tier' => 'Urban Local Body',
                        'authority' => 'State Municipal Acts',
                        'work' => 'Assisting Chairman in civic municipal governance, chairing ward grievance committees, overseeing sanitation and town vending zones.',
                        'functions' => 'Acting as Chairperson during vacancies, coordinating ward councillor representations, municipal standing committee leadership.',
                    ],
                    [
                        'slug' => 'nagar-nigam-ward',
                        'name' => 'Nagar Nigam Ward',
                        'name_hi' => 'नगर निगम वार्ड पार्षद (Municipal Corporation Councillor)',
                        'icon' => 'fa-city',
                        'tier' => 'Major Metropolitan / City Tier (Nagar Nigam)',
                        'authority' => '74th Constitutional Amendment & Municipal Corporation Acts',
                        'work' => 'City ward sanitation, municipal waste management, stormwater drains, parks, streetlights, building plan compliance.',
                        'functions' => 'Voting member of Corporation Council, debating municipal budgets, electing Mayor / Deputy Mayor, addressing civic emergencies.',
                    ],
                    [
                        'slug' => 'nagar-parishad-ward',
                        'name' => 'Nagar Parishad Ward',
                        'name_hi' => 'नगर परिषद वार्ड पार्षद (Municipal Council Ward Councillor)',
                        'icon' => 'fa-city',
                        'tier' => 'Medium City / Municipal Council',
                        'authority' => 'State Municipal Acts',
                        'work' => 'Ward road carpeting, drainage desilting, drinking water tankers, vending zone regulation, street illumination.',
                        'functions' => 'Voting in municipal council sessions, approving ward civil works, representing ward residents in town planning.',
                    ],
                    [
                        'slug' => 'nagar-panchayat-ward',
                        'name' => 'Nagar Panchayat Ward',
                        'name_hi' => 'नगर पंचायत वार्ड पार्षद (Town Panchayat Ward Councillor)',
                        'icon' => 'fa-building',
                        'tier' => 'Transitional Rural-Urban Town (Nagar Panchayat)',
                        'authority' => 'State Municipal Acts',
                        'work' => 'Transition town civic infrastructure, public sanitation, market cleanliness, civic certificates issuance.',
                        'functions' => 'Formulating town development plans, monitoring ward public contracts, participating in monthly board meetings.',
                    ],
                    [
                        'slug' => 'ex-politician',
                        'name' => 'Ex-Politician',
                        'name_hi' => 'पूर्व जनप्रतिनिधि (Senior Statesperson / Former Representative)',
                        'icon' => 'fa-clock-rotate-left',
                        'tier' => 'Advisory & Civic Leadership',
                        'authority' => 'Civic Convention & Former Constitutional Tenure',
                        'work' => 'Guiding community initiatives, mentoring emerging leaders, public policy advocacy, participating in civil society dialogues.',
                        'functions' => 'Senior advisory status, civic mediation, historic institutional knowledge contribution to public issues.',
                    ],
                    [
                        'slug' => 'political-party-office',
                        'name' => 'Political Party Office',
                        'name_hi' => 'राजनीतिक दल कार्यालय (Party HQ & Field Establishments)',
                        'icon' => 'fa-flag',
                        'tier' => 'Party Establishment & Citizen Node (Place Category)',
                        'authority' => 'Section 29A, Representation of the People Act, 1951',
                        'work' => 'Citizen grievance intake, party membership drives, press briefings, election campaign nerve center, worker training camps.',
                        'functions' => 'Official contact node for Election Commission communications, submission of party declarations, booth management coordination.',
                    ],
                ],
            ],
        ];
        ?>

        <div style="display:flex; flex-direction:column; gap:22px;">
            <?php foreach ($taxonomyClusters as $cl): ?>
                <div style="border:1px solid var(--border-color); border-radius:var(--radius-md); overflow:hidden;">
                    <div style="background:var(--white-surface); border-bottom:1px solid var(--border-color); border-left:5px solid <?= e($cl['cluster_color']) ?>; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                        <div>
                            <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin:0;">
                                <?= e($cl['cluster_title']) ?>
                            </h3>
                            <div style="font-size:0.82rem; color:var(--text-muted); font-family:'Hind', sans-serif; font-weight:600; margin-top:2px;">
                                <?= e($cl['cluster_title_hi']) ?>
                            </div>
                        </div>
                        <span class="badge-tag badge-verified" style="background:#FFFFFF; font-size:0.75rem;">
                            <?= e($cl['cluster_badge']) ?> (<?= count($cl['types']) ?> Types)
                        </span>
                    </div>

                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:14px; padding:16px; background:#FAFAFA;">
                        <?php foreach ($cl['types'] as $tp): ?>
                            <div style="background:#FFFFFF; border:1px solid var(--border-light); border-radius:var(--radius-md); padding:14px; box-shadow:var(--shadow-sm); display:flex; flex-direction:column; justify-content:space-between;">
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:8px;">
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <div style="width:34px; height:34px; border-radius:8px; background:var(--navy-light); color:var(--navy-main); display:flex; align-items:center; justify-content:center; font-size:0.95rem; flex-shrink:0;">
                                                <i class="fas <?= e($tp['icon']) ?>"></i>
                                            </div>
                                            <div>
                                                <h4 style="font-size:0.95rem; font-weight:800; color:var(--navy-main); margin:0; line-height:1.25;">
                                                    <?= e($tp['name']) ?>
                                                </h4>
                                                <div style="font-size:0.78rem; color:var(--green-dark); font-family:'Hind', sans-serif; font-weight:700;">
                                                    <?= e($tp['name_hi']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="cat-pill bg-blue" style="font-size:0.7rem; flex-shrink:0;">
                                            <?= e($tp['tier']) ?>
                                        </span>
                                    </div>

                                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; margin-bottom:6px;">
                                        <i class="fas fa-scale-balanced" style="color:var(--saffron-main);"></i> Statutory Authority: <?= e($tp['authority']) ?>
                                    </div>

                                    <div style="background:var(--white-surface); border:1px solid var(--border-light); border-radius:var(--radius-sm); padding:8px 10px; margin-bottom:8px; font-size:0.8rem; line-height:1.45;">
                                        <div style="font-weight:800; color:var(--navy-main); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.03em;">
                                            <i class="fas fa-briefcase" style="color:var(--green-main);"></i> Responsible Work (मुख्य कार्यक्षेत्र):
                                        </div>
                                        <div style="color:var(--text-secondary); margin-top:2px;">
                                            <?= e($tp['work']) ?>
                                        </div>
                                    </div>

                                    <div style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:var(--radius-sm); padding:8px 10px; font-size:0.8rem; line-height:1.45;">
                                        <div style="font-weight:800; color:#92400E; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.03em;">
                                            <i class="fas fa-certificate" style="color:#D97706;"></i> Statutory Functions &amp; Powers (अधिकार एवं कर्तव्य):
                                        </div>
                                        <div style="color:#78350F; margin-top:2px;">
                                            <?= e($tp['functions']) ?>
                                        </div>
                                    </div>
                                </div>

                                <div style="margin-top:12px; padding-top:10px; border-top:1px solid var(--border-light); display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-size:0.72rem; color:var(--text-muted); font-family:monospace;">
                                        cat=<?= e($tp['slug']) ?>
                                    </span>
                                    <a href="<?= get_site_url('leaders?cat=' . urlencode($tp['slug'])) ?>" class="btn-profile-view" style="flex:unset; padding:5px 12px; font-size:0.76rem;">
                                        Filter in Directory <i class="fas fa-arrow-right" style="font-size:0.68rem;"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Section: Political Party Leadership Hierarchy, Morchas & Departments (BJP & Congress Rosters) -->
    <section id="party-leaders-guide" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--navy-main); padding:24px; margin-bottom:30px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <div>
                <h2 class="section-title" style="font-size:1.35rem; color:var(--navy-main);">
                    <i class="fas fa-sitemap" style="color:var(--navy-accent);"></i> Political Party Leadership Hierarchy, Morchas &amp; Departments
                </h2>
                <p style="font-size:0.86rem; color:var(--text-muted); margin-top:3px;">
                    Organizational structure of recognized political parties registered under <strong>Section 29A of the Representation of the People Act, 1951</strong>, featuring functional wings (Yuva, Mahila, Kisan, Vidhi, Vyavasayik) and live leadership lists from the <strong>Bharatiya Janata Party (BJP)</strong> and <strong>Indian National Congress (INC)</strong>.
                </p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <a href="<?= get_site_url('assets/docs/the-representation-of-the-people-act-1951.pdf') ?>" target="_blank" download class="btn-profile-view" style="padding:7px 14px; font-size:0.82rem; border:1px solid #FECACA; background:#FEF2F2; color:#991B1B;">
                    <i class="fas fa-file-pdf" style="color:#DC2626;"></i> RPA 1951 Act (PDF)
                </a>
                <a href="<?= get_site_url('parties') ?>" class="btn-primary-tiranga" style="padding:7px 14px; font-size:0.82rem; background:var(--saffron-main); border-color:var(--saffron-main); color:#FFFFFF;">
                    <i class="fas fa-flag"></i> All Political Parties
                </a>
                <a href="<?= get_site_url('parties#eci-party-registration') ?>" class="btn-profile-view" style="padding:7px 14px; font-size:0.82rem; border:1px solid var(--border-color); background:#FFFFFF; color:var(--navy-main);">
                    <i class="fas fa-file-contract"></i> ECI Registration (Sec 29A)
                </a>
            </div>
        </div>

        <!-- 4-Tier Leadership Hierarchy Strip -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-layer-group" style="color:var(--green-main);"></i> 4 Tiers of Political Party Leadership
        </h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:12px; margin-bottom:24px;">
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid var(--saffron-main); border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:var(--saffron-main); letter-spacing:0.04em;">Tier 1: Apex Leadership</div>
                <div style="font-size:1.02rem; font-weight:800; color:var(--navy-main); margin-top:3px;">Party National President</div>
                <div style="font-size:0.78rem; color:var(--green-dark); font-family:'Hind', sans-serif; font-weight:700;">राष्ट्रीय अध्यक्ष (Party President)</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:6px; line-height:1.45;">
                    Statutory registered leader under Section 29A, RPA 1951. Presides over the National Working Committee / Executive, authorizes election symbols (Form A &amp; B), and appoints national office bearers and state in-charges.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid var(--navy-accent); border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:var(--navy-accent); letter-spacing:0.04em;">Tier 2: State / Provincial</div>
                <div style="font-size:1.02rem; font-weight:800; color:var(--navy-main); margin-top:3px;">Party State President</div>
                <div style="font-size:0.78rem; color:var(--green-dark); font-family:'Hind', sans-serif; font-weight:700;">प्रदेश अध्यक्ष (Pradesh / PCC Chief)</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:6px; line-height:1.45;">
                    Head of the State Party Unit. Directs statewide election campaigns, recommends candidate panels for legislative seats, leads legislative party strategy, and appoints district committee presidents.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid var(--green-main); border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:var(--green-main); letter-spacing:0.04em;">Tier 3: Executive Backbone</div>
                <div style="font-size:1.02rem; font-weight:800; color:var(--navy-main); margin-top:3px;">General Secretary / Secretary</div>
                <div style="font-size:0.78rem; color:var(--green-dark); font-family:'Hind', sans-serif; font-weight:700;">महासचिव / संगठन मंत्री / सचिव</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:6px; line-height:1.45;">
                    Administrative engine of the party. In-charges of state units (Prabharis), cadre management, handling statutory ECI filings (Form 24A donations and audited expenditure), and executing executive resolutions.
                </div>
            </div>
            <div style="background:var(--white-surface); border:1px solid var(--border-color); border-left:4px solid #7C3AED; border-radius:var(--radius-md); padding:14px;">
                <div style="font-size:0.75rem; text-transform:uppercase; font-weight:800; color:#7C3AED; letter-spacing:0.04em;">Tier 4: Grassroots District</div>
                <div style="font-size:1.02rem; font-weight:800; color:var(--navy-main); margin-top:3px;">Party District President</div>
                <div style="font-size:0.78rem; color:var(--green-dark); font-family:'Hind', sans-serif; font-weight:700;">जिला अध्यक्ष (District / DCC President)</div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:6px; line-height:1.45;">
                    Ground commander across revenue and organizational districts. Directs Block, Mandal, and Ward committees, guides Booth-Level Agents (BLA-1 &amp; BLA-2), organizes local civic agitations, and conducts membership drives.
                </div>
            </div>
        </div>

        <!-- Specialized Morchas, Wings & Departments -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-users-gear" style="color:var(--saffron-main);"></i> Specialized Party Wings, Morchas &amp; Functional Departments
        </h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:12px; margin-bottom:24px;">
            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #3B82F6; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-bolt" style="color:#3B82F6;"></i> Yuva Morcha / Youth Wing (युवा मोर्चा / युवा कांग्रेस)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> Youth mobilization, university campus outreach, unemployment issues, competitive exams transparency, paper leak protests, volunteer induction, digital street campaigns.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> BJYM (Tejasvi Surya) • <strong>Congress:</strong> IYC (Uday Bhanu Chib)
                </div>
            </div>

            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #EC4899; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-venus" style="color:#EC4899;"></i> Mahila Morcha / Women's Wing (महिला मोर्चा / महिला कांग्रेस)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> Women political representation, Self-Help Groups (SHGs), maternal healthcare, safety advocacy, gas subsidy and ration welfare monitoring, women voter outreach.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> Mahila Morcha (Vanathi Srinivasan) • <strong>Congress:</strong> AIMC (Alka Lamba)
                </div>
            </div>

            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #16A34A; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-wheat-awn" style="color:#16A34A;"></i> Kisan Morcha / Farmers Front (किसान मोर्चा / किसान कांग्रेस)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> Agrarian reforms, Minimum Support Price (MSP), PM-Kisan &amp; fertilizer subsidies, irrigation, cooperative societies, farmer distress redressal.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> Kisan Morcha (Rajkumar Chahar) • <strong>Congress:</strong> All India Kisan Congress (Sukhpal Singh Khaira)
                </div>
            </div>

            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #7C3AED; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-scale-balanced" style="color:#7C3AED;"></i> Vidhi Prakoshth / Legal &amp; RTI Cell (विधि प्रकोष्ठ / लीगल विभाग)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> ECI representations, candidate affidavit scrutiny, election petitions, legal defense of party cadres, PILs, and RTI inquiries on public issues.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> National Legal Cell • <strong>Congress:</strong> AICC Legal, Human Rights &amp; RTI Department (Vivek Tankha / Dr. Abhishek Manu Singhvi)
                </div>
            </div>

            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #D97706; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-store" style="color:#D97706;"></i> Vyavasayik &amp; Vyapar Prakoshth (व्यावसायिक एवं व्यापार प्रकोष्ठ / AIPC)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> MSME traders, wholesale &amp; retail mandi associations, GST simplification, ease of doing business, white-collar professionals engagement.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> Vyapar Prakoshth / Industry &amp; Commerce Cell • <strong>Congress:</strong> All India Professionals' Congress (Praveen Chakravarty) &amp; Traders Cell
                </div>
            </div>

            <div style="background:var(--white-surface); border:1px solid var(--border-light); border-left:3px solid #0F172A; border-radius:var(--radius-sm); padding:12px 14px;">
                <div style="font-size:0.88rem; font-weight:800; color:var(--navy-main);">
                    <i class="fas fa-bullhorn" style="color:#0F172A;"></i> IT, Social Media &amp; Media Cell (आईटी, सोशल मीडिया एवं संचार विभाग)
                </div>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px; line-height:1.45;">
                    <strong>Work &amp; Focus:</strong> Digital narrative, fact-checking, counter-misinformation, election war rooms, live broadcast operations, and press briefing coordination.
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:4px;">
                    <strong>BJP:</strong> IT &amp; Social Media (Amit Malviya) • <strong>Congress:</strong> Communications (Jairam Ramesh) &amp; Social Media (Supriya Shrinate)
                </div>
            </div>
        </div>

        <!-- Comparative Leadership Matrix: BJP & Congress Lists -->
        <h3 style="font-size:1.05rem; font-weight:800; color:var(--navy-main); margin-bottom:12px;">
            <i class="fas fa-handshake-angle" style="color:var(--navy-accent);"></i> Comparative Leadership Matrix — BJP &amp; Congress (INC)
        </h3>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:0.84rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:2px solid var(--border-color); background:var(--white-surface); color:var(--navy-main);">
                        <th style="padding:10px;">Organizational Level / Wing</th>
                        <th style="padding:10px;">Bharatiya Janata Party (BJP)</th>
                        <th style="padding:10px;">Indian National Congress (INC)</th>
                        <th style="padding:10px;">Core Statutory &amp; Field Functions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">National President (राष्ट्रीय अध्यक्ष)</td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            J.P. Nadda
                            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:400;">Union Cabinet Minister, Ex-Himachal Minister</div>
                        </td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            Mallikarjun Kharge
                            <div style="font-size:0.76rem; color:var(--text-muted); font-weight:400;">Leader of Opposition in Rajya Sabha, Ex-Union Minister</div>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Form A &amp; B symbol sign-off, National Executive &amp; CWC head, coalition approvals.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Key General Secretaries (महासचिव / संगठन)</td>
                        <td style="padding:10px; color:var(--text-primary); line-height:1.45;">
                            <strong>B.L. Santhosh</strong> (Organisation)<br>
                            <strong>Arun Singh</strong> (Headquarters, MP RS)<br>
                            <strong>Kailash Vijayvargiya</strong>, <strong>Sunil Bansal</strong>, <strong>Tarun Chugh</strong>, <strong>Vinod Tawde</strong>
                        </td>
                        <td style="padding:10px; color:var(--text-primary); line-height:1.45;">
                            <strong>K.C. Venugopal</strong> (Organisation, MP LS)<br>
                            <strong>Priyanka Gandhi Vadra</strong> (MP LS - Wayanad)<br>
                            <strong>Jairam Ramesh</strong> (Communications, MP RS)<br>
                            <strong>Randeep Surjewala</strong>, <strong>Sachin Pilot</strong>, <strong>Kumari Selja</strong>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">State-in-charges (Prabharis), ECI statutory returns (Sec 29C), cadre operations.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">State Presidents (प्रदेश अध्यक्ष - Sample States)</td>
                        <td style="padding:10px; color:var(--text-primary); line-height:1.45;">
                            • Bihar: <strong>Dr. Dilip Kumar Jaiswal</strong> (MLC)<br>
                            • UP: <strong>Bhupendra Singh Chaudhary</strong> (MLC)<br>
                            • Maharashtra: <strong>Chandrashekhar Bawankule</strong><br>
                            • WB: <strong>Dr. Sukanta Majumdar</strong> (MP, MoS)<br>
                            • Rajasthan: <strong>Madan Rathore</strong> (MP RS)<br>
                            • Telangana: <strong>G. Kishan Reddy</strong> (Cabinet Min)
                        </td>
                        <td style="padding:10px; color:var(--text-primary); line-height:1.45;">
                            • Bihar: <strong>Dr. Akhilesh Prasad Singh</strong> (MP RS)<br>
                            • UP: <strong>Ajay Rai</strong> (Ex-MLA)<br>
                            • Maharashtra: <strong>Nana Patole</strong> (MLA)<br>
                            • Karnataka: <strong>D.K. Shivakumar</strong> (Dy CM)<br>
                            • Rajasthan: <strong>Govind Singh Dotasra</strong> (MLA)<br>
                            • Telangana: <strong>B. Mahesh Kumar Goud</strong> (MLC)
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Pradesh Executive head, state candidate lists, district committee appointments, rallies.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Youth Wing (युवा मोर्चा / युवा कांग्रेस)</td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            Bharatiya Janata Yuva Morcha (BJYM)<br>
                            <span style="font-weight:400; color:var(--text-secondary);">President: <strong>Tejasvi Surya</strong> (MP Lok Sabha)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            Indian Youth Congress (IYC)<br>
                            <span style="font-weight:400; color:var(--text-secondary);">President: <strong>Uday Bhanu Chib</strong></span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">College campus campaigns, youth rallies, paper leak &amp; unemployment agitations.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Women's Wing (महिला मोर्चा / महिला कांग्रेस)</td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            BJP Mahila Morcha<br>
                            <span style="font-weight:400; color:var(--text-secondary);">President: <strong>Vanathi Srinivasan</strong> (MLA)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            All India Mahila Congress (AIMC)<br>
                            <span style="font-weight:400; color:var(--text-secondary);">President: <strong>Alka Lamba</strong> (Ex-MLA)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Women voter outreach, self-help groups, safety advocacy, nutrition programs.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Farmers Wing (किसान मोर्चा / किसान कांग्रेस)</td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            BJP Kisan Morcha<br>
                            <span style="font-weight:400; color:var(--text-secondary);">President: <strong>Rajkumar Chahar</strong> (MP LS)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-primary); font-weight:700;">
                            All India Kisan Congress<br>
                            <span style="font-weight:400; color:var(--text-secondary);">Chairman: <strong>Sukhpal Singh Khaira</strong> (MLA)</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Kisan sammelans, MSP advocacy, fertilizer &amp; irrigation grievances.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Legal &amp; RTI Cell (विधि प्रकोष्ठ)</td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>BJP National Legal Cell</strong><br>
                            <span style="font-size:0.76rem; color:var(--text-muted);">State panels of advocates</span>
                        </td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>AICC Legal, Human Rights &amp; RTI Dept</strong><br>
                            <span style="font-size:0.76rem; color:var(--text-muted);">Vivek Tankha (MP RS), Dr. A.M. Singhvi</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Election petitions, candidate affidavit vetting, ECI legal notices, RTI filings.</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border-light);">
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">Business &amp; Traders Cell (व्यापार प्रकोष्ठ / AIPC)</td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>BJP Vyapar Prakoshth</strong><br>
                            <span style="font-size:0.76rem; color:var(--text-muted);">National Traders &amp; Industry Cell</span>
                        </td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>All India Professionals' Congress (AIPC)</strong><br>
                            <span style="font-size:0.76rem; color:var(--text-muted);">Praveen Chakravarty &amp; All India Traders Cell</span>
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">MSME representations, GST recommendations, retail traders advocacy.</td>
                    </tr>
                    <tr>
                        <td style="padding:10px; font-weight:800; color:var(--navy-main);">District Presidents (जिला अध्यक्ष)</td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>Jila Adhyaksh</strong> in all ~800+ organizational districts
                        </td>
                        <td style="padding:10px; color:var(--text-primary);">
                            <strong>DCC Presidents</strong> across all District Congress Committees
                        </td>
                        <td style="padding:10px; color:var(--text-secondary); line-height:1.4;">Booth management (BLA-1 &amp; 2), mandal committees, municipal candidate vetting.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

</main>

<script>
async function loadFilterDistricts(stateCode) {
    const distEl = document.getElementById('filterDistrict');
    const blkEl = document.getElementById('filterBlock');
    if (!distEl) return;

    distEl.innerHTML = '<option value="">All Districts</option>';
    if (blkEl) blkEl.innerHTML = '<option value="">All Blocks</option>';
    if (!stateCode) return;

    distEl.innerHTML = '<option value="">Loading...</option>';
    const res = await fetch(`<?= get_site_url('api/locations') ?>?type=districts&state_code=${encodeURIComponent(stateCode)}`);
    const json = await res.json();
    distEl.innerHTML = '<option value="">All Districts</option>';
    (json.data || []).forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.district_code;
        opt.textContent = d.district;
        distEl.appendChild(opt);
    });
}

async function loadFilterBlocks(districtCode) {
    const blkEl = document.getElementById('filterBlock');
    if (!blkEl) return;

    blkEl.innerHTML = '<option value="">All Blocks</option>';
    if (!districtCode) return;

    const res = await fetch(`<?= get_site_url('api/locations') ?>?type=blocks&district_code=${encodeURIComponent(districtCode)}`);
    const json = await res.json();
    (json.data || []).forEach(b => {
        const opt = document.createElement('option');
        opt.value = b.block_code;
        opt.textContent = b.block;
        blkEl.appendChild(opt);
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
