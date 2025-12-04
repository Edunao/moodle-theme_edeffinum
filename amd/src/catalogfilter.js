// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Catalogue filtering.
 *
 * Behaviour :
 *   • Listens to key‑up in the search box and change on each checkbox.
 *   • Calls WS `theme_edeffinum_get_catalog_tiles` and injects received HTML.
 *   • Updates the results counter with a core string.
 *   • Adds / removes a lightweight CSS class `is-loading` on `#courses-tiles`
 *   so themers can style a spinner if they wish.
 *
 * @package   theme_edeffinum
 * @copyright 2025 Edunao SAS (contact@edunao.com)
 */
define(['jquery', 'core/ajax', 'core/str'], function($, Ajax, Str) {
    'use strict';

    var S = {
        SEARCH: '#catalog-search',
        TILEWRAP: '#courses-tiles',
        RESULT: '#catalog-result-count',
        PAGEINFO: '#catalog-page-info',
        PAGINATION_WRAP: '#catalog-pager-wrap',
        PAGINATION: '#catalog-pagination',
        FILTERBOX: '.courses-filter input[type="checkbox"]'
    };

    var state = {
        page: 1,
        perpage: 12,
        search: '',
        filters: []    // [{name:'techno', values:['1','js']}]
    };

    function debounce(fn, ms) {
        var t; return function(){ clearTimeout(t); t=setTimeout(fn, ms); };
    }

    // === URL helpers (gère techno[]=1, techno=1, multi-valeurs) =================
    function readUrlInitialPage() {
        var params = new URLSearchParams(window.location.search);
        var p0 = parseInt(params.get('page') || '0', 10);
        if (isNaN(p0) || p0 < 0) { p0 = 0; }
        return p0 + 1; // 0-based -> 1-based
    }

    function readUrlSearch() {
        var params = new URLSearchParams(window.location.search);
        return params.get('q') || '';
    }

    function readUrlFilters() {
        var params = new URLSearchParams(window.location.search);
        var map = {};
        // Concatenates "name" and "name[]" (e.g. techno and techno[]).
        params.forEach(function(val, rawkey) {
            var key = rawkey.endsWith('[]') ? rawkey.slice(0, -2) : rawkey;
            if (['page','perpage','q','search'].indexOf(key) !== -1) { return; }
            (map[key] = map[key] || []).push(String(val));
        });
        var out = [];
        Object.keys(map).forEach(function(name) {
            // Uniqueness/stable order.
            var uniq = Array.from(new Set(map[name]));
            out.push({name: name, values: uniq});
        });
        return out;
    }

    function applyUrlFiltersToDom(urlfilters) {
        if (!urlfilters.length) { return; }
        urlfilters.forEach(function(f) {
            f.values.forEach(function(v) {
                // Check the corresponding boxes if they exist.
                var selector = S.FILTERBOX + '[name="' + f.name + '[]"][value="' + v.replace(/([$"\\])/g,'\\$1') + '"]';
                $(selector).prop('checked', true);
            });
        });
    }

    function rebuildUrlFromState() {
        var params = new URLSearchParams();
        params.set('page', String(Math.max(0, state.page - 1))); // 0-based dans l’URL
        params.set('perpage', String(state.perpage));
        if (state.search) { params.set('q', state.search); }
        state.filters.forEach(function(f) {
            f.values.forEach(function(v) {
                params.append(f.name + '[]', v);
            });
        });
        var qs  = params.toString().replace(/%5B%5D/gi, '[]');
        var url = window.location.pathname + '?' + qs;
        window.history.replaceState(null, '', url);
    }
    // ============================================================================

    function collectFilters() {
        var map = {};
        $(S.FILTERBOX + ':checked').each(function() {
            var name = (this.name || '').replace(/\[\]$/, '');
            if (!name) { return; }
            var val = String(this.value || '');
            if (!val) { return; }
            (map[name] = map[name] || {})[val] = true;
        });
        var out = [];
        Object.keys(map).forEach(function(n) {
            out.push({ name: n, values: Object.keys(map[n]) });
        });
        return out;
    }

    function updateCounts(total) {
        var key = (total === 1) ? 'resultsfoundsingular' : 'resultsfound';
        Str.get_string(key, 'theme_edeffinum').done(function(label) {
            $(S.RESULT).text(total + ' ' + label);
        });

        var pages = Math.max(1, Math.ceil(total / state.perpage));
        Str.get_string('pageinfo', 'theme_edeffinum', {current: state.page, total: pages})
            .done(function(txt){ $(S.PAGEINFO).text(txt); });
    }

    function renderPagination(total) {
        var $wrap = $(S.PAGINATION_WRAP);
        var $ul = $(S.PAGINATION).empty();
        var pages = Math.max(1, Math.ceil(total / state.perpage));

        // Always visible (even 1 page).
        $wrap.show();

        // Prev.
        var prev = Math.max(1, state.page - 1);
        $ul.append(makeItem(prev, '‹', state.page === 1, false));

        for (var p = 1; p <= pages; p++) {
            $ul.append(makeItem(p, String(p), false, p === state.page));
        }
        // Next.
        var next = Math.min(pages, state.page + 1);
        $ul.append(makeItem(next, '›', state.page === pages, false));

        function makeItem(page, label, disabled, active) {
            var $li = $('<li class="page-item"></li>');
            if (disabled) { $li.addClass('disabled'); }
            if (active) { $li.addClass('active'); }

            var $a = $('<a class="page-link" aria-label="Page ' + page + '"></a>')
                .text(label)
                .attr('data-page', page);

            // Accessibility.
            if (disabled) {
                $a.attr('aria-disabled', 'true');
                $a.attr('tabindex', '-1');
            } else {
                $a.attr('href', '#');
            }

            return $li.append($a);
        }

    }

    function refreshTiles() {
        $(S.TILEWRAP).addClass('is-loading');
        Ajax.call([{
            methodname: 'theme_edeffinum_get_catalog_tiles',
            args: {
                search: state.search || '',
                filters: state.filters,
                page: state.page,
                perpage: state.perpage
            }
        }])[0].done(function(res) {
            $(S.TILEWRAP).html(res.html);
            updateCounts(res.total);
            renderPagination(res.total);
            rebuildUrlFromState();
        }).always(function(){
            $(S.TILEWRAP).removeClass('is-loading');
        });
    }

    function enableKeyboardFilters() {
        $(document).on('keydown', S.FILTERBOX, function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.checked = !this.checked;
                state.filters = collectFilters();
                state.page = 1;
                refreshTiles();
            }
        });
    }

    function focusSearchOnLoad() {
        setTimeout(function() {
            var $search = $(S.SEARCH);
            if ($search.length) {
                $search.trigger('focus');
            }
        }, 50);
    }

    function bind() {
        // Recherche
        $(document).on('input', S.SEARCH, debounce(function(){
            state.search = $(S.SEARCH).val() || '';
            state.page = 1;
            refreshTiles();
        }, 250));

        // Filtres
        $(document).on('change', S.FILTERBOX, function(){
            state.filters = collectFilters();
            state.page = 1;
            refreshTiles();
        });

        // Pagination (unique)
        $(document).on('click', S.PAGINATION + ' .page-link', function(e){
            e.preventDefault();
            var p = parseInt($(this).attr('data-page') || '1', 10);
            if (p !== state.page) {
                state.page = p;
                refreshTiles();
            }
        });

        // Accessibility.
        enableKeyboardFilters();
        focusSearchOnLoad();
    }

    return {
        /**
         * @param {{search?:string, perpage?:number}} cfg
         */
        init: function(cfg) {
            cfg = cfg || {};
            state.perpage = (typeof cfg.perpage === 'number' && cfg.perpage > 0) ? cfg.perpage : 12;

            // 1) Initial page & search from URL.
            state.page   = readUrlInitialPage();
            state.search = readUrlSearch();

            // 2) Applies URL filters to checkboxes, then reads from the DOM.
            var urlfilters = readUrlFilters();
            applyUrlFiltersToDom(urlfilters);
            state.filters = collectFilters();

            // 3) Bind + initial load (shows all if no filter).
            bind();
            refreshTiles();
        }
    };
});
