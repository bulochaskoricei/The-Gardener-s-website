<?php
require_once 'db.php';
$activePage = 'articles';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: articles.php'); exit; }

$stmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug,
           u.first_name, u.last_name
    FROM articles a
    LEFT JOIN categories c ON c.id = a.category_id
    LEFT JOIN users u ON u.id = a.author_id
    WHERE a.id = :id AND a.is_published = 1
");
$stmt->execute([':id' => $id]);
$article = $stmt->fetch();

if (!$article) { header('Location: articles.php'); exit; }

$pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = :id")->execute([':id' => $id]);

$commentSuccess = false;
$commentError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {
    $u     = currentUser();
    $name  = trim($_POST['name']  ?? ($u ? $u['first_name'].' '.$u['last_name'] : ''));
    $email = trim($_POST['email'] ?? ($u ? $u['email'] : ''));
    $text  = trim($_POST['text']  ?? '');
    $rating = (int)($_POST['rating'] ?? 0);

    if ($name === '' || $email === '' || $text === '') {
        $commentError = 'Заполните все обязательные поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $commentError = 'Введите корректный email.';
    } elseif ($rating < 1 || $rating > 5) {
        $commentError = 'Выберите оценку от 1 до 5.';
    } else {
        $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
        $ins = $pdo->prepare("
            INSERT INTO comments (article_id, user_id, name, email, text, rating)
            VALUES (:aid, :uid, :name, :email, :text, :rating)
        ");
        $ins->execute([
            ':aid'    => $id,
            ':uid'    => $userId,
            ':name'   => $name,
            ':email'  => $email,
            ':text'   => $text,
            ':rating' => $rating,
        ]);
        $commentSuccess = true;

        if ($userId) {
            $count = (int)$pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = :uid")
                              ->execute([':uid' => $userId]) ? 0 : 0;
            $pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = :uid")
                ->execute([':uid' => $userId]);
        }

        header("Location: article.php?id=$id#comments");
        exit;
    }
}

$comments = $pdo->prepare("
    SELECT * FROM comments WHERE article_id = :id ORDER BY created_at DESC
");
$comments->execute([':id' => $id]);
$comments = $comments->fetchAll();

$related = $pdo->prepare("
    SELECT a.id, a.title, a.image_url, a.views
    FROM articles a
    WHERE a.id != :id AND a.is_published = 1 AND a.category_id = :cat
    ORDER BY a.views DESC
    LIMIT 3
");
$related->execute([':id' => $id, ':cat' => $article['category_id'] ?? 0]);
$related = $related->fetchAll();

if (count($related) < 3) {
    $more = $pdo->prepare("
        SELECT a.id, a.title, a.image_url, a.views
        FROM articles a
        WHERE a.id != :id AND a.is_published = 1
        ORDER BY a.views DESC
        LIMIT 3
    ");
    $more->execute([':id' => $id]);
    $related = $more->fetchAll();
}

$isSaved = false;
if (isLoggedIn()) {
    $chk = $pdo->prepare("SELECT 1 FROM saved_articles WHERE user_id=:u AND article_id=:a");
    $chk->execute([':u' => $_SESSION['user_id'], ':a' => $id]);
    $isSaved = (bool)$chk->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_save'])) {
    if (!isLoggedIn()) { header("Location: login.php"); exit; }
    if ($isSaved) {
        $pdo->prepare("DELETE FROM saved_articles WHERE user_id=:u AND article_id=:a")
            ->execute([':u' => $_SESSION['user_id'], ':a' => $id]);
    } else {
        $pdo->prepare("INSERT IGNORE INTO saved_articles (user_id, article_id) VALUES (:u, :a)")
            ->execute([':u' => $_SESSION['user_id'], ':a' => $id]);
    }
    header("Location: article.php?id=$id");
    exit;
}

function avatarInitials(?string $name): string {
    if (!$name) return '?';
    $parts = explode(' ', $name);
    return strtoupper(mb_substr($parts[0],0,1) . (isset($parts[1]) ? mb_substr($parts[1],0,1) : ''));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($article['title']) ?> — СадоВед</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.article-header { background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); color:white; padding:80px 0 40px; }
.article-title { font-size:3rem; margin-bottom:1.5rem; line-height:1.2; }
.article-meta-info { display:flex; gap:2rem; font-size:1.1rem; opacity:0.9; flex-wrap:wrap; }
.article-meta-info span { display:flex; align-items:center; gap:0.5rem; }
.breadcrumb { background:transparent; padding:1rem 0 0; margin-bottom:0; }
.breadcrumb-item a { color:rgba(255,255,255,0.8); text-decoration:none; }
.breadcrumb-item.active { color:white; }

.article-content-wrapper { background:white; border-radius:15px; padding:3rem; margin-top:-30px; position:relative; z-index:10; box-shadow:0 4px 20px rgba(0,0,0,0.08); }
.article-image-main { width:100%; height:450px; object-fit:cover; border-radius:15px; margin-bottom:2rem; }
.article-body { font-family:'Lora',serif; font-size:1.1rem; line-height:1.8; color:var(--text-dark); }
.article-body h2 { margin-top:2.5rem; margin-bottom:1.5rem; color:var(--primary-green); font-size:2rem; }
.article-body p { margin-bottom:1.5rem; }
.article-body ul, .article-body ol { margin-bottom:1.5rem; padding-left:2rem; }
.article-body li { margin-bottom:0.5rem; }

.tip-box { background:linear-gradient(135deg,#fff8e1 0%,#fff3cd 100%); border-left:4px solid var(--accent-yellow); padding:1.5rem; border-radius:10px; margin:2rem 0; }
.tip-box h4 { color:var(--primary-green); margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem; }

.share-section { display:flex; flex-wrap:wrap; gap:1rem; padding:2rem 0; border-top:2px solid #f0f0f0; border-bottom:2px solid #f0f0f0; margin:2rem 0; align-items:center; }
.share-btn { padding:0.8rem 1.5rem; border:2px solid var(--primary-green); background:transparent; color:var(--primary-green); border-radius:50px; cursor:pointer; transition:all 0.3s ease; display:flex; align-items:center; gap:0.5rem; text-decoration:none; font-weight:600; }
.share-btn:hover, .share-btn.saved { background:var(--primary-green); color:white; }
.share-btn.saved { background:var(--accent-coral); border-color:var(--accent-coral); }

.comments-section { margin-top:3rem; }
.comment-form { background:var(--bg-cream); padding:2rem; border-radius:15px; margin-bottom:3rem; }
.rating-stars { display:flex; gap:0.5rem; font-size:1.5rem; cursor:pointer; }
.rating-stars i { color:#ddd; transition:all 0.2s ease; }
.rating-stars i:hover, .rating-stars i.active { color:var(--accent-yellow); }

.comment { background:white; padding:1.5rem; border-radius:10px; margin-bottom:1.5rem; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
.comment-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:1rem; }
.comment-author { display:flex; align-items:center; gap:1rem; }
.author-avatar { width:50px; height:50px; border-radius:50%; background:var(--light-green); display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:1.2rem; flex-shrink:0; }
.author-info h5 { margin:0; font-size:1.1rem; color:var(--primary-green); }
.author-info .date { font-size:0.9rem; color:var(--text-light); }
.comment-rating { color:var(--accent-yellow); }
.comment-text { color:var(--text-dark); line-height:1.6; }

.sidebar { position:sticky; top:100px; }
.sidebar-widget { background:white; padding:2rem; border-radius:15px; box-shadow:0 4px 20px rgba(0,0,0,0.08); margin-bottom:2rem; }
.sidebar-widget h4 { color:var(--primary-green); margin-bottom:1.5rem; font-size:1.5rem; }
.related-article { display:flex; gap:1rem; margin-bottom:1.5rem; padding-bottom:1.5rem; border-bottom:1px solid #f0f0f0; }
.related-article:last-child { border-bottom:none; padding-bottom:0; margin-bottom:0; }
.related-thumb { width:80px; height:80px; border-radius:10px; background-size:cover; background-position:center; flex-shrink:0; }
.related-info h5 { font-size:1rem; margin-bottom:0.5rem; line-height:1.3; }
.related-info h5 a { color:var(--text-dark); text-decoration:none; transition:color 0.3s; }
.related-info h5 a:hover { color:var(--primary-green); }
.related-info .meta { font-size:0.85rem; color:var(--text-light); }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="article-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
                <li class="breadcrumb-item"><a href="articles.php">Статьи</a></li>
                <?php if ($article['category_name']): ?>
                <li class="breadcrumb-item">
                    <a href="articles.php?category=<?= $article['category_id'] ?>"><?= h($article['category_name']) ?></a>
                </li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?= h(mb_strimwidth($article['title'], 0, 50, '…')) ?></li>
            </ol>
        </nav>
        <h1 class="article-title"><?= h($article['title']) ?></h1>
        <div class="article-meta-info">
            <span><i class="far fa-calendar"></i> <?= date('j F Y', strtotime($article['created_at'])) ?></span>
            <?php if ($article['first_name']): ?>
            <span><i class="far fa-user"></i> <?= h($article['first_name'] . ' ' . $article['last_name']) ?></span>
            <?php endif; ?>
            <span><i class="far fa-eye"></i> <?= number_format($article['views']+1,0,'.',' ') ?> просм.</span>
            <span><i class="far fa-comments"></i> <?= count($comments) ?> комм.</span>
            <?php if ($article['difficulty']): ?>
            <span><i class="fas fa-signal"></i> <?= h(ucfirst($article['difficulty'])) ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="margin-top:2rem;margin-bottom:4rem">
    <div class="row">
        <div class="col-lg-8">
            <div class="article-content-wrapper">
                <?php if ($article['image_url']): ?>
                <img src="<?= h($article['image_url']) ?>" alt="<?= h($article['title']) ?>" class="article-image-main">
                <?php endif; ?>

                <div class="article-body">
                    <?= nl2br(h($article['content'])) ?>
                </div>

                <div class="share-section">
                    <span style="font-weight:600">Поделиться:</span>
                    <a href="https://vk.com/share.php?url=<?= urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" class="share-btn">
                        <i class="fab fa-vk"></i> ВКонтакте
                    </a>
                    <a href="https://t.me/share/url?url=<?= urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>" target="_blank" class="share-btn">
                        <i class="fab fa-telegram"></i> Telegram
                    </a>
                    <form method="POST" style="margin:0">
                        <button type="submit" name="toggle_save" class="share-btn <?= $isSaved ? 'saved' : '' ?>">
                            <i class="<?= $isSaved ? 'fas' : 'far' ?> fa-bookmark"></i>
                            <?= $isSaved ? 'В избранном' : 'Сохранить' ?>
                        </button>
                    </form>
                </div>

                <div class="comments-section" id="comments">
                    <h2 style="font-size:2rem;margin-bottom:2rem;color:var(--primary-green)">
                        <i class="far fa-comments"></i> Комментарии (<?= count($comments) ?>)
                    </h2>

                    <?php if (isLoggedIn()): $cu = currentUser(); ?>
                    <div class="comment-form">
                        <h4 style="margin-bottom:1.5rem">Оставить отзыв</h4>

                        <?php if ($commentError): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= h($commentError) ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="name"  value="<?= h($cu['first_name'].' '.$cu['last_name']) ?>">
                            <input type="hidden" name="email" value="<?= h($cu['email']) ?>">
                            <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;padding:1rem;background:var(--bg-cream);border-radius:10px">
                                <div style="width:45px;height:45px;border-radius:50%;background:var(--primary-green);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;flex-shrink:0">
                                    <?= mb_strtoupper(mb_substr($cu['first_name'],0,1).mb_substr($cu['last_name'],0,1)) ?>
                                </div>
                                <div>
                                    <strong><?= h($cu['first_name'].' '.$cu['last_name']) ?></strong>
                                    <div style="font-size:0.85rem;color:var(--text-light)"><?= h($cu['email']) ?></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Оценка статьи *</label>
                                <div class="rating-stars" id="ratingStars">
                                    <?php for ($i=1;$i<=5;$i++): ?>
                                    <i class="far fa-star" data-v="<?= $i ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" name="rating" id="ratingInput" value="0">
                                <small style="color:var(--text-light)">Нажмите на звезду чтобы выбрать оценку</small>
                            </div>
                            <div class="form-group">
                                <label>Комментарий *</label>
                                <textarea name="text" rows="4" placeholder="Поделитесь мнением о статье..." required></textarea>
                            </div>
                            <button type="submit" name="comment_submit" class="submit-btn">
                                <i class="fas fa-paper-plane"></i> Отправить комментарий
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="comment-form" style="text-align:center;padding:2.5rem">
                        <i class="fas fa-lock" style="font-size:3rem;color:var(--light-green);margin-bottom:1rem;display:block"></i>
                        <h4 style="margin-bottom:0.5rem">Войдите, чтобы оставить отзыв</h4>
                        <p style="color:var(--text-light);margin-bottom:1.5rem">Комментарии доступны только для зарегистрированных пользователей</p>
                        <a href="login.php" class="submit-btn" style="text-decoration:none;display:inline-block;margin-right:1rem">
                            <i class="fas fa-sign-in-alt"></i> Войти
                        </a>
                        <a href="login.php?tab=register" class="share-btn" style="display:inline-block;text-decoration:none">
                            <i class="fas fa-user-plus"></i> Регистрация
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php foreach ($comments as $c): ?>
                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-author">
                                <div class="author-avatar" style="background:var(--<?= ['light-green','accent-coral','accent-yellow'][crc32($c['name'] ?? '') % 3] ?>)">
                                    <?= avatarInitials($c['name'] ?? 'Аноним') ?>
                                </div>
                                <div class="author-info">
                                    <h5><?= h($c['name'] ?? 'Аноним') ?></h5>
                                    <div class="date"><?= date('j F Y', strtotime($c['created_at'])) ?></div>
                                </div>
                            </div>
                            <?php if ($c['rating']): ?>
                            <div class="comment-rating">
                                <?php for($i=1;$i<=5;$i++): ?>
                                <i class="<?= $i <= $c['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="comment-text"><?= nl2br(h($c['text'] ?? '')) ?></div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($comments)): ?>
                    <p style="text-align:center;color:var(--text-light);padding:2rem">Будьте первым, кто оставит комментарий!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sidebar">
                <?php if (!empty($related)): ?>
                <div class="sidebar-widget">
                    <h4>Похожие статьи</h4>
                    <?php foreach ($related as $r): ?>
                    <div class="related-article">
                        <div class="related-thumb" style="background-image:url('<?= h($r['image_url'] ?? '') ?>')"></div>
                        <div class="related-info">
                            <h5><a href="article.php?id=<?= $r['id'] ?>"><?= h($r['title']) ?></a></h5>
                            <div class="meta"><i class="far fa-eye"></i> <?= number_format($r['views'],0,'.',' ') ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>


            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const stars = document.querySelectorAll('#ratingStars i');
const ratingInput = document.getElementById('ratingInput');
stars.forEach(star => {
    star.addEventListener('click', function() {
        const v = parseInt(this.dataset.v);
        ratingInput.value = v;
        stars.forEach((s, i) => {
            s.className = i < v ? 'fas fa-star active' : 'far fa-star';
        });
    });
    star.addEventListener('mouseover', function() {
        const v = parseInt(this.dataset.v);
        stars.forEach((s, i) => {
            s.style.color = i < v ? 'var(--accent-yellow)' : '#ddd';
        });
    });
});
document.getElementById('ratingStars').addEventListener('mouseleave', function() {
    const cur = parseInt(ratingInput.value);
    stars.forEach((s, i) => { s.style.color = ''; });
});
</script>
</body>
</html>
