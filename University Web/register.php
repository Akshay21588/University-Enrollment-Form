<?php
// Database configuration (Update $host to Private IP / RDS endpoint in Stage 2)
$host    = '127.0.0.1';
$db      = 'studentdata';
$user    = 'root';
$pass    = 'root';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// Strip non-digits from numeric-only text fields
$rawPhone         = preg_replace('/\D/', '', $_POST['phone'] ?? '');
$rawGuardianPhone = preg_replace('/\D/', '', $_POST['guardian_phone'] ?? '');
$rawPincode       = preg_replace('/\D/', '', $_POST['pincode'] ?? '');

$data = [
    'full_name'          => trim($_POST['full_name'] ?? ''),
    'email'              => trim($_POST['email'] ?? ''),
    'phone'              => $rawPhone ? '+91 ' . $rawPhone : '',
    'dob'                => trim($_POST['dob'] ?? ''),
    'gender'             => trim($_POST['gender'] ?? ''),
    'program'            => trim($_POST['program'] ?? ''),
    'department'         => trim($_POST['department'] ?? ''),
    'admission_type'     => trim($_POST['admission_type'] ?? ''),
    'previous_institute' => trim($_POST['previous_institute'] ?? ''),
    'percentage'         => trim($_POST['percentage'] ?? ''),
    'passing_year'       => trim($_POST['passing_year'] ?? ''),
    'guardian_name'      => trim($_POST['guardian_name'] ?? ''),
    'guardian_phone'     => $rawGuardianPhone ? '+91 ' . $rawGuardianPhone : '',
    'city'               => trim($_POST['city'] ?? ''),
    'state'              => trim($_POST['state'] ?? ''),
    'pincode'            => $rawPincode,
    'address'            => trim($_POST['address'] ?? ''),
];

$statusClass = 'status-error';
$title       = 'Registration Failed';
$message     = 'Please fill in all required fields.';
$regId       = null;

if (in_array('', $data, true)) {
    $message = 'Please fill in all required fields.';
} elseif (strlen($rawPhone) !== 10 || strlen($rawGuardianPhone) !== 10) {
    $message = 'Both student and guardian mobile numbers must be exactly 10 digits.';
} elseif (!is_numeric($data['percentage']) || $data['percentage'] < 0 || $data['percentage'] > 100) {
    $message = 'Aggregate percentage must be between 0 and 100.';
} elseif (!ctype_digit($data['passing_year']) || (int)$data['passing_year'] < 2000 || (int)$data['passing_year'] > 2026) {
    $message = 'Passing year must be between 2000 and 2026.';
} else {
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);

        $sql = "INSERT INTO students (
                    full_name, email, phone, dob, gender,
                    program, department, admission_type,
                    previous_institute, percentage, passing_year,
                    guardian_name, guardian_phone, city, state, pincode, address
                ) VALUES (
                    :full_name, :email, :phone, :dob, :gender,
                    :program, :department, :admission_type,
                    :previous_institute, :percentage, :passing_year,
                    :guardian_name, :guardian_phone, :city, :state, :pincode, :address
                )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':full_name'          => $data['full_name'],
            ':email'              => $data['email'],
            ':phone'              => $data['phone'],
            ':dob'                => $data['dob'],
            ':gender'             => $data['gender'],
            ':program'            => $data['program'],
            ':department'         => $data['department'],
            ':admission_type'     => $data['admission_type'],
            ':previous_institute' => $data['previous_institute'],
            ':percentage'         => $data['percentage'],
            ':passing_year'       => $data['passing_year'],
            ':guardian_name'      => $data['guardian_name'],
            ':guardian_phone'     => $data['guardian_phone'],
            ':city'               => $data['city'],
            ':state'              => $data['state'],
            ':pincode'            => $data['pincode'],
            ':address'            => $data['address'],
        ]);

        $regId       = $pdo->lastInsertId();
        $statusClass = 'status-success';
        $title       = 'Registration Confirmed';
        $message     = 'Student record has been saved to MariaDB successfully.';

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = 'This email address is already registered. Please use a different email.';
        } else {
            error_log("DB Error: " . $e->getMessage());
            $message = 'Database connection error. Verify MariaDB service status and credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($title); ?></title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <main class="container">
    <div class="form-card status-box <?php echo $statusClass; ?>">
      <h2><?php echo htmlspecialchars($title); ?></h2>
      <p><?php echo htmlspecialchars($message); ?></p>

      <?php if ($regId !== null): ?>
        <table class="receipt-table">
          <tr><th>Enrollment ID</th><td><strong>#UNI-<?php echo htmlspecialchars($regId); ?></strong></td></tr>
          <tr><th>Student Name</th><td><?php echo htmlspecialchars($data['full_name']); ?></td></tr>
          <tr><th>Email / Phone</th><td><?php echo htmlspecialchars($data['email'] . ' | ' . $data['phone']); ?></td></tr>
          <tr><th>Program & Dept</th><td><?php echo htmlspecialchars($data['program'] . ' — ' . $data['department']); ?></td></tr>
          <tr><th>Admission Type</th><td><?php echo htmlspecialchars($data['admission_type']); ?></td></tr>
          <tr><th>Qualification</th><td><?php echo htmlspecialchars($data['previous_institute'] . ' (' . $data['percentage'] . '%, ' . $data['passing_year'] . ')'); ?></td></tr>
          <tr><th>Guardian</th><td><?php echo htmlspecialchars($data['guardian_name'] . ' (' . $data['guardian_phone'] . ')'); ?></td></tr>
          <tr><th>Location</th><td><?php echo htmlspecialchars($data['city'] . ', ' . $data['state'] . ' - ' . $data['pincode']); ?></td></tr>
        </table>
      <?php endif; ?>

      <a href="index.html" class="btn-back">Register Another Student</a>
    </div>
  </main>
</body>
</html>