<?php
include '../includes/config.php';
$pageTitle = 'Application Details - Government School Application System';
include '../includes/header.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

$school_id = $_SESSION['school_id'];
$school_name = $_SESSION['school_name'];

// Get application ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$application_id = $_GET['id'];

// Get application details
$sql = "SELECT a.*, l.first_name, l.last_name, l.id_number, l.date_of_birth, l.contact_number, l.email, l.address, s.name as school_name, s.type as school_type
        FROM applications a
        JOIN learners l ON a.learner_id = l.id
        JOIN schools s ON a.school_id = s.id
        WHERE a.id = ? AND a.school_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$application_id, $school_id]);
$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header("Location: dashboard.php");
    exit();
}

// Get academic results
$sql = "SELECT * FROM academic_results WHERE application_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$application_id]);
$academic_results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];

    switch ($action) {
        case 'approve':
            $status = 'approved';
            break;
        case 'secure':
            $status = 'secured';
            break;
        case 'reject':
            $status = 'rejected';
            break;
        default:
            $status = 'pending';
    }

    $sql = "UPDATE applications SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status, $application_id]);

    // If status is approved and delete option is checked, delete the application
    if ($status == 'approved' && isset($_POST['delete_after_approve']) && $_POST['delete_after_approve'] == '1') {
        $sql = "DELETE FROM applications WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$application_id]);
    }

    header("Location: dashboard.php");
    exit();
}
?>

<div class="container">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>Application Details</h2>
            <a href="dashboard.php" class="btn">Back to Dashboard</a>
        </div>

        <div class="application-details" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h3>Student Information</h3>
                <p><strong>Name:</strong> <?php echo $application['first_name'] . ' ' . $application['last_name']; ?></p>
                <p><strong>ID Number:</strong> <?php echo $application['id_number']; ?></p>
                <p><strong>Date of Birth:</strong> <?php echo date('d M Y', strtotime($application['date_of_birth'])); ?></p>
                <p><strong>Contact Number:</strong> <?php echo $application['contact_number']; ?></p>
                <p><strong>Email:</strong> <?php echo $application['email']; ?></p>
                <p><strong>Address:</strong> <?php echo $application['address']; ?></p>
            </div>

            <div>
                <h3>Application Information</h3>
                <p><strong>School:</strong> <?php echo $application['school_name']; ?></p>
                <p><strong>School Type:</strong> <?php echo ucfirst($application['school_type']); ?></p>
                <p><strong>Grade:</strong> <?php echo $application['grade']; ?></p>
                <p><strong>Priority:</strong> <?php echo ucfirst($application['priority']); ?></p>
                <p><strong>Status:</strong> <span class="status-<?php echo $application['status']; ?>"><?php echo ucfirst($application['status']); ?></span></p>
                <p><strong>Application Date:</strong> <?php echo date('d M Y', strtotime($application['application_date'])); ?></p>
                <p><strong>Reference Number:</strong> <?php echo $application['reference_number']; ?></p>
            </div>
        </div>

        <?php if (!empty($academic_results)): ?>
            <div style="margin-top: 30px;">
                <h3>Academic Results</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($academic_results as $result): ?>
                            <tr>
                                <td><?php echo $result['subject']; ?></td>
                                <td><?php echo $result['level']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($application['status'] == 'pending'): ?>
            <div style="margin-top: 30px;">
                <h3>Actions</h3>
                <form action="application.php?id=<?php echo $application_id; ?>" method="post">
                    <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                        <button type="submit" name="action" value="approve" class="btn" style="background-color: #4CAF50;">Approve</button>
                        <button type="submit" name="action" value="secure" class="btn" style="background-color: #2196F3;">Secure</button>
                        <button type="submit" name="action" value="reject" class="btn" style="background-color: #F44336;">Reject</button>
                    </div>
                    <div>
                        <label>
                            <input type="checkbox" name="delete_after_approve" value="1">
                            Delete application after approval
                        </label>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>