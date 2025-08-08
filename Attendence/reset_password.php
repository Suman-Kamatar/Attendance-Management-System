<?php
session_start();
require_once 'config.php';

if (!isset($_GET['token'])) {
    header("Location: login.php");
    exit();
}

$token = $_GET['token'];

// Verify token
$stmt = $pdo->prepare("
    SELECT pr.*, t.email 
    FROM password_resets pr 
    JOIN teachers t ON pr.teacher_id = t.id 
    WHERE pr.token = ? AND pr.expires_at > NOW() AND pr.used = 0
");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    $error = "Invalid or expired reset link. Please request a new password reset.";
} else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE teachers SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $reset['teacher_id']]);
            
            // Mark token as used
            $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
            $stmt->execute([$reset['id']]);
            
            $pdo->commit();
            
            // Send confirmation email
            $to = $reset['email'];
            $subject = "Password Reset Successful";
            $message = "Your password has been successfully reset.\n\n";
            $message .= "If you did not make this change, please contact support immediately.\n\n";
            $message .= "Best regards,\nAttendance System";
            
            $headers = "From: noreply@attendance.com";
            mail($to, $subject, $message, $headers);
            
            $_SESSION['success'] = "Your password has been reset successfully. Please login with your new password.";
            header("Location: login.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "An error occurred. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand animate__animated animate__fadeIn" href="#">
                <i class="fas fa-graduation-cap"></i> Attendance System
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link animate__animated animate__fadeIn" href="login.php">Login</a>
            </div>
        </div>
    </nav>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card animate__animated animate__fadeIn">
                    <div class="card-header text-center">
                        <h3 class="mb-0"><i class="fas fa-key"></i> Reset Password</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger animate__animated animate__fadeIn"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if (!isset($error) || $error !== "Invalid or expired reset link. Please request a new password reset."): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="8">
                                <div class="form-text">Password must be at least 8 characters long.</div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Reset Password</button>
                            </div>
                        </form>
                        <?php endif; ?>
                        <div class="text-center mt-3">
                            <p>Remember your password? <a href="login.php">Login here</a></p>
                            <p>Need a new reset link? <a href="forgot_password.php">Request here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/your-font-awesome-kit.js"></script>
</body>
</html> 