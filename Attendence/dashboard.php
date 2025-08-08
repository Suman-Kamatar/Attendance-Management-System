<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// Get teacher's subjects
$stmt = $pdo->prepare("
    SELECT s.*, COUNT(DISTINCT ss.student_id) as student_count 
    FROM subjects s 
    JOIN teacher_subjects ts ON s.id = ts.subject_id 
    LEFT JOIN student_subjects ss ON s.id = ss.subject_id 
    WHERE ts.teacher_id = ? 
    GROUP BY s.id
");
$stmt->execute([$_SESSION['teacher_id']]);
$subjects = $stmt->fetchAll();

// Get total students
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT s.id) as total_students 
    FROM students s 
    JOIN student_subjects ss ON s.id = ss.student_id 
    JOIN teacher_subjects ts ON ss.subject_id = ts.subject_id 
    WHERE ts.teacher_id = ?
");
$stmt->execute([$_SESSION['teacher_id']]);
$total_students = $stmt->fetch()['total_students'];

// Get today's attendance
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT COUNT(*) as present_count 
    FROM attendance a
    JOIN teacher_subjects ts ON a.subject_id = ts.subject_id
    WHERE ts.teacher_id = ? AND DATE(a.date) = ?
");
$stmt->execute([$_SESSION['teacher_id'], $today]);
$today_attendance = $stmt->fetch()['present_count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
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
    .navbar-user {
        color: #fff;
        opacity: 0.85;
        font-size: 1.1rem;
        margin-left: 1rem;
    }
    </style>
    <link href="css/style.css" rel="stylesheet">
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



    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2 class="animate__animated animate__fadeInDown" stylepadding:16px 0px 0px 0px;>
                    Welcome, <?php echo htmlspecialchars($_SESSION['teacher_name']); ?>!
                </h2>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card animate__animated animate__fadeInLeft">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x mb-3 text-primary"></i>
                        <h3 class="card-title">Total Students</h3>
                        <h2 class="display-4"><?php echo $total_students; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card animate__animated animate__fadeInUp">
                    <div class="card-body text-center">
                        <i class="fas fa-book fa-3x mb-3 text-primary"></i>
                        <h3 class="card-title">Total Subjects</h3>
                        <h2 class="display-4"><?php echo count($subjects); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card animate__animated animate__fadeInRight">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-check fa-3x mb-3 text-primary"></i>
                        <h3 class="card-title">Today's Attendance</h3>
                        <h2 class="display-4"><?php echo $today_attendance; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card animate__animated animate__fadeInUp">
                    <div class="card-header">
                        <h4><i class="fas fa-book"></i> Your Subjects</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Subject Name</th>
                                        <th>Semester</th>
                                        <th>Students</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $subject): ?>
                                    <tr class="animate__animated animate__fadeIn">
                                        <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                        <td>Semester <?php echo htmlspecialchars($subject['semester']); ?></td>
                                        <td><?php echo htmlspecialchars($subject['student_count']); ?> students</td>
                                        <td>
                                            <a href="take_attendance.php?subject=<?php echo $subject['id']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <i class="fas fa-clipboard-check"></i> Take Attendance
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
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