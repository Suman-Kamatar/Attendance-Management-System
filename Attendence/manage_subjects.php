<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// Handle subject assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_subject'])) {
    $teacher_id = $_POST['teacher_id'];
    $subject_id = $_POST['subject_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
        $stmt->execute([$teacher_id, $subject_id]);
        $success = "Subject assigned successfully!";
    } catch (PDOException $e) {
        $error = "Error assigning subject. It might already be assigned.";
    }
}

// Handle subject removal
if (isset($_GET['remove']) && isset($_GET['subject_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
        $stmt->execute([$_SESSION['teacher_id'], $_GET['subject_id']]);
        $success = "Subject removed successfully!";
    } catch (PDOException $e) {
        $error = "Error removing subject.";
    }
}

// Get all subjects
$stmt = $pdo->query("SELECT * FROM subjects ORDER BY semester, name");
$all_subjects = $stmt->fetchAll();

// Get teacher's assigned subjects
$stmt = $pdo->prepare("
    SELECT s.* 
    FROM subjects s 
    JOIN teacher_subjects ts ON s.id = ts.subject_id 
    WHERE ts.teacher_id = ?
    ORDER BY s.semester, s.name
");
$stmt->execute([$_SESSION['teacher_id']]);
$assigned_subjects = $stmt->fetchAll();

// Get all teachers
$stmt = $pdo->query("SELECT id, name FROM teachers ORDER BY name");
$teachers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
    .main-navbar {
        width: 100%;
        background: linear-gradient(90deg, #111 0%, #444 100%);
        color: #fff;
        min-height: 64px;
        padding: 1rem 0;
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

<div class="welcome-heading text-center" style="padding: 16px 0 0 0;">
  Welcome, <?php echo htmlspecialchars($_SESSION['teacher_name']); ?>!
</div>

<div class="container mt-4" style="margin-top: 40px;">
    <h2 class="mb-4 animate__animated animate__fadeInDown">Manage Subjects</h2>

    <?php if (isset($success)): ?>
        <div class="alert alert-success animate__animated animate__fadeIn"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger animate__animated animate__fadeIn"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-6">
            <div class="card animate__animated animate__fadeInLeft mb-4">
                <div class="card-header">
                    <h4><i class="fas fa-list"></i> Your Assigned Subjects</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($assigned_subjects)): ?>
                        <p class="text-muted">No subjects assigned yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Subject Name</th>
                                        <th>Semester</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assigned_subjects as $subject): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                            <td>Semester <?php echo htmlspecialchars($subject['semester']); ?></td>
                                            <td>
                                                <a href="?remove=1&subject_id=<?php echo $subject['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to remove this subject?')">
                                                    <i class="fas fa-trash"></i> Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card animate__animated animate__fadeInRight mb-4">
                <div class="card-header">
                    <h4><i class="fas fa-plus"></i> Assign New Subject</h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <a href="add_subject.php" class="btn btn-success mb-3"><i class="fas fa-plus-circle"></i> Add New Subject</a>
                    </div>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="subject_id" class="form-label">Select Subject</label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">Choose a subject...</option>
                                <?php foreach ($all_subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo htmlspecialchars($subject['name'] . ' (Semester ' . $subject['semester'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="teacher_id" value="<?php echo $_SESSION['teacher_id']; ?>">
                        <div class="d-grid">
                            <button type="submit" name="assign_subject" class="btn btn-primary"><i class="fas fa-plus"></i> Assign Subject</button>
                        </div>
                    </form>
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