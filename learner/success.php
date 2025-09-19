<?php
include '../includes/config.php';
$pageTitle = 'Application Success - Government School Application System';
include '../includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'learner') {
    header("Location: login.php");
    exit();
}

// Check if application was successful
if (!isset($_SESSION['application_success']) || !$_SESSION['application_success']) {
    header("Location: apply.php");
    exit();
}

$reference_number = $_SESSION['reference_number'];

// Unset session variables
unset($_SESSION['application_success']);
unset($_SESSION['reference_number']);
?>

<div class="container">
    <div class="card" style="max-width: 600px; margin: 0 auto; text-align: center;">
        <h2>Application Successful!</h2>
        <div style="font-size: 24px; margin: 20px 0;">
            <i class="fas fa-check-circle" style="color: #4CAF50;"></i>
        </div>
        <p>Thank you for your application. You have secured yourself a spot.</p>
        <p style="margin: 20px 0;"><strong>Please use your reference number to track your application:</strong></p>
        <p style="font-size: 20px; font-weight: bold; color: #00ffff;"><?php echo $reference_number; ?></p>
        <div style="margin-top: 30px;">
            <a href="dashboard.php" class="btn">Back to Dashboard</a>
            <a href="track.php" class="btn">Track Application</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>