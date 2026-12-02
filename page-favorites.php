<?php
/**
 * Template Name: Обрані товари
 */

get_header();
?>

<main class="container py-4">
    <div class="p-4 mb-4 rounded-4 border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background: linear-gradient(135deg, #fff7ed 0%, #ffffff 70%);">
        <div>
            <span class="badge badge-brand-soft mb-2">Вподобання</span>
            <h1 class="h2 fw-bold mb-1"><?php the_title(); ?></h1>
            <p class="text-muted small mb-0">Товари, які ви відзначили сердечком. Список зберігається у вашому браузері.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="btn btn-outline-brand rounded-3 px-3 py-2">
                До каталогу
            </a>
            <button type="button" id="clear-all-favorites-btn" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-2">
                Очистити вподобання
            </button>
        </div>
    </div>

    <div id="favorites-products-container">
        <div id="favorites-empty-state" class="p-5 text-center bg-white border rounded-4 shadow-sm" style="display: none;">
            <div class="fw-bold fs-5 mb-2">Список вподобань поки порожній</div>
            <p class="text-muted small mb-4">Натисніть сердечко на картці або сторінці товару, щоб додати його сюди.</p>
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="btn btn-brand rounded-3 px-4 py-2">
                Перейти до товарів
            </a>
        </div>

        <div id="favorites-grid-target" class="favorites-dynamic-grid"></div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const FAV_KEY      = 'keramika_fav_products_v1';
    const gridTarget   = document.getElementById('favorites-grid-target');
    const emptyState   = document.getElementById('favorites-empty-state');
    const clearAllBtn  = document.getElementById('clear-all-favorites-btn');

    if (!gridTarget) return;

    function readFavIds() {
        try {
            const raw = localStorage.getItem(FAV_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr.map(String).filter(Boolean) : [];
        } catch (err) {
            return [];
        }
    }

    function writeFavIds(ids) {
        const uniqueIds = Array.from(new Set(ids.map(String).filter(Boolean)));
        try {
            localStorage.setItem(FAV_KEY, JSON.stringify(uniqueIds));
        } catch (err) {}
        document.querySelectorAll('.header-fav-count').forEach(function (badge) {
            badge.textContent = uniqueIds.length;
        });
        return uniqueIds;
    }

    function bindCardActions() {
        gridTarget.querySelectorAll('.product-fav-btn').forEach(function (btn) {
            if (btn.dataset.favPageBound === '1') return;
            btn.dataset.favPageBound = '1';

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const pid = String(btn.getAttribute('data-product-id') || '');
                if (!pid) return;
                const nextIds = readFavIds().filter(function (id) { return id !== pid; });
                writeFavIds(nextIds);
                loadFavoritesCards();
            });
        });
    }

    function loadFavoritesCards() {
        const ids = writeFavIds(readFavIds());

        if (!ids.length) {
            gridTarget.innerHTML = '';
            if (emptyState) emptyState.style.display = 'block';
            return;
        }

        if (emptyState) emptyState.style.display = 'none';

        const params = new URLSearchParams();
        params.append('action', 'keramika_load_favorites');
        ids.forEach(function (id) {
            params.append('ids[]', id);
        });

        fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
            if (payload && payload.success && payload.data && payload.data.html) {
                gridTarget.innerHTML = payload.data.html;
                if (emptyState) emptyState.style.display = 'none';
                bindCardActions();
            } else {
                gridTarget.innerHTML = '';
                if (emptyState) emptyState.style.display = 'block';
            }
        })
        .catch(function () {
            gridTarget.innerHTML = '';
            if (emptyState) emptyState.style.display = 'block';
        });
    }

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function () {
            writeFavIds([]);
            loadFavoritesCards();
        });
    }

    loadFavoritesCards();
});
</script>

<?php
get_footer();