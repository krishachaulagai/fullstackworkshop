<?php
require __DIR__ . '/auth_check.php';
require __DIR__ . '/connect.php';

$id = $_GET['id'] ?? 0;

// Find course
$stmt = $pdo->prepare("SELECT * FROM Courses WHERE CourseID = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found");
}

// Delete course
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = ?"
        );

        $stmt->execute([$id]);

        // Delete image from uploads folder
        if (!empty($course['Image'])) {

            $path = __DIR__ . '/uploads/'
                . basename($course['Image']);

            if (is_file($path)) {
                unlink($path);
            }
        }

        header("Location: index.php");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());
        die("Course could not be deleted.");
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Course</title>
</head>
<body>

    <h1>Delete Course</h1>

    <p>Are you sure you want to delete this course?</p>

    <h3><?= htmlspecialchars($course['Title']) ?></h3>

    <form method="POST">
        <button type="submit">Yes, Delete</button>
        <a href="index.php">Cancel</a>
    </form>

</body>
</html>
