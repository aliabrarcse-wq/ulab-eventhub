<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$allowed_colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_message('error', 'Security verification failed. Please try again.');
        redirect_to('/admin/categories.php');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $color = trim($_POST['badge_color'] ?? 'primary');
        $desc = trim($_POST['description'] ?? '');

        if ($name === '' || mb_strlen($name) > 60) {
            set_message('error', 'Category name must be between 1 and 60 characters.');
        } else {
            if (!in_array($color, $allowed_colors, true)) {
                $color = 'primary';
            }
            $slug = make_slug($name);
            $desc_val = $desc !== '' ? $desc : null;

            $ins = mysqli_prepare($conn, "INSERT INTO categories (name, slug, badge_color, description) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, 'ssss', $name, $slug, $color, $desc_val);
            if (@mysqli_stmt_execute($ins)) {
                set_message('success', 'Category "' . $name . '" added.');
            } else {
                set_message('error', 'A category with that name or slug already exists.');
            }
        }
    } elseif ($action === 'delete') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        if ($cat_id > 0) {
            $del = mysqli_prepare($conn, "DELETE FROM categories WHERE category_id = ?");
            mysqli_stmt_bind_param($del, 'i', $cat_id);
            if (@mysqli_stmt_execute($del) && mysqli_stmt_affected_rows($del) > 0) {
                set_message('success', 'Category deleted.');
            } else {
                set_message('error', 'Cannot delete this category because events are assigned to it.');
            }
        }
    }

    redirect_to('/admin/categories.php');
}

$cat_sql = "SELECT c.*, COUNT(e.event_id) AS event_count
            FROM categories c
            LEFT JOIN events e ON e.category_id = c.category_id
            GROUP BY c.category_id
            ORDER BY c.name ASC";
$res = mysqli_query($conn, $cat_sql);
$categories = [];
while ($row = mysqli_fetch_assoc($res)) {
    $categories[] = $row;
}

$page_title = 'Event Categories';
$active_nav = 'admin-categories';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Event Categories</h1>
        <p class="muted">Add or remove categories used to classify campus events.</p>
    </div>
    <a href="<?= clean(page_url('/admin/dashboard.php')) ?>" class="btn btn-outline">Back to Dashboard</a>
</div>

<div class="two-col">
    <section class="card">
        <h2>Add Category</h2>
        <form method="post" action="<?= clean(page_url('/admin/categories.php')) ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="name">Category Name</label>
                <input type="text" id="name" name="name" maxlength="60" required>
            </div>

            <div class="form-group">
                <label for="badge_color">Badge Color</label>
                <select id="badge_color" name="badge_color">
                    <?php foreach ($allowed_colors as $c): ?>
                        <option value="<?= clean($c) ?>"><?= clean(ucfirst($c)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Description (Optional)</label>
                <input type="text" id="description" name="description" maxlength="255">
            </div>

            <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
    </section>

    <section class="card">
        <h2>Existing Categories</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Events</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <span class="badge badge-<?= clean($cat['badge_color']) ?>"><?= clean($cat['name']) ?></span>
                                <div class="small muted"><code><?= clean($cat['slug']) ?></code></div>
                            </td>
                            <td class="small muted"><?= clean($cat['description'] ?: '-') ?></td>
                            <td class="small"><strong><?= clean((string)$cat['event_count']) ?></strong></td>
                            <td class="text-right">
                                <?php if ((int)$cat['event_count'] === 0): ?>
                                    <form method="post" action="<?= clean(page_url('/admin/categories.php')) ?>" class="inline-form">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?= clean((string)$cat['category_id']) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small muted">In use</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
