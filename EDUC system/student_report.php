<?php
session_start();
include "sistem.php";

// Only students allowed
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'] ?? 0;
if (!$student_id) {
    $uname = $_SESSION['username'];
    $row = $conn->query("SELECT id FROM users WHERE username='$uname' AND role='student'")->fetch_assoc();
    $student_id = $row['id'] ?? 0;
}

// ─── STUDENT PROFILE (including department) ──────────────────
$profile = $conn->query("
    SELECT u.id, u.full_name, u.email, u.phone, u.ic_number, u.address,
           d.department_name
    FROM users u
    LEFT JOIN departments d ON d.id = u.id   -- adjust column name if different
    WHERE u.id = $student_id AND u.role='student'
")->fetch_assoc();

// ─── REGISTRATION STATS ──────────────────────────────────────
$total_reg     = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE user_id = $student_id")->fetch_assoc()['c'];
$total_approved = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE user_id = $student_id AND status='approved'")->fetch_assoc()['c'];
$total_pending  = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE user_id = $student_id AND status='pending'")->fetch_assoc()['c'];
$total_rejected = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE user_id = $student_id AND status='rejected'")->fetch_assoc()['c'];

$total_credits = (int)$conn->query("
    SELECT SUM(c.course_credit) AS total
    FROM registrations r
    JOIN courses c ON r.course_id = c.id
    WHERE r.user_id = $student_id AND r.status = 'approved'
")->fetch_assoc()['total'] ?? 0;

// ─── ALL REGISTRATIONS (including status) ──────────────────
$all_registrations = $conn->query("
    SELECT
        r.reg_id,
        c.course_code,
        c.course_name,
        c.course_credit,
        c.course_class,
        c.course_kuota,
        r.created_at AS registration_date,
        r.status,
        (
            SELECT COUNT(*) 
            FROM registrations r2 
            WHERE r2.course_id = c.id 
              AND r2.status = 'approved'
        ) AS total_enrolled
    FROM registrations r
    JOIN courses c ON r.course_id = c.id
    WHERE r.user_id = $student_id
    ORDER BY r.status DESC, c.course_code
");

$generated = date('d F Y, H:i');
$admin_name = htmlspecialchars($_SESSION['username']);
$doc_no = 'STU-PERSONAL-' . date('Y') . '-' . str_pad(date('z'), 3, '0', STR_PAD_LEFT);
$rev = 'Rev. 01';
$days_map = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

// ─── compute percentages for status bars ──────────────────
$appr_pct = $total_reg > 0 ? round($total_approved / $total_reg * 100) : 0;
$pend_pct = $total_reg > 0 ? round($total_pending / $total_reg * 100) : 0;
$rej_pct  = $total_reg > 0 ? round($total_rejected / $total_reg * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $doc_no ?> — My Student Report</title>
<style>
/* ─── RESET & BASE ─────────────────────────────────────────── */
* { margin:0; padding:0; box-sizing:border-box; }
body {
  font-family: 'Segoe UI', Roboto, -apple-system, BlinkMacSystemFont, sans-serif;
  background: #eef2f7;
  color: #1e293b;
  font-size: 13px;
  line-height: 1.6;
  padding: 20px;
}

/* ─── TOOLBAR ──────────────────────────────────────────────── */
.toolbar {
  background: linear-gradient(135deg, #0f172a, #1e293b);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 28px;
  height: 54px;
  border-radius: 12px 12px 0 0;
  margin: 0 auto;
  max-width: 1020px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.toolbar-left { display:flex; align-items:center; gap:18px; }
.toolbar-title {
  font-weight: 600;
  font-size: 14px;
  color: #94a3b8;
  letter-spacing: 0.3px;
}
.toolbar-docno {
  font-family: 'SF Mono', 'Courier New', monospace;
  font-size: 11px;
  color: #64748b;
  background: rgba(255,255,255,0.06);
  padding: 4px 12px;
  border-radius: 20px;
}
.tbtn {
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  padding: 6px 16px;
  border-radius: 8px;
  cursor: pointer;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: 0.15s ease;
  border: 1px solid transparent;
}
.tbtn-back {
  color: #cbd5e1;
  border-color: #334155;
  background: transparent;
}
.tbtn-back:hover { background: #334155; color: #fff; }
.tbtn-print {
  background: #fff;
  color: #0f172a;
  border-color: #fff;
  margin-left: 6px;
}
.tbtn-print:hover { background: #e2e8f0; }

/* ─── PAGE CONTAINER ───────────────────────────────────────── */
.page {
  max-width: 1020px;
  margin: 0 auto 40px;
  background: #ffffff;
  border-radius: 0 0 16px 16px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.06);
  overflow: hidden;
}

/* ─── ISO TITLE BLOCK ────────────────────────────────────── */
.title-block {
  background: #f8fafc;
  border-bottom: 2px solid #e2e8f0;
}
.title-block table {
  width: 100%;
  border-collapse: collapse;
}
.title-block td {
  padding: 18px 20px;
  vertical-align: top;
  border: none;
}
.tb-logo-cell {
  width: 120px;
  text-align: center;
  border-right: 2px solid #e2e8f0 !important;
}
.tb-logo-box {
  width: 80px;
  height: 80px;
  border: 2px solid #1e293b;
  border-radius: 50%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  background: #fff;
}
.tb-logo-letter {
  font-size: 34px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1;
}
.tb-logo-word {
  font-size: 8px;
  font-weight: 700;
  letter-spacing: 2px;
  color: #475569;
  margin-top: 2px;
}
.tb-org-cell {
  padding-left: 24px !important;
  border-right: 2px solid #e2e8f0 !important;
}
.tb-org-name {
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}
.tb-org-div {
  font-size: 12px;
  color: #64748b;
}
.tb-doc-title {
  font-size: 16px;
  font-weight: 700;
  color: #2563eb;
  margin-top: 10px;
  padding-top: 8px;
  border-top: 2px solid #dbeafe;
}
.tb-meta-cell {
  width: 240px;
}
.tb-meta-row {
  display: flex;
  border-bottom: 1px solid #e2e8f0;
}
.tb-meta-row:last-child { border-bottom: none; }
.tb-meta-label {
  width: 80px;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #94a3b8;
  background: #f1f5f9;
  padding: 6px 10px;
  border-right: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
}
.tb-meta-val {
  font-size: 12px;
  font-weight: 600;
  padding: 6px 12px;
  flex: 1;
  color: #1e293b;
}

/* ─── SECTION HEADER ────────────────────────────────────── */
.sec-hd {
  display: flex;
  align-items: stretch;
  background: #f1f5f9;
  border-left: 6px solid #2563eb;
  border-bottom: 1px solid #e2e8f0;
}
.sec-clause {
  background: #2563eb;
  color: #fff;
  font-weight: 700;
  font-size: 13px;
  padding: 10px 18px;
  display: flex;
  align-items: center;
  letter-spacing: 0.3px;
  border-right: 1px solid #1d4ed8;
  font-family: 'SF Mono', monospace;
}
.sec-title {
  font-size: 14px;
  font-weight: 700;
  color: #0f172a;
  padding: 10px 22px;
  display: flex;
  align-items: center;
  text-transform: uppercase;
  letter-spacing: 0.8px;
}
.sec-body {
  padding: 24px 28px;
  border-bottom: 1px solid #e2e8f0;
}
.sec-body:last-of-type { border-bottom: none; }

/* ─── PROFILE INFO ───────────────────────────────────────── */
.profile-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 18px 40px;
  padding: 6px 0;
  background: #f8fafc;
  border-radius: 12px;
  padding: 16px 20px;
  border: 1px solid #e2e8f0;
}
.profile-grid div {
  font-size: 14px;
}
.profile-grid strong {
  color: #475569;
  font-weight: 600;
  margin-right: 6px;
}

/* ─── STATUS BADGES ──────────────────────────────────────── */
.badge-approved {
  background: #dcfce7; color: #166534; padding: 3px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
}
.badge-pending {
  background: #fef9c3; color: #854d0e; padding: 3px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
}
.badge-rejected {
  background: #fee2e2; color: #991b1b; padding: 3px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
}

/* ─── TABLES ─────────────────────────────────────────────── */
.dt-wrap {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.02);
}
.dt {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.dt thead {
  background: #f1f5f9;
}
.dt th {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #475569;
  padding: 10px 12px;
  text-align: left;
  border-bottom: 2px solid #e2e8f0;
}
.dt td {
  padding: 9px 12px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
}
.dt tbody tr:last-child td { border-bottom: none; }
.dt tbody tr:hover { background: #f8fafc; }
.dt tbody tr:nth-child(even) { background: #fafcff; }
.tc { text-align: center; }
.fw { font-weight: 600; }
.rownum {
  font-family: 'SF Mono', monospace;
  font-size: 10px;
  color: #94a3b8;
  text-align: center;
}
.code-tag {
  font-family: 'SF Mono', monospace;
  font-size: 11px;
  background: #eef2ff;
  border: 1px solid #c7d2fe;
  padding: 2px 10px;
  border-radius: 20px;
  color: #1e40af;
  display: inline-block;
  white-space: nowrap;
}

/* ─── METRICS BOX (status breakdown) ─────────────────────── */
.metrics-box {
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px 20px;
  margin-top: 18px;
  background: #fafcff;
}
.metrics-box-title {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #94a3b8;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 8px;
  margin-bottom: 14px;
}
.metric-row {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
}
.metric-row:last-child { margin-bottom: 0; }
.metric-label {
  font-size: 12px;
  font-weight: 600;
  width: 80px;
  flex-shrink: 0;
}
.metric-track {
  flex: 1;
  height: 14px;
  background: #e8e8f0;
  border: 1px solid #d1d5db;
  border-radius: 20px;
  overflow: hidden;
}
.metric-fill { height: 100%; }
.metric-val {
  font-family: 'SF Mono', monospace;
  font-size: 12px;
  width: 46px;
  text-align: right;
  flex-shrink: 0;
}

/* ─── DISCLAIMER & APPROVAL ──────────────────────────────── */
.disclaimer {
  font-size: 11px;
  color: #475569;
  background: #f8fafc;
  padding: 14px 18px;
  border-left: 4px solid #2563eb;
  border-radius: 8px;
  margin-bottom: 22px;
  border: 1px solid #e2e8f0;
  border-left-width: 4px;
}
.approval-table {
  width: 100%;
  border-collapse: collapse;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
}
.approval-table th {
  background: #f1f5f9;
  border-bottom: 2px solid #e2e8f0;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #475569;
  padding: 10px 16px;
  text-align: left;
}
.approval-table td {
  border-bottom: 1px solid #e2e8f0;
  padding: 10px 16px;
  font-size: 13px;
}
.sig-name-cell { font-weight: 700; font-size: 14px; color: #0f172a; }
.sig-space { height: 44px; }

/* ─── FOOTER ──────────────────────────────────────────────── */
.doc-footer {
  background: #0f172a;
  padding: 12px 28px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: #94a3b8;
  font-size: 11px;
}
.df-l { font-weight: 600; color: #e2e8f0; }
.df-c {
  font-family: 'SF Mono', monospace;
  font-size: 10px;
  letter-spacing: 0.3px;
  text-align: center;
}
.df-r { text-align: right; }

/* ─── PRINT STYLES ───────────────────────────────────────── */
@media print {
  body { background: #fff; padding: 0; }
  .toolbar { display: none; }
  .page { max-width: 100%; margin: 0; border-radius: 0; box-shadow: none; }
  .dt tbody tr:nth-child(even) { background: #f9fafb; }
  .sec-hd { break-inside: avoid; }
  tr { break-inside: avoid; }
}
</style>
</head>
<body>

<!-- TOOLBAR -->
<div class="toolbar">
  <div class="toolbar-left">
    <span class="toolbar-title">EDUC System</span>
    <span style="color:#334155">|</span>
    <span class="toolbar-docno"><?= $doc_no ?></span>
  </div>
  <div>
    <a href="dashboard.php" class="tbtn tbtn-back">&#8592; Dashboard</a>
    <button class="tbtn tbtn-print" onclick="window.print()">&#9113; Print / Export PDF</button>
  </div>
</div>

<div class="page">

  <!-- ISO TITLE BLOCK -->
  <div class="title-block">
    <table>
      <tr>
        <td class="tb-logo-cell">
          <div class="tb-logo-box">
            <div class="tb-logo-letter">E</div>
            <div class="tb-logo-word">EDUC</div>
          </div>
        </td>
        <td class="tb-org-cell">
          <div class="tb-org-name">EDUC Educational Management System</div>
          <div class="tb-org-div">Academic Administration Division</div>
          <div class="tb-doc-title">Personal Student Report</div>
        </td>
        <td class="tb-meta-cell">
          <div class="tb-meta-row"><div class="tb-meta-label">Doc. No.</div><div class="tb-meta-val"><?= $doc_no ?></div></div>
          <div class="tb-meta-row"><div class="tb-meta-label">Revision</div><div class="tb-meta-val"><?= $rev ?></div></div>
          <div class="tb-meta-row"><div class="tb-meta-label">Date</div><div class="tb-meta-val"><?= date('d/m/Y') ?></div></div>
          <div class="tb-meta-row"><div class="tb-meta-label">Session</div><div class="tb-meta-val"><?= date('Y') ?>/<?= date('Y')+1 ?></div></div>
          <div class="tb-meta-row"><div class="tb-meta-label">Prepared</div><div class="tb-meta-val"><?= $admin_name ?></div></div>
          <div class="tb-meta-row"><div class="tb-meta-label">Class.</div><div class="tb-meta-val">INTERNAL</div></div>
        </td>
      </tr>
    </table>
  </div>

  <!-- 1.0 PROFILE OVERVIEW -->
  <div class="sec-hd">
    <div class="sec-clause">1.0</div>
    <div class="sec-title">Personal Information</div>
  </div>
  <div class="sec-body">
    <div class="profile-grid">
      <div><strong>Student ID:</strong> <?= htmlspecialchars($profile['student_id'] ?? '—') ?></div>
      <div><strong>Full Name:</strong> <?= htmlspecialchars($profile['full_name'] ?? '—') ?></div>
      <div><strong>Department:</strong> <?= htmlspecialchars($profile['department_name'] ?? '—') ?></div>
      <div><strong>Email:</strong> <?= htmlspecialchars($profile['email'] ?? '—') ?></div>
      <div><strong>Phone:</strong> <?= htmlspecialchars($profile['phone'] ?? '—') ?></div>
      <div><strong>IC Number:</strong> <?= htmlspecialchars($profile['ic_number'] ?? '—') ?></div>
      <div><strong>Address:</strong> <?= htmlspecialchars($profile['address'] ?? '—') ?></div>
    </div>
  </div>

  <!-- 2.0 REGISTRATION SUMMARY -->
  <div class="sec-hd">
    <div class="sec-clause">2.0</div>
    <div class="sec-title">Registration Overview</div>
  </div>
  <div class="sec-body">
    <div style="display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 16px;">
      <div><strong>Total Applications:</strong> <?= $total_reg ?></div>
      <div><strong>Approved:</strong> <?= $total_approved ?></div>
      <div><strong>Pending:</strong> <?= $total_pending ?></div>
      <div><strong>Rejected:</strong> <?= $total_rejected ?></div>
      <div><strong>Total Credits (Approved):</strong> <?= $total_credits ?></div>
    </div>

    <?php if ($total_reg > 0): ?>
    <div class="metrics-box">
      <div class="metrics-box-title">Status Breakdown</div>
      <div class="metric-row">
        <span class="metric-label">Approved</span>
        <div class="metric-track"><div class="metric-fill" style="width:<?= $appr_pct ?>%;background:#16a34a;"></div></div>
        <span class="metric-val" style="color:#16a34a;"><?= $appr_pct ?>%</span>
      </div>
      <div class="metric-row">
        <span class="metric-label">Pending</span>
        <div class="metric-track"><div class="metric-fill" style="width:<?= $pend_pct ?>%;background:#d97706;"></div></div>
        <span class="metric-val" style="color:#d97706;"><?= $pend_pct ?>%</span>
      </div>
      <div class="metric-row">
        <span class="metric-label">Rejected</span>
        <div class="metric-track"><div class="metric-fill" style="width:<?= $rej_pct ?>%;background:#dc2626;"></div></div>
        <span class="metric-val" style="color:#dc2626;"><?= $rej_pct ?>%</span>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- 3.0 COURSE REGISTRATIONS (ALL STATUSES) -->
  <div class="sec-hd">
    <div class="sec-clause">3.0</div>
    <div class="sec-title">All Course Registrations</div>
  </div>
  <div class="sec-body">
    <?php if ($all_registrations->num_rows == 0): ?>
      <p style="color:#94a3b8;padding:20px;text-align:center;border:1px dashed #d1d5db;">You have not submitted any course registrations yet.</p>
    <?php else: ?>
    <div class="dt-wrap">
      <table class="dt">
        <thead>
          <tr>
            <th>No.</th><th>Code</th><th>Course Name</th><th>Class</th><th class="tc">Credits</th>
            <th class="tc">Quota</th><th class="tc">Enrolled</th><th>Registered On</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; while ($row = $all_registrations->fetch_assoc()):
            $status_class = '';
            $status_label = ucfirst($row['status']);
            if ($row['status'] == 'approved')   $status_class = 'badge-approved';
            elseif ($row['status'] == 'pending') $status_class = 'badge-pending';
            elseif ($row['status'] == 'rejected') $status_class = 'badge-rejected';
          ?>
          <tr>
            <td class="rownum"><?= $no++ ?></td>
            <td><span class="code-tag"><?= htmlspecialchars($row['course_code']) ?></span></td>
            <td class="fw"><?= htmlspecialchars($row['course_name']) ?></td>
            <td><?= htmlspecialchars($row['course_class']) ?></td>
            <td class="tc"><?= (int)$row['course_credit'] ?></td>
            <td class="tc"><?= (int)$row['course_kuota'] ?></td>
            <td class="tc fw" style="color:#2563eb;"><?= (int)$row['total_enrolled'] ?></td>
            <td style="font-size:11px;"><?= date('d/m/Y', strtotime($row['registration_date'])) ?></td>
            <td><span class="<?= $status_class ?>"><?= $status_label ?></span></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- 4.0 CERTIFICATION -->
  <div class="sec-hd">
    <div class="sec-clause">4.0</div>
    <div class="sec-title">Document Certification</div>
  </div>
  <div class="sec-body">
    <div class="disclaimer">
      This report was generated on <strong><?= $generated ?></strong> and reflects your personal course registrations. It is classified <strong>INTERNAL</strong> and intended for your own reference. Reference: <strong><?= $doc_no ?></strong>.
    </div>
    <table class="approval-table">
      <thead>
        <tr>
          <th style="width:33%">Prepared By</th>
          <th style="width:33%">Verified By</th>
          <th style="width:34%">Approved By</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="sig-name-cell"><?= htmlspecialchars($profile['full_name'] ?? 'Student') ?></td>
          <td class="sig-name-cell">Academic Registrar</td>
          <td class="sig-name-cell">Dean / Director</td>
        </tr>
        <tr>
          <td style="font-size:10px;color:#64748b;">Role: Student</td>
          <td style="font-size:10px;color:#64748b;">Role: Academic Affairs</td>
          <td style="font-size:10px;color:#64748b;">Role: Senior Management</td>
        </tr>
        <tr><td class="sig-space"></td><td class="sig-space"></td><td class="sig-space"></td></tr>
        <tr>
          <td style="font-size:10px;color:#94a3b8;">Signature &amp; Date</td>
          <td style="font-size:10px;color:#94a3b8;">Signature &amp; Date</td>
          <td style="font-size:10px;color:#94a3b8;">Signature &amp; Date</td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- FOOTER -->
  <div class="doc-footer">
    <div class="df-l">EDUC Educational Management System</div>
    <div class="df-c"><?= $doc_no ?> / <?= $rev ?> &nbsp;|&nbsp; Session <?= date('Y') ?>/<?= date('Y')+1 ?> &nbsp;|&nbsp; <?= $generated ?> &nbsp;|&nbsp; INTERNAL</div>
    <div class="df-r">Page 1 of 1</div>
  </div>

</div>
</body>
</html>