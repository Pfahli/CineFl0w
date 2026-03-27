/**
 * admin-event.js — TMDB search (debounced), movie add/remove
 */
(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // -------------------------------------------------------------------------
    // TMDB Search
    // -------------------------------------------------------------------------
    const searchInput = document.getElementById('tmdb-search');
    const searchResults = document.getElementById('tmdb-results');
    const eventId = document.getElementById('event-id')?.value ?? '';

    let debounceTimer = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            const query = this.value.trim();

            if (query.length < 2) {
                searchResults.innerHTML = '';
                searchResults.hidden = true;
                return;
            }

            debounceTimer = setTimeout(() => {
                fetchMovies(query);
            }, 300);
        });
    }

    function fetchMovies(query) {
        searchResults.innerHTML = '<li class="tmdb-loading">Suche...</li>';
        searchResults.hidden = false;

        fetch('/api/tmdb-search.php?q=' + encodeURIComponent(query))
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    searchResults.innerHTML = `<li class="tmdb-error">${escHtml(data.error)}</li>`;
                    return;
                }
                renderResults(data.results ?? []);
            })
            .catch(() => {
                searchResults.innerHTML = '<li class="tmdb-error">Fehler bei der Suche.</li>';
            });
    }

    function renderResults(movies) {
        if (movies.length === 0) {
            searchResults.innerHTML = '<li class="tmdb-empty">Keine Ergebnisse gefunden.</li>';
            return;
        }

        searchResults.innerHTML = movies.map(movie => {
            const poster = movie.poster_url
                ? `<img src="${escHtml(movie.poster_url)}" alt="" class="tmdb-thumb">`
                : `<div class="tmdb-thumb tmdb-no-poster"></div>`;

            const year  = movie.year ? ` (${movie.year})` : '';
            const genres = (movie.genres ?? []).join(', ');

            return `<li class="tmdb-result-item" data-id="${movie.tmdb_id}">
                ${poster}
                <div class="tmdb-result-info">
                    <strong>${escHtml(movie.title)}${escHtml(year)}</strong>
                    ${genres ? `<span class="tmdb-genres">${escHtml(genres)}</span>` : ''}
                </div>
                <button type="button" class="btn btn-sm btn-add" data-tmdb-id="${movie.tmdb_id}">
                    Hinzufügen
                </button>
            </li>`;
        }).join('');
    }

    // Delegate click to add buttons
    if (searchResults) {
        searchResults.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-add');
            if (!btn) return;

            const tmdbId = parseInt(btn.dataset.tmdbId, 10);
            addMovie(tmdbId, btn);
        });
    }

    function addMovie(tmdbId, btn) {
        btn.disabled = true;
        btn.textContent = '…';

        const formData = new FormData();
        formData.append('event_id', eventId);
        formData.append('tmdb_id', tmdbId);
        formData.append('csrf_token', csrfToken);

        fetch('/api/tmdb-add.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
            body: formData,
        })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    alert('Fehler: ' + data.error);
                    btn.disabled = false;
                    btn.textContent = 'Hinzufügen';
                    return;
                }
                // Add to movie list
                appendMovieCard(data.movie);
                btn.textContent = 'Hinzugefügt ✓';
            })
            .catch(() => {
                alert('Netzwerkfehler beim Hinzufügen.');
                btn.disabled = false;
                btn.textContent = 'Hinzufügen';
            });
    }

    function appendMovieCard(movie) {
        const list = document.getElementById('movie-list');
        if (!list) return;

        const emptyMsg = list.querySelector('.no-movies');
        if (emptyMsg) emptyMsg.remove();

        const poster = movie.poster_path
            ? `<img src="/${escHtml(movie.poster_path)}" alt="" class="movie-card-poster">`
            : `<img src="/assets/img/default-poster.svg" alt="" class="movie-card-poster">`;

        const genres = (movie.genres ?? [])
            .map(g => `<span class="genre-tag">${escHtml(g)}</span>`)
            .join('');

        const card = document.createElement('div');
        card.className = 'movie-card';
        card.dataset.tmdbId = movie.tmdb_id;
        card.innerHTML = `
            ${poster}
            <div class="movie-card-body">
                <h4 class="movie-card-title">${escHtml(movie.title)}${movie.year ? ` <span class="movie-year">(${movie.year})</span>` : ''}</h4>
                <div class="genre-tags">${genres}</div>
                <p class="movie-desc">${escHtml(movie.description ?? '')}</p>
            </div>
            <button type="button" class="btn btn-danger btn-sm btn-remove" data-tmdb-id="${movie.tmdb_id}">
                Entfernen
            </button>
        `;
        list.appendChild(card);
    }

    // -------------------------------------------------------------------------
    // Movie Remove
    // -------------------------------------------------------------------------
    const movieList = document.getElementById('movie-list');
    if (movieList) {
        movieList.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-remove');
            if (!btn) return;

            if (!confirm('Film wirklich entfernen?')) return;

            const tmdbId = parseInt(btn.dataset.tmdbId, 10);
            removeMovie(tmdbId, btn);
        });
    }

    function removeMovie(tmdbId, btn) {
        btn.disabled = true;

        const formData = new FormData();
        formData.append('event_id', eventId);
        formData.append('tmdb_id', tmdbId);
        formData.append('csrf_token', csrfToken);

        fetch('/api/movie-remove.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
            body: formData,
        })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    alert('Fehler: ' + data.error);
                    btn.disabled = false;
                    return;
                }
                const card = btn.closest('.movie-card');
                if (card) {
                    card.remove();
                }
                // Show empty message if no movies left
                const list = document.getElementById('movie-list');
                if (list && list.querySelectorAll('.movie-card').length === 0) {
                    list.innerHTML = '<p class="no-movies">Noch keine Filme hinzugefügt.</p>';
                }
            })
            .catch(() => {
                alert('Netzwerkfehler beim Entfernen.');
                btn.disabled = false;
            });
    }

    // -------------------------------------------------------------------------
    // Utility
    // -------------------------------------------------------------------------
    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
})();
