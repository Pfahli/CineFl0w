/**
 * vote.js — AJAX vote submission + animated bar chart results
 */
(function () {
    'use strict';

    const form      = document.getElementById('vote-form');
    const voteBtn   = document.getElementById('vote-btn');
    const errorDiv  = document.getElementById('vote-error');
    const movieGrid = document.getElementById('movie-grid');

    if (!form) return;

    // Highlight selected card
    if (movieGrid) {
        movieGrid.addEventListener('change', function (e) {
            if (e.target.type !== 'radio') return;

            // Remove selected from all cards
            movieGrid.querySelectorAll('.movie-card').forEach(c => c.classList.remove('selected'));

            // Add to clicked card
            const label = e.target.closest('.movie-card-label');
            if (label) {
                label.querySelector('.movie-card')?.classList.add('selected');
            }
        });

        // Support click on entire card
        movieGrid.addEventListener('click', function (e) {
            const card = e.target.closest('.movie-card-label');
            if (!card) return;
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    // Form submit
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const voterName = form.querySelector('[name="voter_name"]').value.trim();
        const tmdbId    = form.querySelector('[name="tmdb_id"]:checked')?.value;

        if (!voterName) {
            showError('Bitte gib deinen Vornamen ein.');
            return;
        }
        if (!tmdbId) {
            showError('Bitte wähle einen Film aus.');
            return;
        }

        hideError();
        voteBtn.disabled = true;
        voteBtn.textContent = 'Wird gespeichert…';

        const formData = new FormData(form);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        fetch('/api/vote.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf },
            body: formData,
        })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                showError(data.error);
                voteBtn.disabled = false;
                voteBtn.textContent = 'Abstimmen';
                return;
            }
            showResults(data.results ?? []);
        })
        .catch(() => {
            showError('Netzwerkfehler. Bitte nochmal versuchen.');
            voteBtn.disabled = false;
            voteBtn.textContent = 'Abstimmen';
        });
    });

    function showError(msg) {
        errorDiv.textContent = msg;
        errorDiv.hidden = false;
    }

    function hideError() {
        errorDiv.hidden = true;
        errorDiv.textContent = '';
    }

    function showResults(results) {
        const main = document.querySelector('.main-content');
        if (!main) return;

        const maxVotes = results.reduce((m, r) => Math.max(m, r.count), 0);

        const html = `
            <div class="event-heading">
                <h1>${escHtml(document.querySelector('.event-heading h1')?.textContent ?? '')}</h1>
                <p class="voted-notice">Danke für deine Stimme! Hier ist das aktuelle Zwischenergebnis:</p>
            </div>
            <div class="results-list" id="results-list">
                ${results.map(entry => {
                    const movie = entry.movie;
                    const pct   = maxVotes > 0 ? Math.round(entry.count / maxVotes * 100) : 0;
                    const poster = movie.poster_path
                        ? `<img src="/${escHtml(movie.poster_path)}" alt="">`
                        : `<img src="/assets/img/default-poster.svg" alt="">`;

                    const genres = (movie.genres ?? [])
                        .map(g => `<span class="genre-tag">${escHtml(g)}</span>`)
                        .join('');

                    return `
                        <div class="result-row">
                            <div class="result-poster">${poster}</div>
                            <div class="result-info">
                                <h3 class="result-title">
                                    ${escHtml(movie.title)}
                                    ${movie.year ? `<span class="movie-year">(${movie.year})</span>` : ''}
                                </h3>
                                <div class="genre-tags">${genres}</div>
                                <div class="result-bar-wrap">
                                    <div class="result-bar" style="--pct: 0%"></div>
                                </div>
                            </div>
                            <div class="result-count">
                                <span class="vote-count">${entry.count}</span>
                                <span class="vote-label">Stimme${entry.count !== 1 ? 'n' : ''}</span>
                            </div>
                        </div>`;
                }).join('')}
            </div>
        `;

        main.innerHTML = html;

        // Animate bars after a short delay
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                results.forEach((entry, i) => {
                    const bar = main.querySelectorAll('.result-bar')[i];
                    if (!bar) return;
                    const pct = maxVotes > 0 ? Math.round(entry.count / maxVotes * 100) : 0;
                    bar.style.setProperty('--pct', pct + '%');
                });
            });
        });
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
})();
