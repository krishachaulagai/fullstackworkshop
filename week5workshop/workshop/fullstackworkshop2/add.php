<?php
require __DIR__ . '/auth_check.php';
require __DIR__ . '/connect.php';

$errors = [];

$title = '';
$description = '';
$level = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $level = $_POST['level'];

    if ($title == '') {
        $errors[] = "Course title is required.";
    }

    if ($description == '') {
        $errors[] = "Description is required.";
    }

    if (!in_array($level, ['Beginner', 'Intermediate'])) {
        $errors[] = "Please select a valid level.";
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
            $errors[] = "The upload failed. Please try again.";

        } elseif ($file['size'] > $maxSize) {
            $errors[] = "File is too large. Maximum 2 MB.";

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = "Only JPG, PNG or WEBP images are allowed.";
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {

        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = "The image could not be saved.";
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO Courses (Title, Description, Level, Image)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $title,
                $description,
                $level,
                $imageFile
            ]);

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());
            $errors[] = "The course could not be saved.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Course</title>
</head>
<body>

    <h1>Add New Course</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">

        Course Title:
        <input type="text" name="title"
               value="<?= htmlspecialchars($title) ?>" required>

        <br><br>

        Description:
        <textarea name="description" required><?= htmlspecialchars($description) ?></textarea>

        <br><br>

        Level:
        <select name="level" required>
            <option value="Beginner">Beginner</option>
            <option value="Intermediate">Intermediate</option>
        </select>

        <br><br>

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>

        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">

        <br><br>

        <button type="submit">Add Course</button>

    </form>

    <br>

    <a href="index.php">Back to Home</a>

</body>
</html>
