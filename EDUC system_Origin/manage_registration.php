<?php
session_start();
include "sistem.php";

/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}


/* =========================================================
   ENSURE STATUS COLUMN EXISTS
========================================================= */

$cols_q = $conn->query("SHOW COLUMNS FROM `registrations` LIKE 'status'");



/* =========================================================
   APPROVE / REJECT SINGLE
========================================================= */

if (isset($_GET['action']) && isset($_GET['id'])) {

    $id = (int)$_GET['id'];

    $action = ($_GET['action'] === 'approve')
        ? 'approved'
        : 'rejected';

    $conn->query("
        UPDATE registrations
        SET status='$action'
        WHERE reg_id=$id
    ");

    header("Location: manage_registration.php?status=$action");
    exit();
}

/* =========================================================
   BULK APPROVE
========================================================= */

if (isset($_POST['approve_all'])) {

    $conn->query("
        UPDATE registrations
        SET status='approved'
        WHERE status='pending'
    ");

    header("Location: manage_registration.php?status=bulk_approved");
    exit();
}

/* =========================================================
   FILTER
========================================================= */

$filter = isset($_GET['filter'])
    ? $conn->real_escape_string($_GET['filter'])
    : 'all';

$where = ($filter !== 'all')
    ? "WHERE r.status='$filter'"
    : '';

/* =========================================================
   GET REGISTRATIONS
========================================================= */

$registrations = $conn->query("
    SELECT

        r.reg_id,
        r.user_id,
        r.course_id,
        r.created_at,
        r.status,

        u.username,
        u.full_name,
        u.email,

        c.course_code,
        c.course_name

    FROM registrations r

    JOIN users u
        ON r.user_id = u.id

    JOIN courses c
        ON r.course_id = c.id

    $where

    ORDER BY r.created_at DESC
");

/* =========================================================
   COUNTS
========================================================= */

$count_all = (int)$conn
->query("SELECT COUNT(*) AS c FROM registrations")
->fetch_assoc()['c'];

$count_pending = (int)$conn
->query("SELECT COUNT(*) AS c FROM registrations WHERE status='pending'")
->fetch_assoc()['c'];

$count_approved = (int)$conn
->query("SELECT COUNT(*) AS c FROM registrations WHERE status='approved'")
->fetch_assoc()['c'];

$count_rejected = (int)$conn
->query("SELECT COUNT(*) AS c FROM registrations WHERE status='rejected'")
->fetch_assoc()['c'];

?>

<!DOCTYPE html>
<html>

<head>

    <title>Manage Registrations</title>

    <link rel="stylesheet" href="style.css">

    <style>

        .stat-row{
            display:flex;
            gap:16px;
            margin-bottom:28px;
        }

        .stat{
            flex:1;
            background:rgba(255,255,255,0.6);
            border:1px solid rgba(255,255,255,0.5);
            border-radius:16px;
            padding:16px 20px;
            text-align:center;
        }

        .stat-num{
            font-size:28px;
            font-weight:700;
            line-height:1;
        }

        .stat-label{
            font-size:11px;
            color:#94a3b8;
            text-transform:uppercase;
            letter-spacing:1px;
            margin-top:6px;
        }

        .tab-row{
            display:flex;
            gap:8px;
            margin-bottom:24px;
            flex-wrap:wrap;
        }

        .tab{
            width:auto;
            padding:9px 18px;
            font-size:12px;
            border-radius:20px;
            background:rgba(255,255,255,0.6);
            color:#64748b;
            border:1px solid rgba(203,213,225,0.5);
            cursor:pointer;
        }

        .tab.active{
            background:linear-gradient(135deg,#8b5cf6,#ec4899);
            color:#fff;
            border-color:transparent;
        }

        .badge-pending{
            display:inline-block;
            padding:3px 10px;
            border-radius:20px;
            font-size:11px;
            font-weight:700;
            background:rgba(251,191,36,0.15);
            color:#d97706;
        }

        .badge-approved{
            display:inline-block;
            padding:3px 10px;
            border-radius:20px;
            font-size:11px;
            font-weight:700;
            background:rgba(16,185,129,0.12);
            color:#059669;
        }

        .badge-rejected{
            display:inline-block;
            padding:3px 10px;
            border-radius:20px;
            font-size:11px;
            font-weight:700;
            background:rgba(239,68,68,0.12);
            color:#dc2626;
        }

        .btn-approve{
            display:inline-block;
            padding:6px 12px;
            border-radius:8px;
            text-decoration:none;
            color:#fff;
            font-size:11px;
            background:linear-gradient(135deg,#10b981,#059669);
        }

        .btn-reject{
            display:inline-block;
            padding:6px 12px;
            border-radius:8px;
            text-decoration:none;
            color:#fff;
            font-size:11px;
            background:linear-gradient(135deg,#fb7185,#ef4444);
            margin-top:4px;
        }

        .bulk-btn{
            width:auto;
            padding:10px 22px;
            background:linear-gradient(135deg,#10b981,#059669);
            color:#fff;
            border:none;
            border-radius:10px;
            cursor:pointer;
            margin-bottom:20px;
        }

        .course-chip{
            display:inline-block;
            padding:3px 10px;
            border-radius:20px;
            background:rgba(139,92,246,0.12);
            font-size:12px;
            font-weight:700;
            color:#7c3aed;
        }

        .no-data{
            text-align:center;
            padding:40px;
            color:#94a3b8;
        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- =====================================================
         NAVBAR
    ====================================================== -->

    <nav class="navbar">

        <a href="main.php">Home</a>

        <a href="student_manage.php">Manage Students</a>

        <a href="manage_courses.php">Manage Courses</a>

        <a href="manage_lecturers.php">Manage Lecturers</a>

        <a href="manage_session.php">Manage Sessions</a>

        <a href="manage_registration.php">Manage Registrations</a>

        <a href="manage_department.php">Manage Departments</a>

        <a href="report.php">MyReport</a>

        <a href="main.php?page=profile">My Profile</a>

        <a href="logout.php">Logout</a>

    </nav>

    <!-- =====================================================
         CONTENT
    ====================================================== -->

    <div class="content">

        <h2>Manage Registrations</h2>

        <!-- STATUS MESSAGE -->

        <?php if(isset($_GET['status'])): ?>

            <?php

            $msgs = [

                'approved'      => '✓ Registration approved.',

                'rejected'      => 'Registration rejected.',

                'bulk_approved' => '✓ All pending registrations approved.'

            ];

            $msg = $msgs[$_GET['status']] ?? '';

            ?>

            <?php if($msg): ?>

                <p class="message"><?= $msg ?></p>

            <?php endif; ?>

        <?php endif; ?>

        <!-- STATS -->

        <div class="stat-row">

            <div class="stat">
                <div class="stat-num" style="color:#7c3aed;">
                    <?= $count_all ?>
                </div>
                <div class="stat-label">Total</div>
            </div>

            <div class="stat">
                <div class="stat-num" style="color:#d97706;">
                    <?= $count_pending ?>
                </div>
                <div class="stat-label">Pending</div>
            </div>

            <div class="stat">
                <div class="stat-num" style="color:#059669;">
                    <?= $count_approved ?>
                </div>
                <div class="stat-label">Approved</div>
            </div>

            <div class="stat">
                <div class="stat-num" style="color:#dc2626;">
                    <?= $count_rejected ?>
                </div>
                <div class="stat-label">Rejected</div>
            </div>

        </div>

        <!-- BULK APPROVE -->

        <?php if($count_pending > 0): ?>

        <form method="POST">

            <button type="submit"
                    name="approve_all"
                    class="bulk-btn">

                ✓ Approve All Pending
                (<?= $count_pending ?>)

            </button>

        </form>

        <?php endif; ?>

        <!-- FILTER -->

        <div class="tab-row">

            <?php

            $tabs = [

                'all'       => "All ($count_all)",

                'pending'   => "Pending ($count_pending)",

                'approved'  => "Approved ($count_approved)",

                'rejected'  => "Rejected ($count_rejected)"

            ];

            foreach($tabs as $key => $label):

            ?>

                <a href="manage_registration.php?filter=<?= $key ?>">

                    <button class="tab <?= ($filter == $key) ? 'active' : '' ?>">

                        <?= $label ?>

                    </button>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- TABLE -->

        <?php if($registrations->num_rows == 0): ?>

            <div class="no-data">

                No registrations found.

            </div>

        <?php else: ?>

        <div class="table-wrapper">

            <table>

                <tr>

                    <th>#</th>

                    <th>Student</th>

                    <th>Full Name</th>

                    <th>Course</th>

                    <th>Submitted</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

                <?php $no = 1; ?>

                <?php while($r = $registrations->fetch_assoc()): ?>

                <tr>

                    <td><?= $no++ ?></td>

                    <td>

                        <?= h($r['username']) ?>

                        <br>

                        <span style="font-size:11px;color:#94a3b8;">

                            <?= h($r['email']) ?>

                        </span>

                    </td>

                    <td>

                        <?= h($r['full_name']) ?>

                    </td>

                    <td>

                        <span class="course-chip">

                            <?= h($r['course_code']) ?>

                        </span>

                        <br>

                        <span style="font-size:12px;color:#64748b;">

                            <?= h($r['course_name']) ?>

                        </span>

                    </td>

                    <td style="font-size:12px;">

                        <?= date('d M Y', strtotime($r['created_at'])) ?>

                    </td>

                    <td>

                        <span class="badge-<?= $r['status'] ?>">

                            <?= ucfirst($r['status']) ?>

                        </span>

                    </td>

                    <td>

                        <?php if($r['status'] == 'pending'): ?>

                            <a class="btn-approve"
                               href="manage_registration.php?action=approve&id=<?= $r['reg_id'] ?>&filter=<?= $filter ?>">

                                Approve

                            </a>

                            <br>

                            <a class="btn-reject"
                               href="manage_registration.php?action=reject&id=<?= $r['reg_id'] ?>&filter=<?= $filter ?>">

                                Reject

                            </a>

                        <?php else: ?>

                            <span style="color:#94a3b8;">—</span>

                        <?php endif; ?>

                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>