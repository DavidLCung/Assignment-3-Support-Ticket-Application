<?php
require_once __DIR__ . '/includes/functions.php';

$values = [
    'name' => '',
    'email' => '',
    'category' => '',
    'description' => ''
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $values['name'] = trim($_POST['name'] ?? '');
    $values['email'] = trim($_POST['email'] ?? '');
    $values['category'] = trim($_POST['category'] ?? '');
    $values['description'] = trim($_POST['description'] ?? '');

    if ($values['name'] == '') {
        $errors[] = 'Customer name is required.';
    }

    if ($values['email'] == '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!in_array($values['category'], allowedCategories())) {
        $errors[] = 'Please pick a valid category.';
    }

    if (strlen($values['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters long.';
    }

    $attachment = null;
    $newFileName = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] != UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['attachment'];

        if ($file['error'] != UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image.';
        } else {
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Image must be 2 MB or smaller.';
            }
            $imgInfo = getimagesize($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!$imgInfo || !isset($allowed[$imgInfo['mime']])) {
                $errors[] = 'Only JPG, PNG, and WEBP images are allowed.';
            } else {
                $ext = $allowed[$imgInfo['mime']];
                $newFileName = 'ticket_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            }
        }
    }

    if (empty($errors) && $newFileName != '') {
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        if (move_uploaded_file($_FILES['attachment']['tmp_name'], UPLOAD_DIR . $newFileName)) {
            $attachment = $newFileName;
        } else {
            $errors[] = 'Could not save the uploaded image.';
        }
    }

    if (empty($errors)) {
        $tickets = loadTickets();

        $newTicket = [
            'id' => nextTicketId($tickets),
            'name' => $values['name'],
            'email' => $values['email'],
            'category' => $values['category'],
            'description' => $values['description'],
            'status' => 'Open',
            'attachment' => $attachment
        ];

        $tickets[] = $newTicket;

        if (saveTickets($tickets)) {
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'Could not save the ticket, Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Support Ticket</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<main class="container">
    <p><a href="index.php">&larr; Back to tickets</a></p>
    <section class="panel">
        <h1>Create Support Ticket</h1>
        <p>Complete the form below. Important validation must occur on the server.</p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Please correct the following:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="create.php" enctype="multipart/form-data">
            <label for="name">Customer Name</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?= e($values['name']) ?>"
            >
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($values['email']) ?>"
            >

            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">Choose a category</option>
                <?php foreach (allowedCategories() as $category): ?>
                    <option
                        value="<?= e($category) ?>"
                        <?= $values['category'] === $category ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($category)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="7"><?= e($values['description']) ?></textarea>

            <label for="attachment">Optinal Image</label>
            <input
                type="file"
                id="attachment"
                name="attachment"
                accept="image/jpeg,image/png,image/webp"
            >
            <button type="submit">Submit Ticket</button>
        </form>
    </section>
</main>
</body>
</html>