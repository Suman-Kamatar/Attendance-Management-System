<?php
session_start();
require_once 'config.php';

// Check if teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// Check if subject is provided
if (!isset($_GET['subject'])) {
    header("Location: dashboard.php");
    exit();
}

$subject_id = $_GET['subject'];

// Verify that the teacher has access to this subject
$stmt = $pdo->prepare("
    SELECT s.* 
    FROM subjects s 
    JOIN teacher_subjects ts ON s.id = ts.subject_id 
    WHERE ts.teacher_id = ? AND s.id = ?
");
$stmt->execute([$_SESSION['teacher_id'], $subject_id]);
$subject = $stmt->fetch();

if (!$subject) {
    header("Location: dashboard.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = date('Y-m-d');
    $success = true;
    $errors = [];

    try {
        $pdo->beginTransaction();

        // Delete any existing attendance for this subject and date
        $stmt = $pdo->prepare("DELETE FROM attendance WHERE subject_id = ? AND date = ?");
        $stmt->execute([$subject_id, $date]);

        // Insert new attendance records
        $stmt = $pdo->prepare("INSERT INTO attendance (student_id, subject_id, date, status) VALUES (?, ?, ?, ?)");
        
        foreach ($_POST['status'] as $student_id => $status) {
            $stmt->execute([$student_id, $subject_id, $date, $status]);
        }

        $pdo->commit();
        $success_message = "Attendance marked successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errors[] = "Error marking attendance: " . $e->getMessage();
    }
}

// Get students enrolled in this subject
$stmt = $pdo->prepare("
    SELECT s.* 
    FROM students s 
    JOIN student_subjects ss ON s.id = ss.student_id 
    WHERE ss.subject_id = ?
    ORDER BY s.roll_no
");
$stmt->execute([$subject_id]);
$students = $stmt->fetchAll();

// Get today's attendance if any
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT student_id, status 
    FROM attendance 
    WHERE subject_id = ? AND date = ?
");
$stmt->execute([$subject_id, $today]);
$today_attendance = [];
while ($row = $stmt->fetch()) {
    $today_attendance[$row['student_id']] = $row['status'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Attendance - <?php echo htmlspecialchars($subject['name']); ?></title>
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
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand animate__animated animate__fadeIn" href="#">
                <i class="fas fa-graduation-cap"></i> Attendance System
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link animate__animated animate__fadeIn" href="dashboard.php">Dashboard</a>
                <a class="nav-link animate__animated animate__fadeIn" href="manage_students.php">Manage Students</a>
                <a class="nav-link animate__animated animate__fadeIn" href="manage_subjects.php">Manage Subjects</a>
                <a class="nav-link animate__animated animate__fadeIn" href="reports.php">Reports</a>
                <a class="nav-link animate__animated animate__fadeIn" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="welcome-heading text-center" style="padding: 16px 0 0 0;">
        Welcome, <?php echo htmlspecialchars($_SESSION['teacher_name']); ?>!
    </div>

    <div class="container mt-4" style="margin-top: 40px;">
        <h2 class="mb-4 animate__animated animate__fadeInDown">Take Attendance - <?php echo htmlspecialchars($subject['name']); ?></h2>
        <p class="text-muted mb-4">Date: <?php echo date('F j, Y'); ?></p>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success animate__animated animate__fadeIn">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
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

        <?php if (empty($students)): ?>
            <div class="alert alert-warning animate__animated animate__fadeIn">No students are enrolled in this subject.</div>
        <?php else: ?>
            <div class="card animate__animated animate__fadeInUp">
                <div class="card-body">
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Roll No</th>
                                        <th>Student Name</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td>
                                                <select name="status[<?php echo $student['id']; ?>]" class="form-select" required>
                                                    <option value="present" <?php echo isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] == 'present' ? 'selected' : ''; ?>>Present</option>
                                                    <option value="absent" <?php echo isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] == 'absent' ? 'selected' : ''; ?>>Absent</option>
                                                    <option value="late" <?php echo isset($today_attendance[$student['id']]) && $today_attendance[$student['id']] == 'late' ? 'selected' : ''; ?>>Late</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Attendance</button>
                            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/your-font-awesome-kit.js"></script>
</body>
</html> 