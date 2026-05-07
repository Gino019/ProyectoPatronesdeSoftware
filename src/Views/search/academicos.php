<?php include __DIR__ . '/../layouts/header.php'; ?>

<!-- Modal para visualizar artículos -->
<div class="modal fade" id="articleModal" tabindex="-1" aria-labelledby="articleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title" id="articleModalLabel">📄 Visor de Artículo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="articleModalBody" style="min-height: 500px;">
                <div class="text-center py-5">
                    <div class="spinner-border text-cyan" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-3">Cargando contenido...</p>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <a href="#" id="articleOpenLink" class="btn btn-outline-light" target="_blank">
                    <i class="bi bi-box-arrow-up-right"></i> Abrir en nueva pestaña
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<div class="text-center py-4">
    <h1 class="display-5 fw-bold">🎓 Búsqueda Académica</h1>
    <p class="text-secondary">Resultados de Scopus y ScienceDirect</p>
</div>

<?php if (!empty($termino)): ?>
    <div class="alert alert-info text-center">
        <i class="bi bi-search"></i> Mostrando resultados para: <strong><?= htmlspecialchars($termino) ?></strong>
    </div>
<?php endif; ?>

<?php if (isset($errorApi)): ?>
    <div class="alert alert-warning">
        <strong>⚠️ Error:</strong> <?= htmlspecialchars($errorApi) ?>
    </div>
<?php endif; ?>

<?php if (empty($termino)): ?>
    <div class="text-center py-5">
        <i class="bi bi-search fs-1 text-secondary"></i>
        <p class="mt-3">Usa el buscador para encontrar artículos en Scopus y ScienceDirect.</p>
        <form action="index.php" method="get" class="d-flex justify-content-center mt-3">
            <input type="hidden" name="action" value="academicos">
            <input type="text" name="q" class="form-control w-50" placeholder="Ej: artificial intelligence, machine learning, medicina...">
            <button type="submit" class="btn btn-primary ms-2">Buscar</button>
        </form>
    </div>
<?php elseif (empty($resultadosAcademicos)): ?>
    <div class="text-center py-5">
        <i class="bi bi-journal-x fs-1 text-secondary"></i>
        <p class="mt-3">No se encontraron artículos para "<strong><?= htmlspecialchars($termino) ?></strong>".</p>
        <p class="text-secondary">Prueba con otros términos o verifica tu conexión.</p>
        <a href="index.php" class="btn btn-outline-light">Volver al inicio</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($resultadosAcademicos as $index => $item): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-dark h-100 border-secondary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge <?= $item['fuente'] === 'Scopus' ? 'bg-primary' : 'bg-success' ?>">
                                <?= $item['fuente'] ?? 'Académico' ?>
                            </span>
                            <?php if (!empty($item['año'])): ?>
                                <small class="text-secondary"><?= $item['año'] ?></small>
                            <?php endif; ?>
                        </div>
                        <h6 class="card-title text-white"><?= htmlspecialchars(substr($item['titulo'], 0, 80)) ?></h6>
                        <p class="card-text small text-secondary mt-2">
                            <i class="bi bi-person"></i> <?= htmlspecialchars(substr($item['autor'], 0, 60)) ?>
                        </p>
                        <?php if (!empty($item['revista'])): ?>
                            <p class="card-text small text-secondary">
                                <i class="bi bi-journal"></i> <?= htmlspecialchars(substr($item['revista'], 0, 50)) ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($item['doi'])): ?>
                            <p class="card-text small text-secondary">
                                <i class="bi bi-link"></i> DOI: <?= htmlspecialchars($item['doi']) ?>
                            </p>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-light mt-3 w-100 open-article-btn" 
                                data-title="<?= htmlspecialchars($item['titulo']) ?>"
                                data-authors="<?= htmlspecialchars($item['autor']) ?>"
                                data-year="<?= htmlspecialchars($item['año'] ?? '') ?>"
                                data-journal="<?= htmlspecialchars($item['revista'] ?? '') ?>"
                                data-doi="<?= htmlspecialchars($item['doi'] ?? '') ?>"
                                data-link="<?= htmlspecialchars($item['link'] ?? '#') ?>"
                                data-source="<?= htmlspecialchars($item['fuente'] ?? 'Académico') ?>">
                            <i class="bi bi-book"></i> Leer artículo
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="text-center mt-4">
    <a href="index.php" class="btn btn-outline-secondary">← Volver al inicio</a>
</div>

<script>
// Función para mostrar el modal con la información del artículo
document.querySelectorAll('.open-article-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const title = this.dataset.title;
        const authors = this.dataset.authors;
        const year = this.dataset.year;
        const journal = this.dataset.journal;
        const doi = this.dataset.doi;
        const link = this.dataset.link;
        const source = this.dataset.source;
        
        // Construir el contenido del modal
        const modalBody = document.getElementById('articleModalBody');
        modalBody.innerHTML = `
            <div class="article-viewer">
                <div class="mb-4">
                    <span class="badge ${source === 'Scopus' ? 'bg-primary' : 'bg-success'} mb-2">${source}</span>
                    <h3 class="text-white mb-3">${escapeHtml(title)}</h3>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong><i class="bi bi-person"></i> Autores:</strong>
                            <p class="text-secondary">${escapeHtml(authors)}</p>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="bi bi-calendar"></i> Año:</strong>
                            <p class="text-secondary">${year || 'No disponible'}</p>
                        </div>
                        <div class="col-md-3">
                            <strong><i class="bi bi-journal"></i> Fuente:</strong>
                            <p class="text-secondary">${source}</p>
                        </div>
                    </div>
                    ${journal ? `<div class="mb-3"><strong><i class="bi bi-journal-bookmark-fill"></i> Revista:</strong><p class="text-secondary">${escapeHtml(journal)}</p></div>` : ''}
                    ${doi ? `<div class="mb-3"><strong><i class="bi bi-link"></i> DOI:</strong><p class="text-secondary"><code>${escapeHtml(doi)}</code></p></div>` : ''}
                </div>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> El texto completo del artículo está disponible a través del siguiente enlace:
                </div>
                <div class="text-center mt-3">
                    <a href="${link}" class="btn btn-primary btn-lg" target="_blank">
                        <i class="bi bi-box-arrow-up-right"></i> Ver artículo en ${source}
                    </a>
                </div>
                <div class="mt-4 p-3 bg-secondary bg-opacity-25 rounded">
                    <small class="text-secondary">
                        <i class="bi bi-shield-lock"></i> Para acceder al texto completo, tu institución debe tener suscripción a ${source}.
                        ${doi ? `<br>Puedes buscar este artículo usando el DOI: <code>${doi}</code> en tu biblioteca digital.` : ''}
                    </small>
                </div>
            </div>
        `;
        
        // Actualizar el enlace del footer
        document.getElementById('articleOpenLink').href = link;
        
        // Mostrar el modal
        new bootstrap.Modal(document.getElementById('articleModal')).show();
    });
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<style>
.card:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
    box-shadow: 0 10px 20px rgba(0,0,0,0.3);
}
.article-viewer {
    max-height: 500px;
    overflow-y: auto;
}
.modal-content {
    border-radius: 15px;
}
.btn-close-white {
    filter: invert(1);
}
</style>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
