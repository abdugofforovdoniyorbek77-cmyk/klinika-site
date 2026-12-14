<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php?auth=login");
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . "server.php";

// Jadvallar
$jadvallar = [
    "davolanish" => "Davolanish",
    "xizmatlar" => "Xizmatlar",
    "shifokorlar" => "Shifokorlar",
    "qabul" => "Qabullar"
];

$jadval = $_GET['jadval'] ?? 'shifokorlar';

if (!array_key_exists($jadval, $jadvallar)) {
    die("Bunday jadval mavjud emas!");
}

// Sahifalash
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// Jadvallar ma'lumotlarini olish
try {

    $total = $conn->query(
        "SELECT COUNT(*) FROM `$jadval`"
    )->fetchColumn();

    $totalPages = max(1, ceil($total / $limit));

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $limit;

    $stmt = $conn->prepare(
        "SELECT * FROM `$jadval` LIMIT :limit OFFSET :offset"
    );

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $malumotlar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $ustunlar = $conn->query(
        "DESCRIBE `$jadval`"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die("Bazadagi ma’lumotlarni olishda xatolik yuz berdi.");
}

?>

<!DOCTYPE html>
<html lang="uz">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($jadvallar[$jadval]) ?></title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 15px;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: #f5f6fa;
    color: #333;
}

/* Navbar */

.navbar {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: white;
    margin-bottom: 25px;
}

.navbar a {
    text-decoration: none;
    color: #333;
    padding: 10px 15px;
    border-radius: 6px;
}

.navbar a:hover,
.navbar a.active {
    background: #42bd08;
    color: white;
}

/* Sarlavha */

.title {
    background: #42bd08;
    color: white;
    padding: 13px;
    border-radius: 5px;
    font-size: 16px;
    margin-bottom: 20px;
}

/* Create tugmasi */

.create {
    display: block;
    width: fit-content;
    margin-left: auto;
    margin-bottom: 20px;
    padding: 10px 15px;
    background: #42bd08;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 14px;
}

.create:hover {
    background: #329c05;
}

/* Jadval */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    margin: 0 auto;
    border-collapse: collapse;
    background: white;
    min-width: 435px;
}

th, td {
    border: 1px solid #999;
    padding: 9px 12px;
    text-align: center;
    font-size: 14px;
    height: 37px;
}

th {
    background: #f1f1f1;
    color: #222;
}

tr:hover {
    background: #f0fbe9;
}

/* Amal tugmalari */

.actions {
    white-space: nowrap;
}

.actions a {
    text-decoration: none;
    margin: 0 5px;
    font-size: 16px;
}

.actions form {
    display: inline;
}

.delete-btn {
    border: none;
    background: none;
    cursor: pointer;
    font-size: 16px;
    padding: 0;
}

/* Pagination */

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    margin-top: 25px;
}

.pagination a,
.pagination span {
    padding: 8px 14px;
    border: 1px solid #aaa;
    border-radius: 5px;
    text-decoration: none;
    color: #333;
}

.pagination .active {
    background: #42bd08;
    color: white;
    border-color: #42bd08;
}

.pagination a:hover {
    background: #e4f6dc;
}

/* Bosh sahifaga qaytish */

.back {
    display: block;
    width: 185px;
    margin: 35px auto;
    padding: 13px;
    text-align: center;
    background: #42bd08;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
}

.back:hover {
    background: #329c05;
}

/* Telefon uchun */

@media(max-width: 600px) {

    body {
        padding: 10px;
    }

    .navbar {
        flex-wrap: wrap;
        gap: 5px;
    }

    .navbar a {
        padding: 8px;
        font-size: 13px;
    }

}

</style>

</head>

<body>

<!-- Navbar -->

<div class="navbar">

    <a href="index.php">Home</a>

    <a href="servers.php?jadval=shifokorlar"
       class="<?= $jadval == 'shifokorlar' ? 'active' : '' ?>">
        Users
    </a>

    <a href="index.php?auth=login">Login</a>

    <a href="index.php?auth=register">Registration</a>

</div>

<!-- Sarlavha -->

<div class="title">

    <?= htmlspecialchars($jadvallar[$jadval]) ?> table

</div>

<!-- Create tugmasi -->

<?php if ($jadval == 'shifokorlar') { ?>

    <a href="shifokor_amallar.php?action=add" class="create">
        + Create
    </a>

<?php } ?>

<!-- Jadval -->

<div class="table-container">

<table>

    <thead>

        <tr>

            <?php foreach ($ustunlar as $ustun) { ?>

                <th>
                    <?= htmlspecialchars($ustun['Field']) ?>
                </th>

            <?php } ?>

            <th>Amal</th>

        </tr>

    </thead>

    <tbody>

        <?php if (!empty($malumotlar)) { ?>

            <?php foreach ($malumotlar as $qator) { ?>

                <tr>

                    <?php foreach ($qator as $qiymat) { ?>

                        <td>
                            <?= htmlspecialchars((string)$qiymat) ?>
                        </td>

                    <?php } ?>

                    <td class="actions">

                        <?php if ($jadval == 'shifokorlar') { ?>

                            <a href="shifokor_amallar.php?action=edit&id=<?= (int)$qator['id'] ?>"
                               title="Tahrirlash">
                                ✏️
                            </a>

                            <a href="shifokor_amallar.php?action=view&id=<?= (int)$qator['id'] ?>"
                               title="Ko'rish">
                                👁
                            </a>

                            <form method="POST"
                                  action="shifokor_amallar.php?action=delete&id=<?= (int)$qator['id'] ?>"
                                  onsubmit="return confirm('Haqiqatan ham o‘chirmoqchimisiz?')">

                                <button type="submit"
                                        class="delete-btn"
                                        title="O'chirish">
                                    🗑
                                </button>

                            </form>

                        <?php } ?>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <?php for ($i = 1; $i <= 10; $i++) { ?>

                <tr>

                    <?php foreach ($ustunlar as $ustun) { ?>

                        <td>
                            <?php
                            if ($ustun['Field'] == 'id') {
                                echo $offset + $i;
                            }
                            ?>
                        </td>

                    <?php } ?>

                    <td class="actions">
                        —
                    </td>

                </tr>

            <?php } ?>

        <?php } ?>

    </tbody>

</table>

</div>

<!-- Pagination -->

<div class="pagination">

    <?php if ($page > 1) { ?>

        <a href="?jadval=<?= urlencode($jadval) ?>&page=<?= $page - 1 ?>">
            «
        </a>

    <?php } else { ?>

        <span>«</span>

    <?php } ?>

    <span class="active">
        <?= $page ?>
    </span>

    <?php if ($page < $totalPages) { ?>

        <a href="?jadval=<?= urlencode($jadval) ?>&page=<?= $page + 1 ?>">
            »
        </a>

    <?php } else { ?>

        <span>»</span>

    <?php } ?>

</div>

<!-- Bosh sahifa -->

<a href="index.php" class="back">
    Bosh sahifaga qaytish
</a>

</body>
</html>