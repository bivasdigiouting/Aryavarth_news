const newsTitle = document.querySelector('[data-news-title]');
const newsSlug = document.querySelector('[data-news-slug]');

if (newsTitle instanceof HTMLInputElement && newsSlug instanceof HTMLInputElement) {
    let slugManuallyEdited = false;

    const slugify = (value) => value
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    newsSlug.addEventListener('input', () => {
        slugManuallyEdited = true;
    });

    newsTitle.addEventListener('input', () => {
        if (!slugManuallyEdited) {
            newsSlug.value = slugify(newsTitle.value);
        }
    });

    if (!newsSlug.value) {
        newsSlug.value = slugify(newsTitle.value);
    }
}
