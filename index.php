<?php
require_once 'db.php';
$activePage = 'index';

$latestArticles = $pdo->query("
    SELECT a.*, c.name AS category_name, u.first_name, u.last_name
    FROM articles a
    LEFT JOIN categories c ON c.id = a.category_id
    LEFT JOIN users u ON u.id = a.author_id
    WHERE a.is_published = 1
    ORDER BY a.created_at DESC
    LIMIT 3
")->fetchAll();

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users)    AS users,
        (SELECT COUNT(*) FROM articles WHERE is_published=1) AS articles,
        (SELECT COUNT(*) FROM comments) AS comments
")->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>СадоВед — Сайт для любителей садоводства</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.hero {
    background: linear-gradient(135deg, rgba(45,80,22,0.95) 0%, rgba(74,124,47,0.9) 100%);
    color: white;
    padding: 120px 0 100px;
    position: relative;
    overflow: hidden;
}
.hero::before {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 50px;
    background: linear-gradient(to bottom, transparent, var(--bg-cream));
}
.hero h1 { font-size: 4rem; margin-bottom: 1.5rem; animation: fadeInUp 1s ease; line-height: 1.2; }
.hero p  { font-size: 1.3rem; margin-bottom: 2rem; animation: fadeInUp 1s ease 0.2s backwards; font-family:'Lora',serif; max-width:700px; margin-left:auto; margin-right:auto; }
.hero-buttons { animation: fadeInUp 1s ease 0.4s backwards; }
.btn-hero { padding:14px 36px; font-size:1.1rem; font-weight:600; border-radius:50px; margin:0 0.5rem; transition:all 0.3s ease; text-decoration:none; display:inline-block; }
.btn-hero-primary { background-color:var(--accent-coral); color:white; border:2px solid var(--accent-coral); }
.btn-hero-primary:hover { background-color:transparent; color:var(--accent-coral); transform:translateY(-3px); }
.btn-hero-secondary { background-color:transparent; color:white; border:2px solid white; }
.btn-hero-secondary:hover { background-color:white; color:var(--primary-green); transform:translateY(-3px); }
@keyframes fadeInUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }

.category-card {
    background:white; border-radius:20px; padding:2.5rem 2rem; text-align:center;
    transition:all 0.4s ease; border:2px solid transparent; height:100%; cursor:pointer;
}
.category-card:hover { transform:translateY(-10px); box-shadow:0 20px 40px rgba(45,80,22,0.15); border-color:var(--light-green); }
.category-card i { font-size:3.5rem; color:var(--secondary-green); margin-bottom:1.5rem; display:block; transition:all 0.4s ease; }
.category-card:hover i { color:var(--accent-coral); transform:scale(1.15) rotate(5deg); }
.category-card h3 { font-size:1.5rem; margin-bottom:1rem; color:var(--text-dark); }
.category-card p { color:var(--text-light); font-size:0.95rem; }

.community-bg { background: linear-gradient(135deg, var(--primary-green), var(--secondary-green)); color:white; }
.stat-card { text-align:center; padding:2rem; }
.stat-card i { font-size:3rem; color:var(--accent-yellow); margin-bottom:1rem; display:block; }
.stat-number { font-size:3rem; font-weight:700; font-family:'Cormorant Garamond',serif; margin-bottom:0.5rem; }
.stat-label { font-size:1.1rem; opacity:0.9; }

@media(max-width:768px){.hero h1{font-size:2.5rem}.btn-hero{display:block;margin:0.5rem 0}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<section class="hero">
    <div class="container text-center">
        <h1>Добро пожаловать в мир садоводства!</h1>
        <p>Присоединяйтесь к сообществу любителей растений. Делитесь опытом, получайте советы и выращивайте сад своей мечты.</p>
        <div class="hero-buttons">
            <a href="articles.php" class="btn-hero btn-hero-primary">Читать статьи</a>
            <?php if (!isLoggedIn()): ?>
            <a href="login.php" class="btn-hero btn-hero-secondary">Присоединиться</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" id="categories">
    <div class="container">
        <div class="section-title">
            <h2>Популярные категории</h2>
            <p>Исследуйте различные направления садоводства</p>
        </div>
        <?php
        $iconMap = [
            'vegetables' => 'fas fa-carrot',
            'trees'      => 'fas fa-tree',
            'flowers'    => 'fas fa-fan',
            'indoor'     => 'fas fa-home',
            'landscape'  => 'fas fa-mountain',
            'protection' => 'fas fa-shield-alt',
        ];
        ?>
        <div class="row g-4">
            <?php foreach ($categories as $cat):
                $icon = (!empty($cat['icon']) && str_contains($cat['icon'], 'fa-'))
                    ? $cat['icon']
                    : ($iconMap[$cat['slug']] ?? 'fas fa-leaf');
            ?>
            <div class="col-md-4">
                <a href="articles.php?category=<?= $cat['id'] ?>" style="text-decoration:none">
                    <div class="category-card">
                        <i class="<?= h($icon) ?>"></i>
                        <h3><?= h($cat['name']) ?></h3>
                        <p><?= h($cat['description'] ?? '') ?></p>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="background-color:white">
    <div class="container">
        <div class="section-title">
            <h2>Свежие статьи и советы</h2>
            <p>Актуальные материалы от опытных садоводов</p>
        </div>
        <div class="row g-4">
            <?php foreach ($latestArticles as $art): ?>
            <div class="col-md-4">
                <div class="article-card">
                    <div class="article-image" style="background-image:url('<?= h($art['image_url'] ?? '') ?>')">
                        <?php if ($art['badge']): ?>
                        <span class="article-badge"><?= h($art['badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="article-content">
                        <div class="article-meta">
                            <i class="far fa-calendar"></i> <?= date('j F Y', strtotime($art['created_at'])) ?>
                            <span style="margin-left:15px"><i class="far fa-eye"></i> <?= number_format($art['views'], 0, '.', ' ') ?> просм.</span>
                        </div>
                        <h3><?= h($art['title']) ?></h3>
                        <p><?= h($art['excerpt'] ?? '') ?></p>
                        <a href="article.php?id=<?= $art['id'] ?>" class="read-more">
                            Читать далее <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="articles.php" class="submit-btn" style="text-decoration:none">Все статьи <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<section class="section community-bg">
    <div class="container">
        <div class="section-title" style="color:white">
            <h2 style="color:white">Наше сообщество</h2>
            <p style="color:rgba(255,255,255,0.9)">Присоединяйтесь к тысячам садоводов по всей России</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4 col-sm-6">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div class="stat-number"><?= number_format($stats['users'], 0, '.', ',') ?>+</div>
                    <div class="stat-label">Активных участников</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card">
                    <i class="fas fa-newspaper"></i>
                    <div class="stat-number"><?= number_format($stats['articles'], 0, '.', ',') ?>+</div>
                    <div class="stat-label">Полезных статей</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card">
                    <i class="fas fa-comments"></i>
                    <div class="stat-number"><?= number_format($stats['comments'], 0, '.', ',') ?>+</div>
                    <div class="stat-label">Обсуждений</div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
