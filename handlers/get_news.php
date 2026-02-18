<?php
/**
 * Handler para parsear RSS de Google News sobre salud
 * Retorna últimas noticias en formato JSON
 */

function getNews($query = 'salud') {
    // Sanitizar entrada
    $query = urlencode($query);
    
    // URL del feed RSS de Google News (español)
    $rss_url = 'https://news.google.com/rss?hl=es&gl=ES&q=' . $query;
    
    $news = [];
    
    try {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]
        ]);
        
        $rss_content = @file_get_contents($rss_url, false, $context);
        
        if ($rss_content === false) {
            return [
                'success' => false,
                'error' => 'No se pudo conectar con Google News',
                'news' => []
            ];
        }
        
        // Parsear XML
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($rss_content);
        
        if ($xml === false) {
            return [
                'success' => false,
                'error' => 'Error al procesar el feed RSS',
                'news' => []
            ];
        }
        
        libxml_clear_errors();
        
        // Navegar por los items del channel
        $count = 0;
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                if ($count >= 5) break; // Máximo 5 noticias
                
                $title = (string)$item->title ?? 'Sin título';
                $link = (string)$item->link ?? '#';
                $pubDate = (string)$item->pubDate ?? 'Fecha desconocida';
                
                // Extraer descripción 
                $description = '';
                if (isset($item->description)) {
                    $description = (string)$item->description;
                } elseif (isset($item->children('content', true)->encoded)) {
                    $description = (string)$item->children('content', true)->encoded;
                }
                
                // Limpiar etiquetas HTML de la descripción
                $description = strip_tags($description);
                $description = substr($description, 0, 200); 
                
                // Extraer imagen si existe
                $image = null;
                if (isset($item->enclosure)) {
                    $image = (string)$item->enclosure['url'];
                }
                
                $news[] = [
                    'title' => $title,
                    'link' => $link,
                    'description' => $description,
                    'pubDate' => $pubDate,
                    'image' => $image
                ];
                
                $count++;
            }
        }
        
        if (count($news) === 0) {
            return [
                'success' => true,
                'error' => 'No se encontraron noticias para: ' . urldecode($query),
                'news' => []
            ];
        }
        
        return [
            'success' => true,
            'error' => null,
            'news' => $news,
            'query' => urldecode($query)
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error al obtener noticias: ' . $e->getMessage(),
            'news' => []
        ];
    }
}

// Si se accede directamente, retornar JSON
if (php_sapi_name() !== 'cli' && isset($_GET['action']) && $_GET['action'] === 'fetch') {
    header('Content-Type: application/json; charset=utf-8');
    $query = $_GET['query'] ?? 'salud';
    echo json_encode(getNews($query), JSON_UNESCAPED_UNICODE);
}
