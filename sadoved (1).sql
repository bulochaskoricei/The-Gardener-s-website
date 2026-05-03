-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Апр 28 2026 г., 14:31
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `sadoved`
--

-- --------------------------------------------------------

--
-- Структура таблицы `achievements`
--

CREATE TABLE `achievements` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `type` enum('registration','comments','saved','streak','likes','reads') NOT NULL,
  `required_value` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `achievements`
--

INSERT INTO `achievements` (`id`, `name`, `description`, `icon`, `type`, `required_value`) VALUES
(1, 'Новичок', 'Зарегистрировался на сайте', 'fas fa-user-check', 'registration', 1),
(2, 'Комментатор', 'Оставил 10 комментариев', 'fas fa-comment', 'comments', 10),
(3, 'Коллекционер', 'Сохранил 10 статей', 'fas fa-bookmark', 'saved', 10),
(4, 'Активист', '7 дней подряд на сайте', 'fas fa-fire', 'streak', 7),
(5, 'Эксперт', 'Получил 50 лайков', 'fas fa-star', 'likes', 50),
(6, 'Профи', '100 статей прочитано', 'fas fa-trophy', 'reads', 100);

-- --------------------------------------------------------

--
-- Структура таблицы `articles`
--

CREATE TABLE `articles` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `author_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `badge` varchar(40) DEFAULT NULL,
  `views` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `image_url` varchar(500) DEFAULT NULL,
  `season` enum('весна','лето','осень','зима','круглый год') DEFAULT NULL,
  `difficulty` enum('начинающий','средний','эксперт') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `articles`
--

INSERT INTO `articles` (`id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `content`, `image`, `badge`, `views`, `published`, `created_at`, `updated_at`, `is_published`, `image_url`, `season`, `difficulty`) VALUES
(1, 1, 2, 'Весенняя подготовка сада: полный гайд', 'vesennaya-podgotovka-sada', 'Узнайте, как правильно подготовить сад к новому сезону.', '<p>Весна — самое важное время для садовода. Обрезка деревьев, внесение удобрений, обработка от вредителей — всё это нужно успеть в срок.</p>', 'https://pg21.ru/userfiles/picfullsize/image-1754326987_5168.png', 'Новинка', 2678, 1, '2026-04-27 18:02:38', '2026-04-28 15:21:02', 1, 'https://i.pinimg.com/originals/a6/5f/2a/a65f2a642e2e78d7f12a07c7bf534085.jpg', 'весна', 'начинающий'),
(2, 1, 2, '10 лучших томатов для теплицы', '10-luchshikh-tomatov', 'Обзор самых урожайных сортов томатов для теплицы.', '<p>Выбор сорта — ключевой момент при планировании теплицы. Рассмотрим десять проверенных вариантов.</p>', 'https://avatars.mds.yandex.net/i?id=aa86cf140cd98c0ac2a1423221fd414a_l-5234673-images-thumbs&n=13', 'Новинка', 3357, 1, '2026-04-27 18:02:38', '2026-04-28 15:29:53', 1, 'https://i.pinimg.com/originals/a6/5f/2a/a65f2a642e2e78d7f12a07c7bf534085.jpg', 'весна', 'начинающий'),
(3, 3, 2, 'Создание красивой клумбы своими руками', 'sozdanie-klumby', 'Пошаговая инструкция по созданию яркой цветочной клумбы.', '<p>Правильно подобранные растения и схема посадки — залог красивой клумбы на весь сезон.</p>', 'https://hoff.ru/upload/medialibrary/a31/kewi36ukf8jcdr5r8twej0tr0soerngw.jpg', 'Новинка', 2205, 1, '2026-04-27 18:02:38', '2026-04-28 15:22:18', 1, 'https://i.pinimg.com/originals/a6/5f/2a/a65f2a642e2e78d7f12a07c7bf534085.jpg', 'весна', 'начинающий'),
(4, 3, 2, 'Весенняя обрезка роз: пошаговое руководство', 'vesennaya-obrezka-roz', 'Когда и как правильно обрезать розы весной.', '<p>Обрезка роз весной необходима для формирования куста и обильного цветения. Рассмотрим каждый шаг подробно.</p>', 'https://i.pinimg.com/originals/a6/5f/2a/a65f2a642e2e78d7f12a07c7bf534085.jpg', 'Новинка', 3499, 1, '2026-04-27 18:02:38', '2026-04-28 15:22:07', 1, 'https://i.pinimg.com/originals/a6/5f/2a/a65f2a642e2e78d7f12a07c7bf534085.jpg', 'весна', 'начинающий');

-- --------------------------------------------------------

--
-- Структура таблицы `article_tags`
--

CREATE TABLE `article_tags` (
  `article_id` int(10) UNSIGNED NOT NULL,
  `tag_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `article_tags`
--

INSERT INTO `article_tags` (`article_id`, `tag_id`) VALUES
(1, 4),
(1, 6),
(2, 1),
(2, 6),
(3, 2),
(3, 6),
(4, 2),
(4, 6);

-- --------------------------------------------------------

--
-- Структура таблицы `bookmarks`
--

CREATE TABLE `bookmarks` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `article_id` int(10) UNSIGNED NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bookmarks`
--

INSERT INTO `bookmarks` (`user_id`, `article_id`, `saved_at`) VALUES
(3, 1, '2026-04-27 18:02:38'),
(3, 2, '2026-04-27 18:02:38'),
(3, 4, '2026-04-27 18:02:38');

-- --------------------------------------------------------

--
-- Структура таблицы `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `icon` varchar(60) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `categories`
--

INSERT INTO `categories` (`id`, `slug`, `name`, `icon`, `description`, `sort_order`) VALUES
(1, 'vegetables', 'Овощи и зелень', 'fa-leaf', 'Выращивание овощей, зелени и пряных трав', 1),
(2, 'trees', 'Плодовые деревья', 'fa-tree', 'Посадка и уход за плодовыми культурами', 2),
(3, 'flowers', 'Цветы и декор', 'fa-fan', 'Клумбы, розы, тюльпаны, экзотика', 3),
(4, 'indoor', 'Комнатные растения', 'fa-home', 'Домашние цветы, суккуленты', 4),
(5, 'landscape', 'Ландшафтный дизайн', 'fa-spa', 'Газоны, альпийские горки, водоёмы', 5),
(6, 'protection', 'Защита растений', 'fa-bug', 'Борьба с вредителями и болезнями', 6);

-- --------------------------------------------------------

--
-- Структура таблицы `comments`
--

CREATE TABLE `comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `article_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `content` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `rating` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `comments`
--

INSERT INTO `comments` (`id`, `article_id`, `user_id`, `parent_id`, `content`, `created_at`, `rating`) VALUES
(1, 1, 3, NULL, 'Отличная статья! Наконец-то понял, когда лучше всего проводить обрезку.', '2026-04-27 18:02:38', NULL),
(2, 1, 2, NULL, 'Спасибо за добрые слова! Если есть вопросы — пишите.', '2026-04-27 18:02:38', NULL),
(3, 2, 3, NULL, 'Уже три года выращиваю томаты по вашим советам — результат отличный!', '2026-04-27 18:02:38', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(120) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `created_at`) VALUES
(1, 'test1@example.com', '2026-04-27 18:02:38'),
(2, 'test2@example.com', '2026-04-27 18:02:38');

-- --------------------------------------------------------

--
-- Структура таблицы `saved_articles`
--

CREATE TABLE `saved_articles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `article_id` int(10) UNSIGNED NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `tags`
--

CREATE TABLE `tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(80) NOT NULL,
  `type` enum('topic','season','other') NOT NULL DEFAULT 'topic'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tags`
--

INSERT INTO `tags` (`id`, `slug`, `name`, `type`) VALUES
(1, 'vegetables-tag', 'Овощи', 'topic'),
(2, 'flowers-tag', 'Цветы', 'topic'),
(3, 'trees-tag', 'Деревья', 'topic'),
(4, 'care', 'Уход', 'topic'),
(5, 'diseases', 'Болезни', 'topic'),
(6, 'spring', 'Весна', 'season'),
(7, 'summer', 'Лето', 'season'),
(8, 'autumn', 'Осень', 'season');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(60) NOT NULL,
  `last_name` varchar(60) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` enum('user','author','admin') NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `registered_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `city`, `bio`, `avatar`, `role`, `created_at`, `updated_at`, `registered_at`) VALUES
(1, 'Администратор', 'Сайта', 'admin@sadoved.ru', '$2y$10$examplehash1', 'Ярославль', 'Главный администратор сайта СадоВед.', NULL, 'admin', '2026-04-27 18:02:37', '2026-04-27 18:02:37', '2026-04-28 15:19:41'),
(2, 'Екатерина', 'Смирнова', 'ekaterina@example.com', '$2y$10$examplehash2', 'Ярославль', 'Люблю розы и ландшафтный дизайн.', NULL, 'author', '2026-04-27 18:02:37', '2026-04-27 18:02:37', '2026-04-28 15:19:41'),
(3, 'Иван', 'Петров', 'ivan@example.com', '$2y$10$examplehash3', 'Москва', 'Огородник со стажем 10 лет.', NULL, 'user', '2026-04-27 18:02:37', '2026-04-27 18:02:37', '2026-04-28 15:19:41'),
(4, 'Никита', 'Вольф', 'kalinina-oa@mail.ru', '$2y$10$GMSBZRv6DiMtct/zw4X7l.N5qIYiY2cQpZOVxp2iMojLeUJ2sy2Oe', NULL, NULL, NULL, 'user', '2026-04-28 15:29:27', '2026-04-28 15:29:27', '2026-04-28 15:29:27');

-- --------------------------------------------------------

--
-- Структура таблицы `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `achievement_id` int(10) UNSIGNED NOT NULL,
  `unlocked_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `user_achievements`
--

INSERT INTO `user_achievements` (`id`, `user_id`, `achievement_id`, `unlocked_at`) VALUES
(1, 4, 1, '2026-04-28 15:29:27');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Индексы таблицы `article_tags`
--
ALTER TABLE `article_tags`
  ADD PRIMARY KEY (`article_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Индексы таблицы `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD PRIMARY KEY (`user_id`,`article_id`),
  ADD KEY `article_id` (`article_id`);

--
-- Индексы таблицы `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `article_id` (`article_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Индексы таблицы `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Индексы таблицы `saved_articles`
--
ALTER TABLE `saved_articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_saved` (`user_id`,`article_id`);

--
-- Индексы таблицы `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Индексы таблицы `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_achievement` (`user_id`,`achievement_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `articles`
--
ALTER TABLE `articles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `saved_articles`
--
ALTER TABLE `saved_articles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `user_achievements`
--
ALTER TABLE `user_achievements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `articles_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `article_tags`
--
ALTER TABLE `article_tags`
  ADD CONSTRAINT `article_tags_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `article_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
