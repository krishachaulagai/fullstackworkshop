<?php
require __DIR__ . '/auth_check.php';
require __DIR__ . '/connect.php';

$id = $_GET['id'] ?? 0;

// Find existing course
$stmt = $pdo->prepare("SELECT * FROM Courses WHERE CourseID = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found");
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $level = $_POST['level'];

    if ($title == '' || $description == '') {
        $errors[] = "Please fill in all fields.";
    }

    if (!in_array($level, ['Beginner', 'Intermediate'])) {
        $errors[] = "Invalid level.";
    }

    // Image upload settings
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Upload failed.";

        } elseif ($file['size'] > $maxSize) {
            $errors[] = "Image must be maximum 2 MB.";

        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = "Only JPG, PNG or WEBP images allowed.";
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {

        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = "Image could not be saved.";
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "UPDATE Courses
                 SET Title = ?, Description = ?, Level = ?,
                     Image = COALESCE(?, Image)
                 WHERE CourseID = ?"
            );

            $stmt->execute([
                $title,
                $description,
                $level,
                $imageFile,
                $id
            ]);

            // Remove old image if a new one was uploaded
            if ($imageFile !== null && !empty($course['Image'])) {

                $oldPath = __DIR__ . '/uploads/'
                    . basename($course['Image']);

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());
            $errors[] = "Course could not be updated.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Course</title>
</head>
<body>

    <h1>Edit Course</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">

        Course Title:
        <input type="text" name="title"
               value="<?= htmlspecialchars($course['Title']) ?>" required>

        <br><br>

        Description:
        <textarea name="description" required><?= htmlspecialchars($course['Description']) ?></textarea>

        <br><br>

        Level:
        <select name="level">
            <option value="Beginner"
                <?= $course['Level'] == 'Beginner' ? 'selected' : '' ?>>
                Beginner
            </option>

            <option value="Intermediate"
                <?= $course['Level'] == 'Intermediate' ? 'selected' : '' ?>>
                Intermediate
            </option>
        </select>

        <br><br>

        <label for="file">Change Image (JPG, PNG or WEBP, maximum 2 MB)</label>

        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">

        <br><br>

        <button type="submit">Update Course</button>

    </form>

    <br>
    <a href="index.php">Back to Home</a>

</body>
</html>
