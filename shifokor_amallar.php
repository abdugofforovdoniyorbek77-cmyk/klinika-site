<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php?auth=login");
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . "server.php";

$action = $_GET['action'] ?? 'add';
$id = (int)($_GET['id'] ?? 0);

$xabar = "";
$fotoOptions = [
    'images/doctors/doctor-01.jpg' => 'Namuna surat 1',
    'images/doctors/doctor-02.jpg' => 'Namuna surat 2',
    'images/doctors/doctor-03.jpg' => 'Namuna surat 3',
    'images/doctors/doctor-04.jpg' => 'Namuna surat 4',
    'images/doctors/doctor-05.jpg' => 'Namuna surat 5',
];

// O'chirish
if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $conn->prepare("DELETE FROM shifokorlar WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: servers.php?jadval=shifokorlar");
    exit;
}

// Qo'shish
if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $surname = trim($_POST['surname']);
    $age = (int)$_POST['age'];
    $foto = is_string($_POST['foto'] ?? null) ? $_POST['foto'] : '';

    if ($name !== "" && $surname !== "" && $age > 0 && isset($fotoOptions[$foto])) {
        $stmt = $conn->prepare(
            "INSERT INTO shifokorlar (name, surname, age, foto)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([$name, $surname, $age, $foto]);

        header("Location: servers.php?jadval=shifokorlar");
        exit;
    } else {
        $xabar = "Barcha maydonlarni to'ldiring va suratni tanlang!";
    }
}

// Ma'lumotni olish
$shifokor = null;

if ($id > 0 && in_array($action, ['edit', 'view'])) {
    $stmt = $conn->prepare(
        "SELECT * FROM shifokorlar WHERE id = ?"
    );

    $stmt->execute([$id]);
    $shifokor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$shifokor) {
        die("Ma'lumot topilmadi!");
    }
}

// Tahrirlash
if (isset($_POST['edit'])) {
    $name = trim($_POST['name']);
    $surname = trim($_POST['surname']);
    $age = (int)$_POST['age'];
    $foto = is_string($_POST['foto'] ?? null) ? $_POST['foto'] : '';

    if ($name !== "" && $surname !== "" && $age > 0 && isset($fotoOptions[$foto])) {
        $stmt = $conn->prepare(
            "UPDATE shifokorlar
             SET name = ?, surname = ?, age = ?, foto = ?
             WHERE id = ?"
        );

        $stmt->execute([$name, $surname, $age, $foto, $id]);

        header("Location: servers.php?jadval=shifokorlar");
        exit;
    } else {
        $xabar = "Barcha maydonlarni to'ldiring va suratni tanlang!";
    }
}
?>

<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shifokor amallari</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    font-family: Arial;
    background: #f5f6fa;
}

.form-box {
    width: 400px;
    max-width: 100%;
    margin: 40px auto;
    padding: 25px;
    background: white;
    border-radius: 10px;
}

h2 {
    text-align: center;
    color: #333;
}

input,
select {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #aaa;
    border-radius: 5px;
}

label {
    display: block;
    margin-top: 10px;
    font-size: 13px;
}

button, .back {
    display: block;
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    border: none;
    border-radius: 5px;
    background: #42bd08;
    color: white;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    font-size: 15px;
}

button:hover, .back:hover {
    background: #329c05;
}

.xabar {
    color: red;
    text-align: center;
}

.info {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}
</style>
</head>

<body>

<div class="form-box">

<?php if ($action == 'add') { ?>

    <h2>Ro'yxatga qo'shish</h2>

    <?php if ($xabar != "") { ?>
        <p class="xabar"><?= htmlspecialchars($xabar) ?></p>
    <?php } ?>

    <form method="POST">

        <input type="text" name="name"
               placeholder="Ism" required>

        <input type="text" name="surname"
               placeholder="Familiya" required>

        <input type="number" name="age"
               placeholder="Yosh" min="1" required>

        <label for="doctor-photo">Shifokor surati</label>
        <select id="doctor-photo" name="foto" required>
            <?php foreach ($fotoOptions as $path => $label) { ?>
                <option value="<?= htmlspecialchars($path) ?>"
                    <?= (($_POST['foto'] ?? 'images/doctors/doctor-01.jpg') === $path) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($label) ?>
                </option>
            <?php } ?>
        </select>

        <button type="submit" name="add">
            Saqlash
        </button>

    </form>

<?php } elseif ($action == 'edit') { ?>

    <h2>Ma'lumotni tahrirlash</h2>

    <?php if ($xabar != "") { ?>
        <p class="xabar"><?= htmlspecialchars($xabar) ?></p>
    <?php } ?>

    <form method="POST">

        <input type="text" name="name"
               value="<?= htmlspecialchars($_POST['name'] ?? $shifokor['name']) ?>"
               placeholder="Ism" required>

        <input type="text" name="surname"
               value="<?= htmlspecialchars($_POST['surname'] ?? $shifokor['surname']) ?>"
               placeholder="Familiya" required>

        <input type="number" name="age"
               value="<?= htmlspecialchars($_POST['age'] ?? $shifokor['age']) ?>"
               placeholder="Yosh" min="1" required>

        <label for="doctor-photo">Shifokor surati</label>
        <select id="doctor-photo" name="foto" required>
            <?php foreach ($fotoOptions as $path => $label) { ?>
                <option value="<?= htmlspecialchars($path) ?>"
                    <?= (($_POST['foto'] ?? $shifokor['foto'] ?? '') === $path) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($label) ?>
                </option>
            <?php } ?>
        </select>

        <button type="submit" name="edit">
            O'zgarishlarni saqlash
        </button>

    </form>

<?php } elseif ($action == 'view') { ?>

    <h2>Shifokor ma'lumotlari</h2>

    <div class="info">
        ID: <?= htmlspecialchars($shifokor['id']) ?>
    </div>

    <div class="info">
        Ism: <?= htmlspecialchars($shifokor['name']) ?>
    </div>

    <div class="info">
        Familiya: <?= htmlspecialchars($shifokor['surname']) ?>
    </div>

    <div class="info">
        Yosh: <?= htmlspecialchars($shifokor['age']) ?>
    </div>

    <div class="info">
        Surat: <?= htmlspecialchars($shifokor['foto']) ?>
    </div>

<?php } ?>

<a href="servers.php?jadval=shifokorlar" class="back">
    Orqaga qaytish
</a>

</div>

</body>
</html>