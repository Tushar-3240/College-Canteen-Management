/**
 * Add / Edit item form: show only the chosen canteen's categories,
 * and preview the photo before uploading.
 */
(function () {
    const canteen = document.getElementById('f-canteen_id');
    const category = document.getElementById('f-category_id');
    const newCat = document.getElementById('f-new_category');
    const file = document.getElementById('f-image');
    const preview = document.getElementById('imgPreview');

    function filterCategories() {
        const id = canteen.value;
        category.querySelectorAll('option[data-canteen]').forEach(opt => {
            opt.hidden = opt.dataset.canteen !== id;
            if (opt.hidden && opt.selected) category.value = '';
        });
        category.disabled = !id;
    }
    canteen.addEventListener('change', filterCategories);
    filterCategories();

    // Category: either pick one or type a new one (Experiment 3 validation).
    category.closest('form').addEventListener('submit', e => {
        const err = document.getElementById('f-category_id-err');
        if (!category.value && newCat.value.trim().length < 2) {
            err.textContent = 'Choose a category from this canteen, or type a new one.';
            category.closest('.afield').classList.add('has-error');
            e.preventDefault();
        }
    });

    file.addEventListener('change', () => {
        const f = file.files[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) { CQ.toast('That photo is bigger than 2 MB.', 'error'); file.value = ''; return; }
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { CQ.toast('Please choose a JPG, PNG or WebP image.', 'error'); file.value = ''; return; }
        preview.src = URL.createObjectURL(f);
    });
})();
