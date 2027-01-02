<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

// Search and filter values
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$page = max(1, (int) ($_GET['page'] ?? 1));

$perPage = 10;

// Create search conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.Level = :filter';
    $params['filter'] = $filter;
}

// Build WHERE condition
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM Courses m';

// Count total courses
$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int) $count->fetchColumn();

// Calculate pages
$totalPages = max(1, (int) ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Get courses
$sql = 'SELECT m.CourseID, m.Title, m.Description,
               m.Level, m.Image'
     . $fromSql . $whereSql
     . ' ORDER BY m.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

// Bind search and filter values
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pink Learning Hub</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <h1>Pink Learning Hub</h1>

    <a href="logout.php">Logout</a>

    <h2>Our Courses</h2>

    <a href="add.php">Add New Course</a>

    <br><br>

    <!-- Search and Filter Form -->
    <form method="GET" action="index.php">

        <input
            type="search"
            name="q"
            placeholder="Search courses"
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="filter">

            <option value="">All Levels</option>

            <option value="Beginner"
                <?= $filter == 'Beginner' ? 'selected' : '' ?>>
                Beginner
            </option>

            <option value="Intermediate"
                <?= $filter == 'Intermediate' ? 'selected' : '' ?>>
                Intermediate
            </option>

        </select>

        <button type="submit">Search</button>

        <a href="index.php">Reset</a>

    </form>

    <br>

    <!-- Display Courses -->
    <?php if (!$courses): ?>

        <p>No courses found.</p>

    <?php endif; ?>

    <?php foreach ($courses as $course): ?>

        <div class="course-card">

            <h3>
                <?= htmlspecialchars($course['Title']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($course['Description']) ?>
            </p>

            <p>
                Level: <?= htmlspecialchars($course['Level']) ?>
            </p>

            <?php if (!empty($course['Image'])): ?>

                <img
                    src="uploads/<?= htmlspecialchars(basename($course['Image'])) ?>"
                    alt="Course Image"
                    width="200"
                >

                <br><br>

            <?php endif; ?>

            <a href="edit.php?id=<?= $course['CourseID'] ?>">
                Edit
            </a>

            <a href="delete.php?id=<?= $course['CourseID'] ?>">
                Delete
            </a>

        </div>

        <br>

    <?php endforeach; ?>

    <!-- Pagination -->
    <div class="pagination">

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

            <?php
            $linkParams = ['page' => $i];

            if ($search !== '') {
                $linkParams['q'] = $search;
            }

            if ($filter !== '') {
                $linkParams['filter'] = $filter;
            }

            $url = 'index.php?' . http_build_query($linkParams);
            ?>

            <a href="<?= htmlspecialchars($url) ?>">
                <?= $i ?>
            </a>

        <?php endfor; ?>

    </div>

</body>
</html>
