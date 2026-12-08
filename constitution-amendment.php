<?php
// constitution-amendment.php - Constitutional Amendment Process (Art. 368) & MP Seat Changes (Lok Sabha + Rajya Sabha)
define('APP_INIT', true);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Constitutional Amendment Process (Art. 368) & MP Seat Changes (LS + RS)';
$pageDescription = 'Step-by-step guide to amending the Constitution of India under Article 368, and the complete history & latest 2026 amendments changing Lok Sabha and Rajya Sabha MP seats (31st, 42nd, 84th, 104th, 106th & 132nd Amendment Bill 2026).';
$canonicalUrl = get_site_url('constitution-amendment');

require_once __DIR__ . '/includes/header.php';
?>

<main class="main-wrapper">

    <!-- Page Header (Matching Elections & Parties Tiranga Banner) -->
    <div class="tiranga-banner" style="margin-bottom:24px;">
        <div>
            <h2><i class="fas fa-scale-balanced" style="color:var(--saffron-main);"></i> Constitutional Amendment Process &amp; MP Seat History</h2>
            <p>How India’s Constitution is amended under <strong>Part XX (Article 368)</strong>, and the complete timeline of Lok Sabha &amp; Rajya Sabha seat changes up to the <strong>132nd Amendment Bill, 2026</strong>.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="#amendment-process" class="btn-primary-tiranga" style="padding:8px 16px; font-size:0.85rem;">
                <i class="fas fa-diagram-project"></i> Art. 368 Process
            </a>
            <a href="#lok-sabha-seats" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#FFFFFF;">
                <i class="fas fa-users"></i> Lok Sabha Seats
            </a>
            <a href="#rajya-sabha-seats" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#FFFFFF;">
                <i class="fas fa-landmark"></i> Rajya Sabha Seats
            </a>
            <a href="<?= get_site_url('assets/docs/constitution-132nd-amendment-bill-2026.pdf') ?>" target="_blank" download class="btn-green-tiranga" style="padding:8px 16px; font-size:0.85rem;">
                <i class="fas fa-file-pdf"></i> Official Bill 158-C PDF
            </a>
            <a href="https://sansad.in/getFile/BillsTexts/LSBillTexts/PassedLoksabha/1581222026100519AM.pdf?source=legislation" target="_blank" rel="noopener noreferrer" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#FFFFFF;">
                <i class="fas fa-external-link-alt"></i> Sansad Source
            </a>
            <a href="<?= get_site_url('elections#delimitation-reforms-2026') ?>" class="btn-profile-view" style="padding:8px 16px; font-size:0.85rem; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#FFFFFF;">
                <i class="fas fa-arrow-left"></i> Elections Hub
            </a>
        </div>
    </div>

    <!-- Key Constitutional Metrics Strip -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; margin-bottom:26px;">
        <div style="background:var(--saffron-light); border-left:4px solid var(--saffron-main); border-radius:var(--radius-md); padding:14px 16px;">
            <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--saffron-dark); letter-spacing:0.4px;">Lok Sabha (Article 81)</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-main); margin-top:2px;">543 Elected <span style="font-size:0.82rem; font-weight:600; color:var(--text-muted);">(Cap: 550)</span></div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:3px;">Last cap hike: 31st Amend. (1973) &bull; 2026 Bill raises cap to <strong>850</strong></div>
        </div>

        <div style="background:var(--green-light); border-left:4px solid var(--green-main); border-radius:var(--radius-md); padding:14px 16px;">
            <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--green-dark); letter-spacing:0.4px;">Rajya Sabha (Article 80)</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-main); margin-top:2px;">245 Seats <span style="font-size:0.82rem; font-weight:600; color:var(--text-muted);">(Cap: 250)</span></div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:3px;">Last change: J&amp;K Reorg. Act, 2019 (4th Schedule) &bull; Unchanged in 2026</div>
        </div>

        <div style="background:var(--navy-light); border-left:4px solid var(--navy-accent); border-radius:var(--radius-md); padding:14px 16px;">
            <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--navy-accent); letter-spacing:0.4px;">132nd Amendment Bill, 2026</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-main); margin-top:2px;">550 &rarr; 850 LS Cap</div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:3px;">Passed LS (1 Dec) &amp; RS (3 Dec 2026) &bull; +50% seats &amp; 2051 freeze</div>
        </div>

        <div style="background:var(--bg-light); border-left:4px solid #b91c1c; border-radius:var(--radius-md); padding:14px 16px;">
            <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; color:#b91c1c; letter-spacing:0.4px;">Constitutional Safeguard</div>
            <div style="font-size:1.35rem; font-weight:800; color:var(--navy-main); margin-top:2px;">No Joint Sitting</div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:3px;">Separate Special Majority in LS &amp; RS + &ge;50% State ratification</div>
        </div>
    </div>

    <!-- Section 1: Constitutional Amendment Process (Article 368) -->
    <section id="amendment-process" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--navy-accent); padding:24px; margin-bottom:30px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <div>
                <div style="display:inline-flex; align-items:center; gap:6px; background:var(--navy-light); color:var(--navy-accent); padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                    <i class="fas fa-book-bookmark"></i> Part XX &bull; Article 368 Procedure
                </div>
                <h2 class="section-title" style="margin-bottom:4px;">
                    <i class="fas fa-diagram-project" style="color:var(--navy-accent);"></i> 1. How India’s Constitution Is Amended
                </h2>
                <p style="font-size:0.88rem; color:var(--text-secondary); margin:0;">
                    The Constitution provides <strong>three legislative thresholds</strong> depending on whether an amendment is administrative, general constitutional, or affects federal representation.
                </p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <span class="badge-tag badge-verified" style="padding:6px 12px; font-size:0.8rem;">
                    <i class="fas fa-gavel"></i> Kesavananda Bharati (1973) Basic Structure
                </span>
            </div>
        </div>

        <!-- 3 Methods Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:18px; margin-bottom:24px;">
            <div style="background:#FBFBFC; border:1px solid var(--border-color); border-top:3px solid var(--green-main); border-radius:var(--radius-md); padding:18px; display:flex; flex-direction:column;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                    <h3 style="font-size:0.98rem; font-weight:700; color:var(--navy-main); margin:0;">A. Simple Majority</h3>
                    <span class="badge-tag badge-elected" style="font-size:0.7rem;">Outside Art. 368</span>
                </div>
                <p style="font-size:0.83rem; color:var(--text-secondary); line-height:1.55; margin-bottom:12px; flex:1;">
                    Passed by more than <strong>50% of members present and voting</strong> in each House (like an ordinary bill). Under <strong>Article 4</strong>, these are not treated as formal amendments under Article 368.
                </p>
                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:8px 10px; font-size:0.75rem; color:var(--navy-main); line-height:1.45;">
                    <strong>Used For:</strong><br>
                    &bull; Formation of new States &amp; altering boundaries (Arts. 3 &amp; 4)<br>
                    &bull; Updating <strong>Fourth Schedule (Rajya Sabha seats)</strong> during State Reorganisations<br>
                    &bull; Creating or abolishing State Legislative Councils (Art. 169)
                </div>
            </div>

            <div style="background:#FBFBFC; border:1px solid var(--border-color); border-top:3px solid var(--saffron-main); border-radius:var(--radius-md); padding:18px; display:flex; flex-direction:column;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                    <h3 style="font-size:0.98rem; font-weight:700; color:var(--navy-main); margin:0;">B. Special Majority</h3>
                    <span class="badge-tag badge-verified" style="font-size:0.7rem;">Art. 368(2)</span>
                </div>
                <p style="font-size:0.83rem; color:var(--text-secondary); line-height:1.55; margin-bottom:12px; flex:1;">
                    Requires <strong>both</strong> conditions simultaneously in each House separately: (1) &gt;50% of the <strong>total membership</strong> of the House, AND (2) <strong>&ge;2/3rds of members present and voting</strong>.
                </p>
                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:8px 10px; font-size:0.75rem; color:var(--navy-main); line-height:1.45;">
                    <strong>Used For:</strong><br>
                    &bull; Fundamental Rights (Part III)<br>
                    &bull; Directive Principles of State Policy (Part IV)<br>
                    &bull; All other provisions not affecting federal distribution
                </div>
            </div>

            <div style="background:#FBFBFC; border:1px solid var(--border-color); border-top:3px solid var(--navy-accent); border-radius:var(--radius-md); padding:18px; display:flex; flex-direction:column;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                    <h3 style="font-size:0.98rem; font-weight:700; color:var(--navy-main); margin:0;">C. Special Majority + States</h3>
                    <span class="badge-tag badge-unverified" style="font-size:0.7rem;">Proviso to Art. 368(2)</span>
                </div>
                <p style="font-size:0.83rem; color:var(--text-secondary); line-height:1.55; margin-bottom:12px; flex:1;">
                    Passed by <strong>Special Majority</strong> in both Houses of Parliament AND ratified by resolutions of <strong>at least half (&ge;50%) of State Legislatures</strong> by simple majority before Presidential assent.
                </p>
                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-radius:var(--radius-sm); padding:8px 10px; font-size:0.75rem; color:var(--navy-main); line-height:1.45;">
                    <strong>Mandatory For:</strong><br>
                    &bull; <strong>Representation of States in Parliament (Arts. 81, 82, 170)</strong> &mdash; e.g., <strong>132nd Amendment Bill, 2026</strong><br>
                    &bull; Presidential election (Arts. 54, 55), Supreme Court / High Courts, 7th Schedule &amp; Art. 368
                </div>
            </div>
        </div>

        <!-- Step-by-Step Parliamentary Procedure -->
        <div style="background:linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:18px;">
            <h3 style="font-size:0.96rem; font-weight:700; color:var(--navy-main); margin:0 0 12px 0; display:flex; align-items:center; gap:6px;">
                <i class="fas fa-list-ol" style="color:var(--saffron-main);"></i> Step-by-Step Parliamentary Passage Under Article 368
            </h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-left:3px solid var(--saffron-main); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.72rem; font-weight:800; color:var(--saffron-dark); text-transform:uppercase;">Step 1 &bull; Introduction</div>
                    <strong style="color:var(--navy-main); font-size:0.86rem; display:block; margin:3px 0;">Either House of Parliament</strong>
                    <span style="font-size:0.76rem; color:var(--text-secondary); line-height:1.45; display:block;">Introduced in Lok Sabha or Rajya Sabha by a Minister or Private Member; <strong>no prior Presidential permission</strong> required.</span>
                </div>

                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-left:3px solid var(--navy-accent); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.72rem; font-weight:800; color:var(--navy-accent); text-transform:uppercase;">Step 2 &bull; Separate Vote</div>
                    <strong style="color:var(--navy-main); font-size:0.86rem; display:block; margin:3px 0;">Special Majority (No Joint Sitting)</strong>
                    <span style="font-size:0.76rem; color:var(--text-secondary); line-height:1.45; display:block;">Each House must pass separately (&gt;50% total + &ge;2/3 present &amp; voting). <strong>No Joint Sitting</strong> is permitted if deadlocked.</span>
                </div>

                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-left:3px solid #7C3AED; border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.72rem; font-weight:800; color:#6D28D9; text-transform:uppercase;">Step 3 &bull; Federal Consent</div>
                    <strong style="color:var(--navy-main); font-size:0.86rem; display:block; margin:3px 0;">&ge;50% State Ratification</strong>
                    <span style="font-size:0.76rem; color:var(--text-secondary); line-height:1.45; display:block;">If altering federal clauses (such as MP/MLA seat representation), at least half of State Assemblies must pass simple-majority resolutions.</span>
                </div>

                <div style="background:#FFFFFF; border:1px solid var(--border-color); border-left:3px solid var(--green-main); border-radius:var(--radius-sm); padding:12px;">
                    <div style="font-size:0.72rem; font-weight:800; color:var(--green-dark); text-transform:uppercase;">Step 4 &bull; Enactment</div>
                    <strong style="color:var(--navy-main); font-size:0.86rem; display:block; margin:3px 0;">Mandatory Presidential Assent</strong>
                    <span style="font-size:0.76rem; color:var(--text-secondary); line-height:1.45; display:block;">Per the <strong>24th Amendment (1971)</strong>, the President <em>must</em> give assent (cannot withhold or return). Subject to Basic Structure judicial review.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Lok Sabha Seat Amendments -->
    <section id="lok-sabha-seats" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--saffron-main); padding:24px; margin-bottom:30px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <div>
                <div style="display:inline-flex; align-items:center; gap:6px; background:var(--saffron-light); color:var(--saffron-dark); padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                    <i class="fas fa-users"></i> House of the People &bull; Articles 81, 82 &amp; 331
                </div>
                <h2 class="section-title" style="margin-bottom:4px;">
                    <i class="fas fa-landmark-flag" style="color:var(--saffron-main);"></i> 2. Amendments Changing Lok Sabha MP Seats
                </h2>
                <p style="font-size:0.88rem; color:var(--text-secondary); margin:0;">
                    Complete chronological history of Lok Sabha seat ceilings from 1950 to the latest <strong>132nd Constitutional Amendment Bill, 2026</strong>.
                </p>
            </div>
            <span class="badge-tag badge-elected" style="padding:6px 12px; font-size:0.8rem;">Current Elected: 543 &bull; 2026 Proposed Cap: 850</span>
        </div>

        <div class="table-container" style="border:1px solid var(--border-color); border-radius:var(--radius-md); overflow-x:auto;">
            <table class="data-table" style="margin:0;">
                <thead>
                    <tr>
                        <th style="min-width:190px;">Amendment / Act</th>
                        <th style="min-width:140px;">Year &amp; Status</th>
                        <th style="min-width:170px;">Lok Sabha Seat Limit</th>
                        <th style="min-width:300px;">Key Constitutional Impact</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong style="color:var(--navy-main);">Original Constitution (Art. 81)</strong></td>
                        <td>1950 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>Up to 500</strong></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Direct election from territorial constituencies in States; up to 2 nominated Anglo-Indian seats (Art. 331).</span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">7th Constitutional Amendment</strong></td>
                        <td>1956 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>520</strong> <span style="font-size:0.75rem; color:var(--text-muted);">(500 States + 20 UTs)</span></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Reorganized States &amp; UTs; added explicit representation quota of up to 20 seats for Union Territories.</span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">14th Constitutional Amendment</strong></td>
                        <td>1962 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>525</strong> <span style="font-size:0.75rem; color:var(--text-muted);">(500 States + 25 UTs)</span></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Increased UT maximum representation from 20 to 25 following integration of Puducherry, Goa, Daman &amp; Diu.</span></td>
                    </tr>
                    <tr style="background:var(--saffron-light);">
                        <td><strong style="color:var(--saffron-dark);">31st Constitutional Amendment</strong></td>
                        <td>1973 <span class="badge-tag badge-elected" style="font-size:0.68rem;">Last Cap Hike Enacted</span></td>
                        <td><strong style="color:var(--saffron-dark);">545</strong> <span style="font-size:0.75rem; color:var(--text-secondary);">(525 States + 20 UTs)</span></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Increased State seats from 500 to 525 and reduced UT seats from 25 to 20 based on 1971 Census. <em>(Goa Reorg. Act 1987 later set ceiling to 550 + 2 nominated).</em></span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">42nd Constitutional Amendment</strong></td>
                        <td>1976 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>Frozen at 1971 Census</strong></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Froze inter-state allocation of Lok Sabha &amp; Assembly seats at 1971 Census level until 2001 to support population stabilization.</span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">84th &amp; 87th Amendments</strong></td>
                        <td>2001 / 2003 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>543 Elected Frozen till 2026</strong></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">84th extended total seat freeze until first census after 2026; 87th permitted intra-state boundary redrawing on 2001 Census.</span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">104th Constitutional Amendment</strong></td>
                        <td>2019 (eff. Jan 2020) <span class="badge-tag badge-verified" style="font-size:0.68rem;">Last Enacted Seat Change</span></td>
                        <td><strong>Max Cap: 550</strong> <span style="font-size:0.75rem; color:var(--text-muted);">(543 Elected)</span></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Discontinued the 2 nominated Anglo-Indian seats in Lok Sabha (Art. 331) and State Assemblies (Art. 333), reducing effective max from 552 to 550.</span></td>
                    </tr>
                    <tr>
                        <td><strong style="color:var(--navy-main);">106th Amendment (Nari Shakti)</strong></td>
                        <td>2023 <span class="badge-tag badge-verified" style="font-size:0.68rem;">Enacted</span></td>
                        <td><strong>33% Women’s Quota</strong></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);">Inserted Arts. 330A &amp; 332A reserving one-third of Lok Sabha &amp; Assembly seats for women, linked to delimitation.</span></td>
                    </tr>
                    <tr style="background:var(--navy-light);">
                        <td><strong style="color:var(--navy-accent);">132nd Amendment Bill, 2026 &amp; Delimitation (Second) Bill, 2026</strong></td>
                        <td>Dec 2026 <span class="badge-tag badge-elected" style="font-size:0.68rem;">Passed LS &amp; RS • Ratification</span></td>
                        <td><strong style="color:var(--navy-accent);">Max Cap: 850</strong> <span style="font-size:0.75rem; color:var(--text-secondary);">(815 States + 35 UTs)</span></td>
                        <td><span style="font-size:0.82rem; color:var(--text-secondary);"><strong>Latest Seat-Expansion Reform:</strong> Raises Lok Sabha ceiling from 550 to <strong>850</strong> and State Assembly ceiling from 500 to <strong>650</strong>; mandates a uniform <strong>50% seat increase</strong> per State/UT in first delimitation; extends inter-state freeze until <strong>2051</strong>; operationalizes 33% Women’s Reservation.</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 3: Rajya Sabha Seat Amendments (Art. 80 & Fourth Schedule) -->
    <section id="rajya-sabha-seats" style="background:#FFFFFF; border-radius:var(--radius-lg); border:1px solid var(--border-color); border-top:4px solid var(--green-main); padding:24px; margin-bottom:30px; box-shadow:var(--shadow-sm);">
        <div class="section-header" style="flex-wrap:wrap; gap:12px; margin-bottom:18px;">
            <div>
                <div style="display:inline-flex; align-items:center; gap:6px; background:var(--green-light); color:var(--green-dark); padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                    <i class="fas fa-landmark"></i> Council of States &bull; Article 80 &amp; Fourth Schedule
                </div>
                <h2 class="section-title" style="margin-bottom:4px;">
                    <i class="fas fa-scroll" style="color:var(--green-main);"></i> 3. Rajya Sabha Seat Changes (Article 80 &amp; Fourth Schedule)
                </h2>
                <p style="font-size:0.88rem; color:var(--text-secondary); margin:0;">
                    Why the Rajya Sabha cap remains <strong>250</strong> while individual State quotas in the Fourth Schedule are updated by Simple Majority under Article 4.
                </p>
            </div>
            <span class="badge-tag badge-verified" style="padding:6px 12px; font-size:0.8rem;">Current: 245 (233 Elected + 12 Nominated) &bull; Cap: 250</span>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:18px; margin-bottom:18px;">
            <div style="background:#FBFBFC; border:1px solid var(--border-color); border-top:3px solid var(--green-main); border-radius:var(--radius-md); padding:18px;">
                <h3 style="font-size:0.98rem; font-weight:700; color:var(--navy-main); margin:0 0 10px 0;">
                    Constitutional Structure (Article 80)
                </h3>
                <ul style="margin:0; padding-left:18px; font-size:0.83rem; color:var(--text-secondary); line-height:1.6;">
                    <li><strong>Maximum Ceiling:</strong> Fixed at <strong>250 members</strong> since 1950 (up to 238 representatives of States &amp; UTs + 12 nominated by the President for literature, science, art &amp; social service).</li>
                    <li><strong>Actual Strength:</strong> Currently <strong>245 members</strong> (225 from States, 8 from UTs of Delhi, Puducherry &amp; J&amp;K, and 12 nominated).</li>
                    <li><strong>2026 Delimitation Status:</strong> The <strong>132nd Amendment Bill, 2026</strong> expands Lok Sabha (550&rarr;850) and State Assemblies (500&rarr;650), leaving Article 80’s <strong>250 Rajya Sabha ceiling unchanged</strong>.</li>
                </ul>
            </div>

            <div style="background:#FBFBFC; border:1px solid var(--border-color); border-top:3px solid var(--saffron-main); border-radius:var(--radius-md); padding:18px;">
                <h3 style="font-size:0.98rem; font-weight:700; color:var(--navy-main); margin:0 0 10px 0;">
                    Last Changes to Rajya Sabha Seats (Fourth Schedule)
                </h3>
                <ul style="margin:0; padding-left:18px; font-size:0.83rem; color:var(--text-secondary); line-height:1.6;">
                    <li><strong>Jammu &amp; Kashmir Reorganisation Act, 2019 (Last Change):</strong> Amended the Fourth Schedule under Article 4 (Simple Majority) to allocate 4 seats to the UT of J&amp;K and 0 to Ladakh, keeping total strength at 245.</li>
                    <li><strong>Andhra Pradesh Reorganisation Act, 2014:</strong> Split undivided Andhra Pradesh’s 18 Rajya Sabha seats into <strong>11 (Andhra Pradesh)</strong> and <strong>7 (Telangana)</strong>.</li>
                    <li><strong>2000 State Reorganisations:</strong> Reallocated Fourth Schedule seats upon creation of Chhattisgarh (5), Jharkhand (6), and Uttarakhand (3) from MP, Bihar, and UP.</li>
                </ul>
            </div>
        </div>

        <div style="padding:12px 14px; background:#F8FAFC; border-radius:var(--radius-sm); border:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <span style="font-size:0.82rem; color:var(--navy-main);">
                <i class="fas fa-database" style="color:var(--saffron-main); margin-right:5px;"></i>
                Explore live profiles of all <strong>789 Lok Sabha &amp; Rajya Sabha MPs</strong> and download the 2026 Bills in the Elections Hub.
            </span>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?= get_site_url('elections#mp-directory') ?>" class="btn-primary-tiranga" style="font-size:0.78rem; padding:6px 12px;">
                    <i class="fas fa-landmark"></i> Browse MP Directory
                </a>
                <a href="<?= get_site_url('assets/docs/the-delimitation-second-bill-2026.pdf') ?>" target="_blank" download class="btn-profile-view" style="font-size:0.78rem; padding:6px 12px;">
                    <i class="fas fa-file-pdf" style="color:#046A38;"></i> Official Bill 159-C PDF
                </a>
                <a href="https://sansad.in/getFile/BillsTexts/LSBillTexts/PassedLoksabha/1591222026100549AM.pdf?source=legislation" target="_blank" rel="noopener noreferrer" class="btn-profile-view" style="font-size:0.78rem; padding:6px 12px;">
                    <i class="fas fa-external-link-alt"></i> Sansad Source (159-C)
                </a>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
