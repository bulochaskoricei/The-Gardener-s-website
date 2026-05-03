<?php
require_once 'db.php';
$activePage = 'articles';

$perPage    = 6;
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $perPage;

$categoryId = (int)($_GET['category'] ?? 0);
$season     = $_GET['season']     ?? '';
$difficulty = $_GET['difficulty'] ?? '';
$search     = trim($_GET['search'] ?? '');
$sort       = $_GET['sort'] ?? 'new';

$where  = ['a.is_published = 1'];
$params = [];

if ($categoryId) {
    $where[] = 'a.category_id = :cat';
    $params[':cat'] = $categoryId;
}
if ($season && in_array($season, ['весна','лето','осень','зима','круглый год'])) {
    $where[] = 'a.season = :season';
    $params[':season'] = $season;
}
if ($difficulty && in_array($difficulty, ['начинающий','средний','эксперт'])) {
    $where[] = 'a.difficulty = :diff';
    $params[':diff'] = $difficulty;
}
if ($search !== '') {
    $where[] = '(a.title LIKE :s OR a.excerpt LIKE :s2)';
    $params[':s']  = "%$search%";
    $params[':s2'] = "%$search%";
}

$orderMap = [
    'new'  => 'a.created_at DESC',
    'old'  => 'a.created_at ASC',
    'pop'  => 'a.views DESC',
    'az'   => 'a.title ASC',
];
$orderBy = $orderMap[$sort] ?? 'a.created_at DESC';

$whereStr = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM articles a WHERE $whereStr");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$params[':limit']  = $perPage;
$params[':offset'] = $offset;

$stmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, u.first_name, u.last_name,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id) AS comment_count
    FROM articles a
    LEFT JOIN categories c ON c.id = a.category_id
    LEFT JOIN users u ON u.id = a.author_id
    WHERE $whereStr
    ORDER BY $orderBy
    LIMIT :limit OFFSET :offset
");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$articles = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

function qstr(array $overrides = []): string {
    $params = $_GET;
    unset($params['page']);
    $params = array_merge($params, $overrides);
    return http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Статьи — СадоВед</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.filters-section { background:white; padding:2rem; border-radius:15px; box-shadow:0 4px 20px rgba(0,0,0,0.08); margin-bottom:2rem; }
.filters-title { font-size:1.3rem; margin-bottom:1.5rem; color:var(--primary-green); display:flex; align-items:center; gap:0.5rem; }
.filter-group { margin-bottom:1.5rem; }
.filter-group > label { font-weight:600; color:var(--text-dark); margin-bottom:0.5rem; display:block; }
.filter-tags { display:flex; flex-wrap:wrap; gap:0.5rem; }
.filter-tag {
    padding:0.5rem 1rem; background:var(--bg-cream); border:2px solid transparent;
    border-radius:25px; cursor:pointer; font-size:0.9rem; text-decoration:none; color:var(--text-dark);
    transition:all 0.3s ease;
}
.filter-tag:hover { background:var(--light-green); color:white; }
.filter-tag.active { background:var(--primary-green); color:white; border-color:var(--primary-green); }
.search-box { position:relative; }
.search-box input { width:100%; padding:0.8rem 3rem 0.8rem 1.2rem; border:2px solid #e0e0e0; border-radius:50px; font-size:1rem; transition:all 0.3s ease; }
.search-box input:focus { outline:none; border-color:var(--primary-green); box-shadow:0 0 0 3px rgba(45,80,22,0.1); }
.search-box button { position:absolute; right:5px; top:50%; transform:translateY(-50%); background:var(--primary-green); color:white; border:none; padding:0.6rem 1.2rem; border-radius:50px; cursor:pointer; transition:all 0.3s ease; }
.search-box button:hover { background:var(--secondary-green); }
.sort-section { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; padding:1rem 1.5rem; background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
.results-count { color:var(--text-light); }
.sort-select { padding:0.6rem 1rem; border:2px solid #e0e0e0; border-radius:8px; background:white; cursor:pointer; font-family:'Raleway',sans-serif; }
.pagination-wrap { display:flex; justify-content:center; gap:0.5rem; margin:3rem 0; }
.pagination-wrap a, .pagination-wrap span {
    padding:0.8rem 1.2rem; background:white; color:var(--primary-green); text-decoration:none;
    border-radius:10px; font-weight:600; transition:all 0.3s ease; box-shadow:0 2px 8px rgba(0,0,0,0.06);
}
.pagination-wrap a:hover, .pagination-wrap span.current { background:var(--primary-green); color:white; }
.no-articles { text-align:center; padding:4rem 2rem; color:var(--text-light); }
.no-articles i { font-size:4rem; margin-bottom:1rem; display:block; color:var(--light-green); }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-header">
    <div class="container">
        <h1>Все статьи</h1>
        <p>Полезные советы и рекомендации от опытных садоводов</p>
    </div>
</div>

<div class="container" style="margin-top:3rem">
    <div class="row">
        <div class="col-lg-3">
            <form method="GET" action="articles.php" id="filterForm">
                <div class="filters-section">
                    <div class="filters-title"><i class="fas fa-filter"></i> Фильтры</div>

                    <div class="filter-group">
                        <label>Категория</label>
                        <div class="filter-tags">
                            <a href="?<?= qstr(['category' => '']) ?>" class="filter-tag <?= !$categoryId ? 'active' : '' ?>">Все</a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="?<?= qstr(['category' => $cat['id']]) ?>" class="filter-tag <?= $categoryId == $cat['id'] ? 'active' : '' ?>">
                                <?= h($cat['name']) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label>Сезон</label>
                        <div class="filter-tags">
                            <?php foreach (['весна','лето','осень','зима'] as $s): ?>
                            <a href="?<?= qstr(['season' => $season === $s ? '' : $s]) ?>" class="filter-tag <?= $season === $s ? 'active' : '' ?>">
                                <?= ucfirst($s) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label>Сложность</label>
                        <div class="filter-tags">
                            <?php foreach (['начинающий','средний','эксперт'] as $d): ?>
                            <a href="?<?= qstr(['difficulty' => $difficulty === $d ? '' : $d]) ?>" class="filter-tag <?= $difficulty === $d ? 'active' : '' ?>">
                                <?= ucfirst($d) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label>Поиск</label>
                        <div class="search-box">
                            <input type="text" name="search" placeholder="Найти статью..." value="<?= h($search) ?>">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </div>
                        <input type="hidden" name="category"   value="<?= $categoryId ?>">
                        <input type="hidden" name="season"     value="<?= h($season) ?>">
                        <input type="hidden" name="difficulty" value="<?= h($difficulty) ?>">
                        <input type="hidden" name="sort"       value="<?= h($sort) ?>">
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-9">
            <div class="sort-section">
                <div class="results-count">Найдено <strong><?= $total ?></strong> статей</div>
                <form method="GET" id="sortForm">
                    <input type="hidden" name="category"   value="<?= $categoryId ?>">
                    <input type="hidden" name="season"     value="<?= h($season) ?>">
                    <input type="hidden" name="difficulty" value="<?= h($difficulty) ?>">
                    <input type="hidden" name="search"     value="<?= h($search) ?>">
                    <select class="sort-select" name="sort" onchange="document.getElementById('sortForm').submit()">
                        <option value="new" <?= $sort==='new' ?'selected':'' ?>>Сначала новые</option>
                        <option value="old" <?= $sort==='old' ?'selected':'' ?>>Сначала старые</option>
                        <option value="pop" <?= $sort==='pop' ?'selected':'' ?>>По популярности</option>
                        <option value="az"  <?= $sort==='az'  ?'selected':'' ?>>По названию А-Я</option>
                    </select>
                </form>
            </div>

            <?php if (empty($articles)): ?>
            <div class="no-articles">
                <i class="fas fa-search"></i>
                <h3>Статьи не найдены</h3>
                <p>Попробуйте изменить параметры фильтрации</p>
                <a href="articles.php" class="submit-btn mt-3" style="text-decoration:none">Сбросить фильтры</a>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($articles as $art): ?>
                <div class="col-md-6">
                    <div class="article-card">
                        <div class="article-image" style="background-image:url('<?= h($art['image_url'] ?? '') ?>')">
                            <?php if ($art['badge']): ?>
                            <span class="article-badge"><?= h($art['badge']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="article-content">
                            <div class="article-meta">
                                <i class="far fa-calendar"></i> <?= date('j M Y', strtotime($art['created_at'])) ?>
                                <span style="margin-left:12px"><i class="far fa-eye"></i> <?= number_format($art['views'],0,'.',' ') ?></span>
                                <span style="margin-left:12px"><i class="far fa-comments"></i> <?= $art['comment_count'] ?></span>
                                <?php if ($art['category_name']): ?>
                                <span style="margin-left:12px"><i class="fas fa-tag"></i> <?= h($art['category_name']) ?></span>
                                <?php endif; ?>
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

            <?php if ($totalPages > 1): ?>
            <div class="pagination-wrap">
                <?php if ($page > 1): ?>
                <a href="?<?= qstr(['page' => $page-1]) ?>"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>

                <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                    <?php if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                    <?php else: ?>
                    <a href="?<?= qstr(['page' => $i]) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                <a href="?<?= qstr(['page' => $page+1]) ?>"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
