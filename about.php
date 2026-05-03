<?php
require_once 'db.php';
$activePage = 'about';

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users)                          AS users,
        (SELECT COUNT(*) FROM articles WHERE is_published=1)  AS articles,
        (SELECT COUNT(*) FROM comments)                       AS comments,
        (SELECT COUNT(*) FROM categories)                     AS categories
")->fetch();

$team = $pdo->query("
    SELECT id, first_name, last_name, bio, avatar
    FROM users WHERE role IN ('editor','admin') LIMIT 3
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>О нас — СадоВед</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Lora:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="style.css">
<style>
.about-content { font-family:'Lora',serif; font-size:1.1rem; line-height:1.8; color:var(--text-dark); }
.about-content p { margin-bottom:1.5rem; }

.stat-box { background:white; padding:2.5rem; border-radius:15px; text-align:center; box-shadow:0 4px 20px rgba(0,0,0,0.08); transition:all 0.3s ease; }
.stat-box:hover { transform:translateY(-5px); box-shadow:0 8px 30px rgba(0,0,0,0.12); }
.stat-icon { width:70px; height:70px; background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1.5rem; color:white; font-size:2rem; }
.stat-number { font-size:2.5rem; font-weight:700; color:var(--primary-green); margin-bottom:0.5rem; font-family:'Cormorant Garamond',serif; }
.stat-label { color:var(--text-light); font-size:1rem; }

.team-member { background:white; border-radius:15px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,0.08); transition:all 0.3s ease; }
.team-member:hover { transform:translateY(-5px); box-shadow:0 8px 30px rgba(0,0,0,0.12); }
.team-photo { width:100%; height:260px; background-size:cover; background-position:center top; display:flex; align-items:center; justify-content:center; }
.team-avatar-placeholder { width:120px; height:120px; border-radius:50%; background:linear-gradient(135deg,var(--light-green),var(--primary-green)); display:flex; align-items:center; justify-content:center; color:white; font-size:3rem; font-weight:700; font-family:'Cormorant Garamond',serif; border:5px solid white; box-shadow:0 4px 20px rgba(0,0,0,0.2); }
.team-info { padding:1.5rem; text-align:center; }
.team-info h4 { color:var(--primary-green); margin-bottom:0.3rem; font-size:1.4rem; }
.team-role { color:var(--accent-coral); font-weight:600; margin-bottom:1rem; font-size:0.95rem; }
.team-bio { color:var(--text-light); font-size:0.95rem; margin-bottom:1rem; }
.team-socials { display:flex; justify-content:center; gap:0.8rem; }
.team-socials a { width:35px; height:35px; background:var(--bg-cream); border-radius:50%; display:flex; align-items:center; justify-content:center; color:var(--primary-green); transition:all 0.3s ease; text-decoration:none; }
.team-socials a:hover { background:var(--primary-green); color:white; }

.value-card { background:white; padding:2rem; border-radius:15px; box-shadow:0 4px 20px rgba(0,0,0,0.08); height:100%; }
.value-icon { width:60px; height:60px; background:linear-gradient(135deg,var(--accent-coral) 0%,var(--accent-yellow) 100%); border-radius:15px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.8rem; margin-bottom:1.5rem; }
.value-card h4 { color:var(--primary-green); margin-bottom:1rem; font-size:1.5rem; }
.value-card p { color:var(--text-light); margin:0; }

.contact-section { background:white; padding:3rem; border-radius:20px; box-shadow:0 4px 20px rgba(0,0,0,0.08); }
.contact-item { display:flex; align-items:flex-start; gap:1.5rem; margin-bottom:1.5rem; padding:1.5rem; background:var(--bg-cream); border-radius:10px; }
.contact-icon { width:50px; height:50px; background:var(--primary-green); border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.3rem; flex-shrink:0; }
.contact-details h5 { color:var(--primary-green); margin-bottom:0.3rem; font-size:1.1rem; }
.contact-details p, .contact-details a { margin:0; color:var(--text-light); text-decoration:none; }
.contact-details a:hover { color:var(--primary-green); }

.mission-bg { background:linear-gradient(135deg,var(--primary-green) 0%,var(--secondary-green) 100%); color:white; padding:5rem 0; }
.mission-bg h2 { color:white; font-size:2.8rem; }
.mission-bg p { font-family:'Lora',serif; font-size:1.1rem; opacity:0.9; }
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="page-header">
    <div class="container">
        <h1>О нас</h1>
        <p>Мы — команда энтузиастов, влюблённых в садоводство и стремящихся поделиться знаниями с каждым</p>
    </div>
</div>

<!-- О проекте -->
<section class="section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="section-title" style="text-align:left">
                    <h2>Наша история</h2>
                </div>
                <div class="about-content">
                    <p>СадоВед — это онлайн-платформа для всех, кто любит природу и хочет создать сад своей мечты. Мы объединяем опытных садоводов и начинающих любителей, создавая пространство для обмена знаниями и вдохновения.</p>
                    <p>Наш проект начался в 2020 году с небольшого блога об уходе за комнатными растениями. Сегодня СадоВед — это полноценная платформа с тысячами статей, активным сообществом и командой профессиональных экспертов.</p>
                    <p>Мы верим, что каждый человек может создать красивый сад, независимо от опыта и размера участка. Именно поэтому мы пишем доступно и практично — советы, которые реально работают.</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="stat-box">
                            <div class="stat-icon"><i class="fas fa-users"></i></div>
                            <div class="stat-number"><?= number_format($stats['users'],0,'.',',') ?>+</div>
                            <div class="stat-label">Участников сообщества</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-box">
                            <div class="stat-icon"><i class="fas fa-newspaper"></i></div>
                            <div class="stat-number"><?= number_format($stats['articles'],0,'.',',') ?>+</div>
                            <div class="stat-label">Полезных статей</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-box">
                            <div class="stat-icon"><i class="fas fa-comments"></i></div>
                            <div class="stat-number"><?= number_format($stats['comments'],0,'.',',') ?>+</div>
                            <div class="stat-label">Комментариев</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-box">
                            <div class="stat-icon"><i class="fas fa-tags"></i></div>
                            <div class="stat-number"><?= $stats['categories'] ?></div>
                            <div class="stat-label">Категорий растений</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Миссия -->
<section class="mission-bg">
    <div class="container text-center">
        <h2 class="mb-4">Наша миссия</h2>
        <p class="mx-auto" style="max-width:700px">Сделать садоводство доступным и увлекательным для каждого. Мы хотим, чтобы любой человек — от школьника до пенсионера — мог вырастить своё растение, ухаживать за ним с любовью и получать радость от результата.</p>
    </div>
</section>

<!-- Ценности -->
<section class="section" style="background:white">
    <div class="container">
        <div class="section-title">
            <h2>Наши ценности</h2>
            <p>Принципы, которыми мы руководствуемся в работе</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-heart"></i></div>
                    <h4>Любовь к природе</h4>
                    <p>Каждый наш материал создаётся с искренней любовью к растениям и окружающему миру.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-graduation-cap"></i></div>
                    <h4>Экспертность</h4>
                    <p>Все статьи проверяются опытными агрономами и специалистами в области растениеводства.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-users"></i></div>
                    <h4>Сообщество</h4>
                    <p>Мы строим тёплое сообщество единомышленников, где каждый может поделиться опытом.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Команда -->
<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>Наша команда</h2>
            <p>Опытные эксперты, которые делятся знаниями с любовью</p>
        </div>
        <?php if (!empty($team)): ?>
        <div class="row g-4 justify-content-center">
            <?php
            $roles = ['Главный редактор','Эксперт по овощеводству','Специалист по цветоводству'];
            foreach ($team as $i => $member):
                $initials = mb_strtoupper(mb_substr($member['first_name'],0,1).mb_substr($member['last_name'],0,1));
            ?>
            <div class="col-md-4">
                <div class="team-member">
                    <div class="team-photo" style="background:linear-gradient(135deg,rgba(45,80,22,0.15),rgba(74,124,47,0.1))">
                        <?php if ($member['avatar']): ?>
                        <img src="<?= h($member['avatar']) ?>" style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:5px solid white;box-shadow:0 4px 20px rgba(0,0,0,0.2)">
                        <?php else: ?>
                        <div class="team-avatar-placeholder"><?= $initials ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="team-info">
                        <h4><?= h($member['first_name'].' '.$member['last_name']) ?></h4>
                        <div class="team-role"><?= h($roles[$i] ?? 'Эксперт') ?></div>
                        <p class="team-bio"><?= h($member['bio'] ?? 'Опытный специалист в области садоводства.') ?></p>
                        <div class="team-socials">
                            <a href="#"><i class="fab fa-vk"></i></a>
                            <a href="#"><i class="fab fa-telegram"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Контакты -->
<section class="section" style="background:white">
    <div class="container">
        <div class="section-title">
            <h2>Свяжитесь с нами</h2>
            <p>Мы всегда рады ответить на ваши вопросы</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-8 mx-auto">
                <div class="contact-section">
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                        <div class="contact-details">
                            <h5>Email</h5>
                            <a href="mailto:info@sadoved.ru">info@sadoved.ru</a>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-phone"></i></div>
                        <div class="contact-details">
                            <h5>Телефон</h5>
                            <a href="tel:+78005553535">+7 (800) 555-35-35</a>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="contact-details">
                            <h5>Адрес</h5>
                            <p>г. Ярославль, ул. Садовая, 1</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-clock"></i></div>
                        <div class="contact-details">
                            <h5>Время работы</h5>
                            <p>Пн–Пт: 9:00–18:00, Сб: 10:00–15:00</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
