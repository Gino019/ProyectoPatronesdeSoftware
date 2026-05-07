<?php

namespace App\Controllers;

use App\Adapters\GoogleBooksAdapter;
use App\Adapters\MySQLLocalAdapter;
use App\Models\Libro;
use App\Services\UnificationService;
use App\Services\GoogleAuth;
use App\Services\ApiExternaService;

class SearchController
{
    private MySQLLocalAdapter $localAdapter;
    
    public function __construct(
        private UnificationService $unificationService,
        private GoogleBooksAdapter $googleBooksAdapter,
        ?MySQLLocalAdapter $localAdapter = null
    ) {
        $this->localAdapter = $localAdapter ?? new MySQLLocalAdapter();
    }

    // ==================== VISTAS PRINCIPALES ====================
    
    public function index(): void
    {
        $apiService = new ApiExternaService();
        
        // ==================== APIs (Scopus) ====================
        $scopusDestacados = $apiService->buscarEnScopus('"computer science" OR "artificial intelligence"', 8);
        $scienceDirectDestacados = $apiService->buscarEnScienceDirect('"research" OR "science"', 8);
        
        // Categorías académicas de Scopus
        $categoriasAcademicas = [
            'Inteligencia Artificial' => 'artificial intelligence',
            'Machine Learning' => 'machine learning',
            'Medicina' => 'medicine',
            'Biología' => 'biology'
        ];
        
        $resultadosAcademicosPorCategoria = [];
        foreach ($categoriasAcademicas as $nombreCat => $terminoCat) {
            $resultadosAcademicosPorCategoria[$nombreCat] = $apiService->buscarEnScopus($terminoCat, 4);
        }
        
        // ==================== LIBROS LOCALES (los que tienes en BD) ====================
        // Obtener libros por categoría
        $categoriasLibros = [];
        $categoriasLista = ['Biografía', 'Ciencia ficción', 'Novelas', 'Poesía', 'Historia', 'Filosofía'];
        
        foreach ($categoriasLista as $cat) {
            $librosCat = $this->localAdapter->buscarPorCategoriaExacta($cat, 10);
            if (!empty($librosCat)) {
                $categoriasLibros[$cat] = $librosCat;
            }
        }
        
        // Libros más vistos y mejor valorados
        $topViewed = $this->localAdapter->getTopViewedBooks(10);
        $topRated = $this->localAdapter->getTopRatedBooks(10);
        
        require __DIR__ . '/../../src/Views/search/index.php';
    }


    public function detailsLocal($id): void
    {
        $id = (int) $id;
        $resultado = $this->localAdapter->buscarPorId($id);
        
        if (!$resultado) {
            header('Location: index.php');
            exit;
        }
        
        $libro = $resultado['libro'];
        $inventario = $resultado['inventario'];
        $bookKey = 'local:' . $libro->id_libro;
        
        // Incrementar vistas
        $this->localAdapter->incrementBookViews($bookKey, 'local');
        
        // Obtener estadísticas y comentarios
        $statsData = $this->localAdapter->getBookStatsWithComments($bookKey);
        
        require __DIR__ . '/../../src/Views/search/details_local.php';
    }
    
    public function details($id): void
    {
        $libroObj = $this->googleBooksAdapter->buscarPorVolumeId($id);
        
        if (!$libroObj) {
            $libroObj = $this->googleBooksAdapter->buscarPorIsbn($id);
        }
        
        if (!$libroObj) {
            header('Location: index.php');
            exit;
        }
        
        $bookKey = 'google:' . ($libroObj->google_id ?: $libroObj->isbn);
        $this->localAdapter->incrementBookViews($bookKey, 'google');
        $statsData = $this->localAdapter->getBookStatsWithComments($bookKey);
        
        require __DIR__ . '/../../src/Views/search/details.php';
    }
    
    public function category(): void
    {
        $nombreCategoria = $_GET['name'] ?? 'Biografía';
        $page = (int) ($_GET['page'] ?? 1);
        $isAjax = ($_GET['ajax'] ?? 0) == 1;
        
        // Obtener libros de Google Books por categoría
        $terminoGoogle = '';
        $mapaCategorias = [
            'Biografía' => 'biography',
            'Ciencia ficción' => 'science fiction',
            'Novelas' => 'fiction',
            'Poesía' => 'poetry',
            'Historia' => 'history',
            'Filosofía' => 'philosophy'
        ];
        $terminoGoogle = $mapaCategorias[$nombreCategoria] ?? $nombreCategoria;
        
        $librosGoogle = $this->googleBooksAdapter->buscarGeneral('subject:"' . $terminoGoogle . '"', 20);
        
        if ($isAjax) {
            header('Content-Type: text/html');
            foreach ($librosGoogle as $libro) {
                $this->renderBookCard($libro, $nombreCategoria);
            }
            return;
        }
        
        $librosRelacionados = array_map(function($libro) {
            return ['libro' => $libro, 'inventario' => null];
        }, $librosGoogle);
        
        require __DIR__ . '/../../src/Views/search/category.php';
    }
    
    // ==================== AUTENTICACIÓN ====================
    
    public function handleLogin(): void
    {
        $auth = new GoogleAuth($this->localAdapter);
        header('Location: ' . $auth->getLoginUrl());
        exit;
    }
    
    public function handleAuthCallback(): void
    {
        $code = $_GET['code'] ?? '';
        if (empty($code)) {
            header('Location: index.php?error=auth_failed');
            exit;
        }
        
        $auth = new GoogleAuth($this->localAdapter);
        $user = $auth->authenticate($code);
        
        if ($user) {
            $_SESSION['user'] = $user;
            $_SESSION['user_id'] = $user['id_usuario'];
            header('Location: index.php');
        } else {
            header('Location: index.php?error=auth_failed');
        }
        exit;
    }
    
    public function handleLogout(): void
    {
        session_destroy();
        header('Location: index.php');
        exit;
    }
    
    // ==================== WATCHLIST ====================
    
    public function handleAddWatchlist(): void
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $this->localAdapter->addWatchlistItem(
            $_SESSION['user_id'],
            $input['book_key'] ?? '',
            $input['source'] ?? '',
            $input['titulo'] ?? '',
            $input['autor'] ?? ''
        );
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    public function handleRemoveWatchlist(): void
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $this->localAdapter->removeWatchlistItem($_SESSION['user_id'], $input['book_key'] ?? '');
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    public function handleWatchlist(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php');
            exit;
        }
        
        $watchlist = $this->localAdapter->getWatchlistByUser($_SESSION['user_id']);
        require __DIR__ . '/../../src/Views/search/watchlist.php';
    }
    
    // ==================== COMENTARIOS Y CALIFICACIONES ====================
    
    public function handleAddComment(): void
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $this->localAdapter->addComment(
            $_SESSION['user_id'],
            $input['book_key'] ?? '',
            $input['source'] ?? '',
            (int) ($input['rating'] ?? 0),
            $input['comentario'] ?? ''
        );
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    public function handleGetBookStats(): void
    {
        $bookKey = $_GET['book_key'] ?? '';
        $data = $this->localAdapter->getBookStatsWithComments($bookKey);
        echo json_encode($data);
        exit;
    }
    
    // ==================== APIS EXTERNAS ====================
    
    public function handleSearchExternalApis(): void
    {
        $query = $_GET['q'] ?? '';
        $apiService = new ApiExternaService();
        $resultados = $apiService->busquedaUnificada($query, 20);
        echo json_encode($resultados);
        exit;
    }
    
    // ==================== BÚSQUEDA ACADÉMICA ====================
    
    public function buscarAcademicos(string $termino = ''): void
    {
        $termino = trim($termino ?: ($_GET['q'] ?? ''));
        $resultadosAcademicos = [];
        $errorApi = null;

        if (!empty($termino)) {
            $apiService = new ApiExternaService();
            $resultadosAcademicos = $apiService->busquedaUnificada($termino, 20);
            
            // Verificar si hay algún error
            if (isset($resultadosAcademicos['error'])) {
                $errorApi = $resultadosAcademicos['error'];
                $resultadosAcademicos = [];
            }
        }
        
        // Usar una vista específica para resultados académicos
        require __DIR__ . '/../../src/Views/search/academicos.php';
    }
    
    // ==================== MÉTODOS AUXILIARES ====================
    
    public function liveSearch(): void
    {
        $query = trim($_GET['q'] ?? '');
        echo json_encode(['autores' => [], 'libros' => []]);
        exit;
    }
    
    public function searchMore(): void
    {
        $q = $_GET['q'] ?? '';
        $type = $_GET['type'] ?? 'title';
        $page = (int) ($_GET['page'] ?? 1);
        $isAjax = ($_GET['ajax'] ?? 0) == 1;
        $limit = 20;
        $startIndex = ($page - 1) * $limit;
        
        if ($type === 'author') {
            $resultados = $this->unificationService->buscarPorAutor($q, $limit, $startIndex);
        } else {
            $resultados = $this->unificationService->buscarPorTitulo($q, $limit, $startIndex);
        }
        
        if ($isAjax) {
            header('Content-Type: text/html');
            foreach ($resultados as $item) {
                if (isset($item['libro']) && $item['libro'] instanceof Libro) {
                    $this->renderBookCard($item['libro'], $item['libro']->categoria ?? 'General');
                }
            }
            return;
        }
        
        require __DIR__ . '/../../src/Views/search/search_grid.php';
    }
    
    private function renderBookCard(Libro $libro, string $categoria): void
    {
        $esLocal = ($libro->origen ?? null) === 'local';
        $linkId = $esLocal ? (string) $libro->id_libro : (string) ($libro->google_id ?: $libro->isbn);
        $linkAction = $esLocal ? 'details_local' : 'details';
        $badgeClass = $esLocal ? 'badge-local' : 'badge-digital';
        $badgeText = $esLocal ? 'Biblioteca' : 'Digital';
        ?>
        <a href="index.php?action=<?= $linkAction ?>&id=<?= urlencode($linkId) ?>" class="book-card-link">
            <div class="book-card">
                <div class="book-cover">
                    <span class="badge-status <?= $badgeClass ?>"><?= $badgeText ?></span>
                    <?php if ($libro->portada_url): ?>
                        <img src="<?= htmlspecialchars($libro->portada_url) ?>">
                    <?php else: ?>
                        <div class="no-cover">📖</div>
                    <?php endif; ?>
                </div>
                <div class="book-card-body">
                    <span class="book-author"><?= htmlspecialchars(substr($libro->autor, 0, 30)) ?></span>
                    <span class="book-cat-label"><?= htmlspecialchars($categoria) ?></span>
                </div>
            </div>
        </a>
        <?php
    }
}
