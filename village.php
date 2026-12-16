<?php
// village.php - Pan-India Village & Gram Panchayat Directory (Powered by `village` + `op_sdb` + `panchayat_village`)
define('APP_INIT', true);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/pincode_helper.php';

$pdo = get_db_connection();

$rawQuery = trim((string)($_GET['q'] ?? ''));
$stateCode = trim((string)($_GET['state_code'] ?? ''));
$districtCode = trim((string)($_GET['district_code'] ?? ''));
$blockCode = trim((string)($_GET['block_code'] ?? ''));
$villageCodeParam = trim((string)($_GET['village_code'] ?? ''));
$pathStateSlug = strtolower(trim((string)($_GET['state_slug'] ?? '')));
$pathDistrictSlug = strtolower(trim((string)($_GET['district_slug'] ?? '')));
$pathBlockSlug = strtolower(trim((string)($_GET['block_slug'] ?? '')));
$pathVillageSlug = strtolower(trim((string)($_GET['village_slug'] ?? '')));
$page = max(1, (int)($_GET['page'] ?? 1));
$rawPerPage = (int)($_GET['per_page'] ?? 25);
$perPage = in_array($rawPerPage, [10, 15, 20, 25], true) ? $rawPerPage : max(10, min(25, $rawPerPage > 0 ? $rawPerPage : 25));
$offset = ($page - 1) * $perPage;

// Resolve `op_sdb` cascade options
$states = $pdo->query("SELECT DISTINCT state_code, state FROM op_sdb WHERE status = 'ACTIVE' ORDER BY state ASC")->fetchAll(PDO::FETCH_ASSOC);
$stateNameMap = [];
foreach ($states as $stRow) {
    $stateNameMap[(string)$stRow['state_code']] = (string)$stRow['state'];
}
if ($stateCode !== '' && !isset($stateNameMap[$stateCode])) {
    $stateCode = '';
}
$selectedStateName = $stateCode !== '' ? ($stateNameMap[$stateCode] ?? '') : '';

$districts = [];
$districtNameMap = [];
if ($stateCode !== '') {
    $ds = $pdo->prepare("SELECT DISTINCT district_code, district FROM op_sdb WHERE state_code = ? AND status = 'ACTIVE' ORDER BY district ASC");
    $ds->execute([$stateCode]);
    $districts = $ds->fetchAll(PDO::FETCH_ASSOC);
    foreach ($districts as $dtRow) {
        $districtNameMap[(string)$dtRow['district_code']] = (string)$dtRow['district'];
    }
}
if ($districtCode !== '' && !isset($districtNameMap[$districtCode])) {
    $districtCode = '';
}
$selectedDistrictName = $districtCode !== '' ? ($districtNameMap[$districtCode] ?? '') : '';

$blocks = [];
$blockNameMap = [];
if ($districtCode !== '') {
    $bs = $pdo->prepare("SELECT block_code, block FROM op_sdb WHERE district_code = ? AND status = 'ACTIVE' ORDER BY block ASC");
    $bs->execute([$districtCode]);
    $blocks = $bs->fetchAll(PDO::FETCH_ASSOC);
    foreach ($blocks as $bRow) {
        $blockNameMap[(string)$bRow['block_code']] = (string)$bRow['block'];
    }
}
if ($blockCode !== '' && !isset($blockNameMap[$blockCode])) {
    $blockCode = '';
}
$selectedBlockName = $blockCode !== '' ? ($blockNameMap[$blockCode] ?? '') : '';

$datasetStats = get_pincode_dataset_stats($pdo);
$hasVillageTable = has_village_pincode_table($pdo);
$hasPvTable = (bool)$pdo->query("SHOW TABLES LIKE 'panchayat_village'")->fetch();
$sdbMaps = get_op_sdb_lookup_maps($pdo);

// Single village detail lookup via hierarchical SEO path OR ?village_code=...
$selectedVillage = null;
$ambiguousMatches = [];
$ambiguousBlock = null;
$pathNotFound = false;

if ($hasVillageTable && $pathStateSlug !== '' && $pathDistrictSlug !== '' && $pathBlockSlug !== '' && $pathVillageSlug !== '') {
    $resolved = resolve_village_by_path_slugs($pdo, $pathStateSlug, $pathDistrictSlug, $pathBlockSlug, $pathVillageSlug);
    if (!empty($resolved['found']) && !empty($resolved['village'])) {
        $selectedVillage = $resolved['village'];
        $stateCode = (string)$selectedVillage['state_code'];
        $districtCode = (string)$selectedVillage['district_code'];
        $blockCode = (string)$selectedVillage['block_code'];
    } elseif (!empty($resolved['ambiguous']) && !empty($resolved['matches'])) {
        $ambiguousMatches = $resolved['matches'];
        $ambiguousBlock = $resolved['block'];
    } else {
        http_response_code(404);
        $pathNotFound = true;
    }
} elseif ($hasVillageTable && $villageCodeParam !== '' && ctype_digit($villageCodeParam)) {
    $pvSel = $hasPvTable ? ", MIN(pv.panchayat_code) AS panchayat_code, MIN(pv.panchayat_name) AS panchayat_name, GROUP_CONCAT(DISTINCT pv.panchayat_name ORDER BY pv.panchayat_name SEPARATOR ', ') AS panchayat_names" : ", '' AS panchayat_code, '' AS panchayat_name, '' AS panchayat_names";
    $pvJoin = $hasPvTable ? "LEFT JOIN panchayat_village pv ON pv.village_code = v.village_code" : "";
    $vStmt = $pdo->prepare("
        SELECT v.id, v.state_code, v.district_code, v.district, v.block_code, v.block,
               v.village_code, v.village, v.pincode,
               MAX(sb.state) AS sdb_state, MAX(sb.district) AS sdb_district, MAX(sb.block) AS sdb_block, MAX(sb.c_2001) AS c_2001, MAX(sb.c_2011) AS c_2011
               {$pvSel}
        FROM village v
        LEFT JOIN op_sdb sb
               ON sb.block_code = CAST(v.block_code AS CHAR) COLLATE utf8mb4_unicode_ci
              AND sb.status = 'ACTIVE'
        {$pvJoin}
        WHERE v.village_code = ?
        GROUP BY v.id
        LIMIT 1
    ");
    $vStmt->execute([(int)$villageCodeParam]);
    $vRow = $vStmt->fetch(PDO::FETCH_ASSOC);
    if ($vRow) {
        $meta = resolve_village_op_sdb_meta($vRow, $sdbMaps);
        $pinNum = (int)($vRow['pincode'] ?? 0);
        $selectedVillage = [
            'id' => (int)$vRow['id'],
            'village_code' => (int)$vRow['village_code'],
            'village' => trim((string)$vRow['village']),
            'pincode' => $pinNum > 0 ? str_pad((string)$pinNum, 6, '0', STR_PAD_LEFT) : '',
            'panchayat_code' => trim((string)($vRow['panchayat_code'] ?? '')),
            'panchayat_name' => trim((string)($vRow['panchayat_name'] ?? '')) !== '' ? format_civic_title((string)$vRow['panchayat_name']) : '',
            'panchayat_names' => trim((string)($vRow['panchayat_names'] ?? '')) !== '' ? format_civic_title((string)$vRow['panchayat_names']) : '',
            'state_code' => $meta['state_code'],
            'state_name' => $meta['state_name'],
            'district_code' => $meta['district_code'],
            'district_name' => $meta['district_name'],
            'block_code' => $meta['block_code'],
            'block_name' => $meta['block_name'],
            'c_2001' => $meta['c_2001'],
            'c_2011' => $meta['c_2011'],
            'url' => get_village_seo_url($pdo, $vRow),
        ];
    }
}

$hasSearchAttempt = ($rawQuery !== '' || $stateCode !== '' || $districtCode !== '' || $blockCode !== '');
$villagesResult = ['total' => 0, 'rows' => []];

if ($hasVillageTable && $hasSearchAttempt) {
    $where = ["1=1"];
    $params = [];

    if ($stateCode !== '' && ctype_digit($stateCode)) {
        $where[] = "v.state_code = ?";
        $params[] = (int)$stateCode;
    }
    if ($districtCode !== '' && ctype_digit($districtCode)) {
        $where[] = "v.district_code = ?";
        $params[] = (int)$districtCode;
    }
    if ($blockCode !== '' && ctype_digit($blockCode)) {
        $where[] = "v.block_code = ?";
        $params[] = (int)$blockCode;
    }

    if ($rawQuery !== '') {
        $digits = normalize_pincode_digits($rawQuery);
        if (is_valid_indian_pincode($digits)) {
            $where[] = "v.pincode = ?";
            $params[] = (int)$digits;
        } elseif (ctype_digit($rawQuery)) {
            $where[] = "(v.village_code = ? OR v.pincode = ?)";
            $params[] = (int)$rawQuery;
            $params[] = (int)$rawQuery;
        } else {
            $likePrefix = $rawQuery . '%';
            $where[] = "(v.village LIKE ? OR v.block LIKE ? OR v.district LIKE ?)";
            $params[] = $likePrefix;
            $params[] = $likePrefix;
            $params[] = $likePrefix;
        }
    }

    $whereSql = implode(' AND ', $where);
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM village v WHERE {$whereSql}");
    $cntStmt->execute($params);
    $total = (int)$cntStmt->fetchColumn();

    // Fallback to mid-string LIKE if prefix search returned 0 rows
    if ($total === 0 && $rawQuery !== '' && !ctype_digit($rawQuery)) {
        array_pop($where);
        array_splice($params, -3);
        $likeMid = '%' . $rawQuery . '%';
        $where[] = "(v.village LIKE ? OR v.block LIKE ? OR v.district LIKE ?)";
        $params[] = $likeMid;
        $params[] = $likeMid;
        $params[] = $likeMid;
        $whereSql = implode(' AND ', $where);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM village v WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();
    }

    if ($total > 0) {
        $pvSel = $hasPvTable ? ", MIN(pv.panchayat_code) AS panchayat_code, MIN(pv.panchayat_name) AS panchayat_name, GROUP_CONCAT(DISTINCT pv.panchayat_name ORDER BY pv.panchayat_name SEPARATOR ', ') AS panchayat_names" : ", '' AS panchayat_code, '' AS panchayat_name, '' AS panchayat_names";
        $pvJoin = $hasPvTable ? "LEFT JOIN panchayat_village pv ON pv.village_code = v.village_code" : "";
        $sql = "
            SELECT v.id, v.state_code, v.district_code, v.district, v.block_code, v.block,
                   v.village_code, v.village, v.pincode,
                   MAX(sb.state) AS sdb_state, MAX(sb.district) AS sdb_district, MAX(sb.block) AS sdb_block, MAX(sb.c_2001) AS c_2001, MAX(sb.c_2011) AS c_2011
                   {$pvSel}
            FROM village v
            LEFT JOIN op_sdb sb
                   ON sb.block_code = CAST(v.block_code AS CHAR) COLLATE utf8mb4_unicode_ci
                  AND sb.status = 'ACTIVE'
            {$pvJoin}
            WHERE {$whereSql}
            GROUP BY v.id
            ORDER BY v.village ASC, v.id ASC
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = [];
        foreach ($rawRows as $r) {
            $meta = resolve_village_op_sdb_meta($r, $sdbMaps);
            $pinNum = (int)($r['pincode'] ?? 0);
            $rows[] = [
                'id' => (int)$r['id'],
                'village_code' => (int)$r['village_code'],
                'village' => trim((string)$r['village']),
                'pincode' => $pinNum > 0 ? str_pad((string)$pinNum, 6, '0', STR_PAD_LEFT) : '',
                'panchayat_code' => trim((string)($r['panchayat_code'] ?? '')),
                'panchayat_name' => trim((string)($r['panchayat_name'] ?? '')) !== '' ? format_civic_title((string)$r['panchayat_name']) : '',
                'panchayat_names' => trim((string)($r['panchayat_names'] ?? '')) !== '' ? format_civic_title((string)$r['panchayat_names']) : '',
                'state_code' => $meta['state_code'],
                'state_name' => $meta['state_name'],
                'district_code' => $meta['district_code'],
                'district_name' => $meta['district_name'],
                'block_code' => $meta['block_code'],
                'block_name' => $meta['block_name'],
                'url' => get_village_seo_url($pdo, $r),
            ];
        }
        $villagesResult = ['total' => $total, 'rows' => $rows];
    }
}

// Default landing state-wise summary
$stateCoverageRows = [];
if ($hasVillageTable && !$hasSearchAttempt && $selectedVillage === null) {
    $stRows = $pdo->query("
        SELECT v.state_code, COUNT(*) AS village_count, COUNT(DISTINCT v.district_code) AS district_count
        FROM village v
        WHERE v.state_code IS NOT NULL
        GROUP BY v.state_code
        ORDER BY village_count DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($stRows as $sr) {
        $sc = (string)$sr['state_code'];
        $stateCoverageRows[] = [
            'state_code' => $sc,
            'state_name' => $sdbMaps['states'][$sc] ?? ('State #' . $sc),
            'village_count' => (int)$sr['village_count'],
            'district_count' => (int)$sr['district_count'],
        ];
    }
}

$totalVillages = (int)$villagesResult['total'];
$totalPages = max(1, (int)ceil($totalVillages / $perPage));

if ($selectedVillage !== null) {
    $pageTitle = "{$selectedVillage['village']} Village — {$selectedVillage['block_name']}, {$selectedVillage['district_name']}, {$selectedVillage['state_name']}";
    $pageDescription = "LGD Village Profile for {$selectedVillage['village']} (Code {$selectedVillage['village_code']}) in {$selectedVillage['block_name']} block, {$selectedVillage['district_name']}, {$selectedVillage['state_name']}.";
    $canonicalUrl = !empty($selectedVillage['url']) ? $selectedVillage['url'] : get_site_url('village?village_code=' . $selectedVillage['village_code']);
} else {
    $pageTitle = "India Village & Gram Panchayat Directory";
    $pageDescription = "Explore " . number_format($datasetStats['villages']) . " Indian villages mapped across LGD States, Districts, Blocks, Gram Panchayats, and PIN codes.";
    $canonicalUrl = get_site_url('village');
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="main-wrapper">

    <!-- Hero Banner -->
    <div class="tiranga-banner" style="flex-wrap:wrap; gap:14px;">
        <div>
            <h1><i class="fas fa-tree-city" style="color:var(--saffron-main);"></i> India Village &amp; Gram Panchayat Directory</h1>
            <p>
                Search <strong><?= number_format($datasetStats['villages']) ?></strong> villages across <strong><?= number_format($datasetStats['village_states']) ?></strong> States &amp; UTs mapped with LGD District, Block, Gram Panchayat &amp; PIN codes.
            </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="<?= get_site_url('pincode') ?>" class="btn-primary-tiranga" style="padding:8px 16px; font-size:0.85rem;">
                <i class="fas fa-map-pin"></i> PIN Code Finder
            </a>
            <a href="<?= get_site_url('index') ?>" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#FFFFFF;">
                <i class="fas fa-arrow-left"></i> Leaders Directory
            </a>
        </div>
    </div>

    <!-- Coverage KPIs -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; margin-bottom:18px;">
        <div style="background:#FFFFFF; border:1px solid var(--border-color); border-top:3px solid var(--saffron-main); border-radius:var(--radius-md); padding:12px 14px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Total Villages</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--saffron-dark); margin-top:2px;"><?= number_format($datasetStats['villages']) ?></div>
            <div style="font-size:0.74rem; color:var(--text-secondary);">Across <?= number_format($datasetStats['village_states']) ?> States &amp; UTs</div>
        </div>
        <div style="background:#FFFFFF; border:1px solid var(--border-color); border-top:3px solid var(--green-main); border-radius:var(--radius-md); padding:12px 14px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Unique PIN Codes</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--green-dark); margin-top:2px;"><?= number_format($datasetStats['pincodes']) ?></div>
            <div style="font-size:0.74rem; color:var(--text-secondary);">Linked postal delivery zones</div>
        </div>
        <div style="background:#FFFFFF; border:1px solid var(--border-color); border-top:3px solid #0284C7; border-radius:var(--radius-md); padding:12px 14px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">LGD Blocks &amp; Districts</div>
            <div style="font-size:1.35rem; font-weight:800; color:#0369A1; margin-top:2px;"><?= number_format($datasetStats['sdb_blocks']) ?></div>
            <div style="font-size:0.74rem; color:var(--text-secondary);"><?= number_format($datasetStats['sdb_districts']) ?> Districts nationwide</div>
        </div>
        <div style="background:#FFFFFF; border:1px solid var(--border-color); border-top:3px solid #7C3AED; border-radius:var(--radius-md); padding:12px 14px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">LGD &amp; Panchayat Bridge</div>
            <div style="font-size:1.1rem; font-weight:800; color:#5B21B6; margin-top:4px;">Village &rarr; GP &rarr; Netas</div>
            <div style="font-size:0.74rem; color:var(--text-secondary);">Direct local leader discovery</div>
        </div>
    </div>

    <!-- Search & State / District / Block Cascade Filter Form -->
    <section style="background:#FFFFFF; border:1px solid var(--border-color); border-top:4px solid var(--green-main); border-radius:var(--radius-lg); padding:18px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
        <form action="<?= get_site_url('village') ?>" method="GET" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px; align-items:flex-end;">
            <div class="form-group" style="margin:0;">
                <label class="form-label" for="villageQueryInput" style="font-size:0.78rem;">Village Name, LGD Code or PIN</label>
                <input type="text" id="villageQueryInput" name="q" value="<?= e($rawQuery) ?>" class="form-control" style="padding:8px 10px; font-size:0.88rem;" placeholder="e.g. Dahiawan, 841301, 232445...">
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" for="villageStateSelect" style="font-size:0.78rem;">State / UT</label>
                <select id="villageStateSelect" name="state_code" class="form-control" style="padding:8px 10px; font-size:0.88rem;" onchange="loadVillageDistricts(this.value)">
                    <option value="">All States &amp; UTs</option>
                    <?php foreach ($states as $st): ?>
                        <option value="<?= e($st['state_code']) ?>" <?= $stateCode === (string)$st['state_code'] ? 'selected' : '' ?>>
                            <?= e($st['state']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" for="villageDistrictSelect" style="font-size:0.78rem;">District</label>
                <select id="villageDistrictSelect" name="district_code" class="form-control" style="padding:8px 10px; font-size:0.88rem;" onchange="loadVillageBlocks(this.value)">
                    <option value="">All Districts</option>
                    <?php foreach ($districts as $dt): ?>
                        <option value="<?= e($dt['district_code']) ?>" <?= $districtCode === (string)$dt['district_code'] ? 'selected' : '' ?>>
                            <?= e($dt['district']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" for="villageBlockSelect" style="font-size:0.78rem;">Block / Sub-District</label>
                <select id="villageBlockSelect" name="block_code" class="form-control" style="padding:8px 10px; font-size:0.88rem;">
                    <option value="">All Blocks</option>
                    <?php foreach ($blocks as $blk): ?>
                        <option value="<?= e($blk['block_code']) ?>" <?= $blockCode === (string)$blk['block_code'] ? 'selected' : '' ?>>
                            <?= e($blk['block']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn-primary-tiranga" style="padding:9px 16px; font-size:0.88rem; flex:1;">
                    <i class="fas fa-search"></i> Find Village
                </button>
                <?php if ($hasSearchAttempt || $selectedVillage !== null): ?>
                    <a href="<?= get_site_url('village') ?>" class="btn-profile-view" style="padding:9px 12px; font-size:0.84rem;" title="Reset filters">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <?php if ($pathNotFound): ?>
        <section style="background:#FEF2F2; border:1px solid #FECACA; border-left:4px solid #DC2626; border-radius:var(--radius-md); padding:16px; margin-bottom:20px;">
            <strong style="color:#991B1B; font-size:0.95rem;"><i class="fas fa-circle-exclamation"></i> Village Not Found at That Path</strong>
            <p style="margin:6px 0 0 0; font-size:0.84rem; color:#7F1D1D;">
                We could not find a matching village at <code>/<?= e($pathStateSlug . '/' . $pathDistrictSlug . '/' . $pathBlockSlug . '/' . $pathVillageSlug) ?></code>. Use the search box above or browse by State below.
            </p>
        </section>
    <?php elseif (!empty($ambiguousMatches) && $ambiguousBlock !== null): ?>
        <section style="background:#FFFFFF; border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); border-radius:var(--radius-lg); padding:20px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <h2 class="section-title" style="margin:0 0 6px 0;">
                <i class="fas fa-code-branch" style="color:var(--saffron-main);"></i> Multiple Villages Found in <?= e($ambiguousBlock['block']) ?>, <?= e($ambiguousBlock['district']) ?>
            </h2>
            <p style="font-size:0.86rem; color:var(--text-secondary); margin:0 0 14px 0;">
                More than one village shares this name in <strong><?= e($ambiguousBlock['block']) ?></strong> block. Select the specific Gram Panchayat or numbered village below:
            </p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:12px;">
                <?php foreach ($ambiguousMatches as $am): ?>
                    <a href="<?= e($am['url']) ?>" style="background:#F8FAFC; border:1px solid var(--border-color); border-left:3px solid var(--saffron-main); border-radius:var(--radius-sm); padding:12px; text-decoration:none; display:block;">
                        <div style="font-weight:800; color:var(--navy-main); font-size:0.94rem;"><?= e($am['village']) ?></div>
                        <div style="font-size:0.78rem; color:var(--text-secondary); margin-top:3px;">
                            GP: <strong><?= $am['panchayat_name'] !== '' ? e($am['panchayat_name']) : '—' ?></strong> &bull; LGD: <?= e((string)$am['village_code']) ?>
                        </div>
                        <div style="font-size:0.72rem; color:var(--navy-accent); margin-top:4px;"><?= e($am['slug']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($selectedVillage !== null): ?>
        <!-- Single Village Detail Card -->
        <section style="background:#FFFFFF; border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); border-radius:var(--radius-lg); padding:22px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:16px;">
                <div>
                    <span class="badge-tag badge-elected" style="margin-bottom:6px; display:inline-block;">LGD Village Code: <?= e((string)$selectedVillage['village_code']) ?></span>
                    <h2 class="section-title" style="margin:0;">
                        <i class="fas fa-house-chimney" style="color:var(--saffron-main);"></i> <?= e($selectedVillage['village']) ?>
                    </h2>
                    <p style="font-size:0.88rem; color:var(--text-secondary); margin:4px 0 0 0;">
                        <?= e($selectedVillage['block_name']) ?> Block &bull; <?= e($selectedVillage['district_name']) ?> District &bull; <?= e($selectedVillage['state_name']) ?>
                    </p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <?php if ($selectedVillage['pincode'] !== ''): ?>
                        <a href="<?= e(get_pincode_page_url($selectedVillage['pincode'])) ?>" class="btn-green-tiranga" style="padding:7px 14px; font-size:0.84rem;">
                            <i class="fas fa-map-pin"></i> PIN <?= e($selectedVillage['pincode']) ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?= get_site_url('index?state_code=' . urlencode($selectedVillage['state_code']) . '&district_code=' . urlencode($selectedVillage['district_code']) . '&block_code=' . urlencode($selectedVillage['block_code'])) ?>" class="btn-primary-tiranga" style="padding:7px 14px; font-size:0.84rem;">
                        <i class="fas fa-user-tie"></i> View Local Leaders
                    </a>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px;">
                <div style="background:#F8FAFC; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Gram Panchayat</div>
                    <div style="font-size:0.94rem; font-weight:700; color:var(--navy-main); margin-top:3px;">
                        <?= !empty($selectedVillage['panchayat_names']) ? e($selectedVillage['panchayat_names']) : ($selectedVillage['panchayat_name'] !== '' ? e($selectedVillage['panchayat_name']) : '—') ?>
                    </div>
                    <?php if ($selectedVillage['panchayat_code'] !== ''): ?>
                        <div style="font-size:0.74rem; color:var(--text-muted);">GP Code: <?= e($selectedVillage['panchayat_code']) ?></div>
                    <?php endif; ?>
                </div>

                <div style="background:#F8FAFC; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Block / Tehsil</div>
                    <div style="font-size:0.94rem; font-weight:700; color:var(--navy-main); margin-top:3px;"><?= e($selectedVillage['block_name']) ?></div>
                    <div style="font-size:0.74rem; color:var(--text-muted);">LGD Code: <?= e($selectedVillage['block_code']) ?></div>
                </div>

                <div style="background:#F8FAFC; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">District &amp; State</div>
                    <div style="font-size:0.94rem; font-weight:700; color:var(--navy-main); margin-top:3px;"><?= e($selectedVillage['district_name']) ?>, <?= e($selectedVillage['state_name']) ?></div>
                    <div style="font-size:0.74rem; color:var(--text-muted);">Dist #<?= e($selectedVillage['district_code']) ?> &bull; State #<?= e($selectedVillage['state_code']) ?></div>
                </div>

                <div style="background:#F8FAFC; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.74rem; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Census References</div>
                    <div style="font-size:0.9rem; font-weight:700; color:var(--navy-main); margin-top:3px;">
                        2011: <?= $selectedVillage['c_2011'] !== '' ? e($selectedVillage['c_2011']) : '—' ?>
                    </div>
                    <div style="font-size:0.74rem; color:var(--text-muted);">2001: <?= $selectedVillage['c_2001'] !== '' ? e($selectedVillage['c_2001']) : '—' ?></div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($hasSearchAttempt): ?>
        <!-- Village Search Results Table -->
        <section style="background:#FFFFFF; border:1px solid var(--border-color); border-top:4px solid var(--navy-accent); border-radius:var(--radius-lg); padding:20px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <div class="section-header" style="flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                <div>
                    <h2 class="section-title" style="margin:0;">
                        <i class="fas fa-list" style="color:var(--navy-accent);"></i> Matching Villages (<?= number_format($totalVillages) ?>)
                    </h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin:3px 0 0 0;">
                        Showing <?= $totalVillages > 0 ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $totalVillages) ?> of <?= number_format($totalVillages) ?> &bull; Page <?= $page ?> of <?= $totalPages ?>
                        <?= $selectedStateName !== '' ? ' &bull; ' . e($selectedStateName) : '' ?>
                        <?= $selectedDistrictName !== '' ? ' &bull; ' . e($selectedDistrictName) : '' ?>
                        <?= $selectedBlockName !== '' ? ' &bull; ' . e($selectedBlockName) : '' ?>
                    </p>
                </div>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                    <span style="font-size:0.78rem; color:var(--text-muted); font-weight:600;">Rows/page:</span>
                    <?php
                    $ppBaseQs = array_filter([
                        'q' => $rawQuery,
                        'state_code' => $stateCode,
                        'district_code' => $districtCode,
                        'block_code' => $blockCode,
                    ], static fn($v) => $v !== '');
                    foreach ([10, 15, 20, 25] as $ppOpt):
                        $ppQs = http_build_query(array_merge($ppBaseQs, ['per_page' => $ppOpt, 'page' => 1]));
                        $isActivePp = ($perPage === $ppOpt);
                    ?>
                        <a href="<?= get_site_url('village?' . $ppQs) ?>" class="<?= $isActivePp ? 'btn-primary-tiranga' : 'btn-profile-view' ?>" style="padding:4px 9px; font-size:0.76rem; text-decoration:none;"><?= $ppOpt ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($villagesResult['rows'])): ?>
                <div style="padding:28px; text-align:center; background:#F8FAFC; border:1px dashed var(--border-color); border-radius:var(--radius-md);">
                    <i class="fas fa-magnifying-glass" style="font-size:1.8rem; color:var(--text-muted); margin-bottom:8px;"></i>
                    <p style="margin:0; color:var(--text-secondary); font-size:0.9rem;">No villages matched your search criteria. Try clearing the block filter or searching by partial village name.</p>
                </div>
            <?php else: ?>
                <div class="table-container" style="border:1px solid var(--border-color); border-radius:var(--radius-md); overflow-x:auto;">
                    <table class="data-table" style="margin:0;">
                        <thead>
                            <tr>
                                <th>Village &amp; LGD Code</th>
                                <th>Gram Panchayat</th>
                                <th>Block / Tehsil</th>
                                <th>District</th>
                                <th>State</th>
                                <th>PIN Code</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($villagesResult['rows'] as $vr): ?>
                                <tr>
                                    <td>
                                        <a href="<?= e($vr['url']) ?>" style="font-weight:700; color:var(--navy-main); text-decoration:none;">
                                            <?= e($vr['village']) ?>
                                        </a>
                                        <div style="font-size:0.74rem; color:var(--text-muted);">Code: <?= e((string)$vr['village_code']) ?></div>
                                    </td>
                                    <td><?= !empty($vr['panchayat_names']) ? e($vr['panchayat_names']) : ($vr['panchayat_name'] !== '' ? e($vr['panchayat_name']) : '<span style="color:var(--text-muted);">—</span>') ?></td>
                                    <td><?= e($vr['block_name']) ?></td>
                                    <td><?= e($vr['district_name']) ?></td>
                                    <td><?= e($vr['state_name']) ?></td>
                                    <td>
                                        <?php if ($vr['pincode'] !== ''): ?>
                                            <a href="<?= e(get_pincode_page_url($vr['pincode'])) ?>" class="badge-tag badge-verified" style="text-decoration:none; font-size:0.76rem;">
                                                <?= e($vr['pincode']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <a href="<?= e($vr['url']) ?>" class="btn-profile-view" style="padding:4px 9px; font-size:0.74rem;">Details</a>
                                            <a href="<?= get_site_url('index?state_code=' . urlencode($vr['state_code']) . '&district_code=' . urlencode($vr['district_code']) . '&block_code=' . urlencode($vr['block_code'])) ?>" class="btn-primary-tiranga" style="padding:4px 9px; font-size:0.74rem;">Leaders</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <?php
                    $baseQs = http_build_query(array_filter([
                        'q' => $rawQuery,
                        'state_code' => $stateCode,
                        'district_code' => $districtCode,
                        'block_code' => $blockCode,
                        'per_page' => $perPage !== 25 ? (string)$perPage : '',
                    ], static fn($v) => $v !== ''));
                    $pageUrl = static fn(int $p): string => get_site_url('village?' . ($baseQs !== '' ? $baseQs . '&' : '') . 'page=' . $p);
                    $winStart = max(1, $page - 2);
                    $winEnd = min($totalPages, $page + 2);
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:14px;">
                        <span style="font-size:0.82rem; color:var(--text-muted);">
                            Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalVillages) ?> of <?= number_format($totalVillages) ?> villages (Page <?= $page ?> of <?= $totalPages ?>)
                        </span>
                        <div style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                            <?php if ($page > 1): ?>
                                <a href="<?= $pageUrl($page - 1) ?>" class="btn-profile-view" style="padding:5px 10px; font-size:0.8rem;">&laquo; Prev</a>
                            <?php endif; ?>
                            <?php if ($winStart > 1): ?>
                                <a href="<?= $pageUrl(1) ?>" class="btn-profile-view" style="padding:5px 10px; font-size:0.8rem;">1</a>
                                <?php if ($winStart > 2): ?>
                                    <span style="color:var(--text-muted); padding:0 4px;">&hellip;</span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                                <a href="<?= $pageUrl($p) ?>" class="<?= $p === $page ? 'btn-primary-tiranga' : 'btn-profile-view' ?>" style="padding:5px 10px; font-size:0.8rem;"><?= $p ?></a>
                            <?php endfor; ?>
                            <?php if ($winEnd < $totalPages): ?>
                                <?php if ($winEnd < $totalPages - 1): ?>
                                    <span style="color:var(--text-muted); padding:0 4px;">&hellip;</span>
                                <?php endif; ?>
                                <a href="<?= $pageUrl($totalPages) ?>" class="btn-profile-view" style="padding:5px 10px; font-size:0.8rem;"><?= $totalPages ?></a>
                            <?php endif; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= $pageUrl($page + 1) ?>" class="btn-primary-tiranga" style="padding:5px 10px; font-size:0.8rem;">Next &raquo;</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php elseif (!empty($stateCoverageRows)): ?>
        <!-- Default State-wise Village Coverage Grid -->
        <section style="background:#FFFFFF; border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); border-radius:var(--radius-lg); padding:20px; box-shadow:var(--shadow-sm);">
            <div class="section-header" style="margin-bottom:14px;">
                <div>
                    <h2 class="section-title" style="margin:0;"><i class="fas fa-map" style="color:var(--saffron-main);"></i> Browse Villages by State &amp; Union Territory</h2>
                    <p style="font-size:0.84rem; color:var(--text-muted); margin:3px 0 0 0;">Click any State or UT below to explore its Districts, Blocks, Gram Panchayats, and Villages.</p>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:10px;">
                <?php foreach ($stateCoverageRows as $sr): ?>
                    <a href="<?= get_site_url('village?state_code=' . urlencode($sr['state_code'])) ?>" style="background:#F8FAFC; border:1px solid var(--border-color); border-left:3px solid var(--saffron-main); border-radius:var(--radius-sm); padding:10px 12px; text-decoration:none; display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <div>
                            <div style="font-weight:700; color:var(--navy-main); font-size:0.86rem;"><?= e($sr['state_name']) ?></div>
                            <div style="font-size:0.74rem; color:var(--text-muted);"><?= number_format($sr['district_count']) ?> Districts</div>
                        </div>
                        <span class="badge-tag badge-verified" style="font-size:0.74rem;"><?= number_format($sr['village_count']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<script>
async function loadVillageDistricts(stateCode) {
    const distEl = document.getElementById('villageDistrictSelect');
    const blkEl = document.getElementById('villageBlockSelect');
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

async function loadVillageBlocks(districtCode) {
    const blkEl = document.getElementById('villageBlockSelect');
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
