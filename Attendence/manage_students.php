<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// Handle student addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $name = trim($_POST['name']);
    $roll_no = trim($_POST['roll_no']);
    $semester = (int)$_POST['semester'];
    $subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
    
    $errors = [];
    
    // Validate name
    if (empty($name)) {
        $errors[] = "Student name is required";
    }
    
    // Validate roll number
    if (empty($roll_no)) {
        $errors[] = "Roll number is required";
    }
    
    // Validate semester
    if ($semester < 1 || $semester > 8) {
        $errors[] = "Semester must be between 1 and 8";
    }
    
    // Validate subjects
    if (empty($subjects)) {
        $errors[] = "At least one subject must be selected";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Insert student
            $stmt = $pdo->prepare("INSERT INTO students (name, roll_no, semester) VALUES (?, ?, ?)");
            $stmt->execute([$name, $roll_no, $semester]);
            $student_id = $pdo->lastInsertId();
            
            // Add subjects for the student
            $stmt = $pdo->prepare("INSERT INTO student_subjects (student_id, subject_id) VALUES (?, ?)");
            foreach ($subjects as $subject_id) {
                $stmt->execute([$student_id, $subject_id]);
            }
            
            $pdo->commit();
            $success = "Student added successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error adding student: " . $e->getMessage();
        }
    }
}

// Get list of students with their subjects
$stmt = $pdo->prepare("
    SELECT s.*, GROUP_CONCAT(sub.name SEPARATOR ', ') as subjects 
    FROM students s 
    LEFT JOIN student_subjects ss ON s.id = ss.student_id 
    LEFT JOIN subjects sub ON ss.subject_id = sub.id 
    WHERE s.semester IN (
        SELECT DISTINCT semester 
        FROM subjects s2 
        JOIN teacher_subjects ts ON s2.id = ts.subject_id 
        WHERE ts.teacher_id = ?
    )
    GROUP BY s.id 
    ORDER BY s.semester, s.name
");
$stmt->execute([$_SESSION['teacher_id']]);
$students = $stmt->fetchAll();

// Get list of subjects for the selected semester that the teacher has access to
$semester = isset($_GET['semester']) ? $_GET['semester'] : '';
$subjects = [];
if ($semester) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.* 
        FROM subjects s 
        JOIN teacher_subjects ts ON s.id = ts.subject_id 
        WHERE s.semester = ? AND ts.teacher_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$semester, $_SESSION['teacher_id']]);
    $subjects = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4a90e2;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --background-color: #f8f9fa;
        }

        body {
            background-color: var(--background-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 10px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(74, 144, 226, 0.25);
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
        }

        .table thead th {
            background: var(--secondary-color);
            color: white;
            border: none;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(74, 144, 226, 0.1);
        }

        #searchInput {
            border-radius: 20px;
            padding: 10px 20px;
            margin-bottom: 20px;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .subject-checkbox {
            margin: 10px 0;
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .subject-checkbox:hover {
            background: #e9ecef;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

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
    <h2 class="mb-4 animate__animated animate__fadeInDown">Manage Students</h2>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success animate__animated animate__fadeIn">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errors) && is_array($errors) && count($errors) > 0): ?>
        <div class="alert alert-danger animate__animated animate__fadeIn">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="card animate__animated animate__fadeInLeft">
                <div class="card-header">
                    <h4><i class="fas fa-user-plus"></i> Add New Student</h4>
                </div>
                <div class="card-body">
                    <form method="POST" id="addStudentForm" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Student Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <div class="invalid-feedback">Please enter student name</div>
                        </div>
                        <div class="mb-3">
                            <label for="roll_no" class="form-label">Roll Number</label>
                            <input type="text" class="form-control" id="roll_no" name="roll_no" required>
                            <div class="invalid-feedback">Please enter roll number</div>
                        </div>
                        <div class="mb-3">
                            <label for="semester" class="form-label">Semester</label>
                            <select class="form-select" id="semester" name="semester" required onchange="loadSubjects()">
                                <option value="">Select Semester</option>
                                <?php for($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                            <div class="invalid-feedback">Please select a semester</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subjects</label>
                            <div id="subjectsList" class="border rounded p-3">
                                <p class="text-muted mb-0">Select a semester to see subjects</p>
                            </div>
                            <div class="loading-spinner">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="add_student" class="btn btn-primary w-100">
                            <i class="fas fa-plus"></i> Add Student
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card animate__animated animate__fadeInRight">
                <div class="card-header">
                    <h4><i class="fas fa-users"></i> Student List</h4>
                </div>
                <div class="card-body">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search students...">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Roll No</th>
                                    <th>Semester</th>
                                    <th>Subjects</th>
                                </tr>
                            </thead>
                            <tbody id="studentTableBody">
                                <?php foreach ($students as $student): ?>
                                <tr class="animate__animated animate__fadeIn">
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                    <td>Semester <?php echo htmlspecialchars($student['semester']); ?></td>
                                    <td><?php echo htmlspecialchars($student['subjects'] ?? 'No subjects assigned'); ?></td>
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
    <script src="https://kit.fontawesome.com/your-font-awesome-kit.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Form validation
    (function () {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms).forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                form.classList.add('was-validated')
            }, false)
        })
    })()

    // Search functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        const tableBody = document.getElementById('studentTableBody');
        const rows = tableBody.getElementsByTagName('tr');

        Array.from(rows).forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchText) ? '' : 'none';
        });
    });

    function loadSubjects() {
        const semesterSelect = document.getElementById('semester');
        const subjectsList = document.getElementById('subjectsList');
        const loadingSpinner = document.querySelector('.loading-spinner');
        const selectedSemester = semesterSelect.value;
        
        if (!selectedSemester) {
            subjectsList.innerHTML = '<p class="text-muted mb-0">Select a semester to see subjects</p>';
            return;
        }
        
        // Show loading spinner
        loadingSpinner.style.display = 'block';
        subjectsList.style.display = 'none';
        
        // Fetch subjects for the selected semester
        fetch(`get_subjects.php?semester=${encodeURIComponent(selectedSemester)}`)
            .then(response => response.json())
            .then(subjects => {
                let html = '';
                subjects.forEach(subject => {
                    html += `
                        <div class="subject-checkbox">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="subjects[]" value="${subject.id}" id="subject${subject.id}" required>
                                <label class="form-check-label" for="subject${subject.id}">
                                    ${subject.name}
                                </label>
                            </div>
                        </div>
                    `;
                });
                subjectsList.innerHTML = html || '<p class="text-muted mb-0">No subjects available for this semester</p>';
                subjectsList.style.display = 'block';
                loadingSpinner.style.display = 'none';
            })
            .catch(error => {
                console.error('Error loading subjects:', error);
                subjectsList.innerHTML = '<p class="text-danger mb-0">Error loading subjects</p>';
                subjectsList.style.display = 'block';
                loadingSpinner.style.display = 'none';
            });
    }

    // Success message animation
    <?php if (isset($success)): ?>
    Swal.fire({
        title: 'Success!',
        text: '<?php echo $success; ?>',
        icon: 'success',
        confirmButtonColor: '#4a90e2'
    });
    <?php endif; ?>

    // Active nav link highlighting
    const navLinks = document.querySelectorAll('.navbar-links .nav-link');
    navLinks.forEach(link => {
        if (window.location.pathname.includes(link.getAttribute('href'))) {
            link.classList.add('active');
        }
    });

    // Header hide/show on scroll
    let lastScroll = 0;
    const headerBar = document.querySelector('.main-navbar');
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
    document.querySelectorAll('.navbar-links .nav-link').forEach(btn => {
        btn.addEventListener('click', createRipple);
    });
    </script>
</body>
</html> 