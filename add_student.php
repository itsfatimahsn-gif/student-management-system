
<?php
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$fields = [
    "roll_no", "full_name", "email", "phone", "gender",
    "date_of_birth", "department", "semester", "address",
    "admission_date"
];

$data = [];

foreach ($fields as $field) {
    $data[$field] = trim($_POST[$field] ?? "");

    if ($data[$field] === "") {
        die("All fields are required.");
    }
}

if (!filter_var($data["email"], FILTER_VALIDATE_EMAIL)) {
    die("Please enter a valid email address.");
}

if (!ctype_digit($data["semester"]) ||
    (int)$data["semester"] < 1 ||
    (int)$data["semester"] > 8) {
    die("Semester must be between 1 and 8.");
}

$sql = "INSERT INTO students
(roll_no, full_name, email, phone, gender, date_of_birth,
department, semester, address, admission_date)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sssssssiss",
    $data["roll_no"],
    $data["full_name"],
    $data["email"],
    $data["phone"],
    $data["gender"],
    $data["date_of_birth"],
    $data["department"],
    $data["semester"],
    $data["address"],
    $data["admission_date"]
);

if ($stmt->execute()) {
    header("Location: index.php?success=added");
    exit;
}

die("Could not save student: " . htmlspecialchars($stmt->error));
