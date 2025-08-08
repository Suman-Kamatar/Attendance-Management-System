<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// Get filter parameters
$subject = isset($_GET['subject']) ? $_GET['subject'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';
$student = isset($_GET['student']) ? $_GET['student'] : '';

// Build query
$query = "SELECT a.*, s.name as student_name, s.roll_no, s.semester, sub.name as subject_name 
          FROM attendance a 
          JOIN students s ON a.student_id = s.id 
          JOIN subjects sub ON a.subject_id = sub.id 
          WHERE sub.id IN (
              SELECT subject_id FROM teacher_subjects WHERE teacher_id = ?
          )";
$params = [$_SESSION['teacher_id']];

if ($subject) {
    $query .= " AND a.subject_id = ?";
    $params[] = $subject;
}
if ($date) {
    $query .= " AND a.date = ?";
    $params[] = $date;
}
if ($student) {
    $query .= " AND s.id = ?";
    $params[] = $student;
}

$query .= " ORDER BY a.date DESC, s.name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendance = $stmt->fetchAll();

// Get list of subjects for filter (only teacher's subjects)
$stmt = $pdo->prepare("
    SELECT s.* 
    FROM subjects s 
    JOIN teacher_subjects ts ON s.id = ts.subject_id 
    WHERE ts.teacher_id = ?
    ORDER BY s.semester, s.name
");
$stmt->execute([$_SESSION['teacher_id']]);
$subjects = $stmt->fetchAll();

// Get list of students for filter (only students in teacher's subjects)
$stmt = $pdo->prepare("
    SELECT DISTINCT s.* 
    FROM students s 
    JOIN student_subjects ss ON s.id = ss.student_id 
    JOIN teacher_subjects ts ON ss.subject_id = ts.subject_id 
    WHERE ts.teacher_id = ?
    ORDER BY s.name
");
$stmt->execute([$_SESSION['teacher_id']]);
$students = $stmt->fetchAll();

// Get attendance statistics
$stats_query = "
    SELECT 
        sub.name as subject_name,
        COUNT(DISTINCT a.student_id) as total_students,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count
    FROM subjects sub
    JOIN teacher_subjects ts ON sub.id = ts.subject_id
    LEFT JOIN attendance a ON sub.id = a.subject_id
    WHERE ts.teacher_id = ?
    " . ($date ? "AND a.date = ?" : "") . "
    GROUP BY sub.id, sub.name
    ORDER BY sub.name";

$stats_params = [$_SESSION['teacher_id']];
if ($date) {
    $stats_params[] = $date;
}

$stmt = $pdo->prepare($stats_query);
$stmt->execute($stats_params);
$attendance_stats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
    .main-navbar {
        width: 100%;
        background: linear-gradient(90deg, #111 0%, #444 100%);
        color: #fff;
        padding: 0.5rem 0;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1000;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }
    .navbar-content {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 2rem;
    }
    .navbar-brand {
        font-size: 1.6rem;
        font-weight: bold;
        letter-spacing: 1px;
    }
    .navbar-links {
        display: flex !important;
        flex-direction: row !important;
        align-items: center;
        gap: 1rem;
    }
    .nav-link {
        color: #fff !important;
        text-decoration: none;
        font-size: 1.1rem;
        font-weight: 500;
        opacity: 0.85;
        transition: opacity 0.2s;
        display: inline-block !important;
        background: none !important;
        border: none !important;
        box-shadow: none !important;
    }
    .nav-link:hover, .nav-link.active {
        opacity: 1;
        text-decoration: underline;
    }
    </style>
</head>
<body>
<div class="main-navbar">
  <div class="navbar-content">
    <span class="navbar-brand">Attendance System</span>
    <nav class="navbar-links">
      <a href="dashboard.php" class="nav-link">Dashboard</a>
      <a href="manage_students.php" class="nav-link">Manage Students</a>
      <a href="manage_subjects.php" class="nav-link">Manage Subjects</a>
      <a href="reports.php" class="nav-link">Reports</a>
      <a href="logout.php" class="nav-link">Logout</a>
    </nav>
  </div>
</div>



<div class="container mt-4" style="margin-top: 40px;">
    <h2 class="mb-4 animate__animated animate__fadeInDown">Attendance Reports</h2>
    <div class="card mb-4 animate__animated animate__fadeInUp">
        <div class="card-header">
            <h4><i class="fas fa-filter"></i> Filter Reports</h4>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="subject" class="form-label">Subject</label>
                    <select class="form-select" id="subject" name="subject">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $subject == $s['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($s['name'] . ' (Semester ' . $s['semester'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="date" name="date" value="<?php echo $date; ?>">
                </div>
                <div class="col-md-4">
                    <label for="student" class="form-label">Student</label>
                    <select class="form-select" id="student" name="student">
                        <option value="">All Students</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $student == $s['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($s['name'] . ' (Roll: ' . $s['roll_no'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                    <a href="reports.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card animate__animated animate__fadeIn">
        <div class="card-header">
            <h4><i class="fas fa-list"></i> Attendance Records</h4>
        </div>
        <div class="card-body">
            <?php if (empty($attendance)): ?>
                <div class="alert alert-info">No attendance records found for the selected filters.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Semester</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['date']); ?></td>
                                <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                <td>Semester <?php echo htmlspecialchars($record['semester']); ?></td>
                                <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['roll_no']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $record['status'] == 'present' ? 'success' : 
                                            ($record['status'] == 'absent' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo ucfirst(htmlspecialchars($record['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mt-4 animate__animated animate__fadeInUp">
        <div class="card-header">
            <h4><i class="fas fa-chart-bar"></i> Attendance Statistics</h4>
        </div>
        <div class="card-body">
            <?php if (empty($attendance_stats)): ?>
                <div class="alert alert-info">No statistics available for the selected filters.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Total Students</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Late</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_stats as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($stat['total_students']); ?></td>
                                <td><span class="badge bg-success"><?php echo htmlspecialchars($stat['present_count']); ?></span></td>
                                <td><span class="badge bg-danger"><?php echo htmlspecialchars($stat['absent_count']); ?></span></td>
                                <td><span class="badge bg-warning"><?php echo htmlspecialchars($stat['late_count']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Active nav link highlighting
    const navLinks = document.querySelectorAll('.header-nav .nav-btn');
    navLinks.forEach(link => {
      if (window.location.pathname.includes(link.getAttribute('href'))) {
        link.classList.add('active');
      }
    });
    // Header hide/show on scroll
    let lastScroll = 0;
    const headerBar = document.querySelector('.header-bar');
    window.addEventListener('scroll', () => {
      const curr = window.scrollY;
      if (curr > lastScroll && curr > 60) {
        headerBar.style.transform = 'translateY(-100%)';
      } else {
        headerBar.style.transform = 'translateY(0)';
      }
      lastScroll = curr;
    });
    // Fade-in on scroll for cards
    const fadeEls = document.querySelectorAll('.card, .fade-in');
    const fadeInOnScroll = () => {
      fadeEls.forEach(el => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight - 40) {
          el.classList.add('fade-in');
        }
      });
    };
    window.addEventListener('scroll', fadeInOnScroll);
    window.addEventListener('DOMContentLoaded', fadeInOnScroll);
    // Button ripple effect
    function createRipple(e) {
      const btn = e.currentTarget;
      const circle = document.createElement('span');
      const diameter = Math.max(btn.clientWidth, btn.clientHeight);
      circle.style.width = circle.style.height = `${diameter}px`;
      circle.style.left = `${e.clientX - btn.getBoundingClientRect().left - diameter/2}px`;
      circle.style.top = `${e.clientY - btn.getBoundingClientRect().top - diameter/2}px`;
      circle.classList.add('ripple');
      btn.appendChild(circle);
      setTimeout(() => circle.remove(), 600);
    }
    document.querySelectorAll('.nav-btn, .btn').forEach(btn => {
      btn.addEventListener('click', createRipple);
    });
    </script>
    <style>
    .ripple {
      position: absolute;
      border-radius: 50%;
      transform: scale(0);
      animation: ripple 0.6s linear;
      background: rgba(255,255,255,0.3);
      pointer-events: none;
      z-index: 2;
    }
    .header-nav .nav-btn, .btn {
      position: relative;
      overflow: hidden;
    }
    @keyframes ripple {
      to {
        transform: scale(2.5);
        opacity: 0;
      }
    }
    </style>
</body>
</html> 