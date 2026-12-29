<?php
echo '<div style="background:yellow;color:black;padding:8px;font-weight:bold;">Loaded: admin/blog2.php ('.__FILE__.')</div>';
require_once __DIR__ . '/../includes/app.php';

$flash = ['type' => '', 'message' => ''];
$editPost = null;

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = trim($_POST['title'] ?? '');
        $imagePath = $_POST['image_path'] ?? '';
        // Validate required fields first
        if ($title === '') {
            $flash = ['type' => 'danger', 'message' => 'Error: Blog post title is required.'];
            // Preserve uploaded image preview if available
            if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
                if (!empty($imagePath)) {
                    $editPost['image_path'] = $imagePath;
                }
            }
        } else {
            // Handle file upload
            if (isset($_FILES['blog_image']) && $_FILES['blog_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/blogs/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileTmp = $_FILES['blog_image']['tmp_name'];
                $fileName = basename($_FILES['blog_image']['name']);
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($fileExt, $allowed)) {
                    $newName = uniqid('blog_', true) . '.' . $fileExt;
                    $dest = $uploadDir . $newName;
                    if (move_uploaded_file($fileTmp, $dest)) {
                        $imagePath = 'uploads/blogs/' . $newName;
                    }
                }
            }
            $data = [
                'id' => $id ?: null,
                'title' => $title,
                'slug' => $_POST['slug'] ?? '',
                'excerpt' => $_POST['excerpt'] ?? '',
                'body' => $_POST['body'] ?? '',
                'image_path' => $imagePath,
                'author' => $_POST['author'] ?? '',
                'publish_date' => $_POST['publish_date'] ?? '',
            ];
            try {
                rl_save_blog_post($data);
                $flash = ['type' => 'success', 'message' => $id ? 'Blog post updated.' : 'Blog post created.'];
            } catch (Throwable $e) {
                $flash = ['type' => 'danger', 'message' => 'Error: ' . $e->getMessage()];
            }
        }
    } elseif ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id) {
            try {
                rl_delete_blog_post($id);
                $flash = ['type' => 'success', 'message' => 'Blog post deleted.'];
            } catch (Throwable $e) {
                $flash = ['type' => 'danger', 'message' => 'Error deleting blog post: ' . $e->getMessage()];
            }
        }
    }
}

// Edit mode
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $editPost = rl_blog_post_by_id($editId);
    if (!$editPost) {
        $flash = ['type' => 'danger', 'message' => 'Blog post not found.'];
    }
}

$posts = rl_blog_posts(false, 100);

require __DIR__ . '/partials/top.php';
?>
<div class="container my-4">
    <h1 class="mb-4">Blog Posts Admin</h1>
    <?php if ($flash['message']) { ?>
        <div class="alert alert-<?php echo rl_h($flash['type']); ?>"> <?php echo rl_h($flash['message']); ?> </div>
    <?php } ?>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white"><?php echo $editPost ? 'Edit Blog Post' : 'Add New Blog Post'; ?></div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?php echo (int)($editPost['id'] ?? 0); ?>">
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. The Best Gold Investment Tips" value="<?php echo rl_h($editPost['title'] ?? ''); ?>">
                    <div class="form-text">Enter a catchy and descriptive title for your blog post. This will be shown as the main heading.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" class="form-control" placeholder="e.g. best-gold-investment-tips" value="<?php echo rl_h($editPost['slug'] ?? ''); ?>">
                    <div class="form-text">A URL-friendly version of the title. Use lowercase letters, numbers, and hyphens only.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Excerpt</label>
                    <textarea id="excerpt-editor" name="excerpt" class="form-control" rows="2" placeholder="Short summary for blog listing, e.g. Discover the top strategies for investing in gold this year."><?php echo rl_h($editPost['excerpt'] ?? ''); ?></textarea>
                    <div class="form-text">Write a short summary or teaser for your blog. This appears in blog listings and previews.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Body</label>
                    <textarea id="body-editor" name="body" class="form-control" rows="8" required placeholder="Write your full blog content here. You can use headings, images, lists, and more."><?php echo rl_h($editPost['body'] ?? ''); ?></textarea>
                    <div class="form-text">This is the main content of your blog post. Use the toolbar to format text, add images, links, and more.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Image (optional)</label>
                    <input type="file" name="blog_image" class="form-control" accept="image/*">
                    <div class="form-text">Upload a featured image for your blog post. Supported formats: JPG, PNG, GIF, WEBP.</div>
                    <?php if (!empty($editPost['image_path'])) { ?>
                        <div class="mt-2">
                            <img src="../<?php echo rl_h($editPost['image_path']); ?>" alt="Current Image" style="max-height:80px; border-radius:4px;">
                        </div>
                    <?php } ?>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Publish Date</label>
                    <input type="date" name="publish_date" class="form-control" value="<?php echo isset($editPost['publish_date']) ? date('Y-m-d', strtotime($editPost['publish_date'])) : ''; ?>">
                    <div class="form-text">Choose the date this blog post should be published. Leave blank for immediate publish.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Author</label>
                    <input type="text" name="author" class="form-control" placeholder="e.g. Ran Lanka Team" value="<?php echo rl_h($editPost['author'] ?? ''); ?>">
                    <div class="form-text">Enter the name of the blog post author or team.</div>
                </div>
                                <button type="submit" class="btn btn-success">Save</button>
                                <?php if ($editPost) { ?>
                                        <a href="blog2.php" class="btn btn-secondary ms-2">Cancel</a>
                                <?php } ?>
                        </form>
                        <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
                        <script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    if (window.tinymce) {
                                        tinymce.init({
                                            selector: '#excerpt-editor',
                                            menubar: false,
                                            plugins: 'lists link advlist autolink',
                                            toolbar: 'undo redo | bold italic underline | fontselect fontsizeselect | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | removeformat',
                                            branding: false,
                                            height: 120
                                        });
                                        tinymce.init({
                                            selector: '#body-editor',
                                            menubar: true,
                                            plugins: [
                                                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor', 'searchreplace',
                                                'visualblocks', 'code', 'fullscreen', 'insertdatetime', 'media', 'table', 'help', 'wordcount',
                                                'emoticons', 'codesample', 'directionality', 'hr', 'pagebreak', 'nonbreaking', 'toc', 'textpattern',
                                                'visualchars', 'template', 'quickbars', 'save', 'print'
                                            ],
                                            toolbar: [
                                                'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough forecolor backcolor | alignleft aligncenter alignright alignjustify',
                                                'bullist numlist outdent indent | link image media table codesample hr | pagebreak | removeformat',
                                                'charmap emoticons | visualblocks visualchars | ltr rtl | fullscreen preview print | code help'
                                            ],
                                            toolbar_sticky: true,
                                            quickbars_insert_toolbar: 'image media table codesample',
                                            quickbars_selection_toolbar: 'bold italic underline | quicklink h2 h3 blockquote',
                                            quickbars_image_toolbar: 'imageoptions | alignleft aligncenter alignright',
                                            branding: false,
                                            height: 420,
                                            image_caption: true,
                                            contextmenu: 'link image table',
                                            content_style: 'body { font-family: Poppins, Arial, sans-serif; font-size:16px }',
                                            fontsize_formats: '12px 14px 16px 18px 20px 24px 28px 32px 36px 48px',
                                            font_family_formats: 'Poppins=Poppins,Arial,sans-serif; Arial=arial,helvetica,sans-serif; Times New Roman=times new roman,times; Courier New=courier new,courier; Verdana=verdana,geneva;',
                                            setup: function(editor) {
                                                editor.on('submit', function() {
                                                    editor.save();
                                                });
                                                // Also sync on any form submit
                                                editor.on('init', function() {
                                                    var form = document.querySelector('form');
                                                    if (form) {
                                                        form.addEventListener('submit', function() {
                                                            tinymce.triggerSave();
                                                        });
                                                    }
                                                });
                                            }
                                        });
                                    } else {
                                        document.getElementById('excerpt-editor').insertAdjacentHTML('beforebegin', '<div style="color:red;">Editor failed to load. Please check your internet connection or disable ad/script blockers.</div>');
                                    }
                                });
                        </script>
            <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
            <script>
                tinymce.init({
                    selector: '#excerpt-editor',
                    menubar: false,
                    plugins: 'lists link advlist autolink',
                    toolbar: 'undo redo | bold italic underline | fontselect fontsizeselect | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | removeformat',
                    branding: false,
                    height: 120
                });
            </script>
        </div>
    </div>

    <!-- Blog Posts Table -->
    <div class="card">
        <div class="card-header bg-secondary text-white">All Blog Posts</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Author</th>
                            <th>Published</th>
                            <th>Published At</th>
                            <th>Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post) { ?>
                            <tr>
                                <td><?php echo (int)$post['id']; ?></td>
                                <td><?php echo rl_h($post['title']); ?></td>
                                <td><?php echo rl_h($post['slug']); ?></td>
                                <td><?php echo rl_h($post['author']); ?></td>
                                <td><?php echo $post['is_published'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>'; ?></td>
                                <td><?php echo rl_h($post['published_at']); ?></td>
                                <td class="d-flex gap-1 flex-wrap">
                                    <a href="blog2.php?edit=<?php echo (int)$post['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this blog post?');" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$post['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/bottom.php'; ?>
