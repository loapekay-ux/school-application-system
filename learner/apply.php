<?php
include '../includes/config.php';
$pageTitle = 'Apply for School - Government School Application System';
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

// Get districts
$sql = "SELECT * FROM districts ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$districts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $district_id = $_POST['district_id'];
    $region_id = $_POST['region_id'];
    $school_type = $_POST['school_type'];
    $grade = $_POST['grade'];
    $priority_schools = isset($_POST['priority_schools']) ? $_POST['priority_schools'] : [];

    try {
        $pdo->beginTransaction();

        // Generate reference number
        $reference_number = 'REF' . date('Ymd') . rand(1000, 9999);

        // Insert applications for each selected school
        foreach ($priority_schools as $priority => $school_id) {
            if (!empty($school_id)) {
                $sql = "INSERT INTO applications (learner_id, school_id, grade, priority, reference_number) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$learner['id'], $school_id, $grade, $priority, $reference_number]);

                $application_id = $pdo->lastInsertId();

                // If grade is 2 or higher, add academic results
                if ($grade >= 2 && isset($_POST['subjects'])) {
                    foreach ($_POST['subjects'] as $subject => $level) {
                        if ($subject != 'Life Orientation' && $subject != 'Life Skills' && !empty($level)) {
                            $sql = "INSERT INTO academic_results (application_id, subject, level) 
                                    VALUES (?, ?, ?)";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$application_id, $subject, $level]);
                        }
                    }
                }
            }
        }

        $pdo->commit();

        $_SESSION['application_success'] = true;
        $_SESSION['reference_number'] = $reference_number;
        header("Location: success.php");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $application_error = "Application failed: " . $e->getMessage();
    }
}

// Get regions if district is selected
$regions = [];
if (isset($_GET['district_id'])) {
    $district_id = $_GET['district_id'];
    $sql = "SELECT * FROM regions WHERE district_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$district_id]);
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get schools if region and school type are selected
$schools = [];
if (isset($_GET['region_id']) && isset($_GET['school_type'])) {
    $region_id = $_GET['region_id'];
    $school_type = $_GET['school_type'];

    $sql = "SELECT * FROM schools WHERE region_id = ? AND type = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$region_id, $school_type]);
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container">
    <div class="card">
        <h2>Apply for School</h2>
        <?php if (isset($application_error)): ?>
            <div style="color: #F44336; margin-bottom: 15px;"><?php echo $application_error; ?></div>
        <?php endif; ?>

        <form action="apply.php" method="post" id="applicationForm">
            <div class="form-group">
                <label for="district_id">Select District</label>
                <select id="district_id" name="district_id" required onchange="loadRegions(this.value)">
                    <option value="">-- Select District --</option>
                    <?php foreach ($districts as $district): ?>
                        <option value="<?php echo $district['id']; ?>" <?php echo (isset($_GET['district_id']) && $_GET['district_id'] == $district['id']) ? 'selected' : ''; ?>>
                            <?php echo $district['name']; ?>, <?php echo $district['province']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="region_id">Select Region</label>
                <select id="region_id" name="region_id" required onchange="loadSchools(this.value)">
                    <option value="">-- Select Region --</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?php echo $region['id']; ?>" <?php echo (isset($_GET['region_id']) && $_GET['region_id'] == $region['id']) ? 'selected' : ''; ?>>
                            <?php echo $region['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="school_type">School Type</label>
                <select id="school_type" name="school_type" required onchange="loadSchools(document.getElementById('region_id').value)">
                    <option value="">-- Select School Type --</option>
                    <option value="primary" <?php echo (isset($_GET['school_type']) && $_GET['school_type'] == 'primary') ? 'selected' : ''; ?>>Primary School (Grade 0-7)</option>
                    <option value="secondary" <?php echo (isset($_GET['school_type']) && $_GET['school_type'] == 'secondary') ? 'selected' : ''; ?>>Secondary School (Grade 8-12)</option>
                    <option value="high" <?php echo (isset($_GET['school_type']) && $_GET['school_type'] == 'high') ? 'selected' : ''; ?>>High School (Grade 8-12)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="grade">Grade</label>
                <select id="grade" name="grade" required>
                    <option value="">-- Select Grade --</option>
                    <?php
                    if (isset($_GET['school_type'])) {
                        $school_type = $_GET['school_type'];
                        $start_grade = ($school_type == 'primary') ? 0 : 8;
                        $end_grade = ($school_type == 'primary') ? 7 : 12;

                        for ($i = $start_grade; $i <= $end_grade; $i++) {
                            echo "<option value="$i">Grade $i</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div id="schoolsSection" style="<?php echo !empty($schools) ? 'display: block;' : 'display: none;'; ?>">
                <h3>Select Schools</h3>
                <p>Select up to 3 schools and prioritize them:</p>

                <div class="form-group">
                    <label>High Priority School</label>
                    <select name="priority_schools[high]" required>
                        <option value="">-- Select School --</option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?php echo $school['id']; ?>"><?php echo $school['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Middle Priority School</label>
                    <select name="priority_schools[middle]">
                        <option value="">-- Select School --</option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?php echo $school['id']; ?>"><?php echo $school['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Low Priority School</label>
                    <select name="priority_schools[low]">
                        <option value="">-- Select School --</option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?php echo $school['id']; ?>"><?php echo $school['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="academicResultsSection" style="display: none;">
                <h3>Academic Results</h3>
                <p>Please enter your academic levels (excluding Life Orientation and Life Skills):</p>

                <div class="form-group">
                    <label>Mathematics</label>
                    <select name="subjects[Mathematics]">
                        <option value="">-- Select Level --</option>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>English</label>
                    <select name="subjects[English]">
                        <option value="">-- Select Level --</option>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Science</label>
                    <select name="subjects[Science]">
                        <option value="">-- Select Level --</option>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-top: 30px;">
                <button type="submit" class="btn">Submit Application</button>
            </div>
        </form>
    </div>
</div>

<script>
    function loadRegions(districtId) {
        if (districtId) {
            window.location.href = "apply.php?district_id=" + districtId;
        }
    }

    function loadSchools(regionId) {
        const schoolType = document.getElementById('school_type').value;

        if (regionId && schoolType) {
            window.location.href = "apply.php?district_id=<?php echo isset($_GET['district_id']) ? $_GET['district_id'] : ''; ?>&region_id=" + regionId + "&school_type=" + schoolType;
        }
    }

    // Show academic results section for grades 2-12
    document.getElementById('grade').addEventListener('change', function() {
        const grade = parseInt(this.value);
        const academicSection = document.getElementById('academicResultsSection');

        if (grade >= 2) {
            academicSection.style.display = 'block';
        } else {
            academicSection.style.display = 'none';
        }
    });
</script>

<?php include '../includes/footer.php'; ?>