<?php

namespace App\Adapters;

use App\Models\Database;
use App\Models\Inventario;
use App\Models\Libro;
use PDO;

class MySQLLocalAdapter
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getConnection();
    }

    // ==================== WATCHLIST ====================
    
    public function addWatchlistItem(int $userId, string $bookKey, string $source, string $titulo, string $autor): void
    {
        $sql = 'INSERT OR IGNORE INTO watchlist (user_id, book_key, source, titulo, autor) VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$userId, $bookKey, $source, $titulo, $autor]);
    }

    public function removeWatchlistItem(int $userId, string $bookKey): void
    {
        $sql = 'DELETE FROM watchlist WHERE user_id = ? AND book_key = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$userId, $bookKey]);
    }

    public function getWatchlistByUser(int $userId): array
    {
        $sql = 'SELECT * FROM watchlist WHERE user_id = ? ORDER BY added_at DESC';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // ==================== COMENTARIOS ====================
    
    public function addComment(int $userId, string $bookKey, string $source, int $rating, string $comentario): void
    {
        $rating = max(0, min(5, $rating));
        
        $sql = 'INSERT INTO comentarios (user_id, book_key, source, rating, comentario) VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$userId, $bookKey, $source, $rating, $comentario]);

        $this->ensureBookStats($bookKey, $source);
        
        $sql = 'UPDATE book_stats SET rating_total = rating_total + ?, rating_count = rating_count + 1 WHERE book_key = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$rating, $bookKey]);
    }

    public function getCommentsByBook(string $bookKey): array
    {
        $sql = 'SELECT c.*, u.nombre FROM comentarios c 
                INNER JOIN usuarios u ON c.user_id = u.id_usuario 
                WHERE c.book_key = ? ORDER BY c.created_at DESC';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$bookKey]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function ensureBookStats(string $bookKey, string $source): void
    {
        $sql = 'INSERT OR IGNORE INTO book_stats (book_key, source, views, rating_total, rating_count) VALUES (?, ?, 0, 0, 0)';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$bookKey, $source]);
    }

    public function getBookStats(string $bookKey): array
    {
        $sql = 'SELECT views, rating_total, rating_count FROM book_stats WHERE book_key = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$bookKey]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$stats) {
            return ['views' => 0, 'rating_total' => 0, 'rating_count' => 0, 'average_rating' => 0];
        }

        $ratingCount = (int) $stats['rating_count'];
        return [
            'views' => (int) $stats['views'],
            'rating_total' => (int) $stats['rating_total'],
            'rating_count' => $ratingCount,
            'average_rating' => $ratingCount > 0 ? round($stats['rating_total'] / $ratingCount, 1) : 0,
        ];
    }

    public function getBookStatsWithComments(string $bookKey): array
    {
        return [
            'stats' => $this->getBookStats($bookKey),
            'comments' => $this->getCommentsByBook($bookKey),
        ];
    }

    public function incrementBookViews(string $bookKey, string $source): void
    {
        $this->ensureBookStats($bookKey, $source);
        $sql = 'UPDATE book_stats SET views = views + 1 WHERE book_key = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$bookKey]);
    }

    // ==================== USUARIOS ====================
    
    public function getUserByEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM usuarios WHERE email = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([mb_strtolower(trim($email))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function createUser(string $email, string $nombre): int
    {
        $sql = 'INSERT INTO usuarios (email, nombre) VALUES (?, ?)';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([mb_strtolower(trim($email)), trim($nombre)]);
        return (int) $this->connection->lastInsertId();
    }

    public function getUserById(int $id): ?array
    {
        $sql = 'SELECT * FROM usuarios WHERE id_usuario = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // ==================== DESTACADOS ====================
    
    public function getTopViewedBooks(int $limit = 10): array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock,
                       COALESCE(bs.views, 0) as views
                FROM libros l
                LEFT JOIN book_stats bs ON bs.book_key = ('local:' || l.id_libro)
                JOIN inventario i ON i.id_libro = l.id_libro
                ORDER BY COALESCE(bs.views, 0) DESC, l.titulo ASC
                LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $this->mapBookResults($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getTopRatedBooks(int $limit = 10): array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock,
                       COALESCE(bs.rating_total, 0) as rating_total,
                       COALESCE(bs.rating_count, 0) as rating_count,
                       CASE WHEN COALESCE(bs.rating_count, 0) > 0 
                            THEN COALESCE(bs.rating_total, 0) / COALESCE(bs.rating_count, 0) 
                            ELSE 0 END as avg_rating
                FROM libros l
                LEFT JOIN book_stats bs ON bs.book_key = ('local:' || l.id_libro)
                JOIN inventario i ON i.id_libro = l.id_libro
                WHERE COALESCE(bs.rating_count, 0) > 0
                ORDER BY avg_rating DESC, COALESCE(bs.rating_count, 0) DESC, l.titulo ASC
                LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $this->mapBookResults($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function mapBookResults(array $rows): array
    {
        $resultados = [];
        foreach ($rows as $row) {
            $libro = Libro::fromArray($row);
            $inventario = new Inventario(
                id_inventario: (int) $row['id_inventario'],
                id_libro: (int) $row['inventario_id_libro'],
                piso: (string) $row['piso'],
                estante: (string) $row['estante'],
                stock: (int) $row['stock']
            );
            $resultados[] = [
                'libro' => $libro,
                'inventario' => $inventario,
                'stats' => [
                    'views' => (int) ($row['views'] ?? 0),
                    'average_rating' => round((float) ($row['avg_rating'] ?? 0), 1),
                ]
            ];
        }
        return $resultados;
    }

    // ==================== BÚSQUEDAS ====================
    
    public function buscarPorId(int $id): ?array
    {
        $sql = 'SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock
                FROM libros l JOIN inventario i ON i.id_libro = l.id_libro WHERE l.id_libro = ?';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row) return null;
        
        return [
            'libro' => Libro::fromArray($row),
            'inventario' => new Inventario(
                id_inventario: (int) $row['id_inventario'],
                id_libro: (int) $row['inventario_id_libro'],
                piso: (string) $row['piso'],
                estante: (string) $row['estante'],
                stock: (int) $row['stock']
            )
        ];
    }

    public function buscarPorCategoriaExacta(string $categoria, int $limit = 20): array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock
                FROM libros l JOIN inventario i ON i.id_libro = l.id_libro
                WHERE TRIM(l.categoria) = ? ORDER BY l.titulo ASC LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([trim($categoria)]);
        
        $resultados = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $resultados[] = [
                'libro' => Libro::fromArray($row),
                'inventario' => new Inventario(
                    id_inventario: (int) $row['id_inventario'],
                    id_libro: (int) $row['inventario_id_libro'],
                    piso: (string) $row['piso'],
                    estante: (string) $row['estante'],
                    stock: (int) $row['stock']
                )
            ];
        }
        return $resultados;
    }

    public function buscarGeneral(string $termino, int $limit = 10): ?array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock
                FROM libros l JOIN inventario i ON i.id_libro = l.id_libro
                WHERE l.titulo LIKE ? OR l.autor LIKE ? OR l.isbn = ? LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $like = "%$termino%";
        $stmt->execute([$like, $like, $termino]);
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) return null;
        
        $resultados = [];
        foreach ($rows as $row) {
            $resultados[] = [
                'libro' => Libro::fromArray($row),
                'inventario' => new Inventario(
                    id_inventario: (int) $row['id_inventario'],
                    id_libro: (int) $row['inventario_id_libro'],
                    piso: (string) $row['piso'],
                    estante: (string) $row['estante'],
                    stock: (int) $row['stock']
                )
            ];
        }
        return $resultados;
    }

    public function searchByTitle(string $query, int $limit = 20): array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock
                FROM libros l JOIN inventario i ON i.id_libro = l.id_libro
                WHERE l.titulo LIKE ? ORDER BY l.titulo ASC LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute(["%$query%"]);
        
        $resultados = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $resultados[] = [
                'libro' => Libro::fromArray($row),
                'inventario' => new Inventario(
                    id_inventario: (int) $row['id_inventario'],
                    id_libro: (int) $row['inventario_id_libro'],
                    piso: (string) $row['piso'],
                    estante: (string) $row['estante'],
                    stock: (int) $row['stock']
                )
            ];
        }
        return $resultados;
    }

    public function searchByAuthor(string $query, int $limit = 20): array
    {
        $limit = max(1, min(40, $limit));
        $sql = "SELECT l.*, i.id_inventario, i.id_libro AS inventario_id_libro, i.piso, i.estante, i.stock
                FROM libros l JOIN inventario i ON i.id_libro = l.id_libro
                WHERE l.autor LIKE ? ORDER BY l.autor ASC, l.titulo ASC LIMIT $limit";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute(["%$query%"]);
        
        $resultados = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $resultados[] = [
                'libro' => Libro::fromArray($row),
                'inventario' => new Inventario(
                    id_inventario: (int) $row['id_inventario'],
                    id_libro: (int) $row['inventario_id_libro'],
                    piso: (string) $row['piso'],
                    estante: (string) $row['estante'],
                    stock: (int) $row['stock']
                )
            ];
        }
        return $resultados;
    }
}