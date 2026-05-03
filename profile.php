<?php
require_once 'db.php';
$activePage = 'profile';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

$user = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$user->execute([':id' => $userId]);
$user = $user->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$saved = $pdo->prepare("
    SELECT a.id, a.title, a.image_url, a.excerpt, a.views, a.created_at,
           c.name AS category_name, sa.saved_at
    FROM saved_articles sa
    JOIN articles a ON a.id = sa.article_id
    LEFT JOIN categories c ON c.id = a.category_id
    WHERE sa.user_id = :uid AND a.is_published = 1
    ORDER BY sa.saved_at DESC
");
$saved->execute([':uid' => $userId]);
$savedArticles = $saved->fetchAll();

$myComments = $pdo->prepare("
    SELECT cm.*, a.title AS article_title, a.id AS article_id
    FROM comments cm
    JOIN articles a ON a.id = cm.article_id
    WHERE cm.user_id = :uid
    ORDER BY cm.created_at DESC
    LIMIT 10
");
$myComments->execute([':uid' => $userId]);
$myComments = $myComments->fetchAll();

$allAchievements = $pdo->query("SELECT * FROM achievements ORDER BY id")->fetchAll();
$userAchievements = $pdo->prepare("SELECT achievement_id FROM user_achievements WHERE user_id = :uid");
$userAchievements->execute([':uid' => $userId]);
$unlockedIds = array_column($userAchievements->fetchAll(), 'achievement_id');

$profileSaved  = false;
$profileError  = '';
$passwordSaved = false;
$passwordError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['save_profile'])) {
        $fn   = trim($_POST['first_name'] ?? '');
        $ln   = trim($_POST['last_name']  ?? '');
        $city = trim($_POST['city']       ?? '');
        $bio  = trim($_POST['bio']        ?? '');

        if (!$fn || !$ln) {
            $profileError = 'Имя и фамилия обязательны.';
        } else {
            $pdo->prepare("UPDATE users SET first_name=:fn, last_name=:ln, city=:city, bio=:bio WHERE id=:id")
                ->execute([':fn'=>$fn,':ln'=>$ln,':city'=>$city,':bio'=>$bio,':id'=>$userId]);
            $user['first_name'] = $fn;
            $user['last_name']  = $ln;
            $user['city']       = $city;
            $user['bio']        = $bio;
            $_SESSION['user']   = $user;
            $profileSaved = true;
        }
    }

    if (isset($_POST['save_password'])) {
        $old  = $_POST['old_password']  ?? '';
        $new  = $_POST['new_password']  ?? '';
        $new2 = $_POST['new_password2'] ?? '';

        if (!password_verify($old, $user['password_hash'])) {
            $passwordError = 'Текущий пароль неверный.';
        } elseif (strlen($new) < 8) {
            $passwordError = 'Новый пароль должен быть не менее 8 символов.';
        } elseif ($new !== $new2) {
            $passwordError = 'Пароли не совпадают.';
        } else {
            $pdo->prepare("UPDATE users SET password_hash=:h WHERE id=:id")
                ->execute([':h' => password_hash($new, PASSWORD_BCRYPT), ':id' => $userId]);
            $passwordSaved = true;
        }
    }

    if (isset($_POST['remove_saved'])) {
        $artId = (int)$_POST['article_id'];
        $pdo->prepare("DELETE FROM saved_articles WHERE user_id=:u AND article_id=:a")
            ->execute([':u' => $userId, ':a' => $artId]);
        header('Location: profile.php#saved');
        exit;
    }
}

$initials = mb_strtoupper(mb_substr($user['first_name'],0,1).mb_substr($user['last_name'],0,1));
$commentCount = count($myComments);
$savedCount   = count($savedArticles);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Личный кабинет — СадоВед</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.profile-header { background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); color:white; padding:3rem 0; }
.profile-top { display:flex; align-items:center; gap:2rem; flex-wrap:wrap; }
.profile-avatar { width:120px; height:120px; border-radius:50%; background:white; display:flex; align-items:center; justify-content:center; font-size:2.8rem; color:var(--primary-green); font-weight:700; border:5px solid rgba(255,255,255,0.3); flex-shrink:0; font-family:'Cormorant Garamond',serif; overflow:hidden; }
.profile-avatar img { width:100%; height:100%; object-fit:cover; }
.profile-info h1 { font-size:2.2rem; margin-bottom:0.3rem; }
.profile-stats { display:flex; gap:2rem; margin-top:1rem; flex-wrap:wrap; }
.stat-item { display:flex; align-items:center; gap:0.5rem; font-size:1rem; }
.stat-item i { color:var(--accent-yellow); }

.sidebar-card { background:white; border-radius:15px; box-shadow:0 4px 20px rgba(0,0,0,0.08); overflow:hidden; position:sticky; top:100px; }
.sidebar-menu { list-style:none; padding:0; margin:0; }
.sidebar-menu li { border-bottom:1px solid #f0f0f0; }
.sidebar-menu li:last-child { border-bottom:none; }
.sidebar-menu a { display:flex; align-items:center; gap:1rem; padding:1.2rem 1.5rem; color:var(--text-dark); text-decoration:none; transition:all 0.3s ease; font-weight:500; }
.sidebar-menu a:hover, .sidebar-menu a.active { background:var(--bg-cream); color:var(--primary-green); border-left:3px solid var(--primary-green); }
.sidebar-menu a i { width:20px; text-align:center; color:var(--light-green); }

.content-card { background:white; border-radius:15px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,0.08); margin-bottom:2rem; }
.content-card h3 { color:var(--primary-green); margin-bottom:1.5rem; font-size:1.8rem; padding-bottom:1rem; border-bottom:2px solid var(--bg-cream); }

.saved-article { display:flex; gap:1.5rem; padding:1.2rem; background:var(--bg-cream); border-radius:10px; margin-bottom:1rem; align-items:center; transition:all 0.3s ease; }
.saved-article:hover { background:#f0ede4; }
.article-thumb { width:90px; height:90px; border-radius:10px; background-size:cover; background-position:center; flex-shrink:0; }
.article-info { flex-grow:1; min-width:0; }
.article-info h5 { color:var(--primary-green); margin-bottom:0.3rem; font-size:1.1rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.article-info h5 a { color:inherit; text-decoration:none; }
.article-info h5 a:hover { color:var(--accent-coral); }
.article-info p { color:var(--text-light); font-size:0.9rem; margin-bottom:0.3rem; }
.remove-btn { background:var(--accent-coral); color:white; border:none; padding:0.5rem 1rem; border-radius:20px; cursor:pointer; font-size:0.85rem; transition:all 0.3s ease; white-space:nowrap; }
.remove-btn:hover { background:#d65f4d; }

.achievement-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:1.5rem; }
.achievement { background:var(--bg-cream); border-radius:10px; padding:1.5rem 1rem; text-align:center; transition:all 0.3s ease; }
.achievement:hover { transform:translateY(-3px); box-shadow:0 4px 15px rgba(0,0,0,0.1); }
.achievement-icon { width:65px; height:65px; margin:0 auto 1rem; background:linear-gradient(135deg,var(--accent-yellow) 0%,var(--accent-coral) 100%); border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.8rem; }
.achievement.locked .achievement-icon { background:#e0e0e0; color:#aaa; }
.achievement h5 { color:var(--primary-green); margin-bottom:0.3rem; font-size:1rem; }
.achievement.locked h5 { color:var(--text-light); }
.achievement p { color:var(--text-light); font-size:0.85rem; margin:0; }

.comment-item { padding:1.2rem; border-left:3px solid var(--light-green); background:var(--bg-cream); border-radius:0 10px 10px 0; margin-bottom:1rem; }
.comment-item .meta { font-size:0.85rem; color:var(--text-light); margin-bottom:0.5rem; }
.comment-item .meta a { color:var(--primary-green); text-decoration:none; font-weight:600; }
.comment-item .meta a:hover { color:var(--accent-coral); }
.comment-item .stars { color:var(--accent-yellow); font-size:0.9rem; }

.badge-role { background:rgba(255,255,255,0.2); padding:0.3rem 1rem; border-radius:20px; font-size:0.9rem; display:inline-block; margin-top:0.5rem; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="profile-header">
    <div class="container">
        <div class="profile-top">
            <div class="profile-avatar">
                <?php if ($user['avatar']): ?>
                <img src="<?= h($user['avatar']) ?>" alt="Аватар">
                <?php else: ?>
                <?= $initials ?>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <h1><?= h($user['first_name'].' '.$user['last_name']) ?></h1>
                <?php if ($user['city']): ?>
                <p style="opacity:0.9;margin:0"><i class="fas fa-map-marker-alt"></i> <?= h($user['city']) ?></p>
                <?php endif; ?>
                <div class="badge-role">
                    <?php
                    $roleLabel = ['user'=>'Участник','editor'=>'Редактор','admin'=>'Администратор'];
                    echo $roleLabel[$user['role']] ?? 'Участник';
                    ?>
                </div>
                <div class="profile-stats">
                    <div class="stat-item"><i class="fas fa-bookmark"></i> <?= $savedCount ?> в избранном</div>
                    <div class="stat-item"><i class="fas fa-comments"></i> <?= $commentCount ?> комментариев</div>
                    <div class="stat-item"><i class="fas fa-calendar"></i> С <?= date('F Y', strtotime($user['registered_at'])) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="margin-top:2.5rem;margin-bottom:4rem">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="sidebar-card">
                <ul class="sidebar-menu">
                    <li><a href="#profile"       class="active" data-section="profile">      <i class="fas fa-user"></i>      Мой профиль</a></li>
                    <li><a href="#saved"          data-section="saved">                       <i class="fas fa-bookmark"></i>  Избранное <span style="margin-left:auto;background:var(--primary-green);color:white;border-radius:20px;padding:2px 8px;font-size:0.8rem"><?= $savedCount ?></span></a></li>
                    <li><a href="#achievements"   data-section="achievements">                <i class="fas fa-trophy"></i>    Достижения</a></li>
                    <li><a href="#comments"       data-section="comments">                   <i class="fas fa-comments"></i>  Мои отзывы <span style="margin-left:auto;background:var(--light-green);color:white;border-radius:20px;padding:2px 8px;font-size:0.8rem"><?= $commentCount ?></span></a></li>
                    <li><a href="#security"       data-section="security">                   <i class="fas fa-lock"></i>      Безопасность</a></li>
                    <li><a href="login.php?logout=1" style="color:var(--accent-coral)">      <i class="fas fa-sign-out-alt" style="color:var(--accent-coral)"></i> Выйти</a></li>
                </ul>
            </div>
        </div>

        <div class="col-lg-9">

            <!-- Профиль -->
            <div class="content-card" id="section-profile">
                <h3><i class="fas fa-user"></i> Мой профиль</h3>

                <?php if ($profileSaved): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> Профиль сохранён!</div>
                <?php elseif ($profileError): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= h($profileError) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Имя</label>
                                <input type="text" name="first_name" value="<?= h($user['first_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Фамилия</label>
                                <input type="text" name="last_name" value="<?= h($user['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?= h($user['email'] ?? '') ?>" disabled style="background:#f5f5f5;cursor:not-allowed">
                    </div>
                    <div class="form-group">
                        <label>Город</label>
                        <input type="text" name="city" placeholder="Ваш город" value="<?= h($user['city'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>О себе</label>
                        <textarea name="bio" rows="4" placeholder="Расскажите о себе и своём саде..."><?= h($user['bio'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="save_profile" class="submit-btn">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </form>
            </div>

            <!-- Избранное -->
            <div class="content-card" id="section-saved" style="display:none">
                <h3><i class="fas fa-bookmark"></i> Избранные статьи</h3>
                <?php if (empty($savedArticles)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-light)">
                    <i class="fas fa-bookmark" style="font-size:3rem;margin-bottom:1rem;display:block;color:var(--light-green)"></i>
                    <p>Вы ещё не сохранили ни одной статьи.</p>
                    <a href="articles.php" class="submit-btn" style="text-decoration:none;display:inline-block;margin-top:1rem">Перейти к статьям</a>
                </div>
                <?php else: ?>
                <?php foreach ($savedArticles as $art): ?>
                <div class="saved-article">
                    <div class="article-thumb" style="background-image:url('<?= h($art['image_url'] ?? '') ?>')"></div>
                    <div class="article-info">
                        <h5><a href="article.php?id=<?= $art['id'] ?>"><?= h($art['title']) ?></a></h5>
                        <p><?= h(mb_strimwidth($art['excerpt'] ?? '', 0, 100, '…')) ?></p>
                        <p style="font-size:0.8rem"><i class="fas fa-bookmark" style="color:var(--accent-coral)"></i> <?= date('j M Y', strtotime($art['saved_at'])) ?></p>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="article_id" value="<?= $art['id'] ?>">
                        <button type="submit" name="remove_saved" class="remove-btn">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Достижения -->
            <div class="content-card" id="section-achievements" style="display:none">
                <h3><i class="fas fa-trophy"></i> Достижения</h3>
                <div class="achievement-grid">
                    <?php foreach ($allAchievements as $ach):
                        $unlocked = in_array($ach['id'], $unlockedIds);
                    ?>
                    <div class="achievement <?= $unlocked ? '' : 'locked' ?>">
                        <div class="achievement-icon">
                            <i class="<?= h($ach['icon'] ?? 'fas fa-star') ?>"></i>
                        </div>
                        <h5><?= h($ach['name']) ?></h5>
                        <p><?= h($ach['description']) ?></p>
                        <?php if (!$unlocked): ?>
                        <small style="color:#bbb;margin-top:0.5rem;display:block"><i class="fas fa-lock"></i> Заблокировано</small>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Мои комментарии -->
            <div class="content-card" id="section-comments" style="display:none">
                <h3><i class="fas fa-comments"></i> Мои отзывы</h3>
                <?php if (empty($myComments)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-light)">
                    <i class="fas fa-comments" style="font-size:3rem;margin-bottom:1rem;display:block;color:var(--light-green)"></i>
                    <p>Вы ещё не оставили ни одного комментария.</p>
                </div>
                <?php else: ?>
                <?php foreach ($myComments as $c): ?>
                <div class="comment-item">
                    <div class="meta">
                        К статье: <a href="article.php?id=<?= $c['article_id'] ?>"><?= h($c['article_title']) ?></a>
                        &nbsp;·&nbsp; <?= date('j M Y', strtotime($c['created_at'])) ?>
                        <?php if ($c['rating']): ?>
                        &nbsp;·&nbsp; <span class="stars"><?= str_repeat('★', $c['rating']).str_repeat('☆', 5-$c['rating']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div><?= nl2br(h($c['text'] ?? '')) ?></div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Безопасность -->
            <div class="content-card" id="section-security" style="display:none">
                <h3><i class="fas fa-lock"></i> Безопасность</h3>

                <?php if ($passwordSaved): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> Пароль успешно изменён!</div>
                <?php elseif ($passwordError): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= h($passwordError) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Текущий пароль</label>
                        <input type="password" name="old_password" placeholder="Введите текущий пароль" required>
                    </div>
                    <div class="form-group">
                        <label>Новый пароль</label>
                        <input type="password" name="new_password" placeholder="Минимум 8 символов" required>
                    </div>
                    <div class="form-group">
                        <label>Подтвердите новый пароль</label>
                        <input type="password" name="new_password2" placeholder="Повторите новый пароль" required>
                    </div>
                    <button type="submit" name="save_password" class="submit-btn">
                        <i class="fas fa-key"></i> Изменить пароль
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const sections = ['profile','saved','achievements','comments','security'];

function showSection(name) {
    sections.forEach(s => {
        const el = document.getElementById('section-' + s);
        if (el) el.style.display = s === name ? 'block' : 'none';
    });
    document.querySelectorAll('.sidebar-menu a[data-section]').forEach(a => {
        a.classList.toggle('active', a.dataset.section === name);
    });
    history.replaceState(null, '', '#' + name);
}

document.querySelectorAll('.sidebar-menu a[data-section]').forEach(a => {
    a.addEventListener('click', function(e) {
        e.preventDefault();
        showSection(this.dataset.section);
    });
});

const hash = location.hash.replace('#','');
if (sections.includes(hash)) showSection(hash); else showSection('profile');
</script>
</body>
</html>
