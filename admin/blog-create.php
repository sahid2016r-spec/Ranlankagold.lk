
<?php
require_once __DIR__ . '/../includes/app.php';
if (!rl_admin_user()) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/partials/top.php';

// Handle form submission
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? date('F j, Y'));
    $author = trim($_POST['author'] ?? 'Ran Lanka Gem & Jewellery');
    $image = trim($_POST['image'] ?? 'assets/images/banners/your-image.webp');
    $content = trim($_POST['content'] ?? '');
    $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
    $filename = __DIR__ . '/../blog-' . $slug . '.php';

    if ($title && $content) {
        $template = file_get_contents(__DIR__ . '/../blog-template.php');
        $template = str_replace([
            'Your Blog Post Title Here',
            'April 30, 2026',
            'Ran Lanka Gem & Jewellery',
            'assets/images/banners/your-image.webp',
            '<h2>Section Heading</h2>\n      <p>Start writing your blog content here. You can use <strong>HTML</strong> tags for formatting, lists, images, and more.</p>\n      <ul>\n        <li>Bullet point example 1</li>\n        <li>Bullet point example 2</li>\n      </ul>\n      <h3>Subsection Heading</h3>\n      <p>Continue your content...</p>\n      <!-- Add more sections as needed -->',
        ], [
            $title,
            $date,
            $author,
            $image,
            $content,
        ], $template);
        if (file_put_contents($filename, $template)) {
            $success = true;
        } else {
            $error = 'Failed to write blog file.';
        }
    } else {
        $error = 'Title and content are required.';
    }
}
?>
<div class="container mt-4">
    <h1>Create New Blog Post</h1>
    <?php if ($success): ?>
        <div class="alert alert-success">Blog post created successfully!</div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="text" name="date" class="form-control" value="<?php echo date('F j, Y'); ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Author</label>
            <input type="text" name="author" class="form-control" value="Ran Lanka Gem & Jewellery">
        </div>
        <div class="mb-3">
            <label class="form-label">Image Path</label>
            <input type="text" name="image" class="form-control" value="assets/images/banners/your-image.webp">
        </div>
        <div class="mb-3">
            <label class="form-label">Content (HTML allowed)</label>
            <textarea name="content" class="form-control" rows="10" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Create Blog Post</button>
    </form>
</div>
<?php require_once __DIR__ . '/partials/bottom.php'; ?>
