<?php
require_once 'db.php';
$activePage = 'login';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$tab    = $_POST['tab']    ?? ($_GET['tab'] ?? 'login');
$error  = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($tab === 'login') {
        $email  = trim($_POST['email']    ?? '');
        $pass   = trim($_POST['password'] ?? '');

        if ($email === '' || $pass === '') {
            $error = 'Заполните все поля.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :e LIMIT 1");
            $stmt->execute([':e' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($pass, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user']    = $user;
                header('Location: profile.php');
                exit;
            } else {
                $error = 'Неверный email или пароль.';
            }
        }
    }

    if ($tab === 'register') {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name']  ?? '');
        $email     = trim($_POST['email']      ?? '');
        $pass      = trim($_POST['password']   ?? '');
        $pass2     = trim($_POST['password2']  ?? '');

        if (!$firstName || !$lastName || !$email || !$pass || !$pass2) {
            $error = 'Заполните все поля.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Введите корректный email.';
        } elseif (strlen($pass) < 8) {
            $error = 'Пароль должен быть не менее 8 символов.';
        } elseif ($pass !== $pass2) {
            $error = 'Пароли не совпадают.';
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e");
            $chk->execute([':e' => $email]);
            if ($chk->fetch()) {
                $error = 'Пользователь с таким email уже зарегистрирован.';
            } else {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $ins  = $pdo->prepare("
                    INSERT INTO users (first_name, last_name, email, password_hash)
                    VALUES (:fn, :ln, :e, :h)
                ");
                $ins->execute([':fn' => $firstName, ':ln' => $lastName, ':e' => $email, ':h' => $hash]);
                $userId = $pdo->lastInsertId();

                $pdo->prepare("INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (:u, 1)")
                    ->execute([':u' => $userId]);

                $_SESSION['user_id'] = $userId;
                $_SESSION['user']    = [
                    'id'         => $userId,
                    'first_name' => $firstName,
                    'last_name'  => $lastName,
                    'email'      => $email,
                    'city'       => null,
                    'bio'        => null,
                    'avatar'     => null,
                    'role'       => 'user',
                    'registered_at' => date('Y-m-d H:i:s'),
                ];
                header('Location: profile.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Вход и Регистрация — СадоВед</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.auth-section { min-height:calc(100vh - 100px); display:flex; align-items:center; padding:4rem 0; background:linear-gradient(135deg, rgba(45,80,22,0.03) 0%, rgba(126,168,92,0.05) 100%); }
.auth-card { background:white; border-radius:20px; box-shadow:0 10px 40px rgba(0,0,0,0.1); overflow:hidden; }
.auth-tabs { display:flex; background:var(--bg-cream); }
.auth-tab { flex:1; padding:1.5rem; text-align:center; cursor:pointer; transition:all 0.3s ease; font-weight:600; font-size:1.1rem; border:none; background:transparent; color:var(--text-light); border-bottom:3px solid transparent; }
.auth-tab.active { background:white; color:var(--primary-green); border-bottom-color:var(--primary-green); }
.auth-tab:hover { color:var(--primary-green); }
.auth-content { padding:3rem; }
.auth-form { display:none; animation:fadeIn 0.4s ease; }
.auth-form.active { display:block; }
@keyframes fadeIn { from{opacity:0;transform:translateY(15px)} to{opacity:1;transform:translateY(0)} }
.form-title { font-size:2rem; margin-bottom:0.5rem; color:var(--primary-green); }
.form-subtitle { color:var(--text-light); margin-bottom:2rem; }
.input-wrapper { position:relative; }
.input-icon { position:absolute; left:1rem; top:50%; transform:translateY(-50%); color:var(--text-light); z-index:1; }
.auth-content .form-group input { padding:0.9rem 3rem; border:2px solid #e0e0e0; border-radius:10px; width:100%; font-size:1rem; transition:all 0.3s; font-family:'Raleway',sans-serif; }
.auth-content .form-group input:focus { outline:none; border-color:var(--primary-green); box-shadow:0 0 0 3px rgba(45,80,22,0.1); }
.password-toggle { position:absolute; right:1rem; top:50%; transform:translateY(-50%); cursor:pointer; color:var(--text-light); transition:color 0.3s; }
.password-toggle:hover { color:var(--primary-green); }
.submit-btn { width:100%; background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); color:white; border:none; padding:1rem 2rem; border-radius:50px; font-weight:600; font-size:1.1rem; cursor:pointer; transition:all 0.3s ease; margin-top:1rem; }
.submit-btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(45,80,22,0.3); }
.benefits { background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); color:white; padding:3rem; border-radius:15px; height:100%; }
.benefits h3 { font-size:1.8rem; margin-bottom:1.5rem; }
.benefit-item { display:flex; align-items:flex-start; gap:1rem; margin-bottom:1.5rem; }
.benefit-icon { width:40px; height:40px; background:rgba(255,255,255,0.2); border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.benefit-text h5 { margin-bottom:0.3rem; font-size:1.1rem; }
.benefit-text p { margin:0; opacity:0.9; font-size:0.95rem; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="auth-section">
    <div class="container">
        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">
                <div class="auth-card">
                    <div class="auth-tabs">
                        <button class="auth-tab <?= $tab==='login' ? 'active' : '' ?>" onclick="switchTab('login')">
                            <i class="fas fa-sign-in-alt"></i> Вход
                        </button>
                        <button class="auth-tab <?= $tab==='register' ? 'active' : '' ?>" onclick="switchTab('register')">
                            <i class="fas fa-user-plus"></i> Регистрация
                        </button>
                    </div>

                    <div class="auth-content">
                        <?php if ($error): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= h($error) ?></div>
                        <?php endif; ?>

                        <!-- ВХОД -->
                        <div class="auth-form <?= $tab==='login' ? 'active' : '' ?>" id="form-login">
                            <h2 class="form-title">Добро пожаловать!</h2>
                            <p class="form-subtitle">Войдите в свой аккаунт, чтобы продолжить</p>
                            <form method="POST">
                                <input type="hidden" name="tab" value="login">
                                <div class="form-group">
                                    <label>Email адрес</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-envelope input-icon"></i>
                                        <input type="email" name="email" placeholder="Введите ваш email" value="<?= h($_POST['email'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Пароль</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-lock input-icon"></i>
                                        <input type="password" name="password" id="login-password" placeholder="Введите пароль" required>
                                        <i class="fas fa-eye password-toggle" onclick="togglePass('login-password',this)"></i>
                                    </div>
                                </div>
                                <button type="submit" class="submit-btn">
                                    <i class="fas fa-sign-in-alt"></i> Войти в аккаунт
                                </button>
                            </form>
                        </div>

                        <!-- РЕГИСТРАЦИЯ -->
                        <div class="auth-form <?= $tab==='register' ? 'active' : '' ?>" id="form-register">
                            <h2 class="form-title">Создать аккаунт</h2>
                            <p class="form-subtitle">Присоединяйтесь к сообществу садоводов</p>
                            <form method="POST">
                                <input type="hidden" name="tab" value="register">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Имя</label>
                                            <div class="input-wrapper">
                                                <i class="fas fa-user input-icon"></i>
                                                <input type="text" name="first_name" placeholder="Введите имя" value="<?= h($_POST['first_name'] ?? '') ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Фамилия</label>
                                            <div class="input-wrapper">
                                                <i class="fas fa-user input-icon"></i>
                                                <input type="text" name="last_name" placeholder="Введите фамилию" value="<?= h($_POST['last_name'] ?? '') ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Email адрес</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-envelope input-icon"></i>
                                        <input type="email" name="email" placeholder="Введите email" value="<?= h($_POST['email'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Пароль</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-lock input-icon"></i>
                                        <input type="password" name="password" id="reg-password" placeholder="Минимум 8 символов" required>
                                        <i class="fas fa-eye password-toggle" onclick="togglePass('reg-password',this)"></i>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Подтвердите пароль</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-lock input-icon"></i>
                                        <input type="password" name="password2" id="reg-password2" placeholder="Повторите пароль" required>
                                        <i class="fas fa-eye password-toggle" onclick="togglePass('reg-password2',this)"></i>
                                    </div>
                                </div>
                                <div style="margin-bottom:1.5rem;display:flex;align-items:center;gap:0.5rem">
                                    <input type="checkbox" id="agree" required style="width:auto">
                                    <label for="agree" style="margin:0">Я согласен с <a href="#" style="color:var(--primary-green)">условиями использования</a></label>
                                </div>
                                <button type="submit" class="submit-btn">
                                    <i class="fas fa-user-plus"></i> Зарегистрироваться
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="benefits">
                    <h3>Преимущества регистрации</h3>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fas fa-comments"></i></div>
                        <div class="benefit-text"><h5>Комментарии</h5><p>Оставляйте отзывы и общайтесь</p></div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fas fa-bookmark"></i></div>
                        <div class="benefit-text"><h5>Сохраняйте статьи</h5><p>Создавайте личные коллекции</p></div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fas fa-award"></i></div>
                        <div class="benefit-text"><h5>Достижения</h5><p>Зарабатывайте награды за активность</p></div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fas fa-bell"></i></div>
                        <div class="benefit-text"><h5>Уведомления</h5><p>Следите за новыми статьями</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function switchTab(tab) {
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.getElementById('form-' + tab).classList.add('active');
}
function togglePass(id, icon) {
    const inp = document.getElementById(id);
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>
