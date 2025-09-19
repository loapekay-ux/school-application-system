<?php
include '../includes/config.php';
$pageTitle = 'Admin Login - Government School Application System';
include '../includes/header.php';

// Process login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pin_code = $_POST['pin_code'];

    $sql = "SELECT a.*, u.username, s.name as school_name 
            FROM admins a
            JOIN users u ON a.user_id = u.id
            JOIN schools s ON a.school_id = s.id
            WHERE a.pin_code = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$pin_code]);

    if ($stmt->rowCount() == 1) {
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['user_id'] = $admin['user_id'];
        $_SESSION['school_id'] = $admin['school_id'];
        $_SESSION['user_type'] = 'admin';
        $_SESSION['school_name'] = $admin['school_name'];

        header("Location: dashboard.php");
        exit();
    } else {
        $login_error = "Invalid PIN code";
    }
}
?>

<div class="container">
    <div class="card" style="max-width: 500px; margin: 0 auto;">
        <h2>Admin Login</h2>
        <?php if (isset($login_error)): ?>
            <div style="color: #F44336; margin-bottom: 15px;"><?php echo $login_error; ?></div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="pin_code">5-Digit PIN Code</label>
                <input type="password" id="pin_code" name="pin_code" maxlength="5" pattern="[0-9]{5}" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn">Login</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>