import Alpine from 'alpinejs';
import { adminEditor, adminMenu, budgetEditor, budgetPdfUpload, imagePreview } from './admin.js';
import { adminLogin } from './admin-login.js';
import { adminNewsList } from './admin-news.js';
import { newsGalleryEditor, newsGalleryViewer } from './news-gallery.js';
import { complaintPhoto } from './complaint-photo.js';
import { complaintForm } from './complaint-form.js';

Alpine.data('publicMenu', () => ({
    open: false,
    close() {
        if (!this.open) return;

        this.open = false;
        this.$refs.toggle.focus();
    },
}));

Alpine.data('adminMenu', adminMenu);
Alpine.data('adminEditor', adminEditor);
Alpine.data('adminImagePreview', imagePreview);
Alpine.data('adminLogin', adminLogin);
Alpine.data('adminNewsList', adminNewsList);
Alpine.data('newsGalleryEditor', newsGalleryEditor);
Alpine.data('newsGalleryViewer', newsGalleryViewer);
Alpine.data('budgetEditor', budgetEditor);
Alpine.data('budgetPdfUpload', budgetPdfUpload);
Alpine.data('complaintPhoto', complaintPhoto);
Alpine.data('complaintForm', complaintForm);
Alpine.start();

const statistics = document.querySelector('[data-statistics]');
if (statistics) {
    import('./statistics-chart.js')
        .then(({ drawStatistics }) => drawStatistics(statistics, JSON.parse(statistics.dataset.statistics)))
        .catch(() => {
            statistics.querySelector('[data-statistics-status]').textContent = 'Grafik gagal dimuat. Angka tetap tersedia pada halaman ini.';
        });
}

const budgetChart = document.querySelector('[data-budget-chart]');
if (budgetChart) {
    import('./budget-chart.js')
        .then(({ renderBudgetChart }) => renderBudgetChart(budgetChart))
        .catch(() => {
            budgetChart.querySelector('[data-chart-status]').textContent = 'Grafik tidak dapat dimuat. Lihat komposisi pada daftar di bawah.';
        });
}
