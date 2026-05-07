<?php

namespace App\Models;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            try {
                $dbFile = __DIR__ . '/../../database.sqlite';
                
                // Crear archivo SQLite si no existe
                if (!file_exists($dbFile)) {
                    file_put_contents($dbFile, '');
                }
                
                self::$connection = new PDO("sqlite:" . $dbFile);
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                
                // Crear tablas automáticamente
                self::createTables();
                
            } catch (PDOException $e) {
                throw new PDOException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$connection;
    }
    
    private static function createTables(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS usuarios (
                id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE NOT NULL,
                nombre TEXT NOT NULL,
                google_id TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            
            CREATE TABLE IF NOT EXISTS libros (
                id_libro INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo TEXT NOT NULL,
                autor TEXT NOT NULL,
                isbn TEXT UNIQUE NOT NULL,
                categoria TEXT,
                digital_link TEXT,
                portada_url TEXT
            );
            
            CREATE TABLE IF NOT EXISTS inventario (
                id_inventario INTEGER PRIMARY KEY AUTOINCREMENT,
                id_libro INTEGER NOT NULL,
                piso TEXT NOT NULL,
                estante TEXT NOT NULL,
                stock INTEGER DEFAULT 0,
                FOREIGN KEY (id_libro) REFERENCES libros(id_libro) ON DELETE CASCADE
            );
            
            CREATE TABLE IF NOT EXISTS book_stats (
                id_stat INTEGER PRIMARY KEY AUTOINCREMENT,
                book_key TEXT UNIQUE NOT NULL,
                source TEXT NOT NULL,
                views INTEGER DEFAULT 0,
                rating_total INTEGER DEFAULT 0,
                rating_count INTEGER DEFAULT 0,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            
            CREATE TABLE IF NOT EXISTS watchlist (
                id_watchlist INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                book_key TEXT NOT NULL,
                source TEXT NOT NULL,
                titulo TEXT NOT NULL,
                autor TEXT NOT NULL,
                added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(user_id, book_key),
                FOREIGN KEY (user_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            );
            
            CREATE TABLE IF NOT EXISTS comentarios (
                id_comentario INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                book_key TEXT NOT NULL,
                source TEXT NOT NULL,
                rating INTEGER DEFAULT 0,
                comentario TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
            );
        ";
        
        self::$connection->exec($sql);
        
        // Insertar libros de ejemplo si no existen
        $check = self::$connection->query("SELECT COUNT(*) FROM libros")->fetchColumn();
        if ($check == 0) {
            self::insertSampleBooks();
        }
    }
    
    private static function insertSampleBooks(): void
    {
        $libros = [
            [1, 'Steve Jobs', 'Walter Isaacson', '9781451648539', 'Biografía', null, 'https://bookscompany.pe/wp-content/uploads/2025/02/9788499897318.jpg'],
            [2, 'Dune', 'Frank Herbert', '9780441172719', 'Ciencia ficción', null, 'https://images.cdn2.buscalibre.com/fit-in/360x360/0d/73/0d739e6e0e837d7637f97f9aad3639b4.jpg'],
            [3, 'El Aleph', 'Jorge Luis Borges', '9788420633114', 'Cuentos', null, 'https://images.cdn1.buscalibre.com/fit-in/360x360/fd/af/fdafb136b6266281c67c860626a8490d.jpg'],
            [4, 'Así habló Zaratustra', 'Friedrich Nietzsche', '9788420650913', 'Filosofía', null, 'https://images.cdn1.buscalibre.com/fit-in/360x360/76/d1/76d106c929541eb2e86b3e61b8c7b8d3.jpg'],
            [5, 'Rayuela', 'Julio Cortázar', '9788420471006', 'Novelas', null, 'https://images.cdn3.buscalibre.com/fit-in/360x360/90/53/905322d10841b36aa311dbd5c90d92ed.jpg'],
        ];
        
        $insertLibro = self::$connection->prepare("INSERT INTO libros (id_libro, titulo, autor, isbn, categoria, portada_url) VALUES (?, ?, ?, ?, ?, ?)");
        $insertInventario = self::$connection->prepare("INSERT INTO inventario (id_libro, piso, estante, stock) VALUES (?, ?, ?, ?)");
        
        foreach ($libros as $libro) {
            $insertLibro->execute([$libro[0], $libro[1], $libro[2], $libro[3], $libro[4], $libro[5]]);
            $insertInventario->execute([$libro[0], 'Piso 1', 'Estante A-1', 5]);
        }
    }
}