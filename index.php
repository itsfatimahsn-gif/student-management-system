
<?php
require_once "db.php";

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// DELETE STUDENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $id = (int)($_POST["id"] ?? 0);

    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php?success=deleted");
    exit;
}

// UPDATE STUDENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update") {
    $id = (int)($_POST["id"] ?? 0);
    $roll_no = trim($_POST["roll_no"] ?? "");
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $date_of_birth = $_POST["date_of_birth"] ?? "";
    $department = trim($_POST["department"] ?? "");
    $semester = (int)($_POST["semester"] ?? 0);
    $address = trim($_POST["address"] ?? "");
    $admission_date = $_POST["admission_date"] ?? "";

    $stmt = $conn->prepare(
        "UPDATE students SET roll_no=?, full_name=?, email=?, phone=?,
        gender=?, date_of_birth=?, department=?, semester=?, address=?,
        admission_date=? WHERE id=?"
    );

    $stmt->bind_param(
        "sssssssissi",
        $roll_no,
        $full_name,
        $email,
        $phone,
        $gender,
        $date_of_birth,
        $department,
        $semester,
        $address,
        $admission_date,
        $id
    );

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: index.php?success=updated");
        exit;
    }

    $error = "Could not update student. Check that the roll number is unique.";
    $stmt->close();
}

// LOAD STUDENT FOR EDITING
$editStudent = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editStudent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// LOAD ALL STUDENTS
$result = $conn->query("SELECT * FROM students ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Management System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Student Management System</h2>
            <p class="text-secondary mb-0">Manage student records</p>
        </div>

        <button class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#studentModal">
            + Add Student
        </button>
    </div>

    <?php if (isset($_GET["success"])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php
            $messages = [
                "added" => "Student added successfully!",
                "updated" => "Student updated successfully!",
                "deleted" => "Student deleted successfully!"
            ];
            echo e($messages[$_GET["success"]] ?? "Operation completed.");
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">

                <table id="studentsTable" class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Roll No</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Gender</th>
                            <th>Date of Birth</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Address</th>
                            <th>Admission Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($row["id"]) ?></td>
                            <td><?= e($row["roll_no"]) ?></td>
                            <td><?= e($row["full_name"]) ?></td>
                            <td><?= e($row["email"]) ?></td>
                            <td><?= e($row["phone"]) ?></td>
                            <td><?= e($row["gender"]) ?></td>
                            <td><?= e($row["date_of_birth"]) ?></td>
                            <td><?= e($row["department"]) ?></td>
                            <td><?= e($row["semester"]) ?></td>
                            <td><?= e($row["address"]) ?></td>
                            <td><?= e($row["admission_date"]) ?></td>

                            <td>
                                <a href="index.php?edit=<?= (int)$row["id"] ?>"
                                   class="btn btn-sm btn-warning mb-1">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="index.php"
                                      class="d-inline"
                                      onsubmit="return confirm('Are you sure you want to delete this student?');">

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">

                                    <button type="submit" class="btn btn-sm btn-danger">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</div>

<!-- ADD / EDIT STUDENT MODAL -->
<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <?= $editStudent ? "Edit Student" : "Add Student" ?>
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <form id="studentForm"
                      action="<?= $editStudent ? "index.php" : "add_student.php" ?>"
                      method="POST">

                    <?php if ($editStudent): ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= (int)$editStudent["id"] ?>">
                    <?php endif; ?>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Roll Number</label>
                            <input type="text" name="roll_no" class="form-control"
                                   value="<?= e($editStudent["roll_no"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control"
                                   value="<?= e($editStudent["full_name"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= e($editStudent["email"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?= e($editStudent["phone"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="">Choose gender</option>
                                <?php foreach (["Male", "Female", "Other"] as $gender): ?>
                                    <option value="<?= e($gender) ?>"
                                        <?= (($editStudent["gender"] ?? "") === $gender) ? "selected" : "" ?>>
                                        <?= e($gender) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control"
                                   value="<?= e($editStudent["date_of_birth"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" class="form-control"
                                   value="<?= e($editStudent["department"] ?? "") ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select" required>
                                <option value="">Choose semester</option>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?= $i ?>"
                                        <?= ((int)($editStudent["semester"] ?? 0) === $i) ? "selected" : "" ?>>
                                        <?= $i ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2" required><?= e($editStudent["address"] ?? "") ?></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Admission Date</label>
                            <input type="date" name="admission_date" class="form-control"
                                   value="<?= e($editStudent["admission_date"] ?? "") ?>" required>
                        </div>

                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <a href="index.php" class="btn btn-secondary">Cancel</a>

                <button class="btn btn-primary" type="submit" form="studentForm">
                    <?= $editStudent ? "Update Student" : "Save Student" ?>
                </button>
            </div>

        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {
    $("#studentsTable").DataTable({
        pageLength: 10,
        scrollX: true
    });

    <?php if ($editStudent): ?>
    const modal = new bootstrap.Modal(document.getElementById("studentModal"));
    modal.show();
    <?php endif; ?>
});
</script>

</body>
</html>
