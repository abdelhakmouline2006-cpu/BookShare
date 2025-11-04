// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('.search-input');
    const filterDropdown = document.querySelector('.filter-dropdown');
    // Avoid caching NodeList so newly added cards are included

    // Search/filter only on pages where inputs exist
    if (searchInput && filterDropdown) {
        // Search functionality
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            filterBooks(searchTerm, filterDropdown.value);
        });

        // Filter functionality
        filterDropdown.addEventListener('change', function(e) {
            const filterValue = e.target.value;
            filterBooks(searchInput.value.toLowerCase().trim(), filterValue);
        });
    }

    function filterBooks(searchTerm, filterType) {
        const cards = document.querySelectorAll('.book-card');
        cards.forEach(card => {
            const title = card.querySelector('.book-title').textContent.toLowerCase();
            const author = card.querySelector('.book-author').textContent.toLowerCase();
            const contributor = card.querySelector('.book-contributor').textContent.toLowerCase();
            
            // Get badge text to check type
            const badges = card.querySelectorAll('.badge');
            let cardType = '';
            badges.forEach(badge => {
                const badgeText = badge.textContent.trim();
                if (badgeText === 'Prêt' || badgeText === 'Vente' || badgeText === 'Échange') {
                    cardType = badgeText;
                }
            });

            // Check search term match
            const matchesSearch = searchTerm === '' || 
                title.includes(searchTerm) || 
                author.includes(searchTerm) || 
                contributor.includes(searchTerm);

            // Check filter type match
            const matchesFilter = filterType === 'Tous les types' || cardType === filterType;

            // Show or hide card
            if (matchesSearch && matchesFilter) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Add click handlers for buttons
    // Contact buttons are now handled server-side, no JS needed

    // Add Book modal logic
    const proposeButton = document.getElementById('openAddBookModal');
    const modal = document.getElementById('addBookModal');
    const form = document.getElementById('addBookForm');
    const priceField = document.getElementById('priceField');
    const typeSelect = document.getElementById('bookType');

    function openModal() {
        if (!modal) return;
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.getElementById('bookTitle').focus();
    }
    function closeModal() {
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        form && form.reset();
        // Reset conditional fields
        if (priceField) priceField.style.display = 'none';
    }
    if (proposeButton) {
        proposeButton.addEventListener('click', openModal);
    }
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target.matches('[data-close]')) {
                closeModal();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.classList.contains('show')) {
                closeModal();
            }
        });
    }

    if (typeSelect && priceField) {
        typeSelect.addEventListener('change', function() {
            priceField.style.display = this.value === 'Vente' ? 'block' : 'none';
        });
    }


    // Navigation link handlers (only for placeholder links with href="#")
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#' || !href) {
                e.preventDefault();
                navLinks.forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            }
            // For real links, allow the browser to navigate normally
        });
    });
});

