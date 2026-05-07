
// Funciones globales para estrellas y comentarios
window.generarEstrellas = function(rating) {
    const fullStars = Math.floor(rating);
    let stars = '';
    for (let i = 0; i < fullStars; i++) stars += '★';
    for (let i = stars.length; i < 5; i++) stars += '☆';
    return stars;
};

// Inicializar tooltips de Bootstrap si existen
document.addEventListener('DOMContentLoaded', function() {
    // Configurar scroll horizontal para carruseles
    const scrolls = document.querySelectorAll('.books-scroll');
    scrolls.forEach(container => {
        container.addEventListener('wheel', (e) => {
            if (e.deltaY !== 0) {
                e.preventDefault();
                container.scrollLeft += e.deltaY;
            }
        });
    });
});
