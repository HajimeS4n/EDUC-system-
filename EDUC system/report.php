<?php
session_start();
include "sistem.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$total_students  = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_lecturers = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role='lecturer'")->fetch_assoc()['c'];
$total_courses   = (int)$conn->query("SELECT COUNT(*) AS c FROM courses")->fetch_assoc()['c'];
$total_sessions  = (int)$conn->query("SELECT COUNT(*) AS c FROM class_sessions")->fetch_assoc()['c'];
$total_depts     = (int)$conn->query("SELECT COUNT(*) AS c FROM departments")->fetch_assoc()['c'];

$total_reg      = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations")->fetch_assoc()['c'];
$total_pending  = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='pending'")->fetch_assoc()['c'];
$total_approved = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='approved'")->fetch_assoc()['c'];
$total_rejected = (int)$conn->query("SELECT COUNT(*) AS c FROM registrations WHERE status='rejected'")->fetch_assoc()['c'];

$course_enrol = $conn->query("
    SELECT c.course_code, c.course_name, c.course_credit, c.course_class, c.course_kuota,
           COUNT(r.reg_id) AS enrolled,
           SUM(r.status='approved') AS approved,
           SUM(r.status='pending')  AS pending,
           SUM(r.status='rejected') AS rejected
    FROM courses c
    LEFT JOIN registrations r ON r.course_id = c.id
    GROUP BY c.id
    ORDER BY enrolled DESC
");

$lecturer_list = $conn->query("
    SELECT u.id, u.full_name, u.email,
           COUNT(DISTINCT lc.course_id) AS course_count,
           COUNT(DISTINCT cs.id) AS session_count,
           GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ', ') AS codes
    FROM users u
    LEFT JOIN lecturer_courses lc ON lc.lecturer_user_id = u.id
    LEFT JOIN courses c ON c.id = lc.course_id
    LEFT JOIN class_sessions cs ON cs.lecturer_user_id = u.id
    WHERE u.role = 'lecturer'
    GROUP BY u.id
    ORDER BY u.full_name  
");

$recent_sessions = $conn->query("
    SELECT cs.session_date, cs.start_time, cs.end_time, cs.subject,
           c.course_code, u.full_name AS lecturer
    FROM class_sessions cs
    JOIN courses c ON c.id = cs.course_id
    JOIN users   u ON u.id = cs.lecturer_user_id
    ORDER BY cs.session_date DESC, cs.start_time DESC
    LIMIT 8
");

$depts = $conn->query("SELECT * FROM departments ORDER BY department_name");

$generated  = date('d F Y, H:i');
$admin_name = htmlspecialchars($_SESSION['username']);
$doc_no     = 'EDUC-RPT-' . date('Y') . '-' . str_pad(date('z'), 3, '0', STR_PAD_LEFT);
$rev        = 'Rev. 01';
$appr_pct   = $total_reg > 0 ? round($total_approved / $total_reg * 100) : 0;
$days_map   = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $doc_no ?> — Administrative Summary Report</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;500;600;700&family=Noto+Sans+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{ margin:0; padding:0; box-sizing:border-box; }

:root{
  --black:   #000000;
  --text:    #1a1a1a;
  --muted:   #555555;
  --border:  #000000;
  --border-l:#999999;
  --bg:      #ffffff;
  --bg-row:  #f5f5f5;
  --bg-head: #e8e8e8;
  --bg-hdr:  #1a1a1a;
  --green:   #1a5c30;
  --amber:   #7a4e00;
  --red:     #8b1010;
  --sans:    'Noto Sans', Arial, sans-serif;
  --mono:    'Noto Sans Mono', 'Courier New', monospace;
}

body{
  font-family: var(--sans);
  background: #d0d0d0;
  color: var(--text);
  font-size: 12px;
  line-height: 1.5;
}

/* TOOLBAR */
.toolbar{
  background: #1a1a1a;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  height: 46px;
  position: sticky;
  top: 0;
  z-index: 999;
  border-bottom: 2px solid #444;
}
.toolbar-left{ display:flex; align-items:center; gap:16px; }
.toolbar-docno{
  font-family: var(--mono);
  font-size: 11px;
  color: #aaa;
  letter-spacing: .5px;
}
.toolbar-title{
  font-size: 12px;
  font-weight: 600;
  color: #ccc;
}
.tbtn{
  font-family: var(--sans);
  font-size: 11px;
  font-weight: 600;
  padding: 6px 14px;
  cursor: pointer;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  border: 1px solid;
}
.tbtn-back{ color:#ccc; border-color:#555; background:transparent; }
.tbtn-back:hover{ background:#2a2a2a; }
.tbtn-print{ background:#fff; color:#1a1a1a; border-color:#fff; margin-left:6px; }
.tbtn-print:hover{ background:#e0e0e0; }

/* PAGE */
.page{
  background: var(--bg);
  width: 900px;
  margin: 28px auto 60px;
  border: 1px solid #888;
  box-shadow: 2px 2px 8px rgba(0,0,0,0.25);
}

/* ── COVER TABLE (ISO title block) ─────────── */
.title-block{
  border-bottom: 2px solid var(--black);
}
.title-block table{
  width: 100%;
  border-collapse: collapse;
}
.title-block td{
  border: 1px solid var(--black);
  vertical-align: top;
}
.tb-logo-cell{
  width: 110px;
  padding: 16px 14px;
  text-align: center;
  vertical-align: middle;
  border-right: 2px solid var(--black);
}
.tb-logo-box{
  width: 70px;
  height: 70px;
  border: 2px solid var(--black);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
}
.tb-logo-letter{
  font-size: 32px;
  font-weight: 700;
  color: var(--black);
  line-height: 1;
}
.tb-logo-word{
  font-size: 7px;
  font-weight: 700;
  letter-spacing: 2px;
  color: var(--black);
  margin-top: 2px;
}
.tb-org-cell{
  padding: 14px 18px;
  border-right: 2px solid var(--black);
}
.tb-org-name{
  font-size: 15px;
  font-weight: 700;
  color: var(--black);
  margin-bottom: 3px;
}
.tb-org-div{
  font-size: 11px;
  color: var(--muted);
}
.tb-doc-title{
  font-size: 13px;
  font-weight: 700;
  color: var(--black);
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid #ccc;
}
.tb-meta-cell{
  width: 220px;
  vertical-align: top;
  padding: 0;
}
.tb-meta-row{
  display: flex;
  border-bottom: 1px solid var(--black);
}
.tb-meta-row:last-child{ border-bottom: none; }
.tb-meta-label{
  width: 90px;
  min-width: 90px;
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .8px;
  color: var(--muted);
  background: var(--bg-row);
  padding: 7px 10px;
  border-right: 1px solid var(--black);
  display: flex;
  align-items: center;
}
.tb-meta-val{
  font-size: 11px;
  font-weight: 600;
  color: var(--text);
  padding: 7px 10px;
  flex: 1;
  font-family: var(--mono);
}

/* ── SECTION HEADING (ISO style) ────────────── */
.sec-hd{
  display: flex;
  align-items: stretch;
  border-top: 2px solid var(--black);
  border-bottom: 1px solid var(--black);
  background: var(--bg-head);
}
.sec-clause{
  background: var(--black);
  color: #fff;
  font-family: var(--mono);
  font-size: 11px;
  font-weight: 500;
  padding: 7px 16px;
  display: flex;
  align-items: center;
  flex-shrink: 0;
  letter-spacing: .5px;
  border-right: 1px solid #333;
}
.sec-title{
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: var(--text);
  padding: 7px 18px;
  display: flex;
  align-items: center;
}

.sec-body{
  padding: 18px 28px;
  border-bottom: 1px solid #ddd;
}

/* ── KPI TABLE (standard tabular layout) ────── */
.kpi-table{
  width: 100%;
  border-collapse: collapse;
  border: 1px solid var(--black);
}
.kpi-table th{
  background: var(--bg-head);
  border: 1px solid var(--black);
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--muted);
  padding: 7px 14px;
  text-align: center;
}
.kpi-table td{
  border: 1px solid var(--black);
  padding: 14px 18px;
  text-align: center;
  vertical-align: middle;
}
.kpi-n{
  font-size: 36px;
  font-weight: 700;
  color: var(--text);
  line-height: 1;
  font-family: var(--mono);
}
.kpi-lbl{
  font-size: 10px;
  font-weight: 600;
  color: var(--muted);
  margin-top: 5px;
  text-transform: uppercase;
  letter-spacing: .8px;
}
/* ── REG SUMMARY TABLE ──────────────────────── */
.summary-table{
  width: 100%;
  border-collapse: collapse;
  border: 1px solid var(--black);
  margin-bottom: 16px;
}
.summary-table th{
  background: var(--bg-head);
  border: 1px solid var(--black);
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  padding: 7px 12px;
  text-align: left;
  color: var(--muted);
}
.summary-table td{
  border: 1px solid var(--black);
  padding: 10px 14px;
  font-size: 12px;
  vertical-align: middle;
}
.summary-table tr:nth-child(even) td{ background: var(--bg-row); }

.bar-inline{
  display: flex;
  align-items: center;
  gap: 8px;
}
.bar-track-sm{
  flex: 1;
  height: 12px;
  background: #e8e8e8;
  border: 1px solid var(--black);
  overflow: hidden;
}
.bar-fill-sm{ height: 100%; }
/* ── MAIN DATA TABLE ────────────────────────── */
.dt-wrap{ border: 1px solid var(--black); }
.dt{
  width: 100%;
  border-collapse: collapse;
}
.dt thead tr{ background: var(--bg-head); }
.dt th{
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .8px;
  color: var(--muted);
  padding: 8px 10px;
  text-align: left;
  border: 1px solid var(--black);
  white-space: nowrap;
}
.dt td{
  padding: 8px 10px;
  border: 1px solid var(--border-l);
  font-size: 11px;
  vertical-align: middle;
}
.dt tr:nth-child(even) td{ background: var(--bg-row); }
.dt tr:hover td{ background: #eaf0fb; }
.tc{ text-align: center; }
.fw{ font-weight: 700; }
.rownum{
  font-family: var(--mono);
  font-size: 9px;
  color: #bbb;
  text-align: center;
}

.code-tag{
  font-family: var(--mono);
  font-size: 10px;
  background: #f0f0f0;
  border: 1px solid #bbb;
  padding: 1px 6px;
  color: var(--text);
  display: inline-block;
  white-space: nowrap;
}

/* Status indicators — plain bordered labels, no roundness */
.st{
  display: inline-block;
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .8px;
  padding: 2px 8px;
  border: 1px solid;
}
.st-full{ color: var(--red);   border-color: var(--red);   background: #fdf0f0; }
.st-high{ color: var(--amber); border-color: var(--amber); background: #fdf8ec; }
.st-norm{ color: var(--green); border-color: var(--green); background: #f0f8f2; }
.st-low { color: var(--muted); border-color: #bbb;         background: #f5f5f5; }
.st-active    { color: var(--green); border-color: var(--green); background: #f0f8f2; }
.st-moderate  { color: var(--amber); border-color: var(--amber); background: #fdf8ec; }
.st-unassigned{ color: var(--red);   border-color: var(--red);   background: #fdf0f0; }

.util-w{ display:flex; align-items:center; gap:6px; }
.util-pct{ font-family:var(--mono); font-size:9px; width:30px; color:var(--muted); flex-shrink:0; }
.util-bar{ width:60px; height:7px; background:#e8e8e8; border:1px solid #bbb; overflow:hidden; flex-shrink:0; }
.util-fill{ height:100%; }

/* ── APPROVAL METRICS BOX ────────────────────── */
.metrics-box{
  border: 1px solid var(--black);
  padding: 14px 18px;
  margin-top: 14px;
}
.metrics-box-title{
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--muted);
  border-bottom: 1px solid #ddd;
  padding-bottom: 8px;
  margin-bottom: 12px;
}
.metric-row{
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 10px;
}
.metric-row:last-child{ margin-bottom: 0; }
.metric-label{
  font-size: 11px;
  font-weight: 600;
  width: 80px;
  flex-shrink: 0;
}
.metric-track{
  flex: 1;
  height: 14px;
  background: #e8e8e8;
  border: 1px solid var(--black);
  overflow: hidden;
}
.metric-fill{ height: 100%; }
.metric-val{
  font-family: var(--mono);
  font-size: 11px;
  width: 42px;
  text-align: right;
  flex-shrink: 0;
}

/* ── SIGNATURE / APPROVAL TABLE ─────────────── */
.approval-table{
  width: 100%;
  border-collapse: collapse;
  border: 1px solid var(--black);
  margin-top: 20px;
}
.approval-table th{
  background: var(--bg-head);
  border: 1px solid var(--black);
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--muted);
  padding: 8px 14px;
  text-align: left;
}
.approval-table td{
  border: 1px solid var(--black);
  padding: 10px 14px;
  font-size: 12px;
}
.sig-name-cell{ font-weight: 700; font-size: 13px; }
.sig-space{ height: 40px; }

/* ── DISCLAIMER ──────────────────────────────── */
.disclaimer{
  font-size: 10px;
  color: var(--muted);
  line-height: 1.6;
  padding: 12px 14px;
  border: 1px solid #ccc;
  border-left: 3px solid var(--black);
  background: var(--bg-row);
  margin-bottom: 18px;
}

/* ── DOCUMENT FOOTER ─────────────────────────── */
.doc-footer{
  background: var(--bg-hdr);
  padding: 9px 28px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-top: 2px solid var(--black);
}
.df-l{ font-size: 11px; font-weight: 600; color: #aaa; }
.df-c{ font-family: var(--mono); font-size: 9px; color: #666; text-align: center; letter-spacing: .5px; }
.df-r{ font-size: 10px; color: #777; text-align: right; }

@media print{
  .toolbar{ display:none!important; }
  body{ background:#fff; }
  .page{ width:100%; margin:0; box-shadow:none; border:none; }
  .sec-body{ padding:12px 22px; }
  tr{ page-break-inside:avoid; }
  .sec-hd{ page-break-after:avoid; }
}
</style>
</head>
<body>

<!-- TOOLBAR -->
<div class="toolbar">
  <div class="toolbar-left">
    <span class="toolbar-title">EDUC System</span>
    <span style="color:#444">|</span>
    <span class="toolbar-docno"><?= $doc_no ?></span>
  </div>
  <div>
    <a href="dashboard.php" class="tbtn tbtn-back">&#8592; Dashboard</a>
    <button class="tbtn tbtn-print" onclick="window.print()">&#9113; Print / Export PDF</button>
  </div>
</div>

<div class="page">

  <!-- ISO TITLE BLOCK (with "E" logo) -->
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
          <div class="tb-doc-title">Administrative Summary Report</div>
        </td>
        <td class="tb-meta-cell">
          <div class="tb-meta-row">
            <div class="tb-meta-label">Doc. No.</div>
            <div class="tb-meta-val"><?= $doc_no ?></div>
          </div>
          <div class="tb-meta-row">
            <div class="tb-meta-label">Revision</div>
            <div class="tb-meta-val"><?= $rev ?></div>
          </div>
          <div class="tb-meta-row">
            <div class="tb-meta-label">Date</div>
            <div class="tb-meta-val"><?= date('d/m/Y') ?></div>
          </div>
          <div class="tb-meta-row">
            <div class="tb-meta-label">Session</div>
            <div class="tb-meta-val"><?= date('Y') ?>/<?= date('Y')+1 ?></div>
          </div>
          <div class="tb-meta-row">
            <div class="tb-meta-label">Prepared</div>
            <div class="tb-meta-val"><?= $admin_name ?></div>
          </div>
          <div class="tb-meta-row">
            <div class="tb-meta-label">Class.</div>
            <div class="tb-meta-val">INTERNAL</div>
          </div>
        </td>
      </tr>
    </table>
  </div>

  <!-- 1. SYSTEM KPIs -->
  <div class="sec-hd">
    <div class="sec-clause">1.0</div>
    <div class="sec-title">System Overview — Key Performance Indicators</div>
  </div>
  <div class="sec-body">
    <table class="kpi-table">
      <thead>
        <tr>
          <th>Students</th>
          <th>Lecturers</th>
          <th>Courses</th>
          <th>Class Sessions</th>
          <th>Departments</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <div class="kpi-n"><?= $total_students ?></div>
            <div class="kpi-lbl">Registered Users</div>
          </td>
          <td>
            <div class="kpi-n"><?= $total_lecturers ?></div>
            <div class="kpi-lbl">Teaching Staff</div>
          </td>
          <td>
            <div class="kpi-n"><?= $total_courses ?></div>
            <div class="kpi-lbl">Active Courses</div>
          </td>
          <td>
            <div class="kpi-n"><?= $total_sessions ?></div>
            <div class="kpi-lbl">Sessions Conducted</div>
          </td>
          <td>
            <div class="kpi-n"><?= $total_depts ?></div>
            <div class="kpi-lbl">Faculties</div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- 2. REGISTRATION STATUS -->
  <div class="sec-hd">
    <div class="sec-clause">2.0</div>
    <div class="sec-title">Registration Status Summary</div>
  </div>
  <div class="sec-body">
    <table class="summary-table">
      <thead>
        <tr>
          <th>Item</th>
          <th>Description</th>
          <th class="tc">Count</th>
          <th>Distribution</th>
          <th class="tc">Percentage</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $rows = [
          ['2.1', 'Total Registration Applications',  $total_reg,      $total_reg,  '#555'],
          ['2.2', 'Applications — Approved',           $total_approved, $total_reg,  '#1a5c30'],
          ['2.3', 'Applications — Pending Review',     $total_pending,  $total_reg,  '#7a4e00'],
          ['2.4', 'Applications — Rejected',           $total_rejected, $total_reg,  '#8b1010'],
        ];
        foreach ($rows as [$clause, $desc, $val, $tot, $col]):
          $w = $tot > 0 ? round($val/$tot*100) : 0;
        ?>
        <tr>
          <td style="font-family:var(--mono);font-size:10px;color:var(--muted);width:48px"><?= $clause ?></td>
          <td><?= $desc ?></td>
          <td class="tc fw" style="font-family:var(--mono);font-size:14px;width:56px"><?= $val ?></td>
          <td style="width:180px">
            <div class="bar-inline">
              <div class="bar-track-sm">
                <div class="bar-fill-sm" style="width:<?= $w ?>%;background:<?= $col ?>"></div>
              </div>
            </div>
          </td>
          <td class="tc" style="font-family:var(--mono);font-size:11px;width:70px"><?= $w ?>%</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="metrics-box">
      <div class="metrics-box-title">2.5 &nbsp; Approval Rate Analysis</div>
      <?php
      $metrics = [
        ['Approved',  $total_approved, $total_reg, '#1a5c30'],
        ['Pending',   $total_pending,  $total_reg, '#7a4e00'],
        ['Rejected',  $total_rejected, $total_reg, '#8b1010'],
      ];
      foreach ($metrics as [$lbl, $val, $tot, $col]):
        $w = $tot > 0 ? round($val/$tot*100) : 0;
      ?>
      <div class="metric-row">
        <span class="metric-label"><?= $lbl ?></span>
        <div class="metric-track">
          <div class="metric-fill" style="width:<?= $w ?>%;background:<?= $col ?>"></div>
        </div>
        <span class="metric-val" style="color:<?= $col ?>"><?= $w ?>%</span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 3. COURSES -->
  <div class="sec-hd">
    <div class="sec-clause">3.0</div>
    <div class="sec-title">Course Enrolment and Quota Utilisation</div>
  </div>
  <div class="sec-body">
    <?php if ($course_enrol->num_rows == 0): ?>
      <p style="color:var(--muted);padding:20px;text-align:center;border:1px dashed #ccc">No course records found.</p>
    <?php else: ?>
    <div class="dt-wrap">
    <table class="dt">
      <thead>
        <tr>
          <th style="width:36px">No.</th>
          <th>Code</th>
          <th>Course Name</th>
          <th>Class</th>
          <th class="tc">Cr. Hrs</th>
          <th class="tc">Quota</th>
          <th class="tc">Enrolled</th>
          <th class="tc">Approved</th>
          <th class="tc">Pending</th>
          <th class="tc">Rejected</th>
          <th>Utilisation</th>
          <th class="tc">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; while ($c = $course_enrol->fetch_assoc()):
          $enrolled = (int)$c['enrolled'];
          $quota    = (int)$c['course_kuota'];
          $pct      = $quota > 0 ? min(100, round($enrolled/$quota*100)) : 0;
          $fil_col  = $pct>=100 ? '#8b1010' : ($pct>=75 ? '#7a4e00' : '#1a5c30');
          if ($pct>=100)    $st=['Full',  'st-full'];
          elseif ($pct>=75) $st=['High',  'st-high'];
          elseif ($pct>=30) $st=['Normal','st-norm'];
          else              $st=['Low',   'st-low'];
        ?>
        <tr>
          <td class="rownum"><?= $no++ ?></td>
          <td><span class="code-tag"><?= htmlspecialchars($c['course_code']) ?></span></td>
          <td class="fw"><?= htmlspecialchars($c['course_name']) ?></td>
          <td><?= htmlspecialchars($c['course_class']) ?></td>
          <td class="tc" style="font-family:var(--mono)"><?= (int)$c['course_credit'] ?></td>
          <td class="tc" style="font-family:var(--mono)"><?= $quota ?></td>
          <td class="tc fw" style="font-family:var(--mono);font-size:13px"><?= $enrolled ?></td>
          <td class="tc" style="font-family:var(--mono);color:var(--green)"><?= (int)$c['approved'] ?></td>
          <td class="tc" style="font-family:var(--mono);color:var(--amber)"><?= (int)$c['pending'] ?></td>
          <td class="tc" style="font-family:var(--mono);color:var(--red)"><?= (int)$c['rejected'] ?></td>
          <td>
            <div class="util-w">
              <span class="util-pct"><?= $pct ?>%</span>
              <div class="util-bar"><div class="util-fill" style="width:<?= $pct ?>%;background:<?= $fil_col ?>"></div></div>
            </div>
          </td>
          <td class="tc"><span class="st <?= $st[1] ?>"><?= $st[0] ?></span></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- 4. LECTURERS -->
  <div class="sec-hd">
    <div class="sec-clause">4.0</div>
    <div class="sec-title">Lecturer Teaching Load and Course Assignments</div>
  </div>
  <div class="sec-body">
    <?php if ($lecturer_list->num_rows == 0): ?>
      <p style="color:var(--muted);padding:20px;text-align:center;border:1px dashed #ccc">No lecturer records found.</p>
    <?php else: ?>
    <div class="dt-wrap">
    <table class="dt">
      <thead>
        <tr>
          <th>No.</th><th>Staff ID</th><th>Name</th><th>Email Address</th>
          <th>Assigned Course(s)</th>
          <th class="tc">Courses</th><th class="tc">Sessions</th><th class="tc">Workload</th>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; while ($l = $lecturer_list->fetch_assoc()):
          $cnt = (int)$l['course_count'];
          $ses = (int)$l['session_count'];
          if ($cnt==0)     $wl=['Unassigned','st-unassigned'];
          elseif ($cnt<=2) $wl=['Moderate',  'st-moderate'];
          else             $wl=['Active',     'st-active'];
          $sid = 'LEC-' . str_pad($l['id']??$no, 3, '0', STR_PAD_LEFT);
        ?>
        <tr>
          <td class="rownum"><?= $no++ ?></td>
          <td><span class="code-tag"><?= $sid ?></span></td>
          <td class="fw"><?= htmlspecialchars($l['full_name']) ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($l['email'] ?? '—') ?></td>
          <td>
            <?php if ($l['codes']): foreach (explode(', ', $l['codes']) as $cd): ?>
              <span class="code-tag" style="margin:1px"><?= htmlspecialchars(trim($cd)) ?></span>
            <?php endforeach; else: ?>
              <span style="color:#bbb;font-size:11px">— not assigned —</span>
            <?php endif; ?>
          </td>
          <td class="tc fw" style="font-family:var(--mono);font-size:15px"><?= $cnt ?></td>
          <td class="tc" style="font-family:var(--mono)"><?= $ses ?></td>
          <td class="tc"><span class="st <?= $wl[1] ?>"><?= $wl[0] ?></span></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- 5. SESSIONS -->
  <div class="sec-hd">
    <div class="sec-clause">5.0</div>
    <div class="sec-title">Recent Class Sessions Record</div>
  </div>
  <div class="sec-body">
    <?php if ($recent_sessions->num_rows == 0): ?>
      <p style="color:var(--muted);padding:20px;text-align:center;border:1px dashed #ccc">No session records found.</p>
    <?php else: ?>
    <div class="dt-wrap">
    <table class="dt">
      <thead>
        <tr>
          <th>No.</th><th>Date</th><th>Day</th><th>Course</th>
          <th>Lecturer</th><th>Topic / Subject</th>
          <th class="tc">Start</th><th class="tc">End</th><th class="tc">Duration</th>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; while ($s = $recent_sessions->fetch_assoc()):
          $day = $days_map[date('w', strtotime($s['session_date']))];
          $dur = (strtotime($s['end_time']) - strtotime($s['start_time'])) / 60;
          $dh  = floor($dur/60); $dm = $dur%60;
        ?>
        <tr>
          <td class="rownum"><?= $no++ ?></td>
          <td style="font-family:var(--mono);font-size:10px;white-space:nowrap"><?= date('d/m/Y', strtotime($s['session_date'])) ?></td>
          <td style="color:var(--muted)"><?= $day ?></td>
          <td><span class="code-tag"><?= htmlspecialchars($s['course_code']) ?></span></td>
          <td class="fw"><?= htmlspecialchars($s['lecturer']) ?></td>
          <td><?= htmlspecialchars($s['subject']) ?></td>
          <td class="tc" style="font-family:var(--mono);font-size:10px"><?= date('H:i', strtotime($s['start_time'])) ?></td>
          <td class="tc" style="font-family:var(--mono);font-size:10px"><?= date('H:i', strtotime($s['end_time'])) ?></td>
          <td class="tc" style="font-family:var(--mono);font-size:10px;color:var(--muted)"><?= $dh ?>h <?= str_pad($dm,2,'0',STR_PAD_LEFT) ?>m</td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- 6. DEPARTMENTS -->
  <?php if ($depts && $depts->num_rows > 0): ?>
  <div class="sec-hd">
    <div class="sec-clause">6.0</div>
    <div class="sec-title">Registered Departments</div>
  </div>
  <div class="sec-body">
    <div class="dt-wrap">
    <table class="dt">
      <thead>
        <tr>
          <th>No.</th><th>Department Name</th><th>Email Address</th>
          <th>Telephone</th><th>Faks No.</th><th>Address</th>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; while ($d = $depts->fetch_assoc()): ?>
        <tr>
          <td class="rownum"><?= $no++ ?></td>
          <td class="fw"><?= htmlspecialchars($d['department_name']) ?></td>
          <td><?= htmlspecialchars($d['department_email'] ?? '—') ?></td>
          <td style="font-family:var(--mono);font-size:10px"><?= htmlspecialchars($d['department_phone'] ?? '—') ?></td>
          <td style="font-family:var(--mono);font-size:10px"><?= htmlspecialchars($d['department_faks'] ?? '—') ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($d['department_address'] ?? '—') ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- 7. APPROVAL / CERTIFICATION -->
  <div class="sec-hd">
    <div class="sec-clause">7.0</div>
    <div class="sec-title">Document Certification and Approval</div>
  </div>
  <div class="sec-body">
    <div class="disclaimer">
      This document was automatically generated by the EDUC Educational Management System on <strong><?= $generated ?></strong>. The data contained herein reflects the current state of the system at the time of generation. This document is classified <strong>INTERNAL</strong> and is intended solely for authorised personnel. Unauthorised reproduction or distribution is prohibited. Reference: <strong><?= $doc_no ?></strong>.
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
          <td class="sig-name-cell">System Administrator</td>
          <td class="sig-name-cell">Academic Registrar</td>
          <td class="sig-name-cell">Dean / Director</td>
        </tr>
        <tr>
          <td style="font-size:10px;color:var(--muted)">Role: System Administration</td>
          <td style="font-size:10px;color:var(--muted)">Role: Academic Affairs</td>
          <td style="font-size:10px;color:var(--muted)">Role: Senior Management</td>
        </tr>
        <tr>
          <td class="sig-space"></td>
          <td class="sig-space"></td>
          <td class="sig-space"></td>
        </tr>
        <tr>
          <td style="font-size:10px;color:var(--muted)">Signature &amp; Date</td>
          <td style="font-size:10px;color:var(--muted)">Signature &amp; Date</td>
          <td style="font-size:10px;color:var(--muted)">Signature &amp; Date</td>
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