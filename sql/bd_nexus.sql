-- Crear base de datos
CREATE DATABASE IF NOT EXISTS `bd_nexus`;
USE `bd_nexus`;

-- Tabla usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla libros
CREATE TABLE IF NOT EXISTS `libros` (
  `id_libro` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `autor` varchar(150) NOT NULL,
  `isbn` varchar(13) NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `digital_link` text DEFAULT NULL,
  `portada_url` text DEFAULT NULL,
  PRIMARY KEY (`id_libro`),
  UNIQUE KEY `isbn` (`isbn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla inventario
CREATE TABLE IF NOT EXISTS `inventario` (
  `id_inventario` int(11) NOT NULL AUTO_INCREMENT,
  `id_libro` int(11) NOT NULL,
  `piso` varchar(50) NOT NULL,
  `estante` varchar(50) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_inventario`),
  KEY `fk_libro_inventario` (`id_libro`),
  CONSTRAINT `fk_libro_inventario` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id_libro`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla book_stats (vistas y calificaciones)
CREATE TABLE IF NOT EXISTS `book_stats` (
  `id_stat` int(11) NOT NULL AUTO_INCREMENT,
  `book_key` varchar(191) NOT NULL,
  `source` varchar(50) NOT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `rating_total` int(11) NOT NULL DEFAULT 0,
  `rating_count` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_stat`),
  UNIQUE KEY `uniq_book_key` (`book_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla watchlist
CREATE TABLE IF NOT EXISTS `watchlist` (
  `id_watchlist` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_key` varchar(191) NOT NULL,
  `source` varchar(50) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `autor` varchar(150) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_watchlist`),
  UNIQUE KEY `uniq_user_book` (`user_id`, `book_key`),
  CONSTRAINT `fk_watchlist_user` FOREIGN KEY (`user_id`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla comentarios
CREATE TABLE IF NOT EXISTS `comentarios` (
  `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_key` varchar(191) NOT NULL,
  `source` varchar(50) NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 0,
  `comentario` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comentario`),
  CONSTRAINT `fk_comentarios_user` FOREIGN KEY (`user_id`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar libros de ejemplo
INSERT INTO `libros` (`id_libro`, `titulo`, `autor`, `isbn`, `categoria`, `portada_url`) VALUES
(1, 'Steve Jobs', 'Walter Isaacson', '9781451648539', 'Biografía', 'https://bookscompany.pe/wp-content/uploads/2025/02/9788499897318.jpg'),
(2, 'Dune', 'Frank Herbert', '9780441172719', 'Ciencia ficción', 'https://images.cdn2.buscalibre.com/fit-in/360x360/0d/73/0d739e6e0e837d7637f97f9aad3639b4.jpg'),
(3, 'El Aleph', 'Jorge Luis Borges', '9788420633114', 'Cuentos', 'https://images.cdn1.buscalibre.com/fit-in/360x360/fd/af/fdafb136b6266281c67c860626a8490d.jpg'),
(4, 'Así habló Zaratustra', 'Friedrich Nietzsche', '9788420650913', 'Filosofía', 'https://images.cdn1.buscalibre.com/fit-in/360x360/76/d1/76d106c929541eb2e86b3e61b8c7b8d3.jpg'),
(5, 'Rayuela', 'Julio Cortázar', '9788420471006', 'Novelas', 'https://images.cdn3.buscalibre.com/fit-in/360x360/90/53/905322d10841b36aa311dbd5c90d92ed.jpg');

INSERT INTO `inventario` (`id_inventario`, `id_libro`, `piso`, `estante`, `stock`) VALUES
(1, 1, 'Piso 2', 'Estante A-10', 5),
(2, 2, 'Piso 2', 'Estante B-01', 3),
(3, 3, 'Piso 1', 'Estante L-05', 2),
(4, 4, 'Piso 1', 'Estante L-01', 8),
(5, 5, 'Piso 3', 'Estante D-10', 3);
