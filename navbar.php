<?php $u = currentUser(); ?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-seedling"></i>
            СадоВед
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage ?? '') === 'index'    ? 'active' : '' ?>" href="index.php">Главная</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage ?? '') === 'articles' ? 'active' : '' ?>" href="articles.php">Статьи</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage ?? '') === 'about'    ? 'active' : '' ?>" href="about.php">О нас</a>
                </li>
                <?php if ($u): ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage ?? '') === 'profile'  ? 'active' : '' ?>" href="profile.php">
                        <i class="fas fa-user-circle"></i> <?= h($u['first_name']) ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="login.php?logout=1">Выйти</a>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage ?? '') === 'login'    ? 'active' : '' ?>" href="login.php">Вход</a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
