<?php
include '../includes/config.php';
$pageTitle = 'Learner Login - Government School Application System';
include '../includes/header.php';

// Process login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = ? AND user_type = 'learner'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'learner';
            header("Location: dashboard.php");
            exit();
        } else {
            $login_error = "Invalid password";
        }
    } else {
        $login_error = "Invalid username";
    }
}
?>

<div class="container">
    <div class="card" style="max-width: 500px; margin: 0 auto;">
        <h2>Learner Login</h2>
        <?php if (isset($login_error)): ?>
            <div style="color: #F44336; margin-bottom: 15px;"><?php echo $login_error; ?></div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn">Login</button>
            </div>
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>