<?php

namespace App\Services;

class ApiExternaService
{
    private string $apiKey;

    public function __construct()
    {
        // Usamos la misma clave para ambas APIs de Elsevier
        $this->apiKey = $_ENV['SCOPUS_API_KEY'] ?? '';
    }

    /**
     * Busca artículos en Scopus
     */
    public function buscarEnScopus(string $query, int $limite = 20): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'No API key for Scopus'];
        }

        $url = "https://api.elsevier.com/content/search/scopus?query=" . urlencode($query) . "&count=" . $limite;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-ELS-APIKey: {$this->apiKey}",
            "Accept: application/json"
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['error' => "Scopus error: HTTP $httpCode"];
        }

        $data = json_decode($response, true);
        
        return $this->formatearResultadosScopus($data);
    }

    /**
     * Busca artículos en ScienceDirect
     */
    public function buscarEnScienceDirect(string $query, int $limite = 20): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'No API key for ScienceDirect'];
        }

        $url = "https://api.elsevier.com/content/search/sciencedirect?query=" . urlencode($query) . "&count=" . $limite;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-ELS-APIKey: {$this->apiKey}",
            "Accept: application/json"
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return ['error' => 'Error de conexión con ScienceDirect'];
        }

        if ($httpCode !== 200) {
            return ['error' => "ScienceDirect respondió con código HTTP $httpCode"];
        }

        $data = json_decode($response, true);
        return $this->formatearResultadosScienceDirect($data);
    }

    /**
     * Convierte los resultados de Scopus en un array simple
     */
    private function formatearResultadosScopus(array $data): array
    {
        $libros = [];
        
        if (!isset($data['search-results']['entry']) || !is_array($data['search-results']['entry'])) {
            return $libros;
        }
        
        foreach ($data['search-results']['entry'] as $item) {
            $titulo = $item['dc:title'] ?? 'Sin título';
            
            // Extraer autores
            $autores = [];
            if (isset($item['dc:creator'])) {
                $autores = is_array($item['dc:creator']) ? $item['dc:creator'] : [$item['dc:creator']];
            }
            $autor = !empty($autores) ? implode(', ', $autores) : 'Autor desconocido';
            
            // Obtener DOI (Digital Object Identifier) para enlace directo
            $doi = $item['prism:doi'] ?? null;
            $link = null;
            
            if ($doi) {
                // Enlace directo a través de DOI (siempre funciona)
                $link = "https://doi.org/" . $doi;
            } elseif (isset($item['link']) && is_array($item['link'])) {
                // Buscar enlace scopus
                foreach ($item['link'] as $enlace) {
                    if (($enlace['@ref'] ?? '') === 'scopus') {
                        $link = $enlace['@href'] ?? null;
                        break;
                    }
                }
            }
            
            // Obtener ISSN o ISBN
            $issn = $item['prism:issn'] ?? '';
            $isbn = $item['prism:isbn'] ?? '';
            
            $libros[] = [
                'titulo' => $titulo,
                'autor' => $autor,
                'isbn' => !empty($isbn) ? $isbn : $issn,
                'año' => substr($item['prism:coverDate'] ?? '', 0, 4),
                'fuente' => 'Scopus',
                'link' => $link,
                'doi' => $doi,
                'resumen' => $item['dc:description'] ?? null,
                'revista' => $item['prism:publicationName'] ?? null,
                'volumen' => $item['prism:volume'] ?? null,
                'numero' => $item['prism:issueIdentifier'] ?? null,
                'paginas' => $item['prism:pageRange'] ?? null
            ];
        }
        
        return $libros;
    }

    /**
     * Convierte los resultados de ScienceDirect en un array simple
     */
    private function formatearResultadosScienceDirect(array $data): array
    {
        $libros = [];
        
        if (!isset($data['search-results']['entry']) || !is_array($data['search-results']['entry'])) {
            return $libros;
        }
        
        foreach ($data['search-results']['entry'] as $item) {
            $titulo = $item['dc:title'] ?? 'Sin título';
            $autor = $item['dc:creator'] ?? 'Autor desconocido';
            
            // Obtener DOI
            $doi = $item['prism:doi'] ?? null;
            $link = null;
            
            if ($doi) {
                $link = "https://doi.org/" . $doi;
            } elseif (isset($item['link']) && is_array($item['link'])) {
                foreach ($item['link'] as $enlace) {
                    if (($enlace['@ref'] ?? '') === 'scopus') {
                        $link = $enlace['@href'] ?? null;
                        break;
                    }
                }
            }
            
            $libros[] = [
                'titulo' => $titulo,
                'autor' => $autor,
                'isbn' => $item['prism:isbn'] ?? '',
                'año' => substr($item['prism:coverDate'] ?? '', 0, 4),
                'fuente' => 'ScienceDirect',
                'link' => $link,
                'doi' => $doi,
                'resumen' => $item['dc:description'] ?? null,
                'revista' => $item['prism:publicationName'] ?? null
            ];
        }
        
        return $libros;
    }
    
    /**
     * Busca en ambas plataformas y unifica los resultados
     */
    public function busquedaUnificada(string $termino, int $limite = 20): array
    {
        $resultados = [];
        
        // Intentar Scopus
        $scopus = $this->buscarEnScopus($termino, $limite);
        if (!isset($scopus['error']) && is_array($scopus)) {
            $resultados = array_merge($resultados, $scopus);
        }
        
        // Intentar ScienceDirect
        $sciencedirect = $this->buscarEnScienceDirect($termino, $limite);
        if (!isset($sciencedirect['error']) && is_array($sciencedirect)) {
            $resultados = array_merge($resultados, $sciencedirect);
        }
        
        return $resultados;
    }
}
