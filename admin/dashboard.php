<?php
include '../includes/config.php';
$pageTitle = 'Admin Dashboard - Government School Application System';
include '../includes/header.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'];

// Get grade capacities for this school
$sql = "SELECT gc.*, 
               (SELECT COUNT(*) FROM applications a WHERE a.school_id = gc.school_id AND a.grade = gc.grade AND a.status = 'approved') as approved_count,
               (SELECT COUNT(*) FROM applications a WHERE a.school_id = gc.school_id AND a.grade = gc.grade AND a.status = 'secured') as secured_count
        FROM grade_capacities gc
        WHERE gc.school_id = ?
        ORDER BY gc.grade";
$stmt = $pdo->prepare($sql);
$stmt->execute([$school_id]);
$grade_capacities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get application counts by status
$sql = "SELECT status, COUNT(*) as count 
        FROM applications 
        WHERE school_id = ? 
        GROUP BY status";
$stmt = $pdo->prepare($sql);
$stmt->execute([$school_id]);
$status_counts = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $status_counts[$row['status']] = $row['count'];
}

// Get pending applications
$sql = "SELECT a.*, l.first_name, l.last_name 
        FROM applications a
        JOIN learners l ON a.learner_id = l.id
        WHERE a.school_id = ? AND a.status = 'pending'
        ORDER BY a.priority, a.application_date";
$stmt = $pdo->prepare($sql);
$stmt->execute([$school_id]);
$pending_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get approved applications
$sql = "SELECT a.*, l.first_name, l.last_name 
        FROM applications a
        JOIN learners l ON a.learner_id = l.id
        WHERE a.school_id = ? AND a.status = 'approved'
        ORDER BY a.application_date";
$stmt = $pdo->prepare($sql);
stmt = $pdo->prepare($sql);$stmt->execute([$school_id]);
$approved_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get secured applications
$sql = "SELECT a.*, l.first_name, l.last_name 
        FROM applications a
        JOIN learners l ON a.learner_id = l.id
        WHERE a.school_id = ? AND a.status = 'secured'
        ORDER BY a.application_date";
$stmt = $pdo->prepare($sql);
$stmt->execute([$school_id]);
$secured_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get rejected applications
$sql = "SELECT a.*, l.first_name, l.last_name 
        FROM applications a
        JOIN learners l ON a.learner_id = l.id
        WHERE a.school_id = ? AND a.status = 'rejected'
        ORDER BY a.application_date";
$stmt = $pdo->prepare($sql);
$stmt->execute([$school_id]);
$rejected_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <div class="card">
        <h2><?php echo $school_name; ?> - Admin Dashboard</h2>
        <div class="dashboard-stats" style="display: flex; justify-content: space-between; margin: 20px 0;">
            <div class="stat-card" style="background-color: #222; padding: 15px; border-radius: 8px; text-align: center; flex: 1; margin: 0 10px;">
                <h3 style="color: #FF9800;">Pending</h3>
                <p style="font-size: 24px; font-weight: bold;"><?php echo isset($status_counts['pending']) ? $status_counts['pending'] : 0; ?></p>
            </div>
            <div class="stat-card" style="background-color: #222; padding: 15px; border-radius: 8px; text-align: center; flex: 1; margin: 0 10px;">
                <h3 style="color: #4CAF50;">Approved</h3>
                <p style="font-size: 24px; font-weight: bold;"><?php echo isset($status_counts['approved']) ? $status_counts['approved'] : 0; ?></p>
            </div>
            <div class="stat-card" style="background-color: #222; padding: 15px; border-radius: 8px; text-align: center; flex: 1; margin: 0 10px;">
                <h3 style="color: #2196F3;">Secured</h3>
                <p style="font-size: 24px; font-weight: bold;"><?php echo isset($status_counts['secured']) ? $status_counts['secured'] : 0; ?></p>
            </div>
            <div class="stat-card" style="background-color: #222; padding: 15px; border-radius: 8px; text-align: center; flex: 1; margin: 0 10px;">
                <h3 style="color: #F44336;">Rejected</h3>
                <p style="font-size: 24px; font-weight: bold;"><?php echo isset($status_counts['rejected']) ? $status_counts['rejected'] : 0; ?></p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Grade Capacities</h2>
        <table>
            <thead>
                <tr>
                    <th>Grade</th>
                    <th>Max Capacity</th>
                    <th>Approved</th>
                    <th>Secured</th>
                    <th>Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grade_capacities as $capacity): ?>
                    <?php
                    $approved = isset($capacity['approved_count']) ? $capacity['approved_count'] : 0;
                    $secured = isset($capacity['secured_count']) ? $capacity['secured_count'] : 0;
                    $available = $capacity['max_capacity'] - $approved - $secured;
                    ?>
                    <tr>
                        <td><?php echo $capacity['grade']; ?></td>
                        <td><?php echo $capacity['max_capacity']; ?></td>
                        <td><?php echo $approved; ?></td>
                        <td><?php echo $secured; ?></td>
                        <td><?php echo $available; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h2>Pending Applications</h2>
        <?php if (empty($pending_applications)): ?>
            <p>No pending applications.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Grade</th>
                        <th>Priority</th>
                        <th>Application Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_applications as $app): ?>
                        <tr>
                            <td><?php echo $app['first_name'] . ' ' . $app['last_name']; ?></td>
                            <td><?php echo $app['grade']; ?></td>
                            <td><?php echo ucfirst($app['priority']); ?></td>
                            <td><?php echo date('d M Y', strtotime($app['application_date'])); ?></td>
                            <td>
                                <a href="application.php?id=<?php echo $app['id']; ?>" class="btn" style="padding: 5px 10px; font-size: 14px;">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
