<?php
include '../includes/config.php';
$pageTitle = 'Learner Dashboard - Government School Application System';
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

// Get learner applications
$sql = "SELECT a.*, s.name as school_name, s.type as school_type 
        FROM applications a
        JOIN schools s ON a.school_id = s.id
        WHERE a.learner_id = ?
        ORDER BY a.application_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$learner['id']]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <div class="card">
        <h2>Welcome, <?php echo $learner['first_name'] . ' ' . $learner['last_name']; ?></h2>
        <p>Here you can apply for schools and track your applications.</p>
        <div class="dashboard-actions" style="margin-top: 20px;">
            <a href="apply.php" class="btn">Apply for School</a>
            <a href="track.php" class="btn">Track Applications</a>
        </div>
    </div>

    <div class="card">
        <h2>Your Applications</h2>
        <?php if (empty($applications)): ?>
            <p>You haven't submitted any applications yet.</p>
        <?php else: ?>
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