<?php
/**
 * Handler para consumir API de ClinicalTrials.gov
 * Retorna ensayos clínicos de una enfermedad específica
 */

function getTrials($disease = 'diabetes') {
    // Sanitizar entrada
    $disease = htmlspecialchars($disease, ENT_QUOTES, 'UTF-8');
    
    // URL de la API v2 de ClinicalTrials.gov
    $url = 'https://clinicaltrials.gov/api/v2/studies';
    
    // Construir URL con parámetro query.cond (máximo 5 resultados)
    $full_url = $url . '?query.cond=' . urlencode($disease) . '&pageSize=5&countTotal=true';
    
    // Hacer request con manejo de errores
    $trials = [];
    
    try {
        // Usar cURL con headers más realistas
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $full_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Mostrar el error para debugging
        error_log("API Response Code: " . $http_code . " | URL: " . $full_url);
        
        if ($response === false || $http_code !== 200) {
            error_log("API Error: " . $curl_error . " | HTTP Code: " . $http_code);
            return [
                'success' => false,
                'error' => 'No se pudo conectar con ClinicalTrials.gov (HTTP ' . $http_code . ')',
                'trials' => []
            ];
        }
        
        $data = json_decode($response, true);
        
        if (!$data) {
            error_log("JSON Decode Error for disease: " . $disease);
            return [
                'success' => false,
                'error' => 'Error al procesar la respuesta de la API',
                'trials' => []
            ];
        }
        
        // Manejo robusto de diferentes estructuras de respuesta
        $studies = $data['studies'] ?? $data['NStudiesReturned'] ?? null;
        
        if (!isset($data['studies']) || empty($data['studies'])) {
            return [
                'success' => true,
                'error' => 'No se encontraron ensayos clínicos para: ' . $disease,
                'trials' => []
            ];
        }
        
        // Procesar cada estudio con estructura flexible
        foreach ($data['studies'] as $study) {
            // La estructura v2 puede tener la información en diferentes lugares
            $protocol = $study['protocolSection'] ?? $study;
            
            // Extraer datos con múltiples rutas posibles
            $id = $protocol['identificationModule']['nctId'] 
                ?? $protocol['nctId'] 
                ?? $study['nctId'] 
                ?? 'N/A';
            
            $title = $protocol['identificationModule']['briefTitle'] 
                ?? $protocol['briefTitle'] 
                ?? $study['briefTitle'] 
                ?? 'Sin título';
            
            $status = $protocol['statusModule']['overallStatus'] 
                ?? $protocol['overallStatus'] 
                ?? $study['overallStatus'] 
                ?? 'Unknown';
            
            // Extraer ubicación si está disponible
            $location = 'N/A';
            $locations = $protocol['locationModule']['locations'] 
                ?? $protocol['locations'] 
                ?? $study['locations'] 
                ?? null;
                
            if (is_array($locations) && count($locations) > 0) {
                $first_loc = $locations[0];
                $city = $first_loc['city'] ?? $first_loc['location'] ?? '';
                $country = $first_loc['country'] ?? '';
                $location = trim(($city ? $city . ', ' : '') . $country, ', ');
            }
            
            $trials[] = [
                'id' => $id,
                'title' => $title,
                'status' => $status,
                'location' => $location,
                'url' => 'https://clinicaltrials.gov/ct2/show/' . $id
            ];
        }
        
        return [
            'success' => true,
            'error' => null,
            'trials' => $trials,
            'disease' => $disease
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Error al procesar datos: ' . $e->getMessage(),
            'trials' => []
        ];
    }
}

// Función de debugging
function debugAPI($disease = 'diabetes') {
    $disease = htmlspecialchars($disease, ENT_QUOTES, 'UTF-8');
    $url = 'https://clinicaltrials.gov/api/v2/studies';
    $full_url = $url . '?query.cond=' . urlencode($disease) . '&pageSize=5&countTotal=true';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $full_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    $curl_info = curl_getinfo($ch);
    curl_close($ch);
    
    return [
        'url' => $full_url,
        'http_code' => $http_code,
        'curl_error' => $curl_error,
        'response_length' => strlen($response),
        'response_preview' => substr($response, 0, 500),
        'full_response' => $response,
        'curl_info' => $curl_info
    ];
}

// Si se accede directamente, retornar JSON
if (php_sapi_name() !== 'cli' && isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    if ($_GET['action'] === 'fetch') {
        $disease = $_GET['disease'] ?? 'diabetes';
        echo json_encode(getTrials($disease), JSON_UNESCAPED_UNICODE);
    } elseif ($_GET['action'] === 'debug') {
        $disease = $_GET['disease'] ?? 'diabetes';
        echo json_encode(debugAPI($disease), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
