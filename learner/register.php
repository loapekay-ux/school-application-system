<?php
include '../includes/config.php';
$pageTitle = 'Learner Registration - Government School Application System';
include '../includes/header.php';

// Process registration
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $id_number = $_POST['id_number'];
    $date_of_birth = $_POST['date_of_birth'];
    $contact_number = $_POST['contact_number'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    try {
        $pdo->beginTransaction();

        // Insert into users table
        $sql = "INSERT INTO users (username, password, user_type) VALUES (?, ?, 'learner')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $password]);
        $user_id = $pdo->lastInsertId();

        // Insert into learners table
        $sql = "INSERT INTO learners (user_id, first_name, last_name, id_number, date_of_birth, contact_number, email, address) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $first_name, $last_name, $id_number, $date_of_birth, $contact_number, $email, $address]);

        $pdo->commit();

        $_SESSION['registration_success'] = true;
        header("Location: login.php");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $registration_error = "Registration failed: " . $e->getMessage();
    }
}
?>

<div class="container">
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <h2>Learner Registration</h2>
        <?php if (isset($registration_error)): ?>
            <div style="color: #F44336; margin-bottom: 15px;"><?php echo $registration_error; ?></div>
        <?php endif; ?>
        <form action="register.php" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            <div class="form-group">
                <label for="id_number">ID Number</label>
                <input type="text" id="id_number" name="id_number" required>
            </div>
            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" required>
            </div>
            <div class="form-group">
                <label for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email">
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="3"></textarea>
            </div>
            <div class="form-group">
                <button type="submit" class="btn">Register</button>
            </div>
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>