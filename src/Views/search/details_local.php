
<?php include __DIR__ . '/../layouts/header.php'; ?>

<?php if ($libro): ?>
<div class="row">
    <div class="col-md-3 text-center">
        <?php if ($libro->portada_url): ?>
            <img src="<?= htmlspecialchars($libro->portada_url) ?>" class="img-fluid rounded shadow" alt="Portada">
        <?php else: ?>
            <div class="bg-dark rounded p-5 text-center">
                <i class="bi bi-book fs-1 text-secondary"></i>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-md-9">
        <span class="badge bg-success mb-2">📖 En Biblioteca</span>
        <h1 class="display-5 fw-bold"><?= htmlspecialchars($libro->titulo) ?></h1>
        <h4 class="text-cyan mt-2"><?= htmlspecialchars($libro->autor) ?></h4>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <p><strong><i class="bi bi-upc-scan"></i> ISBN:</strong> <?= htmlspecialchars($libro->isbn) ?></p>
                <p><strong><i class="bi bi-tag"></i> Categoría:</strong> <?= htmlspecialchars($libro->categoria ?? 'General') ?></p>
            </div>
            <div class="col-md-6">
                <p><strong><i class="bi bi-building"></i> Piso:</strong> <?= htmlspecialchars($inventario->piso ?? 'N/A') ?></p>
                <p><strong><i class="bi bi-grid"></i> Estante:</strong> <?= htmlspecialchars($inventario->estante ?? 'N/A') ?></p>
                <p><strong><i class="bi bi-box"></i> Stock:</strong> <?= $inventario->stock ?? 0 ?> unidades</p>
            </div>
        </div>

        <?php if ($libro->descripcion): ?>
            <div class="mt-4">
                <h5>Sinopsis</h5>
                <p class="text-secondary"><?= nl2br(htmlspecialchars($libro->descripcion)) ?></p>
            </div>
        <?php endif; ?>

        <!-- Calificación y comentarios -->
        <div class="mt-4 pt-3 border-top">
            <h5 class="mb-3">⭐ Calificar este libro</h5>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="star-rating mb-3">
                    <input type="radio" name="rating" value="5" id="star5"><label for="star5">★</label>
                    <input type="radio" name="rating" value="4" id="star4"><label for="star4">★</label>
                    <input type="radio" name="rating" value="3" id="star3"><label for="star3">★</label>
                    <input type="radio" name="rating" value="2" id="star2"><label for="star2">★</label>
                    <input type="radio" name="rating" value="1" id="star1"><label for="star1">★</label>
                </div>
                <textarea id="comment-text" class="form-control bg-dark text-white mb-2" rows="3" placeholder="Escribe tu comentario..."></textarea>
                <button id="submit-review" class="btn btn-primary">Enviar reseña</button>
                <div id="review-message" class="mt-2"></div>
            <?php else: ?>
                <p class="text-secondary"><a href="index.php?action=login" class="text-cyan">Inicia sesión</a> para calificar y comentar</p>
            <?php endif; ?>
        </div>

        <div class="mt-4">
            <h5>💬 Comentarios</h5>
            <div id="comments-container">
                <div class="text-center text-secondary">Cargando...</div>
            </div>
        </div>
    </div>
</div>

<script>
const bookKey = 'local:<?= $libro->id_libro ?>';

async function loadComments() {
    const response = await fetch(`index.php?action=get-book-stats&book_key=${encodeURIComponent(bookKey)}`);
    const data = await response.json();
    
    if (data.comments && data.comments.length > 0) {
        const html = data.comments.map(c => `
            <div class="comment-card">
                <div class="d-flex justify-content-between">
                    <strong class="text-cyan">${escapeHtml(c.nombre)}</strong>
                    <span>${'★'.repeat(c.rating)}${'☆'.repeat(5-c.rating)}</span>
                </div>
                <small class="text-secondary">${new Date(c.created_at).toLocaleDateString()}</small>
                <p class="mt-2 mb-0">${escapeHtml(c.comentario)}</p>
            </div>
        `).join('');
        document.getElementById('comments-container').innerHTML = html;
    } else {
        document.getElementById('comments-container').innerHTML = '<p class="text-secondary">No hay comentarios aún. ¡Sé el primero!</p>';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.getElementById('submit-review')?.addEventListener('click', async () => {
    const rating = document.querySelector('input[name="rating"]:checked')?.value;
    const comentario = document.getElementById('comment-text')?.value;
    
    if (!rating) {
        document.getElementById('review-message').innerHTML = '<div class="alert alert-warning">Selecciona una calificación</div>';
        return;
    }
    
    const response = await fetch('index.php?action=add-comment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ book_key: bookKey, source: 'local', rating, comentario })
    });
    
    if (response.ok) {
        document.getElementById('review-message').innerHTML = '<div class="alert alert-success">¡Reseña publicada!</div>';
        document.querySelector('input[name="rating"]:checked').checked = false;
        document.getElementById('comment-text').value = '';
        loadComments();
        setTimeout(() => document.getElementById('review-message').innerHTML = '', 3000);
    }
});

loadComments();
</script>
<?php else: ?>
    <div class="alert alert-danger">Libro no encontrado</div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
