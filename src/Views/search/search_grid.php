
<?php include __DIR__ . '/../layouts/header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">Resultados de búsqueda</h2>
        
        <?php if (empty($resultados)): ?>
            <div class="alert alert-dark">No se encontraron resultados.</div>
        <?php else: ?>
            <div class="books-grid" style="display: flex; flex-wrap: wrap; gap: 20px;">
                <?php foreach ($resultados as $item):
                    $libro = $item['libro'];
                    $esLocal = ($libro->origen ?? null) === 'local';
                    $linkId = $esLocal ? $libro->id_libro : ($libro->google_id ?: $libro->isbn);
                    $linkAction = $esLocal ? 'details_local' : 'details';
                ?>
                    <a href="index.php?action=<?= $linkAction ?>&id=<?= urlencode($linkId) ?>" class="book-card-link">
                        <div class="book-card">
                            <div class="book-cover">
                                <span class="badge-status <?= $esLocal ? 'badge-local' : 'badge-digital' ?>">
                                    <?= $esLocal ? 'Biblioteca' : 'Digital' ?>
                                </span>
                                <?php if ($libro->portada_url): ?>
                                    <img src="<?= htmlspecialchars($libro->portada_url) ?>">
                                <?php else: ?>
                                    <div class="no-cover">📖</div>
                                <?php endif; ?>
                            </div>
                            <div class="book-card-body">
                                <span class="book-author"><?= htmlspecialchars($libro->autor) ?></span>
                                <span class="book-cat-label"><?= htmlspecialchars($libro->categoria ?? 'General') ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
