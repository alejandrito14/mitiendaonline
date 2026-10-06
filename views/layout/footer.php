</div> </div> <footer class="bg-light text-center text-lg-start mt-5 border-top">
        <div class="text-center p-3">
            © <?= date('Y') ?> Tienda Master - Desarrollado con PHP y MVC
        </div>
    </footer>

    <div id="favorite-feedback" class="alert d-none position-fixed bottom-0 end-0 m-3 shadow" role="status" aria-live="polite" style="z-index: 1100; min-width: 260px;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const favoriteFeedback = document.getElementById('favorite-feedback');
    let favoriteFeedbackTimeout;

    function showFavoriteFeedback(status) {
        const added = status === 'added';
        favoriteFeedback.textContent = added ? 'Se agregó a Mis favoritos' : 'Eliminaste de Mis favoritos';
        favoriteFeedback.classList.remove('d-none', 'alert-success', 'alert-warning');
        favoriteFeedback.classList.add(added ? 'alert-success' : 'alert-warning');
        favoriteFeedback.style.backgroundColor = added ? '#00a650' : '#0b3d91';
        favoriteFeedback.style.borderColor = added ? '#00a650' : '#0b3d91';
        favoriteFeedback.style.color = added ? '#1f2937' : '#fff';

        clearTimeout(favoriteFeedbackTimeout);
        favoriteFeedbackTimeout = setTimeout(() => favoriteFeedback.classList.add('d-none'), 3000);
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.js-fav-toggle');
        if (!button) return;

        event.preventDefault();

        try {
            const response = await fetch(button.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!response.ok || !['added', 'removed'].includes(data.status)) {
                throw new Error('No se pudo actualizar el favorito.');
            }

            const favoriteCard = button.closest('.js-favorite-card');
            if (data.status === 'removed' && favoriteCard) {
                showFavoriteFeedback(data.status);
                favoriteCard.remove();
                const favoritesList = document.querySelector('.js-favorites-list');
                if (favoritesList && !favoritesList.querySelector('.js-favorite-card')) {
                    favoritesList.remove();
                    document.querySelector('.js-favorites-empty')?.classList.remove('d-none');
                }
                return;
            }

            const added = data.status === 'added';
            button.classList.toggle('btn-danger', added);
            button.classList.toggle('btn-outline-danger', !added);
            button.querySelector('i')?.classList.toggle('bi-heart-fill', added);
            button.querySelector('i')?.classList.toggle('bi-heart', !added);
            button.setAttribute('title', added ? 'Quitar de favoritos' : 'Añadir a favoritos');
            showFavoriteFeedback(data.status);
        } catch (error) {
            window.location = button.href;
        }
    });
    </script>
</body>
</html>