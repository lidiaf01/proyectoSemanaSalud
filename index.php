<?php
/**
 * Página principal - Proyecto Semana de Salud
 * Integra: Ensayos Clínicos (ClinicalTrials.gov) + Noticias (Google News RSS)
 */

// Importar handlers
require_once 'handlers/get_trials.php';
require_once 'handlers/get_news.php';

// Variables de control
$disease = isset($_GET['disease']) ? trim($_GET['disease']) : 'diabetes';
$disease = !empty($disease) ? $disease : 'diabetes';

// Obtener datos de ambas APIs
$trials_data = getTrials($disease);
$news_data = getNews('salud');

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyecto Semana de Salud - Ensayos Clínicos y Noticias</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1>Semana de Salud Global</h1>
            <p>Información sobre ensayos clínicos y noticias de salud</p>
        </div>
    </header>

    <div class="container">
        <!-- Formulario de búsqueda -->
        <div class="search-section">
            <form method="GET" class="search-form">
                <input 
                    type="text" 
                    name="disease" 
                    placeholder="Buscar enfermedad (ej: diabetes, cancer, covid)..." 
                    value="<?php echo htmlspecialchars($disease); ?>"
                    required
                >
                <button type="submit">Buscar</button>
            </form>
        </div>

        <!-- Grid de contenido -->
        <div class="content-grid">
            <!-- COLUMNA 1: Ensayos Clínicos -->
            <section class="section">
                <h2>Ensayos Clínicos</h2>
                <p class="section-subtitle">
                    Estudios clínicos sobre <?php echo htmlspecialchars($disease); ?> 
                    (Fuente: ClinicalTrials.gov)
                </p>

                <?php if (!$trials_data['success']): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($trials_data['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($trials_data['trials'])): ?>
                    <div class="empty-state">
                        <p>No se encontraron ensayos clínicos para "<?php echo htmlspecialchars($disease); ?>"</p>
                        <p style="font-size: 0.9rem; color: #bbb;">Intenta con otra enfermedad</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($trials_data['trials'] as $trial): ?>
                        <div class="card">
                            <div class="card-title">
                                <?php echo htmlspecialchars($trial['title']); ?>
                            </div>
                            <div class="card-meta">
                                <strong>ID:</strong> <?php echo htmlspecialchars($trial['id']); ?>
                                |
                                <strong>Ubicación:</strong> <?php echo htmlspecialchars($trial['location']); ?>
                            </div>
                            <div class="trial-status <?php echo 'status-' . strtolower(str_replace(' ', '-', $trial['status'])); ?>">
                                <?php echo htmlspecialchars($trial['status']); ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($trial['url']); ?>" target="_blank" class="card-link">
                                Ver detalles →
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- COLUMNA 2: Noticias -->
            <section class="section">
                <h2>Noticias de Salud</h2>
                <p class="section-subtitle">
                    Últimas noticias sobre salud 
                    (Fuente: Google News)
                </p>

                <?php if (!$news_data['success']): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($news_data['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($news_data['news'])): ?>
                    <div class="empty-state">
                        <p>No se pudieron cargar las noticias en este momento</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($news_data['news'] as $article): ?>
                        <div class="card news-card">
                            <?php if (!empty($article['image'])): ?>
                                <img src="<?php echo htmlspecialchars($article['image']); ?>" 
                                     alt="Imagen noticia" 
                                     class="news-image"
                                     loading="lazy"
                                     onerror="this.style.display='none'">
                            <?php endif; ?>
                            <div class="card-title">
                                <?php echo htmlspecialchars($article['title']); ?>
                            </div>
                            <div class="card-meta">
                                <?php echo htmlspecialchars(date('d/m/Y', strtotime($article['pubDate']))); ?>
                            </div>
                            <div class="card-description">
                                <?php echo htmlspecialchars($article['description']); ?>
                                <?php if (strlen($article['description']) >= 200): ?>
                                    ...
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($article['link']); ?>" target="_blank" class="card-link">
                                Leer noticia completa →
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

    <footer>
        <p>
            Proyecto Semana de Salud | PHP + REST APIs | 
            <a href="https://clinicaltrials.gov" style="color: #3498db;">ClinicalTrials.gov</a> | 
            <a href="https://news.google.com" style="color: #3498db;">Google News</a>
        </p>
    </footer>
</body>
</html>
