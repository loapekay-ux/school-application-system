<?php
include '../includes/config.php';
$pageTitle = 'Track Application - Government School Application System';
include '../includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'learner') {
    header("Location: login.php");
    exit();
}

// Get learner information
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM learners WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$learner = $stmt->fetch(PDO::FETCH_ASSOC);

// Process tracking form
$applications = [];
$tracking_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reference_number = $_POST['reference_number'];
    $id_number = $_POST['id_number'];

    // Verify ID number matches learner
    if ($id_number != $learner['id_number']) {
        $tracking_error = "ID number does not match our records";
    } else {
        // Get applications by reference number
        $sql = "SELECT a.*, s.name as school_name, s.type as school_type 
                FROM applications a
                JOIN schools s ON a.school_id = s.id
                WHERE a.learner_id = ? AND a.reference_number = ?
                ORDER BY a.priority";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$learner['id'], $reference_number]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($applications)) {
            $tracking_error = "No applications found with this reference number";
        }
    }
} else {
    // Get all applications for this learner
    $sql = "SELECT a.*, s.name as school_name, s.type as school_type 
            FROM applications a
            JOIN schools s ON a.school_id = s.id
            WHERE a.learner_id = ?
            ORDER BY a.application_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$learner['id']]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container">
    <div class="card">
        <h2>Track Your Application</h2>

        <form action="track.php" method="post" style="margin-bottom: 30px;">
            <div class="form-group">
                <label for="reference_number">Reference Number</label>
                <input type="text" id="reference_number" name="reference_number" required>
            </div>
            <div class="form-group">
                <label for="id_number">ID Number</label>
                <input type="text" id="id_number" name="id_number" value="<?php echo $learner['id_number']; ?>" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn">Track Application</button>
            </div>
        </form>

        <?php if ($tracking_error): ?>
            <div style="color: #F44336; margin-bottom: 15px;"><?php echo $tracking_error; ?></div>
        <?php endif; ?>

        <?php if (!empty($applications)): ?>
            <h3>Your Applications</h3>
            <table>
                <thead>
                    <tr>
                        <th>School</th>
                        <th>Type</th>
                        <th>Grade</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Reference</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td><?php echo $app['school_name']; ?></td>
                            <td><?php echo ucfirst($app['school_type']); ?></td>
                            <td><?php echo $app['grade']; ?></td>
                            <td><?php echo ucfirst($app['priority']); ?></td>
                            <td><span class="status-<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                            <td><?php echo $app['reference_number']; ?></td>
                            <td><?php echo date('d M Y', strtotime($app['application_date'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>