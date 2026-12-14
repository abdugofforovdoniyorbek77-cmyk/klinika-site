<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . DIRECTORY_SEPARATOR . "server.php";

$auth = $_GET['auth'] ?? '';
if (!in_array($auth, ['login', 'register', ''], true)) {
    $auth = '';
}

$xabar = '';
$muvaffaqiyat = isset($_GET['success']);
$loginName = '';
$xizmatlar = [];
$shifokorlar = [];
$dataError = '';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['register'])) {
    $ism = is_string($_POST['ism'] ?? null) ? trim($_POST['ism']) : '';
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $parol = is_string($_POST['parol'] ?? null) ? $_POST['parol'] : '';
    $auth = 'register';

    if ($ism === '' || $username === '' || $parol === '') {
        $xabar = "Barcha maydonlarni to‘ldiring.";
    } elseif (strlen($parol) < 8) {
        $xabar = "Parol kamida 8 ta belgidan iborat bo‘lishi kerak.";
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT id FROM foydalanuvchilar WHERE username = ? LIMIT 1"
            );
            $stmt->execute([$username]);

            if ($stmt->fetch()) {
                $xabar = "Bu username avval ro‘yxatdan o‘tgan.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO foydalanuvchilar (ism, username, parol, role)
                     VALUES (?, ?, ?, 'user')"
                );
                $stmt->execute([
                    $ism,
                    $username,
                    password_hash($parol, PASSWORD_DEFAULT)
                ]);
                $xabar = "Hisob yaratildi. Tizimga kirishingiz mumkin.";
                $auth = 'login';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $xabar = "Ro‘yxatdan o‘tishda xatolik yuz berdi.";
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['login'])) {
    $loginName = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $parol = is_string($_POST['parol'] ?? null) ? $_POST['parol'] : '';
    $auth = 'login';

    if ($loginName === '' || $parol === '') {
        $xabar = "Username va parolni kiriting.";
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT id, ism, username, parol, role
                 FROM foydalanuvchilar
                 WHERE username = ?
                 LIMIT 1"
            );
            $stmt->execute([$loginName]);
            $user = $stmt->fetch();

            if ($user && password_verify($parol, $user['parol'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['ism'] = $user['ism'];
                $_SESSION['role'] = $user['role'];

                header("Location: index.php");
                exit;
            }

            $xabar = "Username yoki parol noto‘g‘ri.";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $xabar = "Tizimga kirishda xatolik yuz berdi.";
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['qabul'])) {
    $ism = is_string($_POST['ism'] ?? null) ? trim($_POST['ism']) : '';
    $telefon = is_string($_POST['telefon'] ?? null) ? trim($_POST['telefon']) : '';
    $auth = '';

    if ($ism === '' || $telefon === '') {
        $xabar = "Ism va telefon raqamini kiriting.";
    } else {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO qabul (ism, telefon) VALUES (?, ?)"
            );
            $stmt->execute([$ism, $telefon]);

            header("Location: index.php?success=1#qabul");
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $xabar = "So‘rovni saqlashda xatolik yuz berdi.";
        }
    }
}

if ($auth === '') {
    try {
        $xizmatlar = $conn->query(
            "SELECT id, turi, narxi, reytingi
             FROM xizmatlar
             ORDER BY id DESC"
        )->fetchAll();

        $shifokorlar = $conn->query(
            "SELECT id, name, surname, age, foto
             FROM shifokorlar
             ORDER BY id DESC"
        )->fetchAll();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $dataError = "Klinika ma’lumotlarini yuklashda xatolik yuz berdi.";
    }
}

?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DoniyorMedical — Xususiy klinika</title>
    <link rel="stylesheet" href="klinika.css?v=<?= filemtime(__DIR__ . DIRECTORY_SEPARATOR . 'klinika.css') ?>">
    <style>
        .auth-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f4f7f4;
        }

        .auth-box {
            width: 100%;
            max-width: 430px;
            padding: 34px;
            border: 1px solid #e5eae6;
            border-radius: 15px;
            background: #fff;
        }

        .auth-box .logo {
            margin-bottom: 24px;
        }

        .auth-box h1 {
            margin-bottom: 20px;
            font-size: 25px;
            font-weight: normal;
        }

        .auth-box form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auth-box label {
            font-size: 13px;
            font-weight: bold;
        }

        .auth-box input {
            width: 100%;
            padding: 13px;
            border: 1px solid #dce5df;
            border-radius: 7px;
            font-size: 14px;
        }

        .auth-box button {
            margin-top: 8px;
            padding: 14px;
            border: 0;
            border-radius: 7px;
            background: #176c59;
            color: white;
            cursor: pointer;
        }

        .auth-message {
            margin-bottom: 15px;
            padding: 12px;
            border-radius: 7px;
            background: #eaf3ee;
            color: #176c59;
            font-size: 13px;
        }

        .auth-footer {
            margin-top: 18px;
            font-size: 13px;
        }

        .portal-link {
            display: inline-block;
            margin: 10px 12px 0 0;
            color: #176c59;
            font-weight: bold;
            font-size: 13px;
        }
    </style>
</head>
<body>

<?php if ($auth !== '') { ?>

    <main class="auth-page">
        <section class="auth-box">
            <a href="index.php" class="logo"><span>+</span> DoniyorMedical</a>
            <h1><?= $auth === 'register' ? 'Ro‘yxatdan o‘tish' : 'Tizimga kirish' ?></h1>

            <?php if ($xabar !== '') { ?>
                <p class="auth-message"><?= htmlspecialchars($xabar) ?></p>
            <?php } ?>

            <?php if ($auth === 'register') { ?>
                <form method="POST" action="index.php?auth=register">
                    <label for="ism">Ism</label>
                    <input id="ism" type="text" name="ism" autocomplete="name" required>

                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" autocomplete="username" required>

                    <label for="parol">Parol (kamida 8 belgi)</label>
                    <input id="parol" type="password" name="parol" minlength="8" autocomplete="new-password" required>

                    <button type="submit" name="register">Ro‘yxatdan o‘tish</button>
                </form>

                <p class="auth-footer">
                    Hisobingiz bormi? <a href="index.php?auth=login">Tizimga kiring</a>
                </p>
            <?php } else { ?>
                <form method="POST" action="index.php?auth=login">
                    <label for="username">Username</label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="<?= htmlspecialchars($loginName) ?>"
                        autocomplete="username"
                        required
                    >

                    <label for="parol">Parol</label>
                    <input id="parol" type="password" name="parol" autocomplete="current-password" required>

                    <button type="submit" name="login">Kirish</button>
                </form>

                <p class="auth-footer">
                    Hisobingiz yo‘qmi? <a href="index.php?auth=register">Ro‘yxatdan o‘ting</a>
                </p>
            <?php } ?>

            <a class="portal-link" href="index.php">Bosh sahifaga qaytish</a>
        </section>
    </main>

<?php } else { ?>

    <header>
        <div class="container navbar">
            <a class="logo" href="index.php"><span>+</span> DoniyorMedical</a>

            <nav>
                <a href="#xizmatlar">Xizmatlar</a>
                <a href="#klinika">Klinika haqida</a>
                <a href="#shifokorlar">Shifokorlar</a>
                <a href="#qabul">Qabul</a>
            </nav>

            <?php if (($_SESSION['role'] ?? '') === 'admin') { ?>
                <div>
                    <a class="button" href="servers.php?jadval=qabul">Admin paneli</a>
                    <a class="link" href="index.php?logout=1">Chiqish</a>
                </div>
            <?php } elseif (!empty($_SESSION['user_id'])) { ?>
                <a class="button" href="index.php?logout=1">Chiqish</a>
            <?php } else { ?>
                <div>
                    <a class="button" href="index.php?auth=login">Kirish</a>
                    <a class="link" href="index.php?auth=register">Ro‘yxatdan o‘tish</a>
                </div>
            <?php } ?>
        </div>
    </header>

    <main>
        <section class="hero container">
            <div class="hero-text">
                <div class="tag">Xususiy klinika · Toshkent</div>
                <h1>Sog‘lig‘ingiz uchun ishonchli va zamonaviy tibbiy xizmat</h1>
                <p>
                    Tajribali shifokorlar, zamonaviy uskunalar va har bir bemorga
                    individual yondashuv. Qabulga onlayn yoziling — navbatsiz va qulay.
                </p>
                <div class="hero-buttons">
                    <a href="#qabul" class="button">Qabulga yozilish</a>
                    <a href="#xizmatlar" class="button white">Xizmatlar</a>
                </div>
                <div class="features">
                    <span>Tajribali shifokorlar</span>
                    <span>Zamonaviy uskunalar</span>
                    <span>Individual yondashuv</span>
                    <span>Qulay qabul vaqti</span>
                </div>
            </div>
            <div class="hero-image">
                <img
                    src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1000&q=80"
                    alt="Klinika"
                >
            </div>
        </section>

        <section class="container">
            <div class="section-title">
                <div>
                    <small>BIZNING XIZMATLAR</small>
                    <h2>Siz uchun tibbiy xizmatlar</h2>
                </div>
            </div>
            <?php if ($dataError !== '') { ?>
                <p class="form-error"><?= htmlspecialchars($dataError) ?></p>
            <?php } ?>
            <div class="services" id="xizmatlar">
                <?php if ($xizmatlar) { ?>
                    <?php foreach ($xizmatlar as $index => $xizmat) { ?>
                        <article class="service-card <?= $index === 0 ? 'active' : '' ?>">
                            <small><?= htmlspecialchars((string)$xizmat['reytingi']) ?> ★</small>
                            <h3><?= htmlspecialchars((string)$xizmat['turi']) ?></h3>
                            <p>
                                Xizmat narxi:
                                <?= number_format((float)$xizmat['narxi'], 0, '.', ' ') ?>
                                so‘m
                            </p>
                        </article>
                    <?php } ?>
                <?php } else { ?>
                    <p>Hozircha xizmatlar mavjud emas.</p>
                <?php } ?>
            </div>
        </section>

        <section class="about" id="klinika">
            <div class="container about-content">
                <div class="about-image">
                    <img
                        src="https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=1000&q=80"
                        alt="Klinika xonasi"
                    >
                </div>
                <div class="about-text">
                    <small>DONIYORMEDICAL HAQIDA</small>
                    <h2>Tibbiyotga zamonaviy ko‘z bilan qarang.</h2>
                    <p>
                        Biz uchun sog‘lom hayot aniq tashxis va o‘zaro ishonchdan
                        boshlanadi. Har bir bemorga e’tibor va tushunarli tavsiya beramiz.
                    </p>
                    <ul>
                        <li>Tajribali shifokorlar</li>
                        <li>Zamonaviy diagnostika</li>
                        <li>Individual yondashuv</li>
                    </ul>
                    <a class="link" href="#qabul">Qabulga yozilish ↗</a>
                </div>
            </div>
        </section>

        <section class="container doctors" id="shifokorlar">
            <div class="section-title">
                <div>
                    <small>SHIFOKORLARIMIZ</small>
                    <h2>Siz ishonadigan mutaxassislar.</h2>
                </div>
                <a class="link" href="#qabul">Qabulga yozilish ↗</a>
            </div>
            <p class="doctor-disclaimer">
                Klinikamiz shifokorlari yuqori malakali va tajribali mutaxassislardir.
            </p>
            <div class="doctor-list">
                <?php if ($shifokorlar) { ?>
                    <?php foreach ($shifokorlar as $shifokor) { ?>
                        <article class="doctor">
                            <img
                                src="<?= htmlspecialchars($shifokor['foto'] ?: 'images/doctors/doctor-01.jpg') ?>"
                                alt="<?= htmlspecialchars($shifokor['name'] . ' ' . $shifokor['surname'] . ' — namunaviy stock surat') ?>"
                            >
                            <h3>
                                <?= htmlspecialchars($shifokor['name'] . ' ' . $shifokor['surname']) ?>
                            </h3>
                            <p>Yosh: <?= htmlspecialchars((string)$shifokor['age']) ?></p>
                        </article>
                    <?php } ?>
                <?php } else { ?>
                    <p>Hozircha shifokorlar mavjud emas.</p>
                <?php } ?>
            </div>
        </section>

        <section class="steps" id="davolanish">
            <div class="container">
                <div class="steps-title">
                    <h2>Sog‘lom hayot sari 3 oddiy qadam</h2>
                    <p>Hammasi sizga qulay bo‘lishi uchun.</p>
                </div>
                <div class="steps-list">
                    <div><span>01</span><h3>Qabulga yoziling</h3><p>Sayt orqali so‘rov qoldiring.</p></div>
                    <div><span>02</span><h3>Shifokor bilan uchrashing</h3><p>Mutaxassis sizni tinglaydi.</p></div>
                    <div><span>03</span><h3>Tavsiyalarni oling</h3><p>Shaxsiy davolash rejasiga amal qiling.</p></div>
                </div>
            </div>
        </section>

        <section class="container faq" id="savollar">
            <div class="faq-title">
                <small>SAVOLLARINGIZ BORMI?</small>
                <h2>Bilishingiz muhim bo‘lganlar.</h2>
                <p>Boshqa savol tug‘ildimi? Biz bilan bog‘laning.</p>
            </div>
            <div class="faq-list">
                <details open>
                    <summary>Qabulga qanday yozilish mumkin?</summary>
                    <p>Shaklni to‘ldiring, administratorimiz siz bilan bog‘lanadi.</p>
                </details>
                <details>
                    <summary>Qabul uchun to‘lov qancha?</summary>
                    <p>Xizmat narxlari yuqoridagi ro‘yxatda ko‘rsatilgan.</p>
                </details>
                <details>
                    <summary>Bolalar uchun qabul bormi?</summary>
                    <p>Ha, pediatr qabuliga yozilish uchun so‘rov qoldiring.</p>
                </details>
            </div>
        </section>

        <section class="container booking" id="qabul">
            <div class="booking-text">
                <small>BIRINCHI QADAMNI BUGUN QO‘YING</small>
                <h2>O‘zingiz uchun vaqt ajrating.</h2>
                <p>
                    Ismingiz va telefon raqamingizni qoldiring.
                    Administrator siz bilan bog‘lanib, qulay vaqtni kelishadi.
                </p>
                <span>Du–Sh 08:00–20:00 · Ya 09:00–16:00</span>
            </div>

            <form method="POST" action="index.php#qabul">
                <?php if ($muvaffaqiyat) { ?>
                    <p class="form-success">Qabulga yozilish muvaffaqiyatli amalga oshirildi!</p>
                <?php } ?>
                <?php if ($xabar !== '') { ?>
                    <p class="form-error"><?= htmlspecialchars($xabar) ?></p>
                <?php } ?>

                <label for="qabul-ism">Ismingiz</label>
                <input id="qabul-ism" type="text" name="ism" placeholder="Ismingizni kiriting" required>

                <label for="qabul-telefon">Telefon raqamingiz</label>
                <input id="qabul-telefon" type="tel" name="telefon" placeholder="+998 __ ___ __ __" required>

                <button type="submit" name="qabul">
                    Qabulga yozilish <span>↗</span>
                </button>
                <small>Yuborish orqali ma’lumotlaringizni qayta ishlashga rozilik bildirasiz.</small>
            </form>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="logo" href="index.php"><span>+</span> DoniyorMedical</a>
                <p>
                    Sog‘lig‘ingiz uchun zamonaviy va ishonchli tibbiy xizmat.
                    Biz Toshkent shahrida faoliyat yuritamiz.
                </p>
            </div>

            <section class="footer-column">
                <h2>Klinika</h2>
                <ul class="footer-links">
                    <li><a href="#klinika">Biz haqimizda</a></li>
                    <li><a href="#shifokorlar">Shifokorlar</a></li>
                    <li><a href="#davolanish">Davolanish bosqichlari</a></li>
                    <li><a href="#savollar">Savol-javoblar</a></li>
                </ul>
            </section>

            <section class="footer-column">
                <h2>Xizmatlar</h2>
                <ul class="footer-links">
                    <?php if ($xizmatlar) { ?>
                        <?php foreach (array_slice($xizmatlar, 0, 4) as $xizmat) { ?>
                            <li>
                                <a href="#xizmatlar">
                                    <?= htmlspecialchars((string)$xizmat['turi']) ?>
                                </a>
                            </li>
                        <?php } ?>
                    <?php } else { ?>
                        <li><a href="#xizmatlar">Xizmatlar ro‘yxati</a></li>
                    <?php } ?>
                </ul>
            </section>

            <section class="footer-column">
                <h2>Qabul vaqti</h2>
                <div class="footer-hours">
                    <p><strong>Dushanba–Shanba</strong><span>08:00–20:00</span></p>
                    <p><strong>Yakshanba</strong><span>09:00–16:00</span></p>
                </div>
                <ul class="footer-links">
                    <li><a href="#qabul">Qabulga yozilish</a></li>
                </ul>
            </section>

            <section class="footer-column footer-contact">
                <h2>Bog‘lanish</h2>
                <p class="footer-label">Manzil</p>
                <p>Toshkent shahri</p>
                <p class="footer-contact-note">
                    Administrator sizga bog‘lanishi uchun qabul formasini to‘ldiring.
                </p>
                <a class="footer-cta" href="#qabul">So‘rov qoldirish <span>↗</span></a>
            </section>
        </div>

        <div class="container footer-bottom">
            <p>© <?= date('Y') ?> DoniyorMedical. Barcha huquqlar himoyalangan.</p>
            <a href="#qabul">Qabulga yozilish</a>
        </div>
    </footer>

<?php } ?>

</body>
</html>
