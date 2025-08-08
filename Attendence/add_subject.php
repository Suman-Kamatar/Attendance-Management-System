<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $semester = (int)$_POST['semester'];
    
    $errors = [];
    
    // Validate name
    if (empty($name)) {
        $errors[] = "Subject name is required";
    }
    
    // Validate semester
    if ($semester < 1 || $semester > 8) {
        $errors[] = "Semester must be between 1 and 8";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO subjects (name, semester) VALUES (?, ?)");
            $stmt->execute([$name, $semester]);
            
            // Automatically assign the subject to the teacher who created it
            $subject_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['teacher_id'], $subject_id]);
            
            $success = "Subject added and assigned successfully!";
        } catch (PDOException $e) {
            $errors[] = "Error adding subject. It might already exist.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subject</title>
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
    <h2 class="mb-4 animate__animated animate__fadeInDown">Add New Subject</h2>

    <?php if (isset($success)): ?>
        <div class="alert alert-success animate__animated animate__fadeIn"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger animate__animated animate__fadeIn">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card animate__animated animate__fadeInUp">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label for="name" class="form-label">Subject Name</label>
                    <input type="text" class="form-control" id="name" name="name" required 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label for="semester" class="form-label">Semester</label>
                    <select class="form-select" id="semester" name="semester" required>
                        <option value="">Select Semester...</option>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo isset($_POST['semester']) && $_POST['semester'] == $i ? 'selected' : ''; ?>>
                                Semester <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Subject</button>
                    <a href="manage_subjects.php" class="btn btn-secondary">Back to Subjects</a>
                </div>
            </form>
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