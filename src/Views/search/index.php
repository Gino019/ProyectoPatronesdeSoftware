<?php include __DIR__ . '/../layouts/header.php'; ?>

<div class="text-center py-5">
    <h1 class="display-4 fw-bold">Nexus<span class="text-cyan">Lib</span></h1>
    <p class="text-secondary">Explora artículos académicos y libros en biblioteca</p>
</div>

<!-- ==================== SECCIÓN: ARTÍCULOS DESTACADOS DE SCOPUS ==================== -->
<?php if (!empty($scopusDestacados) && !isset($scopusDestacados['error']) && is_array($scopusDestacados)): ?>
<div class="category-section mt-4">
    <div class="category-header">
        <h3 class="category-title">🎓 Artículos destacados (Scopus)</h3>
        <a href="index.php?action=academicos&q=investigacion" class="text-cyan ver-mas-link">Ver más →</a>
    </div>
    <div class="row">
        <?php foreach (array_slice($scopusDestacados, 0, 4) as $item): ?>
            <div class="col-md-3 mb-3">
                <div class="card bg-dark h-100 border-secondary" style="cursor: pointer;" onclick="verArticuloModal(
                    '<?= addslashes($item['titulo'] ?? 'Sin título') ?>',
                    '<?= addslashes($item['autor'] ?? 'Autor desconocido') ?>',
                    '<?= addslashes($item['año'] ?? '') ?>',
                    '<?= addslashes($item['revista'] ?? '') ?>',
                    '<?= addslashes($item['doi'] ?? '') ?>',
                    '<?= addslashes($item['link'] ?? '#') ?>',
                    'Scopus',
                    '<?= addslashes($item['resumen'] ?? 'No hay descripción disponible.') ?>'
                )">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">Scopus</span>
                        <?php if (!empty($item['año'])): ?>
                            <small class="text-secondary float-end"><?= $item['año'] ?></small>
                        <?php endif; ?>
                        <h6 class="card-title text-white mt-2"><?= htmlspecialchars(substr($item['titulo'] ?? 'Sin título', 0, 60)) ?></h6>
                        <p class="card-text small text-secondary">
                            <i class="bi bi-person"></i> <?= htmlspecialchars(substr($item['autor'] ?? 'Autor desconocido', 0, 50)) ?>
                        </p>
                        <button class="btn btn-sm btn-outline-light mt-2 w-100" onclick="event.stopPropagation(); verArticuloModal(...)">
                            <i class="bi bi-book"></i> Leer artículo
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php elseif (isset($scopusDestacados['error'])): ?>
<div class="alert alert-warning">
    ⚠️ No se pudieron cargar artículos de Scopus. Verifica tu API key.
</div>
<?php endif; ?>

<!-- ==================== SECCIÓN: ARTÍCULOS DESTACADOS DE SCIENCEDIRECT ==================== -->
<?php if (!empty($scienceDirectDestacados) && !isset($scienceDirectDestacados['error']) && is_array($scienceDirectDestacados)): ?>
<div class="category-section mt-5">
    <div class="category-header">
        <h3 class="category-title">📚 Artículos destacados (ScienceDirect)</h3>
        <a href="index.php?action=academicos&q=science" class="text-cyan ver-mas-link">Ver más →</a>
    </div>
    <div class="row">
        <?php foreach (array_slice($scienceDirectDestacados, 0, 4) as $item): ?>
            <div class="col-md-3 mb-3">
                <div class="card bg-dark h-100 border-secondary" style="cursor: pointer;" onclick="verArticuloModal(
                    '<?= addslashes($item['titulo'] ?? 'Sin título') ?>',
                    '<?= addslashes($item['autor'] ?? 'Autor desconocido') ?>',
                    '<?= addslashes($item['año'] ?? '') ?>',
                    '<?= addslashes($item['revista'] ?? '') ?>',
                    '<?= addslashes($item['doi'] ?? '') ?>',
                    '<?= addslashes($item['link'] ?? '#') ?>',
                    'ScienceDirect',
                    '<?= addslashes($item['resumen'] ?? 'No hay descripción disponible.') ?>'
                )">
                    <div class="card-body">
                        <span class="badge bg-success mb-2">ScienceDirect</span>
                        <?php if (!empty($item['año'])): ?>
                            <small class="text-secondary float-end"><?= $item['año'] ?></small>
                        <?php endif; ?>
                        <h6 class="card-title text-white mt-2"><?= htmlspecialchars(substr($item['titulo'] ?? 'Sin título', 0, 60)) ?></h6>
                        <p class="card-text small text-secondary">
                            <i class="bi bi-person"></i> <?= htmlspecialchars(substr($item['autor'] ?? 'Autor desconocido', 0, 50)) ?>
                        </p>
                        <button class="btn btn-sm btn-outline-light mt-2 w-100" onclick="event.stopPropagation(); verArticuloModal(...)">
                            <i class="bi bi-book"></i> Leer artículo
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ==================== SECCIÓN: CATEGORÍAS ACADÉMICAS (SCOPUS) ==================== -->
<?php if (!empty($resultadosAcademicosPorCategoria) && is_array($resultadosAcademicosPorCategoria)): ?>
    <?php foreach ($resultadosAcademicosPorCategoria as $nombreCat => $articulos): ?>
        <?php if (!empty($articulos) && !isset($articulos['error']) && is_array($articulos)): ?>
        <div class="category-section mt-5">
            <div class="category-header">
                <h3 class="category-title">🎓 <?= htmlspecialchars($nombreCat) ?></h3>
                <a href="index.php?action=academicos&q=<?= urlencode($nombreCat) ?>" class="text-cyan ver-mas-link">Ver más →</a>
            </div>
            <div class="row">
                <?php foreach (array_slice($articulos, 0, 3) as $item): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-dark h-100 border-secondary" style="cursor: pointer;" onclick="verArticuloModal(
                            '<?= addslashes($item['titulo'] ?? 'Sin título') ?>',
                            '<?= addslashes($item['autor'] ?? 'Autor desconocido') ?>',
                            '<?= addslashes($item['año'] ?? '') ?>',
                            '<?= addslashes($item['revista'] ?? '') ?>',
                            '<?= addslashes($item['doi'] ?? '') ?>',
                            '<?= addslashes($item['link'] ?? '#') ?>',
                            'Scopus',
                            '<?= addslashes($item['resumen'] ?? 'No hay descripción disponible.') ?>'
                        )">
                            <div class="card-body">
                                <span class="badge bg-primary mb-2">Scopus</span>
                                <h6 class="card-title text-white"><?= htmlspecialchars(substr($item['titulo'] ?? 'Sin título', 0, 55)) ?></h6>
                                <p class="card-text small text-secondary"><?= htmlspecialchars(substr($item['autor'] ?? 'Autor desconocido', 0, 45)) ?></p>
                                <button class="btn btn-sm btn-outline-light mt-2 w-100" onclick="event.stopPropagation(); verArticuloModal(...)">
                                    <i class="bi bi-book"></i> Leer
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<!-- ==================== SECCIÓN: CATEGORÍAS DE LIBROS LOCALES ==================== -->
<?php if (!empty($categoriasLibros) && is_array($categoriasLibros)): ?>
    <?php foreach ($categoriasLibros as $nombreCat => $librosCat): ?>
        <?php if (!empty($librosCat) && is_array($librosCat)): ?>
        <div class="category-section mt-5">
            <div class="category-header">
                <h3 class="category-title">📚 <?= htmlspecialchars($nombreCat) ?></h3>
                <a href="index.php?action=category&name=<?= urlencode($nombreCat) ?>" class="text-cyan ver-mas-link">Ver más →</a>
            </div>
            <div class="books-scroll">
                <?php foreach ($librosCat as $item): ?>
                    <?php if (isset($item['libro']) && $item['libro'] instanceof Libro): ?>
                        <?php $libro = $item['libro']; ?>
                        <div class="book-card">
                            <a href="index.php?action=details_local&id=<?= $libro->id_libro ?>" class="book-card-link">
                                <div class="book-cover">
                                    <span class="badge-status badge-local">Biblioteca</span>
                                    <?php if ($libro->portada_url): ?>
                                        <img src="<?= htmlspecialchars($libro->portada_url) ?>">
                                    <?php else: ?>
                                        <div class="no-cover">📖</div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-card-body">
                                    <span class="book-author"><?= htmlspecialchars(substr($libro->autor, 0, 30)) ?></span>
                                    <span class="book-cat-label"><?= htmlspecialchars($nombreCat) ?></span>
                                </div>
                            </a>
                            <button class="btn btn-sm btn-warning mt-1 rate-btn" 
                                    data-id="<?= $libro->id_libro ?>"
                                    data-title="<?= htmlspecialchars($libro->titulo) ?>"
                                    data-author="<?= htmlspecialchars($libro->autor) ?>">
                                ⭐ Calificar
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<!-- ==================== MODAL PARA CALIFICAR ==================== -->
<div class="modal fade" id="ratingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header">
                <h5 class="modal-title">⭐ Calificar libro</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 id="modalBookTitle"></h6>
                <p id="modalBookAuthor" class="text-secondary"></p>
                <div class="star-rating-modal mb-3 text-center">
                    <input type="radio" name="rating_modal" value="5" id="modal_star5"><label for="modal_star5">★</label>
                    <input type="radio" name="rating_modal" value="4" id="modal_star4"><label for="modal_star4">★</label>
                    <input type="radio" name="rating_modal" value="3" id="modal_star3"><label for="modal_star3">★</label>
                    <input type="radio" name="rating_modal" value="2" id="modal_star2"><label for="modal_star2">★</label>
                    <input type="radio" name="rating_modal" value="1" id="modal_star1"><label for="modal_star1">★</label>
                </div>
                <textarea id="modal_comment" class="form-control bg-dark text-white" rows="3" placeholder="Escribe tu comentario..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="submitModalRating" class="btn btn-primary">Enviar reseña</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL PARA ARTÍCULOS ==================== -->
<div class="modal fade" id="articleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header">
                <h5 class="modal-title">📄 Detalle del Artículo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="articleModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-cyan"></div>
                    <p class="mt-2">Cargando...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<style>
.star-rating-modal {
    display: inline-flex;
    flex-direction: row-reverse;
    gap: 8px;
}
.star-rating-modal input {
    display: none;
}
.star-rating-modal label {
    cursor: pointer;
    font-size: 2rem;
    color: #ddd;
    transition: color 0.2s;
}
.star-rating-modal label:hover,
.star-rating-modal label:hover ~ label,
.star-rating-modal input:checked ~ label {
    color: #ffc107;
}
.rate-btn {
    font-size: 0.7rem;
    padding: 3px 8px;
}
.books-scroll {
    display: flex;
    gap: 1.2rem;
    overflow-x: auto;
    padding: 0.5rem 0.5rem 1rem 0.5rem;
    scrollbar-width: thin;
}
.book-card {
    width: 160px;
    flex-shrink: 0;
}
.book-cover {
    width: 160px;
    height: 220px;
    border-radius: 10px;
    overflow: hidden;
    position: relative;
    background: #1e293b;
}
.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.badge-status {
    position: absolute;
    top: 8px;
    right: 8px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: bold;
}
.badge-local {
    background: rgba(16, 185, 129, 0.9);
    color: white;
}
.book-card-body {
    padding: 0.6rem 0.2rem;
}
.book-author {
    font-size: 0.8rem;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.book-cat-label {
    font-size: 0.7rem;
    color: #22d3ee;
}
.category-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}
.category-title {
    font-size: 1.3rem;
    font-weight: 600;
}
.ver-mas-link {
    color: #22d3ee;
    text-decoration: none;
    font-size: 0.85rem;
}
.card {
    transition: transform 0.3s ease;
    cursor: pointer;
}
.card:hover {
    transform: translateY(-5px);
}
</style>

<script>
function verArticuloModal(title, authors, year, journal, doi, link, source, description) {
    const modalBody = document.getElementById('articleModalBody');
    modalBody.innerHTML = `
        <div class="p-3">
            <div class="text-center mb-3">
                <span class="badge ${source === 'Scopus' ? 'bg-primary' : 'bg-success'}">${escapeHtml(source)}</span>
                ${year ? `<span class="badge bg-secondary ms-2">${escapeHtml(year)}</span>` : ''}
            </div>
            <h4 class="text-white mb-3">${escapeHtml(title)}</h4>
            <p class="text-cyan"><i class="bi bi-person"></i> ${escapeHtml(authors)}</p>
            ${journal ? `<p><strong>Revista:</strong> <span class="text-secondary">${escapeHtml(journal)}</span></p>` : ''}
            ${doi ? `<p><strong>DOI:</strong> <code class="text-secondary">${escapeHtml(doi)}</code></p>` : ''}
            <hr class="border-secondary">
            <p><strong>Resumen:</strong></p>
            <p class="text-secondary">${escapeHtml(description)}</p>
            <div class="text-center mt-4">
                <a href="${link}" class="btn btn-warning" target="_blank">
                    <i class="bi bi-box-arrow-up-right"></i> Leer artículo completo
                </a>
            </div>
        </div>
    `;
    new bootstrap.Modal(document.getElementById('articleModal')).show();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Calificaciones
let currentBookKey = '';
let currentBookTitle = '';
let currentBookAuthor = '';

document.querySelectorAll('.rate-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        currentBookKey = 'local:' + this.dataset.id;
        currentBookTitle = this.dataset.title;
        currentBookAuthor = this.dataset.author;
        
        document.getElementById('modalBookTitle').innerText = currentBookTitle;
        document.getElementById('modalBookAuthor').innerText = currentBookAuthor;
        
        document.querySelectorAll('input[name="rating_modal"]').forEach(r => r.checked = false);
        document.getElementById('modal_comment').value = '';
        
        new bootstrap.Modal(document.getElementById('ratingModal')).show();
    });
});

document.getElementById('submitModalRating')?.addEventListener('click', async () => {
    const rating = document.querySelector('input[name="rating_modal"]:checked')?.value;
    const comment = document.getElementById('modal_comment').value;
    
    if (!rating) {
        alert('Selecciona una calificación');
        return;
    }
    
    const response = await fetch('index.php?action=add-comment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            book_key: currentBookKey,
            source: 'local',
            rating: parseInt(rating),
            comentario: comment
        })
    });
    
    if (response.ok) {
        alert('¡Reseña publicada!');
        bootstrap.Modal.getInstance(document.getElementById('ratingModal')).hide();
        location.reload();
    } else {
        alert('Error al publicar. ¿Has iniciado sesión?');
    }
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
