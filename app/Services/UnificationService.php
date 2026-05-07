<?php

namespace App\Services;

use App\Adapters\GoogleBooksAdapter;
use App\Adapters\MySQLLocalAdapter;
use App\Models\Libro;

class UnificationService
{
    private const MAPEO_CATEGORIAS = [
        'Biografía' => 'biography',
        'Ciencia ficción' => 'science fiction',
        'Cuentos' => 'short stories',
        'Ensayos' => 'essays',
        'Filosofía' => 'philosophy',
        'Historia' => 'history',
        'Novelas' => 'fiction',
        'Poesía' => 'poetry'
    ];

    public function __construct(
        private MySQLLocalAdapter $localAdapter,
        private GoogleBooksAdapter $googleBooksAdapter
    ) {}

    public function getCombinedBooksByCategory(string $categoria, int $limit = 20): array
    {
        $limit = max(1, min(40, $limit));
        $terminoGoogle = self::MAPEO_CATEGORIAS[$categoria] ?? $categoria;
        $resultados = [];
        
        $librosLocales = $this->localAdapter->buscarPorCategoriaExacta($categoria, $limit);
        foreach ($librosLocales as $item) {
            $item['libro']->origen = 'local';
            $resultados[] = $item;
        }

        $faltantes = max(0, $limit - count($resultados));
        if ($faltantes > 0) {
            $librosGoogle = $this->googleBooksAdapter->buscarGeneral('subject:"' . $terminoGoogle . '"', $faltantes, 0);
            foreach ($librosGoogle as $libro) {
                $libro->origen = 'google';
                $resultados[] = ['libro' => $libro, 'inventario' => null];
            }
        }
        
        return array_slice($resultados, 0, $limit);
    }

    public function buscarPorAutor(string $query, int $limit = 20, int $startIndex = 0): array
    {
        $resultados = [];
        
        if ($startIndex === 0) {
            $locales = $this->localAdapter->searchByAuthor($query, $limit);
            foreach ($locales as $item) {
                $item['libro']->origen = 'local';
                $resultados[] = $item;
            }
        }
        
        if (count($resultados) < $limit) {
            $faltantes = $limit - count($resultados);
            $google = $this->googleBooksAdapter->buscarGeneral('inauthor:"' . $query . '"', $faltantes, $startIndex);
            foreach ($google as $libro) {
                $libro->origen = 'google';
                $resultados[] = ['libro' => $libro, 'inventario' => null];
            }
        }
        
        return $resultados;
    }

    public function buscarPorTitulo(string $query, int $limit = 20, int $startIndex = 0): array
    {
        $resultados = [];
        
        if ($startIndex === 0) {
            $locales = $this->localAdapter->searchByTitle($query, $limit);
            foreach ($locales as $item) {
                $item['libro']->origen = 'local';
                $resultados[] = $item;
            }
        }
        
        if (count($resultados) < $limit) {
            $faltantes = $limit - count($resultados);
            $google = $this->googleBooksAdapter->buscarGeneral('intitle:"' . $query . '"', $faltantes, $startIndex);
            foreach ($google as $libro) {
                $libro->origen = 'google';
                $resultados[] = ['libro' => $libro, 'inventario' => null];
            }
        }
        
        return $resultados;
    }

    public function busquedaInteligente(string $termino, array $filtros = []): array
    {
        $limit = min(40, max(1, $filtros['limit'] ?? 10));
        $resultados = [];
        
        $locales = $this->localAdapter->buscarGeneral($termino, $limit);
        if ($locales) {
            foreach ($locales as $item) {
                $item['libro']->origen = 'local';
                $resultados[] = $item;
            }
        }
        
        if (count($resultados) < $limit) {
            $faltantes = $limit - count($resultados);
            $google = $this->googleBooksAdapter->buscarGeneral($termino, $faltantes);
            foreach ($google as $libro) {
                $libro->origen = 'google';
                $resultados[] = ['libro' => $libro, 'inventario' => null];
            }
        }
        
        return $resultados;
    }
}
